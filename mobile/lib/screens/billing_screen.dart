import 'package:flutter/material.dart';
import '../l10n/strings.dart';
import '../widgets/glass_ui.dart';

class BillingScreen extends StatelessWidget {
  const BillingScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final isDark = Theme.of(context).brightness == Brightness.dark;
    final plans = const [
      ('Free', '0 DZD', '10 active QR codes, static QR & basic barcodes', false),
      ('Pro', '1,500 DZD / mo', '200 active QR, dynamic QR, analytics, SVG & PDF', true),
      ('Business', '4,500 DZD / mo', '2,000 active QR, team controls & reports', false),
    ];

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 108),
      children: [
        GlassSurface(
          padding: const EdgeInsets.all(16),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(Icons.shield_outlined, color: Color(0xFFF59E0B)),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  strings.baridiWarning,
                  style: Theme.of(context).textTheme.bodyMedium,
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 4),
          child: Text(
            strings.baridiTitle,
            style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700),
          ),
        ),
        const SizedBox(height: 10),
        for (final p in plans)
          GlassSurface(
            margin: const EdgeInsets.only(bottom: 12),
            padding: const EdgeInsets.all(16),
            opacity: p.$4 ? (isDark ? 0.25 : 0.85) : null,
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(p.$1, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                      const SizedBox(height: 4),
                      Text(p.$3, style: Theme.of(context).textTheme.bodySmall),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                Text(
                  p.$2,
                  style: TextStyle(
                    fontWeight: FontWeight.w800,
                    color: isDark ? const Color(0xFF93C5FD) : const Color(0xFF1455A0),
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }
}
