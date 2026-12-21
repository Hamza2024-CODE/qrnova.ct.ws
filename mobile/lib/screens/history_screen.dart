import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';

class HistoryScreen extends StatefulWidget {
  const HistoryScreen({super.key});

  @override
  State<HistoryScreen> createState() => _HistoryScreenState();
}

class _HistoryScreenState extends State<HistoryScreen> {
  static const String _key = 'qrnova_local_history';
  List<String> _items = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final prefs = await SharedPreferences.getInstance();
    setState(() => _items = prefs.getStringList(_key) ?? []);
  }

  Future<void> _clear() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_key);
    setState(() => _items = []);
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text('Local Scan / QR History', style: TextStyle(fontWeight: FontWeight.bold)),
              if (_items.isNotEmpty)
                TextButton(onPressed: _clear, child: const Text('Clear')),
            ],
          ),
        ),
        Expanded(
          child: _items.isEmpty
              ? const Center(child: Text('No saved local history yet.'))
              : ListView.builder(
                  itemCount: _items.length,
                  itemBuilder: (_, i) => ListTile(
                    leading: const Icon(Icons.qr_code_2),
                    title: SelectableText(_items[i]),
                  ),
                ),
        ),
      ],
    );
  }
}
