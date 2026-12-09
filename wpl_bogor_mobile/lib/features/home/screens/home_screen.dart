import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/config/app_config.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/brand_mark.dart';
import '../../../core/widgets/status_badge.dart';
import '../../auth/providers/auth_provider.dart';
import '../../master_data/models/master_data_models.dart';
import '../../master_data/providers/master_data_provider.dart';
import '../../pemesanan/models/pemesanan_models.dart';
import '../../pemesanan/providers/pemesanan_provider.dart';
import '../../pemesanan/screens/pemesanan_detail_screen.dart';
import '../../pemesanan/screens/pemesanan_form_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key, this.onBukaPemesanan});

  final VoidCallback? onBukaPemesanan;

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        context.read<MasterDataProvider>().load();
        context.read<PemesananProvider>().muat(paksa: true);
      }
    });
  }

  Future<void> _bukaForm() async {
    final hasil = await Navigator.of(context).push<Pemesanan>(
      MaterialPageRoute<Pemesanan>(builder: (_) => const PemesananFormScreen()),
    );

    if (!mounted || hasil == null) {
      return;
    }

    final provider = context.read<PemesananProvider>();
    await provider.muat(paksa: true);

    if (!mounted) {
      return;
    }

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          'Pemesanan ${hasil.kodePemesanan ?? ''} berhasil dikirim.',
        ),
      ),
    );

    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => PemesananDetailScreen(id: hasil.id),
      ),
    );
  }

  Future<void> _bukaTautan(Uri uri) async {
    var berhasil = false;

    try {
      berhasil = await launchUrl(uri, mode: LaunchMode.externalApplication);
    } on Exception {
      berhasil = false;
    }

    if (!berhasil && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Tautan tidak dapat dibuka.')),
      );
    }
  }

  Future<void> _muatUlang() async {
    await Future.wait<void>(<Future<void>>[
      context.read<MasterDataProvider>().load(paksa: true),
      context.read<PemesananProvider>().muat(paksa: true),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final masterData = context.watch<MasterDataProvider>();
    final pesanan = context.watch<PemesananProvider>();
    final nama = auth.user?.nama ?? 'Pengunjung';

    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: <Widget>[
            const BrandMark(size: 34),
            const SizedBox(width: 10),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  AppConfig.appName,
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.2,
                  ),
                ),
                Text(
                  'Bogor Library & Gallery',
                  style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    color: AppTheme.muted,
                    fontSize: 11,
                  ),
                ),
              ],
            ),
          ],
        ),
        actions: <Widget>[
          IconButton(
            onPressed: _muatUlang,
            icon: const Icon(Icons.refresh_rounded),
            tooltip: 'Muat ulang',
          ),
          const SizedBox(width: 4),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _muatUlang,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
          children: <Widget>[
            _sapaan(nama, masterData, pesanan),
            if (masterData.errorMessage != null &&
                masterData.fasilitas.isEmpty) ...<Widget>[
              const SizedBox(height: 12),
              _kartuError(masterData),
            ],
            if (pesanan.daftar.isNotEmpty) ...<Widget>[
              const SizedBox(height: 22),
              SectionHeader(
                title: 'Pemesanan Terbaru',
                action: widget.onBukaPemesanan == null
                    ? null
                    : TextButton(
                        onPressed: widget.onBukaPemesanan,
                        child: const Text('Lihat semua'),
                      ),
              ),
              const SizedBox(height: 10),
              _kartuPemesananTerbaru(pesanan.daftar.first),
            ],
            const SizedBox(height: 24),
            const SectionHeader(
              title: 'Fasilitas Kunjungan',
              subtitle:
                  'Fasilitas yang dapat dipilih saat mengajukan kunjungan.',
            ),
            const SizedBox(height: 12),
            _bagianFasilitas(masterData),
            const SizedBox(height: 24),
            const SectionHeader(
              title: 'Alur Pemesanan',
              subtitle: 'Proses singkat dari pengajuan hingga kunjungan.',
            ),
            const SizedBox(height: 12),
            _kartuAlur(),
            const SizedBox(height: 24),
            const SectionHeader(
              title: 'Hubungi Pengelola',
              subtitle: 'Butuh bantuan atau ingin mengubah jadwal?',
            ),
            const SizedBox(height: 12),
            _kartuKontak(masterData.kontak),
          ],
        ),
      ),
    );
  }

  Widget _sapaan(
    String nama,
    MasterDataProvider masterData,
    PemesananProvider pesanan,
  ) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: AppTheme.heroGradient,
        borderRadius: BorderRadius.circular(24),
        boxShadow: <BoxShadow>[
          BoxShadow(
            color: AppTheme.primary.withValues(alpha: 0.18),
            blurRadius: 24,
            offset: const Offset(0, 12),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Expanded(
                child: Text(
                  'Halo, $nama',
                  style: Theme.of(context).textTheme.titleLarge?.copyWith(
                    color: Colors.white,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.3,
                  ),
                ),
              ),
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  Icons.waving_hand_rounded,
                  color: Colors.white,
                  size: 20,
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            'Rencanakan kunjungan kelompok ke Bogor Library & Gallery. '
            'Ajukan jadwal, pilih fasilitas, lalu pantau persetujuannya.',
            style: Theme.of(context).textTheme.bodySmall?.copyWith(
              color: Colors.white.withValues(alpha: 0.78),
              height: 1.5,
            ),
          ),
          const SizedBox(height: 18),
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
              onPressed: _bukaForm,
              icon: const Icon(Icons.add_rounded, size: 19),
              label: const Text('Ajukan Kunjungan'),
              style: FilledButton.styleFrom(
                backgroundColor: Colors.white,
                foregroundColor: AppTheme.primary,
              ),
            ),
          ),
          if (widget.onBukaPemesanan != null) ...<Widget>[
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton(
                onPressed: widget.onBukaPemesanan,
                style: OutlinedButton.styleFrom(
                  foregroundColor: Colors.white,
                  side: BorderSide(color: Colors.white.withValues(alpha: 0.5)),
                ),
                child: const Text('Pemesanan Saya'),
              ),
            ),
          ],
          const SizedBox(height: 18),
          Row(
            children: <Widget>[
              Expanded(
                child: _statHero(
                  ikon: Icons.event_note_rounded,
                  label: 'Pemesanan',
                  nilai: '${pesanan.total}',
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _statHero(
                  ikon: Icons.apartment_rounded,
                  label: 'Fasilitas',
                  nilai: '${masterData.fasilitas.length}',
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _statHero({
    required IconData ikon,
    required String label,
    required String nilai,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white.withValues(alpha: 0.12)),
      ),
      child: Row(
        children: <Widget>[
          Icon(ikon, color: Colors.white, size: 18),
          const SizedBox(width: 8),
          Text(
            nilai,
            style: const TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w800,
              fontSize: 16,
            ),
          ),
          const SizedBox(width: 5),
          Expanded(
            child: Text(
              label,
              style: TextStyle(
                color: Colors.white.withValues(alpha: 0.68),
                fontSize: 11,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuPemesananTerbaru(Pemesanan pesanan) {
    return Card(
      child: InkWell(
        onTap: () {
          Navigator.of(context).push(
            MaterialPageRoute<void>(
              builder: (_) => PemesananDetailScreen(id: pesanan.id),
            ),
          );
        },
        borderRadius: BorderRadius.circular(20),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Row(
                children: <Widget>[
                  Expanded(
                    child: Text(
                      pesanan.kodePemesanan ?? '-',
                      style: Theme.of(
                        context,
                      ).textTheme.labelLarge?.copyWith(color: AppTheme.muted),
                    ),
                  ),
                  StatusBadge(
                    label: pesanan.statusLabel,
                    color: warnaStatusPemesanan(pesanan.status),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                pesanan.namaKelompok,
                style: Theme.of(
                  context,
                ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 6),
              Row(
                children: <Widget>[
                  const Icon(
                    Icons.calendar_month_rounded,
                    size: 16,
                    color: AppTheme.muted,
                  ),
                  const SizedBox(width: 6),
                  Text(
                    formatTanggal(pesanan.tanggalKunjungan),
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                  const SizedBox(width: 14),
                  const Icon(
                    Icons.groups_rounded,
                    size: 16,
                    color: AppTheme.muted,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    '${pesanan.jumlahPeserta} peserta',
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                  const Spacer(),
                  const Icon(
                    Icons.chevron_right_rounded,
                    color: Color(0xFF94A3B8),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _kartuKontak(Kontak? kontak) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Row(
              children: <Widget>[
                const SoftIconBox(icon: Icons.support_agent_rounded),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    'Tim pengelola siap membantu',
                    style: Theme.of(context).textTheme.titleSmall?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              'Hubungi kami untuk pertanyaan seputar jadwal, fasilitas, '
              'atau perubahan kunjungan.',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: AppTheme.muted,
                height: 1.5,
              ),
            ),
            const SizedBox(height: 13),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: <Widget>[
                if (kontak != null && kontak.whatsapp.isNotEmpty)
                  _tombolKontak(
                    Icons.chat_rounded,
                    'WhatsApp',
                    () => _bukaTautan(
                      Uri.parse(
                        'https://wa.me/${nomorWhatsapp(kontak.whatsapp)}',
                      ),
                    ),
                  ),
                if (kontak != null && kontak.email.isNotEmpty)
                  _tombolKontak(
                    Icons.mail_rounded,
                    'Email',
                    () =>
                        _bukaTautan(Uri(scheme: 'mailto', path: kontak.email)),
                  ),
                if (kontak != null && kontak.instagram.isNotEmpty)
                  _tombolKontak(
                    Icons.camera_alt_rounded,
                    'Instagram',
                    () => _bukaTautan(
                      Uri.parse(
                        'https://instagram.com/'
                        '${kontak.instagram.replaceAll('@', '')}',
                      ),
                    ),
                  ),
                if (kontak == null ||
                    (kontak.whatsapp.isEmpty &&
                        kontak.email.isEmpty &&
                        kontak.instagram.isEmpty))
                  Text(
                    'Kontak belum tersedia.',
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _tombolKontak(IconData ikon, String label, VoidCallback aksi) {
    return ActionChip(
      avatar: Icon(ikon, size: 17),
      label: Text(label),
      onPressed: aksi,
    );
  }

  Widget _bagianFasilitas(MasterDataProvider masterData) {
    if (masterData.fasilitas.isEmpty && !masterData.isLoading) {
      return const Card(
        child: Padding(
          padding: EdgeInsets.all(18),
          child: Text('Belum ada fasilitas yang dipublikasikan.'),
        ),
      );
    }

    return Column(
      children: masterData.fasilitas
          .map(
            (fasilitas) => Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: _kartuFasilitas(fasilitas),
            ),
          )
          .toList(),
    );
  }

  Widget _kartuFasilitas(Fasilitas fasilitas) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Row(
              children: <Widget>[
                const SoftIconBox(icon: Icons.apartment_rounded),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        fasilitas.nama,
                        style: const TextStyle(
                          fontWeight: FontWeight.w700,
                          fontSize: 15,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        fasilitas.berbayar
                            ? 'Mulai ${formatRupiah(fasilitas.hargaMulai)} / orang'
                            : 'Gratis',
                        style: Theme.of(context).textTheme.bodySmall?.copyWith(
                          color: AppTheme.primary,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                ),
                Icon(
                  fasilitas.berbayar
                      ? Icons.confirmation_number_outlined
                      : Icons.check_circle_outline_rounded,
                  color: AppTheme.primary.withValues(alpha: 0.6),
                ),
              ],
            ),
            if (fasilitas.deskripsi != null &&
                fasilitas.deskripsi!.isNotEmpty) ...<Widget>[
              const SizedBox(height: 10),
              Text(
                fasilitas.deskripsi!,
                style: Theme.of(context).textTheme.bodySmall?.copyWith(
                  color: AppTheme.muted,
                  height: 1.5,
                ),
              ),
            ],
            if (fasilitas.tarif.isNotEmpty) ...<Widget>[
              const SizedBox(height: 11),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: fasilitas.tarif.map((tarif) {
                  return Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 9,
                      vertical: 5,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF1F5F9),
                      borderRadius: BorderRadius.circular(999),
                    ),
                    child: Text(
                      '${tarif.nama}: ${formatRupiah(tarif.harga)}',
                      style: const TextStyle(
                        fontSize: 11,
                        color: Color(0xFF475569),
                      ),
                    ),
                  );
                }).toList(),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _kartuAlur() {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          children: <Widget>[
            _langkah(
              '1',
              'Ajukan jadwal dan data kelompok.',
              Icons.edit_calendar_rounded,
            ),
            _langkah(
              '2',
              'Admin memeriksa ketersediaan jadwal.',
              Icons.fact_check_rounded,
            ),
            _langkah(
              '3',
              'Setujui jadwal alternatif bila ditawarkan.',
              Icons.swap_horiz_rounded,
            ),
            _langkah(
              '4',
              'Setelah disetujui, bayar tunai di lokasi.',
              Icons.payments_rounded,
              terakhir: true,
            ),
          ],
        ),
      ),
    );
  }

  Widget _langkah(
    String nomor,
    String teks,
    IconData ikon, {
    bool terakhir = false,
  }) {
    return Padding(
      padding: EdgeInsets.only(bottom: terakhir ? 0 : 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Container(
            width: 30,
            height: 30,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: AppTheme.softBlue,
              borderRadius: BorderRadius.circular(9),
            ),
            child: Text(
              nomor,
              style: const TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w800,
                color: AppTheme.primary,
              ),
            ),
          ),
          const SizedBox(width: 11),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(top: 5),
              child: Text(
                teks,
                style: Theme.of(context).textTheme.bodySmall?.copyWith(
                  color: const Color(0xFF475569),
                  height: 1.4,
                ),
              ),
            ),
          ),
          const SizedBox(width: 8),
          Icon(ikon, size: 18, color: AppTheme.primary.withValues(alpha: 0.45)),
        ],
      ),
    );
  }

  Widget _kartuError(MasterDataProvider masterData) {
    return Card(
      color: const Color(0xFFFFF1F2),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          children: <Widget>[
            const Icon(Icons.cloud_off_rounded, color: AppTheme.danger),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                masterData.errorMessage!,
                style: Theme.of(context).textTheme.bodySmall,
              ),
            ),
            TextButton(
              onPressed: () => masterData.load(paksa: true),
              child: const Text('Coba'),
            ),
          ],
        ),
      ),
    );
  }
}
