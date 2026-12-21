import 'package:flutter/material.dart';
import '../l10n/strings.dart';

class BillingScreen extends StatelessWidget {
  const BillingScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  Widget build(BuildContext context) {
    final plans = const [
      ('Free', '0 DZD', '10 active QR codes, static QR & basic barcodes'),
      ('Pro', '1,500 DZD / mo', '200 active QR, dynamic QR, analytics, SVG & PDF'),
      ('Business', '4,500 DZD / mo', '2,000 active QR, team controls & reports'),
    ];

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          color: const Color(0xFFFFF7ED),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(Icons.shield_outlined, color: Color(0xFFB45309)),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    strings.baridiWarning,
                    style: const TextStyle(color: Color(0xFF78350F)),
                  ),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 14),
        Text(strings.baridiTitle, style: Theme.of(context).textTheme.titleMedium),
        const SizedBox(height: 8),
        for (final p in plans)
          Card(
            margin: const EdgeInsets.only(bottom: 10),
            child: ListTile(
              title: Text(p.$1, style: const TextStyle(fontWeight: FontWeight.bold)),
              subtitle: Text(p.$3),
              trailing: Text(p.$2, style: const TextStyle(fontWeight: FontWeight.bold, color: Color(0xFF1455A0))),
            ),
          ),
      ],
    );
  }
}
