import '../../../core/network/api_client.dart';
import '../models/master_data_models.dart';

class MasterDataRepository {
  MasterDataRepository(this._client);

  final ApiClient _client;

  Future<List<Fasilitas>> ambilFasilitas() async {
    final response = await _client.get('/fasilitas');
    final data = response['data'];

    if (data is! List) {
      return <Fasilitas>[];
    }

    return data
        .whereType<Map>()
        .map((item) => Fasilitas.fromJson(item.cast<String, dynamic>()))
        .toList();
  }

  Future<Kontak> ambilKontak() async {
    final response = await _client.get('/pengaturan/kontak');
    final data = response['data'];

    if (data is Map) {
      return Kontak.fromJson(data.cast<String, dynamic>());
    }

    return const Kontak(whatsapp: '', email: '', instagram: '');
  }
}
