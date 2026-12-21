import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'l10n/strings.dart';
import 'screens/barcode_screen.dart';
import 'screens/billing_screen.dart';
import 'screens/profile_screen.dart';
import 'screens/qr_generator_screen.dart';
import 'screens/qr_scanner_screen.dart';
import 'widgets/glass_ui.dart';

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

  ThemeData _buildTheme(Brightness brightness) {
    final isDark = brightness == Brightness.dark;
    final scheme = ColorScheme.fromSeed(
      seedColor: isDark ? const Color(0xFF3B82F6) : const Color(0xFF1455A0),
      brightness: brightness,
    );
    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      scaffoldBackgroundColor: Colors.transparent,
      appBarTheme: const AppBarTheme(
        backgroundColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: isDark ? Colors.white.withValues(alpha: 0.08) : Colors.white.withValues(alpha: 0.72),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(16),
          borderSide: BorderSide(color: isDark ? Colors.white24 : const Color(0xFFD0E2FA)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(16),
          borderSide: BorderSide(color: isDark ? Colors.white24 : const Color(0xFFD0E2FA)),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(16),
          borderSide: const BorderSide(color: Color(0xFF2878D0), width: 1.6),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          minimumSize: const Size.fromHeight(50),
          backgroundColor: const Color(0xFF1455A0),
          foregroundColor: Colors.white,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
          textStyle: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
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
      theme: _buildTheme(Brightness.light),
      darkTheme: _buildTheme(Brightness.dark),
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

    return GlassBackdrop(
      child: Scaffold(
        extendBody: true,
        backgroundColor: Colors.transparent,
        appBar: AppBar(
          title: Text(s.appTitle, style: const TextStyle(fontWeight: FontWeight.w800)),
          actions: [
            Padding(
              padding: const EdgeInsetsDirectional.only(end: 12),
              child: IconButton.filledTonal(
                icon: Icon(widget.isDark ? Icons.light_mode_rounded : Icons.dark_mode_rounded),
                onPressed: widget.onToggleTheme,
              ),
            ),
          ],
        ),
        body: AnimatedSwitcher(
          duration: const Duration(milliseconds: 220),
          child: KeyedSubtree(key: ValueKey(_index), child: pages[_index]),
        ),
        bottomNavigationBar: FloatingPillNavBar(
          selectedIndex: _index,
          onSelect: (i) => setState(() => _index = i),
        ),
      ),
    );
  }
}
