import 'package:flutter/material.dart';
import '../l10n/strings.dart';
import '../services/api_client.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({
    super.key,
    required this.strings,
    required this.isDark,
    required this.onLocaleChanged,
    required this.onToggleTheme,
  });

  final AppStrings strings;
  final bool isDark;
  final ValueChanged<Locale> onLocaleChanged;
  final VoidCallback onToggleTheme;

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  final TextEditingController _urlCtrl = TextEditingController(text: 'https://yourdomain.example');
  String _healthResult = '';
  bool _checking = false;

  Future<void> _testConnection() async {
    setState(() {
      _checking = true;
      _healthResult = '';
    });
    final client = QRNovaApiClient(baseUrl: _urlCtrl.text.trim());
    final res = await client.checkHealth();
    setState(() {
      _checking = false;
      _healthResult = res['ok'] == true
          ? 'Connected! Host returned valid JSON.'
          : 'Blocked/Unavailable: ${res['reason']}';
    });
  }

  @override
  void dispose() {
    _urlCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.strings;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        ListTile(
          leading: const Icon(Icons.language),
          title: Text(s.language),
          trailing: DropdownButton<String>(
            value: s.code,
            items: const [
              DropdownMenuItem(value: 'ar', child: Text('العربية')),
              DropdownMenuItem(value: 'fr', child: Text('Français')),
              DropdownMenuItem(value: 'en', child: Text('English')),
            ],
            onChanged: (v) {
              if (v != null) widget.onLocaleChanged(Locale(v));
            },
          ),
        ),
        SwitchListTile(
          secondary: const Icon(Icons.brightness_6),
          title: Text(s.darkMode),
          value: widget.isDark,
          onChanged: (_) => widget.onToggleTheme(),
        ),
        const Divider(height: 28),
        Text(s.apiStatus, style: Theme.of(context).textTheme.titleMedium),
        const SizedBox(height: 8),
        TextField(
          controller: _urlCtrl,
          decoration: const InputDecoration(labelText: 'Server Base URL (HTTPS)', border: OutlineInputBorder()),
        ),
        const SizedBox(height: 10),
        FilledButton(
          onPressed: _checking ? null : _testConnection,
          child: Text(_checking ? 'Checking...' : s.apiStatus),
        ),
        if (_healthResult.isNotEmpty) ...[
          const SizedBox(height: 10),
          Text(_healthResult),
        ],
        const SizedBox(height: 14),
        Text(s.hostingNotice, style: Theme.of(context).textTheme.bodySmall),
      ],
    );
  }
}
