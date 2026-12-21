import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import '../l10n/strings.dart';
import '../services/history_store.dart';
import '../widgets/glass_ui.dart';

class QrScannerScreen extends StatefulWidget {
  const QrScannerScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  State<QrScannerScreen> createState() => _QrScannerScreenState();
}

class _QrScannerScreenState extends State<QrScannerScreen> {
  String? _lastValue;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 108),
      child: Column(
        children: [
          GlassSurface(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            child: Text(widget.strings.scanHint, textAlign: TextAlign.center),
          ),
          const SizedBox(height: 14),
          Expanded(
            child: GlassSurface(
              padding: const EdgeInsets.all(6),
              borderRadius: 24,
              child: ClipRRect(
                borderRadius: BorderRadius.circular(18),
                child: MobileScanner(
                  onDetect: (capture) {
                    for (final barcode in capture.barcodes) {
                      final raw = barcode.rawValue;
                      if (raw != null && raw.isNotEmpty && raw != _lastValue) {
                        setState(() => _lastValue = raw);
                        HistoryStore.add(kind: 'scan', title: 'Scanned Code', value: raw);
                      }
                    }
                  },
                ),
              ),
            ),
          ),
          if (_lastValue != null) ...[
            const SizedBox(height: 12),
            GlassSurface(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              child: ListTile(
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.check_circle_rounded, color: Color(0xFF10B981)),
                title: const Text('Scanned & Saved', style: TextStyle(fontWeight: FontWeight.w700)),
                subtitle: SelectableText(_lastValue!),
                trailing: IconButton(
                  icon: const Icon(Icons.clear_rounded),
                  onPressed: () => setState(() => _lastValue = null),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}
