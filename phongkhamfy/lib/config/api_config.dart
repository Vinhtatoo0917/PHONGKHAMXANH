// ═══════════════════════════════════════════════════════════════
// FILE: api_config.dart
// MÔ TẢ: Cấu hình API URL - Tự động phát hiện platform
// ═══════════════════════════════════════════════════════════════

import 'dart:io' show Platform;
import 'package:flutter/foundation.dart' show kDebugMode, kIsWeb;

class ApiConfig {
  /// URL server cố định mặc định cho điện thoại thật (xem SERVER_SETUP.md).
  static const String defaultProductionUrl =
      'https://toner-both-cyber-noticed.trycloudflare.com';

  /// Có thể truyền khi build vận hành thực tế:
  /// flutter build apk --release --dart-define=API_BASE_URL=https://dental-supplements-filter-attitudes.trycloudflare.com
  static const String _envBaseUrl = String.fromEnvironment('API_BASE_URL');

  // ─────────────────────────────────────────────────────────────
  // TỰ ĐỘNG CHỌN URL DỰA TRÊN PLATFORM (ƯU TIÊN API_BASE_URL)
  // ─────────────────────────────────────────────────────────────
  static String get baseUrl {
    if (_envBaseUrl.isNotEmpty) {
      return _envBaseUrl.endsWith('/')
          ? _envBaseUrl.substring(0, _envBaseUrl.length - 1)
          : _envBaseUrl;
    }
    if (kIsWeb) {
      // Web (Chrome, Firefox, Safari...)
      return 'http://127.0.0.1:8000';
    } else if (Platform.isAndroid) {
      // Điện thoại Android thật luôn dùng URL server cố định (tránh lỗi treo 10.0.2.2)
      return defaultProductionUrl;
    } else if (Platform.isIOS) {
      return defaultProductionUrl;
    } else {
      // Desktop (Windows, macOS, Linux)
      return 'http://127.0.0.1:8000';
    }
  }

  // ─────────────────────────────────────────────────────────────
  // ENDPOINTS
  // ─────────────────────────────────────────────────────────────
  static const String login = '/login';
  static const String register = '/register';
  static const String logout = '/logout';
  static const String me = '/me';
  static const String forgotPassword = '/forgot-password';
  static const String resetPassword = '/reset-password';

  // ─────────────────────────────────────────────────────────────
  // HELPER
  // ─────────────────────────────────────────────────────────────
  static String getFullUrl(String endpoint) {
    final url = '$baseUrl$endpoint';
    if (kDebugMode) {
      // ignore: avoid_print
      print('🌐 [API CONFIG] ${_getPlatformName()} -> $url');
    }
    return url;
  }

  static String _getPlatformName() {
    if (kIsWeb) return 'Web';
    if (Platform.isAndroid) return 'Android';
    if (Platform.isIOS) return 'iOS';
    if (Platform.isWindows) return 'Windows';
    if (Platform.isMacOS) return 'macOS';
    if (Platform.isLinux) return 'Linux';
    return 'Unknown';
  }
}
