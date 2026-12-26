import 'dart:math' as math;
import 'dart:typed_data';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:intl/intl.dart';
import '../services/hospital_api_service.dart';
import '../theme/app_theme.dart';
import 'face_scan_screen.dart';
import 'medicore_ui.dart';

/// Nút chấm công khuôn mặt (chỉ trên Mobile) & xem phiếu lương cá nhân dành cho nhân viên.
class StaffHrActionButton extends StatelessWidget {
  final Color? iconColor;
  const StaffHrActionButton({super.key, this.iconColor});

  @override
  Widget build(BuildContext context) {
    final effectiveColor = iconColor ?? IconTheme.of(context).color ?? AppColors.primary;
    return IconButton(
      tooltip: kIsWeb ? 'Lịch sử Chấm công & Lương' : 'Chấm công Khuôn mặt & Lương',
      icon: Icon(
        kIsWeb ? Icons.fact_check_rounded : Icons.face_retouching_natural_rounded,
        color: effectiveColor,
      ),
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
  bool _gpsLoading = false;
  bool _faceEnrolled = false;
  String? _enrolledAt;
  double _matchThreshold = 0.88;
  List<double> _refDescriptor = [];

  double? _currentLat;
  double? _currentLng;
  String? _gpsError;

  List<Map<String, dynamic>> _history = [];
  List<Map<String, dynamic>> _payslips = [];
  final _fmt = NumberFormat('#,###', 'vi_VN');
  final _reasonCtrl = TextEditingController();

  Uint8List? _lastPreviewBytes;
  double? _lastSimilarity;

  @override
  void initState() {
    super.initState();
    _load();
    if (!kIsWeb) {
      _fetchDeviceGps();
    }
  }

  @override
  void dispose() {
    _reasonCtrl.dispose();
    super.dispose();
  }

  double? _distanceMeters() {
    if (_currentLat == null || _currentLng == null) return null;
    const r = 6371000.0;
    double toRad(double d) => d * math.pi / 180.0;
    final dLat = toRad(_tdmuLat - _currentLat!);
    final dLon = toRad(_tdmuLng - _currentLng!);
    final a = math.pow(math.sin(dLat / 2), 2) +
        math.cos(toRad(_currentLat!)) * math.cos(toRad(_tdmuLat)) * math.pow(math.sin(dLon / 2), 2);
    return 2 * r * math.asin(math.min(1.0, math.sqrt(a)));
  }

  Future<void> _fetchDeviceGps() async {
    if (kIsWeb) return;
    setState(() {
      _gpsLoading = true;
      _gpsError = null;
    });
    try {
      final enabled = await Geolocator.isLocationServiceEnabled();
      if (!enabled) {
        if (mounted) {
          setState(() {
            _gpsLoading = false;
            _gpsError = 'Vui lòng bật GPS / Dịch vụ định vị trên điện thoại.';
          });
        }
        return;
      }

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied || permission == LocationPermission.deniedForever) {
        if (mounted) {
          setState(() {
            _gpsLoading = false;
            _gpsError = 'Chưa được cấp quyền Vị trí để xác thực chấm công.';
          });
        }
        return;
      }

      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(accuracy: LocationAccuracy.high),
      );
      if (pos.isMocked) {
        if (mounted) {
          setState(() {
            _gpsLoading = false;
            _gpsError = 'Phát hiện vị trí giả lập (Fake GPS). Không thể chấm công.';
          });
        }
        return;
      }
      if (!mounted) return;
      setState(() {
        _currentLat = pos.latitude;
        _currentLng = pos.longitude;
        _gpsLoading = false;
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _gpsLoading = false;
          _gpsError = 'Không lấy được tọa độ GPS: $e';
        });
      }
    }
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final futures = <Future<Map<String, dynamic>>>[
        HospitalApiService.get('/nhan-vien/cham-cong/hom-nay'),
        HospitalApiService.get('/nhan-vien/phieu-luong'),
        if (!kIsWeb) HospitalApiService.get('/nhan-vien/khuon-mat/trang-thai'),
      ];
      final res = await Future.wait(futures);
      if (!mounted) return;
      final attData = res[0]['data'];
      final payData = res[1]['data'];

      var enrolled = false;
      String? enrolledAt;
      var threshold = 0.88;
      var refDesc = <double>[];
      if (!kIsWeb && res.length > 2) {
        final faceData = res[2]['data'];
        if (faceData is Map) {
          enrolled = faceData['da_dang_ky'] == true;
          enrolledAt = faceData['dang_ky_luc']?.toString();
          threshold = double.tryParse('${faceData['nguong_khop'] ?? 0.88}') ?? 0.88;
          if (faceData['face_descriptor'] is List) {
            refDesc = (faceData['face_descriptor'] as List)
                .map((e) => double.tryParse('$e') ?? 0.0)
                .toList();
          }
        }
      }

      setState(() {
        _history = attData is Map
            ? List<Map<String, dynamic>>.from(attData['history'] ?? [])
            : [];
        _payslips = payData is List
            ? List<Map<String, dynamic>>.from(payData)
            : [];
        _faceEnrolled = enrolled;
        _enrolledAt = enrolledAt;
        _matchThreshold = threshold;
        _refDescriptor = refDesc;
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _showSnack(String msg, {bool error = false}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(msg), backgroundColor: error ? Colors.red.shade700 : null),
    );
  }

  Future<void> _enrollReferenceFace() async {
    if (kIsWeb) return;
    final scan = await Navigator.of(context).push<FaceScanResult>(
      MaterialPageRoute(
        builder: (_) => const FaceScanScreen(
          isEnrollment: true,
          title: 'Đăng ký khuôn mặt chuẩn',
        ),
      ),
    );
    if (scan == null || !mounted) return;

    setState(() => _submitting = true);
    try {
      final res = await HospitalApiService.post('/nhan-vien/khuon-mat/dang-ky', {
        'anh_khuon_mat_base64': scan.imageBase64,
        'face_descriptor': scan.descriptor,
      });
      if (!mounted) return;
      _showSnack(res['message']?.toString() ?? 'Đã lưu khuôn mặt chuẩn', error: res['success'] != true);
      if (res['success'] == true) {
        setState(() {
          _lastPreviewBytes = scan.imageBytes;
          _lastSimilarity = 1.0;
        });
        await _load();
      }
    } catch (e) {
      _showSnack('Lỗi đăng ký khuôn mặt chuẩn: $e', error: true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _scanAndCheckIn() async {
    if (kIsWeb) {
      _showSnack('Website không hỗ trợ chấm công quét khuôn mặt.', error: true);
      return;
    }
    if (!_faceEnrolled || _refDescriptor.isEmpty) {
      _showSnack('Vui lòng đăng ký khuôn mặt chuẩn lần đầu trước khi chấm công.', error: true);
      return;
    }
    if (_currentLat == null || _currentLng == null) {
      await _fetchDeviceGps();
      if (!mounted) return;
      if (_currentLat == null || _currentLng == null) {
        _showSnack(_gpsError ?? 'Chưa lấy được vị trí GPS.', error: true);
        return;
      }
    }

    final scan = await Navigator.of(context).push<FaceScanResult>(
      MaterialPageRoute(
        builder: (_) => FaceScanScreen(
          isEnrollment: false,
          referenceDescriptor: _refDescriptor,
          matchThreshold: _matchThreshold,
          title: 'Quét khuôn mặt Check-in',
        ),
      ),
    );
    if (scan == null || !mounted) return;

    setState(() => _submitting = true);
    try {
      final res = await HospitalApiService.post('/nhan-vien/cham-cong/check-in', {
        'vi_do': _currentLat,
        'kinh_do': _currentLng,
        'anh_khuon_mat_base64': scan.imageBase64,
        'face_descriptor': scan.descriptor,
      });
      if (!mounted) return;
      _showSnack(res['message']?.toString() ?? 'Đã chấm công', error: res['success'] != true);
      if (res['success'] == true) {
        setState(() {
          _lastPreviewBytes = scan.imageBytes;
          _lastSimilarity = scan.similarity;
        });
        await _load();
      }
    } catch (e) {
      _showSnack('Lỗi check-in: $e', error: true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  Future<void> _scanAndCheckOut() async {
    if (kIsWeb) {
      _showSnack('Website không hỗ trợ chấm công.', error: true);
      return;
    }
    if (!_faceEnrolled || _refDescriptor.isEmpty) {
      _showSnack('Vui lòng đăng ký khuôn mặt chuẩn trước khi chấm công ra ca.', error: true);
      return;
    }
    if (_currentLat == null || _currentLng == null) {
      await _fetchDeviceGps();
      if (_currentLat == null || _currentLng == null) {
        _showSnack(_gpsError ?? 'Chưa lấy được vị trí GPS.', error: true);
        return;
      }
    }

    final dist = _distanceMeters();
    if (dist != null && dist > 500 && _reasonCtrl.text.trim().isEmpty) {
      _showSnack('Check-out ngoài vị trí cần nhập lý do trước khi quét khuôn mặt.', error: true);
      return;
    }
    if (!mounted) return;

    final scan = await Navigator.of(context).push<FaceScanResult>(
      MaterialPageRoute(
        builder: (_) => FaceScanScreen(
          isEnrollment: false,
          referenceDescriptor: _refDescriptor,
          matchThreshold: _matchThreshold,
          title: 'Quét khuôn mặt Check-out',
        ),
      ),
    );
    if (scan == null || !mounted) return;

    setState(() => _submitting = true);
    try {
      final res = await HospitalApiService.post('/nhan-vien/cham-cong/check-out', {
        'vi_do': _currentLat,
        'kinh_do': _currentLng,
        'ly_do_ra_ngoai': _reasonCtrl.text.trim(),
        'anh_checkout_base64': scan.imageBase64,
        'face_descriptor': scan.descriptor,
      });
      if (!mounted) return;
      _showSnack(res['message']?.toString() ?? 'Đã check-out', error: res['success'] != true);
      if (res['success'] == true) {
        setState(() {
          _lastPreviewBytes = scan.imageBytes;
          _lastSimilarity = scan.similarity;
        });
        await _load();
      }
    } catch (e) {
      _showSnack('Lỗi check-out: $e', error: true);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final distVal = _distanceMeters();
    final dist = distVal?.round();
    final inRange = dist != null && dist <= 500;

    Widget content(ScrollController? ctrl) => Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : ListView(
                  controller: ctrl,
                  children: [
                    Text(
                      kIsWeb ? 'Lịch sử Chấm công & Phiếu lương' : 'Chấm công Khuôn mặt & Định vị',
                      style: AppText.title3,
                    ),
                    const SizedBox(height: 4),
                    Text('Bệnh viện MediCore - ĐH Thủ Dầu Một (Bán kính 500m)', style: AppText.caption),
                    const SizedBox(height: 10),

                    if (kIsWeb) ...[
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: Colors.amber.withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: Colors.amber.shade700.withValues(alpha: 0.4)),
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Icon(Icons.phone_android_rounded, color: Colors.amber.shade900, size: 22),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'Website không hỗ trợ chấm công quét khuôn mặt',
                                    style: TextStyle(fontSize: 13, fontWeight: FontWeight.w800, color: Colors.amber.shade900),
                                  ),
                                  const SizedBox(height: 4),
                                  const Text(
                                    'Chức năng chấm công chỉ thực hiện trên ứng dụng điện thoại MediCore bằng cách bật camera trực tiếp. Trên Website chỉ hỗ trợ xem lịch sử chấm công và phiếu lương.',
                                    style: TextStyle(fontSize: 12, color: Colors.black87, height: 1.35),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ] else ...[
                      // Trạng thái GPS thực từ thiết bị
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: (_gpsError != null ? Colors.red : (inRange ? Colors.green : Colors.orange))
                              .withValues(alpha: 0.08),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: (_gpsError != null ? Colors.red : (inRange ? Colors.green : Colors.orange))
                                .withValues(alpha: 0.4),
                          ),
                        ),
                        child: Row(
                          children: [
                            Icon(
                              _gpsError != null ? Icons.location_off_rounded : Icons.my_location_rounded,
                              color: _gpsError != null ? Colors.red.shade700 : (inRange ? Colors.green.shade800 : Colors.orange.shade800),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                _gpsLoading
                                    ? 'Đang lấy tọa độ GPS từ thiết bị...'
                                    : (_gpsError ??
                                        (dist == null
                                            ? 'Chưa có tọa độ GPS'
                                            : (inRange
                                                ? 'Cách ĐH Thủ Dầu Một: ${dist}m (Hợp lệ Check-in & Check-out)'
                                                : 'Cách ĐH Thủ Dầu Một: ${dist}m (Ngoài 500m: Chỉ Check-out kèm lý do)'))),
                                style: TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                  color: _gpsError != null
                                      ? Colors.red.shade800
                                      : (inRange ? Colors.green.shade800 : Colors.orange.shade800),
                                ),
                              ),
                            ),
                            IconButton(
                              tooltip: 'Cập nhật GPS',
                              onPressed: _gpsLoading ? null : _fetchDeviceGps,
                              icon: const Icon(Icons.refresh_rounded, size: 20),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 12),

                      if (!_faceEnrolled) ...[
                        // Chưa có khuôn mặt chuẩn -> Bắt buộc quét đăng ký lần đầu
                        Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: AppColors.primary.withValues(alpha: 0.07),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: AppColors.primary.withValues(alpha: 0.35)),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              const Text(
                                'BƯỚC BẮT BUỘC LẦN ĐẦU: QUÉT KHUÔN MẶT CHUẨN',
                                style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: AppColors.primary),
                              ),
                              const SizedBox(height: 6),
                              const Text(
                                'Bạn chưa có dữ liệu khuôn mặt chuẩn. Hãy bật camera để lấy mẫu khuôn mặt chuẩn trước; các lần chấm công vào/ra ca tiếp theo hệ thống sẽ đối chiếu với mẫu này.',
                                style: TextStyle(fontSize: 12, height: 1.35),
                              ),
                              const SizedBox(height: 10),
                              SizedBox(
                                width: double.infinity,
                                child: ElevatedButton.icon(
                                  onPressed: _submitting ? null : _enrollReferenceFace,
                                  icon: const Icon(Icons.face_retouching_natural_rounded, size: 18),
                                  label: Text(_submitting ? 'Đang lưu...' : 'Bật Camera quét khuôn mặt chuẩn'),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ] else ...[
                        // Đã có khuôn mặt chuẩn -> Hiển thị trạng thái & nút Check-in / Check-out quét đối chiếu
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
                          decoration: BoxDecoration(
                            color: Colors.teal.withValues(alpha: 0.08),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: Colors.teal.withValues(alpha: 0.35)),
                          ),
                          child: Row(
                            children: [
                              const Icon(Icons.verified_user_rounded, color: Colors.teal, size: 20),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  'Đã lưu khuôn mặt chuẩn${_enrolledAt != null ? ' ($_enrolledAt)' : ''}',
                                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Colors.teal),
                                ),
                              ),
                            ],
                          ),
                        ),
                        if (_lastPreviewBytes != null) ...[
                          const SizedBox(height: 10),
                          ClipRRect(
                            borderRadius: BorderRadius.circular(12),
                            child: Image.memory(_lastPreviewBytes!, height: 130, width: double.infinity, fit: BoxFit.cover),
                          ),
                          if (_lastSimilarity != null)
                            Padding(
                              padding: const EdgeInsets.only(top: 4),
                              child: Text(
                                'Độ khớp khuôn mặt gần nhất: ${(_lastSimilarity! * 100).toStringAsFixed(1)}%',
                                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Colors.teal),
                              ),
                            ),
                        ],
                        const SizedBox(height: 12),
                        ElevatedButton.icon(
                          onPressed: _submitting ? null : _scanAndCheckIn,
                          icon: const Icon(Icons.login_rounded, size: 18),
                          label: Text(_submitting ? 'Đang xử lý...' : 'Quét khuôn mặt & Check-in Ca'),
                        ),
                        const SizedBox(height: 12),
                        if (!inRange) ...[
                          TextField(
                            controller: _reasonCtrl,
                            decoration: const InputDecoration(
                              labelText: 'Lý do chấm công ra ngoài vị trí *',
                              hintText: 'VD: Đi công tác / về nhà sau khi trực cấp cứu...',
                            ),
                          ),
                          const SizedBox(height: 8),
                        ],
                        OutlinedButton.icon(
                          onPressed: _submitting ? null : _scanAndCheckOut,
                          icon: const Icon(Icons.logout_rounded, size: 18),
                          label: Text(
                            inRange
                                ? 'Quét khuôn mặt & Check-out Ca'
                                : 'Quét khuôn mặt & Check-out ngoài vị trí',
                          ),
                        ),
                      ],
                    ],

                    const SizedBox(height: 16),
                    Text('LỊCH SỬ CHẤM CÔNG GẦN ĐÂY', style: AppText.caption.copyWith(fontWeight: FontWeight.w700)),
                    const SizedBox(height: 6),
                    if (_history.isEmpty)
                      const Text('Chưa có lượt chấm công nào.', style: AppText.caption)
                    else
                      ..._history.take(5).map((h) {
                        final simIn = double.tryParse('${h['diem_tuong_dong_checkin'] ?? ''}');
                        final simOut = double.tryParse('${h['diem_tuong_dong_checkout'] ?? ''}');
                        final simNote = [
                          if (simIn != null) 'Khớp vào ${(simIn * 100).toStringAsFixed(1)}%',
                          if (simOut != null) 'Khớp ra ${(simOut * 100).toStringAsFixed(1)}%',
                        ].join(' • ');
                        return Card(
                          margin: const EdgeInsets.only(bottom: 6),
                          child: ListTile(
                            dense: true,
                            title: Text('${h['ngay']} • ${h['loai_ca']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                            subtitle: Text(
                              'Vào: ${h['gio_checkin'] ?? '-'} • Ra: ${h['gio_checkout'] ?? 'Chưa'}'
                              '${h['checkout_ngoai_vi_tri'] == 1 ? ' (Ra ngoài VT)' : ''}'
                              '${simNote.isNotEmpty ? '\n$simNote' : ''}',
                            ),
                            trailing: MediCoreBadge(text: '${h['trang_thai'] ?? ''}'),
                          ),
                        );
                      }),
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
                            subtitle: Text('Công: ${p['so_ngay_cong'] ?? 0} • Ca khám: ${p['so_ca_kham'] ?? 0} • KPI: ${_fmt.format(kpi)} đ'),
                            trailing: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              crossAxisAlignment: CrossAxisAlignment.end,
                              children: [
                                Text('${_fmt.format(total)} đ', style: const TextStyle(fontWeight: FontWeight.w800, color: Colors.teal)),
                                Text('${p['trang_thai'] ?? ''}', style: AppText.caption),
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
      initialChildSize: 0.85,
      maxChildSize: 0.95,
      minChildSize: 0.5,
      expand: false,
      builder: (_, ctrl) => content(ctrl),
    );
  }
}
