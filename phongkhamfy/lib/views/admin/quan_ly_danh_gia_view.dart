import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';

class QuanLyDanhGiaView extends StatefulWidget {
  const QuanLyDanhGiaView({super.key});

  @override
  State<QuanLyDanhGiaView> createState() => _QuanLyDanhGiaViewState();
}

class _QuanLyDanhGiaViewState extends State<QuanLyDanhGiaView> {
  bool _loading = true;
  bool _onlyLow = false;
  Map<String, dynamic> _stats = {};
  List<Map<String, dynamic>> _byDoctor = [];
  List<Map<String, dynamic>> _list = [];

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    setState(() => _loading = true);
    try {
      final path = _onlyLow ? '/admin/danh-gia?max_stars=2' : '/admin/danh-gia';
      final res = await HospitalApiService.get(path);
      if (!mounted) return;
      final data = res['data'] as Map<String, dynamic>? ?? {};
      setState(() {
        _stats = Map<String, dynamic>.from(data['stats'] ?? {});
        _byDoctor = List<Map<String, dynamic>>.from(data['by_doctor'] ?? []);
        _list = List<Map<String, dynamic>>.from(data['list'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: iosAppBar(title: 'Đánh giá chất lượng khám'),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : RefreshIndicator(
              onRefresh: _loadData,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Container(
                    padding: const EdgeInsets.all(18),
                    decoration: BoxDecoration(
                      gradient: const LinearGradient(
                        colors: [Color(0xFF0F4C81), Color(0xFF2563EB)],
                      ),
                      borderRadius: BorderRadius.circular(18),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'ĐIỂM HÀI LÒNG TRUNG BÌNH',
                                style: TextStyle(color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w800),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                '${_stats['avg_stars'] ?? 0} / 5.0 ⭐',
                                style: const TextStyle(color: Colors.white, fontSize: 24, fontWeight: FontWeight.w900),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                '${_stats['total'] ?? 0} lượt đánh giá • ${_stats['low_count'] ?? 0} đánh giá thấp (≤2⭐)',
                                style: const TextStyle(color: Colors.white70, fontSize: 12.5),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  if (_byDoctor.isNotEmpty) ...[
                    const SizedBox(height: 14),
                    const Text('THEO BÁC SĨ', style: AppText.caption),
                    const SizedBox(height: 8),
                    SizedBox(
                      height: 44,
                      child: ListView(
                        scrollDirection: Axis.horizontal,
                        children: _byDoctor.map((d) {
                          return Padding(
                            padding: const EdgeInsets.only(right: 8),
                            child: Chip(
                              avatar: const Icon(Icons.star_rounded, color: Colors.amber, size: 18),
                              label: Text('BS. ${d['TenBacSi']}: ${d['trung_binh']} (${d['so_luot']})'),
                            ),
                          );
                        }).toList(),
                      ),
                    ),
                  ],
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      ChoiceChip(
                        label: const Text('Tất cả'),
                        selected: !_onlyLow,
                        onSelected: (_) {
                          setState(() => _onlyLow = false);
                          _loadData();
                        },
                      ),
                      const SizedBox(width: 8),
                      ChoiceChip(
                        label: const Text('Đánh giá thấp (≤2⭐)'),
                        selected: _onlyLow,
                        onSelected: (_) {
                          setState(() => _onlyLow = true);
                          _loadData();
                        },
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  if (_list.isEmpty)
                    const Padding(
                      padding: EdgeInsets.symmetric(vertical: 40),
                      child: Center(child: Text('Chưa có đánh giá nào.', style: AppText.caption)),
                    )
                  else
                    ..._list.map((item) {
                      final stars = int.tryParse(item['so_sao']?.toString() ?? '5') ?? 5;
                      return Container(
                        margin: const EdgeInsets.only(bottom: 10),
                        decoration: AppDecor.card,
                        padding: const EdgeInsets.all(14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Row(
                              children: [
                                Expanded(
                                  child: Text(
                                    'BN: ${item['TenBenhNhan'] ?? ''} → BS. ${item['TenBacSi'] ?? ''}',
                                    style: AppText.headline.copyWith(fontSize: 14.5),
                                  ),
                                ),
                                Row(
                                  children: List.generate(
                                    5,
                                    (i) => Icon(
                                      i < stars ? Icons.star_rounded : Icons.star_border_rounded,
                                      color: Colors.amber,
                                      size: 16,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            if ((item['nhan_xet']?.toString().isNotEmpty ?? false)) ...[
                              const SizedBox(height: 6),
                              Text(item['nhan_xet'].toString(), style: AppText.subhead),
                            ],
                            const SizedBox(height: 4),
                            Text(
                              '${item['ChuyenKhoa'] ?? ''} • ${item['created_at'] ?? ''}',
                              style: AppText.caption,
                            ),
                          ],
                        ),
                      );
                    }),
                ],
              ),
            ),
    );
  }
}
