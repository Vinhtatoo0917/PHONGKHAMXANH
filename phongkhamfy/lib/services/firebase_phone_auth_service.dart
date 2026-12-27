import 'dart:async';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:flutter/foundation.dart' show kIsWeb;

class FirebasePhoneOtpResult {
  final bool success;
  final String? verificationId;
  final String? autoVerifiedIdToken;
  final String? message;

  const FirebasePhoneOtpResult({
    required this.success,
    this.verificationId,
    this.autoVerifiedIdToken,
    this.message,
  });
}

class FirebasePhoneAuthService {
  static bool _initialized = false;

  static Future<bool> ensureInitialized() async {
    if (kIsWeb) return false;
    if (_initialized || Firebase.apps.isNotEmpty) {
      _initialized = true;
      return true;
    }
    try {
      await Firebase.initializeApp();
      _initialized = true;
      return true;
    } catch (_) {
      return false;
    }
  }

  /// Chuẩn hóa SĐT Việt Nam sang định dạng E.164 (+84...).
  static String formatVnE164(String rawPhone) {
    final digits = rawPhone.replaceAll(RegExp(r'[^0-9+]'), '').trim();
    if (digits.startsWith('+84')) return digits;
    if (digits.startsWith('84') && digits.length >= 10) return '+$digits';
    if (digits.startsWith('0')) return '+84${digits.substring(1)}';
    return '+84$digits';
  }

  static String _friendlyError(FirebaseAuthException e) {
    switch (e.code) {
      case 'invalid-phone-number':
        return 'Số điện thoại không đúng định dạng Việt Nam.';
      case 'too-many-requests':
        return 'Bạn đã gửi quá nhiều yêu cầu OTP. Vui lòng thử lại sau ít phút.';
      case 'quota-exceeded':
        return 'Đã hết hạn mức SMS miễn phí trong ngày (10 SMS/ngày). Vui lòng chuyển sang nhận OTP qua Gmail.';
      case 'invalid-verification-code':
        return 'Mã OTP 6 số không chính xác. Vui lòng kiểm tra lại tin nhắn SMS.';
      case 'session-expired':
        return 'Mã OTP đã hết hạn. Vui lòng bấm Gửi OTP lại.';
      case 'billing-not-enabled':
        return 'Firebase cần bật gói Blaze (miễn phí 10 SMS/ngày) để gửi SMS thật, hoặc dùng kênh Gmail OTP.';
      case 'operation-not-allowed':
        return 'Chưa bật đăng nhập bằng Phone trên Firebase Console (Authentication → Sign-in method → Phone).';
      default:
        return e.message ?? 'Không thể xác thực SMS qua Firebase (${e.code}).';
    }
  }

  /// Gửi mã OTP 6 số qua SMS bằng Firebase Phone Auth.
  static Future<FirebasePhoneOtpResult> sendSmsOtp(String rawPhone) async {
    final ready = await ensureInitialized();
    if (!ready) {
      return const FirebasePhoneOtpResult(
        success: false,
        message: 'Firebase chưa sẵn sàng trên thiết bị này. Vui lòng dùng kênh Gmail OTP.',
      );
    }

    final phoneE164 = formatVnE164(rawPhone);
    final completer = Completer<FirebasePhoneOtpResult>();

    try {
      await FirebaseAuth.instance.verifyPhoneNumber(
        phoneNumber: phoneE164,
        timeout: const Duration(seconds: 60),
        verificationCompleted: (PhoneAuthCredential credential) async {
          try {
            final userCred = await FirebaseAuth.instance.signInWithCredential(credential);
            final idToken = await userCred.user?.getIdToken();
            await FirebaseAuth.instance.signOut();
            if (!completer.isCompleted) {
              completer.complete(FirebasePhoneOtpResult(
                success: true,
                autoVerifiedIdToken: idToken,
                message: 'Đã tự động xác thực số điện thoại $phoneE164 thành công!',
              ));
            }
          } catch (_) {
            // Bỏ qua nếu codeSent đã xử lý
          }
        },
        verificationFailed: (FirebaseAuthException e) {
          if (!completer.isCompleted) {
            completer.complete(FirebasePhoneOtpResult(
              success: false,
              message: _friendlyError(e),
            ));
          }
        },
        codeSent: (String verificationId, int? resendToken) {
          if (!completer.isCompleted) {
            completer.complete(FirebasePhoneOtpResult(
              success: true,
              verificationId: verificationId,
              message: 'Đã gửi mã OTP 6 số qua tin nhắn SMS đến $phoneE164.',
            ));
          }
        },
        codeAutoRetrievalTimeout: (String verificationId) {
          if (!completer.isCompleted) {
            completer.complete(FirebasePhoneOtpResult(
              success: true,
              verificationId: verificationId,
              message: 'Đã gửi mã OTP 6 số qua tin nhắn SMS đến $phoneE164.',
            ));
          }
        },
      );
    } catch (e) {
      if (!completer.isCompleted) {
        completer.complete(FirebasePhoneOtpResult(
          success: false,
          message: 'Lỗi gửi SMS Firebase: ${e.toString().replaceFirst('Exception: ', '')}',
        ));
      }
    }

    return completer.future.timeout(
      const Duration(seconds: 35),
      onTimeout: () => const FirebasePhoneOtpResult(
        success: false,
        message: 'Hết thời gian chờ gửi SMS từ Firebase. Vui lòng thử lại hoặc dùng Gmail OTP.',
      ),
    );
  }

  /// Xác thực mã OTP 6 số người dùng nhập và trả về Firebase ID Token để Backend kiểm tra.
  static Future<({bool success, String? idToken, String? message})> verifySmsCode({
    required String verificationId,
    required String smsCode,
  }) async {
    try {
      final credential = PhoneAuthProvider.credential(
        verificationId: verificationId,
        smsCode: smsCode.trim(),
      );
      final userCred = await FirebaseAuth.instance.signInWithCredential(credential);
      final idToken = await userCred.user?.getIdToken();
      await FirebaseAuth.instance.signOut();
      if (idToken == null || idToken.isEmpty) {
        return (
          success: false,
          idToken: null,
          message: 'Không lấy được mã xác thực từ Firebase. Vui lòng thử lại.',
        );
      }
      return (success: true, idToken: idToken, message: null);
    } on FirebaseAuthException catch (e) {
      return (success: false, idToken: null, message: _friendlyError(e));
    } catch (e) {
      return (
        success: false,
        idToken: null,
        message: 'Xác thực OTP thất bại: ${e.toString().replaceFirst('Exception: ', '')}',
      );
    }
  }
}
