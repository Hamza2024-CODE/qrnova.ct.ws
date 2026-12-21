import 'package:flutter/material.dart';
import 'package:qr_flutter/qr_flutter.dart';
import '../l10n/strings.dart';
import '../services/history_store.dart';
import '../widgets/glass_ui.dart';

class PdfQrScreen extends StatefulWidget {
  const PdfQrScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  State<PdfQrScreen> createState() => _PdfQrScreenState();
}

class _PdfQrScreenState extends State<PdfQrScreen> {
  final TextEditingController _urlCtrl = TextEditingController();
  final TextEditingController _titleCtrl = TextEditingController();
  final TextEditingController _frameCtrl = TextEditingController(text: 'SCAN PDF');
  String _encoded = '';
  Color _fgColor = const Color(0xFF1455A0);
  String _error = '';

  void _generate() {
    final url = _urlCtrl.text.trim();
    final uri = Uri.tryParse(url);
    if (uri == null || !['http', 'https'].contains(uri.scheme) || uri.host.isEmpty) {
      setState(() {
        _error = widget.strings.isAr
            ? 'أدخل رابط PDF صالحاً يبدأ بـ https:// أو http://'
            : 'Please enter a valid http:// or https:// PDF URL.';
      });
      return;
    }
    setState(() {
      _error = '';
      _encoded = url;
    });
  }

  Future<void> _save() async {
    if (_encoded.isEmpty) return;
    await HistoryStore.add(
      kind: 'pdf_qr',
      title: _titleCtrl.text.trim().isEmpty ? 'PDF Document' : _titleCtrl.text.trim(),
      value: _encoded,
    );
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(widget.strings.savedToast)));
    }
  }

  @override
  void dispose() {
    _urlCtrl.dispose();
    _titleCtrl.dispose();
    _frameCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.strings;
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 108),
      children: [
        GlassSurface(
          padding: const EdgeInsets.all(20),
          child: Column(
            children: [
              Container(
                width: 64,
                height: 64,
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(20),
                  gradient: const LinearGradient(colors: [Color(0xFF1455A0), Color(0xFF009688)]),
                ),
                child: const Icon(Icons.picture_as_pdf_rounded, color: Colors.white, size: 32),
              ),
              const SizedBox(height: 12),
              Text(
                s.pdfTitle,
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 6),
              Text(
                s.pdfSubtitle,
                textAlign: TextAlign.center,
                style: Theme.of(context).textTheme.bodySmall,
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
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 16),
                decoration: BoxDecoration(
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: const Color(0xFF009688).withValues(alpha: 0.45), width: 1.5),
                  color: const Color(0xFF009688).withValues(alpha: 0.06),
                ),
                child: Column(
                  children: [
                    const Icon(Icons.cloud_upload_outlined, color: Color(0xFF009688), size: 30),
                    const SizedBox(height: 6),
                    Text(s.pdfDropTitle, style: const TextStyle(fontWeight: FontWeight.w700)),
                    const SizedBox(height: 2),
                    Text(s.pdfDropSub, textAlign: TextAlign.center, style: Theme.of(context).textTheme.bodySmall),
                  ],
                ),
              ),
              const SizedBox(height: 14),
              TextField(
                controller: _urlCtrl,
                keyboardType: TextInputType.url,
                decoration: InputDecoration(
                  labelText: s.pdfUrlLabel,
                  hintText: 'https://drive.google.com/file/d/.../view',
                  prefixIcon: const Icon(Icons.link_rounded),
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _titleCtrl,
                decoration: InputDecoration(labelText: s.qrTitleLabel),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _frameCtrl,
                maxLength: 24,
                decoration: InputDecoration(labelText: s.qrFrameLabel),
              ),
              Wrap(
                spacing: 8,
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
                ],
              ),
              if (_error.isNotEmpty) ...[
                const SizedBox(height: 10),
                Text(_error, style: const TextStyle(color: Color(0xFFEF4444), fontWeight: FontWeight.w600)),
              ],
              const SizedBox(height: 14),
              FilledButton.icon(
                onPressed: _generate,
                icon: const Icon(Icons.qr_code_2_rounded),
                label: Text(s.pdfBtn),
              ),
            ],
          ),
        ),
        if (_encoded.isNotEmpty) ...[
          const SizedBox(height: 14),
          GlassSurface(
            padding: const EdgeInsets.all(20),
            child: Column(
              children: [
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(18)),
                  child: Column(
                    children: [
                      QrImageView(
                        data: _encoded,
                        version: QrVersions.auto,
                        size: 200,
                        backgroundColor: Colors.white,
                        eyeStyle: QrEyeStyle(eyeShape: QrEyeShape.square, color: _fgColor),
                        dataModuleStyle: QrDataModuleStyle(dataModuleShape: QrDataModuleShape.square, color: _fgColor),
                      ),
                      if (_frameCtrl.text.trim().isNotEmpty) ...[
                        const SizedBox(height: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 6),
                          decoration: BoxDecoration(color: _fgColor, borderRadius: BorderRadius.circular(999)),
                          child: Text(
                            _frameCtrl.text.trim(),
                            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 13),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                OutlinedButton.icon(
                  onPressed: _save,
                  icon: const Icon(Icons.bookmark_add_outlined),
                  label: Text(s.saveHistory),
                ),
              ],
            ),
          ),
        ],
      ],
    );
  }
}
