import '../../../core/network/api_client.dart';
import '../models/pemesanan_models.dart';

class PemesananPage {
  const PemesananPage({
    required this.items,
    required this.currentPage,
    required this.lastPage,
    required this.total,
  });

  final List<Pemesanan> items;
  final int currentPage;
  final int lastPage;
  final int total;
}

class PemesananRepository {
  PemesananRepository(this._client);

  final ApiClient _client;

  Future<PemesananPage> ambilDaftar({
    String? status,
    int halaman = 1,
  }) async {
    final response = await _client.get(
      '/pemesanan',
      query: <String, dynamic>{
        'page': halaman,
        if (status != null && status.isNotEmpty) 'status': status,
      },
    );

    final rawData = response['data'];
    final meta = response['meta'];
    final items = rawData is List
        ? rawData
            .whereType<Map>()
            .map((item) => Pemesanan.fromJson(item.cast<String, dynamic>()))
            .toList()
        : <Pemesanan>[];

    if (meta is Map) {
      return PemesananPage(
        items: items,
        currentPage: (meta['current_page'] as num?)?.toInt() ?? halaman,
        lastPage: (meta['last_page'] as num?)?.toInt() ?? halaman,
        total: (meta['total'] as num?)?.toInt() ?? items.length,
      );
    }

    return PemesananPage(
      items: items,
      currentPage: halaman,
      lastPage: halaman,
      total: items.length,
    );
  }

  Future<Pemesanan> buat(Map<String, dynamic> payload) async {
    final response = await _client.post('/pemesanan', data: payload);

    return Pemesanan.fromJson(_bacaData(response));
  }

  Future<Pemesanan> detail(int id) async {
    final response = await _client.get('/pemesanan/$id');

    return Pemesanan.fromJson(_bacaData(response));
  }

  Future<Pemesanan> batalkan(int id, {String? alasan}) async {
    final response = await _client.post(
      '/pemesanan/$id/batalkan',
      data: <String, dynamic>{'alasan': alasan},
    );

    return Pemesanan.fromJson(_bacaData(response));
  }

  Future<Pemesanan> terimaAlternatif(int pemesananId, int alternatifId) async {
    final response = await _client.post(
      '/pemesanan/$pemesananId/alternatif/$alternatifId/terima',
    );

    return Pemesanan.fromJson(_bacaData(response));
  }

  Future<Pemesanan> tolakAlternatif(int pemesananId, {String? alasan}) async {
    final response = await _client.post(
      '/pemesanan/$pemesananId/alternatif/tolak',
      data: <String, dynamic>{'alasan': alasan},
    );

    return Pemesanan.fromJson(_bacaData(response));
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
