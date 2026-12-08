import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'web_notifier_stub.dart'
    if (dart.library.js_interop) 'web_notifier_web.dart';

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

    // 1. Web Browser Native Notification (Chrome / Edge / Safari)
    if (kIsWeb) {
      showWebBrowserNotification(title, body);
    } else {
      // 2. Android / iOS Tactile & System Sound Alert
      HapticFeedback.heavyImpact();
      SystemSound.play(SystemSoundType.alert);
    }

    // 3. Banner nổi TO & dễ nhận biết phía trên màn hình (Android, iOS, Web)
    if (!context.mounted) return;
    final overlay = Overlay.maybeOf(context, rootOverlay: true);
    if (overlay == null) return;

    _dismissOverlay();
    final seq = ++_overlaySeq;
    final accent = isUrgent ? const Color(0xFFDC2626) : const Color(0xFF0F4C81);

    _activeOverlay = OverlayEntry(
      builder: (ctx) => Positioned(
        top: MediaQuery.of(ctx).padding.top + 12,
        left: 14,
        right: 14,
        child: Material(
          color: Colors.transparent,
          child: Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: accent, width: 2.2),
              boxShadow: const [
                BoxShadow(
                  color: Color(0x38000000),
                  blurRadius: 18,
                  offset: Offset(0, 6),
                ),
              ],
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 46,
                  height: 46,
                  decoration: BoxDecoration(
                    color: accent,
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: const Icon(
                    Icons.notifications_active_rounded,
                    color: Colors.white,
                    size: 26,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isUrgent ? 'CẢNH BÁO KHẨN CẤP' : 'THÔNG BÁO MỚI',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                          letterSpacing: 0.6,
                          color: accent,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        title,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFF0F172A),
                        ),
                      ),
                      if (body.isNotEmpty) ...[
                        const SizedBox(height: 4),
                        Text(
                          body,
                          maxLines: 3,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 13.5,
                            color: Color(0xFF334155),
                          ),
                        ),
                      ],
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          if (onOpenNotifications != null) ...[
                            FilledButton(
                              style: FilledButton.styleFrom(
                                backgroundColor: accent,
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 14,
                                  vertical: 8,
                                ),
                              ),
                              onPressed: () {
                                _dismissOverlay();
                                onOpenNotifications();
                              },
                              child: const Text('Xem thông báo'),
                            ),
                            const SizedBox(width: 8),
                          ],
                          OutlinedButton(
                            onPressed: _dismissOverlay,
                            child: const Text('Đóng'),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    overlay.insert(_activeOverlay!);
    Future.delayed(const Duration(seconds: 8), () {
      if (_overlaySeq == seq) _dismissOverlay();
    });
  }
}
