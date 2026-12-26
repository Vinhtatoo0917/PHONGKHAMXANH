import 'dart:async';
import 'package:flutter/material.dart';
import '../../config/api_config.dart';
import '../../controllers/auth_controller.dart';
import '../../services/app_notification_service.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/actor_avatar_button.dart';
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
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  static const List<({String code, String label})> _quickIcds = [
    (code: 'J00', label: 'J00 • Viêm mũi họng'),
    (code: 'I10', label: 'I10 • Tăng huyết áp'),
    (code: 'E11', label: 'E11 • Đái tháo đường'),
    (code: 'K29', label: 'K29 • Viêm dạ dày'),
    (code: 'R50', label: 'R50 • Sốt'),
  ];

  final _authService = DichVuXacThuc();
  List<Map<String, dynamic>> _alerts = [];
  List<Map<String, dynamic>> _cdhaWaitingRead = [];
  List<Map<String, dynamic>> _recentAppointments = [];
  bool _loading = true;
  bool _loadingInFlight = false;

  int _signSubTab = 0; // 0 = Ký HS, 1 = Đọc CĐHA
  int _wardSubTab = 0; // 0 = Nội trú, 1 = Cấp cứu

  final _maLkCtrl = TextEditingController();
  final _icdCtrl = TextEditingController(text: 'J00');
  final _boSungCtrl = TextEditingController();
  final _cdhaIdCtrl = TextEditingController();
  final _cdhaNhanXetCtrl = TextEditingController();
  Timer? _rtTimer;

  @override
  void initState() {
    super.initState();
    _loadAll();
    _rtTimer = Timer.periodic(const Duration(seconds: 10), (_) => _loadAll(silent: true));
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

  List<Map<String, dynamic>> _asList(dynamic v) =>
      v is List ? v.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList() : [];

  Future<void> _loadAll({bool silent = false}) async {
    if (_loadingInFlight) return;
    _loadingInFlight = true;
    if (!silent && mounted) setState(() => _loading = true);
    try {
      final results = await Future.wait([
        HospitalApiService.get('/bacsi/critical-alerts').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/can-lam-sang/cdha/tong-quan').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/bacsi/lich-kham').catchError((_) => <String, dynamic>{}),
      ]);
      if (!mounted) return;
      final cdhaData = results[1]['data'] is Map ? Map<String, dynamic>.from(results[1]['data'] as Map) : {};
      final cdhaHistory = _asList(cdhaData['history']);
      final waitingRead = cdhaHistory.where((r) {
        final st = (r['TrangThai'] ?? '').toString().toLowerCase();
        return st != 'completed' && st != 'hoanthanh';
      }).toList();

      setState(() {
        _alerts = _asList(results[0]['data']);
        _cdhaWaitingRead = waitingRead;
        _recentAppointments = _asList(results[2]['data']).take(8).toList();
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

  void _toast(Map<String, dynamic> res, {String fallbackTitle = 'Thông báo'}) {
    if (!mounted) return;
    final ok = res['success'] == true;
    AppNotificationService.showTopToast(
      context,
      title: ok ? 'Thành công' : fallbackTitle,
      message: res['message']?.toString() ?? '',
      type: ok ? TopToastType.success : TopToastType.urgent,
    );
  }

  Future<bool> _postAction(String path, [Map<String, dynamic>? body, VoidCallback? onSuccess]) async {
    try {
      final res = await HospitalApiService.post(path, body);
      _toast(res);
      if (res['success'] == true && onSuccess != null) {
        onSuccess();
      }
      return res['success'] == true;
    } catch (e) {
      if (!mounted) return false;
      AppNotificationService.showTopToast(
        context,
        title: 'Lỗi thao tác',
        message: '$e',
        type: TopToastType.urgent,
      );
      return false;
    }
  }

  String _resolveMediaUrl(String rawUrl) {
    if (rawUrl.startsWith('http://') || rawUrl.startsWith('https://')) return rawUrl;
    return '${ApiConfig.baseUrl}${rawUrl.startsWith('/') ? '' : '/'}$rawUrl';
  }

  (String, Color) _priorityInfo(String? pr) {
    switch ((pr ?? '').toLowerCase()) {
      case 'stat':
        return ('Cấp cứu (STAT)', const Color(0xFFDC2626));
      case 'khan':
        return ('Khẩn', const Color(0xFFD97706));
      default:
        return ('Thường', const Color(0xFF475569));
    }
  }

  Widget _badge(String text, Color color) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.12),
          borderRadius: BorderRadius.circular(999),
        ),
        child: Text(
          text,
          style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: color),
        ),
      );

  InputDecoration _fieldDeco(String label, {String? hint}) => InputDecoration(
        labelText: label,
        hintText: hint,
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

  Widget _segmentedBar({
    required List<String> labels,
    required int currentIndex,
    required ValueChanged<int> onChanged,
  }) {
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 12, 16, 8),
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: const Color(0xFFE2E8F0),
        borderRadius: BorderRadius.circular(14),
      ),
      child: Row(
        children: List.generate(labels.length, (i) {
          final active = currentIndex == i;
          return Expanded(
            child: GestureDetector(
              onTap: () => onChanged(i),
              child: AnimatedContainer(
                duration: const Duration(milliseconds: 180),
                padding: const EdgeInsets.symmetric(vertical: 10),
                decoration: BoxDecoration(
                  color: active ? Colors.white : Colors.transparent,
                  borderRadius: BorderRadius.circular(10),
                  boxShadow: active
                      ? const [BoxShadow(color: Color(0x140F172A), blurRadius: 6, offset: Offset(0, 2))]
                      : null,
                ),
                child: Text(
                  labels[i],
                  textAlign: TextAlign.center,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color: active ? _brandDark : _muted,
                  ),
                ),
              ),
            ),
          );
        }),
      ),
    );
  }

  Future<void> _openCdhaSignSheet(Map<String, dynamic> row) async {
    final commentCtrl = TextEditingController(text: row['nhan_xet_bs_cdha']?.toString() ?? '');
    final suggestCtrl = TextEditingController(text: row['de_nghi_bs_cdha']?.toString() ?? '');
    bool isUrgent = (row['la_gia_tri_nguy_hiem'] == 1 || row['la_gia_tri_nguy_hiem'] == true);
    bool saving = false;
    final rawUrl = row['FileKetQua']?.toString().trim() ?? '';

    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => SafeArea(
          top: false,
          child: Align(
            alignment: Alignment.bottomCenter,
            heightFactor: 1.0,
            child: ConstrainedBox(
              constraints: BoxConstraints(
                maxWidth: 500,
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
                child: SingleChildScrollView(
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
                      const SizedBox(height: 14),
                      Text(
                        'Đọc & Ký phim CĐHA • #${row['MaChiTietPhieu']}',
                        style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _ink),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'BN: ${row['TenBenhNhan'] ?? ''} • ${row['TenDichVu'] ?? ''}',
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: _muted),
                      ),
                      if (rawUrl.isNotEmpty) ...[
                        const SizedBox(height: 12),
                        ClipRRect(
                          borderRadius: BorderRadius.circular(14),
                          child: Container(
                            color: const Color(0xFF0F172A),
                            height: 180,
                            child: InteractiveViewer(
                              minScale: 0.8,
                              maxScale: 4.0,
                              child: Image.network(
                                _resolveMediaUrl(rawUrl),
                                fit: BoxFit.contain,
                                cacheWidth: 1080,
                                gaplessPlayback: true,
                                errorBuilder: (c, e, s) => const Center(
                                  child: Icon(Icons.broken_image_rounded, color: Colors.white54, size: 36),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ],
                      if ((row['mo_ta_cdha'] ?? '').toString().trim().isNotEmpty) ...[
                        const SizedBox(height: 10),
                        Container(
                          padding: const EdgeInsets.all(10),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF6F8FB),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Text(
                            'Mô tả KTV: ${row['mo_ta_cdha']}',
                            style: const TextStyle(fontSize: 12.5, color: _ink),
                          ),
                        ),
                      ],
                      const SizedBox(height: 12),
                      TextField(
                        controller: commentCtrl,
                        maxLines: 3,
                        decoration: _fieldDeco('Nhận xét của Bác sĩ CĐHA *'),
                      ),
                      const SizedBox(height: 10),
                      TextField(
                        controller: suggestCtrl,
                        maxLines: 2,
                        decoration: _fieldDeco('Đề nghị / Hướng xử trí (tùy chọn)'),
                      ),
                      const SizedBox(height: 10),
                      Container(
                        decoration: BoxDecoration(
                          color: isUrgent ? const Color(0xFFFEF2F2) : const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: isUrgent ? const Color(0xFFFCA5A5) : const Color(0xFFE2E8F0),
                          ),
                        ),
                        child: Material(
                          color: Colors.transparent,
                          child: SwitchListTile(
                            dense: true,
                            contentPadding: const EdgeInsets.symmetric(horizontal: 12),
                            title: Text(
                              'Giá trị nguy hiểm (Critical)',
                              style: TextStyle(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w700,
                                color: isUrgent ? const Color(0xFFB91C1C) : _ink,
                              ),
                            ),
                            value: isUrgent,
                            activeThumbColor: const Color(0xFFDC2626),
                            onChanged: (v) => setS(() => isUrgent = v),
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
                            child: FilledButton.icon(
                              style: FilledButton.styleFrom(
                                backgroundColor: _brandTeal,
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                              onPressed: saving
                                  ? null
                                  : () async {
                                      if (commentCtrl.text.trim().isEmpty) {
                                        AppNotificationService.showTopToast(
                                          context,
                                          title: 'Thiếu nhận xét',
                                          message: 'Vui lòng nhập nhận xét đọc phim.',
                                          type: TopToastType.warning,
                                        );
                                        return;
                                      }
                                      setS(() => saving = true);
                                      final id = row['MaChiTietPhieu'];
                                      final ok = await _postAction(
                                        '/can-lam-sang/cdha/$id/ky-doc-phim',
                                        {
                                          'nhan_xet_bs_cdha': commentCtrl.text.trim(),
                                          'de_nghi_bs_cdha': suggestCtrl.text.trim(),
                                          'la_gia_tri_nguy_hiem': isUrgent,
                                        },
                                      );
                                      if (!ctx.mounted) return;
                                      if (ok) {
                                        Navigator.pop(ctx, true);
                                      } else {
                                        setS(() => saving = false);
                                      }
                                    },
                              icon: const Icon(Icons.verified_rounded, size: 18),
                              label: Text(saving ? 'Đang ký...' : 'Ký kết quả CĐHA'),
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
        ),
      ),
    );

    Future<void>.delayed(const Duration(milliseconds: 500), () {
      commentCtrl.dispose();
      suggestCtrl.dispose();
    });

    if (saved == true) {
      _loadAll(silent: true);
    }
  }

  Widget _buildQueueAndAlertsTab() {
    return RefreshIndicator(
      onRefresh: () => _loadAll(),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        children: [
          LayoutBuilder(
            builder: (_, c) {
              final cols = c.maxWidth >= 720 ? 3 : 2;
              const gap = 10.0;
              final w = (c.maxWidth - gap * (cols - 1)) / cols;
              return Wrap(
                spacing: gap,
                runSpacing: gap,
                children: [
                  SizedBox(
                    width: w,
                    child: MediCoreStatCard(
                      label: 'Cảnh báo Critical',
                      value: '${_alerts.length}',
                      icon: Icons.warning_amber_rounded,
                      color: const Color(0xFFDC2626),
                    ),
                  ),
                  SizedBox(
                    width: w,
                    child: MediCoreStatCard(
                      label: 'Chờ đọc CĐHA',
                      value: '${_cdhaWaitingRead.length}',
                      icon: Icons.image_search_rounded,
                      color: _brandTeal,
                    ),
                  ),
                  SizedBox(
                    width: cols == 3 ? w : c.maxWidth,
                    child: MediCoreStatCard(
                      label: 'Lịch khám gần đây',
                      value: '${_recentAppointments.length}',
                      icon: Icons.calendar_today_rounded,
                      color: _brandBlue,
                    ),
                  ),
                ],
              );
            },
          ),
          const SizedBox(height: 14),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'Thao tác nhanh phòng khám',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _ink),
                ),
                const SizedBox(height: 10),
                FilledButton.icon(
                  onPressed: () => _postAction('/bacsi/hang-doi/goi-tiep-theo'),
                  style: FilledButton.styleFrom(
                    backgroundColor: _brandTeal,
                    padding: const EdgeInsets.symmetric(vertical: 13),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  icon: const Icon(Icons.record_voice_over_rounded, size: 19),
                  label: const Text(
                    'Gọi bệnh nhân tiếp theo (1:2)',
                    style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                  ),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () => Navigator.push(
                          context,
                          MaterialPageRoute(builder: (_) => const LichKhamBacSiView()),
                        ),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _brandBlue,
                          side: const BorderSide(color: Color(0xFFCBD5E1)),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        icon: const Icon(Icons.calendar_month_rounded, size: 18),
                        label: const Text('Lịch khám', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () => Navigator.push(
                          context,
                          MaterialPageRoute(builder: (_) => const XetNghiemView()),
                        ),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _brandDark,
                          side: const BorderSide(color: Color(0xFFCBD5E1)),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        icon: const Icon(Icons.science_rounded, size: 18),
                        label: const Text('Phiếu XN', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          const Text(
            'Cảnh báo giá trị nguy hiểm (Critical)',
            style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _ink),
          ),
          const SizedBox(height: 10),
          if (_loading)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 32),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_alerts.isEmpty)
            const MediCoreEmptyState(
              icon: Icons.verified_rounded,
              message: 'Không có cảnh báo giá trị nguy hiểm chưa xác nhận.',
            )
          else
            ..._alerts.map((a) {
              final (prText, prColor) = _priorityInfo(a['muc_uu_tien']?.toString());
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: const Color(0xFFFEF2F2),
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: const Color(0xFFFCA5A5)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Wrap(
                      spacing: 6,
                      runSpacing: 6,
                      children: [
                        _badge('Phiếu #${a['MaPhieu']}', const Color(0xFFB91C1C)),
                        _badge(prText, prColor),
                        if (a['SoThuTu'] != null) _badge('STT ${a['SoThuTu']}', _brandDark),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Text(
                      a['TenBenhNhan']?.toString() ?? 'Bệnh nhân',
                      style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _ink),
                    ),
                    const SizedBox(height: 10),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton.icon(
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFFDC2626),
                          padding: const EdgeInsets.symmetric(vertical: 11),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        onPressed: () => _postAction(
                          '/bacsi/phieu-chi-dinh/${a['MaPhieu']}/acknowledge',
                          null,
                          () => _loadAll(silent: true),
                        ),
                        icon: const Icon(Icons.check_circle_outline_rounded, size: 18),
                        label: const Text('Xác nhận đã xem (ACK)', style: TextStyle(fontWeight: FontWeight.w700)),
                      ),
                    ),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _buildSignAndCdhaTab() {
    return Column(
      children: [
        _segmentedBar(
          labels: ['Ký Hồ sơ bệnh án', 'Đọc phim CĐHA (${_cdhaWaitingRead.length})'],
          currentIndex: _signSubTab,
          onChanged: (i) => setState(() => _signSubTab = i),
        ),
        Expanded(
          child: _signSubTab == 0 ? _buildSignRecordSubTab() : _buildCdhaReadSubTab(),
        ),
      ],
    );
  }

  Widget _buildSignRecordSubTab() {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 6, 16, 24),
      children: [
        if (_recentAppointments.isNotEmpty) ...[
          const Text(
            'Chọn nhanh ca khám gần đây',
            style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _ink),
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 6,
            children: _recentAppointments.map((lk) {
              final id = '${lk['MaLichKham'] ?? ''}';
              final selected = _maLkCtrl.text.trim() == id;
              return ChoiceChip(
                label: Text(
                  '#$id • ${lk['TenBenhNhan'] ?? 'BN'}',
                  style: TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: selected ? Colors.white : _ink,
                  ),
                ),
                selected: selected,
                showCheckmark: false,
                selectedColor: _brandDark,
                backgroundColor: Colors.white,
                side: BorderSide(color: selected ? Colors.transparent : const Color(0xFFDCE4EE)),
                onSelected: (_) => setState(() => _maLkCtrl.text = id),
              );
            }).toList(),
          ),
          const SizedBox(height: 12),
        ],
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFE2E8F0)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Text(
                'Khóa / Ký điện tử Hồ sơ bệnh án',
                style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: _ink),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _maLkCtrl,
                keyboardType: TextInputType.number,
                decoration: _fieldDeco('Mã lịch khám'),
              ),
              const SizedBox(height: 10),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: _quickIcds.map((item) {
                  final sel = _icdCtrl.text.trim().toUpperCase() == item.code;
                  return ChoiceChip(
                    label: Text(
                      item.label,
                      style: TextStyle(
                        fontSize: 11.5,
                        fontWeight: FontWeight.w700,
                        color: sel ? Colors.white : _ink,
                      ),
                    ),
                    selected: sel,
                    showCheckmark: false,
                    selectedColor: _brandTeal,
                    backgroundColor: const Color(0xFFF6F8FB),
                    side: BorderSide(color: sel ? Colors.transparent : const Color(0xFFDCE4EE)),
                    onSelected: (_) => setState(() => _icdCtrl.text = item.code),
                  );
                }).toList(),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: _icdCtrl,
                decoration: _fieldDeco('Mã ICD-10 chính (bắt buộc khi ký)'),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton(
                      onPressed: () {
                        final id = int.tryParse(_maLkCtrl.text.trim());
                        if (id == null) {
                          AppNotificationService.showTopToast(
                            context,
                            title: 'Thiếu mã lịch khám',
                            message: 'Vui lòng chọn hoặc nhập mã lịch khám hợp lệ.',
                            type: TopToastType.warning,
                          );
                          return;
                        }
                        _postAction('/bacsi/ho-so/$id/lock');
                      },
                      style: OutlinedButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: const Text('Khóa hồ sơ', style: TextStyle(fontWeight: FontWeight.w700)),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: FilledButton(
                      onPressed: () {
                        final id = int.tryParse(_maLkCtrl.text.trim());
                        if (id == null || _icdCtrl.text.trim().isEmpty) {
                          AppNotificationService.showTopToast(
                            context,
                            title: 'Thiếu thông tin ký',
                            message: 'Cần nhập Mã lịch khám và Mã ICD-10 chính.',
                            type: TopToastType.warning,
                          );
                          return;
                        }
                        _postAction('/bacsi/ho-so/$id/ky', {'ma_icd10_chinh': _icdCtrl.text.trim()});
                      },
                      style: FilledButton.styleFrom(
                        backgroundColor: _brandBlue,
                        padding: const EdgeInsets.symmetric(vertical: 12),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      child: const Text('Ký hồ sơ', style: TextStyle(fontWeight: FontWeight.w700)),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              TextField(
                controller: _boSungCtrl,
                maxLines: 2,
                decoration: _fieldDeco('Ghi chú bổ sung sau khi ký'),
              ),
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed: () {
                  final id = int.tryParse(_maLkCtrl.text.trim());
                  if (id == null || _boSungCtrl.text.trim().isEmpty) {
                    AppNotificationService.showTopToast(
                      context,
                      title: 'Thiếu nội dung bổ sung',
                      message: 'Nhập Mã lịch khám và nội dung ghi chú bổ sung.',
                      type: TopToastType.warning,
                    );
                    return;
                  }
                  _postAction('/bacsi/ho-so/$id/bo-sung', {'noi_dung': _boSungCtrl.text.trim()});
                },
                style: OutlinedButton.styleFrom(
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                ),
                icon: const Icon(Icons.note_add_rounded, size: 18),
                label: const Text('Thêm ghi chú bổ sung', style: TextStyle(fontWeight: FontWeight.w700)),
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _buildCdhaReadSubTab() {
    return RefreshIndicator(
      onRefresh: () => _loadAll(),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 6, 16, 24),
        children: [
          if (_cdhaWaitingRead.isEmpty)
            const Padding(
              padding: EdgeInsets.only(bottom: 16),
              child: MediCoreEmptyState(
                icon: Icons.image_search_rounded,
                message: 'Hiện không có phim CĐHA nào đang chờ Bác sĩ đọc.',
              ),
            )
          else
            ..._cdhaWaitingRead.map((r) {
              final isCrit = r['la_gia_tri_nguy_hiem'] == 1 || r['la_gia_tri_nguy_hiem'] == true;
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(
                    color: isCrit ? const Color(0xFFFCA5A5) : const Color(0xFFE2E8F0),
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Wrap(
                      spacing: 6,
                      runSpacing: 6,
                      children: [
                        _badge(
                          r['ma_mau']?.toString().isNotEmpty == true
                              ? r['ma_mau'].toString()
                              : '#${r['MaChiTietPhieu']}',
                          _brandDark,
                        ),
                        _badge('Chờ BS đọc phim', const Color(0xFF7C3AED)),
                        if (isCrit) _badge('Đọc gấp', const Color(0xFFDC2626)),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Text(
                      r['TenDichVu']?.toString() ?? 'Dịch vụ CĐHA',
                      style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _ink),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'BN: ${r['TenBenhNhan'] ?? '—'} • ${r['may_xet_nghiem'] ?? 'Máy CĐHA'}',
                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: _muted),
                    ),
                    if ((r['mo_ta_cdha'] ?? '').toString().trim().isNotEmpty) ...[
                      const SizedBox(height: 6),
                      Text(
                        'Mô tả KTV: ${r['mo_ta_cdha']}',
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 12.5, color: _ink),
                      ),
                    ],
                    const SizedBox(height: 12),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton.icon(
                        onPressed: () => _openCdhaSignSheet(r),
                        style: FilledButton.styleFrom(
                          backgroundColor: _brandTeal,
                          padding: const EdgeInsets.symmetric(vertical: 11),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        icon: const Icon(Icons.visibility_rounded, size: 18),
                        label: const Text('Xem phim & Ký kết quả', style: TextStyle(fontWeight: FontWeight.w700)),
                      ),
                    ),
                  ],
                ),
              );
            }),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'Nhập nhanh theo mã chi tiết phiếu CĐHA',
                  style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: _ink),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _cdhaIdCtrl,
                  keyboardType: TextInputType.number,
                  decoration: _fieldDeco('Mã chi tiết phiếu (MaChiTietPhieu)'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: _cdhaNhanXetCtrl,
                  maxLines: 3,
                  decoration: _fieldDeco('Nhận xét đọc phim'),
                ),
                const SizedBox(height: 12),
                FilledButton(
                  onPressed: () {
                    final id = int.tryParse(_cdhaIdCtrl.text.trim());
                    if (id == null || _cdhaNhanXetCtrl.text.trim().isEmpty) {
                      AppNotificationService.showTopToast(
                        context,
                        title: 'Thiếu thông tin',
                        message: 'Vui lòng nhập Mã chi tiết phiếu và nhận xét đọc phim.',
                        type: TopToastType.warning,
                      );
                      return;
                    }
                    _postAction(
                      '/can-lam-sang/cdha/$id/ky-doc-phim',
                      {'nhan_xet_bs_cdha': _cdhaNhanXetCtrl.text.trim()},
                      () => _loadAll(silent: true),
                    );
                  },
                  style: FilledButton.styleFrom(
                    backgroundColor: _brandBlue,
                    padding: const EdgeInsets.symmetric(vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  child: const Text('Ký kết quả CĐHA', style: TextStyle(fontWeight: FontWeight.w700)),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildWardAndEmergencyTab() {
    return Column(
      children: [
        _segmentedBar(
          labels: const ['Nội trú', 'Cấp cứu'],
          currentIndex: _wardSubTab,
          onChanged: (i) => setState(() => _wardSubTab = i),
        ),
        Expanded(
          child: _wardSubTab == 0
              ? const InpatientPanel(canOrderAndDischarge: true)
              : const EmergencyPanel(canUpdateOutcome: true),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final isMobile = MediaQuery.of(context).size.width < 640;

    return MediCoreShell(
      title: 'Bệnh viện MediCore',
      roleLabel: 'BS. ${widget.tenNguoiDung}',
      accentColor: _brandTeal,
      onRefresh: _loadAll,
      onLogout: _logout,
      extraActions: isMobile ? null : const [StaffHrActionButton()],
      navItems: [
        const MediCoreNavItem(icon: Icons.medical_services_rounded, label: 'Khám bệnh'),
        const MediCoreNavItem(icon: Icons.verified_rounded, label: 'Ký HS & CĐHA'),
        const MediCoreNavItem(icon: Icons.local_hospital_rounded, label: 'Nội trú & CC'),
        const MediCoreNavItem(icon: Icons.support_agent_rounded, label: 'Tư vấn BN'),
        if (isMobile) const MediCoreNavItem(icon: Icons.face_retouching_natural_rounded, label: 'Chấm công'),
      ],
      pages: [
        _buildQueueAndAlertsTab(),
        _buildSignAndCdhaTab(),
        _buildWardAndEmergencyTab(),
        const DoctorTuVanView(),
        if (isMobile) const StaffHrSheet(asTab: true),
      ],
    );
  }
}
