import 'dart:async';
import 'dart:math' as math;
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:intl/intl.dart';
import '../../config/api_config.dart';
import '../../controllers/auth_controller.dart';
import '../../services/app_update_service.dart';
import '../../services/hospital_api_service.dart';
import '../../services/mobile_facenet_service.dart';
import '../../widgets/face_scan_screen.dart';
import '../auth/login_view.dart';
import '../patient/change_password_view.dart';
import 'thong_bao_view.dart';

/// Giao diện di động dành riêng cho 8 vai trò nhân sự bệnh viện:
/// Phong cách chấm công hiện đại kiểu HaraWork (Chấm công • Bảng công • Cá nhân).
class StaffPortalMobileView extends StatefulWidget {
  final String vaiTro;
  final String tenNguoiDung;
  final String email;

  const StaffPortalMobileView({
    super.key,
    required this.vaiTro,
    required this.tenNguoiDung,
    required this.email,
  });

  @override
  State<StaffPortalMobileView> createState() => _StaffPortalMobileViewState();
}

class _StaffPortalMobileViewState extends State<StaffPortalMobileView> {
  static const Color _bg = Color(0xFFF6F7F9);
  static const Color _brandDeep = Color(0xFF062544);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E8A9E);
  static const Color _ink = Color(0xFF111827);
  static const Color _muted = Color(0xFF6B7280);
  static const Color _border = Color(0xFFE5E7EB);

  static const Color _okText = Color(0xFF0F766E);
  static const Color _okBg = Color(0xFFCCFBF1);
  static const Color _warnText = Color(0xFFB45309);
  static const Color _warnBg = Color(0xFFFEF3C7);
  static const Color _errText = Color(0xFFDC2626);
  static const Color _errBg = Color(0xFFFEE2E2);
  static const Color _infoText = Color(0xFF1D4ED8);
  static const Color _infoBg = Color(0xFFDBEAFE);

  final DichVuXacThuc _authService = DichVuXacThuc();

  Timer? _clockTimer;
  final ValueNotifier<DateTime> _nowNotifier = ValueNotifier<DateTime>(
    DateTime.now(),
  );

  int _tabIndex = 0;
  bool _loading = true;
  bool _submitting = false;
  bool _gpsLoading = false;

  // Hospital location config
  String _hospitalName = 'Bệnh viện MediCore - ĐH Thủ Dầu Một';
  String _hospitalAddress = '06 Trần Văn Ơn, P. Phú Hòa, TP. Thủ Dầu Một, Bình Dương';
  double _hospitalLat = 10.9805;
  double _hospitalLng = 106.6745;
  double _checkinRadiusM = 500.0;

  // Device GPS
  double? _currentLat;
  double? _currentLng;
  String? _gpsError;

  // Face enrollment
  bool _faceEnrolled = false;
  String? _enrolledAt;
  String? _enrolledPhotoUrl;
  double _matchThreshold = 0.65;
  List<double> _refDescriptor = [];

  // Attendance data
  Map<String, dynamic>? _todayShift;
  List<Map<String, dynamic>> _todayRecords = [];
  List<Map<String, dynamic>> _monthHistory = [];
  Map<String, dynamic> _monthSummary = {};
  int _selectedMonth = DateTime.now().month;
  int _selectedYear = DateTime.now().year;
  DateTime? _selectedCalendarDay;
  String _historyFilter = 'all';

  // Shifts & Notifications
  List<Map<String, dynamic>> _upcomingShifts = [];
  int _unreadNotif = 0;

  @override
  void initState() {
    super.initState();
    _clockTimer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (mounted) _nowNotifier.value = DateTime.now();
    });
    _loadAll();
    if (!kIsWeb) {
      _fetchDeviceGps();
      // Nạp sẵn mô hình AI MobileFaceNet ở nền để bấm Chấm công mở camera tức thì
      MobileFaceNetService.warmUp();
    }
  }

  @override
  void dispose() {
    _clockTimer?.cancel();
    _nowNotifier.dispose();
    super.dispose();
  }

  String get _roleDisplayName {
    switch (widget.vaiTro.toLowerCase()) {
      case 'admin':
        return 'Quản trị viên';
      case 'bacsi':
        return 'Bác sĩ';
      case 'yta':
        return 'Y tá / Điều dưỡng';
      case 'thungan':
        return 'Thu ngân';
      case 'duocsi':
        return 'Dược sĩ';
      case 'ktv_xn':
        return 'KTV Xét nghiệm';
      case 'ktv_cdha':
        return 'KTV CĐHA';
      case 'checkin':
      case 'nhanvien':
      case 'receptionist':
        return 'Lễ tân tiếp nhận';
      default:
        return 'Nhân viên Bệnh viện';
    }
  }

  String get _displayName {
    final raw = widget.tenNguoiDung.trim();
    if (raw.isEmpty) return _roleDisplayName;
    if (raw.contains('@')) {
      final local = raw.split('@').first;
      if (local.isNotEmpty) {
        return local[0].toUpperCase() + local.substring(1);
      }
    }
    return raw;
  }

  String get _vietnameseDate {
    const weekdays = [
      'Thứ Hai',
      'Thứ Ba',
      'Thứ Tư',
      'Thứ Năm',
      'Thứ Sáu',
      'Thứ Bảy',
      'Chủ Nhật',
    ];
    final now = _nowNotifier.value;
    final wd = weekdays[now.weekday - 1];
    return '$wd, ${DateFormat('dd/MM/yyyy').format(now)}';
  }

  Map<String, dynamic>? get _latestTodayRecord =>
      _todayRecords.isNotEmpty ? _todayRecords.first : null;

  bool get _hasCheckedInToday {
    final r = _latestTodayRecord;
    return r != null && (r['gio_checkin'] ?? '').toString().trim().isNotEmpty;
  }

  bool get _hasCheckedOutToday {
    final r = _latestTodayRecord;
    return r != null && (r['gio_checkout'] ?? '').toString().trim().isNotEmpty;
  }

  double? _distanceMeters() {
    if (_currentLat == null || _currentLng == null) return null;
    const r = 6371000.0;
    double toRad(double d) => d * math.pi / 180.0;
    final dLat = toRad(_hospitalLat - _currentLat!);
    final dLon = toRad(_hospitalLng - _currentLng!);
    final a = math.pow(math.sin(dLat / 2), 2) +
        math.cos(toRad(_currentLat!)) *
            math.cos(toRad(_hospitalLat)) *
            math.pow(math.sin(dLon / 2), 2);
    return 2 * r * math.asin(math.min(1.0, math.sqrt(a)));
  }

  Future<void> _fetchDeviceGps() async {
    if (kIsWeb) return;
    setState(() {
      _gpsLoading = true;
      _gpsError = null;
    });
    try {
      final enabled = await Geolocator.isLocationServiceEnabled();
      if (!enabled) {
        if (mounted) {
          setState(() {
            _gpsLoading = false;
            _gpsError = 'Vui lòng bật GPS / Dịch vụ định vị trên điện thoại.';
          });
        }
        return;
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        if (mounted) {
          setState(() {
            _gpsLoading = false;
            _gpsError = 'Chưa được cấp quyền Vị trí để chấm công.';
          });
        }
        return;
      }

      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(accuracy: LocationAccuracy.high),
      );
      if (pos.isMocked) {
        if (mounted) {
          setState(() {
            _gpsLoading = false;
            _gpsError = 'Phát hiện vị trí giả lập (Fake GPS). Không thể chấm công.';
          });
        }
        return;
      }
      if (!mounted) return;
      setState(() {
        _currentLat = pos.latitude;
        _currentLng = pos.longitude;
        _gpsLoading = false;
      });
    } catch (_) {
      if (mounted) {
        setState(() {
          _gpsLoading = false;
          _gpsError = 'Không lấy được tọa độ GPS.';
        });
      }
    }
  }

  Future<void> _loadAll() async {
    setState(() => _loading = true);
    try {
      final futures = <Future<Map<String, dynamic>>>[
        HospitalApiService.get(
          '/nhan-vien/cham-cong/hom-nay?thang=$_selectedMonth&nam=$_selectedYear',
          forceRefresh: true,
        ).catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/thong-bao', forceRefresh: true)
            .catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/nhan-vien/khuon-mat/trang-thai', forceRefresh: true)
            .catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/noi-tru/lich-truc?mine=1', forceRefresh: true)
            .catchError((_) => <String, dynamic>{}),
      ];

      final results = await Future.wait(futures);
      if (!mounted) return;

      final ccData = results[0]['data'] is Map
          ? Map<String, dynamic>.from(results[0]['data'] as Map)
          : <String, dynamic>{};

      if (ccData['hospital'] is Map) {
        final h = ccData['hospital'] as Map;
        _hospitalName = (h['name'] ?? _hospitalName).toString();
        _hospitalAddress = (h['address'] ?? _hospitalAddress).toString();
        _hospitalLat = double.tryParse('${h['latitude']}') ?? _hospitalLat;
        _hospitalLng = double.tryParse('${h['longitude']}') ?? _hospitalLng;
        _checkinRadiusM =
            double.tryParse('${h['checkin_radius_meters']}') ?? _checkinRadiusM;
      }

      final todayShift = ccData['today_shift'] is Map
          ? Map<String, dynamic>.from(ccData['today_shift'] as Map)
          : null;

      final rawToday = ccData['today'];
      final todayList = rawToday is List
          ? rawToday
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList()
          : <Map<String, dynamic>>[];

      final rawHist = ccData['history'];
      final histList = rawHist is List
          ? rawHist
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList()
          : <Map<String, dynamic>>[];

      final summary = ccData['summary'] is Map
          ? Map<String, dynamic>.from(ccData['summary'] as Map)
          : <String, dynamic>{};

      final notifRes = results[1];
      final notifs = notifRes['data'] is List ? (notifRes['data'] as List) : [];
      final unread = notifs
          .whereType<Map>()
          .where((n) => n['da_doc'] != true && n['da_doc'] != 1)
          .length;

      var enrolled = false;
      String? enrolledAt;
      String? enrolledPhotoUrl;
      var threshold = 0.65;
      var refDesc = <double>[];
      final faceData = results[2]['data'];
      if (faceData is Map) {
        enrolled = faceData['da_dang_ky'] == true;
        enrolledAt = faceData['dang_ky_luc']?.toString();
        enrolledPhotoUrl = faceData['anh_chuan_url']?.toString();
        threshold =
            double.tryParse('${faceData['nguong_khop'] ?? 0.65}') ?? 0.65;
        if (faceData['face_descriptor'] is List) {
          refDesc = (faceData['face_descriptor'] as List)
              .map((e) => double.tryParse('$e') ?? 0.0)
              .toList();
        }
      }

      final rawShifts = results[3]['data'];
      final todayStr = DateFormat('yyyy-MM-dd').format(DateTime.now());
      final shifts = <Map<String, dynamic>>[];
      if (rawShifts is List) {
        for (final item in rawShifts.whereType<Map>()) {
          final m = Map<String, dynamic>.from(item);
          final d = (m['ngay'] ?? '').toString();
          if (d.compareTo(todayStr) >= 0) {
            shifts.add(m);
          }
        }
        shifts.sort((a, b) =>
            (a['ngay'] ?? '').toString().compareTo((b['ngay'] ?? '').toString()));
      }

      setState(() {
        _todayShift = todayShift;
        _todayRecords = todayList;
        _monthHistory = histList;
        _monthSummary = summary;
        _unreadNotif = unread;
        _faceEnrolled = enrolled;
        _enrolledAt = enrolledAt;
        _enrolledPhotoUrl = enrolledPhotoUrl;
        _matchThreshold = threshold;
        _refDescriptor = refDesc;
        _upcomingShifts = shifts.take(6).toList();
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loadMonthOnly() async {
    setState(() => _loading = true);
    try {
      final res = await HospitalApiService.get(
        '/nhan-vien/cham-cong/hom-nay?thang=$_selectedMonth&nam=$_selectedYear',
      );
      if (!mounted) return;
      final ccData = res['data'] is Map
          ? Map<String, dynamic>.from(res['data'] as Map)
          : <String, dynamic>{};
      final rawHist = ccData['history'];
      final histList = rawHist is List
          ? rawHist
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList()
          : <Map<String, dynamic>>[];
      final summary = ccData['summary'] is Map
          ? Map<String, dynamic>.from(ccData['summary'] as Map)
          : <String, dynamic>{};
      setState(() {
        _monthHistory = histList;
        _monthSummary = summary;
        _selectedCalendarDay = null;
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _changeMonth(int delta) {
    final next = DateTime(_selectedYear, _selectedMonth + delta, 1);
    setState(() {
      _selectedMonth = next.month;
      _selectedYear = next.year;
    });
    _loadMonthOnly();
  }

  void _jumpToCurrentMonth() {
    final now = DateTime.now();
    if (_selectedMonth == now.month && _selectedYear == now.year) return;
    setState(() {
      _selectedMonth = now.month;
      _selectedYear = now.year;
    });
    _loadMonthOnly();
  }

  void _showSnack(String msg, {bool error = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Row(
          children: [
            Icon(
              error ? Icons.error_outline_rounded : Icons.check_circle_outline_rounded,
              color: Colors.white,
              size: 18,
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                msg,
                style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13),
              ),
            ),
          ],
        ),
        behavior: SnackBarBehavior.floating,
        margin: const EdgeInsets.fromLTRB(16, 0, 16, 14),
        backgroundColor: error ? const Color(0xFFB91C1C) : _okText,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      ),
    );
  }

  Future<void> _enrollReferenceFace() async {
    if (kIsWeb) {
      _showSnack(
        'Vui lòng mở ứng dụng trên điện thoại để bật camera đăng ký khuôn mặt chuẩn.',
        error: true,
      );
      return;
    }
    final scan = await Navigator.of(context).push<FaceScanResult>(
      MaterialPageRoute(
        builder: (_) => const FaceScanScreen(
          isEnrollment: true,
          title: 'Đăng ký khuôn mặt chuẩn',
        ),
      ),
    );
    if (scan == null || !mounted) return;

    setState(() => _submitting = true);
    try {
      final res = await HospitalApiService.post('/nhan-vien/khuon-mat/dang-ky', {
        'anh_khuon_mat_base64': scan.imageBase64,
        'face_descriptor': scan.descriptor,
      });
      if (!mounted) return;
      final ok = res['success'] == true;
      _showSnack(
        res['message']?.toString() ??
            (ok ? 'Đã lưu khuôn mặt chuẩn thành công' : 'Đăng ký thất bại'),
        error: !ok,
      );
      if (ok) {
        await _loadAll();
      }
    } catch (e) {
      _showSnack('Lỗi đăng ký khuôn mặt: $e', error: true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _handleMainAttendanceAction() async {
    if (_submitting) return;
    if (kIsWeb) {
      _showSnack(
        'Chấm công quét khuôn mặt chỉ hỗ trợ trên ứng dụng điện thoại MediCore.',
        error: true,
      );
      return;
    }
    if (!_faceEnrolled || _refDescriptor.isEmpty) {
      await _enrollReferenceFace();
      return;
    }
    if (!_hasCheckedInToday) {
      await _scanAndCheckIn();
    } else {
      await _scanAndCheckOut();
    }
  }

  Future<void> _scanAndCheckIn() async {
    if (_currentLat == null || _currentLng == null) {
      await _fetchDeviceGps();
      if (!mounted) return;
      if (_currentLat == null || _currentLng == null) {
        _showSnack(_gpsError ?? 'Chưa lấy được vị trí GPS.', error: true);
        return;
      }
    }

    final dist = _distanceMeters();
    if (dist != null && dist > _checkinRadiusM) {
      _showSnack(
        'Bạn đang cách cơ sở ${dist.round()}m (vượt bán kính ${_checkinRadiusM.round()}m). Vui lòng đến gần bệnh viện để vào ca.',
        error: true,
      );
      return;
    }

    final scan = await Navigator.of(context).push<FaceScanResult>(
      MaterialPageRoute(
        builder: (_) => FaceScanScreen(
          isEnrollment: false,
          referenceDescriptor: _refDescriptor,
          matchThreshold: _matchThreshold,
          title: 'Quét khuôn mặt Vào ca',
        ),
      ),
    );
    if (scan == null || !mounted) return;
    if (scan.rejected) {
      _showSnack(
        scan.rejectReason ?? 'Khuôn mặt không khớp với tài khoản. Đã hủy chấm công.',
        error: true,
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final res = await HospitalApiService.post('/nhan-vien/cham-cong/check-in', {
        'vi_do': _currentLat,
        'kinh_do': _currentLng,
        'anh_khuon_mat_base64': scan.imageBase64,
        'face_descriptor': scan.descriptor,
      });
      if (!mounted) return;
      final ok = res['success'] == true;
      _showSnack(
        res['message']?.toString() ??
            (ok ? 'Chấm công vào ca thành công' : 'Check-in thất bại'),
        error: !ok,
      );
      if (ok) {
        await _loadAll();
      }
    } catch (e) {
      _showSnack('Lỗi check-in: $e', error: true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<String?> _askOffsiteReason(double distanceM) async {
    final ctrl = TextEditingController();
    final result = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Container(
            padding: EdgeInsets.fromLTRB(
              20,
              14,
              20,
              MediaQuery.of(ctx).viewInsets.bottom + 20,
            ),
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    decoration: BoxDecoration(
                      color: const Color(0xFFCBD5E1),
                      borderRadius: BorderRadius.circular(4),
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                const Text(
                  'Ra ca ngoài phạm vi bệnh viện',
                  style: TextStyle(
                    fontSize: 16.5,
                    fontWeight: FontWeight.w800,
                    color: _ink,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  'Vị trí hiện tại cách cơ sở ${distanceM.round()}m (ngoài bán kính ${_checkinRadiusM.round()}m). Vui lòng nhập lý do trước khi quét khuôn mặt ra ca.',
                  style: const TextStyle(fontSize: 13, color: _muted, height: 1.4),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: ctrl,
                  maxLines: 3,
                  autofocus: true,
                  decoration: InputDecoration(
                    labelText: 'Lý do ra ca ngoài vị trí *',
                    hintText: 'VD: Đi công tác / Về sau ca trực cấp cứu...',
                    filled: true,
                    fillColor: const Color(0xFFF8FAFC),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () => Navigator.pop(ctx),
                        child: const Text('Hủy'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      flex: 2,
                      child: FilledButton.icon(
                        onPressed: () {
                          final txt = ctrl.text.trim();
                          if (txt.isEmpty) return;
                          Navigator.pop(ctx, txt);
                        },
                        style: FilledButton.styleFrom(backgroundColor: _brandBlue),
                        icon: const Icon(Icons.face_retouching_natural_rounded,
                            size: 18),
                        label: const Text('Tiếp tục quét mặt'),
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
    Future<void>.delayed(const Duration(milliseconds: 500), () {
      ctrl.dispose();
    });
    return result;
  }

  Future<void> _scanAndCheckOut() async {
    if (_currentLat == null || _currentLng == null) {
      await _fetchDeviceGps();
      if (!mounted) return;
      if (_currentLat == null || _currentLng == null) {
        _showSnack(_gpsError ?? 'Chưa lấy được vị trí GPS.', error: true);
        return;
      }
    }

    String offsiteReason = '';
    final dist = _distanceMeters();
    if (dist != null && dist > _checkinRadiusM) {
      final reason = await _askOffsiteReason(dist);
      if (reason == null || reason.trim().isEmpty || !mounted) return;
      offsiteReason = reason.trim();
    }

    final scan = await Navigator.of(context).push<FaceScanResult>(
      MaterialPageRoute(
        builder: (_) => FaceScanScreen(
          isEnrollment: false,
          referenceDescriptor: _refDescriptor,
          matchThreshold: _matchThreshold,
          title: 'Quét khuôn mặt Ra ca',
        ),
      ),
    );
    if (scan == null || !mounted) return;
    if (scan.rejected) {
      _showSnack(
        scan.rejectReason ?? 'Khuôn mặt không khớp với tài khoản. Đã hủy chấm công.',
        error: true,
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final res = await HospitalApiService.post('/nhan-vien/cham-cong/check-out', {
        'vi_do': _currentLat,
        'kinh_do': _currentLng,
        'ly_do_ra_ngoai': offsiteReason,
        'anh_checkout_base64': scan.imageBase64,
        'face_descriptor': scan.descriptor,
      });
      if (!mounted) return;
      final ok = res['success'] == true;
      _showSnack(
        res['message']?.toString() ??
            (ok ? 'Chấm công ra ca thành công' : 'Check-out thất bại'),
        error: !ok,
      );
      if (ok) {
        await _loadAll();
      }
    } catch (e) {
      _showSnack('Lỗi check-out: $e', error: true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _confirmShift(int shiftId) async {
    try {
      final res = await HospitalApiService.post(
          '/noi-tru/lich-truc/$shiftId/xac-nhan', {});
      if (!mounted) return;
      final ok = res['success'] == true;
      _showSnack(
        res['message']?.toString() ??
            (ok ? 'Đã xác nhận nhận ca' : 'Không thể xác nhận ca'),
        error: !ok,
      );
      if (ok) await _loadAll();
    } catch (e) {
      _showSnack('Lỗi xác nhận ca: $e', error: true);
    }
  }

  Future<void> _logout() async {
    final confirm = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: const Text('Đăng xuất', style: TextStyle(fontWeight: FontWeight.w800)),
        content: const Text('Bạn có chắc muốn đăng xuất khỏi tài khoản nhân sự?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Hủy'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: FilledButton.styleFrom(backgroundColor: _errText),
            child: const Text('Đăng xuất'),
          ),
        ],
      ),
    );
    if (confirm != true) return;
    await _authService.dangXuat();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const ManHinhDangNhap()),
      (_) => false,
    );
  }

  // ═══════════════════════════════════════════════════════════════
  // HELPERS FORMAT
  // ═══════════════════════════════════════════════════════════════

  String _fmtTime(dynamic raw) {
    final s = (raw ?? '').toString().trim();
    if (s.isEmpty) return '--:--';
    final dt = DateTime.tryParse(s);
    if (dt != null) return DateFormat('HH:mm').format(dt.toLocal());
    if (s.length >= 16 && s.contains(' ')) return s.substring(11, 16);
    if (s.length >= 5) return s.substring(0, 5);
    return s;
  }

  String _fmtDate(dynamic raw) {
    final s = (raw ?? '').toString().trim();
    if (s.isEmpty) return '--';
    final dt = DateTime.tryParse(s);
    if (dt != null) return DateFormat('dd/MM/yyyy').format(dt);
    return s;
  }

  String _calcDuration(dynamic inRaw, dynamic outRaw) {
    final dtIn = DateTime.tryParse((inRaw ?? '').toString().trim());
    final dtOut = DateTime.tryParse((outRaw ?? '').toString().trim());
    if (dtIn == null || dtOut == null) return '--';
    final diff = dtOut.difference(dtIn);
    if (diff.isNegative) return '--';
    final h = diff.inHours;
    final m = diff.inMinutes.remainder(60);
    return '${h}g ${m.toString().padLeft(2, '0')}p';
  }

  String _shiftTypeLabel(String raw) {
    switch (raw) {
      case 'truc':
        return 'Ca trực';
      case 'kham':
        return 'Ca khám';
      case 'hanh_chinh':
        return 'Ca hành chính';
      default:
        return raw.isEmpty ? 'Ca làm việc' : raw;
    }
  }

  String _statusLabel(String raw) {
    switch (raw) {
      case 'dung_gio':
        return 'Đúng giờ';
      case 'hoan_thanh':
        return 'Hoàn thành';
      case 'di_muon':
      case 'di_tre':
        return 'Đi muộn';
      case 've_som':
        return 'Về sớm';
      default:
        return raw.isEmpty ? 'Đã ghi nhận' : raw;
    }
  }

  (Color fg, Color bg) _statusColors(String raw) {
    switch (raw) {
      case 'dung_gio':
      case 'hoan_thanh':
        return (_okText, _okBg);
      case 'di_muon':
      case 'di_tre':
      case 've_som':
        return (_warnText, _warnBg);
      default:
        return (_infoText, _infoBg);
    }
  }

  String _approvalLabel(String raw) {
    switch (raw) {
      case 'da_duyet':
        return 'Đã duyệt';
      case 'tu_choi':
        return 'Từ chối';
      default:
        return 'Chờ duyệt';
    }
  }

  (Color fg, Color bg) _approvalColors(String raw) {
    switch (raw) {
      case 'da_duyet':
        return (_okText, _okBg);
      case 'tu_choi':
        return (_errText, _errBg);
      default:
        return (_warnText, _warnBg);
    }
  }

  List<Map<String, dynamic>> get _filteredHistory {
    var list = _monthHistory;
    if (_selectedCalendarDay != null) {
      final key = DateFormat('yyyy-MM-dd').format(_selectedCalendarDay!);
      list = list
          .where((h) => (h['ngay'] ?? '').toString().startsWith(key))
          .toList();
    }
    switch (_historyFilter) {
      case 'dung_gio':
        return list
            .where((h) =>
                h['trang_thai'] == 'dung_gio' || h['trang_thai'] == 'hoan_thanh')
            .toList();
      case 'di_muon':
        return list
            .where((h) =>
                h['trang_thai'] == 'di_muon' ||
                h['trang_thai'] == 'di_tre' ||
                h['trang_thai'] == 've_som')
            .toList();
      case 'da_duyet':
        return list.where((h) => h['trang_thai_duyet'] == 'da_duyet').toList();
      case 'cho_duyet':
        return list
            .where((h) => (h['trang_thai_duyet'] ?? 'cho_duyet') == 'cho_duyet')
            .toList();
      default:
        return list;
    }
  }

  // ═══════════════════════════════════════════════════════════════
  // MAIN BUILD
  // ═══════════════════════════════════════════════════════════════

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _bg,
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: IndexedStack(
            index: _tabIndex,
            children: [
              _buildCheckInTab(),
              _buildTimesheetTab(),
              _buildProfileTab(),
            ],
          ),
        ),
      ),
      bottomNavigationBar: Container(
        decoration: const BoxDecoration(
          color: Colors.white,
          border: Border(top: BorderSide(color: _border)),
        ),
        child: Center(
          heightFactor: 1.0,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440),
            child: BottomNavigationBar(
              currentIndex: _tabIndex,
              backgroundColor: Colors.white,
              elevation: 0,
              type: BottomNavigationBarType.fixed,
              selectedItemColor: _brandBlue,
              unselectedItemColor: const Color(0xFF8C96A5),
              selectedFontSize: 11.5,
              unselectedFontSize: 11.5,
              selectedLabelStyle: const TextStyle(fontWeight: FontWeight.w700),
              unselectedLabelStyle: const TextStyle(fontWeight: FontWeight.w500),
              onTap: (i) {
                setState(() => _tabIndex = i);
                if (i == 1) _loadMonthOnly();
              },
              items: const [
                BottomNavigationBarItem(
                  icon: Padding(
                    padding: EdgeInsets.only(bottom: 2),
                    child: Icon(Icons.access_time_outlined, size: 22),
                  ),
                  activeIcon: Padding(
                    padding: EdgeInsets.only(bottom: 2),
                    child: Icon(Icons.access_time_filled_rounded, size: 22),
                  ),
                  label: 'Chấm công',
                ),
                BottomNavigationBarItem(
                  icon: Padding(
                    padding: EdgeInsets.only(bottom: 2),
                    child: Icon(Icons.calendar_today_outlined, size: 20),
                  ),
                  activeIcon: Padding(
                    padding: EdgeInsets.only(bottom: 2),
                    child: Icon(Icons.calendar_today_rounded, size: 20),
                  ),
                  label: 'Bảng công',
                ),
                BottomNavigationBarItem(
                  icon: Padding(
                    padding: EdgeInsets.only(bottom: 2),
                    child: Icon(Icons.person_outline_rounded, size: 22),
                  ),
                  activeIcon: Padding(
                    padding: EdgeInsets.only(bottom: 2),
                    child: Icon(Icons.person_rounded, size: 22),
                  ),
                  label: 'Cá nhân',
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  // ═══════════════════════════════════════════════════════════════
  // HEADER DÙNG CHUNG VỚI HIỆU ỨNG CHIỀU SÂU
  // ═══════════════════════════════════════════════════════════════

  Widget _buildHeader({
    required String title,
    required String subtitle,
    Widget? leading,
    Widget? bottomWidget,
    double bottomPadding = 20,
  }) {
    return Container(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [_brandDeep, _brandBlue, _brandTeal],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
      ),
      child: Stack(
        children: [
          Positioned(
            top: -36,
            right: -24,
            child: Container(
              width: 130,
              height: 130,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white.withValues(alpha: 0.06),
              ),
            ),
          ),
          Positioned(
            bottom: -40,
            left: -20,
            child: Container(
              width: 110,
              height: 110,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white.withValues(alpha: 0.05),
              ),
            ),
          ),
          SafeArea(
            bottom: false,
            child: Padding(
              padding: EdgeInsets.fromLTRB(18, 12, 12, bottomPadding),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      if (leading != null) ...[
                        leading,
                        const SizedBox(width: 11),
                      ],
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              title,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 18,
                                fontWeight: FontWeight.w800,
                                letterSpacing: -0.2,
                              ),
                            ),
                            const SizedBox(height: 3),
                            Text(
                              subtitle,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                color: Colors.white70,
                                fontSize: 12.5,
                                fontWeight: FontWeight.w500,
                              ),
                            ),
                          ],
                        ),
                      ),
                      _headerActionButton(
                        tooltip: 'Thông báo',
                        icon: Icons.notifications_none_rounded,
                        badge: _unreadNotif,
                        onPressed: () async {
                          await Navigator.push(
                            context,
                            MaterialPageRoute(
                                builder: (_) => const ThongBaoView(isStaff: true)),
                          );
                          _loadAll();
                        },
                      ),
                      const SizedBox(width: 4),
                      _headerActionButton(
                        tooltip: 'Làm mới',
                        icon: Icons.refresh_rounded,
                        onPressed: () {
                          _loadAll();
                          if (!kIsWeb) _fetchDeviceGps();
                        },
                      ),
                    ],
                  ),
                  if (bottomWidget != null) ...[
                    const SizedBox(height: 14),
                    bottomWidget,
                  ],
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _headerActionButton({
    required String tooltip,
    required IconData icon,
    required VoidCallback onPressed,
    int badge = 0,
  }) {
    return Stack(
      clipBehavior: Clip.none,
      children: [
        Container(
          width: 38,
          height: 38,
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.14),
            borderRadius: BorderRadius.circular(12),
          ),
          child: IconButton(
            tooltip: tooltip,
            padding: EdgeInsets.zero,
            onPressed: onPressed,
            icon: Icon(icon, color: Colors.white, size: 20),
          ),
        ),
        if (badge > 0)
          Positioned(
            right: -3,
            top: -3,
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1.5),
              decoration: BoxDecoration(
                color: const Color(0xFFEF4444),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: _brandDeep, width: 1.5),
              ),
              child: Text(
                badge > 99 ? '99+' : '$badge',
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 9.5,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
          ),
      ],
    );
  }

  // ═══════════════════════════════════════════════════════════════
  // TAB 1: CHẤM CÔNG (FLAGSHIP HARAWORK — TINH TẾ, CÂN ĐỐI, SANG TRỌNG)
  // ═══════════════════════════════════════════════════════════════

  Widget _buildCheckInTab() {
    final distVal = _distanceMeters();
    final dist = distVal?.round();
    final inRange = dist != null && dist <= _checkinRadiusM;
    final rec = _latestTodayRecord;

    final shiftName = (_todayShift?['ten_ca'] ?? 'Ca hành chính').toString();
    final shiftStart = (_todayShift?['gio_bat_dau'] ?? '08:00').toString();
    final shiftEnd = (_todayShift?['gio_ket_thuc'] ?? '17:00').toString();
    final shiftDept = (_todayShift?['khoa'] ?? '').toString();

    final initials =
        _displayName.isNotEmpty ? _displayName[0].toUpperCase() : 'N';

    final Color btnColor;
    final Color ringColor;
    final String btnLabel;
    final String btnSub;
    final IconData btnIcon;

    if (kIsWeb) {
      btnColor = _brandBlue;
      ringColor = const Color(0xFFE3EFF8);
      btnLabel = 'CHẤM CÔNG';
      btnSub = 'Trên App điện thoại';
      btnIcon = Icons.fingerprint_rounded;
    } else if (!_faceEnrolled) {
      btnColor = _brandBlue;
      ringColor = const Color(0xFFE3EFF8);
      btnLabel = 'ĐĂNG KÝ MẶT';
      btnSub = 'Thiết lập lần đầu';
      btnIcon = Icons.face_retouching_natural_rounded;
    } else if (!_hasCheckedInToday) {
      btnColor = _brandBlue;
      ringColor = const Color(0xFFE3EFF8);
      btnLabel = 'VÀO CA';
      btnSub = 'Chạm để Check-in';
      btnIcon = Icons.fingerprint_rounded;
    } else if (!_hasCheckedOutToday) {
      btnColor = const Color(0xFFD97706);
      ringColor = const Color(0xFFFEF0D6);
      btnLabel = 'RA CA';
      btnSub = 'Chạm để Check-out';
      btnIcon = Icons.logout_rounded;
    } else {
      btnColor = _okText;
      ringColor = const Color(0xFFD5F5EE);
      btnLabel = 'HOÀN THÀNH';
      btnSub = 'Cập nhật Check-out';
      btnIcon = Icons.check_rounded;
    }

    final totalCount =
        int.tryParse('${_monthSummary['total'] ?? _monthHistory.length}') ??
            _monthHistory.length;
    final onTimeCount = int.tryParse('${_monthSummary['dung_gio'] ?? 0}') ?? 0;
    final lateCount = int.tryParse('${_monthSummary['di_tre'] ?? 0}') ?? 0;
    final approvedCount =
        int.tryParse('${_monthSummary['da_duyet'] ?? 0}') ?? 0;

    final gpsShort = kIsWeb
        ? 'ĐH Thủ Dầu Một · 500m'
        : (_gpsLoading
            ? 'Đang lấy vị trí GPS...'
            : (_gpsError != null
                ? 'Chưa bật GPS'
                : (dist == null
                    ? 'Chưa có tọa độ'
                    : (inRange ? 'Cách ${dist}m · Hợp lệ' : 'Cách ${dist}m · Ngoài vùng'))));
    final gpsDotColor = kIsWeb
        ? _brandBlue
        : (_gpsError != null
            ? _errText
            : (inRange ? _okText : _warnText));

    final faceShort = kIsWeb
        ? 'Cần mở trên điện thoại'
        : (_faceEnrolled
            ? 'Khuôn mặt đã xác thực'
            : 'Chưa đăng ký khuôn mặt');
    final faceDotColor = kIsWeb
        ? _muted
        : (_faceEnrolled ? _okText : _brandBlue);

    final nextShift =
        _upcomingShifts.isNotEmpty ? _upcomingShifts.first : null;

    return RefreshIndicator(
      onRefresh: () async {
        await _loadAll();
        if (!kIsWeb) await _fetchDeviceGps();
      },
      child: ListView(
        padding: const EdgeInsets.only(bottom: 24),
        children: [
          Stack(
            children: [
              // 1. Nền header thương hiệu MediCore (dùng Stack thay cho Transform.translate để không lệch hit-test)
              Positioned(
                top: 0,
                left: 0,
                right: 0,
                child: Container(
                  height: 122,
                  decoration: const BoxDecoration(
                    gradient: LinearGradient(
                      colors: [Color(0xFF083A63), Color(0xFF0C5A8E)],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    borderRadius:
                        BorderRadius.vertical(bottom: Radius.circular(24)),
                  ),
                ),
              ),
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SafeArea(
                    bottom: false,
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(16, 12, 10, 14),
                      child: Row(
                  children: [
                    Container(
                      width: 40,
                      height: 40,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        shape: BoxShape.circle,
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.10),
                            blurRadius: 6,
                            offset: const Offset(0, 2),
                          ),
                        ],
                      ),
                      child: Center(
                        child: Text(
                          initials,
                          style: const TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w800,
                            color: _brandBlue,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 11),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _displayName,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w700,
                              color: Colors.white,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '$_roleDisplayName · Bệnh viện MediCore',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 12,
                              color: Color(0xFFD0E4F5),
                              fontWeight: FontWeight.w500,
                            ),
                          ),
                        ],
                      ),
                    ),
                    Stack(
                      clipBehavior: Clip.none,
                      children: [
                        IconButton(
                          tooltip: 'Thông báo',
                          onPressed: () async {
                            await Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (_) => const ThongBaoView(isStaff: true),
                              ),
                            );
                            _loadAll();
                          },
                          icon: const Icon(
                            Icons.notifications_none_rounded,
                            color: Colors.white,
                            size: 23,
                          ),
                        ),
                        if (_unreadNotif > 0)
                          Positioned(
                            right: 6,
                            top: 6,
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 5,
                                vertical: 1,
                              ),
                              decoration: BoxDecoration(
                                color: const Color(0xFFEF4444),
                                borderRadius: BorderRadius.circular(10),
                              ),
                              child: Text(
                                _unreadNotif > 99 ? '99+' : '$_unreadNotif',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 9.5,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                          ),
                      ],
                    ),
                        IconButton(
                          tooltip: 'Làm mới',
                          onPressed: () {
                            _loadAll();
                            if (!kIsWeb) _fetchDeviceGps();
                          },
                          icon: const Icon(
                            Icons.refresh_rounded,
                            color: Colors.white,
                            size: 21,
                          ),
                        ),
                      ],
                    ),
                  ),
                  ),

                  // 2. Thẻ Chấm công trung tâm & các thẻ bên dưới (hit-test chuẩn 100%)
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.fromLTRB(18, 16, 18, 16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(color: const Color(0xFFE8EDF3)),
                      boxShadow: [
                        BoxShadow(
                          color: const Color(0xFF0A3254).withValues(alpha: 0.06),
                          blurRadius: 18,
                          offset: const Offset(0, 6),
                        ),
                      ],
                    ),
                    child: Column(
                      children: [
                        // Hàng trên: Ca làm việc & trạng thái hôm nay
                        Row(
                          children: [
                            Expanded(
                              child: Row(
                                children: [
                                  Container(
                                    width: 7,
                                    height: 7,
                                    decoration: BoxDecoration(
                                      color: _hasCheckedInToday
                                          ? _okText
                                          : _brandBlue,
                                      shape: BoxShape.circle,
                                    ),
                                  ),
                                  const SizedBox(width: 7),
                                  Flexible(
                                    child: Text(
                                      '$shiftName ($shiftStart - $shiftEnd)${shiftDept.isNotEmpty ? ' · $shiftDept' : ''}',
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                      style: const TextStyle(
                                        fontSize: 12.5,
                                        fontWeight: FontWeight.w700,
                                        color: _ink,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 8),
                            Text(
                              _hasCheckedOutToday
                                  ? 'Đã hoàn thành'
                                  : (_hasCheckedInToday
                                      ? 'Đang trong ca'
                                      : 'Chưa vào ca'),
                              style: TextStyle(
                                fontSize: 11.5,
                                fontWeight: FontWeight.w600,
                                color: _hasCheckedOutToday
                                    ? _okText
                                    : (_hasCheckedInToday
                                        ? _brandBlue
                                        : _muted),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 16),

                        // Đồng hồ số gọn đẹp & ngày tiếng Việt (chỉ rebuild đồng hồ mỗi giây, không rebuild cả trang)
                        ValueListenableBuilder<DateTime>(
                          valueListenable: _nowNotifier,
                          builder: (_, now, _) => Column(
                            children: [
                              Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                crossAxisAlignment: CrossAxisAlignment.baseline,
                                textBaseline: TextBaseline.alphabetic,
                                children: [
                                  Text(
                                    DateFormat('HH:mm').format(now),
                                    style: const TextStyle(
                                      fontSize: 40,
                                      fontWeight: FontWeight.w800,
                                      color: _ink,
                                      letterSpacing: -0.8,
                                      height: 1.0,
                                      fontFeatures: [
                                        FontFeature.tabularFigures(),
                                      ],
                                    ),
                                  ),
                                  const SizedBox(width: 4),
                                  Text(
                                    ':${DateFormat('ss').format(now)}',
                                    style: const TextStyle(
                                      fontSize: 16,
                                      fontWeight: FontWeight.w600,
                                      color: Color(0xFF9CA3AF),
                                      fontFeatures: [
                                        FontFeature.tabularFigures(),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 4),
                              Text(
                                _vietnameseDate,
                                style: const TextStyle(
                                  fontSize: 12.5,
                                  color: _muted,
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 20),

                        // Nút Chấm công tròn chuẩn HaraWork (màu phẳng sang trọng + 1 vòng đệm mềm, không neon)
                        Material(
                          color: Colors.transparent,
                          shape: const CircleBorder(),
                          child: InkWell(
                            customBorder: const CircleBorder(),
                            onTap:
                                _submitting ? null : _handleMainAttendanceAction,
                            child: Container(
                              width: 148,
                              height: 148,
                              padding: const EdgeInsets.all(9),
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: ringColor,
                              ),
                              child: Container(
                                decoration: BoxDecoration(
                                  shape: BoxShape.circle,
                                  color: btnColor,
                                  boxShadow: [
                                    BoxShadow(
                                      color: btnColor.withValues(alpha: 0.24),
                                      blurRadius: 14,
                                      offset: const Offset(0, 6),
                                    ),
                                  ],
                                ),
                                child: Center(
                                  child: _submitting
                                      ? const CircularProgressIndicator(
                                          color: Colors.white,
                                          strokeWidth: 2.8,
                                        )
                                      : Column(
                                          mainAxisSize: MainAxisSize.min,
                                          children: [
                                            Icon(
                                              btnIcon,
                                              color: Colors.white,
                                              size: 32,
                                            ),
                                            const SizedBox(height: 6),
                                            Text(
                                              btnLabel,
                                              style: const TextStyle(
                                                color: Colors.white,
                                                fontSize: 14,
                                                fontWeight: FontWeight.w800,
                                                letterSpacing: 0.5,
                                              ),
                                            ),
                                            const SizedBox(height: 2),
                                            Padding(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                horizontal: 12,
                                              ),
                                              child: Text(
                                                btnSub,
                                                textAlign: TextAlign.center,
                                                maxLines: 1,
                                                overflow: TextOverflow.ellipsis,
                                                style: TextStyle(
                                                  color: Colors.white
                                                      .withValues(alpha: 0.82),
                                                  fontSize: 10.5,
                                                  fontWeight: FontWeight.w500,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                ),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(height: 18),

                        // Thanh thông tin GPS & Khuôn mặt gọn trong 1 dải sáng tinh tế
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 12,
                            vertical: 10,
                          ),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: const Color(0xFFEDF1F5)),
                          ),
                          child: IntrinsicHeight(
                            child: Row(
                              children: [
                                Expanded(
                                  child: InkWell(
                                    onTap: kIsWeb ? null : _fetchDeviceGps,
                                    child: Row(
                                      children: [
                                        Icon(
                                          Icons.location_on_outlined,
                                          size: 15,
                                          color: gpsDotColor,
                                        ),
                                        const SizedBox(width: 5),
                                        Expanded(
                                          child: Text(
                                            gpsShort,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(
                                              fontSize: 11.5,
                                              fontWeight: FontWeight.w600,
                                              color: _ink,
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                                Container(
                                  width: 1,
                                  margin:
                                      const EdgeInsets.symmetric(horizontal: 8),
                                  color: _border,
                                ),
                                Expanded(
                                  child: InkWell(
                                    onTap: (!_faceEnrolled && !kIsWeb)
                                        ? _enrollReferenceFace
                                        : null,
                                    child: Row(
                                      children: [
                                        Icon(
                                          kIsWeb
                                              ? Icons.phone_android_rounded
                                              : Icons.face_outlined,
                                          size: 15,
                                          color: faceDotColor,
                                        ),
                                        const SizedBox(width: 5),
                                        Expanded(
                                          child: Text(
                                            faceShort,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis,
                                            style: const TextStyle(
                                              fontSize: 11.5,
                                              fontWeight: FontWeight.w600,
                                              color: _ink,
                                            ),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 18),

                  // 3. Nhật ký chấm công hôm nay (2 cột + cầu nối thời lượng)
                  Row(
                    children: [
                      const Expanded(
                        child: Text(
                          'Chấm công hôm nay',
                          style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w700,
                            color: _ink,
                          ),
                        ),
                      ),
                      if (rec != null)
                        _pill(
                          _statusLabel((rec['trang_thai'] ?? '').toString()),
                          _statusColors((rec['trang_thai'] ?? '').toString()),
                        )
                      else
                        const Text(
                          'Chưa ghi nhận',
                          style: TextStyle(
                            fontSize: 12,
                            color: _muted,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: _border),
                    ),
                    child: Column(
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Row(
                                    children: [
                                      _TinyDot(color: _brandBlue),
                                      SizedBox(width: 6),
                                      Text(
                                        'Giờ vào',
                                        style: TextStyle(
                                          fontSize: 12,
                                          color: _muted,
                                          fontWeight: FontWeight.w500,
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    _fmtTime(rec?['gio_checkin']),
                                    style: TextStyle(
                                      fontSize: 22,
                                      fontWeight: FontWeight.w800,
                                      color: _hasCheckedInToday
                                          ? _ink
                                          : const Color(0xFFCBD5E1),
                                      fontFeatures: const [
                                        FontFeature.tabularFigures()
                                      ],
                                    ),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    rec?['diem_tuong_dong_checkin'] != null
                                        ? 'Khớp ${((double.tryParse('${rec!['diem_tuong_dong_checkin']}') ?? 0) * 100).toStringAsFixed(0)}%'
                                        : (_hasCheckedInToday
                                            ? 'Đã ghi nhận'
                                            : 'Chưa vào ca'),
                                    style: TextStyle(
                                      fontSize: 11.5,
                                      color: _hasCheckedInToday
                                          ? _okText
                                          : _muted,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 10,
                                vertical: 5,
                              ),
                              decoration: BoxDecoration(
                                color: const Color(0xFFF3F6FA),
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: Text(
                                _hasCheckedOutToday
                                    ? _calcDuration(
                                        rec?['gio_checkin'],
                                        rec?['gio_checkout'],
                                      )
                                    : (_hasCheckedInToday ? 'Đang làm' : '--'),
                                style: const TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: _muted,
                                ),
                              ),
                            ),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.end,
                                children: [
                                  const Row(
                                    mainAxisAlignment: MainAxisAlignment.end,
                                    children: [
                                      Text(
                                        'Giờ ra',
                                        style: TextStyle(
                                          fontSize: 12,
                                          color: _muted,
                                          fontWeight: FontWeight.w500,
                                        ),
                                      ),
                                      SizedBox(width: 6),
                                      _TinyDot(color: Color(0xFFD97706)),
                                    ],
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    _fmtTime(rec?['gio_checkout']),
                                    style: TextStyle(
                                      fontSize: 22,
                                      fontWeight: FontWeight.w800,
                                      color: _hasCheckedOutToday
                                          ? _ink
                                          : const Color(0xFFCBD5E1),
                                      fontFeatures: const [
                                        FontFeature.tabularFigures()
                                      ],
                                    ),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    _hasCheckedOutToday
                                        ? 'Đã ra ca'
                                        : 'Chưa ra ca',
                                    style: const TextStyle(
                                      fontSize: 11.5,
                                      color: _muted,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                        if (rec != null) ...[
                          const Padding(
                            padding: EdgeInsets.symmetric(vertical: 11),
                            child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                          ),
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  rec['khoang_cach_m'] != null
                                      ? 'Vị trí vào ca: cách cơ sở ${rec['khoang_cach_m']}m'
                                      : _hospitalName,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontSize: 12,
                                    color: _muted,
                                  ),
                                ),
                              ),
                              const SizedBox(width: 8),
                              Text(
                                _approvalLabel(
                                  (rec['trang_thai_duyet'] ?? 'cho_duyet')
                                      .toString(),
                                ),
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                  color: _approvalColors(
                                    (rec['trang_thai_duyet'] ?? 'cho_duyet')
                                        .toString(),
                                  ).$1,
                                ),
                              ),
                            ],
                          ),
                        ],
                        const Padding(
                          padding: EdgeInsets.symmetric(vertical: 12),
                          child: Divider(height: 1, color: Color(0xFFF1F5F9)),
                        ),
                        _buildThreePhotosStrip(
                          refUrl: _resolveMediaUrl(_enrolledPhotoUrl),
                          inUrl: _resolveMediaUrl(rec?['anh_checkin']),
                          outUrl: _resolveMediaUrl(rec?['anh_checkout']),
                        ),
                      ],
                    ),
                  ),

                  const SizedBox(height: 18),

                  // 4. Tổng hợp tháng (1 thẻ phẳng tinh tế có chấm màu định danh)
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          'Tháng $_selectedMonth/$_selectedYear',
                          style: const TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w700,
                            color: _ink,
                          ),
                        ),
                      ),
                      GestureDetector(
                        onTap: () {
                          setState(() => _tabIndex = 1);
                          _loadMonthOnly();
                        },
                        child: const Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(
                              'Xem bảng công',
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w600,
                                color: _brandBlue,
                              ),
                            ),
                            Icon(
                              Icons.chevron_right_rounded,
                              size: 17,
                              color: _brandBlue,
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(vertical: 14),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(16),
                      border: Border.all(color: _border),
                    ),
                    child: IntrinsicHeight(
                      child: Row(
                        children: [
                          Expanded(
                            child: _cleanStatCell(
                              '$totalCount',
                              'Ngày công',
                              _ink,
                            ),
                          ),
                          Container(width: 1, color: const Color(0xFFF1F5F9)),
                          Expanded(
                            child: _cleanStatCell(
                              '$onTimeCount',
                              'Đúng giờ',
                              _okText,
                            ),
                          ),
                          Container(width: 1, color: const Color(0xFFF1F5F9)),
                          Expanded(
                            child: _cleanStatCell(
                              '$lateCount',
                              'Đi muộn',
                              _warnText,
                            ),
                          ),
                          Container(width: 1, color: const Color(0xFFF1F5F9)),
                          Expanded(
                            child: _cleanStatCell(
                              '$approvedCount',
                              'Đã duyệt',
                              _brandBlue,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),

                  const SizedBox(height: 14),

                  // 5. Dải lịch trực sắp tới gọn gàng (giúp bố cục cân đối, đầy đặn)
                  Material(
                    color: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16),
                      side: const BorderSide(color: _border),
                    ),
                    clipBehavior: Clip.antiAlias,
                    child: InkWell(
                      onTap: () => setState(() => _tabIndex = 2),
                      child: Padding(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 14,
                          vertical: 13,
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: 36,
                              height: 36,
                              decoration: BoxDecoration(
                                color: const Color(0xFFEEF4FA),
                                borderRadius: BorderRadius.circular(10),
                              ),
                              child: const Icon(
                                Icons.event_available_rounded,
                                size: 18,
                                color: _brandBlue,
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'Lịch trực sắp tới',
                                    style: TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w700,
                                      color: _ink,
                                    ),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    nextShift != null
                                        ? '${_fmtDate(nextShift['ngay'])} · ${nextShift['TenCa'] ?? 'Ca trực'}${nextShift['TenKhoa'] != null ? ' · ${nextShift['TenKhoa']}' : ''}'
                                        : 'Áp dụng lịch hành chính 08:00 - 17:00',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      fontSize: 12,
                                      color: _muted,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const Icon(
                              Icons.chevron_right_rounded,
                              size: 20,
                              color: _muted,
                            ),
                          ],
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
                ],
              ),
            ],
          ),
        ],
      ),
    );
  }

  String? _resolveMediaUrl(dynamic raw) {
    final s = (raw ?? '').toString().trim();
    if (s.isEmpty) return null;
    if (s.startsWith('http://') || s.startsWith('https://')) return s;
    final clean = s.startsWith('/') ? s : '/$s';
    return '${ApiConfig.baseUrl}$clean';
  }

  void _openPhotoViewer(String title, String url) {
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: Colors.black,
        insetPadding: const EdgeInsets.all(16),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 8, 8),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      title,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 14.5,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                  IconButton(
                    onPressed: () => Navigator.pop(ctx),
                    icon: const Icon(Icons.close_rounded, color: Colors.white),
                  ),
                ],
              ),
            ),
            ConstrainedBox(
              constraints: BoxConstraints(
                maxHeight: MediaQuery.of(ctx).size.height * 0.65,
              ),
              child: ClipRRect(
                borderRadius:
                    const BorderRadius.vertical(bottom: Radius.circular(18)),
                child: InteractiveViewer(
                  minScale: 0.8,
                  maxScale: 4.0,
                  child: Image.network(
                    url,
                    fit: BoxFit.contain,
                    cacheWidth: 1440,
                    gaplessPlayback: true,
                    headers: const {'ngrok-skip-browser-warning': 'true'},
                    loadingBuilder: (_, child, progress) {
                      if (progress == null) return child;
                      return const Center(
                        child: CircularProgressIndicator(
                          strokeWidth: 2.4,
                          color: Colors.white70,
                        ),
                      );
                    },
                    errorBuilder: (_, _, _) => const Padding(
                      padding: EdgeInsets.all(32),
                      child: Text(
                        'Không tải được ảnh.',
                        style: TextStyle(color: Colors.white70),
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildThreePhotosStrip({
    required String? refUrl,
    required String? inUrl,
    required String? outUrl,
  }) {
    return Row(
      children: [
        Expanded(
          child: _photoSlot(
            label: 'Mặt lần đầu',
            fullTitle: 'Ảnh khuôn mặt chuẩn (lần đầu)',
            url: refUrl,
            emptyIcon: Icons.face_outlined,
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: _photoSlot(
            label: 'Ảnh vào ca',
            fullTitle: 'Ảnh quét mặt vào ca',
            url: inUrl,
            emptyIcon: Icons.login_rounded,
          ),
        ),
        const SizedBox(width: 8),
        Expanded(
          child: _photoSlot(
            label: 'Ảnh ra ca',
            fullTitle: 'Ảnh quét mặt ra ca',
            url: outUrl,
            emptyIcon: Icons.logout_rounded,
          ),
        ),
      ],
    );
  }

  Widget _photoSlot({
    required String label,
    required String fullTitle,
    required String? url,
    required IconData emptyIcon,
  }) {
    final hasPhoto = url != null && url.isNotEmpty;
    return GestureDetector(
      onTap: hasPhoto ? () => _openPhotoViewer(fullTitle, url) : null,
      child: Column(
        children: [
          Container(
            height: 76,
            width: double.infinity,
            decoration: BoxDecoration(
              color: const Color(0xFFF3F6FA),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: hasPhoto ? const Color(0xFFCBD5E1) : _border,
              ),
            ),
            clipBehavior: Clip.antiAlias,
            child: hasPhoto
                ? Stack(
                    fit: StackFit.expand,
                    children: [
                      Image.network(
                        url,
                        fit: BoxFit.cover,
                        cacheWidth: 320,
                        gaplessPlayback: true,
                        headers: const {'ngrok-skip-browser-warning': 'true'},
                        errorBuilder: (_, _, _) => Center(
                          child: Icon(
                            Icons.broken_image_outlined,
                            size: 20,
                            color: _muted.withValues(alpha: 0.7),
                          ),
                        ),
                      ),
                      Positioned(
                        right: 4,
                        bottom: 4,
                        child: Container(
                          padding: const EdgeInsets.all(3),
                          decoration: BoxDecoration(
                            color: Colors.black.withValues(alpha: 0.55),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: const Icon(
                            Icons.zoom_in_rounded,
                            size: 12,
                            color: Colors.white,
                          ),
                        ),
                      ),
                    ],
                  )
                : Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Icon(
                        emptyIcon,
                        size: 20,
                        color: const Color(0xFF9CA3AF),
                      ),
                      const SizedBox(height: 3),
                      const Text(
                        'Chưa có',
                        style: TextStyle(
                          fontSize: 10,
                          color: Color(0xFF9CA3AF),
                        ),
                      ),
                    ],
                  ),
          ),
          const SizedBox(height: 5),
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: _muted,
            ),
          ),
        ],
      ),
    );
  }

  Widget _cleanStatCell(String value, String label, Color valueColor) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Text(
          value,
          style: TextStyle(
            fontSize: 20,
            fontWeight: FontWeight.w800,
            color: valueColor,
            fontFeatures: const [FontFeature.tabularFigures()],
          ),
        ),
        const SizedBox(height: 3),
        Text(
          label,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(
            fontSize: 11.5,
            color: _muted,
            fontWeight: FontWeight.w500,
          ),
        ),
      ],
    );
  }

  Widget _surfaceCard({required Widget child, EdgeInsets? padding}) {
    return Container(
      width: double.infinity,
      padding: padding ?? const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: _border.withValues(alpha: 0.85)),
        boxShadow: [
          BoxShadow(
            color: _brandDeep.withValues(alpha: 0.04),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: child,
    );
  }

  Widget _miniKpi(String label, String value, Color color, IconData icon) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 11, horizontal: 6),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.07),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: color.withValues(alpha: 0.14)),
      ),
      child: Column(
        children: [
          Icon(icon, size: 15, color: color),
          const SizedBox(height: 5),
          Text(
            value,
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w900,
              color: color,
              height: 1.0,
            ),
          ),
          const SizedBox(height: 3),
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              fontSize: 10.5,
              fontWeight: FontWeight.w700,
              color: _muted,
            ),
          ),
        ],
      ),
    );
  }

  Widget _pill(String text, (Color fg, Color bg) colors) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: colors.$2,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(
        text,
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w800,
          color: colors.$1,
        ),
      ),
    );
  }

  // ═══════════════════════════════════════════════════════════════
  // TAB 2: BẢNG CÔNG THÁNG (LỊCH + CHI TIẾT)
  // ═══════════════════════════════════════════════════════════════

  Widget _buildTimesheetTab() {
    final items = _filteredHistory;
    final now = DateTime.now();
    final isCurrentMonth =
        _selectedMonth == now.month && _selectedYear == now.year;

    final filters = [
      ('all', 'Tất cả (${_monthHistory.length})'),
      ('dung_gio', 'Đúng giờ'),
      ('di_muon', 'Đi muộn'),
      ('da_duyet', 'Đã duyệt'),
      ('cho_duyet', 'Chờ duyệt'),
    ];

    return Column(
      children: [
        _buildHeader(
          title: 'Bảng công tháng',
          subtitle: '$_roleDisplayName • Lịch sử chấm công chi tiết',
          bottomWidget: Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 5),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: Colors.white.withValues(alpha: 0.16)),
            ),
            child: Row(
              children: [
                IconButton(
                  onPressed: () => _changeMonth(-1),
                  icon: const Icon(Icons.chevron_left_rounded,
                      color: Colors.white),
                  visualDensity: VisualDensity.compact,
                ),
                Expanded(
                  child: Center(
                    child: Text(
                      'Tháng $_selectedMonth / $_selectedYear',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                ),
                if (!isCurrentMonth)
                  TextButton(
                    onPressed: _jumpToCurrentMonth,
                    style: TextButton.styleFrom(
                      foregroundColor: Colors.white,
                      backgroundColor: Colors.white.withValues(alpha: 0.16),
                      padding: const EdgeInsets.symmetric(
                          horizontal: 9, vertical: 4),
                      minimumSize: Size.zero,
                      tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                    child: const Text(
                      'Tháng này',
                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700),
                    ),
                  ),
                IconButton(
                  onPressed: () => _changeMonth(1),
                  icon: const Icon(Icons.chevron_right_rounded,
                      color: Colors.white),
                  visualDensity: VisualDensity.compact,
                ),
              ],
            ),
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : RefreshIndicator(
                  onRefresh: _loadMonthOnly,
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
                    children: [
                      // 4 KPI tháng
                      Row(
                        children: [
                          Expanded(
                            child: _miniKpi(
                              'Tổng công',
                              '${_monthSummary['total'] ?? _monthHistory.length}',
                              _brandBlue,
                              Icons.calendar_today_rounded,
                            ),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: _miniKpi(
                              'Đúng giờ',
                              '${_monthSummary['dung_gio'] ?? 0}',
                              _okText,
                              Icons.check_circle_rounded,
                            ),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: _miniKpi(
                              'Đi muộn',
                              '${_monthSummary['di_tre'] ?? 0}',
                              _warnText,
                              Icons.access_time_rounded,
                            ),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: _miniKpi(
                              'Đã duyệt',
                              '${_monthSummary['da_duyet'] ?? 0}',
                              const Color(0xFF0284C7),
                              Icons.verified_rounded,
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),

                      // Lịch tháng trực quan
                      _buildMonthCalendar(),
                      const SizedBox(height: 14),

                      // Chip lọc
                      SizedBox(
                        height: 36,
                        child: ListView.separated(
                          scrollDirection: Axis.horizontal,
                          itemCount: filters.length,
                          separatorBuilder: (_, _) => const SizedBox(width: 8),
                          itemBuilder: (_, i) {
                            final (key, label) = filters[i];
                            final sel = _historyFilter == key;
                            return GestureDetector(
                              onTap: () => setState(() => _historyFilter = key),
                              child: Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 13,
                                  vertical: 7,
                                ),
                                decoration: BoxDecoration(
                                  color: sel ? _brandBlue : Colors.white,
                                  borderRadius: BorderRadius.circular(18),
                                  border: Border.all(
                                    color: sel
                                        ? _brandBlue
                                        : const Color(0xFFD9E2EC),
                                  ),
                                ),
                                child: Text(
                                  label,
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                    color: sel ? Colors.white : _ink,
                                  ),
                                ),
                              ),
                            );
                          },
                        ),
                      ),
                      if (_selectedCalendarDay != null) ...[
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Text(
                              'Đang lọc ngày ${DateFormat('dd/MM/yyyy').format(_selectedCalendarDay!)}',
                              style: const TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w700,
                                color: _brandBlue,
                              ),
                            ),
                            const Spacer(),
                            TextButton(
                              onPressed: () =>
                                  setState(() => _selectedCalendarDay = null),
                              style: TextButton.styleFrom(
                                padding: EdgeInsets.zero,
                                minimumSize: Size.zero,
                                tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                              ),
                              child: const Text('Bỏ lọc ngày'),
                            ),
                          ],
                        ),
                      ],
                      const SizedBox(height: 12),

                      // Danh sách lượt chấm công
                      if (items.isEmpty)
                        _surfaceCard(
                          padding: const EdgeInsets.symmetric(
                              vertical: 28, horizontal: 20),
                          child: const Column(
                            children: [
                              Icon(Icons.event_note_rounded,
                                  size: 38, color: Color(0xFF94A3B8)),
                              SizedBox(height: 8),
                              Text(
                                'Không có dữ liệu chấm công trong mục này.',
                                textAlign: TextAlign.center,
                                style: TextStyle(
                                  color: _muted,
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                        )
                      else
                        ...items.map(_buildAttendanceCard),
                    ],
                  ),
                ),
        ),
      ],
    );
  }

  Widget _buildMonthCalendar() {
    final firstDay = DateTime(_selectedYear, _selectedMonth, 1);
    final daysInMonth = DateTime(_selectedYear, _selectedMonth + 1, 0).day;
    final leadingBlanks = firstDay.weekday - 1;

    final Map<int, String> dayStatus = {};
    for (final r in _monthHistory) {
      final dt = DateTime.tryParse((r['ngay'] ?? '').toString());
      if (dt != null &&
          dt.year == _selectedYear &&
          dt.month == _selectedMonth) {
        dayStatus[dt.day] = (r['trang_thai'] ?? 'dung_gio').toString();
      }
    }

    const headers = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
    final today = DateTime.now();

    return _surfaceCard(
      padding: const EdgeInsets.fromLTRB(14, 14, 14, 12),
      child: Column(
        children: [
          Row(
            children: List.generate(headers.length, (i) {
              final isWeekend = i >= 5;
              return Expanded(
                child: Center(
                  child: Text(
                    headers[i],
                    style: TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w800,
                      color: isWeekend ? const Color(0xFF94A3B8) : _muted,
                    ),
                  ),
                ),
              );
            }),
          ),
          const SizedBox(height: 8),
          GridView.builder(
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            itemCount: leadingBlanks + daysInMonth,
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 7,
              mainAxisSpacing: 4,
              crossAxisSpacing: 4,
              childAspectRatio: 1.05,
            ),
            itemBuilder: (_, idx) {
              if (idx < leadingBlanks) return const SizedBox.shrink();
              final day = idx - leadingBlanks + 1;
              final date = DateTime(_selectedYear, _selectedMonth, day);
              final isWeekend = date.weekday >= 6;
              final isToday = date.year == today.year &&
                  date.month == today.month &&
                  date.day == today.day;
              final isSelected = _selectedCalendarDay != null &&
                  _selectedCalendarDay!.year == date.year &&
                  _selectedCalendarDay!.month == date.month &&
                  _selectedCalendarDay!.day == date.day;
              final st = dayStatus[day];
              Color? dotColor;
              if (st != null) {
                dotColor =
                    (st == 'di_muon' || st == 'di_tre' || st == 've_som')
                        ? const Color(0xFFD97706)
                        : const Color(0xFF0F766E);
              }

              return GestureDetector(
                onTap: () {
                  setState(() {
                    _selectedCalendarDay = isSelected ? null : date;
                  });
                },
                child: Container(
                  decoration: BoxDecoration(
                    gradient: isSelected
                        ? const LinearGradient(
                            colors: [_brandBlue, _brandTeal],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          )
                        : null,
                    color: isSelected
                        ? null
                        : (isToday
                            ? const Color(0xFFEFF6FF)
                            : Colors.transparent),
                    border: isToday && !isSelected
                        ? Border.all(color: _brandBlue, width: 1.4)
                        : null,
                    borderRadius: BorderRadius.circular(11),
                  ),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text(
                        '$day',
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: isSelected || isToday
                              ? FontWeight.w800
                              : FontWeight.w600,
                          color: isSelected
                              ? Colors.white
                              : (isToday
                                  ? _brandBlue
                                  : (isWeekend ? _muted : _ink)),
                        ),
                      ),
                      const SizedBox(height: 3),
                      Container(
                        width: 6,
                        height: 6,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: dotColor == null
                              ? Colors.transparent
                              : (isSelected ? Colors.white : dotColor),
                        ),
                      ),
                    ],
                  ),
                ),
              );
            },
          ),
          const SizedBox(height: 10),
          const Divider(height: 1, color: _border),
          const SizedBox(height: 9),
          const Wrap(
            alignment: WrapAlignment.center,
            spacing: 14,
            runSpacing: 6,
            children: [
              _LegendDot(
                  color: Color(0xFF0F766E), label: 'Đúng giờ / Hoàn thành'),
              _LegendDot(color: Color(0xFFD97706), label: 'Đi muộn / Về sớm'),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildAttendanceCard(Map<String, dynamic> r) {
    final st = (r['trang_thai'] ?? '').toString();
    final stColors = _statusColors(st);
    final ap = (r['trang_thai_duyet'] ?? 'cho_duyet').toString();
    final apColors = _approvalColors(ap);
    final shiftLabel = (r['TenCa'] ?? '').toString().trim().isNotEmpty
        ? r['TenCa'].toString()
        : _shiftTypeLabel((r['loai_ca'] ?? '').toString());
    final duration = _calcDuration(r['gio_checkin'], r['gio_checkout']);

    final parsedDate = DateTime.tryParse((r['ngay'] ?? '').toString());
    final dayNum = parsedDate != null ? '${parsedDate.day}' : '--';
    final monthLbl = parsedDate != null ? 'Th${parsedDate.month}' : '';

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: _border),
        boxShadow: [
          BoxShadow(
            color: _brandDeep.withValues(alpha: 0.03),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(18),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => _openDetailModal(r),
          child: Padding(
            padding: const EdgeInsets.all(13),
            child: Row(
              children: [
                // Ô ngày nổi bật bên trái
                Container(
                  width: 48,
                  padding: const EdgeInsets.symmetric(vertical: 8),
                  decoration: BoxDecoration(
                    color: stColors.$2.withValues(alpha: 0.7),
                    borderRadius: BorderRadius.circular(13),
                  ),
                  child: Column(
                    children: [
                      Text(
                        dayNum,
                        style: TextStyle(
                          fontSize: 17,
                          fontWeight: FontWeight.w900,
                          color: stColors.$1,
                          height: 1.0,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        monthLbl,
                        style: TextStyle(
                          fontSize: 10.5,
                          fontWeight: FontWeight.w700,
                          color: stColors.$1,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                // Thông tin ca & giờ
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              shiftLabel,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w800,
                                color: _ink,
                              ),
                            ),
                          ),
                          const SizedBox(width: 6),
                          _pill(_statusLabel(st), stColors),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Row(
                        children: [
                          Expanded(
                            child: Wrap(
                              spacing: 10,
                              runSpacing: 4,
                              crossAxisAlignment: WrapCrossAlignment.center,
                              children: [
                                Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const Icon(Icons.login_rounded,
                                        size: 14, color: _brandBlue),
                                    const SizedBox(width: 4),
                                    Text(
                                      _fmtTime(r['gio_checkin']),
                                      style: const TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w800,
                                        color: _ink,
                                      ),
                                    ),
                                  ],
                                ),
                                Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const Icon(Icons.logout_rounded,
                                        size: 14, color: Color(0xFFD97706)),
                                    const SizedBox(width: 4),
                                    Text(
                                      _fmtTime(r['gio_checkout']),
                                      style: const TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w800,
                                        color: _ink,
                                      ),
                                    ),
                                  ],
                                ),
                                if (duration != '--')
                                  Text(
                                    '($duration)',
                                    style: const TextStyle(
                                      fontSize: 11.5,
                                      color: _muted,
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                              ],
                            ),
                          ),
                          const SizedBox(width: 6),
                          _pill(_approvalLabel(ap), apColors),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _openDetailModal(Map<String, dynamic> r) {
    final st = (r['trang_thai'] ?? '').toString();
    final ap = (r['trang_thai_duyet'] ?? 'cho_duyet').toString();
    final inRadius = r['trong_pham_vi'] == 1 || r['trong_pham_vi'] == true;
    final offsiteOut =
        r['checkout_ngoai_vi_tri'] == 1 || r['checkout_ngoai_vi_tri'] == true;
    final simIn = double.tryParse('${r['diem_tuong_dong_checkin'] ?? ''}');
    final simOut = double.tryParse('${r['diem_tuong_dong_checkout'] ?? ''}');
    final shiftLabel = (r['TenCa'] ?? '').toString().trim().isNotEmpty
        ? r['TenCa'].toString()
        : _shiftTypeLabel((r['loai_ca'] ?? '').toString());

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: BoxConstraints(
            maxWidth: 440,
            maxHeight: MediaQuery.of(ctx).size.height * 0.86,
          ),
          child: Container(
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
            ),
            child: SafeArea(
              child: SingleChildScrollView(
                padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Center(
                      child: Container(
                        width: 40,
                        height: 4,
                        decoration: BoxDecoration(
                          color: const Color(0xFFCBD5E1),
                          borderRadius: BorderRadius.circular(4),
                        ),
                      ),
                    ),
                    const SizedBox(height: 14),
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            'Chi tiết công ngày ${_fmtDate(r['ngay'])}',
                            style: const TextStyle(
                              fontSize: 16.5,
                              fontWeight: FontWeight.w800,
                              color: _ink,
                            ),
                          ),
                        ),
                        _pill(_statusLabel(st), _statusColors(st)),
                      ],
                    ),
                    const SizedBox(height: 12),
                    _buildThreePhotosStrip(
                      refUrl: _resolveMediaUrl(_enrolledPhotoUrl),
                      inUrl: _resolveMediaUrl(r['anh_checkin']),
                      outUrl: _resolveMediaUrl(r['anh_checkout']),
                    ),
                    const SizedBox(height: 12),
                    _detailRow('Ca làm việc', shiftLabel),
                    _detailRow('Giờ vào ca', _fmtTime(r['gio_checkin'])),
                    _detailRow('Giờ ra ca', _fmtTime(r['gio_checkout'])),
                    _detailRow(
                      'Tổng thời gian',
                      _calcDuration(r['gio_checkin'], r['gio_checkout']),
                    ),
                    _detailRow('Duyệt công', _approvalLabel(ap)),
                    if ((r['NguoiDuyetCong'] ?? '').toString().trim().isNotEmpty)
                      _detailRow('Người duyệt', r['NguoiDuyetCong'].toString()),
                    _detailRow(
                      'GPS vào ca',
                      '${inRadius ? 'Trong phạm vi' : 'Ngoài phạm vi'}${r['khoang_cach_m'] != null ? ' (${r['khoang_cach_m']}m)' : ''}',
                    ),
                    if (r['khoang_cach_checkout_m'] != null)
                      _detailRow(
                        'GPS ra ca',
                        '${offsiteOut ? 'Ngoài phạm vi' : 'Trong phạm vi'} (${r['khoang_cach_checkout_m']}m)',
                      ),
                    if (simIn != null)
                      _detailRow(
                        'Khớp mặt vào',
                        '${(simIn * 100).toStringAsFixed(1)}%',
                      ),
                    if (simOut != null)
                      _detailRow(
                        'Khớp mặt ra',
                        '${(simOut * 100).toStringAsFixed(1)}%',
                      ),
                    if ((r['ly_do_ra_ngoai'] ?? '').toString().trim().isNotEmpty)
                      _detailRow('Lý do ra ngoài', r['ly_do_ra_ngoai'].toString()),
                    if ((r['ghi_chu'] ?? '').toString().trim().isNotEmpty)
                      _detailRow('Ghi chú', r['ghi_chu'].toString()),
                    if ((r['ghi_chu_duyet'] ?? '').toString().trim().isNotEmpty)
                      _detailRow('Ghi chú duyệt', r['ghi_chu_duyet'].toString()),
                    const SizedBox(height: 14),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton(
                        onPressed: () => Navigator.pop(ctx),
                        style: FilledButton.styleFrom(
                          backgroundColor: _brandBlue,
                          padding: const EdgeInsets.symmetric(vertical: 13),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                          ),
                        ),
                        child: const Text('Đóng'),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _detailRow(String k, String v) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4.5),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 118,
            child: Text(k, style: const TextStyle(fontSize: 13, color: _muted)),
          ),
          Expanded(
            child: Text(
              v,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: _ink,
              ),
            ),
          ),
        ],
      ),
    );
  }

  // ═══════════════════════════════════════════════════════════════
  // TAB 3: CÁ NHÂN & CA LÀM VIỆC
  // ═══════════════════════════════════════════════════════════════

  Widget _buildProfileTab() {
    final initials =
        _displayName.isNotEmpty ? _displayName[0].toUpperCase() : 'N';
    final subEmail = widget.email.trim().isNotEmpty &&
            widget.email.trim().toLowerCase() != _displayName.toLowerCase()
        ? widget.email.trim()
        : _roleDisplayName;

    return RefreshIndicator(
      onRefresh: _loadAll,
      child: ListView(
        padding: EdgeInsets.zero,
        children: [
          _buildHeader(
            title: 'Tài khoản nhân sự',
            subtitle: '$_roleDisplayName • MediCore',
            bottomWidget: Container(
              padding: const EdgeInsets.all(13),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(18),
                border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
              ),
              child: Row(
                children: [
                  Container(
                    width: 50,
                    height: 50,
                    decoration: BoxDecoration(
                      color: Colors.white,
                      shape: BoxShape.circle,
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withValues(alpha: 0.12),
                          blurRadius: 8,
                        ),
                      ],
                    ),
                    child: Center(
                      child: Text(
                        initials,
                        style: const TextStyle(
                          fontSize: 21,
                          fontWeight: FontWeight.w900,
                          color: _brandBlue,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 13),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          _displayName,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 16,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 3),
                        Text(
                          subEmail,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: Colors.white70,
                            fontSize: 12.5,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.20),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Text(
                      _roleDisplayName,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 16, 16, 24),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // 1. Thiết lập chấm công
                _surfaceCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Thiết lập chấm công',
                        style: TextStyle(
                          fontSize: 14.5,
                          fontWeight: FontWeight.w800,
                          color: _ink,
                        ),
                      ),
                      const SizedBox(height: 12),
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: _faceEnrolled
                              ? const Color(0xFFF0FDFA)
                              : const Color(0xFFFFFBEB),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: _faceEnrolled
                                ? const Color(0xFF99F6E4)
                                : const Color(0xFFFDE68A),
                          ),
                        ),
                        child: Row(
                          children: [
                            if (_resolveMediaUrl(_enrolledPhotoUrl) != null)
                              GestureDetector(
                                onTap: () => _openPhotoViewer(
                                  'Ảnh khuôn mặt chuẩn (lần đầu)',
                                  _resolveMediaUrl(_enrolledPhotoUrl)!,
                                ),
                                child: ClipRRect(
                                  borderRadius: BorderRadius.circular(11),
                                  child: Image.network(
                                    _resolveMediaUrl(_enrolledPhotoUrl)!,
                                    width: 48,
                                    height: 48,
                                    fit: BoxFit.cover,
                                    cacheWidth: 160,
                                    gaplessPlayback: true,
                                    headers: const {
                                      'ngrok-skip-browser-warning': 'true',
                                    },
                                    errorBuilder: (_, _, _) => Container(
                                      width: 48,
                                      height: 48,
                                      color: _okBg,
                                      child: const Icon(
                                        Icons.verified_user_rounded,
                                        color: _okText,
                                        size: 22,
                                      ),
                                    ),
                                  ),
                                ),
                              )
                            else
                              Container(
                                padding: const EdgeInsets.all(8),
                                decoration: BoxDecoration(
                                  color: _faceEnrolled ? _okBg : _warnBg,
                                  borderRadius: BorderRadius.circular(11),
                                ),
                                child: Icon(
                                  _faceEnrolled
                                      ? Icons.verified_user_rounded
                                      : Icons.face_retouching_natural_rounded,
                                  color: _faceEnrolled ? _okText : _warnText,
                                  size: 20,
                                ),
                              ),
                            const SizedBox(width: 11),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    _faceEnrolled
                                        ? 'Đã đăng ký khuôn mặt chuẩn'
                                        : 'Chưa đăng ký khuôn mặt chuẩn',
                                    style: const TextStyle(
                                      fontSize: 13.5,
                                      fontWeight: FontWeight.w800,
                                      color: _ink,
                                    ),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    _faceEnrolled
                                        ? 'Ngưỡng khớp >= ${(_matchThreshold * 100).round()}%${_enrolledAt != null ? ' • $_enrolledAt' : ''}'
                                        : 'Cần bật camera trên điện thoại để đăng ký lần đầu',
                                    style: const TextStyle(
                                      fontSize: 11.8,
                                      color: _muted,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                      if (!_faceEnrolled && !kIsWeb) ...[
                        const SizedBox(height: 10),
                        SizedBox(
                          width: double.infinity,
                          child: FilledButton.icon(
                            onPressed:
                                _submitting ? null : _enrollReferenceFace,
                            style: FilledButton.styleFrom(
                              backgroundColor: _brandBlue,
                              padding: const EdgeInsets.symmetric(vertical: 12),
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12),
                              ),
                            ),
                            icon:
                                const Icon(Icons.camera_alt_rounded, size: 18),
                            label: const Text('Đăng ký khuôn mặt ngay'),
                          ),
                        ),
                      ],
                      const SizedBox(height: 12),
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: const Color(0xFFE0F2FE),
                              borderRadius: BorderRadius.circular(11),
                            ),
                            child: const Icon(Icons.location_on_rounded,
                                size: 19, color: _brandBlue),
                          ),
                          const SizedBox(width: 11),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  _hospitalName,
                                  style: const TextStyle(
                                    fontSize: 13.5,
                                    fontWeight: FontWeight.w700,
                                    color: _ink,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  _checkinRadiusM >= 100000
                                      ? '$_hospitalAddress (Không giới hạn khoảng cách)'
                                      : '$_hospitalAddress (Bán kính ${_checkinRadiusM.round()}m)',
                                  style: const TextStyle(
                                    fontSize: 12,
                                    color: _muted,
                                    height: 1.35,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),

                // 2. Lịch ca làm việc sắp tới
                _surfaceCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Lịch ca làm việc sắp tới',
                        style: TextStyle(
                          fontSize: 14.5,
                          fontWeight: FontWeight.w800,
                          color: _ink,
                        ),
                      ),
                      const SizedBox(height: 10),
                      if (_upcomingShifts.isEmpty)
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: _border),
                          ),
                          child: const Text(
                            'Chưa có lịch trực phân công sắp tới. Áp dụng giờ hành chính 08:00 - 17:00.',
                            style: TextStyle(
                              fontSize: 12.5,
                              color: _muted,
                              height: 1.4,
                            ),
                          ),
                        )
                      else
                        ..._upcomingShifts.map((s) {
                          final confirmed =
                              s['da_xac_nhan'] == 1 || s['da_xac_nhan'] == true;
                          final sid = int.tryParse('${s['id'] ?? ''}');
                          final canConfirm = !confirmed &&
                              sid != null &&
                              widget.vaiTro.toLowerCase() != 'admin';
                          return Container(
                            margin: const EdgeInsets.only(bottom: 8),
                            padding: const EdgeInsets.all(12),
                            decoration: BoxDecoration(
                              color: const Color(0xFFF8FAFC),
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(color: _border),
                            ),
                            child: Row(
                              children: [
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        '${_fmtDate(s['ngay'])} • ${s['TenCa'] ?? 'Ca trực'}',
                                        style: const TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w800,
                                          color: _ink,
                                        ),
                                      ),
                                      const SizedBox(height: 2),
                                      Text(
                                        '${s['TenKhoa'] ?? 'Toàn viện'} • ${confirmed ? 'Đã nhận ca' : 'Chưa xác nhận'}',
                                        style: const TextStyle(
                                          fontSize: 12,
                                          color: _muted,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                if (canConfirm)
                                  FilledButton(
                                    onPressed: () => _confirmShift(sid),
                                    style: FilledButton.styleFrom(
                                      backgroundColor: _brandBlue,
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 11,
                                        vertical: 7,
                                      ),
                                      minimumSize: Size.zero,
                                      shape: RoundedRectangleBorder(
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                    ),
                                    child: const Text(
                                      'Nhận ca',
                                      style: TextStyle(fontSize: 12),
                                    ),
                                  )
                                else
                                  _pill(
                                    confirmed ? 'Đã nhận' : 'Đã xếp',
                                    confirmed
                                        ? (_okText, _okBg)
                                        : (_infoText, _infoBg),
                                  ),
                              ],
                            ),
                          );
                        }),
                    ],
                  ),
                ),
                const SizedBox(height: 14),

                // 3. Tiện ích tài khoản
                Material(
                  color: Colors.white,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(20),
                    side: const BorderSide(color: _border),
                  ),
                  clipBehavior: Clip.antiAlias,
                  child: Column(
                    children: [
                      ListTile(
                        leading: Container(
                          padding: const EdgeInsets.all(8),
                          decoration: BoxDecoration(
                            color: const Color(0xFFE0F2FE),
                            borderRadius: BorderRadius.circular(11),
                          ),
                          child: const Icon(Icons.notifications_outlined,
                              color: _brandBlue, size: 20),
                        ),
                        title: const Text(
                          'Thông báo',
                          style: TextStyle(
                              fontWeight: FontWeight.w700, fontSize: 14),
                        ),
                        trailing: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            if (_unreadNotif > 0)
                              _pill('$_unreadNotif mới', (_errText, _errBg)),
                            const SizedBox(width: 4),
                            const Icon(Icons.chevron_right_rounded,
                                color: _muted),
                          ],
                        ),
                        onTap: () async {
                          await Navigator.push(
                            context,
                            MaterialPageRoute(
                                builder: (_) => const ThongBaoView(isStaff: true)),
                          );
                          _loadAll();
                        },
                      ),
                      const Divider(height: 1, indent: 64),
                      ListTile(
                        leading: Container(
                          padding: const EdgeInsets.all(8),
                          decoration: BoxDecoration(
                            color: const Color(0xFFFEF3C7),
                            borderRadius: BorderRadius.circular(11),
                          ),
                          child: const Icon(Icons.lock_outline_rounded,
                              color: _warnText, size: 20),
                        ),
                        title: const Text(
                          'Đổi mật khẩu',
                          style: TextStyle(
                              fontWeight: FontWeight.w700, fontSize: 14),
                        ),
                        trailing: const Icon(Icons.chevron_right_rounded,
                            color: _muted),
                        onTap: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => const ChangePasswordView(),
                            ),
                          );
                        },
                      ),
                      const Divider(height: 1, indent: 64),
                      ListTile(
                        leading: Container(
                          padding: const EdgeInsets.all(8),
                          decoration: BoxDecoration(
                            color: const Color(0xFFE0F2FE),
                            borderRadius: BorderRadius.circular(11),
                          ),
                          child: const Icon(Icons.system_update_rounded,
                              color: _brandBlue, size: 20),
                        ),
                        title: const Text(
                          'Phiên bản ứng dụng',
                          style: TextStyle(
                              fontWeight: FontWeight.w700, fontSize: 14),
                        ),
                        subtitle: Text(
                          'Hiện tại: ${AppUpdateService.versionLabel}',
                          style: const TextStyle(fontSize: 12, color: _muted),
                        ),
                        trailing: _pill('Kiểm tra', (_brandBlue, const Color(0xFFE0F2FE))),
                        onTap: () {
                          AppUpdateService.checkForUpdate(
                            forceCheck: true,
                            showUpToDateToast: true,
                          );
                        },
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),

                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(13),
                  decoration: BoxDecoration(
                    color: const Color(0xFFEFF6FF),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: const Color(0xFFBFDBFE)),
                  ),
                  child: const Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(Icons.info_outline_rounded,
                          size: 18, color: _brandBlue),
                      SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          'Ứng dụng điện thoại nhân sự chỉ dùng để Chấm công & theo dõi Bảng công. Các nghiệp vụ chuyên môn bệnh viện thực hiện trên Website Portal MediCore.',
                          style: TextStyle(
                            fontSize: 12,
                            height: 1.4,
                            color: _ink,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 16),

                SizedBox(
                  width: double.infinity,
                  child: OutlinedButton.icon(
                    onPressed: _logout,
                    icon: const Icon(Icons.logout_rounded, size: 18),
                    label: const Text(
                      'Đăng xuất',
                      style: TextStyle(fontWeight: FontWeight.w800),
                    ),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: _errText,
                      backgroundColor: Colors.white,
                      side: const BorderSide(color: Color(0xFFFCA5A5)),
                      padding: const EdgeInsets.symmetric(vertical: 14),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(15),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _TinyDot extends StatelessWidget {
  final Color color;
  const _TinyDot({required this.color});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 7,
      height: 7,
      decoration: BoxDecoration(color: color, shape: BoxShape.circle),
    );
  }
}

class _LegendDot extends StatelessWidget {
  final Color color;
  final String label;
  const _LegendDot({required this.color, required this.label});

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 8,
          height: 8,
          decoration: BoxDecoration(color: color, shape: BoxShape.circle),
        ),
        const SizedBox(width: 5),
        Text(
          label,
          style: const TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.w600,
            color: Color(0xFF64748B),
          ),
        ),
      ],
    );
  }
}
