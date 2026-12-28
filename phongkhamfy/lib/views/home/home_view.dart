import 'dart:async';
import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:flutter/services.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../config/api_config.dart';
import '../../controllers/auth_controller.dart';
import '../../helpers/map_helper.dart';
import '../../services/app_notification_service.dart';
import '../../services/app_update_service.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/actor_avatar_button.dart';
import '../auth/login_view.dart';
import '../patient/ai_tu_van_view.dart';
import '../patient/bang_gia_dich_vu_view.dart';
import '../patient/bhyt_giay_to_view.dart';
import '../patient/bieu_do_suc_khoe_view.dart';
import '../patient/change_password_view.dart';
import '../patient/danh_gia_kham_view.dart';
import '../patient/dat_lich_kham_view.dart';
import '../patient/edit_profile_view.dart';
import '../patient/goi_kham_view.dart';
import '../patient/ho_so_nguoi_than_view.dart';
import '../patient/hoa_don_cua_toi_view.dart';
import '../patient/hoan_tien_tam_ung_view.dart';
import '../patient/ket_qua_cls_view.dart';
import '../patient/ket_qua_kham_chi_tiet_view.dart';
import '../patient/lich_kham_cua_toi_view.dart';
import '../patient/live_queue_view.dart';
import '../patient/nhac_uong_thuoc_view.dart';
import '../patient/noi_tru_cua_toi_view.dart';
import '../patient/so_kham_benh_view.dart';
import '../patient/tra_cuu_benh_view.dart';
import '../patient/tu_van_bac_si_view.dart';
import '../patient/xuat_tai_lieu_pdf_view.dart';
import '../shared/thong_bao_view.dart';
import 'news_detail_view.dart';

class _QuickAction {
  final IconData icon;
  final String label;
  final Color color;
  final VoidCallback onTap;

  const _QuickAction({
    required this.icon,
    required this.label,
    required this.color,
    required this.onTap,
  });
}

class HomeView extends StatefulWidget {
  final String tenNguoiDung;
  final String email;

  const HomeView({super.key, required this.tenNguoiDung, required this.email});

  @override
  State<HomeView> createState() => _HomeViewState();
}

class _HomeViewState extends State<HomeView> with WidgetsBindingObserver {
  final _authService = DichVuXacThuc();
  int _tabIndex = 0;
  int _notifRefreshTick = 0;
  bool _showAllServices = false;
  bool _appInForeground = true;
  bool _redirectingLogin = false;
  Timer? _rtTimer;
  Timer? _bannerTimer;
  final _bannerCtrl = PageController(viewportFraction: 0.90);
  int _bannerIndex = 0;

  String _displayName = '';
  String _patientCode = '';
  String _bloodGroup = '';

  List<Map<String, dynamic>> _promoBanners = [
    {
      'tag': 'KHÁM TỔNG QUÁT',
      'tieu_de': 'Gói Khám Sức Khỏe Toàn Diện',
      'mo_ta': 'Tầm soát tim mạch, gan thận, đường huyết chuẩn xác',
      'hinh_anh': '/banners/file/banner_1.jpg',
      'mau_nen': '#0B4F78',
      'hanh_dong': 'goi_kham',
    },
    {
      'tag': 'TIM MẠCH',
      'tieu_de': 'Tầm Soát Tim Mạch & Tiểu Đường',
      'mo_ta': 'Điện tâm đồ, siêu âm Doppler tim, xét nghiệm HbA1c',
      'hinh_anh': '/banners/file/banner_2.jpg',
      'mau_nen': '#0F766E',
      'hanh_dong': 'bang_gia',
    },
    {
      'tag': 'CHUYÊN KHOA NHI',
      'tieu_de': 'Khám Nhi & Tư Vấn Dinh Dưỡng Bé',
      'mo_ta': 'Bác sĩ chuyên khoa Nhi tận tâm • Không chờ đợi',
      'hinh_anh': '/banners/file/banner_3.jpg',
      'mau_nen': '#15803D',
      'hanh_dong': 'dat_lich',
    },
  ];

  List<Map<String, dynamic>> _appointments = [];
  List<Map<String, dynamic>> _notifications = [];
  List<Map<String, dynamic>> _followUps = [];
  List<Map<String, dynamic>> _doctors = [];
  List<Map<String, dynamic>> _departments = [];

  int? _selectedDoctorId;
  Map<String, dynamic>? _queueData;
  Map<String, dynamic>? _upcomingQueueData;
  bool _loadingInFlight = false;
  bool _initialLoading = true;
  bool _networkOffline = false;
  DateTime? _lastLoadedAt;
  static final Map<String, Map<String, dynamic>> _memHomeCache = {};

  final List<Map<String, dynamic>> _news = [
    {
      'id': 1,
      'tag': 'Phòng bệnh',
      'readTime': '3 phút đọc',
      'color': const Color(0xFF0D9488),
      'icon': Icons.favorite_outline_rounded,
      'tieuDe': 'Khám sức khỏe định kỳ 6 tháng/lần giúp phòng ngừa những bệnh gì?',
      'moTa': 'Phát hiện sớm tiểu đường, mỡ máu, tăng huyết áp và bệnh lý gan thận ngay từ giai đoạn chưa có triệu chứng.',
    },
    {
      'id': 2,
      'tag': 'Xét nghiệm',
      'readTime': '2 phút đọc',
      'color': const Color(0xFF0F4C81),
      'icon': Icons.science_outlined,
      'tieuDe': 'Hướng dẫn chuẩn bị trước khi lấy máu xét nghiệm buổi sáng',
      'moTa': 'Nhịn ăn 8–10 giờ trước khi đo đường huyết, mỡ máu; uống đủ nước lọc và mang đơn thuốc đang dùng.',
    },
    {
      'id': 3,
      'tag': 'Chăm sóc bé',
      'readTime': '4 phút đọc',
      'color': const Color(0xFFD97706),
      'icon': Icons.child_care_rounded,
      'tieuDe': 'Phòng ngừa cúm mùa và bảo vệ đường hô hấp cho trẻ nhỏ',
      'moTa': 'Giữ ấm, rửa tay thường xuyên, tiêm phòng đầy đủ và đưa trẻ đi khám sớm khi sốt cao kéo dài.',
    },
  ];

  DateTime? _lastGpsAutoCheckInAt;
  bool _gpsAutoCheckInBusy = false;

  @override
  void initState() {
    super.initState();
    _displayName = _cleanName(widget.tenNguoiDung);
    WidgetsBinding.instance.addObserver(this);
    HospitalApiService.onSessionExpired = _handleSessionExpired;
    AppNotificationService.initPlatformNotifications();
    _hydrateFromCache();
    _loadData();
    _rtTimer = Timer.periodic(const Duration(seconds: 25), (_) {
      if (_appInForeground && mounted && (ModalRoute.of(context)?.isCurrent ?? true)) {
        _loadData(silent: true);
      }
    });
    _bannerTimer = Timer.periodic(const Duration(seconds: 5), (_) {
      if (!mounted || !_appInForeground || !_bannerCtrl.hasClients || _tabIndex != 0 || _promoBanners.length <= 1) {
        return;
      }
      final next = (_bannerIndex + 1) % _promoBanners.length;
      _bannerCtrl.animateToPage(next, duration: const Duration(milliseconds: 450), curve: Curves.easeInOut);
    });
  }

  String _cleanName(String raw) {
    final s = raw.trim();
    if (s.isEmpty || s.contains('@')) return 'Quý khách';
    return s;
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    final isForeground = state == AppLifecycleState.resumed;
    final wasBackground = !_appInForeground;
    _appInForeground = isForeground;
    if (isForeground && wasBackground && mounted) {
      _loadData(silent: true);
    }
  }

  void _handleSessionExpired() {
    if (!mounted || _redirectingLogin) return;
    _redirectingLogin = true;
    AppNotificationService.showTopToast(
      context,
      title: 'Phiên đăng nhập hết hạn',
      message: 'Vui lòng đăng nhập lại để tiếp tục.',
      type: TopToastType.warning,
      duration: const Duration(seconds: 3),
    );
    Navigator.of(context).pushAndRemoveUntil(
      MaterialPageRoute(builder: (_) => const ManHinhDangNhap()),
      (_) => false,
    );
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    if (HospitalApiService.onSessionExpired == _handleSessionExpired) {
      HospitalApiService.onSessionExpired = null;
    }
    _rtTimer?.cancel();
    _bannerTimer?.cancel();
    _bannerCtrl.dispose();
    super.dispose();
  }

  String get _cacheKey => 'medicore_home_summary_${widget.email.trim().toLowerCase()}';

  List<Map<String, dynamic>> _toMapList(dynamic raw) {
    if (raw is! List) return <Map<String, dynamic>>[];
    return raw
        .whereType<Map>()
        .map((e) => Map<String, dynamic>.from(e))
        .toList();
  }

  Future<void> _hydrateFromCache() async {
    final mem = _memHomeCache[_cacheKey];
    if (mem != null) {
      _applyHomePayload(mem, notify: false);
      return;
    }
    try {
      final prefs = await SharedPreferences.getInstance();
      final raw = prefs.getString(_cacheKey);
      if (raw == null || raw.isEmpty || !mounted) return;
      final decoded = jsonDecode(raw);
      if (decoded is Map) {
        final map = Map<String, dynamic>.from(decoded);
        _memHomeCache[_cacheKey] = map;
        _applyHomePayload(map, notify: false);
      }
    } catch (_) {}
  }

  void _applyHomePayload(Map<String, dynamic> payload, {required bool notify}) {
    if (!mounted) return;
    final appointments = _toMapList(payload['appointments']);
    final notifs = _toMapList(payload['notifications']);
    final followUps = _toMapList(payload['follow_ups']);
    final docs = _toMapList(payload['doctors']);
    final apiBanners = _toMapList(payload['banners']);
    final profiles = _toMapList(payload['profiles']);
    final depts = _toMapList(payload['departments']);

    String resolvedName = _displayName;
    String pCode = _patientCode;
    String bGroup = _bloodGroup;
    if (profiles.isNotEmpty) {
      final def = profiles.firstWhere(
        (p) => p['la_mac_dinh'] == 1 || p['la_mac_dinh'] == true,
        orElse: () => profiles.first,
      );
      final full = '${def['ho'] ?? ''} ${def['ten'] ?? ''}'.trim();
      if (full.isNotEmpty) resolvedName = full;
      pCode = def['ma_so_kham']?.toString() ?? '';
      bGroup = def['nhom_mau']?.toString() ?? '';
    }

    setState(() {
      _initialLoading = false;
      _networkOffline = false;
      _displayName = resolvedName;
      _patientCode = pCode;
      _bloodGroup = bGroup;
      _appointments = appointments;
      _notifications = notifs;
      _followUps = followUps;
      _doctors = docs;
      _departments = depts;
      if (apiBanners.isNotEmpty) {
        _promoBanners = apiBanners;
        if (_bannerIndex >= _promoBanners.length) _bannerIndex = 0;
      }
      if (_selectedDoctorId == null && docs.isNotEmpty) {
        _selectedDoctorId = int.tryParse(docs.first['MaBacSi']?.toString() ?? '');
        if (_selectedDoctorId != null && _queueData == null) {
          _loadQueue(_selectedDoctorId!);
        }
      }
    });

    final upcoming = _upcomingAppointment;
    if (upcoming != null) {
      final upDocId = int.tryParse(upcoming['MaBacSi']?.toString() ?? '');
      final upNgay = (upcoming['Ngay'] ?? '').toString().trim();
      if (upDocId != null) {
        _loadQueueForUpcoming(upDocId, upNgay);
      }
    } else if (_upcomingQueueData != null && mounted) {
      setState(() => _upcomingQueueData = null);
    }

    if (notify) {
      AppNotificationService.notifyIfNew(
        context,
        notifs,
        onOpenNotifications: () => setState(() => _tabIndex = 2),
      );
    }
  }

  Future<void> _saveHomeCache(Map<String, dynamic> payload) async {
    _memHomeCache[_cacheKey] = payload;
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_cacheKey, jsonEncode(payload));
    } catch (_) {}
  }

  Future<void> _loadData({bool silent = false}) async {
    if (_loadingInFlight) return;
    if (silent &&
        _lastLoadedAt != null &&
        DateTime.now().difference(_lastLoadedAt!).inSeconds < 5) {
      return;
    }
    _loadingInFlight = true;
    try {
      final summaryRes = await HospitalApiService.get(
        '/benhnhan/home-summary',
        forceRefresh: !silent,
      ).catchError((_) => <String, dynamic>{});
      if (!mounted) return;

      if (summaryRes['success'] == true && summaryRes['data'] is Map) {
        _lastLoadedAt = DateTime.now();
        final payload = Map<String, dynamic>.from(summaryRes['data'] as Map);
        _applyHomePayload(payload, notify: true);
        _saveHomeCache(payload);
        return;
      }

      if (summaryRes['_statusCode'] == 0) {
        if (mounted) {
          setState(() {
            _initialLoading = false;
            _networkOffline = true;
          });
        }
        return;
      }

      // Fallback nếu server chưa có /benhnhan/home-summary
      final results = await Future.wait<dynamic>([
        HospitalApiService.get('/lich-kham/my-appointments').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/thong-bao').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/benhnhan/nhac-tai-kham').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/danh-muc/bac-si').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/banners').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/benhnhan/ho-so').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/danh-muc/khoa').catchError((_) => <String, dynamic>{}),
      ]);
      if (!mounted) return;
      final payload = <String, dynamic>{
        'appointments': results[0]['data'] ?? [],
        'notifications': results[1]['data'] ?? [],
        'follow_ups': results[2]['data'] ?? [],
        'doctors': results[3]['data'] ?? [],
        'banners': (results[4]['success'] == true && results[4]['data'] is List) ? results[4]['data'] : [],
        'profiles': results[5]['data'] ?? [],
        'departments': results[6]['data'] ?? [],
      };
      _applyHomePayload(payload, notify: true);
      _saveHomeCache(payload);
      unawaited(_tryAutoCheckInByGps(payload));
    } catch (_) {
      if (mounted) {
        setState(() {
          _initialLoading = false;
          _networkOffline = true;
        });
      }
    } finally {
      _loadingInFlight = false;
    }
  }

  Future<void> _tryAutoCheckInByGps(Map<String, dynamic> payload) async {
    if (_gpsAutoCheckInBusy || !mounted || kIsWeb) return;
    if (_lastGpsAutoCheckInAt != null &&
        DateTime.now().difference(_lastGpsAutoCheckInAt!).inMinutes < 3) {
      return;
    }

    // Chỉ bật GPS khi bệnh nhân có lịch khám HÔM NAY chưa check-in
    final upcoming = payload['upcoming_appointment'] is Map
        ? Map<String, dynamic>.from(payload['upcoming_appointment'] as Map)
        : null;
    if (upcoming == null) return;
    final st = upcoming['TrangThai']?.toString() ?? '';
    final checkedInAt = upcoming['ThoiDiemCheckIn'];
    if (checkedInAt != null || (st != 'pending' && st != 'confirmed')) return;

    final ngay = upcoming['Ngay']?.toString() ?? '';
    final now = DateTime.now();
    final todayPrefix =
        '${now.year.toString().padLeft(4, '0')}-${now.month.toString().padLeft(2, '0')}-${now.day.toString().padLeft(2, '0')}';
    if (!ngay.startsWith(todayPrefix)) return;

    _gpsAutoCheckInBusy = true;
    _lastGpsAutoCheckInAt = now;
    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) return;

      var perm = await Geolocator.checkPermission();
      if (perm == LocationPermission.denied) {
        perm = await Geolocator.requestPermission();
      }
      if (perm == LocationPermission.denied || perm == LocationPermission.deniedForever) {
        return;
      }

      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 8),
        ),
      );
      if (!mounted) return;

      final res = await HospitalApiService.post('/benhnhan/auto-checkin-gps', {
        'lat': pos.latitude,
        'lng': pos.longitude,
      });
      if (!mounted) return;
      if (res['checked_in'] == true) {
        final msg = res['message']?.toString() ??
            'Đã tự động Check-in bằng GPS khi bạn đến Bệnh viện MediCore!';
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Row(
              children: [
                const Icon(Icons.location_on_rounded, color: Colors.white, size: 20),
                const SizedBox(width: 8),
                Expanded(child: Text(msg, style: const TextStyle(fontWeight: FontWeight.w700))),
              ],
            ),
            backgroundColor: const Color(0xFF059669),
            behavior: SnackBarBehavior.floating,
            duration: const Duration(seconds: 5),
          ),
        );
        _loadData(silent: true);
      }
    } catch (_) {
      // Im lặng nếu thiết bị không có GPS hoặc hết thời gian chờ
    } finally {
      _gpsAutoCheckInBusy = false;
    }
  }

  Future<void> _loadQueue(int maBacSi) async {
    setState(() {
      _selectedDoctorId = maBacSi;
    });
    try {
      final res = await HospitalApiService.get('/hang-doi/bac-si/$maBacSi');
      if (!mounted) return;
      setState(() {
        _queueData = res['data'] is Map ? Map<String, dynamic>.from(res['data'] as Map) : null;
      });
    } catch (_) {}
  }

  Future<void> _loadQueueForUpcoming(int maBacSi, String ngay) async {
    try {
      final q = ngay.isNotEmpty ? '?ngay=${Uri.encodeQueryComponent(ngay)}' : '';
      final res = await HospitalApiService.get('/hang-doi/bac-si/$maBacSi$q');
      if (!mounted) return;
      setState(() {
        _upcomingQueueData = res['data'] is Map ? Map<String, dynamic>.from(res['data'] as Map) : null;
      });
    } catch (_) {}
  }

  Future<void> _logout() async {
    ActorAvatarButton.clearCache();
    HospitalApiService.clearCache();
    await _authService.dangXuat();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const ManHinhDangNhap()),
      (_) => false,
    );
  }

  bool _isAppointmentPassed(Map<String, dynamic> a) {
    final st = (a['TrangThai'] ?? '').toString();
    final ngayStr = (a['Ngay'] ?? '').toString().trim();
    if (ngayStr.isEmpty) return false;
    final parsed = DateTime.tryParse(ngayStr);
    if (parsed == null) return false;

    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final apptDay = DateTime(parsed.year, parsed.month, parsed.day);

    if (apptDay.isBefore(today)) {
      return true;
    }

    if (apptDay.isAtSameMomentAs(today) && (st == 'pending' || st == 'confirmed')) {
      final gioKetThuc = (a['GioKetThuc'] ?? '').toString().trim();
      if (gioKetThuc.isNotEmpty) {
        final parts = gioKetThuc.split(':');
        if (parts.length >= 2) {
          final h = int.tryParse(parts[0]);
          final m = int.tryParse(parts[1]);
          if (h != null && m != null) {
            final endDt = DateTime(now.year, now.month, now.day, h, m);
            if (now.isAfter(endDt)) return true;
          }
        }
      } else {
        final tenCa = (a['TenCa'] ?? '').toString().toLowerCase();
        if (tenCa.contains('sáng') && now.hour >= 12) return true;
        if (tenCa.contains('chiều') && now.hour >= 18) return true;
      }
    }

    return false;
  }

  Map<String, dynamic>? get _upcomingAppointment {
    for (final a in _appointments) {
      final st = (a['TrangThai'] ?? '').toString();
      if (['pending', 'confirmed', 'checked_in', 'examining', 'cho_ket_qua_xn', 'waiting_result'].contains(st) &&
          !_isAppointmentPassed(a)) {
        return a;
      }
    }
    return null;
  }

  int get _unreadNotifCount => _notifications.where((n) => n['trang_thai'] != 'da_doc').length;

  void _open(Widget page) {
    Navigator.push(context, MaterialPageRoute(builder: (_) => page)).then((_) {
      if (mounted) _loadData(silent: true);
    });
  }

  String _initials(String name) {
    final parts = name.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'BN';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
  }

  String _greetingByHour() {
    final h = DateTime.now().hour;
    if (h < 12) return 'Chào buổi sáng,';
    if (h < 18) return 'Chào buổi chiều,';
    return 'Chào buổi tối,';
  }

  (String, Color) _apptStatusInfo(String st) {
    switch (st) {
      case 'examining':
        return ('Đang khám', const Color(0xFF0F4C81));
      case 'checked_in':
        return ('Đã cấp STT', const Color(0xFF0D9488));
      case 'cho_ket_qua_xn':
      case 'waiting_result':
        return ('Chờ kết quả CLS', const Color(0xFFD97706));
      case 'confirmed':
        return ('Đã xác nhận', const Color(0xFF15803D));
      default:
        return ('Chờ khám', const Color(0xFF0284C7));
    }
  }

  Color _parseHexColor(String? hex, Color fallback) {
    if (hex == null || hex.isEmpty) return fallback;
    final clean = hex.replaceFirst('#', '');
    if (clean.length == 6) {
      final val = int.tryParse('FF$clean', radix: 16);
      if (val != null) return Color(val);
    }
    return fallback;
  }

  void _handleBannerTap(Map<String, dynamic> b) {
    final action = b['hanh_dong']?.toString() ?? 'dat_lich';
    if (action == 'bang_gia') {
      _open(const BangGiaDichVuView());
    } else if (action == 'goi_kham') {
      _open(const GoiKhamView());
    } else {
      _open(const DatLichKhamView());
    }
  }

  // ==================== TAB 1: TRANG CHỦ CAO CẤP ====================
  Widget _buildHomeTab() {
    final upcoming = _upcomingAppointment;

    final mainUtilities = [
      _QuickAction(
        icon: Icons.calendar_today_rounded,
        label: 'Lịch hẹn',
        color: const Color(0xFF0F4C81),
        onTap: () => _open(const LichKhamCuaToiView()),
      ),
      _QuickAction(
        icon: Icons.biotech_rounded,
        label: 'Kết quả CLS',
        color: const Color(0xFF0E7490),
        onTap: () => _open(const KetQuaClsView()),
      ),
      _QuickAction(
        icon: Icons.receipt_long_rounded,
        label: 'Hóa đơn',
        color: const Color(0xFF059669),
        onTap: () => _open(const HoaDonCuaToiView()),
      ),
      _QuickAction(
        icon: Icons.menu_book_rounded,
        label: 'Sổ khám',
        color: const Color(0xFF2563EB),
        onTap: () => _open(const SoKhamBenhView()),
      ),
      _QuickAction(
        icon: Icons.medication_rounded,
        label: 'Nhắc thuốc',
        color: const Color(0xFF0D9488),
        onTap: () => _open(const NhacUongThuocView()),
      ),
      _QuickAction(
        icon: Icons.local_hotel_rounded,
        label: 'Nội trú',
        color: const Color(0xFF0369A1),
        onTap: () => _open(const NoiTruCuaToiView()),
      ),
      _QuickAction(
        icon: Icons.chat_bubble_rounded,
        label: 'Hỏi Bác sĩ',
        color: const Color(0xFF0891B2),
        onTap: () => _open(const TuVanBacSiView()),
      ),
      _QuickAction(
        icon: Icons.payments_rounded,
        label: 'Bảng giá',
        color: const Color(0xFFD97706),
        onTap: () => _open(const BangGiaDichVuView()),
      ),
    ];

    final extraUtilities = [
      _QuickAction(
        icon: Icons.auto_awesome_rounded,
        label: 'Tra cứu AI',
        color: const Color(0xFF0A4D7C),
        onTap: () => _open(const AiTuVanView()),
      ),
      _QuickAction(
        icon: Icons.medical_information_rounded,
        label: 'Tra cứu bệnh',
        color: const Color(0xFF0F766E),
        onTap: () => _open(const TraCuuBenhView()),
      ),
      _QuickAction(
        icon: Icons.monitor_heart_rounded,
        label: 'Sức khỏe',
        color: const Color(0xFFDC2626),
        onTap: () => _open(const BieuDoSucKhoeView()),
      ),
      _QuickAction(
        icon: Icons.verified_user_rounded,
        label: 'Thẻ BHYT',
        color: const Color(0xFF0284C7),
        onTap: () => _open(const BhytGiayToView()),
      ),
      _QuickAction(
        icon: Icons.account_balance_wallet_rounded,
        label: 'Tạm ứng',
        color: const Color(0xFF15803D),
        onTap: () => _open(const HoanTienTamUngView()),
      ),
      _QuickAction(
        icon: Icons.people_rounded,
        label: 'Người thân',
        color: const Color(0xFF0F766E),
        onTap: () => _open(const HoSoNguoiThanView()),
      ),
      _QuickAction(
        icon: Icons.picture_as_pdf_rounded,
        label: 'Xuất PDF',
        color: const Color(0xFF475569),
        onTap: () => _open(const XuatTaiLieuPdfView()),
      ),
      _QuickAction(
        icon: Icons.confirmation_number_rounded,
        label: 'Hàng đợi',
        color: const Color(0xFFB45309),
        onTap: () => _open(const LiveQueueView()),
      ),
      _QuickAction(
        icon: Icons.star_rounded,
        label: 'Đánh giá',
        color: const Color(0xFFCA8A04),
        onTap: () => _open(const DanhGiaKhamView()),
      ),
      _QuickAction(
        icon: Icons.location_on_rounded,
        label: 'Chỉ đường',
        color: const Color(0xFF334155),
        onTap: () => HospitalMapHelper.openDirections(context),
      ),
    ];

    final visibleUtilities = _showAllServices ? [...mainUtilities, ...extraUtilities] : mainUtilities;

    return RefreshIndicator(
      onRefresh: _loadData,
      child: CustomScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        slivers: [
          // 1. Header cong sâu + Ánh sáng mềm + Thẻ định danh bệnh nhân + Thanh tìm kiếm nổi
          SliverToBoxAdapter(
            child: Stack(
              clipBehavior: Clip.none,
              children: [
                Container(
                  width: double.infinity,
                  clipBehavior: Clip.antiAlias,
                  decoration: const BoxDecoration(
                    gradient: LinearGradient(
                      colors: [Color(0xFF072E54), Color(0xFF0B557A), Color(0xFF0E7C94)],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    borderRadius: BorderRadius.vertical(bottom: Radius.circular(32)),
                  ),
                  child: Stack(
                    children: [
                      // Vòng sáng trang trí tinh tế
                      Positioned(
                        right: -46,
                        top: -36,
                        child: Container(
                          width: 170,
                          height: 170,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: Colors.white.withValues(alpha: 0.07),
                          ),
                        ),
                      ),
                      Positioned(
                        left: -30,
                        bottom: -50,
                        child: Container(
                          width: 140,
                          height: 140,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: const Color(0xFF38BDF8).withValues(alpha: 0.1),
                          ),
                        ),
                      ),
                      Padding(
                        padding: const EdgeInsets.fromLTRB(20, 16, 20, 56),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                ActorAvatarButton(
                                  size: 48,
                                  fallbackInitials: _initials(_displayName),
                                  accentColor: const Color(0xFF0A4D7C),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        _greetingByHour(),
                                        style: TextStyle(
                                          color: Colors.white.withValues(alpha: 0.78),
                                          fontSize: 12,
                                          fontWeight: FontWeight.w500,
                                        ),
                                      ),
                                      const SizedBox(height: 1),
                                      Text(
                                        _displayName,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 18.5,
                                          fontWeight: FontWeight.w800,
                                          letterSpacing: -0.3,
                                        ),
                                      ),
                                      if (_patientCode.isNotEmpty || _bloodGroup.isNotEmpty)
                                        Padding(
                                          padding: const EdgeInsets.only(top: 3),
                                          child: Container(
                                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                                            decoration: BoxDecoration(
                                              color: Colors.white.withValues(alpha: 0.15),
                                              borderRadius: BorderRadius.circular(20),
                                            ),
                                            child: Text(
                                              '${_patientCode.isNotEmpty ? _patientCode : 'MediCore'}${_bloodGroup.isNotEmpty ? '  •  Nhóm máu $_bloodGroup' : ''}',
                                              style: TextStyle(
                                                color: Colors.white.withValues(alpha: 0.92),
                                                fontSize: 10.5,
                                                fontWeight: FontWeight.w600,
                                              ),
                                            ),
                                          ),
                                        ),
                                    ],
                                  ),
                                ),
                                _glassHeaderBtn(
                                  icon: Icons.group_outlined,
                                  tooltip: 'Hồ sơ người thân',
                                  onTap: () => _open(const HoSoNguoiThanView()),
                                ),
                                const SizedBox(width: 8),
                                _glassHeaderBtn(
                                  icon: Icons.notifications_none_rounded,
                                  tooltip: 'Thông báo',
                                  badgeCount: _unreadNotifCount,
                                  onTap: () => _open(const ThongBaoView()),
                                ),
                              ],
                            ),
                            const SizedBox(height: 18),
                            // 2 nút CTA chính tinh xảo
                            Row(
                              children: [
                                Expanded(
                                  child: _heroCtaButton(
                                    icon: Icons.calendar_month_rounded,
                                    title: 'Đặt lịch khám',
                                    subtitle: 'Chọn BS & giờ',
                                    bgColor: Colors.white,
                                    fgColor: const Color(0xFF072E54),
                                    elevated: true,
                                    onTap: () {
                                      HapticFeedback.lightImpact();
                                      _open(const DatLichKhamView());
                                    },
                                  ),
                                ),
                                const SizedBox(width: 11),
                                Expanded(
                                  child: _heroCtaButton(
                                    icon: Icons.health_and_safety_rounded,
                                    title: 'Gói khám',
                                    subtitle: 'Khám tổng quát',
                                    bgColor: Colors.white.withValues(alpha: 0.14),
                                    fgColor: Colors.white,
                                    borderColor: Colors.white.withValues(alpha: 0.28),
                                    onTap: () {
                                      HapticFeedback.lightImpact();
                                      _open(const GoiKhamView());
                                    },
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                // Thanh tìm kiếm nổi (floating pill card — Tìm kiếm thông minh toàn ứng dụng)
                Positioned(
                  left: 20,
                  right: 20,
                  bottom: -24,
                  child: GestureDetector(
                    onTap: () {
                      HapticFeedback.selectionClick();
                      _openGlobalSearchSheet([...mainUtilities, ...extraUtilities]);
                    },
                    child: Container(
                      height: 50,
                      padding: const EdgeInsets.symmetric(horizontal: 16),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(18),
                        boxShadow: [
                          BoxShadow(
                            color: const Color(0xFF072E54).withValues(alpha: 0.10),
                            blurRadius: 22,
                            offset: const Offset(0, 8),
                          ),
                        ],
                      ),
                      child: Row(
                        children: [
                          Container(
                            width: 30,
                            height: 30,
                            decoration: BoxDecoration(
                              color: const Color(0xFFEFF6FF),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: const Icon(Icons.search_rounded, color: Color(0xFF0F4C81), size: 18),
                          ),
                          const SizedBox(width: 11),
                          const Expanded(
                            child: Text(
                              'Tìm bác sĩ, chuyên khoa, dịch vụ...',
                              style: TextStyle(color: Color(0xFF64748B), fontSize: 13.5, fontWeight: FontWeight.w500),
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                            decoration: BoxDecoration(
                              color: const Color(0xFFF1F5F9),
                              borderRadius: BorderRadius.circular(8),
                            ),
                            child: const Text(
                              'Tìm nhanh',
                              style: TextStyle(
                                color: Color(0xFF0F4C81),
                                fontSize: 10.5,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),

          const SliverToBoxAdapter(child: SizedBox(height: 38)),

          // Banner cảnh báo mất kết nối mạng + nút Thử lại 1 chạm
          if (_networkOffline)
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 14),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFEF3C7),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: const Color(0xFFFCD34D)),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.wifi_off_rounded, size: 18, color: Color(0xFFB45309)),
                      const SizedBox(width: 10),
                      const Expanded(
                        child: Text(
                          'Kết nối mạng không ổn định. Đang hiển thị dữ liệu gần nhất.',
                          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF92400E)),
                        ),
                      ),
                      const SizedBox(width: 8),
                      TextButton(
                        onPressed: () {
                          HapticFeedback.selectionClick();
                          _loadData(silent: false);
                        },
                        style: TextButton.styleFrom(
                          backgroundColor: Colors.white,
                          foregroundColor: const Color(0xFFB45309),
                          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                          minimumSize: Size.zero,
                          tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                        ),
                        child: const Text('Thử lại', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800)),
                      ),
                    ],
                  ),
                ),
              ),
            ),

          // 1b. Khu vực nổi bật: Tra cứu bằng AI & Tra cứu Bệnh lý (ICD-10)
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(20, 0, 20, 16),
              child: _buildAiAndDiseaseSpotlight(),
            ),
          ),

          // 2. Thẻ Lịch hẹn Boarding-Pass cao cấp (hoặc Hướng dẫn sau khám / Quảng cáo đặt lịch)
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
              child: upcoming != null
                  ? _buildUpcomingTicket(upcoming)
                  : _buildPostVisitOrPromoCard(),
            ),
          ),

          // 3. Nhắc tái khám (nếu có)
          if (_followUps.isNotEmpty)
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 16),
                child: _buildFollowUpBanner(_followUps.first),
              ),
            ),

          // 4. Lưới Tiện ích khám chữa bệnh (icon squircle chuyển sắc mềm + bóng nhẹ)
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 20),
              child: Row(
                children: [
                  const Expanded(
                    child: Text(
                      'Tiện ích khám chữa bệnh',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A), letterSpacing: -0.2),
                    ),
                  ),
                  const SizedBox(width: 8),
                  GestureDetector(
                    onTap: () => setState(() => _showAllServices = !_showAllServices),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: const Color(0xFFE0EDF7),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        _showAllServices ? 'Thu gọn' : 'Tất cả (${mainUtilities.length + extraUtilities.length})',
                        style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF0F4C81)),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
          SliverPadding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 18),
            sliver: SliverGrid(
              gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                crossAxisCount: 4,
                mainAxisSpacing: 14,
                crossAxisSpacing: 8,
                childAspectRatio: 0.86,
              ),
              delegate: SliverChildBuilderDelegate(
                (_, i) => _buildTactileIconTile(visibleUtilities[i]),
                childCount: visibleUtilities.length,
              ),
            ),
          ),

          // 5. Chuyên khoa nổi bật (Horizontal pill chips hoặc Skeleton khi mới tải)
          if (_departments.isEmpty && _initialLoading)
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 2, 20, 20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(width: 140, height: 16, decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(8))),
                    const SizedBox(height: 10),
                    SizedBox(
                      height: 38,
                      child: ListView.separated(
                        scrollDirection: Axis.horizontal,
                        itemCount: 4,
                        separatorBuilder: (_, _) => const SizedBox(width: 8),
                        itemBuilder: (_, _) => Container(
                          width: 116,
                          decoration: BoxDecoration(
                            color: const Color(0xFFE2E8F0).withValues(alpha: 0.7),
                            borderRadius: BorderRadius.circular(20),
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          if (_departments.isNotEmpty) ...[
            const SliverToBoxAdapter(
              child: Padding(
                padding: EdgeInsets.fromLTRB(20, 2, 20, 10),
                child: Text(
                  'Chuyên khoa khám',
                  style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A), letterSpacing: -0.2),
                ),
              ),
            ),
            SliverToBoxAdapter(
              child: SizedBox(
                height: 40,
                child: ListView.separated(
                  padding: const EdgeInsets.symmetric(horizontal: 20),
                  scrollDirection: Axis.horizontal,
                  itemCount: _departments.take(10).length,
                  separatorBuilder: (_, _) => const SizedBox(width: 8),
                  itemBuilder: (_, idx) {
                    final dept = _departments[idx];
                    final deptId = int.tryParse(dept['MaKhoa']?.toString() ?? '');
                    final name = dept['TenKhoa']?.toString() ?? 'Chuyên khoa';
                    return Material(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(20),
                      child: InkWell(
                        onTap: () => _open(DatLichKhamView(initialKhoaId: deptId, initialKhoaName: name)),
                        borderRadius: BorderRadius.circular(20),
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 14),
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(Icons.local_hospital_outlined, size: 14, color: Color(0xFF0D9488)),
                              const SizedBox(width: 6),
                              Text(
                                name,
                                style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFF1E293B)),
                              ),
                            ],
                          ),
                        ),
                      ),
                    );
                  },
                ),
              ),
            ),
            const SliverToBoxAdapter(child: SizedBox(height: 20)),
          ],

          // 6. Đội ngũ Bác sĩ (Premium Profile Cards)
          if (_doctors.isNotEmpty) ...[
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 10),
                child: Row(
                  children: [
                    const Text(
                      'Đội ngũ Bác sĩ',
                      style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A), letterSpacing: -0.2),
                    ),
                    const Spacer(),
                    GestureDetector(
                      onTap: () => _open(const DatLichKhamView()),
                      child: const Text(
                        'Xem tất cả →',
                        style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: Color(0xFF0F4C81)),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            SliverToBoxAdapter(
              child: SizedBox(
                height: 186,
                child: ListView.separated(
                  padding: const EdgeInsets.symmetric(horizontal: 20),
                  scrollDirection: Axis.horizontal,
                  itemCount: _doctors.take(8).length,
                  separatorBuilder: (_, _) => const SizedBox(width: 12),
                  itemBuilder: (_, idx) => _buildDoctorCard(_doctors[idx], idx),
                ),
              ),
            ),
            const SliverToBoxAdapter(child: SizedBox(height: 22)),
          ],

          // 7. Banner Bệnh viện (bo góc lớn, ảnh rõ nét, bóng màu dịu)
          SliverToBoxAdapter(
            child: Column(
              children: [
                SizedBox(
                  height: 146,
                  child: PageView.builder(
                    controller: _bannerCtrl,
                    itemCount: _promoBanners.length,
                    onPageChanged: (i) => setState(() => _bannerIndex = i),
                    itemBuilder: (_, idx) => _buildBannerCard(_promoBanners[idx]),
                  ),
                ),
                if (_promoBanners.length > 1) ...[
                  const SizedBox(height: 10),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: List.generate(
                      _promoBanners.length,
                      (i) => AnimatedContainer(
                        duration: const Duration(milliseconds: 220),
                        margin: const EdgeInsets.symmetric(horizontal: 3),
                        width: _bannerIndex == i ? 22 : 6,
                        height: 6,
                        decoration: BoxDecoration(
                          color: _bannerIndex == i ? const Color(0xFF0F4C81) : const Color(0xFFCBD5E1),
                          borderRadius: BorderRadius.circular(3),
                        ),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),

          // 8. Cẩm nang sức khỏe (Editorial Cards)
          const SliverToBoxAdapter(
            child: Padding(
              padding: EdgeInsets.fromLTRB(20, 24, 20, 10),
              child: Text(
                'Cẩm nang sức khỏe',
                style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A), letterSpacing: -0.2),
              ),
            ),
          ),
          SliverPadding(
            padding: const EdgeInsets.fromLTRB(20, 0, 20, 30),
            sliver: SliverList(
              delegate: SliverChildBuilderDelegate(
                (_, i) => _buildNewsCard(_news[i]),
                childCount: _news.length,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildAiAndDiseaseSpotlight() {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF072E54), Color(0xFF0B557A)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF072E54).withValues(alpha: 0.16),
            blurRadius: 16,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: const Color(0xFF38BDF8).withValues(alpha: 0.22),
                  borderRadius: BorderRadius.circular(20),
                  border: Border.all(
                      color: const Color(0xFF7DD3FC).withValues(alpha: 0.5)),
                ),
                child: const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.auto_awesome_rounded,
                        size: 13, color: Color(0xFFBAE6FD)),
                    SizedBox(width: 4),
                    Text(
                      'NỔI BẬT • HỖ TRỢ ĐẶT KHÁM',
                      style: TextStyle(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFFE0F2FE),
                        letterSpacing: 0.4,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: _spotlightActionCard(
                  icon: Icons.auto_awesome_rounded,
                  title: 'Tra cứu bằng AI',
                  subtitle: 'Gợi ý khoa & tự xếp BS',
                  badge: 'AI 24/7',
                  bg: Colors.white,
                  fg: const Color(0xFF072E54),
                  accent: const Color(0xFF0A4D7C),
                  onTap: () => _open(const AiTuVanView()),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _spotlightActionCard(
                  icon: Icons.medical_information_rounded,
                  title: 'Tra cứu Bệnh',
                  subtitle: 'Mã ICD, triệu chứng',
                  badge: 'ICD-10',
                  bg: const Color(0xFF0E7C94),
                  fg: Colors.white,
                  accent: const Color(0xFFCCFBF1),
                  onTap: () => _open(const TraCuuBenhView()),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _spotlightActionCard({
    required IconData icon,
    required String title,
    required String subtitle,
    required String badge,
    required Color bg,
    required Color fg,
    required Color accent,
    required VoidCallback onTap,
  }) {
    final isLight = bg == Colors.white;
    return Material(
      color: bg,
      borderRadius: BorderRadius.circular(14),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(11),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    width: 30,
                    height: 30,
                    decoration: BoxDecoration(
                      color: isLight
                          ? const Color(0xFFE0F2FE)
                          : Colors.white.withValues(alpha: 0.18),
                      borderRadius: BorderRadius.circular(9),
                    ),
                    child: Icon(icon, size: 17, color: isLight ? accent : fg),
                  ),
                  const Spacer(),
                  Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                    decoration: BoxDecoration(
                      color: isLight
                          ? const Color(0xFF0A4D7C)
                          : Colors.white.withValues(alpha: 0.22),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      badge,
                      style: const TextStyle(
                        fontSize: 9.5,
                        fontWeight: FontWeight.w800,
                        color: Colors.white,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                title,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 13.5,
                  fontWeight: FontWeight.w800,
                  color: fg,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                subtitle,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w500,
                  color: isLight ? const Color(0xFF475569) : Colors.white70,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildPostVisitOrPromoCard() {
    final recent = _appointments.cast<Map<String, dynamic>?>().firstWhere(
          (a) =>
              a != null &&
              (a['TrangThai'] == 'completed' || a['TrangThai'] == 'cho_ket_qua_xn'),
          orElse: () => null,
        );
    if (recent == null) {
      return _buildBookingPromoCard(hasPastOrCompleted: _appointments.isNotEmpty);
    }

    final maLk = int.tryParse(recent['MaLichKham']?.toString() ?? '');
    final isCls = recent['TrangThai'] == 'cho_ket_qua_xn';
    final bs = recent['TenBacSi']?.toString() ?? 'Bác sĩ';
    final phong = recent['TenPhong']?.toString() ?? 'Phòng khám';

    return Column(
      children: [
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: isCls ? const Color(0xFFF0F9FF) : const Color(0xFFECFDF5),
            borderRadius: BorderRadius.circular(20),
            border: Border.all(
              color: isCls ? const Color(0xFF7DD3FC) : const Color(0xFF6EE7B7),
            ),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Icon(
                    isCls ? Icons.biotech_rounded : Icons.directions_walk_rounded,
                    color: isCls ? const Color(0xFF0369A1) : const Color(0xFF047857),
                    size: 20,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      isCls
                          ? 'Đang chờ Cận lâm sàng (#LK$maLk)'
                          : 'Đã khám xong • Việc cần làm tiếp (#LK$maLk)',
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                        color: isCls ? const Color(0xFF0369A1) : const Color(0xFF065F46),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                isCls
                    ? 'Vui lòng thanh toán chỉ định CLS (nếu có), đến Phòng Xét nghiệm / CĐHA thực hiện rồi quay lại $phong (BS. $bs) đọc kết quả.'
                    : 'Bác sĩ $bs đã hoàn tất khám. Bấm xem chi tiết để biết quầy nhận thuốc, hướng dẫn tiếp theo và số tiền cần thanh toán (đã trừ cọc nếu có).',
                style: const TextStyle(fontSize: 12.5, height: 1.4, color: Color(0xFF1E293B)),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: FilledButton.icon(
                      onPressed: () {
                        if (maLk != null) {
                          _open(KetQuaKhamChiTietView(maLichKham: maLk));
                        } else {
                          _open(const KetQuaKhamChiTietView());
                        }
                      },
                      icon: const Icon(Icons.assignment_rounded, size: 16),
                      label: const Text('Xem hướng dẫn & KQ', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800)),
                      style: FilledButton.styleFrom(
                        backgroundColor: isCls ? const Color(0xFF0369A1) : const Color(0xFF059669),
                        padding: const EdgeInsets.symmetric(vertical: 10),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  OutlinedButton.icon(
                    onPressed: () => _open(const HoaDonCuaToiView()),
                    icon: const Icon(Icons.receipt_long_rounded, size: 16),
                    label: const Text('Hóa đơn', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: const Color(0xFF0F4C81),
                      side: const BorderSide(color: Color(0xFFCBD5E1)),
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        _buildBookingPromoCard(hasPastOrCompleted: true),
      ],
    );
  }

  Widget _glassHeaderBtn({
    required IconData icon,
    required String tooltip,
    required VoidCallback onTap,
    int badgeCount = 0,
  }) {
    return Tooltip(
      message: tooltip,
      child: Material(
        color: Colors.white.withValues(alpha: 0.16),
        borderRadius: BorderRadius.circular(14),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(14),
          child: SizedBox(
            width: 40,
            height: 40,
            child: Stack(
              alignment: Alignment.center,
              children: [
                Icon(icon, color: Colors.white, size: 21),
                if (badgeCount > 0)
                  Positioned(
                    right: 6,
                    top: 6,
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 1),
                      decoration: BoxDecoration(
                        color: const Color(0xFFEF4444),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        badgeCount > 9 ? '9+' : '$badgeCount',
                        style: const TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.w800),
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _heroCtaButton({
    required IconData icon,
    required String title,
    required String subtitle,
    required Color bgColor,
    required Color fgColor,
    Color? borderColor,
    bool elevated = false,
    required VoidCallback onTap,
  }) {
    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(16),
        boxShadow: elevated
            ? [
                BoxShadow(
                  color: const Color(0xFF072E54).withValues(alpha: 0.22),
                  blurRadius: 14,
                  offset: const Offset(0, 6),
                ),
              ]
            : null,
      ),
      child: Material(
        color: bgColor,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: borderColor != null ? BorderSide(color: borderColor) : BorderSide.none,
        ),
        child: InkWell(
          onTap: onTap,
          borderRadius: BorderRadius.circular(16),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
            child: Row(
              children: [
                Container(
                  width: 36,
                  height: 36,
                  decoration: BoxDecoration(
                    color: fgColor.withValues(alpha: bgColor == Colors.white ? 0.1 : 0.18),
                    borderRadius: BorderRadius.circular(11),
                  ),
                  child: Icon(icon, color: fgColor, size: 19),
                ),
                const SizedBox(width: 9),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        title,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(color: fgColor, fontWeight: FontWeight.w800, fontSize: 13),
                      ),
                      Text(
                        subtitle,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(color: fgColor.withValues(alpha: 0.78), fontSize: 10.5),
                      ),
                    ],
                  ),
                ),
                Icon(Icons.chevron_right_rounded, color: fgColor.withValues(alpha: 0.65), size: 18),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildTactileIconTile(_QuickAction item) {
    return InkWell(
      onTap: item.onTap,
      borderRadius: BorderRadius.circular(18),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Container(
            width: 54,
            height: 54,
            padding: const EdgeInsets.all(4),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              boxShadow: [
                BoxShadow(
                  color: item.color.withValues(alpha: 0.11),
                  blurRadius: 12,
                  offset: const Offset(0, 5),
                ),
              ],
            ),
            child: Container(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [
                    item.color.withValues(alpha: 0.15),
                    item.color.withValues(alpha: 0.05),
                  ],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(14),
              ),
              child: Icon(item.icon, color: item.color, size: 24),
            ),
          ),
          const SizedBox(height: 7),
          Text(
            item.label,
            textAlign: TextAlign.center,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w700,
              color: Color(0xFF1E293B),
              height: 1.2,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildBookingPromoCard({required bool hasPastOrCompleted}) {
    return Container(
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF072E54), Color(0xFF0A4D7C), Color(0xFF0E7C94)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(22),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF072E54).withValues(alpha: 0.18),
            blurRadius: 22,
            offset: const Offset(0, 10),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Stack(
        children: [
          Positioned(
            top: -28,
            right: -24,
            child: Container(
              width: 120,
              height: 120,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white.withValues(alpha: 0.08),
              ),
            ),
          ),
          Positioned(
            bottom: -36,
            left: -20,
            child: Container(
              width: 96,
              height: 96,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: Colors.white.withValues(alpha: 0.06),
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(18),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: const Color(0xFF14B8A6).withValues(alpha: 0.24),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(color: const Color(0xFF5EEAD4).withValues(alpha: 0.45)),
                      ),
                      child: const Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(Icons.auto_awesome_rounded, size: 12, color: Color(0xFF99F6E4)),
                          SizedBox(width: 5),
                          Text(
                            'ĐẶT LỊCH KHÁM ONLINE',
                            style: TextStyle(
                              color: Color(0xFFCCFBF1),
                              fontSize: 10.5,
                              fontWeight: FontWeight.w800,
                              letterSpacing: 0.6,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const Spacer(),
                    Container(
                      width: 38,
                      height: 38,
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Icon(Icons.calendar_month_rounded, color: Colors.white, size: 20),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Text(
                  hasPastOrCompleted
                      ? 'Sẵn sàng cho lần khám tiếp theo?'
                      : 'Đặt lịch khám nhanh — Không chờ đợi',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 17.5,
                    fontWeight: FontWeight.w800,
                    letterSpacing: -0.2,
                  ),
                ),
                const SizedBox(height: 5),
                Text(
                  hasPastOrCompleted
                      ? 'Chủ động tái khám, chọn bác sĩ chuyên khoa & khung giờ phù hợp để nhận số thứ tự ưu tiên.'
                      : 'Chọn bác sĩ chuyên khoa, khung giờ linh hoạt & nhận ngay số thứ tự khám.',
                  style: TextStyle(
                    color: Colors.white.withValues(alpha: 0.84),
                    fontSize: 12.5,
                    height: 1.45,
                  ),
                ),
                const SizedBox(height: 12),
                Wrap(
                  spacing: 8,
                  runSpacing: 6,
                  children: [
                    _promoMiniTag(Icons.flash_on_rounded, 'Ưu tiên tiếp đón'),
                    _promoMiniTag(Icons.medical_services_rounded, 'Đa chuyên khoa'),
                  ],
                ),
                const SizedBox(height: 14),
                Row(
                  children: [
                    Expanded(
                      flex: 3,
                      child: ElevatedButton.icon(
                        onPressed: () => _open(const DatLichKhamView()),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.white,
                          foregroundColor: const Color(0xFF072E54),
                          elevation: 0,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(13)),
                        ),
                        icon: const Icon(Icons.add_circle_outline_rounded, size: 17),
                        label: const Text(
                          'Đặt lịch ngay',
                          style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      flex: 2,
                      child: OutlinedButton(
                        onPressed: () => _open(const GoiKhamView()),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: Colors.white,
                          side: BorderSide(color: Colors.white.withValues(alpha: 0.42)),
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(13)),
                        ),
                        child: const Text(
                          'Gói khám',
                          style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700),
                        ),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _promoMiniTag(IconData icon, String label) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 12, color: const Color(0xFF5EEAD4)),
          const SizedBox(width: 4),
          Text(
            label,
            style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w600),
          ),
        ],
      ),
    );
  }

  Widget _buildUpcomingTicket(Map<String, dynamic> appt) {
    final (stLabel, stColor) = _apptStatusInfo((appt['TrangThai'] ?? '').toString());
    final maLk = appt['MaLichKham']?.toString() ?? '';
    final stt = appt['SoThuTu']?.toString() ?? '';
    final bs = appt['TenBacSi']?.toString() ?? 'Bác sĩ trực';
    final khoa = appt['TenKhoa']?.toString() ?? '';
    final ngay = appt['Ngay']?.toString() ?? '';
    final ca = appt['TenCa']?.toString() ?? '';

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF072E54).withValues(alpha: 0.07),
            blurRadius: 20,
            offset: const Offset(0, 8),
          ),
        ],
      ),
      clipBehavior: Clip.antiAlias,
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            decoration: BoxDecoration(
              gradient: LinearGradient(
                colors: [stColor.withValues(alpha: 0.12), stColor.withValues(alpha: 0.04)],
              ),
            ),
            child: Row(
              children: [
                Container(
                  width: 8,
                  height: 8,
                  decoration: BoxDecoration(color: stColor, shape: BoxShape.circle),
                ),
                const SizedBox(width: 7),
                Text(stLabel, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: stColor)),
                const SizedBox(width: 8),
                Text(
                  '• Lịch #$maLk${stt.isNotEmpty ? ' (STT $stt)' : ''}',
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF475569)),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    ngay,
                    style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: Color(0xFF334155)),
                  ),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
            child: Column(
              children: [
                Row(
                  children: [
                    Container(
                      width: 46,
                      height: 46,
                      decoration: BoxDecoration(
                        gradient: const LinearGradient(
                          colors: [Color(0xFF0F4C81), Color(0xFF0E7490)],
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                        ),
                        borderRadius: BorderRadius.circular(15),
                      ),
                      alignment: Alignment.center,
                      child: Text(
                        _initials(bs),
                        style: const TextStyle(fontWeight: FontWeight.w800, color: Colors.white, fontSize: 15),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'BS. $bs',
                            style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                          ),
                          const SizedBox(height: 3),
                          Wrap(
                            spacing: 8,
                            runSpacing: 4,
                            children: [
                              if (khoa.isNotEmpty)
                                Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const Icon(Icons.local_hospital_outlined, size: 13, color: Color(0xFF64748B)),
                                    const SizedBox(width: 3),
                                    Text(khoa, style: const TextStyle(fontSize: 12, color: Color(0xFF64748B))),
                                  ],
                                ),
                              if (ca.isNotEmpty)
                                Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    const Icon(Icons.schedule_rounded, size: 13, color: Color(0xFF0D9488)),
                                    const SizedBox(width: 3),
                                    Text(ca, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF0D9488))),
                                  ],
                                ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 12),
                  child: Divider(height: 1, color: Color(0xFFE2E8F0)),
                ),
                _buildLiveQueueStatusStrip(appt),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: () {
                          final docId = int.tryParse(appt['MaBacSi']?.toString() ?? '');
                          if (docId != null) {
                            _loadQueue(docId);
                          }
                          setState(() => _tabIndex = 1);
                        },
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFF0F4C81),
                          padding: const EdgeInsets.symmetric(vertical: 11),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        icon: const Icon(Icons.confirmation_number_rounded, size: 17),
                        label: const Text(
                          'Theo dõi hàng đợi',
                          style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () => _open(const LichKhamCuaToiView()),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: const Color(0xFF0F4C81),
                          side: const BorderSide(color: Color(0xFFCBD5E1)),
                          padding: const EdgeInsets.symmetric(vertical: 11),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        child: const Text('Chi tiết lịch', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                      ),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildLiveQueueStatusStrip(Map<String, dynamic> appt) {
    final trangThai = (appt['TrangThai'] ?? '').toString();
    final myStt = int.tryParse(appt['SoThuTu']?.toString() ?? '');
    final maLk = int.tryParse(appt['MaLichKham']?.toString() ?? '');

    final dangKham = _upcomingQueueData?['dang_kham'] is Map
        ? Map<String, dynamic>.from(_upcomingQueueData!['dang_kham'] as Map)
        : null;
    final currentStt = int.tryParse(dangKham?['SoThuTu']?.toString() ?? '');

    final waitingRaw = _upcomingQueueData?['danh_sach_cho'];
    final waitingList = waitingRaw is List
        ? waitingRaw.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList()
        : <Map<String, dynamic>>[];

    int? aheadCount;
    int? etaMinutes;
    if (maLk != null && waitingList.isNotEmpty) {
      final idx = waitingList.indexWhere((w) => int.tryParse(w['MaLichKham']?.toString() ?? '') == maLk);
      if (idx >= 0) {
        aheadCount = idx;
        etaMinutes = int.tryParse(waitingList[idx]['uoc_tinh_cho_phut']?.toString() ?? '');
      }
    }
    if (aheadCount == null && myStt != null && currentStt != null) {
      final diff = myStt - currentStt - 1;
      if (diff >= 0) aheadCount = diff;
    }

    String turnText;
    Color turnColor;
    Color turnBg;
    if (trangThai == 'examining') {
      turnText = 'Đang tới lượt bạn!';
      turnColor = const Color(0xFF047857);
      turnBg = const Color(0xFFECFDF5);
    } else if (aheadCount == 0) {
      turnText = 'Chuẩn bị tới lượt bạn!';
      turnColor = const Color(0xFFB45309);
      turnBg = const Color(0xFFFFFBEB);
    } else if (aheadCount != null && aheadCount <= 2) {
      turnText = 'Sắp tới lượt (còn $aheadCount người)';
      turnColor = const Color(0xFFB45309);
      turnBg = const Color(0xFFFFFBEB);
    } else if (aheadCount != null) {
      turnText = etaMinutes != null
          ? 'Còn $aheadCount người trước bạn (~${etaMinutes}p)'
          : 'Còn $aheadCount người trước bạn';
      turnColor = const Color(0xFF0F4C81);
      turnBg = const Color(0xFFEFF6FF);
    } else {
      turnText = 'Chờ bác sĩ gọi số';
      turnColor = const Color(0xFF475569);
      turnBg = const Color(0xFFF1F5F9);
    }

    return Container(
      padding: const EdgeInsets.all(11),
      decoration: BoxDecoration(
        color: const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Số của bạn',
                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      myStt != null ? '#$myStt' : 'Chưa có',
                      style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w900, color: Color(0xFF0F4C81)),
                    ),
                  ],
                ),
              ),
              Container(width: 1, height: 32, color: const Color(0xFFE2E8F0)),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.only(left: 12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Đang khám số',
                        style: TextStyle(fontSize: 11, fontWeight: FontWeight.w600, color: Color(0xFF64748B)),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        currentStt != null ? '#$currentStt' : 'Chưa gọi',
                        style: TextStyle(
                          fontSize: 19,
                          fontWeight: FontWeight.w900,
                          color: currentStt != null ? const Color(0xFF0D9488) : const Color(0xFF64748B),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
            decoration: BoxDecoration(
              color: turnBg,
              borderRadius: BorderRadius.circular(9),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Icon(Icons.notifications_active_rounded, size: 14, color: turnColor),
                const SizedBox(width: 6),
                Flexible(
                  child: Text(
                    turnText,
                    style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: turnColor),
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildDoctorCard(Map<String, dynamic> doc, int idx) {
    final full = '${doc['ho'] ?? ''} ${doc['ten'] ?? ''}'.trim();
    final name = full.isNotEmpty ? 'BS. $full' : 'Bác sĩ #${doc['MaBacSi']}';
    final khoa = doc['TenKhoa']?.toString() ??
        (doc['khoa'] is Map ? doc['khoa']['TenKhoa']?.toString() ?? '' : 'Đa khoa');
    const palettes = [
      [Color(0xFF0F4C81), Color(0xFF0E7490)],
      [Color(0xFF0D9488), Color(0xFF059669)],
      [Color(0xFF1D4ED8), Color(0xFF0284C7)],
      [Color(0xFF0369A1), Color(0xFF0F766E)],
    ];
    final grad = palettes[idx % palettes.length];

    final docId = int.tryParse(doc['MaBacSi']?.toString() ?? '');

    return GestureDetector(
      onTap: () => _open(DatLichKhamView(
        initialKhoaName: khoa,
        initialBacSiId: docId,
        initialBacSiName: full.isNotEmpty ? full : null,
      )),
      child: Container(
        width: 158,
        clipBehavior: Clip.antiAlias,
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(20),
          boxShadow: [
            BoxShadow(
              color: const Color(0xFF0F172A).withValues(alpha: 0.06),
              blurRadius: 14,
              offset: const Offset(0, 5),
            ),
          ],
        ),
        child: Column(
          children: [
            // Dải màu nhẹ trên đầu thẻ bác sĩ
            Container(
              height: 36,
              decoration: BoxDecoration(
                gradient: LinearGradient(colors: [grad[0].withValues(alpha: 0.14), grad[1].withValues(alpha: 0.06)]),
              ),
              padding: const EdgeInsets.symmetric(horizontal: 10),
              child: const Row(
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  Icon(Icons.star_rounded, size: 14, color: Color(0xFFF59E0B)),
                  SizedBox(width: 2),
                  Text('4.9', style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF334155))),
                ],
              ),
            ),
            Transform.translate(
              offset: const Offset(0, -18),
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 12),
                child: Column(
                  children: [
                    Stack(
                      clipBehavior: Clip.none,
                      children: [
                        Container(
                          width: 52,
                          height: 52,
                          decoration: BoxDecoration(
                            gradient: LinearGradient(colors: grad, begin: Alignment.topLeft, end: Alignment.bottomRight),
                            shape: BoxShape.circle,
                            border: Border.all(color: Colors.white, width: 3),
                          ),
                          alignment: Alignment.center,
                          child: Text(
                            _initials(full),
                            style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800, fontSize: 15),
                          ),
                        ),
                        Positioned(
                          right: -1,
                          bottom: -1,
                          child: Container(
                            width: 18,
                            height: 18,
                            decoration: BoxDecoration(
                              color: const Color(0xFF10B981),
                              shape: BoxShape.circle,
                              border: Border.all(color: Colors.white, width: 2),
                            ),
                            child: const Icon(Icons.check, size: 10, color: Colors.white),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Text(
                      name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      khoa,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontSize: 11, color: Color(0xFF64748B)),
                    ),
                    const SizedBox(height: 10),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.symmetric(vertical: 6.5),
                      decoration: BoxDecoration(
                        color: const Color(0xFF0F4C81),
                        borderRadius: BorderRadius.circular(11),
                      ),
                      alignment: Alignment.center,
                      child: const Text(
                        'Đặt lịch khám',
                        style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Colors.white),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFollowUpBanner(Map<String, dynamic> f) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: const Color(0xFFECFDF5),
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xFFA7F3D0)),
      ),
      child: Row(
        children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: const Color(0xFF059669).withValues(alpha: 0.15),
              borderRadius: BorderRadius.circular(13),
            ),
            child: const Icon(Icons.event_repeat_rounded, color: Color(0xFF059669), size: 21),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Nhắc tái khám: ${f['ngay_tai_kham'] ?? ''}',
                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Color(0xFF065F46)),
                ),
                Text(
                  'BS. ${f['TenBacSi'] ?? ''}${f['ChanDoan'] != null ? ' • ${f['ChanDoan']}' : ''}',
                  style: const TextStyle(fontSize: 12, color: Color(0xFF047857)),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          FilledButton(
            onPressed: () => _open(const DatLichKhamView()),
            style: FilledButton.styleFrom(
              backgroundColor: const Color(0xFF059669),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              minimumSize: Size.zero,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
            ),
            child: const Text('Đặt lịch', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
          ),
        ],
      ),
    );
  }

  Widget _buildBannerCard(Map<String, dynamic> b) {
    final bg = _parseHexColor(b['mau_nen']?.toString(), const Color(0xFF0B4F78));
    final rawPath = b['hinh_anh']?.toString() ?? '';
    final normalizedPath = rawPath.startsWith('/images/banners/')
        ? rawPath.replaceFirst('/images/banners/', '/banners/file/')
        : rawPath;
    final imgUrl = normalizedPath.isEmpty
        ? ''
        : (normalizedPath.startsWith('http') ? normalizedPath : '${ApiConfig.baseUrl}$normalizedPath');

    return GestureDetector(
      onTap: () => _handleBannerTap(b),
      child: Container(
        margin: const EdgeInsets.only(right: 12),
        clipBehavior: Clip.antiAlias,
        decoration: BoxDecoration(
          color: bg,
          borderRadius: BorderRadius.circular(22),
          boxShadow: [
            BoxShadow(
              color: bg.withValues(alpha: 0.24),
              blurRadius: 16,
              offset: const Offset(0, 6),
            ),
          ],
        ),
        child: Stack(
          fit: StackFit.expand,
          children: [
            if (imgUrl.isNotEmpty)
              RepaintBoundary(
                child: Image.network(
                  imgUrl,
                  fit: BoxFit.cover,
                  cacheWidth: 960,
                  gaplessPlayback: true,
                  errorBuilder: (_, _, _) => const SizedBox.shrink(),
                ),
              ),
            Container(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  colors: [bg.withValues(alpha: 0.94), bg.withValues(alpha: 0.42)],
                  begin: Alignment.centerLeft,
                  end: Alignment.centerRight,
                ),
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  if ((b['tag']?.toString() ?? '').isNotEmpty)
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.22),
                        borderRadius: BorderRadius.circular(20),
                      ),
                      child: Text(
                        b['tag'].toString(),
                        style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.w800, letterSpacing: 0.3),
                      ),
                    ),
                  const SizedBox(height: 8),
                  Text(
                    b['tieu_de']?.toString() ?? '',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    b['mo_ta']?.toString() ?? '',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(color: Colors.white.withValues(alpha: 0.92), fontSize: 12, height: 1.3),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildNewsCard(Map<String, dynamic> n) {
    final c = (n['color'] as Color?) ?? const Color(0xFF0F4C81);
    final ic = (n['icon'] as IconData?) ?? Icons.menu_book_rounded;
    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0F172A).withValues(alpha: 0.045),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        borderRadius: BorderRadius.circular(20),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => Navigator.push(
            context,
            MaterialPageRoute(
              builder: (_) => NewsDetailView(
                tieuDe: n['tieuDe'].toString(),
                moTa: n['moTa'].toString(),
              ),
            ),
          ),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 50,
                  height: 50,
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [c.withValues(alpha: 0.16), c.withValues(alpha: 0.06)],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    borderRadius: BorderRadius.circular(15),
                  ),
                  child: Icon(ic, color: c, size: 24),
                ),
                const SizedBox(width: 13),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Text(
                            (n['tag']?.toString() ?? '').toUpperCase(),
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.w800,
                              color: c,
                              letterSpacing: 0.4,
                            ),
                          ),
                          if ((n['readTime']?.toString() ?? '').isNotEmpty) ...[
                            const Text('  •  ', style: TextStyle(fontSize: 10, color: Color(0xFF94A3B8))),
                            Text(
                              n['readTime'].toString(),
                              style: const TextStyle(fontSize: 10.5, color: Color(0xFF94A3B8), fontWeight: FontWeight.w600),
                            ),
                          ],
                        ],
                      ),
                      const SizedBox(height: 3),
                      Text(
                        n['tieuDe']?.toString() ?? '',
                        style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: Color(0xFF0F172A), height: 1.3),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 3),
                      Text(
                        n['moTa']?.toString() ?? '',
                        style: const TextStyle(fontSize: 12, color: Color(0xFF64748B), height: 1.35),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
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

  // ==================== TAB 2: SỐ THỨ TỰ PHÒNG KHÁM ====================
  Widget _buildQueueTab() {
    return LiveQueueView(embedded: true, initialDoctorId: _selectedDoctorId);
  }

  // ==================== TAB 3: THÔNG BÁO ====================
  Widget _buildNotificationsTab() {
    return ThongBaoView(
      embedded: true,
      refreshTick: _notifRefreshTick,
      onUnreadChanged: () => _loadData(silent: true),
    );
  }

  // ==================== TAB 4: TÀI KHOẢN ====================
  Widget _buildAccountTab() {
    return ListView(
      padding: const EdgeInsets.all(20),
      children: [
        Container(
          padding: const EdgeInsets.all(18),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [Color(0xFF072E54), Color(0xFF0E7C94)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            borderRadius: BorderRadius.circular(22),
          ),
          child: Row(
            children: [
              ActorAvatarButton(
                size: 56,
                fallbackInitials: _initials(_displayName),
                accentColor: const Color(0xFF0A4D7C),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(_displayName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 17, color: Colors.white)),
                    const SizedBox(height: 2),
                    Text(widget.email, style: TextStyle(fontSize: 12.5, color: Colors.white.withValues(alpha: 0.85))),
                    const SizedBox(height: 6),
                    GestureDetector(
                      onTap: () => ActorAvatarButton.openAvatarPickerSheet(
                        context,
                        onSuccess: (_) {},
                      ),
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.16),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: const Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(Icons.camera_alt_rounded, size: 12, color: Colors.white),
                            SizedBox(width: 5),
                            Text(
                              'Cập nhật ảnh đại diện',
                              style: TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        Material(
          color: Colors.white,
          borderRadius: BorderRadius.circular(20),
          clipBehavior: Clip.antiAlias,
          child: Column(
            children: [
              ListTile(
                leading: const Icon(Icons.group_outlined, color: AppColors.primary),
                title: const Text('Hồ sơ Bệnh nhân & Người thân'),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => _open(const HoSoNguoiThanView()),
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.edit_outlined, color: AppColors.primary),
                title: const Text('Chỉnh sửa thông tin cá nhân'),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => _open(const EditProfileView()),
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.lock_reset_rounded, color: Color(0xFF0D9488)),
                title: const Text('Đổi mật khẩu'),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => _open(const ChangePasswordView()),
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.system_update_rounded, color: AppColors.primary),
                title: const Text('Phiên bản ứng dụng'),
                subtitle: Text(
                  'Hiện tại: ${AppUpdateService.versionLabel}',
                  style: const TextStyle(fontSize: 12, color: Color(0xFF64748B)),
                ),
                trailing: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: const Color(0xFFE0F2FE),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: const Text(
                    'Kiểm tra',
                    style: TextStyle(
                      color: Color(0xFF0A4D7C),
                      fontSize: 11.5,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                onTap: () {
                  HapticFeedback.selectionClick();
                  AppUpdateService.checkForUpdate(
                    forceCheck: true,
                    showUpToDateToast: true,
                  );
                },
              ),
              const Divider(height: 1),
              ListTile(
                leading: const Icon(Icons.logout_rounded, color: Colors.red),
                title: const Text('Đăng xuất', style: TextStyle(color: Colors.red, fontWeight: FontWeight.w700)),
                onTap: _logout,
              ),
            ],
          ),
        ),
      ],
    );
  }

  /// Tìm kiếm thông minh toàn ứng dụng: Chuyên khoa, Bác sĩ, Tiện ích nhanh & Bảng giá.
  Future<void> _openGlobalSearchSheet(List<_QuickAction> allUtilities) async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => _GlobalSearchSheet(
        allUtilities: allUtilities,
        departments: _departments,
        doctors: _doctors,
        initialsBuilder: _initials,
        onOpenPage: _open,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final pages = [
      _buildHomeTab(),
      _buildQueueTab(),
      _buildNotificationsTab(),
      _buildAccountTab(),
    ];

    final scaffold = Scaffold(
      backgroundColor: const Color(0xFFF3F6FA),
      body: SafeArea(child: IndexedStack(index: _tabIndex, children: pages)),
      bottomNavigationBar: Container(
        decoration: BoxDecoration(
          color: Colors.white,
          boxShadow: [
            BoxShadow(
              color: const Color(0xFF072E54).withValues(alpha: 0.08),
              blurRadius: 18,
              offset: const Offset(0, -4),
            ),
          ],
        ),
        child: BottomNavigationBar(
          currentIndex: _tabIndex,
          onTap: (i) {
            HapticFeedback.selectionClick();
            setState(() {
              _tabIndex = i;
              if (i == 2) _notifRefreshTick++;
            });
          },
          type: BottomNavigationBarType.fixed,
          backgroundColor: Colors.white,
          elevation: 0,
          selectedItemColor: const Color(0xFF0F4C81),
          unselectedItemColor: const Color(0xFF94A3B8),
          selectedLabelStyle: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700),
          unselectedLabelStyle: const TextStyle(fontSize: 11, fontWeight: FontWeight.w500),
          items: [
            const BottomNavigationBarItem(
              icon: Icon(Icons.home_outlined),
              activeIcon: Icon(Icons.home_rounded),
              label: 'Trang chủ',
            ),
            const BottomNavigationBarItem(
              icon: Icon(Icons.confirmation_number_outlined),
              activeIcon: Icon(Icons.confirmation_number_rounded),
              label: 'Số thứ tự',
            ),
            BottomNavigationBarItem(
              icon: Badge(
                isLabelVisible: _unreadNotifCount > 0,
                label: Text('$_unreadNotifCount'),
                child: const Icon(Icons.notifications_outlined),
              ),
              activeIcon: Badge(
                isLabelVisible: _unreadNotifCount > 0,
                label: Text('$_unreadNotifCount'),
                child: const Icon(Icons.notifications_rounded),
              ),
              label: 'Thông báo',
            ),
            const BottomNavigationBarItem(
              icon: Icon(Icons.person_outline_rounded),
              activeIcon: Icon(Icons.person_rounded),
              label: 'Tài khoản',
            ),
          ],
        ),
      ),
    );

    return LayoutBuilder(
      builder: (context, constraints) {
        if (constraints.maxWidth > 540) {
          return Container(
            color: const Color(0xFFE6EDF5),
            alignment: Alignment.center,
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: DecoratedBox(
                decoration: BoxDecoration(
                  boxShadow: [
                    BoxShadow(
                      color: const Color(0xFF0F172A).withValues(alpha: 0.14),
                      blurRadius: 36,
                      offset: const Offset(0, 12),
                    ),
                  ],
                ),
                child: scaffold,
              ),
            ),
          );
        }
        return scaffold;
      },
    );
  }
}

class _GlobalSearchSheet extends StatefulWidget {
  final List<_QuickAction> allUtilities;
  final List<Map<String, dynamic>> departments;
  final List<Map<String, dynamic>> doctors;
  final String Function(String) initialsBuilder;
  final void Function(Widget) onOpenPage;

  const _GlobalSearchSheet({
    required this.allUtilities,
    required this.departments,
    required this.doctors,
    required this.initialsBuilder,
    required this.onOpenPage,
  });

  @override
  State<_GlobalSearchSheet> createState() => _GlobalSearchSheetState();
}

class _GlobalSearchSheetState extends State<_GlobalSearchSheet> {
  final TextEditingController _searchCtrl = TextEditingController();
  String _query = '';

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final q = _query.trim().toLowerCase();

    final matchedDepts = widget.departments.where((d) {
      if (q.isEmpty) return true;
      final name = (d['TenKhoa'] ?? d['ten_khoa'] ?? '').toString().toLowerCase();
      final desc = (d['MoTa'] ?? d['mo_ta'] ?? '').toString().toLowerCase();
      return name.contains(q) || desc.contains(q);
    }).take(q.isEmpty ? 4 : 6).toList();

    final matchedDocs = widget.doctors.where((d) {
      if (q.isEmpty) return true;
      final fullName = '${d['ho'] ?? ''} ${d['ten'] ?? ''} ${d['HoTen'] ?? ''}'.toLowerCase();
      final spec = (d['ChuyenKhoa'] ?? d['TenKhoa'] ?? '').toString().toLowerCase();
      return fullName.contains(q) || spec.contains(q);
    }).take(q.isEmpty ? 4 : 6).toList();

    final matchedUtils = widget.allUtilities.where((u) {
      if (q.isEmpty) return true;
      return u.label.toLowerCase().contains(q);
    }).take(q.isEmpty ? 8 : 10).toList();

    return Center(
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 440),
        child: Container(
          height: MediaQuery.of(context).size.height * 0.82,
          decoration: const BoxDecoration(
            color: Color(0xFFF8FAFC),
            borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
          ),
          child: Column(
            children: [
              const SizedBox(height: 10),
              Container(
                width: 42,
                height: 4,
                decoration: BoxDecoration(
                  color: const Color(0xFFCBD5E1),
                  borderRadius: BorderRadius.circular(4),
                ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 14, 16, 10),
                child: Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _searchCtrl,
                        autofocus: true,
                        onChanged: (v) => setState(() => _query = v),
                        decoration: InputDecoration(
                          hintText: 'Nhập tên bác sĩ, chuyên khoa, xét nghiệm...',
                          hintStyle: const TextStyle(fontSize: 13.5, color: Color(0xFF94A3B8)),
                          prefixIcon: const Icon(Icons.search_rounded, color: Color(0xFF0A4D7C)),
                          suffixIcon: _query.isNotEmpty
                              ? IconButton(
                                  icon: const Icon(Icons.close_rounded, size: 18),
                                  onPressed: () {
                                    _searchCtrl.clear();
                                    setState(() => _query = '');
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
                          focusedBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(14),
                            borderSide: const BorderSide(color: Color(0xFF0A4D7C), width: 1.5),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 6),
                    TextButton(
                      onPressed: () => Navigator.pop(context),
                      child: const Text(
                        'Đóng',
                        style: TextStyle(fontWeight: FontWeight.w700, color: Color(0xFF475569)),
                      ),
                    ),
                  ],
                ),
              ),
              Expanded(
                child: ListView(
                  padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                  children: [
                    if (matchedUtils.isNotEmpty) ...[
                      const Text(
                        'Tiện ích nhanh',
                        style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Color(0xFF475569)),
                      ),
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 8,
                        runSpacing: 8,
                        children: matchedUtils.map((u) {
                          return ActionChip(
                            avatar: Icon(u.icon, size: 16, color: u.color),
                            label: Text(
                              u.label,
                              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600),
                            ),
                            backgroundColor: Colors.white,
                            side: const BorderSide(color: Color(0xFFE2E8F0)),
                            onPressed: () {
                              Navigator.pop(context);
                              u.onTap();
                            },
                          );
                        }).toList(),
                      ),
                      const SizedBox(height: 16),
                    ],
                    if (matchedDepts.isNotEmpty) ...[
                      const Text(
                        'Chuyên khoa (chạm để đặt lịch ngay)',
                        style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Color(0xFF475569)),
                      ),
                      const SizedBox(height: 8),
                      ...matchedDepts.map((d) {
                        final id = int.tryParse('${d['MaKhoa'] ?? d['id'] ?? ''}');
                        final name = (d['TenKhoa'] ?? d['ten_khoa'] ?? 'Chuyên khoa').toString();
                        return Card(
                          margin: const EdgeInsets.only(bottom: 8),
                          elevation: 0,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                            side: const BorderSide(color: Color(0xFFE2E8F0)),
                          ),
                          child: ListTile(
                            dense: true,
                            leading: Container(
                              padding: const EdgeInsets.all(8),
                              decoration: BoxDecoration(
                                color: const Color(0xFFE0F2FE),
                                borderRadius: BorderRadius.circular(10),
                              ),
                              child: const Icon(Icons.local_hospital_rounded, size: 18, color: Color(0xFF0A4D7C)),
                            ),
                            title: Text(name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
                            trailing: const Icon(Icons.arrow_forward_ios_rounded, size: 13, color: Color(0xFF94A3B8)),
                            onTap: () {
                              Navigator.pop(context);
                              widget.onOpenPage(DatLichKhamView(initialKhoaId: id, initialKhoaName: name));
                            },
                          ),
                        );
                      }),
                      const SizedBox(height: 10),
                    ],
                    if (matchedDocs.isNotEmpty) ...[
                      const Text(
                        'Bác sĩ chuyên khoa',
                        style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: Color(0xFF475569)),
                      ),
                      const SizedBox(height: 8),
                      ...matchedDocs.map((d) {
                        final bsId = int.tryParse('${d['MaBacSi'] ?? d['id'] ?? ''}');
                        final khoaId = int.tryParse('${d['MaKhoa'] ?? ''}');
                        final fullName = ('${d['ho'] ?? ''} ${d['ten'] ?? ''}').trim().isNotEmpty
                            ? ('${d['ho'] ?? ''} ${d['ten'] ?? ''}').trim()
                            : (d['HoTen'] ?? 'Bác sĩ').toString();
                        final spec = (d['ChuyenKhoa'] ?? d['TenKhoa'] ?? 'Đa khoa').toString();
                        return Card(
                          margin: const EdgeInsets.only(bottom: 8),
                          elevation: 0,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(14),
                            side: const BorderSide(color: Color(0xFFE2E8F0)),
                          ),
                          child: ListTile(
                            dense: true,
                            leading: CircleAvatar(
                              radius: 18,
                              backgroundColor: const Color(0xFFCCFBF1),
                              child: Text(
                                widget.initialsBuilder(fullName),
                                style: const TextStyle(
                                  color: Color(0xFF0F766E),
                                  fontWeight: FontWeight.w800,
                                  fontSize: 12,
                                ),
                              ),
                            ),
                            title: Text('BS. $fullName', style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
                            subtitle: Text(spec, style: const TextStyle(fontSize: 11.5, color: Color(0xFF64748B))),
                            trailing: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                              decoration: BoxDecoration(
                                color: const Color(0xFF0A4D7C),
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: const Text(
                                'Đặt lịch',
                                style: TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700),
                              ),
                            ),
                            onTap: () {
                              Navigator.pop(context);
                              widget.onOpenPage(
                                DatLichKhamView(
                                  initialKhoaId: khoaId,
                                  initialBacSiId: bsId,
                                  initialBacSiName: fullName,
                                ),
                              );
                            },
                          ),
                        );
                      }),
                      const SizedBox(height: 10),
                    ],
                    Card(
                      elevation: 0,
                      color: const Color(0xFFEFF6FF),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(14),
                        side: const BorderSide(color: Color(0xFFBFDBFE)),
                      ),
                      child: ListTile(
                        dense: true,
                        leading: const Icon(Icons.payments_rounded, color: Color(0xFF0A4D7C)),
                        title: const Text(
                          'Xem toàn bộ Bảng giá dịch vụ & Xét nghiệm',
                          style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13, color: Color(0xFF0A4D7C)),
                        ),
                        trailing: const Icon(Icons.arrow_forward_rounded, size: 16, color: Color(0xFF0A4D7C)),
                        onTap: () {
                          Navigator.pop(context);
                          widget.onOpenPage(const BangGiaDichVuView());
                        },
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
