import 'dart:async';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:phongkhamfy/services/hospital_api_service.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';

class VNPayPaymentView extends StatefulWidget {
  final String paymentUrl;
  final String maHoaDon;
  final double? soTien;
  final String? loaiHoaDon;
  final String? tenBenhNhan;

  const VNPayPaymentView({
    super.key,
    required this.paymentUrl,
    required this.maHoaDon,
    this.soTien,
    this.loaiHoaDon,
    this.tenBenhNhan,
  });

  @override
  State<VNPayPaymentView> createState() => _VNPayPaymentViewState();
}

class _VNPayPaymentViewState extends State<VNPayPaymentView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  final NumberFormat _moneyFormat = NumberFormat('#,###', 'vi_VN');
  final DateFormat _timeFormat = DateFormat('HH:mm:ss');

  WebViewController? _webViewController;
  bool _isLoading = true;
  bool _hasPopped = false;
  bool _isChecking = false;
  bool _manualChecking = false;
  DateTime? _lastCheckedAt;
  String _statusNote = 'Đang tự động đối soát trạng thái mỗi 3 giây...';
  Timer? _checkPaymentTimer;

  @override
  void initState() {
    super.initState();
    if (kIsWeb) {
      _launchWebPayment();
    } else {
      _initializeWebView();
    }
    _startPaymentCheck();
  }

  Future<void> _launchWebPayment() async {
    try {
      final ok = await launchUrl(
        Uri.parse(widget.paymentUrl),
        mode: LaunchMode.externalApplication,
      );
      if (!ok && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'Trình duyệt có thể đang chặn cửa sổ bật lên. Vui lòng bấm "Mở cổng thanh toán VNPay".',
            ),
          ),
        );
      }
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Không thể mở liên kết thanh toán VNPay')),
      );
    }
  }

  void _initializeWebView() {
    _webViewController = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setNavigationDelegate(
        NavigationDelegate(
          onPageStarted: (String url) {
            if (mounted) setState(() => _isLoading = true);
          },
          onPageFinished: (String url) {
            if (mounted) setState(() => _isLoading = false);
            _handleReturnUrl(url);
          },
          onWebResourceError: (WebResourceError error) {
            // Bỏ qua lỗi redirect trung gian của cổng thanh toán
          },
        ),
      )
      ..loadRequest(Uri.parse(widget.paymentUrl));
  }

  void _finishWithResult(
    bool success, {
    required String message,
    Color? color,
  }) {
    if (_hasPopped || !mounted) return;
    _hasPopped = true;
    _checkPaymentTimer?.cancel();
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor:
            color ?? (success ? const Color(0xFF0F766E) : const Color(0xFFB45309)),
      ),
    );
    Navigator.pop(context, success);
  }

  Future<void> _handleReturnUrl(String url) async {
    if (!url.contains('/vnpay/return') || _hasPopped) return;

    _checkPaymentTimer?.cancel();
    final uri = Uri.tryParse(url);
    final responseCode = uri?.queryParameters['vnp_ResponseCode'];

    if (!mounted) return;

    if (responseCode != '00') {
      _finishWithResult(
        false,
        message: 'Thanh toán VNPay chưa hoàn tất (mã: ${responseCode ?? 'Hủy'}).',
        color: const Color(0xFFDC2626),
      );
      return;
    }

    await Future.delayed(const Duration(milliseconds: 500));
    if (!mounted || _hasPopped) return;
    final verified = await _checkPaymentStatus(forceNotifyFailure: true);
    if (!verified && mounted && !_hasPopped) {
      _finishWithResult(
        false,
        message:
            'Giao dịch đang được đối soát. Vui lòng kiểm tra lại trong mục Hóa đơn của tôi.',
      );
    }
  }

  void _startPaymentCheck() {
    _checkPaymentTimer = Timer.periodic(const Duration(seconds: 3), (_) async {
      await _checkPaymentStatus();
    });
  }

  Future<bool> _checkPaymentStatus({
    bool forceNotifyFailure = false,
    bool manual = false,
  }) async {
    if (_isChecking || _hasPopped) return false;
    _isChecking = true;
    if (manual && mounted) {
      setState(() => _manualChecking = true);
    }
    try {
      final res = await HospitalApiService.post('/vnpay/verify-payment', {
        'maHoaDon': widget.maHoaDon,
      });
      if (!mounted || _hasPopped) return false;

      if (res['success'] == true && res['data'] is Map) {
        final data = Map<String, dynamic>.from(res['data'] as Map);
        final status = (data['TrangThai']?.toString() ?? '').toLowerCase();
        final isPaid = data['paid'] == true || status == 'paid';

        setState(() {
          _lastCheckedAt = DateTime.now();
          _statusNote = isPaid
              ? 'Đã xác nhận thanh toán thành công!'
              : 'Đã kiểm tra lúc ${_timeFormat.format(_lastCheckedAt!)} • Chưa ghi nhận thanh toán.';
        });

        if (isPaid) {
          _finishWithResult(
            true,
            message: 'Thanh toán hóa đơn #HD${widget.maHoaDon} thành công!',
          );
          return true;
        }
        if (status == 'can_hoan_tien') {
          _finishWithResult(
            false,
            message:
                'Lịch khám đã bị hủy trước khi thanh toán. Thu ngân sẽ đối soát hoàn tiền cho bạn.',
            color: const Color(0xFF1D4ED8),
          );
          return true;
        }
        if (status == 'cancelled' || status == 'da_huy') {
          _finishWithResult(
            false,
            message: 'Hóa đơn #HD${widget.maHoaDon} đã bị hủy.',
            color: const Color(0xFFDC2626),
          );
          return true;
        }
        if (manual && mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            const SnackBar(
              content: Text(
                  'Chưa nhận được xác nhận từ VNPay. Vui lòng hoàn tất thanh toán ở tab VNPay.'),
              duration: Duration(seconds: 2),
            ),
          );
        }
      }
      return false;
    } catch (_) {
      return false;
    } finally {
      _isChecking = false;
      if (manual && mounted) {
        setState(() => _manualChecking = false);
      }
    }
  }

  @override
  void dispose() {
    _checkPaymentTimer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return kIsWeb ? _buildWebVersion() : _buildMobileVersion();
  }

  Widget _buildWebVersion() {
    final formattedAmount = widget.soTien != null && widget.soTien! > 0
        ? '${_moneyFormat.format(widget.soTien!.round())} đ'
        : null;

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
                      BorderRadius.vertical(bottom: Radius.circular(26)),
                ),
                child: SafeArea(
                  bottom: false,
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(12, 8, 12, 18),
                    child: Row(
                      children: [
                        IconButton(
                          onPressed: () => Navigator.pop(context, false),
                          icon: const Icon(
                            Icons.arrow_back_ios_new_rounded,
                            color: Colors.white,
                            size: 20,
                          ),
                        ),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Thanh toán VNPay #HD${widget.maHoaDon}',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 17.5,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                              const Text(
                                'Cổng thanh toán điện tử bảo mật HMAC-SHA512',
                                style: TextStyle(
                                  color: Colors.white70,
                                  fontSize: 11.5,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              Expanded(
                child: SingleChildScrollView(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    children: [
                      // Invoice summary card
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.all(18),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(20),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.04),
                              blurRadius: 12,
                              offset: const Offset(0, 4),
                            ),
                          ],
                        ),
                        child: Column(
                          children: [
                            Container(
                              width: 58,
                              height: 58,
                              decoration: BoxDecoration(
                                color: const Color(0xFFFFF7ED),
                                borderRadius: BorderRadius.circular(18),
                                border: Border.all(
                                    color: const Color(0xFFFED7AA)),
                              ),
                              child: const Center(
                                child: SizedBox(
                                  width: 28,
                                  height: 28,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 3,
                                    color: Color(0xFFEA580C),
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(height: 14),
                            const Text(
                              'Đang chờ xác nhận từ VNPay',
                              textAlign: TextAlign.center,
                              style: TextStyle(
                                fontSize: 17,
                                fontWeight: FontWeight.w800,
                                color: _ink,
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              _statusNote,
                              textAlign: TextAlign.center,
                              style:
                                  const TextStyle(fontSize: 12.5, color: _muted),
                            ),
                            const SizedBox(height: 16),
                            Container(
                              width: double.infinity,
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: _bg,
                                borderRadius: BorderRadius.circular(14),
                              ),
                              child: Column(
                                children: [
                                  _infoRow('Mã hóa đơn', '#HD${widget.maHoaDon}'),
                                  if ((widget.tenBenhNhan ?? '').isNotEmpty)
                                    _infoRow('Bệnh nhân', widget.tenBenhNhan!),
                                  if ((widget.loaiHoaDon ?? '').isNotEmpty)
                                    _infoRow('Loại hóa đơn', widget.loaiHoaDon!),
                                  if (formattedAmount != null)
                                    _infoRow(
                                      'Số tiền thanh toán',
                                      formattedAmount,
                                      highlight: true,
                                    ),
                                ],
                              ),
                            ),
                            const SizedBox(height: 16),
                            // 3-step guide
                            Container(
                              width: double.infinity,
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: const Color(0xFFEFF6FF),
                                borderRadius: BorderRadius.circular(14),
                                border:
                                    Border.all(color: const Color(0xFFBFDBFE)),
                              ),
                              child: const Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'Hướng dẫn hoàn tất thanh toán',
                                    style: TextStyle(
                                      fontSize: 12.5,
                                      fontWeight: FontWeight.w800,
                                      color: _brandDark,
                                    ),
                                  ),
                                  SizedBox(height: 6),
                                  Text(
                                    '1. Hoàn tất thanh toán trên trang VNPay vừa mở.\n'
                                    '2. Hệ thống tự động đối soát trạng thái hóa đơn với Thu ngân.\n'
                                    '3. Nếu trang VNPay chưa tự mở, bấm nút bên dưới.',
                                    style: TextStyle(
                                      fontSize: 12,
                                      height: 1.45,
                                      color: Color(0xFF1E3A8A),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(height: 18),
                            SizedBox(
                              width: double.infinity,
                              child: FilledButton.icon(
                                onPressed: _launchWebPayment,
                                icon: const Icon(Icons.open_in_new_rounded,
                                    size: 18),
                                label: const Text(
                                  'Mở cổng thanh toán VNPay',
                                  style: TextStyle(fontWeight: FontWeight.w800),
                                ),
                                style: FilledButton.styleFrom(
                                  backgroundColor: const Color(0xFFEA580C),
                                  padding:
                                      const EdgeInsets.symmetric(vertical: 13),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(13),
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(height: 10),
                            SizedBox(
                              width: double.infinity,
                              child: OutlinedButton.icon(
                                onPressed: _manualChecking
                                    ? null
                                    : () => _checkPaymentStatus(manual: true),
                                icon: _manualChecking
                                    ? const SizedBox(
                                        width: 15,
                                        height: 15,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          color: _brandBlue,
                                        ),
                                      )
                                    : const Icon(Icons.verified_outlined,
                                        size: 18),
                                label: Text(
                                  _manualChecking
                                      ? 'Đang kiểm tra...'
                                      : 'Kiểm tra trạng thái ngay',
                                  style: const TextStyle(
                                      fontWeight: FontWeight.w700),
                                ),
                                style: OutlinedButton.styleFrom(
                                  foregroundColor: _brandBlue,
                                  side: const BorderSide(
                                      color: Color(0xFFBFDBFE)),
                                  padding:
                                      const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(13),
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(height: 8),
                            TextButton(
                              onPressed: () => Navigator.pop(context, false),
                              style: TextButton.styleFrom(
                                  foregroundColor: _muted),
                              child: const Text('Quay lại danh sách hóa đơn'),
                            ),
                          ],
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

  Widget _infoRow(String label, String value, {bool highlight = false}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        children: [
          Text(label, style: const TextStyle(fontSize: 12.5, color: _muted)),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: TextStyle(
                fontSize: highlight ? 15.5 : 13,
                fontWeight: highlight ? FontWeight.w900 : FontWeight.w700,
                color: highlight ? _brandBlue : _ink,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMobileVersion() {
    if (_webViewController == null) {
      return Scaffold(
        backgroundColor: _bg,
        appBar: AppBar(
          backgroundColor: _brandDark,
          foregroundColor: Colors.white,
          title: Text('Thanh toán VNPay #HD${widget.maHoaDon}'),
          elevation: 0,
        ),
        body: const Center(
          child: CircularProgressIndicator(color: _brandBlue),
        ),
      );
    }

    return Scaffold(
      backgroundColor: _bg,
      appBar: AppBar(
        backgroundColor: _brandDark,
        foregroundColor: Colors.white,
        title: Text(
          'Thanh toán VNPay #HD${widget.maHoaDon}',
          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
        ),
        elevation: 0,
        actions: [
          IconButton(
            tooltip: 'Kiểm tra trạng thái',
            onPressed: () => _checkPaymentStatus(manual: true),
            icon: const Icon(Icons.verified_outlined),
          ),
        ],
      ),
      body: Stack(
        children: [
          WebViewWidget(controller: _webViewController!),
          if (_isLoading)
            Positioned(
              bottom: 16,
              left: 16,
              right: 16,
              child: Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                decoration: BoxDecoration(
                  color: _brandDark.withValues(alpha: 0.92),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: const Row(
                  children: [
                    SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        valueColor: AlwaysStoppedAnimation<Color>(Colors.white),
                      ),
                    ),
                    SizedBox(width: 12),
                    Text(
                      'Đang tải cổng thanh toán VNPay...',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 13.5,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
