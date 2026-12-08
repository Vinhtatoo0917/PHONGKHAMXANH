import 'dart:async';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/qr_code_box.dart';
import 'dat_lich_kham_view.dart';

class LiveQueueView extends StatefulWidget {
  final bool embedded;
  final int? initialDoctorId;

  const LiveQueueView({
    super.key,
    this.embedded = false,
    this.initialDoctorId,
  });

  @override
  State<LiveQueueView> createState() => _LiveQueueViewState();
}

class _LiveQueueViewState extends State<LiveQueueView> with WidgetsBindingObserver {
  static const _navyDark = Color(0xFF072E54);
  static const _navyMid = Color(0xFF0B557A);
  static const _tealBright = Color(0xFF0E7C94);
  static const _brandBlue = Color(0xFF0F4C81);
  static const _surfaceBg = Color(0xFFF3F6FA);
  static const _inkPrimary = Color(0xFF0F172A);
  static const _inkMuted = Color(0xFF64748B);
  static const _emerald = Color(0xFF059669);

  int _tabIndex = 0; // 0: Số của tôi, 1: Bảng chờ phòng khám

  bool _loadingMine = true;
  String? _mineError;
  List<Map<String, dynamic>> _myItems = [];

  bool _loadingDoctors = true;
  bool _loadingRoom = false;
  List<Map<String, dynamic>> _doctors = [];
  int? _selectedDoctorId;
  String _doctorQuery = '';
  Map<String, dynamic>? _roomData;
  String? _roomError;

  String _lastUpdated = '';
  Timer? _pollTimer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _selectedDoctorId = widget.initialDoctorId;
    _initAll();
    _startPolling();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _pollTimer?.cancel();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _startPolling();
      _refreshActiveSilently();
    } else if (state == AppLifecycleState.paused || state == AppLifecycleState.inactive) {
      _pollTimer?.cancel();
      _pollTimer = null;
    }
  }

  void _startPolling() {
    _pollTimer?.cancel();
    _pollTimer = Timer.periodic(const Duration(seconds: 10), (_) => _refreshActiveSilently());
  }

  Future<void> _initAll() async {
    await Future.wait([
      _loadMyQueue(),
      _loadDoctors(),
    ]);
  }

  Future<void> _refreshActiveSilently() async {
    if (!mounted) return;
    if (_tabIndex == 0) {
      await _loadMyQueue(silent: true);
    } else if (_selectedDoctorId != null) {
      await _loadRoomQueue(_selectedDoctorId!, silent: true);
    }
  }

  Future<void> _loadMyQueue({bool silent = false}) async {
    if (!silent && mounted) {
      setState(() {
        _loadingMine = true;
        _mineError = null;
      });
    }
    try {
      final res = await HospitalApiService.get('/benhnhan/hang-doi-cua-toi');
      if (!mounted) return;
      final list = List<Map<String, dynamic>>.from(
        (res['data'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
      );
      setState(() {
        _myItems = list;
        _loadingMine = false;
        _mineError = null;
        _lastUpdated = DateFormat('HH:mm:ss').format(DateTime.now());
      });
    } catch (e) {
      if (!mounted) return;
      if (!silent) {
        setState(() {
          _mineError = e.toString().replaceFirst('Exception: ', '');
          _loadingMine = false;
        });
      }
    }
  }

  Future<void> _loadDoctors() async {
    try {
      final res = await HospitalApiService.get('/danh-muc/bac-si');
      if (!mounted) return;
      final list = List<Map<String, dynamic>>.from(
        (res['data'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
      );
      int? pickId = _selectedDoctorId;
      if (pickId == null && list.isNotEmpty) {
        pickId = int.tryParse(list.first['MaBacSi']?.toString() ?? '');
      }
      setState(() {
        _doctors = list;
        _selectedDoctorId = pickId;
        _loadingDoctors = false;
      });
      if (pickId != null) {
        await _loadRoomQueue(pickId);
      }
    } catch (_) {
      if (mounted) setState(() => _loadingDoctors = false);
    }
  }

  Future<void> _loadRoomQueue(int maBacSi, {bool silent = false}) async {
    if (!silent && mounted) {
      setState(() {
        _selectedDoctorId = maBacSi;
        _loadingRoom = true;
        _roomError = null;
      });
    }
    try {
      final res = await HospitalApiService.get('/hang-doi/bac-si/$maBacSi');
      if (!mounted || _selectedDoctorId != maBacSi) return;
      if (res['success'] == true && res['data'] is Map) {
        setState(() {
          _roomData = Map<String, dynamic>.from(res['data'] as Map);
          _loadingRoom = false;
          _roomError = null;
          _lastUpdated = DateFormat('HH:mm:ss').format(DateTime.now());
        });
      } else {
        setState(() {
          _roomError = res['message']?.toString() ?? 'Không tải được bảng chờ phòng khám';
          _loadingRoom = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      if (!silent) {
        setState(() {
          _roomError = e.toString().replaceFirst('Exception: ', '');
          _loadingRoom = false;
        });
      }
    }
  }

  String _fmtDate(dynamic raw) {
    final s = raw?.toString() ?? '';
    if (s.length < 10) return s;
    final parts = s.substring(0, 10).split('-');
    return parts.length == 3 ? '${parts[2]}/${parts[1]}/${parts[0]}' : s;
  }

  String _cleanTime(dynamic raw) {
    final s = raw?.toString() ?? '';
    return s.length >= 5 ? s.substring(0, 5) : s;
  }

  String _displaySlot(Map<String, dynamic> item) {
    final slot = item['KhungGioSlot'];
    if (slot is Map) {
      final a = _cleanTime(slot['gio_bat_dau']);
      final b = _cleanTime(slot['gio_ket_thuc']);
      if (a.isNotEmpty) return b.isNotEmpty ? '$a - $b' : a;
    }
    final a = _cleanTime(item['GioBatDau']);
    final b = _cleanTime(item['GioKetThuc']);
    if (a.isNotEmpty) return b.isNotEmpty ? '$a - $b' : a;
    return item['TenCa']?.toString() ?? '';
  }

  void _showQrSheet(Map<String, dynamic> item) {
    final qrData = item['MaQR']?.toString() ?? 'MEDICORE:LK:${item['MaLichKham']}';
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Container(
            margin: const EdgeInsets.fromLTRB(14, 20, 14, 20),
            decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(24)),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
                  decoration: const BoxDecoration(
                    gradient: LinearGradient(colors: [_navyDark, _tealBright]),
                    borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                  ),
                  child: Column(
                    children: [
                      const Text('Mã QR Check-in Lấy Số Thứ Tự', style: TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 3),
                      Text('Phiếu #${item['MaLichKham']} • ${item['TenBenhNhan'] ?? ''}', style: const TextStyle(color: Colors.white70, fontSize: 12.5)),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(20, 18, 20, 20),
                  child: Column(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: _surfaceBg,
                          borderRadius: BorderRadius.circular(18),
                          border: Border.all(color: const Color(0xFFE2E8F0)),
                        ),
                        child: Column(
                          children: [
                            QrCodeBox(data: qrData, size: 172),
                            const SizedBox(height: 8),
                            SelectableText(qrData, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: _brandBlue)),
                          ],
                        ),
                      ),
                      const SizedBox(height: 12),
                      Text(
                        '${item['TenPhong'] ?? 'Phòng khám'} • BS. ${item['TenBacSi'] ?? ''}\n${_fmtDate(item['Ngay'])} • ${_displaySlot(item)}',
                        textAlign: TextAlign.center,
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: _inkPrimary, height: 1.4),
                      ),
                      const SizedBox(height: 14),
                      SizedBox(
                        width: double.infinity,
                        child: FilledButton(
                          onPressed: () => Navigator.pop(ctx),
                          style: FilledButton.styleFrom(
                            backgroundColor: _brandBlue,
                            padding: const EdgeInsets.symmetric(vertical: 13),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                          ),
                          child: const Text('Đóng', style: TextStyle(fontWeight: FontWeight.w700)),
                        ),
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

  Future<void> _openJourneySheet(int maLichKham) async {
    try {
      final res = await HospitalApiService.get('/benhnhan/lo-trinh-kham/$maLichKham');
      if (!mounted) return;
      if (res['success'] != true || res['data'] is! Map) return;
      final data = Map<String, dynamic>.from(res['data'] as Map);
      final steps = List<Map<String, dynamic>>.from(data['steps'] ?? []);
      await showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        backgroundColor: Colors.transparent,
        builder: (_) => Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440, maxHeight: 620),
            child: Container(
              decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)))),
                    const SizedBox(height: 14),
                    Text('Lộ trình khám #$maLichKham', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _inkPrimary)),
                    const SizedBox(height: 10),
                    if ((data['next_instruction']?.toString() ?? '').isNotEmpty)
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(13),
                          border: Border.all(color: const Color(0xFF93C5FD)),
                        ),
                        child: Text(data['next_instruction'].toString(), style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _brandBlue)),
                      ),
                    const SizedBox(height: 14),
                    ...steps.map((st) {
                      final s = st['status']?.toString() ?? 'pending';
                      final icon = s == 'completed'
                          ? Icons.check_circle_rounded
                          : (s == 'current' ? Icons.radio_button_checked_rounded : Icons.circle_outlined);
                      final color = s == 'completed' ? _emerald : (s == 'current' ? _brandBlue : const Color(0xFF94A3B8));
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 11),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Icon(icon, color: color, size: 21),
                            const SizedBox(width: 11),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(st['title']?.toString() ?? '', style: TextStyle(fontSize: 13.5, fontWeight: s == 'current' ? FontWeight.w800 : FontWeight.w700, color: _inkPrimary)),
                                  if ((st['detail']?.toString() ?? '').isNotEmpty)
                                    Text(st['detail'].toString(), style: const TextStyle(fontSize: 12, color: _inkMuted)),
                                ],
                              ),
                            ),
                          ],
                        ),
                      );
                    }),
                  ],
                ),
              ),
            ),
          ),
        ),
      );
    } catch (_) {}
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // BUILD
  // ═══════════════════════════════════════════════════════════════════════════
  @override
  Widget build(BuildContext context) {
    final content = Center(
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 440),
        child: Container(
          color: _surfaceBg,
          child: Column(
            children: [
              _buildHeader(),
              Expanded(
                child: _tabIndex == 0 ? _buildMyQueueTab() : _buildRoomBoardTab(),
              ),
            ],
          ),
        ),
      ),
    );

    if (widget.embedded) {
      return ColoredBox(color: _surfaceBg, child: content);
    }
    return Scaffold(backgroundColor: _surfaceBg, body: content);
  }

  Widget _buildHeader() {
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
          padding: EdgeInsets.fromLTRB(widget.embedded ? 16 : 8, 10, 12, 16),
          child: Column(
            children: [
              Row(
                children: [
                  if (!widget.embedded)
                    IconButton(
                      onPressed: () {
                        if (Navigator.canPop(context)) Navigator.pop(context);
                      },
                      icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                    ),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Số thứ tự trực tiếp', style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 2),
                        Row(
                          children: [
                            Container(
                              width: 7,
                              height: 7,
                              decoration: const BoxDecoration(color: Color(0xFF34D399), shape: BoxShape.circle),
                            ),
                            const SizedBox(width: 6),
                            Text(
                              _lastUpdated.isNotEmpty ? 'Đồng bộ trực tiếp • $_lastUpdated' : 'Đồng bộ tự động mỗi 10 giây',
                              style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  IconButton(
                    onPressed: () {
                      if (_tabIndex == 0) {
                        _loadMyQueue();
                      } else if (_selectedDoctorId != null) {
                        _loadRoomQueue(_selectedDoctorId!);
                      }
                    },
                    tooltip: 'Cập nhật ngay',
                    icon: const Icon(Icons.refresh_rounded, color: Colors.white, size: 22),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Container(
                margin: EdgeInsets.symmetric(horizontal: widget.embedded ? 0 : 8),
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.14),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: _headerSegment(
                        label: 'Số của tôi${_myItems.isNotEmpty ? ' (${_myItems.length})' : ''}',
                        icon: Icons.confirmation_number_outlined,
                        active: _tabIndex == 0,
                        onTap: () => setState(() => _tabIndex = 0),
                      ),
                    ),
                    Expanded(
                      child: _headerSegment(
                        label: 'Bảng chờ phòng khám',
                        icon: Icons.tv_rounded,
                        active: _tabIndex == 1,
                        onTap: () => setState(() => _tabIndex = 1),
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

  Widget _headerSegment({
    required String label,
    required IconData icon,
    required bool active,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        padding: const EdgeInsets.symmetric(vertical: 9),
        decoration: BoxDecoration(
          color: active ? Colors.white : Colors.transparent,
          borderRadius: BorderRadius.circular(11),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, size: 15, color: active ? _navyDark : Colors.white70),
            const SizedBox(width: 6),
            Flexible(
              child: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: active ? _navyDark : Colors.white),
              ),
            ),
          ],
        ),
      ),
    );
  }

  // ───────────────────────────────────────────────────────────────────────────
  // TAB 0: SỐ CỦA TÔI
  // ───────────────────────────────────────────────────────────────────────────
  Widget _buildMyQueueTab() {
    if (_loadingMine) {
      return const Center(child: CircularProgressIndicator(color: _brandBlue));
    }
    if (_mineError != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.cloud_off_rounded, size: 36, color: Color(0xFFDC2626)),
              const SizedBox(height: 10),
              Text('Không thể tải hàng chờ: $_mineError', textAlign: TextAlign.center, style: const TextStyle(fontSize: 13.5, color: _inkPrimary)),
              const SizedBox(height: 14),
              FilledButton(onPressed: _loadMyQueue, style: FilledButton.styleFrom(backgroundColor: _brandBlue), child: const Text('Thử lại')),
            ],
          ),
        ),
      );
    }
    if (_myItems.isEmpty) {
      return RefreshIndicator(
        color: _brandBlue,
        onRefresh: _loadMyQueue,
        child: ListView(
          padding: const EdgeInsets.symmetric(horizontal: 24),
          children: [
            const SizedBox(height: 64),
            Container(
              width: 72,
              height: 72,
              decoration: const BoxDecoration(color: Color(0xFFE0F2FE), shape: BoxShape.circle),
              child: const Icon(Icons.confirmation_number_outlined, size: 34, color: _brandBlue),
            ),
            const SizedBox(height: 14),
            const Text('Bạn chưa có lượt chờ nào hôm nay', textAlign: TextAlign.center, style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
            const SizedBox(height: 6),
            const Text(
              'Khi đặt lịch và check-in tại quầy Lễ tân, số thứ tự và thời gian chờ thực tế sẽ hiển thị tự động tại đây.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 12.5, color: _inkMuted, height: 1.45),
            ),
            const SizedBox(height: 18),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                FilledButton.icon(
                  onPressed: () async {
                    await Navigator.push(context, MaterialPageRoute(builder: (_) => const DatLichKhamView()));
                    _loadMyQueue();
                  },
                  icon: const Icon(Icons.add_rounded, size: 18),
                  label: const Text('Đặt lịch khám', style: TextStyle(fontWeight: FontWeight.w700)),
                  style: FilledButton.styleFrom(
                    backgroundColor: _brandBlue,
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                  ),
                ),
                const SizedBox(width: 10),
                OutlinedButton(
                  onPressed: () => setState(() => _tabIndex = 1),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: _brandBlue,
                    side: const BorderSide(color: _brandBlue),
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                  ),
                  child: const Text('Xem bảng chờ', style: TextStyle(fontWeight: FontWeight.w700)),
                ),
              ],
            ),
          ],
        ),
      );
    }

    return RefreshIndicator(
      color: _brandBlue,
      onRefresh: _loadMyQueue,
      child: ListView.separated(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
        itemCount: _myItems.length,
        separatorBuilder: (_, _) => const SizedBox(height: 14),
        itemBuilder: (_, i) => _buildMyQueueCard(_myItems[i]),
      ),
    );
  }

  Widget _buildMyQueueCard(Map<String, dynamic> item) {
    final status = item['TrangThai']?.toString() ?? '';
    final isExamining = status == 'examining';
    final isWaitingCls = status == 'cho_ket_qua_xn';
    final checkedIn = item['da_checkin'] == true || item['da_checkin'] == 1;
    final hasVitals = item['da_do_sinh_hieu'] == true || item['da_do_sinh_hieu'] == 1;
    final isPriority = item['la_uu_tien'] == true || item['la_uu_tien'] == 1;
    final isLate = item['den_tre'] == true || item['den_tre'] == 1;
    final clsPending = int.tryParse('${item['cls_cho_ket_qua'] ?? 0}') ?? 0;

    final myNum = item['so_cua_toi'] != null ? '#${item['so_cua_toi']}' : '--';
    final serving = item['so_dang_kham'] != null ? '#${item['so_dang_kham']}' : '--';
    final ahead = int.tryParse('${item['so_nguoi_phia_truoc'] ?? 0}') ?? 0;
    final eta = int.tryParse('${item['uoc_tinh_cho_phut'] ?? 0}') ?? 0;
    final avgMin = int.tryParse('${item['thoi_gian_kham_tb_phut'] ?? 12}') ?? 12;
    final totalWaiting = int.tryParse('${item['tong_dang_cho_phong'] ?? 0}') ?? 0;
    final upNext = List<Map<String, dynamic>>.from(
      (item['chuan_bi_vao'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
    );

    Color accentColor;
    String statusTitle;
    if (isExamining) {
      accentColor = _emerald;
      statusTitle = 'Đang tới lượt khám!';
    } else if (isWaitingCls) {
      accentColor = const Color(0xFF7C3AED);
      statusTitle = 'Đang chờ kết quả CLS';
    } else if (checkedIn) {
      accentColor = _brandBlue;
      statusTitle = 'Đã check-in • Đang chờ gọi';
    } else {
      accentColor = const Color(0xFFD97706);
      statusTitle = 'Chưa check-in tại quầy';
    }

    String guidanceText;
    if (isExamining) {
      guidanceText = 'Mời bạn vào ${item['TenPhong'] ?? 'phòng khám'} gặp BS. ${item['TenBacSi'] ?? ''} ngay!';
    } else if (isWaitingCls) {
      guidanceText = clsPending > 0
          ? 'Còn $clsPending chỉ định CLS đang thực hiện. Khi có kết quả, vui lòng quay lại ${item['TenPhong'] ?? 'phòng khám'}.'
          : 'Kết quả CLS đã sẵn sàng, vui lòng quay lại ${item['TenPhong'] ?? 'phòng khám'} để bác sĩ kết luận.';
    } else if (!checkedIn) {
      guidanceText = 'Xuất trình mã QR tại quầy Lễ tân trước giờ khám 15 phút để check-in và nhận số thứ tự.';
    } else {
      guidanceText = 'Dự kiến chờ khoảng $eta phút (TB $avgMin phút/ca • $totalWaiting người đang chờ tại phòng).';
    }

    final maLk = int.tryParse('${item['MaLichKham'] ?? ''}');
    final maBs = int.tryParse('${item['MaBacSi'] ?? ''}');
    final khu = item['Khu']?.toString().trim() ?? '';

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: isExamining ? const Color(0xFF6EE7B7) : const Color(0xFFE2E8F0), width: isExamining ? 1.6 : 1),
        boxShadow: [BoxShadow(color: _inkPrimary.withValues(alpha: 0.045), blurRadius: 14, offset: const Offset(0, 5))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Top status strip
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 15, vertical: 10),
            decoration: BoxDecoration(
              color: accentColor.withValues(alpha: 0.1),
              borderRadius: const BorderRadius.vertical(top: Radius.circular(19)),
            ),
            child: Row(
              children: [
                Container(width: 8, height: 8, decoration: BoxDecoration(color: accentColor, shape: BoxShape.circle)),
                const SizedBox(width: 7),
                Expanded(
                  child: Text(
                    '$statusTitle • #${item['MaLichKham']}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: accentColor),
                  ),
                ),
                if (isPriority)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    decoration: BoxDecoration(color: const Color(0xFFFEF3C7), borderRadius: BorderRadius.circular(8)),
                    child: const Text('Ưu tiên', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFFB45309))),
                  ),
                if (isLate) ...[
                  const SizedBox(width: 5),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                    decoration: BoxDecoration(color: const Color(0xFFFEE2E2), borderRadius: BorderRadius.circular(8)),
                    child: const Text('Trễ lượt', style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: Color(0xFFDC2626))),
                  ),
                ],
              ],
            ),
          ),

          Padding(
            padding: const EdgeInsets.all(15),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Room & Doctor header
                Row(
                  children: [
                    Container(
                      width: 44,
                      height: 44,
                      decoration: BoxDecoration(
                        color: const Color(0xFFE0F2FE),
                        borderRadius: BorderRadius.circular(13),
                      ),
                      child: const Icon(Icons.meeting_room_rounded, color: _brandBlue, size: 22),
                    ),
                    const SizedBox(width: 11),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            '${item['TenPhong'] ?? 'Phòng khám'}${khu.isNotEmpty ? ' ($khu)' : ''}',
                            style: const TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _inkPrimary),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            'BS. ${item['TenBacSi'] ?? 'Đang phân công'} • ${item['ChuyenKhoa'] ?? 'Đa khoa'}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 12, color: _inkMuted, fontWeight: FontWeight.w600),
                          ),
                          Text(
                            'BN: ${item['TenBenhNhan'] ?? ''} • ${_fmtDate(item['Ngay'])} (${_displaySlot(item)})',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(fontSize: 11.5, color: Color(0xFF94A3B8)),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),

                const SizedBox(height: 14),

                // Big 3-column Queue Board
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
                  decoration: BoxDecoration(
                    color: _surfaceBg,
                    borderRadius: BorderRadius.circular(15),
                  ),
                  child: Row(
                    children: [
                      _bigStatCol('SỐ CỦA BẠN', myNum, isExamining ? _emerald : _brandBlue, large: true),
                      Container(width: 1, height: 38, color: const Color(0xFFE2E8F0)),
                      _bigStatCol('ĐANG GỌI', serving, _inkPrimary),
                      Container(width: 1, height: 38, color: const Color(0xFFE2E8F0)),
                      _bigStatCol('PHÍA TRƯỚC', '$ahead người', ahead == 0 && checkedIn ? _emerald : const Color(0xFFD97706)),
                    ],
                  ),
                ),

                const SizedBox(height: 12),

                // Mini 3-step hospital sync tracker
                Row(
                  children: [
                    _miniStepBadge('Check-in', checkedIn),
                    Expanded(child: Container(height: 1.5, color: checkedIn ? _emerald : const Color(0xFFE2E8F0))),
                    _miniStepBadge('Sinh hiệu', hasVitals),
                    Expanded(child: Container(height: 1.5, color: isExamining || isWaitingCls ? _emerald : const Color(0xFFE2E8F0))),
                    _miniStepBadge('Khám BS', isExamining || isWaitingCls),
                  ],
                ),

                const SizedBox(height: 12),

                // Guidance box
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                  decoration: BoxDecoration(
                    color: isExamining ? const Color(0xFFECFDF5) : const Color(0xFFF8FAFC),
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: isExamining ? const Color(0xFFA7F3D0) : const Color(0xFFE2E8F0)),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Icon(
                        isExamining ? Icons.campaign_rounded : Icons.schedule_rounded,
                        size: 17,
                        color: isExamining ? _emerald : _brandBlue,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          guidanceText,
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                            color: isExamining ? const Color(0xFF065F46) : const Color(0xFF334155),
                            height: 1.35,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

                if (upNext.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      const Text('Chuẩn bị vào: ', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: _inkMuted)),
                      Expanded(
                        child: Wrap(
                          spacing: 6,
                          runSpacing: 4,
                          children: upNext.map((u) => Container(
                                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                                decoration: BoxDecoration(color: const Color(0xFFE0F2FE), borderRadius: BorderRadius.circular(8)),
                                child: Text(
                                  '#${u['SoThuTu'] ?? '-'} ${u['TenBenhNhan'] ?? ''}',
                                  style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _brandBlue),
                                ),
                              )).toList(),
                        ),
                      ),
                    ],
                  ),
                ],

                const SizedBox(height: 12),

                // Quick action row
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    FilledButton.icon(
                      onPressed: () => _showQrSheet(item),
                      icon: const Icon(Icons.qr_code_2_rounded, size: 16),
                      label: Text(checkedIn ? 'Mã QR' : 'QR Check-in', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                      style: FilledButton.styleFrom(
                        backgroundColor: _brandBlue,
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                        visualDensity: VisualDensity.compact,
                      ),
                    ),
                    if (maBs != null)
                      OutlinedButton.icon(
                        onPressed: () {
                          setState(() => _tabIndex = 1);
                          _loadRoomQueue(maBs);
                        },
                        icon: const Icon(Icons.tv_rounded, size: 15),
                        label: const Text('Bảng phòng này', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _brandBlue,
                          side: const BorderSide(color: Color(0xFFBFDBFE)),
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ),
                    if (maLk != null)
                      OutlinedButton.icon(
                        onPressed: () => _openJourneySheet(maLk),
                        icon: const Icon(Icons.route_rounded, size: 15),
                        label: const Text('Lộ trình', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _inkPrimary,
                          side: const BorderSide(color: Color(0xFFCBD5E1)),
                          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(11)),
                          visualDensity: VisualDensity.compact,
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

  Widget _bigStatCol(String label, String value, Color valueColor, {bool large = false}) {
    return Expanded(
      child: Column(
        children: [
          Text(label, style: const TextStyle(fontSize: 10, fontWeight: FontWeight.w700, color: _inkMuted, letterSpacing: 0.4)),
          const SizedBox(height: 4),
          Text(
            value,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: TextStyle(
              fontSize: large ? 24 : 18,
              fontWeight: FontWeight.w800,
              color: valueColor,
              fontFeatures: const [FontFeature.tabularFigures()],
            ),
          ),
        ],
      ),
    );
  }

  Widget _miniStepBadge(String label, bool done) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(done ? Icons.check_circle_rounded : Icons.radio_button_unchecked_rounded, size: 15, color: done ? _emerald : const Color(0xFF94A3B8)),
        const SizedBox(width: 4),
        Text(
          label,
          style: TextStyle(fontSize: 11, fontWeight: done ? FontWeight.w700 : FontWeight.w500, color: done ? _emerald : _inkMuted),
        ),
      ],
    );
  }

  // ───────────────────────────────────────────────────────────────────────────
  // TAB 1: BẢNG CHỜ PHÒNG KHÁM (TV MODE)
  // ───────────────────────────────────────────────────────────────────────────
  Widget _buildRoomBoardTab() {
    final q = _doctorQuery.trim().toLowerCase();
    final filteredDocs = q.isEmpty
        ? _doctors
        : _doctors.where((d) {
            final name = '${d['ho'] ?? ''} ${d['ten'] ?? ''}'.toLowerCase();
            final ck = (d['ChuyenKhoa']?.toString() ?? d['TenKhoa']?.toString() ?? '').toLowerCase();
            return name.contains(q) || ck.contains(q);
          }).toList();

    final dangKham = _roomData?['dang_kham'] is Map ? Map<String, dynamic>.from(_roomData!['dang_kham'] as Map) : null;
    final bacSi = _roomData?['bac_si'] is Map ? Map<String, dynamic>.from(_roomData!['bac_si'] as Map) : null;
    final waitingList = List<Map<String, dynamic>>.from(
      (_roomData?['danh_sach_cho'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
    );

    return RefreshIndicator(
      color: _brandBlue,
      onRefresh: () async {
        if (_selectedDoctorId != null) await _loadRoomQueue(_selectedDoctorId!);
      },
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
        children: [
          // Search & Doctor selector pills
          Container(
            padding: const EdgeInsets.all(14),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Chọn Bác sĩ / Phòng khám', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                const SizedBox(height: 8),
                TextField(
                  onChanged: (v) => setState(() => _doctorQuery = v),
                  decoration: InputDecoration(
                    hintText: 'Tìm tên bác sĩ hoặc chuyên khoa...',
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
                if (_loadingDoctors)
                  const Center(child: Padding(padding: EdgeInsets.all(10), child: CircularProgressIndicator(strokeWidth: 2, color: _brandBlue)))
                else
                  SizedBox(
                    height: 40,
                    child: ListView.separated(
                      scrollDirection: Axis.horizontal,
                      itemCount: filteredDocs.take(20).length,
                      separatorBuilder: (_, _) => const SizedBox(width: 7),
                      itemBuilder: (_, idx) {
                        final doc = filteredDocs[idx];
                        final id = int.tryParse(doc['MaBacSi']?.toString() ?? '');
                        final full = '${doc['ho'] ?? ''} ${doc['ten'] ?? ''}'.trim();
                        final active = _selectedDoctorId == id;
                        return GestureDetector(
                          onTap: id != null ? () => _loadRoomQueue(id) : null,
                          child: Container(
                            padding: const EdgeInsets.symmetric(horizontal: 12),
                            alignment: Alignment.center,
                            decoration: BoxDecoration(
                              color: active ? _brandBlue : _surfaceBg,
                              borderRadius: BorderRadius.circular(20),
                              border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
                            ),
                            child: Text(
                              'BS. ${full.isNotEmpty ? full : '#$id'}',
                              style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : _inkPrimary),
                            ),
                          ),
                        );
                      },
                    ),
                  ),
              ],
            ),
          ),

          const SizedBox(height: 14),

          if (_loadingRoom)
            const Padding(padding: EdgeInsets.all(36), child: Center(child: CircularProgressIndicator(color: _brandBlue)))
          else if (_roomError != null)
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(18), border: Border.all(color: const Color(0xFFE2E8F0))),
              child: Text(_roomError!, textAlign: TextAlign.center, style: const TextStyle(color: Color(0xFFDC2626))),
            )
          else if (_roomData != null) ...[
            // Live TV Display Card
            Container(
              decoration: BoxDecoration(
                gradient: const LinearGradient(colors: [_navyDark, _navyMid], begin: Alignment.topLeft, end: Alignment.bottomRight),
                borderRadius: BorderRadius.circular(20),
                boxShadow: [BoxShadow(color: _navyDark.withValues(alpha: 0.2), blurRadius: 16, offset: const Offset(0, 6))],
              ),
              padding: const EdgeInsets.all(18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              _roomData!['ten_phong']?.toString() ?? 'Phòng khám chuyên khoa',
                              style: const TextStyle(color: Colors.white, fontSize: 16.5, fontWeight: FontWeight.w800),
                            ),
                            if (bacSi != null)
                              Text(
                                'BS. ${bacSi['TenBacSi'] ?? ''} • ${bacSi['ChuyenKhoa'] ?? ''}',
                                style: const TextStyle(color: Colors.white70, fontSize: 12),
                              ),
                          ],
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.16), borderRadius: BorderRadius.circular(12)),
                        child: Text(
                          _fmtDate(_roomData!['ngay']),
                          style: const TextStyle(color: Colors.white, fontSize: 11.5, fontWeight: FontWeight.w700),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(15),
                      border: Border.all(color: Colors.white.withValues(alpha: 0.2)),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text('ĐANG KHÁM', style: TextStyle(color: Color(0xFF6EE7B7), fontSize: 11, fontWeight: FontWeight.w800, letterSpacing: 0.8)),
                              const SizedBox(height: 4),
                              Text(
                                dangKham != null ? '${dangKham['TenBenhNhan'] ?? 'Bệnh nhân'}' : 'Chưa gọi lượt khám',
                                style: const TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.w700),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14)),
                          child: Text(
                            dangKham?['SoThuTu'] != null ? '#${dangKham!['SoThuTu']}' : '--',
                            style: const TextStyle(
                              color: _navyDark,
                              fontSize: 24,
                              fontWeight: FontWeight.w900,
                              fontFeatures: [FontFeature.tabularFigures()],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(child: _tvMetric('Đang chờ', '${_roomData!['tong_dang_cho'] ?? 0} người')),
                      const SizedBox(width: 10),
                      Expanded(child: _tvMetric('TB mỗi ca', '${_roomData!['thoi_gian_kham_tb_phut'] ?? 15} phút')),
                    ],
                  ),
                ],
              ),
            ),

            const SizedBox(height: 14),

            // Waiting list card
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(18),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text('Danh sách chờ đã check-in', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                      Text('${waitingList.length} lượt', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _brandBlue)),
                    ],
                  ),
                  const SizedBox(height: 10),
                  if (waitingList.isEmpty)
                    const Padding(
                      padding: EdgeInsets.symmetric(vertical: 14),
                      child: Center(
                        child: Text('Hiện chưa có bệnh nhân nào đang chờ tại phòng này.', style: TextStyle(fontSize: 12.5, color: _inkMuted)),
                      ),
                    )
                  else
                    ...waitingList.asMap().entries.map((entry) {
                      final idx = entry.key;
                      final w = entry.value;
                      final isNext = idx < 3;
                      final isPrio = w['la_uu_tien'] == 1 || w['la_uu_tien'] == true;
                      return Container(
                        margin: const EdgeInsets.only(bottom: 8),
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                        decoration: BoxDecoration(
                          color: isNext ? const Color(0xFFF0F9FF) : _surfaceBg,
                          borderRadius: BorderRadius.circular(13),
                          border: Border.all(color: isNext ? const Color(0xFFBAE6FD) : Colors.transparent),
                        ),
                        child: Row(
                          children: [
                            Container(
                              width: 40,
                              height: 34,
                              alignment: Alignment.center,
                              decoration: BoxDecoration(
                                color: isNext ? _brandBlue : Colors.white,
                                borderRadius: BorderRadius.circular(10),
                              ),
                              child: Text(
                                '#${w['SoThuTu'] ?? '-'}',
                                style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13, color: isNext ? Colors.white : _inkPrimary),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      Flexible(
                                        child: Text(
                                          w['TenBenhNhan']?.toString() ?? 'Bệnh nhân',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: _inkPrimary),
                                        ),
                                      ),
                                      if (isPrio) ...[
                                        const SizedBox(width: 6),
                                        Container(
                                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                                          decoration: BoxDecoration(color: const Color(0xFFFEF3C7), borderRadius: BorderRadius.circular(6)),
                                          child: const Text('Ưu tiên', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: Color(0xFFB45309))),
                                        ),
                                      ],
                                    ],
                                  ),
                                  Text(
                                    isNext ? 'Chuẩn bị vào phòng' : 'Đang chờ gọi',
                                    style: TextStyle(fontSize: 11, color: isNext ? _brandBlue : _inkMuted, fontWeight: FontWeight.w600),
                                  ),
                                ],
                              ),
                            ),
                            Text(
                              '~${w['uoc_tinh_cho_phut'] ?? 15} phút',
                              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _inkMuted),
                            ),
                          ],
                        ),
                      );
                    }),
                ],
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _tvMetric(String label, String value) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(label, style: const TextStyle(color: Colors.white70, fontSize: 12)),
          Text(value, style: const TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.w800)),
        ],
      ),
    );
  }
}
