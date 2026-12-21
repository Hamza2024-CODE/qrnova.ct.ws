import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';

class HistoryEntry {
  const HistoryEntry({
    required this.id,
    required this.kind,
    required this.title,
    required this.value,
    required this.createdAt,
    this.favorite = false,
  });

  final String id;
  final String kind; // 'qr' | 'pdf_qr' | 'barcode' | 'scan'
  final String title;
  final String value;
  final String createdAt;
  final bool favorite;

  HistoryEntry copyWith({bool? favorite}) => HistoryEntry(
        id: id,
        kind: kind,
        title: title,
        value: value,
        createdAt: createdAt,
        favorite: favorite ?? this.favorite,
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'kind': kind,
        'title': title,
        'value': value,
        'createdAt': createdAt,
        'favorite': favorite,
      };

  static HistoryEntry fromJson(Map<String, dynamic> json) => HistoryEntry(
        id: (json['id'] ?? '').toString(),
        kind: (json['kind'] ?? 'qr').toString(),
        title: (json['title'] ?? '').toString(),
        value: (json['value'] ?? '').toString(),
        createdAt: (json['createdAt'] ?? '').toString(),
        favorite: json['favorite'] == true,
      );
}

class HistoryStore {
  static const String _key = 'qrnova_entries_v2';

  static Future<List<HistoryEntry>> load() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getStringList(_key) ?? [];
    final out = <HistoryEntry>[];
    for (final line in raw) {
      try {
        final decoded = jsonDecode(line);
        if (decoded is Map<String, dynamic>) {
          out.add(HistoryEntry.fromJson(decoded));
        }
      } catch (_) {}
    }
    return out;
  }

  static Future<void> add({
    required String kind,
    required String title,
    required String value,
  }) async {
    if (value.trim().isEmpty) return;
    final items = await load();
    final entry = HistoryEntry(
      id: DateTime.now().microsecondsSinceEpoch.toString(),
      kind: kind,
      title: title.trim().isEmpty ? kind.toUpperCase() : title.trim(),
      value: value.trim(),
      createdAt: DateTime.now().toIso8601String().substring(0, 16).replaceFirst('T', ' '),
    );
    items.insert(0, entry);
    if (items.length > 100) {
      items.removeRange(100, items.length);
    }
    await _save(items);
  }

  static Future<void> toggleFavorite(String id) async {
    final items = await load();
    for (var i = 0; i < items.length; i++) {
      if (items[i].id == id) {
        items[i] = items[i].copyWith(favorite: !items[i].favorite);
        break;
      }
    }
    await _save(items);
  }

  static Future<void> remove(String id) async {
    final items = await load();
    items.removeWhere((e) => e.id == id);
    await _save(items);
  }

  static Future<void> clearAll() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_key);
  }

  static Future<void> _save(List<HistoryEntry> items) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setStringList(_key, items.map((e) => jsonEncode(e.toJson())).toList());
  }
}
