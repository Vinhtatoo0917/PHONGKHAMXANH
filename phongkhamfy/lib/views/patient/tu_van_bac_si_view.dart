import 'dart:async';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';

class TuVanBacSiView extends StatefulWidget {
  const TuVanBacSiView({super.key});

  @override
  State<TuVanBacSiView> createState() => _TuVanBacSiViewState();
}

class _TuVanBacSiViewState extends State<TuVanBacSiView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  static const List<String> _quickTopics = [
    'Tư vấn kết quả xét nghiệm',
    'Hỏi về liều dùng & tác dụng phụ thuốc',
    'Triệu chứng sau khám cần theo dõi',
    'Tư vấn lịch tái khám',
  ];

  static const List<String> _quickReplies = [
    'Cảm ơn bác sĩ đã tư vấn!',
    'Tôi đã uống thuốc đúng theo đơn.',
    'Bác sĩ cho tôi hỏi thêm về liều dùng ạ.',
  ];

  final DateFormat _timeFmt = DateFormat('HH:mm dd/MM');
  final TextEditingController _searchCtrl = TextEditingController();

  bool _loading = true;
  String? _error;
  String _filter = 'all'; // all | waiting | answered
  String _query = '';
  List<Map<String, dynamic>> _items = [];
  List<Map<String, dynamic>> _doctors = [];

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

  String _formatTime(dynamic raw) {
    final dt = DateTime.tryParse(raw?.toString() ?? '');
    if (dt == null) return '';
    return _timeFmt.format(dt.toLocal());
  }

  bool _isAnswered(Map<String, dynamic> item) {
    final st = (item['trang_thai']?.toString() ?? '').toLowerCase();
    final reply = (item['tra_loi']?.toString() ?? '').trim();
    return st == 'da_tra_loi' || reply.isNotEmpty;
  }

  Future<void> _loadData() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        HospitalApiService.get('/benhnhan/tu-van'),
        HospitalApiService.get('/danh-muc/bac-si'),
      ]);
      if (!mounted) return;
      final tvRes = results[0];
      final docRes = results[1];

      final doctorMap = <int, Map<String, dynamic>>{};
      if (docRes['success'] == true && docRes['data'] is List) {
        for (final row in (docRes['data'] as List)) {
          if (row is! Map) continue;
          final m = Map<String, dynamic>.from(row);
          final id = int.tryParse(m['MaBacSi']?.toString() ?? '');
          if (id != null && !doctorMap.containsKey(id)) {
            final fullName = m['TenBacSi']?.toString().trim().isNotEmpty == true
                ? m['TenBacSi'].toString().trim()
                : '${m['ho'] ?? ''} ${m['ten'] ?? ''}'.trim();
            doctorMap[id] = {
              'MaBacSi': id,
              'TenBacSi': fullName.isNotEmpty ? fullName : 'Bác sĩ #$id',
              'ChuyenKhoa': (m['ChuyenKhoa']?.toString() ?? '').trim(),
            };
          }
        }
      }

      if (tvRes['success'] == true && tvRes['data'] is List) {
        setState(() {
          _items = (tvRes['data'] as List)
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _doctors = doctorMap.values.toList();
          _loading = false;
        });
      } else {
        setState(() {
          _doctors = doctorMap.values.toList();
          _error = tvRes['message']?.toString() ??
              'Không tải được danh sách tư vấn.';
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

  InputDecoration _fieldDecor(String label, {String? hint}) {
    return InputDecoration(
      labelText: label,
      hintText: hint,
      labelStyle: const TextStyle(fontSize: 13, color: _muted),
      hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
      filled: true,
      fillColor: _bg,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Color(0xFFD9E2EC)),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: Color(0xFFD9E2EC)),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: _brandBlue, width: 1.5),
      ),
    );
  }

  Future<void> _openCreateSheet() async {
    int? selectedDoctorId; // null = tự động phân bổ bác sĩ ít tải nhất
    final tieuDeCtrl = TextEditingController();
    final cauHoiCtrl = TextEditingController();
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
                        const Text(
                          'Đặt câu hỏi cho Bác sĩ',
                          style: TextStyle(
                            fontSize: 17.5,
                            fontWeight: FontWeight.w800,
                            color: _ink,
                          ),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Bác sĩ trực sẽ tiếp nhận và phản hồi trực tiếp trong phòng chat.',
                          style: TextStyle(fontSize: 12.5, color: _muted),
                        ),
                        const SizedBox(height: 14),
                        DropdownButtonFormField<int?>(
                          initialValue: selectedDoctorId,
                          isExpanded: true,
                          decoration: _fieldDecor('Chọn bác sĩ tư vấn'),
                          items: [
                            const DropdownMenuItem<int?>(
                              value: null,
                              child: Text(
                                'Tự động phân bổ bác sĩ trực (nhanh nhất)',
                                style: TextStyle(
                                  fontWeight: FontWeight.w700,
                                  color: _brandBlue,
                                ),
                              ),
                            ),
                            ..._doctors.map(
                              (d) => DropdownMenuItem<int?>(
                                value: d['MaBacSi'] as int,
                                child: Text(
                                  'BS. ${d['TenBacSi']}${(d['ChuyenKhoa']?.toString() ?? '').isNotEmpty ? ' • ${d['ChuyenKhoa']}' : ''}',
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                            ),
                          ],
                          onChanged: (v) =>
                              setModalState(() => selectedDoctorId = v),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          'Gợi ý chủ đề nhanh',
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
                          children: _quickTopics.map((topic) {
                            final sel = tieuDeCtrl.text.trim() == topic;
                            return GestureDetector(
                              onTap: () => setModalState(() {
                                tieuDeCtrl.text = topic;
                                formError = null;
                              }),
                              child: Container(
                                padding: const EdgeInsets.symmetric(
                                    horizontal: 10, vertical: 6),
                                decoration: BoxDecoration(
                                  color: sel ? _brandBlue : _bg,
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(
                                    color: sel
                                        ? _brandBlue
                                        : const Color(0xFFD9E2EC),
                                  ),
                                ),
                                child: Text(
                                  topic,
                                  style: TextStyle(
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w700,
                                    color: sel ? Colors.white : _ink,
                                  ),
                                ),
                              ),
                            );
                          }).toList(),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: tieuDeCtrl,
                          onChanged: (_) =>
                              setModalState(() => formError = null),
                          decoration: _fieldDecor(
                            'Tiêu đề câu hỏi *',
                            hint: 'VD: Tư vấn kết quả xét nghiệm máu',
                          ),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: cauHoiCtrl,
                          maxLines: 4,
                          onChanged: (_) =>
                              setModalState(() => formError = null),
                          decoration: _fieldDecor(
                            'Mô tả triệu chứng / câu hỏi chi tiết *',
                            hint:
                                'Nêu rõ triệu chứng, thời gian khởi phát, thuốc đang dùng...',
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
                                child: const Text('Hủy'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              flex: 2,
                              child: FilledButton.icon(
                                onPressed: submitting
                                    ? null
                                    : () async {
                                        final td = tieuDeCtrl.text.trim();
                                        final ch = cauHoiCtrl.text.trim();
                                        if (td.isEmpty || ch.isEmpty) {
                                          setModalState(() => formError =
                                              'Vui lòng nhập đầy đủ tiêu đề và nội dung câu hỏi.');
                                          return;
                                        }
                                        setModalState(() => submitting = true);
                                        try {
                                          final res =
                                              await HospitalApiService.post(
                                            '/benhnhan/tu-van',
                                            {
                                              if (selectedDoctorId != null)
                                                'MaBacSi': selectedDoctorId,
                                              'tieu_de': td,
                                              'cau_hoi': ch,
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
                                                    'Đã gửi câu hỏi tư vấn.',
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
                                    : const Icon(Icons.send_rounded, size: 17),
                                label: Text(
                                  submitting ? 'Đang gửi...' : 'Gửi câu hỏi',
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
      tieuDeCtrl.dispose();
      cauHoiCtrl.dispose();
    });
  }

  Future<void> _openChatSheet(Map<String, dynamic> item) async {
    final id = int.tryParse(item['id']?.toString() ?? '');
    if (id == null) return;

    final msgCtrl = TextEditingController();
    final scrollCtrl = ScrollController();
    List<Map<String, dynamic>> messages = [];
    bool loading = true;
    bool sending = false;
    bool initialized = false;
    Timer? pollTimer;

    void scrollToBottom() {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (scrollCtrl.hasClients) {
          scrollCtrl.animateTo(
            scrollCtrl.position.maxScrollExtent,
            duration: const Duration(milliseconds: 220),
            curve: Curves.easeOut,
          );
        }
      });
    }

    Future<void> fetchMessages(
      BuildContext sheetCtx,
      StateSetter setSheetState, {
      bool incremental = false,
    }) async {
      try {
        final lastId = incremental && messages.isNotEmpty
            ? (int.tryParse(messages.last['id']?.toString() ?? '0') ?? 0)
            : 0;
        final path = lastId > 0
            ? '/tu-van/$id/tin-nhan?after_id=$lastId'
            : '/tu-van/$id/tin-nhan';
        final res = await HospitalApiService.get(path);
        if (!sheetCtx.mounted) return;
        final data = res['data'];
        final rawList = data is Map
            ? (data['messages'] as List? ?? [])
            : (data is List ? data : []);
        final fetched = rawList
            .whereType<Map>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();

        setSheetState(() {
          if (incremental && lastId > 0) {
            if (fetched.isNotEmpty) {
              messages = [...messages, ...fetched];
              scrollToBottom();
            }
          } else {
            messages = fetched;
            loading = false;
            scrollToBottom();
          }
        });
      } catch (_) {
        if (sheetCtx.mounted && !incremental) {
          setSheetState(() => loading = false);
        }
      }
    }

    final doctorName = (item['TenBacSi']?.toString() ?? '').trim();
    final dept = (item['ChuyenKhoa']?.toString() ?? '').trim();

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          if (!initialized) {
            initialized = true;
            fetchMessages(ctx, setSheetState);
            pollTimer = Timer.periodic(const Duration(seconds: 5), (_) {
              if (ctx.mounted) {
                fetchMessages(ctx, setSheetState, incremental: true);
              }
            });
          }

          Future<void> sendText(String raw) async {
            final text = raw.trim();
            if (text.isEmpty || sending) return;
            setSheetState(() => sending = true);
            try {
              final res = await HospitalApiService.post(
                '/tu-van/$id/tin-nhan',
                {'noi_dung': text},
              );
              if (res['success'] == true) {
                msgCtrl.clear();
                if (ctx.mounted) {
                  await fetchMessages(ctx, setSheetState, incremental: true);
                }
              } else if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(
                    content: Text(res['message']?.toString() ??
                        'Không gửi được tin nhắn'),
                  ),
                );
              }
            } catch (e) {
              if (mounted) {
                ScaffoldMessenger.of(context).showSnackBar(
                  SnackBar(content: Text('Lỗi gửi tin nhắn: $e')),
                );
              }
            } finally {
              if (ctx.mounted) setSheetState(() => sending = false);
            }
          }

          return Padding(
            padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
            child: Align(
              alignment: Alignment.bottomCenter,
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 440),
                child: Container(
                  height: MediaQuery.of(ctx).size.height * 0.82,
                  decoration: const BoxDecoration(
                    color: _bg,
                    borderRadius:
                        BorderRadius.vertical(top: Radius.circular(24)),
                  ),
                  child: Column(
                    children: [
                      // Chat header
                      Container(
                        padding: const EdgeInsets.fromLTRB(16, 12, 8, 14),
                        decoration: const BoxDecoration(
                          gradient: LinearGradient(
                            colors: [_brandDark, _brandBlue, _brandTeal],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                          borderRadius:
                              BorderRadius.vertical(top: Radius.circular(24)),
                        ),
                        child: Column(
                          children: [
                            Container(
                              width: 40,
                              height: 4,
                              decoration: BoxDecoration(
                                color: Colors.white.withValues(alpha: 0.35),
                                borderRadius: BorderRadius.circular(4),
                              ),
                            ),
                            const SizedBox(height: 10),
                            Row(
                              children: [
                                CircleAvatar(
                                  radius: 20,
                                  backgroundColor:
                                      Colors.white.withValues(alpha: 0.18),
                                  child: const Icon(
                                    Icons.medical_services_rounded,
                                    color: Colors.white,
                                    size: 20,
                                  ),
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        doctorName.isNotEmpty
                                            ? 'BS. $doctorName'
                                            : 'Bác sĩ trực tư vấn',
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 15,
                                          fontWeight: FontWeight.w800,
                                        ),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                      Text(
                                        '${item['tieu_de'] ?? 'Tư vấn'}${dept.isNotEmpty ? ' • $dept' : ''}',
                                        style: const TextStyle(
                                          color: Colors.white70,
                                          fontSize: 11.5,
                                        ),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ],
                                  ),
                                ),
                                IconButton(
                                  onPressed: () =>
                                      fetchMessages(ctx, setSheetState),
                                  icon: const Icon(Icons.refresh_rounded,
                                      color: Colors.white, size: 20),
                                ),
                                IconButton(
                                  onPressed: () => Navigator.pop(ctx),
                                  icon: const Icon(Icons.close_rounded,
                                      color: Colors.white, size: 22),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                      // Message list
                      Expanded(
                        child: loading
                            ? const Center(
                                child: CircularProgressIndicator(
                                    color: _brandBlue),
                              )
                            : messages.isEmpty
                                ? const Center(
                                    child: Text(
                                      'Chưa có tin nhắn trao đổi nào.',
                                      style: TextStyle(
                                          fontSize: 13, color: _muted),
                                    ),
                                  )
                                : ListView.builder(
                                    controller: scrollCtrl,
                                    keyboardDismissBehavior:
                                        ScrollViewKeyboardDismissBehavior.onDrag,
                                    padding: const EdgeInsets.fromLTRB(
                                        14, 14, 14, 10),
                                    itemCount: messages.length,
                                    itemBuilder: (_, i) {
                                      final m = messages[i];
                                      final isMe =
                                          m['nguoi_gui_loai'] == 'benh_nhan' ||
                                              m['nguoi_gui'] == 'benhnhan';
                                      final ts = _formatTime(m['created_at']);
                                      final read = m['da_doc'] == 1 ||
                                          m['da_doc'] == true;
                                      return Align(
                                        alignment: isMe
                                            ? Alignment.centerRight
                                            : Alignment.centerLeft,
                                        child: Container(
                                          margin:
                                              const EdgeInsets.only(bottom: 10),
                                          padding: const EdgeInsets.symmetric(
                                              horizontal: 13, vertical: 10),
                                          constraints: const BoxConstraints(
                                              maxWidth: 300),
                                          decoration: BoxDecoration(
                                            color: isMe
                                                ? _brandBlue
                                                : Colors.white,
                                            borderRadius: BorderRadius.only(
                                              topLeft:
                                                  const Radius.circular(16),
                                              topRight:
                                                  const Radius.circular(16),
                                              bottomLeft: Radius.circular(
                                                  isMe ? 16 : 4),
                                              bottomRight: Radius.circular(
                                                  isMe ? 4 : 16),
                                            ),
                                            border: isMe
                                                ? null
                                                : Border.all(
                                                    color:
                                                        const Color(0xFFD9E2EC),
                                                  ),
                                          ),
                                          child: Column(
                                            crossAxisAlignment:
                                                CrossAxisAlignment.start,
                                            children: [
                                              if (!isMe) ...[
                                                const Text(
                                                  'Bác sĩ tư vấn',
                                                  style: TextStyle(
                                                    fontSize: 11,
                                                    fontWeight: FontWeight.w800,
                                                    color: _brandTeal,
                                                  ),
                                                ),
                                                const SizedBox(height: 3),
                                              ],
                                              Text(
                                                m['noi_dung']?.toString() ?? '',
                                                style: TextStyle(
                                                  color: isMe
                                                      ? Colors.white
                                                      : _ink,
                                                  fontSize: 13.5,
                                                  height: 1.4,
                                                ),
                                              ),
                                              const SizedBox(height: 4),
                                              Row(
                                                mainAxisSize: MainAxisSize.min,
                                                children: [
                                                  Text(
                                                    ts,
                                                    style: TextStyle(
                                                      fontSize: 10.5,
                                                      color: isMe
                                                          ? Colors.white70
                                                          : _muted,
                                                    ),
                                                  ),
                                                  if (isMe && read) ...[
                                                    const SizedBox(width: 4),
                                                    const Icon(
                                                      Icons.done_all_rounded,
                                                      size: 13,
                                                      color: Colors.white70,
                                                    ),
                                                  ],
                                                ],
                                              ),
                                            ],
                                          ),
                                        ),
                                      );
                                    },
                                  ),
                      ),
                      // Quick replies
                      Container(
                        color: Colors.white,
                        padding: const EdgeInsets.fromLTRB(12, 8, 12, 4),
                        child: SingleChildScrollView(
                          scrollDirection: Axis.horizontal,
                          child: Row(
                            children: _quickReplies.map((q) {
                              return Padding(
                                padding: const EdgeInsets.only(right: 6),
                                child: ActionChip(
                                  label: Text(
                                    q,
                                    style: const TextStyle(
                                        fontSize: 11.5, color: _brandBlue),
                                  ),
                                  backgroundColor: const Color(0xFFEFF6FF),
                                  side: const BorderSide(
                                      color: Color(0xFFBFDBFE)),
                                  padding: EdgeInsets.zero,
                                  onPressed: () => sendText(q),
                                ),
                              );
                            }).toList(),
                          ),
                        ),
                      ),
                      // Input bar
                      Container(
                        color: Colors.white,
                        padding: const EdgeInsets.fromLTRB(12, 6, 12, 14),
                        child: SafeArea(
                          top: false,
                          child: Row(
                            children: [
                              Expanded(
                                child: TextField(
                                  controller: msgCtrl,
                                  minLines: 1,
                                  maxLines: 3,
                                  textInputAction: TextInputAction.send,
                                  onSubmitted: sendText,
                                  style: const TextStyle(
                                      fontSize: 13.5, color: _ink),
                                  decoration: InputDecoration(
                                    hintText: 'Nhập tin nhắn cho bác sĩ...',
                                    hintStyle: const TextStyle(
                                        fontSize: 13, color: _muted),
                                    filled: true,
                                    fillColor: _bg,
                                    isDense: true,
                                    contentPadding: const EdgeInsets.symmetric(
                                        horizontal: 14, vertical: 10),
                                    border: OutlineInputBorder(
                                      borderRadius: BorderRadius.circular(20),
                                      borderSide: BorderSide.none,
                                    ),
                                  ),
                                ),
                              ),
                              const SizedBox(width: 8),
                              CircleAvatar(
                                backgroundColor: _brandBlue,
                                child: IconButton(
                                  onPressed: sending
                                      ? null
                                      : () => sendText(msgCtrl.text),
                                  icon: sending
                                      ? const SizedBox(
                                          width: 16,
                                          height: 16,
                                          child: CircularProgressIndicator(
                                            strokeWidth: 2,
                                            color: Colors.white,
                                          ),
                                        )
                                      : const Icon(Icons.send_rounded,
                                          color: Colors.white, size: 18),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          );
        },
      ),
    );

    pollTimer?.cancel();
    Future<void>.delayed(const Duration(milliseconds: 500), () {
      msgCtrl.dispose();
      scrollCtrl.dispose();
    });
    // Tải lại danh sách để cập nhật badge chưa đọc và tin nhắn cuối
    if (mounted) _loadData();
  }

  List<Map<String, dynamic>> get _filteredItems {
    final q = _query.trim().toLowerCase();
    return _items.where((item) {
      final answered = _isAnswered(item);
      if (_filter == 'answered' && !answered) return false;
      if (_filter == 'waiting' && answered) return false;
      if (q.isEmpty) return true;

      final title = (item['tieu_de']?.toString() ?? '').toLowerCase();
      final body = (item['cau_hoi']?.toString() ?? '').toLowerCase();
      final bs = (item['TenBacSi']?.toString() ?? '').toLowerCase();
      final khoa = (item['ChuyenKhoa']?.toString() ?? '').toLowerCase();
      return title.contains(q) ||
          body.contains(q) ||
          bs.contains(q) ||
          khoa.contains(q);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final answeredCount = _items.where(_isAnswered).length;
    final waitingCount = _items.length - answeredCount;
    final totalUnread = _items.fold<int>(
      0,
      (s, i) => s + (int.tryParse(i['chua_doc']?.toString() ?? '0') ?? 0),
    );
    final filtered = _filteredItems;

    return Scaffold(
      backgroundColor: _bg,
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openCreateSheet,
        backgroundColor: _brandBlue,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.add_comment_rounded, size: 20),
        label: const Text('Đặt câu hỏi',
            style: TextStyle(fontWeight: FontWeight.w800)),
      ),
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
                                    'Hỏi Bác sĩ',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  Text(
                                    'Tư vấn trực tuyến cùng đội ngũ Bác sĩ MediCore',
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
                                'Hội thoại',
                                '${_items.length}',
                                Icons.forum_outlined,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _headerStat(
                                'Đã trả lời',
                                '$answeredCount',
                                Icons.mark_chat_read_outlined,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _headerStat(
                                'Chưa đọc',
                                '$totalUnread',
                                Icons.notifications_active_outlined,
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
                              hintText: 'Tìm tiêu đề, bác sĩ, triệu chứng...',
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
                    _filterPill('Chờ trả lời ($waitingCount)', 'waiting'),
                    const SizedBox(width: 8),
                    _filterPill('Đã trả lời ($answeredCount)', 'answered'),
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
                                      Icon(Icons.forum_outlined,
                                          size: 52,
                                          color: Colors.grey.shade400),
                                      const SizedBox(height: 12),
                                      const Text(
                                        'Chưa có cuộc hội thoại tư vấn nào.',
                                        textAlign: TextAlign.center,
                                        style: TextStyle(
                                          fontSize: 14.5,
                                          fontWeight: FontWeight.w700,
                                          color: _ink,
                                        ),
                                      ),
                                      const SizedBox(height: 4),
                                      const Text(
                                        'Nhấn "Đặt câu hỏi" để được bác sĩ chuyên khoa hỗ trợ trực tuyến.',
                                        textAlign: TextAlign.center,
                                        style: TextStyle(
                                            fontSize: 12.5, color: _muted),
                                      ),
                                    ],
                                  )
                                : ListView.builder(
                                    keyboardDismissBehavior:
                                        ScrollViewKeyboardDismissBehavior.onDrag,
                                    padding: const EdgeInsets.fromLTRB(
                                        14, 4, 14, 92),
                                    itemCount: filtered.length,
                                    itemBuilder: (_, idx) =>
                                        _buildThreadCard(filtered[idx]),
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

  Widget _buildThreadCard(Map<String, dynamic> item) {
    final answered = _isAnswered(item);
    final unread = int.tryParse(item['chua_doc']?.toString() ?? '0') ?? 0;
    final msgCount = int.tryParse(item['so_tin_nhan']?.toString() ?? '0') ?? 0;
    final title = item['tieu_de']?.toString() ?? 'Tư vấn bác sĩ';
    final doctor = (item['TenBacSi']?.toString() ?? '').trim();
    final dept = (item['ChuyenKhoa']?.toString() ?? '').trim();
    final lastMsg = (item['tin_nhan_cuoi']?.toString() ??
            item['tra_loi']?.toString() ??
            item['cau_hoi']?.toString() ??
            '')
        .trim();
    final lastSender = (item['nguoi_gui_cuoi']?.toString() ?? '').toLowerCase();
    final lastTime = _formatTime(item['thoi_gian_cuoi'] ?? item['updated_at']);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: unread > 0
              ? const Color(0xFF99F6E4)
              : const Color(0xFFE2E8F0),
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.035),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: InkWell(
        onTap: () => _openChatSheet(item),
        borderRadius: BorderRadius.circular(18),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  CircleAvatar(
                    radius: 20,
                    backgroundColor: answered
                        ? const Color(0xFFCCFBF1)
                        : const Color(0xFFFEF3C7),
                    child: Icon(
                      Icons.medical_services_rounded,
                      color: answered
                          ? const Color(0xFF0F766E)
                          : const Color(0xFFB45309),
                      size: 19,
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
                                title,
                                style: const TextStyle(
                                  fontSize: 14.5,
                                  fontWeight: FontWeight.w800,
                                  color: _ink,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                            if (unread > 0) ...[
                              const SizedBox(width: 6),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                    horizontal: 7, vertical: 2),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFDC2626),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Text(
                                  '$unread mới',
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 10.5,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                              ),
                            ],
                          ],
                        ),
                        const SizedBox(height: 3),
                        Text(
                          '${doctor.isNotEmpty ? 'BS. $doctor' : 'Bác sĩ trực'}${dept.isNotEmpty ? ' • $dept' : ''}',
                          style: const TextStyle(fontSize: 12, color: _muted),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              if (lastMsg.isNotEmpty) ...[
                const SizedBox(height: 10),
                Container(
                  width: double.infinity,
                  padding:
                      const EdgeInsets.symmetric(horizontal: 11, vertical: 9),
                  decoration: BoxDecoration(
                    color: _bg,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    '${lastSender == 'bac_si' ? 'BS: ' : 'Bạn: '}$lastMsg',
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 12.5,
                      color: Color(0xFF334E68),
                      height: 1.35,
                    ),
                  ),
                ),
              ],
              const SizedBox(height: 10),
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 8, vertical: 3.5),
                    decoration: BoxDecoration(
                      color: answered
                          ? const Color(0xFFCCFBF1)
                          : const Color(0xFFFEF3C7),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Text(
                      answered ? 'Đã trả lời' : 'Chờ bác sĩ',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: answered
                            ? const Color(0xFF0F766E)
                            : const Color(0xFFB45309),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    '${msgCount > 0 ? '$msgCount tin • ' : ''}$lastTime',
                    style: const TextStyle(fontSize: 11.5, color: _muted),
                  ),
                  const Spacer(),
                  const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.forum_rounded, size: 15, color: _brandBlue),
                      SizedBox(width: 4),
                      Text(
                        'Mở chat',
                        style: TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w800,
                          color: _brandBlue,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}
