import 'dart:io' show Platform;
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'firebase_phone_auth_service.dart';
import 'hospital_api_service.dart';
import 'session_manager.dart';

/// Top-level background handler bắt buộc theo chuẩn Firebase Messaging (khi app tắt hẳn / chạy nền).
@pragma('vm:entry-point')
Future<void> medicoreFcmBackgroundHandler(RemoteMessage message) async {
  try {
    if (Firebase.apps.isEmpty) {
      await Firebase.initializeApp();
    }
  } catch (_) {}
}

/// Quản lý thông báo đẩy hệ thống Android/iOS (FCM HTTP v1 + Heads-up Local Notification).
class PushNotificationService {
  static const String _channelId = 'medicore_high_importance';
  static const String _channelName = 'Thông báo Bệnh viện MediCore';
  static const String _channelDesc =
      'Thông báo gọi số thứ tự, kết quả CLS, hóa đơn viện phí, nhắc lịch và chấm công';

  static final FlutterLocalNotificationsPlugin _localPlugin =
      FlutterLocalNotificationsPlugin();
  static bool _initialized = false;
  static String? _lastSyncedToken;

  static bool get _isSupportedPlatform =>
      !kIsWeb && (Platform.isAndroid || Platform.isIOS);

  static Future<void> init() async {
    if (_initialized || !_isSupportedPlatform) return;
    try {
      final fbOk = await FirebasePhoneAuthService.ensureInitialized();
      if (!fbOk) return;

      FirebaseMessaging.onBackgroundMessage(medicoreFcmBackgroundHandler);

      // Tạo kênh thông báo mức cao nhất trên Android (có banner trượt xuống + âm thanh + rung)
      const androidInit = AndroidInitializationSettings('@mipmap/ic_launcher');
      const darwinInit = DarwinInitializationSettings();
      const initSettings = InitializationSettings(
        android: androidInit,
        iOS: darwinInit,
      );
      await _localPlugin.initialize(settings: initSettings);

      const channel = AndroidNotificationChannel(
        _channelId,
        _channelName,
        description: _channelDesc,
        importance: Importance.max,
        playSound: true,
        enableVibration: true,
      );
      final androidPlugin = _localPlugin
          .resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin
          >();
      await androidPlugin?.createNotificationChannel(channel);
      await androidPlugin?.requestNotificationsPermission();

      // Xin quyền thông báo hệ thống (Android 13+ / iOS)
      await FirebaseMessaging.instance.requestPermission(
        alert: true,
        badge: true,
        sound: true,
      );

      // Khi App đang mở (foreground) -> tự bật banner thông báo hệ thống ở cạnh trên màn hình
      FirebaseMessaging.onMessage.listen((RemoteMessage message) {
        final notif = message.notification;
        final title =
            notif?.title ?? message.data['title']?.toString() ?? 'Bệnh viện MediCore';
        final body = notif?.body ?? message.data['body']?.toString() ?? '';
        if (body.isEmpty && notif == null) return;
        showLocalBanner(title: title, body: body);
      });

      // Tự đồng bộ lại nếu FCM cấp token mới
      FirebaseMessaging.instance.onTokenRefresh.listen((newToken) {
        _sendTokenToBackend(newToken);
      });

      _initialized = true;
      await syncTokenWithBackend();
    } catch (_) {
      // Không làm ảnh hưởng quá trình khởi động app trong môi trường test / máy không có GMS
    }
  }

  static Future<void> showLocalBanner({
    required String title,
    required String body,
    String? payload,
  }) async {
    if (!_isSupportedPlatform) return;
    try {
      const androidDetails = AndroidNotificationDetails(
        _channelId,
        _channelName,
        channelDescription: _channelDesc,
        importance: Importance.max,
        priority: Priority.high,
        playSound: true,
        enableVibration: true,
        icon: '@mipmap/ic_launcher',
      );
      const details = NotificationDetails(
        android: androidDetails,
        iOS: DarwinNotificationDetails(
          presentAlert: true,
          presentBadge: true,
          presentSound: true,
        ),
      );
      final id = DateTime.now().millisecondsSinceEpoch.remainder(100000);
      await _localPlugin.show(
        id: id,
        title: title,
        body: body,
        notificationDetails: details,
        payload: payload,
      );
    } catch (_) {}
  }

  /// Đồng bộ FCM token của điện thoại với tài khoản đang đăng nhập (gọi sau login & khi mở app).
  static Future<void> syncTokenWithBackend() async {
    if (!_isSupportedPlatform) return;
    try {
      final hasSession = await SessionManager().hasToken();
      if (!hasSession) return;
      if (!_initialized) {
        await init();
        if (!_initialized) return;
      }
      final fcmToken = await FirebaseMessaging.instance.getToken();
      if (fcmToken != null && fcmToken.isNotEmpty) {
        await _sendTokenToBackend(fcmToken);
      }
    } catch (_) {}
  }

  static Future<void> _sendTokenToBackend(String fcmToken) async {
    try {
      final hasSession = await SessionManager().hasToken();
      if (!hasSession) return;
      final res = await HospitalApiService.post('/device-tokens', {
        'fcm_token': fcmToken,
        'platform': Platform.isAndroid ? 'android' : 'ios',
      });
      if (res['success'] == true) {
        _lastSyncedToken = fcmToken;
      }
    } catch (_) {}
  }

  /// Gỡ FCM token khỏi server khi người dùng đăng xuất (chống nhận nhầm thông báo tài khoản cũ).
  static Future<void> unregisterToken() async {
    if (!_isSupportedPlatform) return;
    try {
      final fcmToken =
          _lastSyncedToken ?? await FirebaseMessaging.instance.getToken();
      if (fcmToken != null && fcmToken.isNotEmpty) {
        await HospitalApiService.delete(
          '/device-tokens?fcm_token=${Uri.encodeQueryComponent(fcmToken)}',
        );
      }
      _lastSyncedToken = null;
    } catch (_) {}
  }
}
