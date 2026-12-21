import 'package:flutter/material.dart';
import '../l10n/strings.dart';
import '../widgets/glass_ui.dart';

class BarcodeScreen extends StatefulWidget {
  const BarcodeScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  State<BarcodeScreen> createState() => _BarcodeScreenState();
}

class _BarcodeScreenState extends State<BarcodeScreen> {
  final TextEditingController _controller = TextEditingController(text: '590123412345');
  String _format = 'EAN-13';
  String _result = '';

  String _gs1CheckDigit(String digits) {
    int sum = 0;
    for (int i = 0; i < digits.length; i++) {
      final d = int.parse(digits[digits.length - 1 - i]);
      sum += (i % 2 == 0) ? d * 3 : d;
    }
    return ((10 - (sum % 10)) % 10).toString();
  }

  void _validate() {
    final val = _controller.text.trim();
    if (_format == 'EAN-13') {
      if (!RegExp(r'^\d{12,13}$').hasMatch(val)) {
        setState(() => _result = 'EAN-13 requires 12 or 13 digits.');
        return;
      }
      final body = val.substring(0, 12);
      final check = _gs1CheckDigit(body);
      setState(() => _result = 'Valid EAN-13: $body$check (Check digit: $check)');
      return;
    }
    if (_format == 'UPC-A') {
      if (!RegExp(r'^\d{11,12}$').hasMatch(val)) {
        setState(() => _result = 'UPC-A requires 11 or 12 digits.');
        return;
      }
      final body = val.substring(0, 11);
      final check = _gs1CheckDigit(body);
      setState(() => _result = 'Valid UPC-A: $body$check (Check digit: $check)');
      return;
    }
    setState(() => _result = val.isNotEmpty ? '$_format payload ready: $val' : 'Payload cannot be empty.');
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 108),
      children: [
        GlassSurface(
          padding: const EdgeInsets.all(18),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(widget.strings.barcodeHint, style: Theme.of(context).textTheme.bodyMedium),
              const SizedBox(height: 14),
              DropdownButtonFormField<String>(
                initialValue: _format,
                decoration: const InputDecoration(labelText: 'Format'),
                items: const [
                  DropdownMenuItem(value: 'EAN-13', child: Text('EAN-13')),
                  DropdownMenuItem(value: 'EAN-8', child: Text('EAN-8')),
                  DropdownMenuItem(value: 'UPC-A', child: Text('UPC-A')),
                  DropdownMenuItem(value: 'Code 128', child: Text('Code 128')),
                  DropdownMenuItem(value: 'Code 39', child: Text('Code 39')),
                ],
                onChanged: (v) {
                  if (v != null) setState(() => _format = v);
                },
              ),
              const SizedBox(height: 14),
              TextField(
                controller: _controller,
                decoration: const InputDecoration(labelText: 'Barcode Digits / Text'),
              ),
              const SizedBox(height: 16),
              FilledButton(onPressed: _validate, child: const Text('Validate & Calculate Check Digit')),
            ],
          ),
        ),
        if (_result.isNotEmpty) ...[
          const SizedBox(height: 14),
          GlassSurface(
            padding: const EdgeInsets.all(16),
            child: SelectableText(_result, style: const TextStyle(fontWeight: FontWeight.w600)),
          ),
        ],
      ],
    );
  }
}
