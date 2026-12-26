import 'dart:async';
import 'package:flutter/material.dart';
import '../../controllers/auth_controller.dart';
import '../../services/app_notification_service.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/actor_avatar_button.dart';
import '../../widgets/medicore_ui.dart';
import '../../widgets/staff_hr_sheet.dart';
import '../auth/login_view.dart';

class LabTechHomeView extends StatefulWidget {
  final String roleLabel;
  final String role;
  const LabTechHomeView({
    super.key,
    this.roleLabel = 'KTV Cận lâm sàng',
    this.role = 'all',
  });

  @override
  State<LabTechHomeView> createState() => _LabTechHomeViewState();
}

class _LabTechHomeViewState extends State<LabTechHomeView> {
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  final _searchCtrl = TextEditingController();
  String _filter = 'all'; // all | pending | processing | urgent
  bool _loading = true;
  bool _loadingInFlight = false;

  List<Map<String, dynamic>> _pendingXn = [];
  List<Map<String, dynamic>> _pendingCdha = [];
  Timer? _rtTimer;

  @override
  void initState() {
    super.initState();
    _loadPending();
    _rtTimer = Timer.periodic(const Duration(seconds: 10), (_) => _loadPending(silent: true));
  }

  @override
  void dispose() {
    _rtTimer?.cancel();
    _searchCtrl.dispose();
    super.dispose();
  }

  List<Map<String, dynamic>> _asList(dynamic v) =>
      v is List ? v.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList() : [];

  Future<void> _loadPending({bool silent = false}) async {
    if (_loadingInFlight) return;
    _loadingInFlight = true;
    if (!silent && mounted) setState(() => _loading = true);
    try {
      final isXnOnly = widget.role == 'ktv_xn';
      final isCdhaOnly = widget.role == 'ktv_cdha';

      final futures = <Future<dynamic>>[
        if (!isCdhaOnly)
          HospitalApiService.get('/can-lam-sang/danh-sach?loai=xn')
              .catchError((_) => <String, dynamic>{}),
        if (!isXnOnly)
          HospitalApiService.get('/can-lam-sang/danh-sach?loai=cdha')
              .catchError((_) => <String, dynamic>{}),
      ];

      final results = await Future.wait(futures);
      if (!mounted) return;
      setState(() {
        if (isXnOnly) {
          _pendingXn = _asList(results[0]['data']);
        } else if (isCdhaOnly) {
          _pendingCdha = _asList(results[0]['data']);
        } else {
          _pendingXn = _asList(results[0]['data']);
          _pendingCdha = _asList(results[1]['data']);
        }
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    } finally {
      _loadingInFlight = false;
    }
  }

  Future<void> _receiveSample(Map<String, dynamic> row, {bool isXn = true}) async {
    final maChiTiet = row['MaChiTietPhieu'];
    if (maChiTiet == null) return;
    try {
      final path = isXn
          ? '/can-lam-sang/xn/$maChiTiet/tiep-nhan-mau'
          : '/can-lam-sang/cdha/$maChiTiet/tiep-nhan-chup';
      final res = await HospitalApiService.post(path, {});
      if (!mounted) return;
      final ok = res['success'] == true;
      AppNotificationService.showTopToast(
        context,
        title: ok ? (isXn ? 'Đã tiếp nhận mẫu' : 'Đã tiếp nhận chụp') : 'Không thể tiếp nhận',
        message: res['message']?.toString() ?? (ok ? 'Phiếu #$maChiTiet đã chuyển sang Đang thực hiện.' : ''),
        type: ok ? TopToastType.success : TopToastType.urgent,
      );
      _loadPending(silent: true);
    } catch (e) {
      if (!mounted) return;
      AppNotificationService.showTopToast(
        context,
        title: 'Lỗi tiếp nhận mẫu',
        message: '$e',
        type: TopToastType.urgent,
      );
    }
  }

  Future<void> _openXnResultSheet(Map<String, dynamic> row) async {
    final valCtrl = TextEditingController();
    final noteCtrl = TextEditingController();
    bool isCritical = false;
    bool saving = false;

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
                maxWidth: 480,
                maxHeight: MediaQuery.of(ctx).size.height * 0.88,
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
                        'Nhập kết quả Xét nghiệm • Phiếu #${row['MaChiTietPhieu']}',
                        style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _ink),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'BN: ${row['TenBenhNhan'] ?? ''} • ${row['TenDichVu'] ?? ''}',
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 13, color: _muted, fontWeight: FontWeight.w600),
                      ),
                      const SizedBox(height: 10),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                        decoration: BoxDecoration(
                          color: const Color(0xFFE6F0F8),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Text(
                          'Khoảng tham chiếu: ${row['gia_tri_tham_chieu_min'] ?? '-'} – ${row['gia_tri_tham_chieu_max'] ?? '-'} ${row['don_vi_ket_qua'] ?? ''}',
                          style: const TextStyle(
                            color: _brandBlue,
                            fontWeight: FontWeight.w700,
                            fontSize: 12.5,
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),
                      TextField(
                        controller: valCtrl,
                        keyboardType: const TextInputType.numberWithOptions(decimal: true),
                        decoration: _fieldDeco(
                          'Giá trị đo (${row['don_vi_ket_qua'] ?? 'chỉ số'}) *',
                          hint: 'VD: 125.5',
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: noteCtrl,
                        maxLines: 2,
                        decoration: _fieldDeco('Ghi chú / Nhận xét KTV', hint: 'Nhập ghi chú nếu có...'),
                      ),
                      const SizedBox(height: 8),
                      Container(
                        decoration: BoxDecoration(
                          color: isCritical ? const Color(0xFFFEF2F2) : const Color(0xFFF6F8FB),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: isCritical ? const Color(0xFFFECACA) : const Color(0xFFDCE4EE),
                          ),
                        ),
                        child: Material(
                          color: Colors.transparent,
                          child: SwitchListTile(
                            title: const Text(
                              'Giá trị nguy hiểm (Critical Value)',
                              style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: _ink),
                            ),
                            subtitle: const Text(
                              'Gửi cảnh báo khẩn cho bác sĩ điều trị',
                              style: TextStyle(fontSize: 11.5, color: _muted),
                            ),
                            activeThumbColor: const Color(0xFFDC2626),
                            value: isCritical,
                            onChanged: (v) => setS(() => isCritical = v),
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
                                backgroundColor: _brandBlue,
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                              onPressed: saving
                                  ? null
                                  : () async {
                                      final val = double.tryParse(valCtrl.text.trim());
                                      if (val == null) {
                                        AppNotificationService.showTopToast(
                                          context,
                                          title: 'Thiếu giá trị số',
                                          message: 'Vui lòng nhập giá trị kết quả hợp lệ.',
                                          type: TopToastType.warning,
                                        );
                                        return;
                                      }
                                      setS(() => saving = true);
                                      try {
                                        final id = row['MaChiTietPhieu'];
                                        final res = await HospitalApiService.post(
                                          '/can-lam-sang/xn/$id/nhap-ket-qua',
                                          {
                                            'gia_tri_so': val,
                                            'ket_qua_text': noteCtrl.text.trim(),
                                            'la_gia_tri_nguy_hiem': isCritical,
                                          },
                                        );
                                        if (res['success'] == true && ctx.mounted) {
                                          Navigator.pop(ctx, true);
                                        } else if (mounted) {
                                          setS(() => saving = false);
                                          AppNotificationService.showTopToast(
                                            context,
                                            title: 'Không thể lưu kết quả',
                                            message: res['message']?.toString() ?? 'Vui lòng thử lại.',
                                            type: TopToastType.urgent,
                                          );
                                        }
                                      } catch (e) {
                                        if (ctx.mounted) setS(() => saving = false);
                                      }
                                    },
                              icon: const Icon(Icons.verified_rounded, size: 18),
                              label: Text(saving ? 'Đang lưu...' : 'Lưu & Ký kết quả'),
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
      valCtrl.dispose();
      noteCtrl.dispose();
    });

    if (saved == true) {
      if (mounted) {
        AppNotificationService.showTopToast(
          context,
          title: 'Đã lưu kết quả XN',
          message: 'Kết quả phiếu #${row['MaChiTietPhieu']} đã được ghi nhận.',
          type: TopToastType.success,
        );
      }
      _loadPending(silent: true);
    }
  }

  Future<void> _openCdhaResultSheet(Map<String, dynamic> row) async {
    final fileCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    bool saving = false;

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
                maxWidth: 480,
                maxHeight: MediaQuery.of(ctx).size.height * 0.88,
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
                        'Kết quả CĐHA • Phiếu #${row['MaChiTietPhieu']}',
                        style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _ink),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'BN: ${row['TenBenhNhan'] ?? ''} • ${row['TenDichVu'] ?? ''}',
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 13, color: _muted, fontWeight: FontWeight.w600),
                      ),
                      const SizedBox(height: 14),
                      TextField(
                        controller: fileCtrl,
                        decoration: _fieldDeco('URL / Đường dẫn ảnh phim chụp', hint: '/media/cdha/... hoặc https://...'),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: descCtrl,
                        maxLines: 3,
                        decoration: _fieldDeco('Mô tả sơ bộ của KTV', hint: 'Ghi nhận hình ảnh trước khi BS đọc phim...'),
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
                                      setS(() => saving = true);
                                      try {
                                        final id = row['MaChiTietPhieu'];
                                        final res = await HospitalApiService.post(
                                          '/can-lam-sang/cdha/$id/upload-ket-qua',
                                          {
                                            'file_ket_qua': fileCtrl.text.trim(),
                                            'mo_ta_cdha': descCtrl.text.trim(),
                                          },
                                        );
                                        if (res['success'] == true && ctx.mounted) {
                                          Navigator.pop(ctx, true);
                                        } else if (mounted) {
                                          setS(() => saving = false);
                                          AppNotificationService.showTopToast(
                                            context,
                                            title: 'Không thể tải lên',
                                            message: res['message']?.toString() ?? 'Vui lòng thử lại.',
                                            type: TopToastType.urgent,
                                          );
                                        }
                                      } catch (_) {
                                        if (ctx.mounted) setS(() => saving = false);
                                      }
                                    },
                              icon: const Icon(Icons.cloud_upload_rounded, size: 18),
                              label: Text(saving ? 'Đang gửi...' : 'Gửi kết quả CĐHA'),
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
      fileCtrl.dispose();
      descCtrl.dispose();
    });

    if (saved == true) {
      if (mounted) {
        AppNotificationService.showTopToast(
          context,
          title: 'Đã gửi kết quả CĐHA',
          message: 'Phiếu #${row['MaChiTietPhieu']} đã chuyển chờ bác sĩ đọc phim.',
          type: TopToastType.success,
        );
      }
      _loadPending(silent: true);
    }
  }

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

  (String, Color) _statusInfo(String? st) {
    switch ((st ?? '').toLowerCase()) {
      case 'pending':
        return ('Chờ tiếp nhận', const Color(0xFFD97706));
      case 'processing':
        return ('Đang thực hiện', _brandBlue);
      case 'completed':
        return ('Đã có kết quả', const Color(0xFF0F766E));
      default:
        return (st ?? 'Đang chờ', _muted);
    }
  }

  (String, Color) _priorityInfo(String? p) {
    switch ((p ?? '').toLowerCase()) {
      case 'stat':
        return ('Cấp cứu (STAT)', const Color(0xFFDC2626));
      case 'khan':
        return ('Khẩn', const Color(0xFFD97706));
      default:
        return ('Thường', _brandBlue);
    }
  }

  List<Map<String, dynamic>> _applyFilter(List<Map<String, dynamic>> list) {
    final q = _searchCtrl.text.trim().toLowerCase();
    return list.where((r) {
      final st = (r['TrangThai'] ?? '').toString().toLowerCase();
      final prio = (r['muc_uu_tien'] ?? '').toString().toLowerCase();
      if (_filter == 'pending' && st != 'pending') return false;
      if (_filter == 'processing' && st != 'processing') return false;
      if (_filter == 'urgent' && prio != 'stat' && prio != 'khan') return false;
      if (q.isNotEmpty) {
        final hay = '${r['MaChiTietPhieu'] ?? ''} ${r['TenBenhNhan'] ?? ''} ${r['TenDichVu'] ?? ''}'.toLowerCase();
        if (!hay.contains(q)) return false;
      }
      return true;
    }).toList();
  }

  Widget _buildLabListPage({required bool isXn}) {
    final source = isXn ? _pendingXn : _pendingCdha;
    final filtered = _applyFilter(source);
    final pendingCnt = source.where((r) => (r['TrangThai'] ?? '').toString() == 'pending').length;
    final urgentCnt = source.where((r) {
      final p = (r['muc_uu_tien'] ?? '').toString().toLowerCase();
      return p == 'stat' || p == 'khan';
    }).length;
    final processingCnt = source.where((r) => (r['TrangThai'] ?? '').toString() == 'processing').length;

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
          child: MediCoreResponsiveStats(
            children: [
              MediCoreStatCard(
                label: isXn ? 'Phiếu XN' : 'Phiếu CĐHA',
                value: '${source.length}',
                icon: isXn ? Icons.science_rounded : Icons.image_search_rounded,
                color: _brandBlue,
              ),
              MediCoreStatCard(
                label: 'Khẩn / STAT',
                value: '$urgentCnt',
                icon: Icons.priority_high_rounded,
                color: urgentCnt > 0 ? const Color(0xFFDC2626) : _muted,
              ),
              MediCoreStatCard(
                label: 'Chờ tiếp nhận',
                value: '$pendingCnt',
                icon: Icons.hourglass_top_rounded,
                color: const Color(0xFFD97706),
              ),
              MediCoreStatCard(
                label: 'Đang làm',
                value: '$processingCnt',
                icon: Icons.biotech_rounded,
                color: const Color(0xFF0F766E),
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
                  hintText: isXn
                      ? 'Tìm phiếu XN theo tên BN, dịch vụ, mã...'
                      : 'Tìm phiếu CĐHA theo tên BN, dịch vụ, mã...',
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
                  _chip('Tất cả (${source.length})', 'all'),
                  _chip('Chờ tiếp nhận ($pendingCnt)', 'pending'),
                  _chip('Đang làm ($processingCnt)', 'processing'),
                  _chip('Khẩn / STAT ($urgentCnt)', 'urgent'),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 6),
        Expanded(
          child: _loading && source.isEmpty
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                  onRefresh: _loadPending,
                  child: filtered.isEmpty
                      ? ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          children: [
                            const SizedBox(height: 60),
                            MediCoreEmptyState(
                              icon: isXn ? Icons.science_outlined : Icons.image_search_outlined,
                              message: isXn
                                  ? 'Hiện không có phiếu XN nào phù hợp.'
                                  : 'Hiện không có phiếu CĐHA nào phù hợp.',
                            ),
                          ],
                        )
                      : ListView.builder(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                          itemCount: filtered.length,
                          itemBuilder: (_, idx) {
                            final r = filtered[idx];
                            final isPending = (r['TrangThai'] ?? '').toString() == 'pending';
                            final (stLabel, stColor) = _statusInfo(r['TrangThai']?.toString());
                            final (prioLabel, prioColor) = _priorityInfo(r['muc_uu_tien']?.toString());
                            final isUrgent = prioColor == const Color(0xFFDC2626);

                            return Container(
                              margin: const EdgeInsets.only(bottom: 12),
                              padding: const EdgeInsets.all(15),
                              decoration: BoxDecoration(
                                color: isUrgent ? const Color(0xFFFEF2F2) : Colors.white,
                                borderRadius: BorderRadius.circular(20),
                                border: Border.all(
                                  color: isUrgent ? const Color(0xFFFECACA) : const Color(0xFFE6ECF4),
                                ),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Wrap(
                                    spacing: 6,
                                    runSpacing: 6,
                                    crossAxisAlignment: WrapCrossAlignment.center,
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                                        decoration: BoxDecoration(
                                          color: const Color(0xFFE6F0F8),
                                          borderRadius: BorderRadius.circular(8),
                                        ),
                                        child: Text(
                                          '#${r['MaChiTietPhieu']}',
                                          style: const TextStyle(
                                            color: _brandBlue,
                                            fontSize: 12,
                                            fontWeight: FontWeight.w800,
                                          ),
                                        ),
                                      ),
                                      MediCoreBadge(text: prioLabel, color: prioColor),
                                      MediCoreBadge(text: stLabel, color: stColor),
                                    ],
                                  ),
                                  const SizedBox(height: 8),
                                  Text(
                                    '${r['TenBenhNhan'] ?? 'Bệnh nhân'}',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      color: _ink,
                                      fontSize: 15.5,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  const SizedBox(height: 3),
                                  Text(
                                    '${r['TenDichVu'] ?? ''}${(r['don_vi_ket_qua']?.toString().isNotEmpty ?? false) ? ' (${r['don_vi_ket_qua']})' : ''}',
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(color: _muted, fontSize: 13),
                                  ),
                                  const SizedBox(height: 12),
                                  Row(
                                    children: [
                                      if (isPending) ...[
                                        Expanded(
                                          child: OutlinedButton.icon(
                                            onPressed: () => _receiveSample(r, isXn: isXn),
                                            style: OutlinedButton.styleFrom(
                                              foregroundColor: _brandBlue,
                                              side: const BorderSide(color: Color(0xFFCBD5E1)),
                                              padding: const EdgeInsets.symmetric(vertical: 10),
                                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                            ),
                                            icon: const Icon(Icons.playlist_add_check_rounded, size: 17),
                                            label: const Text('Tiếp nhận mẫu', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                                          ),
                                        ),
                                        const SizedBox(width: 8),
                                      ],
                                      Expanded(
                                        child: FilledButton.icon(
                                          onPressed: () => isXn ? _openXnResultSheet(r) : _openCdhaResultSheet(r),
                                          style: FilledButton.styleFrom(
                                            backgroundColor: isXn ? _brandBlue : _brandTeal,
                                            padding: const EdgeInsets.symmetric(vertical: 10),
                                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                          ),
                                          icon: Icon(
                                            isXn ? Icons.edit_note_rounded : Icons.cloud_upload_rounded,
                                            size: 17,
                                          ),
                                          label: Text(
                                            isXn ? 'Nhập kết quả' : 'Tải KQ CĐHA',
                                            style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5),
                                          ),
                                        ),
                                      ),
                                    ],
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
  }

  Widget _chip(String label, String key) {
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

  @override
  Widget build(BuildContext context) {
    final isMobile = MediaQuery.of(context).size.width < 640;
    final isXnOnly = widget.role == 'ktv_xn';
    final isCdhaOnly = widget.role == 'ktv_cdha';

    final navItems = <MediCoreNavItem>[
      if (!isCdhaOnly) const MediCoreNavItem(icon: Icons.science_rounded, label: 'Xét nghiệm'),
      if (!isXnOnly) const MediCoreNavItem(icon: Icons.image_search_rounded, label: 'CĐHA'),
      if (isMobile) const MediCoreNavItem(icon: Icons.face_retouching_natural_rounded, label: 'Chấm công'),
    ];
    final pages = <Widget>[
      if (!isCdhaOnly) _buildLabListPage(isXn: true),
      if (!isXnOnly) _buildLabListPage(isXn: false),
      if (isMobile) const StaffHrSheet(asTab: true),
    ];

    return MediCoreShell(
      title: 'Bệnh viện MediCore',
      roleLabel: isXnOnly ? 'KTV XN' : (isCdhaOnly ? 'KTV CĐHA' : 'KTV CLS'),
      accentColor: _brandBlue,
      onRefresh: _loadPending,
      onLogout: _logout,
      extraActions: isMobile ? null : const [StaffHrActionButton()],
      navItems: navItems,
      pages: pages,
    );
  }
}
