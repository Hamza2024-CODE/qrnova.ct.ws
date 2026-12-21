import 'package:flutter/material.dart';
import '../l10n/strings.dart';
import '../services/account_store.dart';
import '../services/qrnova_api.dart';
import '../widgets/glass_ui.dart';
import 'admin_screen.dart';

/// Native REST API v1 Account screen:
/// Login / Register directly via Bearer token stored in FlutterSecureStorage,
/// edit profile, view live metrics, and open the native Super Admin Console.
class AccountScreen extends StatefulWidget {
  const AccountScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  final TextEditingController _nameCtrl = TextEditingController();
  final TextEditingController _emailCtrl = TextEditingController();
  final TextEditingController _passCtrl = TextEditingController();
  final TextEditingController _phoneCtrl = TextEditingController();
  final TextEditingController _companyCtrl = TextEditingController();

  bool _loading = true;
  bool _busy = false;
  bool _isRegisterMode = false;
  String _error = '';
  String _role = 'free_user';
  Map<String, dynamic> _metrics = const {};

  @override
  void initState() {
    super.initState();
    _init();
  }

  Future<void> _init() async {
    await QrNovaApi.instance.init();
    if (QrNovaApi.instance.isAuthenticated) {
      await _refreshMe();
    } else {
      final local = await AccountStore.load();
      if (local != null) {
        _nameCtrl.text = local.fullName;
        _emailCtrl.text = local.email;
        _phoneCtrl.text = local.phone;
        _companyCtrl.text = local.company;
      }
    }
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _refreshMe() async {
    final res = await QrNovaApi.instance.me();
    if (!mounted) return;
    if (res.ok && res.data['user'] is Map<String, dynamic>) {
      final u = res.data['user'] as Map<String, dynamic>;
      _nameCtrl.text = '${u['full_name'] ?? ''}';
      _emailCtrl.text = '${u['email'] ?? ''}';
      _phoneCtrl.text = '${u['phone'] ?? ''}';
      _companyCtrl.text = '${u['company_name'] ?? ''}';
      _role = '${u['role'] ?? 'free_user'}';
      _metrics = (res.data['metrics'] is Map<String, dynamic>) ? res.data['metrics'] as Map<String, dynamic> : const {};
      await AccountStore.save(AccountProfile(
        fullName: _nameCtrl.text,
        email: _emailCtrl.text,
        phone: _phoneCtrl.text,
        company: _companyCtrl.text,
      ));
      setState(() => _error = '');
    } else {
      setState(() => _error = res.error);
    }
  }

  Future<void> _submitAuth() async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = '';
    });
    final res = _isRegisterMode
        ? await QrNovaApi.instance.register(_nameCtrl.text, _emailCtrl.text, _passCtrl.text, widget.strings.code)
        : await QrNovaApi.instance.login(_emailCtrl.text, _passCtrl.text);
    if (!mounted) return;
    if (res.ok) {
      _passCtrl.clear();
      await _refreshMe();
      setState(() => _busy = false);
    } else {
      setState(() {
        _busy = false;
        _error = res.error;
      });
    }
  }

  Future<void> _saveProfile() async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = '';
    });
    if (QrNovaApi.instance.isAuthenticated) {
      final res = await QrNovaApi.instance.updateProfile(
        fullName: _nameCtrl.text.trim(),
        phone: _phoneCtrl.text.trim(),
        company: _companyCtrl.text.trim(),
        locale: widget.strings.code,
      );
      if (!mounted) return;
      if (!res.ok) {
        setState(() {
          _busy = false;
          _error = res.error;
        });
        return;
      }
    }
    await AccountStore.save(AccountProfile(
      fullName: _nameCtrl.text.trim(),
      email: _emailCtrl.text.trim(),
      phone: _phoneCtrl.text.trim(),
      company: _companyCtrl.text.trim(),
    ));
    if (!mounted) return;
    setState(() => _busy = false);
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(widget.strings.accountSavedToast)));
  }

  Future<void> _logout() async {
    await QrNovaApi.instance.logout();
    await AccountStore.clear();
    if (!mounted) return;
    _passCtrl.clear();
    _metrics = const {};
    _role = 'free_user';
    setState(() => _error = '');
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _emailCtrl.dispose();
    _passCtrl.dispose();
    _phoneCtrl.dispose();
    _companyCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.strings;
    final authed = QrNovaApi.instance.isAuthenticated;
    final isAdmin = ['super_admin', 'admin', 'support_agent'].contains(_role);

    return GlassBackdrop(
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: AppBar(title: Text(s.accountTitle, style: const TextStyle(fontWeight: FontWeight.w800))),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : ListView(
                padding: const EdgeInsets.fromLTRB(16, 10, 16, 40),
                children: [
                  if (!authed)
                    GlassSurface(
                      padding: const EdgeInsets.all(18),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Text(
                            _isRegisterMode ? s.openRegisterWeb : s.openLoginWeb,
                            style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 17),
                          ),
                          const SizedBox(height: 12),
                          if (_isRegisterMode) ...[
                            TextField(
                              controller: _nameCtrl,
                              decoration: InputDecoration(labelText: s.fullNameLabel, prefixIcon: const Icon(Icons.person_outline_rounded)),
                            ),
                            const SizedBox(height: 12),
                          ],
                          TextField(
                            controller: _emailCtrl,
                            keyboardType: TextInputType.emailAddress,
                            decoration: InputDecoration(labelText: s.emailLabel, prefixIcon: const Icon(Icons.email_outlined)),
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: _passCtrl,
                            obscureText: true,
                            decoration: InputDecoration(
                              labelText: s.isAr ? 'كلمة المرور' : 'Password',
                              prefixIcon: const Icon(Icons.lock_outline_rounded),
                            ),
                          ),
                          if (_error.isNotEmpty) ...[
                            const SizedBox(height: 10),
                            Text(_error, style: const TextStyle(color: Color(0xFFEF4444), fontWeight: FontWeight.w600)),
                          ],
                          const SizedBox(height: 14),
                          FilledButton.icon(
                            onPressed: _busy ? null : _submitAuth,
                            icon: _busy
                                ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                                : Icon(_isRegisterMode ? Icons.person_add_alt_1_rounded : Icons.login_rounded),
                            label: Text(_isRegisterMode ? s.openRegisterWeb : s.openLoginWeb),
                          ),
                          TextButton(
                            onPressed: () => setState(() => _isRegisterMode = !_isRegisterMode),
                            child: Text(_isRegisterMode
                                ? (s.isAr ? 'لديك حساب؟ تسجيل الدخول' : 'Already have an account? Sign in')
                                : (s.isAr ? 'ليس لديك حساب؟ إنشاء حساب جديد' : 'Create a new account')),
                          ),
                        ],
                      ),
                    )
                  else ...[
                    GlassSurface(
                      padding: const EdgeInsets.all(18),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Row(
                            children: [
                              const Icon(Icons.verified_user_rounded, color: Color(0xFF10B981)),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  '${_nameCtrl.text} ($_role)',
                                  style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
                                ),
                              ),
                              IconButton(onPressed: _refreshMe, icon: const Icon(Icons.refresh_rounded)),
                            ],
                          ),
                          const SizedBox(height: 8),
                          Wrap(
                            spacing: 16,
                            runSpacing: 8,
                            children: [
                              Text('QR: ${_metrics['total_qr'] ?? 0}', style: const TextStyle(fontWeight: FontWeight.w700)),
                              Text('Scans: ${_metrics['total_scans'] ?? 0}', style: const TextStyle(fontWeight: FontWeight.w700)),
                              Text('Barcodes: ${_metrics['total_barcodes'] ?? 0}', style: const TextStyle(fontWeight: FontWeight.w700)),
                            ],
                          ),
                          if (isAdmin) ...[
                            const SizedBox(height: 12),
                            FilledButton.tonalIcon(
                              onPressed: () => Navigator.of(context).push(
                                MaterialPageRoute(builder: (_) => AdminScreen(strings: s)),
                              ),
                              icon: const Icon(Icons.admin_panel_settings_rounded),
                              label: Text(s.adminConsoleTitle),
                            ),
                          ],
                          const SizedBox(height: 8),
                          OutlinedButton.icon(
                            onPressed: _logout,
                            icon: const Icon(Icons.logout_rounded, color: Color(0xFFEF4444)),
                            label: Text(s.clearProfile, style: const TextStyle(color: Color(0xFFEF4444))),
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
                          Text(s.localProfileTitle, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                          const SizedBox(height: 12),
                          TextField(controller: _nameCtrl, decoration: InputDecoration(labelText: s.fullNameLabel)),
                          const SizedBox(height: 10),
                          TextField(controller: _phoneCtrl, decoration: InputDecoration(labelText: s.phoneLabel)),
                          const SizedBox(height: 10),
                          TextField(controller: _companyCtrl, decoration: InputDecoration(labelText: s.companyLabel)),
                          if (_error.isNotEmpty) ...[
                            const SizedBox(height: 10),
                            Text(_error, style: const TextStyle(color: Color(0xFFEF4444))),
                          ],
                          const SizedBox(height: 12),
                          FilledButton(onPressed: _busy ? null : _saveProfile, child: Text(s.saveProfile)),
                        ],
                      ),
                    ),
                  ],
                ],
              ),
      ),
    );
  }
}
