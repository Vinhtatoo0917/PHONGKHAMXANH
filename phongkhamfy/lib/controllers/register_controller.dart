// ═══════════════════════════════════════════════════════════════
// FILE: register_controller.dart
// MÔ TẢ: Service quản lý đăng ký tài khoản
// ═══════════════════════════════════════════════════════════════

import 'dart:convert';
import 'dart:typed_data';
import 'package:http/http.dart' as http;
import '../config/api_config.dart';
import '../services/session_manager.dart';
import '../utils/loading_utils.dart';

// ═══════════════════════════════════════════════════════════════
// MODEL: KetQuaDangKy
// ═══════════════════════════════════════════════════════════════
class KetQuaDangKy {
  final bool thanhCong;
  final String? thongBaoLoi;
  final Map<String, dynamic>? thongTinTaiKhoan;

  KetQuaDangKy({
    required this.thanhCong,
    this.thongBaoLoi,
    this.thongTinTaiKhoan,
  });
}

// ═══════════════════════════════════════════════════════════════
// CLASS: DichVuDangKy
// ═══════════════════════════════════════════════════════════════
class DichVuDangKy {
  static final http.Client _client = http.Client();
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

  String? kiemTraEmail(String email) {
    email = email.trim();
    if (email.isEmpty) return 'Vui lòng nhập email';
    if (!RegExp(r'^[\w\-\.\+]+@([\w\-]+\.)+[\w\-]{2,12}$').hasMatch(email)) {
      return 'Email không đúng định dạng';
    }
    return null;
  }

  String? kiemTraMatKhau(String matKhau) {
    if (matKhau.isEmpty) return 'Vui lòng nhập mật khẩu';
    if (matKhau.length < 6) return 'Mật khẩu phải có ít nhất 6 ký tự';

    if (!RegExp(r'[A-Z]').hasMatch(matKhau)) {
      return 'Mật khẩu phải có ít nhất 1 chữ cái viết hoa';
    }

    if (!RegExp(r'[a-z]').hasMatch(matKhau)) {
      return 'Mật khẩu phải có ít nhất 1 chữ cái viết thường';
    }

    // Kiểm tra có số
    if (!RegExp(r'[0-9]').hasMatch(matKhau)) {
      return 'Mật khẩu phải có ít nhất 1 chữ số';
    }

    return null;
  }

  String? kiemTraXacNhanMatKhau(String matKhau, String xacNhanMatKhau) {
    if (xacNhanMatKhau.isEmpty) return 'Vui lòng nhập lại mật khẩu';
    if (matKhau != xacNhanMatKhau) return 'Mật khẩu nhập lại không khớp';
    return null;
  }

  Future<Map<String, dynamic>> guiOtpDangKy({
    String sdt = '',
    String email = '',
    String channel = 'email',
  }) async {
    if (channel == 'email') {
      final loiEmail = kiemTraEmail(email);
      if (loiEmail != null) {
        return {'success': false, 'message': loiEmail};
      }
    } else {
      final loiSdt = kiemTraSoDienThoai(sdt);
      if (loiSdt != null) {
        return {'success': false, 'message': loiSdt};
      }
    }
    try {
      final url = Uri.parse('${ApiConfig.baseUrl}/register/send-otp');
      final res = await _client
          .post(
            url,
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'ngrok-skip-browser-warning': 'true',
            },
            body: jsonEncode({
              'channel': channel,
              if (sdt.trim().isNotEmpty) 'sdt': sdt.trim(),
              if (email.trim().isNotEmpty) 'email': email.trim(),
            }),
          )
          .timeout(const Duration(seconds: 20));
      final decoded = jsonDecode(res.body);
      if (decoded is Map<String, dynamic>) {
        return decoded;
      }
      return {'success': false, 'message': 'Phản hồi máy chủ không hợp lệ'};
    } catch (_) {
      return {'success': false, 'message': 'Không thể kết nối máy chủ. Vui lòng thử lại.'};
    }
  }

  Future<KetQuaDangKy> dangKy({
    String ho = '',
    String ten = '',
    String ngaysinh = '',
    String gioitinh = 'Nam',
    String otp = '',
    String? firebaseIdToken,
    required String sdt,
    required String email,
    required String matKhau,
    required String xacNhanMatKhau,
    String? cccd,
    String? diachi,
    String? bhyt,
    String? nhomMau,
    String? tienSuDiUng,
    String? nguoiLienHeKhan,
    String? sdtKhanCap,
    Uint8List? avatarBytes,
    String? avatarFilename,
  }) async {
    final loiSdt = kiemTraSoDienThoai(sdt);
    if (loiSdt != null) {
      return KetQuaDangKy(thanhCong: false, thongBaoLoi: loiSdt);
    }
    final hasFirebaseToken = (firebaseIdToken ?? '').trim().isNotEmpty;
    if (!hasFirebaseToken && otp.trim().isEmpty) {
      return KetQuaDangKy(thanhCong: false, thongBaoLoi: 'Vui lòng bấm Gửi OTP và nhập mã xác thực 6 số');
    }
    final cccdClean = (cccd ?? '').trim();
    if (!RegExp(r'^[0-9]{9,12}$').hasMatch(cccdClean)) {
      return KetQuaDangKy(thanhCong: false, thongBaoLoi: 'Vui lòng nhập số CCCD/CMND hợp lệ (9-12 chữ số)');
    }

    final loiEmail = kiemTraEmail(email);
    if (loiEmail != null) {
      return KetQuaDangKy(thanhCong: false, thongBaoLoi: loiEmail);
    }

    final loiMatKhau = kiemTraMatKhau(matKhau);
    if (loiMatKhau != null) {
      return KetQuaDangKy(thanhCong: false, thongBaoLoi: loiMatKhau);
    }

    final loiXacNhan = kiemTraXacNhanMatKhau(matKhau, xacNhanMatKhau);
    if (loiXacNhan != null) {
      return KetQuaDangKy(thanhCong: false, thongBaoLoi: loiXacNhan);
    }

    final fields = <String, String>{
      'sdt': sdt.trim(),
      'email': email.trim(),
      'MatKhau': matKhau,
      if (otp.trim().isNotEmpty) 'otp': otp.trim(),
      if (hasFirebaseToken) 'firebase_id_token': firebaseIdToken!.trim(),
      if (ho.trim().isNotEmpty) 'ho': ho.trim(),
      if (ten.trim().isNotEmpty) 'ten': ten.trim(),
      if (ngaysinh.trim().isNotEmpty) 'ngaysinh': ngaysinh.trim(),
      if (gioitinh.isNotEmpty) 'gioitinh': gioitinh,
      if (cccd != null && cccd.trim().isNotEmpty) 'cccd': cccd.trim(),
      if (diachi != null && diachi.trim().isNotEmpty) 'diachi': diachi.trim(),
      if (bhyt != null && bhyt.trim().isNotEmpty) 'BHYT': bhyt.trim(),
      if (nhomMau != null && nhomMau.trim().isNotEmpty) 'nhom_mau': nhomMau.trim(),
      if (tienSuDiUng != null && tienSuDiUng.trim().isNotEmpty) 'tien_su_di_ung': tienSuDiUng.trim(),
      if (nguoiLienHeKhan != null && nguoiLienHeKhan.trim().isNotEmpty) 'nguoi_lien_he_khan': nguoiLienHeKhan.trim(),
      if (sdtKhanCap != null && sdtKhanCap.trim().isNotEmpty) 'sdt_khan_cap': sdtKhanCap.trim(),
    };

    LoadingUtils.showLoading(message: 'Đang tạo hồ sơ bệnh nhân...');
    try {
      final url = Uri.parse(ApiConfig.getFullUrl(ApiConfig.register));

      final http.Response response;
      if (avatarBytes != null && avatarBytes.isNotEmpty) {
        final req = http.MultipartRequest('POST', url);
        req.headers['Accept'] = 'application/json';
        req.headers['ngrok-skip-browser-warning'] = 'true';
        req.fields.addAll(fields);
        req.files.add(http.MultipartFile.fromBytes(
          'avatar_file',
          avatarBytes,
          filename: avatarFilename ?? 'avatar.jpg',
        ));
        final streamed = await req.send().timeout(const Duration(seconds: 25));
        response = await http.Response.fromStream(streamed);
      } else {
        response = await _client
            .post(
              url,
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'ngrok-skip-browser-warning': 'true',
              },
              body: jsonEncode(fields),
            )
            .timeout(const Duration(seconds: 20));
      }

      if (response.statusCode == 201 || response.statusCode == 200) {
        final responseData = jsonDecode(response.body);
        if (responseData['success'] == true) {
          final userData = Map<String, dynamic>.from(responseData['data']['user']);
          final token = responseData['data']['token'].toString();
          final refreshToken = responseData['data']['refresh_token']?.toString();
          userData['token'] = token;
          await SessionManager().saveSession(
            token: token,
            refreshToken: refreshToken,
            userInfo: userData,
          );
          return KetQuaDangKy(thanhCong: true, thongTinTaiKhoan: userData);
        } else {
          return KetQuaDangKy(
            thanhCong: false,
            thongBaoLoi: responseData['message'] ?? 'Đăng ký thất bại',
          );
        }
      } else if (response.statusCode == 422 || response.statusCode == 429) {
        try {
          final errorData = jsonDecode(response.body);
          String? msg = errorData['message']?.toString();
          if (errorData['errors'] is Map) {
            final errs = (errorData['errors'] as Map).values;
            for (final v in errs) {
              if (v is List && v.isNotEmpty) {
                msg = v.first.toString();
                break;
              }
            }
          }
          return KetQuaDangKy(
            thanhCong: false,
            thongBaoLoi: msg ?? 'Dữ liệu đăng ký không hợp lệ',
          );
        } catch (_) {
          return KetQuaDangKy(
            thanhCong: false,
            thongBaoLoi: 'Email, CCCD hoặc số điện thoại không hợp lệ',
          );
        }
      } else if (response.statusCode == 409) {
        // Tài khoản đã tồn tại
        return KetQuaDangKy(
          thanhCong: false,
          thongBaoLoi: 'Số điện thoại hoặc email đã được sử dụng',
        );
      } else {
        print('❌ [REGISTER] Lỗi server: ${response.statusCode}');
        return KetQuaDangKy(
          thanhCong: false,
          thongBaoLoi: 'Lỗi server (${response.statusCode})',
        );
      }
    } catch (e) {
      print('❌ [REGISTER] Lỗi kết nối: $e');
      return KetQuaDangKy(
        thanhCong: false,
        thongBaoLoi: 'Không thể kết nối đến server. Lỗi: $e',
      );
    } finally {
      LoadingUtils.hideLoading();
    }
  }
}
