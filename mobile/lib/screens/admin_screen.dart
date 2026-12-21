import 'package:flutter/material.dart';
import '../l10n/strings.dart';
import '../services/qrnova_api.dart';
import '../widgets/glass_ui.dart';

/// Native in-app Super Admin Console powered by REST API v1 (/api/v1/admin/*).
class AdminScreen extends StatefulWidget {
  const AdminScreen({super.key, required this.strings});
  final AppStrings strings;

  @override
  State<AdminScreen> createState() => _AdminScreenState();
}

class _AdminScreenState extends State<AdminScreen> {
  bool _loading = true;
  String _error = '';
  Map<String, dynamic> _metrics = const {};
  List<dynamic> _payments = const [];
  List<dynamic> _users = const [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = '';
    });
    final ov = await QrNovaApi.instance.adminOverview();
    if (!mounted) return;
    if (!ov.ok) {
      setState(() {
        _loading = false;
        _error = ov.error;
      });
      return;
    }
    final pay = await QrNovaApi.instance.adminPayments('pending');
    final usr = await QrNovaApi.instance.adminUsers();
    if (!mounted) return;
    setState(() {
      _loading = false;
      _metrics = (ov.data['metrics'] is Map<String, dynamic>) ? ov.data['metrics'] as Map<String, dynamic> : const {};
      _payments = (pay.ok && pay.data['payments'] is List) ? pay.data['payments'] as List : const [];
      _users = (usr.ok && usr.data['users'] is List) ? usr.data['users'] as List : const [];
    });
  }

  Future<void> _approve(int id) async {
    final res = await QrNovaApi.instance.adminApprovePayment(id);
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(res.ok ? 'تم اعتماد الدفع وتفعيل الخطة.' : res.error)),
    );
    await _load();
  }

  Future<void> _reject(int id) async {
    final res = await QrNovaApi.instance.adminRejectPayment(id, 'Unverified reference');
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(res.ok ? 'تم رفض الطلب.' : res.error)),
    );
    await _load();
  }

  Future<void> _toggleUser(int id, String currentStatus) async {
    final next = currentStatus == 'active' ? 'suspended' : 'active';
    final res = await QrNovaApi.instance.adminUpdateUserStatus(id, next);
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(res.ok ? 'تم تحديث حالة المستخدم إلى $next.' : res.error)),
    );
    await _load();
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.strings;
    return GlassBackdrop(
      child: Scaffold(
        backgroundColor: Colors.transparent,
        appBar: AppBar(
          title: Text(s.adminConsoleTitle, style: const TextStyle(fontWeight: FontWeight.w800)),
          actions: [IconButton(onPressed: _load, icon: const Icon(Icons.refresh_rounded))],
        ),
        body: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error.isNotEmpty
                ? Center(
                    child: Padding(
                      padding: const EdgeInsets.all(20),
                      child: GlassSurface(
                        padding: const EdgeInsets.all(20),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const Icon(Icons.shield_outlined, size: 42, color: Color(0xFFEF4444)),
                            const SizedBox(height: 10),
                            Text(_error, textAlign: TextAlign.center),
                            const SizedBox(height: 12),
                            FilledButton(onPressed: _load, child: const Text('إعادة المحاولة')),
                          ],
                        ),
                      ),
                    ),
                  )
                : RefreshIndicator(
                    onRefresh: _load,
                    child: ListView(
                      padding: const EdgeInsets.fromLTRB(16, 10, 16, 40),
                      children: [
                        GlassSurface(
                          padding: const EdgeInsets.all(16),
                          child: Wrap(
                            spacing: 12,
                            runSpacing: 12,
                            children: [
                              _kpi('المستخدمون', '${_metrics['users_total'] ?? 0}'),
                              _kpi('مدفوعات معلّقة', '${_metrics['pending_payments'] ?? 0}'),
                              _kpi('رموز QR', '${_metrics['qr_total'] ?? 0}'),
                              _kpi('عمليات المسح', '${_metrics['qr_scans'] ?? 0}'),
                              _kpi('الباركود', '${_metrics['barcodes_total'] ?? 0}'),
                              _kpi('الإيرادات (DZD)', '${_metrics['verified_revenue'] ?? 0}'),
                            ],
                          ),
                        ),
                        const SizedBox(height: 14),
                        GlassSurface(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              const Text('طلبات الدفع المعلّقة', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                              const SizedBox(height: 10),
                              if (_payments.isEmpty)
                                const Text('لا توجد طلبات دفع معلّقة حالياً.')
                              else
                                for (final p in _payments) ...[
                                  ListTile(
                                    contentPadding: EdgeInsets.zero,
                                    title: Text('${p['order_reference']} — ${p['amount']} ${p['currency']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                                    subtitle: Text('${p['user_email']}\nRef: ${p['transaction_reference']}'),
                                    isThreeLine: true,
                                    trailing: Wrap(
                                      spacing: 4,
                                      children: [
                                        IconButton(
                                          onPressed: () => _approve(int.tryParse('${p['id']}') ?? 0),
                                          icon: const Icon(Icons.check_circle_rounded, color: Color(0xFF10B981)),
                                        ),
                                        IconButton(
                                          onPressed: () => _reject(int.tryParse('${p['id']}') ?? 0),
                                          icon: const Icon(Icons.cancel_rounded, color: Color(0xFFEF4444)),
                                        ),
                                      ],
                                    ),
                                  ),
                                  const Divider(height: 1),
                                ],
                            ],
                          ),
                        ),
                        const SizedBox(height: 14),
                        GlassSurface(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              const Text('المستخدمون', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
                              const SizedBox(height: 10),
                              for (final u in _users) ...[
                                ListTile(
                                  contentPadding: EdgeInsets.zero,
                                  title: Text('${u['full_name']} (${u['role_slug']})', style: const TextStyle(fontWeight: FontWeight.w700)),
                                  subtitle: Text('${u['email']} • ${u['status']}'),
                                  trailing: '${u['role_slug']}' == 'super_admin'
                                      ? const Icon(Icons.verified_user_rounded, color: Color(0xFF009688))
                                      : IconButton(
                                          onPressed: () => _toggleUser(int.tryParse('${u['id']}') ?? 0, '${u['status']}'),
                                          icon: Icon(
                                            '${u['status']}' == 'active' ? Icons.block_rounded : Icons.check_circle_outline_rounded,
                                            color: '${u['status']}' == 'active' ? const Color(0xFFEF4444) : const Color(0xFF10B981),
                                          ),
                                        ),
                                ),
                                const Divider(height: 1),
                              ],
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
      ),
    );
  }

  Widget _kpi(String label, String value) {
    return SizedBox(
      width: 142,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
          Text(value, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF1455A0))),
        ],
      ),
    );
  }
}
