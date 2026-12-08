import 'dart:async';
import 'package:flutter/material.dart';
import '../services/app_notification_service.dart';
import '../services/hospital_api_service.dart';
import '../views/shared/thong_bao_view.dart';

class NotificationBellButton extends StatefulWidget {
  final Color? iconColor;

  const NotificationBellButton({super.key, this.iconColor});

  @override
  State<NotificationBellButton> createState() => _NotificationBellButtonState();
}

class _NotificationBellButtonState extends State<NotificationBellButton> {
  int _unreadCount = 0;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    AppNotificationService.initPlatformNotifications();
    _pollNotifications();
    _timer = Timer.periodic(const Duration(seconds: 5), (_) => _pollNotifications());
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  Future<void> _pollNotifications() async {
    try {
      final res = await HospitalApiService.get('/thong-bao');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is List) {
        final list = List<Map<String, dynamic>>.from(
          (res['data'] as List).map((e) => Map<String, dynamic>.from(e as Map)),
        );
        final unread = list.where((n) => n['trang_thai']?.toString() != 'da_doc').length;
        setState(() => _unreadCount = unread);
        AppNotificationService.notifyIfNew(
          context,
          list,
          onOpenNotifications: _openNotificationCenter,
        );
      }
    } catch (_) {}
  }

  Future<void> _openNotificationCenter() async {
    await Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => const ThongBaoView()),
    );
    _pollNotifications();
  }

  @override
  Widget build(BuildContext context) {
    return IconButton(
      onPressed: _openNotificationCenter,
      tooltip: 'Thông báo',
      icon: Badge(
        isLabelVisible: _unreadCount > 0,
        label: Text('$_unreadCount'),
        child: Icon(
          _unreadCount > 0 ? Icons.notifications_active_rounded : Icons.notifications_outlined,
          color: widget.iconColor,
        ),
      ),
    );
  }
}
