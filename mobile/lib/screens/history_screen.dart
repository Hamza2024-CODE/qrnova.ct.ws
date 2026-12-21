import 'package:flutter/material.dart';
import '../l10n/strings.dart';
import '../services/history_store.dart';
import '../widgets/glass_ui.dart';

class HistoryScreen extends StatefulWidget {
  const HistoryScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  State<HistoryScreen> createState() => _HistoryScreenState();
}

class _HistoryScreenState extends State<HistoryScreen> {
  List<HistoryEntry> _items = [];
  bool _favoritesOnly = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final loaded = await HistoryStore.load();
    if (mounted) setState(() => _items = loaded);
  }

  IconData _iconFor(String kind) {
    switch (kind) {
      case 'pdf_qr':
        return Icons.picture_as_pdf_rounded;
      case 'barcode':
        return Icons.view_week_rounded;
      case 'scan':
        return Icons.qr_code_scanner_rounded;
      default:
        return Icons.qr_code_2_rounded;
    }
  }

  @override
  Widget build(BuildContext context) {
    final visible = _favoritesOnly ? _items.where((e) => e.favorite).toList() : _items;

    return GlassBackdrop(
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: AppBar(
          title: Text(widget.strings.historyTitle, style: const TextStyle(fontWeight: FontWeight.w800)),
          actions: [
            IconButton(
              icon: Icon(_favoritesOnly ? Icons.star_rounded : Icons.star_outline_rounded),
              onPressed: () => setState(() => _favoritesOnly = !_favoritesOnly),
            ),
            if (_items.isNotEmpty)
              IconButton(
                icon: const Icon(Icons.delete_sweep_outlined),
                onPressed: () async {
                  await HistoryStore.clearAll();
                  _load();
                },
              ),
          ],
        ),
        body: visible.isEmpty
            ? Center(
                child: GlassSurface(
                  margin: const EdgeInsets.all(24),
                  child: Text(_favoritesOnly ? 'No favorites yet.' : 'No saved history yet.'),
                ),
              )
            : ListView.builder(
                padding: const EdgeInsets.all(16),
                itemCount: visible.length,
                itemBuilder: (_, i) {
                  final entry = visible[i];
                  return GlassSurface(
                    margin: const EdgeInsets.only(bottom: 10),
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    child: ListTile(
                      contentPadding: EdgeInsets.zero,
                      leading: Icon(_iconFor(entry.kind), color: const Color(0xFF1455A0)),
                      title: Text(entry.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: SelectableText('${entry.value}\n${entry.createdAt}'),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          IconButton(
                            icon: Icon(
                              entry.favorite ? Icons.star_rounded : Icons.star_border_rounded,
                              color: entry.favorite ? const Color(0xFFF59E0B) : null,
                            ),
                            onPressed: () async {
                              await HistoryStore.toggleFavorite(entry.id);
                              _load();
                            },
                          ),
                          IconButton(
                            icon: const Icon(Icons.delete_outline_rounded),
                            onPressed: () async {
                              await HistoryStore.remove(entry.id);
                              _load();
                            },
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
      ),
    );
  }
}
