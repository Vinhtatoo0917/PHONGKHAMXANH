import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/medicore_ui.dart';
import 'hospital_modules.dart';

class AdminMediCorePanel extends StatefulWidget {
  const AdminMediCorePanel({super.key});

  @override
  State<AdminMediCorePanel> createState() => _AdminMediCorePanelState();
}

class _AdminMediCorePanelState extends State<AdminMediCorePanel> {
  List<Map<String, dynamic>> _logs = [];
  bool _loadingLogs = true;

  bool _yeuCauCoc = false;
  final _soTienCocCtrl = TextEditingController(text: '100000');
  final _gioHoanCtrl = TextEditingController(text: '24');

  final _tbTitleCtrl = TextEditingController();
  final _tbBodyCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    _loadLogsAndPolicy();
  }

  Future<void> _loadLogsAndPolicy() async {
    setState(() => _loadingLogs = true);
    try {
      final logsRes = await HospitalApiService.get('/admin/audit-logs?limit=50');
      final polRes = await HospitalApiService.get('/chinh-sach-dat-lich');
      final pol = polRes['data'] ?? {};
      setState(() {
        _logs = List<Map<String, dynamic>>.from(logsRes['data'] ?? []);
        _yeuCauCoc = (pol['yeu_cau_coc'] == true || pol['yeu_cau_coc'] == 1);
        _soTienCocCtrl.text = (pol['so_tien_coc'] ?? 100000).toString();
        _gioHoanCtrl.text = (pol['hoan_coc_truoc_gio'] ?? 24).toString();
        _loadingLogs = false;
      });
    } catch (_) {
      setState(() => _loadingLogs = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return MediCoreShell(
      title: 'Quản trị Bệnh viện MediCore',
      roleLabel: 'Quản trị viên',
      accentColor: AppColors.primary,
      onRefresh: _loadLogsAndPolicy,
      extraActions: [
        TextButton.icon(
          onPressed: () => Navigator.pop(context),
          icon: const Icon(Icons.arrow_back_rounded),
          label: const Text('Dashboard chính'),
        ),
      ],
      navItems: const [
        MediCoreNavItem(icon: Icons.history_edu_rounded, label: 'Audit Log'),
        MediCoreNavItem(icon: Icons.policy_rounded, label: 'Chính sách Cọc'),
        MediCoreNavItem(icon: Icons.bed_rounded, label: 'Nội trú'),
        MediCoreNavItem(icon: Icons.emergency_rounded, label: 'Cấp cứu & TB'),
      ],
      pages: [
        _loadingLogs
            ? const Center(child: CircularProgressIndicator())
            : _logs.isEmpty
                ? const MediCoreEmptyState(icon: Icons.history_rounded, message: 'Chưa có nhật ký kiểm toán nào.')
                : ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: _logs.length,
                    itemBuilder: (_, i) {
                      final l = _logs[i];
                      return Card(
                        margin: const EdgeInsets.only(bottom: 10),
                        child: ListTile(
                          leading: Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(color: AppColors.primaryBg, borderRadius: BorderRadius.circular(10)),
                            child: const Icon(Icons.verified_user_rounded, color: AppColors.primary, size: 20),
                          ),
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
                  ),
        Center(
          child: SizedBox(
            width: 480,
            child: Card(
              margin: const EdgeInsets.all(24),
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text('Cấu hình chính sách đặt lịch & tiền cọc', style: AppText.headline),
                    const SizedBox(height: 12),
                    SwitchListTile(
                      value: _yeuCauCoc,
                      onChanged: (v) => setState(() => _yeuCauCoc = v),
                      title: const Text('Yêu cầu đặt cọc khi đặt lịch online'),
                      contentPadding: EdgeInsets.zero,
                    ),
                    const SizedBox(height: 8),
                    TextField(controller: _soTienCocCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Số tiền cọc (VNĐ)')),
                    const SizedBox(height: 12),
                    TextField(controller: _gioHoanCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Hoàn cọc nếu hủy trước (giờ)')),
                    const SizedBox(height: 16),
                    ElevatedButton.icon(
                      icon: const Icon(Icons.save_rounded),
                      label: const Text('Lưu chính sách toàn viện'),
                      onPressed: () async {
                        final res = await HospitalApiService.post('/admin/chinh-sach-dat-lich', {
                          'pham_vi': 'toan_vien',
                          'yeu_cau_coc': _yeuCauCoc,
                          'so_tien_coc': double.tryParse(_soTienCocCtrl.text.trim()) ?? 0,
                          'hoan_coc_truoc_gio': int.tryParse(_gioHoanCtrl.text.trim()) ?? 24,
                        });
                        if (context.mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(res['message']?.toString() ?? 'Đã lưu')));
                        }
                      },
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
        const InpatientPanel(canAdmit: true, canOrderAndDischarge: true),
        Column(
          children: [
            Card(
              margin: const EdgeInsets.fromLTRB(16, 16, 16, 0),
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: Row(
                  children: [
                    Expanded(child: TextField(controller: _tbTitleCtrl, decoration: const InputDecoration(labelText: 'Tiêu đề thông báo', isDense: true))),
                    const SizedBox(width: 10),
                    Expanded(child: TextField(controller: _tbBodyCtrl, decoration: const InputDecoration(labelText: 'Nội dung thông báo', isDense: true))),
                    const SizedBox(width: 10),
                    ElevatedButton.icon(
                      icon: const Icon(Icons.send_rounded, size: 18),
                      label: const Text('Phát thông báo'),
                      onPressed: () async {
                        final res = await HospitalApiService.post('/admin/thong-bao/phat', {
                          'tieu_de': _tbTitleCtrl.text.trim(),
                          'noi_dung': _tbBodyCtrl.text.trim(),
                        });
                        if (context.mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(res['message']?.toString() ?? 'Đã phát')));
                        }
                      },
                    ),
                  ],
                ),
              ),
            ),
            const Expanded(child: EmergencyPanel(canUpdateOutcome: true)),
          ],
        ),
      ],
    );
  }
}
