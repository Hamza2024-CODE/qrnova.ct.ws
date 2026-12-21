import 'package:flutter/material.dart';
import 'package:qr_flutter/qr_flutter.dart';
import '../l10n/strings.dart';
import '../services/history_store.dart';
import '../utils/export_helper.dart';
import '../widgets/glass_ui.dart';

class QrGeneratorScreen extends StatefulWidget {
  const QrGeneratorScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  State<QrGeneratorScreen> createState() => _QrGeneratorScreenState();
}

class _QrGeneratorScreenState extends State<QrGeneratorScreen> {
  final GlobalKey _qrKey = GlobalKey();
  final TextEditingController _input = TextEditingController(text: 'https://qrnova.ct.ws');
  final TextEditingController _title = TextEditingController();
  final TextEditingController _frame = TextEditingController();
  String _type = 'url';
  String _encoded = 'https://qrnova.ct.ws';
  Color _fgColor = const Color(0xFF1455A0);
  bool _dots = false;
  bool _exporting = false;

  void _rebuildPayload() {
    final raw = _input.text.trim();
    String next = raw;
    switch (_type) {
      case 'email':
        next = raw.startsWith('mailto:') ? raw : 'mailto:$raw';
        break;
      case 'phone':
        next = raw.startsWith('tel:') ? raw : 'tel:${raw.replaceAll(RegExp(r'[^0-9+]'), '')}';
        break;
      case 'sms':
        next = 'SMSTO:${raw.replaceAll(RegExp(r'[^0-9+]'), '')}:';
        break;
      case 'whatsapp':
        next = 'https://wa.me/${raw.replaceAll(RegExp(r'[^0-9]'), '')}';
        break;
      case 'wifi':
        next = 'WIFI:T:WPA;S:$raw;P:;;';
        break;
      case 'vcard':
        next = 'BEGIN:VCARD\nVERSION:3.0\nFN:$raw\nEND:VCARD';
        break;
      case 'geo':
        next = raw.startsWith('geo:') ? raw : 'geo:$raw';
        break;
      case 'event':
        next = 'BEGIN:VEVENT\nSUMMARY:$raw\nDTSTART:20261225T100000Z\nEND:VEVENT';
        break;
    }
    setState(() => _encoded = next.isEmpty ? 'https://qrnova.ct.ws' : next);
  }

  Future<void> _saveToHistory() async {
    await HistoryStore.add(
      kind: 'qr',
      title: _title.text.trim().isEmpty ? '${_type.toUpperCase()} QR' : _title.text.trim(),
      value: _encoded,
    );
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(widget.strings.savedToast)));
    }
  }

  Future<void> _exportPng({required bool share}) async {
    if (_exporting) return;
    setState(() => _exporting = true);
    try {
      if (share) {
        final ok = await ExportHelper.sharePngFromBoundary(
          _qrKey,
          filePrefix: 'qrnova_qr_$_type',
          text: _title.text.trim().isEmpty ? 'QRNova QR Code' : _title.text.trim(),
        );
        if (!ok && mounted) {
          ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(widget.strings.pngFailedToast)));
        }
      } else {
        final path = await ExportHelper.savePngFromBoundary(_qrKey, filePrefix: 'qrnova_qr_$_type');
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text(path != null ? widget.strings.pngSavedToast : widget.strings.pngFailedToast)),
          );
        }
      }
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(widget.strings.pngFailedToast)));
      }
    } finally {
      if (mounted) setState(() => _exporting = false);
    }
  }

  @override
  void dispose() {
    _input.dispose();
    _title.dispose();
    _frame.dispose();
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
          child: Column(
            children: [
              RepaintBoundary(
                key: _qrKey,
                child: Container(
                  padding: const EdgeInsets.all(16),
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
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      QrImageView(
                        data: _encoded,
                        version: QrVersions.auto,
                        size: 204,
                        backgroundColor: Colors.white,
                        eyeStyle: QrEyeStyle(
                          eyeShape: _dots ? QrEyeShape.circle : QrEyeShape.square,
                          color: _fgColor,
                        ),
                        dataModuleStyle: QrDataModuleStyle(
                          dataModuleShape: _dots ? QrDataModuleShape.circle : QrDataModuleShape.square,
                          color: _fgColor,
                        ),
                      ),
                      if (_frame.text.trim().isNotEmpty) ...[
                        const SizedBox(height: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 5),
                          decoration: BoxDecoration(color: _fgColor, borderRadius: BorderRadius.circular(999)),
                          child: Text(
                            _frame.text.trim(),
                            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 12),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                alignment: WrapAlignment.center,
                children: [
                  OutlinedButton.icon(
                    onPressed: _saveToHistory,
                    icon: const Icon(Icons.bookmark_add_outlined, size: 18),
                    label: Text(s.saveHistory),
                  ),
                  FilledButton.tonalIcon(
                    onPressed: _exporting ? null : () => _exportPng(share: true),
                    icon: const Icon(Icons.share_rounded, size: 18),
                    label: Text(s.sharePng),
                  ),
                  OutlinedButton.icon(
                    onPressed: _exporting ? null : () => _exportPng(share: false),
                    icon: const Icon(Icons.download_rounded, size: 18),
                    label: Text(s.savePng),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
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
                  DropdownMenuItem(value: 'pdf', child: Text('PDF Link')),
                  DropdownMenuItem(value: 'image', child: Text('Image Link')),
                  DropdownMenuItem(value: 'video', child: Text('Video Link')),
                  DropdownMenuItem(value: 'audio', child: Text('Audio Link')),
                  DropdownMenuItem(value: 'document', child: Text('Document Link')),
                  DropdownMenuItem(value: 'wifi', child: Text('Wi-Fi SSID')),
                  DropdownMenuItem(value: 'vcard', child: Text('vCard Contact')),
                  DropdownMenuItem(value: 'email', child: Text('Email')),
                  DropdownMenuItem(value: 'phone', child: Text('Phone')),
                  DropdownMenuItem(value: 'sms', child: Text('SMS')),
                  DropdownMenuItem(value: 'geo', child: Text('Geo (lat,lng)')),
                  DropdownMenuItem(value: 'whatsapp', child: Text('WhatsApp')),
                  DropdownMenuItem(value: 'social', child: Text('Social Profile')),
                  DropdownMenuItem(value: 'event', child: Text('Calendar Event')),
                  DropdownMenuItem(value: 'menu', child: Text('Digital Menu URL')),
                  DropdownMenuItem(value: 'app', child: Text('App Download URL')),
                ],
                onChanged: (v) {
                  if (v != null) {
                    setState(() => _type = v);
                    _rebuildPayload();
                  }
                },
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _title,
                decoration: InputDecoration(labelText: s.qrTitleLabel),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _input,
                decoration: InputDecoration(labelText: s.qrInputLabel),
                onChanged: (_) => _rebuildPayload(),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _frame,
                maxLength: 24,
                decoration: InputDecoration(labelText: s.qrFrameLabel),
                onChanged: (_) => setState(() {}),
              ),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  ChoiceChip(
                    label: const Text('Blue'),
                    selected: _fgColor == const Color(0xFF1455A0),
                    onSelected: (_) => setState(() => _fgColor = const Color(0xFF1455A0)),
                  ),
                  ChoiceChip(
                    label: const Text('Teal'),
                    selected: _fgColor == const Color(0xFF009688),
                    onSelected: (_) => setState(() => _fgColor = const Color(0xFF009688)),
                  ),
                  ChoiceChip(
                    label: const Text('Slate'),
                    selected: _fgColor == const Color(0xFF0F172A),
                    onSelected: (_) => setState(() => _fgColor = const Color(0xFF0F172A)),
                  ),
                  FilterChip(
                    label: const Text('Rounded Dots'),
                    selected: _dots,
                    onSelected: (v) => setState(() => _dots = v),
                  ),
                ],
              ),
              const SizedBox(height: 14),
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
