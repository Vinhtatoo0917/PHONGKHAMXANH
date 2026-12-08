import 'dart:async';
import 'package:flutter/material.dart';
import '../../controllers/auth_controller.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/medicore_ui.dart';
import '../../widgets/staff_hr_sheet.dart';
import '../auth/login_view.dart';
import '../hospital/hospital_modules.dart';
import 'doctor_tu_van_view.dart';
import 'lich_kham_bac_si_view.dart';
import 'xet_nghiem_view.dart';

class DoctorHomeView extends StatefulWidget {
  final String tenNguoiDung;
  final String email;

  const DoctorHomeView({
    super.key,
    required this.tenNguoiDung,
    required this.email,
  });

  @override
  State<DoctorHomeView> createState() => _DoctorHomeViewState();
}

class _DoctorHomeViewState extends State<DoctorHomeView> {
  final _authService = DichVuXacThuc();
  List<Map<String, dynamic>> _alerts = [];
  bool _loading = true;

  final _maLkCtrl = TextEditingController();
  final _icdCtrl = TextEditingController(text: 'J00');
  final _boSungCtrl = TextEditingController();
  final _cdhaIdCtrl = TextEditingController();
  final _cdhaNhanXetCtrl = TextEditingController();
  Timer? _rtTimer;

  @override
  void initState() {
    super.initState();
    _loadAlerts();
    _rtTimer = Timer.periodic(const Duration(seconds: 5), (_) => _loadAlerts(silent: true));
  }

  @override
  void dispose() {
    _rtTimer?.cancel();
    _maLkCtrl.dispose();
    _icdCtrl.dispose();
    _boSungCtrl.dispose();
    _cdhaIdCtrl.dispose();
    _cdhaNhanXetCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadAlerts({bool silent = false}) async {
    if (!silent) setState(() => _loading = true);
    try {
      final res = await HospitalApiService.get('/bacsi/critical-alerts');
      if (!mounted) return;
      setState(() {
        _alerts = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted && !silent) setState(() => _loading = false);
    }
  }

  Future<void> _logout() async {
    await _authService.dangXuat();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(context, MaterialPageRoute(builder: (_) => const ManHinhDangNhap()), (_) => false);
  }

  void _snack(Map<String, dynamic> res) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res['message']?.toString() ?? ''),
        backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
      ),
    );
  }

  Future<void> _postAction(String path, [Map<String, dynamic>? body, VoidCallback? onSuccess]) async {
    try {
      final res = await HospitalApiService.post(path, body);
      _snack(res);
      if (res['success'] == true && onSuccess != null) {
        onSuccess();
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Lỗi thao tác: $e'), backgroundColor: AppColors.danger),
      );
    }
  }

  Widget _buildQueueAndAlertsTab() {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(16),
          child: MediCoreResponsiveStats(
            children: [
              MediCoreStatCard(label: 'Cảnh báo Critical', value: '${_alerts.length}', icon: Icons.warning_amber_rounded, color: AppColors.danger),
              ElevatedButton.icon(
                onPressed: () => _postAction('/bacsi/hang-doi/goi-tiep-theo'),
                icon: const Icon(Icons.record_voice_over_rounded),
                label: const Text('Gọi bệnh nhân tiếp theo (1:2)'),
              ),
              OutlinedButton.icon(
                onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const LichKhamBacSiView())),
                icon: const Icon(Icons.calendar_today_rounded),
                label: const Text('Mở lịch khám chi tiết'),
              ),
              OutlinedButton.icon(
                onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const XetNghiemView())),
                icon: const Icon(Icons.science_rounded),
                label: const Text('Phiếu xét nghiệm'),
              ),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : _alerts.isEmpty
                  ? const MediCoreEmptyState(icon: Icons.verified_rounded, message: 'Không có cảnh báo giá trị nguy hiểm chưa xác nhận.')
                  : ListView.builder(
                      padding: const EdgeInsets.symmetric(horizontal: 16),
                      itemCount: _alerts.length,
                      itemBuilder: (_, i) {
                        final a = _alerts[i];
                        return Card(
                          color: AppColors.dangerBg,
                          margin: const EdgeInsets.only(bottom: 10),
                          child: ListTile(
                            leading: const Icon(Icons.warning_rounded, color: AppColors.danger),
                            title: Text('${a['TenBenhNhan']} • Phiếu #${a['MaPhieu']}', style: const TextStyle(fontWeight: FontWeight.bold)),
                            subtitle: Text('STT: ${a['SoThuTu'] ?? '-'} | Mức ưu tiên: ${a['muc_uu_tien']}'),
                            trailing: ElevatedButton(
                              onPressed: () => _postAction(
                                '/bacsi/phieu-chi-dinh/${a['MaPhieu']}/acknowledge',
                                null,
                                _loadAlerts,
                              ),
                              child: const Text('ACK'),
                            ),
                          ),
                        );
                      },
                    ),
        ),
      ],
    );
  }

  Widget _buildSignAndCdhaTab() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Wrap(
        spacing: 16,
        runSpacing: 16,
        children: [
          SizedBox(
            width: 480,
            child: Card(
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text('Khóa / Ký điện tử Hồ sơ bệnh án', style: AppText.headline),
                    const SizedBox(height: 12),
                    TextField(controller: _maLkCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Mã Lịch khám')),
                    const SizedBox(height: 10),
                    TextField(controller: _icdCtrl, decoration: const InputDecoration(labelText: 'Mã ICD-10 chính (bắt buộc khi ký)')),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton(
                            onPressed: () {
                              final id = int.tryParse(_maLkCtrl.text.trim());
                              if (id != null) _postAction('/bacsi/ho-so/$id/lock');
                            },
                            child: const Text('Khóa hồ sơ'),
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: ElevatedButton(
                            onPressed: () {
                              final id = int.tryParse(_maLkCtrl.text.trim());
                              if (id != null) {
                                _postAction('/bacsi/ho-so/$id/ky', {'ma_icd10_chinh': _icdCtrl.text.trim()});
                              }
                            },
                            child: const Text('Ký hồ sơ'),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    TextField(controller: _boSungCtrl, decoration: const InputDecoration(labelText: 'Ghi chú bổ sung sau khi ký')),
                    const SizedBox(height: 8),
                    OutlinedButton(
                      onPressed: () {
                        final id = int.tryParse(_maLkCtrl.text.trim());
                        if (id != null) {
                          _postAction('/bacsi/ho-so/$id/bo-sung', {'noi_dung': _boSungCtrl.text.trim()});
                        }
                      },
                      child: const Text('Thêm ghi chú bổ sung'),
                    ),
                  ],
                ),
              ),
            ),
          ),
          SizedBox(
            width: 480,
            child: Card(
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text('Bác sĩ CĐHA đọc phim & ký', style: AppText.headline),
                    const SizedBox(height: 12),
                    TextField(controller: _cdhaIdCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'MaChiTietPhieu')),
                    const SizedBox(height: 10),
                    TextField(controller: _cdhaNhanXetCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Nhận xét đọc phim')),
                    const SizedBox(height: 12),
                    ElevatedButton(
                      onPressed: () {
                        final id = int.tryParse(_cdhaIdCtrl.text.trim());
                        if (id != null) {
                          _postAction('/can-lam-sang/cdha/$id/ky-doc-phim', {
                            'nhan_xet_bs_cdha': _cdhaNhanXetCtrl.text.trim(),
                          });
                        }
                      },
                      child: const Text('Ký kết quả CĐHA'),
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
      roleLabel: 'BS. ${widget.tenNguoiDung}',
      accentColor: Colors.teal.shade700,
      onRefresh: _loadAlerts,
      onLogout: _logout,
      extraActions: const [StaffHrActionButton()],
      navItems: const [
        MediCoreNavItem(icon: Icons.medical_services_rounded, label: 'Khám & Hàng đợi'),
        MediCoreNavItem(icon: Icons.verified_rounded, label: 'Ký HS & CĐHA'),
        MediCoreNavItem(icon: Icons.bed_rounded, label: 'Nội trú'),
        MediCoreNavItem(icon: Icons.emergency_rounded, label: 'Cấp cứu'),
        MediCoreNavItem(icon: Icons.support_agent_rounded, label: 'Tư vấn BN'),
      ],
      pages: [
        _buildQueueAndAlertsTab(),
        _buildSignAndCdhaTab(),
        const InpatientPanel(canOrderAndDischarge: true),
        const EmergencyPanel(canUpdateOutcome: true),
        const DoctorTuVanView(),
      ],
    );
  }
}
