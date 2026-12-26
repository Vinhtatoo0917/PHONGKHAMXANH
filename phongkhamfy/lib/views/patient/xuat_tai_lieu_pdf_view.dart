import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';
import '../../services/hospital_print_service.dart';
import '../../widgets/qr_code_box.dart';

class XuatTaiLieuPdfView extends StatefulWidget {
  const XuatTaiLieuPdfView({super.key});

  @override
  State<XuatTaiLieuPdfView> createState() => _XuatTaiLieuPdfViewState();
}

class _XuatTaiLieuPdfViewState extends State<XuatTaiLieuPdfView> {
  static const _navyDark = Color(0xFF072E54);
  static const _navyMid = Color(0xFF0B557A);
  static const _tealBright = Color(0xFF0E7C94);
  static const _brandBlue = Color(0xFF0F4C81);
  static const _surfaceBg = Color(0xFFF3F6FA);
  static const _inkPrimary = Color(0xFF0F172A);
  static const _inkMuted = Color(0xFF64748B);
  static const _emerald = Color(0xFF059669);

  final _money = NumberFormat.currency(locale: 'vi_VN', symbol: 'đ', decimalDigits: 0);
  final _searchCtrl = TextEditingController();

  bool _loading = true;
  String? _error;
  String _tab = 'hoa_don'; // hoa_don | ket_qua_kham | don_thuoc | ket_qua_cls
  String _searchQuery = '';

  List<Map<String, dynamic>> _invoices = [];
  List<Map<String, dynamic>> _visits = [];
  List<Map<String, dynamic>> _prescriptions = [];
  List<Map<String, dynamic>> _clsSheets = [];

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

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait<dynamic>([
        HospitalApiService.get('/benhnhan/my-invoices').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/benhnhan/ket-qua-kham').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/benhnhan/nhac-uong-thuoc').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/benhnhan/ket-qua-cls').catchError((_) => <String, dynamic>{}),
      ]);
      if (!mounted) return;

      final invs = List<Map<String, dynamic>>.from(
        (results[0]['data'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
      );
      final kqs = List<Map<String, dynamic>>.from(
        (results[1]['data'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
      );

      // Gom nhóm đơn thuốc theo MaDonThuoc
      final rxRaw = List<Map<String, dynamic>>.from(
        (results[2]['data'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
      );
      final rxMap = <int, Map<String, dynamic>>{};
      for (final r in rxRaw) {
        final id = int.tryParse('${r['MaDonThuoc'] ?? ''}');
        if (id == null) continue;
        rxMap.putIfAbsent(id, () => {
              'MaDonThuoc': id,
              'NgayKe': r['NgayKe'],
              'TenBacSi': r['TenBacSi'],
              'TenBenhNhan': r['TenBenhNhan'],
              'TrangThaiDonThuoc': r['TrangThaiDonThuoc'],
              'drugs': <String>[],
            });
        (rxMap[id]!['drugs'] as List<String>).add(r['TenThuoc']?.toString() ?? 'Thuốc');
      }

      // Gom nhóm phiếu CLS theo MaPhieu
      final clsRaw = List<Map<String, dynamic>>.from(
        (results[3]['data'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
      );
      final clsMap = <int, Map<String, dynamic>>{};
      for (final c in clsRaw) {
        final id = int.tryParse('${c['MaPhieu'] ?? ''}');
        if (id == null) continue;
        clsMap.putIfAbsent(id, () => {
              'MaPhieu': id,
              'MaLichKham': c['MaLichKham'],
              'NgayChiDinh': c['NgayChiDinh'],
              'TenBacSiChiDinh': c['TenBacSiChiDinh'],
              'TenBenhNhan': c['TenBenhNhan'],
              'services': <String>[],
            });
        (clsMap[id]!['services'] as List<String>).add(c['TenDichVu']?.toString() ?? 'Dịch vụ CLS');
      }

      setState(() {
        _invoices = invs;
        _visits = kqs;
        _prescriptions = rxMap.values.toList();
        _clsSheets = clsMap.values.toList();
        _loading = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = 'Lỗi tải danh sách tài liệu: ${e.toString().replaceFirst('Exception: ', '')}';
          _loading = false;
        });
      }
    }
  }

  double _toDouble(dynamic v) => v is num ? v.toDouble() : (double.tryParse('${v ?? 0}') ?? 0);

  String _fmtDate(dynamic raw) {
    final s = raw?.toString().trim() ?? '';
    if (s.length < 10) return s;
    final p = s.substring(0, 10).split('-');
    return p.length == 3 ? '${p[2]}/${p[1]}/${p[0]}' : s;
  }

  void _showSnack(String msg, {bool isError = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        behavior: SnackBarBehavior.floating,
        backgroundColor: isError ? const Color(0xFFDC2626) : _brandBlue,
      ),
    );
  }

  Future<void> _previewAndPrint(String loai, int id) async {
    try {
      final res = await HospitalApiService.get('/benhnhan/xuat-tai-lieu/$loai/$id?format=json');
      if (!mounted) return;
      if (res['success'] != true || res['data'] is! Map) {
        _showSnack(res['message']?.toString() ?? 'Không tải được dữ liệu tài liệu', isError: true);
        return;
      }
      final data = Map<String, dynamic>.from(res['data'] as Map);
      final title = data['title']?.toString() ?? 'Tài liệu y tế';
      final patientName = data['patient_name']?.toString() ?? '';
      final meta = data['meta'] is Map
          ? Map<String, dynamic>.from(data['meta'] as Map)
          : <String, dynamic>{};
      final columns = data['columns'] is List
          ? List<String>.from((data['columns'] as List).map((e) => e?.toString() ?? ''))
          : <String>[];
      final rows = (data['rows'] as List? ?? [])
          .whereType<List>()
          .map((r) => r.map((c) => c?.toString() ?? '').toList())
          .toList();

      await showModalBottomSheet<void>(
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
                    decoration: const BoxDecoration(
                      gradient: LinearGradient(colors: [_navyDark, _tealBright]),
                      borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: Colors.white38, borderRadius: BorderRadius.circular(4)))),
                        const SizedBox(height: 12),
                        const Text('BỆNH VIỆN ĐA KHOA MEDICORE', style: TextStyle(color: Colors.white70, fontSize: 10.5, fontWeight: FontWeight.w700, letterSpacing: 0.6)),
                        const SizedBox(height: 3),
                        Text(title, style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800)),
                        if (patientName.isNotEmpty)
                          Padding(
                            padding: const EdgeInsets.only(top: 3),
                            child: Text('Bệnh nhân: $patientName', style: const TextStyle(color: Colors.white70, fontSize: 12.5)),
                          ),
                      ],
                    ),
                  ),
                  Flexible(
                    child: SingleChildScrollView(
                      padding: const EdgeInsets.fromLTRB(18, 14, 18, 16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(
                            padding: const EdgeInsets.all(13),
                            decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(14)),
                            child: Column(
                              children: meta.entries
                                  .map((e) => Padding(
                                        padding: const EdgeInsets.symmetric(vertical: 3.5),
                                        child: Row(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            SizedBox(width: 120, child: Text(e.key, style: const TextStyle(fontSize: 12, color: _inkMuted))),
                                            Expanded(
                                              child: Text(
                                                switch ('${e.value}'.trim().toLowerCase()) {
                                                  'completed' => 'Hoàn tất',
                                                  'pending' => 'Đang chờ',
                                                  'processing' => 'Đang thực hiện',
                                                  'paid' => 'Đã thanh toán',
                                                  'unpaid' => 'Chưa thanh toán',
                                                  'cancelled' => 'Đã hủy',
                                                  _ => '${e.value}',
                                                },
                                                textAlign: TextAlign.right,
                                                style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _inkPrimary),
                                              ),
                                            ),
                                          ],
                                        ),
                                      ))
                                  .toList(),
                            ),
                          ),
                          if (rows.isNotEmpty) ...[
                            const SizedBox(height: 14),
                            Text('Chi tiết hạng mục (${rows.length})', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                            const SizedBox(height: 8),
                            ...rows.map((r) => Container(
                                  margin: const EdgeInsets.only(bottom: 7),
                                  padding: const EdgeInsets.all(10),
                                  decoration: BoxDecoration(
                                    color: Colors.white,
                                    borderRadius: BorderRadius.circular(12),
                                    border: Border.all(color: const Color(0xFFE2E8F0)),
                                  ),
                                  child: Row(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(r.isNotEmpty ? r[0] : '', style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: _inkPrimary)),
                                            if (r.length > 2 && r[2].isNotEmpty)
                                              Padding(
                                                padding: const EdgeInsets.only(top: 2),
                                                child: Text(r[2], style: const TextStyle(fontSize: 12, color: _inkMuted)),
                                              ),
                                          ],
                                        ),
                                      ),
                                      if (r.length > 1 && r[1].isNotEmpty) ...[
                                        const SizedBox(width: 8),
                                        Text(r[1], style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: _brandBlue)),
                                      ],
                                    ],
                                  ),
                                )),
                          ],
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
                            onPressed: () => Navigator.pop(ctx),
                            style: OutlinedButton.styleFrom(
                              padding: const EdgeInsets.symmetric(vertical: 13),
                              side: const BorderSide(color: Color(0xFFCBD5E1)),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                            ),
                            child: const Text('Đóng', style: TextStyle(fontWeight: FontWeight.w700, color: _inkPrimary)),
                          ),
                        ),
                        if (HospitalPrintService.canPrint) ...[
                          const SizedBox(width: 10),
                          Expanded(
                            flex: 2,
                            child: FilledButton.icon(
                              onPressed: () {
                                Navigator.pop(ctx);
                                HospitalPrintService.printDocument(
                                  context,
                                  title: title,
                                  fields: [
                                    if (patientName.isNotEmpty) ('Bệnh nhân', patientName),
                                    ...meta.entries.map((e) => (e.key, '${e.value}')),
                                  ],
                                  listHeader: columns,
                                  listRows: rows,
                                );
                              },
                              icon: const Icon(Icons.print_rounded, size: 17),
                              label: const Text('Xuất / In PDF', style: TextStyle(fontWeight: FontWeight.w800)),
                              style: FilledButton.styleFrom(
                                backgroundColor: _brandBlue,
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                            ),
                          ),
                        ],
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
      _showSnack('Không xuất được tài liệu: $e', isError: true);
    }
  }

  Future<void> _showVietQr(int maHoaDon) async {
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
                        Text('Hóa đơn #$maHoaDon', style: const TextStyle(color: Colors.white70, fontSize: 12)),
                      ],
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(20, 18, 20, 20),
                    child: Column(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(18), border: Border.all(color: const Color(0xFFE2E8F0))),
                          child: QrCodeBox(data: d['qr_payload'].toString(), size: 176),
                        ),
                        const SizedBox(height: 12),
                        Text('${d['bank_id']} • ${d['account_no']}', style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14, color: _inkPrimary)),
                        Text('${d['account_name'] ?? ''}', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                        const SizedBox(height: 6),
                        Text(_money.format(_toDouble(d['amount'])), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900, color: _brandBlue)),
                        const SizedBox(height: 3),
                        Text('Nội dung CK: ${d['transfer_content']}', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                        const SizedBox(height: 16),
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
                ],
              ),
            ),
          ),
        ),
      );
    } catch (e) {
      _showSnack('Lỗi VietQR: $e', isError: true);
    }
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
                _buildTabBar(),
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
                          : RefreshIndicator(
                              color: _brandBlue,
                              onRefresh: _load,
                              child: _buildActiveList(),
                            ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildHeader() {
    final totalDocs = _invoices.length + _visits.length + _prescriptions.length + _clsSheets.length;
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
          padding: const EdgeInsets.fromLTRB(8, 8, 10, 16),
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
                        const Text('Xuất tài liệu PDF', style: TextStyle(color: Colors.white, fontSize: 17.5, fontWeight: FontWeight.w800)),
                        Text(
                          totalDocs > 0 ? '$totalDocs tài liệu y tế sẵn sàng xem & in PDF' : 'Hóa đơn • Kết quả khám • Đơn thuốc • CLS',
                          style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    onPressed: _load,
                    icon: const Icon(Icons.refresh_rounded, color: Colors.white, size: 21),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 8),
                child: TextField(
                  controller: _searchCtrl,
                  onChanged: (v) => setState(() => _searchQuery = v),
                  style: const TextStyle(fontSize: 13),
                  decoration: InputDecoration(
                    hintText: 'Tìm mã hóa đơn, chẩn đoán, đơn thuốc, CLS...',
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

  Widget _buildTabBar() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 6),
      child: SizedBox(
        height: 36,
        child: ListView(
          scrollDirection: Axis.horizontal,
          children: [
            _tabPill('hoa_don', 'Hóa đơn (${_invoices.length})'),
            const SizedBox(width: 7),
            _tabPill('ket_qua_kham', 'Kết quả khám (${_visits.length})'),
            const SizedBox(width: 7),
            _tabPill('don_thuoc', 'Đơn thuốc (${_prescriptions.length})'),
            const SizedBox(width: 7),
            _tabPill('ket_qua_cls', 'Phiếu CLS (${_clsSheets.length})'),
          ],
        ),
      ),
    );
  }

  Widget _tabPill(String key, String label) {
    final active = _tab == key;
    return GestureDetector(
      onTap: () => setState(() => _tab = key),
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

  Widget _buildActiveList() {
    final q = _searchQuery.trim().toLowerCase();

    if (_tab == 'hoa_don') {
      final list = _invoices.where((hd) {
        if (q.isEmpty) return true;
        return '#${hd['MaHoaDon']}'.toLowerCase().contains(q) || (hd['LoaiHoaDon']?.toString() ?? '').toLowerCase().contains(q);
      }).toList();
      if (list.isEmpty) return _emptyView('Chưa có hóa đơn điện tử nào.');
      return ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
        itemCount: list.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (_, i) {
          final hd = list[i];
          final id = int.tryParse('${hd['MaHoaDon'] ?? ''}') ?? 0;
          final st = hd['TrangThai']?.toString() ?? '';
          final isPaid = st == 'paid';
          final isCancelled = st == 'cancelled';
          final stColor = isPaid ? _emerald : (isCancelled ? const Color(0xFFDC2626) : const Color(0xFFD97706));
          final stLabel = isPaid ? 'Đã thanh toán' : (isCancelled ? 'Đã hủy' : 'Chờ thanh toán');
          return _docCard(
            icon: Icons.receipt_long_rounded,
            iconColor: _brandBlue,
            title: 'Hóa đơn #$id • ${_money.format(_toDouble(hd['SoTienPhaiTra'] ?? hd['TongTien']))}',
            subtitle: 'Ngày tạo: ${_fmtDate(hd['NgayTao'])}',
            statusLabel: stLabel,
            statusColor: stColor,
            extraAction: (!isPaid && !isCancelled && id > 0)
                ? OutlinedButton.icon(
                    onPressed: () => _showVietQr(id),
                    icon: const Icon(Icons.qr_code_2_rounded, size: 15),
                    label: const Text('VietQR', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: _emerald,
                      side: const BorderSide(color: Color(0xFFA7F3D0)),
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                      visualDensity: VisualDensity.compact,
                    ),
                  )
                : null,
            onExport: id > 0 ? () => _previewAndPrint('hoa_don', id) : null,
          );
        },
      );
    }

    if (_tab == 'ket_qua_kham') {
      final list = _visits.where((v) {
        if (q.isEmpty) return true;
        return '#${v['MaLichKham']}'.toLowerCase().contains(q) ||
            (v['ChanDoan']?.toString() ?? '').toLowerCase().contains(q) ||
            (v['TenBacSi']?.toString() ?? '').toLowerCase().contains(q);
      }).toList();
      if (list.isEmpty) return _emptyView('Chưa có phiếu kết quả khám hoàn tất nào.');
      return ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
        itemCount: list.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (_, i) {
          final v = list[i];
          final id = int.tryParse('${v['MaLichKham'] ?? ''}') ?? 0;
          return _docCard(
            icon: Icons.assignment_turned_in_rounded,
            iconColor: _emerald,
            title: 'Phiếu khám #$id • ${v['ChanDoan'] ?? v['ChuyenKhoa'] ?? 'Kết quả khám'}',
            subtitle: 'BS. ${v['TenBacSi'] ?? ''} • ${_fmtDate(v['Ngay'])}',
            statusLabel: 'Hoàn tất',
            statusColor: _emerald,
            onExport: id > 0 ? () => _previewAndPrint('ket_qua_kham', id) : null,
          );
        },
      );
    }

    if (_tab == 'don_thuoc') {
      final list = _prescriptions.where((p) {
        if (q.isEmpty) return true;
        final drugs = (p['drugs'] as List<String>).join(', ').toLowerCase();
        return '#${p['MaDonThuoc']}'.toLowerCase().contains(q) || drugs.contains(q);
      }).toList();
      if (list.isEmpty) return _emptyView('Chưa có đơn thuốc điện tử nào.');
      return ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
        itemCount: list.length,
        separatorBuilder: (_, _) => const SizedBox(height: 10),
        itemBuilder: (_, i) {
          final p = list[i];
          final id = p['MaDonThuoc'] as int;
          final drugs = p['drugs'] as List<String>;
          return _docCard(
            icon: Icons.medication_rounded,
            iconColor: const Color(0xFF0D9488),
            title: 'Đơn thuốc #$id (${drugs.length} loại thuốc)',
            subtitle: 'BS. ${p['TenBacSi'] ?? ''} • ${_fmtDate(p['NgayKe'])}\n${drugs.take(3).join(', ')}',
            statusLabel: 'Đơn điện tử',
            statusColor: const Color(0xFF0D9488),
            onExport: () => _previewAndPrint('don_thuoc', id),
          );
        },
      );
    }

    // ket_qua_cls
    final list = _clsSheets.where((c) {
      if (q.isEmpty) return true;
      final svcs = (c['services'] as List<String>).join(', ').toLowerCase();
      return '#${c['MaPhieu']}'.toLowerCase().contains(q) || svcs.contains(q);
    }).toList();
    if (list.isEmpty) return _emptyView('Chưa có phiếu kết quả cận lâm sàng nào.');
    return ListView.separated(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
      itemCount: list.length,
      separatorBuilder: (_, _) => const SizedBox(height: 10),
      itemBuilder: (_, i) {
        final c = list[i];
        final id = c['MaPhieu'] as int;
        final svcs = c['services'] as List<String>;
        return _docCard(
          icon: Icons.biotech_rounded,
          iconColor: const Color(0xFF7C3AED),
          title: 'Phiếu CLS #$id (${svcs.length} chỉ định)',
          subtitle: 'Ngày: ${_fmtDate(c['NgayChiDinh'])}\n${svcs.take(3).join(', ')}',
          statusLabel: 'Cận lâm sàng',
          statusColor: const Color(0xFF7C3AED),
          onExport: () => _previewAndPrint('ket_qua_cls', id),
        );
      },
    );
  }

  Widget _emptyView(String msg) {
    return ListView(
      padding: const EdgeInsets.symmetric(horizontal: 28),
      children: [
        const SizedBox(height: 68),
        Container(
          width: 68,
          height: 68,
          decoration: const BoxDecoration(color: Color(0xFFE0F2FE), shape: BoxShape.circle),
          child: const Icon(Icons.picture_as_pdf_outlined, size: 32, color: _brandBlue),
        ),
        const SizedBox(height: 12),
        Text(msg, textAlign: TextAlign.center, style: const TextStyle(fontSize: 13.5, color: _inkMuted)),
      ],
    );
  }

  Widget _docCard({
    required IconData icon,
    required Color iconColor,
    required String title,
    required String subtitle,
    required String statusLabel,
    required Color statusColor,
    Widget? extraAction,
    VoidCallback? onExport,
  }) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [BoxShadow(color: _inkPrimary.withValues(alpha: 0.035), blurRadius: 10, offset: const Offset(0, 3))],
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
                decoration: BoxDecoration(color: iconColor.withValues(alpha: 0.1), borderRadius: BorderRadius.circular(12)),
                child: Icon(icon, color: iconColor, size: 21),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: _inkPrimary)),
                    const SizedBox(height: 3),
                    Text(subtitle, style: const TextStyle(fontSize: 12, color: _inkMuted, height: 1.35)),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(color: statusColor.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(8)),
                child: Text(statusLabel, style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: statusColor)),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            mainAxisAlignment: MainAxisAlignment.end,
            children: [
              if (extraAction != null) ...[
                extraAction,
                const SizedBox(width: 8),
              ],
              FilledButton.icon(
                onPressed: onExport,
                icon: const Icon(Icons.picture_as_pdf_rounded, size: 15),
                label: const Text('Xem & Xuất PDF', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800)),
                style: FilledButton.styleFrom(
                  backgroundColor: _brandBlue,
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                  visualDensity: VisualDensity.compact,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
