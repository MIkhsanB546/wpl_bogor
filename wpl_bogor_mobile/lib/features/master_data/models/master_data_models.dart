class TarifFasilitas {
  const TarifFasilitas({
    required this.id,
    required this.nama,
    required this.harga,
    required this.satuan,
  });

  final int id;
  final String nama;
  final int harga;
  final String satuan;

  factory TarifFasilitas.fromJson(Map<String, dynamic> json) {
    return TarifFasilitas(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nama: json['nama']?.toString() ?? '',
      harga: (json['harga'] as num?)?.toInt() ?? 0,
      satuan: json['satuan']?.toString() ?? 'orang',
    );
  }

  Map<String, dynamic> toJson() {
    return <String, dynamic>{
      'id': id,
      'nama': nama,
      'harga': harga,
      'satuan': satuan,
    };
  }
}

class Fasilitas {
  const Fasilitas({
    required this.id,
    required this.nama,
    required this.slug,
    required this.tarif,
    required this.hargaMulai,
    this.deskripsi,
  });

  final int id;
  final String nama;
  final String slug;
  final String? deskripsi;
  final List<TarifFasilitas> tarif;
  final int hargaMulai;

  bool get berbayar => tarif.isNotEmpty;

  factory Fasilitas.fromJson(Map<String, dynamic> json) {
    final rawTarif = json['tarif'];

    return Fasilitas(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nama: json['nama']?.toString() ?? '',
      slug: json['slug']?.toString() ?? '',
      deskripsi: json['deskripsi']?.toString(),
      tarif: rawTarif is List
          ? rawTarif
                .whereType<Map>()
                .map(
                  (item) =>
                      TarifFasilitas.fromJson(item.cast<String, dynamic>()),
                )
                .toList()
          : <TarifFasilitas>[],
      hargaMulai: (json['harga_mulai'] as num?)?.toInt() ?? 0,
    );
  }

  Map<String, dynamic> toJson() {
    return <String, dynamic>{
      'id': id,
      'nama': nama,
      'slug': slug,
      'deskripsi': deskripsi,
      'tarif': tarif.map((item) => item.toJson()).toList(),
      'harga_mulai': hargaMulai,
    };
  }
}

class Kontak {
  const Kontak({
    required this.whatsapp,
    required this.email,
    required this.instagram,
    this.hargaSnack = 0,
  });

  final String whatsapp;
  final String email;
  final String instagram;
  final int hargaSnack;

  factory Kontak.fromJson(Map<String, dynamic> json) {
    return Kontak(
      whatsapp: json['whatsapp']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      instagram: json['instagram']?.toString() ?? '',
      hargaSnack: (json['harga_snack'] as num?)?.toInt() ?? 0,
    );
  }
}
