// ignore_for_file: deprecated_member_use

import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import '../../config/api_config.dart';
import '../../services/hospital_api_service.dart';
import '../../services/session_manager.dart';
import '../../utils/loading_utils.dart';
import '../../widgets/loading_view.dart';
import '../../widgets/medicore_ui.dart';
import '../../theme/app_theme.dart';
import 'quan_ly_bac_si_view.dart';

// ════════════════════════════════════════════════════════════════
// MAIN VIEW
// ════════════════════════════════════════════════════════════════
class QuanLyNhanVienView extends StatefulWidget {
  const QuanLyNhanVienView({super.key});

  @override
  State<QuanLyNhanVienView> createState() => _QuanLyNhanVienViewState();
}

class _QuanLyNhanVienViewState extends State<QuanLyNhanVienView>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 5, vsync: this);
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: AppBar(
        backgroundColor: AppColors.surface,
        elevation: 0,
        surfaceTintColor: Colors.transparent,
        leading: IconButton(
          icon: Icon(Icons.arrow_back_ios_rounded, color: AppColors.primary),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text('Dashboard Quản Lý Nhân Viên', style: AppText.title3),
        bottom: TabBar(
          controller: _tabController,
          isScrollable: true,
          labelColor: AppColors.primary,
          unselectedLabelColor: AppColors.subLabel,
          indicatorColor: AppColors.primary,
          indicatorSize: TabBarIndicatorSize.tab,
          tabs: const [
            Tab(icon: Icon(Icons.dashboard_rounded, size: 18), text: 'Tổng quan'),
            Tab(icon: Icon(Icons.payments_rounded, size: 18), text: 'Chấm công & Lương'),
            Tab(icon: Icon(Icons.medical_services_rounded, size: 18), text: 'Bác sĩ'),
            Tab(icon: Icon(Icons.point_of_sale_rounded, size: 18), text: 'Thu ngân'),
            Tab(icon: Icon(Icons.groups_rounded, size: 18), text: 'Nhân sự khác'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: [
          _StaffDashboardTab(onJumpToTab: (idx) => _tabController.animateTo(idx)),
          const _ChamCongLuongTab(),
          QuanLyBacSiView(isInTab: true),
          const _ThuNganTab(),
          const _NhanSuKhacTab(),
        ],
      ),
    );
  }
}

// ════════════════════════════════════════════════════════════════
// SHARED HELPERS FOR STAFF MANAGEMENT
// ════════════════════════════════════════════════════════════════
const Map<String, String> _allStaffRoleLabels = {
  'bacsi': 'Bác sĩ',
  'yta': 'Y tá / Điều dưỡng',
  'checkin': 'Lễ tân (Check-in)',
  'thungan': 'Thu ngân',
  'duocsi': 'Dược sĩ',
  'ktv_xn': 'KTV Xét nghiệm',
  'ktv_cdha': 'KTV CĐHA',
  'admin': 'Quản trị viên',
};

Color _roleColor(String? role) {
  switch (role) {
    case 'bacsi':
      return AppColors.primary;
    case 'yta':
      return Colors.teal;
    case 'checkin':
      return Colors.indigo;
    case 'thungan':
      return Colors.green.shade700;
    case 'duocsi':
      return Colors.deepPurple;
    case 'ktv_xn':
      return Colors.orange.shade700;
    case 'ktv_cdha':
      return Colors.cyan.shade700;
    case 'admin':
      return Colors.redAccent;
    default:
      return AppColors.subLabel;
  }
}

IconData _roleIcon(String? role) {
  switch (role) {
    case 'bacsi':
      return Icons.medical_services_rounded;
    case 'yta':
      return Icons.health_and_safety_rounded;
    case 'checkin':
      return Icons.support_agent_rounded;
    case 'thungan':
      return Icons.point_of_sale_rounded;
    case 'duocsi':
      return Icons.medication_rounded;
    case 'ktv_xn':
      return Icons.biotech_rounded;
    case 'ktv_cdha':
      return Icons.monitor_heart_rounded;
    case 'admin':
      return Icons.admin_panel_settings_rounded;
    default:
      return Icons.person_rounded;
  }
}

// ════════════════════════════════════════════════════════════════
// TAB 1: DASHBOARD TỔNG QUAN NHÂN VIÊN TOÀN VIỆN
// ════════════════════════════════════════════════════════════════
class _StaffDashboardTab extends StatefulWidget {
  final ValueChanged<int> onJumpToTab;
  const _StaffDashboardTab({required this.onJumpToTab});

  @override
  State<_StaffDashboardTab> createState() => _StaffDashboardTabState();
}

class _StaffDashboardTabState extends State<_StaffDashboardTab>
    with AutomaticKeepAliveClientMixin {
  @override
  bool get wantKeepAlive => true;
  bool _loading = true;
  Map<String, dynamic> _summary = {};
  List<Map<String, dynamic>> _byRole = [];
  List<Map<String, dynamic>> _recentLogins = [];
  List<Map<String, dynamic>> _staffList = [];

  String? _filterRole;
  String? _filterStatus;
  final _searchCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    _loadAll();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadAll() async {
    setState(() => _loading = true);
    try {
      final params = <String>['include_doctors=1'];
      if (_filterRole != null) params.add('role=$_filterRole');
      if (_filterStatus != null) params.add('status=$_filterStatus');
      final q = _searchCtrl.text.trim();
      if (q.isNotEmpty) params.add('search=${Uri.encodeQueryComponent(q)}');

      final results = await Future.wait([
        HospitalApiService.get('/admin/nhan-vien/dashboard'),
        HospitalApiService.get('/admin/nhan-vien?${params.join('&')}'),
      ]);

      if (!mounted) return;
      final dashData = results[0]['data'] ?? {};
      setState(() {
        _summary = Map<String, dynamic>.from(dashData['summary'] ?? {});
        _byRole = List<Map<String, dynamic>>.from(dashData['by_role'] ?? []);
        _recentLogins = List<Map<String, dynamic>>.from(dashData['recent_logins'] ?? []);
        _staffList = List<Map<String, dynamic>>.from(results[1]['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loadStaffOnly() async {
    try {
      final params = <String>['include_doctors=1'];
      if (_filterRole != null) params.add('role=$_filterRole');
      if (_filterStatus != null) params.add('status=$_filterStatus');
      final q = _searchCtrl.text.trim();
      if (q.isNotEmpty) params.add('search=${Uri.encodeQueryComponent(q)}');

      final res = await HospitalApiService.get('/admin/nhan-vien?${params.join('&')}');
      if (!mounted) return;
      setState(() {
        _staffList = List<Map<String, dynamic>>.from(res['data'] ?? []);
      });
    } catch (_) {}
  }

  Future<void> _openCreateDialog() async {
    const createRoles = {
      'yta': 'Y tá / Điều dưỡng',
      'checkin': 'Lễ tân (Check-in)',
      'thungan': 'Thu ngân',
      'duocsi': 'Dược sĩ',
      'ktv_xn': 'KTV Xét nghiệm',
      'ktv_cdha': 'KTV CĐHA',
      'admin': 'Quản trị viên',
    };
    String role = 'yta';
    final hoCtrl = TextEditingController();
    final tenCtrl = TextEditingController();
    final sdtCtrl = TextEditingController();
    final emailCtrl = TextEditingController();
    final passCtrl = TextEditingController(text: '123456');

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: const Text('Thêm nhân viên mới'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: role,
                  decoration: const InputDecoration(labelText: 'Vai trò'),
                  items: createRoles.entries
                      .map((e) => DropdownMenuItem(value: e.key, child: Text(e.value)))
                      .toList(),
                  onChanged: (v) => setS(() => role = v ?? 'yta'),
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(child: TextField(controller: hoCtrl, decoration: const InputDecoration(labelText: 'Họ'))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: tenCtrl, decoration: const InputDecoration(labelText: 'Tên'))),
                  ],
                ),
                TextField(controller: sdtCtrl, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Số điện thoại *')),
                TextField(controller: emailCtrl, keyboardType: TextInputType.emailAddress, decoration: const InputDecoration(labelText: 'Email *')),
                TextField(controller: passCtrl, obscureText: true, decoration: const InputDecoration(labelText: 'Mật khẩu (>=6 ký tự) *')),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
            ElevatedButton(
              onPressed: () async {
                final res = await HospitalApiService.post('/admin/nhan-vien', {
                  'vai_tro': role,
                  'ho': hoCtrl.text.trim(),
                  'ten': tenCtrl.text.trim(),
                  'sdt': sdtCtrl.text.trim(),
                  'email': emailCtrl.text.trim(),
                  'mat_khau': passCtrl.text.trim(),
                });
                if (!ctx.mounted) return;
                if (res['success'] == true) {
                  Navigator.pop(ctx, true);
                } else {
                  ScaffoldMessenger.of(ctx).showSnackBar(
                    SnackBar(content: Text(res['message']?.toString() ?? 'Tạo tài khoản thất bại')),
                  );
                }
              },
              child: const Text('Tạo tài khoản'),
            ),
          ],
        ),
      ),
    );
    if (ok == true) _loadAll();
  }

  Future<void> _openEditDialog(Map<String, dynamic> s) async {
    final fullName = (s['HoTen'] ?? '').toString().trim();
    final parts = fullName.isEmpty ? <String>[] : fullName.split(RegExp(r'\s+'));
    final initHo = parts.length > 1 ? parts.sublist(0, parts.length - 1).join(' ') : '';
    final initTen = parts.isNotEmpty ? parts.last : '';

    final hoCtrl = TextEditingController(text: initHo);
    final tenCtrl = TextEditingController(text: initTen);
    final sdtCtrl = TextEditingController(text: (s['sdt'] ?? '').toString());
    final emailCtrl = TextEditingController(text: (s['email'] ?? '').toString());

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Cập nhật: ${_allStaffRoleLabels[s['VaiTro']] ?? s['VaiTro']}'),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Row(
                children: [
                  Expanded(child: TextField(controller: hoCtrl, decoration: const InputDecoration(labelText: 'Họ'))),
                  const SizedBox(width: 8),
                  Expanded(child: TextField(controller: tenCtrl, decoration: const InputDecoration(labelText: 'Tên'))),
                ],
              ),
              TextField(controller: sdtCtrl, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Số điện thoại')),
              TextField(controller: emailCtrl, keyboardType: TextInputType.emailAddress, decoration: const InputDecoration(labelText: 'Email')),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
          ElevatedButton(
            onPressed: () async {
              final res = await HospitalApiService.put('/admin/nhan-vien/${s['MaTaiKhoan']}', {
                'ho': hoCtrl.text.trim(),
                'ten': tenCtrl.text.trim(),
                'sdt': sdtCtrl.text.trim(),
                'email': emailCtrl.text.trim(),
              });
              if (!ctx.mounted) return;
              if (res['success'] == true) {
                Navigator.pop(ctx, true);
              } else {
                ScaffoldMessenger.of(ctx).showSnackBar(
                  SnackBar(content: Text(res['message']?.toString() ?? 'Cập nhật thất bại')),
                );
              }
            },
            child: const Text('Lưu'),
          ),
        ],
      ),
    );
    if (ok == true) _loadAll();
  }

  Future<void> _openResetPassDialog(Map<String, dynamic> s) async {
    final passCtrl = TextEditingController(text: '123456');
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Đặt lại mật khẩu'),
        content: TextField(
          controller: passCtrl,
          obscureText: true,
          decoration: const InputDecoration(labelText: 'Mật khẩu mới (>= 6 ký tự)'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
          ElevatedButton(
            onPressed: () async {
              final res = await HospitalApiService.patch(
                '/admin/nhan-vien/${s['MaTaiKhoan']}/reset-mat-khau',
                {'mat_khau': passCtrl.text.trim()},
              );
              if (!ctx.mounted) return;
              ScaffoldMessenger.of(ctx).showSnackBar(
                SnackBar(content: Text(res['message']?.toString() ?? 'Đã đặt lại mật khẩu')),
              );
              if (res['success'] == true) Navigator.pop(ctx, true);
            },
            child: const Text('Xác nhận'),
          ),
        ],
      ),
    );
    if (ok == true) _loadStaffOnly();
  }

  Future<void> _toggleStatus(Map<String, dynamic> s) async {
    final isActive = (s['trangthaihoatdong'] ?? 'active') == 'active';
    LoadingUtils.showLoading(message: 'Đang cập nhật...');
    try {
      final res = await HospitalApiService.patch('/admin/nhan-vien/${s['MaTaiKhoan']}/trang-thai', {
        'trangthaihoatdong': isActive ? 'inactive' : 'active',
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(res['message']?.toString() ?? 'Đã cập nhật trạng thái')),
        );
      }
      _loadAll();
    } finally {
      LoadingUtils.hideLoading();
    }
  }

  Future<void> _toggleEditPerm(Map<String, dynamic> s) async {
    final canEdit = s['cho_phep_chinh_sua'] == 1 || s['cho_phep_chinh_sua'] == true;
    LoadingUtils.showLoading(message: 'Đang cập nhật...');
    try {
      final res = await HospitalApiService.patch('/admin/tai-khoan/${s['MaTaiKhoan']}/quyen-chinh-sua', {
        'cho_phep_chinh_sua': !canEdit,
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(res['message']?.toString() ?? 'Đã cập nhật quyền sửa TT')),
        );
      }
      _loadAll();
    } finally {
      LoadingUtils.hideLoading();
    }
  }

  Future<void> _bulkEditPerm(bool allow) async {
    LoadingUtils.showLoading(message: 'Đang cập nhật hàng loạt...');
    try {
      final res = await HospitalApiService.post('/admin/tai-khoan/quyen-chinh-sua-hang-loat', {
        'cho_phep_chinh_sua': allow,
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(res['message']?.toString() ?? 'Đã cập nhật')),
        );
      }
      _loadAll();
    } finally {
      LoadingUtils.hideLoading();
    }
  }

  @override
  Widget build(BuildContext context) {
    super.build(context);
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }

    final total = _summary['total_staff'] ?? 0;
    final active = _summary['active_staff'] ?? 0;
    final inactive = _summary['inactive_staff'] ?? 0;
    final activeToday = _summary['active_today'] ?? 0;
    final editable = _summary['editable_staff'] ?? 0;

    return RefreshIndicator(
      onRefresh: _loadAll,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // ── 1. KPI SUMMARY CARDS ───────────────────────────────────
            MediCoreResponsiveStats(
              children: [
                MediCoreStatCard(label: 'Tổng nhân viên', value: '$total', icon: Icons.groups_rounded, color: AppColors.primary),
                MediCoreStatCard(label: 'Đang hoạt động', value: '$active', icon: Icons.verified_user_rounded, color: Colors.green.shade700),
                MediCoreStatCard(label: 'Đã khóa', value: '$inactive', icon: Icons.lock_person_rounded, color: Colors.redAccent),
                MediCoreStatCard(label: 'Đăng nhập hôm nay', value: '$activeToday', icon: Icons.login_rounded, color: Colors.indigo),
                MediCoreStatCard(label: 'Được phép sửa TT', value: '$editable', icon: Icons.edit_note_rounded, color: Colors.amber.shade800),
              ],
            ),
            const SizedBox(height: 20),

            // ── 2. PHÂN BỔ THEO VAI TRÒ ────────────────────────────────
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text('PHÂN BỔ NHÂN SỰ THEO VAI TRÒ', style: AppText.caption.copyWith(fontWeight: FontWeight.w700)),
                if (_filterRole != null)
                  TextButton.icon(
                    onPressed: () {
                      setState(() => _filterRole = null);
                      _loadStaffOnly();
                    },
                    icon: const Icon(Icons.clear_rounded, size: 16),
                    label: const Text('Bỏ lọc vai trò'),
                  ),
              ],
            ),
            const SizedBox(height: 8),
            LayoutBuilder(
              builder: (ctx, c) {
                final w = c.maxWidth;
                final cols = w < 520 ? 2 : (w < 920 ? 4 : 4);
                return GridView.builder(
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  gridDelegate: SliverGridDelegateWithFixedCrossAxisCount(
                    crossAxisCount: cols,
                    crossAxisSpacing: 10,
                    mainAxisSpacing: 10,
                    childAspectRatio: w < 520 ? 1.55 : 2.1,
                  ),
                  itemCount: _byRole.length,
                  itemBuilder: (_, i) {
                    final r = _byRole[i];
                    final roleKey = r['role']?.toString() ?? '';
                    final roleTotal = (r['total'] ?? 0) as int;
                    final roleActive = (r['active'] ?? 0) as int;
                    final ratio = roleTotal > 0 ? roleActive / roleTotal : 0.0;
                    final color = _roleColor(roleKey);
                    final selected = _filterRole == roleKey;

                    return InkWell(
                      onTap: () {
                        setState(() => _filterRole = selected ? null : roleKey);
                        _loadStaffOnly();
                      },
                      borderRadius: BorderRadius.circular(14),
                      child: Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: selected ? color.withValues(alpha: 0.08) : AppColors.surface,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: selected ? color : AppColors.separator,
                            width: selected ? 1.5 : 1,
                          ),
                        ),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Row(
                              children: [
                                Icon(_roleIcon(roleKey), size: 18, color: color),
                                const SizedBox(width: 6),
                                Expanded(
                                  child: Text(
                                    r['label']?.toString() ?? roleKey,
                                    style: AppText.subhead.copyWith(fontWeight: FontWeight.w700, fontSize: 13),
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                              ],
                            ),
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                  children: [
                                    Text('$roleActive/$roleTotal hoạt động', style: AppText.caption.copyWith(fontSize: 11)),
                                    Text('$roleTotal', style: TextStyle(fontWeight: FontWeight.w800, color: color, fontSize: 14)),
                                  ],
                                ),
                                const SizedBox(height: 4),
                                ClipRRect(
                                  borderRadius: BorderRadius.circular(4),
                                  child: LinearProgressIndicator(
                                    value: ratio,
                                    minHeight: 5,
                                    backgroundColor: color.withValues(alpha: 0.14),
                                    valueColor: AlwaysStoppedAnimation<Color>(color),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                );
              },
            ),
            const SizedBox(height: 20),

            // ── 3. HOẠT ĐỘNG ĐĂNG NHẬP GẦN ĐÂY ─────────────────────────
            if (_recentLogins.isNotEmpty) ...[
              Text('ĐĂNG NHẬP GẦN ĐÂY', style: AppText.caption.copyWith(fontWeight: FontWeight.w700)),
              const SizedBox(height: 8),
              SizedBox(
                height: 84,
                child: ListView.separated(
                  scrollDirection: Axis.horizontal,
                  itemCount: _recentLogins.length,
                  separatorBuilder: (_, _) => const SizedBox(width: 10),
                  itemBuilder: (_, i) {
                    final u = _recentLogins[i];
                    final role = u['VaiTro']?.toString();
                    final color = _roleColor(role);
                    final name = (u['HoTen'] ?? '').toString().trim();
                    return Container(
                      width: 230,
                      padding: const EdgeInsets.all(10),
                      decoration: AppDecor.card,
                      child: Row(
                        children: [
                          CircleAvatar(
                            radius: 18,
                            backgroundColor: color.withValues(alpha: 0.14),
                            child: Icon(_roleIcon(role), color: color, size: 18),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text(
                                  name.isNotEmpty ? name : (u['email'] ?? ''),
                                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                                Text(
                                  _allStaffRoleLabels[role] ?? (role ?? ''),
                                  style: TextStyle(fontSize: 11, color: color, fontWeight: FontWeight.w600),
                                ),
                                Text(
                                  u['dangnhaplancuoi']?.toString() ?? '',
                                  style: AppText.caption.copyWith(fontSize: 10),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    );
                  },
                ),
              ),
              const SizedBox(height: 20),
            ],

            // ── 4. DANH SÁCH TOÀN BỘ NHÂN VIÊN & THAO TÁC ─────────────
            Wrap(
              spacing: 8,
              runSpacing: 8,
              crossAxisAlignment: WrapCrossAlignment.center,
              alignment: WrapAlignment.spaceBetween,
              children: [
                Text('TOÀN BỘ NHÂN VIÊN (${_staffList.length})', style: AppText.caption.copyWith(fontWeight: FontWeight.w700)),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    OutlinedButton.icon(
                      onPressed: () => _bulkEditPerm(true),
                      icon: const Icon(Icons.lock_open_rounded, size: 16),
                      label: const Text('Mở sửa TT tất cả'),
                    ),
                    OutlinedButton.icon(
                      onPressed: () => _bulkEditPerm(false),
                      icon: const Icon(Icons.lock_outline_rounded, size: 16),
                      label: const Text('Khóa sửa TT tất cả'),
                    ),
                    ElevatedButton.icon(
                      onPressed: _openCreateDialog,
                      icon: const Icon(Icons.person_add_rounded, size: 16),
                      label: const Text('Thêm nhân viên'),
                    ),
                  ],
                ),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  flex: 2,
                  child: TextField(
                    controller: _searchCtrl,
                    onChanged: (_) => _loadStaffOnly(),
                    decoration: InputDecoration(
                      hintText: 'Tìm tên, SĐT, email, chuyên khoa...',
                      prefixIcon: const Icon(Icons.search_rounded, size: 20),
                      isDense: true,
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: DropdownButtonFormField<String?>(
                    initialValue: _filterRole,
                    isDense: true,
                    decoration: InputDecoration(
                      labelText: 'Vai trò',
                      isDense: true,
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    items: [
                      const DropdownMenuItem(value: null, child: Text('Tất cả')),
                      ..._allStaffRoleLabels.entries.map((e) => DropdownMenuItem(value: e.key, child: Text(e.value))),
                    ],
                    onChanged: (v) {
                      setState(() => _filterRole = v);
                      _loadStaffOnly();
                    },
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: DropdownButtonFormField<String?>(
                    initialValue: _filterStatus,
                    isDense: true,
                    decoration: InputDecoration(
                      labelText: 'Trạng thái',
                      isDense: true,
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
                    ),
                    items: const [
                      DropdownMenuItem(value: null, child: Text('Tất cả')),
                      DropdownMenuItem(value: 'active', child: Text('Hoạt động')),
                      DropdownMenuItem(value: 'inactive', child: Text('Đã khóa')),
                    ],
                    onChanged: (v) {
                      setState(() => _filterStatus = v);
                      _loadStaffOnly();
                    },
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            if (_staffList.isEmpty)
              const MediCoreEmptyState(icon: Icons.people_outline_rounded, message: 'Không tìm thấy nhân viên phù hợp.')
            else
              ListView.builder(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: _staffList.length,
                itemBuilder: (_, i) {
                  final s = _staffList[i];
                  final role = s['VaiTro']?.toString();
                  final color = _roleColor(role);
                  final isActive = (s['trangthaihoatdong'] ?? 'active') == 'active';
                  final canEdit = s['cho_phep_chinh_sua'] == 1 || s['cho_phep_chinh_sua'] == true;
                  final name = (s['HoTen'] ?? '').toString().trim();
                  final chuyenKhoa = (s['ChuyenKhoa'] ?? '').toString().trim();

                  return Card(
                    margin: const EdgeInsets.only(bottom: 10),
                    child: Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                      child: Row(
                        children: [
                          CircleAvatar(
                            backgroundColor: color.withValues(alpha: 0.12),
                            child: Icon(_roleIcon(role), color: color, size: 20),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Wrap(
                                  spacing: 6,
                                  runSpacing: 4,
                                  crossAxisAlignment: WrapCrossAlignment.center,
                                  children: [
                                    Text(
                                      name.isNotEmpty ? name : (s['email'] ?? ''),
                                      style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                                    ),
                                    MediCoreBadge(text: _allStaffRoleLabels[role] ?? (role ?? ''), color: color),
                                    MediCoreBadge(
                                      text: isActive ? 'Hoạt động' : 'Đã khóa',
                                      color: isActive ? Colors.green.shade700 : Colors.redAccent,
                                    ),
                                    if (canEdit)
                                      const MediCoreBadge(text: 'Cho sửa TT', color: Colors.teal),
                                  ],
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  '${s['sdt'] ?? ''} • ${s['email'] ?? ''}${chuyenKhoa.isNotEmpty ? ' • $chuyenKhoa' : ''}',
                                  style: AppText.caption,
                                ),
                              ],
                            ),
                          ),
                          PopupMenuButton<String>(
                            tooltip: 'Thao tác',
                            onSelected: (act) {
                              if (act == 'edit') _openEditDialog(s);
                              if (act == 'toggle') _toggleStatus(s);
                              if (act == 'reset') _openResetPassDialog(s);
                              if (act == 'perm') _toggleEditPerm(s);
                              if (act == 'tab_doc') widget.onJumpToTab(2);
                              if (act == 'tab_cashier') widget.onJumpToTab(3);
                            },
                            itemBuilder: (_) => [
                              const PopupMenuItem(value: 'edit', child: Text('Sửa thông tin')),
                              PopupMenuItem(value: 'toggle', child: Text(isActive ? 'Khóa tài khoản' : 'Mở khóa tài khoản')),
                              const PopupMenuItem(value: 'reset', child: Text('Đặt lại mật khẩu')),
                              PopupMenuItem(value: 'perm', child: Text(canEdit ? 'Tắt quyền tự sửa TT' : 'Bật quyền tự sửa TT')),
                              if (role == 'bacsi')
                                const PopupMenuItem(value: 'tab_doc', child: Text('Quản lý chi tiết Bác sĩ')),
                              if (role == 'thungan')
                                const PopupMenuItem(value: 'tab_cashier', child: Text('Quản lý chi tiết Thu ngân')),
                            ],
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
          ],
        ),
      ),
    );
  }
}

// ════════════════════════════════════════════════════════════════
// NHÂN SỰ KHÁC TAB (Y TÁ, LỄ TÂN, DƯỢC SĨ, KTV XN, KTV CĐHA, ADMIN)
// ════════════════════════════════════════════════════════════════
class _NhanSuKhacTab extends StatefulWidget {
  const _NhanSuKhacTab();

  @override
  State<_NhanSuKhacTab> createState() => _NhanSuKhacTabState();
}

class _NhanSuKhacTabState extends State<_NhanSuKhacTab> {
  static const _roles = {
    'yta': 'Y tá / Điều dưỡng',
    'checkin': 'Lễ tân (Check-in)',
    'duocsi': 'Dược sĩ',
    'ktv_xn': 'KTV Xét nghiệm',
    'ktv_cdha': 'KTV CĐHA',
    'admin': 'Quản trị viên',
  };

  bool _loading = true;
  String? _filterRole;
  List<Map<String, dynamic>> _list = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await HospitalApiService.get('/admin/nhan-vien${_filterRole != null ? '?role=$_filterRole' : ''}');
      if (!mounted) return;
      setState(() {
        _list = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openCreateDialog() async {
    String role = 'yta';
    final hoCtrl = TextEditingController();
    final tenCtrl = TextEditingController();
    final sdtCtrl = TextEditingController();
    final emailCtrl = TextEditingController();
    final passCtrl = TextEditingController(text: '123456');

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: const Text('Thêm nhân viên mới'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: role,
                  decoration: const InputDecoration(labelText: 'Vai trò'),
                  items: _roles.entries.map((e) => DropdownMenuItem(value: e.key, child: Text(e.value))).toList(),
                  onChanged: (v) => setS(() => role = v ?? 'yta'),
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(child: TextField(controller: hoCtrl, decoration: const InputDecoration(labelText: 'Họ'))),
                    const SizedBox(width: 8),
                    Expanded(child: TextField(controller: tenCtrl, decoration: const InputDecoration(labelText: 'Tên'))),
                  ],
                ),
                TextField(controller: sdtCtrl, keyboardType: TextInputType.phone, decoration: const InputDecoration(labelText: 'Số điện thoại')),
                TextField(controller: emailCtrl, keyboardType: TextInputType.emailAddress, decoration: const InputDecoration(labelText: 'Email')),
                TextField(controller: passCtrl, obscureText: true, decoration: const InputDecoration(labelText: 'Mật khẩu (>=6 ký tự)')),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
            ElevatedButton(
              onPressed: () async {
                final res = await HospitalApiService.post('/admin/nhan-vien', {
                  'vai_tro': role,
                  'ho': hoCtrl.text.trim(),
                  'ten': tenCtrl.text.trim(),
                  'sdt': sdtCtrl.text.trim(),
                  'email': emailCtrl.text.trim(),
                  'mat_khau': passCtrl.text.trim(),
                });
                if (res['success'] == true && ctx.mounted) Navigator.pop(ctx, true);
              },
              child: const Text('Tạo tài khoản'),
            ),
          ],
        ),
      ),
    );
    if (ok == true) _load();
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
          child: Row(
            children: [
              Expanded(
                child: DropdownButtonFormField<String?>(
                  initialValue: _filterRole,
                  decoration: const InputDecoration(labelText: 'Lọc theo vai trò', isDense: true),
                  items: [
                    const DropdownMenuItem(value: null, child: Text('Tất cả nhân sự')),
                    ..._roles.entries.map((e) => DropdownMenuItem(value: e.key, child: Text(e.value))),
                  ],
                  onChanged: (v) {
                    _filterRole = v;
                    _load();
                  },
                ),
              ),
              const SizedBox(width: 10),
              ElevatedButton.icon(
                onPressed: _openCreateDialog,
                icon: const Icon(Icons.person_add_rounded, size: 18),
                label: const Text('Thêm'),
              ),
            ],
          ),
        ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : ListView.builder(
                  padding: const EdgeInsets.all(16),
                  itemCount: _list.length,
                  itemBuilder: (_, i) {
                    final s = _list[i];
                    final isActive = (s['trangthaihoatdong'] ?? 'active') == 'active';
                    final name = (s['HoTen'] ?? '').toString().trim();
                    return Card(
                      margin: const EdgeInsets.only(bottom: 10),
                      child: ListTile(
                        title: Text(name.isNotEmpty ? name : (s['email'] ?? ''), style: const TextStyle(fontWeight: FontWeight.w700)),
                        subtitle: Text('${_roles[s['VaiTro']] ?? s['VaiTro']} • ${s['sdt']}'),
                        trailing: IconButton(
                          tooltip: isActive ? 'Khóa tài khoản' : 'Mở khóa',
                          icon: Icon(isActive ? Icons.lock_outline : Icons.lock_open_rounded, color: isActive ? Colors.orange : Colors.green),
                          onPressed: () async {
                            await HospitalApiService.patch('/admin/nhan-vien/${s['MaTaiKhoan']}/trang-thai', {
                              'trangthaihoatdong': isActive ? 'inactive' : 'active',
                            });
                            _load();
                          },
                        ),
                      ),
                    );
                  },
                ),
        ),
      ],
    );
  }
}

// ════════════════════════════════════════════════════════════════
// THU NGÂN TAB
// ════════════════════════════════════════════════════════════════
class _ThuNganTab extends StatefulWidget {
  const _ThuNganTab();

  @override
  State<_ThuNganTab> createState() => _ThuNganTabState();
}

class _ThuNganTabState extends State<_ThuNganTab> {
  final _sessionManager = SessionManager();

  List<Map<String, dynamic>> _list = [];
  List<Map<String, dynamic>> _filtered = [];
  String _searchQuery = '';
  bool _isLoading = true;

  // Form controllers
  final _hoCtrl = TextEditingController();
  final _tenCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _sdtCtrl = TextEditingController();
  final _matKhauCtrl = TextEditingController();
  DateTime? _ngayBatDauLam;
  bool _isEditing = false;
  int? _editingId;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _hoCtrl.dispose();
    _tenCtrl.dispose();
    _emailCtrl.dispose();
    _sdtCtrl.dispose();
    _matKhauCtrl.dispose();
    super.dispose();
  }

  // ── Data loading ────────────────────────────────────────────
  Future<void> _load() async {
    if (!mounted) return;
    setState(() => _isLoading = true);
    try {
      final token = await _sessionManager.getToken();
      final res = await http.get(
        Uri.parse('${ApiConfig.baseUrl}/admin/thu-ngan'),
        headers: {
          'Authorization': 'Bearer ${token ?? ''}',
          'Accept': 'application/json',
        },
      ).timeout(const Duration(seconds: 15));

      if (!mounted) return;
      if (res.statusCode == 200) {
        final body = jsonDecode(res.body);
        if (body['success'] == true) {
          final data = List<Map<String, dynamic>>.from(body['data']);
          setState(() { _list = data; _applySearch(_searchQuery); _isLoading = false; });
          return;
        }
      }
      setState(() => _isLoading = false);
    } catch (_) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _applySearch(String q) {
    _searchQuery = q;
    final lower = q.toLowerCase();
    setState(() {
      _filtered = _list.where((tn) {
        final name = '${tn['Ho'] ?? ''} ${tn['Ten'] ?? ''}'.toLowerCase();
        return name.contains(lower) ||
            (tn['Email'] ?? '').toLowerCase().contains(lower) ||
            (tn['SDT'] ?? '').contains(q);
      }).toList();
    });
  }

  // ── CRUD ────────────────────────────────────────────────────
  Future<void> _submit() async {
    if (_hoCtrl.text.isEmpty || _tenCtrl.text.isEmpty ||
        _emailCtrl.text.isEmpty || _sdtCtrl.text.isEmpty ||
        (!_isEditing && _matKhauCtrl.text.isEmpty)) {
      _snack('Vui lòng điền đầy đủ thông tin bắt buộc', isError: true);
      return;
    }

    LoadingUtils.showLoading(message: _isEditing ? 'Đang cập nhật...' : 'Đang thêm thu ngân...');
    try {
      final token = await _sessionManager.getToken();
      final headers = {
        'Authorization': 'Bearer ${token ?? ''}',
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      };
      final payload = {
        'ho': _hoCtrl.text.trim(),
        'ten': _tenCtrl.text.trim(),
        'email': _emailCtrl.text.trim(),
        'sdt': _sdtCtrl.text.trim(),
        if (_matKhauCtrl.text.isNotEmpty) 'mat_khau': _matKhauCtrl.text.trim(),
        if (_ngayBatDauLam != null)
          'ngay_bat_dau_lam': DateFormat('yyyy-MM-dd').format(_ngayBatDauLam!),
      };

      final http.Response res;
      if (_isEditing) {
        res = await http.put(
          Uri.parse('${ApiConfig.baseUrl}/admin/thu-ngan/$_editingId'),
          headers: headers, body: jsonEncode(payload),
        );
      } else {
        res = await http.post(
          Uri.parse('${ApiConfig.baseUrl}/admin/thu-ngan'),
          headers: headers, body: jsonEncode(payload),
        );
      }

      LoadingUtils.hideLoading();
      final resp = jsonDecode(res.body);
      if (resp['success'] == true) {
        _snack(_isEditing ? 'Cập nhật thành công' : 'Thêm thu ngân thành công');
        if (mounted) Navigator.pop(context);
        _clearForm();
        await _load();
      } else {
        _snack(resp['message'] ?? 'Thao tác thất bại', isError: true);
      }
    } catch (_) {
      LoadingUtils.hideLoading();
      _snack('Lỗi kết nối', isError: true);
    }
  }

  Future<void> _toggleStatus(Map<String, dynamic> tn) async {
    final isActive = (tn['trangthaihoatdong'] ?? 'active') == 'active';
    final newStatus = isActive ? 'inactive' : 'active';
    final name = '${tn['Ho'] ?? ''} ${tn['Ten'] ?? ''}'.trim();

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        title: Text(isActive ? 'Khóa tài khoản' : 'Mở khóa tài khoản'),
        content: Text(isActive
            ? '$name sẽ không thể đăng nhập hệ thống.'
            : 'Kích hoạt lại tài khoản của $name?'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Hủy')),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            style: ElevatedButton.styleFrom(
              backgroundColor: isActive ? Colors.orange : AppColors.success),
            child: Text(isActive ? 'Khóa' : 'Mở khóa'),
          ),
        ],
      ),
    ) ?? false;
    if (!confirmed) return;

    try {
      final token = await _sessionManager.getToken();
      final res = await http.patch(
        Uri.parse('${ApiConfig.baseUrl}/admin/thu-ngan/${tn['MaThuNgan']}/trang-thai'),
        headers: {
          'Authorization': 'Bearer ${token ?? ''}',
          'Content-Type': 'application/json',
        },
        body: jsonEncode({'trang_thai': newStatus}),
      );
      final resp = jsonDecode(res.body);
      if (resp['success'] == true) {
        _snack(isActive ? 'Đã khóa tài khoản' : 'Đã mở khóa tài khoản');
        await _load();
      } else {
        _snack(resp['message'] ?? 'Thất bại', isError: true);
      }
    } catch (_) {
      _snack('Lỗi kết nối', isError: true);
    }
  }

  Future<void> _delete(Map<String, dynamic> tn) async {
    final name = '${tn['Ho'] ?? ''} ${tn['Ten'] ?? ''}'.trim();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        title: const Text('Xác nhận xóa'),
        content: Text('Xóa thu ngân $name? Thao tác không thể hoàn tác.'),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Hủy')),
          ElevatedButton(
            onPressed: () => Navigator.pop(context, true),
            style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
            child: const Text('Xóa', style: TextStyle(color: Colors.white)),
          ),
        ],
      ),
    ) ?? false;
    if (!confirmed) return;

    LoadingUtils.showLoading(message: 'Đang xóa...');
    try {
      final token = await _sessionManager.getToken();
      final res = await http.delete(
        Uri.parse('${ApiConfig.baseUrl}/admin/thu-ngan/${tn['MaThuNgan']}'),
        headers: {'Authorization': 'Bearer ${token ?? ''}'},
      );
      LoadingUtils.hideLoading();
      final resp = jsonDecode(res.body);
      if (resp['success'] == true) {
        _snack('Xóa thành công');
        await _load();
      } else {
        _snack(resp['message'] ?? 'Xóa thất bại', isError: true);
      }
    } catch (_) {
      LoadingUtils.hideLoading();
      _snack('Lỗi kết nối', isError: true);
    }
  }

  Future<void> _resetPassword(Map<String, dynamic> tn) async {
    final pwCtrl = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (_) => AlertDialog(
        title: const Text('Đặt lại mật khẩu'),
        content: TextField(
          controller: pwCtrl,
          obscureText: true,
          decoration: const InputDecoration(
            labelText: 'Mật khẩu mới (tối thiểu 6 ký tự)',
            border: OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('Hủy')),
          ElevatedButton(
            onPressed: () {
              if (pwCtrl.text.length >= 6) Navigator.pop(context, true);
            },
            child: const Text('Xác nhận'),
          ),
        ],
      ),
    ) ?? false;

    if (!confirmed || pwCtrl.text.isEmpty) { pwCtrl.dispose(); return; }

    try {
      final token = await _sessionManager.getToken();
      final res = await http.patch(
        Uri.parse('${ApiConfig.baseUrl}/admin/thu-ngan/${tn['MaThuNgan']}/reset-mat-khau'),
        headers: {
          'Authorization': 'Bearer ${token ?? ''}',
          'Content-Type': 'application/json',
        },
        body: jsonEncode({'mat_khau_moi': pwCtrl.text}),
      );
      pwCtrl.dispose();
      final resp = jsonDecode(res.body);
      _snack(resp['success'] == true ? 'Đặt lại mật khẩu thành công' : (resp['message'] ?? 'Thất bại'),
          isError: resp['success'] != true);
    } catch (_) {
      pwCtrl.dispose();
      _snack('Lỗi kết nối', isError: true);
    }
  }

  // ── Helpers ─────────────────────────────────────────────────
  void _clearForm() {
    _hoCtrl.clear(); _tenCtrl.clear(); _emailCtrl.clear();
    _sdtCtrl.clear(); _matKhauCtrl.clear();
    _ngayBatDauLam = null;
    _isEditing = false;
    _editingId = null;
  }

  void _fillForm(Map<String, dynamic> tn) {
    _isEditing = true;
    _editingId = tn['MaThuNgan'];
    _hoCtrl.text = tn['Ho'] ?? '';
    _tenCtrl.text = tn['Ten'] ?? '';
    _emailCtrl.text = tn['Email'] ?? '';
    _sdtCtrl.text = tn['SDT'] ?? '';
    _matKhauCtrl.clear();
    try {
      if (tn['NgayBatDauLam'] != null) _ngayBatDauLam = DateTime.parse(tn['NgayBatDauLam']);
    } catch (_) {}
    _showForm();
  }

  void _snack(String msg, {bool isError = false}) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(
      content: Text(msg),
      backgroundColor: isError ? Colors.red : AppColors.primary,
      duration: const Duration(seconds: 2),
    ));
  }

  // ── Form dialog ──────────────────────────────────────────────
  void _showForm() {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setD) => Dialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          child: SingleChildScrollView(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        _isEditing ? 'Chỉnh sửa thu ngân' : 'Thêm thu ngân mới',
                        style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                      ),
                      IconButton(onPressed: () => Navigator.pop(ctx), icon: const Icon(Icons.close)),
                    ],
                  ),
                  const SizedBox(height: 20),
                  _formField('Họ *', _hoCtrl, Icons.person),
                  const SizedBox(height: 12),
                  _formField('Tên *', _tenCtrl, Icons.person),
                  const SizedBox(height: 12),
                  _formField('Email *', _emailCtrl, Icons.email,
                      keyboardType: TextInputType.emailAddress, enabled: !_isEditing),
                  const SizedBox(height: 12),
                  _formField('Số điện thoại *', _sdtCtrl, Icons.phone,
                      keyboardType: TextInputType.phone),
                  const SizedBox(height: 12),
                  _formField(
                    _isEditing ? 'Mật khẩu (để trống nếu không đổi)' : 'Mật khẩu *',
                    _matKhauCtrl, Icons.lock, obscureText: true,
                  ),
                  const SizedBox(height: 12),
                  Text('Ngày bắt đầu làm',
                      style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.label)),
                  const SizedBox(height: 6),
                  GestureDetector(
                    onTap: () async {
                      final picked = await showDatePicker(
                        context: ctx,
                        initialDate: _ngayBatDauLam ?? DateTime.now(),
                        firstDate: DateTime(2000),
                        lastDate: DateTime.now(),
                      );
                      if (picked != null) setD(() => _ngayBatDauLam = picked);
                    },
                    child: Container(
                      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                      decoration: BoxDecoration(
                        border: Border.all(color: AppColors.primary.withValues(alpha: 0.3)),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Row(children: [
                        Icon(Icons.calendar_today, color: AppColors.primary, size: 20),
                        const SizedBox(width: 12),
                        Text(
                          _ngayBatDauLam != null
                              ? DateFormat('dd/MM/yyyy').format(_ngayBatDauLam!)
                              : 'Chọn ngày',
                          style: TextStyle(
                            fontSize: 14,
                            color: _ngayBatDauLam != null ? AppColors.label : Colors.grey[600],
                          ),
                        ),
                      ]),
                    ),
                  ),
                  const SizedBox(height: 24),
                  SizedBox(
                    width: double.infinity,
                    height: 50,
                    child: ElevatedButton.icon(
                      onPressed: _submit,
                      icon: Icon(_isEditing ? Icons.save : Icons.add),
                      label: Text(_isEditing ? 'Cập nhật' : 'Thêm thu ngân',
                          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600)),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.primary,
                        foregroundColor: Colors.white,
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    ).then((_) => _clearForm());
  }

  Widget _formField(String label, TextEditingController ctrl, IconData icon, {
    bool obscureText = false,
    TextInputType? keyboardType,
    bool enabled = true,
  }) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(label, style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600, color: AppColors.label)),
        const SizedBox(height: 6),
        TextField(
          controller: ctrl,
          obscureText: obscureText,
          keyboardType: keyboardType,
          enabled: enabled,
          decoration: InputDecoration(
            prefixIcon: Icon(icon, color: AppColors.primary, size: 20),
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: BorderSide(color: AppColors.primary.withValues(alpha: 0.3)),
            ),
            contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          ),
        ),
      ],
    );
  }

  // ── Build ────────────────────────────────────────────────────
  @override
  Widget build(BuildContext context) {
    return Stack(
      children: [
        Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
              child: TextField(
                onChanged: _applySearch,
                decoration: InputDecoration(
                  hintText: 'Tìm kiếm thu ngân...',
                  prefixIcon: Icon(Icons.search, color: AppColors.primary),
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                    borderSide: BorderSide(color: AppColors.primary.withValues(alpha: 0.3)),
                  ),
                  contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                ),
              ),
            ),
            Expanded(
              child: _isLoading
                  ? const LoadingView(message: 'Đang tải danh sách thu ngân...', isOverlay: false)
                  : _filtered.isEmpty
                      ? Center(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Icon(Icons.point_of_sale_rounded, size: 64,
                                  color: AppColors.subLabel.withValues(alpha: 0.3)),
                              const SizedBox(height: 16),
                              Text('Chưa có thu ngân nào',
                                  style: TextStyle(fontSize: 16, color: AppColors.subLabel)),
                            ],
                          ),
                        )
                      : RefreshIndicator(
                          onRefresh: _load,
                          color: AppColors.primary,
                          child: ListView.builder(
                            padding: const EdgeInsets.fromLTRB(16, 8, 16, 80),
                            itemCount: _filtered.length,
                            itemBuilder: (_, i) => _buildCard(_filtered[i]),
                          ),
                        ),
            ),
          ],
        ),
        Positioned(
          bottom: 16, right: 16,
          child: FloatingActionButton.extended(
            onPressed: () { _clearForm(); _showForm(); },
            backgroundColor: AppColors.info,
            icon: const Icon(Icons.add),
            label: const Text('Thêm thu ngân'),
          ),
        ),
      ],
    );
  }

  Widget _buildCard(Map<String, dynamic> tn) {
    final isActive = (tn['trangthaihoatdong'] ?? 'active') == 'active';
    final tenDayDu = '${tn['Ho'] ?? ''} ${tn['Ten'] ?? ''}'.trim();
    String? ngayBDL;
    try {
      if (tn['NgayBatDauLam'] != null) {
        ngayBDL = DateFormat('dd/MM/yyyy').format(DateTime.parse(tn['NgayBatDauLam']));
      }
    } catch (_) {}

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.circular(16),
        border: Border(left: BorderSide(
            color: isActive ? AppColors.success : AppColors.danger, width: 4)),
        boxShadow: [BoxShadow(color: Colors.black.withValues(alpha: 0.05), blurRadius: 6)],
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          children: [
            CircleAvatar(
              radius: 24,
              backgroundColor: AppColors.accent.withValues(alpha: 0.12),
              child: Icon(Icons.point_of_sale_rounded, color: AppColors.accent, size: 22),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(tenDayDu,
                      style: AppText.body.copyWith(
                          fontWeight: FontWeight.w700, color: AppColors.label)),
                  Text(tn['Email'] ?? '',
                      style: AppText.caption.copyWith(color: AppColors.subLabel)),
                  const SizedBox(height: 4),
                  Row(
                    children: [
                      Icon(Icons.phone, size: 12, color: AppColors.subLabel),
                      const SizedBox(width: 4),
                      Text(tn['SDT'] ?? '',
                          style: AppText.caption.copyWith(color: AppColors.subLabel)),
                      if (ngayBDL != null) ...[
                        const SizedBox(width: 12),
                        Icon(Icons.work_history_rounded, size: 12, color: AppColors.subLabel),
                        const SizedBox(width: 4),
                        Text(ngayBDL,
                            style: AppText.caption.copyWith(color: AppColors.subLabel)),
                      ],
                    ],
                  ),
                ],
              ),
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: isActive ? AppColors.successBg : AppColors.dangerBg,
                    borderRadius: BorderRadius.circular(8),
                  ),
                  child: Text(
                    isActive ? 'Hoạt động' : 'Đã khóa',
                    style: TextStyle(
                      fontSize: 11, fontWeight: FontWeight.w600,
                      color: isActive ? AppColors.success : AppColors.danger,
                    ),
                  ),
                ),
                PopupMenuButton<String>(
                  icon: const Icon(Icons.more_vert_rounded, size: 18),
                  onSelected: (val) {
                    switch (val) {
                      case 'edit': _fillForm(tn);
                      case 'toggle': _toggleStatus(tn);
                      case 'reset_pw': _resetPassword(tn);
                      case 'delete': _delete(tn);
                    }
                  },
                  itemBuilder: (_) => [
                    const PopupMenuItem(
                      value: 'edit',
                      child: Row(children: [
                        Icon(Icons.edit_rounded, size: 16),
                        SizedBox(width: 8), Text('Chỉnh sửa'),
                      ]),
                    ),
                    PopupMenuItem(
                      value: 'toggle',
                      child: Row(children: [
                        Icon(isActive ? Icons.lock_rounded : Icons.lock_open_rounded,
                            size: 16, color: isActive ? Colors.orange : AppColors.success),
                        const SizedBox(width: 8),
                        Text(isActive ? 'Khóa tài khoản' : 'Mở khóa',
                            style: TextStyle(
                                color: isActive ? Colors.orange : AppColors.success)),
                      ]),
                    ),
                    const PopupMenuItem(
                      value: 'reset_pw',
                      child: Row(children: [
                        Icon(Icons.key_rounded, size: 16, color: Colors.purple),
                        SizedBox(width: 8),
                        Text('Đặt lại MK', style: TextStyle(color: Colors.purple)),
                      ]),
                    ),
                    const PopupMenuItem(
                      value: 'delete',
                      child: Row(children: [
                        Icon(Icons.delete_rounded, size: 16, color: Colors.red),
                        SizedBox(width: 8),
                        Text('Xóa', style: TextStyle(color: Colors.red)),
                      ]),
                    ),
                  ],
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

// ════════════════════════════════════════════════════════════════
// TAB 2: CHẤM CÔNG (ĐH THỦ DẦU MỘT) & BẢNG LƯƠNG KPI TỰ ĐỘNG
// ════════════════════════════════════════════════════════════════
class _ChamCongLuongTab extends StatefulWidget {
  const _ChamCongLuongTab();

  @override
  State<_ChamCongLuongTab> createState() => _ChamCongLuongTabState();
}

class _ChamCongLuongTabState extends State<_ChamCongLuongTab>
    with AutomaticKeepAliveClientMixin {
  @override
  bool get wantKeepAlive => true;
  bool _loading = true;
  int _thang = DateTime.now().month;
  final int _nam = DateTime.now().year;
  Map<String, dynamic> _attSummary = {};
  List<Map<String, dynamic>> _attRecords = [];
  Map<String, dynamic> _payrollData = {};
  List<Map<String, dynamic>> _payrollRows = [];
  final _moneyFmt = NumberFormat('#,###', 'vi_VN');

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final today = DateFormat('yyyy-MM-dd').format(DateTime.now());
      final res = await Future.wait([
        HospitalApiService.get('/admin/cham-cong?ngay=$today'),
        HospitalApiService.get('/admin/luong/bang-luong?thang=$_thang&nam=$_nam'),
      ]);
      if (!mounted) return;
      final attData = res[0]['data'] ?? {};
      final payData = res[1]['data'] ?? {};
      setState(() {
        _attSummary = Map<String, dynamic>.from(attData['summary'] ?? {});
        _attRecords = List<Map<String, dynamic>>.from(attData['records'] ?? []);
        _payrollData = Map<String, dynamic>.from(payData);
        _payrollRows = List<Map<String, dynamic>>.from(payData['rows'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _checkInTDMU() async {
    final res = await HospitalApiService.post('/nhan-vien/cham-cong/check-in', {
      'vi_do': 10.9805,
      'kinh_do': 106.6745,
    });
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Đã chấm công')),
      );
    }
    _load();
  }

  Future<void> _checkOut() async {
    try {
      final res = await HospitalApiService.post('/nhan-vien/cham-cong/check-out', {
        'vi_do': 10.9805,
        'kinh_do': 106.6745,
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(res['message']?.toString() ?? 'Đã check-out')),
        );
        _load();
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Lỗi check-out: $e'), backgroundColor: Colors.red),
        );
      }
    }
  }

  Future<void> _calculatePayroll() async {
    final res = await HospitalApiService.post('/admin/luong/tinh-bang-luong', {
      'thang': _thang,
      'nam': _nam,
    });
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Đã tính bảng lương')),
      );
    }
    _load();
  }

  Future<void> _updatePayrollStatus(int id, String status) async {
    final res = await HospitalApiService.patch('/admin/luong/bang-luong/$id/trang-thai', {
      'trang_thai': status,
    });
    if (mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(res['message']?.toString() ?? 'Đã cập nhật')),
      );
    }
    _load();
  }

  String _fmt(dynamic v) => '${_moneyFmt.format(double.tryParse('${v ?? 0}') ?? 0)} đ';

  @override
  Widget build(BuildContext context) {
    super.build(context);
    if (_loading) return const Center(child: CircularProgressIndicator());

    return RefreshIndicator(
      onRefresh: _load,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            // Banner vị trí ĐH Thủ Dầu Một
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                gradient: const LinearGradient(colors: [AppColors.primary, AppColors.accent]),
                borderRadius: BorderRadius.circular(16),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text(
                    'VỊ TRÍ CHẤM CÔNG HỢP LỆ (BÁN KÍNH 500M)',
                    style: TextStyle(color: Colors.white70, fontSize: 11, fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 4),
                  const Text(
                    'Bệnh viện MediCore - ĐH Thủ Dầu Một',
                    style: TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800),
                  ),
                  const Text(
                    '06 Trần Văn Ơn, P. Phú Hòa, TP. Thủ Dầu Một, Bình Dương (10.9805, 106.6745)',
                    style: TextStyle(color: Colors.white, fontSize: 12),
                  ),
                  const SizedBox(height: 12),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      ElevatedButton.icon(
                        style: ElevatedButton.styleFrom(backgroundColor: Colors.white, foregroundColor: AppColors.primary),
                        onPressed: _checkInTDMU,
                        icon: const Icon(Icons.fingerprint_rounded, size: 18),
                        label: const Text('Check-in (TDMU)'),
                      ),
                      OutlinedButton.icon(
                        style: OutlinedButton.styleFrom(foregroundColor: Colors.white, side: const BorderSide(color: Colors.white70)),
                        onPressed: _checkOut,
                        icon: const Icon(Icons.logout_rounded, size: 18),
                        label: const Text('Check-out Ca'),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: 16),

            // Chấm công hôm nay
            Text('CHẤM CÔNG HÔM NAY (${_attRecords.length} lượt)', style: AppText.caption.copyWith(fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            MediCoreResponsiveStats(
              children: [
                MediCoreStatCard(label: 'Tổng lượt', value: '${_attSummary['total'] ?? 0}', icon: Icons.fact_check_rounded, color: AppColors.primary),
                MediCoreStatCard(label: 'Đúng giờ / HT', value: '${_attSummary['dung_gio'] ?? 0}', icon: Icons.check_circle_rounded, color: Colors.green.shade700),
                MediCoreStatCard(label: 'Đi muộn', value: '${_attSummary['di_muon'] ?? 0}', icon: Icons.schedule_rounded, color: Colors.orange.shade700),
                MediCoreStatCard(label: 'Trong ĐH TDMU', value: '${_attSummary['trong_pham_vi'] ?? 0}', icon: Icons.location_on_rounded, color: Colors.indigo),
              ],
            ),
            const SizedBox(height: 10),
            if (_attRecords.isEmpty)
              const MediCoreEmptyState(icon: Icons.access_time_rounded, message: 'Chưa có lượt chấm công nào hôm nay.')
            else
              ListView.builder(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: _attRecords.length,
                itemBuilder: (_, i) {
                  final r = _attRecords[i];
                  final isLate = r['trang_thai'] == 'di_muon';
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      leading: CircleAvatar(
                        backgroundColor: (isLate ? Colors.orange : Colors.green).withValues(alpha: 0.12),
                        child: Icon(Icons.person_pin_circle_rounded, color: isLate ? Colors.orange : Colors.green),
                      ),
                      title: Text('${r['HoTen'] ?? ''} (${_allStaffRoleLabels[r['VaiTro']] ?? r['VaiTro']})', style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('Vào: ${r['gio_checkin'] ?? '-'} • Ra: ${r['gio_checkout'] ?? 'Chưa'} • Cách BV: ${r['khoang_cach_m'] ?? 0}m'),
                      trailing: MediCoreBadge(text: r['trang_thai']?.toString() ?? '', color: isLate ? Colors.orange : Colors.green.shade700),
                    ),
                  );
                },
              ),
            const SizedBox(height: 20),

            // Bảng lương KPI tự động
            Wrap(
              spacing: 10,
              runSpacing: 10,
              crossAxisAlignment: WrapCrossAlignment.center,
              alignment: WrapAlignment.spaceBetween,
              children: [
                Text('BẢNG LƯƠNG & KPI THÁNG $_thang/$_nam', style: AppText.caption.copyWith(fontWeight: FontWeight.w700)),
                Wrap(
                  spacing: 8,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    DropdownButton<int>(
                      value: _thang,
                      items: List.generate(12, (i) => DropdownMenuItem(value: i + 1, child: Text('Tháng ${i + 1}'))),
                      onChanged: (v) {
                        if (v != null) {
                          setState(() => _thang = v);
                          _load();
                        }
                      },
                    ),
                    ElevatedButton.icon(
                      onPressed: _calculatePayroll,
                      icon: const Icon(Icons.calculate_rounded, size: 18),
                      label: const Text('Tính lương KPI tự động'),
                    ),
                  ],
                ),
              ],
            ),
            const SizedBox(height: 10),
            MediCoreResponsiveStats(
              children: [
                MediCoreStatCard(label: 'Tổng quỹ lương', value: _fmt(_payrollData['total_payroll']), icon: Icons.account_balance_wallet_rounded, color: AppColors.primary),
                MediCoreStatCard(label: 'Tổng thù lao KPI', value: _fmt(_payrollData['total_kpi']), icon: Icons.trending_up_rounded, color: Colors.teal),
                MediCoreStatCard(label: 'Đã duyệt', value: '${_payrollData['approved_count'] ?? 0}', icon: Icons.verified_rounded, color: Colors.indigo),
                MediCoreStatCard(label: 'Đã chi trả', value: '${_payrollData['paid_count'] ?? 0}', icon: Icons.paid_rounded, color: Colors.green.shade700),
              ],
            ),
            const SizedBox(height: 12),
            if (_payrollRows.isEmpty)
              const MediCoreEmptyState(icon: Icons.receipt_long_rounded, message: 'Chưa có bảng lương tháng này. Bấm "Tính lương KPI tự động" để tổng hợp.')
            else
              ListView.builder(
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                itemCount: _payrollRows.length,
                itemBuilder: (_, i) {
                  final p = _payrollRows[i];
                  final st = p['trang_thai']?.toString() ?? 'nhap';
                  return Card(
                    margin: const EdgeInsets.only(bottom: 10),
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  '${p['HoTen'] ?? ''} • ${_allStaffRoleLabels[p['VaiTro']] ?? p['VaiTro']}',
                                  style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                                ),
                              ),
                              Text(_fmt(p['tong_thu_nhap']), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 15, color: AppColors.primary)),
                            ],
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Công: ${p['so_ngay_cong'] ?? 0} • Trực: ${(p['so_ca_truc_thuong'] ?? 0) + (p['so_ca_truc_cuoi_tuan'] ?? 0) + (p['so_ca_truc_le'] ?? 0)} • Ca khám: ${p['so_ca_kham_hoan_thanh'] ?? 0} • CLS: ${p['so_phieu_cls'] ?? 0}',
                            style: AppText.caption,
                          ),
                          const SizedBox(height: 4),
                          Text(
                            'Lương CB: ${_fmt(p['luong_co_ban'])} • Phụ cấp: ${_fmt(p['tong_phu_cap'])} • KPI: ${_fmt(p['thu_lao_kpi'])}',
                            style: AppText.caption.copyWith(color: Colors.teal.shade700),
                          ),
                          const SizedBox(height: 8),
                          Row(
                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                            children: [
                              MediCoreBadge(
                                text: st == 'da_chi_tra'
                                    ? 'Đã chi trả'
                                    : (st == 'da_duyet'
                                        ? 'Kế toán đã duyệt'
                                        : (st == 'cho_ketoan_duyet' ? 'Chờ Kế toán duyệt' : 'Nháp (HR)')),
                                color: st == 'da_chi_tra'
                                    ? Colors.green.shade700
                                    : (st == 'da_duyet'
                                        ? Colors.indigo
                                        : (st == 'cho_ketoan_duyet' ? Colors.orange.shade700 : Colors.grey)),
                              ),
                              Row(
                                children: [
                                  if (st == 'nhap')
                                    ElevatedButton(
                                      onPressed: () => _updatePayrollStatus(p['id'], 'cho_ketoan_duyet'),
                                      child: const Text('Gửi Kế toán duyệt'),
                                    ),
                                  if (st == 'cho_ketoan_duyet')
                                    TextButton(
                                      onPressed: () => _updatePayrollStatus(p['id'], 'nhap'),
                                      child: const Text('Thu hồi về Nháp'),
                                    ),
                                ],
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  );
                },
              ),
          ],
        ),
      ),
    );
  }
}
