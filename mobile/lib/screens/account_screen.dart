import 'package:flutter/material.dart';
import '../l10n/strings.dart';
import '../services/account_store.dart';
import '../widgets/glass_ui.dart';

/// Personal Account screen:
/// 1) Local in-app profile card (name, email, phone, company — no passwords saved)
/// 2) Direct one-tap links to the live QRNova web account (login, register, dashboard)
class AccountScreen extends StatefulWidget {
  const AccountScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  final TextEditingController _nameCtrl = TextEditingController();
  final TextEditingController _emailCtrl = TextEditingController();
  final TextEditingController _phoneCtrl = TextEditingController();
  final TextEditingController _companyCtrl = TextEditingController();
  bool _loading = true;
  bool _hasProfile = false;
  String _error = '';

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final profile = await AccountStore.load();
    if (!mounted) return;
    if (profile != null) {
      _nameCtrl.text = profile.fullName;
      _emailCtrl.text = profile.email;
      _phoneCtrl.text = profile.phone;
      _companyCtrl.text = profile.company;
      _hasProfile = true;
    }
    setState(() => _loading = false);
  }

  Future<void> _save() async {
    final s = widget.strings;
    final name = _nameCtrl.text.trim();
    final email = _emailCtrl.text.trim();
    if (name.length < 2) {
      setState(() => _error = s.isAr ? 'يرجى إدخال الاسم الكامل (حرفان على الأقل).' : 'Please enter your full name.');
      return;
    }
    if (email.isNotEmpty && (!email.contains('@') || !email.contains('.'))) {
      setState(() => _error = s.isAr ? 'يرجى إدخال بريد إلكتروني صحيح.' : 'Please enter a valid email address.');
      return;
    }
    await AccountStore.save(AccountProfile(
      fullName: name,
      email: email,
      phone: _phoneCtrl.text.trim(),
      company: _companyCtrl.text.trim(),
    ));
    if (!mounted) return;
    setState(() {
      _error = '';
      _hasProfile = true;
    });
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(s.accountSavedToast)),
    );
  }

  Future<void> _signOut() async {
    await AccountStore.clear();
    if (!mounted) return;
    _nameCtrl.clear();
    _emailCtrl.clear();
    _phoneCtrl.clear();
    _companyCtrl.clear();
    setState(() {
      _hasProfile = false;
      _error = '';
    });
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(widget.strings.signedOutToast)),
    );
  }

  Future<void> _open(String url) async {
    final ok = await AccountStore.openWeb(url);
    if (!ok && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(widget.strings.isAr ? 'تعذّر فتح المتصفح على هذا الجهاز.' : 'Could not open browser.'),
        ),
      );
    }
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _emailCtrl.dispose();
    _phoneCtrl.dispose();
    _companyCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.strings;
    return GlassBackdrop(
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: AppBar(title: Text(s.accountTitle, style: const TextStyle(fontWeight: FontWeight.w800))),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : ListView(
                padding: const EdgeInsets.fromLTRB(16, 10, 16, 40),
                children: [
                  // Web Cloud Account Card (Real MySQL Login / Register / Dashboard)
                  GlassSurface(
                    padding: const EdgeInsets.all(18),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Row(
                          children: [
                            Container(
                              width: 44,
                              height: 44,
                              decoration: BoxDecoration(
                                borderRadius: BorderRadius.circular(14),
                                gradient: const LinearGradient(colors: [Color(0xFF1455A0), Color(0xFF009688)]),
                              ),
                              child: const Icon(Icons.cloud_done_rounded, color: Colors.white, size: 22),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(s.webAccountTitle, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                                  Text(s.webAccountSub, style: Theme.of(context).textTheme.bodySmall),
                                ],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 14),
                        FilledButton.icon(
                          onPressed: () => _open(AccountStore.loginUrl),
                          icon: const Icon(Icons.login_rounded),
                          label: Text(s.openLoginWeb),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton.icon(
                                onPressed: () => _open(AccountStore.registerUrl),
                                icon: const Icon(Icons.person_add_alt_1_rounded, size: 18),
                                label: Text(s.openRegisterWeb, overflow: TextOverflow.ellipsis),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: OutlinedButton.icon(
                                onPressed: () => _open(AccountStore.dashboardUrl),
                                icon: const Icon(Icons.dashboard_outlined, size: 18),
                                label: Text(s.openDashboardWeb, overflow: TextOverflow.ellipsis),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        const Divider(height: 1),
                        const SizedBox(height: 10),
                        Text(s.adminConsoleTitle, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Expanded(
                              child: FilledButton.tonalIcon(
                                onPressed: () => _open(AccountStore.adminUrl),
                                icon: const Icon(Icons.admin_panel_settings_outlined, size: 18),
                                label: Text(s.openAdminWeb, overflow: TextOverflow.ellipsis),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: OutlinedButton.icon(
                                onPressed: () => _open(AccountStore.adminPaymentsUrl),
                                icon: const Icon(Icons.verified_outlined, size: 18),
                                label: Text(s.openAdminPaymentsWeb, overflow: TextOverflow.ellipsis),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),
                  // Local In-App Personal Profile Card
                  GlassSurface(
                    padding: const EdgeInsets.all(18),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Text(s.localProfileTitle, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                        const SizedBox(height: 4),
                        Text(s.localProfileSub, style: Theme.of(context).textTheme.bodySmall),
                        const SizedBox(height: 14),
                        TextField(
                          controller: _nameCtrl,
                          decoration: InputDecoration(
                            labelText: s.fullNameLabel,
                            prefixIcon: const Icon(Icons.person_outline_rounded),
                          ),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: _emailCtrl,
                          keyboardType: TextInputType.emailAddress,
                          decoration: InputDecoration(
                            labelText: s.emailLabel,
                            prefixIcon: const Icon(Icons.email_outlined),
                          ),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: _phoneCtrl,
                          keyboardType: TextInputType.phone,
                          decoration: InputDecoration(
                            labelText: s.phoneLabel,
                            prefixIcon: const Icon(Icons.phone_outlined),
                          ),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: _companyCtrl,
                          decoration: InputDecoration(
                            labelText: s.companyLabel,
                            prefixIcon: const Icon(Icons.business_outlined),
                          ),
                        ),
                        if (_error.isNotEmpty) ...[
                          const SizedBox(height: 10),
                          Text(_error, style: const TextStyle(color: Color(0xFFEF4444), fontWeight: FontWeight.w600)),
                        ],
                        const SizedBox(height: 14),
                        FilledButton.icon(
                          onPressed: _save,
                          icon: const Icon(Icons.save_outlined),
                          label: Text(s.saveProfile),
                        ),
                        if (_hasProfile) ...[
                          const SizedBox(height: 8),
                          TextButton.icon(
                            onPressed: _signOut,
                            icon: const Icon(Icons.logout_rounded, color: Color(0xFFEF4444)),
                            label: Text(s.clearProfile, style: const TextStyle(color: Color(0xFFEF4444), fontWeight: FontWeight.w700)),
                          ),
                        ],
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),
                  GlassSurface(
                    padding: const EdgeInsets.all(14),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(Icons.verified_user_outlined, color: Color(0xFF10B981), size: 20),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(s.privacySummary, style: Theme.of(context).textTheme.bodySmall),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
      ),
    );
  }
}
