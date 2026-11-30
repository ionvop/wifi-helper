import 'package:flutter/material.dart';

import 'controllers/wifi_session_controller.dart';
import 'pages/wifi_settings_page.dart';
import 'services/credential_store.dart';
import 'services/secure_credential_store.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const MyApp());
}

class MyApp extends StatefulWidget {
  const MyApp({
    super.key,
    this._credentialStore,
    this._routerFactory,
    this._demoMode = false,
  });

  final CredentialStore? _credentialStore;
  final RouterFactory? _routerFactory;
  final bool _demoMode;

  @override
  State<MyApp> createState() => _MyAppState();
}

class _MyAppState extends State<MyApp> with WidgetsBindingObserver {
  late final WifiSessionController _controller;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _controller = WifiSessionController(
      credentialStore: widget._credentialStore ?? SecureCredentialStore(),
      routerFactory: widget._routerFactory,
      demoMode: widget._demoMode,
    );
    _controller.initialize();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused ||
        state == AppLifecycleState.detached) {
      _controller.logout();
    } else if (state == AppLifecycleState.resumed &&
        !_controller.connected) {
      _controller.initialize();
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Wi-Fi Helper',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(seedColor: Colors.teal),
        useMaterial3: true,
      ),
      home: WifiSettingsPage(controller: _controller),
    );
  }
}
