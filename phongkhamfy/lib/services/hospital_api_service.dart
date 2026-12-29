import 'dart:async';
import 'dart:convert';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../config/api_config.dart';
import 'session_manager.dart';

class _CachedGet {
  final Map<String, dynamic> data;
  final DateTime expiresAt;
  const _CachedGet(this.data, this.expiresAt);
}

class HospitalApiService {
  /// Persistent HTTP client tái sử dụng kết nối TCP/TLS (Keep-Alive),
  /// giảm 50-70% độ trễ trên 4G & Cloudflare Tunnel.
  static final http.Client _client = http.Client();

  /// Bộ nhớ đệm nhẹ cho các danh mục tĩnh (khoa, bác sĩ, dịch vụ, banner, vị trí BV)
  /// giúp chuyển màn hình tức thì (0ms) mà không phải gọi lại liên tục.
  static final Map<String, _CachedGet> _getCache = {};
  /// Gộp các request GET giống hệt nhau đang bay song song thành 1 kết nối mạng duy nhất.
  static final Map<String, Future<Map<String, dynamic>>> _inFlightGets = {};
  static SharedPreferences? _prefs;
  static const List<String> _cacheablePrefixes = [
    '/danh-muc/',
    '/banners',
    '/hospital/location',
    '/chinh-sach-dat-lich',
    '/dich-vu/bang-gia',
    '/goi-kham',
  ];

  static void clearCache() {
    _getCache.clear();
    _inFlightGets.clear();
  }

  static bool _isCacheable(String path) =>
      _cacheablePrefixes.any((p) => path.startsWith(p));
  /// Optional hook for Flutter widget tests to intercept requests deterministically.
  static Future<Map<String, dynamic>> Function(
    String method,
    String path,
    Map<String, dynamic>? body,
  )? testMockHandler;

  /// Callback toàn cục khi phiên đăng nhập hết hạn và không thể tự gia hạn (401).
  static void Function()? onSessionExpired;

  static Future<bool>? _refreshInFlight;
  static bool _sessionExpiredNotified = false;

  static Future<Map<String, String>> _headers({bool jsonBody = false}) async {
    final prefs = _prefs ??= await SharedPreferences.getInstance();
    final token = await SessionManager.getTokenStatic() ?? prefs.getString('token');
    return {
      'Accept': 'application/json',
      'ngrok-skip-browser-warning': 'true',
      'X-Client-Platform': kIsWeb ? 'web' : 'mobile',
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

        final res = await _client
            .post(
              Uri.parse('${ApiConfig.baseUrl}/refresh-token'),
              headers: const {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'ngrok-skip-browser-warning': 'true',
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
        _sessionExpiredNotified = false;
        res = await execute();
      } else {
        await SessionManager().clearSession();
        clearCache();
        if (!_sessionExpiredNotified) {
          _sessionExpiredNotified = true;
          onSessionExpired?.call();
        }
      }
    }
    return res;
  }

  static Map<String, dynamic> _networkError(Object err) {
    final isTimeout = err is TimeoutException;
    return {
      'success': false,
      'code': isTimeout ? 'TIMEOUT' : 'NETWORK_ERROR',
      'message': isTimeout
          ? 'Máy chủ phản hồi chậm (quá thời gian chờ). Vui lòng thử lại.'
          : 'Không thể kết nối đến máy chủ. Vui lòng kiểm tra Wi-Fi/4G và thử lại.',
      '_statusCode': 0,
    };
  }

  static Future<Map<String, dynamic>> get(
    String path, {
    bool forceRefresh = false,
  }) async {
    if (testMockHandler != null) return testMockHandler!('GET', path, null);
    if (!forceRefresh) {
      if (_isCacheable(path)) {
        final hit = _getCache[path];
        if (hit != null && DateTime.now().isBefore(hit.expiresAt)) {
          return Map<String, dynamic>.from(hit.data);
        }
      }
      final existing = _inFlightGets[path];
      if (existing != null) {
        return Map<String, dynamic>.from(await existing);
      }
    }

    Future<Map<String, dynamic>> executeGet() async {
      Future<http.Response> runGet() async {
        final uri = Uri.parse('${ApiConfig.baseUrl}$path');
        final hdrs = await _headers();
        try {
          return await _client.get(uri, headers: hdrs).timeout(_timeout);
        } on TimeoutException {
          return await _client.get(uri, headers: hdrs).timeout(_timeout);
        } catch (_) {
          // Tự thử lại 1 lần nếu kết nối mạng di động chập chờn tạm thời
          await Future.delayed(const Duration(milliseconds: 350));
          return await _client.get(uri, headers: hdrs).timeout(_timeout);
        }
      }

      try {
        final res = await _sendWithRefresh(runGet, path);
        final decoded = _decode(res);
        if (_isCacheable(path) && res.statusCode == 200 && decoded['success'] == true) {
          _getCache[path] = _CachedGet(
            decoded,
            DateTime.now().add(const Duration(seconds: 45)),
          );
        }
        return decoded;
      } catch (e) {
        return _networkError(e);
      }
    }

    final future = executeGet();
    _inFlightGets[path] = future;
    try {
      return Map<String, dynamic>.from(await future);
    } finally {
      if (identical(_inFlightGets[path], future)) {
        _inFlightGets.remove(path);
      }
    }
  }

  static Future<Map<String, dynamic>> post(
    String path, [
    Map<String, dynamic>? body,
  ]) async {
    if (testMockHandler != null) return testMockHandler!('POST', path, body);
    try {
      final res = await _sendWithRefresh(
        () async => _client
            .post(
              Uri.parse('${ApiConfig.baseUrl}$path'),
              headers: await _headers(jsonBody: true),
              body: jsonEncode(body ?? {}),
            )
            .timeout(_timeout),
        path,
      );
      return _decode(res);
    } catch (e) {
      return _networkError(e);
    }
  }

  static Future<Map<String, dynamic>> patch(
    String path, [
    Map<String, dynamic>? body,
  ]) async {
    if (testMockHandler != null) return testMockHandler!('PATCH', path, body);
    try {
      final res = await _sendWithRefresh(
        () async => _client
            .patch(
              Uri.parse('${ApiConfig.baseUrl}$path'),
              headers: await _headers(jsonBody: true),
              body: jsonEncode(body ?? {}),
            )
            .timeout(_timeout),
        path,
      );
      return _decode(res);
    } catch (e) {
      return _networkError(e);
    }
  }

  static Future<Map<String, dynamic>> put(
    String path, [
    Map<String, dynamic>? body,
  ]) async {
    if (testMockHandler != null) return testMockHandler!('PUT', path, body);
    try {
      final res = await _sendWithRefresh(
        () async => _client
            .put(
              Uri.parse('${ApiConfig.baseUrl}$path'),
              headers: await _headers(jsonBody: true),
              body: jsonEncode(body ?? {}),
            )
            .timeout(_timeout),
        path,
      );
      return _decode(res);
    } catch (e) {
      return _networkError(e);
    }
  }

  static Future<Map<String, dynamic>> delete(String path) async {
    if (testMockHandler != null) return testMockHandler!('DELETE', path, null);
    try {
      final res = await _sendWithRefresh(
        () async => _client
            .delete(Uri.parse('${ApiConfig.baseUrl}$path'), headers: await _headers())
            .timeout(_timeout),
        path,
      );
      return _decode(res);
    } catch (e) {
      return _networkError(e);
    }
  }

  static Future<String> getRaw(String path) async {
    try {
      final res = await _sendWithRefresh(
        () async => _client
            .get(Uri.parse('${ApiConfig.baseUrl}$path'), headers: await _headers())
            .timeout(_timeout),
        path,
      );
      if (res.statusCode >= 400) {
        if (res.statusCode == 401) {
          throw Exception('Phiên đăng nhập đã hết hạn, vui lòng đăng nhập lại.');
        }
        if (res.statusCode == 403) {
          throw Exception('Bạn không có quyền truy cập tài liệu này.');
        }
        if (res.statusCode == 404) {
          throw Exception('Không tìm thấy tài liệu yêu cầu.');
        }
        throw Exception('Không thể tải tài liệu từ máy chủ (HTTP ${res.statusCode}). Vui lòng thử lại.');
      }
      return res.body;
    } on TimeoutException {
      throw Exception('Máy chủ phản hồi chậm (quá thời gian chờ). Vui lòng thử lại.');
    } catch (e) {
      final s = e.toString().replaceFirst('Exception: ', '');
      if (s.contains('SocketException') || s.contains('ClientException') || s.contains('Failed host lookup')) {
        throw Exception('Không thể kết nối đến máy chủ. Vui lòng kiểm tra Wi-Fi/4G và thử lại.');
      }
      rethrow;
    }
  }

  static Future<Map<String, dynamic>> uploadFile(
    String path, {
    required String fieldName,
    required List<int> bytes,
    required String filename,
    Map<String, String>? fields,
  }) async {
    Future<http.Response> sendReq() async {
      final headers = await _headers();
      final req = http.MultipartRequest('POST', Uri.parse('${ApiConfig.baseUrl}$path'));
      req.headers.addAll(headers);
      if (fields != null) {
        req.fields.addAll(fields);
      }
      req.files.add(http.MultipartFile.fromBytes(fieldName, bytes, filename: filename));
      final streamed = await req.send().timeout(_timeout);
      return http.Response.fromStream(streamed);
    }

    try {
      final res = await _sendWithRefresh(sendReq, path);
      return _decode(res);
    } catch (e) {
      return _networkError(e);
    }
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
      String msg = 'Phản hồi máy chủ không hợp lệ (HTTP ${res.statusCode})';
      if (res.statusCode == 429) {
        msg = 'Bạn thao tác quá nhanh, vui lòng đợi một lát rồi thử lại.';
      } else if (res.statusCode >= 502 && res.statusCode <= 504) {
        msg = 'Máy chủ đang bận hoặc tạm gián đoạn. Vui lòng thử lại sau giây lát.';
      }
      return {
        'success': false,
        'message': msg,
        '_statusCode': res.statusCode,
      };
    }
  }
}
