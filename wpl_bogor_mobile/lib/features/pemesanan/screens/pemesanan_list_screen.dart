import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/status_badge.dart';
import '../models/pemesanan_models.dart';
import '../providers/pemesanan_provider.dart';
import 'pemesanan_detail_screen.dart';
import 'pemesanan_form_screen.dart';

class PemesananListScreen extends StatefulWidget {
  const PemesananListScreen({super.key});

  @override
  State<PemesananListScreen> createState() => _PemesananListScreenState();
}

class _PemesananListScreenState extends State<PemesananListScreen> {
  static const Map<String?, String> _filter = <String?, String>{
    null: 'Semua',
    'menunggu_persetujuan': 'Menunggu',
    'menunggu_konfirmasi_alternatif': 'Alternatif',
    'disetujui': 'Disetujui',
    'selesai': 'Selesai',
    'ditolak': 'Ditolak',
    'dibatalkan': 'Dibatalkan',
  };

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        context.read<PemesananProvider>().muat();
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

    _bukaDetail(hasil.id);
  }

  void _bukaDetail(int id) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => PemesananDetailScreen(id: id),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<PemesananProvider>();

    return Scaffold(
      appBar: AppBar(
        title: const Text('Pemesanan Saya'),
        actions: <Widget>[
          IconButton(
            onPressed: () => provider.muat(paksa: true),
            icon: const Icon(Icons.refresh_rounded),
            tooltip: 'Muat ulang',
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _bukaForm,
        icon: const Icon(Icons.add_rounded),
        label: const Text('Ajukan'),
      ),
      body: Column(
        children: <Widget>[
          SizedBox(
            height: 52,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              children: _filter.entries.map((entry) {
                final terpilih = provider.filterStatus == entry.key;

                return Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(entry.value),
                    selected: terpilih,
                    onSelected: provider.isLoading
                        ? null
                        : (_) => provider.ubahFilter(entry.key),
                  ),
                );
              }).toList(),
            ),
          ),
          Expanded(child: _isi(provider)),
        ],
      ),
    );
  }

  Widget _isi(PemesananProvider provider) {
    if (provider.isLoading && provider.daftar.isEmpty) {
      return const LoadingView(message: 'Memuat pemesanan...');
    }

    if (provider.errorDaftar != null && provider.daftar.isEmpty) {
      return ErrorView(
        message: provider.errorDaftar!,
        onRetry: () => provider.muat(paksa: true),
      );
    }

    if (provider.daftar.isEmpty) {
      return RefreshIndicator(
        onRefresh: () => provider.muat(paksa: true),
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          children: <Widget>[
            SizedBox(
              height: MediaQuery.sizeOf(context).height * 0.55,
              child: EmptyView(
                title: 'Belum ada pemesanan',
                subtitle: provider.filterStatus == null
                    ? 'Ajukan kunjungan kelompok pertama Anda.'
                    : 'Tidak ada pemesanan dengan status ini.',
                icon: Icons.event_note_rounded,
                action: FilledButton.icon(
                  onPressed: _bukaForm,
                  icon: const Icon(Icons.add_rounded),
                  label: const Text('Ajukan Kunjungan'),
                ),
              ),
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: () => provider.muat(paksa: true),
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 96),
        itemCount: provider.daftar.length + (provider.punyaHalamanLagi ? 1 : 0),
        separatorBuilder: (context, index) => const SizedBox(height: 10),
        itemBuilder: (context, index) {
          if (index >= provider.daftar.length) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(8),
                child: provider.isLoadingLagi
                    ? const CircularProgressIndicator()
                    : OutlinedButton(
                        onPressed: provider.muatLagi,
                        child: const Text('Muat Lebih Banyak'),
                      ),
              ),
            );
          }

          return _kartuPemesanan(provider.daftar[index]);
        },
      ),
    );
  }

  Widget _kartuPemesanan(Pemesanan pesanan) {
    return Card(
      child: InkWell(
        onTap: () => _bukaDetail(pesanan.id),
        borderRadius: BorderRadius.circular(18),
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
                      style: Theme.of(context).textTheme.labelLarge?.copyWith(
                            color: const Color(0xFF64748B),
                          ),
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
                style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
              ),
              const SizedBox(height: 6),
              Row(
                children: <Widget>[
                  const Icon(
                    Icons.calendar_month_rounded,
                    size: 16,
                    color: Color(0xFF64748B),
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
                    color: Color(0xFF64748B),
                  ),
                  const SizedBox(width: 4),
                  Text(
                    '${pesanan.jumlahPeserta} peserta',
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ],
              ),
              const SizedBox(height: 6),
              if (pesanan.menungguKonfirmasiAlternatif)
                Container(
                  margin: const EdgeInsets.only(top: 4, bottom: 4),
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                  decoration: BoxDecoration(
                    color: const Color(0xFF7C3AED).withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: const Row(
                    children: <Widget>[
                      Icon(
                        Icons.swap_horiz_rounded,
                        size: 16,
                        color: Color(0xFF7C3AED),
                      ),
                      SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          'Admin menawarkan jadwal alternatif. Buka untuk memilih.',
                          style: TextStyle(
                            fontSize: 12,
                            color: Color(0xFF6D28D9),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              const SizedBox(height: 8),
              Row(
                children: <Widget>[
                  Text(
                    formatRupiah(pesanan.totalHarga),
                    style: Theme.of(context).textTheme.titleSmall?.copyWith(
                          fontWeight: FontWeight.w700,
                        ),
                  ),
                  const Spacer(),
                  StatusBadge(
                    label: pesanan.statusPembayaranLabel,
                    color: warnaStatusPembayaran(pesanan.statusPembayaran),
                  ),
                  const SizedBox(width: 4),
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
}
