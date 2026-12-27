import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';

class DanhGiaKhamView extends StatefulWidget {
  const DanhGiaKhamView({super.key});

  @override
  State<DanhGiaKhamView> createState() => _DanhGiaKhamViewState();
}

class _DanhGiaKhamViewState extends State<DanhGiaKhamView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);
  static const Color _starGold = Color(0xFFF59E0B);

  static const List<String> _quickTags = [
    'Bác sĩ tận tâm, tư vấn rõ ràng',
    'Không gian sạch sẽ, hiện đại',
    'Điều dưỡng & lễ tân thân thiện',
    'Quy trình khám nhanh gọn',
    'Thời gian chờ hợp lý',
    'Cần rút ngắn thời gian chờ',
  ];

  final TextEditingController _searchCtrl = TextEditingController();
  bool _loading = true;
  String? _error;
  String _filter = 'all'; // all | unrated | rated
  String _query = '';
  List<Map<String, dynamic>> _items = [];

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  String _formatDateVi(dynamic raw) {
    final dt = DateTime.tryParse(raw?.toString() ?? '');
    return dt != null ? DateFormat('dd/MM/yyyy').format(dt) : (raw?.toString() ?? '—');
  }

  String _formatDateTimeVi(dynamic raw) {
    final dt = DateTime.tryParse(raw?.toString() ?? '');
    return dt != null
        ? DateFormat('HH:mm dd/MM/yyyy').format(dt.toLocal())
        : '';
  }

  String _starSentiment(int stars) {
    switch (stars) {
      case 5:
        return 'Rất hài lòng';
      case 4:
        return 'Hài lòng';
      case 3:
        return 'Bình thường';
      case 2:
        return 'Chưa hài lòng';
      default:
        return 'Cần cải thiện nhiều';
    }
  }

  Future<void> _loadData() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await HospitalApiService.get('/benhnhan/danh-gia');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is List) {
        setState(() {
          _items = (res['data'] as List)
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ??
              'Không tải được danh sách lượt khám.';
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

  Future<void> _openRatingSheet(Map<String, dynamic> item) async {
    final existingStars = int.tryParse(item['so_sao']?.toString() ?? '');
    int stars = existingStars ?? 5;
    final noteCtrl =
        TextEditingController(text: item['nhan_xet']?.toString() ?? '');
    bool submitting = false;
    String? formError;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
          padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
          child: Align(
            alignment: Alignment.bottomCenter,
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Container(
                margin: const EdgeInsets.only(top: 40),
                decoration: const BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                ),
                child: SafeArea(
                  top: false,
                  child: SingleChildScrollView(
                    padding: const EdgeInsets.fromLTRB(20, 14, 20, 22),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Center(
                          child: Container(
                            width: 40,
                            height: 4,
                            decoration: BoxDecoration(
                              color: Colors.grey.shade300,
                              borderRadius: BorderRadius.circular(4),
                            ),
                          ),
                        ),
                        const SizedBox(height: 14),
                        Text(
                          existingStars == null
                              ? 'Đánh giá buổi khám #LK${item['MaLichKham']}'
                              : 'Cập nhật đánh giá #LK${item['MaLichKham']}',
                          style: const TextStyle(
                            fontSize: 17.5,
                            fontWeight: FontWeight.w800,
                            color: _ink,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          'BS. ${item['TenBacSi'] ?? ''} • ${item['ChuyenKhoa'] ?? 'Khám bệnh'} • ${_formatDateVi(item['Ngay'])}',
                          style: const TextStyle(fontSize: 12.5, color: _muted),
                        ),
                        const SizedBox(height: 16),
                        // Interactive star card
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(
                              horizontal: 12, vertical: 14),
                          decoration: BoxDecoration(
                            color: const Color(0xFFFFFBEB),
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(color: const Color(0xFFFDE68A)),
                          ),
                          child: Column(
                            children: [
                              Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: List.generate(5, (idx) {
                                  final val = idx + 1;
                                  return IconButton(
                                    onPressed: () =>
                                        setModalState(() => stars = val),
                                    icon: Icon(
                                      val <= stars
                                          ? Icons.star_rounded
                                          : Icons.star_border_rounded,
                                      color: _starGold,
                                      size: 38,
                                    ),
                                  );
                                }),
                              ),
                              Text(
                                '$stars/5 sao • ${_starSentiment(stars)}',
                                style: const TextStyle(
                                  fontSize: 13.5,
                                  fontWeight: FontWeight.w800,
                                  color: Color(0xFFB45309),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          'Chọn nhanh nhận xét',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: _muted,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: _quickTags.map((tag) {
                            final active = noteCtrl.text.contains(tag);
                            return GestureDetector(
                              onTap: () {
                                setModalState(() {
                                  final cur = noteCtrl.text.trim();
                                  if (cur.isEmpty) {
                                    noteCtrl.text = tag;
                                  } else if (!cur.contains(tag)) {
                                    noteCtrl.text = '$cur. $tag';
                                  }
                                });
                              },
                              child: Container(
                                padding: const EdgeInsets.symmetric(
                                    horizontal: 10, vertical: 6),
                                decoration: BoxDecoration(
                                  color: active ? _brandBlue : _bg,
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(
                                    color: active
                                        ? _brandBlue
                                        : const Color(0xFFD9E2EC),
                                  ),
                                ),
                                child: Text(
                                  tag,
                                  style: TextStyle(
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w700,
                                    color: active ? Colors.white : _ink,
                                  ),
                                ),
                              ),
                            );
                          }).toList(),
                        ),
                        const SizedBox(height: 14),
                        TextField(
                          controller: noteCtrl,
                          maxLines: 3,
                          decoration: InputDecoration(
                            labelText: 'Nhận xét chi tiết (tùy chọn)',
                            hintText:
                                'Chia sẻ trải nghiệm khám bệnh để bệnh viện phục vụ tốt hơn...',
                            filled: true,
                            fillColor: _bg,
                            contentPadding: const EdgeInsets.symmetric(
                                horizontal: 14, vertical: 12),
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                              borderSide:
                                  const BorderSide(color: Color(0xFFD9E2EC)),
                            ),
                            enabledBorder: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                              borderSide:
                                  const BorderSide(color: Color(0xFFD9E2EC)),
                            ),
                            focusedBorder: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                              borderSide: const BorderSide(
                                  color: _brandBlue, width: 1.5),
                            ),
                          ),
                        ),
                        if (formError != null) ...[
                          const SizedBox(height: 10),
                          Text(
                            formError!,
                            style: const TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: Color(0xFFDC2626),
                            ),
                          ),
                        ],
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: submitting
                                    ? null
                                    : () => Navigator.pop(ctx),
                                style: OutlinedButton.styleFrom(
                                  padding:
                                      const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12)),
                                ),
                                child: const Text('Đóng'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              flex: 2,
                              child: FilledButton.icon(
                                onPressed: submitting
                                    ? null
                                    : () async {
                                        setModalState(() => submitting = true);
                                        try {
                                          final res =
                                              await HospitalApiService.post(
                                            '/benhnhan/danh-gia',
                                            {
                                              'MaLichKham': item['MaLichKham'],
                                              'so_sao': stars,
                                              'nhan_xet': noteCtrl.text.trim(),
                                            },
                                          );
                                          if (!ctx.mounted) return;
                                          Navigator.pop(ctx);
                                          if (!mounted) return;
                                          ScaffoldMessenger.of(context)
                                              .showSnackBar(
                                            SnackBar(
                                              content: Text(
                                                res['message']?.toString() ??
                                                    'Cảm ơn bạn đã gửi đánh giá!',
                                              ),
                                              backgroundColor:
                                                  res['success'] == true
                                                      ? const Color(0xFF0F766E)
                                                      : const Color(0xFFDC2626),
                                            ),
                                          );
                                          if (res['success'] == true) {
                                            _loadData();
                                          }
                                        } catch (e) {
                                          if (!ctx.mounted) return;
                                          setModalState(() {
                                            submitting = false;
                                            formError = e
                                                .toString()
                                                .replaceFirst('Exception: ', '');
                                          });
                                        }
                                      },
                                icon: submitting
                                    ? const SizedBox(
                                        width: 15,
                                        height: 15,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          color: Colors.white,
                                        ),
                                      )
                                    : const Icon(Icons.star_rounded, size: 18),
                                label: Text(
                                  submitting ? 'Đang gửi...' : 'Gửi đánh giá',
                                  style: const TextStyle(
                                      fontWeight: FontWeight.w800),
                                ),
                                style: FilledButton.styleFrom(
                                  backgroundColor: _brandBlue,
                                  padding:
                                      const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12)),
                                ),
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
          ),
        ),
      ),
    );

    Future<void>.delayed(const Duration(milliseconds: 500), () {
      noteCtrl.dispose();
    });
  }

  List<Map<String, dynamic>> get _filteredItems {
    final q = _query.trim().toLowerCase();
    return _items.where((item) {
      final hasRating =
          int.tryParse(item['so_sao']?.toString() ?? '') != null;
      if (_filter == 'rated' && !hasRating) return false;
      if (_filter == 'unrated' && hasRating) return false;
      if (q.isEmpty) return true;

      final idStr = '#lk${item['MaLichKham']} ${item['MaLichKham']}'.toLowerCase();
      final bs = (item['TenBacSi']?.toString() ?? '').toLowerCase();
      final khoa = (item['ChuyenKhoa']?.toString() ?? '').toLowerCase();
      final note = (item['nhan_xet']?.toString() ?? '').toLowerCase();
      return idStr.contains(q) ||
          bs.contains(q) ||
          khoa.contains(q) ||
          note.contains(q);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final ratedItems = _items
        .where((i) => int.tryParse(i['so_sao']?.toString() ?? '') != null)
        .toList();
    final unratedCount = _items.length - ratedItems.length;
    final avgRating = ratedItems.isEmpty
        ? null
        : ratedItems
                .map((i) => int.tryParse(i['so_sao']?.toString() ?? '') ?? 0)
                .reduce((a, b) => a + b) /
            ratedItems.length;
    final filtered = _filteredItems;

    return Scaffold(
      backgroundColor: _bg,
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Column(
            children: [
              // Curved ocean-teal header
              Container(
                decoration: const BoxDecoration(
                  gradient: LinearGradient(
                    colors: [_brandDark, _brandBlue, _brandTeal],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                  borderRadius:
                      BorderRadius.vertical(bottom: Radius.circular(26)),
                ),
                child: SafeArea(
                  bottom: false,
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(12, 8, 12, 16),
                    child: Column(
                      children: [
                        Row(
                          children: [
                            IconButton(
                              onPressed: () => Navigator.pop(context),
                              icon: const Icon(
                                Icons.arrow_back_ios_new_rounded,
                                color: Colors.white,
                                size: 20,
                              ),
                            ),
                            const Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'Đánh giá sau khám',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  Text(
                                    'Góp ý nâng cao chất lượng dịch vụ MediCore',
                                    style: TextStyle(
                                      color: Colors.white70,
                                      fontSize: 11.5,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            IconButton(
                              onPressed: _loadData,
                              tooltip: 'Làm mới',
                              icon: const Icon(Icons.refresh_rounded,
                                  color: Colors.white),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(
                              child: _headerStat(
                                'Lượt đã khám',
                                '${_items.length}',
                                Icons.medical_information_outlined,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _headerStat(
                                'Chưa đánh giá',
                                '$unratedCount',
                                Icons.rate_review_outlined,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _headerStat(
                                'Điểm TB',
                                avgRating != null
                                    ? '${avgRating.toStringAsFixed(1)} ★'
                                    : '—',
                                Icons.star_outline_rounded,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Container(
                          height: 42,
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(14),
                          ),
                          child: TextField(
                            controller: _searchCtrl,
                            onChanged: (v) => setState(() => _query = v),
                            style: const TextStyle(fontSize: 13.5, color: _ink),
                            decoration: InputDecoration(
                              hintText: 'Tìm bác sĩ, chuyên khoa, mã #LK...',
                              hintStyle:
                                  const TextStyle(fontSize: 13, color: _muted),
                              prefixIcon: const Icon(Icons.search_rounded,
                                  size: 20, color: _muted),
                              suffixIcon: _query.isNotEmpty
                                  ? IconButton(
                                      onPressed: () {
                                        _searchCtrl.clear();
                                        setState(() => _query = '');
                                      },
                                      icon: const Icon(Icons.close_rounded,
                                          size: 18, color: _muted),
                                    )
                                  : null,
                              border: InputBorder.none,
                              contentPadding:
                                  const EdgeInsets.symmetric(vertical: 11),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              // Filter pills
              SizedBox(
                height: 52,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  padding:
                      const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  children: [
                    _filterPill('Tất cả (${_items.length})', 'all'),
                    const SizedBox(width: 8),
                    _filterPill('Chưa đánh giá ($unratedCount)', 'unrated'),
                    const SizedBox(width: 8),
                    _filterPill('Đã đánh giá (${ratedItems.length})', 'rated'),
                  ],
                ),
              ),
              Expanded(
                child: _loading
                    ? const Center(
                        child: CircularProgressIndicator(color: _brandBlue),
                      )
                    : _error != null
                        ? Center(
                            child: Padding(
                              padding: const EdgeInsets.all(24),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(_error!, textAlign: TextAlign.center),
                                  const SizedBox(height: 12),
                                  FilledButton(
                                    onPressed: _loadData,
                                    style: FilledButton.styleFrom(
                                        backgroundColor: _brandBlue),
                                    child: const Text('Thử lại'),
                                  ),
                                ],
                              ),
                            ),
                          )
                        : RefreshIndicator(
                            onRefresh: _loadData,
                            color: _brandBlue,
                            child: filtered.isEmpty
                                ? ListView(
                                    padding: const EdgeInsets.symmetric(
                                        horizontal: 24, vertical: 64),
                                    children: [
                                      Icon(Icons.star_border_rounded,
                                          size: 52,
                                          color: Colors.grey.shade400),
                                      const SizedBox(height: 12),
                                      const Text(
                                        'Không có lượt khám nào trong mục này.',
                                        textAlign: TextAlign.center,
                                        style: TextStyle(
                                          fontSize: 14.5,
                                          fontWeight: FontWeight.w700,
                                          color: _ink,
                                        ),
                                      ),
                                    ],
                                  )
                                : ListView.builder(
                                    padding: const EdgeInsets.fromLTRB(
                                        14, 4, 14, 24),
                                    itemCount: filtered.length,
                                    itemBuilder: (_, idx) =>
                                        _buildCard(filtered[idx]),
                                  ),
                          ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _headerStat(String label, String value, IconData icon) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 9),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
      ),
      child: Row(
        children: [
          Icon(icon, color: Colors.white70, size: 17),
          const SizedBox(width: 7),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  value,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 14.5,
                    fontWeight: FontWeight.w900,
                  ),
                ),
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(color: Colors.white70, fontSize: 10.5),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _filterPill(String label, String value) {
    final selected = _filter == value;
    return GestureDetector(
      onTap: () => setState(() => _filter = value),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
        decoration: BoxDecoration(
          color: selected ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: selected ? _brandBlue : const Color(0xFFD9E2EC),
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 12.5,
            fontWeight: FontWeight.w700,
            color: selected ? Colors.white : _ink,
          ),
        ),
      ),
    );
  }

  Widget _buildCard(Map<String, dynamic> item) {
    final stars = int.tryParse(item['so_sao']?.toString() ?? '');
    final rated = stars != null;
    final nhanXet = (item['nhan_xet']?.toString() ?? '').trim();
    final ratedAt =
        _formatDateTimeVi(item['ngay_cap_nhat'] ?? item['ngay_danh_gia']);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: rated ? const Color(0xFFE2E8F0) : const Color(0xFFFDE68A),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.035),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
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
                decoration: BoxDecoration(
                  color: rated
                      ? const Color(0xFFCCFBF1)
                      : const Color(0xFFFEF3C7),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(
                  rated ? Icons.star_rounded : Icons.rate_review_rounded,
                  color: rated
                      ? const Color(0xFF0F766E)
                      : const Color(0xFFB45309),
                  size: 21,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            item['ChuyenKhoa']?.toString() ?? 'Khám bệnh',
                            style: const TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w800,
                              color: _ink,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 9, vertical: 3.5),
                          decoration: BoxDecoration(
                            color: rated
                                ? const Color(0xFFCCFBF1)
                                : const Color(0xFFFEF3C7),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Text(
                            rated ? 'Đã đánh giá' : 'Chờ đánh giá',
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                              color: rated
                                  ? const Color(0xFF0F766E)
                                  : const Color(0xFFB45309),
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 3),
                    Text(
                      'BS. ${item['TenBacSi'] ?? 'Đang cập nhật'} • #LK${item['MaLichKham']} • ${_formatDateVi(item['Ngay'])}',
                      style: const TextStyle(fontSize: 12, color: _muted),
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (rated) ...[
            const SizedBox(height: 10),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(11),
              decoration: BoxDecoration(
                color: _bg,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      ...List.generate(
                        5,
                        (i) => Icon(
                          i < stars
                              ? Icons.star_rounded
                              : Icons.star_border_rounded,
                          color: _starGold,
                          size: 18,
                        ),
                      ),
                      const SizedBox(width: 6),
                      Text(
                        _starSentiment(stars),
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w800,
                          color: _ink,
                        ),
                      ),
                      const Spacer(),
                      if (ratedAt.isNotEmpty)
                        Text(
                          ratedAt,
                          style: const TextStyle(fontSize: 10.5, color: _muted),
                        ),
                    ],
                  ),
                  if (nhanXet.isNotEmpty) ...[
                    const SizedBox(height: 6),
                    Text(
                      nhanXet,
                      style: const TextStyle(
                        fontSize: 12.5,
                        color: Color(0xFF334E68),
                        height: 1.35,
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ],
          const SizedBox(height: 12),
          SizedBox(
            width: double.infinity,
            child: rated
                ? OutlinedButton.icon(
                    onPressed: () => _openRatingSheet(item),
                    icon: const Icon(Icons.edit_rounded, size: 16),
                    label: const Text('Chỉnh sửa đánh giá',
                        style: TextStyle(
                            fontSize: 12.5, fontWeight: FontWeight.w700)),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: _brandBlue,
                      side: const BorderSide(color: Color(0xFFBFDBFE)),
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(11)),
                    ),
                  )
                : FilledButton.icon(
                    onPressed: () => _openRatingSheet(item),
                    icon: const Icon(Icons.star_rounded, size: 17),
                    label: const Text('Đánh giá ngay',
                        style: TextStyle(
                            fontSize: 12.5, fontWeight: FontWeight.w800)),
                    style: FilledButton.styleFrom(
                      backgroundColor: _brandBlue,
                      padding: const EdgeInsets.symmetric(vertical: 10),
                      shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(11)),
                    ),
                  ),
          ),
        ],
      ),
    );
  }
}
