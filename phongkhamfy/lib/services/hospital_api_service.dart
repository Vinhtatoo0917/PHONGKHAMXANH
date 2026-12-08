import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../config/api_config.dart';
import 'session_manager.dart';

class HospitalApiService {
  /// Optional hook for Flutter widget tests to intercept requests deterministically.
  static Future<Map<String, dynamic>> Function(
    String method,
    String path,
    Map<String, dynamic>? body,
  )? testMockHandler;

  /// Callback toàn cục khi phiên đăng nhập hết hạn và không thể tự gia hạn (401).
  static void Function()? onSessionExpired;

  static Future<bool>? _refreshInFlight;

  static Future<Map<String, String>> _headers({bool jsonBody = false}) async {
    final prefs = await SharedPreferences.getInstance();
    final token = await SessionManager.getTokenStatic() ?? prefs.getString('token');
    return {
      'Accept': 'application/json',
      if (jsonBody) 'Content-Type': 'application/json',
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }

  static const Duration _timeout = Duration(seconds: 20);

  /// Thử gia hạn AccessToken bằng RefreshToken (single-flight tránh gọi trùng khi nhiều API chạy song song).
  static Future<bool> _tryRefreshToken() {
    if (_refreshInFlight != null) return _refreshInFlight!;
    _refreshInFlight = () async {
      try {
        final refreshToken = await SessionManager.getRefreshTokenStatic();
        if (refreshToken == null || refreshToken.isEmpty) return false;

        final res = await http
            .post(
              Uri.parse('${ApiConfig.baseUrl}/refresh-token'),
              headers: const {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
              },
              body: jsonEncode({'refresh_token': refreshToken}),
            )
            .timeout(_timeout);

        if (res.statusCode == 200) {
          final decoded = jsonDecode(res.body);
          if (decoded is Map && decoded['success'] == true && decoded['data'] is Map) {
            final newToken = decoded['data']['token']?.toString() ?? '';
            final newRefresh = decoded['data']['refresh_token']?.toString();
            if (newToken.isNotEmpty) {
              await SessionManager.updateAccessTokenStatic(
                newToken,
                refreshToken: newRefresh,
              );
              return true;
            }
          }
        }
        return false;
      } catch (_) {
        return false;
      } finally {
        _refreshInFlight = null;
      }
    }();
    return _refreshInFlight!;
  }

  static Future<http.Response> _sendWithRefresh(
    Future<http.Response> Function() execute,
    String path,
  ) async {
    var res = await execute();
    if (res.statusCode == 401 && !path.contains('/login') && !path.contains('/refresh-token')) {
      final refreshed = await _tryRefreshToken();
      if (refreshed) {
        res = await execute();
      } else {
        await SessionManager().clearSession();
        onSessionExpired?.call();
      }
    }
    return res;
  }

  static Future<Map<String, dynamic>> get(String path) async {
    if (testMockHandler != null) return testMockHandler!('GET', path, null);
    final res = await _sendWithRefresh(
      () async => http
          .get(Uri.parse('${ApiConfig.baseUrl}$path'), headers: await _headers())
          .timeout(_timeout),
      path,
    );
    return _decode(res);
  }

  static Future<Map<String, dynamic>> post(
    String path, [
    Map<String, dynamic>? body,
  ]) async {
    if (testMockHandler != null) return testMockHandler!('POST', path, body);
    final res = await _sendWithRefresh(
      () async => http
          .post(
            Uri.parse('${ApiConfig.baseUrl}$path'),
            headers: await _headers(jsonBody: true),
            body: jsonEncode(body ?? {}),
          )
          .timeout(_timeout),
      path,
    );
    return _decode(res);
  }

  static Future<Map<String, dynamic>> patch(
    String path, [
    Map<String, dynamic>? body,
  ]) async {
    if (testMockHandler != null) return testMockHandler!('PATCH', path, body);
    final res = await _sendWithRefresh(
      () async => http
          .patch(
            Uri.parse('${ApiConfig.baseUrl}$path'),
            headers: await _headers(jsonBody: true),
            body: jsonEncode(body ?? {}),
          )
          .timeout(_timeout),
      path,
    );
    return _decode(res);
  }

  static Future<Map<String, dynamic>> put(
    String path, [
    Map<String, dynamic>? body,
  ]) async {
    if (testMockHandler != null) return testMockHandler!('PUT', path, body);
    final res = await _sendWithRefresh(
      () async => http
          .put(
            Uri.parse('${ApiConfig.baseUrl}$path'),
            headers: await _headers(jsonBody: true),
            body: jsonEncode(body ?? {}),
          )
          .timeout(_timeout),
      path,
    );
    return _decode(res);
  }

  static Future<Map<String, dynamic>> delete(String path) async {
    if (testMockHandler != null) return testMockHandler!('DELETE', path, null);
    final res = await _sendWithRefresh(
      () async => http
          .delete(Uri.parse('${ApiConfig.baseUrl}$path'), headers: await _headers())
          .timeout(_timeout),
      path,
    );
    return _decode(res);
  }

  static Future<String> getRaw(String path) async {
    final res = await _sendWithRefresh(
      () async => http
          .get(Uri.parse('${ApiConfig.baseUrl}$path'), headers: await _headers())
          .timeout(_timeout),
      path,
    );
    if (res.statusCode >= 400) {
      throw Exception('HTTP ${res.statusCode}: ${res.body}');
    }
    return res.body;
  }

  static Map<String, dynamic> _decode(http.Response res) {
    if (res.body.trim().isEmpty) {
      return {'success': res.statusCode < 400, '_statusCode': res.statusCode};
    }
    try {
      final decoded = jsonDecode(res.body);
      if (decoded is Map<String, dynamic>) {
        decoded['_statusCode'] = res.statusCode;
        return decoded;
      }
      return {'success': res.statusCode < 400, 'data': decoded, '_statusCode': res.statusCode};
    } catch (_) {
      return {
        'success': false,
        'message': 'Phản hồi máy chủ không hợp lệ (HTTP ${res.statusCode})',
        '_statusCode': res.statusCode,
      };
    }
  }
}
