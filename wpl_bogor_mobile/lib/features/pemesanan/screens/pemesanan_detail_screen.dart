import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/status_badge.dart';
import '../models/pemesanan_models.dart';
import '../providers/pemesanan_provider.dart';

class PemesananDetailScreen extends StatefulWidget {
  const PemesananDetailScreen({required this.id, super.key});

  final int id;

  @override
  State<PemesananDetailScreen> createState() => _PemesananDetailScreenState();
}

class _PemesananDetailScreenState extends State<PemesananDetailScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        context.read<PemesananProvider>().muatDetail(widget.id, paksa: true);
      }
    });
  }

  Future<void> _muatUlang() async {
    await context.read<PemesananProvider>().muatDetail(widget.id, paksa: true);
  }

  Future<void> _batalkan(Pemesanan pesanan) async {
    final alasan = await _dialogAlasan(
      judul: 'Batalkan pemesanan?',
      deskripsi:
          'Pemesanan hanya dapat dibatalkan sebelum disetujui admin. Tindakan ini tidak dapat dibatalkan.',
      labelKonfirmasi: 'Ya, Batalkan',
    );

    if (alasan == null || !mounted) {
      return;
    }

    final provider = context.read<PemesananProvider>();
    final berhasil = await provider.batalkan(
      pesanan.id,
      alasan: alasan.isEmpty ? null : alasan,
    );

    if (!mounted) {
      return;
    }

    _tampilkanPesan(
      berhasil
          ? 'Pemesanan berhasil dibatalkan.'
          : provider.errorAksi ?? 'Pemesanan gagal dibatalkan.',
    );
  }

  Future<void> _terimaAlternatif(
    Pemesanan pesanan,
    AlternatifJadwal alternatif,
  ) async {
    final setuju = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Terima jadwal alternatif?'),
        content: Text(
          'Jadwal kunjungan akan diubah menjadi '
          '${formatTanggal(alternatif.tanggal)}. '
          'Setelah itu pemesanan kembali menunggu persetujuan admin.',
        ),
        actions: <Widget>[
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: const Text('Terima Jadwal'),
          ),
        ],
      ),
    );

    if (setuju != true || !mounted) {
      return;
    }

    final provider = context.read<PemesananProvider>();
    final berhasil = await provider.terimaAlternatif(pesanan.id, alternatif.id);

    if (!mounted) {
      return;
    }

    _tampilkanPesan(
      berhasil
          ? 'Jadwal alternatif diterima. Menunggu persetujuan admin.'
          : provider.errorAksi ?? 'Jadwal alternatif gagal diterima.',
    );
  }

  Future<void> _tolakSemuaAlternatif(Pemesanan pesanan) async {
    final alasan = await _dialogAlasan(
      judul: 'Tolak semua jadwal alternatif?',
      deskripsi:
          'Semua jadwal yang ditawarkan admin akan ditolak. '
          'Pemesanan kembali menunggu persetujuan admin untuk jadwal semula.',
      labelKonfirmasi: 'Tolak Semua',
    );

    if (alasan == null || !mounted) {
      return;
    }

    final provider = context.read<PemesananProvider>();
    final berhasil = await provider.tolakAlternatif(
      pesanan.id,
      alasan: alasan.isEmpty ? null : alasan,
    );

    if (!mounted) {
      return;
    }

    _tampilkanPesan(
      berhasil
          ? 'Semua alternatif ditolak. Menunggu keputusan admin.'
          : provider.errorAksi ?? 'Alternatif gagal ditolak.',
    );
  }

  Future<String?> _dialogAlasan({
    required String judul,
    required String deskripsi,
    required String labelKonfirmasi,
  }) {
    return showDialog<String>(
      context: context,
      builder: (context) => _DialogAlasan(
        judul: judul,
        deskripsi: deskripsi,
        labelKonfirmasi: labelKonfirmasi,
      ),
    );
  }

  void _tampilkanPesan(String pesan) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(pesan)));
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<PemesananProvider>();
    final pesanan = provider.detail?.id == widget.id ? provider.detail : null;
    final sedangAksi = provider.isLoadingAksi;

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            const Text('Detail Pemesanan'),
            Text(
              'Rincian status dan kunjungan',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: AppTheme.muted,
                fontSize: 11,
              ),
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
      body: _isi(provider, pesanan, sedangAksi),
    );
  }

  Widget _isi(PemesananProvider provider, Pemesanan? pesanan, bool sedangAksi) {
    if (pesanan == null && provider.errorDetail != null) {
      return ErrorView(message: provider.errorDetail!, onRetry: _muatUlang);
    }

    if (pesanan == null) {
      return const LoadingView(message: 'Memuat detail pemesanan...');
    }

    final alternatifDitawarkan = pesanan.alternatifDitawarkan;

    return RefreshIndicator(
      onRefresh: _muatUlang,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
        children: <Widget>[
          _kartuUtama(pesanan),
          if (pesanan.menungguKonfirmasiAlternatif &&
              alternatifDitawarkan.isNotEmpty)
            _kartuAlternatif(pesanan, alternatifDitawarkan, sedangAksi),
          if (pesanan.alternatifJadwal.isNotEmpty &&
              !pesanan.menungguKonfirmasiAlternatif)
            _kartuRiwayatAlternatif(pesanan),
          _kartuPembayaran(pesanan),
          _kartuFasilitas(pesanan),
          if (pesanan.catatan != null && pesanan.catatan!.isNotEmpty)
            _kartuCatatan(pesanan),
          _kartuRiwayat(pesanan),
          if (pesanan.bisaDibatalkan)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: OutlinedButton.icon(
                onPressed: sedangAksi ? null : () => _batalkan(pesanan),
                icon: const Icon(Icons.cancel_outlined),
                label: const Text('Batalkan Pemesanan'),
                style: OutlinedButton.styleFrom(
                  foregroundColor: const Color(0xFFBE123C),
                  side: const BorderSide(color: Color(0xFFFECDD3)),
                ),
              ),
            ),
          if (!pesanan.bisaDibatalkan && pesanan.status == 'disetujui')
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text(
                'Perubahan atau pembatalan setelah disetujui harus melalui admin.',
                textAlign: TextAlign.center,
                style: Theme.of(
                  context,
                ).textTheme.bodySmall?.copyWith(color: const Color(0xFF64748B)),
              ),
            ),
        ],
      ),
    );
  }

  Widget _kartuUtama(Pemesanan pesanan) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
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
            const SizedBox(height: 10),
            Text(
              pesanan.namaKelompok,
              style: Theme.of(
                context,
              ).textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 4),
            Text(
              pesanan.jenisKelompok,
              style: Theme.of(
                context,
              ).textTheme.bodyMedium?.copyWith(color: const Color(0xFF64748B)),
            ),
            const Divider(height: 28),
            _barisInfo(
              Icons.calendar_month_rounded,
              'Tanggal kunjungan',
              formatTanggal(pesanan.tanggalKunjungan),
            ),
            _barisInfo(
              Icons.groups_rounded,
              'Peserta',
              '${pesanan.jumlahPeserta} orang '
                  '(${pesanan.jumlahAnak} anak, ${pesanan.jumlahDewasa} dewasa)',
            ),
            _barisInfo(
              Icons.cake_rounded,
              'Snack',
              '${pesanan.jumlahSnack} porsi · '
                  '${formatRupiah(pesanan.subtotalSnack)}',
            ),
            _barisInfo(
              Icons.payments_rounded,
              'Total biaya',
              formatRupiah(pesanan.totalHarga),
            ),
            _barisInfo(
              Icons.schedule_rounded,
              'Diajukan',
              formatTanggalWaktu(pesanan.dibuatPada),
            ),
          ],
        ),
      ),
    );
  }

  Widget _kartuAlternatif(
    Pemesanan pesanan,
    List<AlternatifJadwal> alternatif,
    bool sedangAksi,
  ) {
    return Card(
      color: AppTheme.softBlue,
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Row(
              children: <Widget>[
                const Icon(Icons.swap_horiz_rounded, color: AppTheme.primary),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Konfirmasi Jadwal Alternatif',
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                      color: AppTheme.primaryDark,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              'Admin menawarkan jadwal berikut. Pilih satu jadwal yang sesuai.',
              style: Theme.of(context).textTheme.bodySmall,
            ),
            const SizedBox(height: 12),
            ...alternatif.map((item) {
              return Container(
                margin: const EdgeInsets.only(bottom: 8),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: AppTheme.primary.withValues(alpha: 0.14),
                  ),
                ),
                child: Row(
                  children: <Widget>[
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            formatTanggal(item.tanggal),
                            style: const TextStyle(fontWeight: FontWeight.w600),
                          ),
                          if (item.catatan != null && item.catatan!.isNotEmpty)
                            Padding(
                              padding: const EdgeInsets.only(top: 2),
                              child: Text(
                                item.catatan!,
                                style: Theme.of(context).textTheme.bodySmall,
                              ),
                            ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    FilledButton(
                      onPressed: sedangAksi
                          ? null
                          : () => _terimaAlternatif(pesanan, item),
                      style: FilledButton.styleFrom(
                        minimumSize: const Size(0, 40),
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                      ),
                      child: const Text('Pilih'),
                    ),
                  ],
                ),
              );
            }),
            const SizedBox(height: 4),
            OutlinedButton.icon(
              onPressed: sedangAksi
                  ? null
                  : () => _tolakSemuaAlternatif(pesanan),
              icon: const Icon(Icons.close_rounded),
              label: const Text('Tolak Semua Jadwal'),
              style: OutlinedButton.styleFrom(
                foregroundColor: const Color(0xFFBE123C),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _kartuRiwayatAlternatif(Pemesanan pesanan) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            _judulKartu(Icons.swap_horiz_rounded, 'Jadwal Alternatif'),
            const SizedBox(height: 10),
            ...pesanan.alternatifJadwal.map((item) {
              return Padding(
                padding: const EdgeInsets.only(bottom: 8),
                child: Row(
                  children: <Widget>[
                    Expanded(
                      child: Text(
                        formatTanggal(item.tanggal),
                        style: const TextStyle(fontWeight: FontWeight.w500),
                      ),
                    ),
                    StatusBadge(
                      label: item.statusLabel,
                      color: warnaStatusAlternatif(item.status),
                    ),
                  ],
                ),
              );
            }),
          ],
        ),
      ),
    );
  }

  Widget _kartuPembayaran(Pemesanan pesanan) {
    final pembayaran = pesanan.pembayaran;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Row(
              children: <Widget>[
                Expanded(
                  child: _judulKartu(
                    Icons.account_balance_wallet_rounded,
                    'Pembayaran',
                  ),
                ),
                StatusBadge(
                  label: pesanan.statusPembayaranLabel,
                  color: warnaStatusPembayaran(pesanan.statusPembayaran),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: <Widget>[
                Text(
                  'Total tagihan',
                  style: Theme.of(context).textTheme.bodyMedium,
                ),
                const Spacer(),
                Text(
                  formatRupiah(pesanan.totalHarga),
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            if (pembayaran != null) ...<Widget>[
              _barisInfo(
                Icons.payments_outlined,
                'Metode',
                pembayaran.metodeLabel,
              ),
              _barisInfo(
                Icons.schedule_rounded,
                'Dibayar pada',
                formatTanggalWaktu(pembayaran.dibayarPada),
              ),
              if (pembayaran.dicatatOleh != null)
                _barisInfo(
                  Icons.admin_panel_settings_outlined,
                  'Dicatat oleh',
                  pembayaran.dicatatOleh!,
                ),
              if (pembayaran.catatan != null && pembayaran.catatan!.isNotEmpty)
                _barisInfo(
                  Icons.sticky_note_2_outlined,
                  'Catatan',
                  pembayaran.catatan!,
                ),
            ] else
              Text(
                _pesanPembayaran(pesanan),
                style: Theme.of(
                  context,
                ).textTheme.bodySmall?.copyWith(color: const Color(0xFF475569)),
              ),
          ],
        ),
      ),
    );
  }

  String _pesanPembayaran(Pemesanan pesanan) {
    if (pesanan.totalHarga <= 0) {
      return 'Tidak ada biaya untuk pemesanan ini.';
    }

    if (pesanan.status == 'disetujui') {
      return 'Pembayaran dilakukan secara tunai di lokasi. '
          'Admin akan mencatat pembayaran pada hari kunjungan.';
    }

    if (pesanan.status == 'selesai') {
      return 'Kunjungan telah selesai, tetapi pembayaran belum tercatat. '
          'Hubungi admin untuk informasi lebih lanjut.';
    }

    return 'Pembayaran dicatat admin setelah pemesanan disetujui.';
  }

  Widget _kartuFasilitas(Pemesanan pesanan) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            _judulKartu(Icons.receipt_long_rounded, 'Rincian Biaya'),
            const SizedBox(height: 10),
            ...pesanan.fasilitas.map((item) {
              return Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            item.namaFasilitas,
                            style: const TextStyle(fontWeight: FontWeight.w500),
                          ),
                          if (item.namaTarif != null)
                            Text(
                              '${item.namaTarif} · '
                              '${formatRupiah(item.hargaSatuan)}/orang',
                              style: Theme.of(context).textTheme.bodySmall,
                            )
                          else
                            Text(
                              'Gratis',
                              style: Theme.of(context).textTheme.bodySmall,
                            ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 12),
                    Text(
                      item.subtotal > 0
                          ? formatRupiah(item.subtotal)
                          : 'Gratis',
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                  ],
                ),
              );
            }),
            if (pesanan.jumlahSnack > 0)
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          const Text(
                            'Snack',
                            style: TextStyle(fontWeight: FontWeight.w500),
                          ),
                          Text(
                            pesanan.hargaSnack > 0
                                ? '${pesanan.jumlahSnack} porsi · '
                                      '${formatRupiah(pesanan.hargaSnack)}/porsi'
                                : '${pesanan.jumlahSnack} porsi · Gratis',
                            style: Theme.of(context).textTheme.bodySmall,
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 12),
                    Text(
                      pesanan.subtotalSnack > 0
                          ? formatRupiah(pesanan.subtotalSnack)
                          : 'Gratis',
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                  ],
                ),
              ),
            const Divider(),
            Row(
              children: <Widget>[
                const Text(
                  'Total',
                  style: TextStyle(fontWeight: FontWeight.w600),
                ),
                const Spacer(),
                Text(
                  formatRupiah(pesanan.totalHarga),
                  style: Theme.of(context).textTheme.titleMedium?.copyWith(
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _kartuCatatan(Pemesanan pesanan) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            _judulKartu(Icons.sticky_note_2_rounded, 'Catatan'),
            const SizedBox(height: 8),
            Text(pesanan.catatan!),
          ],
        ),
      ),
    );
  }

  Widget _kartuRiwayat(Pemesanan pesanan) {
    if (pesanan.riwayat.isEmpty) {
      return const SizedBox.shrink();
    }

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(18),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            _judulKartu(Icons.history_rounded, 'Riwayat Pemesanan'),
            const SizedBox(height: 12),
            ...pesanan.riwayat.map((item) {
              final status = <String>[
                if (item.statusLamaLabel != null) item.statusLamaLabel!,
                if (item.statusBaruLabel.isNotEmpty) item.statusBaruLabel,
              ].join(' → ');

              final pembayaran = item.statusPembayaranBaruLabel == null
                  ? null
                  : <String>[
                      if (item.statusPembayaranLamaLabel != null)
                        item.statusPembayaranLamaLabel!,
                      item.statusPembayaranBaruLabel!,
                    ].join(' → ');

              return Padding(
                padding: const EdgeInsets.only(bottom: 12),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Container(
                      width: 10,
                      height: 10,
                      margin: const EdgeInsets.only(top: 4),
                      decoration: const BoxDecoration(
                        color: AppTheme.primary,
                        shape: BoxShape.circle,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            status,
                            style: const TextStyle(fontWeight: FontWeight.w600),
                          ),
                          if (item.tanggalLama != null ||
                              item.tanggalBaru != null)
                            Text(
                              _teksTanggalRiwayat(item),
                              style: Theme.of(context).textTheme.bodySmall,
                            ),
                          if (pembayaran != null)
                            Text(
                              'Pembayaran: $pembayaran',
                              style: Theme.of(context).textTheme.bodySmall,
                            ),
                          if (item.catatan != null && item.catatan!.isNotEmpty)
                            Text(
                              item.catatan!,
                              style: Theme.of(context).textTheme.bodySmall,
                            ),
                          Text(
                            <String>[
                              if (item.oleh != null) item.oleh!,
                              formatTanggalWaktu(item.dibuatPada),
                            ].join(' · '),
                            style: Theme.of(context).textTheme.bodySmall
                                ?.copyWith(color: const Color(0xFF94A3B8)),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              );
            }),
          ],
        ),
      ),
    );
  }

  String _teksTanggalRiwayat(RiwayatPemesanan item) {
    if (item.tanggalLama != null && item.tanggalBaru != null) {
      return 'Tanggal: ${formatTanggalSingkat(item.tanggalLama)} → '
          '${formatTanggalSingkat(item.tanggalBaru)}';
    }

    if (item.tanggalBaru != null) {
      return 'Tanggal: ${formatTanggalSingkat(item.tanggalBaru)}';
    }

    return 'Tanggal: ${formatTanggalSingkat(item.tanggalLama)}';
  }

  Widget _judulKartu(IconData ikon, String judul) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: <Widget>[
        Container(
          width: 32,
          height: 32,
          decoration: BoxDecoration(
            color: AppTheme.softBlue,
            borderRadius: BorderRadius.circular(10),
          ),
          child: Icon(ikon, size: 18, color: AppTheme.primary),
        ),
        const SizedBox(width: 10),
        Text(
          judul,
          style: Theme.of(context).textTheme.titleMedium?.copyWith(
            fontWeight: FontWeight.w800,
            letterSpacing: -0.2,
          ),
        ),
      ],
    );
  }

  Widget _barisInfo(IconData ikon, String label, String nilai) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Icon(ikon, size: 17, color: const Color(0xFF94A3B8)),
          const SizedBox(width: 8),
          SizedBox(
            width: 118,
            child: Text(label, style: Theme.of(context).textTheme.bodySmall),
          ),
          Expanded(
            child: Text(
              nilai,
              style: const TextStyle(fontWeight: FontWeight.w500),
            ),
          ),
        ],
      ),
    );
  }
}

class _DialogAlasan extends StatefulWidget {
  const _DialogAlasan({
    required this.judul,
    required this.deskripsi,
    required this.labelKonfirmasi,
  });

  final String judul;
  final String deskripsi;
  final String labelKonfirmasi;

  @override
  State<_DialogAlasan> createState() => _DialogAlasanState();
}

class _DialogAlasanState extends State<_DialogAlasan> {
  final _controller = TextEditingController();

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Text(widget.judul),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Text(widget.deskripsi),
          const SizedBox(height: 14),
          TextField(
            controller: _controller,
            maxLength: 500,
            maxLines: 2,
            decoration: const InputDecoration(labelText: 'Alasan (opsional)'),
          ),
        ],
      ),
      actions: <Widget>[
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Batal'),
        ),
        FilledButton(
          onPressed: () => Navigator.of(context).pop(_controller.text.trim()),
          child: Text(widget.labelKonfirmasi),
        ),
      ],
    );
  }
}
