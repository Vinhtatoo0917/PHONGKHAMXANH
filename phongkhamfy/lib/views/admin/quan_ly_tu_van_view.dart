import 'package:flutter/material.dart';
import '../../services/app_notification_service.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/medicore_ui.dart';

class QuanLyTuVanView extends StatefulWidget {
  const QuanLyTuVanView({super.key});

  @override
  State<QuanLyTuVanView> createState() => _QuanLyTuVanViewState();
}

class _QuanLyTuVanViewState extends State<QuanLyTuVanView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  bool _loading = true;
  bool _assigning = false;
  List<Map<String, dynamic>> _items = [];
  List<Map<String, dynamic>> _doctors = [];
  String _filter = 'all';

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
      final results = await Future.wait([
        HospitalApiService.get('/admin/tu-van').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/admin/bac-si').catchError((_) => <String, dynamic>{}),
      ]);
      if (!mounted) return;
      setState(() {
        _items = _asList(results[0]['data']);
        _doctors = _asList(results[1]['data']);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _assignDoctor(Map<String, dynamic> item) async {
    if (_doctors.isEmpty) {
      AppNotificationService.showTopToast(
        context,
        title: 'Chưa có danh sách bác sĩ',
        message: 'Vui lòng tải lại dữ liệu.',
        type: TopToastType.warning,
      );
      return;
    }

    final doctorIds = _doctors
        .map((d) => int.tryParse(d['MaBacSi']?.toString() ?? ''))
        .whereType<int>()
        .toList();
    final currentId = int.tryParse(item['MaBacSi']?.toString() ?? '');
    int? selectedId = (currentId != null && doctorIds.contains(currentId))
        ? currentId
        : (doctorIds.isNotEmpty ? doctorIds.first : null);

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => SafeArea(
          top: false,
          child: Align(
            alignment: Alignment.bottomCenter,
            heightFactor: 1.0,
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 480),
              child: Container(
                width: double.infinity,
                decoration: const BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                ),
                padding: EdgeInsets.fromLTRB(
                  20,
                  14,
                  20,
                  MediaQuery.of(ctx).viewInsets.bottom + 20,
                ),
                child: SingleChildScrollView(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Center(
                        child: Container(
                          width: 40,
                          height: 4,
                          decoration: BoxDecoration(
                            color: const Color(0xFFCBD5E1),
                            borderRadius: BorderRadius.circular(2),
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),
                      const Text(
                        'Phân công bác sĩ tư vấn',
                        style: TextStyle(fontSize: 17.5, fontWeight: FontWeight.w800, color: _ink),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        (item['tieu_de'] ?? '').toString(),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 13, color: _muted),
                      ),
                      const SizedBox(height: 14),
                      DropdownButtonFormField<int>(
                        initialValue: doctorIds.contains(selectedId) ? selectedId : null,
                        isExpanded: true,
                        decoration: InputDecoration(
                          labelText: 'Chọn bác sĩ phụ trách',
                          filled: true,
                          fillColor: const Color(0xFFF6F8FB),
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(14),
                            borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
                          ),
                          enabledBorder: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(14),
                            borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
                          ),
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
                      const SizedBox(height: 18),
                      Row(
                        children: [
                          Expanded(
                            child: OutlinedButton(
                              onPressed: () => Navigator.pop(ctx),
                              style: OutlinedButton.styleFrom(
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                              child: const Text('Hủy'),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            flex: 2,
                            child: FilledButton(
                              style: FilledButton.styleFrom(
                                backgroundColor: _brandBlue,
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                              onPressed: (selectedId == null || _assigning)
                                  ? null
                                  : () async {
                                      setDlg(() => _assigning = true);
                                      try {
                                        final res = await HospitalApiService.patch(
                                          '/admin/tu-van/${item['id']}/phan-cong',
                                          {'MaBacSi': selectedId},
                                        );
                                        if (ctx.mounted) Navigator.pop(ctx);
                                        if (!mounted) return;
                                        AppNotificationService.showTopToast(
                                          context,
                                          title: res['success'] == true ? 'Đã phân công' : 'Thất bại',
                                          message: res['message']?.toString() ?? '',
                                          type: res['success'] == true
                                              ? TopToastType.success
                                              : TopToastType.urgent,
                                        );
                                        if (res['success'] == true) _loadData();
                                      } catch (e) {
                                        if (mounted) {
                                          AppNotificationService.showTopToast(
                                            context,
                                            title: 'Lỗi phân công',
                                            message: '$e',
                                            type: TopToastType.urgent,
                                          );
                                        }
                                      } finally {
                                        _assigning = false;
                                      }
                                    },
                              child: Text(_assigning ? 'Đang lưu...' : 'Phân công bác sĩ'),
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
    );
  }

  @override
  Widget build(BuildContext context) {
    final pendingCount = _items.where((e) => e['trang_thai'] != 'da_tra_loi').length;
    final filtered = _filter == 'all'
        ? _items
        : _items.where((e) {
            final ans = e['trang_thai'] == 'da_tra_loi';
            return _filter == 'answered' ? ans : !ans;
          }).toList();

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
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Giám sát tư vấn từ xa',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                          ),
                          Text(
                            '${_items.length} câu hỏi • $pendingCount chờ trả lời',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(color: Colors.white70, fontSize: 12),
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
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 640),
                child: SizedBox(
                  width: double.infinity,
                  child: Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      _chip('Tất cả (${_items.length})', 'all'),
                      _chip('Chờ trả lời ($pendingCount)', 'pending'),
                      _chip('Đã trả lời', 'answered'),
                    ],
                  ),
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
                        child: filtered.isEmpty
                            ? ListView(
                                physics: const AlwaysScrollableScrollPhysics(),
                                children: const [
                                  SizedBox(height: 60),
                                  MediCoreEmptyState(
                                    icon: Icons.support_agent_rounded,
                                    message: 'Chưa có câu hỏi tư vấn nào.',
                                  ),
                                ],
                              )
                            : ListView.separated(
                                physics: const AlwaysScrollableScrollPhysics(),
                                padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                                itemCount: filtered.length,
                                separatorBuilder: (_, _) => const SizedBox(height: 10),
                                itemBuilder: (_, idx) {
                                  final item = filtered[idx];
                                  final answered = item['trang_thai'] == 'da_tra_loi';
                                  return Container(
                                    decoration: BoxDecoration(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.circular(18),
                                      border: Border.all(color: const Color(0xFFE6ECF4)),
                                    ),
                                    padding: const EdgeInsets.all(16),
                                    child: Column(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Expanded(
                                              child: Text(
                                                item['tieu_de']?.toString() ?? '',
                                                maxLines: 2,
                                                overflow: TextOverflow.ellipsis,
                                                style: const TextStyle(
                                                  color: _ink,
                                                  fontSize: 15,
                                                  fontWeight: FontWeight.w800,
                                                ),
                                              ),
                                            ),
                                            const SizedBox(width: 8),
                                            MediCoreBadge(
                                              text: answered ? 'Đã trả lời' : 'Chờ trả lời',
                                              color: answered
                                                  ? const Color(0xFF0F766E)
                                                  : const Color(0xFFD97706),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 6),
                                        Text(
                                          'BN: ${item['TenBenhNhan'] ?? ''} • Phụ trách: ${(item['TenBacSi']?.toString().isNotEmpty ?? false) ? 'BS. ${item['TenBacSi']}' : 'Chưa gán'}',
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(color: _muted, fontSize: 12.5),
                                        ),
                                        const SizedBox(height: 8),
                                        Text(
                                          item['cau_hoi']?.toString() ?? '',
                                          maxLines: 4,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(color: Color(0xFF334E68), fontSize: 13.5, height: 1.4),
                                        ),
                                        if (!answered) ...[
                                          const SizedBox(height: 12),
                                          SizedBox(
                                            width: double.infinity,
                                            child: OutlinedButton.icon(
                                              onPressed: () => _assignDoctor(item),
                                              style: OutlinedButton.styleFrom(
                                                foregroundColor: _brandBlue,
                                                side: const BorderSide(color: Color(0xFFCBD5E1)),
                                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                              ),
                                              icon: const Icon(Icons.assignment_ind_rounded, size: 17),
                                              label: const Text(
                                                'Phân công / Chuyển bác sĩ',
                                                style: TextStyle(fontWeight: FontWeight.w700),
                                              ),
                                            ),
                                          ),
                                        ],
                                      ],
                                    ),
                                  );
                                },
                              ),
                      ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _chip(String label, String key) {
    final selected = _filter == key;
    return ChoiceChip(
      label: Text(label, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: selected ? Colors.white : _ink)),
      selected: selected,
      selectedColor: _brandBlue,
      backgroundColor: Colors.white,
      side: BorderSide(color: selected ? Colors.transparent : const Color(0xFFDCE4EE)),
      onSelected: (_) => setState(() => _filter = key),
    );
  }
}
