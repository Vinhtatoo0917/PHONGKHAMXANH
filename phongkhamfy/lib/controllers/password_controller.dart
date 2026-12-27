import 'package:dio/dio.dart';
import '../config/api_config.dart';

class KetQuaQuenMatKhau {
  final bool thanhCong;
  final String thongBao;
  final String? maLoi;
  final String? otpPreview;
  final String? channel;

  KetQuaQuenMatKhau({
    required this.thanhCong,
    required this.thongBao,
    this.maLoi,
    this.otpPreview,
    this.channel,
  });
}

class DichVuQuenMatKhau {
  final _dio = Dio(
    BaseOptions(
      connectTimeout: const Duration(seconds: 20),
      receiveTimeout: const Duration(seconds: 20),
    ),
  );

  KetQuaQuenMatKhau kiemTraDinhDanh(String value, {required bool isPhone}) {
    final v = value.trim();
    if (isPhone) {
      if (v.isEmpty) {
        return KetQuaQuenMatKhau(
          thanhCong: false,
          thongBao: 'Vui lòng nhập số điện thoại đã đăng ký',
          maLoi: 'SDT_TRONG',
        );
      }
      if (!RegExp(r'^[0-9]{9,11}$').hasMatch(v)) {
        return KetQuaQuenMatKhau(
          thanhCong: false,
          thongBao: 'Số điện thoại không hợp lệ (cần 9–11 chữ số)',
          maLoi: 'SDT_KHONG_HOP_LE',
        );
      }
      return KetQuaQuenMatKhau(thanhCong: true, thongBao: 'Số điện thoại hợp lệ');
    }

    if (v.isEmpty) {
      return KetQuaQuenMatKhau(
        thanhCong: false,
        thongBao: 'Vui lòng nhập Gmail/Email đã đăng ký',
        maLoi: 'EMAIL_TRONG',
      );
    }
    if (!_kiemTraDinhDangEmail(v)) {
      return KetQuaQuenMatKhau(
        thanhCong: false,
        thongBao: 'Gmail/Email không đúng định dạng',
        maLoi: 'EMAIL_KHONG_HOP_LE',
      );
    }
    return KetQuaQuenMatKhau(thanhCong: true, thongBao: 'Email hợp lệ');
  }

  Future<KetQuaQuenMatKhau> guiMaXacNhan(
    String identifier, {
    bool isPhone = false,
  }) async {
    final ketQuaKiemTra = kiemTraDinhDanh(identifier, isPhone: isPhone);
    if (!ketQuaKiemTra.thanhCong) return ketQuaKiemTra;

    final clean = identifier.trim();
    final channel = isPhone ? 'sms' : 'email';

    try {
      final response = await _dio.post(
        ApiConfig.getFullUrl(ApiConfig.forgotPassword),
        data: {
          'identifier': clean,
          'channel': channel,
          if (isPhone) 'sdt': clean else 'email': clean,
        },
        options: Options(
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'ngrok-skip-browser-warning': 'true',
          },
          validateStatus: (_) => true,
        ),
      );

      if (response.data is! Map) {
        return KetQuaQuenMatKhau(
          thanhCong: false,
          thongBao:
              'Máy chủ trả về dữ liệu không hợp lệ (HTTP ${response.statusCode})',
          maLoi: 'INVALID_RESPONSE',
        );
      }
      final data = Map<String, dynamic>.from(response.data as Map);
      final success = data['success'] == true;
      final message = (data['message'] ?? '').toString();
      final payload = data['data'] is Map
          ? Map<String, dynamic>.from(data['data'] as Map)
          : <String, dynamic>{};

      if (success) {
        return KetQuaQuenMatKhau(
          thanhCong: true,
          thongBao: message,
          otpPreview: payload['otp_preview']?.toString(),
          channel: payload['channel']?.toString() ?? channel,
        );
      }

      return KetQuaQuenMatKhau(
        thanhCong: false,
        thongBao: message.isNotEmpty
            ? message
            : 'Không thể gửi mã xác nhận. Vui lòng thử lại.',
        maLoi: response.statusCode == 404 ? 'KHONG_TON_TAI' : 'LOI_MANG',
      );
    } on DioException catch (e) {
      final message = (e.response?.data is Map)
          ? (e.response!.data['message'] ?? '').toString()
          : '';
      final isTimeout = e.type == DioExceptionType.receiveTimeout ||
          e.type == DioExceptionType.connectionTimeout ||
          e.type == DioExceptionType.sendTimeout;
      return KetQuaQuenMatKhau(
        thanhCong: false,
        thongBao: message.isNotEmpty
            ? message
            : (isTimeout
                ? 'Máy chủ gửi mã đang phản hồi chậm (quá thời gian chờ). Vui lòng thử lại sau giây lát.'
                : 'Không thể kết nối đến máy chủ. Vui lòng kiểm tra Wi-Fi/4G và thử lại.'),
        maLoi: isTimeout ? 'TIMEOUT' : 'LOI_KET_NOI',
      );
    }
  }

  bool _kiemTraDinhDangEmail(String email) {
    final emailRegex =
        RegExp(r'^[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,12}$');
    return emailRegex.hasMatch(email);
  }
}
