import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';
import 'dat_lich_kham_view.dart';
import 'ket_qua_kham_chi_tiet_view.dart';

class BieuDoSucKhoeView extends StatefulWidget {
  const BieuDoSucKhoeView({super.key});

  @override
  State<BieuDoSucKhoeView> createState() => _BieuDoSucKhoeViewState();
}

class _BieuDoSucKhoeViewState extends State<BieuDoSucKhoeView> {
  static const _navyDark = Color(0xFF072E54);
  static const _navyMid = Color(0xFF0B557A);
  static const _tealBright = Color(0xFF0E7C94);
  static const _brandBlue = Color(0xFF0F4C81);
  static const _surfaceBg = Color(0xFFF3F6FA);
  static const _inkPrimary = Color(0xFF0F172A);
  static const _inkMuted = Color(0xFF64748B);
  static const _emerald = Color(0xFF059669);

  static const _metrics = <Map<String, String>>[
    {'key': 'huyet_ap_tam_thu', 'label': 'Huyết áp', 'unit': 'mmHg', 'ref': '90/60 – 139/89'},
    {'key': 'nhip_tim', 'label': 'Nhịp tim', 'unit': 'l/p', 'ref': '60 – 100'},
    {'key': 'nhiet_do', 'label': 'Nhiệt độ', 'unit': '°C', 'ref': '36.1 – 37.5'},
    {'key': 'spo2', 'label': 'SpO2', 'unit': '%', 'ref': '95 – 100'},
    {'key': 'bmi', 'label': 'BMI', 'unit': '', 'ref': '18.5 – 24.9'},
    {'key': 'can_nang', 'label': 'Cân nặng', 'unit': 'kg', 'ref': 'Theo dõi xu hướng'},
  ];

  bool _loading = true;
  String? _error;
  String _metric = 'huyet_ap_tam_thu';
  int? _activePatientId;

  List<Map<String, dynamic>> _profiles = [];
  List<Map<String, dynamic>> _history = [];
  List<String> _alerts = [];
  Map<String, dynamic>? _latest;

  @override
  void initState() {
    super.initState();
    _initLoad();
  }

  Future<void> _initLoad() async {
    try {
      final pRes = await HospitalApiService.get('/benhnhan/ho-so').catchError((_) => <String, dynamic>{});
      if (mounted && pRes['data'] is List) {
        _profiles = List<Map<String, dynamic>>.from(
          (pRes['data'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
        );
      }
    } catch (_) {}
    await _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final q = _activePatientId != null ? '?ma_benh_nhan=$_activePatientId' : '';
      final res = await HospitalApiService.get('/benhnhan/bieu-do-suc-khoe$q');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is Map) {
        final data = Map<String, dynamic>.from(res['data'] as Map);
        setState(() {
          _activePatientId ??= int.tryParse('${data['MaBenhNhan'] ?? ''}');
          _history = List<Map<String, dynamic>>.from(
            (data['history'] as List? ?? []).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
          );
          _alerts = List<String>.from((data['alerts'] as List? ?? []).map((e) => e.toString()));
          _latest = data['latest'] is Map ? Map<String, dynamic>.from(data['latest'] as Map) : null;
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được biểu đồ sức khỏe.';
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = 'Lỗi kết nối: ${e.toString().replaceFirst('Exception: ', '')}';
          _loading = false;
        });
      }
    }
  }

  Color _metricColor(String m) {
    switch (m) {
      case 'nhip_tim':
        return const Color(0xFFE11D48);
      case 'nhiet_do':
        return const Color(0xFFEA580C);
      case 'spo2':
        return _emerald;
      case 'bmi':
        return const Color(0xFF7C3AED);
      case 'can_nang':
        return const Color(0xFFD97706);
      default:
        return _brandBlue;
    }
  }

  Map<String, String> get _activeMetricMeta {
    for (final m in _metrics) {
      if (m['key'] == _metric) return m;
    }
    return _metrics.first;
  }

  String _fmtShortDate(dynamic raw) {
    final s = raw?.toString().trim() ?? '';
    if (s.length < 10) return s;
    final p = s.substring(0, 10).split('-');
    return p.length == 3 ? '${p[2]}/${p[1]}' : s;
  }

  String _fmtFullDateTime(dynamic raw) {
    final s = raw?.toString().trim() ?? '';
    if (s.length < 10) return s;
    final p = s.substring(0, 10).split('-');
    final d = p.length == 3 ? '${p[2]}/${p[1]}/${p[0]}' : s.substring(0, 10);
    final t = s.length >= 16 ? s.substring(11, 16) : '';
    return t.isNotEmpty ? '$t • $d' : d;
  }

  String _fmtNum(double v) => v == v.roundToDouble() ? v.toInt().toString() : v.toStringAsFixed(1);

  List<FlSpot> _spotsFor(String field) {
    final spots = <FlSpot>[];
    for (int i = 0; i < _history.length; i++) {
      final val = double.tryParse('${_history[i][field] ?? ''}');
      if (val != null) {
        spots.add(FlSpot(i.toDouble(), val));
      }
    }
    return spots;
  }

  (String, Color) _bpStatus(Map<String, dynamic> l) {
    final sys = double.tryParse('${l['huyet_ap_tam_thu'] ?? ''}');
    final dia = double.tryParse('${l['huyet_ap_tam_truong'] ?? ''}');
    if (sys == null) return ('--', _inkMuted);
    if (sys >= 140 || (dia != null && dia >= 90)) return ('Cao', const Color(0xFFDC2626));
    if (sys < 90) return ('Thấp', const Color(0xFFD97706));
    return ('Bình thường', _emerald);
  }

  (String, Color) _bmiStatus(Map<String, dynamic> l) {
    final bmi = double.tryParse('${l['bmi'] ?? ''}');
    if (bmi == null) return ('--', _inkMuted);
    if (bmi < 18.5) return ('Thiếu cân', const Color(0xFFD97706));
    if (bmi >= 25) return ('Thừa cân', const Color(0xFFDC2626));
    return ('Bình thường', _emerald);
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
                                    FilledButton(onPressed: _load, style: FilledButton.styleFrom(backgroundColor: _brandBlue), child: const Text('Thử lại')),
                                  ],
                                ),
                              ),
                            )
                          : RefreshIndicator(
                              color: _brandBlue,
                              onRefresh: _load,
                              child: ListView(
                                padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
                                children: [
                                  if (_profiles.length > 1) _buildProfileSwitcher(),
                                  if (_alerts.isNotEmpty) _buildAlertBox(),
                                  if (_latest != null) ...[
                                    _buildLatestVitalsGrid(_latest!),
                                    const SizedBox(height: 14),
                                  ],
                                  _buildChartCard(),
                                  const SizedBox(height: 14),
                                  _buildHistoryListCard(),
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
                    const Text('Biểu đồ sức khỏe', style: TextStyle(color: Colors.white, fontSize: 17.5, fontWeight: FontWeight.w800)),
                    Text(
                      _history.isNotEmpty ? '${_history.length} lần đo sinh hiệu • Đồng bộ Y tá & Bác sĩ' : 'Theo dõi sinh hiệu qua các lần khám',
                      style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                    ),
                  ],
                ),
              ),
              IconButton(
                onPressed: _load,
                icon: const Icon(Icons.refresh_rounded, color: Colors.white, size: 21),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildProfileSwitcher() {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: SizedBox(
        height: 36,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          itemCount: _profiles.length,
          separatorBuilder: (_, _) => const SizedBox(width: 8),
          itemBuilder: (_, i) {
            final p = _profiles[i];
            final id = int.tryParse('${p['MaBenhNhan'] ?? ''}');
            final active = _activePatientId == id;
            final name = '${p['ho'] ?? ''} ${p['ten'] ?? ''}'.trim();
            return GestureDetector(
              onTap: () {
                if (id != null && _activePatientId != id) {
                  setState(() => _activePatientId = id);
                  _load();
                }
              },
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 12),
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  color: active ? _brandBlue : Colors.white,
                  borderRadius: BorderRadius.circular(18),
                  border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
                ),
                child: Text(name, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : _inkPrimary)),
              ),
            );
          },
        ),
      ),
    );
  }

  Widget _buildAlertBox() {
    return Container(
      margin: const EdgeInsets.only(bottom: 14),
      padding: const EdgeInsets.all(13),
      decoration: BoxDecoration(
        color: const Color(0xFFFFFBEB),
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFFDE68A)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.warning_amber_rounded, size: 19, color: Color(0xFFD97706)),
              const SizedBox(width: 7),
              const Expanded(
                child: Text('Lưu ý chỉ số sức khỏe', style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF92400E))),
              ),
              TextButton(
                onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const DatLichKhamView())),
                style: TextButton.styleFrom(visualDensity: VisualDensity.compact, padding: const EdgeInsets.symmetric(horizontal: 6)),
                child: const Text('Đặt lịch khám →', style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: Color(0xFFB45309))),
              ),
            ],
          ),
          const SizedBox(height: 4),
          ..._alerts.map((a) => Text('• $a', style: const TextStyle(fontSize: 12, color: Color(0xFF92400E), height: 1.4))),
        ],
      ),
    );
  }

  Widget _buildLatestVitalsGrid(Map<String, dynamic> l) {
    final bpSt = _bpStatus(l);
    final bmiSt = _bmiStatus(l);
    final sys = l['huyet_ap_tam_thu'];
    final dia = l['huyet_ap_tam_truong'];

    return Container(
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.monitor_heart_outlined, size: 18, color: _brandBlue),
              const SizedBox(width: 7),
              const Expanded(
                child: Text('Lần đo gần nhất', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
              ),
              Text(_fmtFullDateTime(l['thoi_diem_do']), style: const TextStyle(fontSize: 11.5, color: _inkMuted, fontWeight: FontWeight.w600)),
            ],
          ),
          const SizedBox(height: 11),
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            crossAxisSpacing: 9,
            mainAxisSpacing: 9,
            childAspectRatio: 1.9,
            children: [
              _vitalCard(
                metricKey: 'huyet_ap_tam_thu',
                label: 'Huyết áp',
                value: sys != null ? '$sys/${dia ?? '-'} mmHg' : '--',
                badge: bpSt.$1,
                badgeColor: bpSt.$2,
              ),
              _vitalCard(
                metricKey: 'nhip_tim',
                label: 'Nhịp tim',
                value: l['nhip_tim'] != null ? '${l['nhip_tim']} l/p' : '--',
                badge: 'Mạch',
                badgeColor: const Color(0xFFE11D48),
              ),
              _vitalCard(
                metricKey: 'nhiet_do',
                label: 'Nhiệt độ',
                value: l['nhiet_do'] != null ? '${l['nhiet_do']} °C' : '--',
                badge: (double.tryParse('${l['nhiet_do'] ?? 0}') ?? 0) >= 38 ? 'Sốt' : 'Ổn định',
                badgeColor: (double.tryParse('${l['nhiet_do'] ?? 0}') ?? 0) >= 38 ? const Color(0xFFDC2626) : _emerald,
              ),
              _vitalCard(
                metricKey: 'spo2',
                label: 'SpO2',
                value: l['spo2'] != null ? '${l['spo2']} %' : '--',
                badge: (int.tryParse('${l['spo2'] ?? 100}') ?? 100) < 95 ? 'Thấp' : 'Tốt',
                badgeColor: (int.tryParse('${l['spo2'] ?? 100}') ?? 100) < 95 ? const Color(0xFFDC2626) : _emerald,
              ),
              _vitalCard(
                metricKey: 'bmi',
                label: 'Chỉ số BMI',
                value: l['bmi'] != null ? '${l['bmi']}' : '--',
                badge: bmiSt.$1,
                badgeColor: bmiSt.$2,
              ),
              _vitalCard(
                metricKey: 'can_nang',
                label: 'Cân nặng',
                value: l['can_nang'] != null ? '${l['can_nang']} kg' : '--',
                badge: l['chieu_cao'] != null ? '${l['chieu_cao']} cm' : 'Cơ thể',
                badgeColor: const Color(0xFFD97706),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _vitalCard({
    required String metricKey,
    required String label,
    required String value,
    required String badge,
    required Color badgeColor,
  }) {
    final selected = _metric == metricKey;
    return GestureDetector(
      onTap: () => setState(() => _metric = metricKey),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 9),
        decoration: BoxDecoration(
          color: selected ? const Color(0xFFF0F9FF) : _surfaceBg,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: selected ? _brandBlue : Colors.transparent, width: 1.5),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Row(
              children: [
                Expanded(child: Text(label, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: _inkMuted))),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1.5),
                  decoration: BoxDecoration(color: badgeColor.withValues(alpha: 0.14), borderRadius: BorderRadius.circular(6)),
                  child: Text(badge, style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: badgeColor)),
                ),
              ],
            ),
            const SizedBox(height: 5),
            Text(
              value,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 15.5,
                fontWeight: FontWeight.w900,
                color: selected ? _brandBlue : _inkPrimary,
                fontFeatures: const [FontFeature.tabularFigures()],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildChartCard() {
    final spots = _spotsFor(_metric);
    final isBp = _metric == 'huyet_ap_tam_thu';
    final diaSpots = isBp ? _spotsFor('huyet_ap_tam_truong') : <FlSpot>[];
    final activeColor = _metricColor(_metric);
    final meta = _activeMetricMeta;

    double? minV, maxV, avgV;
    if (spots.isNotEmpty) {
      final vals = spots.map((e) => e.y).toList();
      minV = vals.reduce((a, b) => a < b ? a : b);
      maxV = vals.reduce((a, b) => a > b ? a : b);
      avgV = vals.reduce((a, b) => a + b) / vals.length;
    }

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            height: 34,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: _metrics.length,
              separatorBuilder: (_, _) => const SizedBox(width: 7),
              itemBuilder: (_, i) {
                final m = _metrics[i];
                final active = _metric == m['key'];
                return GestureDetector(
                  onTap: () => setState(() => _metric = m['key']!),
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 11),
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: active ? _metricColor(m['key']!) : _surfaceBg,
                      borderRadius: BorderRadius.circular(18),
                    ),
                    child: Text(
                      m['label']!,
                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : _inkPrimary),
                    ),
                  ),
                );
              },
            ),
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '${meta['label']}${meta['unit']!.isNotEmpty ? ' (${meta['unit']})' : ''}',
                      style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: _inkPrimary),
                    ),
                    Text('Ngưỡng tham khảo: ${meta['ref']}', style: const TextStyle(fontSize: 11.5, color: _inkMuted)),
                  ],
                ),
              ),
              if (spots.isNotEmpty)
                Text(
                  isBp && diaSpots.isNotEmpty
                      ? '${_fmtNum(spots.last.y)}/${_fmtNum(diaSpots.last.y)}'
                      : _fmtNum(spots.last.y),
                  style: TextStyle(fontSize: 22, fontWeight: FontWeight.w900, color: activeColor, fontFeatures: const [FontFeature.tabularFigures()]),
                ),
            ],
          ),
          if (minV != null && avgV != null && maxV != null) ...[
            const SizedBox(height: 10),
            Builder(builder: (_) {
              final hasDia = isBp && diaSpots.isNotEmpty;
              final diaMin = hasDia ? diaSpots.map((e) => e.y).reduce((a, b) => a < b ? a : b) : null;
              final diaMax = hasDia ? diaSpots.map((e) => e.y).reduce((a, b) => a > b ? a : b) : null;
              final diaAvg = hasDia ? diaSpots.map((e) => e.y).reduce((a, b) => a + b) / diaSpots.length : null;
              return Row(
                children: [
                  _statPill('Thấp nhất', hasDia ? '${_fmtNum(minV!)}/${_fmtNum(diaMin!)}' : _fmtNum(minV!)),
                  const SizedBox(width: 8),
                  _statPill('Trung bình', hasDia ? '${_fmtNum(avgV!)}/${_fmtNum(diaAvg!)}' : _fmtNum(avgV!)),
                  const SizedBox(width: 8),
                  _statPill('Cao nhất', hasDia ? '${_fmtNum(maxV!)}/${_fmtNum(diaMax!)}' : _fmtNum(maxV!)),
                ],
              );
            }),
          ],
          if (isBp && diaSpots.isNotEmpty) ...[
            const SizedBox(height: 10),
            const Row(
              children: [
                _LegendDot(color: _brandBlue, label: 'Tâm thu'),
                SizedBox(width: 14),
                _LegendDot(color: Color(0xFF0EA5E9), label: 'Tâm trương'),
              ],
            ),
          ],
          const SizedBox(height: 16),
          SizedBox(
            height: 205,
            child: spots.isEmpty
                ? const Center(child: Text('Chưa có dữ liệu sinh hiệu cho chỉ số này.', style: TextStyle(fontSize: 12.5, color: _inkMuted)))
                : LineChart(
                    LineChartData(
                      gridData: FlGridData(
                        show: true,
                        drawVerticalLine: false,
                        getDrawingHorizontalLine: (_) => const FlLine(color: Color(0xFFF1F5F9), strokeWidth: 1),
                      ),
                      borderData: FlBorderData(
                        show: true,
                        border: const Border(
                          left: BorderSide(color: Color(0xFFE2E8F0)),
                          bottom: BorderSide(color: Color(0xFFE2E8F0)),
                          top: BorderSide.none,
                          right: BorderSide.none,
                        ),
                      ),
                      titlesData: FlTitlesData(
                        topTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
                        rightTitles: const AxisTitles(sideTitles: SideTitles(showTitles: false)),
                        leftTitles: AxisTitles(
                          sideTitles: SideTitles(
                            showTitles: true,
                            reservedSize: 38,
                            getTitlesWidget: (v, meta) {
                              // Tránh chồng chữ khi min/max gần sát vạch chia chính của fl_chart (VD: 122 đè lên 120)
                              if ((v == meta.max || v == meta.min) && meta.appliedInterval > 0) {
                                final nearest = (v / meta.appliedInterval).round() * meta.appliedInterval;
                                if ((v - nearest).abs() > 0.001 && (v - nearest).abs() < meta.appliedInterval * 0.45) {
                                  return const SizedBox.shrink();
                                }
                              }
                              return Text(_fmtNum(v), style: const TextStyle(fontSize: 10, color: _inkMuted));
                            },
                          ),
                        ),
                        bottomTitles: AxisTitles(
                          sideTitles: SideTitles(
                            showTitles: true,
                            reservedSize: 24,
                            interval: 1,
                            getTitlesWidget: (v, _) {
                              final idx = v.toInt();
                              if (idx < 0 || idx >= _history.length) return const SizedBox.shrink();
                              return Padding(
                                padding: const EdgeInsets.only(top: 5),
                                child: Text(_fmtShortDate(_history[idx]['thoi_diem_do']), style: const TextStyle(fontSize: 10, color: _inkMuted)),
                              );
                            },
                          ),
                        ),
                      ),
                      lineBarsData: [
                        LineChartBarData(
                          spots: spots,
                          isCurved: true,
                          color: activeColor,
                          barWidth: 2.8,
                          dotData: FlDotData(
                            show: true,
                            getDotPainter: (_, _, _, _) => FlDotCirclePainter(
                              radius: 4,
                              color: Colors.white,
                              strokeWidth: 2.4,
                              strokeColor: activeColor,
                            ),
                          ),
                          belowBarData: BarAreaData(
                            show: true,
                            gradient: LinearGradient(
                              colors: [activeColor.withValues(alpha: 0.16), activeColor.withValues(alpha: 0.0)],
                              begin: Alignment.topCenter,
                              end: Alignment.bottomCenter,
                            ),
                          ),
                        ),
                        if (isBp && diaSpots.isNotEmpty)
                          LineChartBarData(
                            spots: diaSpots,
                            isCurved: true,
                            color: const Color(0xFF0EA5E9),
                            barWidth: 2.2,
                            dashArray: [5, 4],
                            dotData: FlDotData(
                              show: true,
                              getDotPainter: (_, _, _, _) => FlDotCirclePainter(
                                radius: 3.4,
                                color: Colors.white,
                                strokeWidth: 2,
                                strokeColor: const Color(0xFF0EA5E9),
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _statPill(String label, String val) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 8),
        decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(10)),
        child: Column(
          children: [
            Text(label, style: const TextStyle(fontSize: 10, color: _inkMuted, fontWeight: FontWeight.w600)),
            const SizedBox(height: 1),
            Text(val, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: _inkPrimary)),
          ],
        ),
      ),
    );
  }

  Widget _buildHistoryListCard() {
    final reversed = _history.reversed.toList();
    return Container(
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.history_rounded, size: 18, color: _brandBlue),
              const SizedBox(width: 7),
              Expanded(child: Text('Lịch sử các lần đo (${reversed.length})', style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: _inkPrimary))),
            ],
          ),
          const SizedBox(height: 10),
          if (reversed.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 16),
              child: Center(child: Text('Chưa có bản ghi sinh hiệu nào.', style: TextStyle(fontSize: 12.5, color: _inkMuted))),
            )
          else
            ...reversed.take(10).map((h) {
              final maLk = int.tryParse('${h['MaLichKham'] ?? ''}');
              return Container(
                margin: const EdgeInsets.only(bottom: 8),
                decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(13)),
                child: InkWell(
                  borderRadius: BorderRadius.circular(13),
                  onTap: maLk != null
                      ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => KetQuaKhamChiTietView(maLichKham: maLk)))
                      : null,
                  child: Padding(
                    padding: const EdgeInsets.all(11),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Text(_fmtFullDateTime(h['thoi_diem_do']), style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: _brandBlue)),
                            const Spacer(),
                            if (maLk != null) Text('Ca #$maLk →', style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: _brandBlue)),
                          ],
                        ),
                        if ((h['TenBacSi']?.toString().trim() ?? '').isNotEmpty)
                          Padding(
                            padding: const EdgeInsets.only(top: 2),
                            child: Text('BS. ${h['TenBacSi']}${h['ChuyenKhoa'] != null ? ' • ${h['ChuyenKhoa']}' : ''}', style: const TextStyle(fontSize: 11.5, color: _inkMuted)),
                          ),
                        const SizedBox(height: 5),
                        Text(
                          'HA: ${h['huyet_ap_tam_thu'] ?? '-'}/${h['huyet_ap_tam_truong'] ?? '-'} • Mạch: ${h['nhip_tim'] ?? '-'} • Nhiệt: ${h['nhiet_do'] ?? '-'}°C • SpO2: ${h['spo2'] ?? '-'}% • BMI: ${h['bmi'] ?? '-'}',
                          style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: _inkPrimary),
                        ),
                      ],
                    ),
                  ),
                ),
              );
            }),
        ],
      ),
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
        Container(width: 10, height: 10, decoration: BoxDecoration(color: color, shape: BoxShape.circle)),
        const SizedBox(width: 5),
        Text(label, style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: Color(0xFF475569))),
      ],
    );
  }
}
