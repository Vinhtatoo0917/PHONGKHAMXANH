import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';
import 'dat_lich_kham_view.dart';

class BangGiaDichVuView extends StatefulWidget {
  const BangGiaDichVuView({super.key});

  @override
  State<BangGiaDichVuView> createState() => _BangGiaDichVuViewState();
}

class _BangGiaDichVuViewState extends State<BangGiaDichVuView> {
  static const _navyDark = Color(0xFF072E54);
  static const _navyMid = Color(0xFF0B557A);
  static const _tealBright = Color(0xFF0E7C94);
  static const _brandBlue = Color(0xFF0F4C81);
  static const _surfaceBg = Color(0xFFF3F6FA);
  static const _inkPrimary = Color(0xFF0F172A);
  static const _inkMuted = Color(0xFF64748B);
  static const _emerald = Color(0xFF059669);

  static const _loaiOptions = <Map<String, String>>[
    {'key': 'all', 'label': 'Tất cả'},
    {'key': 'kham', 'label': 'Khám bệnh'},
    {'key': 'xet_nghiem', 'label': 'Xét nghiệm'},
    {'key': 'cdha', 'label': 'CĐHA'},
    {'key': 'thu_thuat', 'label': 'Thủ thuật'},
  ];

  final _searchCtrl = TextEditingController();
  final _money = NumberFormat.currency(locale: 'vi_VN', symbol: 'đ', decimalDigits: 0);

  bool _loading = true;
  String? _error;
  String _selectedLoai = 'all';
  int? _selectedKhoaId;
  String _sortMode = 'default'; // default | price_asc | price_desc
  bool _showBhytEstimate = false;
  String _searchQuery = '';

  List<Map<String, dynamic>> _allItems = [];
  final Set<int> _selectedIds = {};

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

  Future<void> _loadData() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await HospitalApiService.get('/dich-vu/bang-gia');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is List) {
        setState(() {
          _allItems = List<Map<String, dynamic>>.from(
            (res['data'] as List).whereType<Map>().map((e) => Map<String, dynamic>.from(e)),
          );
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được bảng giá dịch vụ.';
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

  int? _toInt(dynamic v) => v is int ? v : int.tryParse('${v ?? ''}');
  double _toDouble(dynamic v) => v is num ? v.toDouble() : (double.tryParse('${v ?? 0}') ?? 0);

  String _loaiLabel(String? code) {
    switch (code) {
      case 'kham':
        return 'Khám bệnh';
      case 'xet_nghiem':
        return 'Xét nghiệm';
      case 'cdha':
        return 'CĐHA';
      case 'thu_thuat':
        return 'Thủ thuật';
      default:
        return code ?? 'Dịch vụ';
    }
  }

  Color _loaiColor(String? code) {
    switch (code) {
      case 'xet_nghiem':
        return const Color(0xFF0D9488);
      case 'cdha':
        return const Color(0xFF7C3AED);
      case 'thu_thuat':
        return const Color(0xFFEA580C);
      default:
        return _brandBlue;
    }
  }

  IconData _loaiIcon(String? code) {
    switch (code) {
      case 'xet_nghiem':
        return Icons.science_outlined;
      case 'cdha':
        return Icons.medical_information_outlined;
      case 'thu_thuat':
        return Icons.healing_outlined;
      default:
        return Icons.medical_services_outlined;
    }
  }

  List<Map<String, dynamic>> get _distinctKhoas {
    final map = <int, String>{};
    for (final item in _allItems) {
      final id = _toInt(item['MaKhoa']);
      final name = item['TenKhoa']?.toString().trim() ?? '';
      if (id != null && name.isNotEmpty && !map.containsKey(id)) {
        map[id] = name;
      }
    }
    return map.entries.map((e) => {'id': e.key, 'name': e.value}).toList();
  }

  static String _foldVi(String input) {
    var s = input.toLowerCase();
    const map = {
      'a': 'àáạảãâầấậẩẫăằắặẳẵ',
      'e': 'èéẹẻẽêềếệểễ',
      'i': 'ìíịỉĩ',
      'o': 'òóọỏõôồốộổỗơờớợởỡ',
      'u': 'ùúụủũưừứựửữ',
      'y': 'ỳýỵỷỹ',
      'd': 'đ',
    };
    map.forEach((base, chars) {
      for (var i = 0; i < chars.length; i++) {
        s = s.replaceAll(chars[i], base);
      }
    });
    return s;
  }

  List<Map<String, dynamic>> get _filteredItems {
    final q = _searchQuery.trim().toLowerCase();
    final qFold = _foldVi(q);
    final list = _allItems.where((item) {
      if (_selectedLoai != 'all' && item['loai_dich_vu']?.toString() != _selectedLoai) return false;
      if (_selectedKhoaId != null && _toInt(item['MaKhoa']) != _selectedKhoaId) return false;
      if (q.isNotEmpty) {
        final ten = (item['TenDichVu']?.toString() ?? '').toLowerCase();
        final ma = (item['madichvuyte']?.toString() ?? '').toLowerCase();
        final khoa = (item['TenKhoa']?.toString() ?? '').toLowerCase();
        final matchExact = ten.contains(q) || ma.contains(q) || khoa.contains(q);
        final matchFold = _foldVi(ten).contains(qFold) || _foldVi(khoa).contains(qFold);
        if (!matchExact && !matchFold) return false;
      }
      return true;
    }).toList();

    if (_sortMode == 'price_asc') {
      list.sort((a, b) => _toDouble(a['Gia']).compareTo(_toDouble(b['Gia'])));
    } else if (_sortMode == 'price_desc') {
      list.sort((a, b) => _toDouble(b['Gia']).compareTo(_toDouble(a['Gia'])));
    }
    return list;
  }

  List<Map<String, dynamic>> get _pickedItems =>
      _allItems.where((e) => _selectedIds.contains(_toInt(e['MaDichVu']))).toList();

  double get _pickedTotal => _pickedItems.fold(0.0, (s, e) => s + _toDouble(e['Gia']));

  double get _pickedBhytCoPay => _pickedItems.fold(0.0, (s, e) {
        final g = _toDouble(e['Gia']);
        final hasBhyt = e['duoc_bhyt_chi_tra'] == 1 || e['duoc_bhyt_chi_tra'] == true;
        return s + (hasBhyt ? g * 0.2 : g);
      });

  int _countByLoai(String key) {
    if (key == 'all') return _allItems.length;
    return _allItems.where((e) => e['loai_dich_vu']?.toString() == key).length;
  }

  void _togglePick(int id) {
    setState(() {
      if (_selectedIds.contains(id)) {
        _selectedIds.remove(id);
      } else {
        _selectedIds.add(id);
      }
    });
  }

  void _proceedToBooking(List<Map<String, dynamic>> items) {
    if (items.isEmpty) return;
    final khoaIds = items.map((e) => _toInt(e['MaKhoa'])).whereType<int>().toSet();

    if (khoaIds.length <= 1) {
      final khoaId = khoaIds.isNotEmpty ? khoaIds.first : null;
      final khoaName = items.first['TenKhoa']?.toString();
      final ids = items.map((e) => _toInt(e['MaDichVu'])).whereType<int>().toList();
      Navigator.push(
        context,
        MaterialPageRoute(
          builder: (_) => DatLichKhamView(
            initialKhoaId: khoaId,
            initialKhoaName: khoaName,
            initialServiceIds: ids,
          ),
        ),
      );
      return;
    }

    // Chống xung đột chuyên khoa: nhóm theo khoa để người dùng chọn khoa chính khi đặt lịch
    final grouped = <int, List<Map<String, dynamic>>>{};
    for (final it in items) {
      final kid = _toInt(it['MaKhoa']) ?? 0;
      grouped.putIfAbsent(kid, () => []).add(it);
    }

    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Container(
            decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
            padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)))),
                const SizedBox(height: 14),
                const Text('Chọn chuyên khoa để đặt lịch', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: _inkPrimary)),
                const SizedBox(height: 4),
                const Text(
                  'Bạn đang chọn dịch vụ thuộc nhiều chuyên khoa. Mỗi phiếu đặt lịch gắn với một chuyên khoa chính (các chỉ định CLS khác bác sĩ sẽ chỉ định bổ sung khi khám).',
                  style: TextStyle(fontSize: 12, color: _inkMuted, height: 1.4),
                ),
                const SizedBox(height: 12),
                ...grouped.entries.map((entry) {
                  final list = entry.value;
                  final khoaName = list.first['TenKhoa']?.toString() ?? 'Đa khoa';
                  final total = list.fold(0.0, (s, e) => s + _toDouble(e['Gia']));
                  return Container(
                    margin: const EdgeInsets.only(bottom: 8),
                    decoration: BoxDecoration(
                      color: _surfaceBg,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: ListTile(
                      dense: true,
                      title: Text(khoaName, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13.5)),
                      subtitle: Text('${list.length} dịch vụ • ${_money.format(total)}', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                      trailing: const Icon(Icons.arrow_forward_ios_rounded, size: 15, color: _brandBlue),
                      onTap: () {
                        Navigator.pop(ctx);
                        final ids = list.map((e) => _toInt(e['MaDichVu'])).whereType<int>().toList();
                        Navigator.push(
                          context,
                          MaterialPageRoute(
                            builder: (_) => DatLichKhamView(
                              initialKhoaId: entry.key > 0 ? entry.key : null,
                              initialKhoaName: khoaName,
                              initialServiceIds: ids,
                            ),
                          ),
                        );
                      },
                    ),
                  );
                }),
              ],
            ),
          ),
        ),
      ),
    );
  }

  void _showServiceDetailSheet(Map<String, dynamic> item) {
    final id = _toInt(item['MaDichVu']);
    final gia = _toDouble(item['Gia']);
    final loai = item['loai_dich_vu']?.toString() ?? '';
    final color = _loaiColor(loai);
    final hasBhyt = item['duoc_bhyt_chi_tra'] == 1 || item['duoc_bhyt_chi_tra'] == true;
    final donVi = item['don_vi_ket_qua']?.toString().trim() ?? '';
    final minVal = item['gia_tri_tham_chieu_min']?.toString();
    final maxVal = item['gia_tri_tham_chieu_max']?.toString();
    final hasRef = minVal != null && maxVal != null && minVal.isNotEmpty && maxVal.isNotEmpty;
    final picked = id != null && _selectedIds.contains(id);

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440, maxHeight: 650),
          child: Container(
            decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
            child: SingleChildScrollView(
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Center(child: Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4)))),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Container(
                        width: 42,
                        height: 42,
                        decoration: BoxDecoration(color: color.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(13)),
                        child: Icon(_loaiIcon(loai), color: color, size: 22),
                      ),
                      const SizedBox(width: 11),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(item['TenDichVu']?.toString() ?? 'Dịch vụ', style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: _inkPrimary)),
                            const SizedBox(height: 2),
                            Text('${_loaiLabel(loai)} • ${item['TenKhoa'] ?? 'Đa khoa'}', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  Container(
                    padding: const EdgeInsets.all(14),
                    decoration: BoxDecoration(color: _surfaceBg, borderRadius: BorderRadius.circular(15)),
                    child: Column(
                      children: [
                        _detailRow('Mã dịch vụ y tế', item['madichvuyte']?.toString() ?? 'DV-$id'),
                        _detailRow('Giá niêm yết', _money.format(gia), valueColor: _brandBlue),
                        _detailRow('Danh mục BHYT', hasBhyt ? 'Thuộc phạm vi BHYT' : 'Dịch vụ tự túc', valueColor: hasBhyt ? _emerald : _inkMuted),
                        if (hasRef) _detailRow('Ngưỡng tham chiếu', '$minVal – $maxVal${donVi.isNotEmpty ? ' $donVi' : ''}'),
                      ],
                    ),
                  ),
                  if (hasBhyt && gia > 0) ...[
                    const SizedBox(height: 12),
                    Container(
                      padding: const EdgeInsets.all(13),
                      decoration: BoxDecoration(
                        color: const Color(0xFFECFDF5),
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: const Color(0xFFA7F3D0)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Row(
                            children: [
                              Icon(Icons.verified_user_outlined, size: 16, color: _emerald),
                              SizedBox(width: 6),
                              Text('Ước tính bệnh nhân đồng chi trả (đúng tuyến)', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: Color(0xFF065F46))),
                            ],
                          ),
                          const SizedBox(height: 8),
                          Row(
                            children: [
                              Expanded(child: _bhytTierBox('Mức 80%', _money.format(gia * 0.2))),
                              const SizedBox(width: 8),
                              Expanded(child: _bhytTierBox('Mức 95%', _money.format(gia * 0.05))),
                              const SizedBox(width: 8),
                              Expanded(child: _bhytTierBox('Mức 100%', '0 đ')),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ],
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      if (id != null)
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () {
                              _togglePick(id);
                              Navigator.pop(ctx);
                            },
                            icon: Icon(picked ? Icons.remove_circle_outline : Icons.add_circle_outline, size: 17),
                            label: Text(picked ? 'Bỏ khỏi dự trù' : 'Thêm dự trù', style: const TextStyle(fontWeight: FontWeight.w700)),
                            style: OutlinedButton.styleFrom(
                              foregroundColor: _brandBlue,
                              side: const BorderSide(color: _brandBlue),
                              padding: const EdgeInsets.symmetric(vertical: 13),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                            ),
                          ),
                        ),
                      if (id != null) const SizedBox(width: 10),
                      Expanded(
                        child: FilledButton.icon(
                          onPressed: () {
                            Navigator.pop(ctx);
                            _proceedToBooking([item]);
                          },
                          icon: const Icon(Icons.calendar_month_rounded, size: 17),
                          label: const Text('Đặt lịch ngay', style: TextStyle(fontWeight: FontWeight.w800)),
                          style: FilledButton.styleFrom(
                            backgroundColor: _brandBlue,
                            padding: const EdgeInsets.symmetric(vertical: 13),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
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
    );
  }

  Widget _bhytTierBox(String tier, String amount) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 7, horizontal: 6),
      decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(10)),
      child: Column(
        children: [
          Text(tier, style: const TextStyle(fontSize: 10.5, color: _inkMuted, fontWeight: FontWeight.w600)),
          const SizedBox(height: 2),
          Text(amount, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800, color: _emerald)),
        ],
      ),
    );
  }

  void _showEstimatorSheet() {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) {
          final currentPicked = _pickedItems;
          return Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440, maxHeight: 620),
              child: Container(
                decoration: const BoxDecoration(color: Colors.white, borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
                padding: const EdgeInsets.fromLTRB(20, 14, 20, 22),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(width: 40, height: 4, decoration: BoxDecoration(color: const Color(0xFFCBD5E1), borderRadius: BorderRadius.circular(4))),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        Expanded(
                          child: Text('Danh sách dự trù (${currentPicked.length})', style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w800, color: _inkPrimary)),
                        ),
                        TextButton(
                          onPressed: () {
                            setState(() => _selectedIds.clear());
                            Navigator.pop(ctx);
                          },
                          child: const Text('Xóa hết', style: TextStyle(color: Color(0xFFDC2626), fontWeight: FontWeight.w700)),
                        ),
                      ],
                    ),
                    const Divider(height: 12),
                    Flexible(
                      child: ListView.separated(
                        shrinkWrap: true,
                        itemCount: currentPicked.length,
                        separatorBuilder: (_, _) => const Divider(height: 12),
                        itemBuilder: (_, i) {
                          final it = currentPicked[i];
                          final id = _toInt(it['MaDichVu']);
                          return Row(
                            children: [
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(it['TenDichVu']?.toString() ?? '', style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: _inkPrimary)),
                                    Text('${it['TenKhoa'] ?? 'Đa khoa'} • ${_money.format(_toDouble(it['Gia']))}', style: const TextStyle(fontSize: 12, color: _inkMuted)),
                                  ],
                                ),
                              ),
                              IconButton(
                                onPressed: () {
                                  if (id != null) {
                                    _togglePick(id);
                                    if (_selectedIds.isEmpty) {
                                      Navigator.pop(ctx);
                                    } else {
                                      setS(() {});
                                    }
                                  }
                                },
                                icon: const Icon(Icons.close_rounded, size: 18, color: Color(0xFFDC2626)),
                              ),
                            ],
                          );
                        },
                      ),
                    ),
                    const Divider(height: 18),
                    _detailRow('Tổng chi phí niêm yết', _money.format(_pickedTotal), valueColor: _brandBlue),
                    _detailRow('Ước tính sau BHYT (80%)', _money.format(_pickedBhytCoPay), valueColor: _emerald),
                    const SizedBox(height: 14),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton.icon(
                        onPressed: () {
                          Navigator.pop(ctx);
                          _proceedToBooking(currentPicked);
                        },
                        icon: const Icon(Icons.calendar_month_rounded, size: 18),
                        label: const Text('Đặt lịch với các dịch vụ này', style: TextStyle(fontWeight: FontWeight.w800)),
                        style: FilledButton.styleFrom(
                          backgroundColor: _brandBlue,
                          padding: const EdgeInsets.symmetric(vertical: 13),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _detailRow(String label, String value, {Color? valueColor}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          SizedBox(width: 135, child: Text(label, style: const TextStyle(fontSize: 12.5, color: _inkMuted))),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: valueColor ?? _inkPrimary),
            ),
          ),
        ],
      ),
    );
  }

  // ═══════════════════════════════════════════════════════════════════════════
  // BUILD
  // ═══════════════════════════════════════════════════════════════════════════
  @override
  Widget build(BuildContext context) {
    final list = _filteredItems;
    final khoas = _distinctKhoas;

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
                _buildFilterBars(khoas),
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
                                    FilledButton(onPressed: _loadData, style: FilledButton.styleFrom(backgroundColor: _brandBlue), child: const Text('Thử lại')),
                                  ],
                                ),
                              ),
                            )
                          : list.isEmpty
                              ? const Center(child: Text('Không tìm thấy dịch vụ phù hợp.', style: TextStyle(color: _inkMuted)))
                              : RefreshIndicator(
                                  color: _brandBlue,
                                  onRefresh: _loadData,
                                  child: ListView.separated(
                                    keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                                    itemCount: list.length,
                                    separatorBuilder: (_, _) => const SizedBox(height: 10),
                                    itemBuilder: (_, idx) => _buildServiceCard(list[idx]),
                                  ),
                                ),
                ),
                if (_selectedIds.isNotEmpty) _buildEstimatorBar(),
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
          padding: const EdgeInsets.fromLTRB(8, 8, 10, 16),
          child: Column(
            children: [
              Row(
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
                        const Text('Bảng giá dịch vụ', style: TextStyle(color: Colors.white, fontSize: 17.5, fontWeight: FontWeight.w800)),
                        Text(
                          _allItems.isNotEmpty ? '${_allItems.length} dịch vụ niêm yết công khai • Đồng bộ Thu ngân' : 'Niêm yết minh bạch • Hỗ trợ BHYT',
                          style: const TextStyle(color: Colors.white70, fontSize: 11.5),
                        ),
                      ],
                    ),
                  ),
                  PopupMenuButton<String>(
                    tooltip: 'Sắp xếp giá',
                    icon: const Icon(Icons.swap_vert_rounded, color: Colors.white, size: 22),
                    onSelected: (v) => setState(() => _sortMode = v),
                    itemBuilder: (_) => const [
                      PopupMenuItem(value: 'default', child: Text('Sắp xếp mặc định')),
                      PopupMenuItem(value: 'price_asc', child: Text('Giá thấp → cao')),
                      PopupMenuItem(value: 'price_desc', child: Text('Giá cao → thấp')),
                    ],
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 8),
                child: TextField(
                  controller: _searchCtrl,
                  onChanged: (v) => setState(() => _searchQuery = v),
                  style: const TextStyle(fontSize: 13, color: _inkPrimary),
                  decoration: InputDecoration(
                    hintText: 'Tìm dịch vụ, xét nghiệm, mã y tế, khoa...',
                    hintStyle: const TextStyle(fontSize: 12.5, color: _inkMuted),
                    prefixIcon: const Icon(Icons.search_rounded, size: 19, color: _inkMuted),
                    suffixIcon: _searchQuery.isNotEmpty
                        ? IconButton(
                            icon: const Icon(Icons.close_rounded, size: 18, color: _inkMuted),
                            onPressed: () {
                              _searchCtrl.clear();
                              setState(() => _searchQuery = '');
                            },
                          )
                        : null,
                    isDense: true,
                    filled: true,
                    fillColor: Colors.white,
                    contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                    border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildFilterBars(List<Map<String, dynamic>> khoas) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 6),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            height: 36,
            child: ListView(
              scrollDirection: Axis.horizontal,
              children: [
                ..._loaiOptions.map((opt) {
                  final key = opt['key']!;
                  final active = _selectedLoai == key;
                  return Padding(
                    padding: const EdgeInsets.only(right: 7),
                    child: GestureDetector(
                      onTap: () => setState(() => _selectedLoai = key),
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        alignment: Alignment.center,
                        decoration: BoxDecoration(
                          color: active ? _brandBlue : Colors.white,
                          borderRadius: BorderRadius.circular(20),
                          border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
                        ),
                        child: Text(
                          '${opt['label']} (${_countByLoai(key)})',
                          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: active ? Colors.white : _inkPrimary),
                        ),
                      ),
                    ),
                  );
                }),
              ],
            ),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              GestureDetector(
                onTap: () => setState(() => _showBhytEstimate = !_showBhytEstimate),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: _showBhytEstimate ? const Color(0xFFECFDF5) : Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: _showBhytEstimate ? _emerald : const Color(0xFFE2E8F0)),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        _showBhytEstimate ? Icons.check_circle_rounded : Icons.verified_user_outlined,
                        size: 14,
                        color: _showBhytEstimate ? _emerald : _inkMuted,
                      ),
                      const SizedBox(width: 5),
                      Text(
                        'Ước tính BHYT 80%',
                        style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: _showBhytEstimate ? _emerald : _inkMuted),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 8),
              if (khoas.isNotEmpty)
                Expanded(
                  child: SizedBox(
                    height: 30,
                    child: ListView(
                      scrollDirection: Axis.horizontal,
                      children: [
                        _khoaPill('Mọi khoa', null),
                        ...khoas.map((k) => Padding(
                              padding: const EdgeInsets.only(left: 6),
                              child: _khoaPill(k['name'] as String, k['id'] as int),
                            )),
                      ],
                    ),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _khoaPill(String label, int? khoaId) {
    final active = _selectedKhoaId == khoaId;
    return GestureDetector(
      onTap: () => setState(() => _selectedKhoaId = khoaId),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: active ? const Color(0xFFE0F2FE) : Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: active ? _brandBlue : const Color(0xFFE2E8F0)),
        ),
        child: Text(
          label,
          style: TextStyle(fontSize: 11.5, fontWeight: active ? FontWeight.w700 : FontWeight.w500, color: active ? _brandBlue : _inkMuted),
        ),
      ),
    );
  }

  Widget _buildServiceCard(Map<String, dynamic> item) {
    final id = _toInt(item['MaDichVu']);
    final ten = item['TenDichVu']?.toString() ?? 'Dịch vụ';
    final maYt = item['madichvuyte']?.toString() ?? '';
    final loai = item['loai_dich_vu']?.toString() ?? '';
    final khoa = item['TenKhoa']?.toString() ?? 'Đa khoa';
    final gia = _toDouble(item['Gia']);
    final hasBhyt = item['duoc_bhyt_chi_tra'] == 1 || item['duoc_bhyt_chi_tra'] == true;
    final color = _loaiColor(loai);
    final picked = id != null && _selectedIds.contains(id);

    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: picked ? _brandBlue : const Color(0xFFE2E8F0), width: picked ? 1.5 : 1),
        boxShadow: [BoxShadow(color: _inkPrimary.withValues(alpha: 0.035), blurRadius: 10, offset: const Offset(0, 3))],
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(18),
        onTap: () => _showServiceDetailSheet(item),
        child: Padding(
          padding: const EdgeInsets.all(13),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 40,
                height: 40,
                decoration: BoxDecoration(color: color.withValues(alpha: 0.1), borderRadius: BorderRadius.circular(12)),
                child: Icon(_loaiIcon(loai), color: color, size: 20),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(ten, style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800, color: _inkPrimary, height: 1.25)),
                    const SizedBox(height: 5),
                    Wrap(
                      spacing: 5,
                      runSpacing: 4,
                      children: [
                        _smallBadge(_loaiLabel(loai), color),
                        _smallBadge(khoa, _inkMuted),
                        if (hasBhyt) _smallBadge('BHYT', _emerald),
                        if (maYt.isNotEmpty) _smallBadge(maYt, const Color(0xFF475569)),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Column(
                crossAxisAlignment: CrossAxisAlignment.end,
                children: [
                  Text(
                    _money.format(gia),
                    style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w900, color: _brandBlue, fontFeatures: [FontFeature.tabularFigures()]),
                  ),
                  if (_showBhytEstimate && hasBhyt && gia > 0)
                    Text(
                      'BHYT: ~${_money.format(gia * 0.2)}',
                      style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _emerald),
                    ),
                  const SizedBox(height: 8),
                  if (id != null)
                    GestureDetector(
                      onTap: () => _togglePick(id),
                      child: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                        decoration: BoxDecoration(
                          color: picked ? _brandBlue : const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Icon(picked ? Icons.check_rounded : Icons.add_rounded, size: 14, color: picked ? Colors.white : _brandBlue),
                            const SizedBox(width: 3),
                            Text(
                              picked ? 'Đã chọn' : 'Dự trù',
                              style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: picked ? Colors.white : _brandBlue),
                            ),
                          ],
                        ),
                      ),
                    ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _smallBadge(String text, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
      decoration: BoxDecoration(color: color.withValues(alpha: 0.1), borderRadius: BorderRadius.circular(7)),
      child: Text(text, style: TextStyle(fontSize: 10.5, fontWeight: FontWeight.w700, color: color)),
    );
  }

  Widget _buildEstimatorBar() {
    return Container(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 18),
      decoration: BoxDecoration(
        color: Colors.white,
        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.08), blurRadius: 12, offset: const Offset(0, -3))],
      ),
      child: SafeArea(
        top: false,
        child: Row(
          children: [
            Expanded(
              child: GestureDetector(
                onTap: _showEstimatorSheet,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      children: [
                        Text('Dự trù (${_selectedIds.length} DV)', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _inkMuted)),
                        const SizedBox(width: 4),
                        const Icon(Icons.keyboard_arrow_up_rounded, size: 16, color: _brandBlue),
                      ],
                    ),
                    Text(
                      _money.format(_pickedTotal),
                      style: const TextStyle(fontSize: 16.5, fontWeight: FontWeight.w900, color: _brandBlue, fontFeatures: [FontFeature.tabularFigures()]),
                    ),
                    if (_showBhytEstimate)
                      Text(
                        'Sau BHYT 80%: ~${_money.format(_pickedBhytCoPay)}',
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _emerald),
                      ),
                  ],
                ),
              ),
            ),
            const SizedBox(width: 10),
            FilledButton.icon(
              onPressed: () => _proceedToBooking(_pickedItems),
              icon: const Icon(Icons.calendar_month_rounded, size: 17),
              label: const Text('Đặt lịch ngay', style: TextStyle(fontWeight: FontWeight.w800)),
              style: FilledButton.styleFrom(
                backgroundColor: _brandBlue,
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
