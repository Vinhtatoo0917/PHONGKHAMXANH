import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';
import '../../controllers/lich_kham_controller.dart';
import '../../services/hospital_api_service.dart';
import '../../services/hospital_print_service.dart';
import 'danh_gia_kham_view.dart';
import 'dat_lich_kham_view.dart';
import 'ket_qua_kham_chi_tiet_view.dart';
import 'live_queue_view.dart';
import 'vnpay_payment_view.dart';

class LichKhamCuaToiView extends StatefulWidget {
  const LichKhamCuaToiView({super.key});

  @override
  State<LichKhamCuaToiView> createState() => _LichKhamCuaToiViewState();
}

class _LichKhamCuaToiViewState extends State<LichKhamCuaToiView> {
  static const _navyDark = Color(0xFF072E54);
  static const _navyMid = Color(0xFF0B557A);
  static const _tealBright = Color(0xFF0E7C94);
  static const _brandBlue = Color(0xFF0F4C81);
  static const _surfaceBg = Color(0xFFF3F6FA);
  static const _inkPrimary = Color(0xFF0F172A);
  static const _inkMuted = Color(0xFF64748B);
  static const _emerald = Color(0xFF059669);

  static const _quickCancelReasons = <String>[
    'Bận công việc đột xuất',
    'Muốn đổi sang ngày khác',
    'Triệu chứng đã thuyên giảm',
    'Đặt nhầm chuyên khoa / bác sĩ',
  ];

  final LichKhamController _controller = Get.put(LichKhamController());
  final DateFormat _dateFormat = DateFormat('dd/MM/yyyy');
  final DateFormat _apiFmt = DateFormat('yyyy-MM-dd');
  final NumberFormat _moneyFormat = NumberFormat.currency(locale: 'vi_VN', symbol: 'đ');
  final TextEditingController _searchCtrl = TextEditingController();

  String _filter = 'all'; // all | upcoming | completed | cancelled
  int? _patientFilterId;
  String _searchQuery = '';
  int? _payingDepositId;

  @override
  void initState() {
    super.initState();
    _controller.getMyAppointments();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  int? _toInt(dynamic v) => v is int ? v : int.tryParse(v?.toString() ?? '');
  double _toDouble(dynamic v) => v is num ? v.toDouble() : (double.tryParse(v?.toString() ?? '0') ?? 0);

  String _formatDate(String? raw) {
    if (raw == null || raw.isEmpty) return '--/--/----';
    final dt = DateTime.tryParse(raw.length >= 10 ? raw.substring(0, 10) : raw);
    return dt != null ? _dateFormat.format(dt) : raw;
  }

  String _cleanTime(dynamic raw) {
    final s = raw?.toString() ?? '';
    return s.length >= 5 ? s.substring(0, 5) : s;
  }

  String _displayTimeRange(Map<String, dynamic> item) {
    final slot = item['KhungGioSlot'];
    if (slot is Map) {
      final a = _cleanTime(slot['gio_bat_dau']);
      final b = _cleanTime(slot['gio_ket_thuc']);
      if (a.isNotEmpty) return b.isNotEmpty ? '$a - $b' : a;
    }
    final a = _cleanTime(item['GioBatDau']);
    final b = _cleanTime(item['GioKetThuc']);
    if (a.isEmpty && b.isEmpty) return item['TenCa']?.toString() ?? 'Chưa có giờ';
    if (b.isEmpty) return a;
    return '$a - $b';
  }

  String _initials(String name) {
    final parts = name.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'BS';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
  }

  Color _statusColor(String? status) {
    switch (status) {
      case 'confirmed':
      case 'checked_in':
        return const Color(0xFF0D9488);
      case 'examining':
        return const Color(0xFF2563EB);
      case 'cho_ket_qua_xn':
        return const Color(0xFF7C3AED);
      case 'completed':
        return const Color(0xFF059669);
      case 'cancelled':
      case 'rejected':
        return const Color(0xFFDC2626);
      default:
        return const Color(0xFFD97706);
    }
  }

  String _statusLabel(String? status) {
    switch (status) {
      case 'pending':
        return 'Chờ xác nhận';
      case 'confirmed':
        return 'Đã xác nhận';
      case 'checked_in':
        return 'Đã tiếp nhận';
      case 'examining':
        return 'Đang khám';
      case 'cho_ket_qua_xn':
        return 'Chờ kết quả CLS';
      case 'completed':
        return 'Hoàn tất';
      case 'cancelled':
        return 'Đã hủy';
      case 'rejected':
        return 'Từ chối';
      case 'vang_mat':
      case 'no-show':
        return 'Vắng mặt';
      default:
        return status ?? 'Đang xử lý';
    }
  }

  String _priorityLabel(String? key) {
    switch (key) {
      case 'nguoi_cao_tuoi':
        return 'Người cao tuổi';
      case 'phu_nu_mang_thai':
        return 'Phụ nữ mang thai';
      case 'tre_em_duoi_6':
        return 'Trẻ em < 6 tuổi';
      case 'nguoi_khuyet_tat':
        return 'Người khuyết tật';
      case 'co_cong':
        return 'Người có công';
      default:
        return (key != null && key.isNotEmpty) ? key : 'Ưu tiên';
    }
  }

  String _depositStatusLabel(Map<String, dynamic> item) {
    final st = item['trang_thai_coc']?.toString();
    final amt = _toDouble(item['tien_coc']);
    switch (st) {
      case 'da_coc':
      case 'da_thu':
        return amt > 0 ? 'Đã cọc ${_moneyFormat.format(amt)}' : 'Đã đặt cọc';
      case 'cho_coc':
        return amt > 0 ? 'Chờ cọc ${_moneyFormat.format(amt)}' : 'Chờ thanh toán cọc';
      case 'hoan_coc':
        return 'Đủ điều kiện hoàn cọc';
      case 'mat_coc':
        return amt > 0 ? 'Đã mất cọc ${_moneyFormat.format(amt)} (trễ / hủy sát giờ)' : 'Không hoàn cọc (trễ / hủy sát giờ)';
      default:
        return '';
    }
  }

  bool _isPastAppointmentDate(dynamic rawDate) {
    if (rawDate == null) return false;
    final text = rawDate.toString().trim();
    if (text.isEmpty) return false;
    final parsed = DateTime.tryParse(text.length >= 10 ? text.substring(0, 10) : text);
    if (parsed == null) return false;
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final appointmentDay = DateTime(parsed.year, parsed.month, parsed.day);
    return appointmentDay.isBefore(today);
  }

  bool _isUpcomingStatus(String? s) =>
      s == 'pending' || s == 'confirmed' || s == 'checked_in' || s == 'examining' || s == 'cho_ket_qua_xn';

  bool _isActiveUpcoming(Map<String, dynamic> e) {
    final st = e['TrangThai']?.toString();
    if (!_isUpcomingStatus(st)) return false;
    if (e['da_qua_gio'] == true) return false;
    if (_isPastDate(e['Ngay']?.toString())) return false;
    return true;
  }

  void _showSnack(String msg, {bool isError = false, bool isSuccess = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        behavior: SnackBarBehavior.floating,
        backgroundColor: isError ? const Color(0xFFDC2626) : (isSuccess ? _emerald : _brandBlue),
      ),
    );
  }

  List<Map<String, dynamic>> _extractDistinctPatients(List<Map<String, dynamic>> all) {
    final map = <int, String>{};
    for (final item in all) {
      final bn = item['BenhNhan'];
      final id = _toInt(item['MaBenhNhan'] ?? (bn is Map ? bn['MaBenhNhan'] : null));
      if (id != null && !map.containsKey(id)) {
        final name = bn is Map ? (bn['HoTen']?.toString().trim() ?? '') : '';
        map[id] = name.isNotEmpty ? name : 'Bệnh nhân #$id';
      }
    }
    return map.entries.map((e) => {'id': e.key, 'name': e.value}).toList();
  }

  List<Map<String, dynamic>> _filtered(List<Map<String, dynamic>> all) {
    final q = _searchQuery.trim().toLowerCase();
    return all.where((e) {
      final st = e['TrangThai']?.toString();
      if (_filter == 'upcoming' && !_isActiveUpcoming(e)) return false;
      if (_filter == 'completed' && st != 'completed') return false;
      if (_filter == 'cancelled' && st != 'cancelled' && st != 'rejected' && st != 'vang_mat' && st != 'no-show') return false;

      if (_patientFilterId != null) {
        final bnId = _toInt(e['MaBenhNhan']);
        if (bnId != _patientFilterId) return false;
      }

      if (q.isNotEmpty) {
        final maLk = '#${e['MaLichKham'] ?? ''}'.toLowerCase();
        final bs = (e['TenBacSi']?.toString() ?? '').toLowerCase();
        final ck = (e['TenKhoa']?.toString() ?? e['ChuyenKhoa']?.toString() ?? '').toLowerCase();
        final room = (e['TenPhong']?.toString() ?? '').toLowerCase();
        final bnName = (e['BenhNhan'] is Map ? (e['BenhNhan']['HoTen']?.toString() ?? '') : '').toLowerCase();
        if (!maLk.contains(q) && !bs.contains(q) && !ck.contains(q) && !room.contains(q) && !bnName.contains(q)) {
          return false;
        }
      }
      return true;
    }).toList();
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // ACTIONS: THANH TOÁN CỌC / HỦY LỊCH / ĐỔI LỊCH / QR / LỘ TRÌNH / GIẤY TỜ
  // ═══════════════════════════════════════════════════════════════════════════
  Future<void> _payDepositForAppointment(int maLichKham) async {
    if (_payingDepositId != null) return;
    setState(() => _payingDepositId = maLichKham);
    try {
      final res = await HospitalApiService.post('/lich-kham/$maLichKham/dat-coc', {
        'phuong_thuc': 'payos',
        if (kIsWeb) 'app_return_url': Uri.base.origin,
      });
      if (!mounted) return;
      if (res['success'] == true && res['requires_payment'] == true && res['data'] is Map) {
        final data = Map<String, dynamic>.from(res['data'] as Map);
        final paymentUrl = data['payment_url']?.toString() ?? '';
        final maHoaDon = data['MaHoaDon']?.toString() ?? '';
        final orderCode = data['orderCode']?.toString();
        final qrCode = data['qrCode']?.toString();
        if (paymentUrl.isEmpty || maHoaDon.isEmpty) {
          throw Exception('Không nhận được liên kết thanh toán PayOS');
        }
        await showPayosQrModal(
          context,
          paymentUrl: paymentUrl,
          maHoaDon: maHoaDon,
          orderCode: orderCode,
          qrCode: qrCode,
        );
        if (!mounted) return;
        await _controller.getMyAppointments();
      } else if (res['success'] == true) {
        _showSnack(res['message']?.toString() ?? 'Đã cập nhật trạng thái đặt cọc', isSuccess: true);
        await _controller.getMyAppointments();
      } else {
        _showSnack(res['message']?.toString() ?? 'Không thể khởi tạo thanh toán cọc', isError: true);
      }
    } catch (e) {
      if (!mounted) return;
      _showSnack('Lỗi thanh toán cọc: ${e.toString().replaceFirst('Exception: ', '')}', isError: true);
    } finally {
      if (mounted) setState(() => _payingDepositId = null);
    }
  }

  Future<void> _openCancelSheet(Map<String, dynamic> item) async {
    final maLichKham = _toInt(item['MaLichKham']);
    if (maLichKham == null) return;

    Map<String, dynamic> policy = {};
    try {
      final polRes = await HospitalApiService.get('/chinh-sach-dat-lich');
      if (polRes['data'] is Map) {
        policy = Map<String, dynamic>.from(polRes['data'] as Map);
      }
    } catch (_) {}
    if (!mounted) return;

    final refundHours = policy['hoan_coc_truoc_gio'] ?? 24;
    final hasPaidDeposit = item['trang_thai_coc']?.toString() == 'da_thu' && _toDouble(item['tien_coc']) > 0;
    final deposit = hasPaidDeposit ? _toDouble(item['tien_coc']) : 0.0;
    final reasonCtrl = TextEditingController();

    final confirmed = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440),
            child: Container(
              margin: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
              ),
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Center(
                      child: Container(
                        width: 40,
                        height: 4,
                        decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)),
                      ),
                    ),
                    const SizedBox(height: 14),
                    Row(
                      children: [
                        Container(
                          width: 38,
                          height: 38,
                          decoration: BoxDecoration(color: const Color(0xFFFEE2E2), borderRadius: BorderRadius.circular(12)),
                          child: const Icon(Icons.event_busy_rounded, color: Color(0xFFDC2626), size: 20),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text('Hủy lịch khám #$maLichKham', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: _inkPrimary)),
                              Text('BS. ${item['TenBacSi'] ?? ''} • ${_formatDate(item['Ngay']?.toString())}', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                            ],
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 14),
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFFBEB),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: const Color(0xFFFDE68A)),
                      ),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Icon(Icons.policy_outlined, color: Color(0xFFD97706), size: 18),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              deposit > 0
                                  ? 'Hủy trước giờ khám từ $refundHours tiếng sẽ được hoàn tiền cọc (${_moneyFormat.format(deposit)}). Khung giờ sẽ được mở lại ngay cho bệnh nhân khác.'
                                  : 'Sau khi hủy, khung giờ khám sẽ được giải phóng ngay để đồng bộ với hệ thống bệnh viện.',
                              style: const TextStyle(fontSize: 12, color: Color(0xFF92400E), height: 1.4),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                    const Text('Chọn nhanh lý do hủy:', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _inkPrimary)),
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 7,
                      runSpacing: 7,
                      children: _quickCancelReasons.map((r) {
                        final picked = reasonCtrl.text.trim() == r;
                        return GestureDetector(
                          onTap: () => setS(() => reasonCtrl.text = r),
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                            decoration: BoxDecoration(
                              color: picked ? const Color(0xFFFEE2E2) : _surfaceBg,
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(color: picked ? const Color(0xFFDC2626) : const Color(0xFFE2E8F0)),
                            ),
                            child: Text(
                              r,
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: picked ? FontWeight.w700 : FontWeight.w500,
                                color: picked ? const Color(0xFFDC2626) : _inkPrimary,
                              ),
                            ),
                          ),
                        );
                      }).toList(),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: reasonCtrl,
                      maxLines: 2,
                      decoration: InputDecoration(
                        hintText: 'Hoặc nhập lý do hủy khác...',
                        hintStyle: const TextStyle(fontSize: 12.5, color: _inkMuted),
                        filled: true,
                        fillColor: _surfaceBg,
                        border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
                      ),
                    ),
                    const SizedBox(height: 16),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () => Navigator.pop(ctx, false),
                            style: OutlinedButton.styleFrom(
                              padding: const EdgeInsets.symmetric(vertical: 13),
                              side: const BorderSide(color: Color(0xFFCBD5E1)),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                            ),
                            child: const Text('Giữ lại lịch', style: TextStyle(fontWeight: FontWeight.w700, color: _inkPrimary)),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: FilledButton(
                            onPressed: () => Navigator.pop(ctx, true),
                            style: FilledButton.styleFrom(
                              backgroundColor: const Color(0xFFDC2626),
                              padding: const EdgeInsets.symmetric(vertical: 13),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                            ),
                            child: const Text('Xác nhận hủy', style: TextStyle(fontWeight: FontWeight.w700)),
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

    final reason = reasonCtrl.text.trim();
    Future<void>.delayed(const Duration(milliseconds: 1200), reasonCtrl.dispose);

    if (confirmed == true) {
      try {
        final res = await HospitalApiService.post(
          '/lich-kham/$maLichKham/huy-co-chinh-sach',
          {'ly_do_huy': reason.isEmpty ? 'Bệnh nhân tự hủy trên ứng dụng' : reason},
        );
        if (!mounted) return;
        if (res['success'] == true) {
          _showSnack(res['message']?.toString() ?? 'Đã hủy lịch khám thành công', isSuccess: true);
          await _controller.getMyAppointments();
        } else {
          _showSnack(res['message']?.toString() ?? 'Không thể hủy lịch khám', isError: true);
        }
      } catch (e) {
        if (!mounted) return;
        _showSnack('Không thể hủy lịch khám: $e', isError: true);
      }
    }
  }

  Future<void> _openRescheduleSheet(Map<String, dynamic> item) async {
    final maLichKham = _toInt(item['MaLichKham']);
    if (maLichKham == null) return;

    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final days = List.generate(14, (i) => today.add(Duration(days: i)));
    final start = _apiFmt.format(days.first);
    final end = _apiFmt.format(days.last);
    final maKhoa = _toInt(item['MaKhoa']);
    final hasAttachedServices = item['DichVu'] is List && (item['DichVu'] as List).isNotEmpty;

    List<Map<String, dynamic>> schedules = [];
    try {
      final qKhoa = (hasAttachedServices && maKhoa != null) ? '&ma_khoa=$maKhoa' : '';
      final res = await HospitalApiService.get('/lich-kham/available?ngay_bat_dau=$start&ngay_ket_thuc=$end$qKhoa');
      schedules = List<Map<String, dynamic>>.from(res['data'] ?? []);
    } catch (_) {}

    if (!mounted) return;
    if (schedules.isEmpty) {
      _showSnack('Hiện chưa có ca khám trống để đổi trong 14 ngày tới', isError: true);
      return;
    }

    DateTime selectedDay = today;
    for (final d in days) {
      if (schedules.any((s) => s['Ngay'] == _apiFmt.format(d))) {
        selectedDay = d;
        break;
      }
    }

    Map<String, dynamic>? selectedSchedule;
    int? selectedSlotId;
    List<Map<String, dynamic>> slots = [];
    bool loadingSlots = false;
    bool hasOnlineSlots = false;

    Future<void> loadSlotsFor(Map<String, dynamic> sc, BuildContext ctx, StateSetter setS) async {
      final llvId = _toInt(sc['MaLichLamViec']);
      if (llvId == null) return;
      setS(() {
        selectedSchedule = sc;
        selectedSlotId = null;
        slots = [];
        loadingSlots = true;
        hasOnlineSlots = false;
      });
      try {
        final sRes = await HospitalApiService.get('/lich-kham/slots/$llvId?kenh=online');
        if (!ctx.mounted) return;
        final all = (sRes['data'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
        final free = all.where((s) => s['trang_thai'] == 'trong').toList();
        setS(() {
          hasOnlineSlots = all.isNotEmpty;
          slots = free;
          selectedSlotId = free.isNotEmpty ? _toInt(free.first['id']) : null;
          loadingSlots = false;
        });
      } catch (_) {
        if (ctx.mounted) setS(() => loadingSlots = false);
      }
    }

    const wd = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];

    final confirmed = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) {
          final dayStr = _apiFmt.format(selectedDay);
          final daySchedules = schedules.where((s) => s['Ngay'] == dayStr).toList();
          final canSubmit = selectedSchedule != null && (!hasOnlineSlots || selectedSlotId != null) && !loadingSlots;

          return Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440, maxHeight: 700),
              child: Container(
                decoration: const BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(20, 14, 20, 10),
                      child: Column(
                        children: [
                          Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4))),
                          const SizedBox(height: 12),
                          Row(
                            children: [
                              Container(
                                width: 38,
                                height: 38,
                                decoration: BoxDecoration(color: const Color(0xFFE0F2FE), borderRadius: BorderRadius.circular(12)),
                                child: const Icon(Icons.edit_calendar_rounded, color: _brandBlue, size: 20),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text('Đổi lịch khám #$maLichKham', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: _inkPrimary)),
                                    const Text('Giữ nguyên tiền cọc & đồng bộ slot thời gian thực', style: TextStyle(fontSize: 11.5, color: _emerald, fontWeight: FontWeight.w600)),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                    const Divider(height: 1),
                    Flexible(
                      child: SingleChildScrollView(
                        padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text('1. Chọn ngày khám mới:', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _inkPrimary)),
                            const SizedBox(height: 8),
                            SizedBox(
                              height: 68,
                              child: ListView.builder(
                                scrollDirection: Axis.horizontal,
                                itemCount: days.length,
                                itemBuilder: (_, i) {
                                  final d = days[i];
                                  final ds = _apiFmt.format(d);
                                  final picked = ds == dayStr;
                                  final hasDoc = schedules.any((s) => s['Ngay'] == ds);
                                  return GestureDetector(
                                    onTap: () => setS(() {
                                      selectedDay = d;
                                      selectedSchedule = null;
                                      selectedSlotId = null;
                                      slots = [];
                                    }),
                                    child: Container(
                                      width: 56,
                                      margin: const EdgeInsets.only(right: 8),
                                      decoration: BoxDecoration(
                                        color: picked ? _brandBlue : (hasDoc ? Colors.white : _surfaceBg),
                                        borderRadius: BorderRadius.circular(13),
                                        border: Border.all(color: picked ? _brandBlue : const Color(0xFFCBD5E1)),
                                      ),
                                      child: Column(
                                        mainAxisAlignment: MainAxisAlignment.center,
                                        children: [
                                          Text(wd[d.weekday - 1], style: TextStyle(fontSize: 10.5, color: picked ? Colors.white70 : _inkMuted)),
                                          const SizedBox(height: 2),
                                          Text('${d.day}/${d.month}', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: picked ? Colors.white : _inkPrimary)),
                                          const SizedBox(height: 3),
                                          Container(
                                            width: 5,
                                            height: 5,
                                            decoration: BoxDecoration(
                                              shape: BoxShape.circle,
                                              color: hasDoc ? (picked ? const Color(0xFF34D399) : _emerald) : Colors.transparent,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  );
                                },
                              ),
                            ),
                            const SizedBox(height: 14),
                            const Text('2. Chọn bác sĩ & khung giờ mới:', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _inkPrimary)),
                            const SizedBox(height: 8),
                            if (daySchedules.isEmpty)
                              const Padding(
                                padding: EdgeInsets.symmetric(vertical: 14),
                                child: Text('Không có ca khám trống trong ngày này. Chọn ngày có chấm xanh.', style: TextStyle(fontSize: 12.5, color: _inkMuted)),
                              )
                            else
                              ...daySchedules.map((sc) {
                                final isPicked = selectedSchedule?['MaLichLamViec'] == sc['MaLichLamViec'];
                                return Container(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  decoration: BoxDecoration(
                                    color: isPicked ? const Color(0xFFF0F9FF) : Colors.white,
                                    borderRadius: BorderRadius.circular(14),
                                    border: Border.all(color: isPicked ? _brandBlue : const Color(0xFFE2E8F0), width: isPicked ? 1.5 : 1),
                                  ),
                                  child: InkWell(
                                    borderRadius: BorderRadius.circular(14),
                                    onTap: () => loadSlotsFor(sc, ctx, setS),
                                    child: Padding(
                                      padding: const EdgeInsets.all(12),
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Row(
                                            children: [
                                              Expanded(
                                                child: Text('BS. ${sc['TenBacSi'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5, color: _inkPrimary)),
                                              ),
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                                decoration: BoxDecoration(color: const Color(0xFFECFDF5), borderRadius: BorderRadius.circular(12)),
                                                child: Text('Còn ${sc['SoChoTrong']} chỗ', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _emerald)),
                                              ),
                                            ],
                                          ),
                                          const SizedBox(height: 3),
                                          Text(
                                            '${sc['TenKhoa'] ?? sc['ChuyenKhoa'] ?? ''} • ${sc['TenCa'] ?? ''} (${_cleanTime(sc['GioBatDau'])} - ${_cleanTime(sc['GioKetThuc'])}) • ${sc['TenPhong'] ?? ''}',
                                            style: const TextStyle(fontSize: 11.5, color: _inkMuted),
                                          ),
                                          if (isPicked) ...[
                                            const Divider(height: 16),
                                            if (loadingSlots)
                                              const Center(child: Padding(padding: EdgeInsets.all(6), child: CircularProgressIndicator(strokeWidth: 2, color: _brandBlue)))
                                            else if (slots.isNotEmpty)
                                              GridView.builder(
                                                shrinkWrap: true,
                                                physics: const NeverScrollableScrollPhysics(),
                                                itemCount: slots.length,
                                                gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                                                  crossAxisCount: 3,
                                                  mainAxisSpacing: 6,
                                                  crossAxisSpacing: 6,
                                                  childAspectRatio: 2.5,
                                                ),
                                                itemBuilder: (_, idx) {
                                                  final sl = slots[idx];
                                                  final sid = _toInt(sl['id']);
                                                  final slPicked = selectedSlotId == sid;
                                                  return GestureDetector(
                                                    onTap: () => setS(() => selectedSlotId = sid),
                                                    child: Container(
                                                      alignment: Alignment.center,
                                                      decoration: BoxDecoration(
                                                        color: slPicked ? _brandBlue : Colors.white,
                                                        borderRadius: BorderRadius.circular(9),
                                                        border: Border.all(color: slPicked ? _brandBlue : const Color(0xFFCBD5E1)),
                                                      ),
                                                      child: Text(
                                                        '${_cleanTime(sl['gio_bat_dau'])} - ${_cleanTime(sl['gio_ket_thuc'])}',
                                                        style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: slPicked ? Colors.white : _inkPrimary),
                                                      ),
                                                    ),
                                                  );
                                                },
                                              )
                                            else if (hasOnlineSlots)
                                              const Text('Ca này đã hết khung giờ online trống.', style: TextStyle(fontSize: 12, color: Color(0xFFD97706)))
                                            else
                                              const Text('Ca này khám theo lượt trong ca.', style: TextStyle(fontSize: 12, color: _inkMuted)),
                                          ],
                                        ],
                                      ),
                                    ),
                                  ),
                                );
                              }),
                          ],
                        ),
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.fromLTRB(16, 10, 16, 20),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.05), blurRadius: 8, offset: const Offset(0, -2))],
                      ),
                      child: Row(
                        children: [
                          Expanded(
                            child: OutlinedButton(
                              onPressed: () => Navigator.pop(ctx, false),
                              style: OutlinedButton.styleFrom(
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                side: const BorderSide(color: Color(0xFFCBD5E1)),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                              child: const Text('Đóng', style: TextStyle(fontWeight: FontWeight.w700, color: _inkPrimary)),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            flex: 2,
                            child: FilledButton(
                              onPressed: canSubmit ? () => Navigator.pop(ctx, true) : null,
                              style: FilledButton.styleFrom(
                                backgroundColor: _brandBlue,
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                              child: const Text('Xác nhận đổi lịch', style: TextStyle(fontWeight: FontWeight.w800)),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );

    if (confirmed == true && selectedSchedule != null) {
      final newLlv = _toInt(selectedSchedule!['MaLichLamViec']);
      if (newLlv == null) return;
      try {
        final res = await HospitalApiService.post('/lich-kham/$maLichKham/doi-lich', {
          'ma_lich_lam_viec_moi': newLlv,
          if (selectedSlotId != null) 'slot_id_moi': selectedSlotId,
        });
        if (!mounted) return;
        if (res['success'] == true) {
          _showSnack(res['message']?.toString() ?? 'Đổi lịch khám thành công', isSuccess: true);
          await _controller.getMyAppointments();
        } else {
          _showSnack(res['message']?.toString() ?? 'Không thể đổi lịch khám', isError: true);
        }
      } catch (e) {
        if (!mounted) return;
        _showSnack('Lỗi đổi lịch: $e', isError: true);
      }
    }
  }

  void _showDetailSheet(Map<String, dynamic> item) {
    final services = item['DichVu'] is List
        ? List<Map<String, dynamic>>.from((item['DichVu'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)))
        : <Map<String, dynamic>>[];
    final bn = item['BenhNhan'] is Map ? Map<String, dynamic>.from(item['BenhNhan'] as Map) : null;
    final depositNote = _depositStatusLabel(item);
    final isPriority = item['LaUuTien'] == true || item['LaUuTien'] == 1;

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440, maxHeight: 680),
          child: Container(
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
            ),
            child: SingleChildScrollView(
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 26),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)))),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(
                        child: Text('Chi tiết phiếu khám #${item['MaLichKham']}', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _inkPrimary)),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: _statusColor(item['TrangThai']?.toString()).withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Text(
                          _statusLabel(item['TrangThai']?.toString()),
                          style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: _statusColor(item['TrangThai']?.toString())),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  if (bn != null) _detailRow('Người đi khám', bn['HoTen']?.toString() ?? ''),
                  if (bn != null && (bn['BHYT']?.toString().trim() ?? '').isNotEmpty) _detailRow('Thẻ BHYT', bn['BHYT'].toString()),
                  _detailRow('Hình thức khám', item['LoaiKham'] == 'tai_kham' ? 'Tái khám' : 'Khám mới'),
                  if (isPriority) _detailRow('Đối tượng ưu tiên', _priorityLabel(item['DoiTuongUuTien']?.toString())),
                  const Divider(height: 18),
                  _detailRow('Chuyên khoa', item['TenKhoa']?.toString() ?? item['ChuyenKhoa']?.toString() ?? 'Đa khoa'),
                  _detailRow('Bác sĩ', 'BS. ${item['TenBacSi'] ?? 'Đang phân công'}'),
                  _detailRow('Ngày khám', _formatDate(item['Ngay']?.toString())),
                  _detailRow('Khung giờ', _displayTimeRange(item)),
                  if (item['TenPhong'] != null) _detailRow('Phòng khám', item['TenPhong'].toString()),
                  if (item['SoThuTu'] != null) _detailRow('Số thứ tự', '#${item['SoThuTu']}'),
                  if ((item['LyDoKham']?.toString().trim() ?? '').isNotEmpty) _detailRow('Lý do khám', item['LyDoKham'].toString()),
                  if (depositNote.isNotEmpty) _detailRow('Trạng thái cọc', depositNote),
                  _detailRow('Tổng chi phí DV', _moneyFormat.format(_toDouble(item['TongTien']))),
                  if ((item['LyDoHuy']?.toString().trim() ?? '').isNotEmpty) _detailRow('Lý do hủy', item['LyDoHuy'].toString()),
                  if (services.isNotEmpty) ...[
                    const Divider(height: 20),
                    const Text('Dịch vụ đã đăng ký', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                    const SizedBox(height: 6),
                    ...services.map((s) => Padding(
                          padding: const EdgeInsets.only(bottom: 5),
                          child: Row(
                            children: [
                              Expanded(child: Text('• ${s['TenDichVu'] ?? 'Dịch vụ'}', style: const TextStyle(fontSize: 13, color: _inkPrimary))),
                              Text(_moneyFormat.format(_toDouble(s['Gia'])), style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _brandBlue)),
                            ],
                          ),
                        )),
                  ],
                  if (HospitalPrintService.canPrint) ...[
                    const SizedBox(height: 16),
                    SizedBox(
                      width: double.infinity,
                      child: OutlinedButton.icon(
                        onPressed: () => HospitalPrintService.printDocument(
                          context,
                          title: 'Phiếu Đăng Ký Khám Bệnh #${item['MaLichKham']}',
                          fields: [
                            ('Mã lịch khám', '#${item['MaLichKham']}'),
                            if (bn != null) ('Người khám', bn['HoTen']?.toString() ?? ''),
                            ('Số thứ tự', '#${item['SoThuTu'] ?? '-'}'),
                            ('Chuyên khoa', item['TenKhoa']?.toString() ?? item['ChuyenKhoa']?.toString() ?? 'Đa khoa'),
                            ('Bác sĩ', item['TenBacSi']?.toString() ?? 'Đang phân công'),
                            ('Ngày khám', _formatDate(item['Ngay']?.toString())),
                            ('Khung giờ', _displayTimeRange(item)),
                            if (item['TenPhong'] != null) ('Phòng khám', item['TenPhong'].toString()),
                            ('Tổng chi phí', _moneyFormat.format(_toDouble(item['TongTien']))),
                          ],
                          listHeader: const ['Dịch vụ đăng ký'],
                          listRows: services.map((s) => [s['TenDichVu']?.toString() ?? 'Dịch vụ']).toList(),
                        ),
                        icon: const Icon(Icons.print_rounded, size: 18),
                        label: const Text('In phiếu khám', style: TextStyle(fontWeight: FontWeight.w700)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _brandBlue,
                          side: const BorderSide(color: _brandBlue),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                        ),
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _detailRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4.5),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(width: 118, child: Text(label, style: const TextStyle(fontSize: 12.5, color: _inkMuted))),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: _inkPrimary),
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _openJourneySheet(int maLichKham) async {
    Map<String, dynamic> res;
    try {
      res = await HospitalApiService.get('/benhnhan/lo-trinh-kham/$maLichKham');
    } catch (e) {
      _showSnack('Lỗi tải lộ trình khám: $e', isError: true);
      return;
    }
    if (!mounted) return;
    if (res['success'] != true || res['data'] is! Map) {
      _showSnack(res['message']?.toString() ?? 'Không tải được lộ trình khám', isError: true);
      return;
    }
    final data = Map<String, dynamic>.from(res['data'] as Map);
    final steps = List<Map<String, dynamic>>.from(data['steps'] ?? []);
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440, maxHeight: 650),
          child: Container(
            decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
            padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)))),
                  const SizedBox(height: 14),
                  Text('Lộ trình khám #$maLichKham', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _inkPrimary)),
                  const SizedBox(height: 10),
                  if ((data['next_instruction']?.toString() ?? '').isNotEmpty)
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: const Color(0xFFEFF6FF),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: const Color(0xFF93C5FD)),
                      ),
                      child: Row(
                        children: [
                          const Icon(Icons.directions_walk_rounded, color: _brandBlue, size: 20),
                          const SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              data['next_instruction'].toString(),
                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5, color: _brandBlue),
                            ),
                          ),
                        ],
                      ),
                    ),
                  const SizedBox(height: 14),
                  ...steps.map((st) {
                    final s = st['status']?.toString() ?? 'pending';
                    final icon = s == 'completed'
                        ? Icons.check_circle_rounded
                        : (s == 'current'
                            ? Icons.radio_button_checked_rounded
                            : (s == 'skipped' ? Icons.remove_circle_outline : Icons.circle_outlined));
                    final color = s == 'completed' ? _emerald : (s == 'current' ? _brandBlue : const Color(0xFF94A3B8));
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Icon(icon, color: color, size: 22),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  st['title']?.toString() ?? '',
                                  style: TextStyle(fontSize: 13.5, fontWeight: s == 'current' ? FontWeight.w800 : FontWeight.w700, color: _inkPrimary),
                                ),
                                if ((st['detail']?.toString() ?? '').isNotEmpty)
                                  Text(st['detail'].toString(), style: const TextStyle(fontSize: 12, color: _inkMuted)),
                              ],
                            ),
                          ),
                        ],
                      ),
                    );
                  }),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _openMedicalDocsSheet(int maLichKham) async {
    Map<String, dynamic> res;
    try {
      res = await HospitalApiService.get('/benhnhan/ho-so/$maLichKham/giay-to');
    } catch (e) {
      _showSnack('Lỗi tải giấy tờ y tế: $e', isError: true);
      return;
    }
    if (!mounted) return;
    if (res['success'] != true || res['data'] is! Map) {
      _showSnack(res['message']?.toString() ?? 'Không tải được giấy tờ y tế', isError: true);
      return;
    }
    final data = Map<String, dynamic>.from(res['data'] as Map);
    final visit = Map<String, dynamic>.from(data['visit'] ?? {});
    final kl = data['ket_luan'] is Map ? Map<String, dynamic>.from(data['ket_luan'] as Map) : null;
    final rx = List<Map<String, dynamic>>.from(data['don_thuoc'] ?? []);
    final cls = List<Map<String, dynamic>>.from(data['cls_items'] ?? []);

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440, maxHeight: 680),
          child: Container(
            decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
            padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)))),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(
                        child: Text('Giấy tờ Y tế • #$maLichKham', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                      ),
                      FilledButton.icon(
                        onPressed: () {
                          HospitalPrintService.printDocument(
                            ctx,
                            title: 'HỒ SƠ KHÁM & ĐƠN THUỐC #$maLichKham',
                            fields: [
                              ('Bệnh nhân', visit['TenBenhNhan']?.toString() ?? ''),
                              ('Ngày khám', visit['NgayKham']?.toString() ?? ''),
                              ('Bác sĩ', visit['TenBacSi']?.toString() ?? ''),
                              ('Chẩn đoán', kl?['ChanDoan']?.toString() ?? '-'),
                              ('Mã ICD-10', kl?['ma_icd10_chinh']?.toString() ?? '-'),
                              if (kl?['ngay_tai_kham'] != null) ('Hẹn tái khám', kl!['ngay_tai_kham'].toString()),
                            ],
                            listHeader: const ['Thuốc / Dịch vụ', 'SL', 'Hướng dẫn / Kết quả'],
                            listRows: [
                              ...rx.map((r) => [r['TenThuoc']?.toString() ?? '', '${r['SoLuong'] ?? ''} ${r['DonViTinh'] ?? ''}', r['LieuDung']?.toString() ?? '']),
                              ...cls.map((c) => [c['TenDichVu']?.toString() ?? '', 'CLS', '${c['KetQua'] ?? '-'}${c['danh_gia_bs'] != null ? ' (BS: ${c['danh_gia_bs']})' : ''}']),
                            ],
                            footerNote: kl?['HuongDieuTri']?.toString(),
                          );
                        },
                        icon: const Icon(Icons.print_rounded, size: 16),
                        label: const Text('In PDF'),
                        style: FilledButton.styleFrom(backgroundColor: _brandBlue),
                      ),
                    ],
                  ),
                  const Divider(height: 20),
                  Text('Bác sĩ: ${visit['TenBacSi'] ?? '-'} (${visit['ChuyenKhoa'] ?? ''})', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600)),
                  if (kl != null) ...[
                    const SizedBox(height: 6),
                    Text('Chẩn đoán: ${kl['ChanDoan'] ?? '-'} (${kl['ma_icd10_chinh'] ?? '-'})', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5)),
                    if (kl['ngay_tai_kham'] != null) Text('Hẹn tái khám: ${kl['ngay_tai_kham']}', style: const TextStyle(color: _emerald, fontWeight: FontWeight.w700)),
                  ],
                  if (rx.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    const Text('Đơn thuốc:', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5)),
                    ...rx.map((r) => Padding(
                          padding: const EdgeInsets.only(top: 4),
                          child: Text('• ${r['TenThuoc']} (${r['SoLuong']} ${r['DonViTinh'] ?? ''}) — ${r['LieuDung'] ?? ''}', style: const TextStyle(fontSize: 12.5)),
                        )),
                  ],
                  if (cls.isNotEmpty) ...[
                    const SizedBox(height: 12),
                    const Text('Kết quả Cận lâm sàng:', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5)),
                    ...cls.map((c) => Padding(
                          padding: const EdgeInsets.only(top: 4),
                          child: Text('• ${c['TenDichVu']}: ${c['KetQua'] ?? 'Chờ KQ'}${c['danh_gia_bs'] != null ? ' — BS: ${c['danh_gia_bs']}' : ''}', style: const TextStyle(fontSize: 12.5)),
                        )),
                  ],
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // BUILD
  // ═══════════════════════════════════════════════════════════════════════════
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _surfaceBg,
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Container(
            color: _surfaceBg,
            child: Obx(() {
              final all = List<Map<String, dynamic>>.from(_controller.myAppointments);
              final patients = _extractDistinctPatients(all);
              final list = _filtered(all);
              final upcomingCount = all.where(_isActiveUpcoming).length;
              final doneCount = all.where((e) => e['TrangThai'] == 'completed').length;
              final cancelCount = all.where((e) => e['TrangThai'] == 'cancelled' || e['TrangThai'] == 'rejected' || e['TrangThai'] == 'vang_mat' || e['TrangThai'] == 'no-show').length;

              return Column(
                children: [
                  _buildHeader(upcomingCount),
                  _buildFilterBar(all.length, upcomingCount, doneCount, cancelCount, patients),
                  Expanded(
                    child: _controller.isLoadingMyAppointments.value
                        ? const Center(child: CircularProgressIndicator(color: _brandBlue))
                        : RefreshIndicator(
                            color: _brandBlue,
                            onRefresh: _controller.getMyAppointments,
                            child: list.isEmpty
                                ? _buildEmptyState()
                                : ListView.separated(
                                    keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
                                    itemCount: list.length,
                                    separatorBuilder: (_, _) => const SizedBox(height: 12),
                                    itemBuilder: (_, idx) => _buildAppointmentCard(list[idx]),
                                  ),
                          ),
                  ),
                ],
              );
            }),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader(int upcomingCount) {
    return Container(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [_navyDark, _navyMid, _tealBright],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
      ),
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(8, 8, 14, 16),
          child: Column(
            children: [
              Row(
                children: [
                  IconButton(
                    onPressed: () {
                      if (Navigator.canPop(context)) Navigator.pop(context);
                    },
                    icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                  ),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Lịch khám của tôi', style: TextStyle(color: Colors.white, fontSize: 17.5, fontWeight: FontWeight.w800)),
                        Text(
                          upcomingCount > 0 ? 'Có $upcomingCount lịch sắp tới / đang xử lý' : 'Theo dõi & quản lý lịch khám bệnh',
                          style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                        ),
                      ],
                    ),
                  ),
                  FilledButton.icon(
                    onPressed: () async {
                      await Navigator.push(context, MaterialPageRoute(builder: (_) => const DatLichKhamView()));
                      _controller.getMyAppointments();
                    },
                    icon: const Icon(Icons.add_rounded, size: 17),
                    label: const Text('Đặt lịch', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800)),
                    style: FilledButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: _navyDark,
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
                      visualDensity: VisualDensity.compact,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 8),
                child: TextField(
                  controller: _searchCtrl,
                  onChanged: (v) => setState(() => _searchQuery = v),
                  style: const TextStyle(fontSize: 13, color: _inkPrimary),
                  decoration: InputDecoration(
                    hintText: 'Tìm mã lịch (#1385), bác sĩ, chuyên khoa...',
                    hintStyle: const TextStyle(fontSize: 12.5, color: _inkMuted),
                    prefixIcon: const Icon(Icons.search_rounded, size: 19, color: _inkMuted),
                    suffixIcon: _searchQuery.isNotEmpty
                        ? IconButton(
                            icon: const Icon(Icons.close_rounded, size: 18, color: _inkMuted),
                            onPressed: () {
                              _searchCtrl.clear();
                              setState(() => _searchQuery = '');
                            },
                          )
                        : null,
                    isDense: true,
                    filled: true,
                    fillColor: Colors.white,
                    contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildFilterBar(
    int totalCount,
    int upcomingCount,
    int doneCount,
    int cancelCount,
    List<Map<String, dynamic>> patients,
  ) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 6),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                _statusPill('Tất cả ($totalCount)', 'all'),
                const SizedBox(width: 7),
                _statusPill('Sắp tới ($upcomingCount)', 'upcoming'),
                const SizedBox(width: 7),
                _statusPill('Hoàn tất ($doneCount)', 'completed'),
                const SizedBox(width: 7),
                _statusPill('Đã hủy / Vắng ($cancelCount)', 'cancelled'),
              ],
            ),
          ),
          if (patients.length > 1) ...[
            const SizedBox(height: 8),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _patientPill('Tất cả hồ sơ', null),
                  ...patients.map((p) => Padding(
                        padding: const EdgeInsets.only(left: 6),
                        child: _patientPill(p['name'] as String, p['id'] as int),
                      )),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _statusPill(String label, String key) {
    final active = _filter == key;
    return GestureDetector(
      onTap: () {
        HapticFeedback.selectionClick();
        setState(() => _filter = key);
      },
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 7),
        decoration: BoxDecoration(
          color: active ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
        ),
        child: Text(
          label,
          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : _inkPrimary),
        ),
      ),
    );
  }

  Widget _patientPill(String label, int? patientId) {
    final active = _patientFilterId == patientId;
    return GestureDetector(
      onTap: () {
        HapticFeedback.selectionClick();
        setState(() => _patientFilterId = patientId);
      },
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(
          color: active ? const Color(0xFFE0F2FE) : Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.person_outline_rounded, size: 13, color: active ? _brandBlue : _inkMuted),
            const SizedBox(width: 4),
            Text(label, style: TextStyle(fontSize: 11.5, fontWeight: active ? FontWeight.w700 : FontWeight.w500, color: active ? _brandBlue : _inkMuted)),
          ],
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    return ListView(
      padding: const EdgeInsets.symmetric(horizontal: 24),
      children: [
        const SizedBox(height: 68),
        Container(
          width: 72,
          height: 72,
          decoration: BoxDecoration(color: const Color(0xFFE0F2FE), shape: BoxShape.circle),
          child: const Icon(Icons.calendar_month_rounded, size: 36, color: _brandBlue),
        ),
        const SizedBox(height: 14),
        const Text(
          'Chưa có lịch khám nào phù hợp',
          textAlign: TextAlign.center,
          style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _inkPrimary),
        ),
        const SizedBox(height: 6),
        const Text(
          'Đặt lịch trực tuyến để chọn trước bác sĩ, khung giờ khám và nhận ngay số thứ tự cùng giờ khám dự kiến.',
          textAlign: TextAlign.center,
          style: TextStyle(fontSize: 12.5, color: _inkMuted, height: 1.4),
        ),
        const SizedBox(height: 18),
        Center(
          child: FilledButton.icon(
            onPressed: () async {
              await Navigator.push(context, MaterialPageRoute(builder: (_) => const DatLichKhamView()));
              _controller.getMyAppointments();
            },
            icon: const Icon(Icons.add_rounded, size: 18),
            label: const Text('Đặt lịch khám ngay', style: TextStyle(fontWeight: FontWeight.w700)),
            style: FilledButton.styleFrom(
              backgroundColor: _brandBlue,
              padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
            ),
          ),
        ),
      ],
    );
  }

  (String, Color)? _relativeDayBadge(dynamic rawDate, String? status) {
    if (status == 'completed' || status == 'cancelled' || status == 'rejected') return null;
    final s = rawDate?.toString() ?? '';
    if (s.length < 10) return null;
    final dt = DateTime.tryParse(s.substring(0, 10));
    if (dt == null) return null;
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final diff = DateTime(dt.year, dt.month, dt.day).difference(today).inDays;
    if (diff < 0) return ('Đã quá hạn', const Color(0xFFE11D48));
    if (diff == 0) return ('Hôm nay', _emerald);
    if (diff == 1) return ('Ngày mai', _brandBlue);
    if (diff > 1 && diff <= 30) return ('Còn $diff ngày', _inkMuted);
    return null;
  }

  bool _isPastAppointmentDateTime(Map<String, dynamic> item) {
    if (item['da_qua_gio'] == true) return true;
    final ngayRaw = item['Ngay']?.toString() ?? '';
    if (ngayRaw.length < 10) return false;
    final baseDate = DateTime.tryParse(ngayRaw.substring(0, 10));
    if (baseDate == null) return false;

    String? endTimeStr;
    if (item['KhungGioSlot'] is Map && (item['KhungGioSlot']['gio_ket_thuc']?.toString().isNotEmpty ?? false)) {
      endTimeStr = item['KhungGioSlot']['gio_ket_thuc'].toString();
    } else if (item['GioKetThuc']?.toString().isNotEmpty ?? false) {
      endTimeStr = item['GioKetThuc'].toString();
    }

    int hour = 23;
    int minute = 59;
    if (endTimeStr != null && endTimeStr.contains(':')) {
      final parts = endTimeStr.split(':');
      hour = int.tryParse(parts[0]) ?? 23;
      minute = int.tryParse(parts.length > 1 ? parts[1] : '59') ?? 59;
    }
    final endDt = DateTime(baseDate.year, baseDate.month, baseDate.day, hour, minute, 59);
    return DateTime.now().isAfter(endDt);
  }

  Widget _buildAppointmentCard(Map<String, dynamic> item) {
    final status = item['TrangThai']?.toString();
    final color = _statusColor(status);
    final maLk = _toInt(item['MaLichKham']);
    final isPast = _isPastAppointmentDateTime(item);
    final isLateMissed = isPast &&
        item['ThoiDiemCheckIn'] == null &&
        (status == 'pending' || status == 'confirmed' || status == 'vang_mat' || status == 'no-show');
    final isDepositForfeited = item['mat_tien_coc'] == true || item['trang_thai_coc']?.toString() == 'mat_coc';
    final depositAmt = _toDouble(item['tien_coc']);
    final lateWarningMsg = (item['thong_bao_tre_gio']?.toString().trim().isNotEmpty ?? false)
        ? item['thong_bao_tre_gio'].toString().trim()
        : (isDepositForfeited && depositAmt > 0
            ? 'Đã quá giờ khám — Bạn đã trễ lịch và mất tiền cọc ${_moneyFormat.format(depositAmt)} theo chính sách bệnh viện.'
            : 'Đã quá giờ khám — Bạn đã trễ lịch hẹn. Tiền cọc (nếu có) sẽ không được hoàn lại; vui lòng đặt lịch mới.');
    final canModify = (status == 'pending' || status == 'confirmed') && item['ThoiDiemCheckIn'] == null && !isPast;
    final canShowQr = status != 'cancelled' && status != 'rejected';
    final dayBadge = _relativeDayBadge(item['Ngay'], status);
    final isTodayActive = dayBadge?.$1 == 'Hôm nay' && canShowQr && status != 'completed' && !isPast;
    final needsDepositPay = status == 'pending' &&
        item['trang_thai_coc']?.toString() != 'da_coc' &&
        item['trang_thai_coc']?.toString() != 'mat_coc' &&
        item['TrangThaiThanhToan']?.toString() != 'paid' &&
        !isPast;

    final docName = item['TenBacSi']?.toString() ?? 'Đang phân công';
    final khoaName = item['TenKhoa']?.toString() ?? item['ChuyenKhoa']?.toString() ?? 'Đa khoa';
    final bnName = item['BenhNhan'] is Map ? (item['BenhNhan']['HoTen']?.toString().trim() ?? '') : '';
    final lyDo = item['LyDoKham']?.toString().trim() ?? '';
    final lyDoHuy = item['LyDoHuy']?.toString().trim() ?? '';
    final isPriority = item['LaUuTien'] == true || item['LaUuTien'] == 1;
    final isRevisit = item['LoaiKham'] == 'tai_kham';
    final depositNote = _depositStatusLabel(item);
    final totalMoney = _toDouble(item['TongTien']);

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [BoxShadow(color: _inkPrimary.withValues(alpha: 0.04), blurRadius: 12, offset: const Offset(0, 4))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Top strip
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.08),
              borderRadius: const BorderRadius.vertical(top: Radius.circular(19)),
            ),
            child: Row(
              children: [
                Container(width: 8, height: 8, decoration: BoxDecoration(color: color, shape: BoxShape.circle)),
                const SizedBox(width: 7),
                Text(
                  '${_statusLabel(status)} • #$maLk',
                  style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: color),
                ),
                const Spacer(),
                if (dayBadge != null) ...[
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    decoration: BoxDecoration(
                      color: dayBadge.$2.withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      dayBadge.$1,
                      style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: dayBadge.$2),
                    ),
                  ),
                  const SizedBox(width: 5),
                ],
                if (isPriority) ...[
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    decoration: BoxDecoration(color: const Color(0xFFFEF3C7), borderRadius: BorderRadius.circular(8)),
                    child: const Text('Ưu tiên', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFFB45309))),
                  ),
                  const SizedBox(width: 5),
                ],
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                  decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(8)),
                  child: Text(
                    isRevisit ? 'Tái khám' : 'Khám mới',
                    style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: _inkPrimary),
                  ),
                ),
              ],
            ),
          ),

          Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Doctor + patient
                Row(
                  children: [
                    CircleAvatar(
                      radius: 22,
                      backgroundColor: const Color(0xFFE0F2FE),
                      child: Text(_initials(docName), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5, color: _brandBlue)),
                    ),
                    const SizedBox(width: 11),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text('BS. $docName', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _inkPrimary)),
                          const SizedBox(height: 2),
                          Text(
                            '$khoaName${bnName.isNotEmpty ? ' • BN: $bnName' : ''}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 12, color: _inkMuted, fontWeight: FontWeight.w500),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      tooltip: 'Xem chi tiết',
                      onPressed: () => _showDetailSheet(item),
                      icon: const Icon(Icons.chevron_right_rounded, color: _inkMuted),
                      visualDensity: VisualDensity.compact,
                    ),
                  ],
                ),

                const SizedBox(height: 11),

                // Time / Date / Room / STT metadata box
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 9),
                  decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(13)),
                  child: Wrap(
                    spacing: 12,
                    runSpacing: 6,
                    children: [
                      _metaTag(Icons.calendar_today_rounded, _formatDate(item['Ngay']?.toString())),
                      _metaTag(Icons.schedule_rounded, _displayTimeRange(item)),
                      if ((item['TenPhong']?.toString() ?? '').isNotEmpty)
                        _metaTag(Icons.meeting_room_outlined, item['TenPhong'].toString()),
                      if (item['SoThuTu'] != null)
                        _metaTag(Icons.confirmation_number_outlined, 'STT #${item['SoThuTu']}'),
                    ],
                  ),
                ),

                if (lyDo.isNotEmpty) ...[
                  const SizedBox(height: 9),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Icon(Icons.notes_rounded, size: 14, color: _inkMuted),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          lyDo,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontSize: 12, color: _inkMuted),
                        ),
                      ),
                    ],
                  ),
                ],

                if (lyDoHuy.isNotEmpty && (status == 'cancelled' || status == 'rejected')) ...[
                  const SizedBox(height: 8),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                    decoration: BoxDecoration(color: const Color(0xFFFEF2F2), borderRadius: BorderRadius.circular(10)),
                    child: Text('Lý do hủy: $lyDoHuy', style: const TextStyle(fontSize: 11.5, color: Color(0xFFB91C1C), fontWeight: FontWeight.w600)),
                  ),
                ],

                if (isLateMissed || isDepositForfeited) ...[
                  const SizedBox(height: 8),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 9),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFEF2F2),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFFCA5A5)),
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(Icons.alarm_off_rounded, size: 17, color: Color(0xFFDC2626)),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'Trễ giờ khám • Mất tiền cọc',
                                style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: Color(0xFFB91C1C)),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                lateWarningMsg,
                                style: const TextStyle(fontSize: 11.5, color: Color(0xFF991B1B), height: 1.35, fontWeight: FontWeight.w600),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ],

                const SizedBox(height: 10),

                // Cost & Deposit row
                Row(
                  children: [
                    if (totalMoney > 0)
                      Text(
                        'DV: ${_moneyFormat.format(totalMoney)}',
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _brandBlue),
                      ),
                    if (totalMoney > 0 && depositNote.isNotEmpty) const Text(' • ', style: TextStyle(color: _inkMuted)),
                    if (depositNote.isNotEmpty)
                      Flexible(
                        child: Text(
                          depositNote,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: item['trang_thai_coc'] == 'mat_coc'
                                ? const Color(0xFFDC2626)
                                : (item['trang_thai_coc'] == 'da_coc' || item['trang_thai_coc'] == 'da_thu'
                                    ? _emerald
                                    : const Color(0xFFD97706)),
                          ),
                        ),
                      ),
                  ],
                ),

                const Padding(padding: EdgeInsets.symmetric(vertical: 10), child: Divider(height: 1, color: Color(0xFFE2E8F0))),

                // Action buttons
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    if (needsDepositPay && maLk != null)
                      FilledButton.icon(
                        onPressed: _payingDepositId == maLk ? null : () => _payDepositForAppointment(maLk),
                        icon: _payingDepositId == maLk
                            ? const SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                            : const Icon(Icons.payment_rounded, size: 16),
                        label: Text(_payingDepositId == maLk ? 'Đang mở...' : 'Thanh toán cọc', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFFEA580C),
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (canShowQr && status != 'completed')
                      FilledButton.icon(
                        onPressed: () {
                          HapticFeedback.selectionClick();
                          _showDetailSheet(item);
                        },
                        icon: const Icon(Icons.confirmation_number_rounded, size: 16),
                        label: Text(
                          item['SoThuTu'] != null ? 'Phiếu STT #${item['SoThuTu']}' : 'Phiếu khám',
                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
                        ),
                        style: FilledButton.styleFrom(
                          backgroundColor: _brandBlue,
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (isTodayActive)
                      FilledButton.icon(
                        onPressed: () {
                          HapticFeedback.lightImpact();
                          Navigator.push(context, MaterialPageRoute(builder: (_) => const LiveQueueView()));
                        },
                        icon: const Icon(Icons.radar_rounded, size: 15),
                        label: const Text('Hàng chờ', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: FilledButton.styleFrom(
                          backgroundColor: _emerald,
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (status == 'completed' && maLk != null)
                      FilledButton.icon(
                        onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => KetQuaKhamChiTietView(maLichKham: maLk))),
                        icon: const Icon(Icons.assignment_turned_in_rounded, size: 16),
                        label: const Text('Xem kết quả', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: FilledButton.styleFrom(
                          backgroundColor: _emerald,
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (canShowQr && maLk != null)
                      OutlinedButton.icon(
                        onPressed: () => _openJourneySheet(maLk),
                        icon: const Icon(Icons.route_rounded, size: 15),
                        label: const Text('Lộ trình', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _brandBlue,
                          side: const BorderSide(color: Color(0xFFCBD5E1)),
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if ((status == 'completed' || status == 'examining') && maLk != null)
                      OutlinedButton.icon(
                        onPressed: () => _openMedicalDocsSheet(maLk),
                        icon: const Icon(Icons.description_outlined, size: 15),
                        label: const Text('Giấy tờ', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _inkPrimary,
                          side: const BorderSide(color: Color(0xFFCBD5E1)),
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (status == 'completed')
                      OutlinedButton.icon(
                        onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const DanhGiaKhamView())),
                        icon: const Icon(Icons.star_outline_rounded, size: 15, color: Color(0xFFD97706)),
                        label: const Text('Đánh giá', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFFB45309))),
                        style: OutlinedButton.styleFrom(
                          side: const BorderSide(color: Color(0xFFFDE68A)),
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (canModify) ...[
                      OutlinedButton.icon(
                        onPressed: () => _openRescheduleSheet(item),
                        icon: const Icon(Icons.edit_calendar_rounded, size: 15),
                        label: const Text('Đổi lịch', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _brandBlue,
                          side: const BorderSide(color: Color(0xFFBFDBFE)),
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                      OutlinedButton.icon(
                        onPressed: () => _openCancelSheet(item),
                        icon: const Icon(Icons.close_rounded, size: 15, color: Color(0xFFDC2626)),
                        label: const Text('Hủy', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFFDC2626))),
                        style: OutlinedButton.styleFrom(
                          side: const BorderSide(color: Color(0xFFFECACA)),
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    ],
                    if (status == 'completed' || status == 'cancelled' || status == 'rejected')
                      OutlinedButton.icon(
                        onPressed: () async {
                          await Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => DatLichKhamView(
                                initialKhoaId: _toInt(item['MaKhoa']),
                                initialKhoaName: khoaName,
                              ),
                            ),
                          );
                          _controller.getMyAppointments();
                        },
                        icon: const Icon(Icons.refresh_rounded, size: 15),
                        label: const Text('Đặt lại', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _brandBlue,
                          side: const BorderSide(color: Color(0xFFBFDBFE)),
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _metaTag(IconData icon, String text) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 14, color: _brandBlue),
        const SizedBox(width: 5),
        Text(text, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _inkPrimary)),
      ],
    );
  }
}
