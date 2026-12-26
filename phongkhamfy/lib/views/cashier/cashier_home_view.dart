import 'dart:async';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../controllers/auth_controller.dart';
import '../../services/hospital_api_service.dart';
import '../../services/hospital_print_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/medicore_ui.dart';
import '../../widgets/staff_hr_sheet.dart';
import '../auth/login_view.dart';
import 'bhyt_xml_view.dart';
import 'xu_ly_thanh_toan_view.dart';

class CashierHomeView extends StatefulWidget {
  const CashierHomeView({super.key});

  @override
  State<CashierHomeView> createState() => _CashierHomeViewState();
}

class _CashierHomeViewState extends State<CashierHomeView> {
  final _authService = DichVuXacThuc();
  final _moneyFmt = NumberFormat.currency(locale: 'vi_VN', symbol: 'đ');
  final _searchCtrl = TextEditingController();

  bool _loading = true;
  String _statusFilter = 'pending'; // pending | paid | all
  Map<String, dynamic> _stats = {};
  List<Map<String, dynamic>> _invoices = [];
  Timer? _rtTimer;

  @override
  void initState() {
    super.initState();
    _loadAll();
    _rtTimer = Timer.periodic(
      const Duration(seconds: 12),
      (_) => _loadAll(silent: true),
    );
  }

  @override
  void dispose() {
    _rtTimer?.cancel();
    _searchCtrl.dispose();
    super.dispose();
  }

  double _toDouble(dynamic v) =>
      v is num ? v.toDouble() : (double.tryParse(v?.toString() ?? '0') ?? 0);

  Future<void> _loadAll({bool silent = false}) async {
    if (!silent) setState(() => _loading = true);
    try {
      final q = _searchCtrl.text.trim();
      final queryStr = q.isNotEmpty
          ? '?status=$_statusFilter&search=${Uri.encodeQueryComponent(q)}'
          : '?status=$_statusFilter';
      final results = await Future.wait([
        HospitalApiService.get('/cashier/today-statistics'),
        HospitalApiService.get('/cashier/all-invoices$queryStr'),
      ]);
      if (!mounted) return;
      setState(() {
        _stats = Map<String, dynamic>.from(results[0]['data'] ?? {});
        _invoices = List<Map<String, dynamic>>.from(results[1]['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted && !silent) setState(() => _loading = false);
    }
  }

  Future<void> _logout() async {
    await _authService.dangXuat();
    if (!mounted) return;
    Navigator.pushAndRemoveUntil(
      context,
      MaterialPageRoute(builder: (_) => const ManHinhDangNhap()),
      (_) => false,
    );
  }

  Future<void> _applyBhyt(Map<String, dynamic> hd) async {
    final res = await HospitalApiService.post(
      '/cashier/invoices/${hd['MaHoaDon']}/ap-dung-bhyt',
      {},
    );
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res['message']?.toString() ?? 'Đã kiểm tra áp dụng BHYT'),
        backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
      ),
    );
    _loadAll();
  }

  Future<void> _openCollectPaymentDialog(Map<String, dynamic> hd) async {
    String method = 'cash';
    final amountDue = _toDouble(hd['SoTienPhaiTra']);
    final receivedCtrl = TextEditingController(
      text: amountDue.round().toString(),
    );
    bool submitting = false;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) {
          final received = double.tryParse(receivedCtrl.text.trim()) ?? 0;
          final change = received - amountDue;
          return AlertDialog(
            title: Text('Thu tiền Hóa đơn #${hd['MaHoaDon']}'),
            content: SizedBox(
              width: 420,
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Bệnh nhân: ${hd['TenBenhNhan'] ?? ''}',
                      style: AppText.headline.copyWith(fontSize: 15),
                    ),
                    const SizedBox(height: 6),
                    Text('Tổng chi phí: ${_moneyFmt.format(_toDouble(hd['TongTien']))}'),
                    if (_toDouble(hd['GiamBHYT']) > 0)
                      Text(
                        'BHYT chi trả: -${_moneyFmt.format(_toDouble(hd['GiamBHYT']))}',
                        style: const TextStyle(color: AppColors.success, fontWeight: FontWeight.w600),
                      ),
                    const SizedBox(height: 4),
                    Text(
                      'Số tiền phải thu: ${_moneyFmt.format(amountDue)}',
                      style: const TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                        color: AppColors.primary,
                      ),
                    ),
                    const SizedBox(height: 14),
                    DropdownButtonFormField<String>(
                      initialValue: method,
                      decoration: const InputDecoration(
                        labelText: 'Phương thức thanh toán',
                        border: OutlineInputBorder(),
                      ),
                      items: const [
                        DropdownMenuItem(value: 'cash', child: Text('Tiền mặt tại quầy')),
                        DropdownMenuItem(value: 'bank', child: Text('Chuyển khoản / Quẹt thẻ')),
                      ],
                      onChanged: (v) => setDlg(() => method = v ?? 'cash'),
                    ),
                    if (method == 'cash') ...[
                      const SizedBox(height: 12),
                      TextField(
                        controller: receivedCtrl,
                        keyboardType: TextInputType.number,
                        onChanged: (_) => setDlg(() {}),
                        decoration: const InputDecoration(
                          labelText: 'Tiền khách đưa (VNĐ)',
                          border: OutlineInputBorder(),
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(
                        change >= 0
                            ? 'Tiền thừa trả khách: ${_moneyFmt.format(change)}'
                            : 'Còn thiếu: ${_moneyFmt.format(-change)}',
                        style: TextStyle(
                          fontWeight: FontWeight.w700,
                          color: change >= 0 ? AppColors.success : Colors.red,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
            actions: [
              TextButton(
                onPressed: submitting ? null : () => Navigator.pop(ctx),
                child: const Text('Hủy'),
              ),
              FilledButton(
                onPressed: submitting
                    ? null
                    : () async {
                        setDlg(() => submitting = true);
                        final res = await HospitalApiService.post(
                          '/cashier/invoices/${hd['MaHoaDon']}/mark-paid',
                          {'payment_method': method},
                        );
                        if (!ctx.mounted) return;
                        Navigator.pop(ctx);
                        if (!mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(
                            content: Text(res['message']?.toString() ?? 'Đã thu tiền'),
                            backgroundColor:
                                res['success'] == true ? AppColors.success : AppColors.danger,
                          ),
                        );
                        _loadAll();
                      },
                child: Text(submitting ? 'Đang xử lý...' : 'Xác nhận đã thu'),
              ),
            ],
          );
        },
      ),
    );
    receivedCtrl.dispose();
  }

  void _showReceiptDialog(Map<String, dynamic> hd) {
    showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Biên lai Hóa đơn #${hd['MaHoaDon']}'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Bệnh nhân: ${hd['TenBenhNhan'] ?? ''}'),
            const SizedBox(height: 6),
            Text('Tổng chi phí: ${_moneyFmt.format(_toDouble(hd['TongTien']))}'),
            Text('Giảm BHYT: ${_moneyFmt.format(_toDouble(hd['GiamBHYT']))}'),
            const Divider(height: 16),
            Text(
              'Thực thu: ${_moneyFmt.format(_toDouble(hd['SoTienPhaiTra']))}',
              style: const TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w800,
                color: AppColors.primary,
              ),
            ),
            const SizedBox(height: 6),
            Text('Ngày lập: ${hd['NgayTao'] ?? ''}', style: AppText.caption),
          ],
        ),
        actions: [
          if (HospitalPrintService.canPrint)
            TextButton.icon(
            onPressed: () => HospitalPrintService.printDocument(
              context,
              title: 'Biên Lai Thu Tiền #HD${hd['MaHoaDon']}',
              fields: [
                ('Mã hóa đơn', '#HD${hd['MaHoaDon']}'),
                ('Bệnh nhân', hd['TenBenhNhan']?.toString() ?? ''),
                ('Tổng chi phí', _moneyFmt.format(_toDouble(hd['TongTien']))),
                ('BHYT chi trả', _moneyFmt.format(_toDouble(hd['GiamBHYT']))),
                ('Thực thu', _moneyFmt.format(_toDouble(hd['SoTienPhaiTra']))),
                ('Ngày lập', hd['NgayTao']?.toString() ?? ''),
              ],
            ),
            icon: const Icon(Icons.print_rounded, size: 18),
            label: const Text('In biên lai'),
          ),
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Đóng')),
        ],
      ),
    );
  }

  Widget _buildCashierTab() {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
          child: MediCoreResponsiveStats(
            children: [
              MediCoreStatCard(
                label: 'Hóa đơn chờ thu',
                value: '${_stats['total_pending'] ?? 0}',
                icon: Icons.pending_actions_rounded,
                color: AppColors.warning,
              ),
              MediCoreStatCard(
                label: 'Đã thu hôm nay',
                value: '${_stats['total_paid'] ?? 0}',
                icon: Icons.check_circle_rounded,
                color: AppColors.success,
              ),
              MediCoreStatCard(
                label: 'Doanh thu hôm nay',
                value: _moneyFmt.format(_toDouble(_stats['total_amount'])),
                icon: Icons.payments_rounded,
                color: AppColors.primary,
              ),
            ],
          ),
        ),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16),
          child: Column(
            children: [
              TextField(
                controller: _searchCtrl,
                textInputAction: TextInputAction.search,
                onSubmitted: (_) => _loadAll(),
                decoration: InputDecoration(
                  hintText: 'Tìm theo mã hóa đơn hoặc tên bệnh nhân...',
                  prefixIcon: const Icon(Icons.search_rounded),
                  suffixIcon: IconButton(
                    icon: const Icon(Icons.arrow_forward_rounded),
                    onPressed: _loadAll,
                  ),
                  isDense: true,
                  filled: true,
                  fillColor: Colors.white,
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
              const SizedBox(height: 8),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    ChoiceChip(
                      label: const Text('Chờ thanh toán'),
                      selected: _statusFilter == 'pending',
                      onSelected: (_) {
                        setState(() => _statusFilter = 'pending');
                        _loadAll();
                      },
                    ),
                    const SizedBox(width: 8),
                    ChoiceChip(
                      label: const Text('Đã thanh toán'),
                      selected: _statusFilter == 'paid',
                      onSelected: (_) {
                        setState(() => _statusFilter = 'paid');
                        _loadAll();
                      },
                    ),
                    const SizedBox(width: 8),
                    ChoiceChip(
                      label: const Text('Tất cả'),
                      selected: _statusFilter == 'all',
                      onSelected: (_) {
                        setState(() => _statusFilter = 'all');
                        _loadAll();
                      },
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 8),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : _invoices.isEmpty
                  ? const MediCoreEmptyState(
                      icon: Icons.receipt_long_outlined,
                      message: 'Không có hóa đơn nào trong mục này.',
                    )
                  : RefreshIndicator(
                      onRefresh: _loadAll,
                      child: ListView.builder(
                        padding: const EdgeInsets.all(16),
                        itemCount: _invoices.length,
                        itemBuilder: (_, i) {
                          final hd = _invoices[i];
                          final isPaid = hd['TrangThai'] == 'paid';
                          final bhyt = _toDouble(hd['GiamBHYT']);
                          return Card(
                            margin: const EdgeInsets.only(bottom: 10),
                            child: Padding(
                              padding: const EdgeInsets.all(14),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      CircleAvatar(
                                        backgroundColor: isPaid
                                            ? AppColors.successBg
                                            : AppColors.primaryBg,
                                        child: Icon(
                                          isPaid
                                              ? Icons.check_circle_rounded
                                              : Icons.receipt_rounded,
                                          color: isPaid ? AppColors.success : AppColors.primary,
                                        ),
                                      ),
                                      const SizedBox(width: 12),
                                      Expanded(
                                        child: Column(
                                          crossAxisAlignment: CrossAxisAlignment.start,
                                          children: [
                                            Text(
                                              'Hóa đơn #${hd['MaHoaDon']} • ${hd['TenBenhNhan'] ?? ''}',
                                              style: AppText.headline.copyWith(fontSize: 15),
                                            ),
                                            Text(
                                              'Phải trả: ${_moneyFmt.format(_toDouble(hd['SoTienPhaiTra']))}'
                                              '${bhyt > 0 ? ' (Đã giảm BHYT: ${_moneyFmt.format(bhyt)})' : ''}',
                                              style: AppText.caption.copyWith(
                                                color: AppColors.primary,
                                                fontWeight: FontWeight.w700,
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                      MediCoreBadge(
                                        text: isPaid ? 'Đã thu' : 'Chờ thu',
                                        color: isPaid ? AppColors.success : AppColors.warning,
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 10),
                                  Wrap(
                                    spacing: 8,
                                    runSpacing: 6,
                                    children: [
                                      OutlinedButton(
                                        onPressed: () => isPaid
                                            ? _showReceiptDialog(hd)
                                            : Navigator.push(
                                                context,
                                                MaterialPageRoute(
                                                  builder: (_) => const XuLyThanhToanView(),
                                                ),
                                              ),
                                        child: Text(isPaid ? 'Xem biên lai' : 'Chi tiết'),
                                      ),
                                      if (!isPaid) ...[
                                        OutlinedButton.icon(
                                          onPressed: () => _applyBhyt(hd),
                                          icon: const Icon(Icons.health_and_safety_outlined, size: 16),
                                          label: const Text('Áp BHYT'),
                                        ),
                                        ElevatedButton.icon(
                                          onPressed: () => _openCollectPaymentDialog(hd),
                                          icon: const Icon(Icons.payments_rounded, size: 16),
                                          label: const Text('Thu tiền'),
                                        ),
                                      ],
                                    ],
                                  ),
                                ],
                              ),
                            ),
                          );
                        },
                      ),
                    ),
        ),
      ],
    );
  }

  Future<void> _openAdvanceDialog() async {
    final nvCtrl = TextEditingController();
    final amtCtrl = TextEditingController(text: '2000000');
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Đóng tạm ứng viện phí nội trú'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: nvCtrl,
              keyboardType: TextInputType.number,
              decoration: const InputDecoration(labelText: 'Mã Nhập viện (MaNhapVien)'),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: amtCtrl,
              keyboardType: TextInputType.number,
              decoration: const InputDecoration(labelText: 'Số tiền tạm ứng (VNĐ)'),
            ),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
          ElevatedButton(
            onPressed: () async {
              final id = int.tryParse(nvCtrl.text.trim());
              final amt = double.tryParse(amtCtrl.text.trim());
              if (id == null || amt == null) return;
              final res = await HospitalApiService.post(
                '/noi-tru/$id/tam-ung',
                {'so_tien': amt, 'phuong_thuc': 'tien_mat'},
              );
              if (!ctx.mounted) return;
              ScaffoldMessenger.of(ctx).showSnackBar(
                SnackBar(content: Text(res['message']?.toString() ?? '')),
              );
              if (res['success'] == true) Navigator.pop(ctx, true);
            },
            child: const Text('Xác nhận tạm ứng'),
          ),
        ],
      ),
    );
    nvCtrl.dispose();
    amtCtrl.dispose();
    if (ok == true) _loadAll();
  }

  @override
  Widget build(BuildContext context) {
    return MediCoreShell(
      title: 'Bệnh viện MediCore',
      roleLabel: 'Thu ngân & Kế toán',
      accentColor: const Color(0xFF0F766E),
      onRefresh: _loadAll,
      onLogout: _logout,
      extraActions: [
        const StaffHrActionButton(),
        TextButton.icon(
          onPressed: _openAdvanceDialog,
          icon: const Icon(Icons.account_balance_wallet_rounded, size: 18),
          label: const Text('Tạm ứng nội trú'),
        ),
      ],
      navItems: const [
        MediCoreNavItem(icon: Icons.point_of_sale_rounded, label: 'Thu ngân'),
        MediCoreNavItem(icon: Icons.health_and_safety_rounded, label: 'BHYT & XML'),
      ],
      pages: [
        _buildCashierTab(),
        const BhytXmlView(),
      ],
    );
  }
}
