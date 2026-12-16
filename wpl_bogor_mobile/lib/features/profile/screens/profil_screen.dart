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
        emailAwal: user.email,
        teleponAwal: user.nomorTelepon ?? '',
      ),
    );

    if (hasil == null || !mounted) {
      return;
    }

    final berhasil = await auth.updateProfile(
      nama: hasil['nama']!,
      email: hasil['email']!,
      nomorTelepon: hasil['telepon']!.isEmpty ? null : hasil['telepon'],
      currentPassword: hasil['current_password']!.isEmpty
          ? null
          : hasil['current_password'],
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

  Future<void> _ubahKataSandi() async {
    final auth = context.read<AuthProvider>();
    final hasil = await showDialog<Map<String, String>>(
      context: context,
      builder: (context) => const _DialogUbahKataSandi(),
    );

    if (hasil == null || !mounted) {
      return;
    }

    final berhasil = await auth.changePassword(
      currentPassword: hasil['current_password']!,
      password: hasil['password']!,
      passwordConfirmation: hasil['password_confirmation']!,
    );

    if (!mounted) {
      return;
    }

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          berhasil
              ? 'Kata sandi berhasil diperbarui.'
              : auth.errorMessage ?? 'Kata sandi gagal diperbarui.',
        ),
      ),
    );
  }

  Future<void> _hapusAkun() async {
    final auth = context.read<AuthProvider>();
    final pemesanan = context.read<PemesananProvider>();
    final messenger = ScaffoldMessenger.of(context);
    final password = await showDialog<String>(
      context: context,
      builder: (context) => const _DialogHapusAkun(),
    );

    if (password == null || !mounted) {
      return;
    }

    final berhasil = await auth.deleteAccount(password);

    if (berhasil) {
      pemesanan.reset();
      messenger.showSnackBar(
        const SnackBar(content: Text('Akun berhasil dihapus.')),
      );

      return;
    }

    if (!mounted) {
      return;
    }

    messenger.showSnackBar(
      SnackBar(content: Text(auth.errorMessage ?? 'Akun gagal dihapus.')),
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
          const SizedBox(height: 8),
          OutlinedButton.icon(
            onPressed: auth.isLoading ? null : _ubahKataSandi,
            icon: const Icon(Icons.lock_outline_rounded),
            label: const Text('Ubah Kata Sandi'),
          ),
          const SizedBox(height: 8),
          OutlinedButton.icon(
            onPressed: auth.isLoading ? null : _hapusAkun,
            icon: const Icon(Icons.delete_outline_rounded),
            label: const Text('Hapus Akun'),
            style: OutlinedButton.styleFrom(
              foregroundColor: const Color(0xFFBE123C),
              side: const BorderSide(color: Color(0xFFFECDD3)),
            ),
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
  const _DialogEditProfil({
    required this.namaAwal,
    required this.emailAwal,
    required this.teleponAwal,
  });

  final String namaAwal;
  final String emailAwal;
  final String teleponAwal;

  @override
  State<_DialogEditProfil> createState() => _DialogEditProfilState();
}

class _DialogEditProfilState extends State<_DialogEditProfil> {
  final _formKey = GlobalKey<FormState>();
  final _polaEmail = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');
  late final TextEditingController _namaController;
  late final TextEditingController _emailController;
  late final TextEditingController _teleponController;
  late final TextEditingController _passwordController;
  bool _emailBerubah = false;

  @override
  void initState() {
    super.initState();
    _namaController = TextEditingController(text: widget.namaAwal);
    _emailController = TextEditingController(text: widget.emailAwal);
    _teleponController = TextEditingController(text: widget.teleponAwal);
    _passwordController = TextEditingController();
    _emailController.addListener(_periksaEmail);
  }

  @override
  void dispose() {
    _emailController.removeListener(_periksaEmail);
    _namaController.dispose();
    _emailController.dispose();
    _teleponController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  void _periksaEmail() {
    final berubah =
        _emailController.text.trim().toLowerCase() !=
        widget.emailAwal.trim().toLowerCase();

    if (berubah == _emailBerubah) {
      return;
    }

    setState(() {
      _emailBerubah = berubah;

      if (!berubah) {
        _passwordController.clear();
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Edit Profil'),
      scrollable: true,
      content: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            TextFormField(
              controller: _namaController,
              textInputAction: TextInputAction.next,
              autofillHints: const <String>[AutofillHints.name],
              decoration: const InputDecoration(labelText: 'Nama lengkap'),
              validator: (value) {
                if (value == null || value.trim().isEmpty) {
                  return 'Nama wajib diisi.';
                }

                if (value.trim().length > 100) {
                  return 'Nama maksimal 100 karakter.';
                }

                return null;
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _emailController,
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.next,
              autofillHints: const <String>[AutofillHints.email],
              decoration: const InputDecoration(labelText: 'Email'),
              validator: (value) {
                final email = value?.trim() ?? '';

                if (email.isEmpty) {
                  return 'Email wajib diisi.';
                }

                if (!_polaEmail.hasMatch(email)) {
                  return 'Format email tidak valid.';
                }

                return null;
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _teleponController,
              keyboardType: TextInputType.phone,
              textInputAction: _emailBerubah
                  ? TextInputAction.next
                  : TextInputAction.done,
              autofillHints: const <String>[AutofillHints.telephoneNumber],
              decoration: const InputDecoration(
                labelText: 'Nomor telepon (opsional)',
              ),
              validator: (value) {
                if ((value?.trim().length ?? 0) > 20) {
                  return 'Nomor telepon maksimal 20 karakter.';
                }

                return null;
              },
            ),
            if (_emailBerubah) ...<Widget>[
              const SizedBox(height: 12),
              TextFormField(
                controller: _passwordController,
                obscureText: true,
                textInputAction: TextInputAction.done,
                autofillHints: const <String>[AutofillHints.password],
                decoration: const InputDecoration(
                  labelText: 'Kata sandi saat ini',
                  helperText: 'Wajib diisi karena email diubah.',
                ),
                validator: (value) {
                  if (value == null || value.isEmpty) {
                    return 'Kata sandi saat ini wajib diisi.';
                  }

                  return null;
                },
              ),
            ],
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
                'email': _emailController.text.trim(),
                'telepon': _teleponController.text.trim(),
                'current_password': _emailBerubah
                    ? _passwordController.text
                    : '',
              });
            }
          },
          child: const Text('Simpan'),
        ),
      ],
    );
  }
}

class _DialogUbahKataSandi extends StatefulWidget {
  const _DialogUbahKataSandi();

  @override
  State<_DialogUbahKataSandi> createState() => _DialogUbahKataSandiState();
}

class _DialogUbahKataSandiState extends State<_DialogUbahKataSandi> {
  final _formKey = GlobalKey<FormState>();
  final _currentPasswordController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmationController = TextEditingController();

  @override
  void dispose() {
    _currentPasswordController.dispose();
    _passwordController.dispose();
    _confirmationController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Ubah Kata Sandi'),
      scrollable: true,
      content: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            TextFormField(
              controller: _currentPasswordController,
              obscureText: true,
              textInputAction: TextInputAction.next,
              autofillHints: const <String>[AutofillHints.password],
              decoration: const InputDecoration(
                labelText: 'Kata sandi saat ini',
              ),
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return 'Kata sandi saat ini wajib diisi.';
                }

                return null;
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _passwordController,
              obscureText: true,
              textInputAction: TextInputAction.next,
              autofillHints: const <String>[AutofillHints.newPassword],
              decoration: const InputDecoration(
                labelText: 'Kata sandi baru',
                helperText: 'Minimal 8 karakter.',
              ),
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return 'Kata sandi baru wajib diisi.';
                }

                if (value.length < 8) {
                  return 'Kata sandi baru minimal 8 karakter.';
                }

                return null;
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _confirmationController,
              obscureText: true,
              textInputAction: TextInputAction.done,
              autofillHints: const <String>[AutofillHints.newPassword],
              decoration: const InputDecoration(
                labelText: 'Ulangi kata sandi baru',
              ),
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return 'Konfirmasi kata sandi baru wajib diisi.';
                }

                if (value != _passwordController.text) {
                  return 'Konfirmasi kata sandi baru tidak cocok.';
                }

                return null;
              },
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
                'current_password': _currentPasswordController.text,
                'password': _passwordController.text,
                'password_confirmation': _confirmationController.text,
              });
            }
          },
          child: const Text('Simpan'),
        ),
      ],
    );
  }
}

class _DialogHapusAkun extends StatefulWidget {
  const _DialogHapusAkun();

  @override
  State<_DialogHapusAkun> createState() => _DialogHapusAkunState();
}

class _DialogHapusAkunState extends State<_DialogHapusAkun> {
  final _formKey = GlobalKey<FormState>();
  final _passwordController = TextEditingController();
  bool _setuju = false;

  @override
  void dispose() {
    _passwordController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Hapus Akun?'),
      scrollable: true,
      content: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            const Text(
              'Akun tidak dapat dipakai lagi setelah dihapus. Data pribadi akan '
              'dianonimkan dan riwayat pemesanan tetap disimpan.',
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _passwordController,
              obscureText: true,
              textInputAction: TextInputAction.done,
              autofillHints: const <String>[AutofillHints.password],
              decoration: const InputDecoration(labelText: 'Kata sandi akun'),
              validator: (value) {
                if (value == null || value.isEmpty) {
                  return 'Kata sandi wajib diisi untuk menghapus akun.';
                }

                return null;
              },
            ),
            const SizedBox(height: 8),
            CheckboxListTile(
              value: _setuju,
              onChanged: (value) {
                setState(() {
                  _setuju = value ?? false;
                });
              },
              contentPadding: EdgeInsets.zero,
              controlAffinity: ListTileControlAffinity.leading,
              title: const Text(
                'Saya memahami bahwa akun ini akan dihapus dan tidak dapat dipulihkan.',
                style: TextStyle(fontSize: 13),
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
          onPressed: !_setuju
              ? null
              : () {
                  if (_formKey.currentState!.validate()) {
                    Navigator.of(context).pop(_passwordController.text);
                  }
                },
          style: FilledButton.styleFrom(
            backgroundColor: const Color(0xFFBE123C),
            foregroundColor: Colors.white,
          ),
          child: const Text('Hapus Akun'),
        ),
      ],
    );
  }
}
