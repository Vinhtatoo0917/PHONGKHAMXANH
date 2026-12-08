import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../../config/api_config.dart';
import '../../services/session_manager.dart';
import '../../theme/app_theme.dart';
import '../../widgets/medicore_ui.dart';
import '../../widgets/staff_hr_sheet.dart';
import '../auth/login_view.dart';
import '../hospital/hospital_modules.dart';

class NurseHomeView extends StatefulWidget {
  const NurseHomeView({super.key});

  @override
  State<NurseHomeView> createState() => _NurseHomeViewState();
}

class _NurseHomeViewState extends State<NurseHomeView> {
  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _patients = [];
  final _searchCtrl = TextEditingController();
  String _filter = 'all'; // all | pending | measured
  Timer? _rtTimer;

  @override
  void initState() {
    super.initState();
    _fetchWaitingList();
    _rtTimer = Timer.periodic(const Duration(seconds: 5), (_) => _fetchWaitingList(silent: true));
  }

  @override
  void dispose() {
    _rtTimer?.cancel();
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<String?> _getToken() async {
    final prefs = await SharedPreferences.getInstance();
    return await SessionManager.getTokenStatic() ?? prefs.getString('token');
  }

  Future<void> _fetchWaitingList({bool silent = false}) async {
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }

    try {
      final token = await _getToken();
      final res = await http.get(
        Uri.parse('${ApiConfig.baseUrl}/yta/danh-sach-cho'),
        headers: {
          'Accept': 'application/json',
          if (token != null) 'Authorization': 'Bearer $token',
        },
      );

      final body = jsonDecode(res.body);
      if (!mounted) return;
      if (res.statusCode == 200 && body['success'] == true) {
        setState(() {
          _patients = List<Map<String, dynamic>>.from(body['data'] ?? []);
          _loading = false;
        });
      } else if (!silent) {
        setState(() {
          _error = body['message']?.toString() ?? 'Không tải được danh sách';
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted && !silent) {
        setState(() {
          _error = 'Lỗi kết nối: $e';
          _loading = false;
        });
      }
    }
  }

  Future<void> _logout() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.clear();
    if (!mounted) return;
    Navigator.pushReplacement(
      context,
      MaterialPageRoute(builder: (_) => const ManHinhDangNhap()),
    );
  }

  Future<void> _openVitalSignsDialog(Map<String, dynamic> patient) async {
    final nhietDoCtrl = TextEditingController(
      text: patient['nhiet_do']?.toString() ?? '',
    );
    final tamThuCtrl = TextEditingController(
      text: patient['huyet_ap_tam_thu']?.toString() ?? '',
    );
    final tamTruongCtrl = TextEditingController(
      text: patient['huyet_ap_tam_truong']?.toString() ?? '',
    );
    final nhipTimCtrl = TextEditingController(
      text: patient['nhip_tim']?.toString() ?? '',
    );
    final nhipThoCtrl = TextEditingController(
      text: patient['nhip_tho']?.toString() ?? '',
    );
    final spo2Ctrl = TextEditingController(
      text: patient['spo2']?.toString() ?? '',
    );
    final canNangCtrl = TextEditingController(
      text: patient['can_nang']?.toString() ?? '',
    );
    final chieuCaoCtrl = TextEditingController(
      text: patient['chieu_cao']?.toString() ?? '',
    );
    final diemDauCtrl = TextEditingController(
      text: patient['diem_dau']?.toString() ?? '',
    );
    final diUngCtrl = TextEditingController(
      text: patient['di_ung']?.toString() ?? '',
    );
    final lyDoCtrl = TextEditingController(
      text: patient['ly_do_kham']?.toString() ?? '',
    );

    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) {
        bool saving = false;
        return StatefulBuilder(
          builder: (ctx, setDialogState) {
            return AlertDialog(
              title: Text(
                'Đo sinh hiệu - STT #${patient['SoThuTu'] ?? '--'} (${patient['TenBenhNhan'] ?? ''})',
              ),
              content: SizedBox(
                width: 460,
                child: SingleChildScrollView(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: _numField(nhietDoCtrl, 'Nhiệt độ (°C)'),
                          ),
                          const SizedBox(width: 10),
                          Expanded(child: _numField(spo2Ctrl, 'SpO2 (%)')),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Expanded(
                            child: _numField(tamThuCtrl, 'HA tâm thu (mmHg)'),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: _numField(
                              tamTruongCtrl,
                              'HA tâm trương (mmHg)',
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Expanded(
                            child: _numField(nhipTimCtrl, 'Nhịp tim (l/p)'),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: _numField(nhipThoCtrl, 'Nhịp thở (l/p)'),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Expanded(
                            child: _numField(canNangCtrl, 'Cân nặng (kg)'),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: _numField(chieuCaoCtrl, 'Chiều cao (cm)'),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      _numField(diemDauCtrl, 'Điểm đau (0-10)'),
                      const SizedBox(height: 10),
                      TextField(
                        controller: diUngCtrl,
                        decoration: const InputDecoration(
                          labelText: 'Dị ứng thuốc / thức ăn',
                          border: OutlineInputBorder(),
                        ),
                      ),
                      const SizedBox(height: 10),
                      TextField(
                        controller: lyDoCtrl,
                        maxLines: 2,
                        decoration: const InputDecoration(
                          labelText: 'Lý do khám hôm nay',
                          border: OutlineInputBorder(),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              actions: [
                TextButton(
                  onPressed: saving ? null : () => Navigator.pop(ctx, false),
                  child: const Text('Hủy'),
                ),
                ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          setDialogState(() => saving = true);
                          try {
                            final token = await _getToken();
                            final res = await http.post(
                              Uri.parse('${ApiConfig.baseUrl}/yta/sinh-hieu'),
                              headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                if (token != null)
                                  'Authorization': 'Bearer $token',
                              },
                              body: jsonEncode({
                                'MaLichKham': patient['MaLichKham'],
                                'nhiet_do': double.tryParse(
                                  nhietDoCtrl.text.trim(),
                                ),
                                'huyet_ap_tam_thu': int.tryParse(
                                  tamThuCtrl.text.trim(),
                                ),
                                'huyet_ap_tam_truong': int.tryParse(
                                  tamTruongCtrl.text.trim(),
                                ),
                                'nhip_tim': int.tryParse(
                                  nhipTimCtrl.text.trim(),
                                ),
                                'nhip_tho': int.tryParse(
                                  nhipThoCtrl.text.trim(),
                                ),
                                'spo2': int.tryParse(spo2Ctrl.text.trim()),
                                'can_nang': double.tryParse(
                                  canNangCtrl.text.trim(),
                                ),
                                'chieu_cao': double.tryParse(
                                  chieuCaoCtrl.text.trim(),
                                ),
                                'diem_dau': int.tryParse(
                                  diemDauCtrl.text.trim(),
                                ),
                                'di_ung': diUngCtrl.text.trim().isEmpty
                                    ? null
                                    : diUngCtrl.text.trim(),
                                'ly_do_kham': lyDoCtrl.text.trim().isEmpty
                                    ? null
                                    : lyDoCtrl.text.trim(),
                              }),
                            );
                            if (res.statusCode == 200) {
                              if (ctx.mounted) Navigator.pop(ctx, true);
                            } else {
                              setDialogState(() => saving = false);
                              if (mounted) {
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(
                                    content: Text('Lỗi: ${res.body}'),
                                    backgroundColor: Colors.red,
                                  ),
                                );
                              }
                            }
                          } catch (e) {
                            setDialogState(() => saving = false);
                          }
                        },
                  child: Text(saving ? 'Đang lưu...' : 'Lưu sinh hiệu'),
                ),
              ],
            );
          },
        );
      },
    );

    if (saved == true) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text('Đã lưu dấu hiệu sinh tồn'),
            backgroundColor: Colors.green,
          ),
        );
      }
      _fetchWaitingList();
    }
  }

  Widget _numField(TextEditingController ctrl, String label) {
    return TextField(
      controller: ctrl,
      keyboardType: const TextInputType.numberWithOptions(decimal: true),
      decoration: InputDecoration(
        labelText: label,
        border: const OutlineInputBorder(),
        isDense: true,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final measuredCount = _patients.where((p) => p['sinh_hieu_id'] != null).length;
    final pendingCount = _patients.length - measuredCount;
    final q = _searchCtrl.text.trim().toLowerCase();
    final filtered = _patients.where((p) {
      final hasVitals = p['sinh_hieu_id'] != null;
      if (_filter == 'pending' && hasVitals) return false;
      if (_filter == 'measured' && !hasVitals) return false;
      if (q.isNotEmpty) {
        final hay = '${p['TenBenhNhan'] ?? ''} ${p['TenBacSi'] ?? ''} ${p['SoThuTu'] ?? ''}'
            .toLowerCase();
        if (!hay.contains(q)) return false;
      }
      return true;
    }).toList();

    final vitalsPage = Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
          child: MediCoreResponsiveStats(
            children: [
              MediCoreStatCard(label: 'Đã check-in', value: '${_patients.length}', icon: Icons.people_rounded, color: AppColors.primary),
              MediCoreStatCard(label: 'Đã đo sinh hiệu', value: '$measuredCount', icon: Icons.check_circle_rounded, color: AppColors.success),
              MediCoreStatCard(label: 'Chờ đo', value: '$pendingCount', icon: Icons.pending_actions_rounded, color: AppColors.warning),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Column(
            children: [
              TextField(
                controller: _searchCtrl,
                onChanged: (_) => setState(() {}),
                decoration: InputDecoration(
                  hintText: 'Tìm tên bệnh nhân, bác sĩ, STT...',
                  prefixIcon: const Icon(Icons.search_rounded),
                  isDense: true,
                  filled: true,
                  fillColor: Colors.white,
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              const SizedBox(height: 8),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    ChoiceChip(
                      label: Text('Tất cả (${_patients.length})'),
                      selected: _filter == 'all',
                      onSelected: (_) => setState(() => _filter = 'all'),
                    ),
                    const SizedBox(width: 8),
                    ChoiceChip(
                      label: Text('Chờ đo ($pendingCount)'),
                      selected: _filter == 'pending',
                      onSelected: (_) => setState(() => _filter = 'pending'),
                    ),
                    const SizedBox(width: 8),
                    ChoiceChip(
                      label: Text('Đã đo ($measuredCount)'),
                      selected: _filter == 'measured',
                      onSelected: (_) => setState(() => _filter = 'measured'),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 6),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : _error != null
                  ? MediCoreEmptyState(icon: Icons.error_outline, message: _error!)
                  : filtered.isEmpty
                      ? const MediCoreEmptyState(icon: Icons.monitor_heart_outlined, message: 'Không có bệnh nhân phù hợp.')
                      : ListView.builder(
                          padding: const EdgeInsets.all(16),
                          itemCount: filtered.length,
                          itemBuilder: (_, idx) {
                            final p = filtered[idx];
                            final hasVitals = p['sinh_hieu_id'] != null;
                            final temp = double.tryParse(p['nhiet_do']?.toString() ?? '') ?? 0;
                            final spo2 = double.tryParse(p['spo2']?.toString() ?? '') ?? 100;
                            final sys = double.tryParse(p['huyet_ap_tam_thu']?.toString() ?? '') ?? 0;
                            final dia = double.tryParse(p['huyet_ap_tam_truong']?.toString() ?? '') ?? 0;
                            final alerts = <String>[];
                            if (hasVitals && temp >= 38.5) alerts.add('Sốt cao (${temp}°C)');
                            if (hasVitals && spo2 > 0 && spo2 < 95) alerts.add('SpO2 thấp ($spo2%)');
                            if (hasVitals && (sys >= 140 || dia >= 90)) alerts.add('HA cao (${sys.round()}/${dia.round()})');
                            return Card(
                              margin: const EdgeInsets.only(bottom: 10),
                              color: alerts.isNotEmpty ? Colors.red.shade50 : null,
                              child: ListTile(
                                contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                                leading: CircleAvatar(
                                  backgroundColor: alerts.isNotEmpty
                                      ? Colors.red
                                      : (hasVitals ? AppColors.success : AppColors.warning),
                                  foregroundColor: Colors.white,
                                  child: Text('${p['SoThuTu'] ?? '-'}', style: const TextStyle(fontWeight: FontWeight.bold)),
                                ),
                                title: Row(
                                  children: [
                                    Expanded(
                                      child: Text(
                                        '${p['TenBenhNhan'] ?? 'Bệnh nhân'} • BS. ${p['TenBacSi'] ?? ''}',
                                        style: AppText.headline.copyWith(fontSize: 15),
                                      ),
                                    ),
                                    MediCoreBadge(
                                      text: alerts.isNotEmpty ? 'Bất thường' : (hasVitals ? 'Đã đo' : 'Chờ đo'),
                                      color: alerts.isNotEmpty
                                          ? Colors.red
                                          : (hasVitals ? AppColors.success : AppColors.warning),
                                    ),
                                  ],
                                ),
                                subtitle: Padding(
                                  padding: const EdgeInsets.only(top: 4),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        hasVitals
                                            ? 'Nhiệt độ: ${p['nhiet_do'] ?? '-'}°C | HA: ${p['huyet_ap_tam_thu'] ?? '-'}/${p['huyet_ap_tam_truong'] ?? '-'} | SpO2: ${p['spo2'] ?? '-'}% | BMI: ${p['bmi'] ?? '-'}'
                                            : '${p['TenCa'] ?? ''} • ${p['TenPhong'] ?? ''} — Chưa đo sinh hiệu',
                                      ),
                                      if (alerts.isNotEmpty)
                                        Text(
                                          'Cảnh báo: ${alerts.join(' • ')}',
                                          style: const TextStyle(color: Colors.red, fontWeight: FontWeight.w700, fontSize: 12),
                                        ),
                                    ],
                                  ),
                                ),
                                trailing: ElevatedButton(
                                  onPressed: () => _openVitalSignsDialog(p),
                                  child: Text(hasVitals ? 'Cập nhật' : 'Đo sinh hiệu'),
                                ),
                              ),
                            );
                          },
                        ),
        ),
      ],
    );

    return MediCoreShell(
      title: 'Bệnh viện MediCore',
      roleLabel: 'Y tá - Điều dưỡng',
      accentColor: Colors.teal,
      onRefresh: _fetchWaitingList,
      onLogout: _logout,
      extraActions: const [StaffHrActionButton()],
      navItems: const [
        MediCoreNavItem(icon: Icons.monitor_heart_rounded, label: 'Đo sinh hiệu'),
        MediCoreNavItem(icon: Icons.bed_rounded, label: 'Nội trú'),
        MediCoreNavItem(icon: Icons.emergency_rounded, label: 'Cấp cứu'),
      ],
      pages: [
        vitalsPage,
        const InpatientPanel(),
        const EmergencyPanel(),
      ],
    );
  }
}
