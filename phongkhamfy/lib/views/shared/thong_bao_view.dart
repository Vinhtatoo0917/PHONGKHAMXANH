import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/app_notification_service.dart';
import '../../services/hospital_api_service.dart';
import '../patient/hoa_don_cua_toi_view.dart';
import '../patient/ket_qua_cls_view.dart';
import '../patient/lich_kham_cua_toi_view.dart';
import '../patient/nhac_uong_thuoc_view.dart';

class ThongBaoView extends StatefulWidget {
  final bool embedded;
  final bool isStaff;
  final VoidCallback? onUnreadChanged;
  final int refreshTick;

  const ThongBaoView({
    super.key,
    this.embedded = false,
    this.isStaff = false,
    this.onUnreadChanged,
    this.refreshTick = 0,
  });

  @override
  State<ThongBaoView> createState() => _ThongBaoViewState();
}

class _ThongBaoViewState extends State<ThongBaoView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  final TextEditingController _searchCtrl = TextEditingController();
  final DateFormat _timeFmt = DateFormat('HH:mm dd/MM/yyyy');

  bool _loading = true;
  String? _error;
  String _filter = 'all'; // all | unread | lich_kham | can_lam_sang | hoa_don | don_thuoc | other
  String _query = '';
  List<Map<String, dynamic>> _items = [];

  @override
  void initState() {
    super.initState();
    AppNotificationService.initPlatformNotifications();
    _load();
  }

  @override
  void didUpdateWidget(covariant ThongBaoView oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.refreshTick != oldWidget.refreshTick) {
      _load(silent: _items.isNotEmpty);
    }
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  String _formatTime(dynamic raw) {
    final dt = DateTime.tryParse(raw?.toString() ?? '');
    if (dt == null) return raw?.toString() ?? '';
    return _timeFmt.format(dt.toLocal());
  }

  bool _isToday(dynamic raw) {
    final dt = DateTime.tryParse(raw?.toString() ?? '')?.toLocal();
    if (dt == null) return false;
    final now = DateTime.now();
    return dt.year == now.year && dt.month == now.month && dt.day == now.day;
  }

  bool _isUnread(Map<String, dynamic> n) =>
      (n['trang_thai']?.toString() ?? '').toLowerCase() != 'da_doc';

  String _normalizeLoai(Map<String, dynamic> n) {
    final loai = (n['loai']?.toString() ?? '').toLowerCase();
    if (loai == 'thanh_toan_qr') return 'hoa_don';
    if (loai == 'thong_bao_chung' || loai.isEmpty) {
      final text = '${n['tieu_de'] ?? ''} ${n['noi_dung'] ?? ''}'.toLowerCase();
      if (text.contains('payos') || text.contains('hóa đơn') || text.contains('hoa don')) {
        return 'hoa_don';
      }
    }
    return loai;
  }

  ({String label, Widget page})? _quickActionFor(String loai) {
    switch (loai) {
      case 'hoa_don':
        return (label: 'Xem hóa đơn', page: const HoaDonCuaToiView());
      case 'lich_kham':
        return (label: 'Xem lịch khám', page: const LichKhamCuaToiView());
      case 'don_thuoc':
        return (label: 'Nhắc uống thuốc', page: const NhacUongThuocView());
      case 'can_lam_sang':
        return (label: 'Xem kết quả CLS', page: const KetQuaClsView());
      default:
        return null;
    }
  }

  ({String label, IconData icon, Color color, Color bg}) _typeMeta(String? loai) {
    switch ((loai ?? '').toLowerCase()) {
      case 'lich_kham':
        return (
          label: 'Lịch khám',
          icon: Icons.calendar_month_rounded,
          color: const Color(0xFF0A4D7C),
          bg: const Color(0xFFE0F2FE),
        );
      case 'can_lam_sang':
        return (
          label: 'Cận lâm sàng',
          icon: Icons.biotech_rounded,
          color: const Color(0xFF7C3AED),
          bg: const Color(0xFFF3E8FF),
        );
      case 'hoa_don':
        return (
          label: 'Hóa đơn',
          icon: Icons.receipt_long_rounded,
          color: const Color(0xFFEA580C),
          bg: const Color(0xFFFFEDD5),
        );
      case 'don_thuoc':
        return (
          label: 'Đơn thuốc',
          icon: Icons.medication_rounded,
          color: const Color(0xFF0284C7),
          bg: const Color(0xFFE0F2FE),
        );
      case 'cap_cuu':
        return (
          label: 'Khẩn cấp / SOS',
          icon: Icons.emergency_rounded,
          color: const Color(0xFFDC2626),
          bg: const Color(0xFFFEE2E2),
        );
      default:
        return (
          label: 'Bệnh viện',
          icon: Icons.notifications_active_rounded,
          color: const Color(0xFF0F766E),
          bg: const Color(0xFFCCFBF1),
        );
    }
  }

  Future<void> _load({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final res = await HospitalApiService.get('/thong-bao');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is List) {
        setState(() {
          _items = (res['data'] as List)
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được thông báo';
          _loading = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = 'Lỗi kết nối: ${e.toString().replaceFirst('Exception: ', '')}';
        _loading = false;
      });
    }
  }

  Future<void> _markRead(Map<String, dynamic> n) async {
    if (!_isUnread(n)) return;
    setState(() {
      n['trang_thai'] = 'da_doc';
      n['da_doc_luc'] = DateTime.now().toIso8601String();
    });
    try {
      await HospitalApiService.post('/thong-bao/${n['id']}/da-doc', {});
      widget.onUnreadChanged?.call();
    } catch (_) {
      _load(silent: true);
    }
  }

  Future<void> _markAllRead() async {
    try {
      final res = await HospitalApiService.post('/thong-bao/da-doc-tat-ca', {});
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ?? 'Đã đánh dấu tất cả là đã đọc'),
          backgroundColor: const Color(0xFF0F766E),
        ),
      );
      await _load(silent: true);
      widget.onUnreadChanged?.call();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Lỗi: $e'), backgroundColor: const Color(0xFFDC2626)),
      );
    }
  }

  Future<void> _deleteNotif(Map<String, dynamic> n) async {
    try {
      final res = await HospitalApiService.delete('/thong-bao/${n['id']}');
      if (!mounted) return;
      if (res['success'] == true) {
        setState(() => _items.removeWhere((e) => e['id'] == n['id']));
        widget.onUnreadChanged?.call();
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Đã xóa thông báo'),
            backgroundColor: Color(0xFF0F766E),
          ),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(res['message']?.toString() ?? 'Không xóa được thông báo')),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Lỗi xóa thông báo: $e'), backgroundColor: const Color(0xFFDC2626)),
      );
    }
  }

  Future<void> _openDetailSheet(Map<String, dynamic> n) async {
    await _markRead(n);
    if (!mounted) return;
    final normLoai = _normalizeLoai(n);
    final meta = _typeMeta(normLoai);
    final quickAction = _quickActionFor(normLoai);

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Container(
            margin: const EdgeInsets.only(top: 48),
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
            ),
            child: SafeArea(
              top: false,
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(20, 14, 20, 22),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Center(
                      child: Container(
                        width: 40,
                        height: 4,
                        decoration: BoxDecoration(
                          color: Colors.grey.shade300,
                          borderRadius: BorderRadius.circular(4),
                        ),
                      ),
                    ),
                    const SizedBox(height: 14),
                    Row(
                      children: [
                        Container(
                          width: 42,
                          height: 42,
                          decoration: BoxDecoration(color: meta.bg, borderRadius: BorderRadius.circular(12)),
                          child: Icon(meta.icon, color: meta.color, size: 22),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
                                decoration: BoxDecoration(color: meta.bg, borderRadius: BorderRadius.circular(8)),
                                child: Text(
                                  meta.label,
                                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: meta.color),
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                _formatTime(n['created_at']),
                                style: const TextStyle(fontSize: 11.5, color: _muted),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    Text(
                      n['tieu_de']?.toString() ?? 'Thông báo',
                      style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _ink),
                    ),
                    const SizedBox(height: 10),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(color: _bg, borderRadius: BorderRadius.circular(14)),
                      child: Text(
                        n['noi_dung']?.toString() ?? '',
                        style: const TextStyle(fontSize: 13.5, height: 1.5, color: _ink),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        OutlinedButton.icon(
                          onPressed: () {
                            Navigator.pop(ctx);
                            _deleteNotif(n);
                          },
                          icon: const Icon(Icons.delete_outline_rounded, size: 17),
                          label: const Text('Xóa'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFFDC2626),
                            side: const BorderSide(color: Color(0xFFFECACA)),
                            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                        const SizedBox(width: 10),
                        if (quickAction != null) ...[
                          Expanded(
                            child: FilledButton.icon(
                              onPressed: () {
                                Navigator.pop(ctx);
                                Navigator.of(context).push(
                                  MaterialPageRoute(builder: (_) => quickAction.page),
                                );
                              },
                              icon: const Icon(Icons.open_in_new_rounded, size: 16),
                              label: Text(quickAction.label, style: const TextStyle(fontWeight: FontWeight.w800)),
                              style: FilledButton.styleFrom(
                                backgroundColor: _brandTeal,
                                padding: const EdgeInsets.symmetric(vertical: 12),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                              ),
                            ),
                          ),
                          const SizedBox(width: 8),
                        ],
                        Expanded(
                          child: FilledButton(
                            onPressed: () => Navigator.pop(ctx),
                            style: FilledButton.styleFrom(
                              backgroundColor: _brandBlue,
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Đóng', style: TextStyle(fontWeight: FontWeight.w800)),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _openSettings() async {
    try {
      final res = await HospitalApiService.get('/thong-bao/cai-dat');
      if (!mounted) return;
      final settings = res['success'] == true && res['data'] is List
          ? (res['data'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList()
          : <Map<String, dynamic>>[];

      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        backgroundColor: Colors.transparent,
        builder: (ctx) => StatefulBuilder(
          builder: (ctx, setSheet) => Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Container(
                margin: const EdgeInsets.only(top: 48),
                decoration: const BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                ),
                child: SafeArea(
                  top: false,
                  child: SingleChildScrollView(
                    padding: const EdgeInsets.fromLTRB(20, 14, 20, 22),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Center(
                          child: Container(
                            width: 40,
                            height: 4,
                            decoration: BoxDecoration(
                              color: Colors.grey.shade300,
                              borderRadius: BorderRadius.circular(4),
                            ),
                          ),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          'Cài đặt nhận thông báo',
                          style: TextStyle(fontSize: 17.5, fontWeight: FontWeight.w800, color: _ink),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Tùy chọn loại thông báo muốn nhận. Cảnh báo khẩn cấp luôn được bật để đảm bảo an toàn.',
                          style: TextStyle(fontSize: 12, color: _muted),
                        ),
                        const SizedBox(height: 12),
                        ...settings.map((s) {
                          final mandatory = s['bat_buoc'] == true;
                          final enabled = s['bat'] == true || s['bat'] == 1;
                          final meta = _typeMeta(s['loai']?.toString());
                          return Padding(
                            padding: const EdgeInsets.only(bottom: 8),
                            child: Material(
                              color: _bg,
                              borderRadius: BorderRadius.circular(14),
                              clipBehavior: Clip.antiAlias,
                              child: SwitchListTile(
                                secondary: Container(
                                  width: 34,
                                  height: 34,
                                  decoration: BoxDecoration(color: meta.bg, borderRadius: BorderRadius.circular(10)),
                                  child: Icon(meta.icon, color: meta.color, size: 18),
                                ),
                                title: Text(
                                  s['ten']?.toString() ?? s['loai']?.toString() ?? '',
                                  style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: _ink),
                                ),
                                subtitle: mandatory
                                    ? const Text('Bắt buộc (không thể tắt)', style: TextStyle(fontSize: 11.5, color: Color(0xFFDC2626)))
                                    : null,
                                activeThumbColor: _brandBlue,
                                value: enabled,
                                onChanged: mandatory
                                    ? null
                                    : (val) async {
                                        final prev = s['bat'];
                                        setSheet(() => s['bat'] = val);
                                        try {
                                          final res = await HospitalApiService.post('/thong-bao/cai-dat', {
                                            'loai': s['loai'],
                                            'bat': val,
                                          });
                                          if (res['success'] != true) {
                                            if (ctx.mounted) setSheet(() => s['bat'] = prev);
                                          }
                                        } catch (_) {
                                          if (ctx.mounted) setSheet(() => s['bat'] = prev);
                                        }
                                      },
                              ),
                            ),
                          );
                        }),
                        const SizedBox(height: 8),
                        SizedBox(
                          width: double.infinity,
                          child: FilledButton(
                            onPressed: () => Navigator.pop(ctx),
                            style: FilledButton.styleFrom(
                              backgroundColor: _brandBlue,
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            child: const Text('Hoàn tất', style: TextStyle(fontWeight: FontWeight.w800)),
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
      );
    } catch (_) {}
  }

  List<Map<String, dynamic>> get _filteredItems {
    final q = _query.trim().toLowerCase();
    return _items.where((n) {
      final loai = _normalizeLoai(n);
      if (_filter == 'unread' && !_isUnread(n)) return false;
      if (_filter == 'lich_kham' && loai != 'lich_kham') return false;
      if (_filter == 'can_lam_sang' && loai != 'can_lam_sang') return false;
      if (_filter == 'hoa_don' && loai != 'hoa_don') return false;
      if (_filter == 'don_thuoc' && loai != 'don_thuoc') return false;
      if (_filter == 'other' &&
          ['lich_kham', 'can_lam_sang', 'hoa_don', 'don_thuoc'].contains(loai)) {
        return false;
      }
      if (q.isEmpty) return true;
      final title = (n['tieu_de']?.toString() ?? '').toLowerCase();
      final body = (n['noi_dung']?.toString() ?? '').toLowerCase();
      return title.contains(q) || body.contains(q);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final unreadCount = _items.where(_isUnread).length;
    final todayCount = _items.where((n) => _isToday(n['created_at'])).length;
    final filtered = _filteredItems;

    final content = Center(
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 440),
        child: Column(
          children: [
            // Curved ocean-teal header
            Container(
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  colors: [_brandDark, _brandBlue, _brandTeal],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.vertical(bottom: Radius.circular(26)),
              ),
              child: SafeArea(
                bottom: false,
                child: Padding(
                  padding: EdgeInsets.fromLTRB(widget.embedded ? 16 : 8, 8, 8, 16),
                  child: Column(
                    children: [
                      Row(
                        children: [
                          if (!widget.embedded)
                            IconButton(
                              onPressed: () => Navigator.pop(context),
                              icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                            ),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Text(
                                  'Thông báo',
                                  style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                                ),
                                Text(
                                  widget.isStaff
                                      ? 'Thông báo Ban quản trị, lịch trực & duyệt công'
                                      : 'Cập nhật lịch khám, kết quả CLS, hóa đơn & đơn thuốc',
                                  style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                                ),
                              ],
                            ),
                          ),
                          if (unreadCount > 0)
                            TextButton(
                              onPressed: _markAllRead,
                              style: TextButton.styleFrom(
                                foregroundColor: Colors.white,
                                padding: const EdgeInsets.symmetric(horizontal: 8),
                                minimumSize: Size.zero,
                              ),
                              child: const Text('Đọc hết', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800)),
                            ),
                          IconButton(
                            onPressed: _openSettings,
                            tooltip: 'Cài đặt thông báo',
                            icon: const Icon(Icons.tune_rounded, color: Colors.white, size: 21),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Expanded(child: _headerStat('Tổng số', '${_items.length}', Icons.notifications_outlined)),
                          const SizedBox(width: 8),
                          Expanded(child: _headerStat('Chưa đọc', '$unreadCount', Icons.mark_email_unread_outlined)),
                          const SizedBox(width: 8),
                          Expanded(child: _headerStat('Hôm nay', '$todayCount', Icons.today_outlined)),
                        ],
                      ),
                      const SizedBox(height: 12),
                      Container(
                        height: 42,
                        decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14)),
                        child: TextField(
                          controller: _searchCtrl,
                          onChanged: (v) => setState(() => _query = v),
                          style: const TextStyle(fontSize: 13.5, color: _ink),
                          decoration: InputDecoration(
                            hintText: 'Tìm tiêu đề, nội dung thông báo...',
                            hintStyle: const TextStyle(fontSize: 13, color: _muted),
                            prefixIcon: const Icon(Icons.search_rounded, size: 20, color: _muted),
                            suffixIcon: _query.isNotEmpty
                                ? IconButton(
                                    onPressed: () {
                                      _searchCtrl.clear();
                                      setState(() => _query = '');
                                    },
                                    icon: const Icon(Icons.close_rounded, size: 18, color: _muted),
                                  )
                                : null,
                            border: InputBorder.none,
                            contentPadding: const EdgeInsets.symmetric(vertical: 11),
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
            // Filter pills
            SizedBox(
              height: 52,
              child: ListView(
                scrollDirection: Axis.horizontal,
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                children: widget.isStaff
                    ? [
                        _filterPill('Tất cả (${_items.length})', 'all'),
                        const SizedBox(width: 8),
                        _filterPill('Chưa đọc ($unreadCount)', 'unread'),
                        const SizedBox(width: 8),
                        _filterPill('Ban quản trị / Hệ thống', 'other'),
                      ]
                    : [
                        _filterPill('Tất cả (${_items.length})', 'all'),
                        const SizedBox(width: 8),
                        _filterPill('Chưa đọc ($unreadCount)', 'unread'),
                        const SizedBox(width: 8),
                        _filterPill('Lịch khám', 'lich_kham'),
                        const SizedBox(width: 8),
                        _filterPill('CLS', 'can_lam_sang'),
                        const SizedBox(width: 8),
                        _filterPill('Hóa đơn', 'hoa_don'),
                        const SizedBox(width: 8),
                        _filterPill('Đơn thuốc', 'don_thuoc'),
                        const SizedBox(width: 8),
                        _filterPill('Chung / SOS', 'other'),
                      ],
              ),
            ),
            Expanded(
              child: _loading
                  ? const Center(child: CircularProgressIndicator(color: _brandBlue))
                  : _error != null
                      ? Center(
                          child: Padding(
                            padding: const EdgeInsets.all(24),
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(_error!, textAlign: TextAlign.center),
                                const SizedBox(height: 12),
                                FilledButton(
                                  onPressed: _load,
                                  style: FilledButton.styleFrom(backgroundColor: _brandBlue),
                                  child: const Text('Thử lại'),
                                ),
                              ],
                            ),
                          ),
                        )
                      : RefreshIndicator(
                          onRefresh: _load,
                          color: _brandBlue,
                          child: filtered.isEmpty
                              ? ListView(
                                  padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 64),
                                  children: [
                                    Icon(Icons.notifications_none_rounded, size: 52, color: Colors.grey.shade400),
                                    const SizedBox(height: 12),
                                    const Text(
                                      'Không có thông báo nào trong mục này.',
                                      textAlign: TextAlign.center,
                                      style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700, color: _ink),
                                    ),
                                  ],
                                )
                              : ListView.builder(
                                  padding: const EdgeInsets.fromLTRB(14, 4, 14, 24),
                                  itemCount: filtered.length,
                                  itemBuilder: (_, idx) => _buildCard(filtered[idx]),
                                ),
                        ),
            ),
          ],
        ),
      ),
    );

    if (widget.embedded) {
      return ColoredBox(color: _bg, child: content);
    }
    return Scaffold(backgroundColor: _bg, body: content);
  }

  Widget _headerStat(String label, String value, IconData icon) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 9),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
      ),
      child: Row(
        children: [
          Icon(icon, color: Colors.white70, size: 17),
          const SizedBox(width: 7),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(value, style: const TextStyle(color: Colors.white, fontSize: 14.5, fontWeight: FontWeight.w900)),
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(color: Colors.white70, fontSize: 10.5),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _filterPill(String label, String value) {
    final sel = _filter == value;
    return GestureDetector(
      onTap: () => setState(() => _filter = value),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 6),
        decoration: BoxDecoration(
          color: sel ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: sel ? _brandBlue : const Color(0xFFD9E2EC)),
        ),
        child: Text(
          label,
          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: sel ? Colors.white : _ink),
        ),
      ),
    );
  }

  Widget _buildCard(Map<String, dynamic> n) {
    final unread = _isUnread(n);
    final meta = _typeMeta(_normalizeLoai(n));

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: unread ? const Color(0xFFF0F9FF) : Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: unread ? meta.color.withValues(alpha: 0.35) : const Color(0xFFE2E8F0),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: InkWell(
        onTap: () => _openDetailSheet(n),
        borderRadius: BorderRadius.circular(16),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(color: meta.bg, borderRadius: BorderRadius.circular(12)),
                child: Icon(meta.icon, color: meta.color, size: 20),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                          decoration: BoxDecoration(color: meta.bg, borderRadius: BorderRadius.circular(7)),
                          child: Text(
                            meta.label,
                            style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: meta.color),
                          ),
                        ),
                        const SizedBox(width: 6),
                        Expanded(
                          child: Text(
                            _formatTime(n['created_at']),
                            textAlign: TextAlign.right,
                            style: const TextStyle(fontSize: 11, color: _muted),
                          ),
                        ),
                        if (unread) ...[
                          const SizedBox(width: 6),
                          Container(
                            width: 8,
                            height: 8,
                            decoration: BoxDecoration(color: meta.color, shape: BoxShape.circle),
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      n['tieu_de']?.toString() ?? 'Thông báo',
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: unread ? FontWeight.w800 : FontWeight.w700,
                        color: _ink,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      n['noi_dung']?.toString() ?? '',
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 12.5, height: 1.4, color: Color(0xFF334E68)),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
