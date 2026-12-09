import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../data/pemesanan_repository.dart';
import '../models/pemesanan_models.dart';

class PemesananProvider extends ChangeNotifier {
  PemesananProvider(this._repository);

  final PemesananRepository _repository;

  List<Pemesanan> _daftar = <Pemesanan>[];
  String? _filterStatus;
  bool _isLoading = false;
  bool _isLoadingLagi = false;
  bool _sudahDimuat = false;
  String? _errorDaftar;
  int _halaman = 1;
  int _lastPage = 1;
  int _total = 0;

  Pemesanan? _detail;
  int? _detailId;
  bool _isLoadingDetail = false;
  String? _errorDetail;

  bool _isLoadingAksi = false;
  String? _errorAksi;

  List<Pemesanan> get daftar => _daftar;
  String? get filterStatus => _filterStatus;
  bool get isLoading => _isLoading;
  bool get isLoadingLagi => _isLoadingLagi;
  bool get sudahDimuat => _sudahDimuat;
  String? get errorDaftar => _errorDaftar;
  int get total => _total;
  bool get punyaHalamanLagi => _halaman < _lastPage;

  Pemesanan? get detail => _detail;
  bool get isLoadingDetail => _isLoadingDetail;
  String? get errorDetail => _errorDetail;

  bool get isLoadingAksi => _isLoadingAksi;
  String? get errorAksi => _errorAksi;

  Future<void> muat({bool paksa = false}) async {
    if (_isLoading) {
      return;
    }

    if (_sudahDimuat && !paksa) {
      return;
    }

    _isLoading = true;
    _errorDaftar = null;
    notifyListeners();

    try {
      final halaman = await _repository.ambilDaftar(
        status: _filterStatus,
        halaman: 1,
      );

      _daftar = halaman.items;
      _halaman = halaman.currentPage;
      _lastPage = halaman.lastPage;
      _total = halaman.total;
      _sudahDimuat = true;
    } on ApiException catch (error) {
      _errorDaftar = error.message;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Future<void> muatLagi() async {
    if (_isLoading || _isLoadingLagi || !punyaHalamanLagi) {
      return;
    }

    _isLoadingLagi = true;
    notifyListeners();

    try {
      final halaman = await _repository.ambilDaftar(
        status: _filterStatus,
        halaman: _halaman + 1,
      );

      _daftar = <Pemesanan>[..._daftar, ...halaman.items];
      _halaman = halaman.currentPage;
      _lastPage = halaman.lastPage;
      _total = halaman.total;
    } on ApiException catch (error) {
      _errorDaftar = error.message;
    } finally {
      _isLoadingLagi = false;
      notifyListeners();
    }
  }

  Future<void> ubahFilter(String? status) async {
    if (_filterStatus == status) {
      return;
    }

    _filterStatus = status;
    await muat(paksa: true);
  }

  Future<Pemesanan?> buat(Map<String, dynamic> payload) async {
    _isLoadingAksi = true;
    _errorAksi = null;
    notifyListeners();

    try {
      final pemesanan = await _repository.buat(payload);

      _daftar = <Pemesanan>[
        pemesanan,
        ..._daftar.where((item) => item.id != pemesanan.id),
      ];
      _total += 1;
      _sudahDimuat = true;

      return pemesanan;
    } on ApiException catch (error) {
      _errorAksi = error.firstError ?? error.message;

      return null;
    } finally {
      _isLoadingAksi = false;
      notifyListeners();
    }
  }

  Future<void> muatDetail(int id, {bool paksa = false}) async {
    if (_isLoadingDetail) {
      return;
    }

    if (!paksa && _detailId == id && _detail != null) {
      return;
    }

    _detailId = id;
    _isLoadingDetail = true;
    _errorDetail = null;

    if (_detail?.id != id) {
      _detail = null;
    }

    notifyListeners();

    try {
      _detail = await _repository.detail(id);
    } on ApiException catch (error) {
      _errorDetail = error.message;
    } finally {
      _isLoadingDetail = false;
      notifyListeners();
    }
  }

  Future<bool> batalkan(int id, {String? alasan}) async {
    return _jalankanAksi(() => _repository.batalkan(id, alasan: alasan));
  }

  Future<bool> terimaAlternatif(int pemesananId, int alternatifId) async {
    return _jalankanAksi(
      () => _repository.terimaAlternatif(pemesananId, alternatifId),
    );
  }

  Future<bool> tolakAlternatif(int pemesananId, {String? alasan}) async {
    return _jalankanAksi(
      () => _repository.tolakAlternatif(pemesananId, alasan: alasan),
    );
  }

  void reset() {
    _daftar = <Pemesanan>[];
    _filterStatus = null;
    _isLoading = false;
    _isLoadingLagi = false;
    _sudahDimuat = false;
    _errorDaftar = null;
    _halaman = 1;
    _lastPage = 1;
    _total = 0;
    _detail = null;
    _detailId = null;
    _isLoadingDetail = false;
    _errorDetail = null;
    _isLoadingAksi = false;
    _errorAksi = null;
    notifyListeners();
  }

  void clearErrorAksi() {
    _errorAksi = null;
    notifyListeners();
  }

  Future<bool> _jalankanAksi(Future<Pemesanan> Function() aksi) async {
    _isLoadingAksi = true;
    _errorAksi = null;
    notifyListeners();

    try {
      final pemesanan = await aksi();

      _detail = pemesanan;
      _detailId = pemesanan.id;
      _gantiDiDaftar(pemesanan);

      return true;
    } on ApiException catch (error) {
      _errorAksi = error.firstError ?? error.message;

      return false;
    } finally {
      _isLoadingAksi = false;
      notifyListeners();
    }
  }

  void _gantiDiDaftar(Pemesanan pemesanan) {
    final indeks = _daftar.indexWhere((item) => item.id == pemesanan.id);

    if (indeks < 0) {
      return;
    }

    final salinan = <Pemesanan>[..._daftar];
    salinan[indeks] = pemesanan;
    _daftar = salinan;
  }
}
