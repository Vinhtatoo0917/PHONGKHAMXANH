import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../services/hospital_api_service.dart';
import '../../services/push_notification_service.dart';
import 'ket_qua_kham_chi_tiet_view.dart';

class NhacUongThuocView extends StatefulWidget {
  const NhacUongThuocView({super.key});

  @override
  State<NhacUongThuocView> createState() => _NhacUongThuocViewState();
}

class _NhacUongThuocViewState extends State<NhacUongThuocView> {
  static const _navyDark = Color(0xFF072E54);
  static const _navyMid = Color(0xFF0B557A);
  static const _tealBright = Color(0xFF0E7C94);
  static const _brandBlue = Color(0xFF0F4C81);
  static const _surfaceBg = Color(0xFFF3F6FA);
  static const _inkPrimary = Color(0xFF0F172A);
  static const _inkMuted = Color(0xFF64748B);
  static const _emerald = Color(0xFF059669);

  static const _allSessions = <(String, String, IconData, String)>[
    ('sang', 'Sáng', Icons.wb_sunny_outlined, '07:30'),
    ('trua', 'Trưa', Icons.light_mode_outlined, '12:00'),
    ('chieu', 'Chiều', Icons.wb_twilight_rounded, '17:30'),
    ('toi', 'Tối', Icons.nights_stay_outlined, '20:30'),
  ];

  bool _loading = true;
  String? _error;
  String _sessionFilter = 'all'; // all | sang | trua | chieu | toi
  int? _patientFilterId;

  List<Map<String, dynamic>> _items = [];
  Map<String, String> _takenTimes = {}; // prefKey -> "HH:mm"
  Map<String, String> _reminderHours = {
    'sang': '07:30',
    'trua': '12:00',
    'chieu': '17:30',
    'toi': '20:30',
  };

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  String _todayPrefix() => DateFormat('yyyy-MM-dd').format(DateTime.now());
  String _todayDisplay() => DateFormat('dd/MM/yyyy').format(DateTime.now());

  String _prefKey(dynamic maChiTiet, String session) =>
      'med_taken_${_todayPrefix()}_${maChiTiet}_$session';

  String _prefTimeKey(dynamic maChiTiet, String session) =>
      'med_taken_time_${_todayPrefix()}_${maChiTiet}_$session';

  List<String> _sessionsForItem(Map<String, dynamic> item) {
    final dose = (item['LieuDung']?.toString() ?? '').toLowerCase();
    final matched = <String>[];
    if (dose.contains('sáng') || dose.contains('sang')) matched.add('sang');
    if (dose.contains('trưa') || dose.contains('trua')) matched.add('trua');
    if (dose.contains('chiều') || dose.contains('chieu')) matched.add('chieu');
    if (dose.contains('tối') || dose.contains('toi') || dose.contains('đêm')) matched.add('toi');
    if (matched.isNotEmpty) return matched;

    if (dose.contains('1 lần') || dose.contains('1 lan') || dose.contains('ngày 1')) {
      return ['sang'];
    }
    if (dose.contains('2 lần') || dose.contains('2 lan') || dose.contains('ngày 2')) {
      return ['sang', 'toi'];
    }
    return ['sang', 'trua', 'toi'];
  }

  Future<void> _loadData() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final prefs = await SharedPreferences.getInstance();
      final savedHours = <String, String>{};
      for (final s in _allSessions) {
        savedHours[s.$1] = prefs.getString('med_hour_${s.$1}') ?? s.$4;
      }

      final res = await HospitalApiService.get('/benhnhan/nhac-uong-thuoc');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is List) {
        final list = List<Map<String, dynamic>>.from(
          (res['data'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
        );
        final taken = <String, String>{};
        for (final item in list) {
          for (final s in _allSessions) {
            final k = _prefKey(item['MaChiTiet'], s.$1);
            if (prefs.getBool(k) == true) {
              taken[k] = prefs.getString(_prefTimeKey(item['MaChiTiet'], s.$1)) ?? '';
            }
          }
        }
        setState(() {
          _reminderHours = savedHours;
          _items = list;
          _takenTimes = taken;
          _loading = false;
        });
        _syncMedicationNotifications(list, savedHours);
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được đơn thuốc.';
          _loading = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = 'Lỗi kết nối: ${e.toString().replaceFirst('Exception: ', '')}';
        _loading = false;
      });
    }
  }

  Future<void> _toggleDose(dynamic maChiTiet, String session) async {
    final key = _prefKey(maChiTiet, session);
    final timeKey = _prefTimeKey(maChiTiet, session);
    final nextValue = !_takenTimes.containsKey(key);
    final nowStr = DateFormat('HH:mm').format(DateTime.now());
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(key, nextValue);
    if (nextValue) {
      await prefs.setString(timeKey, nowStr);
    } else {
      await prefs.remove(timeKey);
    }
    if (!mounted) return;
    setState(() {
      if (nextValue) {
        _takenTimes[key] = nowStr;
      } else {
        _takenTimes.remove(key);
      }
    });
  }

  Future<void> _markAllInSession(String session) async {
    final prefs = await SharedPreferences.getInstance();
    final nowStr = DateFormat('HH:mm').format(DateTime.now());
    final updated = Map<String, String>.from(_takenTimes);
    for (final item in _filteredItems) {
      if (!_sessionsForItem(item).contains(session)) continue;
      final k = _prefKey(item['MaChiTiet'], session);
      final tk = _prefTimeKey(item['MaChiTiet'], session);
      await prefs.setBool(k, true);
      await prefs.setString(tk, nowStr);
      updated[k] = nowStr;
    }
    if (!mounted) return;
    setState(() => _takenTimes = updated);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('Đã đánh dấu uống đủ cữ ${_sessionLabel(session)} lúc $nowStr'),
        behavior: SnackBarBehavior.floating,
        backgroundColor: _emerald,
      ),
    );
  }

  String _sessionLabel(String code) {
    for (final s in _allSessions) {
      if (s.$1 == code) return s.$2;
    }
    return code;
  }

  IconData _sessionIcon(String code) {
    for (final s in _allSessions) {
      if (s.$1 == code) return s.$3;
    }
    return Icons.schedule_rounded;
  }

  String _fmtDate(dynamic raw) {
    final s = raw?.toString().trim() ?? '';
    if (s.length < 10) return s;
    final p = s.substring(0, 10).split('-');
    return p.length == 3 ? '${p[2]}/${p[1]}/${p[0]}' : s;
  }

  List<Map<String, dynamic>> get _distinctPatients {
    final map = <int, String>{};
    for (final it in _items) {
      final id = int.tryParse('${it['MaBenhNhan'] ?? ''}');
      final name = it['TenBenhNhan']?.toString().trim() ?? '';
      if (id != null && name.isNotEmpty && !map.containsKey(id)) {
        map[id] = name;
      }
    }
    return map.entries.map((e) => {'id': e.key, 'name': e.value}).toList();
  }

  List<Map<String, dynamic>> get _filteredItems {
    return _items.where((item) {
      if (_patientFilterId != null && int.tryParse('${item['MaBenhNhan'] ?? ''}') != _patientFilterId) {
        return false;
      }
      if (_sessionFilter != 'all' && !_sessionsForItem(item).contains(_sessionFilter)) {
        return false;
      }
      return true;
    }).toList();
  }

  Future<int> _syncMedicationNotifications(
    List<Map<String, dynamic>> items,
    Map<String, String> hours,
  ) async {
    final sessionMeds = <String, List<String>>{
      'sang': [],
      'trua': [],
      'chieu': [],
      'toi': [],
    };
    for (final item in items) {
      final name = (item['TenThuoc'] ?? 'Thuốc').toString().trim();
      for (final s in _sessionsForItem(item)) {
        final list = sessionMeds[s];
        if (list != null && !list.contains(name)) {
          list.add(name);
        }
      }
    }
    return PushNotificationService.scheduleMedicationReminders(
      sessionHours: hours,
      sessionMeds: sessionMeds,
    );
  }

  Future<void> _openReminderTimeSheet() async {
    final temp = Map<String, String>.from(_reminderHours);
    final saved = await showModalBottomSheet<bool>(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440),
            child: Container(
              decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)))),
                  const SizedBox(height: 14),
                  const Text('Cài đặt khung giờ uống thuốc', style: TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                  const SizedBox(height: 4),
                  const Text('Tùy chỉnh giờ uống phù hợp với lịch sinh hoạt hằng ngày của bạn.', style: TextStyle(fontSize: 12, color: _inkMuted)),
                  const SizedBox(height: 14),
                  ..._allSessions.map((s) {
                    final current = temp[s.$1] ?? s.$4;
                    return Container(
                      margin: const EdgeInsets.only(bottom: 8),
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                      decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(13)),
                      child: Row(
                        children: [
                          Icon(s.$3, size: 19, color: _brandBlue),
                          const SizedBox(width: 10),
                          Expanded(child: Text('Buổi ${s.$2}', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: _inkPrimary))),
                          TextButton(
                            onPressed: () async {
                              final parts = current.split(':');
                              final initial = TimeOfDay(
                                hour: int.tryParse(parts.first) ?? 8,
                                minute: parts.length > 1 ? (int.tryParse(parts[1]) ?? 0) : 0,
                              );
                              final picked = await showTimePicker(context: ctx, initialTime: initial);
                              if (picked != null) {
                                final str = '${picked.hour.toString().padLeft(2, '0')}:${picked.minute.toString().padLeft(2, '0')}';
                                setS(() => temp[s.$1] = str);
                              }
                            },
                            child: Text(current, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w900, color: _brandBlue)),
                          ),
                        ],
                      ),
                    );
                  }),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () async {
                            final ok = await PushNotificationService
                                .scheduleTestMedicationReminderInSeconds(5);
                            if (ctx.mounted) {
                              ScaffoldMessenger.of(ctx).showSnackBar(
                                SnackBar(
                                  content: Text(
                                    ok
                                        ? 'Đã hẹn chuông nhắc thử sau 5 giây — bạn có thể thoát ra màn hình chính để xem!'
                                        : 'Chỉ hỗ trợ hẹn giờ thông báo trên điện thoại Android/iOS.',
                                  ),
                                  behavior: SnackBarBehavior.floating,
                                  backgroundColor: _emerald,
                                ),
                              );
                            }
                          },
                          icon: const Icon(Icons.notifications_active_outlined, size: 16),
                          label: const Text('Thử sau 5s', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5)),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: _brandBlue,
                            side: const BorderSide(color: _brandBlue),
                            padding: const EdgeInsets.symmetric(vertical: 13),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        flex: 2,
                        child: FilledButton(
                          onPressed: () => Navigator.pop(ctx, true),
                          style: FilledButton.styleFrom(
                            backgroundColor: _brandBlue,
                            padding: const EdgeInsets.symmetric(vertical: 13),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                          ),
                          child: const Text('Lưu & Đặt báo thức', style: TextStyle(fontWeight: FontWeight.w800)),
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
    );

    if (saved == true) {
      final prefs = await SharedPreferences.getInstance();
      for (final e in temp.entries) {
        await prefs.setString('med_hour_${e.key}', e.value);
      }
      if (mounted) {
        setState(() => _reminderHours = temp);
      }
      final cnt = await _syncMedicationNotifications(_items, temp);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              cnt > 0
                  ? 'Đã đặt lịch thông báo uống thuốc đúng giờ cho $cnt cữ mỗi ngày!'
                  : 'Đã lưu khung giờ nhắc (chưa có đơn thuốc đang dùng để hẹn báo thức).',
            ),
            behavior: SnackBarBehavior.floating,
            backgroundColor: _emerald,
          ),
        );
      }
    }
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // BUILD
  // ═══════════════════════════════════════════════════════════════════════════
  @override
  Widget build(BuildContext context) {
    final visible = _filteredItems;
    final patients = _distinctPatients;

    int totalDoses = 0;
    int takenDoses = 0;
    for (final it in _items) {
      if (_patientFilterId != null && int.tryParse('${it['MaBenhNhan'] ?? ''}') != _patientFilterId) continue;
      for (final s in _sessionsForItem(it)) {
        totalDoses++;
        if (_takenTimes.containsKey(_prefKey(it['MaChiTiet'], s))) {
          takenDoses++;
        }
      }
    }
    final progress = totalDoses > 0 ? (takenDoses / totalDoses).clamp(0.0, 1.0) : 0.0;

    return Scaffold(
      backgroundColor: _surfaceBg,
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Container(
            color: _surfaceBg,
            child: Column(
              children: [
                _buildHeader(),
                Expanded(
                  child: _loading
                      ? const Center(child: CircularProgressIndicator(color: _brandBlue))
                      : _error != null
                          ? Center(
                              child: Padding(
                                padding: const EdgeInsets.all(24),
                                child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: _inkPrimary)),
                                    const SizedBox(height: 12),
                                    FilledButton(onPressed: _loadData, style: FilledButton.styleFrom(backgroundColor: _brandBlue), child: const Text('Thử lại')),
                                  ],
                                ),
                              ),
                            )
                          : _items.isEmpty
                              ? _buildEmptyState()
                              : RefreshIndicator(
                                  color: _brandBlue,
                                  onRefresh: _loadData,
                                  child: ListView(
                                    padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
                                    children: [
                                      _buildProgressCard(takenDoses, totalDoses, progress),
                                      const SizedBox(height: 12),
                                      _buildSessionFilters(patients),
                                      if (_sessionFilter != 'all' && visible.isNotEmpty) ...[
                                        const SizedBox(height: 10),
                                        SizedBox(
                                          width: double.infinity,
                                          child: OutlinedButton.icon(
                                            onPressed: () => _markAllInSession(_sessionFilter),
                                            icon: const Icon(Icons.done_all_rounded, size: 17),
                                            label: Text(
                                              'Đánh dấu đã uống hết buổi ${_sessionLabel(_sessionFilter)} (${visible.length} thuốc)',
                                              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
                                            ),
                                            style: OutlinedButton.styleFrom(
                                              foregroundColor: _emerald,
                                              side: const BorderSide(color: Color(0xFFA7F3D0)),
                                              backgroundColor: const Color(0xFFECFDF5),
                                              padding: const EdgeInsets.symmetric(vertical: 10),
                                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(13)),
                                            ),
                                          ),
                                        ),
                                      ],
                                      const SizedBox(height: 12),
                                      if (visible.isEmpty)
                                        Container(
                                          padding: const EdgeInsets.all(24),
                                          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(18), border: Border.all(color: const Color(0xFFE2E8F0))),
                                          child: Center(
                                            child: Text('Không có thuốc nào cần uống vào buổi ${_sessionLabel(_sessionFilter)}.', style: const TextStyle(color: _inkMuted, fontSize: 13)),
                                          ),
                                        )
                                      else
                                        ...visible.map(_buildMedicationCard),
                                    ],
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
          padding: const EdgeInsets.fromLTRB(8, 8, 10, 14),
          child: Row(
            children: [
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
                    const Text('Nhắc uống thuốc', style: TextStyle(color: Colors.white, fontSize: 17.5, fontWeight: FontWeight.w800)),
                    Text('Hôm nay • ${_todayDisplay()} • Đồng bộ đơn thuốc BS', style: const TextStyle(color: Colors.white70, fontSize: 11.5)),
                  ],
                ),
              ),
              IconButton(
                onPressed: _openReminderTimeSheet,
                tooltip: 'Cài đặt giờ uống',
                icon: const Icon(Icons.alarm_rounded, color: Colors.white, size: 21),
              ),
              IconButton(
                onPressed: _loadData,
                icon: const Icon(Icons.refresh_rounded, color: Colors.white, size: 21),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildProgressCard(int taken, int total, double progress) {
    final pct = (progress * 100).round();
    final allDone = total > 0 && taken >= total;
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: allDone ? [_emerald, const Color(0xFF0D9488)] : [_navyDark, _navyMid],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20),
        boxShadow: [BoxShadow(color: _navyDark.withValues(alpha: 0.18), blurRadius: 14, offset: const Offset(0, 5))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.18), borderRadius: BorderRadius.circular(13)),
                child: Icon(allDone ? Icons.verified_rounded : Icons.medication_rounded, color: Colors.white, size: 24),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      allDone ? 'Hoàn thành uống thuốc hôm nay!' : 'Tiến độ uống thuốc hôm nay',
                      style: const TextStyle(color: Colors.white, fontSize: 15, fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      'Đã uống $taken / $total cữ thuốc trong ngày',
                      style: const TextStyle(color: Colors.white70, fontSize: 12.5),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(12)),
                child: Text('$pct%', style: TextStyle(fontSize: 14, fontWeight: FontWeight.w900, color: allDone ? _emerald : _navyDark)),
              ),
            ],
          ),
          const SizedBox(height: 12),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(
              value: progress,
              minHeight: 7,
              backgroundColor: Colors.white.withValues(alpha: 0.22),
              color: allDone ? Colors.white : const Color(0xFF34D399),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSessionFilters(List<Map<String, dynamic>> patients) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          height: 36,
          child: ListView(
            scrollDirection: Axis.horizontal,
            children: [
              _sessionPill('all', 'Tất cả'),
              ..._allSessions.map((s) => Padding(
                    padding: const EdgeInsets.only(left: 7),
                    child: _sessionPill(s.$1, '${s.$2} (${_reminderHours[s.$1] ?? s.$4})'),
                  )),
            ],
          ),
        ),
        if (patients.length > 1) ...[
          const SizedBox(height: 8),
          SizedBox(
            height: 30,
            child: ListView(
              scrollDirection: Axis.horizontal,
              children: [
                _patientPill('Tất cả hồ sơ', null),
                ...patients.map((p) => Padding(
                      padding: const EdgeInsets.only(left: 6),
                      child: _patientPill(p['name'] as String, p['id'] as int),
                    )),
              ],
            ),
          ),
        ],
      ],
    );
  }

  Widget _sessionPill(String key, String label) {
    final active = _sessionFilter == key;
    return GestureDetector(
      onTap: () => setState(() => _sessionFilter = key),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: active ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
        ),
        child: Text(label, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : _inkPrimary)),
      ),
    );
  }

  Widget _patientPill(String label, int? id) {
    final active = _patientFilterId == id;
    return GestureDetector(
      onTap: () => setState(() => _patientFilterId = id),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: active ? const Color(0xFFE0F2FE) : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
        ),
        child: Text(label, style: TextStyle(fontSize: 11.5, fontWeight: active ? FontWeight.w700 : FontWeight.w500, color: active ? _brandBlue : _inkMuted)),
      ),
    );
  }

  Widget _buildEmptyState() {
    return RefreshIndicator(
      color: _brandBlue,
      onRefresh: _loadData,
      child: ListView(
        padding: const EdgeInsets.symmetric(horizontal: 28),
        children: [
          const SizedBox(height: 68),
          Container(
            width: 72,
            height: 72,
            decoration: const BoxDecoration(color: Color(0xFFE0F2FE), shape: BoxShape.circle),
            child: const Icon(Icons.medication_outlined, size: 36, color: _brandBlue),
          ),
          const SizedBox(height: 14),
          const Text('Chưa có đơn thuốc cần nhắc', textAlign: TextAlign.center, style: TextStyle(fontSize: 15.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
          const SizedBox(height: 6),
          const Text(
            'Khi bác sĩ kê đơn thuốc, lịch nhắc từng cữ Sáng/Trưa/Chiều/Tối sẽ tự động đồng bộ tại đây.',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 12.5, color: _inkMuted, height: 1.45),
          ),
        ],
      ),
    );
  }

  Widget _buildMedicationCard(Map<String, dynamic> item) {
    final ten = item['TenThuoc']?.toString() ?? 'Thuốc';
    final hamLuong = item['HamLuong']?.toString().trim() ?? '';
    final lieuDung = item['LieuDung']?.toString().trim() ?? '';
    final soLuong = item['SoLuong']?.toString() ?? '';
    final donVi = item['DonViTinh']?.toString() ?? '';
    final soNgay = item['so_ngay_dung']?.toString() ?? '';
    final bs = item['TenBacSi']?.toString() ?? '';
    final maLk = int.tryParse('${item['MaLichKham'] ?? ''}');
    final rxStatus = item['TrangThaiDonThuoc']?.toString() ?? '';
    final dispensed = rxStatus == 'da_cap' || rxStatus == 'da_cap_phat' || rxStatus == 'completed';
    final itemSessions = _sessionsForItem(item);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [BoxShadow(color: _inkPrimary.withValues(alpha: 0.035), blurRadius: 10, offset: const Offset(0, 3))],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(color: const Color(0xFFE0F2FE), borderRadius: BorderRadius.circular(12)),
                child: const Icon(Icons.medication_rounded, color: _brandBlue, size: 21),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '$ten${hamLuong.isNotEmpty ? ' ($hamLuong)' : ''}',
                      style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _inkPrimary),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      'SL: $soLuong $donVi${soNgay.isNotEmpty ? ' • $soNgay ngày' : ''}${bs.isNotEmpty ? ' • BS. $bs' : ''}',
                      style: const TextStyle(fontSize: 12, color: _inkMuted),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                decoration: BoxDecoration(
                  color: (dispensed ? _emerald : const Color(0xFFD97706)).withValues(alpha: 0.12),
                  borderRadius: BorderRadius.circular(8),
                ),
                child: Text(
                  dispensed ? 'Đã cấp phát' : 'Đơn đã ký',
                  style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800, color: dispensed ? _emerald : const Color(0xFFD97706)),
                ),
              ),
            ],
          ),
          if (lieuDung.isNotEmpty) ...[
            const SizedBox(height: 9),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
              decoration: BoxDecoration(color: const Color(0xFFF0F9FF), borderRadius: BorderRadius.circular(10)),
              child: Row(
                children: [
                  const Icon(Icons.info_outline_rounded, size: 15, color: _brandBlue),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text('Liều dùng: $lieuDung', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _brandBlue)),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 11),
          Row(
            children: itemSessions.map((sCode) {
              final k = _prefKey(item['MaChiTiet'], sCode);
              final checked = _takenTimes.containsKey(k);
              final takenAt = _takenTimes[k] ?? '';
              final hour = _reminderHours[sCode] ?? '';
              return Expanded(
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 3),
                  child: InkWell(
                    onTap: () => _toggleDose(item['MaChiTiet'], sCode),
                    borderRadius: BorderRadius.circular(13),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 160),
                      padding: const EdgeInsets.symmetric(vertical: 9, horizontal: 4),
                      decoration: BoxDecoration(
                        color: checked ? const Color(0xFFECFDF5) : _surfaceBg,
                        borderRadius: BorderRadius.circular(13),
                        border: Border.all(color: checked ? _emerald : const Color(0xFFCBD5E1), width: checked ? 1.5 : 1),
                      ),
                      child: Column(
                        children: [
                          Icon(checked ? Icons.check_circle_rounded : _sessionIcon(sCode), size: 19, color: checked ? _emerald : _brandBlue),
                          const SizedBox(height: 3),
                          Text(
                            _sessionLabel(sCode),
                            style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: checked ? _emerald : _inkPrimary),
                          ),
                          Text(
                            checked && takenAt.isNotEmpty ? 'Lúc $takenAt' : hour,
                            style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w600, color: checked ? _emerald : _inkMuted),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              );
            }).toList(),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              Text(
                'Đơn #${item['MaDonThuoc'] ?? ''} • Kê ngày ${_fmtDate(item['NgayKe'])}',
                style: const TextStyle(fontSize: 11, color: _inkMuted),
              ),
              const Spacer(),
              if (maLk != null)
                GestureDetector(
                  onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => KetQuaKhamChiTietView(maLichKham: maLk))),
                  child: const Text('Xem lần khám →', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: _brandBlue)),
                ),
            ],
          ),
        ],
      ),
    );
  }
}
