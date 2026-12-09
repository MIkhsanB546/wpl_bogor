import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/config/app_config.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/brand_mark.dart';
import '../../auth/screens/login_screen.dart';
import '../../auth/screens/register_screen.dart';
import '../../master_data/models/master_data_models.dart';
import '../../master_data/providers/master_data_provider.dart';

class LandingScreen extends StatefulWidget {
  const LandingScreen({super.key});

  @override
  State<LandingScreen> createState() => _LandingScreenState();
}

class _LandingScreenState extends State<LandingScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        context.read<MasterDataProvider>().load();
      }
    });
  }

  Future<void> _masuk() async {
    await Navigator.of(
      context,
    ).push<bool>(MaterialPageRoute<bool>(builder: (_) => const LoginScreen()));
  }

  Future<void> _daftar() async {
    await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(builder: (_) => const RegisterScreen()),
    );
  }

  Future<void> _ajukanKunjungan() async {
    await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => const LoginScreen(lanjutKePemesanan: true),
      ),
    );
  }

  Future<void> _muatUlang() async {
    await context.read<MasterDataProvider>().load(paksa: true);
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

  @override
  Widget build(BuildContext context) {
    final masterData = context.watch<MasterDataProvider>();

    return Scaffold(
      body: RefreshIndicator(
        onRefresh: _muatUlang,
        edgeOffset: MediaQuery.paddingOf(context).top + 8,
        child: ListView(
          padding: EdgeInsets.zero,
          physics: const AlwaysScrollableScrollPhysics(),
          children: <Widget>[
            _hero(context),
            Padding(
              padding: const EdgeInsets.fromLTRB(20, 28, 20, 40),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  const SectionHeader(
                    title: 'Jelajahi Bogor Library & Gallery',
                    subtitle:
                        'Ruang publik untuk belajar, membaca, dan menikmati '
                        'karya kreatif warga Kota Bogor.',
                  ),
                  const SizedBox(height: 16),
                  _kartuTentang(
                    ikon: Icons.menu_book_rounded,
                    judul: 'Perpustakaan Kota Bogor',
                    deskripsi:
                        'Koleksi buku, ruang baca yang nyaman, dan program '
                        'literasi untuk anak, pelajar, serta masyarakat umum.',
                    label: const <String>[
                      'Koleksi buku',
                      'Ruang baca',
                      'Program literasi',
                    ],
                  ),
                  const SizedBox(height: 12),
                  _kartuTentang(
                    ikon: Icons.palette_rounded,
                    judul: 'Galeri Kota Bogor',
                    deskripsi:
                        'Ruang pameran seni, budaya, dan karya kreatif '
                        'komunitas yang terbuka untuk dikunjungi bersama.',
                    label: const <String>[
                      'Pameran',
                      'Seni & budaya',
                      'Ruang kreatif',
                    ],
                  ),
                  const SizedBox(height: 30),
                  SectionHeader(
                    title: 'Fasilitas Kunjungan',
                    subtitle:
                        'Pilih fasilitas saat mengajukan kunjungan kelompok.',
                    action: masterData.isLoading
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : null,
                  ),
                  const SizedBox(height: 14),
                  _bagianFasilitas(masterData),
                  const SizedBox(height: 30),
                  const SectionHeader(
                    title: 'Cara Mengajukan',
                    subtitle:
                        'Empat langkah sederhana sebelum kunjungan kelompok '
                        'Anda berlangsung.',
                  ),
                  const SizedBox(height: 14),
                  _kartuAlur(),
                  const SizedBox(height: 30),
                  const SectionHeader(
                    title: 'Hubungi Pengelola',
                    subtitle:
                        'Butuh bantuan? Tim pengelola siap membantu rencana '
                        'kunjungan Anda.',
                  ),
                  const SizedBox(height: 14),
                  _kartuKontak(masterData.kontak),
                  const SizedBox(height: 30),
                  _ajakanAkhir(),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _hero(BuildContext context) {
    final topPadding = MediaQuery.paddingOf(context).top;

    return Container(
      decoration: const BoxDecoration(
        gradient: AppTheme.heroGradient,
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(32)),
      ),
      child: Stack(
        children: <Widget>[
          Positioned(
            top: -60,
            right: -50,
            child: _lingkaran(200, Colors.white.withValues(alpha: 0.07)),
          ),
          Positioned(
            bottom: 40,
            left: -70,
            child: _lingkaran(180, Colors.white.withValues(alpha: 0.05)),
          ),
          Positioned(
            top: 150,
            right: 28,
            child: _lingkaran(72, Colors.white.withValues(alpha: 0.06)),
          ),
          Padding(
            padding: EdgeInsets.fromLTRB(20, topPadding + 12, 20, 26),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    const BrandMark(size: 42, onDark: true),
                    const SizedBox(width: 11),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            AppConfig.appName,
                            style: Theme.of(context).textTheme.titleMedium
                                ?.copyWith(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w800,
                                  letterSpacing: -0.2,
                                ),
                          ),
                          Text(
                            'Bogor Library & Gallery',
                            style: Theme.of(context).textTheme.bodySmall
                                ?.copyWith(
                                  color: Colors.white.withValues(alpha: 0.7),
                                  fontSize: 11,
                                ),
                          ),
                        ],
                      ),
                    ),
                    TextButton(
                      onPressed: _masuk,
                      style: TextButton.styleFrom(
                        foregroundColor: Colors.white,
                        backgroundColor: Colors.white.withValues(alpha: 0.12),
                        padding: const EdgeInsets.symmetric(
                          horizontal: 14,
                          vertical: 8,
                        ),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(999),
                        ),
                      ),
                      child: const Text('Masuk'),
                    ),
                  ],
                ),
                const SizedBox(height: 32),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 11,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(999),
                    border: Border.all(
                      color: Colors.white.withValues(alpha: 0.18),
                    ),
                  ),
                  child: const Text(
                    'KUNJUNGAN KELOMPOK',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 10,
                      fontWeight: FontWeight.w700,
                      letterSpacing: 1.2,
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                Text(
                  'Belajar, berkarya,\ndan bertumbuh bersama.',
                  style: Theme.of(context).textTheme.headlineMedium?.copyWith(
                    color: Colors.white,
                    fontWeight: FontWeight.w800,
                    height: 1.15,
                    letterSpacing: -0.6,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  'Bogor Library & Gallery membuka ruang bagi sekolah, '
                  'komunitas, dan keluarga untuk belajar, berkunjung, dan '
                  'menikmati galeri Kota Bogor.',
                  style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                    color: Colors.white.withValues(alpha: 0.78),
                    height: 1.55,
                  ),
                ),
                const SizedBox(height: 22),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton.icon(
                    onPressed: _ajukanKunjungan,
                    icon: const Icon(Icons.arrow_forward_rounded, size: 19),
                    label: const Text('Ajukan Kunjungan'),
                    style: FilledButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: AppTheme.primary,
                      minimumSize: const Size.fromHeight(50),
                    ),
                  ),
                ),
                const SizedBox(height: 10),
                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton(
                    onPressed: _daftar,
                    style: OutlinedButton.styleFrom(
                      foregroundColor: Colors.white,
                      side: BorderSide(
                        color: Colors.white.withValues(alpha: 0.5),
                      ),
                      minimumSize: const Size.fromHeight(50),
                    ),
                    child: const Text('Daftar Akun'),
                  ),
                ),
                const SizedBox(height: 12),
                Row(
                  children: <Widget>[
                    Icon(
                      Icons.lock_outline_rounded,
                      size: 14,
                      color: Colors.white.withValues(alpha: 0.66),
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        'Wajib masuk untuk mengajukan pemesanan WPL.',
                        style: Theme.of(context).textTheme.bodySmall?.copyWith(
                          color: Colors.white.withValues(alpha: 0.66),
                          fontSize: 11,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 24),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 14,
                    vertical: 16,
                  ),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(18),
                    border: Border.all(
                      color: Colors.white.withValues(alpha: 0.14),
                    ),
                  ),
                  child: const Row(
                    children: <Widget>[
                      Expanded(
                        child: _HighlightHero(
                          ikon: Icons.menu_book_rounded,
                          label: 'Perpustakaan',
                        ),
                      ),
                      _GarisHero(),
                      Expanded(
                        child: _HighlightHero(
                          ikon: Icons.palette_rounded,
                          label: 'Galeri',
                        ),
                      ),
                      _GarisHero(),
                      Expanded(
                        child: _HighlightHero(
                          ikon: Icons.groups_rounded,
                          label: 'Kunjungan',
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _lingkaran(double ukuran, Color warna) {
    return Container(
      width: ukuran,
      height: ukuran,
      decoration: BoxDecoration(color: warna, shape: BoxShape.circle),
    );
  }

  Widget _kartuTentang({
    required IconData ikon,
    required String judul,
    required String deskripsi,
    required List<String> label,
  }) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Row(
              children: <Widget>[
                SoftIconBox(icon: ikon, size: 48),
                const SizedBox(width: 13),
                Expanded(
                  child: Text(
                    judul,
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w800,
                      letterSpacing: -0.2,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Text(
              deskripsi,
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: AppTheme.muted,
                height: 1.55,
              ),
            ),
            const SizedBox(height: 13),
            Wrap(
              spacing: 7,
              runSpacing: 7,
              children: label
                  .map(
                    (item) => Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 5,
                      ),
                      decoration: BoxDecoration(
                        color: AppTheme.softBlue,
                        borderRadius: BorderRadius.circular(999),
                      ),
                      child: Text(
                        item,
                        style: const TextStyle(
                          color: AppTheme.primary,
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                  )
                  .toList(),
            ),
          ],
        ),
      ),
    );
  }

  Widget _bagianFasilitas(MasterDataProvider masterData) {
    if (masterData.errorMessage != null && masterData.fasilitas.isEmpty) {
      return Card(
        color: const Color(0xFFFFF1F2),
        child: Padding(
          padding: const EdgeInsets.all(16),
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

    if (masterData.fasilitas.isEmpty) {
      return Card(
        child: Padding(
          padding: const EdgeInsets.all(18),
          child: Row(
            children: <Widget>[
              const SoftIconBox(icon: Icons.apartment_rounded),
              const SizedBox(width: 12),
              Expanded(
                child: Text(
                  masterData.isLoading
                      ? 'Memuat fasilitas...'
                      : 'Belum ada fasilitas yang dipublikasikan.',
                  style: Theme.of(context).textTheme.bodySmall,
                ),
              ),
              if (masterData.isLoading)
                const SizedBox(
                  width: 18,
                  height: 18,
                  child: CircularProgressIndicator(strokeWidth: 2),
                ),
            ],
          ),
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
    const langkah = <({String judul, String deskripsi, IconData ikon})>[
      (
        judul: 'Masuk atau daftar',
        deskripsi: 'Akun pengunjung diperlukan untuk mengajukan pemesanan WPL.',
        ikon: Icons.person_add_alt_1_rounded,
      ),
      (
        judul: 'Isi jadwal & peserta',
        deskripsi: 'Tentukan tanggal, jumlah peserta, snack, dan fasilitas.',
        ikon: Icons.event_note_rounded,
      ),
      (
        judul: 'Tunggu persetujuan',
        deskripsi:
            'Admin memeriksa ketersediaan dan dapat menawarkan jadwal lain.',
        ikon: Icons.fact_check_rounded,
      ),
      (
        judul: 'Bayar tunai di lokasi',
        deskripsi: 'Pembayaran dicatat admin pada hari kunjungan.',
        ikon: Icons.payments_rounded,
      ),
    ];

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          children: <Widget>[
            for (var i = 0; i < langkah.length; i++)
              _barisLangkah(
                nomor: i + 1,
                judul: langkah[i].judul,
                deskripsi: langkah[i].deskripsi,
                ikon: langkah[i].ikon,
                terakhir: i == langkah.length - 1,
              ),
          ],
        ),
      ),
    );
  }

  Widget _barisLangkah({
    required int nomor,
    required String judul,
    required String deskripsi,
    required IconData ikon,
    required bool terakhir,
  }) {
    return IntrinsicHeight(
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Column(
            children: <Widget>[
              Container(
                width: 32,
                height: 32,
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: AppTheme.softBlue,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(
                    color: AppTheme.primary.withValues(alpha: 0.12),
                  ),
                ),
                child: Text(
                  '$nomor',
                  style: const TextStyle(
                    color: AppTheme.primary,
                    fontWeight: FontWeight.w800,
                    fontSize: 12,
                  ),
                ),
              ),
              if (!terakhir)
                Expanded(
                  child: Container(
                    width: 2,
                    margin: const EdgeInsets.symmetric(vertical: 4),
                    color: AppTheme.border,
                  ),
                ),
            ],
          ),
          const SizedBox(width: 13),
          Expanded(
            child: Padding(
              padding: EdgeInsets.only(bottom: terakhir ? 0 : 16),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(
                          judul,
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            fontSize: 13.5,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          deskripsi,
                          style: Theme.of(context).textTheme.bodySmall
                              ?.copyWith(color: AppTheme.muted, height: 1.4),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 10),
                  Icon(
                    ikon,
                    size: 18,
                    color: AppTheme.primary.withValues(alpha: 0.45),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuKontak(Kontak? kontak) {
    final adaKontak =
        kontak != null &&
        (kontak.whatsapp.isNotEmpty ||
            kontak.email.isNotEmpty ||
            kontak.instagram.isNotEmpty);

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
                    'Bogor Library & Gallery',
                    style: Theme.of(context).textTheme.titleSmall?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              'Hubungi pengelola untuk pertanyaan tentang jadwal, '
              'fasilitas, atau kunjungan kelompok.',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: AppTheme.muted,
                height: 1.5,
              ),
            ),
            const SizedBox(height: 14),
            if (!adaKontak)
              Text(
                'Kontak belum tersedia.',
                style: Theme.of(context).textTheme.bodySmall,
              )
            else
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: <Widget>[
                  if (kontak.whatsapp.isNotEmpty)
                    ActionChip(
                      avatar: const Icon(Icons.chat_rounded, size: 17),
                      label: const Text('WhatsApp'),
                      onPressed: () => _bukaTautan(
                        Uri.parse(
                          'https://wa.me/${nomorWhatsapp(kontak.whatsapp)}',
                        ),
                      ),
                    ),
                  if (kontak.email.isNotEmpty)
                    ActionChip(
                      avatar: const Icon(Icons.mail_rounded, size: 17),
                      label: Text(kontak.email),
                      onPressed: () => _bukaTautan(
                        Uri(scheme: 'mailto', path: kontak.email),
                      ),
                    ),
                  if (kontak.instagram.isNotEmpty)
                    ActionChip(
                      avatar: const Icon(Icons.camera_alt_rounded, size: 17),
                      label: Text(kontak.instagram),
                      onPressed: () => _bukaTautan(
                        Uri.parse(
                          'https://instagram.com/'
                          '${kontak.instagram.replaceAll('@', '')}',
                        ),
                      ),
                    ),
                ],
              ),
          ],
        ),
      ),
    );
  }

  Widget _ajakanAkhir() {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: AppTheme.blueGradient,
        borderRadius: BorderRadius.circular(22),
        boxShadow: <BoxShadow>[
          BoxShadow(
            color: AppTheme.primary.withValues(alpha: 0.22),
            blurRadius: 22,
            offset: const Offset(0, 12),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          const Icon(Icons.groups_rounded, color: Colors.white, size: 30),
          const SizedBox(height: 12),
          Text(
            'Siap merencanakan kunjungan?',
            style: Theme.of(context).textTheme.titleLarge?.copyWith(
              color: Colors.white,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.3,
            ),
          ),
          const SizedBox(height: 6),
          Text(
            'Masuk atau daftar akun, lalu ajukan jadwal kunjungan kelompok '
            'Anda. Admin akan membantu proses persetujuannya.',
            style: Theme.of(context).textTheme.bodySmall?.copyWith(
              color: Colors.white.withValues(alpha: 0.8),
              height: 1.5,
            ),
          ),
          const SizedBox(height: 16),
          FilledButton(
            onPressed: _ajukanKunjungan,
            style: FilledButton.styleFrom(
              backgroundColor: Colors.white,
              foregroundColor: AppTheme.primary,
            ),
            child: const Text('Mulai Ajukan Kunjungan'),
          ),
        ],
      ),
    );
  }
}

class _HighlightHero extends StatelessWidget {
  const _HighlightHero({required this.ikon, required this.label});

  final IconData ikon;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: <Widget>[
        Icon(ikon, color: Colors.white, size: 23),
        const SizedBox(height: 7),
        Text(
          label,
          textAlign: TextAlign.center,
          style: TextStyle(
            color: Colors.white.withValues(alpha: 0.82),
            fontSize: 10.5,
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    );
  }
}

class _GarisHero extends StatelessWidget {
  const _GarisHero();

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 1,
      height: 38,
      color: Colors.white.withValues(alpha: 0.14),
    );
  }
}
