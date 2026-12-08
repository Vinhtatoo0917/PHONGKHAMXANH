import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:image_picker/image_picker.dart';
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
  static const _canvas = Color(0xFFF6F7F9);
  static const _ink = Color(0xFF0F172A);
  static const _muted = Color(0xFF64748B);
  static const _border = Color(0xFFE5E7EB);

  bool _loading = true;
  bool _submitting = false;
  List<Map<String, dynamic>> _docs = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await HospitalApiService.get('/benhnhan/giay-to-bhyt');
      if (mounted) {
        setState(() {
          _docs = List<Map<String, dynamic>>.from(
            (res['data'] as List? ?? []).map((e) => Map<String, dynamic>.from(e as Map)),
          );
          _loading = false;
        });
      }
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  InputDecoration _fieldDecor(String label) {
    return InputDecoration(
      labelText: label,
      filled: true,
      fillColor: _canvas,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: _border),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: _border),
      ),
    );
  }

  Future<void> _openUploadDialog() async {
    String docType = 'the_bhyt';
    String cardNo = '';
    String placeName = '';
    XFile? picked;

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          backgroundColor: Colors.white,
          surfaceTintColor: Colors.transparent,
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          title: const Text(
            'Tải lên giấy tờ BHYT / Chuyển tuyến',
            style: TextStyle(fontWeight: FontWeight.w700, fontSize: 16.5, color: _ink),
          ),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: docType,
                  decoration: _fieldDecor('Loại giấy tờ'),
                  items: const [
                    DropdownMenuItem(value: 'the_bhyt', child: Text('Thẻ BHYT')),
                    DropdownMenuItem(value: 'giay_chuyen_tuyen', child: Text('Giấy chuyển tuyến')),
                    DropdownMenuItem(value: 'cccd', child: Text('CCCD gắn chip')),
                  ],
                  onChanged: (v) => setS(() => docType = v ?? 'the_bhyt'),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  onChanged: (v) => cardNo = v,
                  decoration: _fieldDecor('Số thẻ BHYT / Số giấy tờ'),
                ),
                const SizedBox(height: 12),
                TextFormField(
                  onChanged: (v) => placeName = v,
                  decoration: _fieldDecor('Nơi đăng ký KCB ban đầu'),
                ),
                const SizedBox(height: 14),
                OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(
                    foregroundColor: _ink,
                    padding: const EdgeInsets.symmetric(vertical: 13, horizontal: 12),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                    side: BorderSide(color: picked != null ? const Color(0xFF0D9488) : _border),
                  ),
                  onPressed: () async {
                    final img = await ImagePicker().pickImage(source: ImageSource.gallery, imageQuality: 85);
                    if (img != null) setS(() => picked = img);
                  },
                  icon: Icon(
                    picked == null ? Icons.upload_file_rounded : Icons.check_circle_outline_rounded,
                    size: 18,
                    color: picked != null ? const Color(0xFF0D9488) : _muted,
                  ),
                  label: Text(
                    picked == null ? 'Chọn ảnh giấy tờ' : 'Đã chọn: ${picked!.name}',
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              style: TextButton.styleFrom(foregroundColor: _muted),
              child: const Text('Hủy'),
            ),
            FilledButton(
              style: FilledButton.styleFrom(
                backgroundColor: _ink,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
              ),
              onPressed: picked == null ? null : () => Navigator.pop(ctx, true),
              child: const Text('Gửi duyệt'),
            ),
          ],
        ),
      ),
    );

    if (ok == true && picked != null) {
      setState(() => _submitting = true);
      try {
        final prefs = await SharedPreferences.getInstance();
        final token = await SessionManager.getTokenStatic() ?? prefs.getString('token');
        final req = http.MultipartRequest('POST', Uri.parse('${ApiConfig.baseUrl}/benhnhan/giay-to-bhyt'));
        if (token != null && token.isNotEmpty) req.headers['Authorization'] = 'Bearer $token';
        req.headers['Accept'] = 'application/json';
        req.fields['loai_giay_to'] = docType;
        if (cardNo.trim().isNotEmpty) req.fields['so_the_bhyt'] = cardNo.trim();
        if (placeName.trim().isNotEmpty) req.fields['noi_dk_kcb'] = placeName.trim();
        final bytes = await picked!.readAsBytes();
        req.files.add(http.MultipartFile.fromBytes('file', bytes, filename: picked!.name));

        final streamed = await req.send();
        final body = await streamed.stream.bytesToString();
        final parsed = jsonDecode(body) as Map<String, dynamic>;
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(parsed['message']?.toString() ?? 'Đã tải lên giấy tờ')),
        );
        await _load();
      } catch (e) {
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Lỗi tải lên: $e')));
        }
      } finally {
        if (mounted) setState(() => _submitting = false);
      }
    }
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

  Color _statusColor(String s) {
    if (s == 'da_duyet') return const Color(0xFF059669);
    if (s == 'tu_choi') return const Color(0xFFDC2626);
    return const Color(0xFFD97706);
  }

  String _statusLabel(String s) {
    if (s == 'da_duyet') return 'Đã duyệt';
    if (s == 'tu_choi') return 'Từ chối';
    return 'Chờ Lễ tân duyệt';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: _canvas,
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: _ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        surfaceTintColor: Colors.transparent,
        title: const Text(
          'Giấy tờ BHYT & Chuyển tuyến',
          style: TextStyle(fontSize: 17, fontWeight: FontWeight.w700, letterSpacing: -0.3),
        ),
        bottom: const PreferredSize(
          preferredSize: Size.fromHeight(1),
          child: Divider(height: 1, thickness: 1, color: _border),
        ),
        actions: [
          IconButton(onPressed: _load, tooltip: 'Làm mới', icon: const Icon(Icons.refresh_rounded, size: 22)),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: _ink,
        foregroundColor: Colors.white,
        elevation: 2,
        onPressed: _submitting ? null : _openUploadDialog,
        icon: const Icon(Icons.add_rounded, size: 20),
        label: const Text('Tải giấy tờ', style: TextStyle(fontWeight: FontWeight.w600)),
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator(strokeWidth: 2.2, color: _ink))
          : _docs.isEmpty
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 32),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Container(
                          width: 56,
                          height: 56,
                          decoration: BoxDecoration(
                            color: Colors.white,
                            shape: BoxShape.circle,
                            border: Border.all(color: _border),
                          ),
                          child: const Icon(Icons.badge_outlined, size: 24, color: _muted),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          'Chưa có giấy tờ BHYT/chuyển tuyến nào được tải lên.',
                          textAlign: TextAlign.center,
                          style: TextStyle(fontSize: 13.5, color: _muted, height: 1.45),
                        ),
                      ],
                    ),
                  ),
                )
              : RefreshIndicator(
                  color: _ink,
                  onRefresh: _load,
                  child: ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 18, 16, 92),
                    itemCount: _docs.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 12),
                    itemBuilder: (_, i) {
                      final d = _docs[i];
                      final st = d['trang_thai']?.toString() ?? 'cho_duyet';
                      final type = d['loai_giay_to']?.toString() ?? '';
                      final stColor = _statusColor(st);
                      final cardNo = (d['so_the_bhyt'] ?? '').toString();
                      final place = (d['noi_dk_kcb'] ?? '').toString();
                      final note = (d['ghi_chu_duyet'] ?? '').toString();

                      return Container(
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: _border),
                        ),
                        clipBehavior: Clip.antiAlias,
                        child: IntrinsicHeight(
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              Container(width: 4, color: stColor),
                              Expanded(
                                child: Padding(
                                  padding: const EdgeInsets.all(16),
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        children: [
                                          Expanded(
                                            child: Text(
                                              _typeLabel(type),
                                              style: const TextStyle(
                                                fontSize: 15,
                                                fontWeight: FontWeight.w700,
                                                color: _ink,
                                              ),
                                            ),
                                          ),
                                          Row(
                                            mainAxisSize: MainAxisSize.min,
                                            children: [
                                              Container(
                                                width: 6,
                                                height: 6,
                                                decoration: BoxDecoration(color: stColor, shape: BoxShape.circle),
                                              ),
                                              const SizedBox(width: 6),
                                              Text(
                                                _statusLabel(st),
                                                style: TextStyle(
                                                  fontSize: 12,
                                                  fontWeight: FontWeight.w600,
                                                  color: stColor,
                                                ),
                                              ),
                                            ],
                                          ),
                                        ],
                                      ),
                                      if (cardNo.isNotEmpty) ...[
                                        const SizedBox(height: 8),
                                        Text(
                                          cardNo,
                                          style: const TextStyle(
                                            fontSize: 15,
                                            fontWeight: FontWeight.w700,
                                            color: Color(0xFF1E293B),
                                            letterSpacing: 0.6,
                                            fontFeatures: [FontFeature.tabularFigures()],
                                          ),
                                        ),
                                      ],
                                      if (place.isNotEmpty) ...[
                                        const SizedBox(height: 4),
                                        Text(
                                          'Nơi ĐK KCB: $place',
                                          style: const TextStyle(fontSize: 12.5, color: _muted),
                                        ),
                                      ],
                                      if (note.isNotEmpty) ...[
                                        const SizedBox(height: 10),
                                        const Divider(height: 1, color: Color(0xFFF1F5F9)),
                                        const SizedBox(height: 8),
                                        Text(
                                          'Ghi chú: $note',
                                          style: const TextStyle(fontSize: 12.5, color: Color(0xFF475569)),
                                        ),
                                      ],
                                    ],
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    },
                  ),
                ),
    );
  }
}
