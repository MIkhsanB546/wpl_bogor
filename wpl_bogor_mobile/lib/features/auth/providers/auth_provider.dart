import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../data/auth_repository.dart';
import '../models/user.dart';

class AuthProvider extends ChangeNotifier {
  AuthProvider(this._repository);

  final AuthRepository _repository;

  User? _user;
  bool _isInitializing = true;
  bool _isLoading = false;
  String? _errorMessage;

  User? get user => _user;
  bool get isAuthenticated => _user != null;
  bool get isInitializing => _isInitializing;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;

  Future<void> init() async {
    _isInitializing = true;
    notifyListeners();

    try {
      _user = await _repository.currentUser();
    } on ApiException catch (error) {
      _errorMessage = error.message;
      _user = null;
    } finally {
      _isInitializing = false;
      notifyListeners();
    }
  }

  Future<bool> login({
    required String email,
    required String password,
  }) async {
    return _jalankan(
      () => _repository.login(email: email, password: password),
    );
  }

  Future<bool> register({
    required String nama,
    required String email,
    required String password,
    required String passwordConfirmation,
    String? nomorTelepon,
  }) async {
    return _jalankan(
      () => _repository.register(
        nama: nama,
        email: email,
        password: password,
        passwordConfirmation: passwordConfirmation,
        nomorTelepon: nomorTelepon,
      ),
    );
  }

  Future<bool> updateProfile({
    required String nama,
    String? nomorTelepon,
  }) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      _user = await _repository.updateProfile(
        nama: nama,
        nomorTelepon: nomorTelepon,
      );

      return true;
    } on ApiException catch (error) {
      _errorMessage = error.firstError ?? error.message;

      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> logout() async {
    _isLoading = true;
    notifyListeners();

    await _repository.logout();

    _user = null;
    _isLoading = false;
    _errorMessage = null;
    notifyListeners();
  }

  void clearError() {
    _errorMessage = null;
    notifyListeners();
  }

  Future<bool> _jalankan(Future<AuthResult> Function() aksi) async {
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final result = await aksi();
      _user = result.user;

      return true;
    } on ApiException catch (error) {
      _errorMessage = error.firstError ?? error.message;

      return false;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }
}
