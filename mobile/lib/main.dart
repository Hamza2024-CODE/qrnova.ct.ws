import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'l10n/strings.dart';
import 'screens/barcode_screen.dart';
import 'screens/billing_screen.dart';
import 'screens/profile_screen.dart';
import 'screens/qr_generator_screen.dart';
import 'screens/qr_scanner_screen.dart';

void main() {
  runApp(const QRNovaApp());
}

class QRNovaApp extends StatefulWidget {
  const QRNovaApp({super.key});

  @override
  State<QRNovaApp> createState() => _QRNovaAppState();
}

class _QRNovaAppState extends State<QRNovaApp> {
  Locale _locale = const Locale('ar');
  ThemeMode _themeMode = ThemeMode.light;

  @override
  Widget build(BuildContext context) {
    final lightScheme = ColorScheme.fromSeed(
      seedColor: const Color(0xFF1455A0),
      brightness: Brightness.light,
    );
    final darkScheme = ColorScheme.fromSeed(
      seedColor: const Color(0xFF3B82F6),
      brightness: Brightness.dark,
    );

    return MaterialApp(
      title: 'QRNova',
      debugShowCheckedModeBanner: false,
      locale: _locale,
      supportedLocales: const [Locale('ar'), Locale('fr'), Locale('en')],
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      theme: ThemeData(useMaterial3: true, colorScheme: lightScheme),
      darkTheme: ThemeData(useMaterial3: true, colorScheme: darkScheme),
      themeMode: _themeMode,
      home: QRNovaHomeShell(
        strings: AppStrings(_locale.languageCode),
        isDark: _themeMode == ThemeMode.dark,
        onLocaleChanged: (l) => setState(() => _locale = l),
        onToggleTheme: () => setState(() {
          _themeMode = _themeMode == ThemeMode.dark ? ThemeMode.light : ThemeMode.dark;
        }),
      ),
    );
  }
}

class QRNovaHomeShell extends StatefulWidget {
  const QRNovaHomeShell({
    super.key,
    required this.strings,
    required this.isDark,
    required this.onLocaleChanged,
    required this.onToggleTheme,
  });

  final AppStrings strings;
  final bool isDark;
  final ValueChanged<Locale> onLocaleChanged;
  final VoidCallback onToggleTheme;

  @override
  State<QRNovaHomeShell> createState() => _QRNovaHomeShellState();
}

class _QRNovaHomeShellState extends State<QRNovaHomeShell> {
  int _index = 0;

  @override
  Widget build(BuildContext context) {
    final s = widget.strings;
    final pages = [
      QrGeneratorScreen(strings: s),
      QrScannerScreen(strings: s),
      BarcodeScreen(strings: s),
      BillingScreen(strings: s),
      ProfileScreen(
        strings: s,
        isDark: widget.isDark,
        onLocaleChanged: widget.onLocaleChanged,
        onToggleTheme: widget.onToggleTheme,
      ),
    ];

    return Scaffold(
      appBar: AppBar(
        title: Text(s.heroTitle),
        actions: [
          IconButton(
            icon: Icon(widget.isDark ? Icons.light_mode : Icons.dark_mode),
            onPressed: widget.onToggleTheme,
          ),
        ],
      ),
      body: pages[_index],
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: [
          NavigationDestination(icon: const Icon(Icons.qr_code_2), label: s.navQr),
          NavigationDestination(icon: const Icon(Icons.qr_code_scanner), label: s.navScan),
          NavigationDestination(icon: const Icon(Icons.view_week), label: s.navBarcode),
          NavigationDestination(icon: const Icon(Icons.credit_card), label: s.navBilling),
          NavigationDestination(icon: const Icon(Icons.person), label: s.navProfile),
        ],
      ),
    );
  }
}
