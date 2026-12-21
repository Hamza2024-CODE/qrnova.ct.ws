import 'package:dio/dio.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

class ApiResult {
  const ApiResult({required this.ok, this.data = const {}, this.error = '', this.statusCode = 0});
  final bool ok;
  final Map<String, dynamic> data;
  final String error;
  final int statusCode;
}

/// Stateless REST API v1 client for QRNova using Bearer tokens stored in
/// [FlutterSecureStorage] (Android Keystore / iOS Keychain).
class QrNovaApi {
  QrNovaApi._();
  static final QrNovaApi instance = QrNovaApi._();

  static const String _tokenKey = 'qrnova_api_bearer_token';
  static const String _baseUrlKey = 'qrnova_api_base_url';
  static const String defaultBaseUrl = 'https://qrnova.ct.ws';

  final FlutterSecureStorage _storage = const FlutterSecureStorage();
  String _baseUrl = defaultBaseUrl;
  String? _token;

  String get baseUrl => _baseUrl;
  bool get isAuthenticated => _token != null && _token!.isNotEmpty;

  Future<void> init() async {
    _baseUrl = (await _storage.read(key: _baseUrlKey)) ?? defaultBaseUrl;
    _token = await _storage.read(key: _tokenKey);
  }

  Future<void> setBaseUrl(String url) async {
    final cleaned = url.trim().replaceAll(RegExp(r'/+$'), '');
    if (cleaned.startsWith('http://') || cleaned.startsWith('https://')) {
      _baseUrl = cleaned;
      await _storage.write(key: _baseUrlKey, value: cleaned);
    }
  }

  Future<void> _setToken(String? token) async {
    _token = token;
    if (token == null || token.isEmpty) {
      await _storage.delete(key: _tokenKey);
    } else {
      await _storage.write(key: _tokenKey, value: token);
    }
  }

  Dio _client() {
    final headers = <String, dynamic>{
      'Accept': 'application/json',
    };
    if (_token != null && _token!.isNotEmpty) {
      headers['Authorization'] = 'Bearer $_token';
    }
    return Dio(
      BaseOptions(
        baseUrl: _baseUrl,
        connectTimeout: const Duration(seconds: 15),
        receiveTimeout: const Duration(seconds: 30),
        headers: headers,
        validateStatus: (code) => code != null && code < 600,
      ),
    );
  }

  ApiResult _parse(Response<dynamic> resp) {
    final code = resp.statusCode ?? 0;
    final body = resp.data;
    if (body is String && body.contains('<script')) {
      return ApiResult(
        ok: false,
        statusCode: code,
        error: 'الخادم أعاد صفحة حماية HTML (مثل aes.js). يعمل الـ API مباشرةً على الاستضافات التي لا تفرض تحدّي JS.',
      );
    }
    if (body is Map<String, dynamic>) {
      final ok = (body['ok'] == true) && code >= 200 && code < 300;
      return ApiResult(
        ok: ok,
        data: body,
        statusCode: code,
        error: ok ? '' : (body['error'] ?? body['message'] ?? 'Request failed ($code)').toString(),
      );
    }
    return ApiResult(
      ok: false,
      statusCode: code,
      error: 'استجابة غير متوقعة من الخادم (HTTP $code).',
    );
  }

  Future<ApiResult> _request(Future<Response<dynamic>> Function(Dio dio) call) async {
    try {
      final resp = await call(_client());
      return _parse(resp);
    } on DioException catch (e) {
      return ApiResult(ok: false, error: e.message ?? 'تعذّر الاتصال بالخادم.');
    } catch (e) {
      return ApiResult(ok: false, error: e.toString());
    }
  }

  // ---- Auth ----
  Future<ApiResult> login(String email, String password) async {
    final res = await _request((d) => d.post('/api/v1/auth/login', data: {
          'email': email.trim(),
          'password': password,
          'device_name': 'QRNova Android',
        }));
    if (res.ok && res.data['token'] != null) {
      await _setToken(res.data['token'].toString());
    }
    return res;
  }

  Future<ApiResult> register(String fullName, String email, String password, String locale) async {
    final res = await _request((d) => d.post('/api/v1/auth/register', data: {
          'full_name': fullName.trim(),
          'email': email.trim(),
          'password': password,
          'locale': locale,
          'device_name': 'QRNova Android',
        }));
    if (res.ok && res.data['token'] != null) {
      await _setToken(res.data['token'].toString());
    }
    return res;
  }

  Future<void> logout() async {
    if (isAuthenticated) {
      await _request((d) => d.post('/api/v1/auth/logout'));
    }
    await _setToken(null);
  }

  // ---- Account & Metrics ----
  Future<ApiResult> me() => _request((d) => d.get('/api/v1/me'));

  Future<ApiResult> updateProfile({
    required String fullName,
    String phone = '',
    String company = '',
    String locale = 'ar',
    String theme = 'light',
  }) =>
      _request((d) => d.post('/api/v1/me/profile', data: {
            'full_name': fullName,
            'phone': phone,
            'company_name': company,
            'locale': locale,
            'theme': theme,
          }));

  // ---- QR & PDF Upload ----
  Future<ApiResult> listQr() => _request((d) => d.get('/api/v1/qr'));

  Future<ApiResult> createQr(Map<String, dynamic> payload) =>
      _request((d) => d.post('/api/v1/qr', data: payload));

  Future<ApiResult> uploadPdfQr({
    required String filePath,
    required String fileName,
    String title = '',
    String fg = '#1455A0',
  }) async {
    final form = FormData.fromMap({
      'title': title.trim().isEmpty ? fileName : title.trim(),
      'fg': fg,
      'pdf_file': await MultipartFile.fromFile(filePath, filename: fileName),
    });
    return _request((d) => d.post('/api/v1/pdf-qr/upload', data: form));
  }

  // ---- Barcodes ----
  Future<ApiResult> listBarcodes() => _request((d) => d.get('/api/v1/barcodes'));

  Future<ApiResult> createBarcode(String format, String title, String payload) =>
      _request((d) => d.post('/api/v1/barcodes', data: {
            'format': format,
            'title': title,
            'payload': payload,
          }));

  // ---- Billing ----
  Future<ApiResult> billing() => _request((d) => d.get('/api/v1/billing'));

  Future<ApiResult> submitPayment({
    required int planId,
    required String method,
    required String txRef,
    String note = '',
  }) =>
      _request((d) => d.post('/api/v1/billing/pay', data: {
            'plan_id': planId,
            'method': method,
            'transaction_reference': txRef,
            'sender_note': note,
          }));

  // ---- Admin API ----
  Future<ApiResult> adminOverview() => _request((d) => d.get('/api/v1/admin/overview'));
  Future<ApiResult> adminPayments([String status = '']) =>
      _request((d) => d.get('/api/v1/admin/payments', queryParameters: status.isEmpty ? null : {'status': status}));
  Future<ApiResult> adminApprovePayment(int id) =>
      _request((d) => d.post('/api/v1/admin/payments/$id/approve', data: {'admin_note': 'Approved from Android App'}));
  Future<ApiResult> adminRejectPayment(int id, String reason) =>
      _request((d) => d.post('/api/v1/admin/payments/$id/reject', data: {'rejection_reason': reason}));
  Future<ApiResult> adminUsers([String search = '']) =>
      _request((d) => d.get('/api/v1/admin/users', queryParameters: search.isEmpty ? null : {'q': search}));
  Future<ApiResult> adminUpdateUserStatus(int id, String status) =>
      _request((d) => d.post('/api/v1/admin/users/$id/status', data: {'status': status}));
}
