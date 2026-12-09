import '../../../core/utils/formatters.dart';

class PemesananFasilitas {
  const PemesananFasilitas({
    required this.id,
    required this.namaFasilitas,
    required this.hargaSatuan,
    required this.subtotal,
    this.fasilitasId,
    this.tarifFasilitasId,
    this.namaTarif,
  });

  final int id;
  final int? fasilitasId;
  final String namaFasilitas;
  final int? tarifFasilitasId;
  final String? namaTarif;
  final int hargaSatuan;
  final int subtotal;

  factory PemesananFasilitas.fromJson(Map<String, dynamic> json) {
    return PemesananFasilitas(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fasilitasId: (json['fasilitas_id'] as num?)?.toInt(),
      namaFasilitas: json['nama_fasilitas']?.toString() ?? '',
      tarifFasilitasId: (json['tarif_fasilitas_id'] as num?)?.toInt(),
      namaTarif: json['nama_tarif']?.toString(),
      hargaSatuan: (json['harga_satuan'] as num?)?.toInt() ?? 0,
      subtotal: (json['subtotal'] as num?)?.toInt() ?? 0,
    );
  }
}

class AlternatifJadwal {
  const AlternatifJadwal({
    required this.id,
    required this.tanggal,
    required this.status,
    required this.statusLabel,
    this.catatan,
    this.dijawabPada,
  });

  final int id;
  final DateTime? tanggal;
  final String status;
  final String statusLabel;
  final String? catatan;
  final DateTime? dijawabPada;

  bool get ditawarkan => status == 'ditawarkan';
  bool get diterima => status == 'diterima';

  factory AlternatifJadwal.fromJson(Map<String, dynamic> json) {
    return AlternatifJadwal(
      id: (json['id'] as num?)?.toInt() ?? 0,
      tanggal: parseTanggal(json['tanggal']?.toString()),
      status: json['status']?.toString() ?? '',
      statusLabel: json['status_label']?.toString() ?? '',
      catatan: json['catatan']?.toString(),
      dijawabPada: parseTanggal(json['dijawab_pada']?.toString()),
    );
  }
}

class Pembayaran {
  const Pembayaran({
    required this.id,
    required this.jumlah,
    required this.metode,
    required this.metodeLabel,
    this.dibayarPada,
    this.catatan,
    this.dicatatOleh,
  });

  final int id;
  final int jumlah;
  final String metode;
  final String metodeLabel;
  final DateTime? dibayarPada;
  final String? catatan;
  final String? dicatatOleh;

  factory Pembayaran.fromJson(Map<String, dynamic> json) {
    return Pembayaran(
      id: (json['id'] as num?)?.toInt() ?? 0,
      jumlah: (json['jumlah'] as num?)?.toInt() ?? 0,
      metode: json['metode']?.toString() ?? 'tunai',
      metodeLabel: json['metode_label']?.toString() ?? 'Tunai',
      dibayarPada: parseTanggal(json['dibayar_pada']?.toString()),
      catatan: json['catatan']?.toString(),
      dicatatOleh: json['dicatat_oleh']?.toString(),
    );
  }
}

class RiwayatPemesanan {
  const RiwayatPemesanan({
    required this.id,
    required this.statusBaruLabel,
    this.statusLamaLabel,
    this.statusPembayaranLamaLabel,
    this.statusPembayaranBaruLabel,
    this.tanggalLama,
    this.tanggalBaru,
    this.catatan,
    this.oleh,
    this.dibuatPada,
  });

  final int id;
  final String? statusLamaLabel;
  final String statusBaruLabel;
  final String? statusPembayaranLamaLabel;
  final String? statusPembayaranBaruLabel;
  final DateTime? tanggalLama;
  final DateTime? tanggalBaru;
  final String? catatan;
  final String? oleh;
  final DateTime? dibuatPada;

  factory RiwayatPemesanan.fromJson(Map<String, dynamic> json) {
    return RiwayatPemesanan(
      id: (json['id'] as num?)?.toInt() ?? 0,
      statusLamaLabel: json['status_lama_label']?.toString(),
      statusBaruLabel: json['status_baru_label']?.toString() ?? '',
      statusPembayaranLamaLabel: json['status_pembayaran_lama_label']
          ?.toString(),
      statusPembayaranBaruLabel: json['status_pembayaran_baru_label']
          ?.toString(),
      tanggalLama: parseTanggal(json['tanggal_lama']?.toString()),
      tanggalBaru: parseTanggal(json['tanggal_baru']?.toString()),
      catatan: json['catatan']?.toString(),
      oleh: json['oleh']?.toString(),
      dibuatPada: parseTanggal(json['dibuat_pada']?.toString()),
    );
  }
}

class Pemesanan {
  const Pemesanan({
    required this.id,
    required this.kodePemesanan,
    required this.namaKelompok,
    required this.jenisKelompok,
    required this.jumlahAnak,
    required this.jumlahDewasa,
    required this.jumlahPeserta,
    required this.jumlahSnack,
    required this.hargaSnack,
    required this.subtotalSnack,
    required this.status,
    required this.statusLabel,
    required this.statusPembayaran,
    required this.statusPembayaranLabel,
    required this.totalHarga,
    required this.fasilitas,
    required this.alternatifJadwal,
    required this.riwayat,
    this.tanggalKunjungan,
    this.catatan,
    this.pembayaran,
    this.dibuatPada,
  });

  final int id;
  final String? kodePemesanan;
  final String namaKelompok;
  final String jenisKelompok;
  final DateTime? tanggalKunjungan;
  final int jumlahAnak;
  final int jumlahDewasa;
  final int jumlahPeserta;
  final int jumlahSnack;
  final int hargaSnack;
  final int subtotalSnack;
  final String? catatan;
  final String status;
  final String statusLabel;
  final String statusPembayaran;
  final String statusPembayaranLabel;
  final int totalHarga;
  final List<PemesananFasilitas> fasilitas;
  final List<AlternatifJadwal> alternatifJadwal;
  final List<RiwayatPemesanan> riwayat;
  final Pembayaran? pembayaran;
  final DateTime? dibuatPada;

  bool get bisaDibatalkan =>
      status == 'menunggu_persetujuan' ||
      status == 'menunggu_konfirmasi_alternatif';

  bool get menungguKonfirmasiAlternatif =>
      status == 'menunggu_konfirmasi_alternatif';

  List<AlternatifJadwal> get alternatifDitawarkan =>
      alternatifJadwal.where((item) => item.ditawarkan).toList();

  factory Pemesanan.fromJson(Map<String, dynamic> json) {
    final rawFasilitas = json['fasilitas'];
    final rawAlternatif = json['alternatif_jadwal'];
    final rawRiwayat = json['riwayat'];
    final rawPembayaran = json['pembayaran'];

    return Pemesanan(
      id: (json['id'] as num?)?.toInt() ?? 0,
      kodePemesanan: json['kode_pemesanan']?.toString(),
      namaKelompok: json['nama_kelompok']?.toString() ?? '',
      jenisKelompok: json['jenis_kelompok']?.toString() ?? '',
      tanggalKunjungan: parseTanggal(json['tanggal_kunjungan']?.toString()),
      jumlahAnak: (json['jumlah_anak'] as num?)?.toInt() ?? 0,
      jumlahDewasa: (json['jumlah_dewasa'] as num?)?.toInt() ?? 0,
      jumlahPeserta: (json['jumlah_peserta'] as num?)?.toInt() ?? 0,
      jumlahSnack: (json['jumlah_snack'] as num?)?.toInt() ?? 0,
      hargaSnack: (json['harga_snack'] as num?)?.toInt() ?? 0,
      subtotalSnack: (json['subtotal_snack'] as num?)?.toInt() ?? 0,
      catatan: json['catatan']?.toString(),
      status: json['status']?.toString() ?? '',
      statusLabel: json['status_label']?.toString() ?? '',
      statusPembayaran: json['status_pembayaran']?.toString() ?? '',
      statusPembayaranLabel: json['status_pembayaran_label']?.toString() ?? '',
      totalHarga: (json['total_harga'] as num?)?.toInt() ?? 0,
      fasilitas: rawFasilitas is List
          ? rawFasilitas
                .whereType<Map>()
                .map(
                  (item) =>
                      PemesananFasilitas.fromJson(item.cast<String, dynamic>()),
                )
                .toList()
          : <PemesananFasilitas>[],
      alternatifJadwal: rawAlternatif is List
          ? rawAlternatif
                .whereType<Map>()
                .map(
                  (item) =>
                      AlternatifJadwal.fromJson(item.cast<String, dynamic>()),
                )
                .toList()
          : <AlternatifJadwal>[],
      riwayat: rawRiwayat is List
          ? rawRiwayat
                .whereType<Map>()
                .map(
                  (item) =>
                      RiwayatPemesanan.fromJson(item.cast<String, dynamic>()),
                )
                .toList()
          : <RiwayatPemesanan>[],
      pembayaran: rawPembayaran is Map
          ? Pembayaran.fromJson(rawPembayaran.cast<String, dynamic>())
          : null,
      dibuatPada: parseTanggal(json['dibuat_pada']?.toString()),
    );
  }
}
