import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import '../l10n/strings.dart';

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
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(12),
          child: Text(widget.strings.scanHint, textAlign: TextAlign.center),
        ),
        Expanded(
          child: ClipRRect(
            borderRadius: BorderRadius.circular(12),
            child: MobileScanner(
              onDetect: (capture) {
                for (final barcode in capture.barcodes) {
                  final raw = barcode.rawValue;
                  if (raw != null && raw.isNotEmpty && raw != _lastValue) {
                    setState(() => _lastValue = raw);
                  }
                }
              },
            ),
          ),
        ),
        if (_lastValue != null)
          Card(
            margin: const EdgeInsets.all(12),
            child: ListTile(
              leading: const Icon(Icons.check_circle, color: Color(0xFF10B981)),
              title: const Text('Scanned Result'),
              subtitle: SelectableText(_lastValue!),
              trailing: IconButton(
                icon: const Icon(Icons.clear),
                onPressed: () => setState(() => _lastValue = null),
              ),
            ),
          ),
      ],
    );
  }
}
