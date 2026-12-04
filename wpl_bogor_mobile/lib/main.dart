import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:provider/provider.dart';

import 'core/config/app_config.dart';
import 'core/network/api_client.dart';
import 'core/storage/token_storage.dart';
import 'core/theme/app_theme.dart';
import 'features/auth/data/auth_repository.dart';
import 'features/auth/providers/auth_provider.dart';
import 'features/auth/screens/auth_gate.dart';
import 'features/master_data/data/master_data_repository.dart';
import 'features/master_data/providers/master_data_provider.dart';
import 'features/pemesanan/data/pemesanan_repository.dart';
import 'features/pemesanan/providers/pemesanan_provider.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('id_ID');

  final tokenStorage = TokenStorage();
  final apiClient = ApiClient(tokenStorage);

  runApp(
    MultiProvider(
      providers: [
        Provider<ApiClient>.value(value: apiClient),
        ChangeNotifierProvider<AuthProvider>(
          create: (_) => AuthProvider(
            AuthRepository(client: apiClient, storage: tokenStorage),
          )..init(),
        ),
        ChangeNotifierProvider<MasterDataProvider>(
          create: (_) => MasterDataProvider(MasterDataRepository(apiClient)),
        ),
        ChangeNotifierProvider<PemesananProvider>(
          create: (_) => PemesananProvider(PemesananRepository(apiClient)),
        ),
      ],
      child: const WplBogorApp(),
    ),
  );
}

class WplBogorApp extends StatelessWidget {
  const WplBogorApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: AppConfig.appName,
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light,
      locale: const Locale('id', 'ID'),
      supportedLocales: const <Locale>[
        Locale('id', 'ID'),
        Locale('en', 'US'),
      ],
      localizationsDelegates: const <LocalizationsDelegate<dynamic>>[
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      home: const AuthGate(),
    );
  }
}
