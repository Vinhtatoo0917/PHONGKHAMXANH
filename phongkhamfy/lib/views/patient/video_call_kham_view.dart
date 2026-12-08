import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../services/hospital_api_service.dart';

class VideoCallKhamView extends StatefulWidget {
  const VideoCallKhamView({super.key});

  @override
  State<VideoCallKhamView> createState() => _VideoCallKhamViewState();
}

class _VideoCallKhamViewState extends State<VideoCallKhamView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  static const List<String> _timeSlots = [
    '08:00',
    '08:30',
    '09:00',
    '09:30',
    '10:00',
    '10:30',
    '14:00',
    '14:30',
    '15:00',
    '15:30',
    '16:00',
    '16:30',
  ];

  static const List<String> _quickReasons = [
    'Tư vấn kết quả khám & xét nghiệm',
    'Tái khám định kỳ từ xa',
    'Tư vấn triệu chứng mới khởi phát',
    'Hỏi về đơn thuốc đang dùng',
  ];

  final TextEditingController _searchCtrl = TextEditingController();
  bool _loading = true;
  String? _error;
  String _filter = 'all'; // all | upcoming | done | cancelled
  String _query = '';
  List<Map<String, dynamic>> _calls = [];
  List<Map<String, dynamic>> _doctors = [];

  @override
  void initState() {
    super.initState();
    _load();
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

  ({String label, Color color, Color bg}) _statusMeta(String raw) {
    switch (raw.toLowerCase()) {
      case 'san_sang':
        return (
          label: 'Sẵn sàng gọi',
          color: const Color(0xFF0F766E),
          bg: const Color(0xFFCCFBF1),
        );
      case 'dang_goi':
      case 'dang_kham':
        return (
          label: 'Đang gọi Video',
          color: const Color(0xFF1D4ED8),
          bg: const Color(0xFFDBEAFE),
        );
      case 'hoan_thanh':
        return (
          label: 'Hoàn thành',
          color: _brandBlue,
          bg: const Color(0xFFE0F2FE),
        );
      case 'da_huy':
        return (
          label: 'Đã hủy',
          color: const Color(0xFFDC2626),
          bg: const Color(0xFFFEE2E2),
        );
      default:
        return (
          label: 'Chờ xác nhận',
          color: const Color(0xFFB45309),
          bg: const Color(0xFFFEF3C7),
        );
    }
  }

  bool _isUpcoming(Map<String, dynamic> c) {
    final st = (c['trang_thai']?.toString() ?? '').toLowerCase();
    return st != 'da_huy' && st != 'hoan_thanh';
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        HospitalApiService.get('/benhnhan/video-call'),
        HospitalApiService.get('/danh-muc/bac-si'),
      ]);
      if (!mounted) return;
      final cRes = results[0];
      final dRes = results[1];

      final docMap = <int, Map<String, dynamic>>{};
      if (dRes['success'] == true && dRes['data'] is List) {
        for (final row in (dRes['data'] as List)) {
          if (row is! Map) continue;
          final m = Map<String, dynamic>.from(row);
          final id = int.tryParse(m['MaBacSi']?.toString() ?? '');
          if (id != null && !docMap.containsKey(id)) {
            final fullName = m['TenBacSi']?.toString().trim().isNotEmpty == true
                ? m['TenBacSi'].toString().trim()
                : '${m['ho'] ?? ''} ${m['ten'] ?? ''}'.trim();
            docMap[id] = {
              'MaBacSi': id,
              'TenBacSi': fullName.isNotEmpty ? fullName : 'Bác sĩ #$id',
              'ChuyenKhoa': (m['ChuyenKhoa']?.toString() ?? '').trim(),
            };
          }
        }
      }

      setState(() {
        _calls = (cRes['data'] as List? ?? [])
            .whereType<Map>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        _doctors = docMap.values.toList();
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString().replaceFirst('Exception: ', '');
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

  Future<void> _openBookSheet() async {
    if (_doctors.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
            content:
                Text('Chưa tải được danh sách bác sĩ. Vui lòng thử làm mới.')),
      );
      return;
    }

    final specialties = <String>[
      'Tất cả',
      ...{
        for (final d in _doctors)
          if ((d['ChuyenKhoa']?.toString() ?? '').isNotEmpty)
            d['ChuyenKhoa'].toString(),
      },
    ];

    String selectedSpecialty = 'Tất cả';
    int selectedDoc = _doctors.first['MaBacSi'] as int;
    DateTime pickedDate = DateTime.now().add(const Duration(days: 1));
    String pickedTime = '09:00';
    final reasonCtrl = TextEditingController();
    bool submitting = false;
    String? formError;

    final quickDates = List.generate(
      5,
      (i) => DateTime.now().add(Duration(days: i)),
    );

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setModalState) {
          final filteredDocs = selectedSpecialty == 'Tất cả'
              ? _doctors
              : _doctors
                  .where((d) => d['ChuyenKhoa'] == selectedSpecialty)
                  .toList();
          if (filteredDocs.isNotEmpty &&
              !filteredDocs.any((d) => d['MaBacSi'] == selectedDoc)) {
            selectedDoc = filteredDocs.first['MaBacSi'] as int;
          }

          return Padding(
            padding:
                EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 440),
                child: Container(
                  margin: const EdgeInsets.only(top: 36),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    borderRadius:
                        BorderRadius.vertical(top: Radius.circular(24)),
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
                            'Đặt lịch Khám Video Call',
                            style: TextStyle(
                              fontSize: 17.5,
                              fontWeight: FontWeight.w800,
                              color: _ink,
                            ),
                          ),
                          const SizedBox(height: 4),
                          const Text(
                            'Chọn bác sĩ, ngày và khung giờ phù hợp. Hệ thống tự tạo phòng Video bảo mật.',
                            style: TextStyle(fontSize: 12.5, color: _muted),
                          ),
                          if (specialties.length > 1) ...[
                            const SizedBox(height: 14),
                            const Text(
                              'Lọc theo chuyên khoa',
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: _muted,
                              ),
                            ),
                            const SizedBox(height: 8),
                            SizedBox(
                              height: 34,
                              child: ListView.separated(
                                scrollDirection: Axis.horizontal,
                                itemCount: specialties.length,
                                separatorBuilder: (_, _) =>
                                    const SizedBox(width: 6),
                                itemBuilder: (_, idx) {
                                  final sp = specialties[idx];
                                  final sel = sp == selectedSpecialty;
                                  return GestureDetector(
                                    onTap: () => setModalState(() {
                                      selectedSpecialty = sp;
                                      formError = null;
                                    }),
                                    child: Container(
                                      padding: const EdgeInsets.symmetric(
                                          horizontal: 11, vertical: 6),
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
                                        sp,
                                        style: TextStyle(
                                          fontSize: 11.5,
                                          fontWeight: FontWeight.w700,
                                          color: sel ? Colors.white : _ink,
                                        ),
                                      ),
                                    ),
                                  );
                                },
                              ),
                            ),
                          ],
                          const SizedBox(height: 12),
                          DropdownButtonFormField<int>(
                            key: ValueKey('doc_$selectedSpecialty'),
                            initialValue: selectedDoc,
                            isExpanded: true,
                            decoration: _fieldDecor('Chọn bác sĩ *'),
                            items: filteredDocs
                                .map((d) => DropdownMenuItem<int>(
                                      value: d['MaBacSi'] as int,
                                      child: Text(
                                        'BS. ${d['TenBacSi']}${(d['ChuyenKhoa']?.toString() ?? '').isNotEmpty ? ' • ${d['ChuyenKhoa']}' : ''}',
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                    ))
                                .toList(),
                            onChanged: (v) => setModalState(() {
                              if (v != null) selectedDoc = v;
                              formError = null;
                            }),
                          ),
                          const SizedBox(height: 14),
                          Row(
                            children: [
                              const Text(
                                'Chọn ngày hẹn',
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                  color: _muted,
                                ),
                              ),
                              const Spacer(),
                              TextButton.icon(
                                onPressed: () async {
                                  final d = await showDatePicker(
                                    context: ctx,
                                    initialDate: pickedDate,
                                    firstDate: DateTime.now(),
                                    lastDate: DateTime.now()
                                        .add(const Duration(days: 60)),
                                  );
                                  if (d != null) {
                                    setModalState(() => pickedDate = d);
                                  }
                                },
                                icon: const Icon(Icons.calendar_month_rounded,
                                    size: 16),
                                label: Text(
                                  DateFormat('dd/MM/yyyy').format(pickedDate),
                                  style: const TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w800),
                                ),
                                style: TextButton.styleFrom(
                                  foregroundColor: _brandBlue,
                                  padding: EdgeInsets.zero,
                                  minimumSize: Size.zero,
                                  tapTargetSize:
                                      MaterialTapTargetSize.shrinkWrap,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          SizedBox(
                            height: 48,
                            child: ListView.separated(
                              scrollDirection: Axis.horizontal,
                              itemCount: quickDates.length,
                              separatorBuilder: (_, _) =>
                                  const SizedBox(width: 8),
                              itemBuilder: (_, idx) {
                                final d = quickDates[idx];
                                final isSel =
                                    DateFormat('yyyy-MM-dd').format(d) ==
                                        DateFormat('yyyy-MM-dd')
                                            .format(pickedDate);
                                final topLabel = idx == 0
                                    ? 'Hôm nay'
                                    : (idx == 1
                                        ? 'Ngày mai'
                                        : DateFormat('dd/MM').format(d));
                                return GestureDetector(
                                  onTap: () =>
                                      setModalState(() => pickedDate = d),
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(
                                        horizontal: 12, vertical: 6),
                                    decoration: BoxDecoration(
                                      color: isSel ? _brandBlue : _bg,
                                      borderRadius: BorderRadius.circular(12),
                                      border: Border.all(
                                        color: isSel
                                            ? _brandBlue
                                            : const Color(0xFFD9E2EC),
                                      ),
                                    ),
                                    child: Column(
                                      mainAxisAlignment:
                                          MainAxisAlignment.center,
                                      children: [
                                        Text(
                                          topLabel,
                                          style: TextStyle(
                                            fontSize: 12,
                                            fontWeight: FontWeight.w800,
                                            color: isSel ? Colors.white : _ink,
                                          ),
                                        ),
                                        Text(
                                          DateFormat('dd/MM').format(d),
                                          style: TextStyle(
                                            fontSize: 10.5,
                                            color: isSel
                                                ? Colors.white70
                                                : _muted,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
                          const SizedBox(height: 14),
                          const Text(
                            'Chọn khung giờ',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              color: _muted,
                            ),
                          ),
                          const SizedBox(height: 8),
                          Wrap(
                            spacing: 8,
                            runSpacing: 8,
                            children: _timeSlots.map((slot) {
                              final sel = slot == pickedTime;
                              return GestureDetector(
                                onTap: () => setModalState(() {
                                  pickedTime = slot;
                                  formError = null;
                                }),
                                child: Container(
                                  width: 68,
                                  padding:
                                      const EdgeInsets.symmetric(vertical: 8),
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
                                    slot,
                                    style: TextStyle(
                                      fontSize: 12.5,
                                      fontWeight: FontWeight.w800,
                                      color: sel ? Colors.white : _ink,
                                    ),
                                  ),
                                ),
                              );
                            }).toList(),
                          ),
                          const SizedBox(height: 14),
                          const Text(
                            'Gợi ý lý do khám',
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
                            children: _quickReasons.map((r) {
                              final sel = reasonCtrl.text.trim() == r;
                              return GestureDetector(
                                onTap: () => setModalState(() {
                                  reasonCtrl.text = r;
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
                                    r,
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
                            controller: reasonCtrl,
                            maxLines: 3,
                            onChanged: (_) =>
                                setModalState(() => formError = null),
                            decoration: _fieldDecor(
                              'Triệu chứng / Lý do tư vấn *',
                              hint: 'Mô tả ngắn gọn vấn đề cần bác sĩ tư vấn...',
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
                                    padding: const EdgeInsets.symmetric(
                                        vertical: 12),
                                    shape: RoundedRectangleBorder(
                                        borderRadius:
                                            BorderRadius.circular(12)),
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
                                          final reason = reasonCtrl.text.trim();
                                          if (reason.isEmpty) {
                                            setModalState(() => formError =
                                                'Vui lòng nhập triệu chứng / lý do tư vấn.');
                                            return;
                                          }
                                          setModalState(
                                              () => submitting = true);
                                          try {
                                            final res =
                                                await HospitalApiService.post(
                                              '/benhnhan/video-call',
                                              {
                                                'ma_bac_si': selectedDoc,
                                                'ngay_hen':
                                                    DateFormat('yyyy-MM-dd')
                                                        .format(pickedDate),
                                                'gio_bat_dau': pickedTime,
                                                'ly_do_kham': reason,
                                              },
                                            );
                                            if (!ctx.mounted) return;
                                            if (res['success'] == true) {
                                              Navigator.pop(ctx);
                                              if (!mounted) return;
                                              ScaffoldMessenger.of(context)
                                                  .showSnackBar(
                                                SnackBar(
                                                  content: Text(
                                                    res['message']
                                                            ?.toString() ??
                                                        'Đã đặt lịch Video Call thành công',
                                                  ),
                                                  backgroundColor:
                                                      const Color(0xFF0F766E),
                                                ),
                                              );
                                              _load();
                                            } else {
                                              setModalState(() {
                                                submitting = false;
                                                formError = res['message']
                                                        ?.toString() ??
                                                    'Không thể đặt lịch khung giờ này.';
                                              });
                                            }
                                          } catch (e) {
                                            if (!ctx.mounted) return;
                                            setModalState(() {
                                              submitting = false;
                                              formError = e
                                                  .toString()
                                                  .replaceFirst(
                                                      'Exception: ', '');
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
                                      : const Icon(Icons.videocam_rounded,
                                          size: 18),
                                  label: Text(
                                    submitting ? 'Đang tạo...' : 'Xác nhận đặt',
                                    style: const TextStyle(
                                        fontWeight: FontWeight.w800),
                                  ),
                                  style: FilledButton.styleFrom(
                                    backgroundColor: _brandBlue,
                                    padding: const EdgeInsets.symmetric(
                                        vertical: 12),
                                    shape: RoundedRectangleBorder(
                                        borderRadius:
                                            BorderRadius.circular(12)),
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
          );
        },
      ),
    );

    Future<void>.delayed(const Duration(milliseconds: 500), () {
      reasonCtrl.dispose();
    });
  }

  Future<void> _confirmCancel(Map<String, dynamic> c) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: const Text('Hủy lịch Video Call?',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16.5)),
        content: Text(
          'Bạn có chắc muốn hủy lịch Video Call với BS. ${c['TenBacSi'] ?? ''} vào lúc ${c['gio_bat_dau'] ?? ''} ngày ${_formatDateVi(c['ngay_hen'])} không?',
          style: const TextStyle(fontSize: 13.5, color: _ink),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: const Text('Giữ lại'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            style: FilledButton.styleFrom(
                backgroundColor: const Color(0xFFDC2626)),
            child: const Text('Xác nhận hủy'),
          ),
        ],
      ),
    );
    if (ok != true) return;
    try {
      final res =
          await HospitalApiService.post('/benhnhan/video-call/${c['id']}/huy');
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ?? 'Đã hủy lịch Video Call'),
          backgroundColor: res['success'] == true
              ? const Color(0xFF0F766E)
              : const Color(0xFFDC2626),
        ),
      );
      _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Lỗi hủy lịch: $e')),
      );
    }
  }

  Future<void> _joinRoom(String url) async {
    final uri = Uri.tryParse(url);
    if (uri != null) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  List<Map<String, dynamic>> get _filteredCalls {
    final q = _query.trim().toLowerCase();
    return _calls.where((c) {
      final st = (c['trang_thai']?.toString() ?? '').toLowerCase();
      if (_filter == 'upcoming' && !_isUpcoming(c)) return false;
      if (_filter == 'done' && st != 'hoan_thanh') return false;
      if (_filter == 'cancelled' && st != 'da_huy') return false;
      if (q.isEmpty) return true;

      final bs = (c['TenBacSi']?.toString() ?? '').toLowerCase();
      final khoa = (c['ChuyenKhoa']?.toString() ?? '').toLowerCase();
      final code = (c['room_code']?.toString() ?? '').toLowerCase();
      final reason = (c['ly_do_kham']?.toString() ?? '').toLowerCase();
      return bs.contains(q) ||
          khoa.contains(q) ||
          code.contains(q) ||
          reason.contains(q);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final upcomingCount = _calls.where(_isUpcoming).length;
    final doneCount = _calls
        .where((c) => (c['trang_thai']?.toString() ?? '') == 'hoan_thanh')
        .length;
    final cancelledCount = _calls
        .where((c) => (c['trang_thai']?.toString() ?? '') == 'da_huy')
        .length;
    final filtered = _filteredCalls;

    return Scaffold(
      backgroundColor: _bg,
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: _brandBlue,
        foregroundColor: Colors.white,
        onPressed: _openBookSheet,
        icon: const Icon(Icons.videocam_rounded, size: 20),
        label: const Text('Đặt Video Call',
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
                                    'Khám Video Call',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  Text(
                                    'Khám & tư vấn từ xa trực tuyến cùng Bác sĩ',
                                    style: TextStyle(
                                      color: Colors.white70,
                                      fontSize: 11.5,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            IconButton(
                              onPressed: _load,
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
                                'Tổng lịch',
                                '${_calls.length}',
                                Icons.video_camera_front_outlined,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _headerStat(
                                'Sắp tới',
                                '$upcomingCount',
                                Icons.event_available_outlined,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _headerStat(
                                'Hoàn thành',
                                '$doneCount',
                                Icons.check_circle_outline_rounded,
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
                              hintText: 'Tìm bác sĩ, chuyên khoa, mã phòng...',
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
                    _filterPill('Tất cả (${_calls.length})', 'all'),
                    const SizedBox(width: 8),
                    _filterPill('Sắp tới ($upcomingCount)', 'upcoming'),
                    const SizedBox(width: 8),
                    _filterPill('Hoàn thành ($doneCount)', 'done'),
                    if (cancelledCount > 0) ...[
                      const SizedBox(width: 8),
                      _filterPill('Đã hủy ($cancelledCount)', 'cancelled'),
                    ],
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
                                    onPressed: _load,
                                    style: FilledButton.styleFrom(
                                        backgroundColor: _brandBlue),
                                    child: const Text('Thử lại'),
                                  ),
                                ],
                              ),
                            ),
                          )
                        : RefreshIndicator(
                            onRefresh: _load,
                            color: _brandBlue,
                            child: filtered.isEmpty
                                ? ListView(
                                    padding: const EdgeInsets.symmetric(
                                        horizontal: 24, vertical: 64),
                                    children: [
                                      Icon(Icons.videocam_off_outlined,
                                          size: 52,
                                          color: Colors.grey.shade400),
                                      const SizedBox(height: 12),
                                      const Text(
                                        'Chưa có lịch khám Video Call nào.',
                                        textAlign: TextAlign.center,
                                        style: TextStyle(
                                          fontSize: 14.5,
                                          fontWeight: FontWeight.w700,
                                          color: _ink,
                                        ),
                                      ),
                                      const SizedBox(height: 4),
                                      const Text(
                                        'Nhấn "Đặt Video Call" để hẹn khám trực tuyến cùng bác sĩ chuyên khoa.',
                                        textAlign: TextAlign.center,
                                        style: TextStyle(
                                            fontSize: 12.5, color: _muted),
                                      ),
                                    ],
                                  )
                                : ListView.builder(
                                    padding: const EdgeInsets.fromLTRB(
                                        14, 4, 14, 92),
                                    itemCount: filtered.length,
                                    itemBuilder: (_, idx) =>
                                        _buildCallCard(filtered[idx]),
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

  Widget _buildCallCard(Map<String, dynamic> c) {
    final stRaw = c['trang_thai']?.toString() ?? '';
    final st = _statusMeta(stRaw);
    final upcoming = _isUpcoming(c);
    final roomCode = (c['room_code']?.toString() ?? '').trim();
    final reason = (c['ly_do_kham']?.toString() ?? '').trim();
    final conclusion = (c['ket_luan_bs']?.toString() ?? '').trim();

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: upcoming ? const Color(0xFFBFDBFE) : const Color(0xFFE2E8F0),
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
                padding:
                    const EdgeInsets.symmetric(horizontal: 11, vertical: 9),
                decoration: BoxDecoration(
                  color: upcoming ? const Color(0xFFEFF6FF) : _bg,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: upcoming
                        ? const Color(0xFFBFDBFE)
                        : const Color(0xFFE2E8F0),
                  ),
                ),
                child: Column(
                  children: [
                    Text(
                      c['gio_bat_dau']?.toString() ?? '--:--',
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w900,
                        color: upcoming ? _brandBlue : _muted,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      _formatDateVi(c['ngay_hen']),
                      style: const TextStyle(fontSize: 10.5, color: _muted),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            'BS. ${c['TenBacSi'] ?? ''}',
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
                            color: st.bg,
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Text(
                            st.label,
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                              color: st.color,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 3),
                    Text(
                      '${c['ChuyenKhoa'] ?? 'Chuyên khoa'}${(c['TenBenhNhan']?.toString() ?? '').isNotEmpty ? ' • BN: ${c['TenBenhNhan']}' : ''}',
                      style: const TextStyle(fontSize: 12, color: _muted),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                    if (roomCode.isNotEmpty) ...[
                      const SizedBox(height: 6),
                      InkWell(
                        onTap: () {
                          Clipboard.setData(ClipboardData(text: roomCode));
                          ScaffoldMessenger.of(context).showSnackBar(
                            const SnackBar(
                              content: Text('Đã sao chép mã phòng Video'),
                              duration: Duration(seconds: 1),
                            ),
                          );
                        },
                        borderRadius: BorderRadius.circular(8),
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 8, vertical: 3),
                          decoration: BoxDecoration(
                            color: _bg,
                            borderRadius: BorderRadius.circular(8),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              const Icon(Icons.meeting_room_outlined,
                                  size: 13, color: _brandTeal),
                              const SizedBox(width: 4),
                              Text(
                                roomCode,
                                style: const TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  color: _ink,
                                ),
                              ),
                              const SizedBox(width: 4),
                              const Icon(Icons.copy_rounded,
                                  size: 12, color: _muted),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
          if (reason.isNotEmpty) ...[
            const SizedBox(height: 10),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
              decoration: BoxDecoration(
                color: _bg,
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                'Lý do: $reason',
                style: const TextStyle(
                    fontSize: 12.5, color: Color(0xFF334E68), height: 1.35),
              ),
            ),
          ],
          if (conclusion.isNotEmpty) ...[
            const SizedBox(height: 8),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: const Color(0xFFF0FDF4),
                borderRadius: BorderRadius.circular(10),
                border: Border.all(color: const Color(0xFFBBF7D0)),
              ),
              child: Text(
                'Kết luận BS: $conclusion',
                style: const TextStyle(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFF065F46),
                ),
              ),
            ),
          ],
          if (upcoming) ...[
            const SizedBox(height: 12),
            Row(
              children: [
                OutlinedButton(
                  onPressed: () => _confirmCancel(c),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFFDC2626),
                    side: const BorderSide(color: Color(0xFFFECACA)),
                    padding: const EdgeInsets.symmetric(
                        horizontal: 14, vertical: 10),
                    shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(11)),
                  ),
                  child: const Text('Hủy lịch',
                      style:
                          TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: FilledButton.icon(
                    onPressed: () => _joinRoom(c['join_url']?.toString() ?? ''),
                    icon: const Icon(Icons.videocam_rounded, size: 17),
                    label: const Text(
                      'Vào phòng Video',
                      style:
                          TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800),
                    ),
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
          ],
        ],
      ),
    );
  }
}
