import 'dart:async';
import 'package:flutter/material.dart';
import '../services/app_notification_service.dart';
import '../services/hospital_api_service.dart';
import '../services/session_manager.dart';
import '../views/shared/thong_bao_view.dart';

class NotificationBellButton extends StatefulWidget {
  final Color? iconColor;

  const NotificationBellButton({super.key, this.iconColor});

  @override
  State<NotificationBellButton> createState() => _NotificationBellButtonState();
}

class _NotificationBellButtonState extends State<NotificationBellButton> with WidgetsBindingObserver {
  int _unreadCount = 0;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    AppNotificationService.initPlatformNotifications();
    _pollNotifications();
    _startPolling();
  }

  void _startPolling() {
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 15), (_) => _pollNotifications());
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _pollNotifications();
      _startPolling();
    } else if (state == AppLifecycleState.paused || state == AppLifecycleState.inactive) {
      _timer?.cancel();
      _timer = null;
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _timer?.cancel();
    super.dispose();
  }

  Future<void> _pollNotifications() async {
    try {
      final token = await SessionManager.getTokenStatic();
      if (token == null || token.isEmpty) return;
      final res = await HospitalApiService.get('/thong-bao?limit=5');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is List) {
        final list = List<Map<String, dynamic>>.from(
          (res['data'] as List).map((e) => Map<String, dynamic>.from(e as Map)),
        );
        final unread = res['unread_count'] is num
            ? (res['unread_count'] as num).toInt()
            : list.where((n) => n['trang_thai']?.toString() != 'da_doc').length;
        if (unread != _unreadCount) {
          setState(() => _unreadCount = unread);
        }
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
