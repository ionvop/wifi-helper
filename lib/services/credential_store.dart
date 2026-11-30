/// Router login details. Defaults match the common factory settings.
class AdminCredentials {
  const AdminCredentials({required this.username, required this.password});

  static const defaultCredentials =
      AdminCredentials(username: 'admin', password: 'admin');

  final String username;
  final String password;

  AdminCredentials copyWith({String? username, String? password}) =>
      AdminCredentials(
        username: username ?? this.username,
        password: password ?? this.password,
      );

  @override
  bool operator ==(Object other) =>
      other is AdminCredentials &&
      other.username == username &&
      other.password == password;

  @override
  int get hashCode => Object.hash(username, password);
}

/// Storage for the technician-configured router login details.
abstract class CredentialStore {
  Future<AdminCredentials> load();
  Future<void> save(AdminCredentials credentials);
  Future<void> clear();
}

/// In-memory store for tests and demo mode.
class InMemoryCredentialStore implements CredentialStore {
  InMemoryCredentialStore([this._credentials = AdminCredentials.defaultCredentials]);

  AdminCredentials _credentials;

  @override
  Future<AdminCredentials> load() async => _credentials;

  @override
  Future<void> save(AdminCredentials credentials) async =>
      _credentials = credentials;

  @override
  Future<void> clear() async =>
      _credentials = AdminCredentials.defaultCredentials;
}
