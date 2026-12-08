import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../controllers/admin_controller.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/medicore_ui.dart';

class MauLichTuanVaNgayLeView extends StatefulWidget {
  const MauLichTuanVaNgayLeView({super.key});

  @override
  State<MauLichTuanVaNgayLeView> createState() =>
      _MauLichTuanVaNgayLeViewState();
}

class _MauLichTuanVaNgayLeViewState extends State<MauLichTuanVaNgayLeView>
    with SingleTickerProviderStateMixin {
  late TabController _tabCtrl;
  final _adminCtrl = AdminController();

  bool _loading = true;
  List<Map<String, dynamic>> _templates = [];
  List<Map<String, dynamic>> _holidays = [];
  List<Map<String, dynamic>> _bacSis = [];
  List<Map<String, dynamic>> _caKhams = [];
  List<Map<String, dynamic>> _phongs = [];

  static const _dayNames = {
    1: 'Thứ 2',
    2: 'Thứ 3',
    3: 'Thứ 4',
    4: 'Thứ 5',
    5: 'Thứ 6',
    6: 'Thứ 7',
    7: 'Chủ nhật',
  };

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 2, vsync: this);
    _tabCtrl.addListener(() {
      if (mounted) setState(() {});
    });
    _loadAll();
  }

  @override
  void dispose() {
    _tabCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadAll() async {
    setState(() => _loading = true);
    try {
      final results = await Future.wait<dynamic>([
        HospitalApiService.get('/admin/mau-lich-tuan'),
        HospitalApiService.get('/admin/ngay-le'),
        _adminCtrl.layDanhSachBacSi(),
        _adminCtrl.layDanhSachCaKham(),
        _adminCtrl.layDanhSachPhongKham(),
      ]);
      if (!mounted) return;
      setState(() {
        _templates = List<Map<String, dynamic>>.from(results[0]['data'] ?? []);
        _holidays = List<Map<String, dynamic>>.from(results[1]['data'] ?? []);
        _bacSis = List<Map<String, dynamic>>.from(results[2] as List);
        _caKhams = List<Map<String, dynamic>>.from(results[3] as List);
        _phongs = List<Map<String, dynamic>>.from(results[4] as List);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _toast(String msg, {bool isError = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: isError ? Colors.red : AppColors.primary,
      ),
    );
  }

  Future<void> _generateWeekly() async {
    final res = await HospitalApiService.post('/admin/sinh-lich-tuan', {'weeks': 4});
    _toast(res['message']?.toString() ?? 'Đã sinh lịch 4 tuần tới', isError: res['success'] != true);
  }

  Future<void> _openAddTemplateDialog() async {
    int? maBacSi = _bacSis.isNotEmpty ? _bacSis.first['MaBacSi'] as int? : null;
    int thu = 1;
    int? maCa = _caKhams.isNotEmpty ? _caKhams.first['MaCa'] as int? : null;
    int? maPhong = _phongs.isNotEmpty ? _phongs.first['MaPhong'] as int? : null;
    final onlineCtrl = TextEditingController(text: '20');
    final quayCtrl = TextEditingController(text: '10');

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: const Text('Thêm Mẫu lịch tuần'),
          content: SizedBox(
            width: 420,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  DropdownButtonFormField<int>(
                    initialValue: maBacSi,
                    decoration: const InputDecoration(labelText: 'Bác sĩ'),
                    items: _bacSis.map((b) => DropdownMenuItem<int>(
                      value: b['MaBacSi'],
                      child: Text(b['HoTen'] ?? '${b['ho']} ${b['ten']}'),
                    )).toList(),
                    onChanged: (v) => setS(() => maBacSi = v),
                  ),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<int>(
                    initialValue: thu,
                    decoration: const InputDecoration(labelText: 'Thứ trong tuần'),
                    items: _dayNames.entries.map((e) => DropdownMenuItem<int>(
                      value: e.key,
                      child: Text(e.value),
                    )).toList(),
                    onChanged: (v) => setS(() => thu = v ?? 1),
                  ),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<int>(
                    initialValue: maCa,
                    decoration: const InputDecoration(labelText: 'Ca khám'),
                    items: _caKhams.map((c) => DropdownMenuItem<int>(
                      value: c['MaCa'],
                      child: Text('${c['TenCa']} (${c['GioBatDau']}-${c['GioKetThuc']})'),
                    )).toList(),
                    onChanged: (v) => setS(() => maCa = v),
                  ),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<int>(
                    initialValue: maPhong,
                    decoration: const InputDecoration(labelText: 'Phòng khám'),
                    items: _phongs.map((p) => DropdownMenuItem<int>(
                      value: p['MaPhong'],
                      child: Text('${p['TenPhong']} (${p['Khu'] ?? ''})'),
                    )).toList(),
                    onChanged: (v) => setS(() => maPhong = v),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: onlineCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Quota Online'))),
                      const SizedBox(width: 10),
                      Expanded(child: TextField(controller: quayCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Quota Quầy'))),
                    ],
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
            ElevatedButton(
              onPressed: () async {
                try {
                  final res = await HospitalApiService.post('/admin/mau-lich-tuan', {
                    'MaBacSi': maBacSi,
                    'thu_trong_tuan': thu,
                    'MaCa': maCa,
                    'MaPhong': maPhong,
                    'quota_online': int.tryParse(onlineCtrl.text) ?? 20,
                    'quota_quay': int.tryParse(quayCtrl.text) ?? 10,
                  });
                  if (res['success'] == true && ctx.mounted) {
                    Navigator.pop(ctx, true);
                  } else {
                    _toast(res['message']?.toString() ?? 'Không thể lưu mẫu lịch tuần', isError: true);
                  }
                } catch (e) {
                  _toast('Lỗi lưu mẫu: $e', isError: true);
                }
              },
              child: const Text('Lưu mẫu'),
            ),
          ],
        ),
      ),
    );
    if (ok == true) {
      _toast('Đã lưu mẫu lịch tuần');
      _loadAll();
    }
  }

  Future<void> _openAddHolidayDialog() async {
    DateTime picked = DateTime.now();
    final nameCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: const Text('Thêm Ngày nghỉ lễ'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              ListTile(
                contentPadding: EdgeInsets.zero,
                title: Text('Ngày: ${DateFormat('yyyy-MM-dd').format(picked)}'),
                trailing: const Icon(Icons.calendar_today_rounded),
                onTap: () async {
                  final d = await showDatePicker(
                    context: ctx,
                    initialDate: picked,
                    firstDate: DateTime(2025),
                    lastDate: DateTime(2030),
                  );
                  if (d != null) setS(() => picked = d);
                },
              ),
              TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Tên ngày nghỉ lễ')),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
            ElevatedButton(
              onPressed: () async {
                if (nameCtrl.text.trim().isEmpty) {
                  _toast('Vui lòng nhập tên ngày nghỉ lễ', isError: true);
                  return;
                }
                try {
                  final res = await HospitalApiService.post('/admin/ngay-le', {
                    'ngay': DateFormat('yyyy-MM-dd').format(picked),
                    'ten_ngay_le': nameCtrl.text.trim(),
                  });
                  if (res['success'] == true && ctx.mounted) {
                    Navigator.pop(ctx, true);
                  } else {
                    _toast(res['message']?.toString() ?? 'Không thể lưu ngày nghỉ lễ', isError: true);
                  }
                } catch (e) {
                  _toast('Lỗi lưu ngày nghỉ lễ: $e', isError: true);
                }
              },
              child: const Text('Lưu'),
            ),
          ],
        ),
      ),
    );
    if (ok == true) {
      _toast('Đã lưu ngày nghỉ lễ');
      _loadAll();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        title: const Text('Mẫu lịch tuần & Ngày nghỉ lễ'),
        actions: [
          TextButton.icon(
            onPressed: _generateWeekly,
            icon: const Icon(Icons.auto_awesome_rounded),
            label: const Text('Sinh lịch 4 tuần'),
          ),
        ],
        bottom: TabBar(
          controller: _tabCtrl,
          tabs: const [
            Tab(icon: Icon(Icons.view_week_rounded), text: 'Mẫu lịch tuần'),
            Tab(icon: Icon(Icons.event_busy_rounded), text: 'Ngày nghỉ lễ'),
          ],
        ),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : TabBarView(
              controller: _tabCtrl,
              children: [
                _templates.isEmpty
                    ? const MediCoreEmptyState(icon: Icons.view_week_rounded, message: 'Chưa có mẫu lịch tuần nào.')
                    : ListView.builder(
                        padding: const EdgeInsets.all(16),
                        itemCount: _templates.length,
                        itemBuilder: (_, i) {
                          final m = _templates[i];
                          final active = m['kich_hoat'] == true || m['kich_hoat'] == 1;
                          return Card(
                            margin: const EdgeInsets.only(bottom: 10),
                            child: ListTile(
                              title: Text('${_dayNames[m['thu_trong_tuan']] ?? 'Thứ ${m['thu_trong_tuan']}'} • ${m['TenBacSi'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w700)),
                              subtitle: Text('${m['TenCa'] ?? ''} • ${m['TenPhong'] ?? ''} | Online: ${m['quota_online']} / Quầy: ${m['quota_quay']}'),
                              trailing: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  IconButton(
                                    tooltip: active ? 'Tạm dừng' : 'Bật lại',
                                    icon: Icon(active ? Icons.pause_circle_outline : Icons.play_circle_outline, color: active ? Colors.orange : Colors.green),
                                    onPressed: () async {
                                      await HospitalApiService.patch('/admin/mau-lich-tuan/${m['id']}/toggle', {});
                                      _loadAll();
                                    },
                                  ),
                                  IconButton(
                                    icon: const Icon(Icons.delete_outline, color: Colors.red),
                                    onPressed: () async {
                                      await HospitalApiService.delete('/admin/mau-lich-tuan/${m['id']}');
                                      _loadAll();
                                    },
                                  ),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                _holidays.isEmpty
                    ? const MediCoreEmptyState(icon: Icons.event_busy_rounded, message: 'Chưa cấu hình ngày nghỉ lễ.')
                    : ListView.builder(
                        padding: const EdgeInsets.all(16),
                        itemCount: _holidays.length,
                        itemBuilder: (_, i) {
                          final h = _holidays[i];
                          return Card(
                            margin: const EdgeInsets.only(bottom: 10),
                            child: ListTile(
                              leading: const Icon(Icons.celebration_rounded, color: Colors.amber),
                              title: Text(h['ten_ngay_le'] ?? '', style: const TextStyle(fontWeight: FontWeight.w700)),
                              subtitle: Text('Ngày: ${h['ngay']}'),
                              trailing: IconButton(
                                icon: const Icon(Icons.delete_outline, color: Colors.red),
                                onPressed: () async {
                                  await HospitalApiService.delete('/admin/ngay-le/${h['id']}');
                                  _loadAll();
                                },
                              ),
                            ),
                          );
                        },
                      ),
              ],
            ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _tabCtrl.index == 0 ? _openAddTemplateDialog() : _openAddHolidayDialog(),
        icon: const Icon(Icons.add),
        label: Text(_tabCtrl.index == 0 ? 'Thêm mẫu tuần' : 'Thêm ngày lễ'),
      ),
    );
  }
}
