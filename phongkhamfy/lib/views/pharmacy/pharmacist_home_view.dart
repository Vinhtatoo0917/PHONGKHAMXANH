import 'dart:async';
import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../services/hospital_api_service.dart';
import '../../services/hospital_print_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/medicore_ui.dart';
import '../../widgets/staff_hr_sheet.dart';
import '../auth/login_view.dart';

class PharmacistHomeView extends StatefulWidget {
  const PharmacistHomeView({super.key});

  @override
  State<PharmacistHomeView> createState() => _PharmacistHomeViewState();
}

class _PharmacistHomeViewState extends State<PharmacistHomeView> {
  final _maDonCtrl = TextEditingController();
  final _orderSearchCtrl = TextEditingController();
  final _batchSearchCtrl = TextEditingController();
  bool _xacNhanThuCong = false;
  bool _loading = true;
  List<Map<String, dynamic>> _batches = [];
  List<Map<String, dynamic>> _pendingOrders = [];
  List<Map<String, dynamic>> _drugs = [];
  Map<String, dynamic> _warnings = {};
  Timer? _rtTimer;

  @override
  void initState() {
    super.initState();
    _loadAll();
    _rtTimer = Timer.periodic(const Duration(seconds: 12), (_) => _loadAll(silent: true));
  }

  @override
  void dispose() {
    _rtTimer?.cancel();
    _maDonCtrl.dispose();
    _orderSearchCtrl.dispose();
    _batchSearchCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadAll({bool silent = false}) async {
    if (!silent) setState(() => _loading = true);
    try {
      final results = await Future.wait<dynamic>([
        HospitalApiService.get('/duoc/lo-thuoc'),
        HospitalApiService.get('/duoc/canh-bao-ton-kho'),
        HospitalApiService.get('/duoc/don-thuoc-cho'),
        HospitalApiService.get('/duoc/thuoc'),
      ]);
      if (!mounted) return;
      setState(() {
        _batches = List<Map<String, dynamic>>.from(results[0]['data'] ?? []);
        _warnings = Map<String, dynamic>.from(results[1]['data'] ?? {});
        _pendingOrders = List<Map<String, dynamic>>.from(results[2]['data'] ?? []);
        _drugs = List<Map<String, dynamic>>.from(results[3]['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted && !silent) setState(() => _loading = false);
    }
  }

  Future<void> _phatThuoc() async {
    final id = int.tryParse(_maDonCtrl.text.trim());
    if (id == null) return;
    final res = await HospitalApiService.post('/duoc/don-thuoc/$id/phat-thuoc', {
      'xac_nhan_thu_cong': _xacNhanThuCong,
    });
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res['message']?.toString() ?? ''),
        backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
      ),
    );
    if (res['success'] == true) _loadAll();
  }

  Future<void> _openImportDialog() async {
    int? maThuoc = _drugs.isNotEmpty ? _drugs.first['MaThuoc'] as int? : null;
    final soLoCtrl = TextEditingController();
    final hsdCtrl = TextEditingController(text: '2027-12-31');
    final slCtrl = TextEditingController(text: '100');

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: const Text('Nhập lô thuốc mới'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<int>(
                initialValue: maThuoc,
                decoration: const InputDecoration(labelText: 'Chọn thuốc'),
                items: _drugs.map((d) => DropdownMenuItem<int>(
                  value: d['MaThuoc'],
                  child: Text('#${d['MaThuoc']} - ${d['TenThuoc'] ?? ''}'),
                )).toList(),
                onChanged: (v) => setS(() => maThuoc = v),
              ),
              const SizedBox(height: 10),
              TextField(controller: soLoCtrl, decoration: const InputDecoration(labelText: 'Số lô')),
              const SizedBox(height: 10),
              TextField(controller: hsdCtrl, decoration: const InputDecoration(labelText: 'Hạn sử dụng (YYYY-MM-DD)')),
              const SizedBox(height: 10),
              TextField(controller: slCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Số lượng nhập')),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
            ElevatedButton(
              onPressed: () async {
                final res = await HospitalApiService.post('/duoc/nhap-kho', {
                  'MaThuoc': maThuoc,
                  'so_lo': soLoCtrl.text.trim(),
                  'ngay_het_han': hsdCtrl.text.trim(),
                  'so_luong': int.tryParse(slCtrl.text.trim()),
                });
                if (res['success'] == true && ctx.mounted) Navigator.pop(ctx, true);
              },
              child: const Text('Nhập kho'),
            ),
          ],
        ),
      ),
    );
    if (ok == true) _loadAll();
  }

  Future<void> _logout() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.clear();
    if (!mounted) return;
    Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => const ManHinhDangNhap()));
  }

  @override
  Widget build(BuildContext context) {
    final sapHet = List<Map<String, dynamic>>.from(_warnings['thuoc_sap_het'] ?? []);
    final now = DateTime.now();
    final expiringBatches = _batches.where((b) {
      final ton = int.tryParse(b['so_don_vi_ton']?.toString() ?? '0') ?? 0;
      if (ton <= 0) return false;
      final exp = DateTime.tryParse(b['ngay_het_han']?.toString() ?? '');
      if (exp == null) return false;
      return exp.difference(now).inDays <= 60;
    }).toList();

    final oq = _orderSearchCtrl.text.trim().toLowerCase();
    final filteredOrders = _pendingOrders.where((o) {
      if (oq.isEmpty) return true;
      return '${o['MaDonThuoc']} ${o['TenBenhNhan'] ?? ''}'.toLowerCase().contains(oq);
    }).toList();

    final bq = _batchSearchCtrl.text.trim().toLowerCase();
    final filteredBatches = _batches.where((b) {
      if (bq.isEmpty) return true;
      return '${b['TenThuoc'] ?? ''} ${b['so_lo'] ?? ''}'.toLowerCase().contains(bq);
    }).toList();

    return MediCoreShell(
      title: 'Bệnh viện MediCore',
      roleLabel: 'Dược sĩ - Kho FEFO',
      accentColor: Colors.deepPurple,
      onRefresh: _loadAll,
      onLogout: _logout,
      extraActions: const [StaffHrActionButton()],
      navItems: const [
        MediCoreNavItem(icon: Icons.medication_rounded, label: 'Phát thuốc'),
        MediCoreNavItem(icon: Icons.inventory_2_rounded, label: 'Lô thuốc'),
        MediCoreNavItem(icon: Icons.warning_amber_rounded, label: 'Cảnh báo'),
      ],
      pages: [
        ListView(
          padding: const EdgeInsets.all(16),
          children: [
            TextField(
              controller: _orderSearchCtrl,
              onChanged: (_) => setState(() {}),
              decoration: InputDecoration(
                hintText: 'Tìm đơn thuốc theo mã đơn hoặc tên bệnh nhân...',
                prefixIcon: const Icon(Icons.search_rounded),
                isDense: true,
                filled: true,
                fillColor: Colors.white,
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
              ),
            ),
            const SizedBox(height: 12),
            const Text('Đơn thuốc chờ cấp phát (chạm để chọn)', style: AppText.headline),
            const SizedBox(height: 8),
            if (filteredOrders.isEmpty)
              const Card(child: Padding(padding: EdgeInsets.all(14), child: Text('Hiện không có đơn thuốc nào chờ phát.')))
            else
              ...filteredOrders.map((o) {
                final details = (o['chi_tiet'] as List? ?? [])
                    .whereType<Map>()
                    .map((e) => Map<String, dynamic>.from(e))
                    .toList();
                return Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: InkWell(
                    onTap: () => setState(() => _maDonCtrl.text = o['MaDonThuoc'].toString()),
                    borderRadius: BorderRadius.circular(12),
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  'Đơn #${o['MaDonThuoc']} • ${o['TenBenhNhan'] ?? ''}',
                                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                                ),
                              ),
                              MediCoreBadge(
                                text: o['TrangThaiHoaDon'] == 'paid' ? 'Đã TT' : 'Chưa TT',
                                color: o['TrangThaiHoaDon'] == 'paid' ? AppColors.success : AppColors.warning,
                              ),
                            ],
                          ),
                          const SizedBox(height: 4),
                          Row(
                            children: [
                              Expanded(child: Text('Ngày kê: ${o['NgayKe'] ?? ''}', style: AppText.caption)),
                              if (HospitalPrintService.canPrint)
                                TextButton.icon(
                                onPressed: () => HospitalPrintService.printDocument(
                                  context,
                                  title: 'Đơn Thuốc Ngoại Trú #${o['MaDonThuoc']}',
                                  fields: [
                                    ('Mã đơn thuốc', '#${o['MaDonThuoc']}'),
                                    ('Bệnh nhân', o['TenBenhNhan']?.toString() ?? ''),
                                    ('Ngày kê đơn', o['NgayKe']?.toString() ?? ''),
                                    ('Trạng thái hóa đơn', o['TrangThaiHoaDon'] == 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán'),
                                  ],
                                  listHeader: const ['Tên thuốc', 'Số lượng', 'Liều dùng'],
                                  listRows: details
                                      .map((d) => [
                                            '${d['TenThuoc'] ?? ''}${d['HamLuong'] != null ? ' (${d['HamLuong']})' : ''}',
                                            '${d['SoLuong']} ${d['DonViTinh'] ?? ''}',
                                            '${d['LieuDung'] ?? ''}',
                                          ])
                                      .toList(),
                                  footerNote: 'Uống thuốc đúng liều và đúng giờ theo hướng dẫn của bác sĩ.',
                                ),
                                icon: const Icon(Icons.print_rounded, size: 16),
                                label: const Text('In đơn'),
                              ),
                            ],
                          ),
                          if (details.isNotEmpty) ...[
                            const Divider(height: 14),
                            ...details.map((d) => Padding(
                                  padding: const EdgeInsets.only(bottom: 3),
                                  child: Text(
                                    '• ${d['TenThuoc']}${d['HamLuong'] != null ? ' (${d['HamLuong']})' : ''} — SL: ${d['SoLuong']} ${d['DonViTinh'] ?? ''} (${d['LieuDung'] ?? ''})',
                                    style: const TextStyle(fontSize: 12.5, color: AppColors.label2),
                                  ),
                                )),
                          ],
                        ],
                      ),
                    ),
                  ),
                );
              }),
            const SizedBox(height: 10),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text('Cấp phát đơn thuốc FEFO', style: AppText.headline),
                    const SizedBox(height: 12),
                    TextField(
                      controller: _maDonCtrl,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(labelText: 'Mã đơn thuốc (MaDonThuoc)'),
                    ),
                    const SizedBox(height: 8),
                    CheckboxListTile(
                      value: _xacNhanThuCong,
                      onChanged: (v) => setState(() => _xacNhanThuCong = v ?? false),
                      title: const Text('Xác nhận phát thủ công (bỏ qua kiểm tra hóa đơn)'),
                      controlAffinity: ListTileControlAffinity.leading,
                      contentPadding: EdgeInsets.zero,
                    ),
                    const SizedBox(height: 12),
                    ElevatedButton.icon(
                      onPressed: _phatThuoc,
                      icon: const Icon(Icons.check_circle_rounded),
                      label: const Text('Xuất kho & Phát thuốc (FEFO)'),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
        Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
              child: Row(
                children: [
                  Expanded(child: MediCoreStatCard(label: 'Tổng số lô thuốc', value: '${_batches.length}', icon: Icons.inventory_2_rounded, color: Colors.deepPurple)),
                  const SizedBox(width: 12),
                  ElevatedButton.icon(onPressed: _openImportDialog, icon: const Icon(Icons.add), label: const Text('Nhập lô mới')),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              child: TextField(
                controller: _batchSearchCtrl,
                onChanged: (_) => setState(() {}),
                decoration: InputDecoration(
                  hintText: 'Tìm lô thuốc theo tên thuốc hoặc số lô...',
                  prefixIcon: const Icon(Icons.search_rounded),
                  isDense: true,
                  filled: true,
                  fillColor: Colors.white,
                  border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                ),
              ),
            ),
            const SizedBox(height: 8),
            Expanded(
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : filteredBatches.isEmpty
                      ? const MediCoreEmptyState(icon: Icons.inventory_2_outlined, message: 'Không tìm thấy lô thuốc nào.')
                      : ListView.builder(
                          padding: const EdgeInsets.symmetric(horizontal: 16),
                          itemCount: filteredBatches.length,
                          itemBuilder: (_, i) {
                            final b = filteredBatches[i];
                            return Card(
                              margin: const EdgeInsets.only(bottom: 10),
                              child: ListTile(
                                title: Text('${b['TenThuoc']} • Lô: ${b['so_lo']}', style: AppText.headline.copyWith(fontSize: 15)),
                                subtitle: Text('HSD: ${b['ngay_het_han']} | Tồn lô: ${b['so_don_vi_ton']}/${b['so_don_vi_nhap']}'),
                                trailing: MediCoreBadge(text: 'Còn ${b['so_don_vi_ton']}', color: AppColors.primary),
                              ),
                            );
                          },
                        ),
            ),
          ],
        ),
        _loading
            ? const Center(child: CircularProgressIndicator())
            : (sapHet.isEmpty && expiringBatches.isEmpty)
                ? const MediCoreEmptyState(icon: Icons.check_circle_outline, message: 'Không có thuốc nào dưới ngưỡng hoặc sắp hết hạn.')
                : ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      if (expiringBatches.isNotEmpty) ...[
                        const Text('Lô thuốc hết hạn / sắp hết hạn (≤ 60 ngày)', style: AppText.headline),
                        const SizedBox(height: 8),
                        ...expiringBatches.map((b) {
                          final exp = DateTime.tryParse(b['ngay_het_han']?.toString() ?? '');
                          final expired = exp != null && exp.isBefore(now);
                          return Card(
                            margin: const EdgeInsets.only(bottom: 10),
                            color: expired ? Colors.red.shade50 : null,
                            child: ListTile(
                              leading: Icon(Icons.event_busy_rounded, color: expired ? Colors.red : AppColors.warning),
                              title: Text('${b['TenThuoc']} • Lô ${b['so_lo']}', style: AppText.headline.copyWith(fontSize: 15)),
                              subtitle: Text('HSD: ${b['ngay_het_han']} • Tồn: ${b['so_don_vi_ton']}'),
                              trailing: MediCoreBadge(
                                text: expired ? 'Đã hết hạn' : 'Sắp hết hạn',
                                color: expired ? Colors.red : AppColors.warning,
                              ),
                            ),
                          );
                        }),
                        const SizedBox(height: 12),
                      ],
                      if (sapHet.isNotEmpty) ...[
                        const Text('Thuốc dưới ngưỡng tồn kho', style: AppText.headline),
                        const SizedBox(height: 8),
                        ...sapHet.map((t) => Card(
                              margin: const EdgeInsets.only(bottom: 10),
                              child: ListTile(
                                leading: const Icon(Icons.warning_rounded, color: AppColors.warning),
                                title: Text(t['TenThuoc']?.toString() ?? '', style: AppText.headline.copyWith(fontSize: 15)),
                                subtitle: Text('Tồn hiện tại: ${t['SoLuongTon']} (Ngưỡng cảnh báo: ${t['muc_canh_bao']})'),
                                trailing: const MediCoreBadge(text: 'Sắp hết', color: AppColors.warning),
                              ),
                            )),
                      ],
                    ],
                  ),
      ],
    );
  }
}
