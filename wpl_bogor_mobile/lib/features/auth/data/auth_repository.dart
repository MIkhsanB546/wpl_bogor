import '../../../core/network/api_client.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/storage/token_storage.dart';
import '../models/user.dart';

class AuthResult {
  const AuthResult({required this.user, required this.token});

  final User user;
  final String token;
}

class AuthRepository {
  AuthRepository({required ApiClient client, required TokenStorage storage})
    : _client = client,
      _storage = storage;

  final ApiClient _client;
  final TokenStorage _storage;

  Future<AuthResult> login({
    required String email,
    required String password,
  }) async {
    final response = await _client.post(
      '/auth/login',
      data: <String, dynamic>{'email': email, 'password': password},
    );

    return _simpanSesi(response);
  }

  Future<AuthResult> register({
    required String nama,
    required String email,
    required String password,
    required String passwordConfirmation,
    String? nomorTelepon,
  }) async {
    final response = await _client.post(
      '/auth/register',
      data: <String, dynamic>{
        'nama': nama,
        'email': email,
        'password': password,
        'password_confirmation': passwordConfirmation,
        'nomor_telepon': nomorTelepon,
      },
    );

    return _simpanSesi(response);
  }

  Future<User?> currentUser() async {
    final token = await _storage.read();

    if (token == null || token.isEmpty) {
      return null;
    }

    try {
      final response = await _client.get('/profil');

      return User.fromJson(_bacaData(response));
    } on ApiException catch (error) {
      if (error.isUnauthorized) {
        await _storage.clear();
      }

      rethrow;
    }
  }

  Future<User> updateProfile({
    required String nama,
    required String email,
    String? nomorTelepon,
    String? currentPassword,
  }) async {
    final data = <String, dynamic>{
      'nama': nama,
      'email': email,
      'nomor_telepon': nomorTelepon,
    };

    if (currentPassword != null && currentPassword.isNotEmpty) {
      data['current_password'] = currentPassword;
    }

    final response = await _client.put('/profil', data: data);

    return User.fromJson(_bacaData(response));
  }

  Future<void> changePassword({
    required String currentPassword,
    required String password,
    required String passwordConfirmation,
  }) async {
    await _client.put(
      '/profil/kata-sandi',
      data: <String, dynamic>{
        'current_password': currentPassword,
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );
  }

  Future<void> deleteAccount(String password) async {
    await _client.delete(
      '/profil',
      data: <String, dynamic>{'password': password},
    );

    await _storage.clear();
  }

  Future<void> logout() async {
    try {
      await _client.post('/auth/logout');
    } on ApiException {
      // Token tetap dihapus walau server tidak dapat dihubungi.
    } finally {
      await _storage.clear();
    }
  }

  Future<AuthResult> _simpanSesi(Map<String, dynamic> response) async {
    final data = _bacaData(response);
    final token = data['token']?.toString() ?? '';
    final user = User.fromJson(
      (data['user'] as Map?)?.cast<String, dynamic>() ?? <String, dynamic>{},
    );

    await _storage.write(token);

    return AuthResult(user: user, token: token);
  }

  Map<String, dynamic> _bacaData(Map<String, dynamic> response) {
    final data = response['data'];

    if (data is Map<String, dynamic>) {
      return data;
    }

    if (data is Map) {
      return Map<String, dynamic>.from(data);
    }

    return <String, dynamic>{};
  }
}
