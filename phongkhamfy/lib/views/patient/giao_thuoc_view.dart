import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';

class GiaoThuocView extends StatefulWidget {
  const GiaoThuocView({super.key});

  @override
  State<GiaoThuocView> createState() => _GiaoThuocViewState();
}

class _GiaoThuocViewState extends State<GiaoThuocView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  final NumberFormat _moneyFormat = NumberFormat('#,###', 'vi_VN');
  final DateFormat _dateFormat = DateFormat('dd/MM/yyyy');
  final TextEditingController _searchCtrl = TextEditingController();

  bool _loading = true;
  String? _error;
  String _filter = 'all'; // all | unregistered | active | done
  String _query = '';
  List<Map<String, dynamic>> _items = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  String _formatDate(dynamic raw) {
    final dt = DateTime.tryParse(raw?.toString() ?? '');
    return dt != null ? _dateFormat.format(dt) : (raw?.toString() ?? '—');
  }

  String _vnd(dynamic v) {
    final n = v is num ? v.toDouble() : (double.tryParse(v?.toString() ?? '0') ?? 0);
    return '${_moneyFormat.format(n.round())} đ';
  }

  bool _isDispensed(Map<String, dynamic> dt) {
    if (dt['da_cap_phat'] == true) return true;
    final st = (dt['trang_thai_don']?.toString() ?? '').toLowerCase();
    return st == 'da_phat' || st == 'da_cap_phat';
  }

  bool _isDone(Map<String, dynamic> dt) {
    final deliv = (dt['trang_thai_giao']?.toString() ?? '').toLowerCase();
    return deliv == 'da_nhan' || _isDispensed(dt);
  }

  bool _isEditable(Map<String, dynamic> dt) {
    if (dt.containsKey('co_the_cap_nhat') && dt['co_the_cap_nhat'] is bool) {
      return dt['co_the_cap_nhat'] as bool;
    }
    if (_isDispensed(dt)) return false;
    final deliv = (dt['trang_thai_giao']?.toString() ?? '').toLowerCase();
    return !['dang_soan', 'san_sang_tai_quay', 'dang_giao', 'da_nhan']
        .contains(deliv);
  }

  int _stepIndex(Map<String, dynamic> dt) {
    if (_isDone(dt)) return 4;
    switch ((dt['trang_thai_giao']?.toString() ?? '').toLowerCase()) {
      case 'cho_soan':
        return 1;
      case 'dang_soan':
        return 2;
      case 'san_sang_tai_quay':
      case 'dang_giao':
        return 3;
      case 'da_nhan':
        return 4;
      default:
        return 0;
    }
  }

  ({String label, Color color, Color bg}) _statusMeta(Map<String, dynamic> dt) {
    final deliv = (dt['trang_thai_giao']?.toString() ?? '').toLowerCase();
    if (deliv == 'da_nhan') {
      return (
        label: 'Đã nhận thuốc',
        color: const Color(0xFF0F766E),
        bg: const Color(0xFFCCFBF1),
      );
    }
    if (_isDispensed(dt)) {
      return (
        label: 'Đã cấp phát tại quầy',
        color: const Color(0xFF0F766E),
        bg: const Color(0xFFCCFBF1),
      );
    }
    switch (deliv) {
      case 'cho_soan':
        return (
          label: 'Nhà thuốc tiếp nhận',
          color: const Color(0xFFB45309),
          bg: const Color(0xFFFEF3C7),
        );
      case 'dang_soan':
        return (
          label: 'Dược sĩ đang soạn',
          color: const Color(0xFF0369A1),
          bg: const Color(0xFFE0F2FE),
        );
      case 'san_sang_tai_quay':
        return (
          label: 'Sẵn sàng tại quầy',
          color: const Color(0xFF0F766E),
          bg: const Color(0xFFCCFBF1),
        );
      case 'dang_giao':
        return (
          label: 'Đang giao tận nhà',
          color: const Color(0xFF1D4ED8),
          bg: const Color(0xFFDBEAFE),
        );
      default:
        return (
          label: 'Chưa đăng ký nhận',
          color: const Color(0xFF475569),
          bg: const Color(0xFFE2E8F0),
        );
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await HospitalApiService.get('/benhnhan/don-thuoc-giao-nhan');
      if (!mounted) return;
      if (res['success'] == true) {
        setState(() {
          _items = (res['data'] as List? ?? [])
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _loading = false;
        });
        return;
      }
      throw Exception(res['message'] ?? 'Không tải được danh sách đơn thuốc');
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString().replaceFirst('Exception: ', '');
        _loading = false;
      });
    }
  }

  InputDecoration _fieldDecor(String label, {String? hint}) {
    return InputDecoration(
      labelText: label,
      hintText: hint,
      labelStyle: const TextStyle(fontSize: 13, color: _muted),
      hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
      filled: true,
      fillColor: _bg,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Color(0xFFD9E2EC)),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Color(0xFFD9E2EC)),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: _brandBlue, width: 1.5),
      ),
    );
  }

  void _showMedDetailSheet(Map<String, dynamic> dt) {
    final meds = (dt['DanhSachThuoc'] as List? ?? [])
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    final st = _statusMeta(dt);
    final doctor = (dt['TenBacSi']?.toString() ?? '').trim();
    final dept = (dt['ChuyenKhoa']?.toString() ?? '').trim();

    showModalBottomSheet<void>(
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
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.fromLTRB(20, 12, 20, 16),
                    decoration: const BoxDecoration(
                      gradient: LinearGradient(
                        colors: [_brandDark, _brandBlue, _brandTeal],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      borderRadius:
                          BorderRadius.vertical(top: Radius.circular(24)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Center(
                          child: Container(
                            width: 40,
                            height: 4,
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.35),
                              borderRadius: BorderRadius.circular(4),
                            ),
                          ),
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'Đơn thuốc #DT${dt['MaDonThuoc']}',
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    '${dt['TenBenhNhan'] ?? ''} • ${_formatDate(dt['NgayKe'])}',
                                    style: const TextStyle(
                                        color: Colors.white70, fontSize: 12),
                                  ),
                                ],
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 10, vertical: 4),
                              decoration: BoxDecoration(
                                color: st.bg,
                                borderRadius: BorderRadius.circular(14),
                              ),
                              child: Text(
                                st.label,
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w800,
                                  color: st.color,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  Flexible(
                    child: SingleChildScrollView(
                      padding: const EdgeInsets.fromLTRB(20, 16, 20, 20),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (doctor.isNotEmpty) ...[
                            Text(
                              'Bác sĩ kê đơn: BS. $doctor${dept.isNotEmpty ? ' • $dept' : ''}',
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: _ink,
                              ),
                            ),
                            const SizedBox(height: 12),
                          ],
                          Text(
                            'Danh sách thuốc (${meds.length} loại)',
                            style: const TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w800,
                              color: _ink,
                            ),
                          ),
                          const SizedBox(height: 8),
                          if (meds.isEmpty)
                            const Text('Chưa có chi tiết thuốc trong đơn.',
                                style: TextStyle(fontSize: 13, color: _muted))
                          else
                            ...meds.map((m) => Container(
                                  margin: const EdgeInsets.only(bottom: 8),
                                  padding: const EdgeInsets.all(12),
                                  decoration: BoxDecoration(
                                    color: _bg,
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  child: Row(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      const Icon(Icons.medication_rounded,
                                          size: 18, color: _brandTeal),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment:
                                              CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              m['TenThuoc']?.toString() ??
                                                  'Thuốc',
                                              style: const TextStyle(
                                                fontSize: 13.5,
                                                fontWeight: FontWeight.w800,
                                                color: _ink,
                                              ),
                                            ),
                                            if ((m['LieuDung']?.toString() ??
                                                    '')
                                                .isNotEmpty)
                                              Text(
                                                'Liều dùng: ${m['LieuDung']}',
                                                style: const TextStyle(
                                                    fontSize: 12,
                                                    color: _muted),
                                              ),
                                          ],
                                        ),
                                      ),
                                      Text(
                                        '${m['SoLuong'] ?? 1} ${m['DonViTinh'] ?? ''}',
                                        style: const TextStyle(
                                          fontSize: 12.5,
                                          fontWeight: FontWeight.w800,
                                          color: _brandBlue,
                                        ),
                                      ),
                                    ],
                                  ),
                                )),
                          const SizedBox(height: 12),
                          SizedBox(
                            width: double.infinity,
                            child: FilledButton(
                              onPressed: () => Navigator.pop(ctx),
                              style: FilledButton.styleFrom(
                                backgroundColor: _brandBlue,
                                padding:
                                    const EdgeInsets.symmetric(vertical: 12),
                                shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12)),
                              ),
                              child: const Text('Đóng'),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _openDeliverySheet(Map<String, dynamic> dt) async {
    String mode = (dt['hinh_thuc']?.toString() ?? '').isNotEmpty
        ? dt['hinh_thuc'].toString()
        : 'giao_tan_nha';
    final addrCtrl = TextEditingController(
      text: (dt['dia_chi_giao']?.toString() ?? '').isNotEmpty
          ? dt['dia_chi_giao'].toString()
          : (dt['DiaChiMacDinh']?.toString() ?? ''),
    );
    final phoneCtrl = TextEditingController(
      text: (dt['sdt_nhan']?.toString() ?? '').isNotEmpty
          ? dt['sdt_nhan'].toString()
          : (dt['SdtMacDinh']?.toString() ?? ''),
    );
    final noteCtrl = TextEditingController(
      text: dt['ghi_chu']?.toString() ?? '',
    );
    bool submitting = false;
    String? formError;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
          padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Container(
                margin: const EdgeInsets.only(top: 40),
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
                        Text(
                          'Nhận thuốc Đơn #DT${dt['MaDonThuoc']}',
                          style: const TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w800,
                            color: _ink,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          '${dt['TenBenhNhan'] ?? ''} • ${dt['SoLoaiThuoc'] ?? 0} loại thuốc',
                          style: const TextStyle(fontSize: 12.5, color: _muted),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          'Chọn hình thức nhận thuốc',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: _muted,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Expanded(
                              child: _deliveryModeCard(
                                title: 'Giao tận nhà',
                                subtitle: 'Phí 25.000 đ',
                                icon: Icons.local_shipping_rounded,
                                selected: mode == 'giao_tan_nha',
                                onTap: () => setModalState(() {
                                  mode = 'giao_tan_nha';
                                  formError = null;
                                }),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: _deliveryModeCard(
                                title: 'Nhận tại Quầy',
                                subtitle: 'Miễn phí (Quầy 1)',
                                icon: Icons.storefront_rounded,
                                selected: mode == 'nhan_tai_quay',
                                onTap: () => setModalState(() {
                                  mode = 'nhan_tai_quay';
                                  formError = null;
                                }),
                              ),
                            ),
                          ],
                        ),
                        if (mode == 'giao_tan_nha') ...[
                          const SizedBox(height: 14),
                          TextField(
                            controller: addrCtrl,
                            maxLines: 2,
                            onChanged: (_) =>
                                setModalState(() => formError = null),
                            decoration: _fieldDecor(
                              'Địa chỉ giao hàng *',
                              hint: 'Số nhà, đường, phường/xã, quận/huyện...',
                            ),
                          ),
                          const SizedBox(height: 12),
                          TextField(
                            controller: phoneCtrl,
                            keyboardType: TextInputType.phone,
                            onChanged: (_) =>
                                setModalState(() => formError = null),
                            decoration: _fieldDecor(
                              'SĐT người nhận *',
                              hint: 'VD: 0901234567',
                            ),
                          ),
                        ] else ...[
                          const SizedBox(height: 12),
                          Container(
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: const Color(0xFFEFF6FF),
                              borderRadius: BorderRadius.circular(12),
                              border:
                                  Border.all(color: const Color(0xFFBFDBFE)),
                            ),
                            child: const Row(
                              children: [
                                Icon(Icons.info_outline_rounded,
                                    size: 18, color: _brandBlue),
                                SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    'Dược sĩ sẽ soạn sẵn đơn thuốc tại Quầy Nhà Thuốc số 1. Bạn xuất trình mã đơn #DT để nhận ngay không cần chờ.',
                                    style: TextStyle(
                                        fontSize: 12, color: _brandDark),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                        const SizedBox(height: 12),
                        TextField(
                          controller: noteCtrl,
                          decoration: _fieldDecor(
                            'Ghi chú cho Nhà thuốc / Shipper',
                            hint: 'VD: Giao giờ hành chính, gọi trước khi đến',
                          ),
                        ),
                        if (formError != null) ...[
                          const SizedBox(height: 10),
                          Text(
                            formError!,
                            style: const TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: Color(0xFFDC2626),
                            ),
                          ),
                        ],
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: submitting
                                    ? null
                                    : () => Navigator.pop(ctx),
                                style: OutlinedButton.styleFrom(
                                  padding:
                                      const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12)),
                                ),
                                child: const Text('Hủy'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              flex: 2,
                              child: FilledButton.icon(
                                onPressed: submitting
                                    ? null
                                    : () async {
                                        final addr = addrCtrl.text.trim();
                                        final phone = phoneCtrl.text.trim();
                                        if (mode == 'giao_tan_nha' &&
                                            (addr.isEmpty || phone.isEmpty)) {
                                          setModalState(() => formError =
                                              'Vui lòng nhập đầy đủ Địa chỉ giao hàng và SĐT người nhận.');
                                          return;
                                        }
                                        setModalState(() => submitting = true);
                                        try {
                                          final res =
                                              await HospitalApiService.post(
                                            '/benhnhan/don-thuoc-giao-nhan',
                                            {
                                              'ma_don_thuoc': dt['MaDonThuoc'],
                                              'hinh_thuc': mode,
                                              if (mode == 'giao_tan_nha')
                                                'dia_chi_giao': addr,
                                              if (mode == 'giao_tan_nha')
                                                'sdt_nhan': phone,
                                              'ghi_chu': noteCtrl.text.trim(),
                                            },
                                          );
                                          if (!ctx.mounted) return;
                                          Navigator.pop(ctx);
                                          if (!mounted) return;
                                          ScaffoldMessenger.of(context)
                                              .showSnackBar(
                                            SnackBar(
                                              content: Text(
                                                res['message']?.toString() ??
                                                    'Đã lưu đăng ký giao nhận',
                                              ),
                                              backgroundColor:
                                                  res['success'] == true
                                                      ? const Color(0xFF0F766E)
                                                      : const Color(0xFFDC2626),
                                            ),
                                          );
                                          _load();
                                        } catch (e) {
                                          if (!ctx.mounted) return;
                                          setModalState(() {
                                            submitting = false;
                                            formError = e
                                                .toString()
                                                .replaceFirst('Exception: ', '');
                                          });
                                        }
                                      },
                                icon: submitting
                                    ? const SizedBox(
                                        width: 15,
                                        height: 15,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          color: Colors.white,
                                        ),
                                      )
                                    : const Icon(Icons.check_circle_outline,
                                        size: 17),
                                label: Text(
                                  submitting ? 'Đang lưu...' : 'Xác nhận',
                                  style: const TextStyle(
                                      fontWeight: FontWeight.w800),
                                ),
                                style: FilledButton.styleFrom(
                                  backgroundColor: _brandBlue,
                                  padding:
                                      const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12)),
                                ),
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
        ),
      ),
    );
  }

  Widget _deliveryModeCard({
    required String title,
    required String subtitle,
    required IconData icon,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: selected ? const Color(0xFFEFF6FF) : _bg,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: selected ? _brandBlue : const Color(0xFFD9E2EC),
            width: selected ? 1.6 : 1,
          ),
        ),
        child: Row(
          children: [
            Icon(icon, color: selected ? _brandBlue : _muted, size: 22),
            const SizedBox(width: 8),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: selected ? _brandBlue : _ink,
                    ),
                  ),
                  Text(
                    subtitle,
                    style: const TextStyle(fontSize: 11, color: _muted),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _progressTracker(Map<String, dynamic> dt) {
    final step = _stepIndex(dt);
    const labels = ['Tiếp nhận', 'Soạn thuốc', 'Giao / Quầy', 'Đã nhận'];
    return Padding(
      padding: const EdgeInsets.only(top: 12),
      child: Row(
        children: List.generate(4, (idx) {
          final active = step >= idx + 1;
          return Expanded(
            child: Padding(
              padding: EdgeInsets.only(right: idx < 3 ? 6 : 0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    height: 4,
                    decoration: BoxDecoration(
                      color: active ? _brandTeal : const Color(0xFFE2E8F0),
                      borderRadius: BorderRadius.circular(999),
                    ),
                  ),
                  const SizedBox(height: 5),
                  Text(
                    labels[idx],
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(
                      fontSize: 10.5,
                      fontWeight: active ? FontWeight.w700 : FontWeight.w500,
                      color: active ? _ink : const Color(0xFF94A3B8),
                    ),
                  ),
                ],
              ),
            ),
          );
        }),
      ),
    );
  }

  List<Map<String, dynamic>> get _filteredItems {
    final q = _query.trim().toLowerCase();
    return _items.where((dt) {
      final done = _isDone(dt);
      final unregistered = dt['giao_thuoc_id'] == null && !done;
      final active = dt['giao_thuoc_id'] != null && !done;

      if (_filter == 'unregistered' && !unregistered) return false;
      if (_filter == 'active' && !active) return false;
      if (_filter == 'done' && !done) return false;

      if (q.isEmpty) return true;
      final idStr = '#dt${dt['MaDonThuoc']} ${dt['MaDonThuoc']}'.toLowerCase();
      final bn = (dt['TenBenhNhan']?.toString() ?? '').toLowerCase();
      final bs = (dt['TenBacSi']?.toString() ?? '').toLowerCase();
      final meds = (dt['DanhSachThuoc'] as List? ?? [])
          .map((m) => (m['TenThuoc']?.toString() ?? '').toLowerCase())
          .join(' ');
      return idStr.contains(q) ||
          bn.contains(q) ||
          bs.contains(q) ||
          meds.contains(q);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final doneCount = _items.where(_isDone).length;
    final activeCount =
        _items.where((dt) => dt['giao_thuoc_id'] != null && !_isDone(dt)).length;
    final unregisteredCount =
        _items.where((dt) => dt['giao_thuoc_id'] == null && !_isDone(dt)).length;
    final filtered = _filteredItems;

    return Scaffold(
      backgroundColor: _bg,
      body: Center(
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
                  borderRadius:
                      BorderRadius.vertical(bottom: Radius.circular(26)),
                ),
                child: SafeArea(
                  bottom: false,
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(12, 8, 12, 16),
                    child: Column(
                      children: [
                        Row(
                          children: [
                            IconButton(
                              onPressed: () => Navigator.pop(context),
                              icon: const Icon(
                                Icons.arrow_back_ios_new_rounded,
                                color: Colors.white,
                                size: 20,
                              ),
                            ),
                            const Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'Giao thuốc tận nhà',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  Text(
                                    'Đồng bộ trực tiếp với Nhà thuốc & Dược sĩ',
                                    style: TextStyle(
                                      color: Colors.white70,
                                      fontSize: 11.5,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            IconButton(
                              onPressed: _load,
                              tooltip: 'Làm mới',
                              icon: const Icon(Icons.refresh_rounded,
                                  color: Colors.white),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(
                              child: _headerStat(
                                'Tổng đơn',
                                '${_items.length}',
                                Icons.medication_outlined,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _headerStat(
                                'Đang xử lý',
                                '$activeCount',
                                Icons.local_shipping_outlined,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _headerStat(
                                'Đã nhận',
                                '$doneCount',
                                Icons.check_circle_outline_rounded,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Container(
                          height: 42,
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(14),
                          ),
                          child: TextField(
                            controller: _searchCtrl,
                            onChanged: (v) => setState(() => _query = v),
                            style: const TextStyle(fontSize: 13.5, color: _ink),
                            decoration: InputDecoration(
                              hintText: 'Tìm mã đơn #DT, tên thuốc, bác sĩ...',
                              hintStyle:
                                  const TextStyle(fontSize: 13, color: _muted),
                              prefixIcon: const Icon(Icons.search_rounded,
                                  size: 20, color: _muted),
                              suffixIcon: _query.isNotEmpty
                                  ? IconButton(
                                      onPressed: () {
                                        _searchCtrl.clear();
                                        setState(() => _query = '');
                                      },
                                      icon: const Icon(Icons.close_rounded,
                                          size: 18, color: _muted),
                                    )
                                  : null,
                              border: InputBorder.none,
                              contentPadding:
                                  const EdgeInsets.symmetric(vertical: 11),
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
                  padding:
                      const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  children: [
                    _filterPill('Tất cả (${_items.length})', 'all'),
                    const SizedBox(width: 8),
                    _filterPill('Chưa đăng ký ($unregisteredCount)',
                        'unregistered'),
                    const SizedBox(width: 8),
                    _filterPill('Đang xử lý ($activeCount)', 'active'),
                    const SizedBox(width: 8),
                    _filterPill('Hoàn tất ($doneCount)', 'done'),
                  ],
                ),
              ),
              Expanded(
                child: _loading
                    ? const Center(
                        child: CircularProgressIndicator(color: _brandBlue),
                      )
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
                                    style: FilledButton.styleFrom(
                                        backgroundColor: _brandBlue),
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
                                    padding: const EdgeInsets.symmetric(
                                        horizontal: 24, vertical: 64),
                                    children: [
                                      Icon(Icons.local_shipping_outlined,
                                          size: 52,
                                          color: Colors.grey.shade400),
                                      const SizedBox(height: 12),
                                      const Text(
                                        'Không có đơn thuốc nào trong mục này.',
                                        textAlign: TextAlign.center,
                                        style: TextStyle(
                                          fontSize: 14,
                                          fontWeight: FontWeight.w600,
                                          color: _muted,
                                        ),
                                      ),
                                    ],
                                  )
                                : ListView.builder(
                                    padding: const EdgeInsets.fromLTRB(
                                        14, 4, 14, 24),
                                    itemCount: filtered.length,
                                    itemBuilder: (_, idx) =>
                                        _buildCard(filtered[idx]),
                                  ),
                          ),
              ),
            ],
          ),
        ),
      ),
    );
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
                Text(
                  value,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 14.5,
                    fontWeight: FontWeight.w900,
                  ),
                ),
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
    final selected = _filter == value;
    return GestureDetector(
      onTap: () => setState(() => _filter = value),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
        decoration: BoxDecoration(
          color: selected ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: selected ? _brandBlue : const Color(0xFFD9E2EC),
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 12.5,
            fontWeight: FontWeight.w700,
            color: selected ? Colors.white : _ink,
          ),
        ),
      ),
    );
  }

  Widget _buildCard(Map<String, dynamic> dt) {
    final st = _statusMeta(dt);
    final editable = _isEditable(dt);
    final meds = (dt['DanhSachThuoc'] as List? ?? [])
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    final doctor = (dt['TenBacSi']?.toString() ?? '').trim();
    final mode = (dt['hinh_thuc']?.toString() ?? '').toLowerCase();
    final counter = (dt['quay_nhan']?.toString() ?? '').trim();
    final address = (dt['dia_chi_giao']?.toString() ?? '').trim();
    final phone = (dt['sdt_nhan']?.toString() ?? '').trim();
    final note = (dt['ghi_chu']?.toString() ?? '').trim();

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.035),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: st.bg.withValues(alpha: 0.8),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(
                  mode == 'giao_tan_nha'
                      ? Icons.local_shipping_rounded
                      : Icons.medication_rounded,
                  color: st.color,
                  size: 20,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            'Đơn thuốc #DT${dt['MaDonThuoc']}',
                            style: const TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w800,
                              color: _ink,
                            ),
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 9, vertical: 3.5),
                          decoration: BoxDecoration(
                            color: st.bg,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Text(
                            st.label,
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                              color: st.color,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 3),
                    Text(
                      '${_formatDate(dt['NgayKe'])}${doctor.isNotEmpty ? ' • BS. $doctor' : ''}',
                      style: const TextStyle(fontSize: 12, color: _muted),
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (meds.isNotEmpty) ...[
            const SizedBox(height: 10),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
              decoration: BoxDecoration(
                color: _bg,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                '${meds.length} loại thuốc: ' +
                    meds
                        .take(2)
                        .map((m) =>
                            '${m['TenThuoc']} (${m['SoLuong'] ?? 1})')
                        .join(' • ') +
                    (meds.length > 2 ? ' (+${meds.length - 2})' : ''),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontSize: 12,
                  color: Color(0xFF334E68),
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ],
          _progressTracker(dt),
          if (dt['giao_thuoc_id'] != null) ...[
            const SizedBox(height: 10),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: const Color(0xFFF8FAFC),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Icon(
                        mode == 'giao_tan_nha'
                            ? Icons.local_shipping_outlined
                            : Icons.storefront_outlined,
                        size: 15,
                        color: _brandBlue,
                      ),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          mode == 'giao_tan_nha'
                              ? 'Giao thuốc tận nhà • Phí ${_vnd(dt['phi_giao_hang'] ?? 25000)}'
                              : '${counter.isNotEmpty ? counter : 'Quầy Nhà Thuốc số 1'} • Miễn phí',
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w800,
                            color: _brandBlue,
                          ),
                        ),
                      ),
                    ],
                  ),
                  if (address.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      'Địa chỉ: $address${phone.isNotEmpty ? ' • $phone' : ''}',
                      style: const TextStyle(fontSize: 12, color: _ink),
                    ),
                  ],
                  if (note.isNotEmpty) ...[
                    const SizedBox(height: 3),
                    Text(
                      'Ghi chú: $note',
                      style: const TextStyle(fontSize: 11.5, color: _muted),
                    ),
                  ],
                ],
              ),
            ),
          ],
          const SizedBox(height: 12),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () => _showMedDetailSheet(dt),
                  icon: const Icon(Icons.list_alt_rounded, size: 16),
                  label: const Text('Xem thuốc',
                      style:
                          TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: _brandBlue,
                    side: const BorderSide(color: Color(0xFFBFDBFE)),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(11)),
                  ),
                ),
              ),
              if (editable) ...[
                const SizedBox(width: 8),
                Expanded(
                  flex: 2,
                  child: FilledButton.icon(
                    onPressed: () => _openDeliverySheet(dt),
                    icon: Icon(
                      dt['giao_thuoc_id'] == null
                          ? Icons.local_shipping_rounded
                          : Icons.edit_location_alt_rounded,
                      size: 16,
                    ),
                    label: Text(
                      dt['giao_thuoc_id'] == null
                          ? 'Chọn giao / nhận'
                          : 'Cập nhật giao nhận',
                      style: const TextStyle(
                          fontSize: 12.5, fontWeight: FontWeight.w800),
                    ),
                    style: FilledButton.styleFrom(
                      backgroundColor: _brandBlue,
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(11)),
                    ),
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }
}
