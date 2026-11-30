// zte_f670_client.dart
//
// Wi-Fi name/password changer for ZTE ZXHN F670 (web-admin scraping client).
//
// !! UNTESTED against real hardware. Every item marked `UNVERIFIED` is an
// !! educated guess based on public reverse-engineering of ZTE's Lua-based web
// !! UI. Verify with browser DevTools (see README notes in the chat answer)
// !! and adjust ONLY `ZteF670Profile` + the small parse/build hooks below.
//
// pubspec.yaml:   dependencies:  crypto: ^3.0.3
// Uses dart:io HttpClient (mobile/desktop only - not Flutter web, CORS).

import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:crypto/crypto.dart';

// ─────────────────────────────────────────────────────────────────────────────
// 1. Domain layer — the rest of the app should depend ONLY on this section.
// ─────────────────────────────────────────────────────────────────────────────

enum WifiBand { ghz24, ghz5 }

class WifiSettings {
  final String ssid;

  /// May be null if the router doesn't expose the current passphrase.
  final String? password;
  const WifiSettings({required this.ssid, this.password});
}

enum ApplyOutcome {
  /// Router explicitly reported success.
  confirmed,

  /// Request was sent, but the router (or the phone's Wi-Fi link) dropped
  /// before a verdict. Normal when the change restarts the radio. The UI
  /// should say: "Reconnect using the new name/password."
  probablyApplied,
}

abstract class WifiRouterApi {
  Future<void> login({required String username, required String password});
  Future<WifiSettings> readWifi(WifiBand band);
  Future<ApplyOutcome> updateWifi(WifiBand band,
      {String? ssid, String? password});
  Future<void> logout();
}

class RouterException implements Exception {
  final String message;
  final Object? cause;
  RouterException(this.message, [this.cause]);
  @override
  String toString() => '$runtimeType: $message';
}

/// Phone can't reach the router (wrong network, mobile data, timeout...).
class RouterUnreachableException extends RouterException {
  RouterUnreachableException(super.message, [super.cause]);
}

/// Wrong admin username/password.
class InvalidCredentialsException extends RouterException {
  InvalidCredentialsException(super.message);
}

/// Router refused login because someone else is logged in, or it is locked
/// out after too many failures. Tell the user to wait a few minutes.
class SessionConflictException extends RouterException {
  SessionConflictException(super.message);
}

class SessionExpiredException extends RouterException {
  SessionExpiredException(super.message);
}

/// Router answered, but not in the shape we expect (firmware differs).
class UnexpectedResponseException extends RouterException {
  UnexpectedResponseException(super.message);
}

class InvalidInputException extends RouterException {
  InvalidInputException(super.message);
}

// ─────────────────────────────────────────────────────────────────────────────
// 2. Everything firmware-specific lives here. Change data, not logic.
// ─────────────────────────────────────────────────────────────────────────────

class ZteF670Profile {
  const ZteF670Profile({
    // Seen on ZTE Lua-UI firmware; returns <ajax_response_xml_root>TOKEN<...>
    this.loginTokenPath =
        '/function_module/login_module/login_page/logintoken_lua.lua',
    // UNVERIFIED: page that renders the WLAN SSID/security form.
    this.wlanPagePath = '/getpage.lua?pid=1002&nextpage=Localnet_WlanBasic_t.lp',
    // UNVERIFIED: URL the WLAN form is POSTed to (often same as the page).
    this.wlanApplyPath = '/getpage.lua?pid=1002&nextpage=Localnet_WlanBasic_t.lp',
    // UNVERIFIED: SSID instance numbers (commonly 1 = 2.4 GHz, 5 = 5 GHz).
    this.bandInstance = const {WifiBand.ghz24: 1, WifiBand.ghz5: 5},
    // Extra constant fields for the login POST, if the firmware wants any.
    this.extraLoginFields = const {},
    // Extra constant fields for the WLAN apply POST.
    this.extraApplyFields = const {},
  });

  final String loginTokenPath;
  final String wlanPagePath;
  final String wlanApplyPath;
  final Map<WifiBand, int> bandInstance;
  final Map<String, String> extraLoginFields;
  final Map<String, String> extraApplyFields;

  // UNVERIFIED element ids / field names (taken from other ZTE Lua models).
  String ssidInputId(int n) => 'WLANAP_ESSID$n';
  String pskInputId(int n) => 'WLANPSK_KeyPassphrase$n';
  String instId(int n) => 'DEV.WIFI.AP$n';
  String get ssidField => 'ESSID';
  String get pskField => 'KeyPassphrase';
}

// ─────────────────────────────────────────────────────────────────────────────
// 3. Implementation
// ─────────────────────────────────────────────────────────────────────────────

class ZteF670Api implements WifiRouterApi {
  ZteF670Api({
    String host = '192.168.1.1',
    this.profile = const ZteF670Profile(),
    this.timeout = const Duration(seconds: 10),

    /// Wire-level logging for capturing what the real router does.
    /// Passwords are redacted before reaching this callback.
    this.log,
  }) : _base = Uri.parse('http://$host') {
    _http = HttpClient()
      ..connectionTimeout = timeout
      ..autoUncompress = true;
  }

  final ZteF670Profile profile;
  final Duration timeout;
  final void Function(String line)? log;

  final Uri _base;
  late final HttpClient _http;
  final Map<String, String> _cookies = {};

  String? _user;
  String? _pass;

  // ── public API ──────────────────────────────────────────────────────────

  @override
  Future<void> login({required String username, required String password}) =>
      _guard(() async {
        _user = username;
        _pass = password;
        await _doLogin();
      });

  @override
  Future<WifiSettings> readWifi(WifiBand band) => _guard(() => _authed(() async {
        final n = _instance(band);
        final html = await _getPage(profile.wlanPagePath);
        final ssid = _inputValue(html, profile.ssidInputId(n));
        if (ssid == null) {
          throw UnexpectedResponseException(
              'SSID field ${profile.ssidInputId(n)} not found on WLAN page');
        }
        return WifiSettings(
            ssid: ssid, password: _inputValue(html, profile.pskInputId(n)));
      }));

  @override
  Future<ApplyOutcome> updateWifi(WifiBand band,
      {String? ssid, String? password}) async {
    if (ssid == null && password == null) {
      throw InvalidInputException('Nothing to change');
    }
    if (ssid != null) _validateSsid(ssid);
    if (password != null) _validatePassword(password);

    return _guard(() => _authed(() async {
          final n = _instance(band);
          final html = await _getPage(profile.wlanPagePath);

          // Start from the page's own hidden fields (session token, instance
          // ids...) so unknown-but-required fields round-trip, then overlay.
          final form = <String, String>{
            ..._hiddenInputs(html),
            'IF_ACTION': 'Apply',
            '_InstID': profile.instId(n),
            profile.ssidField: ?ssid,
            profile.pskField: ?password,
            ...profile.extraApplyFields,
          };
          final token = _sessionToken(html);
          if (token != null) form.putIfAbsent('_sessionTOKEN', () => token);

          try {
            final r = await _send('POST', profile.wlanApplyPath, form: form);
            if (_looksLoggedOut(r.body)) {
              throw SessionExpiredException('Session lost while applying');
            }
            final err = _tag(r.body, 'IF_ERRORSTR'); // UNVERIFIED marker
            if (err == 'SUCC') return ApplyOutcome.confirmed;
            if (err != null && err.isNotEmpty) {
              throw UnexpectedResponseException('Router rejected change: $err');
            }
            return ApplyOutcome.probablyApplied;
          } on SocketException {
            return ApplyOutcome.probablyApplied; // radio restarted mid-request
          } on TimeoutException {
            return ApplyOutcome.probablyApplied;
          } on HttpException {
            return ApplyOutcome.probablyApplied;
          }
        }));
  }

  @override
  Future<void> logout() async {
    // Routers like this allow ONE admin session; always release it.
    try {
      await _send('POST', '/', form: {
        'IF_LogOff': '1',
        'IF_LanguageSwitch': '',
        'IF_ModeSwitch': '',
      });
    } catch (_) {/* best effort */}
    _cookies.clear();
  }

  void dispose() => _http.close(force: true);

  // ── login flow ──────────────────────────────────────────────────────────

  Future<void> _doLogin() async {
    _cookies.clear();
    await _send('GET', '/'); // establishes initial cookie(s)

    final tokenResp = await _send('GET', profile.loginTokenPath);
    final token = _tag(tokenResp.body, 'ajax_response_xml_root');
    if (token == null || token.isEmpty) {
      throw UnexpectedResponseException('Login token not found');
    }

    final r = await _send('POST', '/', form: {
      'Username': _user!,
      // Observed scheme on ZTE Lua UI: sha256(password + token), hex.
      'Password': _sha256Hex('${_pass!}$token'),
      'action': 'login',
      ...profile.extraLoginFields,
    });

    if (_looksLoggedOut(r.body)) {
      // UNVERIFIED heuristic for "someone else logged in / locked out".
      if (RegExp(r'(already|another|only one|locked|too many)',
              caseSensitive: false)
          .hasMatch(r.body)) {
        throw SessionConflictException('Router busy or locked');
      }
      throw InvalidCredentialsException('Router rejected the credentials');
    }
  }

  Future<T> _authed<T>(Future<T> Function() op) async {
    try {
      return await op();
    } on SessionExpiredException {
      if (_user == null) rethrow;
      await _doLogin();
      return await op();
    }
  }

  Future<String> _getPage(String path) async {
    final r = await _send('GET', path);
    if (_looksLoggedOut(r.body)) {
      throw SessionExpiredException('Not logged in');
    }
    return r.body;
  }

  // ── HTTP plumbing ───────────────────────────────────────────────────────

  Future<_Resp> _send(String method, String path,
      {Map<String, String>? form}) async {
    var uri = _base.resolve(path);
    var m = method;
    var body = form;

    for (var hop = 0; hop < 5; hop++) {
      log?.call('--> $m $uri ${body == null ? '' : _redact(body)}');
      final req = await _http.openUrl(m, uri).timeout(timeout);
      req.followRedirects = false;
      req.headers
        ..set(HttpHeaders.userAgentHeader, 'Mozilla/5.0 (Mobile) WifiHelper')
        ..set(HttpHeaders.refererHeader, _base.toString());
      if (_cookies.isNotEmpty) {
        req.headers.set(HttpHeaders.cookieHeader,
            _cookies.entries.map((e) => '${e.key}=${e.value}').join('; '));
      }
      if (body != null) {
        req.headers.contentType =
            ContentType('application', 'x-www-form-urlencoded', charset: 'utf-8');
        req.write(body.entries
            .map((e) => '${Uri.encodeQueryComponent(e.key)}='
                '${Uri.encodeQueryComponent(e.value)}')
            .join('&'));
      }
      final res = await req.close().timeout(timeout);
      for (final c in res.cookies) {
        _cookies[c.name] = c.value;
      }
      final bytes = await res.fold<List<int>>([], (a, b) => a..addAll(b));
      final text = utf8.decode(bytes, allowMalformed: true);
      log?.call('<-- ${res.statusCode} (${text.length} chars)');

      final loc = res.headers.value(HttpHeaders.locationHeader);
      if (loc != null && res.statusCode >= 300 && res.statusCode < 400) {
        uri = uri.resolve(loc);
        m = 'GET';
        body = null;
        continue;
      }
      return _Resp(res.statusCode, text);
    }
    throw UnexpectedResponseException('Too many redirects');
  }

  Future<T> _guard<T>(Future<T> Function() f) async {
    try {
      return await f();
    } on RouterException {
      rethrow;
    } on SocketException catch (e) {
      throw RouterUnreachableException(
          'Cannot reach router. Are you connected to its Wi-Fi?', e);
    } on TimeoutException catch (e) {
      throw RouterUnreachableException('Router did not respond in time', e);
    } on HandshakeException catch (e) {
      throw UnexpectedResponseException('Unexpected TLS response: $e');
    } on HttpException catch (e) {
      throw RouterUnreachableException('HTTP error: ${e.message}', e);
    }
  }

  // ── parsing helpers (pure functions; easy to unit-test) ────────────────

  int _instance(WifiBand b) {
    final n = profile.bandInstance[b];
    if (n == null) throw InvalidInputException('Band $b not configured');
    return n;
  }

  static bool _looksLoggedOut(String body) =>
      RegExp(r'Frm_(Username|Password|Logintoken)').hasMatch(body);

  static String _sha256Hex(String s) => sha256.convert(utf8.encode(s)).toString();

  /// `<tag>value</tag>` — works for the router's XML-ish ajax replies.
  static String? _tag(String body, String tag) =>
      RegExp('<$tag>(.*?)</$tag>', dotAll: true).firstMatch(body)?.group(1)?.trim();

  static String? _attr(String tag, String name) => RegExp(
          '\\b$name\\s*=\\s*(?:"([^"]*)"|\'([^\']*)\')',
          caseSensitive: false)
      .firstMatch(tag)
      ?.let((m) => m.group(1) ?? m.group(2));

  static String? _inputValue(String html, String id) {
    for (final m in RegExp(r'<input\b[^>]*>', caseSensitive: false)
        .allMatches(html)) {
      final tag = m.group(0)!;
      if (_attr(tag, 'id') == id || _attr(tag, 'name') == id) {
        final v = _attr(tag, 'value');
        return v == null ? null : _unescape(v);
      }
    }
    return null;
  }

  static Map<String, String> _hiddenInputs(String html) {
    final out = <String, String>{};
    for (final m in RegExp(r'<input\b[^>]*>', caseSensitive: false)
        .allMatches(html)) {
      final tag = m.group(0)!;
      if ((_attr(tag, 'type') ?? '').toLowerCase() != 'hidden') continue;
      final name = _attr(tag, 'name') ?? _attr(tag, 'id');
      if (name != null) out[name] = _unescape(_attr(tag, 'value') ?? '');
    }
    return out;
  }

  /// UNVERIFIED: tries the token shapes seen on ZTE firmwares.
  static String? _sessionToken(String html) {
    final hidden = _hiddenInputs(html)['_sessionTOKEN'];
    if (hidden != null && hidden.isNotEmpty) return hidden;
    final js = RegExp(r'''session_token\s*=\s*["']([^"']*)["']''')
        .firstMatch(html)
        ?.group(1);
    if (js != null && js.isNotEmpty) return js;
    final tmp = RegExp(r'''_sessionTmpToken\s*=\s*["']([^"']*)["']''')
        .firstMatch(html)
        ?.group(1);
    return tmp?.replaceAllMapped(RegExp(r'\\x([0-9a-fA-F]{2})'),
        (m) => String.fromCharCode(int.parse(m.group(1)!, radix: 16)));
  }

  static String _unescape(String s) => s
      .replaceAll('&quot;', '"')
      .replaceAll('&#39;', "'")
      .replaceAll('&lt;', '<')
      .replaceAll('&gt;', '>')
      .replaceAll('&amp;', '&');

  static String _redact(Map<String, String> form) => form.entries
      .map((e) => RegExp('pass|psk|key', caseSensitive: false).hasMatch(e.key)
          ? '${e.key}=***'
          : '${e.key}=${e.value}')
      .join('&');

  // ── input validation (WPA2-PSK rules) ───────────────────────────────────

  static void _validateSsid(String s) {
    final len = utf8.encode(s).length;
    if (len < 1 || len > 32) {
      throw InvalidInputException('Wi-Fi name must be 1-32 bytes');
    }
  }

  static void _validatePassword(String p) {
    final isHex64 = RegExp(r'^[0-9a-fA-F]{64}$').hasMatch(p);
    final ok = isHex64 ||
        (p.length >= 8 && p.length <= 63 && RegExp(r'^[\x20-\x7E]+$').hasMatch(p));
    if (!ok) {
      throw InvalidInputException(
          'Password must be 8-63 printable ASCII characters');
    }
  }
}

class _Resp {
  final int status;
  final String body;
  _Resp(this.status, this.body);
}

extension _Let<T> on T {
  R let<R>(R Function(T) f) => f(this);
}

// ─────────────────────────────────────────────────────────────────────────────
// 4. Fake implementation — build and demo the whole UI without a router.
// ─────────────────────────────────────────────────────────────────────────────

class FakeWifiRouterApi implements WifiRouterApi {
  FakeWifiRouterApi({this.validUser = 'admin', this.validPass = 'admin'});
  final String validUser, validPass;
  bool _in = false;
  final _data = {
    WifiBand.ghz24: WifiSettings(ssid: 'HomeWiFi', password: 'password123'),
    WifiBand.ghz5: WifiSettings(ssid: 'HomeWiFi-5G', password: 'password123'),
  };

  @override
  Future<void> login({required String username, required String password}) async {
    await Future<void>.delayed(const Duration(milliseconds: 500));
    if (username != validUser || password != validPass) {
      throw InvalidCredentialsException('Wrong username or password');
    }
    _in = true;
  }

  @override
  Future<WifiSettings> readWifi(WifiBand band) async {
    if (!_in) throw SessionExpiredException('Not logged in');
    return _data[band]!;
  }

  @override
  Future<ApplyOutcome> updateWifi(WifiBand band,
      {String? ssid, String? password}) async {
    if (!_in) throw SessionExpiredException('Not logged in');
    final cur = _data[band]!;
    _data[band] = WifiSettings(
        ssid: ssid ?? cur.ssid, password: password ?? cur.password);
    return ApplyOutcome.probablyApplied;
  }

  @override
  Future<void> logout() async => _in = false;
}