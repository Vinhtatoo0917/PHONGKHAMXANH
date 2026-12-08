import 'dart:convert';
import 'dart:math' as math;
import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';
import '../services/hospital_api_service.dart';
import '../theme/app_theme.dart';
import 'medicore_ui.dart';

/// Nút chấm công khuôn mặt & xem phiếu lương cá nhân dành cho Bác sĩ, Lễ tân, Điều dưỡng trên Mobile.
class StaffHrActionButton extends StatelessWidget {
  final Color iconColor;
  const StaffHrActionButton({super.key, this.iconColor = Colors.white});

  @override
  Widget build(BuildContext context) {
    return IconButton(
      tooltip: 'Chấm công Khuôn mặt & Lương',
      icon: Icon(Icons.face_retouching_natural_rounded, color: iconColor),
      onPressed: () => showStaffHrSheet(context),
    );
  }
}

void showStaffHrSheet(BuildContext context) {
  showModalBottomSheet(
    context: context,
    isScrollControlled: true,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
    ),
    builder: (_) => const StaffHrSheet(),
  );
}

class StaffHrSheet extends StatefulWidget {
  final bool asTab;
  const StaffHrSheet({super.key, this.asTab = false});

  @override
  State<StaffHrSheet> createState() => _StaffHrSheetState();
}

class _StaffHrSheetState extends State<StaffHrSheet> {
  static const double _tdmuLat = 10.9805;
  static const double _tdmuLng = 106.6745;

  bool _loading = true;
  bool _submitting = false;
  List<Map<String, dynamic>> _history = [];
  List<Map<String, dynamic>> _payslips = [];
  final _fmt = NumberFormat('#,###', 'vi_VN');
  final _picker = ImagePicker();

  final _latCtrl = TextEditingController(text: '10.9805');
  final _lngCtrl = TextEditingController(text: '106.6745');
  final _reasonCtrl = TextEditingController();

  Uint8List? _faceBytes;
  String? _faceB64;
  Uint8List? _checkoutBytes;
  String? _checkoutB64;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _latCtrl.dispose();
    _lngCtrl.dispose();
    _reasonCtrl.dispose();
    super.dispose();
  }

  double _distanceMeters() {
    final lat = double.tryParse(_latCtrl.text.trim()) ?? _tdmuLat;
    final lng = double.tryParse(_lngCtrl.text.trim()) ?? _tdmuLng;
    const r = 6371000.0;
    double toRad(double d) => d * math.pi / 180.0;
    final dLat = toRad(_tdmuLat - lat);
    final dLon = toRad(_tdmuLng - lng);
    final a = math.pow(math.sin(dLat / 2), 2) +
        math.cos(toRad(lat)) * math.cos(toRad(_tdmuLat)) * math.pow(math.sin(dLon / 2), 2);
    return 2 * r * math.asin(math.min(1.0, math.sqrt(a)));
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await Future.wait([
        HospitalApiService.get('/nhan-vien/cham-cong/hom-nay'),
        HospitalApiService.get('/nhan-vien/phieu-luong'),
      ]);
      if (!mounted) return;
      final attData = res[0]['data'];
      final payData = res[1]['data'];
      setState(() {
        _history = attData is Map
            ? List<Map<String, dynamic>>.from(attData['history'] ?? [])
            : [];
        _payslips = payData is List
            ? List<Map<String, dynamic>>.from(payData)
            : [];
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _pickImage({required bool isFace, required ImageSource source}) async {
    try {
      final file = await _picker.pickImage(
        source: source,
        preferredCameraDevice: isFace ? CameraDevice.front : CameraDevice.rear,
        maxWidth: 800,
        imageQuality: 80,
      );
      if (file == null) return;
      final bytes = await file.readAsBytes();
      final b64 = 'data:image/jpeg;base64,${base64Encode(bytes)}';
      if (!mounted) return;
      setState(() {
        if (isFace) {
          _faceBytes = bytes;
          _faceB64 = b64;
        } else {
          _checkoutBytes = bytes;
          _checkoutB64 = b64;
        }
      });
    } catch (_) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Không truy cập được camera, hãy thử chọn ảnh từ thư viện')),
        );
      }
    }
  }

  Future<void> _checkIn() async {
    if (_faceB64 == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Vui lòng quét / chụp ảnh khuôn mặt trước khi Check-in')),
      );
      return;
    }
    setState(() => _submitting = true);
    try {
      final res = await HospitalApiService.post('/nhan-vien/cham-cong/check-in', {
        'vi_do': double.tryParse(_latCtrl.text.trim()) ?? _tdmuLat,
        'kinh_do': double.tryParse(_lngCtrl.text.trim()) ?? _tdmuLng,
        'anh_khuon_mat_base64': _faceB64,
      });
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Đã chấm công')),
      );
      if (res['success'] == true) _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Lỗi check-in: $e'), backgroundColor: Colors.red),
      );
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _checkOut() async {
    final dist = _distanceMeters();
    if (dist > 500 && (_reasonCtrl.text.trim().isEmpty || _checkoutB64 == null)) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Check-out ngoài vị trí cần nhập lý do và cung cấp ảnh làm hết ca')),
      );
      return;
    }
    setState(() => _submitting = true);
    try {
      final res = await HospitalApiService.post('/nhan-vien/cham-cong/check-out', {
        'vi_do': double.tryParse(_latCtrl.text.trim()) ?? _tdmuLat,
        'kinh_do': double.tryParse(_lngCtrl.text.trim()) ?? _tdmuLng,
        'ly_do_ra_ngoai': _reasonCtrl.text.trim(),
        if (_checkoutB64 != null) 'anh_checkout_base64': _checkoutB64,
      });
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Đã check-out')),
      );
      if (res['success'] == true) _load();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Lỗi check-out: $e'), backgroundColor: Colors.red),
      );
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final dist = _distanceMeters().round();
    final inRange = dist <= 500;

    Widget content(ScrollController? ctrl) => Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : ListView(
                  controller: ctrl,
                  children: [
                  const Text('Chấm công Khuôn mặt & Định vị', style: AppText.title3),
                  const SizedBox(height: 4),
                  Text('Bệnh viện MediCore - ĐH Thủ Dầu Một (Bán kính 500m)', style: AppText.caption),
                  const SizedBox(height: 10),

                  // Vị trí GPS
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: (inRange ? Colors.green : Colors.orange).withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: (inRange ? Colors.green : Colors.orange).withValues(alpha: 0.4)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Expanded(child: TextField(controller: _latCtrl, onChanged: (_) => setState(() {}), keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Vĩ độ', isDense: true))),
                            const SizedBox(width: 8),
                            Expanded(child: TextField(controller: _lngCtrl, onChanged: (_) => setState(() {}), keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Kinh độ', isDense: true))),
                          ],
                        ),
                        const SizedBox(height: 6),
                        Text(
                          inRange
                              ? 'Cách ĐH Thủ Dầu Một: ${dist}m (Hợp lệ để Check-in & Check-out)'
                              : 'Cách ĐH Thủ Dầu Một: ${dist}m (Ngoài 500m: Chỉ Check-out kèm lý do + ảnh hết ca)',
                          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: inRange ? Colors.green.shade800 : Colors.orange.shade800),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),

                  // Bước 1: Quét khuôn mặt Check-in
                  Text('1. QUÉT KHUÔN MẶT CHECK-IN', style: AppText.caption.copyWith(fontWeight: FontWeight.w700)),
                  const SizedBox(height: 6),
                  if (_faceBytes != null)
                    ClipRRect(
                      borderRadius: BorderRadius.circular(12),
                      child: Image.memory(_faceBytes!, height: 140, width: double.infinity, fit: BoxFit.cover),
                    ),
                  const SizedBox(height: 6),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () => _pickImage(isFace: true, source: ImageSource.camera),
                          icon: const Icon(Icons.camera_front_rounded, size: 18),
                          label: const Text('Quét khuôn mặt'),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: () => _pickImage(isFace: true, source: ImageSource.gallery),
                          icon: const Icon(Icons.photo_library_rounded, size: 18),
                          label: const Text('Chọn ảnh'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  ElevatedButton.icon(
                    onPressed: _submitting ? null : _checkIn,
                    icon: const Icon(Icons.login_rounded, size: 18),
                    label: Text(_submitting ? 'Đang xử lý...' : 'Check-in Ca (Khuôn mặt + TDMU)'),
                  ),

                  const SizedBox(height: 16),
                  // Bước 2: Check-out (hỗ trợ ngoài vị trí)
                  Text('2. CHẤM CÔNG RA CA (CHECK-OUT)', style: AppText.caption.copyWith(fontWeight: FontWeight.w700)),
                  const SizedBox(height: 6),
                  if (!inRange) ...[
                    TextField(
                      controller: _reasonCtrl,
                      decoration: const InputDecoration(
                        labelText: 'Lý do chấm công ra ngoài vị trí *',
                        hintText: 'VD: Đi công tác / về nhà sau khi trực cấp cứu...',
                      ),
                    ),
                    const SizedBox(height: 8),
                    if (_checkoutBytes != null)
                      ClipRRect(
                        borderRadius: BorderRadius.circular(12),
                        child: Image.memory(_checkoutBytes!, height: 120, width: double.infinity, fit: BoxFit.cover),
                      ),
                    const SizedBox(height: 6),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () => _pickImage(isFace: false, source: ImageSource.camera),
                            icon: const Icon(Icons.camera_alt_rounded, size: 18),
                            label: const Text('Chụp ảnh hết ca *'),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () => _pickImage(isFace: false, source: ImageSource.gallery),
                            icon: const Icon(Icons.image_rounded, size: 18),
                            label: const Text('Chọn ảnh hết ca'),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                  ],
                  OutlinedButton.icon(
                    onPressed: _submitting ? null : _checkOut,
                    icon: const Icon(Icons.logout_rounded, size: 18),
                    label: Text(inRange ? 'Check-out Ca' : 'Check-out ngoài vị trí (kèm lý do & ảnh)'),
                  ),

                  const SizedBox(height: 16),
                  Text('LỊCH SỬ CHẤM CÔNG GẦN ĐÂY', style: AppText.caption.copyWith(fontWeight: FontWeight.w700)),
                  const SizedBox(height: 6),
                  if (_history.isEmpty)
                    const Text('Chưa có lượt chấm công nào.', style: AppText.caption)
                  else
                    ..._history.take(5).map((h) => Card(
                          margin: const EdgeInsets.only(bottom: 6),
                          child: ListTile(
                            dense: true,
                            title: Text('${h['ngay']} • ${h['loai_ca']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                            subtitle: Text('Vào: ${h['gio_checkin'] ?? '-'} • Ra: ${h['gio_checkout'] ?? 'Chưa'}${h['checkout_ngoai_vi_tri'] == 1 ? ' (Ra ngoài VT)' : ''}'),
                            trailing: MediCoreBadge(text: '${h['trang_thai'] ?? ''}'),
                          ),
                        )),
                  const SizedBox(height: 14),
                  Text('PHIẾU LƯƠNG HÀNG THÁNG', style: AppText.caption.copyWith(fontWeight: FontWeight.w700)),
                  const SizedBox(height: 6),
                  if (_payslips.isEmpty)
                    const Text('Chưa có phiếu lương nào.', style: AppText.caption)
                  else
                    ..._payslips.map((p) {
                      final total = double.tryParse('${p['tong_thu_nhap'] ?? 0}') ?? 0;
                      final kpi = double.tryParse('${p['thu_lao_kpi'] ?? 0}') ?? 0;
                      return Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: ListTile(
                          title: Text('Tháng ${p['thang']}/${p['nam']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: Text('Công: ${p['so_ngay_cong']} • Ca khám: ${p['so_ca_kham_hoan_thanh']} • KPI: ${_fmt.format(kpi)} đ'),
                          trailing: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              Text('${_fmt.format(total)} đ', style: const TextStyle(fontWeight: FontWeight.w800, color: AppColors.primary)),
                              Text('${p['trang_thai']}', style: const TextStyle(fontSize: 11, color: Colors.teal)),
                            ],
                          ),
                        ),
                      );
                    }),
                ],
              ),
        );

    if (widget.asTab) {
      return content(null);
    }

    return DraggableScrollableSheet(
      expand: false,
      initialChildSize: 0.85,
      maxChildSize: 0.95,
      minChildSize: 0.5,
      builder: (_, ctrl) => content(ctrl),
    );
  }
}
