// ═══════════════════════════════════════════════════════════════
// FILE: session_manager.dart
// MÔ TẢ: Lưu và đọc token đăng nhập - ĐƠN GIẢN
// ═══════════════════════════════════════════════════════════════

import 'dart:convert';
import 'package:shared_preferences/shared_preferences.dart';

class SessionManager {
  // Singleton
  static final SessionManager _instance = SessionManager._internal();
  factory SessionManager() => _instance;
  SessionManager._internal();

  // Keys
  static const String _keyToken = 'access_token';
  static const String _keyRefreshToken = 'refresh_token';
  static const String _keyUserInfo = 'user_info';

  // ═══════════════════════════════════════════════════════════════
  // LƯU TOKEN VÀ THÔNG TIN USER
  // ═══════════════════════════════════════════════════════════════
  Future<void> saveSession({
    required String token,
    required Map<String, dynamic> userInfo,
    String? refreshToken,
  }) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_keyToken, token);
    if (refreshToken != null && refreshToken.isNotEmpty) {
      await prefs.setString(_keyRefreshToken, refreshToken);
    } else {
      await prefs.remove(_keyRefreshToken);
    }
    await prefs.setString(_keyUserInfo, jsonEncode(userInfo));
  }

  // ═══════════════════════════════════════════════════════════════
  // LẤY / CẬP NHẬT TOKEN
  // ═══════════════════════════════════════════════════════════════
  Future<String?> getToken() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_keyToken);
  }

  static Future<String?> getTokenStatic() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_keyToken);
  }

  static Future<String?> getRefreshTokenStatic() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_keyRefreshToken);
  }

  static Future<void> updateAccessTokenStatic(
    String token, {
    String? refreshToken,
  }) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_keyToken, token);
    if (refreshToken != null && refreshToken.isNotEmpty) {
      await prefs.setString(_keyRefreshToken, refreshToken);
    }
  }

  // ═══════════════════════════════════════════════════════════════
  // LẤY THÔNG TIN USER
  // ═══════════════════════════════════════════════════════════════
  Future<Map<String, dynamic>?> getUserInfo() async {
    final prefs = await SharedPreferences.getInstance();
    final userInfoString = prefs.getString(_keyUserInfo);

    if (userInfoString != null) {
      try {
        final decoded = jsonDecode(userInfoString);
        if (decoded is Map) {
          return Map<String, dynamic>.from(decoded);
        }
      } catch (_) {}
    }
    return null;
  }

  // ═══════════════════════════════════════════════════════════════
  // KIỂM TRA CÓ TOKEN KHÔNG
  // ═══════════════════════════════════════════════════════════════
  Future<bool> hasToken() async {
    final token = await getToken();
    return token != null && token.isNotEmpty;
  }

  // ═══════════════════════════════════════════════════════════════
  // XÓA TOKEN (ĐĂNG XUẤT)
  // ═══════════════════════════════════════════════════════════════
  Future<void> clearSession() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_keyToken);
    await prefs.remove('token');
    await prefs.remove(_keyRefreshToken);
    await prefs.remove(_keyUserInfo);
  }
}
