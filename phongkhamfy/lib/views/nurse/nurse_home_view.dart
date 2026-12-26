import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import '../../config/api_config.dart';
import '../../controllers/auth_controller.dart';
import '../../services/app_notification_service.dart';
import '../../services/session_manager.dart';
import '../../widgets/actor_avatar_button.dart';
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
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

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
    _rtTimer = Timer.periodic(const Duration(seconds: 12), (_) => _fetchWaitingList(silent: true));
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
      if (token == null || token.isEmpty || !mounted) return;
      final res = await http
          .get(
            Uri.parse('${ApiConfig.baseUrl}/yta/danh-sach-cho'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(const Duration(seconds: 12));

      final body = jsonDecode(res.body);
      if (!mounted) return;
      if (res.statusCode == 200 && body['success'] == true) {
        final raw = body['data'];
        setState(() {
          _patients = raw is List
              ? raw.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList()
              : [];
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
    ActorAvatarButton.clearCache();
    await DichVuXacThuc().dangXuat();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const ManHinhDangNhap()),
      (_) => false,
    );
  }

  Future<void> _openVitalSignsSheet(Map<String, dynamic> patient) async {
    final nhietDoCtrl = TextEditingController(text: patient['nhiet_do']?.toString() ?? '');
    final tamThuCtrl = TextEditingController(text: patient['huyet_ap_tam_thu']?.toString() ?? '');
    final tamTruongCtrl = TextEditingController(text: patient['huyet_ap_tam_truong']?.toString() ?? '');
    final nhipTimCtrl = TextEditingController(text: patient['nhip_tim']?.toString() ?? '');
    final nhipThoCtrl = TextEditingController(text: patient['nhip_tho']?.toString() ?? '');
    final spo2Ctrl = TextEditingController(text: patient['spo2']?.toString() ?? '');
    final canNangCtrl = TextEditingController(text: patient['can_nang']?.toString() ?? '');
    final chieuCaoCtrl = TextEditingController(text: patient['chieu_cao']?.toString() ?? '');
    final diemDauCtrl = TextEditingController(text: patient['diem_dau']?.toString() ?? '');
    final diUngCtrl = TextEditingController(text: patient['di_ung']?.toString() ?? '');
    final lyDoCtrl = TextEditingController(text: patient['ly_do_kham']?.toString() ?? '');

    final allCtrls = [
      nhietDoCtrl,
      tamThuCtrl,
      tamTruongCtrl,
      nhipTimCtrl,
      nhipThoCtrl,
      spo2Ctrl,
      canNangCtrl,
      chieuCaoCtrl,
      diemDauCtrl,
      diUngCtrl,
      lyDoCtrl,
    ];

    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) {
        bool saving = false;
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
            return SafeArea(
              top: false,
              child: Align(
                alignment: Alignment.bottomCenter,
                heightFactor: 1.0,
                child: ConstrainedBox(
                  constraints: BoxConstraints(
                    maxWidth: 480,
                    maxHeight: MediaQuery.of(ctx).size.height * 0.90,
                  ),
                  child: Container(
                    width: double.infinity,
                    decoration: const BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                    ),
                    padding: EdgeInsets.fromLTRB(
                      20,
                      14,
                      20,
                      MediaQuery.of(ctx).viewInsets.bottom + 20,
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Center(
                          child: Container(
                            width: 40,
                            height: 4,
                            decoration: BoxDecoration(
                              color: const Color(0xFFCBD5E1),
                              borderRadius: BorderRadius.circular(2),
                            ),
                          ),
                        ),
                        const SizedBox(height: 12),
                        Text(
                          'Đo sinh hiệu • STT #${patient['SoThuTu'] ?? '--'}',
                          style: const TextStyle(fontSize: 17.5, fontWeight: FontWeight.w800, color: _ink),
                        ),
                        Text(
                          (patient['TenBenhNhan'] ?? 'Bệnh nhân').toString(),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontSize: 13, color: _muted, fontWeight: FontWeight.w600),
                        ),
                        const SizedBox(height: 14),
                        Flexible(
                          child: SingleChildScrollView(
                            child: Column(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Row(
                                  children: [
                                    Expanded(child: _numField(nhietDoCtrl, 'Nhiệt độ (°C)')),
                                    const SizedBox(width: 10),
                                    Expanded(child: _numField(spo2Ctrl, 'SpO2 (%)')),
                                  ],
                                ),
                                const SizedBox(height: 10),
                                Row(
                                  children: [
                                    Expanded(child: _numField(tamThuCtrl, 'HA tâm thu (mmHg)')),
                                    const SizedBox(width: 10),
                                    Expanded(child: _numField(tamTruongCtrl, 'HA tâm trương (mmHg)')),
                                  ],
                                ),
                                const SizedBox(height: 10),
                                Row(
                                  children: [
                                    Expanded(child: _numField(nhipTimCtrl, 'Nhịp tim (l/p)')),
                                    const SizedBox(width: 10),
                                    Expanded(child: _numField(nhipThoCtrl, 'Nhịp thở (l/p)')),
                                  ],
                                ),
                                const SizedBox(height: 10),
                                Row(
                                  children: [
                                    Expanded(child: _numField(canNangCtrl, 'Cân nặng (kg)')),
                                    const SizedBox(width: 10),
                                    Expanded(child: _numField(chieuCaoCtrl, 'Chiều cao (cm)')),
                                  ],
                                ),
                                const SizedBox(height: 10),
                                _numField(diemDauCtrl, 'Điểm đau (0–10)'),
                                const SizedBox(height: 10),
                                TextField(
                                  controller: diUngCtrl,
                                  decoration: _textDeco('Dị ứng thuốc / thức ăn'),
                                ),
                                const SizedBox(height: 10),
                                TextField(
                                  controller: lyDoCtrl,
                                  maxLines: 2,
                                  decoration: _textDeco('Lý do khám hôm nay'),
                                ),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: saving ? null : () => Navigator.pop(ctx, false),
                                style: OutlinedButton.styleFrom(
                                  padding: const EdgeInsets.symmetric(vertical: 13),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                                ),
                                child: const Text('Hủy'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              flex: 2,
                              child: FilledButton(
                                style: FilledButton.styleFrom(
                                  backgroundColor: _brandBlue,
                                  padding: const EdgeInsets.symmetric(vertical: 13),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                                ),
                                onPressed: saving
                                    ? null
                                    : () async {
                                        setSheetState(() => saving = true);
                                        try {
                                          final token = await _getToken();
                                          final res = await http.post(
                                            Uri.parse('${ApiConfig.baseUrl}/yta/sinh-hieu'),
                                            headers: {
                                              'Content-Type': 'application/json',
                                              'Accept': 'application/json',
                                              if (token != null) 'Authorization': 'Bearer $token',
                                            },
                                            body: jsonEncode({
                                              'MaLichKham': patient['MaLichKham'],
                                              'nhiet_do': double.tryParse(nhietDoCtrl.text.trim()),
                                              'huyet_ap_tam_thu': int.tryParse(tamThuCtrl.text.trim()),
                                              'huyet_ap_tam_truong': int.tryParse(tamTruongCtrl.text.trim()),
                                              'nhip_tim': int.tryParse(nhipTimCtrl.text.trim()),
                                              'nhip_tho': int.tryParse(nhipThoCtrl.text.trim()),
                                              'spo2': int.tryParse(spo2Ctrl.text.trim()),
                                              'can_nang': double.tryParse(canNangCtrl.text.trim()),
                                              'chieu_cao': double.tryParse(chieuCaoCtrl.text.trim()),
                                              'diem_dau': int.tryParse(diemDauCtrl.text.trim()),
                                              'di_ung': diUngCtrl.text.trim().isEmpty ? null : diUngCtrl.text.trim(),
                                              'ly_do_kham': lyDoCtrl.text.trim().isEmpty ? null : lyDoCtrl.text.trim(),
                                            }),
                                          );
                                          if (res.statusCode == 200) {
                                            if (ctx.mounted) Navigator.pop(ctx, true);
                                          } else {
                                            setSheetState(() => saving = false);
                                            if (mounted) {
                                              AppNotificationService.showTopToast(
                                                context,
                                                title: 'Không thể lưu sinh hiệu',
                                                message: 'Vui lòng kiểm tra lại chỉ số nhập vào.',
                                                type: TopToastType.urgent,
                                              );
                                            }
                                          }
                                        } catch (e) {
                                          setSheetState(() => saving = false);
                                        }
                                      },
                                child: Text(saving ? 'Đang lưu...' : 'Lưu sinh hiệu'),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            );
          },
        );
      },
    );

    Future<void>.delayed(const Duration(milliseconds: 500), () {
      for (final c in allCtrls) {
        c.dispose();
      }
    });

    if (saved == true) {
      if (mounted) {
        AppNotificationService.showTopToast(
          context,
          title: 'Đã lưu dấu hiệu sinh tồn',
          message: 'Chỉ số sinh hiệu đã được cập nhật vào hồ sơ.',
          type: TopToastType.success,
        );
      }
      _fetchWaitingList();
    }
  }

  InputDecoration _textDeco(String label) => InputDecoration(
        labelText: label,
        filled: true,
        fillColor: const Color(0xFFF6F8FB),
        isDense: true,
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
        ),
      );

  Widget _numField(TextEditingController ctrl, String label) {
    return TextField(
      controller: ctrl,
      keyboardType: const TextInputType.numberWithOptions(decimal: true),
      decoration: _textDeco(label),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isMobile = MediaQuery.of(context).size.width < 640;
    final measuredCount = _patients.where((p) => p['sinh_hieu_id'] != null).length;
    final pendingCount = _patients.length - measuredCount;
    final q = _searchCtrl.text.trim().toLowerCase();
    final filtered = _patients.where((p) {
      final hasVitals = p['sinh_hieu_id'] != null;
      if (_filter == 'pending' && hasVitals) return false;
      if (_filter == 'measured' && !hasVitals) return false;
      if (q.isNotEmpty) {
        final hay = '${p['TenBenhNhan'] ?? ''} ${p['TenBacSi'] ?? ''} ${p['SoThuTu'] ?? ''}'.toLowerCase();
        if (!hay.contains(q)) return false;
      }
      return true;
    }).toList();

    final vitalsPage = Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
          child: MediCoreResponsiveStats(
            children: [
              MediCoreStatCard(
                label: 'Lịch hôm nay',
                value: '${_patients.length}',
                icon: Icons.people_rounded,
                color: _brandBlue,
              ),
              MediCoreStatCard(
                label: 'Đã đo sinh hiệu',
                value: '$measuredCount',
                icon: Icons.check_circle_rounded,
                color: const Color(0xFF0F766E),
              ),
              MediCoreStatCard(
                label: 'Chờ đo',
                value: '$pendingCount',
                icon: Icons.pending_actions_rounded,
                color: const Color(0xFFD97706),
              ),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              TextField(
                controller: _searchCtrl,
                onChanged: (_) => setState(() {}),
                decoration: InputDecoration(
                  hintText: 'Tìm tên bệnh nhân, bác sĩ, STT...',
                  hintStyle: const TextStyle(color: Color(0xFF9FB3C8), fontSize: 13.5),
                  prefixIcon: const Icon(Icons.search_rounded, color: _brandBlue, size: 20),
                  suffixIcon: _searchCtrl.text.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.close_rounded, size: 18, color: _muted),
                          onPressed: () {
                            _searchCtrl.clear();
                            setState(() {});
                          },
                        )
                      : null,
                  isDense: true,
                  filled: true,
                  fillColor: Colors.white,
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
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: [
                  _filterChip('Tất cả (${_patients.length})', 'all'),
                  _filterChip('Chờ đo ($pendingCount)', 'pending'),
                  _filterChip('Đã đo ($measuredCount)', 'measured'),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 6),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                  onRefresh: _fetchWaitingList,
                  child: _error != null
                      ? ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          children: [
                            const SizedBox(height: 60),
                            MediCoreEmptyState(icon: Icons.error_outline_rounded, message: _error!),
                          ],
                        )
                      : filtered.isEmpty
                          ? ListView(
                              physics: const AlwaysScrollableScrollPhysics(),
                              children: const [
                                SizedBox(height: 60),
                                MediCoreEmptyState(
                                  icon: Icons.monitor_heart_outlined,
                                  message: 'Không có bệnh nhân phù hợp.',
                                ),
                              ],
                            )
                          : ListView.builder(
                              physics: const AlwaysScrollableScrollPhysics(),
                              padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                              itemCount: filtered.length,
                              itemBuilder: (_, idx) {
                                final p = filtered[idx];
                                final hasVitals = p['sinh_hieu_id'] != null;
                                final temp = double.tryParse(p['nhiet_do']?.toString() ?? '') ?? 0;
                                final spo2 = double.tryParse(p['spo2']?.toString() ?? '') ?? 100;
                                final sys = double.tryParse(p['huyet_ap_tam_thu']?.toString() ?? '') ?? 0;
                                final dia = double.tryParse(p['huyet_ap_tam_truong']?.toString() ?? '') ?? 0;
                                final hr = int.tryParse(p['nhip_tim']?.toString() ?? '') ?? 0;
                                final alerts = <String>[];
                                if (hasVitals && temp >= 38.0) alerts.add('Sốt cao ($temp°C)');
                                if (hasVitals && temp > 0 && temp < 35.5) alerts.add('Hạ thân nhiệt ($temp°C)');
                                if (hasVitals && spo2 > 0 && spo2 < 94) alerts.add('SpO2 thấp (${spo2.round()}%)');
                                if (hasVitals && (sys >= 140 || dia >= 90)) alerts.add('HA cao (${sys.round()}/${dia.round()})');
                                if (hasVitals && sys > 0 && sys < 90) alerts.add('Tụt HA (${sys.round()}/${dia.round()})');
                                if (hasVitals && hr > 0 && (hr > 110 || hr < 50)) alerts.add('Mạch bất thường ($hr l/p)');

                                final hasAlert = alerts.isNotEmpty;
                                final stColor = hasAlert
                                    ? const Color(0xFFDC2626)
                                    : (hasVitals ? const Color(0xFF0F766E) : const Color(0xFFD97706));

                                return Container(
                                  margin: const EdgeInsets.only(bottom: 12),
                                  padding: const EdgeInsets.all(15),
                                  decoration: BoxDecoration(
                                    color: hasAlert ? const Color(0xFFFEF2F2) : Colors.white,
                                    borderRadius: BorderRadius.circular(20),
                                    border: Border.all(
                                      color: hasAlert ? const Color(0xFFFECACA) : const Color(0xFFE6ECF4),
                                    ),
                                  ),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Container(
                                            width: 42,
                                            height: 42,
                                            decoration: BoxDecoration(
                                              color: stColor,
                                              borderRadius: BorderRadius.circular(13),
                                            ),
                                            alignment: Alignment.center,
                                            child: Text(
                                              '${p['SoThuTu'] ?? '-'}',
                                              style: const TextStyle(
                                                color: Colors.white,
                                                fontWeight: FontWeight.w800,
                                                fontSize: 15,
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 12),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment: CrossAxisAlignment.start,
                                              children: [
                                                Text(
                                                  '${p['TenBenhNhan'] ?? 'Bệnh nhân'}',
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(
                                                    color: _ink,
                                                    fontSize: 15,
                                                    fontWeight: FontWeight.w800,
                                                  ),
                                                ),
                                                const SizedBox(height: 2),
                                                Text(
                                                  'BS. ${p['TenBacSi'] ?? 'Trực'} • ${p['TenPhong'] ?? ''}',
                                                  maxLines: 1,
                                                  overflow: TextOverflow.ellipsis,
                                                  style: const TextStyle(color: _muted, fontSize: 12.5),
                                                ),
                                              ],
                                            ),
                                          ),
                                          const SizedBox(width: 8),
                                          MediCoreBadge(
                                            text: hasAlert ? 'Bất thường' : (hasVitals ? 'Đã đo' : 'Chờ đo'),
                                            color: stColor,
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 10),
                                      Text(
                                        hasVitals
                                            ? 'Nhiệt độ: ${p['nhiet_do'] ?? '-'}°C • HA: ${p['huyet_ap_tam_thu'] ?? '-'}/${p['huyet_ap_tam_truong'] ?? '-'} • SpO2: ${p['spo2'] ?? '-'}% • BMI: ${p['bmi'] ?? '-'}'
                                            : '${p['TenCa'] ?? ''} — Chưa đo sinh hiệu',
                                        style: const TextStyle(color: Color(0xFF334E68), fontSize: 12.5),
                                      ),
                                      if (hasAlert) ...[
                                        const SizedBox(height: 6),
                                        Text(
                                          'Cảnh báo: ${alerts.join(' • ')}',
                                          style: const TextStyle(
                                            color: Color(0xFFDC2626),
                                            fontWeight: FontWeight.w700,
                                            fontSize: 12,
                                          ),
                                        ),
                                      ],
                                      const SizedBox(height: 12),
                                      SizedBox(
                                        width: double.infinity,
                                        child: FilledButton.icon(
                                          onPressed: () => _openVitalSignsSheet(p),
                                          style: FilledButton.styleFrom(
                                            backgroundColor: hasVitals ? _brandTeal : _brandBlue,
                                            padding: const EdgeInsets.symmetric(vertical: 11),
                                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                          ),
                                          icon: const Icon(Icons.monitor_heart_rounded, size: 17),
                                          label: Text(
                                            hasVitals ? 'Cập nhật sinh hiệu' : 'Đo sinh hiệu ngay',
                                            style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                );
                              },
                            ),
                ),
        ),
      ],
    );

    return MediCoreShell(
      title: 'Bệnh viện MediCore',
      roleLabel: 'Y tá',
      accentColor: _brandTeal,
      onRefresh: _fetchWaitingList,
      onLogout: _logout,
      extraActions: isMobile ? null : const [StaffHrActionButton()],
      navItems: isMobile
          ? const [
              MediCoreNavItem(icon: Icons.monitor_heart_rounded, label: 'Sinh hiệu'),
              MediCoreNavItem(icon: Icons.bed_rounded, label: 'Nội trú'),
              MediCoreNavItem(icon: Icons.emergency_rounded, label: 'Cấp cứu'),
              MediCoreNavItem(icon: Icons.face_retouching_natural_rounded, label: 'Chấm công'),
            ]
          : const [
              MediCoreNavItem(icon: Icons.monitor_heart_rounded, label: 'Đo sinh hiệu'),
              MediCoreNavItem(icon: Icons.bed_rounded, label: 'Nội trú'),
              MediCoreNavItem(icon: Icons.emergency_rounded, label: 'Cấp cứu'),
            ],
      pages: isMobile
          ? [
              vitalsPage,
              const InpatientPanel(),
              const EmergencyPanel(),
              const StaffHrSheet(asTab: true),
            ]
          : [
              vitalsPage,
              const InpatientPanel(),
              const EmergencyPanel(),
            ],
    );
  }

  Widget _filterChip(String label, String key) {
    final selected = _filter == key;
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: selected ? Colors.white : _ink),
      ),
      selected: selected,
      selectedColor: _brandDark,
      backgroundColor: Colors.white,
      side: BorderSide(color: selected ? Colors.transparent : const Color(0xFFDCE4EE)),
      onSelected: (_) => setState(() => _filter = key),
    );
  }
}
