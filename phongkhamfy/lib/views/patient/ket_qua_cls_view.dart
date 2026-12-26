import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../config/api_config.dart';
import '../../services/hospital_api_service.dart';
import '../../services/hospital_print_service.dart';

class KetQuaClsView extends StatefulWidget {
  const KetQuaClsView({super.key});

  @override
  State<KetQuaClsView> createState() => _KetQuaClsViewState();
}

class _KetQuaClsViewState extends State<KetQuaClsView> {
  static const _navyDark = Color(0xFF072E54);
  static const _navyMid = Color(0xFF0B557A);
  static const _tealBright = Color(0xFF0E7C94);
  static const _brandBlue = Color(0xFF0F4C81);
  static const _surfaceBg = Color(0xFFF3F6FA);
  static const _inkPrimary = Color(0xFF0F172A);
  static const _inkMuted = Color(0xFF64748B);
  static const _emerald = Color(0xFF059669);

  final _searchCtrl = TextEditingController();

  bool _loading = true;
  String? _error;
  String _filter = 'all'; // all | xet_nghiem | cdha | done | pending | alert
  int? _patientFilterId;
  String _searchQuery = '';
  List<Map<String, dynamic>> _items = [];

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await HospitalApiService.get('/benhnhan/ket-qua-cls');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is List) {
        setState(() {
          _items = List<Map<String, dynamic>>.from(
            (res['data'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
          );
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được kết quả cận lâm sàng.';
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

  String _resolveUrl(String url) {
    if (url.startsWith('http://') || url.startsWith('https://')) return url;
    return '${ApiConfig.baseUrl}${url.startsWith('/') ? url : '/$url'}';
  }

  bool _isImageUrl(String url) {
    final lower = url.toLowerCase();
    return lower.endsWith('.jpg') ||
        lower.endsWith('.jpeg') ||
        lower.endsWith('.png') ||
        lower.endsWith('.webp') ||
        lower.endsWith('.gif');
  }

  Future<void> _openFileUrl(String url) async {
    final resolved = _resolveUrl(url);
    final uri = Uri.tryParse(resolved);
    if (uri == null || !uri.hasScheme) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Tệp kết quả: $url')));
      return;
    }
    try {
      final launched = await launchUrl(uri, mode: LaunchMode.externalApplication);
      if (!launched && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Không thể mở tệp kết quả trên thiết bị này')),
        );
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Lỗi mở tệp kết quả: $e')));
      }
    }
  }

  void _openImageViewer(String url, String title) {
    final resolved = _resolveUrl(url);
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: Colors.black,
        insetPadding: const EdgeInsets.all(10),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      title,
                      style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 14),
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.open_in_new_rounded, color: Colors.white, size: 20),
                    tooltip: 'Mở tệp gốc',
                    onPressed: () => _openFileUrl(url),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close_rounded, color: Colors.white, size: 22),
                    onPressed: () => Navigator.pop(ctx),
                  ),
                ],
              ),
            ),
            SizedBox(
              height: MediaQuery.of(ctx).size.height * 0.65,
              width: double.infinity,
              child: InteractiveViewer(
                minScale: 0.8,
                maxScale: 4.5,
                child: Image.network(
                  resolved,
                  fit: BoxFit.contain,
                  cacheWidth: 1440,
                  gaplessPlayback: true,
                  loadingBuilder: (_, child, progress) {
                    if (progress == null) return child;
                    return const Center(
                      child: CircularProgressIndicator(
                        strokeWidth: 2.4,
                        color: Colors.white70,
                      ),
                    );
                  },
                  errorBuilder: (_, _, _) => const Center(
                    child: Text('Không tải được ảnh phim xem trước', style: TextStyle(color: Colors.white70)),
                  ),
                ),
              ),
            ),
            const Padding(
              padding: EdgeInsets.only(bottom: 10, top: 4),
              child: Text('Chụm 2 ngón tay để phóng to / thu nhỏ phim', style: TextStyle(color: Colors.white54, fontSize: 11.5)),
            ),
          ],
        ),
      ),
    );
  }

  bool _isItemCompleted(Map<String, dynamic> item) {
    final st = (item['TrangThai']?.toString() ?? '').toLowerCase();
    return st == 'completed' || st == 'hoanthanh' || st.contains('hoàn');
  }

  bool _isItemAlert(Map<String, dynamic> item) {
    final nguyHiem = item['la_gia_tri_nguy_hiem'] == 1 || item['la_gia_tri_nguy_hiem'] == true;
    final dg = (item['danh_gia']?.toString() ?? '').toLowerCase();
    final st = (item['TrangThai']?.toString() ?? '').toLowerCase();
    final lyDo = item['ly_do_tu_choi_mau']?.toString().trim() ?? '';
    return nguyHiem || dg == 'high' || dg == 'low' || st == 'can_lay_lai_mau' || lyDo.isNotEmpty;
  }

  (String, Color) _statusInfo(Map<String, dynamic> item) {
    final st = (item['TrangThai']?.toString() ?? '').toLowerCase();
    final loai = (item['loai_dich_vu']?.toString() ?? '').toLowerCase();
    final fileKq = item['FileKetQua']?.toString().trim() ?? '';
    final lyDo = item['ly_do_tu_choi_mau']?.toString().trim() ?? '';

    if (st == 'completed' || st == 'hoanthanh' || st.contains('hoàn')) {
      return ('Đã có kết quả', _emerald);
    }
    if (st == 'can_lay_lai_mau' || lyDo.isNotEmpty) {
      return ('Cần lấy lại mẫu', const Color(0xFFDC2626));
    }
    if (loai == 'cdha' && fileKq.isNotEmpty) {
      return ('Chờ BS đọc phim', const Color(0xFF4F46E5));
    }
    if (st == 'processing') {
      return (loai == 'cdha' ? 'Đang thực hiện chụp' : 'Đang chạy máy XN', _brandBlue);
    }
    return ('Chờ thực hiện', const Color(0xFFD97706));
  }

  (String, Color)? _evalBadge(String danhGia, bool nguyHiem) {
    if (nguyHiem) return ('Giá trị nguy hiểm', const Color(0xFFDC2626));
    switch (danhGia.toLowerCase()) {
      case 'high':
        return ('Cao (H)', const Color(0xFFDC2626));
      case 'low':
        return ('Thấp (L)', const Color(0xFFD97706));
      case 'normal':
        return ('Bình thường', _emerald);
      default:
        return null;
    }
  }

  String _docEvalLabel(String code) {
    switch (code) {
      case 'binh_thuong':
        return 'Bình thường';
      case 'theo_doi':
        return 'Cần theo dõi';
      case 'bat_thuong':
        return 'Bất thường — Cần xử trí';
      case 'can_lam_lai':
        return 'Đề nghị làm lại';
      default:
        return code;
    }
  }

  String _fmtDateTime(dynamic raw) {
    final s = raw?.toString().trim() ?? '';
    if (s.length < 10) return s;
    final datePart = s.substring(0, 10).split('-');
    final d = datePart.length == 3 ? '${datePart[2]}/${datePart[1]}/${datePart[0]}' : s.substring(0, 10);
    final timePart = s.length >= 16 ? s.substring(11, 16) : '';
    return timePart.isNotEmpty ? '$timePart • $d' : d;
  }

  List<Map<String, dynamic>> get _distinctPatients {
    final map = <int, String>{};
    for (final it in _items) {
      final id = int.tryParse('${it['MaBenhNhan'] ?? ''}');
      final name = it['TenBenhNhan']?.toString().trim() ?? '';
      if (id != null && name.isNotEmpty && !map.containsKey(id)) {
        map[id] = name;
      }
    }
    return map.entries.map((e) => {'id': e.key, 'name': e.value}).toList();
  }

  List<Map<String, dynamic>> get _filteredItems {
    final q = _searchQuery.trim().toLowerCase();
    return _items.where((item) {
      final loai = (item['loai_dich_vu']?.toString() ?? '').toLowerCase();
      final done = _isItemCompleted(item);

      if (_filter == 'xet_nghiem' && loai != 'xet_nghiem') return false;
      if (_filter == 'cdha' && loai != 'cdha') return false;
      if (_filter == 'done' && !done) return false;
      if (_filter == 'pending' && done) return false;
      if (_filter == 'alert' && !_isItemAlert(item)) return false;

      if (_patientFilterId != null && int.tryParse('${item['MaBenhNhan'] ?? ''}') != _patientFilterId) {
        return false;
      }

      if (q.isNotEmpty) {
        final ten = (item['TenDichVu']?.toString() ?? '').toLowerCase();
        final maMau = (item['ma_mau']?.toString() ?? '').toLowerCase();
        final maLk = '#${item['MaLichKham'] ?? ''}'.toLowerCase();
        final bs = (item['TenBacSiChiDinh']?.toString() ?? '').toLowerCase();
        if (!ten.contains(q) && !maMau.contains(q) && !maLk.contains(q) && !bs.contains(q)) {
          return false;
        }
      }
      return true;
    }).toList();
  }

  void _printClsItem(Map<String, dynamic> item) {
    final loaiRaw = (item['loai_dich_vu']?.toString() ?? '').toLowerCase();
    final donVi = item['don_vi_ket_qua']?.toString() ?? '';
    final minVal = item['gia_tri_tham_chieu_min']?.toString();
    final maxVal = item['gia_tri_tham_chieu_max']?.toString();
    final refStr = (minVal != null && maxVal != null) ? '$minVal – $maxVal $donVi'.trim() : '';

    HospitalPrintService.printDocument(
      context,
      title: 'PHIẾU KẾT QUẢ ${loaiRaw == 'cdha' ? 'CHẨN ĐOÁN HÌNH ẢNH' : 'XÉT NGHIỆM'} #${item['MaChiTietPhieu']}',
      fields: [
        ('Dịch vụ', item['TenDichVu']?.toString() ?? ''),
        if ((item['madichvuyte']?.toString() ?? '').isNotEmpty) ('Mã dịch vụ', item['madichvuyte'].toString()),
        if ((item['TenBenhNhan']?.toString() ?? '').isNotEmpty) ('Bệnh nhân', item['TenBenhNhan'].toString()),
        if ((item['MaLichKham']?.toString() ?? '').isNotEmpty) ('Mã ca khám', '#${item['MaLichKham']}'),
        if ((item['TenBacSiChiDinh']?.toString() ?? '').isNotEmpty) ('BS chỉ định', 'BS. ${item['TenBacSiChiDinh']}'),
        if ((item['ma_mau']?.toString() ?? '').isNotEmpty) ('Mã mẫu / ca', item['ma_mau'].toString()),
        if ((item['may_xet_nghiem']?.toString() ?? '').isNotEmpty) ('Thiết bị', item['may_xet_nghiem'].toString()),
        if ((item['ChiSo']?.toString() ?? '').isNotEmpty) ('Chỉ số', '${item['ChiSo']}${refStr.isNotEmpty ? ' (Tham chiếu: $refStr)' : ''}'),
        if ((item['KetQua']?.toString() ?? '').isNotEmpty) ('Kết quả', item['KetQua'].toString()),
        if ((item['mo_ta_cdha']?.toString() ?? '').isNotEmpty) ('Mô tả hình ảnh', item['mo_ta_cdha'].toString()),
        if ((item['nhan_xet_bs_cdha']?.toString() ?? '').isNotEmpty) ('Kết luận BS CĐHA', item['nhan_xet_bs_cdha'].toString()),
        if ((item['de_nghi_bs_cdha']?.toString() ?? '').isNotEmpty) ('Đề nghị', item['de_nghi_bs_cdha'].toString()),
        if ((item['danh_gia_bs']?.toString() ?? '').isNotEmpty) ('Nhận xét BS lâm sàng', item['danh_gia_bs'].toString()),
        if ((item['NguoiThucHien']?.toString() ?? '').isNotEmpty) ('Người thực hiện / BS đọc', item['NguoiThucHien'].toString()),
        if ((item['NgayCoKetQua']?.toString() ?? '').isNotEmpty) ('Thời gian trả KQ', _fmtDateTime(item['NgayCoKetQua'])),
      ],
    );
  }

  void _showDetailSheet(Map<String, dynamic> item) {
    final loaiRaw = (item['loai_dich_vu']?.toString() ?? '').toLowerCase();
    final (statusLabel, statusColor) = _statusInfo(item);
    final donVi = item['don_vi_ket_qua']?.toString() ?? '';
    final minVal = item['gia_tri_tham_chieu_min']?.toString();
    final maxVal = item['gia_tri_tham_chieu_max']?.toString();
    final refStr = (minVal != null && maxVal != null) ? '$minVal – $maxVal $donVi'.trim() : '';
    final fileKq = item['FileKetQua']?.toString().trim() ?? '';

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440, maxHeight: 700),
          child: Container(
            decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
            child: SingleChildScrollView(
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 26),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)))),
                  const SizedBox(height: 14),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(item['TenDichVu']?.toString() ?? 'Dịch vụ CLS', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                            const SizedBox(height: 3),
                            Text(
                              '${loaiRaw == 'cdha' ? 'Chẩn đoán hình ảnh' : 'Xét nghiệm'} • Phiếu #${item['MaChiTietPhieu']}',
                              style: const TextStyle(fontSize: 12, color: _inkMuted),
                            ),
                          ],
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                        decoration: BoxDecoration(color: statusColor.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(10)),
                        child: Text(statusLabel, style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: statusColor)),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  _detailRow('Bệnh nhân', item['TenBenhNhan']?.toString() ?? ''),
                  if ((item['MaLichKham']?.toString() ?? '').isNotEmpty) _detailRow('Mã ca khám', '#${item['MaLichKham']}'),
                  if ((item['madichvuyte']?.toString() ?? '').isNotEmpty) _detailRow('Mã dịch vụ', item['madichvuyte'].toString()),
                  if ((item['TenBacSiChiDinh']?.toString() ?? '').isNotEmpty) _detailRow('BS chỉ định', 'BS. ${item['TenBacSiChiDinh']}'),
                  if ((item['TenKhoa']?.toString() ?? '').isNotEmpty) _detailRow('Chuyên khoa', item['TenKhoa'].toString()),
                  if ((item['ma_mau']?.toString() ?? '').isNotEmpty) _detailRow('Mã mẫu / ca', item['ma_mau'].toString()),
                  if ((item['loai_benh_pham']?.toString() ?? '').isNotEmpty) _detailRow('Bệnh phẩm', item['loai_benh_pham'].toString()),
                  if ((item['may_xet_nghiem']?.toString() ?? '').isNotEmpty) _detailRow('Thiết bị', item['may_xet_nghiem'].toString()),
                  if ((item['NgayChiDinh']?.toString() ?? '').isNotEmpty) _detailRow('Thời điểm chỉ định', _fmtDateTime(item['NgayChiDinh'])),
                  if ((item['thoi_diem_lay_mau']?.toString() ?? '').isNotEmpty) _detailRow('Lấy mẫu / Chụp', _fmtDateTime(item['thoi_diem_lay_mau'])),
                  if ((item['NgayCoKetQua']?.toString() ?? '').isNotEmpty) _detailRow('Thời điểm trả KQ', _fmtDateTime(item['NgayCoKetQua'])),
                  if ((item['NguoiThucHien']?.toString() ?? '').isNotEmpty)
                    _detailRow(loaiRaw == 'cdha' ? 'BS đọc phim' : 'KTV thực hiện', item['NguoiThucHien'].toString()),
                  if ((item['GhiChuChiDinh']?.toString().trim() ?? '').isNotEmpty) _detailRow('Ghi chú chỉ định', item['GhiChuChiDinh'].toString()),
                  const Divider(height: 20),
                  if ((item['ChiSo']?.toString() ?? '').isNotEmpty)
                    _detailRow('Chỉ số đo', '${item['ChiSo']}${donVi.isNotEmpty ? ' $donVi' : ''}', valueColor: _brandBlue),
                  if (refStr.isNotEmpty) _detailRow('Ngưỡng bình thường', refStr),
                  if ((item['KetQua']?.toString() ?? '').isNotEmpty) _detailRow('Kết quả', item['KetQua'].toString()),
                  if ((item['mo_ta_cdha']?.toString() ?? '').isNotEmpty) _detailRow('Mô tả hình ảnh', item['mo_ta_cdha'].toString()),
                  if ((item['nhan_xet_bs_cdha']?.toString() ?? '').isNotEmpty) _detailRow('Kết luận BS CĐHA', item['nhan_xet_bs_cdha'].toString()),
                  if ((item['de_nghi_bs_cdha']?.toString() ?? '').isNotEmpty) _detailRow('Đề nghị', item['de_nghi_bs_cdha'].toString()),
                  if ((item['danh_gia_bs']?.toString() ?? '').isNotEmpty) _detailRow('Nhận xét BS lâm sàng', item['danh_gia_bs'].toString()),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      if (fileKq.isNotEmpty) ...[
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () {
                              Navigator.pop(ctx);
                              if (_isImageUrl(fileKq)) {
                                _openImageViewer(fileKq, item['TenDichVu']?.toString() ?? 'Phim CĐHA');
                              } else {
                                _openFileUrl(fileKq);
                              }
                            },
                            icon: Icon(_isImageUrl(fileKq) ? Icons.zoom_in_rounded : Icons.attach_file_rounded, size: 17),
                            label: Text(_isImageUrl(fileKq) ? 'Xem phim' : 'Mở tệp KQ', style: const TextStyle(fontWeight: FontWeight.w700)),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: _brandBlue,
                              side: const BorderSide(color: _brandBlue),
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                            ),
                          ),
                        ),
                        const SizedBox(width: 10),
                      ],
                      if (HospitalPrintService.canPrint)
                        Expanded(
                          child: FilledButton.icon(
                            onPressed: () {
                              Navigator.pop(ctx);
                              _printClsItem(item);
                            },
                            icon: const Icon(Icons.print_rounded, size: 17),
                            label: const Text('In phiếu KQ', style: TextStyle(fontWeight: FontWeight.w800)),
                            style: FilledButton.styleFrom(
                              backgroundColor: _brandBlue,
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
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
    );
  }

  Widget _detailRow(String label, String value, {Color? valueColor}) {
    if (value.trim().isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(width: 124, child: Text(label, style: const TextStyle(fontSize: 12.5, color: _inkMuted))),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: valueColor ?? _inkPrimary),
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
    final filtered = _filteredItems;
    final patients = _distinctPatients;
    final doneCount = _items.where(_isItemCompleted).length;
    final pendingCount = _items.length - doneCount;
    final alertCount = _items.where(_isItemAlert).length;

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
                if (!_loading && _error == null) _buildSummaryAndFilters(doneCount, pendingCount, alertCount, patients),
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
                                    FilledButton(onPressed: _loadData, style: FilledButton.styleFrom(backgroundColor: _brandBlue), child: const Text('Thử lại')),
                                  ],
                                ),
                              ),
                            )
                          : filtered.isEmpty
                              ? _buildEmptyState()
                              : RefreshIndicator(
                                  color: _brandBlue,
                                  onRefresh: _loadData,
                                  child: ListView.separated(
                                    padding: const EdgeInsets.fromLTRB(16, 10, 16, 28),
                                    itemCount: filtered.length,
                                    separatorBuilder: (_, _) => const SizedBox(height: 12),
                                    itemBuilder: (_, idx) => _buildCard(filtered[idx]),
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
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Kết quả Cận lâm sàng', style: TextStyle(color: Colors.white, fontSize: 17.5, fontWeight: FontWeight.w800)),
                        Text('Xét nghiệm • Chẩn đoán hình ảnh • Đồng bộ BS & KTV', style: TextStyle(color: Colors.white70, fontSize: 11.5)),
                      ],
                    ),
                  ),
                  IconButton(
                    onPressed: _loadData,
                    icon: const Icon(Icons.refresh_rounded, color: Colors.white, size: 22),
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
                    hintText: 'Tìm tên xét nghiệm, phim CĐHA, mã mẫu, ca khám...',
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

  Widget _buildSummaryAndFilters(int doneCount, int pendingCount, int alertCount, List<Map<String, dynamic>> patients) {
    final xnCount = _items.where((e) => e['loai_dich_vu'] == 'xet_nghiem').length;
    final cdhaCount = _items.where((e) => e['loai_dich_vu'] == 'cdha').length;

    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (_items.isNotEmpty) ...[
            Row(
              children: [
                Expanded(child: _statTile('Tổng phiếu', '${_items.length}', _brandBlue)),
                const SizedBox(width: 8),
                Expanded(child: _statTile('Đã có KQ', '$doneCount', _emerald)),
                const SizedBox(width: 8),
                Expanded(child: _statTile('Đang chờ', '$pendingCount', const Color(0xFFD97706))),
                if (alertCount > 0) ...[
                  const SizedBox(width: 8),
                  Expanded(child: _statTile('Cần lưu ý', '$alertCount', const Color(0xFFDC2626))),
                ],
              ],
            ),
            const SizedBox(height: 10),
          ],
          SizedBox(
            height: 35,
            child: ListView(
              scrollDirection: Axis.horizontal,
              children: [
                _filterPill('all', 'Tất cả (${_items.length})'),
                const SizedBox(width: 7),
                _filterPill('xet_nghiem', 'Xét nghiệm ($xnCount)'),
                const SizedBox(width: 7),
                _filterPill('cdha', 'CĐHA ($cdhaCount)'),
                const SizedBox(width: 7),
                _filterPill('done', 'Đã có KQ ($doneCount)'),
                const SizedBox(width: 7),
                _filterPill('pending', 'Đang chờ ($pendingCount)'),
                if (alertCount > 0) ...[
                  const SizedBox(width: 7),
                  _filterPill('alert', 'Cần lưu ý ($alertCount)', alertStyle: true),
                ],
              ],
            ),
          ),
          if (patients.length > 1) ...[
            const SizedBox(height: 8),
            SizedBox(
              height: 30,
              child: ListView(
                scrollDirection: Axis.horizontal,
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

  Widget _statTile(String label, String value, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 6),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(13),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        children: [
          Text(value, style: TextStyle(fontSize: 16, fontWeight: FontWeight.w900, color: color, fontFeatures: const [FontFeature.tabularFigures()])),
          const SizedBox(height: 1),
          Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: _inkMuted)),
        ],
      ),
    );
  }

  Widget _filterPill(String key, String label, {bool alertStyle = false}) {
    final active = _filter == key;
    final activeColor = alertStyle ? const Color(0xFFDC2626) : _brandBlue;
    return GestureDetector(
      onTap: () => setState(() => _filter = key),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: active ? activeColor : Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: active ? activeColor : const Color(0xFFE2E8F0)),
        ),
        child: Text(
          label,
          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : (alertStyle ? const Color(0xFFDC2626) : _inkPrimary)),
        ),
      ),
    );
  }

  Widget _patientPill(String label, int? id) {
    final active = _patientFilterId == id;
    return GestureDetector(
      onTap: () => setState(() => _patientFilterId = id),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: active ? const Color(0xFFE0F2FE) : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
        ),
        child: Text(label, style: TextStyle(fontSize: 11.5, fontWeight: active ? FontWeight.w700 : FontWeight.w500, color: active ? _brandBlue : _inkMuted)),
      ),
    );
  }

  Widget _buildEmptyState() {
    return RefreshIndicator(
      color: _brandBlue,
      onRefresh: _loadData,
      child: ListView(
        padding: const EdgeInsets.symmetric(horizontal: 28),
        children: [
          const SizedBox(height: 68),
          Container(
            width: 72,
            height: 72,
            decoration: const BoxDecoration(color: Color(0xFFE0F2FE), shape: BoxShape.circle),
            child: const Icon(Icons.biotech_rounded, size: 36, color: _brandBlue),
          ),
          const SizedBox(height: 14),
          const Text('Chưa có kết quả cận lâm sàng', textAlign: TextAlign.center, style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
          const SizedBox(height: 6),
          const Text(
            'Khi bác sĩ chỉ định Xét nghiệm hoặc Chẩn đoán hình ảnh, tiến độ lấy mẫu, chỉ số và hình ảnh phim sẽ đồng bộ tự động tại đây.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 12.5, color: _inkMuted, height: 1.45),
          ),
        ],
      ),
    );
  }

  Widget _buildCard(Map<String, dynamic> item) {
    final ten = item['TenDichVu']?.toString() ?? 'Dịch vụ CLS';
    final loaiRaw = (item['loai_dich_vu']?.toString() ?? '').toLowerCase();
    final isCdha = loaiRaw == 'cdha';
    final maLk = item['MaLichKham']?.toString() ?? '';
    final bs = item['TenBacSiChiDinh']?.toString() ?? '';
    final khoa = item['TenKhoa']?.toString() ?? '';
    final nguoiThucHien = item['NguoiThucHien']?.toString() ?? '';
    final maMau = item['ma_mau']?.toString() ?? '';
    final nguon = item['nguon_yeu_cau']?.toString() ?? '';
    final ketQua = item['KetQua']?.toString() ?? '';
    final chiSo = item['ChiSo']?.toString() ?? '';
    final donVi = item['don_vi_ket_qua']?.toString() ?? '';
    final minVal = double.tryParse('${item['gia_tri_tham_chieu_min'] ?? ''}');
    final maxVal = double.tryParse('${item['gia_tri_tham_chieu_max'] ?? ''}');
    final numericChiSo = double.tryParse(chiSo.replaceAll(',', '.').trim());
    final danhGia = item['danh_gia']?.toString() ?? '';
    final mucDoBs = item['muc_do_danh_gia']?.toString() ?? '';
    final danhGiaBs = item['danh_gia_bs']?.toString() ?? '';
    final nguyHiem = item['la_gia_tri_nguy_hiem'] == 1 || item['la_gia_tri_nguy_hiem'] == true;
    final lyDoTuChoi = item['ly_do_tu_choi_mau']?.toString().trim() ?? '';
    final moTaCdha = item['mo_ta_cdha']?.toString() ?? '';
    final nhanXetCdha = item['nhan_xet_bs_cdha']?.toString() ?? '';
    final deNghiCdha = item['de_nghi_bs_cdha']?.toString() ?? '';
    final fileKq = item['FileKetQua']?.toString().trim() ?? '';

    final (statusLabel, statusColor) = _statusInfo(item);
    final evalInfo = _evalBadge(danhGia, nguyHiem);

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: nguyHiem ? const Color(0xFFFCA5A5) : const Color(0xFFE2E8F0), width: nguyHiem ? 1.5 : 1),
        boxShadow: [BoxShadow(color: _inkPrimary.withValues(alpha: 0.04), blurRadius: 12, offset: const Offset(0, 4))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Top status strip
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
            decoration: BoxDecoration(
              color: statusColor.withValues(alpha: 0.09),
              borderRadius: const BorderRadius.vertical(top: Radius.circular(19)),
            ),
            child: Row(
              children: [
                Container(width: 8, height: 8, decoration: BoxDecoration(color: statusColor, shape: BoxShape.circle)),
                const SizedBox(width: 7),
                Text(statusLabel, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: statusColor)),
                const Spacer(),
                if (item['muc_uu_tien']?.toString() == 'khan') ...[
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    decoration: BoxDecoration(color: const Color(0xFFFEE2E2), borderRadius: BorderRadius.circular(8)),
                    child: const Text('Khẩn', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFFDC2626))),
                  ),
                  const SizedBox(width: 5),
                ],
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                  decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(8)),
                  child: Text(isCdha ? 'CĐHA' : 'Xét nghiệm', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: isCdha ? const Color(0xFF7C3AED) : _brandBlue)),
                ),
              ],
            ),
          ),

          Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(ten, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _inkPrimary)),
                          const SizedBox(height: 3),
                          Text(
                            '${maLk.isNotEmpty ? 'Ca #$maLk' : ''}${bs.isNotEmpty ? ' • BS. $bs' : ''}${khoa.isNotEmpty ? ' ($khoa)' : ''}',
                            style: const TextStyle(fontSize: 12, color: _inkMuted),
                          ),
                          if (maMau.isNotEmpty || nguon == 'benh_nhan_tu_yeu_cau')
                            Padding(
                              padding: const EdgeInsets.only(top: 3),
                              child: Text(
                                '${maMau.isNotEmpty ? 'Mã mẫu/ca: $maMau' : ''}${nguon == 'benh_nhan_tu_yeu_cau' ? ' • Tự đăng ký riêng' : ''}',
                                style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: _brandBlue),
                              ),
                            ),
                        ],
                      ),
                    ),
                    IconButton(
                      tooltip: 'Chi tiết phiếu',
                      onPressed: () => _showDetailSheet(item),
                      icon: const Icon(Icons.chevron_right_rounded, color: _inkMuted),
                      visualDensity: VisualDensity.compact,
                    ),
                  ],
                ),

                if (nguyHiem) ...[
                  const SizedBox(height: 10),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFEF2F2),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFFCA5A5)),
                    ),
                    child: const Row(
                      children: [
                        Icon(Icons.warning_amber_rounded, color: Color(0xFFDC2626), size: 18),
                        SizedBox(width: 7),
                        Expanded(
                          child: Text(
                            'Cảnh báo: Chỉ số ngưỡng nguy hiểm — Vui lòng gặp Bác sĩ tư vấn ngay!',
                            style: TextStyle(color: Color(0xFFB91C1C), fontWeight: FontWeight.w800, fontSize: 12),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],

                if (lyDoTuChoi.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFFFBEB),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFFDE68A)),
                    ),
                    child: Text(
                      'Yêu cầu lấy lại mẫu: $lyDoTuChoi',
                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF92400E)),
                    ),
                  ),
                ],

                // Numeric result + Reference Range Visual Bar
                if (chiSo.isNotEmpty || ketQua.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(14)),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (chiSo.isNotEmpty)
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  (donVi.isNotEmpty &&
                                          donVi != 'Định tính' &&
                                          !chiSo.trim().toLowerCase().endsWith(donVi.trim().toLowerCase()))
                                      ? '$chiSo $donVi'
                                      : chiSo,
                                  style: TextStyle(
                                    fontSize: 17,
                                    fontWeight: FontWeight.w900,
                                    color: evalInfo != null ? evalInfo.$2 : _brandBlue,
                                    fontFeatures: const [FontFeature.tabularFigures()],
                                  ),
                                ),
                              ),
                              if (evalInfo != null)
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                  decoration: BoxDecoration(color: evalInfo.$2.withValues(alpha: 0.14), borderRadius: BorderRadius.circular(8)),
                                  child: Text(evalInfo.$1, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: evalInfo.$2)),
                                ),
                            ],
                          ),
                        if (numericChiSo != null && minVal != null && maxVal != null && maxVal > minVal) ...[
                          const SizedBox(height: 8),
                          _buildReferenceBar(numericChiSo, minVal, maxVal, donVi),
                        ] else if (minVal != null && maxVal != null) ...[
                          const SizedBox(height: 4),
                          Text('Ngưỡng tham chiếu: $minVal – $maxVal $donVi', style: const TextStyle(fontSize: 11.5, color: _inkMuted)),
                        ],
                        if (ketQua.isNotEmpty) ...[
                          if (chiSo.isNotEmpty) const SizedBox(height: 6),
                          Text('Kết luận: $ketQua', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: _inkPrimary, height: 1.35)),
                        ],
                      ],
                    ),
                  ),
                ],

                // CĐHA description & doctor notes
                if (moTaCdha.isNotEmpty || nhanXetCdha.isNotEmpty || deNghiCdha.isNotEmpty) ...[
                  const SizedBox(height: 9),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(11),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF5F3FF),
                      borderRadius: BorderRadius.circular(13),
                      border: Border.all(color: const Color(0xFFDDD6FE)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (moTaCdha.isNotEmpty) Text('Mô tả hình ảnh: $moTaCdha', style: const TextStyle(fontSize: 12, color: _inkPrimary)),
                        if (nhanXetCdha.isNotEmpty) Text('Kết luận BS CĐHA: $nhanXetCdha', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Color(0xFF5B21B6))),
                        if (deNghiCdha.isNotEmpty) Text('Đề nghị: $deNghiCdha', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                      ],
                    ),
                  ),
                ],

                if (danhGiaBs.isNotEmpty || mucDoBs.isNotEmpty) ...[
                  const SizedBox(height: 9),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(11),
                    decoration: BoxDecoration(
                      color: const Color(0xFFECFDF5),
                      borderRadius: BorderRadius.circular(13),
                      border: Border.all(color: const Color(0xFFA7F3D0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Bác sĩ lâm sàng${mucDoBs.isNotEmpty ? ' • ${_docEvalLabel(mucDoBs)}' : ''}',
                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: Color(0xFF065F46)),
                        ),
                        if (danhGiaBs.isNotEmpty) Text(danhGiaBs, style: const TextStyle(fontSize: 12.5, color: _inkPrimary, height: 1.35)),
                      ],
                    ),
                  ),
                ],

                if (fileKq.isNotEmpty && _isImageUrl(fileKq)) ...[
                  const SizedBox(height: 10),
                  GestureDetector(
                    onTap: () => _openImageViewer(fileKq, ten),
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(14),
                      child: Stack(
                        alignment: Alignment.bottomRight,
                        children: [
                          Image.network(
                            _resolveUrl(fileKq),
                            height: 145,
                            width: double.infinity,
                            fit: BoxFit.cover,
                            cacheWidth: 640,
                            gaplessPlayback: true,
                            loadingBuilder: (_, child, progress) {
                              if (progress == null) return child;
                              return Container(
                                height: 145,
                                color: _surfaceBg,
                                alignment: Alignment.center,
                                child: const SizedBox(
                                  width: 22,
                                  height: 22,
                                  child: CircularProgressIndicator(strokeWidth: 2.2, color: _brandBlue),
                                ),
                              );
                            },
                            errorBuilder: (_, _, _) => Container(
                              height: 70,
                              color: _surfaceBg,
                              alignment: Alignment.center,
                              child: const Text('Chạm để mở tệp phim CĐHA', style: TextStyle(fontSize: 12, color: _inkMuted)),
                            ),
                          ),
                          Container(
                            margin: const EdgeInsets.all(8),
                            padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
                            decoration: BoxDecoration(color: Colors.black.withValues(alpha: 0.65), borderRadius: BorderRadius.circular(10)),
                            child: const Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(Icons.zoom_in_rounded, color: Colors.white, size: 15),
                                SizedBox(width: 4),
                                Text('Phóng to phim', style: TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700)),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],

                if (nguoiThucHien.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(
                    '${isCdha ? 'BS đọc phim' : 'KTV thực hiện'}: $nguoiThucHien',
                    style: const TextStyle(fontSize: 11.5, color: _inkMuted),
                  ),
                ],

                const Padding(padding: EdgeInsets.symmetric(vertical: 10), child: Divider(height: 1, color: Color(0xFFE2E8F0))),

                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    OutlinedButton.icon(
                      onPressed: () => _showDetailSheet(item),
                      icon: const Icon(Icons.visibility_outlined, size: 15),
                      label: const Text('Chi tiết phiếu', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: _brandBlue,
                        side: const BorderSide(color: Color(0xFFBFDBFE)),
                        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                        visualDensity: VisualDensity.compact,
                      ),
                    ),
                    if (fileKq.isNotEmpty)
                      FilledButton.icon(
                        onPressed: () {
                          if (_isImageUrl(fileKq)) {
                            _openImageViewer(fileKq, ten);
                          } else {
                            _openFileUrl(fileKq);
                          }
                        },
                        icon: Icon(_isImageUrl(fileKq) ? Icons.zoom_in_rounded : Icons.attach_file_rounded, size: 16),
                        label: Text(_isImageUrl(fileKq) ? 'Xem phim' : 'Tệp kết quả', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: FilledButton.styleFrom(
                          backgroundColor: _brandBlue,
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (HospitalPrintService.canPrint && _isItemCompleted(item))
                      OutlinedButton.icon(
                        onPressed: () => _printClsItem(item),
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

  Widget _buildReferenceBar(double val, double minVal, double maxVal, String unit) {
    final span = maxVal - minVal;
    final lowBound = minVal - span * 0.5;
    final highBound = maxVal + span * 0.5;
    final totalSpan = highBound - lowBound;
    final ratio = totalSpan > 0 ? ((val - lowBound) / totalSpan).clamp(0.02, 0.98) : 0.5;
    final isNormal = val >= minVal && val <= maxVal;
    final dotColor = isNormal ? _emerald : const Color(0xFFDC2626);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        LayoutBuilder(
          builder: (_, constraints) {
            final w = constraints.maxWidth;
            return SizedBox(
              height: 16,
              child: Stack(
                alignment: Alignment.centerLeft,
                children: [
                  Row(
                    children: [
                      Expanded(flex: 1, child: Container(height: 6, decoration: const BoxDecoration(color: Color(0xFFFDE68A), borderRadius: BorderRadius.horizontal(left: Radius.circular(6))))),
                      Expanded(flex: 2, child: Container(height: 6, color: const Color(0xFFA7F3D0))),
                      Expanded(flex: 1, child: Container(height: 6, decoration: const BoxDecoration(color: Color(0xFFFECACA), borderRadius: BorderRadius.horizontal(right: Radius.circular(6))))),
                    ],
                  ),
                  Positioned(
                    left: (w * ratio - 6).clamp(0.0, w - 12),
                    child: Container(
                      width: 12,
                      height: 12,
                      decoration: BoxDecoration(
                        color: dotColor,
                        shape: BoxShape.circle,
                        border: Border.all(color: Colors.white, width: 2),
                      ),
                    ),
                  ),
                ],
              ),
            );
          },
        ),
        const SizedBox(height: 3),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text('Thấp (< $minVal)', style: const TextStyle(fontSize: 10.5, color: _inkMuted)),
            Text('Bình thường ($minVal – $maxVal${unit.isNotEmpty ? ' $unit' : ''})', style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: _emerald)),
            Text('Cao (> $maxVal)', style: const TextStyle(fontSize: 10.5, color: _inkMuted)),
          ],
        ),
      ],
    );
  }
}
