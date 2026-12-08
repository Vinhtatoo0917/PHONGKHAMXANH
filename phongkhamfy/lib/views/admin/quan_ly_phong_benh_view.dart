import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/medicore_ui.dart';

class QuanLyPhongBenhView extends StatefulWidget {
  const QuanLyPhongBenhView({super.key});

  @override
  State<QuanLyPhongBenhView> createState() => _QuanLyPhongBenhViewState();
}

class _QuanLyPhongBenhViewState extends State<QuanLyPhongBenhView> {
  bool _loading = true;
  List<Map<String, dynamic>> _rooms = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await HospitalApiService.get('/admin/phong-benh');
      if (!mounted) return;
      setState(() {
        _rooms = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openCreateDialog() async {
    final tenCtrl = TextEditingController();
    final loaiCtrl = TextEditingController(text: 'Thường');
    final giaCtrl = TextEditingController(text: '500000');
    final soGiuongCtrl = TextEditingController(text: '4');

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Thêm phòng bệnh nội trú'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: tenCtrl, decoration: const InputDecoration(labelText: 'Tên phòng (VD: Phòng 201)')),
              TextField(controller: loaiCtrl, decoration: const InputDecoration(labelText: 'Loại phòng (Thường / VIP / ICU)')),
              TextField(controller: giaCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Giá phòng / ngày (VNĐ)')),
              TextField(controller: soGiuongCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Số giường tạo sẵn')),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
          ElevatedButton(
            onPressed: () async {
              if (tenCtrl.text.trim().isEmpty) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('Vui lòng nhập tên phòng'), backgroundColor: Colors.red),
                );
                return;
              }
              try {
                final res = await HospitalApiService.post('/admin/phong-benh', {
                  'TenPhong': tenCtrl.text.trim(),
                  'LoaiPhong': loaiCtrl.text.trim(),
                  'GiaPhong': double.tryParse(giaCtrl.text.trim()) ?? 500000,
                  'so_giuong': int.tryParse(soGiuongCtrl.text.trim()) ?? 0,
                });
                if (res['success'] == true && ctx.mounted) {
                  Navigator.pop(ctx, true);
                } else if (mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text(res['message']?.toString() ?? 'Không thể tạo phòng'), backgroundColor: Colors.red),
                  );
                }
              } catch (e) {
                if (mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(
                    SnackBar(content: Text('Lỗi tạo phòng: $e'), backgroundColor: Colors.red),
                  );
                }
              }
            },
            child: const Text('Tạo phòng'),
          ),
        ],
      ),
    );
    tenCtrl.dispose();
    loaiCtrl.dispose();
    giaCtrl.dispose();
    soGiuongCtrl.dispose();
    if (mounted && ok == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(title: const Text('Phòng bệnh & Giường nội trú')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _rooms.isEmpty
              ? const MediCoreEmptyState(icon: Icons.bed_rounded, message: 'Chưa có phòng bệnh nội trú nào.')
              : ListView.builder(
                  padding: const EdgeInsets.all(16),
                  itemCount: _rooms.length,
                  itemBuilder: (_, i) {
                    final r = _rooms[i];
                    final beds = List<Map<String, dynamic>>.from(r['giuong'] ?? []);
                    return Card(
                      margin: const EdgeInsets.only(bottom: 12),
                      child: Padding(
                        padding: const EdgeInsets.all(14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text('${r['TenPhong']} (${r['LoaiPhong'] ?? 'Thường'})',
                                      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15)),
                                ),
                                TextButton.icon(
                                  onPressed: () async {
                                    await HospitalApiService.post('/admin/phong-benh/${r['MaPhong']}/giuong', {});
                                    _load();
                                  },
                                  icon: const Icon(Icons.add, size: 16),
                                  label: const Text('Thêm giường'),
                                ),
                              ],
                            ),
                            Text('Giá: ${r['GiaPhong']} đ/ngày • Trống: ${r['giuong_trong']}/${r['tong_giuong']}',
                                style: const TextStyle(fontSize: 12, color: Colors.black54)),
                            const SizedBox(height: 10),
                            Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              children: beds.map((b) {
                                final st = b['TrangThai']?.toString() ?? 'trong';
                                final color = st == 'trong'
                                    ? Colors.green
                                    : (st == 'dang_su_dung' ? Colors.blue : Colors.orange);
                                return ActionChip(
                                  label: Text('G#${b['MaGiuong']}: $st'),
                                  backgroundColor: color.withValues(alpha: 0.12),
                                  onPressed: st == 'dang_su_dung'
                                      ? null
                                      : () async {
                                          await HospitalApiService.patch('/admin/giuong-benh/${b['MaGiuong']}/trang-thai', {
                                            'TrangThai': st == 'trong' ? 'bao_tri' : 'trong',
                                          });
                                          _load();
                                        },
                                );
                              }).toList(),
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openCreateDialog,
        icon: const Icon(Icons.add),
        label: const Text('Thêm phòng bệnh'),
      ),
    );
  }
}
