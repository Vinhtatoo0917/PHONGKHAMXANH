import 'dart:io' show Platform;
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import 'package:timezone/data/latest_all.dart' as tzdata;
import 'package:timezone/timezone.dart' as tz;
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
  static bool _tzReady = false;
  static String? _lastSyncedToken;

  static const Map<String, int> _medSessionIds = {
    'sang': 2001,
    'trua': 2002,
    'chieu': 2003,
    'toi': 2004,
  };
  static const Map<String, String> _medSessionLabels = {
    'sang': 'Sáng',
    'trua': 'Trưa',
    'chieu': 'Chiều',
    'toi': 'Tối',
  };

  static void _ensureTimeZone() {
    if (_tzReady) return;
    try {
      tzdata.initializeTimeZones();
      tz.setLocalLocation(tz.getLocation('Asia/Ho_Chi_Minh'));
      _tzReady = true;
    } catch (_) {}
  }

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
      await androidPlugin?.requestExactAlarmsPermission();
      _ensureTimeZone();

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

  /// Lên lịch thông báo nhắc uống thuốc hàng ngày ĐÚNG GIỜ (Android Exact Alarm, hoạt động cả khi tắt app).
  static Future<int> scheduleMedicationReminders({
    required Map<String, String> sessionHours,
    required Map<String, List<String>> sessionMeds,
  }) async {
    if (!_isSupportedPlatform) return 0;
    try {
      if (!_initialized) {
        await init();
      }
      _ensureTimeZone();
      if (!_tzReady) return 0;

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

      final now = tz.TZDateTime.now(tz.local);
      int scheduledCount = 0;

      for (final entry in _medSessionIds.entries) {
        final code = entry.key;
        final notifId = entry.value;
        await _localPlugin.cancel(id: notifId);

        final meds = sessionMeds[code] ?? const <String>[];
        if (meds.isEmpty) continue;

        final rawHour = (sessionHours[code] ?? '').trim();
        final parts = rawHour.split(':');
        if (parts.length < 2) continue;
        final h = int.tryParse(parts[0]);
        final m = int.tryParse(parts[1]);
        if (h == null || m == null) continue;

        var target = tz.TZDateTime(tz.local, now.year, now.month, now.day, h, m);
        if (!target.isAfter(now)) {
          target = target.add(const Duration(days: 1));
        }

        final label = _medSessionLabels[code] ?? code;
        final preview = meds.take(3).join(', ') +
            (meds.length > 3 ? ' (+${meds.length - 3} thuốc)' : '');
        final title = '💊 Đến giờ uống thuốc buổi $label ($rawHour)';
        final body = '$preview — Mở MediCore để xác nhận đã uống thuốc.';

        try {
          await _localPlugin.zonedSchedule(
            id: notifId,
            title: title,
            body: body,
            scheduledDate: target,
            notificationDetails: details,
            androidScheduleMode: AndroidScheduleMode.exactAllowWhileIdle,
            matchDateTimeComponents: DateTimeComponents.time,
            payload: 'nhac_uong_thuoc:$code',
          );
        } catch (_) {
          await _localPlugin.zonedSchedule(
            id: notifId,
            title: title,
            body: body,
            scheduledDate: target,
            notificationDetails: details,
            androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
            matchDateTimeComponents: DateTimeComponents.time,
            payload: 'nhac_uong_thuoc:$code',
          );
        }
        scheduledCount++;
      }

      return scheduledCount;
    } catch (_) {
      return 0;
    }
  }

  /// Đặt 1 thông báo nhắc uống thuốc thử sau [seconds] giây để kiểm chứng chuông & đúng giờ ngay trên máy.
  static Future<bool> scheduleTestMedicationReminderInSeconds(int seconds) async {
    if (!_isSupportedPlatform) return false;
    try {
      if (!_initialized) {
        await init();
      }
      _ensureTimeZone();
      if (!_tzReady) return false;

      const details = NotificationDetails(
        android: AndroidNotificationDetails(
          _channelId,
          _channelName,
          channelDescription: _channelDesc,
          importance: Importance.max,
          priority: Priority.high,
          playSound: true,
          enableVibration: true,
          icon: '@mipmap/ic_launcher',
        ),
        iOS: DarwinNotificationDetails(
          presentAlert: true,
          presentBadge: true,
          presentSound: true,
        ),
      );
      final target =
          tz.TZDateTime.now(tz.local).add(Duration(seconds: seconds));
      try {
        await _localPlugin.zonedSchedule(
          id: 2099,
          title: '💊 Nhắc uống thuốc MediCore (Đúng giờ)',
          body: 'Thông báo nhắc uống thuốc hẹn giờ hoạt động chính xác! Hãy uống thuốc đúng cữ nhé.',
          scheduledDate: target,
          notificationDetails: details,
          androidScheduleMode: AndroidScheduleMode.exactAllowWhileIdle,
          payload: 'nhac_uong_thuoc:test',
        );
      } catch (_) {
        await _localPlugin.zonedSchedule(
          id: 2099,
          title: '💊 Nhắc uống thuốc MediCore (Đúng giờ)',
          body: 'Thông báo nhắc uống thuốc hẹn giờ hoạt động chính xác! Hãy uống thuốc đúng cữ nhé.',
          scheduledDate: target,
          notificationDetails: details,
          androidScheduleMode: AndroidScheduleMode.inexactAllowWhileIdle,
          payload: 'nhac_uong_thuoc:test',
        );
      }
      return true;
    } catch (_) {
      return false;
    }
  }

  /// Hủy toàn bộ lịch báo thức nhắc uống thuốc (gọi khi đăng xuất).
  static Future<void> cancelAllMedicationReminders() async {
    if (!_isSupportedPlatform) return;
    try {
      for (final id in _medSessionIds.values) {
        await _localPlugin.cancel(id: id);
      }
      await _localPlugin.cancel(id: 2099);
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
