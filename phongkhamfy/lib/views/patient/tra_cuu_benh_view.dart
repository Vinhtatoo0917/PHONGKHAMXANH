import 'dart:async';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';
import 'ai_tu_van_view.dart';
import 'dat_lich_kham_view.dart';

class TraCuuBenhView extends StatefulWidget {
  const TraCuuBenhView({super.key});

  @override
  State<TraCuuBenhView> createState() => _TraCuuBenhViewState();
}

class _TraCuuBenhViewState extends State<TraCuuBenhView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF0F172A);
  static const Color _muted = Color(0xFF64748B);

  final TextEditingController _searchCtrl = TextEditingController();
  final NumberFormat _moneyFormat = NumberFormat('#,###', 'vi_VN');
  Timer? _searchDebounce;

  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _items = [];
  String _selectedGroup = 'Tất cả';

  static const List<String> _quickFilters = [
    'Tất cả',
    'Tiêu hóa',
    'Hô hấp',
    'Tim mạch',
    'Thần kinh',
    'Da liễu',
    'Nhi',
  ];

  @override
  void initState() {
    super.initState();
    _loadDiseases();
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadDiseases([String? keyword]) async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final q = (keyword ?? _searchCtrl.text).trim();
      final endpoint = q.isEmpty
          ? '/danh-muc/benh'
          : '/danh-muc/benh?search=${Uri.encodeQueryComponent(q)}';
      final res = await HospitalApiService.get(endpoint);
      if (!mounted) return;
      if (res['success'] == true && res['data'] is List) {
        final list = (res['data'] as List)
            .whereType<Map>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        setState(() {
          _items = list;
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được danh mục bệnh';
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

  List<Map<String, dynamic>> get _filteredItems {
    if (_selectedGroup == 'Tất cả') return _items;
    final key = _selectedGroup.toLowerCase();
    return _items.where((b) {
      final hay = [
        b['TenBenh'],
        b['NhomBenh'],
        b['TrieuChung'],
        b['MoTa'],
      ].where((e) => e != null).join(' ').toLowerCase();
      return hay.contains(key);
    }).toList();
  }

  Future<void> _openDetail(Map<String, dynamic> benh) async {
    final maBenh = benh['MaBenh']?.toString() ?? '';
    Map<String, dynamic> detail = Map<String, dynamic>.from(benh);
    List<Map<String, dynamic>> linkedServices = [];

    if (maBenh.isNotEmpty) {
      try {
        final res = await HospitalApiService.get('/danh-muc/benh/$maBenh');
        if (res['success'] == true && res['data'] is Map) {
          detail = Map<String, dynamic>.from(res['data'] as Map);
          final rawSvcs = detail['dich_vu_lien_quan'];
          if (rawSvcs is List) {
            linkedServices = rawSvcs
                .whereType<Map>()
                .map((e) => Map<String, dynamic>.from(e))
                .toList();
          }
        }
      } catch (_) {}
    }

    if (!mounted) return;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Container(
        decoration: const BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
        ),
        padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
        child: SafeArea(
          top: false,
          child: SingleChildScrollView(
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
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                          horizontal: 10, vertical: 4),
                      decoration: BoxDecoration(
                        color: const Color(0xFFE0F2FE),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        'Mã ICD-10: ${(detail['mabenhly']?.toString().isNotEmpty == true) ? detail['mabenhly'] : (detail['MaBenh'] ?? maBenh)}',
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w800,
                          color: _brandBlue,
                        ),
                      ),
                    ),
                    const Spacer(),
                    if (detail['NhomBenh'] != null &&
                        detail['NhomBenh'].toString().isNotEmpty)
                      Text(
                        detail['NhomBenh'].toString(),
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: _brandTeal,
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 10),
                Text(
                  detail['TenBenh']?.toString() ?? 'Thông tin bệnh lý',
                  style: const TextStyle(
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                    color: _ink,
                  ),
                ),
                if (detail['TrieuChung'] != null &&
                    detail['TrieuChung'].toString().trim().isNotEmpty) ...[
                  const SizedBox(height: 12),
                  const Text(
                    'Triệu chứng thường gặp',
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: _brandBlue,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    detail['TrieuChung'].toString(),
                    style: const TextStyle(
                        fontSize: 13.5, height: 1.45, color: _ink),
                  ),
                ],
                if (detail['MoTa'] != null &&
                    detail['MoTa'].toString().trim().isNotEmpty) ...[
                  const SizedBox(height: 12),
                  const Text(
                    'Mô tả & lưu ý y khoa',
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: _brandBlue,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    detail['MoTa'].toString(),
                    style: const TextStyle(
                        fontSize: 13.5, height: 1.45, color: _ink),
                  ),
                ],
                if (linkedServices.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  const Text(
                    'Dịch vụ khám & xét nghiệm gợi ý',
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF0F766E),
                    ),
                  ),
                  const SizedBox(height: 6),
                  ...linkedServices.map((s) {
                    final gia = double.tryParse(s['Gia']?.toString() ?? '0') ?? 0;
                    return Padding(
                      padding: const EdgeInsets.only(bottom: 5),
                      child: Row(
                        children: [
                          Expanded(
                            child: Text(
                              '• ${s['TenDichVu']}',
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w600,
                                color: _ink,
                              ),
                            ),
                          ),
                          Text(
                            '${_moneyFormat.format(gia.round())} đ',
                            style: const TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w800,
                              color: _brandBlue,
                            ),
                          ),
                        ],
                      ),
                    );
                  }),
                ],
                const SizedBox(height: 18),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () {
                          Navigator.pop(ctx);
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => const AiTuVanView(),
                            ),
                          );
                        },
                        icon: const Icon(Icons.auto_awesome_rounded, size: 17),
                        label: const Text('Hỏi AI chi tiết'),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _brandBlue,
                          side: const BorderSide(color: _brandBlue),
                          padding: const EdgeInsets.symmetric(vertical: 11),
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12)),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: () {
                          Navigator.pop(ctx);
                          final serviceIds = linkedServices
                              .map((s) =>
                                  int.tryParse(s['MaDichVu']?.toString() ?? ''))
                              .whereType<int>()
                              .toList();
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (_) => DatLichKhamView(
                                initialServiceIds:
                                    serviceIds.isNotEmpty ? serviceIds : null,
                              ),
                            ),
                          );
                        },
                        icon:
                            const Icon(Icons.calendar_month_rounded, size: 17),
                        label: const Text('Đặt lịch khám'),
                        style: FilledButton.styleFrom(
                          backgroundColor: _brandBlue,
                          padding: const EdgeInsets.symmetric(vertical: 11),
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
    );
  }

  @override
  Widget build(BuildContext context) {
    final visible = _filteredItems;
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
              borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
            ),
            child: SafeArea(
              bottom: false,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(12, 8, 16, 16),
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
                                'Tra cứu bệnh lý (ICD-10)',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 18,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                              Text(
                                'Tìm tên bệnh, triệu chứng & dịch vụ phù hợp',
                                style: TextStyle(
                                  color: Colors.white70,
                                  fontSize: 11.5,
                                ),
                              ),
                            ],
                          ),
                        ),
                        FilledButton.icon(
                          onPressed: () => Navigator.push(
                            context,
                            MaterialPageRoute(
                                builder: (_) => const AiTuVanView()),
                          ),
                          icon: const Icon(Icons.auto_awesome_rounded, size: 15),
                          label: const Text('Hỏi AI',
                              style: TextStyle(
                                  fontSize: 12, fontWeight: FontWeight.w800)),
                          style: FilledButton.styleFrom(
                            backgroundColor: Colors.white,
                            foregroundColor: _brandDark,
                            padding: const EdgeInsets.symmetric(
                                horizontal: 10, vertical: 6),
                            shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(12)),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    TextField(
                      controller: _searchCtrl,
                      textInputAction: TextInputAction.search,
                      onChanged: (v) {
                        setState(() {});
                        _searchDebounce?.cancel();
                        _searchDebounce = Timer(const Duration(milliseconds: 280), () {
                          if (mounted) _loadDiseases(v);
                        });
                      },
                      onSubmitted: (v) {
                        _searchDebounce?.cancel();
                        _loadDiseases(v);
                      },
                      style: const TextStyle(fontSize: 13.5, color: _ink),
                      decoration: InputDecoration(
                        hintText: 'Nhập tên bệnh, mã ICD (vd: J02.9, A90)...',
                        hintStyle:
                            const TextStyle(fontSize: 13, color: _muted),
                        prefixIcon:
                            const Icon(Icons.search_rounded, color: _brandBlue),
                        suffixIcon: _searchCtrl.text.isNotEmpty
                            ? IconButton(
                                icon: const Icon(Icons.clear_rounded, size: 18),
                                onPressed: () {
                                  _searchCtrl.clear();
                                  _loadDiseases('');
                                },
                              )
                            : null,
                        filled: true,
                        fillColor: Colors.white,
                        contentPadding: const EdgeInsets.symmetric(
                            horizontal: 14, vertical: 10),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14),
                          borderSide: BorderSide.none,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          SizedBox(
            height: 48,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.fromLTRB(16, 10, 16, 2),
              itemCount: _quickFilters.length,
              separatorBuilder: (_, __) => const SizedBox(width: 8),
              itemBuilder: (_, i) {
                final label = _quickFilters[i];
                final sel = _selectedGroup == label;
                return GestureDetector(
                  onTap: () => setState(() => _selectedGroup = label),
                  child: Container(
                    padding:
                        const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                    decoration: BoxDecoration(
                      color: sel ? _brandBlue : Colors.white,
                      borderRadius: BorderRadius.circular(18),
                      border: Border.all(
                        color: sel ? _brandBlue : const Color(0xFFD9E2EC),
                      ),
                    ),
                    child: Text(
                      label,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: sel ? Colors.white : _ink,
                      ),
                    ),
                  ),
                );
              },
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(
                        child: Padding(
                          padding: const EdgeInsets.all(24),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(_error!,
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(color: _muted)),
                              const SizedBox(height: 12),
                              FilledButton(
                                onPressed: () => _loadDiseases(),
                                child: const Text('Thử lại'),
                              ),
                            ],
                          ),
                        ),
                      )
                    : visible.isEmpty
                        ? Center(
                            child: Padding(
                              padding: const EdgeInsets.all(24),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const Icon(Icons.search_off_rounded,
                                      size: 46, color: _muted),
                                  const SizedBox(height: 8),
                                  const Text(
                                    'Không tìm thấy bệnh lý phù hợp.',
                                    style: TextStyle(
                                        fontWeight: FontWeight.w700,
                                        color: _ink),
                                  ),
                                  const SizedBox(height: 10),
                                  FilledButton.icon(
                                    onPressed: () => Navigator.push(
                                      context,
                                      MaterialPageRoute(
                                          builder: (_) => const AiTuVanView()),
                                    ),
                                    icon: const Icon(Icons.auto_awesome_rounded,
                                        size: 17),
                                    label: const Text('Hỏi Trợ lý AI ngay'),
                                  ),
                                ],
                              ),
                            ),
                          )
                        : RefreshIndicator(
                            onRefresh: () => _loadDiseases(),
                            child: ListView.builder(
                              keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                              padding:
                                  const EdgeInsets.fromLTRB(16, 10, 16, 20),
                              itemCount: visible.length,
                              itemBuilder: (_, i) {
                                final b = visible[i];
                                final ma = (b['mabenhly']?.toString().isNotEmpty == true)
                                    ? b['mabenhly'].toString()
                                    : (b['MaBenh']?.toString() ?? '');
                                final ten =
                                    b['TenBenh']?.toString() ?? 'Bệnh lý';
                                final moTa = (b['TrieuChung'] ?? b['MoTa'] ?? '')
                                    .toString();
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  elevation: 0,
                                  color: Colors.white,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(14),
                                    side: const BorderSide(
                                        color: Color(0xFFE2E8F0)),
                                  ),
                                  child: InkWell(
                                    borderRadius: BorderRadius.circular(14),
                                    onTap: () => _openDetail(b),
                                    child: Padding(
                                      padding: const EdgeInsets.all(14),
                                      child: Row(
                                        children: [
                                          Container(
                                            padding: const EdgeInsets.symmetric(
                                                horizontal: 9, vertical: 6),
                                            decoration: BoxDecoration(
                                              color: const Color(0xFFE0F2FE),
                                              borderRadius:
                                                  BorderRadius.circular(9),
                                            ),
                                            child: Text(
                                              ma,
                                              style: const TextStyle(
                                                fontSize: 12,
                                                fontWeight: FontWeight.w800,
                                                color: _brandBlue,
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 12),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment:
                                                  CrossAxisAlignment.start,
                                              children: [
                                                Text(
                                                  ten,
                                                  style: const TextStyle(
                                                    fontSize: 14,
                                                    fontWeight: FontWeight.w800,
                                                    color: _ink,
                                                  ),
                                                ),
                                                if (moTa.isNotEmpty) ...[
                                                  const SizedBox(height: 3),
                                                  Text(
                                                    moTa,
                                                    maxLines: 2,
                                                    overflow:
                                                        TextOverflow.ellipsis,
                                                    style: const TextStyle(
                                                      fontSize: 12,
                                                      color: _muted,
                                                    ),
                                                  ),
                                                ],
                                              ],
                                            ),
                                          ),
                                          const Icon(
                                            Icons.chevron_right_rounded,
                                            color: _muted,
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
          ),
        ],
      ),
    );
  }
}
