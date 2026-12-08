import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../controllers/admin_controller.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/medicore_ui.dart';

class QuanLyLichTrucView extends StatefulWidget {
  const QuanLyLichTrucView({super.key});

  @override
  State<QuanLyLichTrucView> createState() => _QuanLyLichTrucViewState();
}

class _QuanLyLichTrucViewState extends State<QuanLyLichTrucView> {
  final _adminCtrl = AdminController();
  bool _loading = true;
  List<Map<String, dynamic>> _duties = [];
  List<Map<String, dynamic>> _staffUsers = [];
  List<Map<String, dynamic>> _khoas = [];
  List<Map<String, dynamic>> _caKhams = [];

  @override
  void initState() {
    super.initState();
    _loadAll();
  }

  Future<void> _loadAll() async {
    setState(() => _loading = true);
    try {
      final results = await Future.wait<dynamic>([
        HospitalApiService.get('/noi-tru/lich-truc'),
        _adminCtrl.layDanhSachBacSi(),
        HospitalApiService.get('/admin/nhan-vien?role=yta'),
        HospitalApiService.get('/admin/khoa'),
        _adminCtrl.layDanhSachCaKham(),
      ]);

      final docs = List<Map<String, dynamic>>.from(results[1] as List);
      final nurses = List<Map<String, dynamic>>.from(results[2]['data'] ?? []);
      final users = <Map<String, dynamic>>[
        ...docs.where((d) => d['MaTaiKhoan'] != null).map((d) => {
          'MaTaiKhoan': d['MaTaiKhoan'],
          'label': '[BS] ${d['HoTen'] ?? '${d['ho']} ${d['ten']}'}',
        }),
        ...nurses.map((n) => {
          'MaTaiKhoan': n['MaTaiKhoan'],
          'label': '[Y tá] ${n['email'] ?? n['sdt']}',
        }),
      ];

      if (!mounted) return;
      setState(() {
        _duties = List<Map<String, dynamic>>.from(results[0]['data'] ?? []);
        _staffUsers = users;
        _khoas = List<Map<String, dynamic>>.from(results[3]['data'] ?? []);
        _caKhams = List<Map<String, dynamic>>.from(results[4] as List);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openAssignDialog() async {
    int? maTk = _staffUsers.isNotEmpty ? _staffUsers.first['MaTaiKhoan'] as int? : null;
    int? maKhoa = _khoas.isNotEmpty ? _khoas.first['MaKhoa'] as int? : null;
    int? maCa = _caKhams.isNotEmpty ? _caKhams.first['MaCa'] as int? : null;
    DateTime ngay = DateTime.now();
    String loai = 'thuong';

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: const Text('Phân công ca trực 24/7'),
          content: SizedBox(
            width: 420,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  DropdownButtonFormField<int>(
                    initialValue: maTk,
                    decoration: const InputDecoration(labelText: 'Nhân viên (Bác sĩ / Y tá)'),
                    items: _staffUsers.map((u) => DropdownMenuItem<int>(
                      value: u['MaTaiKhoan'],
                      child: Text(u['label']),
                    )).toList(),
                    onChanged: (v) => setS(() => maTk = v),
                  ),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<int>(
                    initialValue: maKhoa,
                    decoration: const InputDecoration(labelText: 'Khoa trực'),
                    items: _khoas.map((k) => DropdownMenuItem<int>(
                      value: k['MaKhoa'],
                      child: Text(k['TenKhoa'] ?? ''),
                    )).toList(),
                    onChanged: (v) => setS(() => maKhoa = v),
                  ),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<int>(
                    initialValue: maCa,
                    decoration: const InputDecoration(labelText: 'Ca trực'),
                    items: _caKhams.map((c) => DropdownMenuItem<int>(
                      value: c['MaCa'],
                      child: Text('${c['TenCa']} (${c['GioBatDau']}-${c['GioKetThuc']})'),
                    )).toList(),
                    onChanged: (v) => setS(() => maCa = v),
                  ),
                  const SizedBox(height: 10),
                  ListTile(
                    contentPadding: EdgeInsets.zero,
                    title: Text('Ngày trực: ${DateFormat('yyyy-MM-dd').format(ngay)}'),
                    trailing: const Icon(Icons.calendar_today_rounded),
                    onTap: () async {
                      final d = await showDatePicker(
                        context: ctx,
                        initialDate: ngay,
                        firstDate: DateTime(2025),
                        lastDate: DateTime(2030),
                      );
                      if (d != null) setS(() => ngay = d);
                    },
                  ),
                  DropdownButtonFormField<String>(
                    initialValue: loai,
                    decoration: const InputDecoration(labelText: 'Loại trực'),
                    items: const [
                      DropdownMenuItem(value: 'thuong', child: Text('Trực thường')),
                      DropdownMenuItem(value: 'cuoi_tuan', child: Text('Cuối tuần')),
                      DropdownMenuItem(value: 'ngay_le', child: Text('Ngày lễ')),
                    ],
                    onChanged: (v) => setS(() => loai = v ?? 'thuong'),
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
                  final res = await HospitalApiService.post('/noi-tru/lich-truc', {
                    'MaTaiKhoan': maTk,
                    'MaKhoa': maKhoa,
                    'ngay': DateFormat('yyyy-MM-dd').format(ngay),
                    'MaCa': maCa,
                    'loai_truc': loai,
                  });
                  if (res['success'] == true && ctx.mounted) {
                    Navigator.pop(ctx, true);
                  } else if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(res['message']?.toString() ?? 'Không thể phân công ca trực'),
                        backgroundColor: Colors.red,
                      ),
                    );
                  }
                } catch (e) {
                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text('Lỗi phân công: $e'), backgroundColor: Colors.red),
                    );
                  }
                }
              },
              child: const Text('Phân công'),
            ),
          ],
        ),
      ),
    );
    if (ok == true) _loadAll();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(title: const Text('Phân công Lịch trực 24/7')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _duties.isEmpty
              ? const MediCoreEmptyState(icon: Icons.nightlight_round, message: 'Chưa có phân công lịch trực nào.')
              : ListView.builder(
                  padding: const EdgeInsets.all(16),
                  itemCount: _duties.length,
                  itemBuilder: (_, i) {
                    final d = _duties[i];
                    final confirmed = d['da_xac_nhan'] == true || d['da_xac_nhan'] == 1;
                    return Card(
                      margin: const EdgeInsets.only(bottom: 10),
                      child: ListTile(
                        leading: CircleAvatar(
                          backgroundColor: AppColors.primaryBg,
                          child: Icon(confirmed ? Icons.verified_rounded : Icons.schedule_rounded, color: confirmed ? Colors.green : AppColors.primary),
                        ),
                        title: Text('${d['ngay']} • ${d['email'] ?? ''} (${d['VaiTro'] ?? ''})', style: const TextStyle(fontWeight: FontWeight.w700)),
                        subtitle: Text('${d['TenCa'] ?? 'Ca #${d['MaCa']}'} • ${d['TenKhoa'] ?? 'Toàn viện'} • ${d['loai_truc']}'),
                        trailing: IconButton(
                          icon: const Icon(Icons.delete_outline, color: Colors.red),
                          onPressed: () async {
                            await HospitalApiService.delete('/noi-tru/lich-truc/${d['id']}');
                            _loadAll();
                          },
                        ),
                      ),
                    );
                  },
                ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openAssignDialog,
        icon: const Icon(Icons.add),
        label: const Text('Phân công trực'),
      ),
    );
  }
}
