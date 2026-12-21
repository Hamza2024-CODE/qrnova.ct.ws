import 'package:flutter/material.dart';
import '../l10n/strings.dart';
import '../services/history_store.dart';
import '../utils/barcode_encoder.dart';
import '../utils/export_helper.dart';
import '../widgets/glass_ui.dart';

class BarcodeScreen extends StatefulWidget {
  const BarcodeScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  State<BarcodeScreen> createState() => _BarcodeScreenState();
}

class _BarcodeScreenState extends State<BarcodeScreen> {
  final GlobalKey _barcodeKey = GlobalKey();
  final TextEditingController _controller = TextEditingController(text: '590123412345');
  String _format = 'EAN-13';
  BarcodeResult? _barcode;
  String _error = '';
  Color _barColor = const Color(0xFF0F172A);
  bool _exporting = false;

  @override
  void initState() {
    super.initState();
    _generate();
  }

  void _generate() {
    try {
      final res = BarcodeEncoderDart.encode(_format, _controller.text);
      setState(() {
        _barcode = res;
        _error = '';
      });
    } catch (e) {
      setState(() {
        _barcode = null;
        _error = e.toString().replaceFirst('Invalid argument(s): ', '');
      });
    }
  }

  Future<void> _save() async {
    if (_barcode == null) return;
    await HistoryStore.add(
      kind: 'barcode',
      title: '${_barcode!.format} Barcode',
      value: _barcode!.display,
    );
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(widget.strings.savedToast)));
    }
  }

  Future<void> _exportPng({required bool share}) async {
    if (_barcode == null || _exporting) return;
    setState(() => _exporting = true);
    try {
      if (share) {
        await ExportHelper.sharePngFromBoundary(
          _barcodeKey,
          filePrefix: 'qrnova_barcode_${_barcode!.format}',
          text: '${_barcode!.format}: ${_barcode!.display}',
        );
      } else {
        final path = await ExportHelper.savePngFromBoundary(
          _barcodeKey,
          filePrefix: 'qrnova_barcode_${_barcode!.format}',
        );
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
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.strings;
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 108),
      children: [
        if (_barcode != null)
          GlassSurface(
            padding: const EdgeInsets.all(20),
            child: Column(
              children: [
                RepaintBoundary(
                  key: _barcodeKey,
                  child: Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 18),
                    decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(18)),
                    child: Column(
                      children: [
                        SizedBox(
                          width: double.infinity,
                          height: 92,
                          child: CustomPaint(
                            painter: BarcodePainter(pattern: _barcode!.pattern, color: _barColor),
                          ),
                        ),
                        const SizedBox(height: 10),
                        Text(
                          _barcode!.display,
                          style: TextStyle(
                            fontFamily: 'monospace',
                            fontWeight: FontWeight.w800,
                            letterSpacing: 2,
                            color: _barColor,
                            fontSize: 16,
                          ),
                        ),
                        Text(_barcode!.format, style: const TextStyle(color: Color(0xFF64748B), fontSize: 12)),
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
                      onPressed: _save,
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
              Text(s.barcodeHint, style: Theme.of(context).textTheme.bodySmall),
              const SizedBox(height: 12),
              DropdownButtonFormField<String>(
                initialValue: _format,
                decoration: const InputDecoration(labelText: 'Symbology (10 Formats)'),
                items: [
                  for (final fmt in BarcodeEncoderDart.formats)
                    DropdownMenuItem(value: fmt, child: Text(fmt)),
                ],
                onChanged: (v) {
                  if (v != null) {
                    setState(() => _format = v);
                  }
                },
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _controller,
                decoration: const InputDecoration(labelText: 'Barcode Data'),
              ),
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                children: [
                  ChoiceChip(
                    label: const Text('Black'),
                    selected: _barColor == const Color(0xFF0F172A),
                    onSelected: (_) => setState(() => _barColor = const Color(0xFF0F172A)),
                  ),
                  ChoiceChip(
                    label: const Text('Blue'),
                    selected: _barColor == const Color(0xFF1455A0),
                    onSelected: (_) => setState(() => _barColor = const Color(0xFF1455A0)),
                  ),
                ],
              ),
              if (_error.isNotEmpty) ...[
                const SizedBox(height: 10),
                Text(_error, style: const TextStyle(color: Color(0xFFEF4444), fontWeight: FontWeight.w600)),
              ],
              const SizedBox(height: 14),
              FilledButton(onPressed: _generate, child: Text(s.generate)),
            ],
          ),
        ),
      ],
    );
  }
}
