class AppConfig {
  const AppConfig._();

  /// Untuk emulator Android, 10.0.2.2 mengarah ke localhost mesin host.
  /// Untuk perangkat fisik, jalankan:
  /// flutter run --dart-define=API_BASE_URL=http://IP_LAN:8000/api/v1
  static const String apiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000/api/v1',
  );

  static const String appName = 'WPL Bogor';
}
