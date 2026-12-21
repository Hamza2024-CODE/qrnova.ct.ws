import 'package:dio/dio.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Secure HTTP client wrapper enforcing TLS and safe error handling.
/// NOTE: Direct native calls against InfinityFree may receive an HTML `aes.js` challenge.
class QRNovaApiClient {
  QRNovaApiClient({required String baseUrl})
      : _baseUrl = baseUrl,
        _dio = Dio(
          BaseOptions(
            baseUrl: baseUrl,
            connectTimeout: const Duration(seconds: 10),
            receiveTimeout: const Duration(seconds: 10),
            headers: const {'Accept': 'application/json'},
          ),
        );

  final String _baseUrl;
  final Dio _dio;
  final FlutterSecureStorage _storage = const FlutterSecureStorage();
  static const String _tokenKey = 'qrnova_api_token';

  Future<void> saveToken(String token) => _storage.write(key: _tokenKey, value: token);
  Future<String?> readToken() => _storage.read(key: _tokenKey);
  Future<void> clearToken() => _storage.delete(key: _tokenKey);

  /// Probes `/health` to verify whether the deployment host allows direct native JSON access.
  Future<Map<String, dynamic>> checkHealth() async {
    if (!_baseUrl.startsWith('https://') && !_baseUrl.startsWith('http://localhost')) {
      return {'ok': false, 'reason': 'TLS (https://) is required for production API calls.'};
    }

    try {
      final token = await readToken();
      final response = await _dio.get<dynamic>(
        '/health',
        options: Options(
          headers: token != null ? {'Authorization': 'Bearer $token'} : null,
        ),
      );

      if (response.data is Map<String, dynamic>) {
        return {'ok': true, 'data': response.data as Map<String, dynamic>};
      }

      return {
        'ok': false,
        'reason': 'Host returned non-JSON response (possibly InfinityFree browser challenge aes.js).',
      };
    } on DioException catch (e) {
      if (e.response?.statusCode == 401) {
        await clearToken();
        return {'ok': false, 'reason': 'Session expired (401).'};
      }
      return {'ok': false, 'reason': e.message ?? 'Network error.'};
    }
  }
}
