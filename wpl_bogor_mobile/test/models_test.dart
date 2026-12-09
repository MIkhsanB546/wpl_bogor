import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:wpl_bogor_mobile/core/utils/formatters.dart';
import 'package:wpl_bogor_mobile/features/master_data/models/master_data_models.dart';
import 'package:wpl_bogor_mobile/features/pemesanan/models/pemesanan_models.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('id_ID');
  });

  group('formatter', () {
    test('memformat rupiah tanpa desimal', () {
      expect(formatRupiah(75000), contains('75.000'));
      expect(formatRupiah(0), contains('0'));
    });

    test('memformat tanggal dalam bahasa Indonesia', () {
      expect(formatTanggal(DateTime(2026, 12, 4)), '4 Desember 2026');
      expect(formatTanggal(null), '-');
    });

    test('mengurai tanggal ISO', () {
      final tanggal = parseTanggal('2026-12-04');

      expect(tanggal?.year, 2026);
      expect(tanggal?.month, 12);
      expect(tanggal?.day, 4);
      expect(parseTanggal(null), isNull);
      expect(parseTanggal('bukan tanggal'), isNull);
    });

    test('menormalkan nomor WhatsApp ke format internasional', () {
      expect(nomorWhatsapp('0812-3456-7890'), '6281234567890');
      expect(nomorWhatsapp('+62 812 3456 7890'), '6281234567890');
      expect(nomorWhatsapp('6281234567890'), '6281234567890');
    });
  });

  group('Fasilitas', () {
    test('mengurai fasilitas beserta tarif', () {
      final fasilitas = Fasilitas.fromJson(<String, dynamic>{
        'id': 1,
        'nama': 'Tour Galeri',
        'slug': 'tour-galeri',
        'deskripsi': 'Tur galeri',
        'harga_mulai': 15000,
        'tarif': <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 10,
            'nama': 'Tanpa Pemandu',
            'harga': 15000,
            'satuan': 'orang',
          },
          <String, dynamic>{
            'id': 11,
            'nama': 'Dengan Pemandu',
            'harga': 25000,
            'satuan': 'orang',
          },
        ],
      });

      expect(fasilitas.nama, 'Tour Galeri');
      expect(fasilitas.berbayar, isTrue);
      expect(fasilitas.tarif, hasLength(2));
      expect(fasilitas.tarif.last.harga, 25000);
      expect(fasilitas.hargaMulai, 15000);
    });

    test('fasilitas tanpa tarif dianggap gratis', () {
      final fasilitas = Fasilitas.fromJson(<String, dynamic>{
        'id': 2,
        'nama': 'Ruang Baca',
        'slug': 'ruang-baca',
        'harga_mulai': 0,
      });

      expect(fasilitas.berbayar, isFalse);
      expect(fasilitas.tarif, isEmpty);
    });
  });

  group('Kontak', () {
    test('mengurai harga snack dari pengaturan publik', () {
      final kontak = Kontak.fromJson(<String, dynamic>{
        'whatsapp': '628123',
        'email': 'info@example.com',
        'instagram': '@wplbogor',
        'harga_snack': 5000,
      });

      expect(kontak.whatsapp, '628123');
      expect(kontak.hargaSnack, 5000);
    });
  });

  group('Pemesanan', () {
    Map<String, dynamic> contohJson() {
      return <String, dynamic>{
        'id': 7,
        'kode_pemesanan': 'WPL-2026-0007',
        'nama_kelompok': 'SD Negeri 1 Bogor',
        'jenis_kelompok': 'Sekolah',
        'tanggal_kunjungan': '2026-12-10',
        'jumlah_anak': 20,
        'jumlah_dewasa': 4,
        'jumlah_peserta': 24,
        'jumlah_snack': 20,
        'harga_snack': 5000,
        'subtotal_snack': 100000,
        'catatan': 'Membawa rombongan besar.',
        'status': 'disetujui',
        'status_label': 'Disetujui',
        'status_pembayaran': 'lunas',
        'status_pembayaran_label': 'Lunas',
        'total_harga': 600000,
        'fasilitas': <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 1,
            'fasilitas_id': 1,
            'nama_fasilitas': 'Tour Galeri',
            'tarif_fasilitas_id': 11,
            'nama_tarif': 'Dengan Pemandu',
            'harga_satuan': 25000,
            'subtotal': 600000,
          },
        ],
        'alternatif_jadwal': <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 3,
            'tanggal': '2026-12-11',
            'status': 'diterima',
            'status_label': 'Diterima',
            'catatan': 'Jadwal pengganti.',
            'dijawab_pada': '2026-12-04T11:00:00+07:00',
          },
        ],
        'riwayat': <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 1,
            'status_lama_label': 'Menunggu Persetujuan',
            'status_baru_label': 'Disetujui',
            'status_pembayaran_lama_label': 'Belum Dibayar',
            'status_pembayaran_baru_label': 'Lunas',
            'catatan': 'Disetujui admin.',
            'oleh': 'admin',
            'dibuat_pada': '2026-12-04T10:00:00+07:00',
          },
        ],
        'pembayaran': <String, dynamic>{
          'id': 2,
          'jumlah': 600000,
          'metode': 'tunai',
          'metode_label': 'Tunai',
          'dibayar_pada': '2026-12-10T09:00:00+07:00',
          'catatan': 'Dibayar di loket.',
          'dicatat_oleh': 'admin',
        },
        'dibuat_pada': '2026-12-04T10:00:00+07:00',
      };
    }

    test('mengurai detail pemesanan lengkap', () {
      final pemesanan = Pemesanan.fromJson(contohJson());

      expect(pemesanan.id, 7);
      expect(pemesanan.kodePemesanan, 'WPL-2026-0007');
      expect(pemesanan.jumlahPeserta, 24);
      expect(pemesanan.jumlahSnack, 20);
      expect(pemesanan.hargaSnack, 5000);
      expect(pemesanan.subtotalSnack, 100000);
      expect(pemesanan.tanggalKunjungan, DateTime(2026, 12, 10));
      expect(pemesanan.fasilitas, hasLength(1));
      expect(pemesanan.fasilitas.first.namaTarif, 'Dengan Pemandu');
      expect(pemesanan.totalHarga, 600000);
      expect(pemesanan.pembayaran?.metode, 'tunai');
      expect(pemesanan.pembayaran?.dicatatOleh, 'admin');
      expect(pemesanan.riwayat.single.statusPembayaranBaruLabel, 'Lunas');
      expect(pemesanan.alternatifJadwal.single.status, 'diterima');
      expect(pemesanan.bisaDibatalkan, isFalse);
    });

    test('pemesanan menunggu persetujuan bisa dibatalkan', () {
      final json = contohJson()
        ..['status'] = 'menunggu_persetujuan'
        ..['status_label'] = 'Menunggu Persetujuan'
        ..['pembayaran'] = null;

      final pemesanan = Pemesanan.fromJson(json);

      expect(pemesanan.bisaDibatalkan, isTrue);
      expect(pemesanan.menungguKonfirmasiAlternatif, isFalse);
      expect(pemesanan.pembayaran, isNull);
    });

    test('hanya alternatif berstatus ditawarkan yang dapat dipilih', () {
      final json = contohJson()
        ..['status'] = 'menunggu_konfirmasi_alternatif'
        ..['alternatif_jadwal'] = <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 4,
            'tanggal': '2026-12-12',
            'status': 'ditawarkan',
            'status_label': 'Ditawarkan',
          },
          <String, dynamic>{
            'id': 5,
            'tanggal': '2026-12-13',
            'status': 'ditolak',
            'status_label': 'Ditolak',
          },
        ];

      final pemesanan = Pemesanan.fromJson(json);

      expect(pemesanan.menungguKonfirmasiAlternatif, isTrue);
      expect(pemesanan.alternatifDitawarkan, hasLength(1));
      expect(pemesanan.alternatifDitawarkan.single.id, 4);
    });
  });
}
