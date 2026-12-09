import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../core/config/app_config.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../auth/providers/auth_provider.dart';
import '../../master_data/models/master_data_models.dart';
import '../../master_data/providers/master_data_provider.dart';
import '../../pemesanan/providers/pemesanan_provider.dart';

class ProfilScreen extends StatefulWidget {
  const ProfilScreen({super.key});

  @override
  State<ProfilScreen> createState() => _ProfilScreenState();
}

class _ProfilScreenState extends State<ProfilScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        context.read<MasterDataProvider>().load();
      }
    });
  }

  Future<void> _editProfil() async {
    final auth = context.read<AuthProvider>();
    final user = auth.user;

    if (user == null) {
      return;
    }

    final hasil = await showDialog<Map<String, String>>(
      context: context,
      builder: (context) => _DialogEditProfil(
        namaAwal: user.nama,
        teleponAwal: user.nomorTelepon ?? '',
      ),
    );

    if (hasil == null || !mounted) {
      return;
    }

    final berhasil = await auth.updateProfile(
      nama: hasil['nama']!,
      nomorTelepon: hasil['telepon']!.isEmpty ? null : hasil['telepon'],
    );

    if (!mounted) {
      return;
    }

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          berhasil
              ? 'Profil berhasil diperbarui.'
              : auth.errorMessage ?? 'Profil gagal diperbarui.',
        ),
      ),
    );
  }

  Future<void> _keluar() async {
    final setuju = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Keluar dari akun?'),
        content: const Text(
          'Anda perlu masuk kembali untuk memantau pemesanan.',
        ),
        actions: <Widget>[
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Batal'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );

    if (setuju == true && mounted) {
      context.read<PemesananProvider>().reset();
      await context.read<AuthProvider>().logout();
    }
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
    final auth = context.watch<AuthProvider>();
    final masterData = context.watch<MasterDataProvider>();
    final user = auth.user;

    if (user == null) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    final inisial = user.nama.isEmpty
        ? '?'
        : user.nama.trim().substring(0, 1).toUpperCase();

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            const Text('Profil'),
            Text(
              'Kelola akun dan kontak',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: AppTheme.muted,
                fontSize: 11,
              ),
            ),
          ],
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
        children: <Widget>[
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              gradient: AppTheme.heroGradient,
              borderRadius: BorderRadius.circular(22),
              boxShadow: <BoxShadow>[
                BoxShadow(
                  color: AppTheme.primary.withValues(alpha: 0.18),
                  blurRadius: 24,
                  offset: const Offset(0, 12),
                ),
              ],
            ),
            child: Row(
              children: <Widget>[
                CircleAvatar(
                  radius: 30,
                  backgroundColor: Colors.white,
                  child: Text(
                    inisial,
                    style: const TextStyle(
                      color: AppTheme.primary,
                      fontSize: 24,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        user.nama,
                        style: Theme.of(context).textTheme.titleLarge?.copyWith(
                          color: Colors.white,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        user.email,
                        style: Theme.of(context).textTheme.bodySmall?.copyWith(
                          color: Colors.white.withValues(alpha: 0.72),
                        ),
                      ),
                      const SizedBox(height: 7),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 9,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(999),
                          border: Border.all(
                            color: Colors.white.withValues(alpha: 0.16),
                          ),
                        ),
                        child: Text(
                          user.roleLabel,
                          style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                            color: Colors.white,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          Card(
            child: Column(
              children: <Widget>[
                ListTile(
                  leading: const Icon(Icons.badge_outlined),
                  title: const Text('Nama lengkap'),
                  subtitle: Text(user.nama),
                ),
                const Divider(height: 1),
                ListTile(
                  leading: const Icon(Icons.mail_outline_rounded),
                  title: const Text('Email'),
                  subtitle: Text(user.email),
                ),
                const Divider(height: 1),
                ListTile(
                  leading: const Icon(Icons.phone_outlined),
                  title: const Text('Nomor telepon'),
                  subtitle: Text(
                    user.nomorTelepon == null || user.nomorTelepon!.isEmpty
                        ? 'Belum diisi'
                        : user.nomorTelepon!,
                  ),
                ),
                const Divider(height: 1),
                ListTile(
                  leading: const Icon(Icons.verified_user_outlined),
                  title: const Text('Status akun'),
                  subtitle: Text(user.aktif ? 'Aktif' : 'Tidak aktif'),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: auth.isLoading ? null : _editProfil,
            icon: const Icon(Icons.edit_outlined),
            label: const Text('Edit Profil'),
          ),
          const SizedBox(height: 12),
          _kartuKontak(masterData.kontak),
          const SizedBox(height: 12),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Text(
                    'Tentang Aplikasi',
                    style: Theme.of(context).textTheme.titleMedium?.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: 6),
                  const Text(
                    '${AppConfig.appName} digunakan untuk mengajukan dan '
                    'memantau kunjungan kelompok ke Bogor Library & Gallery.',
                  ),
                  const SizedBox(height: 6),
                  Text(
                    'Versi 1.0.0',
                    style: Theme.of(context).textTheme.bodySmall,
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 16),
          OutlinedButton.icon(
            onPressed: auth.isLoading ? null : _keluar,
            icon: const Icon(Icons.logout_rounded),
            label: const Text('Keluar'),
            style: OutlinedButton.styleFrom(
              foregroundColor: const Color(0xFFBE123C),
              side: const BorderSide(color: Color(0xFFFECDD3)),
            ),
          ),
          const SizedBox(height: 12),
          Center(
            child: Text(
              'Masuk sebagai ${user.email}',
              style: Theme.of(
                context,
              ).textTheme.bodySmall?.copyWith(color: const Color(0xFF94A3B8)),
            ),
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
            Text(
              'Kontak Pengelola',
              style: Theme.of(
                context,
              ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700),
            ),
            const SizedBox(height: 10),
            if (kontak == null ||
                (kontak.whatsapp.isEmpty &&
                    kontak.email.isEmpty &&
                    kontak.instagram.isEmpty))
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
}

class _DialogEditProfil extends StatefulWidget {
  const _DialogEditProfil({required this.namaAwal, required this.teleponAwal});

  final String namaAwal;
  final String teleponAwal;

  @override
  State<_DialogEditProfil> createState() => _DialogEditProfilState();
}

class _DialogEditProfilState extends State<_DialogEditProfil> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _namaController;
  late final TextEditingController _teleponController;

  @override
  void initState() {
    super.initState();
    _namaController = TextEditingController(text: widget.namaAwal);
    _teleponController = TextEditingController(text: widget.teleponAwal);
  }

  @override
  void dispose() {
    _namaController.dispose();
    _teleponController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Edit Profil'),
      content: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            TextFormField(
              controller: _namaController,
              textInputAction: TextInputAction.next,
              decoration: const InputDecoration(labelText: 'Nama lengkap'),
              validator: (value) {
                if (value == null || value.trim().isEmpty) {
                  return 'Nama wajib diisi.';
                }

                return null;
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _teleponController,
              keyboardType: TextInputType.phone,
              decoration: const InputDecoration(
                labelText: 'Nomor telepon (opsional)',
              ),
            ),
          ],
        ),
      ),
      actions: <Widget>[
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Batal'),
        ),
        FilledButton(
          onPressed: () {
            if (_formKey.currentState!.validate()) {
              Navigator.of(context).pop(<String, String>{
                'nama': _namaController.text.trim(),
                'telepon': _teleponController.text.trim(),
              });
            }
          },
          child: const Text('Simpan'),
        ),
      ],
    );
  }
}
