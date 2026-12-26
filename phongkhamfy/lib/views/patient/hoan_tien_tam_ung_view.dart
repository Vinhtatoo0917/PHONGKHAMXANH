import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/qr_code_box.dart';
import 'vnpay_payment_view.dart';

class HoanTienTamUngView extends StatefulWidget {
  const HoanTienTamUngView({super.key});

  @override
  State<HoanTienTamUngView> createState() => _HoanTienTamUngViewState();
}

class _HoanTienTamUngViewState extends State<HoanTienTamUngView>
    with SingleTickerProviderStateMixin {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  static const List<String> _popularBanks = [
    'Vietcombank',
    'BIDV',
    'VietinBank',
    'Techcombank',
    'MB Bank',
    'ACB',
    'VPBank',
    'Agribank',
  ];

  static const List<int> _advancePresets = [
    1000000,
    2000000,
    5000000,
    10000000,
  ];

  late TabController _tab;
  final NumberFormat _moneyFormat = NumberFormat('#,###', 'vi_VN');
  final DateFormat _dateFormat = DateFormat('dd/MM/yyyy HH:mm');

  bool _loading = true;
  String? _error;
  List<Map<String, dynamic>> _eligible = [];
  List<Map<String, dynamic>> _requests = [];
  List<Map<String, dynamic>> _advances = [];
  List<Map<String, dynamic>> _stays = [];

  @override
  void initState() {
    super.initState();
    _tab = TabController(length: 2, vsync: this);
    _tab.addListener(() {
      if (mounted) setState(() {});
    });
    _load();
  }

  @override
  void dispose() {
    _tab.dispose();
    super.dispose();
  }

  double _toDouble(dynamic v) =>
      v is num ? v.toDouble() : (double.tryParse(v?.toString() ?? '0') ?? 0);

  String _vnd(dynamic v) => '${_moneyFormat.format(_toDouble(v).round())} đ';

  String _formatDate(dynamic raw) {
    final dt = DateTime.tryParse(raw?.toString() ?? '');
    return dt != null ? _dateFormat.format(dt) : (raw?.toString() ?? '—');
  }

  bool _isStayActive(Map<String, dynamic> s) {
    final st = (s['TrangThai']?.toString() ?? '').toLowerCase();
    return !['da_xuat_vien', 'xuat_vien', 'discharged', 'cancelled', 'da_huy']
        .contains(st);
  }

  ({String label, Color color, Color bg}) _refundStatusMeta(String raw) {
    switch (raw.toLowerCase()) {
      case 'da_hoan_tien':
      case 'completed':
        return (
          label: 'Đã hoàn tiền',
          color: const Color(0xFF0F766E),
          bg: const Color(0xFFCCFBF1),
        );
      case 'dang_xu_ly':
        return (
          label: 'Đang chuyển hoàn',
          color: const Color(0xFF0369A1),
          bg: const Color(0xFFE0F2FE),
        );
      case 'tu_choi':
      case 'rejected':
        return (
          label: 'Từ chối',
          color: const Color(0xFFDC2626),
          bg: const Color(0xFFFEE2E2),
        );
      default:
        return (
          label: 'Chờ Thu ngân duyệt',
          color: const Color(0xFFB45309),
          bg: const Color(0xFFFEF3C7),
        );
    }
  }

  ({String label, Color color, Color bg}) _advanceStatusMeta(String raw) {
    switch (raw.toLowerCase()) {
      case 'paid':
      case 'completed':
      case 'da_thanh_toan':
        return (
          label: 'Đã thanh toán',
          color: const Color(0xFF0F766E),
          bg: const Color(0xFFCCFBF1),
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

  String _methodLabel(String? raw) {
    switch ((raw ?? '').toLowerCase()) {
      case 'payos':
        return 'PayOS';
      case 'vnpay':
        return 'VNPay / PayOS';
      case 'vietqr':
        return 'VietQR';
      case 'tien_mat':
        return 'Tiền mặt';
      case 'chuyen_khoan':
        return 'Chuyển khoản';
      default:
        return (raw ?? '').isEmpty ? 'VietQR' : raw!;
    }
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final results = await Future.wait([
        HospitalApiService.get('/benhnhan/hoan-tien'),
        HospitalApiService.get('/benhnhan/noi-tru/tam-ung'),
        HospitalApiService.get('/benhnhan/noi-tru-cua-toi'),
      ]);
      final rRes = results[0];
      final aRes = results[1];
      final sRes = results[2];

      if (rRes['success'] != true && aRes['success'] != true && sRes['success'] != true) {
        throw Exception(
          rRes['message']?.toString() ??
              aRes['message']?.toString() ??
              sRes['message']?.toString() ??
              'Không tải được dữ liệu hoàn tiền / tạm ứng',
        );
      }

      final rData = rRes['data'] is Map
          ? Map<String, dynamic>.from(rRes['data'] as Map)
          : <String, dynamic>{};
      if (!mounted) return;
      setState(() {
        _eligible = (rData['eligible_appointments'] is List ? rData['eligible_appointments'] as List : [])
            .whereType<Map>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        _requests = (rData['requests'] is List ? rData['requests'] as List : [])
            .whereType<Map>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        _advances = (aRes['data'] is List ? aRes['data'] as List : [])
            .whereType<Map>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
        _stays = (sRes['data'] is List ? sRes['data'] as List : [])
            .whereType<Map>()
            .map((e) => Map<String, dynamic>.from(e))
            .toList();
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

  Future<void> _openRefundSheet(Map<String, dynamic> apt) async {
    final bankCtrl = TextEditingController();
    final accNoCtrl = TextEditingController();
    final accNameCtrl = TextEditingController(
      text: (apt['TenBenhNhan']?.toString() ?? '').toUpperCase(),
    );
    final reasonCtrl = TextEditingController(text: 'Yêu cầu hoàn tiền cọc lịch khám');
    bool submitting = false;
    String? formError;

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
                        Text(
                          'Yêu cầu hoàn cọc #LK${apt['MaLichKham']}',
                          style: const TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w800,
                            color: _ink,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          'Số tiền hoàn dự kiến: ${_vnd(apt['tien_coc'])}',
                          style: const TextStyle(
                            fontSize: 13.5,
                            fontWeight: FontWeight.w700,
                            color: Color(0xFF0F766E),
                          ),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          'Chọn nhanh ngân hàng',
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
                          children: _popularBanks.map((b) {
                            final sel = bankCtrl.text.trim().toLowerCase() ==
                                b.toLowerCase();
                            return GestureDetector(
                              onTap: () => setModalState(() {
                                bankCtrl.text = b;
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
                                  b,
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
                        const SizedBox(height: 12),
                        TextField(
                          controller: bankCtrl,
                          onChanged: (_) => setModalState(() => formError = null),
                          decoration: _fieldDecor('Ngân hàng nhận tiền *',
                              hint: 'VD: Vietcombank'),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: accNoCtrl,
                          keyboardType: TextInputType.number,
                          onChanged: (_) => setModalState(() => formError = null),
                          decoration: _fieldDecor('Số tài khoản nhận tiền *',
                              hint: 'Nhập chính xác số tài khoản'),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: accNameCtrl,
                          textCapitalization: TextCapitalization.characters,
                          onChanged: (_) => setModalState(() => formError = null),
                          decoration: _fieldDecor('Tên chủ tài khoản *',
                              hint: 'VD: NGUYEN VAN A'),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: reasonCtrl,
                          maxLines: 2,
                          decoration: _fieldDecor('Lý do / Ghi chú'),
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
                                        final bank = bankCtrl.text.trim();
                                        final accNo = accNoCtrl.text.trim();
                                        final accName = accNameCtrl.text.trim();
                                        if (bank.isEmpty ||
                                            accNo.isEmpty ||
                                            accName.isEmpty) {
                                          setModalState(() => formError =
                                              'Vui lòng nhập đầy đủ Ngân hàng, Số tài khoản và Tên chủ TK.');
                                          return;
                                        }
                                        setModalState(() => submitting = true);
                                        try {
                                          final res =
                                              await HospitalApiService.post(
                                            '/benhnhan/hoan-tien',
                                            {
                                              'ma_lich_kham': apt['MaLichKham'],
                                              'ngan_hang': bank,
                                              'so_tai_khoan': accNo,
                                              'ten_chu_tk': accName,
                                              'ly_do': reasonCtrl.text.trim(),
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
                                                    'Đã gửi yêu cầu hoàn tiền',
                                              ),
                                              backgroundColor:
                                                  res['success'] == true
                                                      ? const Color(0xFF0F766E)
                                                      : const Color(0xFFDC2626),
                                            ),
                                          );
                                          _load();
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
                                  submitting ? 'Đang gửi...' : 'Gửi Thu ngân',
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
    Future.delayed(const Duration(milliseconds: 350), () {
      bankCtrl.dispose();
      accNoCtrl.dispose();
      accNameCtrl.dispose();
      reasonCtrl.dispose();
    });
  }

  Future<void> _openAdvanceSheet(Map<String, dynamic> stay) async {
    final maNhapVien = int.tryParse(stay['MaNhapVien']?.toString() ?? '') ?? 0;
    if (maNhapVien <= 0) return;

    final amountCtrl = TextEditingController(text: '2000000');
    final noteCtrl = TextEditingController(
      text: 'Tạm ứng viện phí Nội trú #$maNhapVien',
    );
    String method = 'vietqr'; // vietqr | vnpay
    bool submitting = false;
    String? formError;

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
                        Text(
                          'Đóng tạm ứng Nội trú #$maNhapVien',
                          style: const TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w800,
                            color: _ink,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          '${stay['TenPhong'] ?? 'Phòng nội trú'}${stay['LyDo'] != null ? ' • ${stay['LyDo']}' : ''}',
                          style: const TextStyle(fontSize: 12.5, color: _muted),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          'Chọn nhanh số tiền tạm ứng',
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
                          children: _advancePresets.map((amt) {
                            final sel =
                                (double.tryParse(amountCtrl.text.trim()) ?? 0)
                                        .round() ==
                                    amt;
                            return GestureDetector(
                              onTap: () => setModalState(() {
                                amountCtrl.text = amt.toString();
                                formError = null;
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
                                  _vnd(amt),
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w800,
                                    color: sel ? Colors.white : _ink,
                                  ),
                                ),
                              ),
                            );
                          }).toList(),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: amountCtrl,
                          keyboardType: TextInputType.number,
                          onChanged: (_) => setModalState(() => formError = null),
                          decoration: _fieldDecor(
                            'Số tiền tạm ứng (VNĐ) *',
                            hint: 'Tối thiểu 50.000 đ',
                          ),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: noteCtrl,
                          decoration: _fieldDecor('Ghi chú phiếu tạm ứng'),
                        ),
                        const SizedBox(height: 14),
                        const Text(
                          'Phương thức thanh toán',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w700,
                            color: _muted,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Row(
                          children: [
                            Expanded(
                              child: _methodCard(
                                title: 'VietQR',
                                subtitle: 'Quét mã ngân hàng',
                                icon: Icons.qr_code_2_rounded,
                                selected: method == 'vietqr',
                                onTap: () =>
                                    setModalState(() => method = 'vietqr'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: _methodCard(
                                title: 'PayOS',
                                subtitle: 'VietQR / PayOS',
                                icon: Icons.payment_rounded,
                                selected: method == 'payos',
                                onTap: () =>
                                    setModalState(() => method = 'payos'),
                              ),
                            ),
                          ],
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
                                        final amount = double.tryParse(
                                              amountCtrl.text
                                                  .replaceAll('.', '')
                                                  .replaceAll(',', '')
                                                  .trim(),
                                            ) ??
                                            0;
                                        if (amount < 50000) {
                                          setModalState(() => formError =
                                              'Số tiền tạm ứng tối thiểu là 50.000 đ.');
                                          return;
                                        }
                                        setModalState(() => submitting = true);
                                        try {
                                          final res =
                                              await HospitalApiService.post(
                                            '/benhnhan/noi-tru/tam-ung',
                                            {
                                              'ma_nhap_vien': maNhapVien,
                                              'so_tien': amount,
                                              'phuong_thuc': method,
                                              'ghi_chu': noteCtrl.text.trim(),
                                              if (kIsWeb && method == 'vnpay')
                                                'app_return_url':
                                                    Uri.base.origin,
                                            },
                                          );
                                          if (!ctx.mounted) return;
                                          if (res['success'] == true &&
                                              res['data'] is Map &&
                                              res['data']['payment'] is Map) {
                                            Navigator.pop(ctx);
                                            if (!mounted) return;
                                            final p = Map<String, dynamic>.from(
                                                res['data']['payment'] as Map);
                                            if (method == 'payos' || method == 'vnpay') {
                                              final url = p['payment_url']
                                                      ?.toString() ??
                                                  '';
                                              final maHd = (p['MaHoaDon'] ?? res['data']?['advance']?['MaHoaDon'])
                                                      ?.toString() ??
                                                  '';
                                              final orderCode = p['orderCode']?.toString();
                                              final qrCode = p['qrCode']?.toString();
                                              if (url.isNotEmpty) {
                                                await showPayosQrModal(
                                                  context,
                                                  paymentUrl: url,
                                                  maHoaDon: maHd,
                                                  orderCode: orderCode,
                                                  qrCode: qrCode,
                                                  soTien: amount,
                                                  loaiHoaDon:
                                                      'Tạm ứng Nội trú #$maNhapVien',
                                                );
                                              }
                                            } else {
                                              await _showVietQrPaymentSheet(
                                                p,
                                                title:
                                                    'VietQR Tạm ứng Nội trú #$maNhapVien',
                                              );
                                            }
                                            _load();
                                          } else {
                                            setModalState(() {
                                              submitting = false;
                                              formError = res['message']
                                                      ?.toString() ??
                                                  'Không tạo được phiếu tạm ứng';
                                            });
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
                                    : Icon(
                                        method == 'vnpay'
                                            ? Icons.payment_rounded
                                            : Icons.qr_code_2_rounded,
                                        size: 17,
                                      ),
                                label: Text(
                                  submitting
                                      ? 'Đang tạo...'
                                      : (method == 'vnpay'
                                          ? 'Thanh toán VNPay'
                                          : 'Tạo mã VietQR'),
                                  style: const TextStyle(
                                      fontWeight: FontWeight.w800),
                                ),
                                style: FilledButton.styleFrom(
                                  backgroundColor: method == 'vnpay'
                                      ? const Color(0xFFEA580C)
                                      : _brandBlue,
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
    Future.delayed(const Duration(milliseconds: 350), () {
      amountCtrl.dispose();
      noteCtrl.dispose();
    });
  }

  Widget _methodCard({
    required String title,
    required String subtitle,
    required IconData icon,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: selected ? const Color(0xFFEFF6FF) : _bg,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: selected ? _brandBlue : const Color(0xFFD9E2EC),
            width: selected ? 1.6 : 1,
          ),
        ),
        child: Row(
          children: [
            Icon(icon,
                color: selected ? _brandBlue : _muted, size: 22),
            const SizedBox(width: 8),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w800,
                      color: selected ? _brandBlue : _ink,
                    ),
                  ),
                  Text(
                    subtitle,
                    style: const TextStyle(fontSize: 11, color: _muted),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _showVietQrPaymentSheet(
    Map<String, dynamic> p, {
    required String title,
  }) async {
    final qrPayload = p['qr_payload']?.toString() ?? '';
    final qrImageUrl = p['qr_image_url']?.toString() ?? '';
    final bank =
        p['bank_name']?.toString() ?? p['bank_id']?.toString() ?? 'Ngân hàng';
    final accountNo = p['account_no']?.toString() ?? '—';
    final accountName = p['account_name']?.toString() ?? 'Bệnh viện MediCore';
    final content = p['transfer_content']?.toString() ?? '—';
    final amount = _toDouble(p['amount']);

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Center(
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
                      width: 40,
                      height: 4,
                      decoration: BoxDecoration(
                        color: Colors.grey.shade300,
                        borderRadius: BorderRadius.circular(4),
                      ),
                    ),
                    const SizedBox(height: 14),
                    Text(
                      title,
                      textAlign: TextAlign.center,
                      style: const TextStyle(
                        fontSize: 16.5,
                        fontWeight: FontWeight.w800,
                        color: _ink,
                      ),
                    ),
                    const SizedBox(height: 14),
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: _bg,
                        borderRadius: BorderRadius.circular(18),
                        border: Border.all(color: const Color(0xFFE2E8F0)),
                      ),
                      child: qrImageUrl.isNotEmpty
                          ? ClipRRect(
                              borderRadius: BorderRadius.circular(12),
                              child: Image.network(
                                qrImageUrl,
                                height: 210,
                                width: 210,
                                fit: BoxFit.contain,
                                cacheWidth: 480,
                                gaplessPlayback: true,
                                loadingBuilder: (_, child, progress) {
                                  if (progress == null) return child;
                                  return const SizedBox(
                                    height: 210,
                                    width: 210,
                                    child: Center(
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2.2,
                                        color: _brandBlue,
                                      ),
                                    ),
                                  );
                                },
                                errorBuilder: (_, _, _) => qrPayload.isNotEmpty
                                    ? QrCodeBox(data: qrPayload, size: 190)
                                    : const SizedBox(
                                        height: 120,
                                        child: Center(
                                            child: Text('Không tải được QR')),
                                      ),
                              ),
                            )
                          : QrCodeBox(data: qrPayload, size: 190),
                    ),
                    const SizedBox(height: 14),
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
                          _copyRow(ctx, 'Nội dung CK', content),
                        ],
                      ),
                    ),
                    const SizedBox(height: 14),
                    SizedBox(
                      width: double.infinity,
                      child: FilledButton(
                        onPressed: () => Navigator.pop(ctx),
                        style: FilledButton.styleFrom(
                          backgroundColor: _brandBlue,
                          padding: const EdgeInsets.symmetric(vertical: 12),
                          shape: RoundedRectangleBorder(
                              borderRadius: BorderRadius.circular(12)),
                        ),
                        child: const Text('Đóng & cập nhật trạng thái',
                            style: TextStyle(fontWeight: FontWeight.w800)),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _reopenAdvanceQr(Map<String, dynamic> adv) async {
    final maHd = int.tryParse(adv['MaHoaDon']?.toString() ?? '') ?? 0;
    if (maHd <= 0) return;
    try {
      final res = await HospitalApiService.post('/benhnhan/vietqr/tao-ma', {
        'ma_hoa_don': maHd,
      });
      if (!mounted) return;
      if (res['success'] == true && res['data'] is Map) {
        await _showVietQrPaymentSheet(
          Map<String, dynamic>.from(res['data'] as Map),
          title: 'VietQR Phiếu tạm ứng #HD$maHd',
        );
        _load();
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Không mở lại được mã VietQR'),
            backgroundColor: const Color(0xFFDC2626),
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Lỗi VietQR: ${e.toString().replaceFirst('Exception: ', '')}'),
          backgroundColor: const Color(0xFFDC2626),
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
                fontSize: highlight ? 14.5 : 13,
                fontWeight: highlight ? FontWeight.w900 : FontWeight.w700,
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

  Widget _sectionHeader(String title, {int? count}) {
    return Padding(
      padding: const EdgeInsets.only(left: 2, bottom: 10),
      child: Row(
        children: [
          Flexible(
            child: Text(
              title.toUpperCase(),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w800,
                color: _muted,
                letterSpacing: 0.6,
              ),
            ),
          ),
          if (count != null) ...[
            const SizedBox(width: 6),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
              decoration: BoxDecoration(
                color: _brandBlue.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                '$count',
                style: const TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w800,
                  color: _brandBlue,
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _emptyCard(IconData icon, String title, String subtitle) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 22),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Column(
        children: [
          Icon(icon, size: 32, color: Colors.grey.shade400),
          const SizedBox(height: 8),
          Text(
            title,
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 13.5,
              fontWeight: FontWeight.w700,
              color: _ink,
            ),
          ),
          const SizedBox(height: 3),
          Text(
            subtitle,
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 12, color: _muted),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final totalAdvancePaid = _advances
        .where((a) =>
            ['paid', 'completed', 'da_thanh_toan']
                .contains((a['trang_thai']?.toString() ?? '').toLowerCase()))
        .fold<double>(0, (s, a) => s + _toDouble(a['so_tien']));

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
                                    'Hoàn tiền & Tạm ứng',
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 18,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                  Text(
                                    'Đồng bộ trực tiếp với Thu ngân & Nội trú',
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
                        // Summary 3 tiles
                        Row(
                          children: [
                            Expanded(
                              child: _headerStat(
                                'Chờ hoàn cọc',
                                '${_eligible.length} lịch',
                                Icons.savings_outlined,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _headerStat(
                                'Phiếu hoàn',
                                '${_requests.length} phiếu',
                                Icons.assignment_return_outlined,
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: _headerStat(
                                'Tạm ứng',
                                totalAdvancePaid > 0
                                    ? _vnd(totalAdvancePaid)
                                    : '${_advances.length} phiếu',
                                Icons.local_hospital_outlined,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              // Segmented pill tabs
              Padding(
                padding: const EdgeInsets.fromLTRB(14, 12, 14, 6),
                child: Container(
                  padding: const EdgeInsets.all(4),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: const Color(0xFFE2E8F0)),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: _tabPill(
                          'Hoàn cọc / Hoàn tiền',
                          0,
                          badge: _eligible.length + _requests.length,
                        ),
                      ),
                      const SizedBox(width: 4),
                      Expanded(
                        child: _tabPill(
                          'Tạm ứng nội trú',
                          1,
                          badge: _stays.length,
                        ),
                      ),
                    ],
                  ),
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
                        : TabBarView(
                            controller: _tab,
                            children: [
                              _buildRefundTab(),
                              _buildAdvanceTab(),
                            ],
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
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: Colors.white70, size: 16),
          const SizedBox(height: 5),
          Text(
            value,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 13,
              fontWeight: FontWeight.w800,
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
    );
  }

  Widget _tabPill(String label, int index, {int badge = 0}) {
    final selected = _tab.index == index;
    return GestureDetector(
      onTap: () => _tab.animateTo(index),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(vertical: 9, horizontal: 8),
        decoration: BoxDecoration(
          color: selected ? _brandBlue : Colors.transparent,
          borderRadius: BorderRadius.circular(10),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Flexible(
              child: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 12.5,
                  fontWeight: FontWeight.w800,
                  color: selected ? Colors.white : _muted,
                ),
              ),
            ),
            if (badge > 0) ...[
              const SizedBox(width: 5),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                decoration: BoxDecoration(
                  color: selected
                      ? Colors.white.withValues(alpha: 0.22)
                      : _bg,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  '$badge',
                  style: TextStyle(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w800,
                    color: selected ? Colors.white : _ink,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildRefundTab() {
    return RefreshIndicator(
      onRefresh: _load,
      color: _brandBlue,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(14, 10, 14, 24),
        children: [
          _sectionHeader('Lịch khám đủ điều kiện hoàn cọc',
              count: _eligible.length),
          if (_eligible.isEmpty)
            _emptyCard(
              Icons.check_circle_outline_rounded,
              'Không có lịch khám chờ hoàn cọc',
              'Các lịch khám hủy hợp lệ đã đặt cọc sẽ hiển thị tại đây để bạn gửi yêu cầu hoàn tiền.',
            )
          else
            ..._eligible.map((e) {
              final doctor = (e['TenBacSi']?.toString() ?? '').trim();
              final dept = (e['ChuyenKhoa']?.toString() ?? '').trim();
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: const Color(0xFF99F6E4)),
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.03),
                      blurRadius: 8,
                      offset: const Offset(0, 2),
                    ),
                  ],
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _vnd(e['tien_coc']),
                            style: const TextStyle(
                              fontSize: 17,
                              fontWeight: FontWeight.w900,
                              color: Color(0xFF0F766E),
                            ),
                          ),
                          const SizedBox(height: 3),
                          Text(
                            'Lịch khám #LK${e['MaLichKham']} • Ngày ${e['Ngay'] ?? '—'}',
                            style: const TextStyle(
                              fontSize: 12.5,
                              fontWeight: FontWeight.w700,
                              color: _ink,
                            ),
                          ),
                          if (doctor.isNotEmpty)
                            Text(
                              'BS. $doctor${dept.isNotEmpty ? ' • $dept' : ''}',
                              style:
                                  const TextStyle(fontSize: 12, color: _muted),
                            ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 8),
                    FilledButton(
                      onPressed: () => _openRefundSheet(e),
                      style: FilledButton.styleFrom(
                        backgroundColor: _brandBlue,
                        padding: const EdgeInsets.symmetric(
                            horizontal: 12, vertical: 10),
                        shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(11)),
                      ),
                      child: const Text('Hoàn tiền',
                          style: TextStyle(
                              fontSize: 12.5, fontWeight: FontWeight.w800)),
                    ),
                  ],
                ),
              );
            }),
          const SizedBox(height: 18),
          _sectionHeader('Tiến độ yêu cầu hoàn tiền đã gửi',
              count: _requests.length),
          if (_requests.isEmpty)
            _emptyCard(
              Icons.receipt_long_outlined,
              'Chưa có yêu cầu hoàn tiền nào',
              'Mọi yêu cầu hoàn tiền cọc gửi tới bộ phận Thu ngân sẽ được theo dõi tiến độ tại đây.',
            )
          else
            ..._requests.map((r) {
              final st = _refundStatusMeta(r['trang_thai']?.toString() ?? '');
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
                        Expanded(
                          child: Text(
                            '${_vnd(r['so_tien'])} • ${r['ngan_hang'] ?? ''}',
                            style: const TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w800,
                              color: _ink,
                            ),
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 9, vertical: 4),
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
                    const SizedBox(height: 6),
                    Text(
                      'STK: ${r['so_tai_khoan'] ?? '—'} • ${r['ten_chu_tk'] ?? '—'}',
                      style: const TextStyle(fontSize: 12.5, color: _ink),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      '${r['MaLichKham'] != null ? 'Lịch #LK${r['MaLichKham']} • ' : ''}${_formatDate(r['created_at'])}',
                      style: const TextStyle(fontSize: 11.5, color: _muted),
                    ),
                    if ((r['ly_do']?.toString() ?? '').isNotEmpty) ...[
                      const SizedBox(height: 6),
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 7),
                        decoration: BoxDecoration(
                          color: _bg,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Text(
                          'Lý do: ${r['ly_do']}',
                          style: const TextStyle(fontSize: 12, color: _muted),
                        ),
                      ),
                    ],
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _buildAdvanceTab() {
    return RefreshIndicator(
      onRefresh: _load,
      color: _brandBlue,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(14, 10, 14, 24),
        children: [
          _sectionHeader('Hồ sơ nội trú', count: _stays.length),
          if (_stays.isEmpty)
            _emptyCard(
              Icons.local_hospital_outlined,
              'Bạn chưa có đợt điều trị nội trú nào',
              'Khi có chỉ định nhập viện, bạn có thể đóng tạm ứng trực tuyến bằng VietQR hoặc VNPay ngay tại đây.',
            )
          else
            ..._stays.map((s) {
              final active = _isStayActive(s);
              final tongTamUng = _toDouble(s['TongTamUng'] ?? s['tong_tam_ung']);
              final tongChiPhi = _toDouble(s['TongChiPhi'] ?? s['tong_chi_phi']);
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: active
                        ? const Color(0xFFBFDBFE)
                        : const Color(0xFFE2E8F0),
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Container(
                          width: 38,
                          height: 38,
                          decoration: BoxDecoration(
                            color: active
                                ? const Color(0xFFEFF6FF)
                                : _bg,
                            borderRadius: BorderRadius.circular(11),
                          ),
                          child: Icon(
                            Icons.bed_rounded,
                            color: active ? _brandBlue : _muted,
                            size: 20,
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Nhập viện #${s['MaNhapVien']} • ${s['TenPhong'] ?? 'Phòng nội trú'}',
                                style: const TextStyle(
                                  fontSize: 14.5,
                                  fontWeight: FontWeight.w800,
                                  color: _ink,
                                ),
                              ),
                              if ((s['LyDo']?.toString() ?? '').isNotEmpty)
                                Text(
                                  'Chẩn đoán / Lý do: ${s['LyDo']}',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                      fontSize: 12, color: _muted),
                                ),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 8, vertical: 3.5),
                          decoration: BoxDecoration(
                            color: active
                                ? const Color(0xFFCCFBF1)
                                : const Color(0xFFE2E8F0),
                            borderRadius: BorderRadius.circular(10),
                          ),
                          child: Text(
                            active ? 'Đang điều trị' : 'Đã xuất viện',
                            style: TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                              color: active
                                  ? const Color(0xFF0F766E)
                                  : const Color(0xFF475569),
                            ),
                          ),
                        ),
                      ],
                    ),
                    if (tongTamUng > 0 || tongChiPhi > 0) ...[
                      const SizedBox(height: 10),
                      Container(
                        padding: const EdgeInsets.symmetric(
                            horizontal: 10, vertical: 8),
                        decoration: BoxDecoration(
                          color: _bg,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Row(
                          children: [
                            Expanded(
                              child: Text(
                                'Đã tạm ứng: ${_vnd(tongTamUng)}',
                                style: const TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                  color: Color(0xFF0F766E),
                                ),
                              ),
                            ),
                            if (tongChiPhi > 0)
                              Text(
                                'Chi phí: ${_vnd(tongChiPhi)}',
                                style: const TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                  color: _ink,
                                ),
                              ),
                          ],
                        ),
                      ),
                    ],
                    if (active) ...[
                      const SizedBox(height: 10),
                      SizedBox(
                        width: double.infinity,
                        child: FilledButton.icon(
                          onPressed: () => _openAdvanceSheet(s),
                          icon: const Icon(Icons.add_card_rounded, size: 17),
                          label: const Text(
                            'Đóng tạm ứng viện phí',
                            style: TextStyle(fontWeight: FontWeight.w800),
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
                  ],
                ),
              );
            }),
          const SizedBox(height: 18),
          _sectionHeader('Lịch sử phiếu tạm ứng', count: _advances.length),
          if (_advances.isEmpty)
            _emptyCard(
              Icons.account_balance_wallet_outlined,
              'Chưa có phiếu tạm ứng nào',
              'Các phiếu tạm ứng nội trú bạn đã tạo sẽ tự động đồng bộ trạng thái thanh toán với Thu ngân.',
            )
          else
            ..._advances.map((a) {
              final st = _advanceStatusMeta(a['trang_thai']?.toString() ?? '');
              final isPending =
                  (a['trang_thai']?.toString() ?? '').toLowerCase() ==
                      'pending';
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
                        Expanded(
                          child: Text(
                            '${_vnd(a['so_tien'])} • ${_methodLabel(a['phuong_thuc']?.toString())}',
                            style: const TextStyle(
                              fontSize: 15,
                              fontWeight: FontWeight.w800,
                              color: _ink,
                            ),
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 9, vertical: 4),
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
                    const SizedBox(height: 4),
                    Text(
                      'Nhập viện #${a['ma_nhap_vien']}${a['MaHoaDon'] != null ? ' • Hóa đơn #HD${a['MaHoaDon']}' : ' • Thu tại quầy'}',
                      style: const TextStyle(fontSize: 12.5, color: _muted),
                    ),
                    if ((a['ghi_chu']?.toString() ?? '').isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text(
                        a['ghi_chu'].toString(),
                        style: const TextStyle(fontSize: 12, color: _ink),
                      ),
                    ],
                    if (isPending && a['MaHoaDon'] != null) ...[
                      const SizedBox(height: 10),
                      Align(
                        alignment: Alignment.centerRight,
                        child: OutlinedButton.icon(
                          onPressed: () => _reopenAdvanceQr(a),
                          icon: const Icon(Icons.qr_code_2_rounded, size: 15),
                          label: const Text('Xem lại mã VietQR',
                              style: TextStyle(
                                  fontSize: 12, fontWeight: FontWeight.w700)),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: const Color(0xFF0F766E),
                            side: const BorderSide(color: Color(0xFF99F6E4)),
                            padding: const EdgeInsets.symmetric(
                                horizontal: 10, vertical: 6),
                            minimumSize: Size.zero,
                            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                            shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(10)),
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }
}
