import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../config/api_config.dart';
import '../../services/hospital_api_service.dart';
import '../../services/session_manager.dart';

class BhytGiayToView extends StatefulWidget {
  const BhytGiayToView({super.key});

  @override
  State<BhytGiayToView> createState() => _BhytGiayToViewState();
}

class _BhytGiayToViewState extends State<BhytGiayToView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  bool _loading = true;
  bool _submitting = false;
  String? _error;
  String _filterType = 'all'; // all | the_bhyt | giay_chuyen_tuyen | cccd
  List<Map<String, dynamic>> _docs = [];
  List<Map<String, dynamic>> _cards = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  String _formatDateVi(dynamic raw) {
    final dt = DateTime.tryParse(raw?.toString() ?? '');
    return dt != null ? DateFormat('dd/MM/yyyy').format(dt) : (raw?.toString() ?? '—');
  }

  String _typeLabel(String t) {
    switch (t) {
      case 'giay_chuyen_tuyen':
        return 'Giấy chuyển tuyến';
      case 'cccd':
        return 'CCCD gắn chip';
      default:
        return 'Thẻ BHYT';
    }
  }

  IconData _typeIcon(String t) {
    switch (t) {
      case 'giay_chuyen_tuyen':
        return Icons.swap_horiz_rounded;
      case 'cccd':
        return Icons.badge_rounded;
      default:
        return Icons.health_and_safety_rounded;
    }
  }

  ({String label, Color color, Color bg}) _statusMeta(String raw) {
    switch (raw.toLowerCase()) {
      case 'da_duyet':
        return (
          label: 'Đã duyệt',
          color: const Color(0xFF0F766E),
          bg: const Color(0xFFCCFBF1),
        );
      case 'tu_choi':
        return (
          label: 'Từ chối',
          color: const Color(0xFFDC2626),
          bg: const Color(0xFFFEE2E2),
        );
      default:
        return (
          label: 'Chờ Lễ tân duyệt',
          color: const Color(0xFFB45309),
          bg: const Color(0xFFFEF3C7),
        );
    }
  }

  String _resolveFileUrl(String path) {
    if (path.startsWith('http://') || path.startsWith('https://')) return path;
    final base = ApiConfig.baseUrl.endsWith('/')
        ? ApiConfig.baseUrl.substring(0, ApiConfig.baseUrl.length - 1)
        : ApiConfig.baseUrl;
    final rel = path.startsWith('/') ? path : '/$path';
    return '$base$rel';
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await HospitalApiService.get('/benhnhan/giay-to-bhyt');
      if (!mounted) return;
      if (res['success'] == true) {
        setState(() {
          _docs = (res['data'] as List? ?? [])
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _cards = (res['bhyt_cards'] as List? ?? [])
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được dữ liệu BHYT';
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

  Future<void> _openLookupSheet() async {
    final defaultCard = _cards.isNotEmpty
        ? (_cards.first['SoTheBHYT']?.toString() ??
            _cards.first['SoTheProfile']?.toString() ??
            '')
        : '';
    final cardCtrl = TextEditingController(text: defaultCard);
    bool checking = false;
    Map<String, dynamic>? result;
    String? errMsg;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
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
                          'Tra cứu & Kiểm tra thẻ BHYT',
                          style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _ink),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Kiểm tra tính hợp lệ, mức hưởng (%) và đối tượng thẻ BHYT theo chuẩn cổng BHXH.',
                          style: TextStyle(fontSize: 12, color: _muted),
                        ),
                        const SizedBox(height: 14),
                        TextField(
                          controller: cardCtrl,
                          textCapitalization: TextCapitalization.characters,
                          onChanged: (_) => setS(() => errMsg = null),
                          decoration: _fieldDecor('Số thẻ BHYT (15 ký tự) *', hint: 'VD: DN4012024100299'),
                        ),
                        if (errMsg != null) ...[
                          const SizedBox(height: 8),
                          Text(errMsg!, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFFDC2626))),
                        ],
                        if (result != null) ...[
                          const SizedBox(height: 14),
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(
                              color: const Color(0xFFF0FDF4),
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(color: const Color(0xFFBBF7D0)),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Row(
                                  children: [
                                    Icon(Icons.verified_rounded, size: 18, color: Color(0xFF0F766E)),
                                    SizedBox(width: 6),
                                    Text(
                                      'Thẻ BHYT hợp lệ',
                                      style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800, color: Color(0xFF0F766E)),
                                    ),
                                  ],
                                ),
                                const SizedBox(height: 8),
                                _kvRow('Số thẻ', result!['SoTheBHYT']?.toString() ?? cardCtrl.text.trim()),
                                if (result!['MucHuong'] != null) _kvRow('Mức hưởng', '${result!['MucHuong']}%'),
                                if ((result!['DoiTuong']?.toString() ?? '').isNotEmpty)
                                  _kvRow('Đối tượng', result!['DoiTuong'].toString()),
                                if ((result!['NoiDangKyKCB']?.toString() ?? '').isNotEmpty)
                                  _kvRow('Nơi ĐK KCB', result!['NoiDangKyKCB'].toString()),
                                if ((result!['NgayHetHan']?.toString() ?? '').isNotEmpty)
                                  _kvRow('Hạn sử dụng', _formatDateVi(result!['NgayHetHan'])),
                              ],
                            ),
                          ),
                        ],
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: () => Navigator.pop(ctx),
                                style: OutlinedButton.styleFrom(
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                ),
                                child: const Text('Đóng'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              flex: 2,
                              child: FilledButton.icon(
                                onPressed: checking
                                    ? null
                                    : () async {
                                        final code = cardCtrl.text.trim().toUpperCase();
                                        if (code.length < 10) {
                                          setS(() => errMsg = 'Vui lòng nhập số thẻ BHYT hợp lệ.');
                                          return;
                                        }
                                        setS(() {
                                          checking = true;
                                          errMsg = null;
                                          result = null;
                                        });
                                        try {
                                          final res = await HospitalApiService.post('/bhyt/kiem-tra-the', {
                                            'so_the_bhyt': code,
                                            'SoTheBHYT': code,
                                          });
                                          if (!ctx.mounted) return;
                                          if (res['success'] == true && res['data'] is Map) {
                                            setS(() {
                                              result = Map<String, dynamic>.from(res['data'] as Map);
                                              checking = false;
                                            });
                                          } else {
                                            setS(() {
                                              errMsg = res['message']?.toString() ?? 'Không tìm thấy hoặc thẻ BHYT không hợp lệ';
                                              checking = false;
                                            });
                                          }
                                        } catch (e) {
                                          if (!ctx.mounted) return;
                                          setS(() {
                                            errMsg = e.toString().replaceFirst('Exception: ', '');
                                            checking = false;
                                          });
                                        }
                                      },
                                icon: checking
                                    ? const SizedBox(
                                        width: 15,
                                        height: 15,
                                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                      )
                                    : const Icon(Icons.search_rounded, size: 18),
                                label: Text(
                                  checking ? 'Đang tra cứu...' : 'Kiểm tra thẻ',
                                  style: const TextStyle(fontWeight: FontWeight.w800),
                                ),
                                style: FilledButton.styleFrom(
                                  backgroundColor: _brandBlue,
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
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
      cardCtrl.dispose();
    });
  }

  Future<void> _openUploadSheet() async {
    int? selectedBnId = _cards.isNotEmpty
        ? int.tryParse(_cards.first['MaBenhNhan']?.toString() ?? '')
        : null;
    String docType = 'the_bhyt';
    final cardCtrl = TextEditingController(
      text: _cards.isNotEmpty
          ? (_cards.first['SoTheBHYT']?.toString() ??
              _cards.first['SoTheProfile']?.toString() ??
              '')
          : '',
    );
    final placeCtrl = TextEditingController(
      text: _cards.isNotEmpty ? (_cards.first['NoiDangKyKCB']?.toString() ?? '') : '',
    );
    XFile? picked;
    bool uploading = false;
    String? formError;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Container(
                margin: const EdgeInsets.only(top: 36),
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
                          'Tải lên giấy tờ BHYT / Tùy thân',
                          style: TextStyle(fontSize: 17.5, fontWeight: FontWeight.w800, color: _ink),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Giấy tờ sẽ được gửi trực tiếp tới quầy Lễ tân để xác minh trước khi bạn đến khám.',
                          style: TextStyle(fontSize: 12, color: _muted),
                        ),
                        if (_cards.length > 1) ...[
                          const SizedBox(height: 14),
                          Builder(
                            builder: (_) {
                              final seenIds = <int>{};
                              final cardItems = <DropdownMenuItem<int>>[];
                              for (final c in _cards) {
                                final id = int.tryParse(c['MaBenhNhan']?.toString() ?? '') ?? 0;
                                if (id > 0 && seenIds.add(id)) {
                                  cardItems.add(
                                    DropdownMenuItem<int>(
                                      value: id,
                                      child: Text('${c['TenBenhNhan'] ?? ''} (${c['quan_he'] ?? 'Bản thân'})'),
                                    ),
                                  );
                                }
                              }
                              final safeVal = seenIds.contains(selectedBnId) ? selectedBnId : null;
                              return DropdownButtonFormField<int>(
                                initialValue: safeVal,
                                isExpanded: true,
                                decoration: _fieldDecor('Chọn hồ sơ bệnh nhân'),
                                items: cardItems,
                                onChanged: (v) => setS(() => selectedBnId = v),
                              );
                            },
                          ),
                        ],
                        const SizedBox(height: 14),
                        const Text('Loại giấy tờ *', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _muted)),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Expanded(
                              child: _docTypeChip('Thẻ BHYT', 'the_bhyt', Icons.health_and_safety_rounded, docType, (v) => setS(() => docType = v)),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _docTypeChip('Chuyển tuyến', 'giay_chuyen_tuyen', Icons.swap_horiz_rounded, docType, (v) => setS(() => docType = v)),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _docTypeChip('CCCD', 'cccd', Icons.badge_rounded, docType, (v) => setS(() => docType = v)),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: cardCtrl,
                          decoration: _fieldDecor(
                            docType == 'cccd' ? 'Số CCCD (12 số)' : 'Số thẻ BHYT / Số giấy tờ',
                            hint: docType == 'cccd' ? 'VD: 079100040963' : 'VD: DN4012024100299',
                          ),
                        ),
                        if (docType != 'cccd') ...[
                          const SizedBox(height: 12),
                          TextField(
                            controller: placeCtrl,
                            decoration: _fieldDecor('Nơi đăng ký KCB ban đầu', hint: 'VD: Bệnh viện Đa khoa MediCore'),
                          ),
                        ],
                        const SizedBox(height: 14),
                        InkWell(
                          onTap: uploading
                              ? null
                              : () async {
                                  final img = await ImagePicker().pickImage(source: ImageSource.gallery, imageQuality: 85);
                                  if (!ctx.mounted) return;
                                  if (img != null) {
                                    setS(() {
                                      picked = img;
                                      formError = null;
                                    });
                                  }
                                },
                          borderRadius: BorderRadius.circular(14),
                          child: Container(
                            width: double.infinity,
                            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 16),
                            decoration: BoxDecoration(
                              color: picked != null ? const Color(0xFFF0FDF4) : _bg,
                              borderRadius: BorderRadius.circular(14),
                              border: Border.all(
                                color: picked != null ? const Color(0xFF0F766E) : const Color(0xFFCBD5E1),
                              ),
                            ),
                            child: Row(
                              children: [
                                Icon(
                                  picked != null ? Icons.check_circle_rounded : Icons.cloud_upload_outlined,
                                  color: picked != null ? const Color(0xFF0F766E) : _brandBlue,
                                  size: 24,
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        picked != null ? 'Đã chọn ảnh: ${picked!.name}' : 'Chọn ảnh chụp giấy tờ *',
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w700,
                                          color: picked != null ? const Color(0xFF0F766E) : _ink,
                                        ),
                                      ),
                                      const Text(
                                        'Hỗ trợ JPG, PNG, WEBP, PDF (tối đa 5MB)',
                                        style: TextStyle(fontSize: 11.5, color: _muted),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                        if (formError != null) ...[
                          const SizedBox(height: 10),
                          Text(formError!, style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFFDC2626))),
                        ],
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: uploading ? null : () => Navigator.pop(ctx),
                                style: OutlinedButton.styleFrom(
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                ),
                                child: const Text('Hủy'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              flex: 2,
                              child: FilledButton.icon(
                                onPressed: uploading
                                    ? null
                                    : () async {
                                        if (picked == null) {
                                          setS(() => formError = 'Vui lòng chọn ảnh chụp giấy tờ trước khi gửi.');
                                          return;
                                        }
                                        setS(() => uploading = true);
                                        setState(() => _submitting = true);
                                        try {
                                          final prefs = await SharedPreferences.getInstance();
                                          final token = await SessionManager.getTokenStatic() ?? prefs.getString('token');
                                          final req = http.MultipartRequest(
                                            'POST',
                                            Uri.parse('${ApiConfig.baseUrl}/benhnhan/giay-to-bhyt'),
                                          );
                                          if (token != null && token.isNotEmpty) {
                                            req.headers['Authorization'] = 'Bearer $token';
                                          }
                                          req.headers['Accept'] = 'application/json';
                                          req.fields['loai_giay_to'] = docType;
                                          if (selectedBnId != null) req.fields['ma_benh_nhan'] = '$selectedBnId';
                                          if (cardCtrl.text.trim().isNotEmpty) req.fields['so_the_bhyt'] = cardCtrl.text.trim();
                                          if (docType != 'cccd' && placeCtrl.text.trim().isNotEmpty) {
                                            req.fields['noi_dk_kcb'] = placeCtrl.text.trim();
                                          }
                                          final bytes = await picked!.readAsBytes();
                                          if (bytes.length > 5 * 1024 * 1024) {
                                            if (!ctx.mounted) return;
                                            setS(() {
                                              uploading = false;
                                              formError = 'Ảnh vượt quá giới hạn 5MB. Vui lòng chọn ảnh nhẹ hơn.';
                                            });
                                            if (mounted) setState(() => _submitting = false);
                                            return;
                                          }
                                          req.files.add(http.MultipartFile.fromBytes('file', bytes, filename: picked!.name));

                                          final streamed = await req.send().timeout(const Duration(seconds: 30));
                                          final body = await streamed.stream.bytesToString().timeout(const Duration(seconds: 15));
                                          dynamic decoded;
                                          try {
                                            decoded = jsonDecode(body);
                                          } catch (_) {
                                            decoded = null;
                                          }
                                          final parsed = decoded is Map
                                              ? Map<String, dynamic>.from(decoded)
                                              : <String, dynamic>{
                                                  'success': false,
                                                  'message': 'Phản hồi không hợp lệ (HTTP ${streamed.statusCode})',
                                                };

                                          if (!ctx.mounted) return;
                                          if (parsed['success'] == true) {
                                            Navigator.pop(ctx);
                                            if (mounted) {
                                              ScaffoldMessenger.of(context).showSnackBar(
                                                SnackBar(
                                                  content: Text(parsed['message']?.toString() ?? 'Đã tải lên giấy tờ'),
                                                  backgroundColor: const Color(0xFF0F766E),
                                                ),
                                              );
                                              _load();
                                            }
                                          } else {
                                            setS(() {
                                              uploading = false;
                                              formError = parsed['message']?.toString() ?? 'Tải lên thất bại';
                                            });
                                          }
                                        } catch (e) {
                                          if (ctx.mounted) {
                                            setS(() {
                                              uploading = false;
                                              formError = 'Lỗi tải lên: ${e.toString().replaceFirst('Exception: ', '')}';
                                            });
                                          }
                                        } finally {
                                          if (mounted) setState(() => _submitting = false);
                                        }
                                      },
                                icon: uploading
                                    ? const SizedBox(
                                        width: 15,
                                        height: 15,
                                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                      )
                                    : const Icon(Icons.send_rounded, size: 17),
                                label: Text(
                                  uploading ? 'Đang gửi...' : 'Gửi Lễ tân duyệt',
                                  style: const TextStyle(fontWeight: FontWeight.w800),
                                ),
                                style: FilledButton.styleFrom(
                                  backgroundColor: _brandBlue,
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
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
      cardCtrl.dispose();
      placeCtrl.dispose();
    });
  }

  Widget _docTypeChip(
    String label,
    String value,
    IconData icon,
    String current,
    ValueChanged<String> onSelect,
  ) {
    final sel = current == value;
    return GestureDetector(
      onTap: () => onSelect(value),
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 6),
        decoration: BoxDecoration(
          color: sel ? const Color(0xFFEFF6FF) : _bg,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(
            color: sel ? _brandBlue : const Color(0xFFD9E2EC),
            width: sel ? 1.5 : 1,
          ),
        ),
        child: Column(
          children: [
            Icon(icon, size: 20, color: sel ? _brandBlue : _muted),
            const SizedBox(height: 4),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w800,
                color: sel ? _brandBlue : _ink,
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _openImageViewer(Map<String, dynamic> doc) {
    final path = doc['duong_dan_file']?.toString() ?? '';
    if (path.isEmpty) return;
    final url = _resolveFileUrl(path);
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: Colors.black,
        insetPadding: const EdgeInsets.all(14),
        child: Stack(
          children: [
            InteractiveViewer(
              minScale: 0.8,
              maxScale: 4.0,
              child: Center(
                child: Image.network(
                  url,
                  fit: BoxFit.contain,
                  cacheWidth: 1280,
                  gaplessPlayback: true,
                  loadingBuilder: (_, child, progress) {
                    if (progress == null) return child;
                    return const Center(
                      child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white70),
                    );
                  },
                  errorBuilder: (_, _, _) => const Padding(
                    padding: EdgeInsets.all(24),
                    child: Text('Không hiển thị được tệp ảnh này.', style: TextStyle(color: Colors.white)),
                  ),
                ),
              ),
            ),
            Positioned(
              top: 8,
              right: 8,
              child: IconButton(
                onPressed: () => Navigator.pop(ctx),
                style: IconButton.styleFrom(backgroundColor: Colors.black54, foregroundColor: Colors.white),
                icon: const Icon(Icons.close_rounded),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _confirmWithdraw(Map<String, dynamic> doc) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: const Text('Thu hồi giấy tờ?', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16.5)),
        content: Text(
          'Bạn có chắc muốn thu hồi ${_typeLabel(doc['loai_giay_to']?.toString() ?? '')} đã gửi không?',
          style: const TextStyle(fontSize: 13.5, color: _ink),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFFDC2626)),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Thu hồi'),
          ),
        ],
      ),
    );
    if (ok != true) return;
    try {
      final res = await HospitalApiService.delete('/benhnhan/giay-to-bhyt/${doc['id']}');
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ?? 'Đã thu hồi'),
          backgroundColor: res['success'] == true ? const Color(0xFF0F766E) : const Color(0xFFDC2626),
        ),
      );
      if (res['success'] == true) _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Lỗi: $e'), backgroundColor: const Color(0xFFDC2626)),
      );
    }
  }

  Widget _kvRow(String k, String v) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        children: [
          Text(k, style: const TextStyle(fontSize: 12, color: _muted)),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              v,
              textAlign: TextAlign.right,
              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _ink),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final approvedCount = _docs.where((d) => d['trang_thai'] == 'da_duyet').length;
    final pendingCount = _docs.where((d) => d['trang_thai'] != 'da_duyet' && d['trang_thai'] != 'tu_choi').length;
    final rejectedCount = _docs.where((d) => d['trang_thai'] == 'tu_choi').length;
    final filteredDocs = _filterType == 'all'
        ? _docs
        : _docs.where((d) => d['loai_giay_to'] == _filterType).toList();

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
                  borderRadius: BorderRadius.vertical(bottom: Radius.circular(26)),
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
                              icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                            ),
                            const Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'BHYT & Giấy tờ tùy thân',
                                    style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                                  ),
                                  Text(
                                    'Đồng bộ trực tiếp với Lễ tân & Thu ngân BHYT',
                                    style: TextStyle(color: Colors.white70, fontSize: 11.5),
                                  ),
                                ],
                              ),
                            ),
                            IconButton(
                              onPressed: _load,
                              tooltip: 'Làm mới',
                              icon: const Icon(Icons.refresh_rounded, color: Colors.white),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(child: _headerStat('Đã duyệt', '$approvedCount', Icons.verified_outlined)),
                            const SizedBox(width: 8),
                            Expanded(child: _headerStat('Chờ duyệt', '$pendingCount', Icons.hourglass_top_rounded)),
                            const SizedBox(width: 8),
                            Expanded(child: _headerStat('Từ chối', '$rejectedCount', Icons.cancel_outlined)),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              // Quick actions
              Padding(
                padding: const EdgeInsets.fromLTRB(14, 12, 14, 6),
                child: Row(
                  children: [
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: _submitting ? null : _openUploadSheet,
                        icon: const Icon(Icons.upload_file_rounded, size: 17),
                        label: const Text('Tải giấy tờ lên', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800)),
                        style: FilledButton.styleFrom(
                          backgroundColor: _brandBlue,
                          padding: const EdgeInsets.symmetric(vertical: 11),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: _openLookupSheet,
                        icon: const Icon(Icons.verified_user_outlined, size: 17),
                        label: const Text('Tra cứu thẻ BHYT', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _brandBlue,
                          backgroundColor: Colors.white,
                          side: const BorderSide(color: Color(0xFFBFDBFE)),
                          padding: const EdgeInsets.symmetric(vertical: 11),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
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
                                  Text(_error!, textAlign: TextAlign.center),
                                  const SizedBox(height: 12),
                                  FilledButton(
                                    onPressed: _load,
                                    style: FilledButton.styleFrom(backgroundColor: _brandBlue),
                                    child: const Text('Thử lại'),
                                  ),
                                ],
                              ),
                            ),
                          )
                        : RefreshIndicator(
                            onRefresh: _load,
                            color: _brandBlue,
                            child: ListView(
                              padding: const EdgeInsets.fromLTRB(14, 8, 14, 28),
                              children: [
                                if (_cards.isNotEmpty) ...[
                                  _sectionLabel('THẺ BHYT & ĐỊNH DANH ĐANG LƯU'),
                                  ..._cards.map(_buildDigitalBhytCard),
                                  const SizedBox(height: 16),
                                ],
                                _sectionLabel('GIẤY TỜ ĐÃ GỬI LỄ TÂN DUYỆT (${_docs.length})'),
                                SizedBox(
                                  height: 40,
                                  child: ListView(
                                    scrollDirection: Axis.horizontal,
                                    children: [
                                      _filterPill('Tất cả', 'all'),
                                      const SizedBox(width: 8),
                                      _filterPill('Thẻ BHYT', 'the_bhyt'),
                                      const SizedBox(width: 8),
                                      _filterPill('Chuyển tuyến', 'giay_chuyen_tuyen'),
                                      const SizedBox(width: 8),
                                      _filterPill('CCCD', 'cccd'),
                                    ],
                                  ),
                                ),
                                const SizedBox(height: 10),
                                if (filteredDocs.isEmpty)
                                  Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 24),
                                    decoration: BoxDecoration(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.circular(16),
                                      border: Border.all(color: const Color(0xFFE2E8F0)),
                                    ),
                                    child: Column(
                                      children: [
                                        Icon(Icons.badge_outlined, size: 36, color: Colors.grey.shade400),
                                        const SizedBox(height: 8),
                                        const Text(
                                          'Chưa có giấy tờ nào được tải lên',
                                          style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: _ink),
                                        ),
                                        const SizedBox(height: 3),
                                        const Text(
                                          'Tải ảnh thẻ BHYT, giấy chuyển tuyến hoặc CCCD để Lễ tân duyệt trước, rút ngắn thời gian làm thủ tục.',
                                          textAlign: TextAlign.center,
                                          style: TextStyle(fontSize: 12, color: _muted),
                                        ),
                                      ],
                                    ),
                                  )
                                else
                                  ...filteredDocs.map(_buildDocCard),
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
                Text(value, style: const TextStyle(color: Colors.white, fontSize: 14.5, fontWeight: FontWeight.w900)),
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

  Widget _sectionLabel(String text) {
    return Padding(
      padding: const EdgeInsets.only(left: 2, bottom: 8),
      child: Text(
        text,
        style: const TextStyle(fontSize: 11.5, fontWeight: FontWeight.w800, color: _muted, letterSpacing: 0.6),
      ),
    );
  }

  Widget _filterPill(String label, String value) {
    final sel = _filterType == value;
    return GestureDetector(
      onTap: () => setState(() => _filterType = value),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 7),
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: sel ? _brandBlue : Colors.white,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(color: sel ? _brandBlue : const Color(0xFFD9E2EC)),
        ),
        child: Text(
          label,
          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: sel ? Colors.white : _ink),
        ),
      ),
    );
  }

  Widget _buildDigitalBhytCard(Map<String, dynamic> c) {
    final bhytNo = (c['SoTheBHYT']?.toString() ?? '').trim().isNotEmpty
        ? c['SoTheBHYT'].toString().trim()
        : (c['SoTheProfile']?.toString() ?? '').trim();
    final cccd = (c['cccd']?.toString() ?? '').trim();
    final mucHuong = c['MucHuong'];
    final place = (c['NoiDangKyKCB']?.toString() ?? '').trim();
    final exp = (c['NgayHetHan']?.toString() ?? '').trim();

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(15),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF0A4D7C), Color(0xFF0E7C94)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(18),
        boxShadow: [
          BoxShadow(
            color: _brandBlue.withValues(alpha: 0.2),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(Icons.health_and_safety_rounded, color: Colors.white, size: 20),
              const SizedBox(width: 7),
              Expanded(
                child: Text(
                  '${c['TenBenhNhan'] ?? ''} • ${c['quan_he'] ?? 'Bản thân'}',
                  style: const TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.w800),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              if (mucHuong != null)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.2),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Text(
                    'Hưởng $mucHuong%',
                    style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w800),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: Text(
                  bhytNo.isNotEmpty ? bhytNo : 'Chưa cập nhật số thẻ BHYT',
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 16.5,
                    fontWeight: FontWeight.w900,
                    letterSpacing: 1.0,
                  ),
                ),
              ),
              if (bhytNo.isNotEmpty)
                InkWell(
                  onTap: () {
                    Clipboard.setData(ClipboardData(text: bhytNo));
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('Đã sao chép số thẻ BHYT'), duration: Duration(seconds: 1)),
                    );
                  },
                  child: const Padding(
                    padding: EdgeInsets.all(4),
                    child: Icon(Icons.copy_rounded, size: 16, color: Colors.white70),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            'CCCD: ${cccd.isNotEmpty ? cccd : 'Chưa xác thực'}${exp.isNotEmpty ? ' • HSD: ${_formatDateVi(exp)}' : ''}',
            style: const TextStyle(color: Colors.white70, fontSize: 11.5),
          ),
          if (place.isNotEmpty)
            Text(
              'Nơi ĐK KCB: $place',
              style: const TextStyle(color: Colors.white70, fontSize: 11.5),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
        ],
      ),
    );
  }

  Widget _buildDocCard(Map<String, dynamic> d) {
    final stRaw = d['trang_thai']?.toString() ?? 'cho_duyet';
    final st = _statusMeta(stRaw);
    final type = d['loai_giay_to']?.toString() ?? 'the_bhyt';
    final cardNo = (d['so_the_bhyt']?.toString() ?? '').trim();
    final place = (d['noi_dk_kcb']?.toString() ?? '').trim();
    final note = (d['ghi_chu_duyet']?.toString() ?? '').trim();
    final filePath = (d['duong_dan_file']?.toString() ?? '').trim();
    final canWithdraw = stRaw != 'da_duyet';

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(color: st.bg, borderRadius: BorderRadius.circular(11)),
                child: Icon(_typeIcon(type), color: st.color, size: 20),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(_typeLabel(type), style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: _ink)),
                    Text(
                      '${d['TenBenhNhan'] ?? ''} • ${_formatDateVi(d['created_at'])}',
                      style: const TextStyle(fontSize: 11.5, color: _muted),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3.5),
                decoration: BoxDecoration(color: st.bg, borderRadius: BorderRadius.circular(10)),
                child: Text(st.label, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: st.color)),
              ),
            ],
          ),
          if (cardNo.isNotEmpty || place.isNotEmpty) ...[
            const SizedBox(height: 10),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(color: _bg, borderRadius: BorderRadius.circular(10)),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  if (cardNo.isNotEmpty)
                    Text('Số thẻ / CCCD: $cardNo', style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: _ink)),
                  if (place.isNotEmpty)
                    Text('Nơi ĐK KCB: $place', style: const TextStyle(fontSize: 12, color: _muted)),
                ],
              ),
            ),
          ],
          if (note.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text('Ghi chú Lễ tân: $note', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Color(0xFF475569))),
          ],
          const SizedBox(height: 10),
          Row(
            children: [
              if (filePath.isNotEmpty)
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: () => _openImageViewer(d),
                    icon: const Icon(Icons.visibility_outlined, size: 15),
                    label: const Text('Xem ảnh', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                    style: OutlinedButton.styleFrom(
                      foregroundColor: _brandBlue,
                      side: const BorderSide(color: Color(0xFFBFDBFE)),
                      padding: const EdgeInsets.symmetric(vertical: 8),
                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                    ),
                  ),
                ),
              if (canWithdraw) ...[
                if (filePath.isNotEmpty) const SizedBox(width: 8),
                OutlinedButton.icon(
                  onPressed: () => _confirmWithdraw(d),
                  icon: const Icon(Icons.delete_outline_rounded, size: 15),
                  label: const Text('Thu hồi', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: const Color(0xFFDC2626),
                    side: const BorderSide(color: Color(0xFFFECACA)),
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }
}
