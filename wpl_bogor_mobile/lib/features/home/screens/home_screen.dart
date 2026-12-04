import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/config/app_config.dart';
import '../../../core/utils/formatters.dart';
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
      }
    });
  }

  Future<void> _bukaForm() async {
    final hasil = await Navigator.of(context).push<Pemesanan>(
      MaterialPageRoute<Pemesanan>(
        builder: (_) => const PemesananFormScreen(),
      ),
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
    final nama = auth.user?.nama ?? 'Pengunjung';

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            const Text(AppConfig.appName),
            Text(
              'Bogor Library & Gallery',
              style: Theme.of(context).textTheme.bodySmall,
            ),
          ],
        ),
        actions: <Widget>[
          IconButton(
            onPressed: _muatUlang,
            icon: const Icon(Icons.refresh_rounded),
            tooltip: 'Muat ulang',
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _muatUlang,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
          children: <Widget>[
            _sapaan(nama),
            const SizedBox(height: 12),
            if (masterData.errorMessage != null && masterData.fasilitas.isEmpty)
              _kartuError(masterData),
            _kartuKontak(masterData.kontak),
            const SizedBox(height: 12),
            _bagianFasilitas(masterData),
            const SizedBox(height: 12),
            _kartuAlur(),
          ],
        ),
      ),
    );
  }

  Widget _sapaan(String nama) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: <Color>[Color(0xFF0F766E), Color(0xFF115E59)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(22),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Text(
            'Halo, $nama',
            style: Theme.of(context).textTheme.titleLarge?.copyWith(
                  color: Colors.white,
                  fontWeight: FontWeight.w700,
                ),
          ),
          const SizedBox(height: 6),
          Text(
            'Rencanakan kunjungan kelompok ke Bogor Library & Gallery. '
            'Ajukan jadwal, pilih fasilitas, lalu tunggu persetujuan admin.',
            style: Theme.of(context).textTheme.bodySmall?.copyWith(
                  color: const Color(0xFFD1FAE5),
                  height: 1.5,
                ),
          ),
          const SizedBox(height: 16),
          Row(
            children: <Widget>[
              Expanded(
                child: FilledButton.icon(
                  onPressed: _bukaForm,
                  icon: const Icon(Icons.add_rounded),
                  label: const Text('Ajukan Kunjungan'),
                  style: FilledButton.styleFrom(
                    backgroundColor: Colors.white,
                    foregroundColor: const Color(0xFF0F766E),
                  ),
                ),
              ),
              if (widget.onBukaPemesanan != null) ...<Widget>[
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton(
                    onPressed: widget.onBukaPemesanan,
                    style: OutlinedButton.styleFrom(
                      foregroundColor: Colors.white,
                      side: const BorderSide(color: Color(0xFF5EEAD4)),
                    ),
                    child: const Text('Pemesanan Saya'),
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }

  Widget _kartuKontak(Kontak? kontak) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Row(
              children: <Widget>[
                const Icon(
                  Icons.support_agent_rounded,
                  color: Color(0xFF0F766E),
                  size: 20,
                ),
                const SizedBox(width: 8),
                Text(
                  'Hubungi Pengelola',
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                        fontWeight: FontWeight.w700,
                      ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              'Butuh bantuan atau ingin mengubah jadwal? Hubungi kami.',
              style: Theme.of(context).textTheme.bodySmall,
            ),
            const SizedBox(height: 12),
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
                        'https://wa.me/${_angkaSaja(kontak.whatsapp)}',
                      ),
                    ),
                  ),
                if (kontak != null && kontak.email.isNotEmpty)
                  _tombolKontak(
                    Icons.mail_rounded,
                    'Email',
                    () => _bukaTautan(Uri(scheme: 'mailto', path: kontak.email)),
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
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        Row(
          children: <Widget>[
            Text(
              'Fasilitas',
              style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.w700,
                  ),
            ),
            const Spacer(),
            if (masterData.isLoading)
              const SizedBox(
                width: 16,
                height: 16,
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
          ],
        ),
        const SizedBox(height: 8),
        if (masterData.fasilitas.isEmpty && !masterData.isLoading)
          const Card(
            child: Padding(
              padding: EdgeInsets.all(16),
              child: Text('Belum ada fasilitas yang dipublikasikan.'),
            ),
          )
        else
          ...masterData.fasilitas.map(_kartuFasilitas),
      ],
    );
  }

  Widget _kartuFasilitas(Fasilitas fasilitas) {
    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Row(
              children: <Widget>[
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: const Color(0xFF0F766E).withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: const Icon(
                    Icons.apartment_rounded,
                    color: Color(0xFF0F766E),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        fasilitas.nama,
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      Text(
                        fasilitas.berbayar
                            ? 'Mulai ${formatRupiah(fasilitas.hargaMulai)} / orang'
                            : 'Gratis',
                        style: Theme.of(context).textTheme.bodySmall?.copyWith(
                              color: const Color(0xFF0F766E),
                              fontWeight: FontWeight.w600,
                            ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            if (fasilitas.deskripsi != null &&
                fasilitas.deskripsi!.isNotEmpty) ...<Widget>[
              const SizedBox(height: 10),
              Text(
                fasilitas.deskripsi!,
                style: Theme.of(context).textTheme.bodySmall?.copyWith(
                      height: 1.5,
                    ),
              ),
            ],
            if (fasilitas.tarif.isNotEmpty) ...<Widget>[
              const SizedBox(height: 10),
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
                      style: const TextStyle(fontSize: 11),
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
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Row(
              children: <Widget>[
                const Icon(
                  Icons.route_rounded,
                  color: Color(0xFF0F766E),
                  size: 20,
                ),
                const SizedBox(width: 8),
                Text(
                  'Alur Pemesanan',
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                        fontWeight: FontWeight.w700,
                      ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            _langkah('1', 'Ajukan jadwal dan data kelompok.'),
            _langkah('2', 'Admin memeriksa ketersediaan jadwal.'),
            _langkah('3', 'Setujui jadwal alternatif bila ditawarkan.'),
            _langkah('4', 'Setelah disetujui, bayar tunai di lokasi.'),
          ],
        ),
      ),
    );
  }

  Widget _langkah(String nomor, String teks) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Container(
            width: 22,
            height: 22,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: const Color(0xFF0F766E).withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(999),
            ),
            child: Text(
              nomor,
              style: const TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: Color(0xFF0F766E),
              ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              teks,
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                    height: 1.4,
                  ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _kartuError(MasterDataProvider masterData) {
    return Card(
      color: const Color(0xFFFFF1F2),
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          children: <Widget>[
            const Icon(Icons.cloud_off_rounded, color: Color(0xFFBE123C)),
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

  String _angkaSaja(String nilai) => nilai.replaceAll(RegExp(r'[^0-9]'), '');
}
