import 'package:flutter/foundation.dart';

import '../data/wifi_router.dart';
import '../services/credential_store.dart';

enum StatusBannerKind { none, loading, success, info, error }

/// Router factory so tests can inject a fake implementation.
typedef RouterFactory = WifiRouterApi Function();

class WifiSessionController extends ChangeNotifier {
  WifiSessionController({
    required this._credentialStore,
    RouterFactory? routerFactory,
    this._demoMode = false,
  }) : _routerFactory = routerFactory ?? _defaultRouterFactory;

  static WifiRouterApi _defaultRouterFactory() => ZteF670Api();

  final CredentialStore _credentialStore;
  final RouterFactory _routerFactory;

  WifiRouterApi? _router;
  AdminCredentials _credentials = AdminCredentials.defaultCredentials;
  final Map<WifiBand, WifiSettings> _settingsByBand = {};

  bool _initializing = false;
  bool _busy = false;
  bool _connected = false;
  bool _demoMode;
  StatusBannerKind _bannerKind = StatusBannerKind.none;
  String _bannerMessage = '';

  bool get initializing => _initializing;
  bool get busy => _busy;
  bool get connected => _connected;
  bool get demoMode => _demoMode;
  AdminCredentials get credentials => _credentials;
  Map<WifiBand, WifiSettings> get settingsByBand =>
      Map.unmodifiable(_settingsByBand);
  StatusBannerKind get bannerKind => _bannerKind;
  String get bannerMessage => _bannerMessage;

  Future<void> initialize() async {
    if (_initializing || _busy) return;
    _initializing = true;
    _setBanner(StatusBannerKind.loading, 'Getting your Wi-Fi details...');
    _safeNotify();

    try {
      _credentials = await _credentialStore.load();
      await _connect();
    } catch (error) {
      _setBanner(StatusBannerKind.error, _friendlyMessage(error));
    } finally {
      _initializing = false;
      _safeNotify();
    }
  }

  Future<void> retryConnection() async {
    await _releaseRouter();
    await initialize();
  }

  Future<void> saveBand(
    WifiBand band, {
    required String name,
    required String password,
  }) async {
    if (_busy || _initializing) return;
    if (_router == null || !_connected) {
      _setBanner(StatusBannerKind.error,
          'We are not connected to your router yet. Please try again.');
      _safeNotify();
      return;
    }

    final trimmedName = name.trim();
    final localError = _validateLocally(trimmedName, password);
    if (localError != null) {
      _setBanner(StatusBannerKind.error, localError);
      _safeNotify();
      return;
    }

    _busy = true;
    _setBanner(StatusBannerKind.loading, 'Saving your changes...');
    _safeNotify();

    try {
      final outcome = await _router!.updateWifi(
        band,
        ssid: trimmedName,
        password: password,
      );
      _settingsByBand[band] = WifiSettings(ssid: trimmedName, password: password);
      _setBanner(
        StatusBannerKind.success,
        outcome == ApplyOutcome.confirmed
            ? 'Saved. Your Wi-Fi details have been updated.'
            : 'Saved. If this phone was connected to that Wi-Fi, reconnect '
                'using the new name or password.',
      );
    } catch (error) {
      _setBanner(StatusBannerKind.error, _friendlyMessage(error));
    } finally {
      _busy = false;
      _safeNotify();
    }
  }

  Future<void> saveCredentials(AdminCredentials value) async {
    if (_busy || _initializing) return;
    _busy = true;
    _setBanner(StatusBannerKind.loading, 'Checking those details...');
    _safeNotify();

    try {
      await _credentialStore.save(value);
      _credentials = value;
      await _releaseRouter();
      await _connect();
      if (_bannerKind != StatusBannerKind.error) {
        _setBanner(StatusBannerKind.success,
            'Details saved. Your Wi-Fi is ready to use.');
      }
    } catch (error) {
      _setBanner(StatusBannerKind.error, _friendlyMessage(error));
    } finally {
      _busy = false;
      _safeNotify();
    }
  }

  Future<void> setDemoMode(bool enabled) async {
    if (_busy || _initializing || enabled == _demoMode) return;
    _demoMode = enabled;
    await _releaseRouter();
    await initialize();
    if (_bannerKind != StatusBannerKind.error) {
      _setBanner(
        StatusBannerKind.info,
        enabled
            ? 'Demo mode is on. You are looking at example Wi-Fi details.'
            : 'Demo mode is off. You are looking at your real Wi-Fi details.',
      );
      _safeNotify();
    }
  }

  Future<void> logout() async {
    await _releaseRouter();
    _connected = false;
    _settingsByBand.clear();
    _safeNotify();
  }

  @override
  void dispose() {
    _router?.dispose();
    _router = null;
    super.dispose();
  }

  Future<void> _connect() async {
    _router = _demoMode
        ? FakeWifiRouterApi(
            validUser: _credentials.username,
            validPass: _credentials.password,
          )
        : _routerFactory();
    await _router!.login(
      username: _credentials.username,
      password: _credentials.password,
    );

    final ghz24 = await _router!.readWifi(WifiBand.ghz24);
    final ghz5 = await _router!.readWifi(WifiBand.ghz5);
    _settingsByBand
      ..clear()
      ..[WifiBand.ghz24] = ghz24
      ..[WifiBand.ghz5] = ghz5;
    _connected = true;
    _setBanner(StatusBannerKind.none, '');
    _safeNotify();
  }

  Future<void> _releaseRouter() async {
    final router = _router;
    _router = null;
    _connected = false;
    if (router == null) return;
    try {
      await router.logout();
    } catch (_) {/* best effort */}
    router.dispose();
  }

  void _setBanner(StatusBannerKind kind, String message) {
    _bannerKind = kind;
    _bannerMessage = message;
  }

  void _safeNotify() {
    if (!hasListeners) return;
    notifyListeners();
  }

  String? _validateLocally(String name, String password) {
    if (name.isEmpty) return 'Please enter a Wi-Fi name.';
    if (name.length > 32) return 'Use 1 to 32 characters for the Wi-Fi name.';
    if (password.isEmpty) return 'Please enter a Wi-Fi password.';
    if (password.length < 8 || password.length > 63) {
      return 'Use 8 to 63 characters for the Wi-Fi password.';
    }
    return null;
  }

  String _friendlyMessage(Object error) {
    if (error is InvalidInputException) return error.message;
    if (error is RouterUnreachableException) {
      return 'We could not reach your router. Make sure this phone is '
          'connected to your home Wi-Fi, then try again.';
    }
    if (error is InvalidCredentialsException) {
      return 'Those router details did not work. Please ask your internet '
          'technician to check them.';
    }
    if (error is SessionConflictException) {
      return 'The router is busy right now. Please wait a few minutes and '
          'try again.';
    }
    if (error is UnexpectedResponseException) {
      return 'We could not read your router settings. Please try again, or '
          'ask your technician if it keeps happening.';
    }
    if (error is SessionExpiredException) {
      return 'Your connection to the router ended. Please try again.';
    }
    return 'Something went wrong. Please try again.';
  }
}
