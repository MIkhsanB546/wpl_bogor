import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../master_data/models/master_data_models.dart';
import '../../master_data/providers/master_data_provider.dart';
import '../providers/pemesanan_provider.dart';

class PemesananFormScreen extends StatefulWidget {
  const PemesananFormScreen({super.key});

  @override
  State<PemesananFormScreen> createState() => _PemesananFormScreenState();
}

class _PemesananFormScreenState extends State<PemesananFormScreen> {
  static const List<String> _jenisKelompok = <String>[
    'Sekolah',
    'Universitas',
    'Instansi',
    'Komunitas',
    'Keluarga',
    'Lainnya',
  ];

  final _formKey = GlobalKey<FormState>();
  final _namaController = TextEditingController();
  final _anakController = TextEditingController(text: '0');
  final _dewasaController = TextEditingController(text: '1');
  final _snackController = TextEditingController(text: '0');
  final _catatanController = TextEditingController();

  DateTime _tanggal = DateTime.now();
  String _jenis = _jenisKelompok.first;
  final Set<int> _dipilih = <int>{};
  final Map<int, int> _tarif = <int, int>{};
  bool _snackManual = false;

  @override
  void initState() {
    super.initState();
    _anakController.addListener(_perbaruiPerkiraan);
    _dewasaController.addListener(_perbaruiPerkiraan);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        context.read<MasterDataProvider>().load(paksa: true);
      }
    });
  }

  @override
  void dispose() {
    _anakController.removeListener(_perbaruiPerkiraan);
    _dewasaController.removeListener(_perbaruiPerkiraan);
    _namaController.dispose();
    _anakController.dispose();
    _dewasaController.dispose();
    _snackController.dispose();
    _catatanController.dispose();
    super.dispose();
  }

  int get _jumlahAnak => int.tryParse(_anakController.text) ?? 0;

  int get _jumlahDewasa => int.tryParse(_dewasaController.text) ?? 0;

  int get _jumlahPeserta => _jumlahAnak + _jumlahDewasa;

  int get _jumlahSnack => int.tryParse(_snackController.text) ?? _jumlahAnak;

  int get _hargaSnack {
    final harga = context.read<MasterDataProvider>().kontak?.hargaSnack ?? 0;

    return harga > 0 ? harga : 0;
  }

  int get _hargaLayananPerOrang {
    var harga = 0;

    for (final fasilitas in context.read<MasterDataProvider>().fasilitas) {
      if (!_dipilih.contains(fasilitas.id) || fasilitas.tarif.isEmpty) {
        continue;
      }

      final tarif = _tarifUntuk(fasilitas);

      if (tarif != null) {
        harga += tarif.harga;
      }
    }

    return harga;
  }

  int get _biayaLayanan => _hargaLayananPerOrang * _jumlahPeserta;

  int get _biayaSnack => _jumlahSnack * _hargaSnack;

  int get _estimasiTotal => _biayaLayanan + _biayaSnack;

  Widget _barisBiaya(
    String label,
    String rincian,
    int nilai, {
    String? nilaiTeks,
  }) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Text(
                label,
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: Color(0xFF475569),
                ),
              ),
              Text(
                rincian,
                style: const TextStyle(fontSize: 10, color: Color(0xFF94A3B8)),
              ),
            ],
          ),
        ),
        const SizedBox(width: 8),
        Text(
          nilaiTeks ?? formatRupiah(nilai),
          style: const TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w600,
            color: Color(0xFF0F172A),
          ),
        ),
      ],
    );
  }

  TarifFasilitas? _tarifUntuk(Fasilitas fasilitas) {
    final id = _tarif[fasilitas.id];

    for (final item in fasilitas.tarif) {
      if (item.id == id) {
        return item;
      }
    }

    return fasilitas.tarif.isEmpty ? null : fasilitas.tarif.first;
  }

  void _perbaruiPerkiraan() {
    if (mounted) {
      setState(() {});
    }
  }

  void _ubahJumlahAnak(String value) {
    final jumlah = int.tryParse(value) ?? 0;

    if (!_snackManual) {
      _snackController.text = jumlah.toString();
    }

    setState(() {});
  }

  Future<void> _pilihTanggal() async {
    final hariIni = DateTime.now();
    final awal = DateTime(hariIni.year, hariIni.month, hariIni.day);

    final hasil = await showDatePicker(
      context: context,
      initialDate: _tanggal.isBefore(awal) ? awal : _tanggal,
      firstDate: awal,
      lastDate: awal.add(const Duration(days: 365)),
      helpText: 'Pilih tanggal kunjungan',
    );

    if (hasil != null) {
      setState(() {
        _tanggal = hasil;
      });
    }
  }

  void _toggleFasilitas(Fasilitas fasilitas, bool dipilih) {
    setState(() {
      if (dipilih) {
        _dipilih.add(fasilitas.id);

        if (fasilitas.tarif.isNotEmpty && !_tarif.containsKey(fasilitas.id)) {
          _tarif[fasilitas.id] = fasilitas.tarif.first.id;
        }
      } else {
        _dipilih.remove(fasilitas.id);
      }
    });
  }

  Future<void> _kirim() async {
    if (!_formKey.currentState!.validate()) {
      return;
    }

    if (_jumlahPeserta < 1) {
      _tampilkanPesan('Jumlah peserta minimal 1 orang.');
      return;
    }

    if (_dipilih.isEmpty) {
      _tampilkanPesan('Pilih minimal satu fasilitas.');
      return;
    }

    FocusScope.of(context).unfocus();

    final pengguna = context.read<PemesananProvider>();
    final payload = <String, dynamic>{
      'nama_kelompok': _namaController.text.trim(),
      'jenis_kelompok': _jenis,
      'tanggal_kunjungan':
          '${_tanggal.year.toString().padLeft(4, '0')}-'
          '${_tanggal.month.toString().padLeft(2, '0')}-'
          '${_tanggal.day.toString().padLeft(2, '0')}',
      'jumlah_anak': _jumlahAnak,
      'jumlah_dewasa': _jumlahDewasa,
      'jumlah_snack': int.tryParse(_snackController.text) ?? _jumlahAnak,
      'catatan': _catatanController.text.trim().isEmpty
          ? null
          : _catatanController.text.trim(),
      'fasilitas': _dipilih.map((fasilitasId) {
        final tarifId = _tarif[fasilitasId];

        return <String, dynamic>{
          'fasilitas_id': fasilitasId,
          'tarif_fasilitas_id': tarifId,
        };
      }).toList(),
    };

    final pemesanan = await pengguna.buat(payload);

    if (!mounted) {
      return;
    }

    if (pemesanan == null) {
      _tampilkanPesan(pengguna.errorAksi ?? 'Pemesanan gagal dibuat.');

      return;
    }

    Navigator.of(context).pop(pemesanan);
  }

  void _tampilkanPesan(String pesan) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(pesan)));
  }

  @override
  Widget build(BuildContext context) {
    final masterData = context.watch<MasterDataProvider>();
    final pemesanan = context.watch<PemesananProvider>();
    final hargaSnack = _hargaSnack;
    final jumlahSnack = _jumlahSnack;
    final snackGratis = hargaSnack == 0;

    return Scaffold(
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            const Text('Ajukan Kunjungan'),
            Text(
              'Lengkapi data kunjungan kelompok',
              style: Theme.of(context).textTheme.bodySmall?.copyWith(
                color: AppTheme.muted,
                fontSize: 11,
              ),
            ),
          ],
        ),
      ),
      body: SafeArea(
        child: Form(
          key: _formKey,
          child: ListView(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
            children: <Widget>[
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: AppTheme.softBlue,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: AppTheme.primary.withValues(alpha: 0.1),
                  ),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    const Icon(
                      Icons.info_outline_rounded,
                      size: 19,
                      color: AppTheme.primary,
                    ),
                    const SizedBox(width: 9),
                    Expanded(
                      child: Text(
                        'Pemesanan akan ditinjau admin. Jika jadwal tidak '
                        'tersedia, admin dapat menawarkan tanggal alternatif.',
                        style: Theme.of(context).textTheme.bodySmall?.copyWith(
                          color: AppTheme.primaryDark,
                          height: 1.45,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              _bagian(
                judul: 'Data Kelompok',
                ikon: Icons.groups_rounded,
                anak: <Widget>[
                  TextFormField(
                    controller: _namaController,
                    textInputAction: TextInputAction.next,
                    decoration: const InputDecoration(
                      labelText: 'Nama kelompok',
                      hintText: 'Contoh: SD Negeri 1 Bogor',
                    ),
                    validator: (value) {
                      if (value == null || value.trim().isEmpty) {
                        return 'Nama kelompok wajib diisi.';
                      }

                      return null;
                    },
                  ),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<String>(
                    initialValue: _jenis,
                    decoration: const InputDecoration(
                      labelText: 'Jenis kelompok',
                    ),
                    items: _jenisKelompok
                        .map(
                          (jenis) => DropdownMenuItem<String>(
                            value: jenis,
                            child: Text(jenis),
                          ),
                        )
                        .toList(),
                    onChanged: (value) {
                      if (value != null) {
                        setState(() {
                          _jenis = value;
                        });
                      }
                    },
                  ),
                ],
              ),
              const SizedBox(height: 12),
              _bagian(
                judul: 'Jadwal & Peserta',
                ikon: Icons.event_rounded,
                anak: <Widget>[
                  InkWell(
                    onTap: _pilihTanggal,
                    borderRadius: BorderRadius.circular(12),
                    child: InputDecorator(
                      decoration: const InputDecoration(
                        labelText: 'Tanggal kunjungan',
                        prefixIcon: Icon(Icons.calendar_month_rounded),
                      ),
                      child: Text(formatTanggal(_tanggal)),
                    ),
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: <Widget>[
                      Expanded(
                        child: TextFormField(
                          controller: _anakController,
                          keyboardType: TextInputType.number,
                          inputFormatters: <TextInputFormatter>[
                            FilteringTextInputFormatter.digitsOnly,
                          ],
                          decoration: const InputDecoration(
                            labelText: 'Jumlah anak',
                          ),
                          onChanged: _ubahJumlahAnak,
                          validator: _validasiJumlah,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: TextFormField(
                          controller: _dewasaController,
                          keyboardType: TextInputType.number,
                          inputFormatters: <TextInputFormatter>[
                            FilteringTextInputFormatter.digitsOnly,
                          ],
                          decoration: const InputDecoration(
                            labelText: 'Jumlah dewasa',
                          ),
                          onChanged: (_) => setState(() {}),
                          validator: _validasiJumlah,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    'Total peserta: $_jumlahPeserta orang',
                    style: Theme.of(context).textTheme.bodySmall?.copyWith(
                      color: const Color(0xFF475569),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  const SizedBox(height: 12),
                  TextFormField(
                    controller: _snackController,
                    keyboardType: TextInputType.number,
                    inputFormatters: <TextInputFormatter>[
                      FilteringTextInputFormatter.digitsOnly,
                    ],
                    decoration: InputDecoration(
                      labelText: snackGratis
                          ? 'Jumlah snack (Gratis)'
                          : 'Jumlah snack (${formatRupiah(hargaSnack)}/porsi)',
                      helperText: snackGratis
                          ? 'Snack gratis, terisi otomatis sesuai jumlah anak.'
                          : 'Otomatis mengikuti jumlah anak, bisa diubah.',
                    ),
                    onChanged: (_) {
                      setState(() {
                        _snackManual = true;
                      });
                    },
                  ),
                ],
              ),
              const SizedBox(height: 12),
              _bagian(
                judul: 'Fasilitas',
                ikon: Icons.apartment_rounded,
                anak: <Widget>[
                  if (masterData.isLoading && masterData.fasilitas.isEmpty)
                    const Padding(
                      padding: EdgeInsets.symmetric(vertical: 16),
                      child: Center(child: CircularProgressIndicator()),
                    )
                  else if (masterData.fasilitas.isEmpty)
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(
                          masterData.errorMessage ??
                              'Belum ada fasilitas yang tersedia.',
                          style: Theme.of(context).textTheme.bodySmall,
                        ),
                        if (masterData.errorMessage != null)
                          TextButton(
                            onPressed: () => masterData.load(paksa: true),
                            child: const Text('Coba Lagi'),
                          ),
                      ],
                    )
                  else
                    ...masterData.fasilitas.map(_kartuFasilitas),
                  const SizedBox(height: 4),
                  Text(
                    'Fasilitas tanpa tarif aktif tidak dikenakan biaya.',
                    style: Theme.of(context).textTheme.bodySmall?.copyWith(
                      color: const Color(0xFF64748B),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              _bagian(
                judul: 'Catatan',
                ikon: Icons.edit_note_rounded,
                anak: <Widget>[
                  TextFormField(
                    controller: _catatanController,
                    maxLines: 3,
                    maxLength: 2000,
                    decoration: const InputDecoration(
                      hintText: 'Kebutuhan khusus atau informasi tambahan.',
                      alignLabelWithHint: true,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: AppTheme.softBlue,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: AppTheme.primary.withValues(alpha: 0.12),
                  ),
                ),
                child: Row(
                  children: <Widget>[
                    Container(
                      width: 42,
                      height: 42,
                      decoration: BoxDecoration(
                        color: AppTheme.primary,
                        borderRadius: BorderRadius.circular(13),
                      ),
                      child: const Icon(
                        Icons.receipt_long_rounded,
                        color: Colors.white,
                        size: 22,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            'Perkiraan biaya',
                            style: Theme.of(context).textTheme.bodySmall
                                ?.copyWith(color: AppTheme.muted),
                          ),
                          const SizedBox(height: 6),
                          _barisBiaya(
                            'Biaya layanan',
                            '${formatRupiah(_hargaLayananPerOrang)}/orang × '
                                '$_jumlahPeserta orang',
                            _biayaLayanan,
                          ),
                          const SizedBox(height: 4),
                          _barisBiaya(
                            'Biaya snack',
                            jumlahSnack == 0
                                ? 'Tidak memesan snack'
                                : snackGratis
                                ? 'Snack gratis'
                                : '${formatRupiah(hargaSnack)}/porsi × '
                                      '$jumlahSnack porsi',
                            _biayaSnack,
                            nilaiTeks: jumlahSnack == 0
                                ? formatRupiah(0)
                                : snackGratis
                                ? 'Gratis'
                                : formatRupiah(_biayaSnack),
                          ),
                          const Divider(height: 14),
                          Row(
                            children: <Widget>[
                              Text(
                                'Total',
                                style: Theme.of(context).textTheme.bodySmall
                                    ?.copyWith(
                                      fontWeight: FontWeight.w700,
                                      color: AppTheme.primaryDark,
                                    ),
                              ),
                              const Spacer(),
                              Text(
                                formatRupiah(_estimasiTotal),
                                style: Theme.of(context).textTheme.titleMedium
                                    ?.copyWith(
                                      fontWeight: FontWeight.w800,
                                      color: AppTheme.primaryDark,
                                    ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 8),
              Text(
                'Biaya final ditentukan admin setelah jadwal diperiksa.',
                style: Theme.of(
                  context,
                ).textTheme.bodySmall?.copyWith(color: const Color(0xFF64748B)),
              ),
              const SizedBox(height: 20),
              FilledButton(
                onPressed: pemesanan.isLoadingAksi ? null : _kirim,
                child: pemesanan.isLoadingAksi
                    ? const SizedBox(
                        width: 22,
                        height: 22,
                        child: CircularProgressIndicator(strokeWidth: 2.4),
                      )
                    : const Text('Kirim Pemesanan'),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _kartuFasilitas(Fasilitas fasilitas) {
    final dipilih = _dipilih.contains(fasilitas.id);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        border: Border.all(color: dipilih ? AppTheme.primary : AppTheme.border),
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        children: <Widget>[
          CheckboxListTile(
            value: dipilih,
            onChanged: (value) => _toggleFasilitas(fasilitas, value ?? false),
            title: Text(
              fasilitas.nama,
              style: const TextStyle(fontWeight: FontWeight.w600),
            ),
            subtitle: Text(
              fasilitas.berbayar
                  ? 'Mulai ${formatRupiah(fasilitas.hargaMulai)} / orang'
                  : 'Gratis',
            ),
            secondary: Icon(
              fasilitas.berbayar
                  ? Icons.confirmation_number_outlined
                  : Icons.check_circle_outline,
              color: dipilih ? AppTheme.primary : const Color(0xFF94A3B8),
            ),
            controlAffinity: ListTileControlAffinity.trailing,
          ),
          if (dipilih && fasilitas.tarif.isNotEmpty)
            Padding(
              padding: const EdgeInsets.fromLTRB(8, 0, 8, 8),
              child: RadioGroup<int>(
                groupValue: _tarifUntuk(fasilitas)?.id,
                onChanged: (value) {
                  if (value != null) {
                    setState(() {
                      _tarif[fasilitas.id] = value;
                    });
                  }
                },
                child: Column(
                  children: fasilitas.tarif.map((tarif) {
                    return RadioListTile<int>(
                      value: tarif.id,
                      dense: true,
                      title: Text(tarif.nama),
                      subtitle: Text(formatRupiah(tarif.harga)),
                    );
                  }).toList(),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _bagian({
    required String judul,
    required IconData ikon,
    required List<Widget> anak,
  }) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: <Widget>[
            Row(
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
            ),
            const SizedBox(height: 14),
            ...anak,
          ],
        ),
      ),
    );
  }

  String? _validasiJumlah(String? value) {
    if (value == null || value.isEmpty) {
      return 'Wajib diisi.';
    }

    final jumlah = int.tryParse(value);

    if (jumlah == null || jumlah < 0) {
      return 'Angka tidak valid.';
    }

    if (jumlah > 1000) {
      return 'Maksimal 1000.';
    }

    return null;
  }
}
