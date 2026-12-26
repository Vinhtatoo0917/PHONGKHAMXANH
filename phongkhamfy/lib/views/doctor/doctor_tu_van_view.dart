import 'package:flutter/material.dart';
import '../../services/app_notification_service.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/medicore_ui.dart';

class DoctorTuVanView extends StatefulWidget {
  const DoctorTuVanView({super.key});

  @override
  State<DoctorTuVanView> createState() => _DoctorTuVanViewState();
}

class _DoctorTuVanViewState extends State<DoctorTuVanView> {
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  bool _loading = true;
  String _filter = 'cho_tra_loi';
  final _searchCtrl = TextEditingController();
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

  Future<void> _loadData() async {
    if (mounted) setState(() => _loading = true);
    try {
      final res = await HospitalApiService.get('/bacsi/tu-van');
      if (!mounted) return;
      setState(() {
        _items = res['success'] == true && res['data'] is List
            ? List<Map<String, dynamic>>.from(
                (res['data'] as List).map((e) => Map<String, dynamic>.from(e as Map)),
              )
            : [];
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openReplySheet(Map<String, dynamic> item) async {
    final replyCtrl = TextEditingController(text: item['tra_loi']?.toString() ?? '');
    bool submitting = false;

    final res = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => SafeArea(
          top: false,
          child: Align(
            alignment: Alignment.bottomCenter,
            heightFactor: 1.0,
            child: ConstrainedBox(
              constraints: BoxConstraints(
                maxWidth: 480,
                maxHeight: MediaQuery.of(ctx).size.height * 0.88,
              ),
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
                        'Phản hồi tư vấn bệnh nhân',
                        style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _ink),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'BN: ${item['TenBenhNhan'] ?? 'Bệnh nhân'}',
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: _brandTeal),
                      ),
                      const SizedBox(height: 10),
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: const Color(0xFFF6F8FB),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: const Color(0xFFE2E8F0)),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              item['tieu_de']?.toString() ?? 'Câu hỏi tư vấn',
                              style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: _ink),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              item['cau_hoi']?.toString() ?? '',
                              style: const TextStyle(fontSize: 12.5, color: _muted),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 12),
                      TextField(
                        controller: replyCtrl,
                        maxLines: 5,
                        decoration: InputDecoration(
                          labelText: 'Nội dung tư vấn của bác sĩ',
                          hintText: 'Nhập hướng dẫn chuyên môn cho bệnh nhân...',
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
                      ),
                      const SizedBox(height: 16),
                      Row(
                        children: [
                          Expanded(
                            child: OutlinedButton(
                              onPressed: submitting ? null : () => Navigator.pop(ctx),
                              style: OutlinedButton.styleFrom(
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                              child: const Text('Đóng'),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            flex: 2,
                            child: FilledButton.icon(
                              style: FilledButton.styleFrom(
                                backgroundColor: _brandTeal,
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                              onPressed: submitting
                                  ? null
                                  : () async {
                                      final txt = replyCtrl.text.trim();
                                      if (txt.isEmpty) {
                                        AppNotificationService.showTopToast(
                                          context,
                                          title: 'Chưa nhập phản hồi',
                                          message: 'Vui lòng nhập nội dung tư vấn trước khi gửi.',
                                          type: TopToastType.warning,
                                        );
                                        return;
                                      }
                                      setS(() => submitting = true);
                                      try {
                                        final apiRes = await HospitalApiService.post(
                                          '/bacsi/tu-van/${item['id']}/tra-loi',
                                          {'tra_loi': txt},
                                        );
                                        if (!ctx.mounted) return;
                                        Navigator.pop(ctx, apiRes);
                                      } catch (e) {
                                        if (!ctx.mounted) return;
                                        setS(() => submitting = false);
                                        AppNotificationService.showTopToast(
                                          ctx,
                                          title: 'Lỗi gửi phản hồi',
                                          message: '$e',
                                          type: TopToastType.urgent,
                                        );
                                      }
                                    },
                              icon: const Icon(Icons.send_rounded, size: 18),
                              label: Text(submitting ? 'Đang gửi...' : 'Gửi phản hồi'),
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

    Future<void>.delayed(const Duration(milliseconds: 500), replyCtrl.dispose);

    if (!mounted || res == null) return;
    final ok = res['success'] == true;
    AppNotificationService.showTopToast(
      context,
      title: ok ? 'Đã gửi phản hồi tư vấn' : 'Không thể gửi phản hồi',
      message: res['message']?.toString() ?? '',
      type: ok ? TopToastType.success : TopToastType.urgent,
    );
    if (ok) _loadData();
  }

  Widget _chip(String label, String key) {
    final selected = _filter == key;
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: selected ? Colors.white : _ink,
        ),
      ),
      selected: selected,
      showCheckmark: false,
      selectedColor: _brandDark,
      backgroundColor: Colors.white,
      side: BorderSide(color: selected ? Colors.transparent : const Color(0xFFDCE4EE)),
      onSelected: (_) => setState(() => _filter = key),
    );
  }

  @override
  Widget build(BuildContext context) {
    final pendingCount = _items.where((e) => e['trang_thai']?.toString() == 'cho_tra_loi').length;
    final q = _searchCtrl.text.trim().toLowerCase();
    final filtered = _items.where((e) {
      if (_filter != 'all' && e['trang_thai']?.toString() != _filter) return false;
      if (q.isEmpty) return true;
      return '${e['TenBenhNhan'] ?? ''} ${e['tieu_de'] ?? ''} ${e['cau_hoi'] ?? ''}'
          .toLowerCase()
          .contains(q);
    }).toList();

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 10),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              TextField(
                controller: _searchCtrl,
                onChanged: (_) => setState(() {}),
                decoration: InputDecoration(
                  hintText: 'Tìm câu hỏi tư vấn, tên bệnh nhân...',
                  prefixIcon: const Icon(Icons.search_rounded, size: 20),
                  suffixIcon: _searchCtrl.text.isNotEmpty
                      ? IconButton(
                          icon: const Icon(Icons.clear_rounded, size: 18),
                          onPressed: () {
                            _searchCtrl.clear();
                            setState(() {});
                          },
                        )
                      : null,
                  filled: true,
                  fillColor: Colors.white,
                  isDense: true,
                  contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(14),
                    borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
                  ),
                  enabledBorder: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(14),
                    borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
                  ),
                ),
              ),
              const SizedBox(height: 10),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: [
                  _chip('Chờ trả lời ($pendingCount)', 'cho_tra_loi'),
                  _chip('Đã trả lời', 'da_tra_loi'),
                  _chip('Tất cả (${_items.length})', 'all'),
                ],
              ),
            ],
          ),
        ),
        Expanded(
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
                              message: 'Không có câu hỏi tư vấn nào phù hợp.',
                            ),
                          ],
                        )
                      : ListView.separated(
                          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                          itemCount: filtered.length,
                          separatorBuilder: (ctx, idx) => const SizedBox(height: 10),
                          itemBuilder: (_, idx) {
                            final item = filtered[idx];
                            final answered = item['trang_thai'] == 'da_tra_loi';
                            final badgeColor = answered ? const Color(0xFF0F766E) : const Color(0xFFD97706);

                            return Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(18),
                                border: Border.all(color: const Color(0xFFE2E8F0)),
                                boxShadow: const [
                                  BoxShadow(color: Color(0x0A0F172A), blurRadius: 10, offset: Offset(0, 4)),
                                ],
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Wrap(
                                    spacing: 8,
                                    runSpacing: 6,
                                    crossAxisAlignment: WrapCrossAlignment.center,
                                    children: [
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                                        decoration: BoxDecoration(
                                          color: badgeColor.withValues(alpha: 0.12),
                                          borderRadius: BorderRadius.circular(999),
                                        ),
                                        child: Text(
                                          answered ? 'Đã trả lời' : 'Chờ trả lời',
                                          style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: badgeColor),
                                        ),
                                      ),
                                      Text(
                                        'BN: ${item['TenBenhNhan'] ?? 'Bệnh nhân'}',
                                        style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _muted),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 8),
                                  Text(
                                    item['tieu_de']?.toString() ?? 'Tư vấn sức khỏe',
                                    style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _ink),
                                  ),
                                  const SizedBox(height: 4),
                                  Text(
                                    item['cau_hoi']?.toString() ?? '',
                                    style: const TextStyle(fontSize: 13, color: _ink),
                                  ),
                                  if (answered && (item['tra_loi']?.toString().isNotEmpty ?? false)) ...[
                                    const SizedBox(height: 10),
                                    Container(
                                      width: double.infinity,
                                      padding: const EdgeInsets.all(10),
                                      decoration: BoxDecoration(
                                        color: const Color(0xFFF0FDFA),
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                      child: Text(
                                        'Phản hồi của bạn: ${item['tra_loi']}',
                                        style: const TextStyle(
                                          fontSize: 12.5,
                                          fontWeight: FontWeight.w600,
                                          color: Color(0xFF0F766E),
                                        ),
                                      ),
                                    ),
                                  ],
                                  const SizedBox(height: 12),
                                  SizedBox(
                                    width: double.infinity,
                                    child: FilledButton.icon(
                                      onPressed: () => _openReplySheet(item),
                                      style: FilledButton.styleFrom(
                                        backgroundColor: answered ? _brandDark : _brandTeal,
                                        padding: const EdgeInsets.symmetric(vertical: 11),
                                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                      ),
                                      icon: Icon(
                                        answered ? Icons.edit_rounded : Icons.reply_rounded,
                                        size: 18,
                                      ),
                                      label: Text(
                                        answered ? 'Chỉnh sửa phản hồi' : 'Trả lời bệnh nhân',
                                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            );
                          },
                        ),
                ),
        ),
      ],
    );
  }
}
