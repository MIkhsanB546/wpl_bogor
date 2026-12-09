import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:wpl_bogor_mobile/core/network/api_client.dart';
import 'package:wpl_bogor_mobile/core/storage/token_storage.dart';
import 'package:wpl_bogor_mobile/core/theme/app_theme.dart';
import 'package:wpl_bogor_mobile/features/auth/data/auth_repository.dart';
import 'package:wpl_bogor_mobile/features/auth/providers/auth_provider.dart';
import 'package:wpl_bogor_mobile/features/auth/screens/auth_gate.dart';
import 'package:wpl_bogor_mobile/features/master_data/data/master_data_repository.dart';
import 'package:wpl_bogor_mobile/features/master_data/models/master_data_models.dart';
import 'package:wpl_bogor_mobile/features/master_data/providers/master_data_provider.dart';

void main() {
  testWidgets('pengunjung tanpa akun melihat halaman informasi', (
    tester,
  ) async {
    _aturUkuranPonsel(tester);
    await tester.pumpWidget(_aplikasiUji());
    await tester.pumpAndSettle();

    expect(
      find.text('Belajar, berkarya,\ndan bertumbuh bersama.'),
      findsOneWidget,
    );
    expect(find.text('Jelajahi Bogor Library & Gallery'), findsOneWidget);
    expect(find.text('Masuk'), findsOneWidget);
    expect(find.text('Daftar Akun'), findsOneWidget);
  });

  testWidgets('ajukan kunjungan diarahkan ke login', (tester) async {
    _aturUkuranPonsel(tester);
    await tester.pumpWidget(_aplikasiUji());
    await tester.pumpAndSettle();

    await tester.tap(find.text('Ajukan Kunjungan').first);
    await tester.pumpAndSettle();

    expect(find.text('Masuk ke akun'), findsOneWidget);
    expect(
      find.textContaining('Masuk untuk melanjutkan pemesanan'),
      findsOneWidget,
    );
  });
}

void _aturUkuranPonsel(WidgetTester tester) {
  tester.view.physicalSize = const Size(390, 844);
  tester.view.devicePixelRatio = 1;
  addTearDown(tester.view.resetPhysicalSize);
  addTearDown(tester.view.resetDevicePixelRatio);
}

Widget _aplikasiUji() {
  return MultiProvider(
    providers: [
      ChangeNotifierProvider<AuthProvider>.value(value: _AuthProviderTamu()),
      ChangeNotifierProvider<MasterDataProvider>(
        create: (_) => MasterDataProvider(_MasterDataRepositoryUji()),
      ),
    ],
    child: MaterialApp(
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light,
      home: const AuthGate(),
    ),
  );
}

class _AuthProviderTamu extends AuthProvider {
  _AuthProviderTamu()
    : super(
        AuthRepository(
          client: ApiClient(TokenStorage()),
          storage: TokenStorage(),
        ),
      );

  @override
  bool get isInitializing => false;

  @override
  bool get isAuthenticated => false;
}

class _MasterDataRepositoryUji extends MasterDataRepository {
  _MasterDataRepositoryUji() : super(ApiClient(TokenStorage()));

  @override
  Future<List<Fasilitas>> ambilFasilitas() async {
    return <Fasilitas>[
      Fasilitas.fromJson(<String, dynamic>{
        'id': 1,
        'nama': 'Tour Galeri',
        'deskripsi': 'Tur berpemandu koleksi galeri.',
        'tarif': <Map<String, dynamic>>[
          <String, dynamic>{'nama': 'Tanpa pemandu', 'harga': 15000},
        ],
      }),
    ];
  }

  @override
  Future<Kontak> ambilKontak() async {
    return const Kontak(
      whatsapp: '6281234567890',
      email: 'info@example.com',
      instagram: '@wplbogor',
      hargaSnack: 5000,
    );
  }
}
