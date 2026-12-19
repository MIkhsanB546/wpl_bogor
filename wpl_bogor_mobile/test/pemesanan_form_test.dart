import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:provider/provider.dart';
import 'package:wpl_bogor_mobile/core/network/api_client.dart';
import 'package:wpl_bogor_mobile/core/storage/token_storage.dart';
import 'package:wpl_bogor_mobile/core/theme/app_theme.dart';
import 'package:wpl_bogor_mobile/features/master_data/data/master_data_repository.dart';
import 'package:wpl_bogor_mobile/features/master_data/models/master_data_models.dart';
import 'package:wpl_bogor_mobile/features/master_data/providers/master_data_provider.dart';
import 'package:wpl_bogor_mobile/features/pemesanan/data/pemesanan_repository.dart';
import 'package:wpl_bogor_mobile/features/pemesanan/providers/pemesanan_provider.dart';
import 'package:wpl_bogor_mobile/features/pemesanan/screens/pemesanan_form_screen.dart';

void main() {
  setUpAll(() async {
    await initializeDateFormatting('id_ID');
  });

  testWidgets('snack gratis dari API tidak memakai harga bawaan', (
    tester,
  ) async {
    await _pumpForm(tester, hargaSnack: 0);

    expect(find.text('Jumlah snack (Gratis)'), findsOneWidget);
    expect(
      find.text('Snack gratis, terisi otomatis sesuai jumlah anak.'),
      findsOneWidget,
    );

    await tester.enterText(
      find.widgetWithText(TextFormField, 'Jumlah anak'),
      '2',
    );
    await tester.pump();

    expect(find.text('Snack gratis'), findsOneWidget);
    expect(find.text('Gratis'), findsOneWidget);
    expect(find.textContaining('5.000'), findsNothing);
  });

  testWidgets('harga snack berbayar mengikuti pengaturan API', (tester) async {
    await _pumpForm(tester, hargaSnack: 5000);

    expect(find.text('Jumlah snack (Rp 5.000/porsi)'), findsOneWidget);

    await tester.enterText(
      find.widgetWithText(TextFormField, 'Jumlah anak'),
      '2',
    );
    await tester.pump();

    expect(find.text('Rp 5.000/porsi × 2 porsi'), findsOneWidget);
    expect(find.text('Rp 10.000'), findsNWidgets(2));
  });
}

Future<void> _pumpForm(WidgetTester tester, {required int hargaSnack}) async {
  tester.view.physicalSize = const Size(800, 3000);
  tester.view.devicePixelRatio = 1;
  addTearDown(tester.view.resetPhysicalSize);
  addTearDown(tester.view.resetDevicePixelRatio);

  final apiClient = ApiClient(TokenStorage());

  await tester.pumpWidget(
    MultiProvider(
      providers: [
        ChangeNotifierProvider<MasterDataProvider>(
          create: (_) => MasterDataProvider(
            _MasterDataRepositoryUji(hargaSnack: hargaSnack),
          ),
        ),
        ChangeNotifierProvider<PemesananProvider>(
          create: (_) => PemesananProvider(PemesananRepository(apiClient)),
        ),
      ],
      child: MaterialApp(
        debugShowCheckedModeBanner: false,
        theme: AppTheme.light,
        home: const PemesananFormScreen(),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

class _MasterDataRepositoryUji extends MasterDataRepository {
  _MasterDataRepositoryUji({required this.hargaSnack})
    : super(ApiClient(TokenStorage()));

  final int hargaSnack;

  @override
  Future<List<Fasilitas>> ambilFasilitas() async {
    return <Fasilitas>[];
  }

  @override
  Future<Kontak> ambilKontak() async {
    return Kontak(
      whatsapp: '6281234567890',
      email: 'info@example.com',
      instagram: '@wplbogor',
      hargaSnack: hargaSnack,
    );
  }
}
