import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../helpers/map_helper.dart';
import '../../services/hospital_api_service.dart';
import 'dat_lich_kham_view.dart';
import 'lich_kham_cua_toi_view.dart';
import 'vnpay_payment_view.dart';

class AiTuVanView extends StatefulWidget {
  const AiTuVanView({super.key});

  @override
  State<AiTuVanView> createState() => _AiTuVanViewState();
}

class _TriageMessage {
  final bool isUser;
  final String text;
  final String? recommendedKhoa;
  final String? recommendedLoaiKham;
  final bool recommendedSuDungBhyt;
  final Map<String, dynamic>? recommendedSchedule;
  final List<Map<String, dynamic>> recommendedServices;
  final String? userPrompt;
  final bool isEmergency;
  final String? source;
  final DateTime? timestamp;

  _TriageMessage({
    required this.isUser,
    required this.text,
    this.recommendedKhoa,
    this.recommendedLoaiKham,
    this.recommendedSuDungBhyt = false,
    this.recommendedSchedule,
    this.recommendedServices = const [],
    this.userPrompt,
    this.isEmergency = false,
    this.source,
    this.timestamp,
  });
}

class _AiTuVanViewState extends State<AiTuVanView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  static const List<Map<String, String>> _symptomGroups = [
    {'label': 'Tiêu hóa', 'sample': 'đau dạ dày, ợ chua, đầy bụng'},
    {'label': 'Đầu & Thần kinh', 'sample': 'đau đầu, chóng mặt, mất ngủ'},
    {'label': 'Hô hấp & TMH', 'sample': 'ho, đau họng, nghẹt mũi'},
    {'label': 'Tim mạch', 'sample': 'hồi hộp, đánh trống ngực, huyết áp cao'},
    {'label': 'Cơ xương khớp', 'sample': 'đau lưng, mỏi khớp gối'},
    {'label': 'Da liễu', 'sample': 'ngứa da, nổi mẩn đỏ'},
    {'label': 'Nhi khoa', 'sample': 'trẻ bị sốt, ho, biếng ăn'},
    {'label': 'Mắt / Răng', 'sample': 'mờ mắt, nhức mắt hoặc đau răng'},
  ];

  static const List<String> _severities = ['Nhẹ', 'Trung bình', 'Nặng'];
  static const List<String> _durations = [
    'Mới hôm nay',
    '2–3 ngày',
    'Trên 1 tuần',
    'Kéo dài / Mạn tính',
  ];

  static const List<String> _quickPrompts = [
    'Đau dạ dày, ợ chua khám khoa nào?',
    'Đau đầu, chóng mặt nên khám gì?',
    'Trước khi xét nghiệm máu có cần nhịn ăn?',
    'Trẻ bị sốt, ho khám ở đâu?',
    'Khám sức khỏe tổng quát gồm những gì?',
  ];

  final TextEditingController _inputCtrl = TextEditingController();
  final ScrollController _scrollCtrl = ScrollController();
  final NumberFormat _moneyFormat = NumberFormat('#,###', 'vi_VN');
  final DateFormat _timeFormat = DateFormat('HH:mm dd/MM');

  bool _sending = false;
  bool _autoBooking = false;
  bool _loadingHistory = false;
  String? _sessionId;
  String _lastUserPrompt = '';

  static _TriageMessage _welcomeMessage() => _TriageMessage(
        isUser: false,
        text: 'Chào bạn! Hệ thống Tra triệu chứng MediCore sẵn sàng hỗ trợ.\n'
            'Bạn có thể nhập trực tiếp triệu chứng hoặc bấm "Phiếu triệu chứng nhanh" để được gợi ý chuyên khoa & dịch vụ khám phù hợp nhất.',
      );

  final List<_TriageMessage> _messages = [_welcomeMessage()];

  @override
  void initState() {
    super.initState();
    _loadLatestSession();
  }

  @override
  void dispose() {
    _inputCtrl.dispose();
    _scrollCtrl.dispose();
    super.dispose();
  }

  String _vnd(dynamic raw) {
    final val = raw is num
        ? raw.toDouble()
        : (double.tryParse(raw?.toString() ?? '0') ?? 0);
    return '${_moneyFormat.format(val.round())} đ';
  }

  Future<void> _loadLatestSession() async {
    setState(() => _loadingHistory = true);
    try {
      final res = await HospitalApiService.get('/benhnhan/ai-tu-van/lich-su');
      if (!mounted) return;
      final sessions = res['data'] is List
          ? (res['data'] as List)
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList()
          : <Map<String, dynamic>>[];
      if (sessions.isNotEmpty) {
        final latestId = sessions.first['session_id']?.toString();
        if (latestId != null && latestId.isNotEmpty) {
          await _loadSessionById(latestId);
          return;
        }
      }
      setState(() => _loadingHistory = false);
    } catch (_) {
      if (mounted) setState(() => _loadingHistory = false);
    }
  }

  Future<void> _loadSessionById(String sessionId) async {
    setState(() => _loadingHistory = true);
    try {
      final res =
          await HospitalApiService.get('/benhnhan/ai-tu-van/lich-su/$sessionId');
      if (!mounted) return;
      final data = res['data'];
      final rawMsgs = data is Map && data['messages'] is List
          ? (data['messages'] as List)
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList()
          : <Map<String, dynamic>>[];

      final loaded = <_TriageMessage>[_welcomeMessage()];
      for (final m in rawMsgs) {
        final rawServices = m['recommended_services'] is List
            ? (m['recommended_services'] as List)
                .whereType<Map>()
                .map((e) => Map<String, dynamic>.from(e))
                .toList()
            : <Map<String, dynamic>>[];
        loaded.add(
          _TriageMessage(
            isUser: m['role'] == 'user',
            text: m['content']?.toString() ?? '',
            recommendedKhoa: m['recommended_khoa']?.toString(),
            recommendedServices: rawServices,
            isEmergency: m['is_emergency'] == true,
            source: m['source']?.toString(),
            timestamp: DateTime.tryParse(m['created_at']?.toString() ?? ''),
          ),
        );
      }

      setState(() {
        _sessionId = sessionId;
        _messages
          ..clear()
          ..addAll(loaded);
        _loadingHistory = false;
      });
      _scrollToBottom();
    } catch (_) {
      if (mounted) setState(() => _loadingHistory = false);
    }
  }

  void _startNewSession() {
    setState(() {
      _sessionId = null;
      _messages
        ..clear()
        ..add(_welcomeMessage());
    });
  }

  Future<void> _openSymptomBuilderSheet() async {
    String selectedGroup = _symptomGroups.first['label']!;
    String selectedSeverity = 'Trung bình';
    String selectedDuration = '2–3 ngày';
    final detailCtrl = TextEditingController(
      text: _symptomGroups.first['sample']!,
    );

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) => Padding(
          padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
          child: Center(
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
                          'Phiếu triệu chứng nhanh',
                          style: TextStyle(
                            fontSize: 17.5,
                            fontWeight: FontWeight.w800,
                            color: _ink,
                          ),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Chọn nhanh vùng cơ thể, mức độ và thời gian để hệ thống gợi ý đúng chuyên khoa.',
                          style: TextStyle(fontSize: 12.5, color: _muted),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          '1. Nhóm triệu chứng / vùng cơ thể',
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
                          children: _symptomGroups.map((g) {
                            final label = g['label']!;
                            final sel = selectedGroup == label;
                            return GestureDetector(
                              onTap: () => setModalState(() {
                                selectedGroup = label;
                                detailCtrl.text = g['sample']!;
                              }),
                              child: Container(
                                padding: const EdgeInsets.symmetric(
                                    horizontal: 11, vertical: 7),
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
                                  label,
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                    color: sel ? Colors.white : _ink,
                                  ),
                                ),
                              ),
                            );
                          }).toList(),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          '2. Mức độ khó chịu',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: _muted,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: _severities.map((sev) {
                            final sel = selectedSeverity == sev;
                            return Expanded(
                              child: Padding(
                                padding: EdgeInsets.only(
                                    right: sev != _severities.last ? 8 : 0),
                                child: GestureDetector(
                                  onTap: () => setModalState(
                                      () => selectedSeverity = sev),
                                  child: Container(
                                    padding:
                                        const EdgeInsets.symmetric(vertical: 9),
                                    alignment: Alignment.center,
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
                                      sev,
                                      style: TextStyle(
                                        fontSize: 12.5,
                                        fontWeight: FontWeight.w800,
                                        color: sel ? Colors.white : _ink,
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            );
                          }).toList(),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          '3. Thời gian khởi phát',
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
                          children: _durations.map((dur) {
                            final sel = selectedDuration == dur;
                            return GestureDetector(
                              onTap: () =>
                                  setModalState(() => selectedDuration = dur),
                              child: Container(
                                padding: const EdgeInsets.symmetric(
                                    horizontal: 11, vertical: 7),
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
                                  dur,
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                    color: sel ? Colors.white : _ink,
                                  ),
                                ),
                              ),
                            );
                          }).toList(),
                        ),
                        const SizedBox(height: 14),
                        TextField(
                          controller: detailCtrl,
                          maxLines: 2,
                          decoration: InputDecoration(
                            labelText: 'Mô tả triệu chứng cụ thể',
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
                          ),
                        ),
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: () => Navigator.pop(ctx),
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
                                onPressed: () {
                                  final desc = detailCtrl.text.trim();
                                  final prompt =
                                      'Triệu chứng nhóm $selectedGroup: ${desc.isNotEmpty ? desc : selectedGroup}. '
                                      'Mức độ $selectedSeverity, thời gian $selectedDuration. '
                                      'Xin gợi ý chuyên khoa và dịch vụ khám phù hợp.';
                                  Navigator.pop(ctx);
                                  _send(prompt);
                                },
                                icon: const Icon(Icons.troubleshoot_rounded,
                                    size: 18),
                                label: const Text('Phân tích triệu chứng',
                                    style:
                                        TextStyle(fontWeight: FontWeight.w800)),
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
      detailCtrl.dispose();
    });
  }

  Future<void> _openHistorySheet() async {
    List<Map<String, dynamic>> sessions = [];
    bool loading = true;
    bool initialized = false;

    Future<void> fetch(
        BuildContext sheetCtx, StateSetter setSheetState) async {
      try {
        final res =
            await HospitalApiService.get('/benhnhan/ai-tu-van/lich-su');
        final list = res['data'] is List
            ? (res['data'] as List)
                .whereType<Map>()
                .map((e) => Map<String, dynamic>.from(e))
                .toList()
            : <Map<String, dynamic>>[];
        if (!sheetCtx.mounted) return;
        setSheetState(() {
          sessions = list;
          loading = false;
        });
      } catch (_) {
        if (sheetCtx.mounted) setSheetState(() => loading = false);
      }
    }

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) {
          if (!initialized) {
            initialized = true;
            fetch(ctx, setSheetState);
          }
          return Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Container(
                height: MediaQuery.of(ctx).size.height * 0.68,
                decoration: const BoxDecoration(
                  color: Colors.white,
                  borderRadius:
                      BorderRadius.vertical(top: Radius.circular(24)),
                ),
                child: Column(
                  children: [
                    Padding(
                      padding: const EdgeInsets.fromLTRB(18, 12, 8, 8),
                      child: Column(
                        children: [
                          Container(
                            width: 40,
                            height: 4,
                            decoration: BoxDecoration(
                              color: Colors.grey.shade300,
                              borderRadius: BorderRadius.circular(4),
                            ),
                          ),
                          const SizedBox(height: 10),
                          Row(
                            children: [
                              const Icon(Icons.history_rounded,
                                  color: _brandBlue),
                              const SizedBox(width: 8),
                              const Expanded(
                                child: Text(
                                  'Lịch sử tra triệu chứng',
                                  style: TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w800,
                                    color: _ink,
                                  ),
                                ),
                              ),
                              if (sessions.isNotEmpty)
                                TextButton(
                                  onPressed: () async {
                                    try {
                                      final res =
                                          await HospitalApiService.delete(
                                              '/benhnhan/ai-tu-van/lich-su');
                                      if (res['success'] == true) {
                                        if (ctx.mounted) {
                                          setSheetState(() => sessions = []);
                                        }
                                        if (mounted) _startNewSession();
                                      }
                                    } catch (_) {}
                                  },
                                  child: const Text('Xóa tất cả',
                                      style:
                                          TextStyle(color: Color(0xFFDC2626))),
                                ),
                              IconButton(
                                onPressed: () => Navigator.pop(ctx),
                                icon: const Icon(Icons.close_rounded),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                    const Divider(height: 1),
                    Expanded(
                      child: loading
                          ? const Center(
                              child: CircularProgressIndicator(
                                  color: _brandBlue),
                            )
                          : sessions.isEmpty
                              ? const Center(
                                  child: Text(
                                    'Chưa có lịch sử tra cứu nào.',
                                    style:
                                        TextStyle(fontSize: 13, color: _muted),
                                  ),
                                )
                              : ListView.separated(
                                  padding: const EdgeInsets.all(14),
                                  itemCount: sessions.length,
                                  separatorBuilder: (_, _) =>
                                      const SizedBox(height: 8),
                                  itemBuilder: (_, i) {
                                    final s = sessions[i];
                                    final sid =
                                        s['session_id']?.toString() ?? '';
                                    final isCurrent = sid == _sessionId;
                                    return Material(
                                      color: isCurrent
                                          ? const Color(0xFFEFF6FF)
                                          : _bg,
                                      shape: RoundedRectangleBorder(
                                        borderRadius: BorderRadius.circular(14),
                                        side: BorderSide(
                                          color: isCurrent
                                              ? _brandBlue
                                              : const Color(0xFFE2E8F0),
                                        ),
                                      ),
                                      clipBehavior: Clip.antiAlias,
                                      child: ListTile(
                                        onTap: () {
                                          Navigator.pop(ctx);
                                          if (sid.isNotEmpty) {
                                            _loadSessionById(sid);
                                          }
                                        },
                                        leading: CircleAvatar(
                                          backgroundColor: _brandBlue
                                              .withValues(alpha: 0.12),
                                          child: const Icon(
                                            Icons.troubleshoot_rounded,
                                            color: _brandBlue,
                                            size: 19,
                                          ),
                                        ),
                                        title: Text(
                                          s['session_title']?.toString() ??
                                              'Phiên tra triệu chứng',
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                            fontWeight: FontWeight.w700,
                                            fontSize: 13.5,
                                            color: _ink,
                                          ),
                                        ),
                                        subtitle: Text(
                                          '${s['message_count'] ?? 0} tin • ${s['last_at']?.toString() ?? ''}',
                                          style: const TextStyle(
                                              fontSize: 11.5, color: _muted),
                                        ),
                                        trailing: IconButton(
                                          tooltip: 'Xóa phiên',
                                          icon: const Icon(
                                            Icons.delete_outline_rounded,
                                            color: Color(0xFFDC2626),
                                            size: 20,
                                          ),
                                          onPressed: () async {
                                            try {
                                              final res =
                                                  await HospitalApiService
                                                      .delete(
                                                          '/benhnhan/ai-tu-van/lich-su/$sid');
                                              if (res['success'] == true) {
                                                if (ctx.mounted) {
                                                  setSheetState(() => sessions
                                                      .removeWhere((item) =>
                                                          item['session_id']
                                                              ?.toString() ==
                                                          sid));
                                                }
                                                if (mounted &&
                                                    sid == _sessionId) {
                                                  _startNewSession();
                                                }
                                              }
                                            } catch (_) {}
                                          },
                                        ),
                                      ),
                                    );
                                  },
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

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scrollCtrl.hasClients) {
        _scrollCtrl.animateTo(
          _scrollCtrl.position.maxScrollExtent,
          duration: const Duration(milliseconds: 240),
          curve: Curves.easeOut,
        );
      }
    });
  }

  Future<void> _send([String? preset]) async {
    final text = (preset ?? _inputCtrl.text).trim();
    if (text.isEmpty || _sending) return;
    _lastUserPrompt = text;
    if (preset == null) _inputCtrl.clear();

    final nonWelcome = _messages.skip(1).toList();
    final recent = nonWelcome.length > 10
        ? nonWelcome.sublist(nonWelcome.length - 10)
        : nonWelcome;
    final historyPayload = recent
        .map((m) => {'role': m.isUser ? 'user' : 'model', 'text': m.text})
        .toList();

    setState(() {
      _messages.add(
        _TriageMessage(isUser: true, text: text, timestamp: DateTime.now()),
      );
      _sending = true;
    });
    _scrollToBottom();

    try {
      final res = await HospitalApiService.post('/benhnhan/ai-tu-van', {
        'message': text,
        if (_sessionId != null) 'session_id': _sessionId,
        'history': historyPayload,
      });
      if (!mounted) return;
      if (res['success'] == true && res['data'] is Map) {
        final data = Map<String, dynamic>.from(res['data'] as Map);
        final returnedSid = data['session_id']?.toString();
        if (returnedSid != null && returnedSid.isNotEmpty) {
          _sessionId = returnedSid;
        }
        final rawServices = data['recommended_services'] is List
            ? (data['recommended_services'] as List)
                .whereType<Map>()
                .map((e) => Map<String, dynamic>.from(e))
                .toList()
            : <Map<String, dynamic>>[];

        final rawSchedule = data['recommended_schedule'] is Map
            ? Map<String, dynamic>.from(data['recommended_schedule'] as Map)
            : null;

        setState(() {
          _messages.add(
            _TriageMessage(
              isUser: false,
              text: data['reply']?.toString() ??
                  'Hệ thống đã tiếp nhận mô tả triệu chứng của bạn.',
              recommendedKhoa: data['recommended_khoa']?.toString(),
              recommendedLoaiKham:
                  data['recommended_loai_kham']?.toString() ?? 'moi',
              recommendedSuDungBhyt: data['recommended_su_dung_bhyt'] == true,
              recommendedSchedule: rawSchedule,
              recommendedServices: rawServices,
              userPrompt: _lastUserPrompt,
              isEmergency: data['is_emergency'] == true,
              source: data['source']?.toString(),
              timestamp: DateTime.now(),
            ),
          );
          _sending = false;
        });
      } else {
        setState(() {
          _messages.add(
            _TriageMessage(
              isUser: false,
              text: res['message']?.toString() ??
                  'Hệ thống phân tích đang bận. Vui lòng thử lại sau.',
              timestamp: DateTime.now(),
            ),
          );
          _sending = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _messages.add(
          _TriageMessage(
            isUser: false,
            text:
                'Không kết nối được tới máy chủ tra cứu: ${e.toString().replaceFirst('Exception: ', '')}',
            timestamp: DateTime.now(),
          ),
        );
        _sending = false;
      });
    }
    _scrollToBottom();
  }

  @override
  Widget build(BuildContext context) {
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
                      BorderRadius.vertical(bottom: Radius.circular(24)),
                ),
                child: SafeArea(
                  bottom: false,
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(12, 8, 8, 14),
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
                                    'Tra triệu chứng',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  Text(
                                    'Định hướng chuyên khoa & dịch vụ khám phù hợp',
                                    style: TextStyle(
                                      color: Colors.white70,
                                      fontSize: 11.5,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            IconButton(
                              tooltip: 'Lịch sử tra cứu',
                              onPressed: _openHistorySheet,
                              icon: const Icon(Icons.history_rounded,
                                  color: Colors.white),
                            ),
                            IconButton(
                              tooltip: 'Phiên mới',
                              onPressed: _startNewSession,
                              icon: const Icon(Icons.add_comment_outlined,
                                  color: Colors.white),
                            ),
                          ],
                        ),
                        const SizedBox(height: 8),
                        // Quick symptom builder banner inside header
                        InkWell(
                          onTap: _sending ? null : _openSymptomBuilderSheet,
                          borderRadius: BorderRadius.circular(14),
                          child: Container(
                            width: double.infinity,
                            padding: const EdgeInsets.symmetric(
                                horizontal: 12, vertical: 10),
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.16),
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(
                                color: Colors.white.withValues(alpha: 0.22),
                              ),
                            ),
                            child: const Row(
                              children: [
                                Icon(Icons.checklist_rounded,
                                    color: Colors.white, size: 20),
                                SizedBox(width: 10),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        'Phiếu triệu chứng nhanh',
                                        style: TextStyle(
                                          color: Colors.white,
                                          fontSize: 13,
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                      Text(
                                        'Chọn vùng cơ thể • Mức độ • Thời gian khởi phát',
                                        style: TextStyle(
                                          color: Colors.white70,
                                          fontSize: 11,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                Icon(Icons.arrow_forward_ios_rounded,
                                    color: Colors.white70, size: 15),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              if (_loadingHistory)
                const LinearProgressIndicator(minHeight: 2, color: _brandTeal),
              // Disclaimer
              Container(
                width: double.infinity,
                color: const Color(0xFFEFF6FF),
                padding:
                    const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
                child: const Row(
                  children: [
                    Icon(Icons.info_outline_rounded,
                        size: 15, color: _brandBlue),
                    SizedBox(width: 7),
                    Expanded(
                      child: Text(
                        'Chỉ mang tính tham khảo & định hướng chuyên khoa, không thay thế chẩn đoán bác sĩ.',
                        style: TextStyle(fontSize: 11.5, color: _brandDark),
                      ),
                    ),
                  ],
                ),
              ),
              // Quick prompt chips
              SizedBox(
                height: 46,
                child: ListView.separated(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                  scrollDirection: Axis.horizontal,
                  itemCount: _quickPrompts.length,
                  separatorBuilder: (_, _) => const SizedBox(width: 8),
                  itemBuilder: (_, idx) => ActionChip(
                    label: Text(
                      _quickPrompts[idx],
                      style: const TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w600,
                          color: _ink),
                    ),
                    backgroundColor: Colors.white,
                    side: const BorderSide(color: Color(0xFFD9E2EC)),
                    onPressed: _sending ? null : () => _send(_quickPrompts[idx]),
                  ),
                ),
              ),
              // Messages list
              Expanded(
                child: ListView.builder(
                  controller: _scrollCtrl,
                  keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                  padding: const EdgeInsets.fromLTRB(14, 10, 14, 14),
                  itemCount: _messages.length + (_sending ? 1 : 0),
                  itemBuilder: (_, idx) {
                    if (_sending && idx == _messages.length) {
                      return const Align(
                        alignment: Alignment.centerLeft,
                        child: Padding(
                          padding: EdgeInsets.symmetric(vertical: 8),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              SizedBox(
                                width: 16,
                                height: 16,
                                child: CircularProgressIndicator(
                                    strokeWidth: 2, color: _brandBlue),
                              ),
                              SizedBox(width: 8),
                              Text(
                                'Đang phân tích triệu chứng...',
                                style: TextStyle(fontSize: 12.5, color: _muted),
                              ),
                            ],
                          ),
                        ),
                      );
                    }
                    return _buildBubble(_messages[idx]);
                  },
                ),
              ),
              // Input bar
              Container(
                color: Colors.white,
                padding: const EdgeInsets.fromLTRB(12, 8, 12, 12),
                child: SafeArea(
                  top: false,
                  child: Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: _inputCtrl,
                          minLines: 1,
                          maxLines: 3,
                          textInputAction: TextInputAction.send,
                          onSubmitted: (_) => _send(),
                          style: const TextStyle(fontSize: 13.5, color: _ink),
                          decoration: InputDecoration(
                            hintText: 'Nhập triệu chứng bạn đang gặp...',
                            hintStyle:
                                const TextStyle(fontSize: 13, color: _muted),
                            filled: true,
                            fillColor: _bg,
                            contentPadding: const EdgeInsets.symmetric(
                              horizontal: 14,
                              vertical: 10,
                            ),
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
                          onPressed: _sending ? null : () => _send(),
                          icon: const Icon(Icons.send_rounded,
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
    );
  }

  Widget _buildBubble(_TriageMessage msg) {
    final align = msg.isUser ? Alignment.centerRight : Alignment.centerLeft;

    return Align(
      alignment: align,
      child: Container(
        constraints: const BoxConstraints(maxWidth: 340),
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: msg.isUser ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.only(
            topLeft: const Radius.circular(18),
            topRight: const Radius.circular(18),
            bottomLeft: Radius.circular(msg.isUser ? 18 : 4),
            bottomRight: Radius.circular(msg.isUser ? 4 : 18),
          ),
          border: msg.isUser
              ? null
              : Border.all(
                  color: msg.isEmergency
                      ? const Color(0xFFFCA5A5)
                      : const Color(0xFFE2E8F0),
                ),
          boxShadow: msg.isUser
              ? null
              : [
                  BoxShadow(
                    color: Colors.black.withValues(alpha: 0.03),
                    blurRadius: 8,
                    offset: const Offset(0, 2),
                  ),
                ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (!msg.isUser)
              Padding(
                padding: const EdgeInsets.only(bottom: 6),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(
                      msg.isEmergency
                          ? Icons.emergency_rounded
                          : Icons.local_hospital_rounded,
                      size: 16,
                      color: msg.isEmergency
                          ? const Color(0xFFDC2626)
                          : _brandTeal,
                    ),
                    const SizedBox(width: 6),
                    Flexible(
                      child: Text(
                        msg.isEmergency
                            ? 'CẢNH BÁO KHẨN CẤP'
                            : 'Định hướng Y khoa MediCore',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        color: msg.isEmergency
                            ? const Color(0xFFDC2626)
                            : _brandTeal,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            Text(
              msg.text,
              style: TextStyle(
                fontSize: 13.5,
                height: 1.45,
                color: msg.isUser ? Colors.white : _ink,
              ),
            ),
            if (msg.timestamp != null) ...[
              const SizedBox(height: 5),
              Text(
                _timeFormat.format(msg.timestamp!.toLocal()),
                style: TextStyle(
                  fontSize: 10.5,
                  color: msg.isUser ? Colors.white70 : _muted,
                ),
              ),
            ],
            if (msg.isEmergency) ...[
              const SizedBox(height: 12),
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFFDC2626),
                    padding: const EdgeInsets.symmetric(vertical: 11),
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(11)),
                  ),
                  onPressed: () => HospitalSosHelper.callNumber(context, '115'),
                  icon: const Icon(Icons.call_rounded, size: 18),
                  label: const Text('Gọi Cấp cứu 115 ngay',
                      style: TextStyle(fontWeight: FontWeight.w800)),
                ),
              ),
            ],
            if (!msg.isEmergency &&
                ((msg.recommendedKhoa != null &&
                        msg.recommendedKhoa!.isNotEmpty) ||
                    msg.recommendedServices.isNotEmpty ||
                    msg.recommendedSchedule != null)) ...[
              const SizedBox(height: 12),
              _buildRecommendationCard(msg),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildRecommendationCard(_TriageMessage msg) {
    String selectedLoaiKham = msg.recommendedLoaiKham ?? 'moi';
    bool useBhyt = msg.recommendedSuDungBhyt;
    final sched = msg.recommendedSchedule;

    return StatefulBuilder(
      builder: (ctx, setCardState) => Container(
        width: double.infinity,
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: const Color(0xFFF0FDF4),
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: const Color(0xFFBBF7D0)),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (msg.recommendedKhoa != null && msg.recommendedKhoa!.isNotEmpty)
              Row(
                children: [
                  const Icon(Icons.verified_rounded,
                      size: 16, color: Color(0xFF0F766E)),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      'Chuyên khoa gợi ý: ${msg.recommendedKhoa}',
                      style: const TextStyle(
                        fontWeight: FontWeight.w800,
                        color: Color(0xFF0F766E),
                        fontSize: 13,
                      ),
                    ),
                  ),
                ],
              ),
            if (msg.recommendedServices.isNotEmpty) ...[
              const SizedBox(height: 8),
              ...msg.recommendedServices.map(
                (s) => Padding(
                  padding: const EdgeInsets.only(bottom: 4),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          '• ${s['TenDichVu']}',
                          style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: _ink),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Text(
                        _vnd(s['Gia']),
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w800,
                          color: _brandBlue,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const Divider(height: 12, color: Color(0xFFBBF7D0)),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text(
                    'Tổng giá khám dự kiến:',
                    style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: _ink),
                  ),
                  Text(
                    _vnd(msg.recommendedServices.fold<double>(
                      0,
                      (sum, s) =>
                          sum +
                          (double.tryParse(s['Gia']?.toString() ?? '0') ?? 0),
                    )),
                    style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w900,
                        color: _brandBlue),
                  ),
                ],
              ),
            ],
            const SizedBox(height: 10),
            const Text(
              'Chọn loại khám phù hợp:',
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w800,
                color: Color(0xFF0F766E),
              ),
            ),
            const SizedBox(height: 6),
            Wrap(
              spacing: 6,
              runSpacing: 6,
              children: [
                _choiceChip(
                  label: 'Khám mới',
                  selected: selectedLoaiKham == 'moi',
                  onTap: () => setCardState(() => selectedLoaiKham = 'moi'),
                ),
                _choiceChip(
                  label: 'Tái khám',
                  selected: selectedLoaiKham == 'tai_kham',
                  onTap: () => setCardState(() => selectedLoaiKham = 'tai_kham'),
                ),
                _choiceChip(
                  label: 'Khám Dịch vụ',
                  selected: !useBhyt,
                  onTap: () => setCardState(() => useBhyt = false),
                ),
                _choiceChip(
                  label: 'Khám BHYT',
                  selected: useBhyt,
                  onTap: () => setCardState(() => useBhyt = true),
                ),
              ],
            ),
            if (sched != null) ...[
              const SizedBox(height: 10),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: const Color(0xFFCCFBF1)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const Icon(Icons.auto_awesome_rounded,
                            size: 15, color: _brandBlue),
                        const SizedBox(width: 5),
                        const Expanded(
                          child: Text(
                            'Bác sĩ & Khung giờ AI tự xếp sẵn:',
                            style: TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w800,
                              color: _brandBlue,
                            ),
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 7, vertical: 2),
                          decoration: BoxDecoration(
                            color: const Color(0xFFE0F2FE),
                            borderRadius: BorderRadius.circular(6),
                          ),
                          child: Text(
                            'STT #${sched['STT'] ?? 1}',
                            style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                              color: _brandBlue,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      'BS. ${sched['TenBacSi'] ?? ''}'
                      '${sched['BangCap'] != null && sched['BangCap'].toString().isNotEmpty ? ' (${sched['BangCap']})' : ''}',
                      style: const TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                        color: _ink,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${sched['TenKhoa'] ?? ''} • ${sched['TenPhong'] ?? ''}',
                      style: const TextStyle(fontSize: 11.5, color: _muted),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${sched['Ngay'] ?? ''} • ${sched['KhungGio'] ?? ''} (${sched['TenCa'] ?? ''})',
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                        color: Color(0xFF0F766E),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 10),
              SizedBox(
                width: double.infinity,
                child: FilledButton.icon(
                  onPressed: _autoBooking
                      ? null
                      : () => _autoBookFromAi(
                            sched,
                            msg.recommendedServices,
                            selectedLoaiKham,
                            useBhyt,
                            msg.userPrompt ?? msg.text,
                          ),
                  icon: _autoBooking
                      ? const SizedBox(
                          width: 15,
                          height: 15,
                          child: CircularProgressIndicator(
                              strokeWidth: 2, color: Colors.white),
                        )
                      : const Icon(Icons.flash_on_rounded, size: 17),
                  label: Text(
                    _autoBooking
                        ? 'Đang xếp lịch...'
                        : 'Tự động đặt lịch với bác sĩ này',
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF059669),
                    padding: const EdgeInsets.symmetric(vertical: 10),
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ),
            ],
            const SizedBox(height: 8),
            SizedBox(
              width: double.infinity,
              child: OutlinedButton.icon(
                onPressed: () {
                  final serviceIds = msg.recommendedServices
                      .map((s) => int.tryParse(s['MaDichVu']?.toString() ?? ''))
                      .whereType<int>()
                      .toList();
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (_) => DatLichKhamView(
                        initialKhoaName: msg.recommendedKhoa,
                        initialBacSiId: int.tryParse(
                            sched?['MaBacSi']?.toString() ?? ''),
                        initialBacSiName: sched?['TenBacSi']?.toString(),
                        initialServiceIds:
                            serviceIds.isNotEmpty ? serviceIds : null,
                      ),
                    ),
                  );
                },
                icon: const Icon(Icons.calendar_month_rounded, size: 16),
                label: Text(
                  sched != null
                      ? 'Tùy chỉnh bác sĩ / giờ khác'
                      : 'Đặt lịch khám ngay',
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                style: OutlinedButton.styleFrom(
                  foregroundColor: _brandBlue,
                  side: const BorderSide(color: _brandBlue),
                  padding: const EdgeInsets.symmetric(vertical: 9),
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(10)),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _choiceChip({
    required String label,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
        decoration: BoxDecoration(
          color: selected ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color: selected ? _brandBlue : const Color(0xFFCBD5E1),
          ),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 11.5,
            fontWeight: FontWeight.w700,
            color: selected ? Colors.white : _ink,
          ),
        ),
      ),
    );
  }

  Future<void> _autoBookFromAi(
    Map<String, dynamic> schedule,
    List<Map<String, dynamic>> services,
    String loaiKham,
    bool useBhyt,
    String lyDoKham,
  ) async {
    setState(() => _autoBooking = true);
    try {
      final serviceIds = services
          .map((s) => int.tryParse(s['MaDichVu']?.toString() ?? ''))
          .whereType<int>()
          .toList();

      final res = await HospitalApiService.post('/lich-kham/book', {
        'ma_lich_lam_viec': schedule['MaLichLamViec'],
        if (schedule['slot_id'] != null) 'slot_id': schedule['slot_id'],
        'loai_kham': loaiKham,
        'su_dung_bhyt': useBhyt,
        'la_uu_tien': false,
        'ly_do_kham': lyDoKham.length > 250
            ? lyDoKham.substring(0, 250)
            : lyDoKham,
        'dich_vu_ids': serviceIds,
      });

      if (!mounted) return;
      setState(() => _autoBooking = false);

      if (res['success'] == true) {
        final data = res['data'] is Map
            ? Map<String, dynamic>.from(res['data'] as Map)
            : <String, dynamic>{};
        final maLichKham = data['MaLichKham'];
        final stt = data['STT'] ?? schedule['STT'] ?? 1;
        final gioDuKien =
            data['GioDuKien']?.toString() ?? schedule['KhungGio']?.toString() ?? '';

        await showDialog<void>(
          context: context,
          builder: (dlgCtx) => AlertDialog(
            shape:
                RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
            title: const Row(
              children: [
                Icon(Icons.check_circle_rounded,
                    color: Color(0xFF059669), size: 26),
                SizedBox(width: 8),
                Expanded(
                  child: Text(
                    'Đặt lịch tự động thành công!',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                  ),
                ),
              ],
            ),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Mã phiếu khám: #LK$maLichKham',
                    style: const TextStyle(fontWeight: FontWeight.w800)),
                const SizedBox(height: 6),
                Text('Bác sĩ: BS. ${schedule['TenBacSi'] ?? ''}'),
                Text('Phòng: ${schedule['TenPhong'] ?? ''}'),
                Text('Ngày: ${schedule['Ngay'] ?? ''} • $gioDuKien'),
                Text('Số thứ tự (STT): #$stt',
                    style: const TextStyle(
                        fontWeight: FontWeight.w800, color: _brandBlue)),
                Text(
                  'Loại khám: ${loaiKham == 'tai_kham' ? 'Tái khám' : 'Khám mới'} • ${useBhyt ? 'Khám BHYT' : 'Khám Dịch vụ'}',
                ),
              ],
            ),
            actions: [
              if (maLichKham != null)
                TextButton(
                  onPressed: () async {
                    Navigator.pop(dlgCtx);
                    final depRes = await HospitalApiService.post(
                      '/lich-kham/$maLichKham/dat-coc',
                      {'phuong_thuc': 'payos'},
                    );
                    if (!mounted) return;
                    final depData = depRes['data'] is Map
                        ? Map<String, dynamic>.from(depRes['data'] as Map)
                        : <String, dynamic>{};
                    final maHd = depData['MaHoaDon']?.toString();
                    final paymentUrl = depData['payment_url']?.toString();
                    if (maHd != null &&
                        paymentUrl != null &&
                        paymentUrl.isNotEmpty) {
                      await showPayosQrModal(
                        context,
                        paymentUrl: paymentUrl,
                        maHoaDon: maHd,
                        orderCode: depData['orderCode']?.toString(),
                        qrCode: depData['qrCode']?.toString(),
                        soTien: double.tryParse(
                            depData['SoTienCoc']?.toString() ?? ''),
                        loaiHoaDon: 'Tiền cọc đặt lịch #LK$maLichKham',
                      );
                    }
                  },
                  child: const Text('Thanh toán cọc PayOS'),
                ),
              FilledButton(
                style: FilledButton.styleFrom(backgroundColor: _brandBlue),
                onPressed: () {
                  Navigator.pop(dlgCtx);
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                        builder: (_) => const LichKhamCuaToiView()),
                  );
                },
                child: const Text('Xem lịch khám'),
              ),
            ],
          ),
        );
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ??
                'Không đặt được lịch tự động, vui lòng thử chọn thủ công.'),
            backgroundColor: Colors.red.shade700,
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _autoBooking = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Lỗi đặt lịch: $e'),
          backgroundColor: Colors.red.shade700,
        ),
      );
    }
  }
}
