import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/medicore_ui.dart';

class QuanLyDanhGiaView extends StatefulWidget {
  const QuanLyDanhGiaView({super.key});

  @override
  State<QuanLyDanhGiaView> createState() => _QuanLyDanhGiaViewState();
}

class _QuanLyDanhGiaViewState extends State<QuanLyDanhGiaView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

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

  List<Map<String, dynamic>> _asList(dynamic v) =>
      v is List ? v.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList() : [];

  Future<void> _loadData() async {
    setState(() => _loading = true);
    try {
      final path = _onlyLow ? '/admin/danh-gia?max_stars=2' : '/admin/danh-gia';
      final res = await HospitalApiService.get(path).catchError((_) => <String, dynamic>{});
      if (!mounted) return;
      final data = res['data'] is Map ? Map<String, dynamic>.from(res['data'] as Map) : <String, dynamic>{};
      setState(() {
        _stats = data['stats'] is Map ? Map<String, dynamic>.from(data['stats'] as Map) : {};
        _byDoctor = _asList(data['by_doctor']);
        _list = _asList(data['list']);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _bg,
      body: Column(
        children: [
          Container(
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [_brandDark, _brandBlue, _brandTeal],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.vertical(bottom: Radius.circular(26)),
            ),
            child: SafeArea(
              bottom: false,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(8, 8, 12, 16),
                child: Row(
                  children: [
                    IconButton(
                      onPressed: () => Navigator.pop(context),
                      icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                    ),
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Đánh giá chất lượng khám',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                          ),
                          Text(
                            'Tổng hợp phản hồi hài lòng từ bệnh nhân',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(color: Colors.white70, fontSize: 12),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      onPressed: _loadData,
                      icon: const Icon(Icons.refresh_rounded, color: Colors.white),
                    ),
                  ],
                ),
              ),
            ),
          ),
          Expanded(
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 640),
                child: _loading
                    ? const Center(child: CircularProgressIndicator())
                    : RefreshIndicator(
                        onRefresh: _loadData,
                        child: ListView(
                          physics: const AlwaysScrollableScrollPhysics(),
                          padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
                          children: [
                            Container(
                              padding: const EdgeInsets.all(18),
                              decoration: BoxDecoration(
                                gradient: const LinearGradient(
                                  colors: [_brandDark, _brandBlue, _brandTeal],
                                  begin: Alignment.topLeft,
                                  end: Alignment.bottomRight,
                                ),
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: Row(
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        const Text(
                                          'ĐIỂM HÀI LÒNG TRUNG BÌNH',
                                          style: TextStyle(
                                            color: Colors.white70,
                                            fontSize: 11,
                                            fontWeight: FontWeight.w800,
                                            letterSpacing: 0.5,
                                          ),
                                        ),
                                        const SizedBox(height: 4),
                                        Text(
                                          '${_stats['avg_stars'] ?? 0} / 5.0',
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontSize: 26,
                                            fontWeight: FontWeight.w900,
                                          ),
                                        ),
                                        const SizedBox(height: 4),
                                        Text(
                                          '${_stats['total'] ?? 0} lượt đánh giá • ${_stats['low_count'] ?? 0} đánh giá thấp (≤2 sao)',
                                          style: const TextStyle(color: Colors.white70, fontSize: 12.5),
                                        ),
                                      ],
                                    ),
                                  ),
                                  Container(
                                    width: 48,
                                    height: 48,
                                    decoration: BoxDecoration(
                                      color: Colors.white.withValues(alpha: 0.16),
                                      borderRadius: BorderRadius.circular(14),
                                    ),
                                    child: const Icon(Icons.star_rounded, color: Colors.amber, size: 28),
                                  ),
                                ],
                              ),
                            ),
                            if (_byDoctor.isNotEmpty) ...[
                              const SizedBox(height: 16),
                              const Text(
                                'THEO BÁC SĨ',
                                style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: _muted),
                              ),
                              const SizedBox(height: 8),
                              SizedBox(
                                height: 42,
                                child: ListView.separated(
                                  scrollDirection: Axis.horizontal,
                                  itemCount: _byDoctor.length,
                                  separatorBuilder: (_, _) => const SizedBox(width: 8),
                                  itemBuilder: (_, i) {
                                    final d = _byDoctor[i];
                                    return Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                                      decoration: BoxDecoration(
                                        color: Colors.white,
                                        borderRadius: BorderRadius.circular(20),
                                        border: Border.all(color: const Color(0xFFDCE4EE)),
                                      ),
                                      child: Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          const Icon(Icons.star_rounded, color: Colors.amber, size: 16),
                                          const SizedBox(width: 5),
                                          Text(
                                            'BS. ${d['TenBacSi'] ?? ''}: ${d['trung_binh'] ?? 0} (${d['so_luot'] ?? 0})',
                                            style: const TextStyle(
                                              color: _ink,
                                              fontSize: 12,
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                        ],
                                      ),
                                    );
                                  },
                                ),
                              ),
                            ],
                            const SizedBox(height: 14),
                            Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              children: [
                                ChoiceChip(
                                  label: Text(
                                    'Tất cả',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: !_onlyLow ? Colors.white : _ink,
                                    ),
                                  ),
                                  selected: !_onlyLow,
                                  selectedColor: _brandBlue,
                                  backgroundColor: Colors.white,
                                  side: BorderSide(color: !_onlyLow ? Colors.transparent : const Color(0xFFDCE4EE)),
                                  onSelected: (_) {
                                    setState(() => _onlyLow = false);
                                    _loadData();
                                  },
                                ),
                                ChoiceChip(
                                  label: Text(
                                    'Đánh giá thấp (≤2 sao)',
                                    style: TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: _onlyLow ? Colors.white : _ink,
                                    ),
                                  ),
                                  selected: _onlyLow,
                                  selectedColor: const Color(0xFFDC2626),
                                  backgroundColor: Colors.white,
                                  side: BorderSide(color: _onlyLow ? Colors.transparent : const Color(0xFFDCE4EE)),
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
                                padding: EdgeInsets.symmetric(vertical: 28),
                                child: MediCoreEmptyState(
                                  icon: Icons.star_border_rounded,
                                  message: 'Chưa có đánh giá nào.',
                                ),
                              )
                            else
                              ..._list.map((item) {
                                final stars = int.tryParse(item['so_sao']?.toString() ?? '5') ?? 5;
                                return Container(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  decoration: BoxDecoration(
                                    color: Colors.white,
                                    borderRadius: BorderRadius.circular(18),
                                    border: Border.all(color: const Color(0xFFE6ECF4)),
                                  ),
                                  padding: const EdgeInsets.all(14),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Expanded(
                                            child: Text(
                                              'BN: ${item['TenBenhNhan'] ?? ''} → BS. ${item['TenBacSi'] ?? ''}',
                                              maxLines: 2,
                                              overflow: TextOverflow.ellipsis,
                                              style: const TextStyle(
                                                color: _ink,
                                                fontSize: 14,
                                                fontWeight: FontWeight.w800,
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 8),
                                          Row(
                                            mainAxisSize: MainAxisSize.min,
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
                                        Text(
                                          item['nhan_xet'].toString(),
                                          style: const TextStyle(color: Color(0xFF334E68), fontSize: 13.5),
                                        ),
                                      ],
                                      const SizedBox(height: 6),
                                      Text(
                                        '${item['ChuyenKhoa'] ?? ''} • ${item['created_at'] ?? ''}',
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(color: _muted, fontSize: 12),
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
        ],
      ),
    );
  }
}
