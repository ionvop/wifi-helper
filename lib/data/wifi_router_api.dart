/// Friendly, router-agnostic contract used by the app UI.
library;

enum WifiBand { ghz24, ghz5 }

class WifiSettings {
  final String ssid;

  /// May be null if the router doesn't expose the current password.
  final String? password;

  const WifiSettings({required this.ssid, this.password});
}

enum ApplyOutcome {
  /// Router explicitly reported success.
  confirmed,

  /// Request was sent, but the router (or the phone's Wi-Fi link) dropped
  /// before a verdict. Normal when the change restarts the radio.
  probablyApplied,
}

abstract class WifiRouterApi {
  Future<void> login({required String username, required String password});
  Future<WifiSettings> readWifi(WifiBand band);
  Future<ApplyOutcome> updateWifi(WifiBand band,
      {String? ssid, String? password});
  Future<void> logout();

  /// Releases any resources held by the router client.
  void dispose();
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
