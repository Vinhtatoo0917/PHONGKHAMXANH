import 'package:flutter/material.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';

class DoctorTuVanView extends StatefulWidget {
  const DoctorTuVanView({super.key});

  @override
  State<DoctorTuVanView> createState() => _DoctorTuVanViewState();
}

class _DoctorTuVanViewState extends State<DoctorTuVanView> {
  bool _loading = true;
  String _filter = 'cho_tra_loi';
  List<Map<String, dynamic>> _items = [];

  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    setState(() => _loading = true);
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

  Future<void> _openReplyDialog(Map<String, dynamic> item) async {
    final res = await showDialog<Map<String, dynamic>>(
      context: context,
      builder: (_) => _DoctorReplyDialog(item: item),
    );
    if (!mounted || res == null) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(res['message']?.toString() ?? 'Đã gửi phản hồi')),
    );
    if (res['success'] == true) _loadData();
  }

  @override
  Widget build(BuildContext context) {
    final pendingCount =
        _items.where((e) => e['trang_thai']?.toString() == 'cho_tra_loi').length;
    final filtered = _items.where((e) {
      if (_filter == 'all') return true;
      return e['trang_thai']?.toString() == _filter;
    }).toList();

    return Material(
      type: MaterialType.transparency,
      child: Column(
        children: [
        Container(
          color: AppColors.surface,
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
          child: Row(
            children: [
              ChoiceChip(
                label: Text('Chờ trả lời ($pendingCount)'),
                selected: _filter == 'cho_tra_loi',
                onSelected: (_) => setState(() => _filter = 'cho_tra_loi'),
              ),
              const SizedBox(width: 8),
              ChoiceChip(
                label: const Text('Đã trả lời'),
                selected: _filter == 'da_tra_loi',
                onSelected: (_) => setState(() => _filter = 'da_tra_loi'),
              ),
              const SizedBox(width: 8),
              ChoiceChip(
                label: Text('Tất cả (${_items.length})'),
                selected: _filter == 'all',
                onSelected: (_) => setState(() => _filter = 'all'),
              ),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : filtered.isEmpty
                  ? const Center(
                      child: Text('Không có câu hỏi tư vấn nào.', style: AppText.caption),
                    )
                  : RefreshIndicator(
                      onRefresh: _loadData,
                      child: ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: filtered.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 12),
                        itemBuilder: (_, idx) {
                          final item = filtered[idx];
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
                                        item['tieu_de']?.toString() ?? 'Tư vấn',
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
                                  'Bệnh nhân: ${item['TenBenhNhan'] ?? ''}',
                                  style: AppText.caption,
                                ),
                                const SizedBox(height: 8),
                                Text(item['cau_hoi']?.toString() ?? '', style: AppText.subhead),
                                if (answered &&
                                    (item['tra_loi']?.toString().isNotEmpty ?? false)) ...[
                                  const Divider(height: 18),
                                  Text(
                                    'Phản hồi của bạn: ${item['tra_loi']}',
                                    style: AppText.caption.copyWith(color: AppColors.primary),
                                  ),
                                ],
                                const SizedBox(height: 10),
                                Align(
                                  alignment: Alignment.centerRight,
                                  child: FilledButton.icon(
                                    onPressed: () => _openReplyDialog(item),
                                    icon: Icon(
                                      answered ? Icons.edit_rounded : Icons.reply_rounded,
                                      size: 18,
                                    ),
                                    label: Text(answered ? 'Sửa phản hồi' : 'Trả lời bệnh nhân'),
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
      ),
    );
  }
}

class _DoctorReplyDialog extends StatefulWidget {
  final Map<String, dynamic> item;
  const _DoctorReplyDialog({required this.item});

  @override
  State<_DoctorReplyDialog> createState() => _DoctorReplyDialogState();
}

class _DoctorReplyDialogState extends State<_DoctorReplyDialog> {
  late final TextEditingController _replyCtrl;
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _replyCtrl = TextEditingController(text: widget.item['tra_loi']?.toString() ?? '');
  }

  @override
  void dispose() {
    _replyCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Phản hồi tư vấn bệnh nhân'),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('BN: ${widget.item['TenBenhNhan'] ?? 'Bệnh nhân'}', style: AppText.headline.copyWith(fontSize: 14)),
            const SizedBox(height: 6),
            Text(widget.item['tieu_de']?.toString() ?? '', style: AppText.subhead.copyWith(fontWeight: FontWeight.w700)),
            const SizedBox(height: 4),
            Text(widget.item['cau_hoi']?.toString() ?? '', style: AppText.caption),
            const SizedBox(height: 12),
            TextField(
              controller: _replyCtrl,
              maxLines: 5,
              decoration: const InputDecoration(
                labelText: 'Nội dung tư vấn của bác sĩ',
                hintText: 'Nhập hướng dẫn chuyên môn cho bệnh nhân...',
                border: OutlineInputBorder(),
              ),
            ),
          ],
        ),
      ),
      actions: [
        TextButton(onPressed: _submitting ? null : () => Navigator.pop(context), child: const Text('Đóng')),
        FilledButton(
          onPressed: _submitting
              ? null
              : () async {
                  if (_replyCtrl.text.trim().isEmpty) return;
                  setState(() => _submitting = true);
                  try {
                    final res = await HospitalApiService.post(
                      '/bacsi/tu-van/${widget.item['id']}/tra-loi',
                      {'tra_loi': _replyCtrl.text.trim()},
                    );
                    if (!context.mounted) return;
                    Navigator.pop(context, res);
                  } catch (e) {
                    if (!context.mounted) return;
                    setState(() => _submitting = false);
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(content: Text('Lỗi gửi phản hồi: $e'), backgroundColor: Colors.red),
                    );
                  }
                },
          child: Text(_submitting ? 'Đang gửi...' : 'Gửi phản hồi'),
        ),
      ],
    );
  }
}
