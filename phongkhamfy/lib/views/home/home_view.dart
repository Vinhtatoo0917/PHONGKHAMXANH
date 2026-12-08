import 'dart:async';
import 'package:flutter/material.dart';
import '../../config/api_config.dart';
import '../../controllers/auth_controller.dart';
import '../../helpers/map_helper.dart';
import '../../services/app_notification_service.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/qr_code_box.dart';
import '../auth/login_view.dart';
import '../patient/ai_tu_van_view.dart';
import '../patient/bang_gia_dich_vu_view.dart';
import '../patient/bhyt_giay_to_view.dart';
import '../patient/bieu_do_suc_khoe_view.dart';
import '../patient/change_password_view.dart';
import '../patient/danh_gia_kham_view.dart';
import '../patient/dat_lich_kham_view.dart';
import '../patient/edit_profile_view.dart';
import '../patient/giao_thuoc_view.dart';
import '../patient/goi_kham_view.dart';
import '../patient/ho_so_nguoi_than_view.dart';
import '../patient/hoa_don_cua_toi_view.dart';
import '../patient/hoan_tien_tam_ung_view.dart';
import '../patient/ket_qua_cls_view.dart';
import '../patient/lich_kham_cua_toi_view.dart';
import '../patient/live_queue_view.dart';
import '../patient/nhac_uong_thuoc_view.dart';
import '../patient/noi_tru_cua_toi_view.dart';
import '../patient/so_kham_benh_view.dart';
import '../patient/tu_van_bac_si_view.dart';
import '../patient/video_call_kham_view.dart';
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
  bool _loading = true;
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

  @override
  void initState() {
    super.initState();
    _displayName = _cleanName(widget.tenNguoiDung);
    WidgetsBinding.instance.addObserver(this);
    HospitalApiService.onSessionExpired = _handleSessionExpired;
    AppNotificationService.initPlatformNotifications();
    _loadData();
    _rtTimer = Timer.periodic(const Duration(seconds: 12), (_) {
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
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.'),
        backgroundColor: Colors.orange,
      ),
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

  Future<void> _loadData({bool silent = false}) async {
    if (!silent) setState(() => _loading = true);
    try {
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
      final docs = List<Map<String, dynamic>>.from(results[3]['data'] ?? []);
      final depts = List<Map<String, dynamic>>.from(results[6]['data'] ?? []);
      final apiBanners = results[4]['success'] == true && results[4]['data'] is List
          ? List<Map<String, dynamic>>.from(
              (results[4]['data'] as List).map((e) => Map<String, dynamic>.from(e as Map)),
            )
          : <Map<String, dynamic>>[];
      final notifs = List<Map<String, dynamic>>.from(results[1]['data'] ?? []);
      final profiles = List<Map<String, dynamic>>.from(results[5]['data'] ?? []);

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
        _displayName = resolvedName;
        _patientCode = pCode;
        _bloodGroup = bGroup;
        _appointments = List<Map<String, dynamic>>.from(results[0]['data'] ?? []);
        _notifications = notifs;
        _followUps = List<Map<String, dynamic>>.from(results[2]['data'] ?? []);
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
        _loading = false;
      });
      AppNotificationService.notifyIfNew(
        context,
        notifs,
        onOpenNotifications: () => setState(() => _tabIndex = 2),
      );
    } catch (_) {
      if (mounted && !silent) setState(() => _loading = false);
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

  Future<void> _logout() async {
    await _authService.dangXuat();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const ManHinhDangNhap()),
      (_) => false,
    );
  }

  Map<String, dynamic>? get _upcomingAppointment {
    for (final a in _appointments) {
      final st = (a['TrangThai'] ?? '').toString();
      if (['pending', 'confirmed', 'checked_in', 'examining', 'cho_ket_qua_xn', 'waiting_result'].contains(st)) {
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
        return ('Đã Check-in', const Color(0xFF0D9488));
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

  void _showQrSheet(Map<String, dynamic> appt) {
    final maLk = appt['MaLichKham']?.toString() ?? '';
    final qrData = appt['MaQR']?.toString() ?? 'MEDICORE:LK:$maLk';
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(28))),
      builder: (ctx) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(24, 14, 24, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: 42,
                height: 4,
                margin: const EdgeInsets.only(bottom: 18),
                decoration: BoxDecoration(color: const Color(0xFFE2E8F0), borderRadius: BorderRadius.circular(2)),
              ),
              Text('Mã QR Check-in #$maLk', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
              const SizedBox(height: 16),
              QrCodeBox(data: qrData, size: 196),
              const SizedBox(height: 12),
              SelectableText(
                qrData,
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.primary),
              ),
              const SizedBox(height: 6),
              Text(
                'BS. ${appt['TenBacSi'] ?? ''} • ${appt['Ngay'] ?? ''}',
                style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: Color(0xFF475569)),
              ),
              const SizedBox(height: 18),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: () => Navigator.pop(ctx),
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    padding: const EdgeInsets.symmetric(vertical: 13),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                  ),
                  child: const Text('Đóng', style: TextStyle(fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ),
      ),
    );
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
        icon: Icons.local_shipping_rounded,
        label: 'Giao thuốc',
        color: const Color(0xFFEA580C),
        onTap: () => _open(const GiaoThuocView()),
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
        icon: Icons.videocam_rounded,
        label: 'Khám Video',
        color: const Color(0xFF1D4ED8),
        onTap: () => _open(const VideoCallKhamView()),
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
        icon: Icons.medical_information_rounded,
        label: 'Tra triệu chứng',
        color: const Color(0xFF0E7490),
        onTap: () => _open(const AiTuVanView()),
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
                                GestureDetector(
                                  onTap: () => setState(() => _tabIndex = 3),
                                  child: Container(
                                    width: 48,
                                    height: 48,
                                    decoration: BoxDecoration(
                                      gradient: LinearGradient(
                                        colors: [
                                          Colors.white.withValues(alpha: 0.28),
                                          Colors.white.withValues(alpha: 0.12),
                                        ],
                                        begin: Alignment.topLeft,
                                        end: Alignment.bottomRight,
                                      ),
                                      shape: BoxShape.circle,
                                      border: Border.all(color: Colors.white.withValues(alpha: 0.55), width: 1.5),
                                    ),
                                    alignment: Alignment.center,
                                    child: Text(
                                      _initials(_displayName),
                                      style: const TextStyle(
                                        color: Colors.white,
                                        fontWeight: FontWeight.w800,
                                        fontSize: 16,
                                      ),
                                    ),
                                  ),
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
                                    subtitle: 'Chọn BS & khung giờ',
                                    bgColor: Colors.white,
                                    fgColor: const Color(0xFF072E54),
                                    elevated: true,
                                    onTap: () => _open(const DatLichKhamView()),
                                  ),
                                ),
                                const SizedBox(width: 11),
                                Expanded(
                                  child: _heroCtaButton(
                                    icon: Icons.health_and_safety_rounded,
                                    title: 'Gói khám',
                                    subtitle: 'Tổng quát & tầm soát',
                                    bgColor: Colors.white.withValues(alpha: 0.14),
                                    fgColor: Colors.white,
                                    borderColor: Colors.white.withValues(alpha: 0.28),
                                    onTap: () => _open(const GoiKhamView()),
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
                // Thanh tìm kiếm nổi (floating pill card)
                Positioned(
                  left: 20,
                  right: 20,
                  bottom: -24,
                  child: GestureDetector(
                    onTap: () => _open(const BangGiaDichVuView()),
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
                              'Tìm chuyên khoa, xét nghiệm, bảng giá...',
                              style: TextStyle(color: Color(0xFF64748B), fontSize: 13.5, fontWeight: FontWeight.w500),
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          const Icon(Icons.arrow_forward_ios_rounded, color: Color(0xFF94A3B8), size: 13),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),

          const SliverToBoxAdapter(child: SizedBox(height: 38)),

          // 2. Thẻ Lịch hẹn Boarding-Pass cao cấp
          if (upcoming != null)
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 0, 20, 18),
                child: _buildUpcomingTicket(upcoming),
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
                  const Text(
                    'Tiện ích khám chữa bệnh',
                    style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: Color(0xFF0F172A), letterSpacing: -0.2),
                  ),
                  const Spacer(),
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

          // 5. Chuyên khoa nổi bật (Horizontal pill chips)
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
                Row(
                  children: [
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: () => _showQrSheet(appt),
                        style: FilledButton.styleFrom(
                          backgroundColor: const Color(0xFF0F4C81),
                          padding: const EdgeInsets.symmetric(vertical: 11),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                        icon: const Icon(Icons.qr_code_2_rounded, size: 17),
                        label: const Text('Mã QR Check-in', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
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
              Image.network(
                imgUrl,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => const SizedBox.shrink(),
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
    return RefreshIndicator(
      onRefresh: _loadData,
      child: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          Row(
            children: [
              const Expanded(
                child: Text(
                  'Thông báo',
                  style: TextStyle(fontSize: 20, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                ),
              ),
              if (_unreadNotifCount > 0)
                TextButton(
                  onPressed: () async {
                    await HospitalApiService.post('/thong-bao/doc-tat-ca');
                    _loadData(silent: true);
                  },
                  child: const Text('Đọc tất cả'),
                ),
            ],
          ),
          const SizedBox(height: 10),
          if (_loading)
            const Center(child: Padding(padding: EdgeInsets.all(32), child: CircularProgressIndicator()))
          else if (_notifications.isEmpty)
            Container(
              padding: const EdgeInsets.all(36),
              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(20)),
              child: const Column(
                children: [
                  Icon(Icons.notifications_none_rounded, size: 42, color: Color(0xFF94A3B8)),
                  SizedBox(height: 8),
                  Text('Hiện chưa có thông báo mới.', style: TextStyle(color: Color(0xFF64748B))),
                ],
              ),
            )
          else
            ..._notifications.map((n) {
              final isRead = n['trang_thai'] == 'da_doc';
              final urgent = n['la_khan_cap'] == 1 || n['la_khan_cap'] == true;
              return Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: Material(
                  color: isRead ? Colors.white : const Color(0xFFF0F9FF),
                  borderRadius: BorderRadius.circular(16),
                  clipBehavior: Clip.antiAlias,
                  child: ListTile(
                    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                    leading: CircleAvatar(
                      backgroundColor: (urgent ? Colors.red : AppColors.primary).withValues(alpha: 0.12),
                      child: Icon(
                        urgent ? Icons.warning_amber_rounded : Icons.notifications_outlined,
                        color: urgent ? Colors.red : AppColors.primary,
                        size: 20,
                      ),
                    ),
                    title: Text(
                      n['tieu_de']?.toString() ?? 'Thông báo',
                      style: TextStyle(
                        fontSize: 13.5,
                        fontWeight: isRead ? FontWeight.w600 : FontWeight.w800,
                        color: const Color(0xFF0F172A),
                      ),
                    ),
                    subtitle: Padding(
                      padding: const EdgeInsets.only(top: 3),
                      child: Text(n['noi_dung']?.toString() ?? '', style: const TextStyle(fontSize: 12.5, color: Color(0xFF475569))),
                    ),
                    onTap: isRead
                        ? null
                        : () async {
                            await HospitalApiService.post('/thong-bao/${n['id']}/da-doc');
                            _loadData(silent: true);
                          },
                  ),
                ),
              );
            }),
        ],
      ),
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
              CircleAvatar(
                radius: 28,
                backgroundColor: Colors.white.withValues(alpha: 0.22),
                foregroundColor: Colors.white,
                child: Text(_initials(_displayName), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18)),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(_displayName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 17, color: Colors.white)),
                    const SizedBox(height: 2),
                    Text(widget.email, style: TextStyle(fontSize: 12.5, color: Colors.white.withValues(alpha: 0.85))),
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
          onTap: (i) => setState(() => _tabIndex = i),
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
