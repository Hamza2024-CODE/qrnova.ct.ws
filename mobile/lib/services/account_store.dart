import 'dart:convert';
import 'package:flutter/widgets.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';

class AccountProfile {
  const AccountProfile({
    required this.fullName,
    required this.email,
    this.phone = '',
    this.company = '',
  });

  final String fullName;
  final String email;
  final String phone;
  final String company;

  bool get isComplete => fullName.trim().isNotEmpty || email.trim().isNotEmpty;

  String get initial {
    final source = fullName.trim().isNotEmpty ? fullName.trim() : email.trim();
    if (source.isEmpty) return 'Q';
    return source.characters.first.toUpperCase();
  }

  Map<String, dynamic> toJson() => {
        'fullName': fullName.trim(),
        'email': email.trim(),
        'phone': phone.trim(),
        'company': company.trim(),
      };

  static AccountProfile fromJson(Map<String, dynamic> json) => AccountProfile(
        fullName: (json['fullName'] ?? '').toString(),
        email: (json['email'] ?? '').toString(),
        phone: (json['phone'] ?? '').toString(),
        company: (json['company'] ?? '').toString(),
      );
}

class AccountStore {
  static const String _key = 'qrnova_account_profile_v1';

  // Official QRNova web portal endpoints
  static const String baseWebUrl = 'https://qrnova.ct.ws';
  static const String loginUrl = '$baseWebUrl/login';
  static const String registerUrl = '$baseWebUrl/register';
  static const String dashboardUrl = '$baseWebUrl/dashboard';
  static const String pdfQrWebUrl = '$baseWebUrl/dashboard/pdf-qr';
  static const String pricingUrl = '$baseWebUrl/pricing';
  static const String adminUrl = '$baseWebUrl/admin/login';
  static const String adminPaymentsUrl = '$baseWebUrl/admin/payments';
  static const String adminSettingsUrl = '$baseWebUrl/admin/settings';

  static Future<AccountProfile?> load() async {
    final prefs = await SharedPreferences.getInstance();
    final raw = prefs.getString(_key);
    if (raw == null || raw.isEmpty) return null;
    try {
      final decoded = jsonDecode(raw);
      if (decoded is Map<String, dynamic>) {
        final profile = AccountProfile.fromJson(decoded);
        return profile.isComplete ? profile : null;
      }
    } catch (_) {}
    return null;
  }

  static Future<void> save(AccountProfile profile) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_key, jsonEncode(profile.toJson()));
  }

  static Future<void> clear() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_key);
  }

  static Future<bool> openWeb(String url) async {
    final uri = Uri.tryParse(url);
    if (uri == null || !['https', 'http'].contains(uri.scheme)) return false;
    try {
      return await launchUrl(uri, mode: LaunchMode.externalApplication);
    } catch (_) {
      return false;
    }
  }
}
