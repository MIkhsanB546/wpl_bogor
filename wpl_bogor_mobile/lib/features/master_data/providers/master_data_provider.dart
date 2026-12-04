import 'package:flutter/foundation.dart';

import '../../../core/network/api_exception.dart';
import '../data/master_data_repository.dart';
import '../models/master_data_models.dart';

class MasterDataProvider extends ChangeNotifier {
  MasterDataProvider(this._repository);

  final MasterDataRepository _repository;

  List<Fasilitas> _fasilitas = <Fasilitas>[];
  Kontak? _kontak;
  bool _isLoading = false;
  bool _sudahDimuat = false;
  String? _errorMessage;

  List<Fasilitas> get fasilitas => _fasilitas;
  Kontak? get kontak => _kontak;
  bool get isLoading => _isLoading;
  bool get sudahDimuat => _sudahDimuat;
  String? get errorMessage => _errorMessage;

  Future<void> load({bool paksa = false}) async {
    if (_isLoading) {
      return;
    }

    if (_sudahDimuat && !paksa) {
      return;
    }

    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final hasil = await Future.wait<Object>(<Future<Object>>[
        _repository.ambilFasilitas(),
        _repository.ambilKontak(),
      ]);

      _fasilitas = hasil[0] as List<Fasilitas>;
      _kontak = hasil[1] as Kontak;
      _sudahDimuat = true;
    } on ApiException catch (error) {
      _errorMessage = error.message;
    } finally {
      _isLoading = false;
      notifyListeners();
    }
  }

  Fasilitas? fasilitasById(int id) {
    for (final item in _fasilitas) {
      if (item.id == id) {
        return item;
      }
    }

    return null;
  }
}
