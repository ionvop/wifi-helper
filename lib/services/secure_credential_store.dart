import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'credential_store.dart';

/// Stores router login details in the platform's secure keychain/keystore.
class SecureCredentialStore implements CredentialStore {
  SecureCredentialStore({FlutterSecureStorage? storage})
      : _storage = storage ?? const FlutterSecureStorage();

  static const _usernameKey = 'zte_f670.admin.username';
  static const _passwordKey = 'zte_f670.admin.password';

  final FlutterSecureStorage _storage;

  @override
  Future<AdminCredentials> load() async {
    final values = await _storage.readAll();
    final username = values[_usernameKey];
    final password = values[_passwordKey];
    if (username == null || password == null) {
      return AdminCredentials.defaultCredentials;
    }
    return AdminCredentials(username: username, password: password);
  }

  @override
  Future<void> save(AdminCredentials credentials) async {
    await _storage.write(key: _usernameKey, value: credentials.username);
    await _storage.write(key: _passwordKey, value: credentials.password);
  }

  @override
  Future<void> clear() async {
    await _storage.delete(key: _usernameKey);
    await _storage.delete(key: _passwordKey);
  }
}
