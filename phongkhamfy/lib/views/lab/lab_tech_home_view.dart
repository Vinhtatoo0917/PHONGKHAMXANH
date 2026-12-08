import 'dart:async';
import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../services/hospital_api_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/medicore_ui.dart';
import '../../widgets/staff_hr_sheet.dart';
import '../auth/login_view.dart';

class LabTechHomeView extends StatefulWidget {
  final String roleLabel;
  final String role;
  const LabTechHomeView({
    super.key,
    this.roleLabel = 'Kỹ thuật viên Cận lâm sàng',
    this.role = 'all',
  });

  @override
  State<LabTechHomeView> createState() => _LabTechHomeViewState();
}

class _LabTechHomeViewState extends State<LabTechHomeView> {
  final _xnIdCtrl = TextEditingController();
  final _xnValCtrl = TextEditingController();
  final _xnNoteCtrl = TextEditingController();
  bool _isCritical = false;

  final _cdhaIdCtrl = TextEditingController();
  final _cdhaFileCtrl = TextEditingController();
  final _cdhaDescCtrl = TextEditingController();
  final _searchCtrl = TextEditingController();

  Map<String, dynamic>? _selectedXn;
  List<Map<String, dynamic>> _pendingXn = [];
  List<Map<String, dynamic>> _pendingCdha = [];
  Timer? _rtTimer;

  @override
  void initState() {
    super.initState();
    _loadPending();
    _rtTimer = Timer.periodic(const Duration(seconds: 5), (_) => _loadPending());
  }

  @override
  void dispose() {
    _rtTimer?.cancel();
    _xnIdCtrl.dispose();
    _xnValCtrl.dispose();
    _xnNoteCtrl.dispose();
    _cdhaIdCtrl.dispose();
    _cdhaFileCtrl.dispose();
    _cdhaDescCtrl.dispose();
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadPending() async {
    try {
      final futures = <Future<dynamic>>[];
      if (widget.role != 'ktv_cdha') {
        futures.add(HospitalApiService.get('/can-lam-sang/danh-sach?loai=xn'));
      }
      if (widget.role != 'ktv_xn') {
        futures.add(HospitalApiService.get('/can-lam-sang/danh-sach?loai=cdha'));
      }
      final results = await Future.wait(futures);
      if (!mounted) return;
      setState(() {
        if (widget.role == 'ktv_xn') {
          _pendingXn = List<Map<String, dynamic>>.from(results[0]['data'] ?? []);
        } else if (widget.role == 'ktv_cdha') {
          _pendingCdha = List<Map<String, dynamic>>.from(results[0]['data'] ?? []);
        } else {
          _pendingXn = List<Map<String, dynamic>>.from(results[0]['data'] ?? []);
          _pendingCdha = List<Map<String, dynamic>>.from(results[1]['data'] ?? []);
        }
      });
    } catch (_) {}
  }

  Future<void> _submitXn() async {
    final id = int.tryParse(_xnIdCtrl.text.trim());
    final val = double.tryParse(_xnValCtrl.text.trim());
    if (id == null || val == null) return;
    final res = await HospitalApiService.post('/can-lam-sang/xn/$id/nhap-ket-qua', {
      'gia_tri_so': val,
      'ket_qua_text': _xnNoteCtrl.text.trim(),
      'la_gia_tri_nguy_hiem': _isCritical,
    });
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res['message']?.toString() ?? ''),
        backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
      ),
    );
    if (res['success'] == true) {
      _xnIdCtrl.clear();
      _xnValCtrl.clear();
      _loadPending();
    }
  }

  Future<void> _submitCdha() async {
    final id = int.tryParse(_cdhaIdCtrl.text.trim());
    if (id == null) return;
    final res = await HospitalApiService.post('/can-lam-sang/cdha/$id/upload-ket-qua', {
      'file_ket_qua': _cdhaFileCtrl.text.trim(),
      'mo_ta_cdha': _cdhaDescCtrl.text.trim(),
    });
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res['message']?.toString() ?? ''),
        backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
      ),
    );
    if (res['success'] == true) {
      _cdhaIdCtrl.clear();
      _loadPending();
    }
  }

  Future<void> _receiveSample(Map<String, dynamic> row) async {
    final maPhieu = row['MaPhieu'];
    if (maPhieu == null) return;
    final res = await HospitalApiService.patch('/phieu-chi-dinh/$maPhieu/tiep-nhan', {});
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(res['message']?.toString() ?? 'Đã tiếp nhận mẫu'),
        backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
      ),
    );
    _loadPending();
  }

  Future<void> _logout() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.clear();
    if (!mounted) return;
    Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => const ManHinhDangNhap()));
  }

  @override
  Widget build(BuildContext context) {
    final isXnOnly = widget.role == 'ktv_xn';
    final isCdhaOnly = widget.role == 'ktv_cdha';
    final q = _searchCtrl.text.trim().toLowerCase();
    final filteredXn = _pendingXn.where((r) {
      if (q.isEmpty) return true;
      return '${r['MaChiTietPhieu']} ${r['TenBenhNhan'] ?? ''} ${r['TenDichVu'] ?? ''}'
          .toLowerCase()
          .contains(q);
    }).toList();
    final filteredCdha = _pendingCdha.where((r) {
      if (q.isEmpty) return true;
      return '${r['MaChiTietPhieu']} ${r['TenBenhNhan'] ?? ''} ${r['TenDichVu'] ?? ''}'
          .toLowerCase()
          .contains(q);
    }).toList();

    final xnPage = ListView(
      padding: const EdgeInsets.all(16),
      children: [
        TextField(
          controller: _searchCtrl,
          onChanged: (_) => setState(() {}),
          decoration: InputDecoration(
            hintText: 'Tìm phiếu XN theo tên BN, dịch vụ hoặc mã...',
            prefixIcon: const Icon(Icons.search_rounded),
            isDense: true,
            filled: true,
            fillColor: Colors.white,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
        const SizedBox(height: 12),
        const Text('Phiếu XN chờ thực hiện (chạm để chọn)', style: AppText.headline),
        const SizedBox(height: 8),
        if (filteredXn.isEmpty)
          const Card(child: Padding(padding: EdgeInsets.all(16), child: Text('Hiện không có phiếu XN nào đang chờ.')))
        else
          ...filteredXn.map((r) => Card(
                margin: const EdgeInsets.only(bottom: 8),
                color: r['muc_uu_tien'] == 'stat' ? Colors.red.shade50 : null,
                child: ListTile(
                  title: Text('#${r['MaChiTietPhieu']} • ${r['TenBenhNhan'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text('${r['TenDichVu'] ?? ''} (${r['don_vi_ket_qua'] ?? ''}) • ${r['TrangThai'] ?? ''}'),
                  trailing: Wrap(
                    spacing: 6,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [
                      if (r['TrangThai'] == 'pending')
                        TextButton(
                          onPressed: () => _receiveSample(r),
                          child: const Text('Tiếp nhận'),
                        ),
                      MediCoreBadge(
                        text: (r['muc_uu_tien'] ?? 'thuong').toString().toUpperCase(),
                        color: r['muc_uu_tien'] == 'stat' ? Colors.red : AppColors.primary,
                      ),
                    ],
                  ),
                  onTap: () => setState(() {
                    _selectedXn = r;
                    _xnIdCtrl.text = r['MaChiTietPhieu'].toString();
                  }),
                ),
              )),
        const SizedBox(height: 12),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text('Nhập kết quả Xét nghiệm số', style: AppText.headline),
                if (_selectedXn != null) ...[
                  const SizedBox(height: 6),
                  Text(
                    'Đang chọn: ${_selectedXn!['TenDichVu'] ?? ''} • Tham chiếu: ${_selectedXn!['gia_tri_tham_chieu_min'] ?? '-'} – ${_selectedXn!['gia_tri_tham_chieu_max'] ?? '-'} ${_selectedXn!['don_vi_ket_qua'] ?? ''}',
                    style: const TextStyle(color: AppColors.primary, fontWeight: FontWeight.w600, fontSize: 13),
                  ),
                ],
                const SizedBox(height: 12),
                TextField(controller: _xnIdCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Mã chi tiết phiếu (MaChiTietPhieu)')),
                const SizedBox(height: 10),
                TextField(controller: _xnValCtrl, keyboardType: const TextInputType.numberWithOptions(decimal: true), decoration: const InputDecoration(labelText: 'Giá trị số')),
                const SizedBox(height: 10),
                TextField(controller: _xnNoteCtrl, decoration: const InputDecoration(labelText: 'Ghi chú')),
                CheckboxListTile(
                  value: _isCritical,
                  onChanged: (v) => setState(() => _isCritical = v ?? false),
                  title: const Text('Đánh dấu Giá trị nguy hiểm (Critical Value)'),
                  controlAffinity: ListTileControlAffinity.leading,
                  contentPadding: EdgeInsets.zero,
                ),
                const SizedBox(height: 8),
                ElevatedButton.icon(onPressed: _submitXn, icon: const Icon(Icons.verified_rounded), label: const Text('Lưu & Ký kết quả XN')),
              ],
            ),
          ),
        ),
      ],
    );

    final cdhaPage = ListView(
      padding: const EdgeInsets.all(16),
      children: [
        TextField(
          controller: _searchCtrl,
          onChanged: (_) => setState(() {}),
          decoration: InputDecoration(
            hintText: 'Tìm phiếu CĐHA theo tên BN, dịch vụ hoặc mã...',
            prefixIcon: const Icon(Icons.search_rounded),
            isDense: true,
            filled: true,
            fillColor: Colors.white,
            border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
        const SizedBox(height: 12),
        const Text('Phiếu CĐHA chờ chụp (chạm để chọn)', style: AppText.headline),
        const SizedBox(height: 8),
        if (filteredCdha.isEmpty)
          const Card(child: Padding(padding: EdgeInsets.all(16), child: Text('Hiện không có phiếu CĐHA nào đang chờ.')))
        else
          ...filteredCdha.map((r) => Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  title: Text('#${r['MaChiTietPhieu']} • ${r['TenBenhNhan'] ?? ''}', style: const TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text('${r['TenDichVu'] ?? ''} • ${r['TrangThai'] ?? ''}'),
                  trailing: Wrap(
                    spacing: 6,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [
                      if (r['TrangThai'] == 'pending')
                        TextButton(
                          onPressed: () => _receiveSample(r),
                          child: const Text('Tiếp nhận'),
                        ),
                      MediCoreBadge(text: (r['muc_uu_tien'] ?? 'thuong').toString().toUpperCase(), color: Colors.teal),
                    ],
                  ),
                  onTap: () => _cdhaIdCtrl.text = r['MaChiTietPhieu'].toString(),
                ),
              )),
        const SizedBox(height: 12),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text('Upload kết quả CĐHA (Chờ BS đọc phim)', style: AppText.headline),
                const SizedBox(height: 12),
                TextField(controller: _cdhaIdCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Mã chi tiết phiếu (MaChiTietPhieu)')),
                const SizedBox(height: 10),
                TextField(controller: _cdhaFileCtrl, decoration: const InputDecoration(labelText: 'URL / Đường dẫn ảnh DICOM hoặc JPEG')),
                const SizedBox(height: 10),
                TextField(controller: _cdhaDescCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Mô tả sơ bộ của KTV')),
                const SizedBox(height: 12),
                ElevatedButton.icon(onPressed: _submitCdha, icon: const Icon(Icons.cloud_upload_rounded), label: const Text('Upload kết quả CĐHA')),
              ],
            ),
          ),
        ),
      ],
    );

    final navItems = <MediCoreNavItem>[
      if (!isCdhaOnly) const MediCoreNavItem(icon: Icons.science_rounded, label: 'KTV Xét nghiệm'),
      if (!isXnOnly) const MediCoreNavItem(icon: Icons.image_search_rounded, label: 'KTV CĐHA'),
    ];
    final pages = <Widget>[
      if (!isCdhaOnly) xnPage,
      if (!isXnOnly) cdhaPage,
    ];

    return MediCoreShell(
      title: 'Bệnh viện MediCore',
      roleLabel: isXnOnly ? 'KTV Xét nghiệm' : (isCdhaOnly ? 'KTV CĐHA' : widget.roleLabel),
      accentColor: Colors.blueGrey.shade800,
      onRefresh: _loadPending,
      onLogout: _logout,
      extraActions: const [StaffHrActionButton()],
      navItems: navItems,
      pages: pages,
    );
  }
}
