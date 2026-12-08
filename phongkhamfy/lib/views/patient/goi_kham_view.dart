import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/qr_code_box.dart';
import 'ho_so_nguoi_than_view.dart';

class GoiKhamView extends StatefulWidget {
  const GoiKhamView({super.key});

  @override
  State<GoiKhamView> createState() => _GoiKhamViewState();
}

class _GoiKhamViewState extends State<GoiKhamView> {
  static const _navyDark = Color(0xFF072E54);
  static const _navyMid = Color(0xFF0B557A);
  static const _tealBright = Color(0xFF0E7C94);
  static const _brandBlue = Color(0xFF0F4C81);
  static const _surfaceBg = Color(0xFFF3F6FA);
  static const _inkPrimary = Color(0xFF0F172A);
  static const _inkMuted = Color(0xFF64748B);
  static const _emerald = Color(0xFF059669);

  static const _categories = <Map<String, String>>[
    {'key': 'all', 'label': 'Tất cả'},
    {'key': 'tong_quat', 'label': 'Tổng quát'},
    {'key': 'tam_soat', 'label': 'Tầm soát'},
    {'key': 'tiem_chung', 'label': 'Tiêm chủng'},
    {'key': 'thai_san', 'label': 'Thai sản'},
  ];

  final _money = NumberFormat.currency(locale: 'vi_VN', symbol: 'đ', decimalDigits: 0);
  final _apiFmt = DateFormat('yyyy-MM-dd');

  int _tabIndex = 0; // 0: Danh mục gói khám, 1: Gói đã đăng ký
  String _catFilter = 'all';
  String _searchQuery = '';
  bool _loading = true;
  bool _submitting = false;

  List<Map<String, dynamic>> _packages = [];
  List<Map<String, dynamic>> _bookings = [];
  List<Map<String, dynamic>> _profiles = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final results = await Future.wait<dynamic>([
        HospitalApiService.get('/goi-kham'),
        HospitalApiService.get('/benhnhan/goi-kham/dang-ky'),
        HospitalApiService.get('/benhnhan/ho-so').catchError((_) => <String, dynamic>{}),
      ]);
      if (!mounted) return;
      setState(() {
        _packages = List<Map<String, dynamic>>.from(
          (results[0]['data'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
        );
        _bookings = List<Map<String, dynamic>>.from(
          (results[1]['data'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
        );
        _profiles = List<Map<String, dynamic>>.from(
          (results[2]['data'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
        );
        _loading = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() => _loading = false);
        _showSnack('Không thể tải dữ liệu gói khám: $e', isError: true);
      }
    }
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

  double _toDouble(dynamic v) => v is num ? v.toDouble() : (double.tryParse('${v ?? 0}') ?? 0);

  String _fmtDate(dynamic raw) {
    final s = raw?.toString() ?? '';
    if (s.length < 10) return s;
    final p = s.substring(0, 10).split('-');
    return p.length == 3 ? '${p[2]}/${p[1]}/${p[0]}' : s;
  }

  String _categoryLabel(String? key) {
    for (final c in _categories) {
      if (c['key'] == key) return c['label']!;
    }
    return 'Gói khám';
  }

  Color _categoryAccent(String? key) {
    switch (key) {
      case 'tam_soat':
        return const Color(0xFF0D9488);
      case 'tiem_chung':
        return const Color(0xFF7C3AED);
      case 'thai_san':
        return const Color(0xFFDB2777);
      default:
        return _brandBlue;
    }
  }

  String _bookingStatusLabel(String st) {
    switch (st) {
      case 'cho_thanh_toan':
        return 'Chờ thanh toán';
      case 'da_thanh_toan':
        return 'Đã thanh toán';
      case 'hoan_thanh':
        return 'Hoàn thành';
      case 'da_huy':
        return 'Đã hủy';
      default:
        return st;
    }
  }

  Color _bookingStatusColor(String st) {
    switch (st) {
      case 'da_thanh_toan':
      case 'hoan_thanh':
        return _emerald;
      case 'da_huy':
        return const Color(0xFFDC2626);
      default:
        return const Color(0xFFD97706);
    }
  }

  List<Map<String, dynamic>> get _filteredPackages {
    final q = _searchQuery.trim().toLowerCase();
    return _packages.where((p) {
      if (_catFilter != 'all' && p['loai_goi']?.toString() != _catFilter) return false;
      if (q.isNotEmpty) {
        final name = (p['ten_goi']?.toString() ?? '').toLowerCase();
        final desc = (p['mo_ta']?.toString() ?? '').toLowerCase();
        final code = (p['ma_goi']?.toString() ?? '').toLowerCase();
        if (!name.contains(q) && !desc.contains(q) && !code.contains(q)) return false;
      }
      return true;
    }).toList();
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // SHEETS: CHI TIẾT GÓI / ĐĂNG KÝ GÓI / VIETQR / QR CHECK-IN / HỦY GÓI
  // ═══════════════════════════════════════════════════════════════════════════
  void _showPackageDetailSheet(Map<String, dynamic> pkg) {
    final svcs = List<String>.from((pkg['danh_sach_dich_vu'] as List? ?? []).map((e) => e.toString()));
    final giaGoi = _toDouble(pkg['gia_goi']);
    final giaGoc = _toDouble(pkg['gia_goc']);
    final discountPct = (giaGoc > giaGoi && giaGoc > 0) ? (((giaGoc - giaGoi) / giaGoc) * 100).round() : 0;
    final accent = _categoryAccent(pkg['loai_goi']?.toString());

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440, maxHeight: 680),
          child: Container(
            decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.fromLTRB(20, 14, 20, 16),
                  decoration: BoxDecoration(
                    color: accent.withValues(alpha: 0.08),
                    borderRadius: const BorderRadius.vertical(top: Radius.circular(24)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)))),
                      const SizedBox(height: 12),
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                            decoration: BoxDecoration(color: accent, borderRadius: BorderRadius.circular(8)),
                            child: Text(_categoryLabel(pkg['loai_goi']?.toString()), style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700)),
                          ),
                          const SizedBox(width: 8),
                          Text(pkg['ma_goi']?.toString() ?? '', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: accent)),
                          const Spacer(),
                          if (discountPct > 0)
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(color: const Color(0xFFFEF3C7), borderRadius: BorderRadius.circular(8)),
                              child: Text('Tiết kiệm $discountPct%', style: const TextStyle(color: Color(0xFFB45309), fontSize: 11, fontWeight: FontWeight.w800)),
                            ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Text(pkg['ten_goi']?.toString() ?? '', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _inkPrimary)),
                    ],
                  ),
                ),
                Flexible(
                  child: SingleChildScrollView(
                    padding: const EdgeInsets.fromLTRB(20, 14, 20, 18),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if ((pkg['mo_ta']?.toString() ?? '').isNotEmpty) ...[
                          Text(pkg['mo_ta'].toString(), style: const TextStyle(fontSize: 13, color: _inkMuted, height: 1.45)),
                          const SizedBox(height: 14),
                        ],
                        Text('Danh mục dịch vụ trong gói (${svcs.length} hạng mục)', style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: _inkPrimary)),
                        const SizedBox(height: 8),
                        ...svcs.map((s) => Padding(
                              padding: const EdgeInsets.only(bottom: 7),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Icon(Icons.check_circle_rounded, size: 17, color: _emerald),
                                  const SizedBox(width: 8),
                                  Expanded(child: Text(s, style: const TextStyle(fontSize: 13, color: _inkPrimary, height: 1.3))),
                                ],
                              ),
                            )),
                        const SizedBox(height: 12),
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF0F9FF),
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(color: const Color(0xFFBAE6FD)),
                          ),
                          child: const Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Icon(Icons.info_outline_rounded, size: 16, color: _brandBlue),
                                  SizedBox(width: 6),
                                  Text('Lưu ý chuẩn bị trước khi đi khám', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: _brandBlue)),
                                ],
                              ),
                              SizedBox(height: 5),
                              Text(
                                '• Nhịn ăn từ 8–10 tiếng trước khi lấy máu (chỉ uống nước lọc).\n'
                                '• Mang theo CCCD/thẻ BHYT và kết quả khám cũ nếu có.\n'
                                '• Nên chọn khung giờ Buổi sáng để nhận kết quả trong ngày.',
                                style: TextStyle(fontSize: 12, color: Color(0xFF0C4A6E), height: 1.45),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.fromLTRB(20, 12, 20, 22),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.05), blurRadius: 8, offset: const Offset(0, -2))],
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            if (giaGoc > giaGoi)
                              Text(
                                _money.format(giaGoc),
                                style: const TextStyle(fontSize: 12, color: _inkMuted, decoration: TextDecoration.lineThrough),
                              ),
                            Text(_money.format(giaGoi), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: _brandBlue)),
                          ],
                        ),
                      ),
                      FilledButton(
                        onPressed: () {
                          Navigator.pop(ctx);
                          _openRegisterSheet(pkg);
                        },
                        style: FilledButton.styleFrom(
                          backgroundColor: _brandBlue,
                          padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 13),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                        ),
                        child: const Text('Đăng ký gói này', style: TextStyle(fontWeight: FontWeight.w800)),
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
  }

  Future<void> _openRegisterSheet(Map<String, dynamic> pkg) async {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final days = List.generate(14, (i) => today.add(Duration(days: i + 1)));
    DateTime pickedDate = days.first;
    String khungGio = 'Buổi sáng (07:00 - 11:30)';
    int? selectedBnId;
    for (final p in _profiles) {
      if (p['la_mac_dinh'] == 1 || p['la_mac_dinh'] == true) {
        selectedBnId = int.tryParse('${p['MaBenhNhan'] ?? ''}');
        break;
      }
    }
    selectedBnId ??= _profiles.isNotEmpty ? int.tryParse('${_profiles.first['MaBenhNhan'] ?? ''}') : null;

    final noteCtrl = TextEditingController();
    const wd = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];

    final confirmed = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440, maxHeight: 710),
            child: Container(
              margin: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
              decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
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
                              width: 40,
                              height: 40,
                              decoration: BoxDecoration(color: const Color(0xFFE0F2FE), borderRadius: BorderRadius.circular(12)),
                              child: const Icon(Icons.health_and_safety_rounded, color: _brandBlue, size: 22),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(pkg['ten_goi']?.toString() ?? '', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                                  Text('Chi phí trọn gói: ${_money.format(_toDouble(pkg['gia_goi']))}', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _brandBlue)),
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
                      padding: const EdgeInsets.fromLTRB(18, 14, 18, 16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (_profiles.isNotEmpty) ...[
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                const Text('1. Người đi khám:', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _inkPrimary)),
                                TextButton(
                                  onPressed: () async {
                                    await Navigator.push(context, MaterialPageRoute(builder: (_) => const HoSoNguoiThanView()));
                                    await _load();
                                    if (ctx.mounted) setS(() {});
                                  },
                                  style: TextButton.styleFrom(visualDensity: VisualDensity.compact, padding: EdgeInsets.zero),
                                  child: const Text('+ Thêm người thân', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _brandBlue)),
                                ),
                              ],
                            ),
                            const SizedBox(height: 6),
                            Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              children: _profiles.map((p) {
                                final id = int.tryParse('${p['MaBenhNhan'] ?? ''}');
                                final name = '${p['ho'] ?? ''} ${p['ten'] ?? ''}'.trim();
                                final rel = (p['quan_he'] ?? p['moi_quan_he'])?.toString() ?? '';
                                final picked = selectedBnId == id;
                                return GestureDetector(
                                  onTap: () => setS(() => selectedBnId = id),
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                                    decoration: BoxDecoration(
                                      color: picked ? _brandBlue : _surfaceBg,
                                      borderRadius: BorderRadius.circular(12),
                                      border: Border.all(color: picked ? _brandBlue : const Color(0xFFE2E8F0)),
                                    ),
                                    child: Text(
                                      rel.isNotEmpty ? '$name ($rel)' : name,
                                      style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: picked ? Colors.white : _inkPrimary),
                                    ),
                                  ),
                                );
                              }).toList(),
                            ),
                            const SizedBox(height: 16),
                          ],
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              const Text('2. Ngày khám dự kiến:', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _inkPrimary)),
                              TextButton.icon(
                                onPressed: () async {
                                  final d = await showDatePicker(
                                    context: ctx,
                                    initialDate: pickedDate,
                                    firstDate: today,
                                    lastDate: today.add(const Duration(days: 90)),
                                  );
                                  if (d != null) setS(() => pickedDate = d);
                                },
                                icon: const Icon(Icons.calendar_month_outlined, size: 15),
                                label: Text(DateFormat('dd/MM/yyyy').format(pickedDate), style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                                style: TextButton.styleFrom(visualDensity: VisualDensity.compact, padding: EdgeInsets.zero, foregroundColor: _brandBlue),
                              ),
                            ],
                          ),
                          const SizedBox(height: 6),
                          SizedBox(
                            height: 64,
                            child: ListView.builder(
                              scrollDirection: Axis.horizontal,
                              itemCount: days.length,
                              itemBuilder: (_, i) {
                                final d = days[i];
                                final picked = _apiFmt.format(d) == _apiFmt.format(pickedDate);
                                return GestureDetector(
                                  onTap: () => setS(() => pickedDate = d),
                                  child: Container(
                                    width: 56,
                                    margin: const EdgeInsets.only(right: 8),
                                    decoration: BoxDecoration(
                                      color: picked ? _brandBlue : Colors.white,
                                      borderRadius: BorderRadius.circular(13),
                                      border: Border.all(color: picked ? _brandBlue : const Color(0xFFCBD5E1)),
                                    ),
                                    child: Column(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        Text(wd[d.weekday - 1], style: TextStyle(fontSize: 10.5, color: picked ? Colors.white70 : _inkMuted)),
                                        const SizedBox(height: 2),
                                        Text('${d.day}/${d.month}', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: picked ? Colors.white : _inkPrimary)),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
                          const SizedBox(height: 16),
                          const Text('3. Khung giờ dự kiến:', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _inkPrimary)),
                          const SizedBox(height: 8),
                          Row(
                            children: [
                              Expanded(
                                child: _shiftChoice(
                                  title: 'Buổi sáng',
                                  sub: '07:00 - 11:30',
                                  selected: khungGio.startsWith('Buổi sáng'),
                                  onTap: () => setS(() => khungGio = 'Buổi sáng (07:00 - 11:30)'),
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: _shiftChoice(
                                  title: 'Buổi chiều',
                                  sub: '13:30 - 17:00',
                                  selected: khungGio.startsWith('Buổi chiều'),
                                  onTap: () => setS(() => khungGio = 'Buổi chiều (13:30 - 17:00)'),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 14),
                          const Text('4. Ghi chú / Yêu cầu thêm (tùy chọn):', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _inkPrimary)),
                          const SizedBox(height: 8),
                          TextField(
                            controller: noteCtrl,
                            maxLines: 2,
                            maxLength: 180,
                            decoration: InputDecoration(
                              hintText: 'VD: Đang uống thuốc huyết áp, cần xuất hóa đơn công ty...',
                              hintStyle: const TextStyle(fontSize: 12.5, color: _inkMuted),
                              filled: true,
                              fillColor: _surfaceBg,
                              border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.fromLTRB(18, 10, 18, 20),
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
                            child: const Text('Hủy', style: TextStyle(fontWeight: FontWeight.w700, color: _inkPrimary)),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          flex: 2,
                          child: FilledButton(
                            onPressed: () => Navigator.pop(ctx, true),
                            style: FilledButton.styleFrom(
                              backgroundColor: _brandBlue,
                              padding: const EdgeInsets.symmetric(vertical: 13),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                            ),
                            child: const Text('Xác nhận đăng ký', style: TextStyle(fontWeight: FontWeight.w800)),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );

    final note = noteCtrl.text.trim();
    noteCtrl.dispose();

    if (confirmed == true && !_submitting) {
      setState(() => _submitting = true);
      try {
        final res = await HospitalApiService.post('/benhnhan/goi-kham/dang-ky', {
          'goi_kham_id': pkg['id'],
          if (selectedBnId != null) 'ma_benh_nhan': selectedBnId,
          'ngay_kham_du_kien': _apiFmt.format(pickedDate),
          'khung_gio': khungGio,
          if (note.isNotEmpty) 'ghi_chu': note,
        });
        if (!mounted) return;
        if (res['success'] == true) {
          _showSnack(res['message']?.toString() ?? 'Đăng ký gói khám thành công', isSuccess: true);
          await _load();
          if (mounted) setState(() => _tabIndex = 1);
        } else {
          _showSnack(res['message']?.toString() ?? 'Không thể đăng ký gói khám', isError: true);
        }
      } catch (e) {
        _showSnack(e.toString().replaceFirst('Exception: ', ''), isError: true);
      } finally {
        if (mounted) setState(() => _submitting = false);
      }
    }
  }

  Widget _shiftChoice({required String title, required String sub, required bool selected, required VoidCallback onTap}) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: selected ? const Color(0xFFF0F9FF) : _surfaceBg,
          borderRadius: BorderRadius.circular(13),
          border: Border.all(color: selected ? _brandBlue : const Color(0xFFE2E8F0), width: selected ? 1.5 : 1),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: selected ? _brandBlue : _inkPrimary)),
            const SizedBox(height: 2),
            Text(sub, style: const TextStyle(fontSize: 11.5, color: _inkMuted)),
          ],
        ),
      ),
    );
  }

  Future<void> _showVietQrSheet(int maHoaDon, String tenGoi) async {
    try {
      final res = await HospitalApiService.post('/benhnhan/vietqr/tao-ma', {'ma_hoa_don': maHoaDon});
      if (!mounted) return;
      if (res['success'] != true || res['data'] is! Map) {
        _showSnack(res['message']?.toString() ?? 'Không tạo được mã VietQR', isError: true);
        return;
      }
      final d = Map<String, dynamic>.from(res['data'] as Map);
      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        backgroundColor: Colors.transparent,
        builder: (ctx) => Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440),
            child: Container(
              margin: const EdgeInsets.fromLTRB(14, 20, 14, 20),
              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(24)),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
                    decoration: const BoxDecoration(
                      gradient: LinearGradient(colors: [_navyDark, _tealBright]),
                      borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                    ),
                    child: Column(
                      children: [
                        const Text('Chuyển khoản nhanh VietQR', style: TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 3),
                        Text('$tenGoi • Hóa đơn #$maHoaDon', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(color: Colors.white70, fontSize: 12)),
                      ],
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(20, 18, 20, 20),
                    child: Column(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: _surfaceBg,
                            borderRadius: BorderRadius.circular(18),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: QrCodeBox(data: d['qr_payload'].toString(), size: 180),
                        ),
                        const SizedBox(height: 14),
                        _infoRow('Ngân hàng', '${d['bank_id'] ?? ''} • ${d['account_no'] ?? ''}'),
                        _infoRow('Chủ tài khoản', '${d['account_name'] ?? ''}'),
                        _infoRow('Số tiền', _money.format(_toDouble(d['amount'])), valueColor: _brandBlue),
                        _infoRow('Nội dung CK', '${d['transfer_content'] ?? ''}'),
                        const SizedBox(height: 16),
                        SizedBox(
                          width: double.infinity,
                          child: FilledButton(
                            onPressed: () => Navigator.pop(ctx),
                            style: FilledButton.styleFrom(
                              backgroundColor: _brandBlue,
                              padding: const EdgeInsets.symmetric(vertical: 13),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                            ),
                            child: const Text('Đóng', style: TextStyle(fontWeight: FontWeight.w700)),
                          ),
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
    } catch (e) {
      _showSnack('Lỗi tạo VietQR: $e', isError: true);
    }
  }

  void _showCheckInQrSheet(Map<String, dynamic> b) {
    final qr = b['MaQR']?.toString() ?? 'MEDICORE:GOI:${b['id']}';
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Container(
            margin: const EdgeInsets.fromLTRB(14, 20, 14, 20),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(24)),
            padding: const EdgeInsets.fromLTRB(20, 18, 20, 22),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text('Mã QR Gói khám #${b['id']}', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                const SizedBox(height: 4),
                Text(b['ten_goi']?.toString() ?? '', textAlign: TextAlign.center, style: const TextStyle(fontSize: 12.5, color: _inkMuted)),
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(18), border: Border.all(color: const Color(0xFFE2E8F0))),
                  child: Column(
                    children: [
                      QrCodeBox(data: qr, size: 175),
                      const SizedBox(height: 8),
                      SelectableText(qr, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: _brandBlue)),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  'BN: ${b['TenBenhNhan'] ?? ''} • Ngày dự kiến: ${_fmtDate(b['ngay_kham_du_kien'])}',
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _inkPrimary),
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: FilledButton(
                    onPressed: () => Navigator.pop(ctx),
                    style: FilledButton.styleFrom(backgroundColor: _brandBlue, padding: const EdgeInsets.symmetric(vertical: 13), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14))),
                    child: const Text('Đóng', style: TextStyle(fontWeight: FontWeight.w700)),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _confirmCancelBooking(Map<String, dynamic> b) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: Text('Hủy đăng ký gói #${b['id']}?', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800)),
        content: const Text(
          'Hủy đăng ký sẽ đồng thời hủy hóa đơn chờ thanh toán liên quan để không phát sinh công nợ tại quầy Thu ngân.',
          style: TextStyle(fontSize: 13, height: 1.45),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Giữ lại')),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFFDC2626)),
            child: const Text('Xác nhận hủy'),
          ),
        ],
      ),
    );
    if (ok == true) {
      try {
        final res = await HospitalApiService.post('/benhnhan/goi-kham/dang-ky/${b['id']}/huy', {});
        if (!mounted) return;
        if (res['success'] == true) {
          _showSnack(res['message']?.toString() ?? 'Đã hủy đăng ký gói khám', isSuccess: true);
          await _load();
        } else {
          _showSnack(res['message']?.toString() ?? 'Không thể hủy đăng ký', isError: true);
        }
      } catch (e) {
        _showSnack(e.toString().replaceFirst('Exception: ', ''), isError: true);
      }
    }
  }

  Widget _infoRow(String label, String value, {Color? valueColor}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          SizedBox(width: 110, child: Text(label, style: const TextStyle(fontSize: 12.5, color: _inkMuted))),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: valueColor ?? _inkPrimary),
            ),
          ),
        ],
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
            child: Column(
              children: [
                _buildHeader(),
                Expanded(
                  child: _loading
                      ? const Center(child: CircularProgressIndicator(color: _brandBlue))
                      : (_tabIndex == 0 ? _buildCatalogTab() : _buildMyBookingsTab()),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader() {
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
          padding: const EdgeInsets.fromLTRB(8, 8, 12, 16),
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
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Gói khám sức khỏe', style: TextStyle(color: Colors.white, fontSize: 17.5, fontWeight: FontWeight.w800)),
                        Text('Tổng quát • Tầm soát • Tiêm chủng • Thai sản', style: TextStyle(color: Colors.white70, fontSize: 11.5)),
                      ],
                    ),
                  ),
                  IconButton(
                    onPressed: _load,
                    icon: const Icon(Icons.refresh_rounded, color: Colors.white, size: 22),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Container(
                margin: const EdgeInsets.symmetric(horizontal: 8),
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: _segmentBtn('Danh mục gói (${_packages.length})', _tabIndex == 0, () => setState(() => _tabIndex = 0)),
                    ),
                    Expanded(
                      child: _segmentBtn('Đã đăng ký (${_bookings.length})', _tabIndex == 1, () => setState(() => _tabIndex = 1)),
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

  Widget _segmentBtn(String label, bool active, VoidCallback onTap) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: const EdgeInsets.symmetric(vertical: 9),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: active ? Colors.white : Colors.transparent,
          borderRadius: BorderRadius.circular(11),
        ),
        child: Text(
          label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: active ? _navyDark : Colors.white),
        ),
      ),
    );
  }

  // ───────────────────────────────────────────────────────────────────────────
  // TAB 0: DANH MỤC GÓI KHÁM
  // ───────────────────────────────────────────────────────────────────────────
  Widget _buildCatalogTab() {
    final list = _filteredPackages;
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 6),
          child: Column(
            children: [
              TextField(
                onChanged: (v) => setState(() => _searchQuery = v),
                decoration: InputDecoration(
                  hintText: 'Tìm gói khám tổng quát, tim mạch, tiêm chủng...',
                  hintStyle: const TextStyle(fontSize: 12.5, color: _inkMuted),
                  prefixIcon: const Icon(Icons.search_rounded, size: 19, color: _inkMuted),
                  isDense: true,
                  filled: true,
                  fillColor: Colors.white,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
                  enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
                ),
              ),
              const SizedBox(height: 10),
              SizedBox(
                height: 36,
                child: ListView.separated(
                  scrollDirection: Axis.horizontal,
                  itemCount: _categories.length,
                  separatorBuilder: (_, _) => const SizedBox(width: 7),
                  itemBuilder: (_, i) {
                    final cat = _categories[i];
                    final active = _catFilter == cat['key'];
                    return GestureDetector(
                      onTap: () => setState(() => _catFilter = cat['key']!),
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 13),
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          color: active ? _brandBlue : Colors.white,
                          borderRadius: BorderRadius.circular(20),
                          border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
                        ),
                        child: Text(
                          cat['label']!,
                          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : _inkPrimary),
                        ),
                      ),
                    );
                  },
                ),
              ),
            ],
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            color: _brandBlue,
            onRefresh: _load,
            child: list.isEmpty
                ? ListView(
                    children: const [
                      SizedBox(height: 60),
                      Center(child: Text('Không tìm thấy gói khám phù hợp.', style: TextStyle(color: _inkMuted))),
                    ],
                  )
                : ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 10, 16, 28),
                    itemCount: list.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 14),
                    itemBuilder: (_, i) => _buildPackageCard(list[i]),
                  ),
          ),
        ),
      ],
    );
  }

  Widget _buildPackageCard(Map<String, dynamic> p) {
    final svcs = List<String>.from((p['danh_sach_dich_vu'] as List? ?? []).map((e) => e.toString()));
    final giaGoi = _toDouble(p['gia_goi']);
    final giaGoc = _toDouble(p['gia_goc']);
    final discountPct = (giaGoc > giaGoi && giaGoc > 0) ? (((giaGoc - giaGoi) / giaGoc) * 100).round() : 0;
    final accent = _categoryAccent(p['loai_goi']?.toString());

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [BoxShadow(color: _inkPrimary.withValues(alpha: 0.045), blurRadius: 12, offset: const Offset(0, 4))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(
              color: accent.withValues(alpha: 0.08),
              borderRadius: const BorderRadius.vertical(top: Radius.circular(19)),
            ),
            child: Row(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(color: accent, borderRadius: BorderRadius.circular(8)),
                  child: Text(_categoryLabel(p['loai_goi']?.toString()), style: const TextStyle(color: Colors.white, fontSize: 10.5, fontWeight: FontWeight.w800)),
                ),
                const SizedBox(width: 8),
                Text(p['ma_goi']?.toString() ?? '', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: accent)),
                const Spacer(),
                if (discountPct > 0)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(color: const Color(0xFFFEF3C7), borderRadius: BorderRadius.circular(8)),
                    child: Text('Tiết kiệm $discountPct%', style: const TextStyle(color: Color(0xFFB45309), fontSize: 10.5, fontWeight: FontWeight.w800)),
                  ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(15),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(p['ten_goi']?.toString() ?? '', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: _inkPrimary)),
                if ((p['mo_ta']?.toString() ?? '').isNotEmpty) ...[
                  const SizedBox(height: 5),
                  Text(p['mo_ta'].toString(), maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, color: _inkMuted, height: 1.4)),
                ],
                if (svcs.isNotEmpty) ...[
                  const SizedBox(height: 11),
                  Wrap(
                    spacing: 6,
                    runSpacing: 6,
                    children: [
                      ...svcs.take(4).map((s) => Container(
                            padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
                            decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(9)),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(Icons.check_rounded, size: 13, color: _emerald),
                                const SizedBox(width: 4),
                                Flexible(child: Text(s, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w600, color: _inkPrimary))),
                              ],
                            ),
                          )),
                      if (svcs.length > 4)
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
                          decoration: BoxDecoration(color: const Color(0xFFE0F2FE), borderRadius: BorderRadius.circular(9)),
                          child: Text('+${svcs.length - 4} hạng mục', style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: _brandBlue)),
                        ),
                    ],
                  ),
                ],
                const Padding(padding: EdgeInsets.symmetric(vertical: 12), child: Divider(height: 1, color: Color(0xFFE2E8F0))),
                Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (giaGoc > giaGoi)
                            Text(
                              _money.format(giaGoc),
                              style: const TextStyle(fontSize: 12, color: _inkMuted, decoration: TextDecoration.lineThrough),
                            ),
                          Text(
                            _money.format(giaGoi),
                            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: _brandBlue, fontFeatures: [FontFeature.tabularFigures()]),
                          ),
                        ],
                      ),
                    ),
                    OutlinedButton(
                      onPressed: () => _showPackageDetailSheet(p),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: _brandBlue,
                        side: const BorderSide(color: Color(0xFFBFDBFE)),
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        visualDensity: VisualDensity.compact,
                      ),
                      child: const Text('Chi tiết', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                    ),
                    const SizedBox(width: 8),
                    FilledButton(
                      onPressed: _submitting ? null : () => _openRegisterSheet(p),
                      style: FilledButton.styleFrom(
                        backgroundColor: _brandBlue,
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        visualDensity: VisualDensity.compact,
                      ),
                      child: const Text('Đăng ký', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800)),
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

  // ───────────────────────────────────────────────────────────────────────────
  // TAB 1: GÓI ĐÃ ĐĂNG KÝ
  // ───────────────────────────────────────────────────────────────────────────
  Widget _buildMyBookingsTab() {
    if (_bookings.isEmpty) {
      return RefreshIndicator(
        color: _brandBlue,
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.symmetric(horizontal: 24),
          children: [
            const SizedBox(height: 64),
            Container(
              width: 72,
              height: 72,
              decoration: const BoxDecoration(color: Color(0xFFE0F2FE), shape: BoxShape.circle),
              child: const Icon(Icons.health_and_safety_outlined, size: 34, color: _brandBlue),
            ),
            const SizedBox(height: 14),
            const Text('Bạn chưa đăng ký gói khám nào', textAlign: TextAlign.center, style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
            const SizedBox(height: 6),
            const Text('Khám phá các gói khám tổng quát, tầm soát và tiêm chủng tiết kiệm đến 22%.', textAlign: TextAlign.center, style: TextStyle(fontSize: 12.5, color: _inkMuted)),
            const SizedBox(height: 16),
            Center(
              child: FilledButton(
                onPressed: () => setState(() => _tabIndex = 0),
                style: FilledButton.styleFrom(backgroundColor: _brandBlue, padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 12), shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14))),
                child: const Text('Xem danh mục gói khám', style: TextStyle(fontWeight: FontWeight.w700)),
              ),
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      color: _brandBlue,
      onRefresh: _load,
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
        itemCount: _bookings.length,
        separatorBuilder: (_, _) => const SizedBox(height: 12),
        itemBuilder: (_, i) => _buildBookingCard(_bookings[i]),
      ),
    );
  }

  Widget _buildBookingCard(Map<String, dynamic> b) {
    final st = b['trang_thai']?.toString() ?? '';
    final stColor = _bookingStatusColor(st);
    final maHd = int.tryParse('${b['MaHoaDon'] ?? ''}');
    final ghiChu = b['ghi_chu']?.toString().trim() ?? '';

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
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(
              color: stColor.withValues(alpha: 0.09),
              borderRadius: const BorderRadius.vertical(top: Radius.circular(19)),
            ),
            child: Row(
              children: [
                Container(width: 8, height: 8, decoration: BoxDecoration(color: stColor, shape: BoxShape.circle)),
                const SizedBox(width: 7),
                Text('${_bookingStatusLabel(st)} • #${b['id']}', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: stColor)),
                const Spacer(),
                if (maHd != null)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                    decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(8)),
                    child: Text('HĐ #$maHd', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _inkPrimary)),
                  ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(b['ten_goi']?.toString() ?? '', style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                const SizedBox(height: 6),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 9),
                  decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(12)),
                  child: Wrap(
                    spacing: 12,
                    runSpacing: 5,
                    children: [
                      _metaTag(Icons.person_outline_rounded, b['TenBenhNhan']?.toString() ?? 'Bệnh nhân'),
                      _metaTag(Icons.calendar_today_rounded, _fmtDate(b['ngay_kham_du_kien'])),
                    ],
                  ),
                ),
                if (ghiChu.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text('Ghi chú: $ghiChu', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                ],
                const SizedBox(height: 10),
                Row(
                  children: [
                    const Text('Tổng chi phí:', style: TextStyle(fontSize: 12.5, color: _inkMuted)),
                    const SizedBox(width: 6),
                    Text(
                      _money.format(_toDouble(b['tong_tien'])),
                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w900, color: _brandBlue, fontFeatures: [FontFeature.tabularFigures()]),
                    ),
                  ],
                ),
                const Padding(padding: EdgeInsets.symmetric(vertical: 10), child: Divider(height: 1, color: Color(0xFFE2E8F0))),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    if (st == 'cho_thanh_toan' && maHd != null)
                      FilledButton.icon(
                        onPressed: () => _showVietQrSheet(maHd, b['ten_goi']?.toString() ?? 'Gói khám'),
                        icon: const Icon(Icons.qr_code_2_rounded, size: 16),
                        label: const Text('Thanh toán VietQR', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFFEA580C),
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (st != 'da_huy')
                      OutlinedButton.icon(
                        onPressed: () => _showCheckInQrSheet(b),
                        icon: const Icon(Icons.qr_code_scanner_rounded, size: 15),
                        label: const Text('Mã QR gói', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _brandBlue,
                          side: const BorderSide(color: Color(0xFFBFDBFE)),
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (st == 'cho_thanh_toan')
                      OutlinedButton.icon(
                        onPressed: () => _confirmCancelBooking(b),
                        icon: const Icon(Icons.close_rounded, size: 15, color: Color(0xFFDC2626)),
                        label: const Text('Hủy', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFFDC2626))),
                        style: OutlinedButton.styleFrom(
                          side: const BorderSide(color: Color(0xFFFECACA)),
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (st == 'da_huy' || st == 'hoan_thanh')
                      OutlinedButton.icon(
                        onPressed: () => setState(() => _tabIndex = 0),
                        icon: const Icon(Icons.refresh_rounded, size: 15),
                        label: const Text('Đăng ký lại', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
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
