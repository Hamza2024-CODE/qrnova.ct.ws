import 'package:flutter/material.dart';
import '../l10n/strings.dart';
import '../widgets/glass_ui.dart';

/// Clean end-user Profile & Preferences screen — zero developer/server diagnostics exposed.
class ProfileScreen extends StatelessWidget {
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
  Widget build(BuildContext context) {
    final s = strings;
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 108),
      children: [
        GlassSurface(
          padding: const EdgeInsets.all(20),
          child: Row(
            children: [
              Container(
                width: 58,
                height: 58,
                decoration: const BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: LinearGradient(
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                    colors: [Color(0xFF1455A0), Color(0xFF3B82F6)],
                  ),
                ),
                child: const Icon(Icons.person_rounded, color: Colors.white, size: 30),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      s.appTitle,
                      style: Theme.of(context).textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      s.profileSubtitle,
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        GlassSurface(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
          child: Column(
            children: [
              ListTile(
                leading: const Icon(Icons.language_rounded, color: Color(0xFF2878D0)),
                title: Text(s.language, style: const TextStyle(fontWeight: FontWeight.w600)),
                trailing: DropdownButtonHideUnderline(
                  child: DropdownButton<String>(
                    value: s.code,
                    borderRadius: BorderRadius.circular(16),
                    items: const [
                      DropdownMenuItem(value: 'ar', child: Text('العربية')),
                      DropdownMenuItem(value: 'fr', child: Text('Français')),
                      DropdownMenuItem(value: 'en', child: Text('English')),
                    ],
                    onChanged: (v) {
                      if (v != null) onLocaleChanged(Locale(v));
                    },
                  ),
                ),
              ),
              const Divider(height: 1, indent: 16, endIndent: 16),
              SwitchListTile(
                secondary: Icon(
                  isDark ? Icons.dark_mode_rounded : Icons.light_mode_rounded,
                  color: const Color(0xFF2878D0),
                ),
                title: Text(s.darkMode, style: const TextStyle(fontWeight: FontWeight.w600)),
                value: isDark,
                onChanged: (_) => onToggleTheme(),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        GlassSurface(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
          child: Column(
            children: [
              ListTile(
                leading: const Icon(Icons.verified_user_outlined, color: Color(0xFF10B981)),
                title: Text(s.privacyTitle, style: const TextStyle(fontWeight: FontWeight.w600)),
                subtitle: Text(s.privacySummary),
              ),
              const Divider(height: 1, indent: 16, endIndent: 16),
              ListTile(
                leading: const Icon(Icons.info_outline_rounded, color: Color(0xFF2878D0)),
                title: Text(s.aboutTitle, style: const TextStyle(fontWeight: FontWeight.w600)),
                trailing: const Text('v1.0.0', style: TextStyle(fontWeight: FontWeight.w600)),
              ),
            ],
          ),
        ),
      ],
    );
  }
}
