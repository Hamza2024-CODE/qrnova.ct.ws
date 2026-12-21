import 'package:flutter/material.dart';
import '../l10n/strings.dart';
import '../services/account_store.dart';
import '../widgets/glass_ui.dart';
import 'account_screen.dart';
import 'billing_screen.dart';
import 'developer_screen.dart';
import 'history_screen.dart';

/// Clean end-user Profile & Tools screen — zero developer/server diagnostics exposed.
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
  AccountProfile? _profile;

  @override
  void initState() {
    super.initState();
    _loadProfile();
  }

  Future<void> _loadProfile() async {
    final p = await AccountStore.load();
    if (mounted) setState(() => _profile = p);
  }

  Future<void> _openAccount() async {
    await Navigator.of(context).push(
      MaterialPageRoute(builder: (_) => AccountScreen(strings: widget.strings)),
    );
    await _loadProfile();
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.strings;
    final profile = _profile;
    final displayName = profile != null && profile.fullName.trim().isNotEmpty
        ? profile.fullName.trim()
        : s.signInPromptTitle;
    final displaySub = profile != null
        ? (profile.email.trim().isNotEmpty ? profile.email.trim() : profile.company.trim())
        : s.signInPromptSub;

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 108),
      children: [
        InkWell(
          borderRadius: BorderRadius.circular(24),
          onTap: _openAccount,
          child: GlassSurface(
            padding: const EdgeInsets.all(20),
            child: Row(
              children: [
                Stack(
                  children: [
                    Container(
                      width: 60,
                      height: 60,
                      decoration: const BoxDecoration(
                        shape: BoxShape.circle,
                        gradient: LinearGradient(
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                          colors: [Color(0xFF1455A0), Color(0xFF3B82F6)],
                        ),
                      ),
                      child: Center(
                        child: profile != null
                            ? Text(
                                profile.initial,
                                style: const TextStyle(color: Colors.white, fontSize: 24, fontWeight: FontWeight.w800),
                              )
                            : const Icon(Icons.person_rounded, color: Colors.white, size: 30),
                      ),
                    ),
                    if (profile != null)
                      Positioned(
                        right: 1,
                        bottom: 1,
                        child: Container(
                          width: 14,
                          height: 14,
                          decoration: BoxDecoration(
                            color: const Color(0xFF10B981),
                            shape: BoxShape.circle,
                            border: Border.all(color: Colors.white, width: 2),
                          ),
                        ),
                      ),
                  ],
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        displayName,
                        style: Theme.of(context).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w800),
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 2),
                      Text(
                        displaySub.isEmpty ? s.profileSubtitle : displaySub,
                        style: Theme.of(context).textTheme.bodySmall,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ],
                  ),
                ),
                const Icon(Icons.chevron_right_rounded),
              ],
            ),
          ),
        ),
        const SizedBox(height: 14),
        GlassSurface(
          padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
          child: Column(
            children: [
              ListTile(
                leading: const Icon(Icons.manage_accounts_rounded, color: Color(0xFF1455A0)),
                title: Text(s.accountTitle, style: const TextStyle(fontWeight: FontWeight.w600)),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: _openAccount,
              ),
              const Divider(height: 1, indent: 16, endIndent: 16),
              ListTile(
                leading: const Icon(Icons.open_in_browser_rounded, color: Color(0xFF009688)),
                title: Text(s.openDashboardWeb, style: const TextStyle(fontWeight: FontWeight.w600)),
                trailing: const Icon(Icons.north_east_rounded, size: 18),
                onTap: () => AccountStore.openWeb(AccountStore.dashboardUrl),
              ),
              const Divider(height: 1, indent: 16, endIndent: 16),
              ListTile(
                leading: const Icon(Icons.history_rounded, color: Color(0xFF1455A0)),
                title: Text(s.historyTitle, style: const TextStyle(fontWeight: FontWeight.w600)),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => HistoryScreen(strings: s))),
              ),
              const Divider(height: 1, indent: 16, endIndent: 16),
              ListTile(
                leading: const Icon(Icons.credit_card_rounded, color: Color(0xFF2878D0)),
                title: Text(s.baridiTitle, style: const TextStyle(fontWeight: FontWeight.w600)),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(
                    builder: (_) => GlassBackdrop(
                      child: Scaffold(
                        backgroundColor: Colors.transparent,
                        appBar: AppBar(title: Text(s.baridiTitle)),
                        body: BillingScreen(strings: s),
                      ),
                    ),
                  ),
                ),
              ),
              const Divider(height: 1, indent: 16, endIndent: 16),
              ListTile(
                leading: const Icon(Icons.code_rounded, color: Color(0xFF009688)),
                title: Text(s.developerTitle, style: const TextStyle(fontWeight: FontWeight.w600)),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => DeveloperScreen(strings: s))),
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
                      if (v != null) widget.onLocaleChanged(Locale(v));
                    },
                  ),
                ),
              ),
              const Divider(height: 1, indent: 16, endIndent: 16),
              SwitchListTile(
                secondary: Icon(
                  widget.isDark ? Icons.dark_mode_rounded : Icons.light_mode_rounded,
                  color: const Color(0xFF2878D0),
                ),
                title: Text(s.darkMode, style: const TextStyle(fontWeight: FontWeight.w600)),
                value: widget.isDark,
                onChanged: (_) => widget.onToggleTheme(),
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
