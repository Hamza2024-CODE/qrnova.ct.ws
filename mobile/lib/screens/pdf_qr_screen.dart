import 'dart:io';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:qr_flutter/qr_flutter.dart';
import '../l10n/strings.dart';
import '../services/account_store.dart';
import '../services/history_store.dart';
import '../services/qrnova_api.dart';
import '../utils/export_helper.dart';
import '../widgets/glass_ui.dart';

class _PickedFileInfo {
  const _PickedFileInfo({
    required this.name,
    required this.sizeBytes,
    required this.path,
    required this.isValidPdf,
    required this.isPdfExtension,
  });

  final String name;
  final int sizeBytes;
  final String path;
  final bool isValidPdf;
  final bool isPdfExtension;

  String get formattedSize {
    final mb = sizeBytes / 1048576;
    if (mb >= 1) return '${mb.toStringAsFixed(2)} MB';
    return '${(sizeBytes / 1024).toStringAsFixed(1)} KB';
  }
}

class PdfQrScreen extends StatefulWidget {
  const PdfQrScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  State<PdfQrScreen> createState() => _PdfQrScreenState();
}

class _PdfQrScreenState extends State<PdfQrScreen> {
  static const int _maxBytes = 50 * 1024 * 1024; // 50 MB

  final GlobalKey _pdfQrKey = GlobalKey();
  final TextEditingController _urlCtrl = TextEditingController();
  final TextEditingController _titleCtrl = TextEditingController();
  final TextEditingController _frameCtrl = TextEditingController(text: 'SCAN PDF');

  _PickedFileInfo? _pickedFile;
  bool _picking = false;
  bool _exporting = false;
  String _encoded = '';
  Color _fgColor = const Color(0xFF1455A0);
  String _error = '';

  Future<bool> _hasPdfMagicHeader(String filePath) async {
    try {
      final file = File(filePath);
      if (!await file.exists()) return false;
      final stream = file.openRead(0, 5);
      final bytes = <int>[];
      await for (final chunk in stream) {
        bytes.addAll(chunk);
        if (bytes.length >= 5) break;
      }
      if (bytes.length < 5) return false;
      return String.fromCharCodes(bytes.take(5)) == '%PDF-';
    } catch (_) {
      return false;
    }
  }

  Future<void> _pickFile({required bool pdfOnly}) async {
    if (_picking) return;
    setState(() {
      _picking = true;
      _error = '';
    });
    try {
      final result = await FilePicker.pickFiles(
        type: pdfOnly ? FileType.custom : FileType.any,
        allowedExtensions: pdfOnly ? ['pdf'] : null,
        withData: false,
      );
      if (!mounted || result == null || result.files.isEmpty) {
        setState(() => _picking = false);
        return;
      }
      final file = result.files.first;
      final size = file.size;
      if (size > _maxBytes) {
        setState(() {
          _picking = false;
          _pickedFile = null;
          _error = widget.strings.fileTooLargeError;
        });
        return;
      }
      final path = file.path ?? '';
      final isPdfExt = file.name.toLowerCase().endsWith('.pdf');
      var validPdf = false;
      if (isPdfExt && path.isNotEmpty) {
        validPdf = await _hasPdfMagicHeader(path);
        if (!validPdf && mounted) {
          setState(() {
            _picking = false;
            _pickedFile = null;
            _error = widget.strings.invalidPdfHeaderError;
          });
          return;
        }
      }
      if (_titleCtrl.text.trim().isEmpty) {
        final dot = file.name.lastIndexOf('.');
        _titleCtrl.text = dot > 0 ? file.name.substring(0, dot) : file.name;
      }
      setState(() {
        _picking = false;
        _error = '';
        _pickedFile = _PickedFileInfo(
          name: file.name,
          sizeBytes: size,
          path: path,
          isValidPdf: validPdf,
          isPdfExtension: isPdfExt,
        );
      });
    } catch (_) {
      if (mounted) {
        setState(() {
          _picking = false;
          _error = widget.strings.isAr
              ? 'تعذّر فتح مدير الملفات على هذا الجهاز.'
              : 'Could not open file picker on this device.';
        });
      }
    }
  }

  Future<void> _uploadPickedFileToApi() async {
    final f = _pickedFile;
    if (f == null || f.path.isEmpty || _exporting) return;
    await QrNovaApi.instance.init();
    if (!QrNovaApi.instance.isAuthenticated) {
      setState(() {
        _error = widget.strings.isAr
            ? 'سجّل الدخول من تبويب الحساب أولاً لرفع ملف PDF مباشرةً عبر API.'
            : 'Please sign in from the Account tab first to upload PDF directly via API.';
      });
      return;
    }
    setState(() {
      _exporting = true;
      _error = '';
    });
    final fgHex = '#${_fgColor.toARGB32().toRadixString(16).substring(2).toUpperCase()}';
    final res = await QrNovaApi.instance.uploadPdfQr(
      filePath: f.path,
      fileName: f.name,
      title: _titleCtrl.text.trim(),
      fg: fgHex,
    );
    if (!mounted) return;
    if (res.ok && res.data['pdf_url'] != null) {
      final url = res.data['pdf_url'].toString();
      _urlCtrl.text = url;
      setState(() {
        _exporting = false;
        _encoded = url;
      });
      await _saveQr();
    } else {
      setState(() {
        _exporting = false;
        _error = res.error;
      });
    }
  }

  Future<void> _savePickedFileToHistory() async {
    final f = _pickedFile;
    if (f == null) return;
    await HistoryStore.add(
      kind: 'pdf_qr',
      title: _titleCtrl.text.trim().isEmpty ? f.name : _titleCtrl.text.trim(),
      value: f.path.isNotEmpty ? 'file://${f.name} (${f.formattedSize})' : f.name,
    );
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(widget.strings.savedToast)));
    }
  }

  void _generate() {
    final url = _urlCtrl.text.trim();
    final uri = Uri.tryParse(url);
    if (uri == null || !['http', 'https'].contains(uri.scheme) || uri.host.isEmpty) {
      setState(() {
        _error = widget.strings.isAr
            ? 'أدخل رابط ملف صالحاً يبدأ بـ https:// أو http://'
            : 'Please enter a valid http:// or https:// file URL.';
      });
      return;
    }
    setState(() {
      _error = '';
      _encoded = url;
    });
  }

  Future<void> _saveQr() async {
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
    final picked = _pickedFile;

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
              // Interactive Phone File Picker Zone
              Material(
                color: Colors.transparent,
                child: InkWell(
                  borderRadius: BorderRadius.circular(18),
                  onTap: _picking ? null : () => _pickFile(pdfOnly: true),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 20),
                    decoration: BoxDecoration(
                      borderRadius: BorderRadius.circular(18),
                      border: Border.all(
                        color: const Color(0xFF009688).withValues(alpha: picked != null ? 0.8 : 0.48),
                        width: 1.6,
                      ),
                      color: const Color(0xFF009688).withValues(alpha: picked != null ? 0.11 : 0.06),
                    ),
                    child: Column(
                      children: [
                        if (_picking)
                          const Padding(
                            padding: EdgeInsets.all(6),
                            child: SizedBox(width: 26, height: 26, child: CircularProgressIndicator(strokeWidth: 2.5)),
                          )
                        else
                          Icon(
                            picked != null ? Icons.task_alt_rounded : Icons.upload_file_rounded,
                            color: const Color(0xFF009688),
                            size: 34,
                          ),
                        const SizedBox(height: 8),
                        Text(
                          picked != null ? picked.name : s.pdfDropTitle,
                          textAlign: TextAlign.center,
                          style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          picked != null
                              ? '${picked.formattedSize} • ${picked.isValidPdf ? s.validPdfBadge : s.fileSelectedBadge}'
                              : s.pdfDropSub,
                          textAlign: TextAlign.center,
                          style: Theme.of(context).textTheme.bodySmall,
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: _picking ? null : () => _pickFile(pdfOnly: false),
                      icon: const Icon(Icons.attach_file_rounded, size: 18),
                      label: Text(s.pickAnyFileBtn, overflow: TextOverflow.ellipsis),
                    ),
                  ),
                  if (picked != null) ...[
                    const SizedBox(width: 8),
                    IconButton.outlined(
                      tooltip: s.removeFileBtn,
                      onPressed: () => setState(() => _pickedFile = null),
                      icon: const Icon(Icons.close_rounded, color: Color(0xFFEF4444)),
                    ),
                  ],
                ],
              ),
              if (picked != null) ...[
                const SizedBox(height: 12),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(14),
                    color: const Color(0xFF1455A0).withValues(alpha: 0.08),
                    border: Border.all(color: const Color(0xFF1455A0).withValues(alpha: 0.2)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(s.pickedFileHint, style: Theme.of(context).textTheme.bodySmall),
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 8,
                        runSpacing: 8,
                        children: [
                          FilledButton.icon(
                            onPressed: _exporting ? null : _uploadPickedFileToApi,
                            icon: const Icon(Icons.cloud_upload_rounded, size: 18),
                            label: Text(s.isAr ? 'رفع مباشر عبر API وتوليد QR' : 'Upload via API'),
                          ),
                          FilledButton.tonalIcon(
                            onPressed: _savePickedFileToHistory,
                            icon: const Icon(Icons.bookmark_add_outlined, size: 18),
                            label: Text(s.saveFileRecordBtn),
                          ),
                          OutlinedButton.icon(
                            onPressed: () => AccountStore.openWeb(AccountStore.pdfQrWebUrl),
                            icon: const Icon(Icons.open_in_browser_rounded, size: 18),
                            label: Text(s.openWebUploadBtn),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
              const SizedBox(height: 16),
              TextField(
                controller: _urlCtrl,
                keyboardType: TextInputType.url,
                decoration: InputDecoration(
                  labelText: s.pdfUrlLabel,
                  hintText: 'https://drive.google.com/file/d/.../view',
                  prefixIcon: const Icon(Icons.link_rounded),
                ),
              ),
              const SizedBox(height: 14),
              TextField(
                controller: _titleCtrl,
                decoration: InputDecoration(
                  labelText: s.qrTitleLabel,
                  prefixIcon: const Icon(Icons.title_rounded),
                ),
              ),
              const SizedBox(height: 14),
              TextField(
                controller: _frameCtrl,
                maxLength: 24,
                decoration: InputDecoration(
                  labelText: s.qrFrameLabel,
                  prefixIcon: const Icon(Icons.crop_free_rounded),
                  floatingLabelBehavior: FloatingLabelBehavior.always,
                ),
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
                RepaintBoundary(
                  key: _pdfQrKey,
                  child: Container(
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
                ),
                const SizedBox(height: 14),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  alignment: WrapAlignment.center,
                  children: [
                    OutlinedButton.icon(
                      onPressed: _saveQr,
                      icon: const Icon(Icons.bookmark_add_outlined, size: 18),
                      label: Text(s.saveHistory),
                    ),
                    FilledButton.tonalIcon(
                      onPressed: _exporting
                          ? null
                          : () async {
                              setState(() => _exporting = true);
                              try {
                                await ExportHelper.sharePngFromBoundary(
                                  _pdfQrKey,
                                  filePrefix: 'qrnova_pdf_qr',
                                  text: _titleCtrl.text.trim().isEmpty ? 'QRNova PDF QR' : _titleCtrl.text.trim(),
                                );
                              } finally {
                                if (mounted) setState(() => _exporting = false);
                              }
                            },
                      icon: const Icon(Icons.share_rounded, size: 18),
                      label: Text(s.sharePng),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ],
    );
  }
}
