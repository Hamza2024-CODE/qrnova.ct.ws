import 'package:flutter/material.dart';
import 'package:qr_flutter/qr_flutter.dart';
import '../l10n/strings.dart';
import '../widgets/glass_ui.dart';

class QrGeneratorScreen extends StatefulWidget {
  const QrGeneratorScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  State<QrGeneratorScreen> createState() => _QrGeneratorScreenState();
}

class _QrGeneratorScreenState extends State<QrGeneratorScreen> {
  final TextEditingController _input = TextEditingController(text: 'https://qrnova.ct.ws');
  String _type = 'url';
  String _encoded = 'https://qrnova.ct.ws';
  Color _fgColor = const Color(0xFF1455A0);

  void _rebuildPayload() {
    final raw = _input.text.trim();
    String next = raw;
    if (_type == 'email' && !raw.startsWith('mailto:')) {
      next = 'mailto:$raw';
    } else if (_type == 'phone' && !raw.startsWith('tel:')) {
      next = 'tel:$raw';
    } else if (_type == 'whatsapp') {
      final digits = raw.replaceAll(RegExp(r'[^0-9]'), '');
      next = 'https://wa.me/$digits';
    } else if (_type == 'wifi') {
      next = 'WIFI:T:WPA;S:$raw;P:;;';
    }
    setState(() => _encoded = next.isEmpty ? 'https://qrnova.ct.ws' : next);
  }

  @override
  void dispose() {
    _input.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.strings;
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 108),
      children: [
        GlassSurface(
          padding: const EdgeInsets.all(22),
          child: Center(
            child: Container(
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(20),
                boxShadow: [
                  BoxShadow(
                    color: _fgColor.withValues(alpha: 0.14),
                    blurRadius: 18,
                    offset: const Offset(0, 6),
                  ),
                ],
              ),
              child: QrImageView(
                data: _encoded,
                version: QrVersions.auto,
                size: 210,
                backgroundColor: Colors.white,
                eyeStyle: QrEyeStyle(eyeShape: QrEyeShape.square, color: _fgColor),
                dataModuleStyle: QrDataModuleStyle(dataModuleShape: QrDataModuleShape.square, color: _fgColor),
              ),
            ),
          ),
        ),
        const SizedBox(height: 16),
        GlassSurface(
          padding: const EdgeInsets.all(18),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              DropdownButtonFormField<String>(
                initialValue: _type,
                decoration: InputDecoration(labelText: s.qrTypeLabel),
                items: const [
                  DropdownMenuItem(value: 'url', child: Text('URL')),
                  DropdownMenuItem(value: 'text', child: Text('Plain Text')),
                  DropdownMenuItem(value: 'email', child: Text('Email')),
                  DropdownMenuItem(value: 'phone', child: Text('Phone')),
                  DropdownMenuItem(value: 'whatsapp', child: Text('WhatsApp')),
                  DropdownMenuItem(value: 'wifi', child: Text('Wi-Fi SSID')),
                ],
                onChanged: (v) {
                  if (v != null) {
                    setState(() => _type = v);
                    _rebuildPayload();
                  }
                },
              ),
              const SizedBox(height: 14),
              TextField(
                controller: _input,
                decoration: InputDecoration(labelText: s.qrInputLabel),
                onChanged: (_) => _rebuildPayload(),
              ),
              const SizedBox(height: 14),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  ChoiceChip(
                    label: const Text('QRNova Blue'),
                    selected: _fgColor == const Color(0xFF1455A0),
                    onSelected: (_) => setState(() => _fgColor = const Color(0xFF1455A0)),
                  ),
                  ChoiceChip(
                    label: const Text('Slate Dark'),
                    selected: _fgColor == const Color(0xFF0F172A),
                    onSelected: (_) => setState(() => _fgColor = const Color(0xFF0F172A)),
                  ),
                  ChoiceChip(
                    label: const Text('Emerald'),
                    selected: _fgColor == const Color(0xFF047857),
                    onSelected: (_) => setState(() => _fgColor = const Color(0xFF047857)),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              FilledButton.icon(
                onPressed: _rebuildPayload,
                icon: const Icon(Icons.qr_code_2_rounded),
                label: Text(s.generate),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
