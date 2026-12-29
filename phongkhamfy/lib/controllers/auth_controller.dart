// ═══════════════════════════════════════════════════════════════
// FILE: auth_controller.dart
// MÔ TẢ: Xử lý đăng nhập và check token với database
// ═══════════════════════════════════════════════════════════════

import 'dart:convert';
import 'package:http/http.dart' as http;
import '../services/hospital_api_service.dart';
import '../services/push_notification_service.dart';
import '../services/session_manager.dart';
import '../config/api_config.dart';
import '../utils/loading_utils.dart';

class KetQuaDangNhap {
  final bool thanhCong;
  final String? thongBaoLoi;
  final Map<String, dynamic>? thongTinNguoiDung;

  KetQuaDangNhap({
    required this.thanhCong,
    this.thongBaoLoi,
    this.thongTinNguoiDung,
  });
}

class DichVuXacThuc {
  static final http.Client _client = http.Client();
  final _sessionManager = SessionManager();

  // ═══════════════════════════════════════════════════════════════
  // VALIDATION
  // ═══════════════════════════════════════════════════════════════
  String? kiemTraSoDienThoai(String sdt) {
    sdt = sdt.trim();
    if (sdt.isEmpty) return 'Vui lòng nhập số điện thoại';
    if (!RegExp(r'^[0-9]+$').hasMatch(sdt)) {
      return 'Số điện thoại chỉ được chứa chữ số';
    }
    if (sdt.length < 9 || sdt.length > 11) {
      return 'Số điện thoại phải có 9-11 chữ số';
    }
    return null;
  }

  String? kiemTraMatKhau(String matKhau) {
    if (matKhau.isEmpty) return 'Vui lòng nhập mật khẩu';
    if (matKhau.length < 6) return 'Mật khẩu phải có ít nhất 6 ký tự';
    return null;
  }

  // ═══════════════════════════════════════════════════════════════
  // ĐĂNG NHẬP
  // ═══════════════════════════════════════════════════════════════
  Future<KetQuaDangNhap> dangNhap(String sdt, String matKhau) async {
    final loiSdt = kiemTraSoDienThoai(sdt);
    if (loiSdt != null) {
      return KetQuaDangNhap(thanhCong: false, thongBaoLoi: loiSdt);
    }

    final loiMatKhau = kiemTraMatKhau(matKhau);
    if (loiMatKhau != null) {
      return KetQuaDangNhap(thanhCong: false, thongBaoLoi: loiMatKhau);
    }

    LoadingUtils.showLoading(message: 'Đang đăng nhập...');
    try {
      final response = await _client
          .post(
            Uri.parse(ApiConfig.getFullUrl(ApiConfig.login)),
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'ngrok-skip-browser-warning': 'true',
            },
            body: jsonEncode({'sdt': sdt.trim(), 'MatKhau': matKhau}),
          )
          .timeout(const Duration(seconds: 20));

      print('🔵 [API] URL: ${ApiConfig.getFullUrl(ApiConfig.login)}');
      print('🔵 [API] Status: ${response.statusCode}');

      dynamic decoded;
      try {
        decoded = jsonDecode(response.body);
      } catch (_) {
        decoded = null;
      }

      if (response.statusCode == 200 &&
          decoded is Map &&
          decoded['success'] == true &&
          decoded['data'] is Map &&
          decoded['data']['user'] is Map &&
          decoded['data']['token'] != null) {
        final userData = Map<String, dynamic>.from(decoded['data']['user'] as Map);
        final token = decoded['data']['token'].toString();
        final refreshToken = decoded['data']['refresh_token']?.toString();

        // LƯU TOKEN, REFRESH TOKEN VÀ USER INFO
        HospitalApiService.clearCache();
        await _sessionManager.saveSession(
          token: token,
          userInfo: userData,
          refreshToken: refreshToken,
        );
        // Đồng bộ FCM token của máy với tài khoản vừa đăng nhập (non-blocking)
        PushNotificationService.syncTokenWithBackend();

        userData['token'] = token;
        return KetQuaDangNhap(thanhCong: true, thongTinNguoiDung: userData);
      } else {
        final msg = decoded is Map
            ? (decoded['message']?.toString() ?? 'Đăng nhập thất bại')
            : 'Đăng nhập thất bại (HTTP ${response.statusCode})';
        return KetQuaDangNhap(
          thanhCong: false,
          thongBaoLoi: msg,
        );
      }
    } catch (e) {
      print('❌ [API] Lỗi: $e');
      return KetQuaDangNhap(
        thanhCong: false,
        thongBaoLoi: 'Không thể kết nối đến server',
      );
    } finally {
      LoadingUtils.hideLoading();
    }
  }

  // ═══════════════════════════════════════════════════════════════
  // CHECK TOKEN VỚI DATABASE (GỌI API /me)
  // ═══════════════════════════════════════════════════════════════
  Future<Map<String, dynamic>?> kiemTraToken() async {
    final token = await _sessionManager.getToken();

    if (token == null) {
      print('❌ [TOKEN] Không có token');
      return null;
    }

    LoadingUtils.showLoading(message: 'Đang kiểm tra phiên làm việc...');
    try {
      // Gọi API /me để check token với database (tự gia hạn bằng refresh_token nếu hết hạn 60 phút)
      Future<http.Response> callMe(String tk) => _client
          .get(
            Uri.parse(ApiConfig.getFullUrl(ApiConfig.me)),
            headers: {
              'Authorization': 'Bearer $tk',
              'Accept': 'application/json',
              'ngrok-skip-browser-warning': 'true',
            },
          )
          .timeout(const Duration(seconds: 15));

      var response = await callMe(token);
      if (response.statusCode == 401) {
        final refreshToken = await SessionManager.getRefreshTokenStatic();
        if (refreshToken != null && refreshToken.isNotEmpty) {
          final refRes = await _client
              .post(
                Uri.parse('${ApiConfig.baseUrl}/refresh-token'),
                headers: const {
                  'Accept': 'application/json',
                  'Content-Type': 'application/json',
                  'ngrok-skip-browser-warning': 'true',
                },
                body: jsonEncode({'refresh_token': refreshToken}),
              )
              .timeout(const Duration(seconds: 15));
          if (refRes.statusCode == 200) {
            final refBody = jsonDecode(refRes.body);
            if (refBody is Map &&
                refBody['success'] == true &&
                refBody['data'] is Map) {
              final newToken = refBody['data']['token']?.toString() ?? '';
              final newRefresh = refBody['data']['refresh_token']?.toString();
              if (newToken.isNotEmpty) {
                await SessionManager.updateAccessTokenStatic(
                  newToken,
                  refreshToken: newRefresh,
                );
                response = await callMe(newToken);
              }
            }
          }
        }
      }

      if (response.statusCode == 200) {
        final responseData = jsonDecode(response.body);
        if (responseData is Map && responseData['data'] is Map) {
          return Map<String, dynamic>.from(responseData['data'] as Map);
        }
        return null;
      } else {
        await _sessionManager.clearSession();
        return null;
      }
    } catch (_) {
      return null;
    } finally {
      LoadingUtils.hideLoading();
    }
  }

  // ═══════════════════════════════════════════════════════════════
  // ĐĂNG XUẤT
  // ═══════════════════════════════════════════════════════════════
  Future<void> dangXuat() async {
    final token = await _sessionManager.getToken();

    LoadingUtils.showLoading(message: 'Đang đăng xuất...');
    try {
      // Hủy đăng ký FCM token & báo thức nhắc thuốc khỏi tài khoản trước khi xóa session
      await PushNotificationService.unregisterToken();
      await PushNotificationService.cancelAllMedicationReminders();
      if (token != null) {
        // Gọi API logout để xóa token trong database
        await _client
            .post(
              Uri.parse(ApiConfig.getFullUrl(ApiConfig.logout)),
              headers: {
                'Authorization': 'Bearer $token',
                'Accept': 'application/json',
                'ngrok-skip-browser-warning': 'true',
              },
            )
            .timeout(const Duration(seconds: 10));
      }
    } catch (e) {
      print('❌ [LOGOUT] Lỗi: $e');
    } finally {
      // Xóa token local & bộ nhớ đệm phiên cũ
      HospitalApiService.clearCache();
      await _sessionManager.clearSession();
      LoadingUtils.hideLoading();
      print('🚪 [AUTH] Đã đăng xuất');
    }
  }

  // ═══════════════════════════════════════════════════════════════
  // LẤY THÔNG TIN USER TỪ LOCAL
  // ═══════════════════════════════════════════════════════════════
  Future<Map<String, dynamic>?> layThongTinNguoiDung() async {
    return await _sessionManager.getUserInfo();
  }
}
