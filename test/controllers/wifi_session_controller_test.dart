import 'package:flutter_test/flutter_test.dart';

import 'package:my_app/controllers/wifi_session_controller.dart';
import 'package:my_app/data/wifi_router.dart';
import 'package:my_app/services/credential_store.dart';

class _RejectingRouter extends FakeWifiRouterApi {
  _RejectingRouter(this.error);
  final Object error;

  @override
  Future<void> login({required String username, required String password}) =>
      Future.error(error);
}

void main() {
  test('loads both Wi-Fi bands', () async {
    final controller = WifiSessionController(
      credentialStore: InMemoryCredentialStore(),
      routerFactory: FakeWifiRouterApi.new,
      demoMode: true,
    );
    addTearDown(controller.dispose);

    await controller.initialize();

    expect(controller.connected, isTrue);
    expect(controller.settingsByBand[WifiBand.ghz24]!.ssid, 'HomeWiFi');
    expect(controller.settingsByBand[WifiBand.ghz5]!.ssid, 'HomeWiFi-5G');
  });

  test('shows reconnect guidance after a save', () async {
    final controller = WifiSessionController(
      credentialStore: InMemoryCredentialStore(),
      routerFactory: FakeWifiRouterApi.new,
      demoMode: true,
    );
    addTearDown(controller.dispose);
    await controller.initialize();

    await controller.saveBand(
      WifiBand.ghz24,
      name: 'NewHomeWiFi',
      password: 'password123',
    );

    expect(controller.bannerKind, StatusBannerKind.success);
    expect(controller.bannerMessage, contains('reconnect using the new name'));
    expect(controller.settingsByBand[WifiBand.ghz24]!.ssid, 'NewHomeWiFi');
  });

  test('shows friendly message for wrong router details', () async {
    final controller = WifiSessionController(
      credentialStore: InMemoryCredentialStore(),
      routerFactory: () => _RejectingRouter(
        InvalidCredentialsException('Wrong username or password'),
      ),
    );
    addTearDown(controller.dispose);

    await controller.initialize();

    expect(controller.bannerKind, StatusBannerKind.error);
    expect(controller.bannerMessage, contains('internet technician'));
  });

  test('saves technician credentials and reconnects', () async {
    final store = InMemoryCredentialStore();
    final controller = WifiSessionController(
      credentialStore: store,
      routerFactory: FakeWifiRouterApi.new,
      demoMode: true,
    );
    addTearDown(controller.dispose);
    await controller.initialize();

    await controller.saveCredentials(
      const AdminCredentials(username: 'tech', password: 'secret123'),
    );

    expect((await store.load()).username, 'tech');
    expect(controller.credentials.password, 'secret123');
    expect(controller.connected, isTrue);
  });
}
