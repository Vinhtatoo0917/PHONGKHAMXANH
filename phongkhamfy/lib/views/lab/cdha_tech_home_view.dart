import 'dart:async';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../../config/api_config.dart';
import '../../controllers/auth_controller.dart';
import '../../services/app_notification_service.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/actor_avatar_button.dart';
import '../../widgets/medicore_ui.dart';
import '../../widgets/staff_hr_sheet.dart';
import '../auth/login_view.dart';

class CdhaTechHomeView extends StatefulWidget {
  const CdhaTechHomeView({super.key});

  @override
  State<CdhaTechHomeView> createState() => _CdhaTechHomeViewState();
}

class _CdhaTechHomeViewState extends State<CdhaTechHomeView> {
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  static const List<String> _cdhaDevices = [
    'Máy X-Quang KTS',
    'Máy Siêu âm 4D',
    'Máy CT Scanner 128 lát',
    'Máy MRI 1.5T',
    'Máy Điện tim (ECG)',
  ];

  final _searchCtrl = TextEditingController();
  final _historySearchCtrl = TextEditingController();
  final _picker = ImagePicker();

  String _queueFilter = 'all'; // all | pending | processing | urgent
  String _historyFilter = 'all'; // all | waiting_read | completed | critical

  bool _loading = true;
  bool _loadingInFlight = false;
  Map<String, dynamic> _summary = {};
  List<Map<String, dynamic>> _pending = [];
  List<Map<String, dynamic>> _history = [];

  // Walk-in CDHA catalog
  bool _catalogLoading = false;
  bool _catalogLoaded = false;
  List<Map<String, dynamic>> _patients = [];
  List<Map<String, dynamic>> _services = [];
  List<Map<String, dynamic>> _doctors = [];
  int? _selectedPatientId;
  final Set<int> _selectedServiceIds = {};
  int? _selectedDoctorId;
  String _walkInPriority = 'thuong';
  final _walkInNoteCtrl = TextEditingController();
  bool _creatingOrder = false;

  Timer? _rtTimer;

  @override
  void initState() {
    super.initState();
    _loadOverview();
    _loadCatalog();
    _rtTimer = Timer.periodic(const Duration(seconds: 12), (_) => _loadOverview(silent: true));
  }

  @override
  void dispose() {
    _rtTimer?.cancel();
    _searchCtrl.dispose();
    _historySearchCtrl.dispose();
    _walkInNoteCtrl.dispose();
    super.dispose();
  }

  List<Map<String, dynamic>> _asList(dynamic v) =>
      v is List ? v.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList() : [];

  int _toInt(dynamic v, [int fallback = 0]) =>
      v is int ? v : int.tryParse('${v ?? ''}') ?? fallback;

  double _toDouble(dynamic v) =>
      v is num ? v.toDouble() : double.tryParse('${v ?? ''}') ?? 0;

  String _fmtMoney(dynamic v) {
    final val = _toDouble(v).round();
    final s = val.toString();
    final buf = StringBuffer();
    for (int i = 0; i < s.length; i++) {
      if (i > 0 && (s.length - i) % 3 == 0) buf.write('.');
      buf.write(s[i]);
    }
    return '$buf đ';
  }

  Future<void> _loadOverview({bool silent = false}) async {
    if (_loadingInFlight) return;
    _loadingInFlight = true;
    if (!silent && mounted) setState(() => _loading = true);
    try {
      final res = await HospitalApiService.get('/can-lam-sang/cdha/tong-quan');
      if (!mounted) return;
      final data = res['data'] is Map ? Map<String, dynamic>.from(res['data'] as Map) : <String, dynamic>{};
      setState(() {
        _summary = data['summary'] is Map ? Map<String, dynamic>.from(data['summary'] as Map) : {};
        _pending = _asList(data['pending']);
        _history = _asList(data['history']);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    } finally {
      _loadingInFlight = false;
    }
  }

  Future<void> _loadCatalog({bool force = false}) async {
    if (_catalogLoading || (_catalogLoaded && !force)) return;
    if (mounted) setState(() => _catalogLoading = true);
    try {
      final res = await HospitalApiService.get('/can-lam-sang/cdha/danh-muc-tao-phieu');
      if (!mounted) return;
      final data = res['data'] is Map ? Map<String, dynamic>.from(res['data'] as Map) : <String, dynamic>{};
      setState(() {
        _patients = _asList(data['patients']);
        _services = _asList(data['services']);
        _doctors = _asList(data['doctors']);
        _catalogLoaded = true;
        _catalogLoading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _catalogLoading = false);
    }
  }

  Future<void> _callPatient(Map<String, dynamic> row) async {
    final id = row['MaChiTietPhieu'];
    if (id == null) return;
    try {
      final res = await HospitalApiService.post('/can-lam-sang/cdha/$id/goi-benh-nhan', {});
      if (!mounted) return;
      final ok = res['success'] == true;
      AppNotificationService.showTopToast(
        context,
        title: ok ? 'Đã gọi bệnh nhân' : 'Không thể gọi bệnh nhân',
        message: res['message']?.toString() ?? '',
        type: ok ? TopToastType.info : TopToastType.urgent,
      );
    } catch (e) {
      if (!mounted) return;
      AppNotificationService.showTopToast(
        context,
        title: 'Lỗi gọi bệnh nhân',
        message: '$e',
        type: TopToastType.urgent,
      );
    }
  }

  Future<void> _remindDoctor(Map<String, dynamic> row) async {
    final id = row['MaChiTietPhieu'];
    if (id == null) return;
    try {
      final res = await HospitalApiService.post('/can-lam-sang/cdha/$id/nhac-doc-phim', {});
      if (!mounted) return;
      final ok = res['success'] == true;
      AppNotificationService.showTopToast(
        context,
        title: ok ? 'Đã nhắc Bác sĩ' : 'Không thể gửi nhắc',
        message: res['message']?.toString() ?? '',
        type: ok ? TopToastType.success : TopToastType.urgent,
      );
    } catch (e) {
      if (!mounted) return;
      AppNotificationService.showTopToast(
        context,
        title: 'Lỗi gửi nhắc BS',
        message: '$e',
        type: TopToastType.urgent,
      );
    }
  }

  Future<void> _openReceiveCdhaSheet(Map<String, dynamic> row) async {
    final deviceCtrl = TextEditingController(
      text: row['may_xet_nghiem']?.toString().trim().isNotEmpty == true
          ? row['may_xet_nghiem'].toString()
          : _cdhaDevices.first,
    );
    final safetyCtrl = TextEditingController(
      text: 'Đã xác minh danh tính & an toàn trước chụp',
    );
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
                      _sheetHandle(),
                      const SizedBox(height: 14),
                      Text(
                        'Tiếp nhận ca chụp • #${row['MaChiTietPhieu']}',
                        style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _ink),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'BN: ${row['TenBenhNhan'] ?? ''} • ${row['TenDichVu'] ?? ''}',
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 13, color: _muted, fontWeight: FontWeight.w600),
                      ),
                      const SizedBox(height: 12),
                      const Text(
                        'Chọn nhanh máy / phòng chụp',
                        style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _ink),
                      ),
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 6,
                        runSpacing: 6,
                        children: _cdhaDevices.map((d) {
                          final selected = deviceCtrl.text.trim() == d;
                          return ChoiceChip(
                            label: Text(
                              d,
                              style: TextStyle(
                                fontSize: 11.5,
                                fontWeight: FontWeight.w700,
                                color: selected ? Colors.white : _ink,
                              ),
                            ),
                            selected: selected,
                            selectedColor: _brandTeal,
                            backgroundColor: const Color(0xFFF6F8FB),
                            side: BorderSide(color: selected ? Colors.transparent : const Color(0xFFDCE4EE)),
                            onSelected: (_) => setS(() => deviceCtrl.text = d),
                          );
                        }).toList(),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: deviceCtrl,
                        decoration: _fieldDeco('Thiết bị / Phòng chụp'),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: safetyCtrl,
                        maxLines: 2,
                        decoration: _fieldDeco('Kiểm tra an toàn trước chụp'),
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
                                      setS(() => saving = true);
                                      try {
                                        final id = row['MaChiTietPhieu'];
                                        final res = await HospitalApiService.post(
                                          '/can-lam-sang/cdha/$id/tiep-nhan-chup',
                                          {
                                            'may_xet_nghiem': deviceCtrl.text.trim(),
                                            'ghi_chu_an_toan': safetyCtrl.text.trim(),
                                          },
                                        );
                                        if (res['success'] == true && ctx.mounted) {
                                          Navigator.pop(ctx, true);
                                        } else if (mounted) {
                                          setS(() => saving = false);
                                          AppNotificationService.showTopToast(
                                            context,
                                            title: 'Không thể tiếp nhận',
                                            message: res['message']?.toString() ?? 'Vui lòng thử lại.',
                                            type: TopToastType.urgent,
                                          );
                                        }
                                      } catch (e) {
                                        if (ctx.mounted) setS(() => saving = false);
                                      }
                                    },
                              icon: const Icon(Icons.play_circle_outline_rounded, size: 18),
                              label: Text(saving ? 'Đang xử lý...' : 'Xác nhận tiếp nhận'),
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
      deviceCtrl.dispose();
      safetyCtrl.dispose();
    });

    if (saved == true) {
      if (mounted) {
        AppNotificationService.showTopToast(
          context,
          title: 'Đã tiếp nhận ca chụp',
          message: 'Ca #${row['MaChiTietPhieu']} đã chuyển sang trạng thái Đang chụp.',
          type: TopToastType.success,
        );
      }
      _loadOverview(silent: true);
    }
  }

  Future<void> _openUploadCdhaSheet(Map<String, dynamic> row) async {
    final fileCtrl = TextEditingController(text: row['FileKetQua']?.toString() ?? '');
    final deviceCtrl = TextEditingController(
      text: row['may_xet_nghiem']?.toString().trim().isNotEmpty == true
          ? row['may_xet_nghiem'].toString()
          : _cdhaDevices.first,
    );
    final filmCountCtrl = TextEditingController(text: '1');
    final descCtrl = TextEditingController(text: row['mo_ta_cdha']?.toString() ?? '');

    String contrast = 'Không dùng thuốc cản quang';
    bool urgentRead = _toInt(row['la_gia_tri_nguy_hiem']) == 1;
    Uint8List? pickedBytes;
    String? pickedName;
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
                      _sheetHandle(),
                      const SizedBox(height: 14),
                      Text(
                        'Tải phim & KQ sơ bộ • #${row['MaChiTietPhieu']}',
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
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF6F8FB),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: const Color(0xFFDCE4EE)),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    pickedName != null ? 'Đã chọn: $pickedName' : 'Chọn ảnh phim chụp từ máy',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: TextStyle(
                                      fontSize: 12.5,
                                      fontWeight: FontWeight.w700,
                                      color: pickedName != null ? _brandTeal : _ink,
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 8),
                                OutlinedButton.icon(
                                  onPressed: saving
                                      ? null
                                      : () async {
                                          final xFile = await _picker.pickImage(
                                            source: ImageSource.gallery,
                                            imageQuality: 85,
                                            maxWidth: 1920,
                                          );
                                          if (xFile == null) return;
                                          final bytes = await xFile.readAsBytes();
                                          setS(() {
                                            pickedBytes = bytes;
                                            pickedName = xFile.name;
                                          });
                                        },
                                  style: OutlinedButton.styleFrom(
                                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                                  ),
                                  icon: const Icon(Icons.photo_library_rounded, size: 16),
                                  label: const Text('Chọn ảnh', style: TextStyle(fontSize: 12)),
                                ),
                              ],
                            ),
                            if (pickedBytes != null) ...[
                              const SizedBox(height: 10),
                              ClipRRect(
                                borderRadius: BorderRadius.circular(10),
                                child: Image.memory(
                                  pickedBytes!,
                                  height: 130,
                                  width: double.infinity,
                                  fit: BoxFit.cover,
                                ),
                              ),
                            ],
                          ],
                        ),
                      ),
                      const SizedBox(height: 10),
                      TextField(
                        controller: fileCtrl,
                        decoration: _fieldDeco(
                          'Hoặc nhập URL ảnh phim (tùy chọn)',
                          hint: '/media/cdha/... hoặc https://...',
                        ),
                      ),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Expanded(
                            flex: 2,
                            child: TextField(
                              controller: deviceCtrl,
                              decoration: _fieldDeco('Máy chụp'),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: TextField(
                              controller: filmCountCtrl,
                              keyboardType: TextInputType.number,
                              decoration: _fieldDeco('Số phim'),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Wrap(
                        spacing: 6,
                        runSpacing: 6,
                        children: [
                          'Không dùng thuốc cản quang',
                          'Có dùng thuốc cản quang',
                        ].map((c) {
                          final sel = contrast == c;
                          return ChoiceChip(
                            label: Text(
                              c,
                              style: TextStyle(
                                fontSize: 11.5,
                                fontWeight: FontWeight.w700,
                                color: sel ? Colors.white : _ink,
                              ),
                            ),
                            selected: sel,
                            selectedColor: _brandDark,
                            backgroundColor: const Color(0xFFF6F8FB),
                            side: BorderSide(color: sel ? Colors.transparent : const Color(0xFFDCE4EE)),
                            onSelected: (_) => setS(() => contrast = c),
                          );
                        }).toList(),
                      ),
                      const SizedBox(height: 10),
                      TextField(
                        controller: descCtrl,
                        maxLines: 3,
                        decoration: _fieldDeco(
                          'Mô tả sơ bộ của KTV *',
                          hint: 'Ghi nhận hình ảnh trước khi Bác sĩ đọc phim...',
                        ),
                      ),
                      const SizedBox(height: 10),
                      Container(
                        decoration: BoxDecoration(
                          color: urgentRead ? const Color(0xFFFEF2F2) : const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: urgentRead ? const Color(0xFFFCA5A5) : const Color(0xFFE2E8F0),
                          ),
                        ),
                        child: Material(
                          color: Colors.transparent,
                          child: SwitchListTile(
                            dense: true,
                            contentPadding: const EdgeInsets.symmetric(horizontal: 12),
                            title: Text(
                              'Báo Bác sĩ đọc gấp',
                              style: TextStyle(
                                fontSize: 13.5,
                                fontWeight: FontWeight.w700,
                                color: urgentRead ? const Color(0xFFB91C1C) : _ink,
                              ),
                            ),
                            subtitle: const Text(
                              'Gắn cờ ưu tiên khẩn khi chuyển sang Bác sĩ CĐHA',
                              style: TextStyle(fontSize: 11.5),
                            ),
                            value: urgentRead,
                            activeThumbColor: const Color(0xFFDC2626),
                            onChanged: (v) => setS(() => urgentRead = v),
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
                                      final desc = descCtrl.text.trim();
                                      final urlText = fileCtrl.text.trim();
                                      if (desc.isEmpty) {
                                        AppNotificationService.showTopToast(
                                          context,
                                          title: 'Thiếu mô tả sơ bộ',
                                          message: 'Vui lòng nhập mô tả hình ảnh của KTV.',
                                          type: TopToastType.warning,
                                        );
                                        return;
                                      }
                                      if (pickedBytes == null && urlText.isEmpty) {
                                        AppNotificationService.showTopToast(
                                          context,
                                          title: 'Thiếu ảnh phim chụp',
                                          message: 'Vui lòng chọn tệp ảnh hoặc nhập đường dẫn phim CĐHA.',
                                          type: TopToastType.warning,
                                        );
                                        return;
                                      }
                                      setS(() => saving = true);
                                      try {
                                        final id = row['MaChiTietPhieu'];
                                        final filmCount = (int.tryParse(filmCountCtrl.text.trim()) ?? 1).clamp(1, 50);
                                        Map<String, dynamic> res;
                                        if (pickedBytes != null) {
                                          res = await HospitalApiService.uploadFile(
                                            '/can-lam-sang/cdha/$id/upload-ket-qua',
                                            fieldName: 'file_anh',
                                            bytes: pickedBytes!,
                                            filename: pickedName ?? 'cdha_$id.jpg',
                                            fields: {
                                              'mo_ta_cdha': desc,
                                              'may_xet_nghiem': deviceCtrl.text.trim(),
                                              'thuoc_can_quang': contrast,
                                              'so_luong_phim': '$filmCount',
                                              'bao_bs_doc_gap': urgentRead ? '1' : '0',
                                              if (urlText.isNotEmpty) 'file_ket_qua': urlText,
                                            },
                                          );
                                        } else {
                                          res = await HospitalApiService.post(
                                            '/can-lam-sang/cdha/$id/upload-ket-qua',
                                            {
                                              'file_ket_qua': urlText,
                                              'mo_ta_cdha': desc,
                                              'may_xet_nghiem': deviceCtrl.text.trim(),
                                              'thuoc_can_quang': contrast,
                                              'so_luong_phim': filmCount,
                                              'bao_bs_doc_gap': urgentRead,
                                            },
                                          );
                                        }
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
                                      } catch (e) {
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
      deviceCtrl.dispose();
      filmCountCtrl.dispose();
      descCtrl.dispose();
    });

    if (saved == true) {
      if (mounted) {
        AppNotificationService.showTopToast(
          context,
          title: 'Đã gửi kết quả CĐHA',
          message: 'Ca #${row['MaChiTietPhieu']} đã chuyển chờ Bác sĩ đọc phim.',
          type: TopToastType.success,
        );
      }
      _loadOverview(silent: true);
    }
  }

  String _resolveMediaUrl(String rawUrl) {
    if (rawUrl.startsWith('http://') || rawUrl.startsWith('https://')) return rawUrl;
    return '${ApiConfig.baseUrl}${rawUrl.startsWith('/') ? '' : '/'}$rawUrl';
  }

  Future<void> _openImagePreviewSheet(Map<String, dynamic> row) async {
    final rawUrl = row['FileKetQua']?.toString().trim() ?? '';
    if (rawUrl.isEmpty) return;
    final resolvedUrl = _resolveMediaUrl(rawUrl);

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => SafeArea(
        top: false,
        child: Align(
          alignment: Alignment.bottomCenter,
          heightFactor: 1.0,
          child: ConstrainedBox(
            constraints: BoxConstraints(
              maxWidth: 520,
              maxHeight: MediaQuery.of(ctx).size.height * 0.88,
            ),
            child: Container(
              width: double.infinity,
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
              ),
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  _sheetHandle(),
                  const SizedBox(height: 12),
                  Text(
                    'Phim CĐHA • ${row['TenDichVu'] ?? ''}',
                    style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: _ink),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'BN: ${row['TenBenhNhan'] ?? ''} • Mã ca: ${row['ma_mau'] ?? '#${row['MaChiTietPhieu']}'}',
                    style: const TextStyle(fontSize: 12.5, color: _muted, fontWeight: FontWeight.w600),
                  ),
                  const SizedBox(height: 12),
                  Flexible(
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(14),
                      child: Container(
                        color: const Color(0xFF0F172A),
                        constraints: const BoxConstraints(minHeight: 240, maxHeight: 380),
                        child: InteractiveViewer(
                          minScale: 0.8,
                          maxScale: 4.0,
                          child: Image.network(
                            resolvedUrl,
                            fit: BoxFit.contain,
                            cacheWidth: 1440,
                            gaplessPlayback: true,
                            loadingBuilder: (_, child, progress) {
                              if (progress == null) return child;
                              return const Center(
                                child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white70),
                              );
                            },
                            errorBuilder: (ctx, err, st) => Center(
                              child: Padding(
                                padding: const EdgeInsets.all(20),
                                child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const Icon(Icons.broken_image_rounded, color: Colors.white54, size: 40),
                                    const SizedBox(height: 8),
                                    Text(
                                      rawUrl,
                                      textAlign: TextAlign.center,
                                      style: const TextStyle(color: Colors.white70, fontSize: 12),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 12),
                  FilledButton(
                    onPressed: () => Navigator.pop(ctx),
                    style: FilledButton.styleFrom(
                      backgroundColor: _brandDark,
                      padding: const EdgeInsets.symmetric(vertical: 12),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    child: const Text('Đóng'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _openPatientPickerSheet() async {
    final searchCtrl = TextEditingController();
    final picked = await showModalBottomSheet<int>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) {
          final q = searchCtrl.text.trim().toLowerCase();
          final filtered = _patients.where((p) {
            if (q.isEmpty) return true;
            return '${p['TenBenhNhan'] ?? ''} ${p['SdtBenhNhan'] ?? ''} ${p['ma_so_kham'] ?? ''}'
                .toLowerCase()
                .contains(q);
          }).toList();

          return SafeArea(
            top: false,
            child: Align(
              alignment: Alignment.bottomCenter,
              heightFactor: 1.0,
              child: ConstrainedBox(
                constraints: BoxConstraints(
                  maxWidth: 480,
                  maxHeight: MediaQuery.of(ctx).size.height * 0.80,
                ),
                child: Container(
                  width: double.infinity,
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                  ),
                  padding: EdgeInsets.fromLTRB(
                    16,
                    14,
                    16,
                    MediaQuery.of(ctx).viewInsets.bottom + 16,
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      _sheetHandle(),
                      const SizedBox(height: 12),
                      const Text(
                        'Chọn bệnh nhân',
                        style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: _ink),
                      ),
                      const SizedBox(height: 10),
                      TextField(
                        controller: searchCtrl,
                        onChanged: (_) => setS(() {}),
                        decoration: _fieldDeco('Tìm tên, SĐT hoặc mã sổ khám...'),
                      ),
                      const SizedBox(height: 10),
                      Flexible(
                        child: filtered.isEmpty
                            ? const Center(child: Text('Không tìm thấy bệnh nhân phù hợp'))
                            : ListView.separated(
                                shrinkWrap: true,
                                itemCount: filtered.length,
                                separatorBuilder: (ctx, idx) => const Divider(height: 1),
                                itemBuilder: (_, i) {
                                  final p = filtered[i];
                                  final pid = _toInt(p['MaBenhNhan']);
                                  final isSel = pid == _selectedPatientId;
                                  return Material(
                                    color: Colors.transparent,
                                    child: ListTile(
                                      dense: true,
                                      selected: isSel,
                                      leading: CircleAvatar(
                                        backgroundColor: isSel ? _brandTeal : const Color(0xFFE2E8F0),
                                        child: Icon(
                                          Icons.person_rounded,
                                          size: 18,
                                          color: isSel ? Colors.white : _ink,
                                        ),
                                      ),
                                      title: Text(
                                        p['TenBenhNhan']?.toString() ?? 'Bệnh nhân #$pid',
                                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
                                      ),
                                      subtitle: Text(
                                        'SĐT: ${p['SdtBenhNhan'] ?? '—'} • ${p['ma_so_kham'] ?? 'Chưa có sổ'}',
                                        style: const TextStyle(fontSize: 12),
                                      ),
                                      onTap: () => Navigator.pop(ctx, pid),
                                    ),
                                  );
                                },
                              ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          );
        },
      ),
    );

    Future<void>.delayed(const Duration(milliseconds: 500), searchCtrl.dispose);
    if (picked != null && mounted) {
      setState(() => _selectedPatientId = picked);
    }
  }

  Future<void> _submitWalkInOrder() async {
    if (_selectedPatientId == null) {
      AppNotificationService.showTopToast(
        context,
        title: 'Chưa chọn bệnh nhân',
        message: 'Vui lòng chọn bệnh nhân cần thực hiện CĐHA.',
        type: TopToastType.warning,
      );
      return;
    }
    if (_selectedServiceIds.isEmpty) {
      AppNotificationService.showTopToast(
        context,
        title: 'Chưa chọn dịch vụ CĐHA',
        message: 'Vui lòng chọn ít nhất 1 dịch vụ chẩn đoán hình ảnh.',
        type: TopToastType.warning,
      );
      return;
    }
    setState(() => _creatingOrder = true);
    try {
      final res = await HospitalApiService.post('/can-lam-sang/cdha/tao-phieu-rieng', {
        'ma_benh_nhan': _selectedPatientId,
        'dich_vu_ids': _selectedServiceIds.toList(),
        'muc_uu_tien': _walkInPriority,
        if (_selectedDoctorId != null) 'ma_bac_si_doc_phim': _selectedDoctorId,
        if (_walkInNoteCtrl.text.trim().isNotEmpty) 'ghi_chu': _walkInNoteCtrl.text.trim(),
      });
      if (!mounted) return;
      final ok = res['success'] == true;
      AppNotificationService.showTopToast(
        context,
        title: ok ? 'Đã tạo phiếu CĐHA riêng' : 'Không thể tạo phiếu',
        message: res['message']?.toString() ?? (ok ? 'Đã đồng bộ sang Thu ngân và Hàng đợi CĐHA.' : ''),
        type: ok ? TopToastType.success : TopToastType.urgent,
      );
      if (ok) {
        setState(() {
          _selectedServiceIds.clear();
          _walkInNoteCtrl.clear();
          _walkInPriority = 'thuong';
        });
        _loadOverview(silent: true);
      }
    } catch (e) {
      if (!mounted) return;
      AppNotificationService.showTopToast(
        context,
        title: 'Lỗi tạo phiếu',
        message: '$e',
        type: TopToastType.urgent,
      );
    } finally {
      if (mounted) setState(() => _creatingOrder = false);
    }
  }

  Widget _sheetHandle() => Center(
        child: Container(
          width: 40,
          height: 4,
          decoration: BoxDecoration(
            color: const Color(0xFFCBD5E1),
            borderRadius: BorderRadius.circular(2),
          ),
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

  (String, Color) _statusInfo(String? st, {bool hasFile = false}) {
    final s = (st ?? '').toLowerCase();
    if (s == 'completed' || s == 'hoanthanh') {
      return ('Đã có KQ BS', const Color(0xFF0F766E));
    }
    if (hasFile) {
      return ('Chờ BS đọc phim', const Color(0xFF7C3AED));
    }
    switch (s) {
      case 'pending':
        return ('Chờ tiếp nhận', const Color(0xFFD97706));
      case 'processing':
        return ('Đang chụp', _brandBlue);
      default:
        return (st ?? 'Đang xử lý', _muted);
    }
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

  Widget _buildQueuePage() {
    final q = _searchCtrl.text.trim().toLowerCase();
    final filtered = _pending.where((r) {
      final st = (r['TrangThai'] ?? '').toString().toLowerCase();
      final pr = (r['muc_uu_tien'] ?? '').toString().toLowerCase();
      if (_queueFilter == 'pending' && st != 'pending') return false;
      if (_queueFilter == 'processing' && st != 'processing') return false;
      if (_queueFilter == 'urgent' && pr != 'stat' && pr != 'khan') return false;
      if (q.isEmpty) return true;
      return '${r['TenBenhNhan'] ?? ''} ${r['TenDichVu'] ?? ''} ${r['ma_mau'] ?? ''} ${r['MaPhieu'] ?? ''}'
          .toLowerCase()
          .contains(q);
    }).toList();

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 10),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              LayoutBuilder(
                builder: (_, c) {
                  final cols = c.maxWidth >= 720 ? 4 : 2;
                  const gap = 10.0;
                  final w = (c.maxWidth - gap * (cols - 1)) / cols;
                  return Wrap(
                    spacing: gap,
                    runSpacing: gap,
                    children: [
                      SizedBox(
                        width: w,
                        child: MediCoreStatCard(
                          label: 'Chờ chụp CĐHA',
                          value: '${_toInt(_summary['pending_total'], _pending.length)}',
                          icon: Icons.camera_alt_rounded,
                          color: _brandTeal,
                        ),
                      ),
                      SizedBox(
                        width: w,
                        child: MediCoreStatCard(
                          label: 'Khẩn / STAT',
                          value: '${_toInt(_summary['stat_count']) + _toInt(_summary['khan_count'])}',
                          icon: Icons.priority_high_rounded,
                          color: const Color(0xFFDC2626),
                        ),
                      ),
                      SizedBox(
                        width: w,
                        child: MediCoreStatCard(
                          label: 'Chờ BS đọc phim',
                          value: '${_toInt(_summary['waiting_read_count'])}',
                          icon: Icons.visibility_rounded,
                          color: const Color(0xFF7C3AED),
                        ),
                      ),
                      SizedBox(
                        width: w,
                        child: MediCoreStatCard(
                          label: 'Hoàn tất hôm nay',
                          value: '${_toInt(_summary['completed_today'])}',
                          icon: Icons.task_alt_rounded,
                          color: const Color(0xFF0F766E),
                        ),
                      ),
                    ],
                  );
                },
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _searchCtrl,
                onChanged: (_) => setState(() {}),
                decoration: InputDecoration(
                  hintText: 'Tìm bệnh nhân, dịch vụ CĐHA, mã ca...',
                  prefixIcon: const Icon(Icons.search_rounded, size: 20),
                  suffixIcon: _searchCtrl.text.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.clear_rounded, size: 18),
                          onPressed: () {
                            _searchCtrl.clear();
                            setState(() {});
                          },
                        )
                      : null,
                  filled: true,
                  fillColor: Colors.white,
                  isDense: true,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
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
              const SizedBox(height: 10),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: [
                  _queueChip('Tất cả (${_pending.length})', 'all'),
                  _queueChip('Chờ tiếp nhận', 'pending'),
                  _queueChip('Đang chụp', 'processing'),
                  _queueChip('Khẩn / STAT', 'urgent'),
                ],
              ),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                  onRefresh: () => _loadOverview(),
                  child: filtered.isEmpty
                      ? ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          children: const [
                            SizedBox(height: 60),
                            MediCoreEmptyState(
                              icon: Icons.image_search_rounded,
                              message: 'Không có ca chụp chờ xử lý.\nCác chỉ định X-Quang, Siêu âm, CT, MRI mới sẽ tự động cập nhật.',
                            ),
                          ],
                        )
                      : ListView.separated(
                          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                          itemCount: filtered.length,
                          separatorBuilder: (ctx, idx) => const SizedBox(height: 10),
                          itemBuilder: (_, i) {
                            final r = filtered[i];
                            final st = (r['TrangThai'] ?? '').toString().toLowerCase();
                            final isPending = st == 'pending';
                            final (stText, stColor) = _statusInfo(r['TrangThai']?.toString());
                            final (prText, prColor) = _priorityInfo(r['muc_uu_tien']?.toString());
                            final isInpatient = _toInt(r['la_noi_tru']) == 1;
                            final isWalkIn = (r['nguon_yeu_cau'] ?? '') == 'benh_nhan_tu_yeu_cau';
                            final note = r['thong_tin_lam_sang']?.toString().trim() ?? '';
                            final device = r['may_xet_nghiem']?.toString().trim() ?? '';

                            return Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(18),
                                border: Border.all(color: const Color(0xFFE2E8F0)),
                                boxShadow: const [
                                  BoxShadow(color: Color(0x0A0F172A), blurRadius: 10, offset: Offset(0, 4)),
                                ],
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Wrap(
                                    spacing: 6,
                                    runSpacing: 6,
                                    crossAxisAlignment: WrapCrossAlignment.center,
                                    children: [
                                      _badge(
                                        r['ma_mau']?.toString().isNotEmpty == true
                                            ? r['ma_mau'].toString()
                                            : '#${r['MaChiTietPhieu']}',
                                        _brandDark,
                                      ),
                                      _badge(stText, stColor),
                                      _badge(prText, prColor),
                                      if (isInpatient) _badge('Nội trú', const Color(0xFF0284C7)),
                                      if (isWalkIn) _badge('Tự yêu cầu', const Color(0xFF7C3AED)),
                                    ],
                                  ),
                                  const SizedBox(height: 10),
                                  Text(
                                    r['TenDichVu']?.toString() ?? 'Dịch vụ CĐHA',
                                    style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _ink),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    'BN: ${r['TenBenhNhan'] ?? '—'} • SĐT: ${r['SdtBenhNhan'] ?? '—'}',
                                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: _muted),
                                  ),
                                  if ((r['TenBacSi'] ?? '').toString().trim().isNotEmpty) ...[
                                    const SizedBox(height: 3),
                                    Text(
                                      'BS chỉ định: ${r['TenBacSi']}${(r['TenKhoa'] ?? '').toString().isNotEmpty ? ' • ${r['TenKhoa']}' : ''}',
                                      style: const TextStyle(fontSize: 12, color: _muted),
                                    ),
                                  ],
                                  if (device.isNotEmpty) ...[
                                    const SizedBox(height: 4),
                                    Text(
                                      'Thiết bị: $device',
                                      style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _brandTeal),
                                    ),
                                  ],
                                  if (note.isNotEmpty) ...[
                                    const SizedBox(height: 6),
                                    Container(
                                      width: double.infinity,
                                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFF8FAFC),
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                      child: Text(
                                        'Lâm sàng: $note',
                                        maxLines: 2,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(fontSize: 12, color: _ink),
                                      ),
                                    ),
                                  ],
                                  const SizedBox(height: 12),
                                  Wrap(
                                    spacing: 8,
                                    runSpacing: 8,
                                    children: [
                                      if (isPending)
                                        OutlinedButton.icon(
                                          onPressed: () => _openReceiveCdhaSheet(r),
                                          style: OutlinedButton.styleFrom(
                                            foregroundColor: _brandBlue,
                                            side: const BorderSide(color: Color(0xFFCBD5E1)),
                                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                          ),
                                          icon: const Icon(Icons.playlist_add_check_rounded, size: 17),
                                          label: const Text('Tiếp nhận chụp', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                                        ),
                                      OutlinedButton.icon(
                                        onPressed: () => _callPatient(r),
                                        style: OutlinedButton.styleFrom(
                                          foregroundColor: _brandDark,
                                          side: const BorderSide(color: Color(0xFFCBD5E1)),
                                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                        ),
                                        icon: const Icon(Icons.campaign_rounded, size: 17),
                                        label: const Text('Gọi BN', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                                      ),
                                      FilledButton.icon(
                                        onPressed: () => _openUploadCdhaSheet(r),
                                        style: FilledButton.styleFrom(
                                          backgroundColor: _brandTeal,
                                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                        ),
                                        icon: const Icon(Icons.cloud_upload_rounded, size: 17),
                                        label: const Text('Tải phim & KQ', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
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

  Widget _buildHistoryPage() {
    final q = _historySearchCtrl.text.trim().toLowerCase();
    final filtered = _history.where((r) {
      final st = (r['TrangThai'] ?? '').toString().toLowerCase();
      final isDone = st == 'completed' || st == 'hoanthanh';
      final isCrit = _toInt(r['la_gia_tri_nguy_hiem']) == 1;
      if (_historyFilter == 'waiting_read' && isDone) return false;
      if (_historyFilter == 'completed' && !isDone) return false;
      if (_historyFilter == 'critical' && !isCrit) return false;
      if (q.isEmpty) return true;
      return '${r['TenBenhNhan'] ?? ''} ${r['TenDichVu'] ?? ''} ${r['ma_mau'] ?? ''} ${r['BacSiDocPhim'] ?? ''}'
          .toLowerCase()
          .contains(q);
    }).toList();

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 10),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              TextField(
                controller: _historySearchCtrl,
                onChanged: (_) => setState(() {}),
                decoration: InputDecoration(
                  hintText: 'Tìm ca đã chụp, bệnh nhân, bác sĩ đọc phim...',
                  prefixIcon: const Icon(Icons.search_rounded, size: 20),
                  suffixIcon: _historySearchCtrl.text.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.clear_rounded, size: 18),
                          onPressed: () {
                            _historySearchCtrl.clear();
                            setState(() {});
                          },
                        )
                      : null,
                  filled: true,
                  fillColor: Colors.white,
                  isDense: true,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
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
              const SizedBox(height: 10),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: [
                  _historyChip('Tất cả (${_history.length})', 'all'),
                  _historyChip('Chờ BS đọc', 'waiting_read'),
                  _historyChip('Đã có KQ BS', 'completed'),
                  _historyChip('Đọc gấp / Nguy hiểm', 'critical'),
                ],
              ),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                  onRefresh: () => _loadOverview(),
                  child: filtered.isEmpty
                      ? ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          children: const [
                            SizedBox(height: 60),
                            MediCoreEmptyState(
                              icon: Icons.history_rounded,
                              message: 'Chưa có ca chụp nào trong mục này.\nCác ca đã tải phim lên sẽ hiển thị ở đây để theo dõi và nhắc BS đọc phim.',
                            ),
                          ],
                        )
                      : ListView.separated(
                          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                          itemCount: filtered.length,
                          separatorBuilder: (ctx, idx) => const SizedBox(height: 10),
                          itemBuilder: (_, i) {
                            final r = filtered[i];
                            final st = (r['TrangThai'] ?? '').toString().toLowerCase();
                            final isDone = st == 'completed' || st == 'hoanthanh';
                            final hasFile = (r['FileKetQua']?.toString().trim() ?? '').isNotEmpty;
                            final isCrit = _toInt(r['la_gia_tri_nguy_hiem']) == 1;
                            final (stText, stColor) = _statusInfo(r['TrangThai']?.toString(), hasFile: hasFile);
                            final moTa = r['mo_ta_cdha']?.toString().trim() ?? '';
                            final bsNote = r['nhan_xet_bs_cdha']?.toString().trim() ?? '';

                            return Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(18),
                                border: Border.all(
                                  color: isCrit ? const Color(0xFFFCA5A5) : const Color(0xFFE2E8F0),
                                ),
                                boxShadow: const [
                                  BoxShadow(color: Color(0x0A0F172A), blurRadius: 10, offset: Offset(0, 4)),
                                ],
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
                                      _badge(stText, stColor),
                                      if (isCrit) _badge('Đọc gấp / Nguy hiểm', const Color(0xFFDC2626)),
                                    ],
                                  ),
                                  const SizedBox(height: 10),
                                  Text(
                                    r['TenDichVu']?.toString() ?? 'Dịch vụ CĐHA',
                                    style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _ink),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    'BN: ${r['TenBenhNhan'] ?? '—'} • ${r['may_xet_nghiem'] ?? 'Máy CĐHA'}',
                                    style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: _muted),
                                  ),
                                  if (moTa.isNotEmpty) ...[
                                    const SizedBox(height: 8),
                                    Text(
                                      'Mô tả KTV: $moTa',
                                      maxLines: 3,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(fontSize: 12.5, color: _ink),
                                    ),
                                  ],
                                  if (bsNote.isNotEmpty) ...[
                                    const SizedBox(height: 6),
                                    Container(
                                      width: double.infinity,
                                      padding: const EdgeInsets.all(10),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFF0FDFA),
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                      child: Text(
                                        'BS đọc phim${(r['BacSiDocPhim'] ?? '').toString().trim().isNotEmpty ? ' (${r['BacSiDocPhim']})' : ''}: $bsNote',
                                        style: const TextStyle(fontSize: 12.5, color: Color(0xFF0F766E), fontWeight: FontWeight.w600),
                                      ),
                                    ),
                                  ],
                                  const SizedBox(height: 12),
                                  Wrap(
                                    spacing: 8,
                                    runSpacing: 8,
                                    children: [
                                      if (hasFile)
                                        OutlinedButton.icon(
                                          onPressed: () => _openImagePreviewSheet(r),
                                          style: OutlinedButton.styleFrom(
                                            foregroundColor: _brandBlue,
                                            side: const BorderSide(color: Color(0xFFCBD5E1)),
                                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                          ),
                                          icon: const Icon(Icons.image_rounded, size: 17),
                                          label: const Text('Xem phim', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                                        ),
                                      if (!isDone) ...[
                                        OutlinedButton.icon(
                                          onPressed: () => _remindDoctor(r),
                                          style: OutlinedButton.styleFrom(
                                            foregroundColor: const Color(0xFF7C3AED),
                                            side: const BorderSide(color: Color(0xFFDDD6FE)),
                                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                          ),
                                          icon: const Icon(Icons.notifications_active_rounded, size: 17),
                                          label: const Text('Nhắc BS đọc', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                                        ),
                                        FilledButton.icon(
                                          onPressed: () => _openUploadCdhaSheet(r),
                                          style: FilledButton.styleFrom(
                                            backgroundColor: _brandTeal,
                                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                          ),
                                          icon: const Icon(Icons.edit_rounded, size: 17),
                                          label: const Text('Cập nhật phim', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                                        ),
                                      ],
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

  Widget _buildCreateOrderPage() {
    final selectedPatient = _patients.cast<Map<String, dynamic>?>().firstWhere(
          (p) => _toInt(p?['MaBenhNhan']) == _selectedPatientId,
          orElse: () => null,
        );
    final totalMoney = _services
        .where((s) => _selectedServiceIds.contains(_toInt(s['MaDichVu'])))
        .fold<double>(0, (sum, s) => sum + _toDouble(s['Gia']));

    if (_catalogLoading && !_catalogLoaded) {
      return const Center(child: CircularProgressIndicator());
    }

    return RefreshIndicator(
      onRefresh: () => _loadCatalog(force: true),
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
        children: [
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
                  'Tạo phiếu CĐHA riêng (Walk-in)',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: _ink),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Tiếp nhận bệnh nhân đăng ký chụp trực tiếp & tự động đồng bộ hóa đơn sang Thu ngân.',
                  style: TextStyle(fontSize: 12.5, color: _muted),
                ),
                const SizedBox(height: 14),
                InkWell(
                  onTap: _openPatientPickerSheet,
                  borderRadius: BorderRadius.circular(14),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF6F8FB),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFDCE4EE)),
                    ),
                    child: Row(
                      children: [
                        const Icon(Icons.person_search_rounded, color: _brandBlue, size: 20),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            selectedPatient == null
                                ? 'Chọn bệnh nhân...'
                                : '${selectedPatient['TenBenhNhan']} (${selectedPatient['SdtBenhNhan'] ?? '—'})',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w700,
                              color: selectedPatient == null ? _muted : _ink,
                            ),
                          ),
                        ),
                        const Icon(Icons.chevron_right_rounded, color: _muted),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                const Text(
                  'Chọn dịch vụ CĐHA',
                  style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _ink),
                ),
                const SizedBox(height: 8),
                if (_services.isEmpty)
                  const Text('Chưa có danh mục dịch vụ CĐHA.', style: TextStyle(color: _muted, fontSize: 12.5))
                else
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: _services.map((s) {
                      final sid = _toInt(s['MaDichVu']);
                      final sel = _selectedServiceIds.contains(sid);
                      return FilterChip(
                        selected: sel,
                        label: Text(
                          '${s['TenDichVu']} • ${_fmtMoney(s['Gia'])}',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: sel ? Colors.white : _ink,
                          ),
                        ),
                        selectedColor: _brandTeal,
                        checkmarkColor: Colors.white,
                        backgroundColor: const Color(0xFFF6F8FB),
                        side: BorderSide(color: sel ? Colors.transparent : const Color(0xFFDCE4EE)),
                        onSelected: (v) {
                          setState(() {
                            if (v) {
                              _selectedServiceIds.add(sid);
                            } else {
                              _selectedServiceIds.remove(sid);
                            }
                          });
                        },
                      );
                    }).toList(),
                  ),
                const SizedBox(height: 14),
                const Text(
                  'Mức độ ưu tiên',
                  style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _ink),
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  children: [
                    ('thuong', 'Thường'),
                    ('khan', 'Khẩn'),
                    ('stat', 'Cấp cứu (STAT)'),
                  ].map((item) {
                    final sel = _walkInPriority == item.$1;
                    return ChoiceChip(
                      label: Text(
                        item.$2,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: sel ? Colors.white : _ink,
                        ),
                      ),
                      selected: sel,
                      selectedColor: item.$1 == 'stat' ? const Color(0xFFDC2626) : _brandDark,
                      backgroundColor: const Color(0xFFF6F8FB),
                      side: BorderSide(color: sel ? Colors.transparent : const Color(0xFFDCE4EE)),
                      onSelected: (_) => setState(() => _walkInPriority = item.$1),
                    );
                  }).toList(),
                ),
                const SizedBox(height: 14),
                DropdownButtonFormField<int?>(
                  initialValue: _selectedDoctorId,
                  isExpanded: true,
                  decoration: _fieldDeco('Bác sĩ đọc phim (tùy chọn)'),
                  items: [
                    const DropdownMenuItem<int?>(value: null, child: Text('Tự động phân công')),
                    ..._doctors.map((d) {
                      final did = _toInt(d['MaBacSi']);
                      return DropdownMenuItem<int?>(
                        value: did,
                        child: Text(
                          '${d['TenBacSi']}${(d['TenKhoa'] ?? '').toString().isNotEmpty ? ' • ${d['TenKhoa']}' : ''}',
                          overflow: TextOverflow.ellipsis,
                        ),
                      );
                    }),
                  ],
                  onChanged: (v) => setState(() => _selectedDoctorId = v),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: _walkInNoteCtrl,
                  maxLines: 2,
                  decoration: _fieldDeco('Ghi chú lâm sàng (tùy chọn)'),
                ),
                const SizedBox(height: 16),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF0F9FF),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        'Đã chọn ${_selectedServiceIds.length} dịch vụ',
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: _ink),
                      ),
                      Text(
                        _fmtMoney(totalMoney),
                        style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _brandBlue),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                FilledButton.icon(
                  onPressed: _creatingOrder ? null : _submitWalkInOrder,
                  style: FilledButton.styleFrom(
                    backgroundColor: _brandBlue,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                  ),
                  icon: const Icon(Icons.add_task_rounded, size: 19),
                  label: Text(
                    _creatingOrder ? 'Đang tạo phiếu...' : 'Tạo phiếu & Đồng bộ Thu ngân',
                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _queueChip(String label, String key) {
    final selected = _queueFilter == key;
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: selected ? Colors.white : _ink),
      ),
      selected: selected,
      selectedColor: _brandDark,
      backgroundColor: Colors.white,
      side: BorderSide(color: selected ? Colors.transparent : const Color(0xFFDCE4EE)),
      onSelected: (_) => setState(() => _queueFilter = key),
    );
  }

  Widget _historyChip(String label, String key) {
    final selected = _historyFilter == key;
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: selected ? Colors.white : _ink),
      ),
      selected: selected,
      selectedColor: _brandDark,
      backgroundColor: Colors.white,
      side: BorderSide(color: selected ? Colors.transparent : const Color(0xFFDCE4EE)),
      onSelected: (_) => setState(() => _historyFilter = key),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isMobile = MediaQuery.of(context).size.width < 640;

    return MediCoreShell(
      title: 'Bệnh viện MediCore',
      roleLabel: 'KTV CĐHA',
      accentColor: _brandTeal,
      onRefresh: _loadOverview,
      onLogout: _logout,
      extraActions: isMobile ? null : const [StaffHrActionButton()],
      navItems: [
        const MediCoreNavItem(icon: Icons.image_search_rounded, label: 'Hàng đợi'),
        const MediCoreNavItem(icon: Icons.history_rounded, label: 'Chờ đọc & LS'),
        const MediCoreNavItem(icon: Icons.add_circle_outline_rounded, label: 'Tạo phiếu'),
        if (isMobile) const MediCoreNavItem(icon: Icons.face_retouching_natural_rounded, label: 'Chấm công'),
      ],
      pages: [
        _buildQueuePage(),
        _buildHistoryPage(),
        _buildCreateOrderPage(),
        if (isMobile) const StaffHrSheet(asTab: true),
      ],
    );
  }
}
