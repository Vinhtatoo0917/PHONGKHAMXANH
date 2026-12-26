import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';
import '../../services/hospital_print_service.dart';
import 'hoan_tien_tam_ung_view.dart';
import 'ket_qua_kham_chi_tiet_view.dart';

class NoiTruCuaToiView extends StatefulWidget {
  const NoiTruCuaToiView({super.key});

  @override
  State<NoiTruCuaToiView> createState() => _NoiTruCuaToiViewState();
}

class _NoiTruCuaToiViewState extends State<NoiTruCuaToiView> {
  static const _navyDark = Color(0xFF072E54);
  static const _navyMid = Color(0xFF0B557A);
  static const _tealBright = Color(0xFF0E7C94);
  static const _brandBlue = Color(0xFF0F4C81);
  static const _surfaceBg = Color(0xFFF3F6FA);
  static const _inkPrimary = Color(0xFF0F172A);
  static const _inkMuted = Color(0xFF64748B);
  static const _emerald = Color(0xFF059669);

  final NumberFormat _money = NumberFormat.currency(locale: 'vi_VN', symbol: 'đ', decimalDigits: 0);

  bool _loading = true;
  String? _error;
  String _filter = 'all'; // all | dang_dieu_tri | cho_quyet_toan | da_xuat_vien
  List<Map<String, dynamic>> _stays = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await HospitalApiService.get('/benhnhan/noi-tru-cua-toi');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is List) {
        setState(() {
          _stays = List<Map<String, dynamic>>.from(
            (res['data'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
          );
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được hồ sơ nội trú.';
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = 'Lỗi kết nối: ${e.toString().replaceFirst('Exception: ', '')}';
          _loading = false;
        });
      }
    }
  }

  double _toDouble(dynamic v) => v is num ? v.toDouble() : (double.tryParse('${v ?? 0}') ?? 0);

  String _fmtDateTime(dynamic raw) {
    final s = raw?.toString().trim() ?? '';
    if (s.length < 10) return s;
    final p = s.substring(0, 10).split('-');
    final d = p.length == 3 ? '${p[2]}/${p[1]}/${p[0]}' : s.substring(0, 10);
    final t = s.length >= 16 ? s.substring(11, 16) : '';
    return t.isNotEmpty ? '$t • $d' : d;
  }

  (String, Color) _statusInfo(String st) {
    switch (st) {
      case 'dang_dieu_tri':
        return ('Đang điều trị', _emerald);
      case 'cho_quyet_toan':
        return ('Chờ quyết toán', const Color(0xFFD97706));
      default:
        return ('Đã xuất viện', _inkMuted);
    }
  }

  String _orderStatusLabel(String st) {
    switch (st) {
      case 'da_thuc_hien':
      case 'hoan_thanh':
        return 'Y tá đã thực hiện';
      case 'dang_thuc_hien':
        return 'Đang thực hiện';
      case 'da_huy':
        return 'Đã hủy';
      default:
        return 'Chờ thực hiện';
    }
  }

  Color _orderStatusColor(String st) {
    switch (st) {
      case 'da_thuc_hien':
      case 'hoan_thanh':
        return _emerald;
      case 'dang_thuc_hien':
        return _brandBlue;
      case 'da_huy':
        return const Color(0xFFDC2626);
      default:
        return const Color(0xFFD97706);
    }
  }

  List<Map<String, dynamic>> get _filteredStays {
    if (_filter == 'all') return _stays;
    return _stays.where((s) {
      final st = s['TrangThai']?.toString() ?? '';
      if (_filter == 'da_xuat_vien') return st != 'dang_dieu_tri' && st != 'cho_quyet_toan';
      return st == _filter;
    }).toList();
  }

  void _showNotesSheet(Map<String, dynamic> stay) {
    final notes = List<Map<String, dynamic>>.from(
      (stay['dien_bien_list'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
    );
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440, maxHeight: 620),
          child: Container(
            decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
            padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)))),
                const SizedBox(height: 14),
                Text('Diễn biến chăm sóc • #${stay['MaNhapVien']}', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                const SizedBox(height: 4),
                Text('${stay['TenBenhNhan'] ?? ''} • ${stay['TenPhong'] ?? ''}', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                const Divider(height: 20),
                if (notes.isEmpty)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 24),
                    child: Center(child: Text('Chưa có bản ghi diễn biến chăm sóc nào.', style: TextStyle(color: _inkMuted))),
                  )
                else
                  Flexible(
                    child: ListView.separated(
                      shrinkWrap: true,
                      itemCount: notes.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (_, i) {
                        final n = notes[i];
                        return Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(14)),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(_fmtDateTime(n['NgayGio']), style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: _brandBlue)),
                              const SizedBox(height: 4),
                              Text(n['TinhTrang']?.toString() ?? '-', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: _inkPrimary, height: 1.35)),
                              if ((n['GhiChu']?.toString().trim() ?? '').isNotEmpty) ...[
                                const SizedBox(height: 3),
                                Text('Ghi chú: ${n['GhiChu']}', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                              ],
                            ],
                          ),
                        );
                      },
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _showOrdersSheet(Map<String, dynamic> stay) {
    final orders = List<Map<String, dynamic>>.from(
      (stay['y_lenh_list'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
    );
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440, maxHeight: 640),
          child: Container(
            decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
            padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)))),
                const SizedBox(height: 14),
                Text('Y lệnh điều trị nội trú • #${stay['MaNhapVien']}', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                const SizedBox(height: 4),
                const Text('Đồng bộ thời gian thực giữa Bác sĩ, Dược sĩ & Y tá', style: TextStyle(fontSize: 12, color: _emerald, fontWeight: FontWeight.w600)),
                const Divider(height: 20),
                if (orders.isEmpty)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 24),
                    child: Center(child: Text('Chưa có y lệnh nội trú nào được chỉ định.', style: TextStyle(color: _inkMuted))),
                  )
                else
                  Flexible(
                    child: ListView.separated(
                      shrinkWrap: true,
                      itemCount: orders.length,
                      separatorBuilder: (_, _) => const SizedBox(height: 10),
                      itemBuilder: (_, i) {
                        final o = orders[i];
                        final st = o['trang_thai']?.toString() ?? '';
                        final stColor = _orderStatusColor(st);
                        final drugName = o['TenThuoc']?.toString().trim() ?? '';
                        final duocSt = o['trang_thai_duoc']?.toString() ?? '';
                        return Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: _surfaceBg,
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(color: o['muc_uu_tien'] == 'khan' ? const Color(0xFFFCA5A5) : Colors.transparent),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                    decoration: BoxDecoration(color: const Color(0xFFE0F2FE), borderRadius: BorderRadius.circular(7)),
                                    child: Text(
                                      switch ((o['loai_y_lenh']?.toString() ?? '').toLowerCase()) {
                                        'thuoc' => 'Thuốc',
                                        'xet_nghiem' => 'Xét nghiệm',
                                        'cdha' => 'CĐHA',
                                        'cham_soc' => 'Chăm sóc',
                                        'truyen_dich' => 'Truyền dịch',
                                        final v when v.isNotEmpty => v,
                                        _ => 'Y lệnh',
                                      },
                                      style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: _brandBlue),
                                    ),
                                  ),
                                  const Spacer(),
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                    decoration: BoxDecoration(color: stColor.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(7)),
                                    child: Text(_orderStatusLabel(st), style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: stColor)),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 6),
                              Text(o['noi_dung']?.toString() ?? '', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: _inkPrimary)),
                              if (drugName.isNotEmpty)
                                Padding(
                                  padding: const EdgeInsets.only(top: 3),
                                  child: Text(
                                    'Thuốc: $drugName (SL: ${o['so_luong'] ?? 1} ${o['DonViTinh'] ?? ''})${duocSt == 'da_xuat' ? ' • Dược đã xuất' : ''}',
                                    style: const TextStyle(fontSize: 12, color: _brandBlue, fontWeight: FontWeight.w600),
                                  ),
                                ),
                              if ((o['created_at']?.toString() ?? '').isNotEmpty)
                                Padding(
                                  padding: const EdgeInsets.only(top: 3),
                                  child: Text(_fmtDateTime(o['created_at']), style: const TextStyle(fontSize: 11, color: _inkMuted)),
                                ),
                            ],
                          ),
                        );
                      },
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _printStaySummary(Map<String, dynamic> s) {
    HospitalPrintService.printDocument(
      context,
      title: 'TÓM TẮT ĐIỀU TRỊ NỘI TRÚ #${s['MaNhapVien']}',
      fields: [
        ('Bệnh nhân', s['TenBenhNhan']?.toString() ?? ''),
        ('Khu / Khoa', '${s['TenKhu'] ?? ''} • ${s['TenKhoa'] ?? ''}'),
        ('Phòng / Giường', '${s['TenPhong'] ?? ''} — Giường #${s['MaGiuong'] ?? '-'}'),
        if ((s['TenBacSiDieuTri']?.toString() ?? '').isNotEmpty) ('BS điều trị', 'BS. ${s['TenBacSiDieuTri']}'),
        ('Ngày nhập viện', _fmtDateTime(s['NgayNhap'])),
        ('Số ngày điều trị', '${s['so_ngay_nam'] ?? 1} ngày'),
        if (s['LyDo'] != null) ('Lý do nhập viện', s['LyDo'].toString()),
        ('Tiền giường tạm tính', _money.format(_toDouble(s['tien_giuong_tam_tinh']))),
        ('Tạm ứng đã đóng', _money.format(_toDouble(s['tong_tam_ung_da_dong']))),
        if (s['NgayXuatVien'] != null) ('Ngày xuất viện', _fmtDateTime(s['NgayXuatVien'])),
        if (s['TinhTrangRaVien'] != null) ('Tình trạng ra viện', s['TinhTrangRaVien'].toString()),
        if (s['LoiCanDan'] != null) ('Lời dặn của BS', s['LoiCanDan'].toString()),
      ],
    );
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // BUILD
  // ═══════════════════════════════════════════════════════════════════════════
  @override
  Widget build(BuildContext context) {
    final stays = _filteredStays;
    final activeCount = _stays.where((s) => s['TrangThai'] == 'dang_dieu_tri').length;
    final settleCount = _stays.where((s) => s['TrangThai'] == 'cho_quyet_toan').length;
    final dischargedCount = _stays.length - activeCount - settleCount;

    return Scaffold(
      backgroundColor: _surfaceBg,
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Container(
            color: _surfaceBg,
            child: Column(
              children: [
                _buildHeader(activeCount),
                if (!_loading && _error == null && _stays.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
                    child: SizedBox(
                      height: 35,
                      child: ListView(
                        scrollDirection: Axis.horizontal,
                        children: [
                          _filterPill('all', 'Tất cả (${_stays.length})'),
                          const SizedBox(width: 7),
                          _filterPill('dang_dieu_tri', 'Đang điều trị ($activeCount)'),
                          const SizedBox(width: 7),
                          _filterPill('cho_quyet_toan', 'Chờ quyết toán ($settleCount)'),
                          const SizedBox(width: 7),
                          _filterPill('da_xuat_vien', 'Đã xuất viện ($dischargedCount)'),
                        ],
                      ),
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
                                    Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: _inkPrimary)),
                                    const SizedBox(height: 12),
                                    FilledButton(onPressed: _load, style: FilledButton.styleFrom(backgroundColor: _brandBlue), child: const Text('Thử lại')),
                                  ],
                                ),
                              ),
                            )
                          : stays.isEmpty
                              ? _buildEmptyState()
                              : RefreshIndicator(
                                  color: _brandBlue,
                                  onRefresh: _load,
                                  child: ListView.separated(
                                    padding: const EdgeInsets.fromLTRB(16, 10, 16, 28),
                                    itemCount: stays.length,
                                    separatorBuilder: (_, _) => const SizedBox(height: 14),
                                    itemBuilder: (_, i) => _buildStayCard(stays[i]),
                                  ),
                                ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader(int activeCount) {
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
          padding: const EdgeInsets.fromLTRB(8, 8, 10, 14),
          child: Row(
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
                    const Text('Nội trú của tôi', style: TextStyle(color: Colors.white, fontSize: 17.5, fontWeight: FontWeight.w800)),
                    Text(
                      activeCount > 0 ? 'Đang có $activeCount đợt điều trị nội trú' : 'Theo dõi giường bệnh, y lệnh & tạm ứng',
                      style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                    ),
                  ],
                ),
              ),
              IconButton(
                onPressed: _load,
                icon: const Icon(Icons.refresh_rounded, color: Colors.white, size: 22),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _filterPill(String key, String label) {
    final active = _filter == key;
    return GestureDetector(
      onTap: () => setState(() => _filter = key),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: active ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
        ),
        child: Text(label, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : _inkPrimary)),
      ),
    );
  }

  Widget _buildEmptyState() {
    return RefreshIndicator(
      color: _brandBlue,
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.symmetric(horizontal: 28),
        children: [
          const SizedBox(height: 68),
          Container(
            width: 72,
            height: 72,
            decoration: const BoxDecoration(color: Color(0xFFE0F2FE), shape: BoxShape.circle),
            child: const Icon(Icons.local_hotel_outlined, size: 36, color: _brandBlue),
          ),
          const SizedBox(height: 14),
          const Text('Chưa có hồ sơ điều trị nội trú', textAlign: TextAlign.center, style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
          const SizedBox(height: 6),
          const Text(
            'Khi bác sĩ chỉ định nhập viện, thông tin phòng giường, diễn biến chăm sóc, y lệnh và tạm ứng viện phí sẽ đồng bộ tự động tại đây.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 12.5, color: _inkMuted, height: 1.45),
          ),
        ],
      ),
    );
  }

  Widget _buildStayCard(Map<String, dynamic> s) {
    final status = s['TrangThai']?.toString() ?? '';
    final active = status == 'dang_dieu_tri';
    final awaitingSettlement = status == 'cho_quyet_toan';
    final (statusLabel, statusColor) = _statusInfo(status);

    final note = s['dien_bien_gan_nhat'] is Map ? Map<String, dynamic>.from(s['dien_bien_gan_nhat'] as Map) : null;
    final notesCount = (s['dien_bien_list'] as List? ?? []).length;
    final ordersCount = (s['y_lenh_list'] as List? ?? []).length;

    final est = _toDouble(s['tien_giuong_tam_tinh']);
    final adv = _toDouble(s['tong_tam_ung_da_dong']);
    final giaPhong = _toDouble(s['GiaPhong']);
    final ratio = est > 0 ? (adv / est).clamp(0.0, 1.0) : 1.0;
    final isLow = est > 0 && adv < est;
    final maLk = int.tryParse('${s['MaLichKham'] ?? ''}');

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: active ? const Color(0xFF6EE7B7) : const Color(0xFFE2E8F0), width: active ? 1.5 : 1),
        boxShadow: [BoxShadow(color: _inkPrimary.withValues(alpha: 0.045), blurRadius: 14, offset: const Offset(0, 5))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Top strip
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(
              color: statusColor.withValues(alpha: 0.1),
              borderRadius: const BorderRadius.vertical(top: Radius.circular(19)),
            ),
            child: Row(
              children: [
                Container(width: 8, height: 8, decoration: BoxDecoration(color: statusColor, shape: BoxShape.circle)),
                const SizedBox(width: 7),
                Expanded(
                  child: Text(
                    '$statusLabel • #${s['MaNhapVien']}',
                    style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: statusColor),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                  decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(8)),
                  child: Text('${s['so_ngay_nam'] ?? 1} ngày nằm', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: _brandBlue)),
                ),
              ],
            ),
          ),

          Padding(
            padding: const EdgeInsets.all(15),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Patient & Bed location
                Row(
                  children: [
                    Container(
                      width: 42,
                      height: 42,
                      decoration: BoxDecoration(color: const Color(0xFFE0F2FE), borderRadius: BorderRadius.circular(13)),
                      child: const Icon(Icons.bed_rounded, color: _brandBlue, size: 22),
                    ),
                    const SizedBox(width: 11),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(s['TenBenhNhan']?.toString() ?? 'Bệnh nhân', style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                          const SizedBox(height: 2),
                          Text(
                            '${s['TenPhong'] ?? 'Phòng'} — Giường #${s['MaGiuong'] ?? '-'}${s['LoaiPhong'] != null ? ' (${s['LoaiPhong']})' : ''}',
                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _brandBlue),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 11),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(11),
                  decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(13)),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _metaLine(Icons.location_on_outlined, '${s['TenKhu'] ?? 'Khu nội trú'}${s['Tang'] != null ? ' (${s['Tang']})' : ''} • ${s['TenKhoa'] ?? '-'}'),
                      if ((s['TenBacSiDieuTri']?.toString().trim() ?? '').isNotEmpty)
                        _metaLine(Icons.person_outline_rounded, 'BS điều trị: BS. ${s['TenBacSiDieuTri']}'),
                      _metaLine(Icons.event_outlined, 'Nhập viện: ${_fmtDateTime(s['NgayNhap'])}${giaPhong > 0 ? ' • ${_money.format(giaPhong)}/ngày' : ''}'),
                      if ((s['LyDo']?.toString().trim() ?? '').isNotEmpty)
                        _metaLine(Icons.medical_information_outlined, 'Lý do: ${s['LyDo']}'),
                    ],
                  ),
                ),

                const SizedBox(height: 12),

                // Financial & Advance coverage
                Row(
                  children: [
                    Expanded(child: _moneyBox('Tiền giường tạm tính', _money.format(est), _brandBlue)),
                    const SizedBox(width: 10),
                    Expanded(child: _moneyBox('Tạm ứng đã đóng', _money.format(adv), _emerald)),
                  ],
                ),

                if (active || awaitingSettlement) ...[
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          isLow ? 'Cần bổ sung tạm ứng: ${_money.format(est - adv)}' : 'Tạm ứng đủ bao phủ tiền giường hiện tại',
                          style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: isLow ? const Color(0xFFD97706) : _emerald),
                        ),
                      ),
                      Text(
                        '${(ratio * 100).round()}%',
                        style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: isLow ? const Color(0xFFD97706) : _emerald),
                      ),
                    ],
                  ),
                  const SizedBox(height: 5),
                  ClipRRect(
                    borderRadius: BorderRadius.circular(6),
                    child: LinearProgressIndicator(
                      value: ratio,
                      minHeight: 7,
                      backgroundColor: const Color(0xFFE2E8F0),
                      color: isLow ? const Color(0xFFD97706) : _emerald,
                    ),
                  ),
                ],

                if (note != null) ...[
                  const SizedBox(height: 11),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(11),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF0F9FF),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFBAE6FD)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Diễn biến gần nhất • ${_fmtDateTime(note['NgayGio'])}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: _brandBlue)),
                        const SizedBox(height: 3),
                        Text(note['TinhTrang']?.toString() ?? '', style: const TextStyle(fontSize: 12.5, color: _inkPrimary, height: 1.35)),
                      ],
                    ),
                  ),
                ],

                if (s['NgayXuatVien'] != null) ...[
                  const SizedBox(height: 11),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(11),
                    decoration: BoxDecoration(
                      color: const Color(0xFFECFDF5),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFA7F3D0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Đã xuất viện • ${_fmtDateTime(s['NgayXuatVien'])}', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: Color(0xFF065F46))),
                        if (s['TinhTrangRaVien'] != null) Text('Tình trạng ra viện: ${s['TinhTrangRaVien']}', style: const TextStyle(fontSize: 12.5, color: _inkPrimary)),
                        if (s['LoiCanDan'] != null) Text('Lời dặn BS: ${s['LoiCanDan']}', style: const TextStyle(fontSize: 12.5, color: Color(0xFF065F46), fontWeight: FontWeight.w600)),
                      ],
                    ),
                  ),
                ],

                const Padding(padding: EdgeInsets.symmetric(vertical: 11), child: Divider(height: 1, color: Color(0xFFE2E8F0))),

                // Action buttons
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    if (active || awaitingSettlement)
                      FilledButton.icon(
                        onPressed: () async {
                          await Navigator.push(context, MaterialPageRoute(builder: (_) => const HoanTienTamUngView()));
                          if (mounted) _load();
                        },
                        icon: const Icon(Icons.account_balance_wallet_outlined, size: 16),
                        label: Text(isLow ? 'Đóng tạm ứng ngay' : 'Tạm ứng', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800)),
                        style: FilledButton.styleFrom(
                          backgroundColor: isLow ? const Color(0xFFEA580C) : _brandBlue,
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    OutlinedButton.icon(
                      onPressed: () => _showOrdersSheet(s),
                      icon: const Icon(Icons.assignment_outlined, size: 15),
                      label: Text('Y lệnh ($ordersCount)', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: _brandBlue,
                        side: const BorderSide(color: Color(0xFFBFDBFE)),
                        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                        visualDensity: VisualDensity.compact,
                      ),
                    ),
                    OutlinedButton.icon(
                      onPressed: () => _showNotesSheet(s),
                      icon: const Icon(Icons.timeline_rounded, size: 15),
                      label: Text('Diễn biến ($notesCount)', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: _inkPrimary,
                        side: const BorderSide(color: Color(0xFFCBD5E1)),
                        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                        visualDensity: VisualDensity.compact,
                      ),
                    ),
                    if (maLk != null)
                      OutlinedButton.icon(
                        onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => KetQuaKhamChiTietView(maLichKham: maLk))),
                        icon: const Icon(Icons.description_outlined, size: 15),
                        label: const Text('Hồ sơ khám', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _inkPrimary,
                          side: const BorderSide(color: Color(0xFFCBD5E1)),
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (HospitalPrintService.canPrint)
                      OutlinedButton.icon(
                        onPressed: () => _printStaySummary(s),
                        icon: const Icon(Icons.print_outlined, size: 15),
                        label: const Text('In phiếu', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _inkPrimary,
                          side: const BorderSide(color: Color(0xFFCBD5E1)),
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

  Widget _metaLine(IconData icon, String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 5),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, size: 15, color: _brandBlue),
          const SizedBox(width: 7),
          Expanded(child: Text(text, style: const TextStyle(fontSize: 12.5, color: _inkPrimary, height: 1.3))),
        ],
      ),
    );
  }

  Widget _moneyBox(String title, String amount, Color color) {
    return Container(
      padding: const EdgeInsets.all(11),
      decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(13)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(title, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: _inkMuted)),
          const SizedBox(height: 3),
          Text(
            amount,
            style: TextStyle(fontWeight: FontWeight.w900, fontSize: 14.5, color: color, fontFeatures: const [FontFeature.tabularFigures()]),
          ),
        ],
      ),
    );
  }
}
