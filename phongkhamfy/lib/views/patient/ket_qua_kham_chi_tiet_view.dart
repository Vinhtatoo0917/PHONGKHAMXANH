import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../config/api_config.dart';
import '../../services/hospital_api_service.dart';
import '../../services/hospital_print_service.dart';
import 'danh_gia_kham_view.dart';
import 'dat_lich_kham_view.dart';
import 'hoa_don_cua_toi_view.dart';
import 'nhac_uong_thuoc_view.dart';
import 'noi_tru_cua_toi_view.dart';
import 'vnpay_payment_view.dart';

class KetQuaKhamChiTietView extends StatefulWidget {
  final int? maLichKham;

  const KetQuaKhamChiTietView({super.key, this.maLichKham});

  @override
  State<KetQuaKhamChiTietView> createState() => _KetQuaKhamChiTietViewState();
}

class _KetQuaKhamChiTietViewState extends State<KetQuaKhamChiTietView> {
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
  Map<String, dynamic>? _detail;
  List<Map<String, dynamic>> _completedVisits = [];

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      if (widget.maLichKham != null) {
        final res = await HospitalApiService.get('/benhnhan/ket-qua-kham/${widget.maLichKham}');
        if (!mounted) return;
        if (res['success'] == true && res['data'] is Map) {
          setState(() {
            _detail = Map<String, dynamic>.from(res['data'] as Map);
            _loading = false;
          });
        } else {
          setState(() {
            _error = res['message']?.toString() ?? 'Không tải được chi tiết lượt khám.';
            _loading = false;
          });
        }
      } else {
        final res = await HospitalApiService.get('/benhnhan/ket-qua-kham');
        if (!mounted) return;
        if (res['success'] == true && res['data'] is List) {
          setState(() {
            _completedVisits = List<Map<String, dynamic>>.from(
              (res['data'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
            );
            _loading = false;
          });
        } else {
          setState(() {
            _error = res['message']?.toString() ?? 'Không tải được danh sách lượt khám.';
            _loading = false;
          });
        }
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = 'Lỗi kết nối: ${e.toString().replaceFirst('Exception: ', '')}';
        _loading = false;
      });
    }
  }

  double _toDouble(dynamic v) => v is num ? v.toDouble() : (double.tryParse('${v ?? 0}') ?? 0);

  String _fmtDate(dynamic raw) {
    final s = raw?.toString().trim() ?? '';
    if (s.length < 10) return s;
    final p = s.substring(0, 10).split('-');
    return p.length == 3 ? '${p[2]}/${p[1]}/${p[0]}' : s;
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

  Future<void> _openFile(String url) async {
    final uri = Uri.tryParse(_resolveUrl(url));
    if (uri != null && uri.hasScheme) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    } else if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Tệp kết quả: $url')));
    }
  }

  void _openImageViewer(String url, String title) {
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
                  Expanded(child: Text(title, style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700), overflow: TextOverflow.ellipsis)),
                  IconButton(icon: const Icon(Icons.open_in_new_rounded, color: Colors.white, size: 20), onPressed: () => _openFile(url)),
                  IconButton(icon: const Icon(Icons.close_rounded, color: Colors.white, size: 22), onPressed: () => Navigator.pop(ctx)),
                ],
              ),
            ),
            SizedBox(
              height: MediaQuery.of(ctx).size.height * 0.62,
              width: double.infinity,
              child: InteractiveViewer(
                minScale: 0.8,
                maxScale: 4.0,
                child: Image.network(
                  _resolveUrl(url),
                  fit: BoxFit.contain,
                  cacheWidth: 1440,
                  gaplessPlayback: true,
                  loadingBuilder: (_, child, progress) {
                    if (progress == null) return child;
                    return const Center(
                      child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white70),
                    );
                  },
                  errorBuilder: (_, _, _) => const Center(child: Text('Không tải được ảnh phim', style: TextStyle(color: Colors.white70))),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _printVisit() {
    if (_detail == null || widget.maLichKham == null) return;
    final d = _detail!;
    final visit = Map<String, dynamic>.from(d['visit'] ?? {});
    final kl = d['ket_luan'] is Map ? Map<String, dynamic>.from(d['ket_luan'] as Map) : <String, dynamic>{};
    final rxList = (d['don_thuoc'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();

    HospitalPrintService.printDocument(
      context,
      title: 'PHIẾU KẾT QUẢ KHÁM BỆNH #${widget.maLichKham}',
      fields: [
        if ((visit['TenBenhNhan']?.toString() ?? '').isNotEmpty) ('Bệnh nhân', visit['TenBenhNhan'].toString()),
        ('Chuyên khoa', visit['ChuyenKhoa']?.toString() ?? ''),
        ('Bác sĩ khám', 'BS. ${visit['TenBacSi'] ?? ''}'),
        ('Ngày khám', '${_fmtDate(visit['Ngay'])} (${visit['TenCa'] ?? ''})'),
        if ((visit['TenPhong']?.toString() ?? '').isNotEmpty) ('Phòng khám', visit['TenPhong'].toString()),
        ('Chẩn đoán', kl['ChanDoan']?.toString() ?? 'Chưa cập nhật'),
        if (kl['ma_icd10_chinh'] != null) ('Mã ICD-10', kl['ma_icd10_chinh'].toString()),
        if (kl['HuongDieuTri'] != null) ('Hướng điều trị', kl['HuongDieuTri'].toString()),
        if (kl['ngay_tai_kham'] != null) ('Hẹn tái khám', _fmtDate(kl['ngay_tai_kham'])),
      ],
      listHeader: const ['Tên thuốc', 'Số lượng', 'Liều dùng'],
      listRows: rxList
          .map((r) => ['${r['TenThuoc'] ?? ''}', '${r['SoLuong']} ${r['DonViTinh'] ?? ''}', '${r['LieuDung'] ?? ''}'])
          .toList(),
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
                          : widget.maLichKham != null
                              ? _buildDetailBody()
                              : _buildCompletedListBody(),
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
                    Text(
                      widget.maLichKham != null ? 'Chi tiết lần khám #${widget.maLichKham}' : 'Kết quả khám bệnh',
                      style: const TextStyle(color: Colors.white, fontSize: 17.5, fontWeight: FontWeight.w800),
                    ),
                    const Text('Sinh hiệu • Chẩn đoán • CLS • Đơn thuốc • Viện phí', style: TextStyle(color: Colors.white70, fontSize: 11.5)),
                  ],
                ),
              ),
              if (HospitalPrintService.canPrint && widget.maLichKham != null && _detail != null)
                IconButton(
                  onPressed: _printVisit,
                  tooltip: 'In phiếu kết quả',
                  icon: const Icon(Icons.print_rounded, color: Colors.white, size: 21),
                ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildCompletedListBody() {
    if (_completedVisits.isEmpty) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(24),
          child: Text('Bạn chưa có lượt khám hoàn tất nào.', textAlign: TextAlign.center, style: TextStyle(color: _inkMuted)),
        ),
      );
    }
    return RefreshIndicator(
      color: _brandBlue,
      onRefresh: _loadData,
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
        itemCount: _completedVisits.length,
        separatorBuilder: (_, _) => const SizedBox(height: 12),
        itemBuilder: (_, idx) {
          final v = _completedVisits[idx];
          final id = int.tryParse('${v['MaLichKham'] ?? ''}') ?? 0;
          return Container(
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: InkWell(
              borderRadius: BorderRadius.circular(18),
              onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => KetQuaKhamChiTietView(maLichKham: id))),
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Row(
                  children: [
                    Container(
                      width: 44,
                      height: 44,
                      decoration: BoxDecoration(color: const Color(0xFFE0F2FE), borderRadius: BorderRadius.circular(13)),
                      child: const Icon(Icons.assignment_turned_in_rounded, color: _brandBlue, size: 22),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(v['ChuyenKhoa']?.toString() ?? 'Khám bệnh', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _inkPrimary)),
                          const SizedBox(height: 2),
                          Text('BS. ${v['TenBacSi'] ?? ''} • ${_fmtDate(v['Ngay'])}', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                          if ((v['ChanDoan']?.toString() ?? '').isNotEmpty) ...[
                            const SizedBox(height: 4),
                            Text('Chẩn đoán: ${v['ChanDoan']}', maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _brandBlue)),
                          ],
                        ],
                      ),
                    ),
                    const Icon(Icons.chevron_right_rounded, color: _inkMuted),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildDetailBody() {
    final d = _detail ?? {};
    final visit = Map<String, dynamic>.from(d['visit'] ?? {});
    final sinhHieu = d['sinh_hieu'] is Map ? Map<String, dynamic>.from(d['sinh_hieu'] as Map) : null;
    final ketLuan = d['ket_luan'] is Map ? Map<String, dynamic>.from(d['ket_luan'] as Map) : null;
    final clsList = (d['can_lam_sang'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
    final rxList = (d['don_thuoc'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList();
    final hoaDon = d['hoa_don'] is Map ? Map<String, dynamic>.from(d['hoa_don'] as Map) : null;
    final nextStep = d['next_step'] is Map ? Map<String, dynamic>.from(d['next_step'] as Map) : null;

    final rxStatus = rxList.isNotEmpty ? (rxList.first['TrangThaiDonThuoc']?.toString() ?? '') : '';
    final rxDispensed = rxStatus == 'da_cap' || rxStatus == 'da_cap_phat' || rxStatus == 'completed';
    final totalRxCost = rxList.fold<double>(0, (sum, r) => sum + _toDouble(r['ThanhTien']));

    return RefreshIndicator(
      color: _brandBlue,
      onRefresh: _loadData,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
        children: [
          // Banner tóm tắt lượt khám
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              gradient: const LinearGradient(colors: [_navyDark, _navyMid], begin: Alignment.topLeft, end: Alignment.bottomRight),
              borderRadius: BorderRadius.circular(20),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(visit['ChuyenKhoa']?.toString() ?? 'Khám chuyên khoa', style: const TextStyle(color: Colors.white, fontSize: 17, fontWeight: FontWeight.w800)),
                    ),
                    if (visit['SoThuTu'] != null)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                        decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.18), borderRadius: BorderRadius.circular(10)),
                        child: Text('STT #${visit['SoThuTu']}', style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w800)),
                      ),
                  ],
                ),
                const SizedBox(height: 4),
                Text('BS. ${visit['TenBacSi'] ?? ''}${visit['TenPhong'] != null ? ' • ${visit['TenPhong']}' : ''}', style: const TextStyle(color: Colors.white70, fontSize: 13)),
                const SizedBox(height: 6),
                Text(
                  '${(visit['TenBenhNhan']?.toString() ?? '').isNotEmpty ? 'BN: ${visit['TenBenhNhan']} • ' : ''}${_fmtDate(visit['Ngay'])} (${visit['TenCa'] ?? ''})',
                  style: const TextStyle(color: Colors.white, fontSize: 12.5, fontWeight: FontWeight.w600),
                ),
                if ((visit['ly_do_kham']?.toString().trim() ?? '').isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                    decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(10)),
                    child: Text('Lý do khám: ${visit['ly_do_kham']}', style: const TextStyle(color: Colors.white, fontSize: 12)),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 14),

          if (nextStep != null) ...[
            _buildNextStepGuideCard(nextStep, hoaDon),
            const SizedBox(height: 12),
          ],

          // 1. Sinh hiệu (Y tá)
          if (sinhHieu != null) ...[
            _sectionCard(
              title: '1. Chỉ số sinh hiệu (Y tá đo)',
              icon: Icons.monitor_heart_outlined,
              child: GridView.count(
                crossAxisCount: 3,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisSpacing: 8,
                mainAxisSpacing: 8,
                childAspectRatio: 1.55,
                children: [
                  if (sinhHieu['nhiet_do'] != null) _vitalTile('Nhiệt độ', '${sinhHieu['nhiet_do']} °C', const Color(0xFFEA580C)),
                  if (sinhHieu['huyet_ap_tam_thu'] != null)
                    _vitalTile('Huyết áp', '${sinhHieu['huyet_ap_tam_thu']}/${sinhHieu['huyet_ap_tam_truong'] ?? '-'}', _brandBlue),
                  if (sinhHieu['nhip_tim'] != null) _vitalTile('Nhịp tim', '${sinhHieu['nhip_tim']} l/p', const Color(0xFFDC2626)),
                  if (sinhHieu['spo2'] != null) _vitalTile('SpO2', '${sinhHieu['spo2']} %', _emerald),
                  if (sinhHieu['nhip_tho'] != null) _vitalTile('Nhịp thở', '${sinhHieu['nhip_tho']} l/p', const Color(0xFF0D9488)),
                  if (sinhHieu['bmi'] != null) _vitalTile('BMI', '${sinhHieu['bmi']}', const Color(0xFF7C3AED)),
                ],
              ),
            ),
            const SizedBox(height: 12),
          ],

          // Kết luận của Bác sĩ
          _sectionCard(
            title: '${sinhHieu != null ? 2 : 1}. Kết luận & Hướng điều trị',
            icon: Icons.medical_information_outlined,
            child: ketLuan == null
                ? const Text('Bác sĩ chưa cập nhật kết luận khám.', style: TextStyle(fontSize: 13, color: _inkMuted))
                : Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Expanded(
                            child: Text(
                              ketLuan['ChanDoan']?.toString() ?? '-',
                              style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _inkPrimary),
                            ),
                          ),
                          if (ketLuan['ma_icd10_chinh'] != null)
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(color: const Color(0xFFE0F2FE), borderRadius: BorderRadius.circular(8)),
                              child: Text('ICD-10: ${ketLuan['ma_icd10_chinh']}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: _brandBlue)),
                            ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      if (ketLuan['TinhTrang'] != null) _kvRow('Tình trạng', ketLuan['TinhTrang'].toString()),
                      if (ketLuan['HuongDieuTri'] != null) _kvRow('Hướng điều trị', ketLuan['HuongDieuTri'].toString()),
                      if (ketLuan['ngay_tai_kham'] != null) ...[
                        const SizedBox(height: 10),
                        Container(
                          padding: const EdgeInsets.all(11),
                          decoration: BoxDecoration(
                            color: const Color(0xFFFFFBEB),
                            borderRadius: BorderRadius.circular(13),
                            border: Border.all(color: const Color(0xFFFDE68A)),
                          ),
                          child: Row(
                            children: [
                              const Icon(Icons.event_repeat_rounded, color: Color(0xFFD97706), size: 20),
                              const SizedBox(width: 9),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    const Text('Lịch hẹn tái khám của Bác sĩ', style: TextStyle(fontSize: 11.5, color: Color(0xFF92400E), fontWeight: FontWeight.w600)),
                                    Text(_fmtDate(ketLuan['ngay_tai_kham']), style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: Color(0xFFB45309))),
                                  ],
                                ),
                              ),
                              FilledButton(
                                onPressed: () => Navigator.push(
                                  context,
                                  MaterialPageRoute(
                                    builder: (_) => DatLichKhamView(initialKhoaName: visit['ChuyenKhoa']?.toString()),
                                  ),
                                ),
                                style: FilledButton.styleFrom(
                                  backgroundColor: const Color(0xFFD97706),
                                  padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 7),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                  visualDensity: VisualDensity.compact,
                                ),
                                child: const Text('Đặt tái khám', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800)),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ],
                  ),
          ),
          const SizedBox(height: 12),

          // Cận lâm sàng
          _sectionCard(
            title: '${sinhHieu != null ? 3 : 2}. Cận lâm sàng (${clsList.length})',
            icon: Icons.biotech_outlined,
            child: clsList.isEmpty
                ? const Text('Không có chỉ định cận lâm sàng trong lượt khám này.', style: TextStyle(fontSize: 13, color: _inkMuted))
                : Column(
                    children: clsList.map((c) {
                      final danger = c['la_gia_tri_nguy_hiem'] == 1 || c['la_gia_tri_nguy_hiem'] == true;
                      final fileUrl = c['FileKetQua']?.toString().trim() ?? '';
                      return Container(
                        width: double.infinity,
                        margin: const EdgeInsets.only(bottom: 10),
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: _surfaceBg,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: danger ? const Color(0xFFFCA5A5) : Colors.transparent),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(child: Text(c['TenDichVu']?.toString() ?? 'Dịch vụ CLS', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: _inkPrimary))),
                                if (danger)
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                    decoration: BoxDecoration(color: const Color(0xFFFEE2E2), borderRadius: BorderRadius.circular(7)),
                                    child: const Text('Nguy hiểm', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFFDC2626))),
                                  ),
                              ],
                            ),
                            if ((c['ChiSo']?.toString() ?? '').isNotEmpty)
                              Padding(
                                padding: const EdgeInsets.only(top: 4),
                                child: Builder(
                                  builder: (_) {
                                    final chiSo = c['ChiSo']?.toString().trim() ?? '';
                                    final donVi = c['don_vi_ket_qua']?.toString().trim() ?? '';
                                    final text = (donVi.isNotEmpty && !chiSo.toLowerCase().endsWith(donVi.toLowerCase()))
                                        ? '$chiSo $donVi'
                                        : chiSo;
                                    return Text('Chỉ số: $text', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _brandBlue));
                                  },
                                ),
                              ),
                            if ((c['KetQua']?.toString() ?? '').isNotEmpty)
                              Padding(padding: const EdgeInsets.only(top: 2), child: Text('Kết quả: ${c['KetQua']}', style: const TextStyle(fontSize: 12.5, color: _inkPrimary))),
                            if ((c['nhan_xet_bs_cdha']?.toString() ?? '').isNotEmpty)
                              Padding(padding: const EdgeInsets.only(top: 2), child: Text('Kết luận BS CĐHA: ${c['nhan_xet_bs_cdha']}', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF5B21B6)))),
                            if ((c['danh_gia_bs']?.toString() ?? '').isNotEmpty)
                              Padding(padding: const EdgeInsets.only(top: 2), child: Text('Nhận xét BS: ${c['danh_gia_bs']}', style: const TextStyle(fontSize: 12, color: _emerald, fontWeight: FontWeight.w600))),
                            if (fileUrl.isNotEmpty) ...[
                              const SizedBox(height: 8),
                              OutlinedButton.icon(
                                onPressed: () => _isImageUrl(fileUrl)
                                    ? _openImageViewer(fileUrl, c['TenDichVu']?.toString() ?? 'Phim CĐHA')
                                    : _openFile(fileUrl),
                                icon: Icon(_isImageUrl(fileUrl) ? Icons.zoom_in_rounded : Icons.attach_file_rounded, size: 15),
                                label: Text(_isImageUrl(fileUrl) ? 'Xem phim phóng to' : 'Mở tệp kết quả', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: _brandBlue,
                                  side: const BorderSide(color: Color(0xFFBFDBFE)),
                                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                  visualDensity: VisualDensity.compact,
                                ),
                              ),
                            ],
                          ],
                        ),
                      );
                    }).toList(),
                  ),
          ),
          const SizedBox(height: 12),

          // Đơn thuốc (Dược sĩ)
          _sectionCard(
            title: '${sinhHieu != null ? 4 : 3}. Đơn thuốc đã kê (${rxList.length})',
            icon: Icons.medication_outlined,
            trailing: rxList.isNotEmpty
                ? Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: (rxDispensed ? _emerald : const Color(0xFFD97706)).withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      rxDispensed ? 'Đã cấp phát' : 'Chờ nhận thuốc',
                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: rxDispensed ? _emerald : const Color(0xFFD97706)),
                    ),
                  )
                : null,
            child: rxList.isEmpty
                ? const Text('Không có đơn thuốc trong lượt khám này.', style: TextStyle(fontSize: 13, color: _inkMuted))
                : Column(
                    children: rxList.asMap().entries.map((entry) {
                      final i = entry.key;
                      final rx = entry.value;
                      return Container(
                        margin: EdgeInsets.only(bottom: i == rxList.length - 1 ? 0 : 8),
                        padding: const EdgeInsets.all(11),
                        decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(13)),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Container(
                              width: 26,
                              height: 26,
                              alignment: Alignment.center,
                              decoration: BoxDecoration(color: _brandBlue, borderRadius: BorderRadius.circular(8)),
                              child: Text('${i + 1}', style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w800)),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    '${rx['TenThuoc'] ?? ''}${(rx['HamLuong']?.toString() ?? '').isNotEmpty ? ' (${rx['HamLuong']})' : ''}',
                                    style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: _inkPrimary),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    'SL: ${rx['SoLuong'] ?? ''} ${rx['DonViTinh'] ?? ''}${rx['so_ngay_dung'] != null ? ' • ${rx['so_ngay_dung']} ngày' : ''}',
                                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _brandBlue),
                                  ),
                                  if (_toDouble(rx['DonGia']) > 0)
                                    Text(
                                      'Đơn giá: ${_money.format(_toDouble(rx['DonGia']))} • Thành tiền: ${_money.format(_toDouble(rx['ThanhTien']))}',
                                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: _emerald),
                                    ),
                                  if ((rx['LieuDung']?.toString() ?? '').isNotEmpty)
                                    Text('Cách dùng: ${rx['LieuDung']}', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                                ],
                              ),
                            ),
                          ],
                        ),
                      );
                    }).toList(),
                  ),
          ),
          if (rxList.isNotEmpty && totalRxCost > 0) ...[
            const SizedBox(height: 6),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              decoration: BoxDecoration(
                color: const Color(0xFFECFDF5),
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: const Color(0xFFA7F3D0)),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text('Tổng tiền thuốc theo đơn', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF065F46))),
                  Text(_money.format(totalRxCost), style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w900, color: Color(0xFF047857))),
                ],
              ),
            ),
          ],
          const SizedBox(height: 12),

          // 5. Viện phí & Hóa đơn (Thu ngân & BHYT)
          if (hoaDon != null) ...[
            _sectionCard(
              title: '5. Viện phí & Thanh toán',
              icon: Icons.receipt_long_outlined,
              trailing: Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: (hoaDon['TrangThai'] == 'paid' ? _emerald : const Color(0xFFD97706)).withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  hoaDon['TrangThai'] == 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán',
                  style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: hoaDon['TrangThai'] == 'paid' ? _emerald : const Color(0xFFD97706)),
                ),
              ),
              child: Column(
                children: [
                  _kvRow('Mã hóa đơn', '#${hoaDon['MaHoaDon']}'),
                  if (hoaDon['TongTien'] != null) _kvRow('Tổng chi phí', _money.format(_toDouble(hoaDon['TongTien']))),
                  if (_toDouble(hoaDon['da_coc']) > 0)
                    _kvRow('Đã đặt cọc trước', '- ${_money.format(_toDouble(hoaDon['da_coc']))}', valueColor: _emerald),
                  if (_toDouble(hoaDon['GiamBHYT']) > 0)
                    _kvRow('BHYT chi trả', '- ${_money.format(_toDouble(hoaDon['GiamBHYT']))}', valueColor: _emerald),
                  _kvRow(
                    hoaDon['TrangThai'] == 'paid' ? 'Số tiền đã thanh toán' : 'Còn phải thanh toán',
                    _money.format(_toDouble(hoaDon['SoTienPhaiTra'])),
                    valueColor: hoaDon['TrangThai'] == 'paid' ? _emerald : _brandBlue,
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const HoaDonCuaToiView())),
                          icon: const Icon(Icons.receipt_outlined, size: 16),
                          label: const Text('Xem hóa đơn', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: _brandBlue,
                            side: const BorderSide(color: _brandBlue),
                            padding: const EdgeInsets.symmetric(vertical: 11),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: FilledButton.icon(
                          onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const DanhGiaKhamView())),
                          icon: const Icon(Icons.star_rounded, size: 16),
                          label: const Text('Đánh giá BS', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 12.5)),
                          style: FilledButton.styleFrom(
                            backgroundColor: _brandBlue,
                            padding: const EdgeInsets.symmetric(vertical: 11),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildNextStepGuideCard(
    Map<String, dynamic> nextStep,
    Map<String, dynamic>? hoaDon,
  ) {
    final action = nextStep['action']?.toString() ?? 'done';
    final title = nextStep['title']?.toString() ?? 'Hướng dẫn bước tiếp theo';
    final location = nextStep['location']?.toString() ?? '';
    final description = nextStep['description']?.toString() ?? '';
    final steps = (nextStep['steps'] as List? ?? [])
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
    final firstPendingIdx = steps.indexWhere((s) => s['done'] != true);

    final Color accent;
    final Color bg;
    final IconData icon;
    if (action == 'pay_invoice') {
      accent = const Color(0xFFB45309);
      bg = const Color(0xFFFFFBEB);
      icon = Icons.payments_rounded;
    } else if (action == 'do_cls') {
      accent = const Color(0xFF0369A1);
      bg = const Color(0xFFF0F9FF);
      icon = Icons.biotech_rounded;
    } else if (action == 'inpatient') {
      accent = const Color(0xFF7C3AED);
      bg = const Color(0xFFF5F3FF);
      icon = Icons.local_hospital_rounded;
    } else {
      accent = _emerald;
      bg = const Color(0xFFECFDF5);
      icon = Icons.directions_walk_rounded;
    }

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: accent.withValues(alpha: 0.35)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(7),
                decoration: BoxDecoration(
                  color: accent.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Icon(icon, size: 18, color: accent),
              ),
              const SizedBox(width: 9),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'LÀM GÌ TIẾP THEO',
                      style: TextStyle(
                        fontSize: 10,
                        fontWeight: FontWeight.w800,
                        color: accent,
                        letterSpacing: 0.5,
                      ),
                    ),
                    Text(
                      title,
                      style: TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w900,
                        color: accent,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (location.isNotEmpty) ...[
            const SizedBox(height: 8),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Row(
                children: [
                  Icon(Icons.location_on_rounded, size: 15, color: accent),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      'Nơi đến: $location',
                      style: const TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                        color: _inkPrimary,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ],
          if (description.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              description,
              style: const TextStyle(
                fontSize: 12.5,
                height: 1.4,
                color: _inkPrimary,
              ),
            ),
          ],
          if (steps.isNotEmpty) ...[
            const SizedBox(height: 12),
            ...List.generate(steps.length, (idx) {
              final step = steps[idx];
              final isDone = step['done'] == true;
              final isCurrent = idx == firstPendingIdx;
              final stepTitle = step['title']?.toString() ?? 'Bước ${idx + 1}';
              final stepDetail = step['detail']?.toString() ?? '';
              final stepAction = step['action']?.toString();

              return Container(
                margin: EdgeInsets.only(bottom: idx == steps.length - 1 ? 0 : 8),
                padding: const EdgeInsets.all(11),
                decoration: BoxDecoration(
                  color: isCurrent
                      ? Colors.white
                      : (isDone
                          ? Colors.white.withValues(alpha: 0.65)
                          : Colors.white.withValues(alpha: 0.45)),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: isCurrent
                        ? accent.withValues(alpha: 0.55)
                        : (isDone
                            ? _emerald.withValues(alpha: 0.35)
                            : const Color(0xFFE2E8F0)),
                    width: isCurrent ? 1.3 : 1,
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        if (isDone)
                          const Icon(
                            Icons.check_circle_rounded,
                            size: 20,
                            color: _emerald,
                          )
                        else
                          Container(
                            width: 20,
                            height: 20,
                            alignment: Alignment.center,
                            decoration: BoxDecoration(
                              color: isCurrent
                                  ? accent
                                  : const Color(0xFFCBD5E1),
                              shape: BoxShape.circle,
                            ),
                            child: Text(
                              '${idx + 1}',
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w800,
                                color: isCurrent
                                    ? Colors.white
                                    : _inkPrimary,
                              ),
                            ),
                          ),
                        const SizedBox(width: 9),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Expanded(
                                    child: Text(
                                      stepTitle,
                                      style: TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w800,
                                        color: isDone ? _emerald : _inkPrimary,
                                      ),
                                    ),
                                  ),
                                  if (isDone)
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                          horizontal: 6, vertical: 2),
                                      decoration: BoxDecoration(
                                        color:
                                            _emerald.withValues(alpha: 0.12),
                                        borderRadius: BorderRadius.circular(6),
                                      ),
                                      child: const Text(
                                        'Đã xong',
                                        style: TextStyle(
                                          fontSize: 10,
                                          fontWeight: FontWeight.w800,
                                          color: _emerald,
                                        ),
                                      ),
                                    )
                                  else if (isCurrent)
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                          horizontal: 6, vertical: 2),
                                      decoration: BoxDecoration(
                                        color: accent.withValues(alpha: 0.12),
                                        borderRadius: BorderRadius.circular(6),
                                      ),
                                      child: Text(
                                        'Bước hiện tại',
                                        style: TextStyle(
                                          fontSize: 10,
                                          fontWeight: FontWeight.w800,
                                          color: accent,
                                        ),
                                      ),
                                    ),
                                ],
                              ),
                              if (stepDetail.isNotEmpty) ...[
                                const SizedBox(height: 3),
                                Text(
                                  stepDetail,
                                  style: const TextStyle(
                                    fontSize: 12,
                                    height: 1.35,
                                    color: _inkMuted,
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ),
                      ],
                    ),
                    if (!isDone && stepAction != null && stepAction.isNotEmpty) ...[
                      const SizedBox(height: 9),
                      _buildStepActionButton(stepAction, accent, hoaDon),
                    ],
                  ],
                ),
              );
            }),
          ] else if (action == 'pay_invoice' || action == 'do_cls') ...[
            const SizedBox(height: 10),
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                onPressed: () => _handleStepAction('pay_invoice', hoaDon),
                icon: const Icon(Icons.qr_code_2_rounded, size: 17),
                label: const Text('Thanh toán viện phí / Xem hóa đơn'),
                style: FilledButton.styleFrom(
                  backgroundColor: accent,
                  padding: const EdgeInsets.symmetric(vertical: 10),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(11)),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildStepActionButton(
    String stepAction,
    Color accent,
    Map<String, dynamic>? hoaDon,
  ) {
    final IconData btnIcon;
    final String btnLabel;
    if (stepAction == 'pay_invoice') {
      btnIcon = Icons.qr_code_2_rounded;
      btnLabel = 'Thanh toán PayOS QR ngay';
    } else if (stepAction == 'med_reminder') {
      btnIcon = Icons.alarm_rounded;
      btnLabel = 'Mở Nhắc uống thuốc';
    } else if (stepAction == 'inpatient') {
      btnIcon = Icons.local_hospital_rounded;
      btnLabel = 'Mở Nội trú & Tạm ứng';
    } else {
      btnIcon = Icons.arrow_forward_rounded;
      btnLabel = 'Thực hiện ngay';
    }

    return SizedBox(
      width: double.infinity,
      child: FilledButton.icon(
        onPressed: () => _handleStepAction(stepAction, hoaDon),
        icon: Icon(btnIcon, size: 16),
        label: Text(
          btnLabel,
          style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 12.5),
        ),
        style: FilledButton.styleFrom(
          backgroundColor: accent,
          padding: const EdgeInsets.symmetric(vertical: 9),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
        ),
      ),
    );
  }

  Future<void> _handleStepAction(
    String stepAction,
    Map<String, dynamic>? hoaDon,
  ) async {
    if (stepAction == 'pay_invoice') {
      await _payInvoiceViaPayos(hoaDon);
      return;
    }
    if (stepAction == 'med_reminder') {
      await Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => const NhacUongThuocView()),
      );
      if (mounted) _loadData();
      return;
    }
    if (stepAction == 'inpatient') {
      await Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => const NoiTruCuaToiView()),
      );
      if (mounted) _loadData();
    }
  }

  Future<void> _payInvoiceViaPayos(Map<String, dynamic>? hoaDon) async {
    final maHoaDon = hoaDon?['MaHoaDon']?.toString() ?? '';
    final isPaid = hoaDon?['TrangThai']?.toString() == 'paid';
    final amount = _toDouble(hoaDon?['SoTienPhaiTra'] ?? hoaDon?['TongTien']);
    if (maHoaDon.isEmpty || isPaid || amount <= 0) {
      await Navigator.push(
        context,
        MaterialPageRoute(builder: (_) => const HoaDonCuaToiView()),
      );
      if (mounted) _loadData();
      return;
    }

    bool dialogOpen = true;
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (_) => const AlertDialog(
        content: Row(
          children: [
            CircularProgressIndicator(),
            SizedBox(width: 16),
            Expanded(child: Text('Đang tạo mã QR thanh toán PayOS...')),
          ],
        ),
      ),
    );

    try {
      final res = await HospitalApiService.post('/payos/create-payment', {
        'maHoaDon': maHoaDon,
        'soTien': amount,
        if (kIsWeb) 'app_return_url': Uri.base.origin,
      });

      if (!mounted) return;
      if (dialogOpen) {
        dialogOpen = false;
        Navigator.pop(context);
      }

      if (res['success'] == true) {
        final paymentUrl = res['data']?['payment_url']?.toString() ?? '';
        final orderCode = res['data']?['orderCode']?.toString();
        final qrCode = res['data']?['qrCode']?.toString();
        final serverAmount =
            _toDouble(res['data']?['amount'] ?? res['data']?['SoTien'] ?? amount);
        if (paymentUrl.isEmpty) {
          throw Exception('Không nhận được liên kết thanh toán PayOS');
        }
        final paid = await showPayosQrModal(
          context,
          paymentUrl: paymentUrl,
          maHoaDon: maHoaDon,
          orderCode: orderCode,
          qrCode: qrCode,
          soTien: serverAmount,
          loaiHoaDon: 'Viện phí khám bệnh',
        );
        if (paid == true && mounted) {
          _loadData();
        }
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              res['message']?.toString() ?? 'Không thể tạo mã thanh toán PayOS',
            ),
            backgroundColor: Colors.red,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      if (dialogOpen) {
        dialogOpen = false;
        Navigator.pop(context);
      }
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Lỗi tạo mã thanh toán: $e'),
          backgroundColor: Colors.red,
        ),
      );
    }
  }

  Widget _sectionCard({required String title, required IconData icon, required Widget child, Widget? trailing}) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 18, color: _brandBlue),
              const SizedBox(width: 7),
              Expanded(child: Text(title, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: _inkPrimary))),
              if (trailing != null) trailing,
            ],
          ),
          const SizedBox(height: 11),
          child,
        ],
      ),
    );
  }

  Widget _vitalTile(String label, String value, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 7),
      decoration: BoxDecoration(color: color.withValues(alpha: 0.08), borderRadius: BorderRadius.circular(12)),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(label, style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: _inkMuted)),
          const SizedBox(height: 2),
          Text(
            value,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w900, color: color, fontFeatures: const [FontFeature.tabularFigures()]),
          ),
        ],
      ),
    );
  }

  Widget _kvRow(String label, String value, {Color? valueColor}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3.5),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(width: 122, child: Text(label, style: const TextStyle(fontSize: 12.5, color: _inkMuted))),
          Expanded(
            child: Text(value, textAlign: TextAlign.right, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: valueColor ?? _inkPrimary)),
          ),
        ],
      ),
    );
  }
}
