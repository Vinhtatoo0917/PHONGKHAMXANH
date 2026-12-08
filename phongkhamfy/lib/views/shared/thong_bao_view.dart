import 'package:flutter/material.dart';
import '../../services/app_notification_service.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';

class ThongBaoView extends StatefulWidget {
  const ThongBaoView({super.key});

  @override
  State<ThongBaoView> createState() => _ThongBaoViewState();
}

class _ThongBaoViewState extends State<ThongBaoView> {
  bool _loading = true;
  List<Map<String, dynamic>> _items = [];

  @override
  void initState() {
    super.initState();
    AppNotificationService.initPlatformNotifications();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await HospitalApiService.get('/thong-bao');
      if (!mounted) return;
      setState(() {
        _items = res['success'] == true && res['data'] is List
            ? List<Map<String, dynamic>>.from(
                (res['data'] as List).map((e) => Map<String, dynamic>.from(e as Map)),
              )
            : [];
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _markRead(Map<String, dynamic> n) async {
    if (n['trang_thai']?.toString() == 'da_doc') return;
    await HospitalApiService.post('/thong-bao/${n['id']}/da-doc', {});
    await _load();
  }

  Future<void> _markAllRead() async {
    final res = await HospitalApiService.post('/thong-bao/da-doc-tat-ca', {});
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(res['message']?.toString() ?? 'Đã đánh dấu tất cả là đã đọc')),
    );
    _load();
  }

  Future<void> _openSettings() async {
    final res = await HospitalApiService.get('/thong-bao/cai-dat');
    if (!mounted) return;
    final settings = res['success'] == true && res['data'] is List
        ? List<Map<String, dynamic>>.from(
            (res['data'] as List).map((e) => Map<String, dynamic>.from(e as Map)),
          )
        : <Map<String, dynamic>>[];

    await showModalBottomSheet<void>(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheet) => SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 16, 20, 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Cài đặt nhận thông báo',
                  style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 10),
                ...settings.map((s) {
                  final mandatory = s['bat_buoc'] == true;
                  final enabled = s['bat'] == true || s['bat'] == 1;
                  return SwitchListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text(s['ten']?.toString() ?? s['loai']?.toString() ?? ''),
                    subtitle: mandatory
                        ? const Text('Bắt buộc (không thể tắt)', style: TextStyle(fontSize: 12))
                        : null,
                    value: enabled,
                    onChanged: mandatory
                        ? null
                        : (val) async {
                            setSheet(() => s['bat'] = val);
                            await HospitalApiService.post('/thong-bao/cai-dat', {
                              'loai': s['loai'],
                              'bat': val,
                            });
                          },
                  );
                }),
              ],
            ),
          ),
        ),
      ),
    );
  }

  IconData _iconForType(String? loai) {
    switch (loai) {
      case 'lich_kham':
        return Icons.calendar_month_rounded;
      case 'can_lam_sang':
        return Icons.biotech_rounded;
      case 'hoa_don':
        return Icons.receipt_long_rounded;
      case 'don_thuoc':
        return Icons.medication_rounded;
      case 'cap_cuu':
        return Icons.emergency_rounded;
      default:
        return Icons.notifications_rounded;
    }
  }

  Color _colorForType(String? loai) {
    switch (loai) {
      case 'lich_kham':
        return const Color(0xFF0F4C81);
      case 'can_lam_sang':
        return const Color(0xFF7C3AED);
      case 'hoa_don':
        return const Color(0xFFEA580C);
      case 'don_thuoc':
        return const Color(0xFF0EA5E9);
      case 'cap_cuu':
        return const Color(0xFFDC2626);
      default:
        return const Color(0xFF0D9488);
    }
  }

  @override
  Widget build(BuildContext context) {
    final unreadCount = _items.where((n) => n['trang_thai']?.toString() != 'da_doc').length;

    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('Thông báo', style: TextStyle(fontWeight: FontWeight.w700)),
        backgroundColor: AppColors.surface,
        foregroundColor: AppColors.label,
        elevation: 0,
        actions: [
          if (unreadCount > 0)
            TextButton(
              onPressed: _markAllRead,
              child: const Text('Đọc tất cả'),
            ),
          IconButton(
            onPressed: _openSettings,
            icon: const Icon(Icons.tune_rounded),
            tooltip: 'Cài đặt thông báo',
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _items.isEmpty
              ? Center(
                  child: Text('Chưa có thông báo nào.', style: AppText.caption),
                )
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: _items.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                    itemBuilder: (_, idx) {
                      final n = _items[idx];
                      final unread = n['trang_thai']?.toString() != 'da_doc';
                      final loai = n['loai']?.toString();
                      final color = _colorForType(loai);
                      return InkWell(
                        onTap: () => _markRead(n),
                        borderRadius: BorderRadius.circular(16),
                        child: Container(
                          decoration: BoxDecoration(
                            color: unread ? color.withValues(alpha: 0.06) : Colors.white,
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(
                              color: unread
                                  ? color.withValues(alpha: 0.3)
                                  : Colors.grey.shade200,
                            ),
                          ),
                          padding: const EdgeInsets.all(14),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              CircleAvatar(
                                backgroundColor: color.withValues(alpha: 0.14),
                                child: Icon(_iconForType(loai), color: color, size: 20),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Expanded(
                                          child: Text(
                                            n['tieu_de']?.toString() ?? 'Thông báo',
                                            style: TextStyle(
                                              fontWeight: unread ? FontWeight.w800 : FontWeight.w600,
                                              fontSize: 14.5,
                                              color: AppColors.label,
                                            ),
                                          ),
                                        ),
                                        if (unread)
                                          Container(
                                            width: 8,
                                            height: 8,
                                            decoration: BoxDecoration(
                                              color: color,
                                              shape: BoxShape.circle,
                                            ),
                                          ),
                                      ],
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      n['noi_dung']?.toString() ?? '',
                                      style: const TextStyle(fontSize: 13, color: AppColors.label2),
                                    ),
                                    if (n['created_at'] != null) ...[
                                      const SizedBox(height: 6),
                                      Text(
                                        n['created_at'].toString(),
                                        style: AppText.caption,
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),
    );
  }
}
