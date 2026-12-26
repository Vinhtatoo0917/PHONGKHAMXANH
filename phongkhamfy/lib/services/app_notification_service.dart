import 'dart:async';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'web_notifier_stub.dart'
    if (dart.library.js_interop) 'web_notifier_web.dart';

enum TopToastType { info, success, warning, urgent }

class AppNotificationService {
  static int? _lastSeenId;
  static bool _permissionAsked = false;
  static OverlayEntry? _activeOverlay;
  static int _overlaySeq = 0;

  static Future<void> initPlatformNotifications() async {
    if (kIsWeb && !_permissionAsked) {
      _permissionAsked = true;
      await requestWebNotificationPermission();
    }
  }

  static void resetSession() {
    _lastSeenId = null;
    _dismissOverlay();
  }

  static void _dismissOverlay() {
    try {
      _activeOverlay?.remove();
    } catch (_) {}
    _activeOverlay = null;
  }

  /// Hiển thị thông báo trượt mượt từ trên xuống (dùng chung toàn app).
  static void showTopToast(
    BuildContext context, {
    required String title,
    String? message,
    TopToastType type = TopToastType.info,
    Duration duration = const Duration(seconds: 4),
    VoidCallback? onTap,
    String? actionLabel,
    bool showCloseButton = false,
  }) {
    if (!context.mounted) return;
    final overlay = Overlay.maybeOf(context, rootOverlay: true);
    if (overlay == null) return;

    _dismissOverlay();
    final seq = ++_overlaySeq;

    _activeOverlay = OverlayEntry(
      builder: (_) => _TopNotificationBanner(
        key: ValueKey('top_toast_$seq'),
        title: title,
        message: message ?? '',
        type: type,
        duration: duration,
        actionLabel: actionLabel,
        showCloseButton: showCloseButton,
        onAction: onTap == null
            ? null
            : () {
                _dismissOverlay();
                onTap();
              },
        onDismiss: () {
          if (_overlaySeq == seq) _dismissOverlay();
        },
      ),
    );

    overlay.insert(_activeOverlay!);
  }

  static void notifyIfNew(
    BuildContext context,
    List<Map<String, dynamic>> items, {
    VoidCallback? onOpenNotifications,
  }) {
    if (items.isEmpty) return;

    final latest = items.first;
    final latestId = int.tryParse(latest['id']?.toString() ?? '');
    if (latestId == null) return;

    // First fetch on screen load establishes baseline without spamming old alerts.
    if (_lastSeenId == null) {
      _lastSeenId = latestId;
      return;
    }

    if (latestId <= _lastSeenId!) return;
    _lastSeenId = latestId;

    final isUnread = latest['trang_thai']?.toString() != 'da_doc';
    if (!isUnread) return;

    final title = latest['tieu_de']?.toString() ?? 'Thông báo mới';
    final body = latest['noi_dung']?.toString() ?? '';
    final isUrgent = latest['la_khan_cap'] == true || latest['la_khan_cap'] == 1;

    if (kIsWeb) {
      showWebBrowserNotification(title, body);
    } else {
      HapticFeedback.heavyImpact();
      SystemSound.play(SystemSoundType.alert);
    }

    if (!context.mounted) return;
    showTopToast(
      context,
      title: title,
      message: body,
      type: isUrgent ? TopToastType.urgent : TopToastType.info,
      duration: const Duration(seconds: 7),
      actionLabel: onOpenNotifications != null ? 'Xem ngay' : null,
      onTap: onOpenNotifications,
      showCloseButton: true,
    );
  }
}

class _TopNotificationBanner extends StatefulWidget {
  final String title;
  final String message;
  final TopToastType type;
  final Duration duration;
  final String? actionLabel;
  final bool showCloseButton;
  final VoidCallback? onAction;
  final VoidCallback onDismiss;

  const _TopNotificationBanner({
    super.key,
    required this.title,
    required this.message,
    required this.type,
    required this.duration,
    this.actionLabel,
    this.showCloseButton = false,
    this.onAction,
    required this.onDismiss,
  });

  @override
  State<_TopNotificationBanner> createState() => _TopNotificationBannerState();
}

class _TopNotificationBannerState extends State<_TopNotificationBanner>
    with TickerProviderStateMixin {
  late final AnimationController _slideCtrl;
  late final Animation<Offset> _slideAnim;
  late final Animation<double> _fadeAnim;
  late final AnimationController _progressCtrl;
  Timer? _autoDismissTimer;
  bool _closing = false;

  @override
  void initState() {
    super.initState();
    _slideCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 360),
      reverseDuration: const Duration(milliseconds: 240),
    );
    _slideAnim = Tween<Offset>(
      begin: const Offset(0, -1.15),
      end: Offset.zero,
    ).animate(CurvedAnimation(
      parent: _slideCtrl,
      curve: Curves.easeOutCubic,
      reverseCurve: Curves.easeInCubic,
    ));
    _fadeAnim = CurvedAnimation(parent: _slideCtrl, curve: Curves.easeOut);

    _progressCtrl = AnimationController(vsync: this, duration: widget.duration)
      ..forward();

    _slideCtrl.forward();
    _autoDismissTimer = Timer(widget.duration, _close);
  }

  @override
  void dispose() {
    _autoDismissTimer?.cancel();
    _slideCtrl.dispose();
    _progressCtrl.dispose();
    super.dispose();
  }

  Future<void> _close() async {
    if (_closing || !mounted) return;
    _closing = true;
    _autoDismissTimer?.cancel();
    await _slideCtrl.reverse();
    if (mounted) widget.onDismiss();
  }

  (Color, Color, IconData, String) _styleFor(TopToastType type) {
    switch (type) {
      case TopToastType.success:
        return (
          const Color(0xFF0F766E),
          const Color(0xFFCCFBF1),
          Icons.check_circle_rounded,
          'THÀNH CÔNG',
        );
      case TopToastType.warning:
        return (
          const Color(0xFFD97706),
          const Color(0xFFFEF3C7),
          Icons.warning_amber_rounded,
          'LƯU Ý',
        );
      case TopToastType.urgent:
        return (
          const Color(0xFFDC2626),
          const Color(0xFFFEE2E2),
          Icons.notifications_active_rounded,
          'KHẨN CẤP',
        );
      case TopToastType.info:
        return (
          const Color(0xFF0A4D7C),
          const Color(0xFFE6F0F8),
          Icons.notifications_active_rounded,
          'THÔNG BÁO',
        );
    }
  }

  @override
  Widget build(BuildContext context) {
    final (accent, badgeBg, icon, badgeText) = _styleFor(widget.type);
    final topPad = MediaQuery.of(context).padding.top;

    return Positioned(
      top: topPad + 10,
      left: 14,
      right: 14,
      child: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 430),
          child: SlideTransition(
            position: _slideAnim,
            child: FadeTransition(
              opacity: _fadeAnim,
              child: Dismissible(
                key: ValueKey('dismiss_${widget.key}'),
                direction: DismissDirection.up,
                onDismissed: (_) {
                  _autoDismissTimer?.cancel();
                  widget.onDismiss();
                },
                child: Material(
                  color: Colors.transparent,
                  child: Container(
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(
                        color: accent.withValues(alpha: 0.22),
                        width: 1.2,
                      ),
                      boxShadow: [
                        BoxShadow(
                          color: const Color(0xFF072E54).withValues(alpha: 0.16),
                          blurRadius: 26,
                          offset: const Offset(0, 10),
                        ),
                      ],
                    ),
                    clipBehavior: Clip.antiAlias,
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Padding(
                          padding: const EdgeInsets.fromLTRB(14, 13, 12, 11),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Container(
                                width: 42,
                                height: 42,
                                decoration: BoxDecoration(
                                  gradient: LinearGradient(
                                    colors: [
                                      accent,
                                      accent.withValues(alpha: 0.82),
                                    ],
                                    begin: Alignment.topLeft,
                                    end: Alignment.bottomRight,
                                  ),
                                  borderRadius: BorderRadius.circular(13),
                                  boxShadow: [
                                    BoxShadow(
                                      color: accent.withValues(alpha: 0.28),
                                      blurRadius: 10,
                                      offset: const Offset(0, 4),
                                    ),
                                  ],
                                ),
                                child: Icon(icon, color: Colors.white, size: 22),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Row(
                                      children: [
                                        Container(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 8,
                                            vertical: 2,
                                          ),
                                          decoration: BoxDecoration(
                                            color: badgeBg,
                                            borderRadius: BorderRadius.circular(20),
                                          ),
                                          child: Text(
                                            badgeText,
                                            style: TextStyle(
                                              fontSize: 10,
                                              fontWeight: FontWeight.w800,
                                              letterSpacing: 0.5,
                                              color: accent,
                                            ),
                                          ),
                                        ),
                                        const Spacer(),
                                        if (widget.showCloseButton)
                                          GestureDetector(
                                            onTap: _close,
                                            child: const Padding(
                                              padding: EdgeInsets.all(2),
                                              child: Icon(
                                                Icons.close_rounded,
                                                size: 17,
                                                color: Color(0xFF94A3B8),
                                              ),
                                            ),
                                          ),
                                      ],
                                    ),
                                    const SizedBox(height: 5),
                                    Text(
                                      widget.title,
                                      maxLines: 2,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(
                                        fontSize: 14.5,
                                        fontWeight: FontWeight.w800,
                                        color: Color(0xFF102A43),
                                        height: 1.25,
                                      ),
                                    ),
                                    if (widget.message.isNotEmpty) ...[
                                      const SizedBox(height: 3),
                                      Text(
                                        widget.message,
                                        maxLines: 3,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(
                                          fontSize: 12.5,
                                          color: Color(0xFF486581),
                                          height: 1.35,
                                        ),
                                      ),
                                    ],
                                    if (widget.onAction != null &&
                                        widget.actionLabel != null) ...[
                                      const SizedBox(height: 9),
                                      Row(
                                        children: [
                                          SizedBox(
                                            height: 32,
                                            child: FilledButton(
                                              style: FilledButton.styleFrom(
                                                backgroundColor: accent,
                                                padding: const EdgeInsets.symmetric(
                                                  horizontal: 14,
                                                ),
                                                shape: RoundedRectangleBorder(
                                                  borderRadius: BorderRadius.circular(10),
                                                ),
                                              ),
                                              onPressed: widget.onAction,
                                              child: Text(
                                                widget.actionLabel!,
                                                style: const TextStyle(
                                                  fontSize: 12,
                                                  fontWeight: FontWeight.w700,
                                                ),
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 8),
                                          SizedBox(
                                            height: 32,
                                            child: TextButton(
                                              style: TextButton.styleFrom(
                                                foregroundColor: const Color(0xFF627D98),
                                                padding: const EdgeInsets.symmetric(
                                                  horizontal: 10,
                                                ),
                                              ),
                                              onPressed: _close,
                                              child: const Text(
                                                'Đóng',
                                                style: TextStyle(
                                                  fontSize: 12,
                                                  fontWeight: FontWeight.w600,
                                                ),
                                              ),
                                            ),
                                          ),
                                        ],
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                        // Animated auto-dismiss progress bar
                        AnimatedBuilder(
                          animation: _progressCtrl,
                          builder: (_, __) => Align(
                            alignment: Alignment.centerLeft,
                            child: FractionallySizedBox(
                              widthFactor: (1.0 - _progressCtrl.value).clamp(0.0, 1.0),
                              child: Container(
                                height: 3,
                                decoration: BoxDecoration(
                                  color: accent.withValues(alpha: 0.75),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
