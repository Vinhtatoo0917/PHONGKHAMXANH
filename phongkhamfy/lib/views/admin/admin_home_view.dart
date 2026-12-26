import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../controllers/auth_controller.dart';
import '../../services/app_notification_service.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/actor_avatar_button.dart';
import '../../widgets/medicore_ui.dart';
import '../../widgets/staff_hr_sheet.dart';
import '../auth/login_view.dart';
import 'benh_view.dart';
import 'dich_vu_view.dart';
import 'khoa_view.dart';
import 'manage_thuoc_view.dart';
import 'mau_lich_tuan_ngay_le_view.dart';
import 'quan_ly_banner_view.dart';
import 'quan_ly_benh_nhan_view.dart';
import 'quan_ly_ca_kham_view.dart';
import 'quan_ly_danh_gia_view.dart';
import 'quan_ly_tu_van_view.dart';
import 'quan_ly_lich_kham_view.dart';
import 'quan_ly_lich_lam_viec_view.dart';
import 'quan_ly_lich_truc_view.dart';
import 'quan_ly_nhan_vien_view.dart';
import 'quan_ly_phong_benh_view.dart';
import 'quan_ly_phong_kham_view.dart';
import 'thong_ke_view.dart';

class AdminHomeView extends StatefulWidget {
  final String tenNguoiDung;
  final String email;

  const AdminHomeView({
    super.key,
    required this.tenNguoiDung,
    required this.email,
  });

  @override
  State<AdminHomeView> createState() => _AdminHomeViewState();
}

class _AdminHomeViewState extends State<AdminHomeView> {
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  static const List<({String value, String label, IconData icon})> _broadcastTargets = [
    (value: 'all', label: 'Tất cả', icon: Icons.groups_rounded),
    (value: 'bacsi', label: 'Bác sĩ', icon: Icons.medical_services_rounded),
    (value: 'yta', label: 'Y tá', icon: Icons.health_and_safety_rounded),
    (value: 'duocsi', label: 'Dược sĩ', icon: Icons.medication_rounded),
    (value: 'checkin', label: 'Lễ tân', icon: Icons.support_agent_rounded),
    (value: 'thungan', label: 'Thu ngân', icon: Icons.payments_rounded),
    (value: 'ktv_xn', label: 'KTV XN', icon: Icons.science_rounded),
    (value: 'ktv_cdha', label: 'KTV CĐHA', icon: Icons.biotech_rounded),
    (value: 'BenhNhan', label: 'Bệnh nhân', icon: Icons.person_rounded),
  ];

  final _authService = DichVuXacThuc();
  Map<String, dynamic> _stats = {};
  List<Map<String, dynamic>> _logs = [];
  int _freeBedsCount = 0;
  int _lowDrugsCount = 0;
  bool _loading = true;
  bool _loadingInFlight = false;
  bool _sendingBroadcast = false;
  bool _savingPolicy = false;

  String _policyScope = 'toan_vien';
  int? _policyScopeId;
  List<Map<String, dynamic>> _khoas = [];
  List<Map<String, dynamic>> _bacSis = [];
  bool _yeuCauCoc = false;
  final _soTienCocCtrl = TextEditingController(text: '100000');
  final _gioHoanCtrl = TextEditingController(text: '24');
  final _tbTitleCtrl = TextEditingController();
  final _tbBodyCtrl = TextEditingController();
  final _auditSearchCtrl = TextEditingController();
  String _broadcastRole = 'all';
  String _auditQuery = '';

  @override
  void initState() {
    super.initState();
    _loadAll();
  }

  @override
  void dispose() {
    _soTienCocCtrl.dispose();
    _gioHoanCtrl.dispose();
    _tbTitleCtrl.dispose();
    _tbBodyCtrl.dispose();
    _auditSearchCtrl.dispose();
    super.dispose();
  }

  Map<String, dynamic> _asMap(dynamic v) =>
      v is Map ? Map<String, dynamic>.from(v) : <String, dynamic>{};

  List<Map<String, dynamic>> _asList(dynamic v) =>
      v is List ? v.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList() : [];

  Future<void> _loadAll() async {
    if (_loadingInFlight) return;
    _loadingInFlight = true;
    if (mounted) setState(() => _loading = true);
    try {
      final results = await Future.wait<dynamic>([
        HospitalApiService.get('/admin/dashboard-stats').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/admin/audit-logs?limit=50').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/chinh-sach-dat-lich').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/noi-tru/giuong-trong').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/duoc/canh-bao-ton-kho').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/admin/khoa').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/admin/bac-si').catchError((_) => <String, dynamic>{}),
      ]);
      if (!mounted) return;

      final stData = _asMap(results[0]['data']);
      final logsList = _asList(results[1]['data']);
      final polData = _asMap(results[2]['data']);
      final bedsList = _asList(results[3]['data']);
      final stockData = _asMap(results[4]['data']);
      final lowDrugsList = _asList(stockData['thuoc_sap_het']);
      final khoasList = _asList(results[5]['data']);
      final bacSisList = _asList(results[6]['data']);

      setState(() {
        _stats = stData;
        _logs = logsList;
        _freeBedsCount = bedsList.length;
        _lowDrugsCount = lowDrugsList.length;
        _khoas = khoasList;
        _bacSis = bacSisList;
        _yeuCauCoc = polData['yeu_cau_coc'] == true || polData['yeu_cau_coc'] == 1;
        _soTienCocCtrl.text = (polData['so_tien_coc'] ?? 100000).toString();
        _gioHoanCtrl.text = (polData['hoan_coc_truoc_gio'] ?? 24).toString();
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    } finally {
      _loadingInFlight = false;
    }
  }

  Future<void> _logout() async {
    ActorAvatarButton.clearCache();
    await _authService.dangXuat();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const ManHinhDangNhap()),
      (_) => false,
    );
  }

  String _formatCompactCurrency(num amount) {
    if (amount >= 1000000) {
      final tr = amount / 1000000;
      return '${tr.toStringAsFixed(tr.truncateToDouble() == tr ? 0 : 1)} Tr';
    }
    return '${NumberFormat('#,###', 'vi_VN').format(amount)} đ';
  }

  Widget _menuCard(IconData icon, String label, String subtitle, Color color, Widget page) {
    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => page)),
        borderRadius: BorderRadius.circular(20),
        child: Container(
          padding: const EdgeInsets.all(15),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(20),
            border: Border.all(color: const Color(0xFFE6ECF4)),
            boxShadow: [
              BoxShadow(
                color: _brandDark.withValues(alpha: 0.05),
                blurRadius: 16,
                offset: const Offset(0, 6),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Container(
                    width: 44,
                    height: 44,
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        colors: [color, color.withValues(alpha: 0.78)],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      borderRadius: BorderRadius.circular(14),
                      boxShadow: [
                        BoxShadow(
                          color: color.withValues(alpha: 0.25),
                          blurRadius: 10,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Icon(icon, color: Colors.white, size: 22),
                  ),
                  const Icon(Icons.arrow_forward_ios_rounded, size: 13, color: Color(0xFF9FB3C8)),
                ],
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: _ink,
                      fontWeight: FontWeight.w800,
                      fontSize: 14,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: _muted,
                      fontSize: 11.5,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildMobileOverviewTab() {
    final revenueNum = num.tryParse('${_stats['revenue'] ?? 0}') ?? 0;
    final todayStr = DateFormat('dd/MM/yyyy').format(DateTime.now());
    final cleanName = widget.tenNguoiDung.contains('@') ? 'Quản trị viên' : widget.tenNguoiDung;

    return RefreshIndicator(
      onRefresh: _loadAll,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (_loading)
              const Padding(
                padding: EdgeInsets.only(bottom: 10),
                child: ClipRRect(
                  borderRadius: BorderRadius.all(Radius.circular(4)),
                  child: LinearProgressIndicator(minHeight: 3),
                ),
              ),
            // Hero card điều hành nhanh
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [_brandDark, _brandBlue, _brandTeal],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(22),
                boxShadow: [
                  BoxShadow(
                    color: _brandDark.withValues(alpha: 0.18),
                    blurRadius: 22,
                    offset: const Offset(0, 10),
                  ),
                ],
              ),
              clipBehavior: Clip.antiAlias,
              child: Stack(
                children: [
                  Positioned(
                    right: -24,
                    top: -28,
                    child: Container(
                      width: 110,
                      height: 110,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        color: Colors.white.withValues(alpha: 0.08),
                      ),
                    ),
                  ),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Wrap(
                        spacing: 8,
                        runSpacing: 6,
                        crossAxisAlignment: WrapCrossAlignment.center,
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.16),
                              borderRadius: BorderRadius.circular(20),
                            ),
                            child: Text(
                              'Hôm nay • $todayStr',
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ),
                          if (_lowDrugsCount > 0)
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                              decoration: BoxDecoration(
                                color: const Color(0xFFDC2626),
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const Icon(Icons.warning_amber_rounded, color: Colors.white, size: 13),
                                  const SizedBox(width: 4),
                                  Text(
                                    '$_lowDrugsCount thuốc sắp hết',
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 11,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      Text(
                        'Xin chào, $cleanName',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 18,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        'Theo dõi vận hành bệnh viện & xử lý nhanh trên di động',
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.82),
                          fontSize: 12.5,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 18),
            const Text(
              'CHỈ SỐ VẬN HÀNH HÔM NAY',
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w800,
                letterSpacing: 0.6,
                color: _muted,
              ),
            ),
            const SizedBox(height: 10),
            MediCoreResponsiveStats(
              children: [
                MediCoreStatCard(
                  label: 'Doanh thu hôm nay',
                  value: _formatCompactCurrency(revenueNum),
                  icon: Icons.payments_rounded,
                  color: const Color(0xFF0F766E),
                ),
                MediCoreStatCard(
                  label: 'Lịch khám hôm nay',
                  value: '${_stats['today_appointments'] ?? 0}',
                  icon: Icons.event_available_rounded,
                  color: const Color(0xFFD97706),
                ),
                MediCoreStatCard(
                  label: 'Giường trống',
                  value: '$_freeBedsCount',
                  icon: Icons.bed_rounded,
                  color: const Color(0xFF1D4ED8),
                ),
                MediCoreStatCard(
                  label: 'Thuốc dưới ngưỡng',
                  value: '$_lowDrugsCount',
                  icon: Icons.medication_liquid_rounded,
                  color: _lowDrugsCount > 0 ? const Color(0xFFDC2626) : const Color(0xFF64748B),
                ),
                MediCoreStatCard(
                  label: 'Tổng bệnh nhân',
                  value: '${_stats['total_patients'] ?? 0}',
                  icon: Icons.people_rounded,
                  color: _brandBlue,
                ),
                MediCoreStatCard(
                  label: 'Tổng bác sĩ',
                  value: '${_stats['total_doctors'] ?? 0}',
                  icon: Icons.medical_services_rounded,
                  color: _brandTeal,
                ),
              ],
            ),
            const SizedBox(height: 20),
            const Text(
              'ĐIỀU HÀNH NHANH TRÊN ĐIỆN THOẠI',
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w800,
                letterSpacing: 0.6,
                color: _muted,
              ),
            ),
            const SizedBox(height: 10),
            GridView.count(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              crossAxisCount: 2,
              crossAxisSpacing: 12,
              mainAxisSpacing: 12,
              childAspectRatio: 1.24,
              children: [
                _menuCard(
                  Icons.bar_chart_rounded,
                  'Thống kê',
                  'Doanh thu & lượt khám',
                  const Color(0xFF0F766E),
                  const ThongKeView(),
                ),
                _menuCard(
                  Icons.event_available_rounded,
                  'Lịch khám',
                  'Theo dõi lịch hẹn',
                  _brandBlue,
                  const QuanLyLichKhamView(),
                ),
                _menuCard(
                  Icons.nightlight_round,
                  'Lịch trực 24/7',
                  'Ca trực nhân sự',
                  const Color(0xFFD97706),
                  const QuanLyLichTrucView(),
                ),
                _menuCard(
                  Icons.support_agent_rounded,
                  'Tư vấn BN',
                  'Tin nhắn & giải đáp',
                  const Color(0xFF2563EB),
                  const QuanLyTuVanView(),
                ),
                _menuCard(
                  Icons.star_rate_rounded,
                  'Đánh giá KH',
                  'Phản hồi dịch vụ',
                  const Color(0xFFB45309),
                  const QuanLyDanhGiaView(),
                ),
              ],
            ),
            const SizedBox(height: 16),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(14),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: const Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Icon(Icons.desktop_windows_rounded, size: 18, color: _brandBlue),
                  SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'Các tác vụ bảng dữ liệu lớn & cấu hình hệ thống (Nhân viên, Bệnh nhân, Khoa, Thuốc, Dịch vụ, Phòng khám, Ca khám, Banner, Chính sách cọc) được tối ưu riêng trên Web Portal / Desktop.',
                      style: TextStyle(fontSize: 12, color: _muted, height: 1.4),
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildOverviewTab() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          MediCoreResponsiveStats(
            children: [
              MediCoreStatCard(label: 'Tổng bệnh nhân', value: '${_stats['total_patients'] ?? 0}', icon: Icons.people_rounded, color: AppColors.primary),
              MediCoreStatCard(label: 'Tổng bác sĩ', value: '${_stats['total_doctors'] ?? 0}', icon: Icons.medical_services_rounded, color: AppColors.accent),
              MediCoreStatCard(label: 'Lịch khám hôm nay', value: '${_stats['today_appointments'] ?? 0}', icon: Icons.event_available_rounded, color: AppColors.warning),
              MediCoreStatCard(label: 'Doanh thu hôm nay', value: _formatCompactCurrency(num.tryParse('${_stats['revenue'] ?? 0}') ?? 0), icon: Icons.payments_rounded, color: Colors.green),
              MediCoreStatCard(label: 'Giường trống', value: '$_freeBedsCount', icon: Icons.bed_rounded, color: Colors.blue),
              MediCoreStatCard(label: 'Thuốc dưới ngưỡng', value: '$_lowDrugsCount', icon: Icons.warning_amber_rounded, color: _lowDrugsCount > 0 ? Colors.red : Colors.grey),
            ],
          ),
          const SizedBox(height: 20),
          Text('QUẢN LÝ DANH MỤC & HỆ THỐNG', style: AppText.caption.copyWith(fontWeight: FontWeight.w700)),
          const SizedBox(height: 10),
          LayoutBuilder(
            builder: (ctx, c) {
              final w = c.maxWidth;
              final cols = w < 520 ? 2 : (w < 900 ? 3 : (w < 1150 ? 4 : 6));
              return GridView.count(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                crossAxisCount: cols,
                crossAxisSpacing: 12,
                mainAxisSpacing: 12,
                childAspectRatio: 1.12,
                children: [
                  _menuCard(Icons.event_available_rounded, 'Lịch khám', 'Quản lý lịch hẹn', AppColors.primary, const QuanLyLichKhamView()),
                  _menuCard(Icons.calendar_month_rounded, 'Lịch làm việc', 'Phân ca bác sĩ', AppColors.accent, const QuanLyLichLamViecView()),
                  _menuCard(Icons.view_week_rounded, 'Mẫu tuần & Lễ', 'Lịch cố định', Colors.cyan.shade700, const MauLichTuanVaNgayLeView()),
                  _menuCard(Icons.nightlight_round, 'Lịch trực 24/7', 'Ca trực toàn viện', Colors.deepOrange, const QuanLyLichTrucView()),
                  _menuCard(Icons.badge_rounded, 'Nhân viên', 'Hồ sơ & lương', Colors.green.shade700, const QuanLyNhanVienView()),
                  _menuCard(Icons.personal_injury_rounded, 'Bệnh nhân', 'Danh sách BN', Colors.indigo, const QuanLyBenhNhanView()),
                  _menuCard(Icons.business_rounded, 'Khoa', 'Chuyên khoa', Colors.teal, const KhoaView()),
                  _menuCard(Icons.sick_rounded, 'Bệnh lý', 'Danh mục bệnh', Colors.orange, const BenhView()),
                  _menuCard(Icons.medical_information_rounded, 'Dịch vụ', 'Bảng giá khám', Colors.purple, const DichVuView()),
                  _menuCard(Icons.medication_rounded, 'Thuốc', 'Kho dược phẩm', Colors.deepPurple, const ManageThuocView()),
                  _menuCard(Icons.meeting_room_rounded, 'Phòng khám', 'Phòng chức năng', Colors.blueGrey, const QuanLyPhongKhamView()),
                  _menuCard(Icons.bed_rounded, 'Phòng & Giường', 'Nội trú', Colors.cyan, const QuanLyPhongBenhView()),
                  _menuCard(Icons.schedule_rounded, 'Ca khám', 'Khung giờ', Colors.brown, const QuanLyCaKhamView()),
                  _menuCard(Icons.campaign_rounded, 'Banner QC', 'Quảng cáo app', Colors.pink, const QuanLyBannerView()),
                  _menuCard(Icons.star_rate_rounded, 'Đánh giá KH', 'Phản hồi', Colors.amber.shade700, const QuanLyDanhGiaView()),
                  _menuCard(Icons.support_agent_rounded, 'Tư vấn BN', 'Tin nhắn', Colors.blueAccent, const QuanLyTuVanView()),
                  _menuCard(Icons.bar_chart_rounded, 'Thống kê', 'Báo cáo tổng', Colors.redAccent, const ThongKeView()),
                ],
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildAuditTab() {
    final q = _auditQuery.trim().toLowerCase();
    final filtered = q.isEmpty
        ? _logs
        : _logs.where((l) {
            final hay =
                '${l['hanh_dong'] ?? ''} ${l['bang_du_lieu'] ?? ''} ${l['vai_tro'] ?? ''} ${l['ban_ghi_id'] ?? ''}'
                    .toLowerCase();
            return hay.contains(q);
          }).toList();

    return RefreshIndicator(
      onRefresh: _loadAll,
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
            child: TextField(
              controller: _auditSearchCtrl,
              onChanged: (v) => setState(() => _auditQuery = v),
              decoration: InputDecoration(
                hintText: 'Tìm hành động, bảng dữ liệu, vai trò...',
                hintStyle: const TextStyle(color: Color(0xFF9FB3C8), fontSize: 13.5),
                prefixIcon: const Icon(Icons.search_rounded, color: _brandBlue, size: 20),
                suffixIcon: _auditQuery.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.close_rounded, size: 18, color: _muted),
                        onPressed: () {
                          _auditSearchCtrl.clear();
                          setState(() => _auditQuery = '');
                        },
                      )
                    : null,
                filled: true,
                fillColor: Colors.white,
                contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(14),
                  borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                ),
              ),
            ),
          ),
          Expanded(
            child: _loading && _logs.isEmpty
                ? const Center(child: CircularProgressIndicator())
                : filtered.isEmpty
                    ? ListView(
                        physics: const AlwaysScrollableScrollPhysics(),
                        children: const [
                          SizedBox(height: 80),
                          MediCoreEmptyState(
                            icon: Icons.history_rounded,
                            message: 'Không có nhật ký kiểm toán phù hợp.',
                          ),
                        ],
                      )
                    : ListView.builder(
                        physics: const AlwaysScrollableScrollPhysics(),
                        padding: const EdgeInsets.fromLTRB(16, 4, 16, 20),
                        itemCount: filtered.length,
                        itemBuilder: (_, i) {
                          final l = filtered[i];
                          final action = (l['hanh_dong'] ?? 'ACTION').toString();
                          final table = (l['bang_du_lieu'] ?? '-').toString();
                          final recordId = (l['ban_ghi_id'] ?? '-').toString();
                          final role = (l['vai_tro'] ?? '-').toString();
                          final time = (l['created_at'] ?? '').toString();

                          return Container(
                            margin: const EdgeInsets.only(bottom: 10),
                            padding: const EdgeInsets.all(14),
                            decoration: AppDecor.thinCard,
                            child: Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Container(
                                  width: 40,
                                  height: 40,
                                  decoration: BoxDecoration(
                                    color: const Color(0xFFE6F0F8),
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  child: const Icon(Icons.verified_user_rounded, color: _brandBlue, size: 20),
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
                                              '$action • $table (#$recordId)',
                                              maxLines: 2,
                                              overflow: TextOverflow.ellipsis,
                                              style: const TextStyle(
                                                color: _ink,
                                                fontSize: 14,
                                                fontWeight: FontWeight.w700,
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 8),
                                          MediCoreBadge(text: role, color: _brandTeal),
                                        ],
                                      ),
                                      const SizedBox(height: 4),
                                      Text(
                                        'Thời gian: $time',
                                        style: const TextStyle(color: _muted, fontSize: 12),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          );
                        },
                      ),
          ),
        ],
      ),
    );
  }

  Widget _buildPolicyAndBroadcastTab() {
    final validKhoaIds = _khoas
        .map((k) => int.tryParse(k['MaKhoa']?.toString() ?? ''))
        .whereType<int>()
        .toList();
    final validBacSiIds = _bacSis
        .map((b) => int.tryParse(b['MaBacSi']?.toString() ?? ''))
        .whereType<int>()
        .toList();

    final safeKhoaVal = validKhoaIds.contains(_policyScopeId) ? _policyScopeId : null;
    final safeBacSiVal = validBacSiIds.contains(_policyScopeId) ? _policyScopeId : null;

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Wrap(
        spacing: 16,
        runSpacing: 16,
        children: [
          SizedBox(
            width: 460,
            child: Container(
              decoration: AppDecor.card,
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text('Chính sách đặt lịch & Tiền cọc (3 cấp)', style: AppText.headline),
                  const SizedBox(height: 12),
                  DropdownButtonFormField<String>(
                    initialValue: _policyScope,
                    decoration: const InputDecoration(labelText: 'Phạm vi áp dụng'),
                    items: const [
                      DropdownMenuItem(value: 'toan_vien', child: Text('Toàn viện (mặc định)')),
                      DropdownMenuItem(value: 'khoa', child: Text('Theo Khoa')),
                      DropdownMenuItem(value: 'bac_si', child: Text('Theo Bác sĩ')),
                    ],
                    onChanged: (v) => setState(() {
                      _policyScope = v ?? 'toan_vien';
                      _policyScopeId = _policyScope == 'khoa'
                          ? (validKhoaIds.isNotEmpty ? validKhoaIds.first : null)
                          : (_policyScope == 'bac_si'
                              ? (validBacSiIds.isNotEmpty ? validBacSiIds.first : null)
                              : null);
                    }),
                  ),
                  if (_policyScope == 'khoa') ...[
                    const SizedBox(height: 10),
                    DropdownButtonFormField<int>(
                      initialValue: safeKhoaVal,
                      decoration: const InputDecoration(labelText: 'Chọn Khoa'),
                      items: _khoas
                          .map((k) => DropdownMenuItem<int>(
                                value: int.tryParse(k['MaKhoa']?.toString() ?? ''),
                                child: Text(k['TenKhoa']?.toString() ?? ''),
                              ))
                          .toList(),
                      onChanged: (v) => setState(() => _policyScopeId = v),
                    ),
                  ],
                  if (_policyScope == 'bac_si') ...[
                    const SizedBox(height: 10),
                    DropdownButtonFormField<int>(
                      initialValue: safeBacSiVal,
                      decoration: const InputDecoration(labelText: 'Chọn Bác sĩ'),
                      items: _bacSis
                          .map((b) => DropdownMenuItem<int>(
                                value: int.tryParse(b['MaBacSi']?.toString() ?? ''),
                                child: Text(b['HoTen']?.toString() ?? 'BS'),
                              ))
                          .toList(),
                      onChanged: (v) => setState(() => _policyScopeId = v),
                    ),
                  ],
                  Material(
                    color: Colors.transparent,
                    child: SwitchListTile(
                      contentPadding: EdgeInsets.zero,
                      title: const Text('Yêu cầu đặt cọc khi đặt lịch online'),
                      value: _yeuCauCoc,
                      onChanged: (v) => setState(() => _yeuCauCoc = v),
                    ),
                  ),
                  TextField(
                    controller: _soTienCocCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'Số tiền cọc (VNĐ)'),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _gioHoanCtrl,
                    keyboardType: TextInputType.number,
                    decoration: const InputDecoration(labelText: 'Hoàn cọc nếu hủy trước (giờ)'),
                  ),
                  const SizedBox(height: 14),
                  ElevatedButton.icon(
                    icon: _savingPolicy
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                          )
                        : const Icon(Icons.save_rounded),
                    label: const Text('Lưu chính sách'),
                    onPressed: _savingPolicy
                        ? null
                        : () async {
                            setState(() => _savingPolicy = true);
                            try {
                              final res = await HospitalApiService.post('/admin/chinh-sach-dat-lich', {
                                'pham_vi': _policyScope,
                                'pham_vi_id': _policyScope == 'toan_vien' ? 0 : (_policyScopeId ?? 0),
                                'yeu_cau_coc': _yeuCauCoc,
                                'so_tien_coc': int.tryParse(_soTienCocCtrl.text.trim()) ?? 100000,
                                'hoan_coc_truoc_gio': int.tryParse(_gioHoanCtrl.text.trim()) ?? 24,
                              });
                              if (!mounted) return;
                              AppNotificationService.showTopToast(
                                context,
                                title: res['success'] == true ? 'Đã lưu chính sách' : 'Lưu thất bại',
                                message: res['message']?.toString() ?? '',
                                type: res['success'] == true ? TopToastType.success : TopToastType.urgent,
                              );
                            } catch (e) {
                              if (!mounted) return;
                              AppNotificationService.showTopToast(
                                context,
                                title: 'Lỗi lưu chính sách',
                                message: '$e',
                                type: TopToastType.urgent,
                              );
                            } finally {
                              if (mounted) setState(() => _savingPolicy = false);
                            }
                          },
                  ),
                ],
              ),
            ),
          ),
          SizedBox(width: 460, child: _buildBroadcastCard()),
        ],
      ),
    );
  }

  Future<void> _sendBroadcast() async {
    FocusScope.of(context).unfocus();
    final title = _tbTitleCtrl.text.trim();
    final body = _tbBodyCtrl.text.trim();
    if (title.isEmpty || body.isEmpty) {
      AppNotificationService.showTopToast(
        context,
        title: 'Thiếu thông tin',
        message: 'Vui lòng nhập đầy đủ tiêu đề và nội dung thông báo.',
        type: TopToastType.warning,
      );
      return;
    }

    setState(() => _sendingBroadcast = true);
    try {
      final res = await HospitalApiService.post('/admin/thong-bao/phat', {
        'vai_tro': _broadcastRole,
        'tieu_de': title,
        'noi_dung': body,
      });
      if (!mounted) return;
      if (res['success'] == true) {
        _tbTitleCtrl.clear();
        _tbBodyCtrl.clear();
        AppNotificationService.showTopToast(
          context,
          title: 'Đã phát thông báo',
          message: res['message']?.toString() ?? 'Thông báo đã được gửi thành công.',
          type: TopToastType.success,
        );
      } else {
        AppNotificationService.showTopToast(
          context,
          title: 'Không thể phát thông báo',
          message: res['message']?.toString() ?? 'Vui lòng thử lại.',
          type: TopToastType.urgent,
        );
      }
    } catch (e) {
      if (!mounted) return;
      AppNotificationService.showTopToast(
        context,
        title: 'Lỗi kết nối',
        message: 'Không thể phát thông báo: $e',
        type: TopToastType.urgent,
      );
    } finally {
      if (mounted) setState(() => _sendingBroadcast = false);
    }
  }

  Widget _buildBroadcastCard() {
    return Container(
      decoration: AppDecor.card,
      padding: const EdgeInsets.all(20),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  gradient: const LinearGradient(colors: [_brandDark, _brandTeal]),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(Icons.campaign_rounded, color: Colors.white, size: 20),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Phát thông báo toàn viện',
                      style: TextStyle(color: _ink, fontSize: 16, fontWeight: FontWeight.w800),
                    ),
                    Text(
                      'Gửi tức thì tới nhân sự hoặc bệnh nhân',
                      style: TextStyle(color: _muted, fontSize: 12),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 16),
          const Text(
            'ĐỐI TƯỢNG NHẬN',
            style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: _muted, letterSpacing: 0.5),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: _broadcastTargets.map((t) {
              final selected = _broadcastRole == t.value;
              return InkWell(
                borderRadius: BorderRadius.circular(12),
                onTap: () => setState(() => _broadcastRole = t.value),
                child: AnimatedContainer(
                  duration: const Duration(milliseconds: 160),
                  padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 7),
                  decoration: BoxDecoration(
                    gradient: selected
                        ? const LinearGradient(colors: [_brandBlue, _brandTeal])
                        : null,
                    color: selected ? null : const Color(0xFFF6F8FB),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(
                      color: selected ? Colors.transparent : const Color(0xFFDCE4EE),
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(t.icon, size: 14, color: selected ? Colors.white : _brandBlue),
                      const SizedBox(width: 5),
                      Text(
                        t.label,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: selected ? Colors.white : _ink,
                        ),
                      ),
                    ],
                  ),
                ),
              );
            }).toList(),
          ),
          const SizedBox(height: 14),
          TextField(
            controller: _tbTitleCtrl,
            decoration: InputDecoration(
              labelText: 'Tiêu đề thông báo',
              hintText: 'VD: Lịch họp giao ban đầu tuần',
              filled: true,
              fillColor: const Color(0xFFF6F8FB),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(14),
                borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(14),
                borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
              ),
            ),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _tbBodyCtrl,
            maxLines: 4,
            decoration: InputDecoration(
              labelText: 'Nội dung thông báo',
              hintText: 'Nhập chi tiết nội dung cần thông báo...',
              alignLabelWithHint: true,
              filled: true,
              fillColor: const Color(0xFFF6F8FB),
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(14),
                borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(14),
                borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
              ),
            ),
          ),
          const SizedBox(height: 16),
          Container(
            height: 48,
            decoration: BoxDecoration(
              gradient: const LinearGradient(colors: [_brandDark, _brandBlue, _brandTeal]),
              borderRadius: BorderRadius.circular(14),
              boxShadow: [
                BoxShadow(
                  color: _brandBlue.withValues(alpha: 0.28),
                  blurRadius: 14,
                  offset: const Offset(0, 6),
                ),
              ],
            ),
            child: Material(
              color: Colors.transparent,
              child: InkWell(
                borderRadius: BorderRadius.circular(14),
                onTap: _sendingBroadcast ? null : _sendBroadcast,
                child: Center(
                  child: _sendingBroadcast
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(strokeWidth: 2.2, color: Colors.white),
                        )
                      : const Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(Icons.send_rounded, color: Colors.white, size: 18),
                            SizedBox(width: 8),
                            Text(
                              'Phát thông báo ngay',
                              style: TextStyle(color: Colors.white, fontSize: 14.5, fontWeight: FontWeight.w700),
                            ),
                          ],
                        ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMobileBroadcastTab() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: _buildBroadcastCard(),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isMobile = MediaQuery.of(context).size.width < 640;

    return MediCoreShell(
      title: 'Bệnh viện MediCore',
      roleLabel: 'Quản trị viên',
      accentColor: AppColors.primary,
      onRefresh: _loadAll,
      onLogout: _logout,
      extraActions: const [StaffHrActionButton()],
      navItems: isMobile
          ? const [
              MediCoreNavItem(icon: Icons.dashboard_rounded, label: 'Tổng quan'),
              MediCoreNavItem(icon: Icons.campaign_rounded, label: 'Thông báo'),
              MediCoreNavItem(icon: Icons.history_edu_rounded, label: 'Audit Log'),
              MediCoreNavItem(icon: Icons.face_retouching_natural_rounded, label: 'Chấm công'),
            ]
          : const [
              MediCoreNavItem(icon: Icons.dashboard_rounded, label: 'Tổng quan'),
              MediCoreNavItem(icon: Icons.history_edu_rounded, label: 'Audit Log'),
              MediCoreNavItem(icon: Icons.policy_rounded, label: 'Cọc & Thông báo'),
            ],
      pages: isMobile
          ? [
              _buildMobileOverviewTab(),
              _buildMobileBroadcastTab(),
              _buildAuditTab(),
              const StaffHrSheet(asTab: true),
            ]
          : [
              _buildOverviewTab(),
              _buildAuditTab(),
              _buildPolicyAndBroadcastTab(),
            ],
    );
  }
}
