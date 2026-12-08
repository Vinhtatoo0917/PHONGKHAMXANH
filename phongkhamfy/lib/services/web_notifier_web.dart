import 'dart:js_interop';
import 'package:web/web.dart' as web;

Future<void> requestWebNotificationPermission() async {
  try {
    if (web.Notification.permission == 'default') {
      await web.Notification.requestPermission().toDart;
    }
  } catch (_) {}
}

void showWebBrowserNotification(String title, String body) {
  try {
    if (web.Notification.permission == 'granted') {
      web.Notification(title, web.NotificationOptions(body: body));
    }
  } catch (_) {}
}
