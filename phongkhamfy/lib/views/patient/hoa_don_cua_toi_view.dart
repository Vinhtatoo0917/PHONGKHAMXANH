import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';
import '../../services/hospital_print_service.dart';
import '../../widgets/qr_code_box.dart';
import 'vnpay_payment_view.dart';

class HoaDonCuaToiView extends StatefulWidget {
  const HoaDonCuaToiView({super.key});

  @override
  State<HoaDonCuaToiView> createState() => _HoaDonCuaToiViewState();
}

class _HoaDonCuaToiViewState extends State<HoaDonCuaToiView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  final NumberFormat _moneyFormat = NumberFormat('#,###', 'vi_VN');
  final DateFormat _dateFormat = DateFormat('dd/MM/yyyy HH:mm');
  final TextEditingController _searchCtrl = TextEditingController();

  String _filterStatus = 'all'; // all | pending | paid | other
  String _query = '';
  List<Map<String, dynamic>> _invoices = [];
  bool _isLoading = true;
  bool _creatingPayment = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadInvoices();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  double _toDouble(dynamic v) =>
      v is num ? v.toDouble() : (double.tryParse(v?.toString() ?? '0') ?? 0);

  String _vnd(dynamic v) => '${_moneyFormat.format(_toDouble(v).round())} đ';

  String _formatDate(dynamic raw) {
    if (raw is DateTime) return _dateFormat.format(raw);
    final dt = DateTime.tryParse(raw?.toString() ?? '');
    return dt != null ? _dateFormat.format(dt) : (raw?.toString() ?? '—');
  }

  String _normStatus(Map<String, dynamic> inv) =>
      (inv['TrangThai']?.toString() ?? '').trim().toLowerCase();

  bool _isPaid(Map<String, dynamic> inv) => _normStatus(inv) == 'paid';

  bool _isPartial(Map<String, dynamic> inv) =>
      _normStatus(inv) == 'thanh_toan_1_phan';

  bool _isRefundPending(Map<String, dynamic> inv) =>
      _normStatus(inv) == 'can_hoan_tien';

  bool _isCancelledOrRefunded(Map<String, dynamic> inv) {
    final st = _normStatus(inv);
    return st == 'cancelled' ||
        st == 'da_huy' ||
        st == 'da_hoan_tien' ||
        st == 'refunded';
  }

  bool _isPayable(Map<String, dynamic> inv) {
    if (_isPaid(inv) || _isRefundPending(inv) || _isCancelledOrRefunded(inv)) {
      return false;
    }
    final loai = (inv['LoaiHoaDon']?.toString() ?? '').toLowerCase();
    final lkStatus = (inv['TrangThaiLichKham']?.toString() ?? '').toLowerCase();
    if (loai == 'dat_coc' &&
        (lkStatus == 'cancelled' || lkStatus == 'rejected')) {
      return false;
    }
    return _remainingAmount(inv) >= 1000;
  }

  double _remainingAmount(Map<String, dynamic> inv) {
    if (inv.containsKey('ConLai') && inv['ConLai'] != null) {
      return _toDouble(inv['ConLai']);
    }
    if (_isPaid(inv) || _isCancelledOrRefunded(inv)) return 0;
    return _toDouble(inv['SoTienPhaiTra'] ?? inv['TongTien']);
  }

  String _invoiceTypeLabel(String raw) {
    switch (raw.toLowerCase()) {
      case 'dat_coc':
        return 'Đặt cọc lịch khám';
      case 'can_lam_sang':
        return 'Dịch vụ Cận lâm sàng (CLS)';
      case 'xet_nghiem_rieng':
        return 'Xét nghiệm riêng';
      case 'cdha_rieng':
        return 'CĐHA riêng';
      case 'tam_ung_noi_tru':
        return 'Tạm ứng Nội trú';
      case 'quyet_toan_noi_tru':
        return 'Quyết toán Nội trú';
      case 'goi_kham':
        return 'Gói khám sức khỏe';
      case 'ban_thuoc':
      case 'don_thuoc':
        return 'Đơn thuốc';
      default:
        return 'Khám bệnh & CLS';
    }
  }

  IconData _invoiceTypeIcon(String raw) {
    switch (raw.toLowerCase()) {
      case 'dat_coc':
        return Icons.event_available_rounded;
      case 'can_lam_sang':
      case 'xet_nghiem_rieng':
        return Icons.biotech_rounded;
      case 'cdha_rieng':
        return Icons.monitor_heart_rounded;
      case 'tam_ung_noi_tru':
      case 'quyet_toan_noi_tru':
        return Icons.local_hospital_rounded;
      case 'goi_kham':
        return Icons.medical_information_rounded;
      case 'ban_thuoc':
      case 'don_thuoc':
        return Icons.medication_rounded;
      default:
        return Icons.receipt_long_rounded;
    }
  }

  String _paymentMethodLabel(String? raw) {
    switch ((raw ?? '').toLowerCase()) {
      case 'payos':
        return 'PayOS (VietQR)';
      case 'vnpay':
        return 'VNPay / PayOS';
      case 'vietqr':
        return 'VietQR';
      case 'chuyen_khoan':
      case 'bank_transfer':
        return 'Chuyển khoản';
      case 'tien_mat':
      case 'cash':
        return 'Tiền mặt (Quầy)';
      case 'pos':
      case 'the':
        return 'Thẻ / POS';
      default:
        return (raw ?? '').isEmpty ? 'Trực tuyến' : raw!;
    }
  }

  ({String label, Color color, Color bg}) _statusMeta(Map<String, dynamic> inv) {
    final st = _normStatus(inv);
    switch (st) {
      case 'paid':
        return (
          label: 'Đã thanh toán',
          color: const Color(0xFF0F766E),
          bg: const Color(0xFFCCFBF1),
        );
      case 'thanh_toan_1_phan':
        return (
          label: 'Thanh toán 1 phần',
          color: const Color(0xFF0369A1),
          bg: const Color(0xFFE0F2FE),
        );
      case 'can_hoan_tien':
        return (
          label: 'Chờ hoàn tiền',
          color: const Color(0xFF1D4ED8),
          bg: const Color(0xFFDBEAFE),
        );
      case 'da_hoan_tien':
      case 'refunded':
        return (
          label: 'Đã hoàn tiền',
          color: const Color(0xFF475569),
          bg: const Color(0xFFE2E8F0),
        );
      case 'cancelled':
      case 'da_huy':
        return (
          label: 'Đã hủy',
          color: const Color(0xFFDC2626),
          bg: const Color(0xFFFEE2E2),
        );
      default:
        return (
          label: 'Chờ thanh toán',
          color: const Color(0xFFB45309),
          bg: const Color(0xFFFEF3C7),
        );
    }
  }

  Future<void> _loadInvoices() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });
    try {
      final res = await HospitalApiService.get('/benhnhan/my-invoices');
      if (!mounted) return;
      if (res['success'] == true) {
        final raw = (res['data'] as List?) ?? [];
        final processed = raw.whereType<Map>().map((e) {
          final inv = Map<String, dynamic>.from(e);
          return {
            ...inv,
            'NgayTaoDate': inv['NgayTao'] is DateTime
                ? inv['NgayTao'] as DateTime
                : DateTime.tryParse(inv['NgayTao']?.toString() ?? ''),
            'ChiTiet': (inv['ChiTiet'] as List?)
                    ?.whereType<Map>()
                    .map((item) => Map<String, dynamic>.from(item))
                    .toList() ??
                <Map<String, dynamic>>[],
            'GiaoDich': (inv['GiaoDich'] as List?)
                    ?.whereType<Map>()
                    .map((item) => Map<String, dynamic>.from(item))
                    .toList() ??
                <Map<String, dynamic>>[],
          };
        }).toList();

        setState(() {
          _invoices = processed;
          _isLoading = false;
        });
        return;
      }
      throw Exception(res['message'] ?? 'Không tải được danh sách hóa đơn');
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString().replaceFirst('Exception: ', '');
        _isLoading = false;
      });
    }
  }

  Future<void> _payWithVnPay(Map<String, dynamic> inv) async {
    if (_creatingPayment) return;
    final maHoaDon = int.tryParse(inv['MaHoaDon']?.toString() ?? '') ?? 0;
    final amount = _remainingAmount(inv);
    if (maHoaDon <= 0 || amount < 1000) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Hóa đơn không có số dư cần thanh toán.')),
      );
      return;
    }

    setState(() => _creatingPayment = true);
    bool dialogOpen = true;
    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(
        child: Card(
          child: Padding(
            padding: EdgeInsets.all(20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                CircularProgressIndicator(color: _brandBlue),
                SizedBox(height: 12),
                Text('Đang khởi tạo cổng PayOS...',
                    style: TextStyle(fontWeight: FontWeight.w700, color: _ink)),
              ],
            ),
          ),
        ),
      ),
    );

    try {
      final res = await HospitalApiService.post('/payos/create-payment', {
        'maHoaDon': maHoaDon.toString(),
        'soTien': amount,
        if (kIsWeb) 'app_return_url': Uri.base.origin,
      });

      if (!mounted) return;
      if (dialogOpen) {
        dialogOpen = false;
        Navigator.pop(context);
      }
      setState(() => _creatingPayment = false);

      if (res['success'] == true) {
        final paymentUrl = res['data']?['payment_url']?.toString() ?? '';
        final orderCode = res['data']?['orderCode']?.toString();
        final qrCode = res['data']?['qrCode']?.toString();
        final serverAmount = _toDouble(res['data']?['amount'] ?? res['data']?['SoTien'] ?? amount);
        if (paymentUrl.isEmpty) {
          throw Exception('Không nhận được liên kết thanh toán PayOS');
        }
        final result = await showPayosQrModal(
          context,
          paymentUrl: paymentUrl,
          maHoaDon: maHoaDon.toString(),
          orderCode: orderCode,
          qrCode: qrCode,
          soTien: serverAmount,
          loaiHoaDon:
              _invoiceTypeLabel(inv['LoaiHoaDon']?.toString() ?? ''),
          tenBenhNhan: inv['TenBenhNhan']?.toString(),
        );
        if (!mounted) return;
        await _loadInvoices();
        if (result == true && mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Text('Thanh toán hóa đơn #HD$maHoaDon thành công!'),
              backgroundColor: const Color(0xFF0F766E),
            ),
          );
        }
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              res['message']?.toString() ??
                  'Không thể tạo liên kết thanh toán PayOS',
            ),
            backgroundColor: const Color(0xFFDC2626),
          ),
        );
        // Nếu server báo hóa đơn đã đổi trạng thái (VD thu ngân vừa thu xong) → tải lại
        await _loadInvoices();
      }
    } catch (e) {
      if (!mounted) return;
      if (dialogOpen) {
        dialogOpen = false;
        Navigator.pop(context);
      }
      setState(() => _creatingPayment = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
              'Lỗi thanh toán: ${e.toString().replaceFirst('Exception: ', '')}'),
          backgroundColor: const Color(0xFFDC2626),
        ),
      );
    }
  }

  Future<void> _openVietQrSheet(Map<String, dynamic> inv) async {
    if (_creatingPayment) return;
    final maHoaDon = int.tryParse(inv['MaHoaDon']?.toString() ?? '') ?? 0;
    if (maHoaDon <= 0) return;

    setState(() => _creatingPayment = true);
    bool dialogOpen = true;
    showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const Center(
        child: CircularProgressIndicator(color: _brandBlue),
      ),
    );

    try {
      final res = await HospitalApiService.post('/benhnhan/vietqr/tao-ma', {
        'ma_hoa_don': maHoaDon,
      });
      if (!mounted) return;
      if (dialogOpen) {
        dialogOpen = false;
        Navigator.pop(context);
      }
      setState(() => _creatingPayment = false);

      if (res['success'] != true || res['data'] is! Map) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
                res['message']?.toString() ?? 'Không tạo được mã VietQR'),
          ),
        );
        return;
      }

      final qr = Map<String, dynamic>.from(res['data'] as Map);
      final qrUrl = qr['qr_image_url']?.toString() ?? '';
      final qrPayload = qr['qr_payload']?.toString() ?? '';
      final bank = qr['bank_name']?.toString() ??
          qr['bank_code']?.toString() ??
          qr['bank_id']?.toString() ??
          'Ngân hàng';
      final accountNo = qr['account_no']?.toString() ?? '—';
      final accountName = qr['account_name']?.toString() ?? '—';
      final transferContent = qr['transfer_content']?.toString() ?? '—';
      final amount = _toDouble(qr['amount'] ?? _remainingAmount(inv));

      showModalBottomSheet<void>(
        context: context,
        isScrollControlled: true,
        backgroundColor: Colors.transparent,
        builder: (ctx) => Align(
          alignment: Alignment.bottomCenter,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440),
            child: Container(
              margin: const EdgeInsets.only(top: 48),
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
                    children: [
                      Container(
                        width: 42,
                        height: 4,
                        decoration: BoxDecoration(
                          color: Colors.grey.shade300,
                          borderRadius: BorderRadius.circular(4),
                        ),
                      ),
                      const SizedBox(height: 14),
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: const Color(0xFFCCFBF1),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: const Icon(Icons.qr_code_2_rounded,
                                color: Color(0xFF0F766E), size: 22),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'Chuyển khoản VietQR #HD$maHoaDon',
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w800,
                                    color: _ink,
                                  ),
                                ),
                                const Text(
                                  'Quét bằng ứng dụng ngân hàng bất kỳ',
                                  style:
                                      TextStyle(fontSize: 12, color: _muted),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 16),
                      if (qrUrl.isNotEmpty || qrPayload.isNotEmpty)
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: _bg,
                            borderRadius: BorderRadius.circular(18),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(12),
                            child: (!kIsWeb && qrUrl.isNotEmpty) || qrPayload.isEmpty
                                ? Image.network(
                                    qrUrl,
                                    height: 220,
                                    width: 220,
                                    fit: BoxFit.contain,
                                    cacheWidth: 480,
                                    gaplessPlayback: true,
                                    loadingBuilder: (_, child, progress) {
                                      if (progress == null) return child;
                                      return const SizedBox(
                                        height: 220,
                                        width: 220,
                                        child: Center(
                                          child: CircularProgressIndicator(
                                            strokeWidth: 2.2,
                                            color: _brandBlue,
                                          ),
                                        ),
                                      );
                                    },
                                    errorBuilder: (_, _, _) => qrPayload.isNotEmpty
                                        ? QrCodeBox(data: qrPayload, size: 180)
                                        : const SizedBox(
                                            height: 120,
                                            child: Center(
                                              child: Text('Không tải được ảnh QR'),
                                            ),
                                          ),
                                  )
                                : QrCodeBox(data: qrPayload, size: 180),
                          ),
                        ),
                      const SizedBox(height: 16),
                      Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: _bg,
                          borderRadius: BorderRadius.circular(16),
                        ),
                        child: Column(
                          children: [
                            _copyRow(ctx, 'Ngân hàng', bank, copyable: false),
                            _copyRow(ctx, 'Số tài khoản', accountNo),
                            _copyRow(ctx, 'Chủ tài khoản', accountName,
                                copyable: false),
                            _copyRow(ctx, 'Số tiền', _vnd(amount),
                                highlight: true),
                            _copyRow(ctx, 'Nội dung CK', transferContent),
                          ],
                        ),
                      ),
                      const SizedBox(height: 10),
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: const Color(0xFFEFF6FF),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: const Row(
                          children: [
                            Icon(Icons.info_outline_rounded,
                                size: 17, color: _brandBlue),
                            SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                'Sau khi chuyển khoản thành công, Thu ngân sẽ đối soát hoặc bạn bấm "Đã chuyển khoản" để cập nhật trạng thái.',
                                style: TextStyle(
                                    fontSize: 11.5, color: _brandDark),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),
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
                            child: FilledButton.icon(
                              onPressed: () {
                                Navigator.pop(ctx);
                                _loadInvoices();
                              },
                              icon: const Icon(Icons.refresh_rounded, size: 18),
                              label: const Text('Đã chuyển khoản'),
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
      );
    } catch (e) {
      if (!mounted) return;
      if (dialogOpen) {
        dialogOpen = false;
        Navigator.pop(context);
      }
      setState(() => _creatingPayment = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
              'Lỗi VietQR: ${e.toString().replaceFirst('Exception: ', '')}'),
        ),
      );
    }
  }

  Widget _copyRow(
    BuildContext ctx,
    String label,
    String value, {
    bool copyable = true,
    bool highlight = false,
  }) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        children: [
          Text(label, style: const TextStyle(fontSize: 12.5, color: _muted)),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: TextStyle(
                fontSize: highlight ? 14 : 13,
                fontWeight: highlight ? FontWeight.w800 : FontWeight.w700,
                color: highlight ? _brandBlue : _ink,
              ),
            ),
          ),
          if (copyable) ...[
            const SizedBox(width: 6),
            InkWell(
              onTap: () {
                Clipboard.setData(ClipboardData(text: value));
                ScaffoldMessenger.of(ctx).showSnackBar(
                  SnackBar(
                    content: Text('Đã sao chép $label'),
                    duration: const Duration(seconds: 1),
                  ),
                );
              },
              borderRadius: BorderRadius.circular(6),
              child: const Padding(
                padding: EdgeInsets.all(4),
                child: Icon(Icons.copy_rounded, size: 15, color: _brandTeal),
              ),
            ),
          ],
        ],
      ),
    );
  }

  void _printInvoice(Map<String, dynamic> inv) {
    final details = List<Map<String, dynamic>>.from(inv['ChiTiet'] ?? []);
    final st = _statusMeta(inv);
    HospitalPrintService.printDocument(
      context,
      title: 'HÓA ĐƠN VIỆN PHÍ #HD${inv['MaHoaDon']}',
      fields: [
        ('Mã hóa đơn', '#HD${inv['MaHoaDon']}'),
        if ((inv['TenBenhNhan']?.toString() ?? '').isNotEmpty)
          ('Bệnh nhân', inv['TenBenhNhan'].toString()),
        ('Loại hóa đơn',
            _invoiceTypeLabel(inv['LoaiHoaDon']?.toString() ?? '')),
        ('Ngày lập', _formatDate(inv['NgayTao'])),
        ('Trạng thái', st.label),
        ('Tổng chi phí', _vnd(inv['TongTien'])),
        if (_toDouble(inv['GiamBHYT']) > 0)
          ('BHYT chi trả', '-${_vnd(inv['GiamBHYT'])}'),
        if (_toDouble(inv['da_coc']) > 0)
          ('Đã đặt cọc', '-${_vnd(inv['da_coc'])}'),
        ('Tổng phải trả', _vnd(inv['SoTienPhaiTra'])),
        if (_remainingAmount(inv) > 0 && !_isPaid(inv))
          ('Còn phải thanh toán', _vnd(_remainingAmount(inv))),
      ],
      listHeader: const ['Hạng mục', 'SL', 'Thành tiền'],
      listRows: details
          .map((d) => [
                d['TenHienThi']?.toString() ??
                    d['TenDichVu']?.toString() ??
                    d['TenThuoc']?.toString() ??
                    'Dịch vụ',
                '${d['SoLuong'] ?? 1}',
                _vnd(d['ThanhTien'] ?? d['DonGia']),
              ])
          .toList(),
    );
  }

  void _showDetailSheet(Map<String, dynamic> inv) {
    final details = List<Map<String, dynamic>>.from(inv['ChiTiet'] ?? []);
    final payments = List<Map<String, dynamic>>.from(inv['GiaoDich'] ?? []);
    final st = _statusMeta(inv);
    final payable = _isPayable(inv);
    final remaining = _remainingAmount(inv);
    final bhyt = _toDouble(inv['GiamBHYT']);
    final daCoc = _toDouble(inv['da_coc']);
    final daTra = _toDouble(inv['DaThanhToan']);
    final invLoaiRaw = (inv['LoaiHoaDon']?.toString() ?? '').toLowerCase();
    final loaiLabel = _invoiceTypeLabel(inv['LoaiHoaDon']?.toString() ?? '');
    final doctor = (inv['TenBacSi']?.toString() ?? '').trim();
    final dept = (inv['ChuyenKhoa']?.toString() ?? '').trim();

    // Phân nhóm sao kê: Tiền khám, Dịch vụ kèm theo / CLS, Thuốc kê đơn
    final khamItems = <Map<String, dynamic>>[];
    final dichVuItems = <Map<String, dynamic>>[];
    final thuocItems = <Map<String, dynamic>>[];
    final cocItems = <Map<String, dynamic>>[];
    for (final d in details) {
      final loai = (d['Loai']?.toString() ?? '').toLowerCase();
      if (loai == 'thuoc' ||
          loai.contains('thuoc') ||
          d['MaThuoc'] != null ||
          ((invLoaiRaw == 'ban_thuoc' || invLoaiRaw == 'don_thuoc') &&
              loai != 'dich_vu' &&
              loai != 'kham' &&
              loai != 'dat_coc')) {
        thuocItems.add(d);
      } else if (loai == 'dat_coc' || invLoaiRaw == 'dat_coc') {
        cocItems.add(d);
      } else if (loai == 'kham' || loai == 'dich_vu') {
        khamItems.add(d);
      } else {
        dichVuItems.add(d);
      }
    }
    final saoKeMap = inv['SaoKe'] is Map
        ? Map<String, dynamic>.from(inv['SaoKe'] as Map)
        : <String, dynamic>{};
    final tienKham = saoKeMap.containsKey('tien_kham')
        ? _toDouble(saoKeMap['tien_kham'])
        : khamItems.fold<double>(0, (s, d) => s + _toDouble(d['ThanhTien'] ?? d['DonGia']));
    final tienDichVu = saoKeMap.containsKey('tien_dich_vu_kem_theo')
        ? _toDouble(saoKeMap['tien_dich_vu_kem_theo'])
        : dichVuItems.fold<double>(0, (s, d) => s + _toDouble(d['ThanhTien'] ?? d['DonGia']));
    final tienThuoc = saoKeMap.containsKey('tien_thuoc')
        ? _toDouble(saoKeMap['tien_thuoc'])
        : thuocItems.fold<double>(0, (s, d) => s + _toDouble(d['ThanhTien'] ?? d['DonGia']));

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Align(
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
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.fromLTRB(20, 12, 20, 16),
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
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Center(
                          child: Container(
                            width: 40,
                            height: 4,
                            decoration: BoxDecoration(
                              color: Colors.white.withValues(alpha: 0.35),
                              borderRadius: BorderRadius.circular(4),
                            ),
                          ),
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'BỆNH VIỆN ĐA KHOA MEDICORE',
                                    style: TextStyle(
                                      color: Colors.white70,
                                      fontSize: 10.5,
                                      fontWeight: FontWeight.w700,
                                      letterSpacing: 0.6,
                                    ),
                                  ),
                                  const SizedBox(height: 3),
                                  Text(
                                    'Hóa đơn #HD${inv['MaHoaDon']}',
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 19,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                  horizontal: 10, vertical: 5),
                              decoration: BoxDecoration(
                                color: st.bg,
                                borderRadius: BorderRadius.circular(20),
                              ),
                              child: Text(
                                st.label,
                                style: TextStyle(
                                  fontSize: 11.5,
                                  fontWeight: FontWeight.w800,
                                  color: st.color,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  Flexible(
                    child: SingleChildScrollView(
                      padding: const EdgeInsets.fromLTRB(20, 16, 20, 16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          // Thông tin hành chính
                          Container(
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(
                              color: _bg,
                              borderRadius: BorderRadius.circular(14),
                            ),
                            child: Column(
                              children: [
                                if ((inv['TenBenhNhan']?.toString() ?? '')
                                    .isNotEmpty)
                                  _metaRow('Bệnh nhân',
                                      inv['TenBenhNhan'].toString()),
                                _metaRow('Loại hóa đơn', loaiLabel),
                                _metaRow('Ngày lập',
                                    _formatDate(inv['NgayTao'])),
                                if (doctor.isNotEmpty)
                                  _metaRow(
                                    'Bác sĩ / Khoa',
                                    dept.isNotEmpty
                                        ? 'BS. $doctor • $dept'
                                        : 'BS. $doctor',
                                  ),
                                if (inv['MaLichKham'] != null)
                                  _metaRow('Lịch khám liên kết',
                                      '#LK${inv['MaLichKham']}'),
                                if (inv['MaNhapVien'] != null)
                                  _metaRow('Đợt nội trú',
                                      '#NV${inv['MaNhapVien']}'),
                                if ((inv['tuyen_kcb']?.toString() ?? '')
                                    .isNotEmpty)
                                  _metaRow('Tuyến BHYT',
                                      inv['tuyen_kcb'].toString()),
                              ],
                            ),
                          ),
                          const SizedBox(height: 16),
                          // Bảng sao kê chi tiết theo nhóm (Khám / Dịch vụ kèm theo / Thuốc)
                          Text(
                            'Sao kê chi tiết (${details.length} hạng mục)',
                            style: const TextStyle(
                              fontSize: 14,
                              fontWeight: FontWeight.w800,
                              color: _ink,
                            ),
                          ),
                          const SizedBox(height: 8),
                          if (details.isEmpty)
                            const Text(
                              'Không có danh sách hạng mục chi tiết.',
                              style: TextStyle(fontSize: 13, color: _muted),
                            )
                          else ...[
                            if (cocItems.isNotEmpty)
                              _statementGroup(
                                title: 'Tiền đặt cọc giữ lịch khám',
                                icon: Icons.event_available_rounded,
                                accent: _brandBlue,
                                items: cocItems,
                                subtotal: cocItems.fold<double>(
                                    0, (s, d) => s + _toDouble(d['ThanhTien'] ?? d['DonGia'])),
                              ),
                            if (khamItems.isNotEmpty)
                              _statementGroup(
                                title: 'Phí khám bệnh',
                                icon: Icons.medical_services_rounded,
                                accent: _brandBlue,
                                items: khamItems,
                                subtotal: tienKham,
                              ),
                            if (dichVuItems.isNotEmpty)
                              _statementGroup(
                                title: 'Dịch vụ kèm theo / Cận lâm sàng',
                                icon: Icons.biotech_rounded,
                                accent: const Color(0xFF0369A1),
                                items: dichVuItems,
                                subtotal: tienDichVu,
                              ),
                            if (thuocItems.isNotEmpty)
                              _statementGroup(
                                title: 'Thuốc kê đơn',
                                icon: Icons.medication_rounded,
                                accent: const Color(0xFF7E22CE),
                                items: thuocItems,
                                subtotal: tienThuoc,
                              ),
                          ],
                          const SizedBox(height: 16),
                          // Tổng kết sao kê tài chính
                          Container(
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(
                              color: const Color(0xFFF8FAFC),
                              borderRadius: BorderRadius.circular(14),
                              border:
                                  Border.all(color: const Color(0xFFE2E8F0)),
                            ),
                            child: Column(
                              children: [
                                if (tienKham > 0)
                                  _metaRow('Tiền khám bệnh', _vnd(tienKham)),
                                if (tienDichVu > 0)
                                  _metaRow('Dịch vụ kèm theo / CLS', _vnd(tienDichVu)),
                                if (tienThuoc > 0)
                                  _metaRow('Tiền thuốc kê đơn', _vnd(tienThuoc)),
                                if (tienKham > 0 || tienDichVu > 0 || tienThuoc > 0)
                                  const Divider(height: 14),
                                _metaRow(
                                    'Tổng chi phí gốc', _vnd(inv['TongTien'])),
                                if (bhyt > 0)
                                  _metaRow(
                                    'BHYT chi trả',
                                    '-${_vnd(bhyt)}',
                                    valueColor: const Color(0xFF0F766E),
                                  ),
                                if (daCoc > 0)
                                  _metaRow(
                                    'Trừ tiền cọc đã đóng',
                                    '-${_vnd(daCoc)}',
                                    valueColor: const Color(0xFF0F766E),
                                  ),
                                if (_isPartial(inv) && daTra > 0)
                                  _metaRow(
                                    'Đã thanh toán trước',
                                    '-${_vnd(daTra)}',
                                    valueColor: const Color(0xFF0369A1),
                                  ),
                                const Divider(height: 18),
                                Row(
                                  children: [
                                    Text(
                                      _isPaid(inv)
                                          ? 'Tổng đã thanh toán'
                                          : 'Còn phải thanh toán',
                                      style: const TextStyle(
                                        fontSize: 14,
                                        fontWeight: FontWeight.w800,
                                        color: _ink,
                                      ),
                                    ),
                                    const Spacer(),
                                    Text(
                                      _vnd(_isPartial(inv)
                                          ? remaining
                                          : inv['SoTienPhaiTra']),
                                      style: const TextStyle(
                                        fontSize: 18,
                                        fontWeight: FontWeight.w900,
                                        color: _brandBlue,
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                          // Lịch sử giao dịch đồng bộ với Thu ngân & VNPay
                          if (payments.isNotEmpty) ...[
                            const SizedBox(height: 16),
                            Text(
                              'Lịch sử giao dịch (${payments.length})',
                              style: const TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w800,
                                color: _ink,
                              ),
                            ),
                            const SizedBox(height: 8),
                            ...payments.map((p) {
                              final cashier =
                                  (p['TenThuNgan']?.toString() ?? '').trim();
                              return Container(
                                margin: const EdgeInsets.only(bottom: 8),
                                padding: const EdgeInsets.all(11),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFF0FDF4),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                      color: const Color(0xFFBBF7D0)),
                                ),
                                child: Row(
                                  children: [
                                    const Icon(Icons.verified_rounded,
                                        color: Color(0xFF0F766E), size: 18),
                                    const SizedBox(width: 10),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            _paymentMethodLabel(
                                                p['PhuongThuc']?.toString()),
                                            style: const TextStyle(
                                              fontSize: 13,
                                              fontWeight: FontWeight.w700,
                                              color: _ink,
                                            ),
                                          ),
                                          Text(
                                            '${_formatDate(p['ThoiDiem'])}${cashier.isNotEmpty ? ' • Thu ngân: $cashier' : ''}',
                                            style: const TextStyle(
                                                fontSize: 11.5, color: _muted),
                                          ),
                                        ],
                                      ),
                                    ),
                                    Text(
                                      _vnd(p['SoTien']),
                                      style: const TextStyle(
                                        fontSize: 13,
                                        fontWeight: FontWeight.w800,
                                        color: Color(0xFF0F766E),
                                      ),
                                    ),
                                  ],
                                ),
                              );
                            }),
                          ],
                          if (_isRefundPending(inv)) ...[
                            const SizedBox(height: 12),
                            Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: const Color(0xFFEFF6FF),
                                borderRadius: BorderRadius.circular(12),
                                border:
                                    Border.all(color: const Color(0xFFBFDBFE)),
                              ),
                              child: const Row(
                                children: [
                                  Icon(Icons.info_rounded,
                                      color: Color(0xFF1D4ED8), size: 18),
                                  SizedBox(width: 8),
                                  Expanded(
                                    child: Text(
                                      'Hóa đơn đang chờ bộ phận Thu ngân đối soát hoàn tiền. Bạn không cần thanh toán lại.',
                                      style: TextStyle(
                                        fontSize: 12,
                                        color: Color(0xFF1E3A8A),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ),
                  // Footer buttons
                  Container(
                    padding: const EdgeInsets.fromLTRB(20, 12, 20, 16),
                    decoration: const BoxDecoration(
                      color: Colors.white,
                      border:
                          Border(top: BorderSide(color: Color(0xFFE2E8F0))),
                    ),
                    child: payable
                        ? Row(
                            children: [
                              Expanded(
                                child: OutlinedButton.icon(
                                  onPressed: () {
                                    Navigator.pop(ctx);
                                    _openVietQrSheet(inv);
                                  },
                                  icon: const Icon(Icons.qr_code_2_rounded,
                                      size: 18),
                                  label: const Text('VietQR'),
                                  style: OutlinedButton.styleFrom(
                                    foregroundColor: const Color(0xFF0F766E),
                                    side: const BorderSide(
                                        color: Color(0xFF99F6E4)),
                                    padding: const EdgeInsets.symmetric(
                                        vertical: 12),
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                  ),
                                ),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                flex: 2,
                                child: FilledButton.icon(
                                  onPressed: () {
                                    Navigator.pop(ctx);
                                    _payWithVnPay(inv);
                                  },
                                  icon: const Icon(Icons.payment_rounded,
                                      size: 18),
                                  label: const Text(
                                    'Thanh toán PayOS',
                                    style:
                                        TextStyle(fontWeight: FontWeight.w800),
                                  ),
                                  style: FilledButton.styleFrom(
                                    backgroundColor: const Color(0xFFEA580C),
                                    padding: const EdgeInsets.symmetric(
                                        vertical: 12),
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          )
                        : Row(
                            children: [
                              Expanded(
                                child: OutlinedButton(
                                  onPressed: () => Navigator.pop(ctx),
                                  style: OutlinedButton.styleFrom(
                                    padding: const EdgeInsets.symmetric(
                                        vertical: 12),
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                  ),
                                  child: const Text('Đóng'),
                                ),
                              ),
                              if (HospitalPrintService.canPrint) ...[
                                const SizedBox(width: 10),
                                Expanded(
                                  flex: 2,
                                  child: FilledButton.icon(
                                    onPressed: () {
                                      Navigator.pop(ctx);
                                      _printInvoice(inv);
                                    },
                                    icon: const Icon(Icons.print_rounded,
                                        size: 18),
                                    label: const Text('Xuất / In biên lai PDF'),
                                    style: FilledButton.styleFrom(
                                      backgroundColor: _brandBlue,
                                      padding: const EdgeInsets.symmetric(
                                          vertical: 12),
                                      shape: RoundedRectangleBorder(
                                        borderRadius:
                                            BorderRadius.circular(12),
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            ],
                          ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }

  Widget _statementGroup({
    required String title,
    required IconData icon,
    required Color accent,
    required List<Map<String, dynamic>> items,
    required double subtotal,
  }) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        border: Border.all(color: const Color(0xFFE2E8F0)),
        borderRadius: BorderRadius.circular(14),
      ),
      child: Column(
        children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            decoration: BoxDecoration(
              color: accent.withValues(alpha: 0.07),
              borderRadius: const BorderRadius.vertical(top: Radius.circular(13)),
            ),
            child: Row(
              children: [
                Icon(icon, size: 15, color: accent),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    title,
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: accent,
                    ),
                  ),
                ),
                Text(
                  _vnd(subtotal),
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w800,
                    color: accent,
                  ),
                ),
              ],
            ),
          ),
          ...List.generate(items.length, (idx) {
            final d = items[idx];
            final name = d['TenHienThi']?.toString() ??
                d['TenDichVu']?.toString() ??
                d['TenThuoc']?.toString() ??
                'Dịch vụ y tế';
            final qty = d['SoLuong'] ?? 1;
            final unit = _toDouble(d['DonGia']);
            final lineTotal = _toDouble(d['ThanhTien'] ?? d['DonGia']);
            return Container(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
              decoration: BoxDecoration(
                border: Border(
                  top: BorderSide(
                    color: idx == 0 ? const Color(0xFFE2E8F0) : const Color(0xFFF1F5F9),
                  ),
                ),
              ),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          name,
                          style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            color: _ink,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'SL: $qty × ${_vnd(unit)}',
                          style: const TextStyle(fontSize: 11.5, color: _muted),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 10),
                  Text(
                    _vnd(lineTotal),
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      color: _ink,
                    ),
                  ),
                ],
              ),
            );
          }),
        ],
      ),
    );
  }

  Widget _metaRow(String label, String value, {Color? valueColor}) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(label, style: const TextStyle(fontSize: 12.5, color: _muted)),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w700,
                color: valueColor ?? _ink,
              ),
            ),
          ),
        ],
      ),
    );
  }

  List<Map<String, dynamic>> get _filteredInvoices {
    final q = _query.trim().toLowerCase();
    return _invoices.where((inv) {
      if (_filterStatus == 'paid' && !_isPaid(inv)) return false;
      if (_filterStatus == 'pending' && !_isPayable(inv)) return false;
      if (_filterStatus == 'other' &&
          !(_isRefundPending(inv) || _isCancelledOrRefunded(inv))) {
        return false;
      }
      if (q.isEmpty) return true;

      final idStr = '#hd${inv['MaHoaDon']} ${inv['MaHoaDon']}'.toLowerCase();
      final bn = (inv['TenBenhNhan']?.toString() ?? '').toLowerCase();
      final bs = (inv['TenBacSi']?.toString() ?? '').toLowerCase();
      final loai =
          _invoiceTypeLabel(inv['LoaiHoaDon']?.toString() ?? '').toLowerCase();
      final details = (inv['ChiTiet'] as List? ?? [])
          .map((d) => (d['TenHienThi']?.toString() ?? '').toLowerCase())
          .join(' ');
      return idStr.contains(q) ||
          bn.contains(q) ||
          bs.contains(q) ||
          loai.contains(q) ||
          details.contains(q);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final pendingList = _invoices.where(_isPayable).toList();
    final paidCount = _invoices.where(_isPaid).length;
    final otherCount = _invoices
        .where((i) => _isRefundPending(i) || _isCancelledOrRefunded(i))
        .length;
    final unpaidTotal = pendingList.fold<double>(
      0,
      (sum, i) => sum + _remainingAmount(i),
    );
    final totalBhytSaved = _invoices.fold<double>(
      0,
      (sum, i) => sum + _toDouble(i['GiamBHYT']),
    );
    final filtered = _filteredInvoices;

    return Scaffold(
      backgroundColor: _bg,
      body: Center(
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 440),
          child: Column(
            children: [
              // Curved 3-stop ocean-teal header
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
                                    'Hóa đơn & Thanh toán',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  Text(
                                    'Đồng bộ trực tiếp với Thu ngân & PayOS',
                                    style: TextStyle(
                                      color: Colors.white70,
                                      fontSize: 11.5,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            IconButton(
                              onPressed: _loadInvoices,
                              tooltip: 'Làm mới',
                              icon: const Icon(Icons.refresh_rounded,
                                  color: Colors.white),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        // Financial summary glass card
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.14),
                            borderRadius: BorderRadius.circular(18),
                            border: Border.all(
                              color: Colors.white.withValues(alpha: 0.2),
                            ),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        const Text(
                                          'CẦN THANH TOÁN',
                                          style: TextStyle(
                                            color: Colors.white70,
                                            fontSize: 10.5,
                                            fontWeight: FontWeight.w800,
                                            letterSpacing: 0.7,
                                          ),
                                        ),
                                        const SizedBox(height: 3),
                                        Text(
                                          _vnd(unpaidTotal),
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontSize: 23,
                                            fontWeight: FontWeight.w900,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                  Container(
                                    padding: const EdgeInsets.all(10),
                                    decoration: BoxDecoration(
                                      color:
                                          Colors.white.withValues(alpha: 0.16),
                                      borderRadius: BorderRadius.circular(14),
                                    ),
                                    child: const Icon(
                                      Icons.account_balance_wallet_rounded,
                                      color: Colors.white,
                                      size: 26,
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 10),
                              Row(
                                children: [
                                  _summaryBadge(
                                      '${pendingList.length} chờ trả'),
                                  const SizedBox(width: 8),
                                  _summaryBadge('$paidCount đã trả'),
                                  if (totalBhytSaved > 0) ...[
                                    const SizedBox(width: 8),
                                    _summaryBadge(
                                        'BHYT -${_vnd(totalBhytSaved)}'),
                                  ],
                                ],
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 12),
                        // Search bar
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
                              hintText: 'Tìm mã #HD, dịch vụ, bác sĩ...',
                              hintStyle: const TextStyle(
                                  fontSize: 13, color: _muted),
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
                    _filterPill('Tất cả (${_invoices.length})', 'all'),
                    const SizedBox(width: 8),
                    _filterPill(
                        'Chờ thanh toán (${pendingList.length})', 'pending'),
                    const SizedBox(width: 8),
                    _filterPill('Đã thanh toán ($paidCount)', 'paid'),
                    if (otherCount > 0) ...[
                      const SizedBox(width: 8),
                      _filterPill('Hoàn / Hủy ($otherCount)', 'other'),
                    ],
                  ],
                ),
              ),
              // Main content
              Expanded(
                child: _isLoading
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
                                  const Icon(Icons.error_outline_rounded,
                                      size: 44, color: Color(0xFFDC2626)),
                                  const SizedBox(height: 10),
                                  Text(
                                    _error!,
                                    textAlign: TextAlign.center,
                                    style: const TextStyle(color: _ink),
                                  ),
                                  const SizedBox(height: 14),
                                  FilledButton(
                                    onPressed: _loadInvoices,
                                    style: FilledButton.styleFrom(
                                        backgroundColor: _brandBlue),
                                    child: const Text('Thử lại'),
                                  ),
                                ],
                              ),
                            ),
                          )
                        : RefreshIndicator(
                            onRefresh: _loadInvoices,
                            color: _brandBlue,
                            child: filtered.isEmpty
                                ? ListView(
                                    padding: const EdgeInsets.symmetric(
                                        horizontal: 24, vertical: 64),
                                    children: [
                                      Icon(Icons.receipt_long_outlined,
                                          size: 52,
                                          color: Colors.grey.shade400),
                                      const SizedBox(height: 12),
                                      const Text(
                                        'Không có hóa đơn nào trong mục này.',
                                        textAlign: TextAlign.center,
                                        style: TextStyle(
                                          fontSize: 14,
                                          fontWeight: FontWeight.w600,
                                          color: _muted,
                                        ),
                                      ),
                                    ],
                                  )
                                : ListView.builder(
                                    keyboardDismissBehavior:
                                        ScrollViewKeyboardDismissBehavior.onDrag,
                                    padding: const EdgeInsets.fromLTRB(
                                        14, 4, 14, 24),
                                    itemCount: filtered.length,
                                    itemBuilder: (_, idx) =>
                                        _buildInvoiceCard(filtered[idx]),
                                  ),
                          ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _summaryBadge(String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.16),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        text,
        style: const TextStyle(
          color: Colors.white,
          fontSize: 11,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }

  Widget _filterPill(String label, String value) {
    final selected = _filterStatus == value;
    return GestureDetector(
      onTap: () => setState(() => _filterStatus = value),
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

  Widget _buildInvoiceCard(Map<String, dynamic> inv) {
    final st = _statusMeta(inv);
    final payable = _isPayable(inv);
    final isPaid = _isPaid(inv);
    final isPartial = _isPartial(inv);
    final isCancelled = _isCancelledOrRefunded(inv);
    final loaiRaw = inv['LoaiHoaDon']?.toString() ?? '';
    final loaiLabel = _invoiceTypeLabel(loaiRaw);
    final bhytGiam = _toDouble(inv['GiamBHYT']);
    final remaining = _remainingAmount(inv);
    final displayAmount = isPartial ? remaining : _toDouble(inv['SoTienPhaiTra']);
    final details = List<Map<String, dynamic>>.from(inv['ChiTiet'] ?? []);
    final daCoc = _toDouble(inv['da_coc']);
    final invLoai = inv['LoaiHoaDon']?.toString().toLowerCase() ?? '';
    bool isDrugDetail(Map<String, dynamic> d) {
      final loai = d['Loai']?.toString().toLowerCase() ?? '';
      return loai == 'thuoc' ||
          loai.contains('thuoc') ||
          d['MaThuoc'] != null ||
          (invLoai.contains('thuoc') && loai != 'dich_vu' && loai != 'kham' && loai != 'dat_coc');
    }
    final saoKeMap = inv['SaoKe'] is Map
        ? Map<String, dynamic>.from(inv['SaoKe'] as Map)
        : <String, dynamic>{};
    final tienKham = saoKeMap.containsKey('tien_kham')
        ? _toDouble(saoKeMap['tien_kham'])
        : details
            .where((d) => !isDrugDetail(d) && (d['Loai'] == 'dich_vu' || d['Loai'] == 'kham'))
            .fold<double>(0, (s, d) => s + _toDouble(d['ThanhTien']));
    final tienThuoc = saoKeMap.containsKey('tien_thuoc')
        ? _toDouble(saoKeMap['tien_thuoc'])
        : details
            .where(isDrugDetail)
            .fold<double>(0, (s, d) => s + _toDouble(d['ThanhTien']));
    final tienPhatSinh = saoKeMap.containsKey('tien_dich_vu_kem_theo')
        ? _toDouble(saoKeMap['tien_dich_vu_kem_theo'])
        : details
            .where((d) =>
                !isDrugDetail(d) &&
                d['Loai'] != 'dich_vu' &&
                d['Loai'] != 'kham' &&
                d['Loai'] != 'dat_coc')
            .fold<double>(0, (s, d) => s + _toDouble(d['ThanhTien']));
    final doctor = (inv['TenBacSi']?.toString() ?? '').trim();
    final method = inv['PhuongThucGanNhat']?.toString();

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: payable
              ? const Color(0xFFFED7AA)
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
        onTap: () => _showDetailSheet(inv),
        borderRadius: BorderRadius.circular(18),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Header row
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    width: 40,
                    height: 40,
                    decoration: BoxDecoration(
                      color: st.bg.withValues(alpha: 0.75),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(_invoiceTypeIcon(loaiRaw),
                        color: st.color, size: 20),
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
                                'Hóa đơn #HD${inv['MaHoaDon']}',
                                style: const TextStyle(
                                  fontSize: 15,
                                  fontWeight: FontWeight.w800,
                                  color: _ink,
                                ),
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
                          '${_formatDate(inv['NgayTao'])}${doctor.isNotEmpty ? ' • BS. $doctor' : ''}',
                          style: const TextStyle(fontSize: 12, color: _muted),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              // Tags
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: [
                  _infoChip(loaiLabel, _brandBlue,
                      _brandBlue.withValues(alpha: 0.08)),
                  if (inv['MaLichKham'] != null)
                    _infoChip('Lịch #${inv['MaLichKham']}', _muted, _bg),
                  if (inv['MaNhapVien'] != null)
                    _infoChip('Nội trú #${inv['MaNhapVien']}', _muted, _bg),
                  if (bhytGiam > 0)
                    _infoChip(
                      'BHYT -${_vnd(bhytGiam)}',
                      const Color(0xFF0F766E),
                      const Color(0xFFCCFBF1),
                    ),
                  if (isPaid && method != null && method.isNotEmpty)
                    _infoChip(
                      'Qua ${_paymentMethodLabel(method)}',
                      const Color(0xFF0F766E),
                      const Color(0xFFF0FDF4),
                    ),
                ],
              ),
              if (details.isNotEmpty || daCoc > 0 || bhytGiam > 0) ...[
                const SizedBox(height: 10),
                Container(
                  width: double.infinity,
                  padding:
                      const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                  decoration: BoxDecoration(
                    color: _bg,
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (details.isNotEmpty)
                        Text(
                          details
                                  .take(2)
                                  .map((d) =>
                                      d['TenHienThi']?.toString() ?? 'Dịch vụ')
                                  .join(' • ') +
                              (details.length > 2
                                  ? ' (+${details.length - 2} mục)'
                                  : ''),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 12,
                            color: Color(0xFF334E68),
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      if (tienKham > 0 ||
                          tienThuoc > 0 ||
                          tienPhatSinh > 0 ||
                          daCoc > 0 ||
                          bhytGiam > 0) ...[
                        if (details.isNotEmpty) const SizedBox(height: 6),
                        Wrap(
                          spacing: 10,
                          runSpacing: 4,
                          children: [
                            if (tienKham > 0)
                              Text('Khám: ${_vnd(tienKham)}',
                                  style: const TextStyle(
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w700,
                                      color: _ink)),
                            if (tienThuoc > 0)
                              Text('Thuốc: ${_vnd(tienThuoc)}',
                                  style: const TextStyle(
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFF7E22CE))),
                            if (tienPhatSinh > 0)
                              Text('DV kèm theo/CLS: ${_vnd(tienPhatSinh)}',
                                  style: const TextStyle(
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFF0369A1))),
                            if (daCoc > 0)
                              Text('Trừ cọc: -${_vnd(daCoc)}',
                                  style: const TextStyle(
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w800,
                                      color: Color(0xFF0F766E))),
                            if (bhytGiam > 0)
                              Text('BHYT: -${_vnd(bhytGiam)}',
                                  style: const TextStyle(
                                      fontSize: 11.5,
                                      fontWeight: FontWeight.w800,
                                      color: Color(0xFF0F766E))),
                          ],
                        ),
                      ],
                    ],
                  ),
                ),
              ],
              if (isPartial) ...[
                const SizedBox(height: 8),
                Text(
                  'Đã trả ${_vnd(inv['DaThanhToan'])} / Tổng ${_vnd(inv['SoTienPhaiTra'])}',
                  style: const TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                    color: Color(0xFF0369A1),
                  ),
                ),
              ],
              const SizedBox(height: 12),
              // Footer row
              Row(
                children: [
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isPartial
                            ? 'Còn lại'
                            : (isPaid ? 'Đã thanh toán' : 'Phải trả'),
                        style: const TextStyle(fontSize: 11, color: _muted),
                      ),
                      Text(
                        _vnd(displayAmount),
                        style: TextStyle(
                          fontSize: 16.5,
                          fontWeight: FontWeight.w900,
                          color: isCancelled ? _muted : _brandBlue,
                          decoration:
                              isCancelled ? TextDecoration.lineThrough : null,
                        ),
                      ),
                    ],
                  ),
                  const Spacer(),
                  if (payable) ...[
                    OutlinedButton(
                      onPressed: () => _openVietQrSheet(inv),
                      style: OutlinedButton.styleFrom(
                        foregroundColor: const Color(0xFF0F766E),
                        side: const BorderSide(color: Color(0xFF99F6E4)),
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 8),
                        minimumSize: Size.zero,
                        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10)),
                      ),
                      child: const Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Icon(Icons.qr_code_2_rounded, size: 15),
                          SizedBox(width: 4),
                          Text('QR',
                              style: TextStyle(
                                  fontSize: 12, fontWeight: FontWeight.w800)),
                        ],
                      ),
                    ),
                    const SizedBox(width: 6),
                    FilledButton.icon(
                      onPressed: () => _payWithVnPay(inv),
                      icon: const Icon(Icons.payment_rounded, size: 15),
                      label: const Text('PayOS',
                          style: TextStyle(
                              fontSize: 12.5, fontWeight: FontWeight.w800)),
                      style: FilledButton.styleFrom(
                        backgroundColor: const Color(0xFFEA580C),
                        padding: const EdgeInsets.symmetric(
                            horizontal: 12, vertical: 8),
                        minimumSize: Size.zero,
                        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(10)),
                      ),
                    ),
                  ] else ...[
                    TextButton(
                      onPressed: () => _showDetailSheet(inv),
                      style: TextButton.styleFrom(
                        foregroundColor: _brandBlue,
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 6),
                        minimumSize: Size.zero,
                        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      ),
                      child: const Text('Chi tiết',
                          style: TextStyle(
                              fontSize: 12.5, fontWeight: FontWeight.w700)),
                    ),
                    if (isPaid && HospitalPrintService.canPrint) ...[
                      const SizedBox(width: 4),
                      FilledButton.icon(
                        onPressed: () => _printInvoice(inv),
                        icon: const Icon(Icons.print_rounded, size: 14),
                        label: const Text('In PDF',
                            style: TextStyle(
                                fontSize: 12, fontWeight: FontWeight.w700)),
                        style: FilledButton.styleFrom(
                          backgroundColor: _brandBlue,
                          padding: const EdgeInsets.symmetric(
                              horizontal: 10, vertical: 7),
                          minimumSize: Size.zero,
                          tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(10)),
                        ),
                      ),
                    ],
                  ],
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _infoChip(String text, Color fg, Color bg) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        text,
        style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: fg),
      ),
    );
  }
}
