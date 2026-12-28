import 'dart:async';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';
import 'ho_so_nguoi_than_view.dart';
import 'lich_kham_cua_toi_view.dart';
import 'live_queue_view.dart';
import 'vnpay_payment_view.dart';

class DatLichKhamView extends StatefulWidget {
  final int? initialKhoaId;
  final String? initialKhoaName;
  final int? initialBacSiId;
  final String? initialBacSiName;
  final List<int>? initialServiceIds;

  const DatLichKhamView({
    super.key,
    this.initialKhoaId,
    this.initialKhoaName,
    this.initialBacSiId,
    this.initialBacSiName,
    this.initialServiceIds,
  });

  @override
  State<DatLichKhamView> createState() => _DatLichKhamViewState();
}

class _DatLichKhamViewState extends State<DatLichKhamView> {
  static const _navyDark = Color(0xFF072E54);
  static const _navyMid = Color(0xFF0B557A);
  static const _tealBright = Color(0xFF0E7C94);
  static const _brandBlue = Color(0xFF0F4C81);
  static const _surfaceBg = Color(0xFFF3F6FA);
  static const _inkPrimary = Color(0xFF0F172A);
  static const _inkMuted = Color(0xFF64748B);
  static const _emerald = Color(0xFF059669);

  static const _priorityOptions = <Map<String, String>>[
    {'key': '', 'label': 'Không ưu tiên'},
    {'key': 'nguoi_cao_tuoi', 'label': 'Người cao tuổi (≥60)'},
    {'key': 'phu_nu_mang_thai', 'label': 'Phụ nữ mang thai'},
    {'key': 'tre_em_duoi_6', 'label': 'Trẻ em < 6 tuổi'},
    {'key': 'nguoi_khuyet_tat', 'label': 'Người khuyết tật'},
    {'key': 'co_cong', 'label': 'Người có công'},
  ];

  static const _quickSymptoms = <String>[
    'Khám sức khỏe tổng quát',
    'Đau đầu, chóng mặt',
    'Sốt, ho, đau họng',
    'Đau bụng, rối loạn tiêu hóa',
    'Đo huyết áp, tức ngực',
    'Tái khám lấy thuốc định kỳ',
    'Ngứa, nổi mẩn dị ứng da',
  ];

  final DateFormat _apiFmt = DateFormat('yyyy-MM-dd');
  final NumberFormat _moneyFmt = NumberFormat.currency(locale: 'vi_VN', symbol: 'đ');

  late final List<DateTime> _days;
  late DateTime _selectedDay;

  int _step = 0; // 0: Hồ sơ & Khoa, 1: Ngày & Bác sĩ & Giờ, 2: Dịch vụ & Triệu chứng, 3: Xác nhận

  bool _loadingInit = true;
  bool _loadingSchedules = false;
  bool _loadingSlots = false;
  bool _lockingSlot = false;
  bool _submitting = false;
  bool _scheduleHasAnyOnlineSlots = false;
  String? _slotsError;

  List<Map<String, dynamic>> _khoas = [];
  List<Map<String, dynamic>> _services = [];
  List<Map<String, dynamic>> _schedules = [];
  List<Map<String, dynamic>> _slots = [];
  List<Map<String, dynamic>> _familyProfiles = [];
  Map<String, dynamic> _policy = {};

  // Form selections
  int? _selectedPatientId;
  int? _selectedKhoaId;
  int? _filterBacSiId;
  String? _filterBacSiName;
  String _loaiKham = 'moi'; // 'moi' | 'tai_kham'
  String _doiTuongUuTien = '';
  bool _suDungBhyt = false;
  String _shiftFilter = 'all'; // 'all' | 'sang' | 'chieu'
  String _khoaQuery = '';
  String _doctorQuery = '';
  String _serviceQuery = '';

  final Set<int> _selectedServiceIds = {};
  Map<String, dynamic>? _selectedSchedule;
  Map<String, dynamic>? _selectedSlot;

  final _lyDoKhamCtrl = TextEditingController();
  final _diUngCtrl = TextEditingController();
  final _scrollCtrl = ScrollController();

  Timer? _lockTimer;
  Timer? _realtimeSlotTimer;
  int _lockSecondsLeft = 0;

  @override
  void initState() {
    super.initState();
    final now = DateTime.now();
    _selectedDay = DateTime(now.year, now.month, now.day);
    _days = List.generate(30, (i) => _selectedDay.add(Duration(days: i)));
    _filterBacSiId = widget.initialBacSiId;
    _filterBacSiName = widget.initialBacSiName;
    _initLoad();
    _realtimeSlotTimer = Timer.periodic(const Duration(seconds: 8), (_) => _refreshSlotsSilently());
  }

  @override
  void dispose() {
    _unlockCurrentSlot(updateState: false);
    _realtimeSlotTimer?.cancel();
    _lyDoKhamCtrl.dispose();
    _diUngCtrl.dispose();
    _scrollCtrl.dispose();
    super.dispose();
  }

  Map<String, dynamic>? get _selectedProfile {
    if (_familyProfiles.isEmpty) return null;
    for (final p in _familyProfiles) {
      if (int.tryParse(p['MaBenhNhan']?.toString() ?? '') == _selectedPatientId) {
        return p;
      }
    }
    return _familyProfiles.first;
  }

  String _suggestPriorityForProfile(Map<String, dynamic>? p) {
    final raw = p?['ngaysinh']?.toString() ?? '';
    if (raw.length < 4) return '';
    final dt = DateTime.tryParse(raw.length >= 10 ? raw.substring(0, 10) : raw);
    if (dt == null) return '';
    final now = DateTime.now();
    int age = now.year - dt.year;
    if (now.month < dt.month || (now.month == dt.month && now.day < dt.day)) age--;
    if (age >= 60) return 'nguoi_cao_tuoi';
    if (age >= 0 && age < 6) return 'tre_em';
    return '';
  }

  String _profileFullName(Map<String, dynamic>? p) {
    if (p == null) return 'Bệnh nhân';
    final name = '${p['ho'] ?? ''} ${p['ten'] ?? ''}'.trim();
    return name.isNotEmpty ? name : 'Bệnh nhân #${p['MaBenhNhan'] ?? ''}';
  }

  String _initials(String name) {
    final parts = name.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) return 'BN';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
  }

  void _unlockCurrentSlot({bool updateState = true}) {
    _lockTimer?.cancel();
    _lockTimer = null;
    final oldId = _selectedSlot?['id'] as int?;
    if (oldId != null) {
      HospitalApiService.post('/lich-kham/slots/$oldId/unlock', {
        if (_selectedPatientId != null) 'ma_benh_nhan': _selectedPatientId,
      }).catchError((_) => <String, dynamic>{});
    }
    if (updateState && mounted) {
      setState(() {
        _selectedSlot = null;
        _lockSecondsLeft = 0;
      });
    } else {
      _selectedSlot = null;
      _lockSecondsLeft = 0;
    }
  }

  Future<void> _refreshSlotsSilently() async {
    if (!mounted || _selectedSchedule == null || _submitting || _loadingSlots) return;
    try {
      final id = _selectedSchedule!['MaLichLamViec'];
      final res = await HospitalApiService.get('/lich-kham/slots/$id?kenh=online');
      if (!mounted || _selectedSchedule?['MaLichLamViec'] != id) return;
      final all = List<Map<String, dynamic>>.from(res['data'] ?? []);
      setState(() {
        _scheduleHasAnyOnlineSlots = all.isNotEmpty;
        _slots = all.where((s) => s['trang_thai'] == 'trong' || s['id'] == _selectedSlot?['id']).toList();
      });
    } catch (_) {}
  }

  Future<void> _selectAndLockSlot(Map<String, dynamic> sl) async {
    final newId = sl['id'] as int?;
    final oldId = _selectedSlot?['id'] as int?;
    if (newId == null || newId == oldId) return;

    if (oldId != null) {
      HospitalApiService.post('/lich-kham/slots/$oldId/unlock', {
        if (_selectedPatientId != null) 'ma_benh_nhan': _selectedPatientId,
      }).catchError((_) => <String, dynamic>{});
    }

    final targetLlv = _selectedSchedule?['MaLichLamViec'];
    setState(() => _lockingSlot = true);
    try {
      final lockRes = await HospitalApiService.post('/lich-kham/slots/$newId/lock', {
        if (_selectedPatientId != null) 'ma_benh_nhan': _selectedPatientId,
      });
      if (!mounted) return;
      if (_selectedSchedule?['MaLichLamViec'] != targetLlv) {
        HospitalApiService.post('/lich-kham/slots/$newId/unlock', {
          if (_selectedPatientId != null) 'ma_benh_nhan': _selectedPatientId,
        }).catchError((_) => <String, dynamic>{});
        return;
      }
      if (lockRes['success'] != true) {
        _showSnack(lockRes['message']?.toString() ?? 'Khung giờ này vừa có người chọn, vui lòng chọn giờ khác', isError: true);
        if (_selectedSchedule != null) _loadSlots(_selectedSchedule!);
        return;
      }
    } catch (e) {
      if (!mounted) return;
      _showSnack('Không thể giữ khung giờ: $e', isError: true);
      return;
    } finally {
      if (mounted) setState(() => _lockingSlot = false);
    }

    _lockTimer?.cancel();
    setState(() {
      _selectedSlot = sl;
      _lockSecondsLeft = 600;
    });
    _lockTimer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted) {
        t.cancel();
        return;
      }
      if (_lockSecondsLeft <= 1) {
        t.cancel();
        setState(() {
          _lockSecondsLeft = 0;
          _selectedSlot = null;
        });
        _showSnack('Đã hết thời gian giữ chỗ 10 phút, vui lòng chọn lại khung giờ.', isWarning: true);
        if (_selectedSchedule != null) _loadSlots(_selectedSchedule!);
      } else {
        setState(() => _lockSecondsLeft--);
      }
    });
  }

  String _fmtCountdown(int sec) {
    final m = (sec ~/ 60).toString().padLeft(2, '0');
    final s = (sec % 60).toString().padLeft(2, '0');
    return '$m:$s';
  }

  Future<void> _initLoad() async {
    setState(() => _loadingInit = true);
    try {
      final results = await Future.wait<dynamic>([
        HospitalApiService.get('/danh-muc/khoa'),
        HospitalApiService.get('/danh-muc/dich-vu'),
        HospitalApiService.get('/chinh-sach-dat-lich').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/benhnhan/ho-so').catchError((_) => <String, dynamic>{}),
      ]);
      if (!mounted) return;

      final profiles = List<Map<String, dynamic>>.from(results[3]['data'] ?? []);
      int? defaultBn;
      Map<String, dynamic>? defaultProfile;
      for (final p in profiles) {
        if (p['la_mac_dinh'] == 1 || p['la_mac_dinh'] == true) {
          defaultBn = int.tryParse(p['MaBenhNhan']?.toString() ?? '');
          defaultProfile = p;
          break;
        }
      }
      if (defaultBn == null && profiles.isNotEmpty) {
        defaultProfile = profiles.first;
        defaultBn = int.tryParse(defaultProfile['MaBenhNhan']?.toString() ?? '');
      }

      final khoasList = List<Map<String, dynamic>>.from(results[0]['data'] ?? []);
      final servicesList = List<Map<String, dynamic>>.from(results[1]['data'] ?? []);
      int? preselectedKhoaId = widget.initialKhoaId;
      if (preselectedKhoaId == null && widget.initialKhoaName != null && widget.initialKhoaName!.trim().isNotEmpty) {
        final target = widget.initialKhoaName!.trim().toLowerCase();
        for (final k in khoasList) {
          final name = (k['TenKhoa']?.toString() ?? '').toLowerCase();
          if (name == target || name.contains(target) || target.contains(name)) {
            preselectedKhoaId = int.tryParse(k['MaKhoa']?.toString() ?? '');
            break;
          }
        }
      }

      final hasBhyt = (defaultProfile?['BHYT']?.toString().trim() ?? '').isNotEmpty;

      setState(() {
        _khoas = khoasList;
        _services = servicesList;
        _policy = results[2]['data'] is Map
            ? Map<String, dynamic>.from(results[2]['data'] as Map)
            : <String, dynamic>{};
        _familyProfiles = profiles;
        _selectedPatientId = defaultBn;
        _suDungBhyt = hasBhyt;
        if (_doiTuongUuTien.isEmpty) {
          _doiTuongUuTien = _suggestPriorityForProfile(_selectedProfile);
        }
        if (preselectedKhoaId != null) {
          _selectedKhoaId = preselectedKhoaId;
        }
        if (widget.initialServiceIds != null && widget.initialServiceIds!.isNotEmpty) {
          _selectedServiceIds.addAll(widget.initialServiceIds!);
        }
        _loadingInit = false;
      });
      await _loadSchedules();
    } catch (e) {
      if (mounted) {
        setState(() => _loadingInit = false);
        _showSnack('Không thể tải dữ liệu đặt lịch: $e', isError: true);
      }
    }
  }

  Future<void> _reloadProfiles() async {
    try {
      final res = await HospitalApiService.get('/benhnhan/ho-so');
      if (!mounted) return;
      final profiles = List<Map<String, dynamic>>.from(res['data'] ?? []);
      setState(() {
        _familyProfiles = profiles;
        if (_selectedPatientId == null && profiles.isNotEmpty) {
          _selectedPatientId = int.tryParse(profiles.first['MaBenhNhan']?.toString() ?? '');
        }
      });
    } catch (_) {}
  }

  Future<void> _loadSchedules() async {
    _unlockCurrentSlot(updateState: false);
    setState(() {
      _loadingSchedules = true;
      _selectedSchedule = null;
      _selectedSlot = null;
      _lockSecondsLeft = 0;
      _slots = [];
      _slotsError = null;
      _scheduleHasAnyOnlineSlots = false;
    });
    try {
      final from = _apiFmt.format(_days.first);
      final to = _apiFmt.format(_days.last);
      final qKhoa = _selectedKhoaId != null ? '&ma_khoa=$_selectedKhoaId' : '';
      final qBs = _filterBacSiId != null ? '&ma_bac_si=$_filterBacSiId' : '';
      final res = await HospitalApiService.get('/lich-kham/available?ngay_bat_dau=$from&ngay_ket_thuc=$to$qKhoa$qBs');
      if (!mounted) return;
      final list = List<Map<String, dynamic>>.from(res['data'] ?? []);

      // Tự động nhảy tới ngày gần nhất có lịch trống nếu ngày đang chọn chưa có lịch
      DateTime nextSelectedDay = _selectedDay;
      final currentStr = _apiFmt.format(_selectedDay);
      final hasOnCurrent = list.any((s) => s['Ngay'] == currentStr);
      if (!hasOnCurrent && list.isNotEmpty) {
        for (final d in _days) {
          final ds = _apiFmt.format(d);
          if (list.any((s) => s['Ngay'] == ds)) {
            nextSelectedDay = d;
            break;
          }
        }
      }

      setState(() {
        _schedules = list;
        _selectedDay = nextSelectedDay;
        _loadingSchedules = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() => _loadingSchedules = false);
        _showSnack('Không thể tải lịch khám trống: $e', isError: true);
      }
    }
  }

  Future<void> _loadSlots(Map<String, dynamic> schedule) async {
    final id = schedule['MaLichLamViec'];
    _unlockCurrentSlot(updateState: false);
    setState(() {
      _selectedSchedule = schedule;
      _selectedSlot = null;
      _lockSecondsLeft = 0;
      _loadingSlots = true;
      _slots = [];
      _slotsError = null;
      _scheduleHasAnyOnlineSlots = false;
    });
    try {
      final res = await HospitalApiService.get('/lich-kham/slots/$id?kenh=online');
      if (!mounted || _selectedSchedule?['MaLichLamViec'] != id) return;
      if (res['success'] == false) {
        setState(() {
          _slotsError = res['message']?.toString() ?? 'Không thể tải danh sách khung giờ khám.';
          _loadingSlots = false;
        });
        return;
      }
      final all = List<Map<String, dynamic>>.from(res['data'] ?? []);
      setState(() {
        _scheduleHasAnyOnlineSlots = all.isNotEmpty;
        _slots = all.where((s) => s['trang_thai'] == 'trong').toList();
        _loadingSlots = false;
      });
    } catch (_) {
      if (!mounted || _selectedSchedule?['MaLichLamViec'] != id) return;
      setState(() {
        _slotsError = 'Không thể tải danh sách khung giờ. Vui lòng thử lại.';
        _loadingSlots = false;
      });
    }
  }

  List<Map<String, dynamic>> get _filteredKhoas {
    final q = _khoaQuery.trim().toLowerCase();
    if (q.isEmpty) return _khoas;
    return _khoas.where((k) => (k['TenKhoa']?.toString() ?? '').toLowerCase().contains(q)).toList();
  }

  List<Map<String, dynamic>> get _filteredServices {
    final activeKhoaId = _selectedKhoaId ??
        int.tryParse(_selectedSchedule?['MaKhoa']?.toString() ?? '');
    Iterable<Map<String, dynamic>> list = _services;
    if (activeKhoaId != null) {
      list = list.where((s) => int.tryParse(s['MaKhoa']?.toString() ?? '') == activeKhoaId);
    }
    final q = _serviceQuery.trim().toLowerCase();
    if (q.isNotEmpty) {
      list = list.where((s) => (s['TenDichVu']?.toString() ?? '').toLowerCase().contains(q));
    }
    return list.toList();
  }

  List<Map<String, dynamic>> get _daySchedules {
    final d = _apiFmt.format(_selectedDay);
    final q = _doctorQuery.trim().toLowerCase();
    return _schedules.where((s) {
      if (s['Ngay'] != d) return false;
      if (_shiftFilter != 'all') {
        final tenCa = (s['TenCa']?.toString() ?? '').toLowerCase();
        final startHour = int.tryParse(_fmtTime(s['GioBatDau']).split(':').first) ?? 8;
        if (_shiftFilter == 'sang' && !(tenCa.contains('sáng') || startHour < 12)) return false;
        if (_shiftFilter == 'chieu' && !(tenCa.contains('chiều') || tenCa.contains('tối') || startHour >= 12)) return false;
      }
      if (q.isNotEmpty) {
        final name = (s['TenBacSi']?.toString() ?? '').toLowerCase();
        final ck = (s['ChuyenKhoa']?.toString() ?? '').toLowerCase();
        final room = (s['TenPhong']?.toString() ?? '').toLowerCase();
        if (!name.contains(q) && !ck.contains(q) && !room.contains(q)) return false;
      }
      return true;
    }).toList();
  }

  bool _hasScheduleOnDay(DateTime d) {
    final str = _apiFmt.format(d);
    return _schedules.any((s) => s['Ngay'] == str);
  }

  double get _totalPrice {
    return _services
        .where((s) => _selectedServiceIds.contains(s['MaDichVu']))
        .fold(0.0, (sum, s) => sum + (double.tryParse('${s['Gia'] ?? 0}') ?? 0));
  }

  String _fmtTime(dynamic raw) {
    final s = raw?.toString() ?? '';
    return s.length >= 5 ? s.substring(0, 5) : s;
  }

  String _fmtDateDisplay(String? yyyyMmDd) {
    if (yyyyMmDd == null || yyyyMmDd.length < 10) return yyyyMmDd ?? '';
    final parts = yyyyMmDd.substring(0, 10).split('-');
    if (parts.length != 3) return yyyyMmDd;
    return '${parts[2]}/${parts[1]}/${parts[0]}';
  }

  String _priorityLabel(String key) {
    for (final opt in _priorityOptions) {
      if (opt['key'] == key) return opt['label']!;
    }
    return 'Không ưu tiên';
  }

  void _showSnack(String msg, {bool isError = false, bool isWarning = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        behavior: SnackBarBehavior.floating,
        backgroundColor: isError ? const Color(0xFFDC2626) : (isWarning ? const Color(0xFFD97706) : _brandBlue),
      ),
    );
  }

  void _scrollToTop() {
    if (_scrollCtrl.hasClients) {
      _scrollCtrl.animateTo(0, duration: const Duration(milliseconds: 260), curve: Curves.easeOut);
    }
  }

  void _goToStep(int target) {
    if (target < 0 || target > 3) return;
    HapticFeedback.selectionClick();
    if (target == 1 && _schedules.isEmpty && !_loadingSchedules) {
      _loadSchedules();
    }
    setState(() => _step = target);
    _scrollToTop();
  }

  void _handleNextStep() {
    if (_step == 0) {
      _goToStep(1);
      return;
    }
    if (_step == 1) {
      if (_selectedSchedule == null) {
        _showSnack('Vui lòng chọn một bác sĩ & ca khám phù hợp', isWarning: true);
        return;
      }
      if (_slotsError != null) {
        _showSnack(_slotsError!, isError: true);
        return;
      }
      if (_scheduleHasAnyOnlineSlots && _slots.isEmpty) {
        _showSnack('Ca khám này đã hết khung giờ online trống. Vui lòng chọn bác sĩ hoặc ca khác.', isWarning: true);
        return;
      }
      if (_slots.isNotEmpty && _selectedSlot == null) {
        _showSnack('Vui lòng chọn một khung giờ khám cụ thể', isWarning: true);
        return;
      }
      // Giữ lại chỉ các dịch vụ thuộc đúng chuyên khoa của bác sĩ vừa chọn
      final scheduleKhoaId = int.tryParse(_selectedSchedule?['MaKhoa']?.toString() ?? '');
      if (scheduleKhoaId != null) {
        _selectedServiceIds.removeWhere((id) {
          final svc = _services.cast<Map<String, dynamic>?>().firstWhere(
                (s) => s?['MaDichVu'] == id,
                orElse: () => null,
              );
          final svcKhoa = int.tryParse(svc?['MaKhoa']?.toString() ?? '');
          return svcKhoa != null && svcKhoa != scheduleKhoaId;
        });
      }
      _goToStep(2);
      return;
    }
    if (_step == 2) {
      if (_lyDoKhamCtrl.text.trim().isEmpty) {
        _showSnack('Vui lòng nhập lý do khám hoặc chọn nhanh triệu chứng bên trên', isWarning: true);
        return;
      }
      _goToStep(3);
      return;
    }
    if (_step == 3) {
      _submitBooking();
    }
  }

  Future<void> _submitBooking() async {
    if (_selectedSchedule == null || _submitting) return;
    HapticFeedback.mediumImpact();
    setState(() => _submitting = true);
    try {
      final maLichLamViec = _selectedSchedule!['MaLichLamViec'];
      final int? slotId = _selectedSlot?['id'] as int?;
      final scheduleKhoaId = int.tryParse(_selectedSchedule?['MaKhoa']?.toString() ?? '');
      final validServiceIds = scheduleKhoaId == null
          ? _selectedServiceIds.toList()
          : _selectedServiceIds.where((id) {
              final svc = _services.cast<Map<String, dynamic>?>().firstWhere(
                    (s) => s?['MaDichVu'] == id,
                    orElse: () => null,
                  );
              final svcKhoa = int.tryParse(svc?['MaKhoa']?.toString() ?? '');
              return svcKhoa == null || svcKhoa == scheduleKhoaId;
            }).toList();

      final bookRes = await HospitalApiService.post('/lich-kham/book', {
        if (_selectedPatientId != null) 'ma_benh_nhan': _selectedPatientId,
        'ma_lich_lam_viec': maLichLamViec,
        if (slotId != null) 'slot_id': slotId,
        'loai_kham': _loaiKham,
        'la_uu_tien': _doiTuongUuTien.isNotEmpty,
        if (_doiTuongUuTien.isNotEmpty) 'doi_tuong_uu_tien': _doiTuongUuTien,
        'su_dung_bhyt': _suDungBhyt,
        if (_diUngCtrl.text.trim().isNotEmpty) 'ghi_chu_di_ung': _diUngCtrl.text.trim(),
        'ly_do_kham': _lyDoKhamCtrl.text.trim(),
        'dich_vu_ids': validServiceIds,
      });

      if (!mounted) return;
      if (bookRes['success'] == true) {
        _lockTimer?.cancel();
        final bookedSlotSnapshot = _selectedSlot;
        final bookedScheduleSnapshot = Map<String, dynamic>.from(_selectedSchedule!);
        _selectedSlot = null;
        _lockSecondsLeft = 0;

        final booked = Map<String, dynamic>.from(bookRes['data'] ?? {});
        final maLk = booked['MaLichKham']?.toString() ?? '';
        final depositAmt = double.tryParse('${_policy['so_tien_coc'] ?? 0}') ?? 0;
        final bookedDeposit = double.tryParse('${booked['tien_coc'] ?? 0}') ?? 0;
        bool waitingDeposit = booked['TrangThai'] == 'pending' &&
            depositAmt > 0 &&
            (_totalPrice == 0 || _totalPrice >= depositAmt || bookedDeposit > 0);

        if (waitingDeposit) {
          final payNow = await showDialog<bool>(
            context: context,
            barrierDismissible: false,
            builder: (ctx) => AlertDialog(
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
              title: const Row(
                children: [
                  Icon(Icons.account_balance_wallet_rounded, color: _brandBlue),
                  SizedBox(width: 8),
                  Expanded(child: Text('Thanh toán tiền cọc', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800))),
                ],
              ),
              content: Text(
                'Phiếu khám #$maLk đã được giữ chỗ.\n'
                'Bệnh viện áp dụng đặt cọc ${_moneyFmt.format(depositAmt)} để xác nhận lịch ngay. Bạn muốn thanh toán qua PayOS ngay bây giờ không?',
                style: const TextStyle(fontSize: 13.5, height: 1.45),
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(ctx, false),
                  child: const Text('Để sau'),
                ),
                FilledButton(
                  onPressed: () => Navigator.pop(ctx, true),
                  style: FilledButton.styleFrom(backgroundColor: _brandBlue),
                  child: const Text('Thanh toán ngay'),
                ),
              ],
            ),
          );

          if (!mounted) return;
          if (payNow == true) {
            final payRes = await HospitalApiService.post('/lich-kham/$maLk/dat-coc', {
              'phuong_thuc': 'payos',
              if (kIsWeb) 'app_return_url': Uri.base.origin,
            });
            if (!mounted) return;
            if (payRes['success'] == true && payRes['requires_payment'] == true && payRes['data'] is Map) {
              final payData = Map<String, dynamic>.from(payRes['data'] as Map);
              final paymentUrl = payData['payment_url']?.toString() ?? '';
              final maHoaDon = payData['MaHoaDon']?.toString() ?? '';
              final orderCode = payData['orderCode']?.toString();
              final qrCode = payData['qrCode']?.toString();
              if (paymentUrl.isNotEmpty && maHoaDon.isNotEmpty) {
                final paid = await showPayosQrModal(
                  context,
                  paymentUrl: paymentUrl,
                  maHoaDon: maHoaDon,
                  orderCode: orderCode,
                  qrCode: qrCode,
                );
                if (paid == true) {
                  waitingDeposit = false;
                }
              }
            } else if (payRes['success'] != true && mounted) {
              _showSnack(payRes['message']?.toString() ?? 'Không khởi tạo được cổng thanh toán, bạn có thể thanh toán sau trong Lịch khám của tôi.', isWarning: true);
            }
          }
        }

        if (!mounted) return;
        await _showSuccessReceiptSheet(
          maLk: maLk,
          soThuTu: booked['SoThuTu']?.toString(),
          gioDuKien: booked['gio_du_kien']?.toString(),
          waitingDeposit: waitingDeposit,
          schedule: bookedScheduleSnapshot,
          slot: bookedSlotSnapshot,
        );
      } else {
        throw Exception(bookRes['message'] ?? 'Đặt lịch thất bại');
      }
    } catch (e) {
      if (mounted) {
        _showSnack(e.toString().replaceFirst('Exception: ', ''), isError: true);
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _showSuccessReceiptSheet({
    required String maLk,
    String? soThuTu,
    String? gioDuKien,
    required bool waitingDeposit,
    required Map<String, dynamic> schedule,
    required Map<String, dynamic>? slot,
  }) async {
    final slotLabel = slot != null
        ? '${_fmtTime(slot['gio_bat_dau'])} - ${_fmtTime(slot['gio_ket_thuc'])}'
        : '${schedule['TenCa'] ?? ''} (${_fmtTime(schedule['GioBatDau'])} - ${_fmtTime(schedule['GioKetThuc'])})';
    final estTime = (gioDuKien != null && gioDuKien.trim().isNotEmpty)
        ? gioDuKien.trim()
        : (slot != null ? _fmtTime(slot['gio_bat_dau']) : _fmtTime(schedule['GioBatDau']));

    final action = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      isDismissible: false,
      enableDrag: false,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Container(
            margin: const EdgeInsets.fromLTRB(12, 24, 12, 16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(26),
              boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.16), blurRadius: 24, offset: const Offset(0, 8))],
            ),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.fromLTRB(20, 22, 20, 18),
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        colors: waitingDeposit
                            ? [const Color(0xFFB45309), const Color(0xFFD97706)]
                            : [_navyDark, _tealBright],
                        begin: Alignment.topLeft,
                        end: Alignment.bottomRight,
                      ),
                      borderRadius: const BorderRadius.vertical(top: Radius.circular(26)),
                    ),
                    child: Column(
                      children: [
                        Container(
                          width: 52,
                          height: 52,
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.18),
                            shape: BoxShape.circle,
                          ),
                          child: Icon(
                            waitingDeposit ? Icons.hourglass_top_rounded : Icons.check_circle_rounded,
                            color: Colors.white,
                            size: 32,
                          ),
                        ),
                        const SizedBox(height: 10),
                        Text(
                          waitingDeposit ? 'Đã giữ chỗ • Chờ thanh toán cọc' : 'Đặt lịch khám thành công',
                          textAlign: TextAlign.center,
                          style: const TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          'Mã phiếu khám #$maLk',
                          style: TextStyle(color: Colors.white.withValues(alpha: 0.88), fontSize: 13, fontWeight: FontWeight.w600),
                        ),
                      ],
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(20, 18, 20, 22),
                    child: Column(
                      children: [
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
                          decoration: BoxDecoration(
                            color: _surfaceBg,
                            borderRadius: BorderRadius.circular(18),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: Row(
                            children: [
                              Expanded(
                                child: Column(
                                  children: [
                                    const Text(
                                      'SỐ THỨ TỰ',
                                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: _inkMuted, letterSpacing: 0.6),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      (soThuTu != null && soThuTu.isNotEmpty) ? '#$soThuTu' : 'Đang cấp',
                                      style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w900, color: _brandBlue),
                                    ),
                                  ],
                                ),
                              ),
                              Container(width: 1, height: 46, color: const Color(0xFFCBD5E1)),
                              Expanded(
                                child: Column(
                                  children: [
                                    const Text(
                                      'GIỜ DỰ KIẾN KHÁM',
                                      style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: _inkMuted, letterSpacing: 0.6),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      estTime.isNotEmpty ? estTime : '--:--',
                                      style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w900, color: _emerald),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 14),
                        _ticketRow('Người khám', _profileFullName(_selectedProfile)),
                        _ticketRow('Bác sĩ', 'BS. ${schedule['TenBacSi'] ?? ''}'),
                        _ticketRow('Chuyên khoa', '${schedule['TenKhoa'] ?? schedule['ChuyenKhoa'] ?? 'Đa khoa'}'),
                        _ticketRow('Phòng khám', '${schedule['TenPhong'] ?? ''}'),
                        _ticketRow('Ngày & ca', '${_fmtDateDisplay(schedule['Ngay']?.toString())} • $slotLabel'),
                        const SizedBox(height: 10),
                        Container(
                          padding: const EdgeInsets.all(11),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF0F9FF),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Row(
                            children: [
                              Icon(Icons.confirmation_number_rounded, size: 18, color: _brandBlue),
                              SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  'Số thứ tự đã được cấp tự động. Vui lòng có mặt tại phòng khám trước giờ dự kiến 10–15 phút (không cần quét mã QR tại quầy).',
                                  style: TextStyle(fontSize: 12, color: Color(0xFF0C4A6E), height: 1.35),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 16),
                        if (!waitingDeposit) ...[
                          SizedBox(
                            width: double.infinity,
                            child: FilledButton.icon(
                              onPressed: () {
                                HapticFeedback.lightImpact();
                                Navigator.pop(ctx, 'live_queue');
                              },
                              icon: const Icon(Icons.radar_rounded, size: 18),
                              label: const Text(
                                'Theo dõi hàng chờ trực tiếp',
                                style: TextStyle(fontWeight: FontWeight.w800),
                              ),
                              style: FilledButton.styleFrom(
                                backgroundColor: _emerald,
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                            ),
                          ),
                          const SizedBox(height: 9),
                        ],
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: () => Navigator.pop(ctx, 'appointments'),
                                style: OutlinedButton.styleFrom(
                                  padding: const EdgeInsets.symmetric(vertical: 13),
                                  side: const BorderSide(color: _brandBlue),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                                ),
                                child: const Text('Xem lịch của tôi', style: TextStyle(fontWeight: FontWeight.w700, color: _brandBlue)),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: FilledButton(
                                onPressed: () => Navigator.pop(ctx, 'done'),
                                style: FilledButton.styleFrom(
                                  backgroundColor: _brandBlue,
                                  padding: const EdgeInsets.symmetric(vertical: 13),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                                ),
                                child: const Text('Về Trang chủ', style: TextStyle(fontWeight: FontWeight.w700)),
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
          ),
        ),
      ),
    );

    if (!mounted) return;
    if (action == 'live_queue') {
      Navigator.pushReplacement(
        context,
        MaterialPageRoute(builder: (_) => const LiveQueueView()),
      );
    } else if (action == 'appointments') {
      Navigator.pushReplacement(
        context,
        MaterialPageRoute(builder: (_) => const LichKhamCuaToiView()),
      );
    } else if (Navigator.canPop(context)) {
      Navigator.pop(context, true);
    }
  }

  Widget _ticketRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 108,
            child: Text(label, style: const TextStyle(fontSize: 12.5, color: _inkMuted)),
          ),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: _inkPrimary),
            ),
          ),
        ],
      ),
    );
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // BUILD
  // ═══════════════════════════════════════════════════════════════════════════
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _surfaceBg,
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Container(
            color: _surfaceBg,
            child: Column(
              children: [
                _buildTopHeader(),
                if (_lockSecondsLeft > 0 && _selectedSlot != null) _buildSlotHoldBanner(),
                Expanded(
                  child: _loadingInit
                      ? const Center(child: CircularProgressIndicator(color: _brandBlue))
                      : SingleChildScrollView(
                          controller: _scrollCtrl,
                          keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                          padding: const EdgeInsets.fromLTRB(16, 16, 16, 28),
                          child: AnimatedSwitcher(
                            duration: const Duration(milliseconds: 200),
                            child: KeyedSubtree(
                              key: ValueKey(_step),
                              child: _buildCurrentStepBody(),
                            ),
                          ),
                        ),
                ),
                if (!_loadingInit) _buildBottomActionBar(),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildTopHeader() {
    const stepTitles = ['Hồ sơ & Khoa', 'Bác sĩ & Giờ', 'Triệu chứng', 'Xác nhận'];
    return Container(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [_navyDark, _navyMid, _tealBright],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
      ),
      child: SafeArea(
        bottom: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(8, 8, 12, 16),
          child: Column(
            children: [
              Row(
                children: [
                  IconButton(
                    onPressed: () {
                      if (_step > 0) {
                        _goToStep(_step - 1);
                      } else if (Navigator.canPop(context)) {
                        Navigator.pop(context);
                      }
                    },
                    icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                  ),
                  const Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Đặt lịch khám bệnh',
                          style: TextStyle(color: Colors.white, fontSize: 17.5, fontWeight: FontWeight.w800),
                        ),
                        Text(
                          'Đồng bộ thời gian thực • Không cần xếp hàng',
                          style: TextStyle(color: Colors.white70, fontSize: 11.5),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.16),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      'Bước ${_step + 1}/4',
                      style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w700),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 6),
                child: Row(
                  children: List.generate(4, (idx) {
                    final done = idx < _step;
                    final active = idx == _step;
                    return Expanded(
                      child: GestureDetector(
                        onTap: idx < _step ? () => _goToStep(idx) : null,
                        child: Column(
                          children: [
                            Row(
                              children: [
                                if (idx > 0)
                                  Expanded(
                                    child: Container(
                                      height: 2,
                                      color: done || active ? Colors.white : Colors.white.withValues(alpha: 0.28),
                                    ),
                                  ),
                                Container(
                                  width: 24,
                                  height: 24,
                                  decoration: BoxDecoration(
                                    color: active
                                        ? Colors.white
                                        : (done ? const Color(0xFF34D399) : Colors.white.withValues(alpha: 0.2)),
                                    shape: BoxShape.circle,
                                  ),
                                  alignment: Alignment.center,
                                  child: done
                                      ? const Icon(Icons.check_rounded, size: 14, color: Colors.white)
                                      : Text(
                                          '${idx + 1}',
                                          style: TextStyle(
                                            fontSize: 11.5,
                                            fontWeight: FontWeight.w800,
                                            color: active ? _navyDark : Colors.white,
                                          ),
                                        ),
                                ),
                                if (idx < 3)
                                  Expanded(
                                    child: Container(
                                      height: 2,
                                      color: done ? Colors.white : Colors.white.withValues(alpha: 0.28),
                                    ),
                                  ),
                              ],
                            ),
                            const SizedBox(height: 5),
                            Text(
                              stepTitles[idx],
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: 10.5,
                                fontWeight: active ? FontWeight.w800 : FontWeight.w500,
                                color: active || done ? Colors.white : Colors.white60,
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  }),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSlotHoldBanner() {
    return Container(
      width: double.infinity,
      margin: const EdgeInsets.fromLTRB(16, 10, 16, 0),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: const Color(0xFFECFDF5),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFA7F3D0)),
      ),
      child: Row(
        children: [
          const Icon(Icons.lock_clock_rounded, size: 17, color: _emerald),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              'Đang giữ khung giờ ${_fmtTime(_selectedSlot!['gio_bat_dau'])} - ${_fmtTime(_selectedSlot!['gio_ket_thuc'])}',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF065F46)),
            ),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
            decoration: BoxDecoration(
              color: _emerald,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Text(
              _fmtCountdown(_lockSecondsLeft),
              style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w800),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildCurrentStepBody() {
    switch (_step) {
      case 0:
        return _buildStep1ProfileAndDept();
      case 1:
        return _buildStep2DateDoctorSlot();
      case 2:
        return _buildStep3ServicesAndSymptoms();
      default:
        return _buildStep4ReviewAndConfirm();
    }
  }

  // ───────────────────────────────────────────────────────────────────────────
  // BƯỚC 1: HỒ SƠ, HÌNH THỨC KHÁM, ƯU TIÊN & CHUYÊN KHOA
  // ───────────────────────────────────────────────────────────────────────────
  Widget _buildStep1ProfileAndDept() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionCard(
          title: 'Người đi khám',
          icon: Icons.badge_outlined,
          trailing: TextButton.icon(
            onPressed: () async {
              await Navigator.push(context, MaterialPageRoute(builder: (_) => const HoSoNguoiThanView()));
              _reloadProfiles();
            },
            icon: const Icon(Icons.add_circle_outline_rounded, size: 16),
            label: const Text('Thêm người thân', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
            style: TextButton.styleFrom(
              foregroundColor: _brandBlue,
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
              visualDensity: VisualDensity.compact,
            ),
          ),
          child: _familyProfiles.isEmpty
              ? const Text('Đang sử dụng hồ sơ bệnh nhân mặc định của tài khoản.', style: TextStyle(fontSize: 13, color: _inkMuted))
              : Column(
                  children: _familyProfiles.map((p) {
                    final id = int.tryParse(p['MaBenhNhan']?.toString() ?? '');
                    final selected = _selectedPatientId == id;
                    final fullName = _profileFullName(p);
                    final rel = (p['quan_he'] ?? p['moi_quan_he'])?.toString();
                    final bhyt = p['BHYT']?.toString().trim() ?? '';
                    final dob = _fmtDateDisplay(p['ngaysinh']?.toString());
                    return GestureDetector(
                      onTap: () {
                        if (_selectedPatientId != id) {
                          _unlockCurrentSlot(updateState: false);
                          setState(() {
                            _selectedPatientId = id;
                            _suDungBhyt = bhyt.isNotEmpty;
                            _doiTuongUuTien = _suggestPriorityForProfile(p);
                          });
                        }
                      },
                      child: Container(
                        margin: const EdgeInsets.only(bottom: 8),
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: selected ? const Color(0xFFF0F9FF) : Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: selected ? _brandBlue : const Color(0xFFE2E8F0),
                            width: selected ? 1.6 : 1,
                          ),
                        ),
                        child: Row(
                          children: [
                            CircleAvatar(
                              radius: 21,
                              backgroundColor: selected ? _brandBlue : const Color(0xFFE2E8F0),
                              child: Text(
                                _initials(fullName),
                                style: TextStyle(
                                  color: selected ? Colors.white : _inkPrimary,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 13,
                                ),
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      Flexible(
                                        child: Text(
                                          fullName,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14, color: _inkPrimary),
                                        ),
                                      ),
                                      if (rel != null && rel.isNotEmpty) ...[
                                        const SizedBox(width: 6),
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFFE0F2FE),
                                            borderRadius: BorderRadius.circular(8),
                                          ),
                                          child: Text(rel, style: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: _brandBlue)),
                                        ),
                                      ],
                                    ],
                                  ),
                                  const SizedBox(height: 3),
                                  Text(
                                    'Mã BN: #${p['MaBenhNhan'] ?? ''}${dob.isNotEmpty ? ' • NS: $dob' : ''}${bhyt.isNotEmpty ? ' • Có BHYT' : ''}',
                                    style: const TextStyle(fontSize: 11.5, color: _inkMuted),
                                  ),
                                ],
                              ),
                            ),
                            Icon(
                              selected ? Icons.radio_button_checked_rounded : Icons.radio_button_off_rounded,
                              color: selected ? _brandBlue : const Color(0xFFCBD5E1),
                              size: 22,
                            ),
                          ],
                        ),
                      ),
                    );
                  }).toList(),
                ),
        ),
        const SizedBox(height: 14),
        _sectionCard(
          title: 'Hình thức & đối tượng ưu tiên',
          icon: Icons.medical_information_outlined,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: _selectableTile(
                      title: 'Khám mới',
                      subtitle: 'Lần đầu khám',
                      icon: Icons.fiber_new_rounded,
                      selected: _loaiKham == 'moi',
                      onTap: () => setState(() => _loaiKham = 'moi'),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: _selectableTile(
                      title: 'Tái khám',
                      subtitle: 'Theo hẹn bác sĩ',
                      icon: Icons.history_rounded,
                      selected: _loaiKham == 'tai_kham',
                      onTap: () => setState(() => _loaiKham = 'tai_kham'),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              const Text('Đối tượng ưu tiên (đồng bộ tự động tại quầy Lễ tân):', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: _inkMuted)),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: _priorityOptions.map((opt) {
                  final picked = _doiTuongUuTien == opt['key'];
                  return GestureDetector(
                    onTap: () => setState(() => _doiTuongUuTien = opt['key']!),
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 7),
                      decoration: BoxDecoration(
                        color: picked ? _brandBlue : const Color(0xFFF8FAFC),
                        borderRadius: BorderRadius.circular(20),
                        border: Border.all(color: picked ? _brandBlue : const Color(0xFFE2E8F0)),
                      ),
                      child: Text(
                        opt['label']!,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: picked ? FontWeight.w700 : FontWeight.w500,
                          color: picked ? Colors.white : _inkPrimary,
                        ),
                      ),
                    ),
                  );
                }).toList(),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        _sectionCard(
          title: 'Chọn chuyên khoa khám',
          icon: Icons.local_hospital_outlined,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              TextField(
                onChanged: (v) => setState(() => _khoaQuery = v),
                decoration: InputDecoration(
                  hintText: 'Tìm chuyên khoa (Tim mạch, Da liễu, Nội...)',
                  hintStyle: const TextStyle(fontSize: 13, color: _inkMuted),
                  prefixIcon: const Icon(Icons.search_rounded, size: 20, color: _inkMuted),
                  isDense: true,
                  filled: true,
                  fillColor: _surfaceBg,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                ),
              ),
              const SizedBox(height: 12),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  _deptChip(
                    label: 'Tất cả chuyên khoa',
                    selected: _selectedKhoaId == null,
                    onTap: () {
                      setState(() {
                        _selectedKhoaId = null;
                        _selectedServiceIds.clear();
                      });
                      _loadSchedules();
                    },
                  ),
                  ..._filteredKhoas.map((k) {
                    final id = int.tryParse(k['MaKhoa']?.toString() ?? '');
                    return _deptChip(
                      label: k['TenKhoa']?.toString() ?? '',
                      priceLabel: _khoaPriceLabel(k),
                      selected: _selectedKhoaId == id,
                      onTap: () {
                        setState(() {
                          _selectedKhoaId = id;
                          _selectedServiceIds.clear();
                        });
                        _loadSchedules();
                      },
                    );
                  }),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }

  Widget _selectableTile({
    required String title,
    required String subtitle,
    required IconData icon,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(11),
        decoration: BoxDecoration(
          color: selected ? const Color(0xFFF0F9FF) : const Color(0xFFF8FAFC),
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: selected ? _brandBlue : const Color(0xFFE2E8F0), width: selected ? 1.5 : 1),
        ),
        child: Row(
          children: [
            Container(
              width: 34,
              height: 34,
              decoration: BoxDecoration(
                color: selected ? _brandBlue : const Color(0xFFE2E8F0),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(icon, size: 18, color: selected ? Colors.white : _inkMuted),
            ),
            const SizedBox(width: 9),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: selected ? _brandBlue : _inkPrimary)),
                  Text(subtitle, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 10.5, color: _inkMuted)),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  String? _khoaPriceLabel(Map<String, dynamic> k) {
    double? minPrice = double.tryParse('${k['gia_kham_min'] ?? ''}');
    double? maxPrice = double.tryParse('${k['gia_kham_max'] ?? ''}');

    if (minPrice == null) {
      final maKhoa = int.tryParse(k['MaKhoa']?.toString() ?? '');
      if (maKhoa != null) {
        final prices = _services
            .where((s) =>
                int.tryParse(s['MaKhoa']?.toString() ?? '') == maKhoa &&
                (s['loai_dich_vu']?.toString() ?? '') == 'kham')
            .map((s) => double.tryParse('${s['Gia'] ?? ''}'))
            .whereType<double>()
            .where((g) => g > 0)
            .toList();
        if (prices.isNotEmpty) {
          prices.sort();
          minPrice = prices.first;
          maxPrice = prices.last;
        }
      }
    }

    if (minPrice == null || minPrice <= 0) return null;
    final minFmt = _moneyFmt.format(minPrice).replaceAll(' ', '');
    if (maxPrice != null && maxPrice > minPrice) {
      return 'Từ $minFmt';
    }
    return minFmt;
  }

  Widget _deptChip({
    required String label,
    String? priceLabel,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
        decoration: BoxDecoration(
          color: selected ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: selected ? _brandBlue : const Color(0xFFCBD5E1)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              selected ? Icons.check_circle_rounded : Icons.local_hospital_rounded,
              size: 14,
              color: selected ? Colors.white : _tealBright,
            ),
            const SizedBox(width: 6),
            Text(
              label,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: selected ? FontWeight.w700 : FontWeight.w600,
                color: selected ? Colors.white : _inkPrimary,
              ),
            ),
            if (priceLabel != null) ...[
              const SizedBox(width: 6),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                decoration: BoxDecoration(
                  color: selected ? Colors.white.withValues(alpha: 0.2) : const Color(0xFFECFEFF),
                  borderRadius: BorderRadius.circular(6),
                ),
                child: Text(
                  priceLabel,
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    color: selected ? Colors.white : _tealBright,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  // ───────────────────────────────────────────────────────────────────────────
  // BƯỚC 2: CHỌN NGÀY, BÁC SĨ & KHUNG GIỜ ONLINE
  // ───────────────────────────────────────────────────────────────────────────
  Widget _buildStep2DateDoctorSlot() {
    const wd = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        if (_filterBacSiId != null)
          Container(
            margin: const EdgeInsets.only(bottom: 12),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            decoration: BoxDecoration(
              color: const Color(0xFFE0F2FE),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              children: [
                const Icon(Icons.person_pin_rounded, size: 18, color: _brandBlue),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Đang lọc lịch của BS. ${_filterBacSiName ?? '#$_filterBacSiId'}',
                    style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _brandBlue),
                  ),
                ),
                InkWell(
                  onTap: () {
                    setState(() {
                      _filterBacSiId = null;
                      _filterBacSiName = null;
                    });
                    _loadSchedules();
                  },
                  child: const Padding(
                    padding: EdgeInsets.all(4),
                    child: Text('Xem tất cả', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _brandBlue, decoration: TextDecoration.underline)),
                  ),
                ),
              ],
            ),
          ),
        _sectionCard(
          title: 'Chọn ngày khám (30 ngày tới)',
          icon: Icons.calendar_month_rounded,
          child: SizedBox(
            height: 74,
            child: ListView.builder(
              scrollDirection: Axis.horizontal,
              itemCount: _days.length,
              itemBuilder: (_, i) {
                final d = _days[i];
                final selected = _apiFmt.format(d) == _apiFmt.format(_selectedDay);
                final hasDoc = _hasScheduleOnDay(d);
                return GestureDetector(
                  onTap: () {
                    _unlockCurrentSlot(updateState: false);
                    setState(() {
                      _selectedDay = d;
                      _selectedSchedule = null;
                      _selectedSlot = null;
                      _lockSecondsLeft = 0;
                      _slots = [];
                      _slotsError = null;
                      _scheduleHasAnyOnlineSlots = false;
                    });
                  },
                  child: Container(
                    width: 60,
                    margin: const EdgeInsets.only(right: 8),
                    decoration: BoxDecoration(
                      color: selected ? _brandBlue : (hasDoc ? Colors.white : const Color(0xFFF8FAFC)),
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(
                        color: selected ? _brandBlue : (hasDoc ? const Color(0xFFCBD5E1) : const Color(0xFFE2E8F0)),
                      ),
                    ),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(
                          i == 0 ? 'Hôm nay' : wd[d.weekday - 1],
                          style: TextStyle(
                            fontSize: i == 0 ? 9.5 : 11,
                            fontWeight: FontWeight.w600,
                            color: selected ? Colors.white70 : _inkMuted,
                          ),
                        ),
                        const SizedBox(height: 3),
                        Text(
                          '${d.day}/${d.month}',
                          style: TextStyle(
                            fontWeight: FontWeight.w800,
                            fontSize: 13.5,
                            color: selected ? Colors.white : (hasDoc ? _inkPrimary : _inkMuted),
                          ),
                        ),
                        const SizedBox(height: 4),
                        Container(
                          width: 6,
                          height: 6,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            color: hasDoc ? (selected ? const Color(0xFF34D399) : _emerald) : Colors.transparent,
                          ),
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
        ),
        const SizedBox(height: 14),
        Row(
          children: [
            Expanded(
              child: TextField(
                onChanged: (v) => setState(() => _doctorQuery = v),
                decoration: InputDecoration(
                  hintText: 'Tìm bác sĩ, phòng...',
                  hintStyle: const TextStyle(fontSize: 13, color: _inkMuted),
                  prefixIcon: const Icon(Icons.search_rounded, size: 19, color: _inkMuted),
                  isDense: true,
                  filled: true,
                  fillColor: Colors.white,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
                  enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: const BorderSide(color: Color(0xFFE2E8F0))),
                ),
              ),
            ),
            const SizedBox(width: 8),
            _shiftPill('Tất cả', 'all'),
            const SizedBox(width: 5),
            _shiftPill('Sáng', 'sang'),
            const SizedBox(width: 5),
            _shiftPill('Chiều', 'chieu'),
          ],
        ),
        const SizedBox(height: 12),
        if (_loadingSchedules)
          const Center(child: Padding(padding: EdgeInsets.all(28), child: CircularProgressIndicator(color: _brandBlue)))
        else if (_daySchedules.isEmpty)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(22),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              children: [
                const Icon(Icons.event_busy_rounded, size: 38, color: Color(0xFF94A3B8)),
                const SizedBox(height: 8),
                Text(
                  'Không có ca khám trống vào ngày ${DateFormat('dd/MM/yyyy').format(_selectedDay)}.',
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5, color: _inkPrimary),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Hãy chọn các ngày có chấm xanh lá ở thanh lịch phía trên hoặc bỏ bộ lọc ca.',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 12, color: _inkMuted),
                ),
              ],
            ),
          )
        else
          ..._daySchedules.map((sc) => _buildDoctorScheduleCard(sc)),
      ],
    );
  }

  Widget _shiftPill(String label, String value) {
    final active = _shiftFilter == value;
    return GestureDetector(
      onTap: () => setState(() => _shiftFilter = value),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 9),
        decoration: BoxDecoration(
          color: active ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.circular(11),
          border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
        ),
        child: Text(
          label,
          style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: active ? Colors.white : _inkPrimary),
        ),
      ),
    );
  }

  Widget _buildDoctorScheduleCard(Map<String, dynamic> sc) {
    final isSelected = _selectedSchedule?['MaLichLamViec'] == sc['MaLichLamViec'];
    final docName = sc['TenBacSi']?.toString() ?? '';
    final isHead = sc['LaTruongKhoa'] == true || sc['LaTruongKhoa'] == 1;
    final bangCap = sc['BangCap']?.toString().trim() ?? '';

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: isSelected ? _brandBlue : const Color(0xFFE2E8F0), width: isSelected ? 1.8 : 1),
        boxShadow: [
          BoxShadow(
            color: (isSelected ? _brandBlue : Colors.black).withValues(alpha: isSelected ? 0.08 : 0.03),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(18),
        onTap: () => _loadSlots(sc),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Stack(
                    clipBehavior: Clip.none,
                    children: [
                      CircleAvatar(
                        radius: 23,
                        backgroundColor: isSelected ? _brandBlue : const Color(0xFFE0F2FE),
                        child: Text(
                          _initials(docName),
                          style: TextStyle(
                            color: isSelected ? Colors.white : _brandBlue,
                            fontWeight: FontWeight.w800,
                            fontSize: 14,
                          ),
                        ),
                      ),
                      Positioned(
                        right: -2,
                        bottom: -2,
                        child: Container(
                          padding: const EdgeInsets.all(2),
                          decoration: const BoxDecoration(color: Colors.white, shape: BoxShape.circle),
                          child: const Icon(Icons.verified_rounded, size: 14, color: _emerald),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(
                              child: Text(
                                'BS. $docName',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 14.5, color: _inkPrimary),
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: const Color(0xFFECFDF5),
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: Text(
                                'Còn ${sc['SoChoTrong']} chỗ',
                                style: const TextStyle(color: _emerald, fontSize: 11, fontWeight: FontWeight.w800),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 3),
                        Text(
                          '${sc['TenKhoa'] ?? sc['ChuyenKhoa'] ?? 'Đa khoa'}${bangCap.isNotEmpty ? ' • $bangCap' : ''}',
                          style: const TextStyle(fontSize: 12, color: _inkMuted),
                        ),
                        const SizedBox(height: 6),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: [
                            _miniTag(Icons.access_time_rounded, '${sc['TenCa'] ?? ''} (${_fmtTime(sc['GioBatDau'])} - ${_fmtTime(sc['GioKetThuc'])})', const Color(0xFFEFF6FF), _brandBlue),
                            if ((sc['TenPhong']?.toString() ?? '').isNotEmpty)
                              _miniTag(Icons.meeting_room_outlined, '${sc['TenPhong']}', const Color(0xFFF1F5F9), _inkPrimary),
                            if (isHead)
                              _miniTag(Icons.workspace_premium_rounded, 'Trưởng khoa', const Color(0xFFFEF3C7), const Color(0xFFB45309)),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              if (isSelected) ...[
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 12),
                  child: Divider(height: 1, color: Color(0xFFE2E8F0)),
                ),
                if (_loadingSlots)
                  const Center(child: Padding(padding: EdgeInsets.all(10), child: CircularProgressIndicator(strokeWidth: 2, color: _brandBlue)))
                else if (_slotsError != null)
                  Row(
                    children: [
                      Expanded(child: Text(_slotsError!, style: const TextStyle(fontSize: 12, color: Color(0xFFDC2626)))),
                      TextButton(onPressed: () => _loadSlots(sc), child: const Text('Thử lại')),
                    ],
                  )
                else if (_slots.isEmpty && _scheduleHasAnyOnlineSlots)
                  const Text(
                    'Ca khám này đã hết khung giờ online trống. Vui lòng chọn bác sĩ hoặc ca khác.',
                    style: TextStyle(fontSize: 12.5, color: Color(0xFFD97706), fontWeight: FontWeight.w600),
                  )
                else if (_slots.isEmpty)
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(color: const Color(0xFFF0F9FF), borderRadius: BorderRadius.circular(10)),
                    child: const Row(
                      children: [
                        Icon(Icons.info_outline_rounded, size: 16, color: _brandBlue),
                        SizedBox(width: 8),
                        Expanded(
                          child: Text(
                            'Ca này nhận khám theo lượt trong khung giờ ca (không cần chọn giờ lẻ).',
                            style: TextStyle(fontSize: 12, color: Color(0xFF0C4A6E)),
                          ),
                        ),
                      ],
                    ),
                  )
                else ...[
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text('Chọn khung giờ khám online:', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                      Text('${_slots.length} khung giờ trống', style: const TextStyle(fontSize: 11.5, color: _emerald, fontWeight: FontWeight.w700)),
                    ],
                  ),
                  const SizedBox(height: 10),
                  GridView.builder(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    itemCount: _slots.length,
                    gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
                      crossAxisCount: 3,
                      mainAxisSpacing: 8,
                      crossAxisSpacing: 8,
                      childAspectRatio: 2.45,
                    ),
                    itemBuilder: (_, idx) {
                      final sl = _slots[idx];
                      final picked = _selectedSlot?['id'] == sl['id'];
                      return GestureDetector(
                        onTap: () => _selectAndLockSlot(sl),
                        child: Container(
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: picked ? _brandBlue : const Color(0xFFF8FAFC),
                            borderRadius: BorderRadius.circular(10),
                            border: Border.all(color: picked ? _brandBlue : const Color(0xFFCBD5E1)),
                          ),
                          child: Text(
                            '${_fmtTime(sl['gio_bat_dau'])} - ${_fmtTime(sl['gio_ket_thuc'])}',
                            style: TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w700,
                              color: picked ? Colors.white : _inkPrimary,
                            ),
                          ),
                        ),
                      );
                    },
                  ),
                ],
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _miniTag(IconData icon, String text, Color bg, Color fg) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(8)),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 12.5, color: fg),
          const SizedBox(width: 4),
          Text(text, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: fg)),
        ],
      ),
    );
  }

  // ───────────────────────────────────────────────────────────────────────────
  // BƯỚC 3: DỊCH VỤ ĐI KÈM, BHYT & TRIỆU CHỨNG
  // ───────────────────────────────────────────────────────────────────────────
  Widget _buildStep3ServicesAndSymptoms() {
    final bhytCode = _selectedProfile?['BHYT']?.toString().trim() ?? '';
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        _sectionCard(
          title: 'Lý do khám / Triệu chứng chính *',
          icon: Icons.edit_note_rounded,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Chọn nhanh triệu chứng phổ biến:', style: TextStyle(fontSize: 12, color: _inkMuted, fontWeight: FontWeight.w600)),
              const SizedBox(height: 8),
              Wrap(
                spacing: 7,
                runSpacing: 7,
                children: _quickSymptoms.map((sym) {
                  final active = _lyDoKhamCtrl.text.contains(sym);
                  return GestureDetector(
                    onTap: () {
                      setState(() {
                        final cur = _lyDoKhamCtrl.text.trim();
                        if (cur.isEmpty) {
                          _lyDoKhamCtrl.text = sym;
                        } else if (!cur.contains(sym)) {
                          _lyDoKhamCtrl.text = '$cur, $sym';
                        }
                        _lyDoKhamCtrl.selection = TextSelection.fromPosition(TextPosition(offset: _lyDoKhamCtrl.text.length));
                      });
                    },
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                      decoration: BoxDecoration(
                        color: active ? const Color(0xFFE0F2FE) : _surfaceBg,
                        borderRadius: BorderRadius.circular(18),
                        border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
                      ),
                      child: Text(
                        sym,
                        style: TextStyle(fontSize: 11.5, fontWeight: active ? FontWeight.w700 : FontWeight.w500, color: active ? _brandBlue : _inkPrimary),
                      ),
                    ),
                  );
                }).toList(),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _lyDoKhamCtrl,
                maxLines: 3,
                maxLength: 200,
                onChanged: (_) => setState(() {}),
                decoration: InputDecoration(
                  hintText: 'Mô tả triệu chứng, thời gian khởi phát (VD: Đau đầu âm ỉ 2 ngày nay, sốt nhẹ 37.8°C)...',
                  hintStyle: const TextStyle(fontSize: 12.5, color: _inkMuted),
                  filled: true,
                  fillColor: _surfaceBg,
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: _diUngCtrl,
                maxLength: 100,
                decoration: InputDecoration(
                  labelText: 'Dị ứng / Thuốc đang dùng',
                  labelStyle: const TextStyle(fontSize: 12.5, color: _inkMuted),
                  hintText: 'VD: Dị ứng Penicillin, đang uống thuốc huyết áp...',
                  hintStyle: const TextStyle(fontSize: 12, color: _inkMuted),
                  prefixIcon: const Icon(Icons.warning_amber_rounded, size: 18, color: Color(0xFFD97706)),
                  filled: true,
                  fillColor: _surfaceBg,
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: _suDungBhyt ? _emerald : const Color(0xFFE2E8F0)),
          ),
          child: Row(
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(
                  color: _suDungBhyt ? const Color(0xFFECFDF5) : _surfaceBg,
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(Icons.verified_user_outlined, color: _suDungBhyt ? _emerald : _inkMuted),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text('Sử dụng Bảo hiểm Y tế (BHYT)', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5, color: _inkPrimary)),
                    Text(
                      bhytCode.isNotEmpty
                          ? 'Số thẻ: $bhytCode • Mang theo khi đi khám'
                          : 'Mang theo thẻ BHYT / CCCD gắn chip khi đến khám',
                      style: const TextStyle(fontSize: 11.5, color: _inkMuted),
                    ),
                  ],
                ),
              ),
              Switch.adaptive(
                value: _suDungBhyt,
                activeTrackColor: _emerald,
                onChanged: (v) => setState(() => _suDungBhyt = v),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        _sectionCard(
          title: 'Dịch vụ khám đi kèm (tùy chọn)',
          icon: Icons.medical_services_outlined,
          trailing: _selectedServiceIds.isNotEmpty
              ? Text(
                  _moneyFmt.format(_totalPrice),
                  style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _brandBlue),
                )
              : null,
          child: Column(
            children: [
              if (_services.length > 5) ...[
                TextField(
                  onChanged: (v) => setState(() => _serviceQuery = v),
                  decoration: InputDecoration(
                    hintText: 'Tìm dịch vụ khám, xét nghiệm...',
                    hintStyle: const TextStyle(fontSize: 12.5, color: _inkMuted),
                    prefixIcon: const Icon(Icons.search_rounded, size: 18, color: _inkMuted),
                    isDense: true,
                    filled: true,
                    fillColor: _surfaceBg,
                    contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                  ),
                ),
                const SizedBox(height: 10),
              ],
              if (_filteredServices.isEmpty)
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 8),
                  child: Text('Không có dịch vụ riêng thuộc chuyên khoa này. Bác sĩ sẽ chỉ định thêm khi thăm khám.', style: TextStyle(fontSize: 12.5, color: _inkMuted)),
                )
              else
                ..._filteredServices.take(12).map((sv) {
                  final id = sv['MaDichVu'] as int;
                  final picked = _selectedServiceIds.contains(id);
                  final price = double.tryParse('${sv['Gia'] ?? 0}') ?? 0;
                  return GestureDetector(
                    onTap: () => setState(() {
                      if (picked) {
                        _selectedServiceIds.remove(id);
                      } else {
                        _selectedServiceIds.add(id);
                      }
                    }),
                    child: Container(
                      margin: const EdgeInsets.only(bottom: 8),
                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                      decoration: BoxDecoration(
                        color: picked ? const Color(0xFFF0F9FF) : _surfaceBg,
                        borderRadius: BorderRadius.circular(13),
                        border: Border.all(color: picked ? _brandBlue : Colors.transparent),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            picked ? Icons.check_box_rounded : Icons.check_box_outline_blank_rounded,
                            color: picked ? _brandBlue : const Color(0xFF94A3B8),
                            size: 21,
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              sv['TenDichVu']?.toString() ?? '',
                              style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: _inkPrimary),
                            ),
                          ),
                          Text(
                            _moneyFmt.format(price),
                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: _brandBlue),
                          ),
                        ],
                      ),
                    ),
                  );
                }),
            ],
          ),
        ),
      ],
    );
  }

  // ───────────────────────────────────────────────────────────────────────────
  // BƯỚC 4: XÁC NHẬN PHIẾU ĐĂNG KÝ KHÁM
  // ───────────────────────────────────────────────────────────────────────────
  Widget _buildStep4ReviewAndConfirm() {
    final reqDeposit = _policy['yeu_cau_coc'] == true || _policy['yeu_cau_coc'] == 1;
    final depositAmt = double.tryParse('${_policy['so_tien_coc'] ?? 0}') ?? 0;
    final pickedServices = _services.where((s) => _selectedServiceIds.contains(s['MaDichVu'])).toList();
    final slotLabel = _selectedSlot != null
        ? '${_fmtTime(_selectedSlot!['gio_bat_dau'])} - ${_fmtTime(_selectedSlot!['gio_ket_thuc'])}'
        : '${_selectedSchedule?['TenCa'] ?? ''} (${_fmtTime(_selectedSchedule?['GioBatDau'])} - ${_fmtTime(_selectedSchedule?['GioKetThuc'])})';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(20),
            border: Border.all(color: const Color(0xFFE2E8F0)),
            boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.04), blurRadius: 14, offset: const Offset(0, 6))],
          ),
          child: Column(
            children: [
              Container(
                width: double.infinity,
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
                decoration: const BoxDecoration(
                  color: Color(0xFFF0F9FF),
                  borderRadius: BorderRadius.vertical(top: Radius.circular(19)),
                ),
                child: const Row(
                  children: [
                    Icon(Icons.assignment_turned_in_rounded, color: _brandBlue, size: 20),
                    SizedBox(width: 8),
                    Text('Phiếu xác nhận đăng ký khám', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: _brandBlue)),
                  ],
                ),
              ),
              Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  children: [
                    _ticketRow('Người đi khám', _profileFullName(_selectedProfile)),
                    _ticketRow('Hình thức khám', _loaiKham == 'tai_kham' ? 'Tái khám' : 'Khám mới'),
                    if (_doiTuongUuTien.isNotEmpty) _ticketRow('Đối tượng ưu tiên', _priorityLabel(_doiTuongUuTien)),
                    _ticketRow('Bảo hiểm Y tế', _suDungBhyt ? 'Có sử dụng BHYT' : 'Không sử dụng'),
                    const Padding(padding: EdgeInsets.symmetric(vertical: 10), child: Divider(height: 1)),
                    _ticketRow('Chuyên khoa', '${_selectedSchedule?['TenKhoa'] ?? _selectedSchedule?['ChuyenKhoa'] ?? 'Đa khoa'}'),
                    _ticketRow('Bác sĩ khám', 'BS. ${_selectedSchedule?['TenBacSi'] ?? ''}'),
                    _ticketRow('Phòng khám', '${_selectedSchedule?['TenPhong'] ?? ''}'),
                    _ticketRow('Ngày khám', _fmtDateDisplay(_selectedSchedule?['Ngay']?.toString())),
                    _ticketRow('Khung giờ', slotLabel),
                    const Padding(padding: EdgeInsets.symmetric(vertical: 10), child: Divider(height: 1)),
                    _ticketRow('Lý do khám', _lyDoKhamCtrl.text.trim()),
                    if (_diUngCtrl.text.trim().isNotEmpty) _ticketRow('Dị ứng / Thuốc', _diUngCtrl.text.trim()),
                    if (pickedServices.isNotEmpty) ...[
                      const Padding(padding: EdgeInsets.symmetric(vertical: 10), child: Divider(height: 1)),
                      ...pickedServices.map((sv) => _ticketRow(
                            sv['TenDichVu']?.toString() ?? 'Dịch vụ',
                            _moneyFmt.format(double.tryParse('${sv['Gia'] ?? 0}') ?? 0),
                          )),
                      const SizedBox(height: 4),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text('Tổng phí khám & dịch vụ', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                          Text(_moneyFmt.format(_totalPrice), style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _brandBlue)),
                        ],
                      ),
                    ] else ...[
                      const Padding(padding: EdgeInsets.symmetric(vertical: 10), child: Divider(height: 1)),
                      _ticketRow('Phí khám ban đầu', 'Tính theo dịch vụ bác sĩ chỉ định'),
                    ],
                    if (reqDeposit && depositAmt > 0 && (_totalPrice == 0 || _totalPrice >= depositAmt)) ...[
                      const SizedBox(height: 6),
                      _ticketRow(
                        'Tiền cọc giữ chỗ',
                        '${_moneyFmt.format(depositAmt)} (trừ vào sao kê)',
                      ),
                      if (pickedServices.isNotEmpty)
                        _ticketRow(
                          'Dự kiến còn lại sau cọc',
                          _moneyFmt.format((_totalPrice - depositAmt).clamp(0, double.infinity)),
                        ),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ),
        if (reqDeposit && depositAmt > 0 && (_totalPrice == 0 || _totalPrice >= depositAmt)) ...[
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: const Color(0xFFFFFBEB),
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: const Color(0xFFFDE68A)),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(Icons.info_rounded, color: Color(0xFFD97706), size: 20),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'Chính sách đặt cọc: ${_moneyFmt.format(depositAmt)} (được khấu trừ trực tiếp vào bảng sao kê viện phí khi thanh toán; hoàn cọc 100% nếu hủy lịch trước ${_policy['hoan_coc_truoc_gio'] ?? 24} giờ).',
                    style: const TextStyle(fontSize: 12.5, color: Color(0xFF92400E), height: 1.4),
                  ),
                ),
              ],
            ),
          ),
        ] else ...[
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: const Color(0xFFECFDF5),
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: const Color(0xFFA7F3D0)),
            ),
            child: const Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(Icons.verified_rounded, color: Color(0xFF059669), size: 20),
                SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'Phí khám ≤ 50.000 đ: Miễn đặt cọc! Sau khi khám xong bạn thanh toán online (PayOS QR) và qua quầy thuốc nhận thuốc.',
                    style: TextStyle(fontSize: 12.5, color: Color(0xFF065F46), height: 1.4, fontWeight: FontWeight.w600),
                  ),
                ),
              ],
            ),
          ),
        ],
        const SizedBox(height: 12),
        Container(
          padding: const EdgeInsets.all(13),
          decoration: BoxDecoration(
            color: const Color(0xFFECFDF5),
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: const Color(0xFFA7F3D0)),
          ),
          child: const Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Icon(Icons.sync_rounded, color: _emerald, size: 19),
              SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Sau khi xác nhận, lịch hẹn sẽ đồng bộ ngay đến quầy Lễ tân & phòng Bác sĩ kèm Số thứ tự và Giờ dự kiến khám.',
                  style: TextStyle(fontSize: 12.5, color: Color(0xFF065F46), height: 1.35),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }

  // ───────────────────────────────────────────────────────────────────────────
  // SHARED CARD & BOTTOM BAR
  // ───────────────────────────────────────────────────────────────────────────
  Widget _sectionCard({
    required String title,
    required IconData icon,
    required Widget child,
    Widget? trailing,
  }) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 19, color: _brandBlue),
              const SizedBox(width: 8),
              Expanded(
                child: Text(title, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
              ),
              if (trailing != null) trailing,
            ],
          ),
          const SizedBox(height: 12),
          child,
        ],
      ),
    );
  }

  Widget _buildBottomActionBar() {
    final String primaryLabel = _step == 3
        ? 'Xác nhận đặt lịch'
        : (_step == 2 ? 'Xem lại & xác nhận' : 'Tiếp tục');

    return Container(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 18),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.06), blurRadius: 12, offset: const Offset(0, -3))],
      ),
      child: SafeArea(
        top: false,
        child: Row(
          children: [
            if (_step > 0) ...[
              OutlinedButton(
                onPressed: _submitting ? null : () => _goToStep(_step - 1),
                style: OutlinedButton.styleFrom(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                  side: const BorderSide(color: Color(0xFFCBD5E1)),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                ),
                child: const Text('Quay lại', style: TextStyle(fontWeight: FontWeight.w700, color: _inkPrimary)),
              ),
              const SizedBox(width: 10),
            ],
            Expanded(
              child: FilledButton(
                onPressed: (_submitting || _lockingSlot) ? null : _handleNextStep,
                style: FilledButton.styleFrom(
                  backgroundColor: _brandBlue,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                ),
                child: (_submitting || _lockingSlot)
                    ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2.2, color: Colors.white))
                    : Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Text(primaryLabel, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
                          const SizedBox(width: 6),
                          Icon(_step == 3 ? Icons.check_circle_outline_rounded : Icons.arrow_forward_rounded, size: 18),
                        ],
                      ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
