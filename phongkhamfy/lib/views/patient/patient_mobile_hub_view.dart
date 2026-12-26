import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';
import 'dat_lich_kham_view.dart';
import 'live_queue_view.dart';

class PatientMobileHubView extends StatefulWidget {
  const PatientMobileHubView({super.key});

  @override
  State<PatientMobileHubView> createState() => _PatientMobileHubViewState();
}

class _PatientMobileHubViewState extends State<PatientMobileHubView>
    with SingleTickerProviderStateMixin {
  late TabController _tab;
  bool _loading = true;
  List<Map<String, dynamic>> _notifications = [];
  List<Map<String, dynamic>> _followUps = [];
  List<Map<String, dynamic>> _doctors = [];
  List<Map<String, dynamic>> _schedules = [];

  int? _selectedDoctorId;
  Map<String, dynamic>? _queueData;
  bool _loadingQueue = false;

  int? _selectedScheduleId;
  List<Map<String, dynamic>> _slots = [];
  bool _loadingSlots = false;

  @override
  void initState() {
    super.initState();
    _tab = TabController(length: 3, vsync: this);
    _loadData();
  }

  @override
  void dispose() {
    _tab.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    setState(() => _loading = true);
    try {
      final now = DateTime.now();
      final from = now.toIso8601String().substring(0, 10);
      final to = now.add(const Duration(days: 7)).toIso8601String().substring(0, 10);

      final results = await Future.wait<dynamic>([
        HospitalApiService.get('/thong-bao').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/benhnhan/nhac-tai-kham').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/danh-muc/bac-si').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/lich-kham/available?ngay_bat_dau=$from&ngay_ket_thuc=$to')
            .catchError((_) => <String, dynamic>{}),
      ]);

      if (!mounted) return;
      final docs = List<Map<String, dynamic>>.from(
        (results[2]['data'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)),
      );
      final scheds = List<Map<String, dynamic>>.from(
        (results[3]['data'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)),
      );

      setState(() {
        _notifications = List<Map<String, dynamic>>.from(
          (results[0]['data'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)),
        );
        _followUps = List<Map<String, dynamic>>.from(
          (results[1]['data'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)),
        );
        _doctors = docs;
        _schedules = scheds.take(40).toList();
        _selectedDoctorId ??= docs.isNotEmpty
            ? int.tryParse(docs.first['MaBacSi']?.toString() ?? '')
            : null;
        _selectedScheduleId ??= _schedules.isNotEmpty
            ? int.tryParse(_schedules.first['MaLichLamViec']?.toString() ?? '')
            : null;
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loadQueue() async {
    final id = _selectedDoctorId;
    if (id == null) return;
    setState(() => _loadingQueue = true);
    try {
      final res = await HospitalApiService.get('/hang-doi/bac-si/$id');
      if (!mounted) return;
      setState(() {
        _queueData = res['data'] is Map ? Map<String, dynamic>.from(res['data'] as Map) : null;
        _loadingQueue = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loadingQueue = false);
    }
  }

  Future<void> _loadSlots() async {
    final id = _selectedScheduleId;
    if (id == null) return;
    setState(() => _loadingSlots = true);
    try {
      final res = await HospitalApiService.get('/lich-kham/slots/$id?kenh=online');
      if (!mounted) return;
      setState(() {
        _slots = List<Map<String, dynamic>>.from(
          (res['data'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)),
        );
        _loadingSlots = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loadingSlots = false);
    }
  }

  Future<void> _lockSlot(int slotId) async {
    try {
      final res = await HospitalApiService.post('/lich-kham/slots/$slotId/lock');
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ?? ''),
          backgroundColor: res['success'] == true ? Colors.green : Colors.red,
        ),
      );
      _loadSlots();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Lỗi khóa khung giờ: $e'), backgroundColor: Colors.red),
      );
    }
  }

  String _doctorName(Map<String, dynamic> d) {
    final ho = d['ho']?.toString() ?? '';
    final ten = d['ten']?.toString() ?? '';
    final full = '$ho $ten'.trim();
    final khoa = d['TenKhoa']?.toString() ?? (d['khoa'] is Map ? d['khoa']['TenKhoa']?.toString() ?? '' : '');
    return 'BS. ${full.isNotEmpty ? full : '#${d['MaBacSi']}'}${khoa.isNotEmpty ? ' ($khoa)' : ''}';
  }

  String _scheduleLabel(Map<String, dynamic> s) {
    final ngay = s['Ngay']?.toString() ?? '';
    final bs = s['TenBacSi']?.toString() ??
        (s['bac_si'] is Map ? '${s['bac_si']['ho'] ?? ''} ${s['bac_si']['ten'] ?? ''}'.trim() : '');
    final ca = s['TenCa']?.toString() ?? (s['ca_kham'] is Map ? s['ca_kham']['TenCa']?.toString() ?? '' : '');
    return '$ngay${ca.isNotEmpty ? ' • $ca' : ''}${bs.isNotEmpty ? ' — BS. $bs' : ''}';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('Tiện ích Bệnh nhân'),
        backgroundColor: AppColors.primary,
        foregroundColor: Colors.white,
        actions: [
          IconButton(
            icon: const Icon(Icons.settings),
            tooltip: 'Cài đặt thông báo',
            onPressed: () async {
              bool nhacLich = true;
              await showDialog(
                context: context,
                builder: (ctx) => StatefulBuilder(
                  builder: (ctx, setS) => AlertDialog(
                    title: const Text('Cài đặt thông báo'),
                    content: SwitchListTile(
                      value: nhacLich,
                      onChanged: (v) async {
                        setS(() => nhacLich = v);
                        await HospitalApiService.post('/thong-bao/cai-dat', {'loai': 'nhac_lich_24h', 'bat': v});
                      },
                      title: const Text('Nhận thông báo nhắc lịch khám'),
                    ),
                    actions: [TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Đóng'))],
                  ),
                ),
              );
            },
          ),
          IconButton(onPressed: _loadData, icon: const Icon(Icons.refresh)),
        ],
        bottom: TabBar(
          controller: _tab,
          labelColor: Colors.white,
          unselectedLabelColor: Colors.white70,
          tabs: const [
            Tab(icon: Icon(Icons.notifications), text: 'Thông báo'),
            Tab(icon: Icon(Icons.event_repeat), text: 'Tái khám'),
            Tab(icon: Icon(Icons.access_time), text: 'Hàng đợi & Slot'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tab,
        children: [
          _loading
              ? const Center(child: CircularProgressIndicator())
              : _notifications.isEmpty
                  ? const Center(child: Text('Chưa có thông báo nào.'))
                  : ListView.builder(
                      padding: const EdgeInsets.all(12),
                      itemCount: _notifications.length,
                      itemBuilder: (_, i) {
                        final item = _notifications[i];
                        final isRead = item['trang_thai'] == 'da_doc';
                        return Card(
                          child: ListTile(
                            leading: Icon(
                              item['la_khan_cap'] == true || item['la_khan_cap'] == 1
                                  ? Icons.priority_high
                                  : Icons.notifications_active,
                              color: isRead ? Colors.grey : AppColors.primary,
                            ),
                            title: Text(
                              item['tieu_de']?.toString() ?? '',
                              style: TextStyle(fontWeight: isRead ? FontWeight.normal : FontWeight.bold),
                            ),
                            subtitle: Text(item['noi_dung']?.toString() ?? ''),
                            trailing: isRead
                                ? const Icon(Icons.done_all, color: Colors.green, size: 18)
                                : TextButton(
                                    onPressed: () async {
                                      try {
                                        await HospitalApiService.post('/thong-bao/${item['id']}/da-doc');
                                        if (!mounted) return;
                                        _loadData();
                                      } catch (_) {}
                                    },
                                    child: const Text('Đã đọc'),
                                  ),
                          ),
                        );
                      },
                    ),
          _loading
              ? const Center(child: CircularProgressIndicator())
              : _followUps.isEmpty
                  ? const Center(child: Text('Không có lịch nhắc tái khám sắp tới.'))
                  : ListView.builder(
                      padding: const EdgeInsets.all(12),
                      itemCount: _followUps.length,
                      itemBuilder: (_, i) {
                        final f = _followUps[i];
                        return Card(
                          child: ListTile(
                            leading: const Icon(Icons.calendar_month, color: Colors.teal),
                            title: Text('Tái khám: ${f['ngay_tai_kham']}'),
                            subtitle: Text('BS. ${f['TenBacSi']} (${f['ChuyenKhoa'] ?? ''})\nChẩn đoán: ${f['ChanDoan'] ?? ''}'),
                          ),
                        );
                      },
                    ),
          SingleChildScrollView(
            padding: const EdgeInsets.all(12),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () => Navigator.push(
                          context,
                          MaterialPageRoute(builder: (_) => const LiveQueueView()),
                        ),
                        icon: const Icon(Icons.people_alt_rounded, size: 18),
                        label: const Text('Hàng đợi của tôi'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: () => Navigator.push(
                          context,
                          MaterialPageRoute(builder: (_) => const DatLichKhamView()),
                        ),
                        icon: const Icon(Icons.calendar_today_rounded, size: 16),
                        label: const Text('Đặt lịch mới'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Xem hàng đợi theo Bác sĩ', style: TextStyle(fontWeight: FontWeight.bold)),
                        const SizedBox(height: 8),
                        DropdownButtonFormField<int>(
                          initialValue: _selectedDoctorId,
                          isExpanded: true,
                          decoration: const InputDecoration(
                            labelText: 'Chọn Bác sĩ',
                            border: OutlineInputBorder(),
                            isDense: true,
                          ),
                          items: _doctors
                              .map((d) => DropdownMenuItem<int>(
                                    value: int.tryParse(d['MaBacSi']?.toString() ?? ''),
                                    child: Text(_doctorName(d), overflow: TextOverflow.ellipsis),
                                  ))
                              .where((e) => e.value != null)
                              .toList(),
                          onChanged: (v) => setState(() => _selectedDoctorId = v),
                        ),
                        const SizedBox(height: 8),
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton.icon(
                            onPressed: _loadingQueue ? null : _loadQueue,
                            icon: const Icon(Icons.search_rounded, size: 18),
                            label: Text(_loadingQueue ? 'Đang tải...' : 'Xem tình trạng phòng khám'),
                          ),
                        ),
                        if (_queueData != null) ...[
                          const SizedBox(height: 10),
                          Text(
                            'Phòng: ${_queueData!['ten_phong'] ?? '-'} • Đang chờ: ${_queueData!['tong_dang_cho'] ?? 0} người • TB: ${_queueData!['thoi_gian_kham_tb_phut'] ?? 15} phút/ca',
                            style: const TextStyle(fontWeight: FontWeight.w600, color: AppColors.primary),
                          ),
                        ],
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Tra cứu & Giữ Slot khám nhanh (15 phút)', style: TextStyle(fontWeight: FontWeight.bold)),
                        const SizedBox(height: 8),
                        DropdownButtonFormField<int>(
                          initialValue: _selectedScheduleId,
                          isExpanded: true,
                          decoration: const InputDecoration(
                            labelText: 'Chọn Ca khám sắp tới (7 ngày)',
                            border: OutlineInputBorder(),
                            isDense: true,
                          ),
                          items: _schedules
                              .map((s) => DropdownMenuItem<int>(
                                    value: int.tryParse(s['MaLichLamViec']?.toString() ?? ''),
                                    child: Text(_scheduleLabel(s), overflow: TextOverflow.ellipsis),
                                  ))
                              .where((e) => e.value != null)
                              .toList(),
                          onChanged: (v) => setState(() => _selectedScheduleId = v),
                        ),
                        const SizedBox(height: 8),
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton.icon(
                            onPressed: _loadingSlots ? null : _loadSlots,
                            icon: const Icon(Icons.schedule_rounded, size: 18),
                            label: Text(_loadingSlots ? 'Đang tải...' : 'Tải danh sách khung giờ'),
                          ),
                        ),
                        const SizedBox(height: 10),
                        if (_slots.isEmpty)
                          const Text('Bấm "Tải danh sách khung giờ" để xem các slot còn trống.', style: TextStyle(fontSize: 12, color: Colors.grey))
                        else
                          Wrap(
                            spacing: 8,
                            runSpacing: 8,
                            children: _slots.map((s) {
                              final isFree = s['trang_thai'] == 'trong';
                              final slotId = int.tryParse('${s['id'] ?? ''}');
                              final slotStatusLabel = switch (s['trang_thai']?.toString()) {
                                'trong' => 'Còn trống',
                                'da_dat' => 'Đã đặt',
                                'dang_giu' => 'Đang giữ chỗ',
                                'da_khoa' => 'Đã khóa',
                                _ => 'Hết chỗ',
                              };
                              return ActionChip(
                                backgroundColor: isFree ? Colors.green.shade50 : Colors.grey.shade200,
                                label: Text('${s['gio_bat_dau']} ($slotStatusLabel)'),
                                onPressed: (isFree && slotId != null) ? () => _lockSlot(slotId) : null,
                              );
                            }).toList(),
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
    );
  }
}
