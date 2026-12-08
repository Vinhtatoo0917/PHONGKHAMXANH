import 'package:flutter/material.dart';
import '../../controllers/auth_controller.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/medicore_ui.dart';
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
  final _authService = DichVuXacThuc();
  Map<String, dynamic> _stats = {};
  List<Map<String, dynamic>> _logs = [];
  int _freeBedsCount = 0;
  int _lowDrugsCount = 0;
  bool _loading = true;

  String _policyScope = 'toan_vien';
  int? _policyScopeId;
  List<Map<String, dynamic>> _khoas = [];
  List<Map<String, dynamic>> _bacSis = [];
  bool _yeuCauCoc = false;
  final _soTienCocCtrl = TextEditingController(text: '100000');
  final _gioHoanCtrl = TextEditingController(text: '24');
  final _tbTitleCtrl = TextEditingController();
  final _tbBodyCtrl = TextEditingController();
  String _broadcastRole = 'all';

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
    super.dispose();
  }

  Future<void> _loadAll() async {
    setState(() => _loading = true);
    try {
      final results = await Future.wait<dynamic>([
        HospitalApiService.get('/admin/dashboard-stats'),
        HospitalApiService.get('/admin/audit-logs?limit=50'),
        HospitalApiService.get('/chinh-sach-dat-lich'),
        HospitalApiService.get('/noi-tru/giuong-trong'),
        HospitalApiService.get('/duoc/canh-bao-ton-kho'),
        HospitalApiService.get('/admin/khoa'),
        HospitalApiService.get('/admin/bac-si'),
      ]);
      final st = results[0];
      final lg = results[1];
      final pol = results[2];
      final p = pol['data'] ?? {};
      final beds = List<Map<String, dynamic>>.from(results[3]['data'] ?? []);
      final lowDrugs = List<Map<String, dynamic>>.from(results[4]['data']?['thuoc_sap_het'] ?? []);
      if (!mounted) return;
      setState(() {
        _stats = Map<String, dynamic>.from(st['data'] ?? {});
        _logs = List<Map<String, dynamic>>.from(lg['data'] ?? []);
        _freeBedsCount = beds.length;
        _lowDrugsCount = lowDrugs.length;
        _khoas = List<Map<String, dynamic>>.from(results[5]['data'] ?? []);
        _bacSis = List<Map<String, dynamic>>.from(results[6]['data'] ?? []);
        _yeuCauCoc = (p['yeu_cau_coc'] == true || p['yeu_cau_coc'] == 1);
        _soTienCocCtrl.text = (p['so_tien_coc'] ?? 100000).toString();
        _gioHoanCtrl.text = (p['hoan_coc_truoc_gio'] ?? 24).toString();
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _logout() async {
    await _authService.dangXuat();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(context, MaterialPageRoute(builder: (_) => const ManHinhDangNhap()), (_) => false);
  }

  Widget _menuCard(IconData icon, String label, Color color, Widget page) {
    return InkWell(
      onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => page)),
      borderRadius: BorderRadius.circular(16),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: AppDecor.card,
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Container(
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(14)),
              child: Icon(icon, color: color, size: 24),
            ),
            const SizedBox(height: 10),
            Text(label, textAlign: TextAlign.center, style: AppText.subhead.copyWith(fontWeight: FontWeight.w600, fontSize: 13)),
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
              MediCoreStatCard(label: 'Doanh thu hôm nay', value: '${_stats['revenue'] ?? 0} đ', icon: Icons.payments_rounded, color: Colors.green),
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
                childAspectRatio: 1.05,
                children: [
                  _menuCard(Icons.event_available_rounded, 'Lịch khám', AppColors.primary, const QuanLyLichKhamView()),
                  _menuCard(Icons.calendar_month_rounded, 'Lịch làm việc', AppColors.accent, const QuanLyLichLamViecView()),
                  _menuCard(Icons.view_week_rounded, 'Mẫu tuần & Lễ', Colors.cyan.shade700, const MauLichTuanVaNgayLeView()),
                  _menuCard(Icons.nightlight_round, 'Lịch trực 24/7', Colors.deepOrange, const QuanLyLichTrucView()),
                  _menuCard(Icons.badge_rounded, 'Nhân viên', Colors.green.shade700, const QuanLyNhanVienView()),
                  _menuCard(Icons.personal_injury_rounded, 'Bệnh nhân', Colors.indigo, const QuanLyBenhNhanView()),
                  _menuCard(Icons.business_rounded, 'Khoa', Colors.teal, const KhoaView()),
                  _menuCard(Icons.sick_rounded, 'Bệnh lý', Colors.orange, const BenhView()),
                  _menuCard(Icons.medical_information_rounded, 'Dịch vụ', Colors.purple, const DichVuView()),
                  _menuCard(Icons.medication_rounded, 'Thuốc', Colors.deepPurple, const ManageThuocView()),
                  _menuCard(Icons.meeting_room_rounded, 'Phòng khám', Colors.blueGrey, const QuanLyPhongKhamView()),
                  _menuCard(Icons.bed_rounded, 'Phòng & Giường', Colors.cyan, const QuanLyPhongBenhView()),
                  _menuCard(Icons.schedule_rounded, 'Ca khám', Colors.brown, const QuanLyCaKhamView()),
                  _menuCard(Icons.view_carousel_rounded, 'Banner QC', Colors.pink, const QuanLyBannerView()),
                  _menuCard(Icons.star_rate_rounded, 'Đánh giá KH', Colors.amber.shade700, const QuanLyDanhGiaView()),
                  _menuCard(Icons.support_agent_rounded, 'Tư vấn BN', Colors.blueAccent, const QuanLyTuVanView()),
                  _menuCard(Icons.bar_chart_rounded, 'Thống kê', Colors.redAccent, const ThongKeView()),
                ],
              );
            },
          ),
        ],
      ),
    );
  }

  Widget _buildAuditTab() {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_logs.isEmpty) return const MediCoreEmptyState(icon: Icons.history_rounded, message: 'Chưa có nhật ký kiểm toán.');
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: _logs.length,
      itemBuilder: (_, i) {
        final l = _logs[i];
        return Card(
          margin: const EdgeInsets.only(bottom: 10),
          child: ListTile(
            leading: const CircleAvatar(backgroundColor: AppColors.primaryBg, child: Icon(Icons.verified_user_rounded, color: AppColors.primary, size: 20)),
            title: Row(
              children: [
                Expanded(child: Text('${l['hanh_dong']} • ${l['bang_du_lieu']} (#${l['ban_ghi_id'] ?? '-'})', style: AppText.headline.copyWith(fontSize: 15))),
                MediCoreBadge(text: l['vai_tro']?.toString() ?? '-', color: AppColors.accent),
              ],
            ),
            subtitle: Text('Thời gian: ${l['created_at'] ?? ''}'),
          ),
        );
      },
    );
  }

  Widget _buildPolicyAndBroadcastTab() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Wrap(
        spacing: 16,
        runSpacing: 16,
        children: [
          SizedBox(
            width: 460,
            child: Card(
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text('Chính sách đặt lịch & Tiền cọc (3 cấp)', style: AppText.headline),
                    const SizedBox(height: 10),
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
                            ? (_khoas.isNotEmpty ? int.tryParse(_khoas.first['MaKhoa']?.toString() ?? '') : null)
                            : (_policyScope == 'bac_si' ? (_bacSis.isNotEmpty ? int.tryParse(_bacSis.first['MaBacSi']?.toString() ?? '') : null) : null);
                      }),
                    ),
                    if (_policyScope == 'khoa') ...[
                      const SizedBox(height: 10),
                      DropdownButtonFormField<int>(
                        initialValue: _policyScopeId,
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
                        initialValue: _policyScopeId,
                        decoration: const InputDecoration(labelText: 'Chọn Bác sĩ'),
                        items: _bacSis
                            .map((b) => DropdownMenuItem<int>(
                                  value: int.tryParse(b['MaBacSi']?.toString() ?? ''),
                                  child: Text('BS. ${b['HoTen'] ?? '${b['ho'] ?? ''} ${b['ten'] ?? ''}'}'),
                                ))
                            .toList(),
                        onChanged: (v) => setState(() => _policyScopeId = v),
                      ),
                    ],
                    SwitchListTile(
                      value: _yeuCauCoc,
                      onChanged: (v) => setState(() => _yeuCauCoc = v),
                      title: const Text('Yêu cầu đặt cọc online'),
                      contentPadding: EdgeInsets.zero,
                    ),
                    TextField(controller: _soTienCocCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Số tiền cọc (VNĐ)')),
                    const SizedBox(height: 10),
                    TextField(controller: _gioHoanCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Hoàn cọc nếu hủy trước (giờ)')),
                    const SizedBox(height: 14),
                    ElevatedButton(
                      onPressed: () async {
                        try {
                          final res = await HospitalApiService.post('/admin/chinh-sach-dat-lich', {
                            'pham_vi': _policyScope,
                            if (_policyScope != 'toan_vien' && _policyScopeId != null) 'pham_vi_id': _policyScopeId,
                            'yeu_cau_coc': _yeuCauCoc,
                            'so_tien_coc': double.tryParse(_soTienCocCtrl.text.trim()) ?? 0,
                            'hoan_coc_truoc_gio': int.tryParse(_gioHoanCtrl.text.trim()) ?? 24,
                          });
                          if (mounted) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(content: Text(res['message']?.toString() ?? 'Đã lưu chính sách')),
                            );
                          }
                        } catch (e) {
                          if (mounted) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(content: Text('Lỗi lưu chính sách: $e'), backgroundColor: Colors.red),
                            );
                          }
                        }
                      },
                      child: const Text('Lưu chính sách'),
                    ),
                  ],
                ),
              ),
            ),
          ),
          SizedBox(
            width: 460,
            child: Card(
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text('Phát thông báo theo đối tượng', style: AppText.headline),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<String>(
                      initialValue: _broadcastRole,
                      decoration: const InputDecoration(labelText: 'Đối tượng nhận thông báo'),
                      items: const [
                        DropdownMenuItem(value: 'all', child: Text('Toàn viện (Tất cả tài khoản)')),
                        DropdownMenuItem(value: 'BenhNhan', child: Text('Chỉ Bệnh nhân')),
                        DropdownMenuItem(value: 'BacSi', child: Text('Chỉ Bác sĩ')),
                        DropdownMenuItem(value: 'checkin', child: Text('Chỉ Lễ tân / Check-in')),
                        DropdownMenuItem(value: 'thungan', child: Text('Chỉ Thu ngân')),
                        DropdownMenuItem(value: 'yta', child: Text('Chỉ Y tá / Điều dưỡng')),
                        DropdownMenuItem(value: 'duocsi', child: Text('Chỉ Dược sĩ')),
                        DropdownMenuItem(value: 'ktv_xn', child: Text('Chỉ KTV Xét nghiệm')),
                        DropdownMenuItem(value: 'ktv_cdha', child: Text('Chỉ KTV CĐHA')),
                      ],
                      onChanged: (v) => setState(() => _broadcastRole = v ?? 'all'),
                    ),
                    const SizedBox(height: 10),
                    TextField(controller: _tbTitleCtrl, decoration: const InputDecoration(labelText: 'Tiêu đề thông báo')),
                    const SizedBox(height: 10),
                    TextField(controller: _tbBodyCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Nội dung thông báo')),
                    const SizedBox(height: 14),
                    ElevatedButton.icon(
                      icon: const Icon(Icons.send_rounded),
                      label: const Text('Phát thông báo'),
                      onPressed: () async {
                        final title = _tbTitleCtrl.text.trim();
                        final body = _tbBodyCtrl.text.trim();
                        if (title.isEmpty || body.isEmpty) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            const SnackBar(content: Text('Vui lòng nhập đầy đủ tiêu đề và nội dung thông báo')),
                          );
                          return;
                        }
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
                          }
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text(res['message']?.toString() ?? 'Đã phát thông báo')),
                          );
                        } catch (e) {
                          if (!mounted) return;
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text('Lỗi phát thông báo: $e'), backgroundColor: Colors.red),
                          );
                        }
                      },
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return MediCoreShell(
      title: 'Bệnh viện MediCore',
      roleLabel: 'Quản trị viên',
      accentColor: AppColors.primary,
      onRefresh: _loadAll,
      onLogout: _logout,
      navItems: const [
        MediCoreNavItem(icon: Icons.dashboard_rounded, label: 'Tổng quan'),
        MediCoreNavItem(icon: Icons.history_edu_rounded, label: 'Audit Log'),
        MediCoreNavItem(icon: Icons.policy_rounded, label: 'Cọc & Thông báo'),
      ],
      pages: [
        _buildOverviewTab(),
        _buildAuditTab(),
        _buildPolicyAndBroadcastTab(),
      ],
    );
  }
}
