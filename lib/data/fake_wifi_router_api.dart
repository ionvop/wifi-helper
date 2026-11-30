import 'wifi_router_api.dart';

/// Fake router used by demo mode and tests.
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

  @override
  void dispose() {}
}
