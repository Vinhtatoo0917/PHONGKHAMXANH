import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';

class QuanLyTuVanView extends StatefulWidget {
  const QuanLyTuVanView({super.key});

  @override
  State<QuanLyTuVanView> createState() => _QuanLyTuVanViewState();
}

class _QuanLyTuVanViewState extends State<QuanLyTuVanView> {
  bool _loading = true;
  List<Map<String, dynamic>> _items = [];
  List<Map<String, dynamic>> _doctors = [];

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    setState(() => _loading = true);
    try {
      final results = await Future.wait([
        HospitalApiService.get('/admin/tu-van'),
        HospitalApiService.get('/admin/bac-si'),
      ]);
      if (!mounted) return;
      setState(() {
        _items = List<Map<String, dynamic>>.from(results[0]['data'] ?? []);
        _doctors = List<Map<String, dynamic>>.from(results[1]['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _assignDoctor(Map<String, dynamic> item) async {
    if (_doctors.isEmpty) return;
    final doctorIds = _doctors
        .map((d) => int.tryParse(d['MaBacSi']?.toString() ?? ''))
        .whereType<int>()
        .toSet();
    final currentId = int.tryParse(item['MaBacSi']?.toString() ?? '');
    int? selectedId = (currentId != null && doctorIds.contains(currentId))
        ? currentId
        : (doctorIds.isNotEmpty ? doctorIds.first : null);

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Phân công bác sĩ tư vấn'),
          content: DropdownButtonFormField<int>(
            initialValue: selectedId,
            isExpanded: true,
            decoration: const InputDecoration(
              labelText: 'Chọn bác sĩ phụ trách',
              border: OutlineInputBorder(),
            ),
            items: _doctors
                .map(
                  (d) => DropdownMenuItem<int>(
                    value: int.tryParse(d['MaBacSi']?.toString() ?? ''),
                    child: Text(
                      'BS. ${d['HoTen'] ?? '${d['ho'] ?? ''} ${d['ten'] ?? ''}'} (${d['ChuyenKhoa'] ?? ''})',
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
                )
                .toList(),
            onChanged: (v) => setDlg(() => selectedId = v),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Hủy')),
            FilledButton(
              onPressed: selectedId == null
                  ? null
                  : () async {
                      try {
                        final res = await HospitalApiService.patch(
                          '/admin/tu-van/${item['id']}/phan-cong',
                          {'MaBacSi': selectedId},
                        );
                        if (!ctx.mounted) return;
                        Navigator.pop(ctx);
                        if (!mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text(res['message']?.toString() ?? 'Đã phân công')),
                        );
                        if (res['success'] == true) _loadData();
                      } catch (e) {
                        if (!mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text('Lỗi phân công: $e'), backgroundColor: Colors.red),
                        );
                      }
                    },
              child: const Text('Phân công'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: iosAppBar(title: 'Giám sát tư vấn từ xa'),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _items.isEmpty
              ? const Center(child: Text('Chưa có câu hỏi tư vấn nào.', style: AppText.caption))
              : RefreshIndicator(
                  onRefresh: _loadData,
                  child: ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: _items.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 12),
                    itemBuilder: (_, idx) {
                      final item = _items[idx];
                      final answered = item['trang_thai'] == 'da_tra_loi';
                      return Container(
                        decoration: AppDecor.card,
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    item['tieu_de']?.toString() ?? '',
                                    style: AppText.headline.copyWith(fontSize: 15.5),
                                  ),
                                ),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                                  decoration: BoxDecoration(
                                    color: (answered ? AppColors.success : Colors.orange)
                                        .withValues(alpha: 0.12),
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  child: Text(
                                    answered ? 'Đã trả lời' : 'Chờ trả lời',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: answered ? AppColors.success : Colors.orange.shade800,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Text(
                              'BN: ${item['TenBenhNhan'] ?? ''} • Phụ trách: ${item['TenBacSi']?.toString().isNotEmpty == true ? 'BS. ${item['TenBacSi']}' : 'Chưa gán'}',
                              style: AppText.caption,
                            ),
                            const SizedBox(height: 8),
                            Text(item['cau_hoi']?.toString() ?? '', style: AppText.subhead),
                            if (!answered) ...[
                              const SizedBox(height: 10),
                              Align(
                                alignment: Alignment.centerRight,
                                child: OutlinedButton.icon(
                                  onPressed: () => _assignDoctor(item),
                                  icon: const Icon(Icons.assignment_ind_rounded, size: 18),
                                  label: const Text('Phân công / Chuyển bác sĩ'),
                                ),
                              ),
                            ],
                          ],
                        ),
                      );
                    },
                  ),
                ),
    );
  }
}
