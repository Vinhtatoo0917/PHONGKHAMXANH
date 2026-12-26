import 'dart:async';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:phongkhamfy/services/hospital_api_service.dart';
import 'package:phongkhamfy/widgets/qr_code_box.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:webview_flutter/webview_flutter.dart';

Future<bool?> showPayosQrModal(
  BuildContext context, {
  required String paymentUrl,
  required String maHoaDon,
  String? orderCode,
  String? qrCode,
  double? soTien,
  String? loaiHoaDon,
  String? tenBenhNhan,
}) {
  return showDialog<bool>(
    context: context,
    barrierDismissible: false,
    builder: (_) => Dialog(
      insetPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 20),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(24)),
      clipBehavior: Clip.antiAlias,
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 440, maxHeight: 760),
        child: VNPayPaymentView(
          paymentUrl: paymentUrl,
          maHoaDon: maHoaDon,
          orderCode: orderCode,
          qrCode: qrCode,
          soTien: soTien,
          loaiHoaDon: loaiHoaDon,
          tenBenhNhan: tenBenhNhan,
          asModal: true,
        ),
      ),
    ),
  );
}

class VNPayPaymentView extends StatefulWidget {
  final String paymentUrl;
  final String maHoaDon;
  final String? orderCode;
  final String? qrCode;
  final double? soTien;
  final String? loaiHoaDon;
  final String? tenBenhNhan;
  final bool asModal;

  const VNPayPaymentView({
    super.key,
    required this.paymentUrl,
    required this.maHoaDon,
    this.orderCode,
    this.qrCode,
    this.soTien,
    this.loaiHoaDon,
    this.tenBenhNhan,
    this.asModal = false,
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
  bool _confirmingSandbox = false;
  DateTime? _lastCheckedAt;
  String _statusNote = 'Đang tự động đối soát trạng thái mỗi 3 giây...';
  Timer? _checkPaymentTimer;

  @override
  void initState() {
    super.initState();
    if (kIsWeb) {
      if ((widget.qrCode ?? '').isEmpty && !widget.asModal) {
        _launchWebPayment();
      }
    } else if (!widget.asModal || (widget.qrCode ?? '').isEmpty) {
      _initializeWebView();
    }
    _startPaymentCheck();
  }

  Future<void> _confirmSandboxInline() async {
    final code = widget.orderCode ?? '';
    if (code.isEmpty || _confirmingSandbox) return;
    setState(() => _confirmingSandbox = true);
    try {
      await HospitalApiService.post('/payos/sandbox/$code/confirm', {});
      if (!mounted || _hasPopped) return;
      await _checkPaymentStatus(manual: true);
    } finally {
      if (mounted) setState(() => _confirmingSandbox = false);
    }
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
              'Trình duyệt có thể đang chặn cửa sổ bật lên. Vui lòng bấm "Mở cổng thanh toán PayOS".',
            ),
          ),
        );
      }
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Không thể mở liên kết thanh toán PayOS')),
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
      );
    final initialUri = Uri.tryParse(widget.paymentUrl);
    if (initialUri != null && initialUri.hasScheme) {
      _webViewController?.loadRequest(initialUri);
    } else {
      _isLoading = false;
    }
  }

  void _cancelAndBack() {
    if (_hasPopped || !mounted) return;
    _hasPopped = true;
    _checkPaymentTimer?.cancel();
    Navigator.pop(context, false);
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
    if ((!url.contains('/payos/return') && !url.contains('/payos/cancel') && !url.contains('/vnpay/return')) || _hasPopped) return;

    _checkPaymentTimer?.cancel();
    final uri = Uri.tryParse(url);
    final isPayosCancel = url.contains('/payos/cancel') || uri?.queryParameters['cancel'] == 'true';
    final payosStatus = uri?.queryParameters['status']?.toUpperCase();
    final payosCode = uri?.queryParameters['code'];
    final vnpCode = uri?.queryParameters['vnp_ResponseCode'];

    if (!mounted) return;

    final isOk = url.contains('/payos/')
        ? (!isPayosCancel && (payosStatus == 'PAID' || payosCode == '00'))
        : (vnpCode == '00');

    if (!isOk) {
      _finishWithResult(
        false,
        message: 'Thanh toán PayOS chưa hoàn tất hoặc đã hủy.',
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
      final res = await HospitalApiService.post('/payos/verify-payment', {
        'maHoaDon': widget.maHoaDon,
        if (widget.orderCode != null && widget.orderCode!.isNotEmpty)
          'orderCode': widget.orderCode,
      });
      if (!mounted || _hasPopped) return false;

      if (res['success'] == true && res['data'] is Map) {
        final data = Map<String, dynamic>.from(res['data'] as Map);
        final status = (data['trangThai']?.toString() ?? data['TrangThai']?.toString() ?? '').toLowerCase();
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
                  'Chưa nhận được xác nhận từ PayOS. Vui lòng hoàn tất thanh toán ở tab PayOS.'),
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
    return (kIsWeb || widget.asModal) ? _buildWebVersion() : _buildMobileVersion();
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
                          onPressed: _cancelAndBack,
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
                                'Thanh toán PayOS #HD${widget.maHoaDon}',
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
                              'Đang chờ xác nhận từ PayOS',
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
                            if ((widget.qrCode ?? '').isNotEmpty) ...[
                              Container(
                                padding: const EdgeInsets.all(14),
                                decoration: BoxDecoration(
                                  color: Colors.white,
                                  borderRadius: BorderRadius.circular(16),
                                  border: Border.all(
                                      color: const Color(0xFFCBD5E1)),
                                ),
                                child: Column(
                                  children: [
                                    const Text(
                                      'Quét mã VietQR bằng App Ngân hàng',
                                      style: TextStyle(
                                        fontSize: 12.5,
                                        fontWeight: FontWeight.w800,
                                        color: _brandDark,
                                      ),
                                    ),
                                    const SizedBox(height: 10),
                                    QrCodeBox(
                                      data: widget.qrCode!,
                                      size: 185,
                                    ),
                                    const SizedBox(height: 8),
                                    const Text(
                                      'Quét bằng điện thoại (cùng Wi-Fi) hoặc bấm nút bên dưới để xác nhận',
                                      textAlign: TextAlign.center,
                                      style: TextStyle(
                                        fontSize: 11,
                                        color: _muted,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 14),
                            ],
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
                                    '1. Hoàn tất thanh toán trên trang PayOS vừa mở.\n'
                                    '2. Hệ thống tự động đối soát trạng thái hóa đơn với Thu ngân.\n'
                                    '3. Nếu trang PayOS chưa tự mở, bấm nút bên dưới.',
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
                            if (widget.paymentUrl.contains('/payos/sandbox/') &&
                                (widget.orderCode ?? '').isNotEmpty) ...[
                              SizedBox(
                                width: double.infinity,
                                child: FilledButton.icon(
                                  onPressed: _confirmingSandbox
                                      ? null
                                      : _confirmSandboxInline,
                                  icon: _confirmingSandbox
                                      ? const SizedBox(
                                          width: 16,
                                          height: 16,
                                          child: CircularProgressIndicator(
                                            strokeWidth: 2,
                                            color: Colors.white,
                                          ),
                                        )
                                      : const Icon(
                                          Icons.qr_code_scanner_rounded,
                                          size: 18,
                                        ),
                                  label: Text(
                                    _confirmingSandbox
                                        ? 'Đang xác nhận...'
                                        : '✓ Giả lập Quét QR & Thanh toán ngay',
                                    style: const TextStyle(
                                        fontWeight: FontWeight.w700),
                                  ),
                                  style: FilledButton.styleFrom(
                                    backgroundColor: const Color(0xFF059669),
                                    padding: const EdgeInsets.symmetric(
                                        vertical: 13),
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(14),
                                    ),
                                  ),
                                ),
                              ),
                              const SizedBox(height: 10),
                            ],
                            SizedBox(
                              width: double.infinity,
                              child: FilledButton.icon(
                                onPressed: _launchWebPayment,
                                icon: const Icon(Icons.open_in_new_rounded,
                                    size: 18),
                                label: const Text(
                                  'Mở cổng thanh toán PayOS',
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
                              onPressed: _cancelAndBack,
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
          title: Text('Thanh toán PayOS #HD${widget.maHoaDon}'),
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
