import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../controllers/admin_controller.dart';
import '../../services/app_notification_service.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/medicore_ui.dart';

class QuanLyLichTrucView extends StatefulWidget {
  const QuanLyLichTrucView({super.key});

  @override
  State<QuanLyLichTrucView> createState() => _QuanLyLichTrucViewState();
}

class _QuanLyLichTrucViewState extends State<QuanLyLichTrucView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  final _adminCtrl = AdminController();
  bool _loading = true;
  bool _submitting = false;
  List<Map<String, dynamic>> _duties = [];
  List<Map<String, dynamic>> _staffUsers = [];
  List<Map<String, dynamic>> _khoas = [];
  List<Map<String, dynamic>> _caKhams = [];
  String _filterType = 'all';

  @override
  void initState() {
    super.initState();
    _loadAll();
  }

  List<Map<String, dynamic>> _asList(dynamic v) =>
      v is List ? v.whereType<Map>().map((e) => Map<String, dynamic>.from(e)).toList() : [];

  Future<void> _loadAll() async {
    setState(() => _loading = true);
    try {
      final results = await Future.wait<dynamic>([
        HospitalApiService.get('/noi-tru/lich-truc').catchError((_) => <String, dynamic>{}),
        _adminCtrl.layDanhSachBacSi().catchError((_) => <Map<String, dynamic>>[]),
        HospitalApiService.get('/admin/nhan-vien?role=yta').catchError((_) => <String, dynamic>{}),
        HospitalApiService.get('/admin/khoa').catchError((_) => <String, dynamic>{}),
        _adminCtrl.layDanhSachCaKham().catchError((_) => <Map<String, dynamic>>[]),
      ]);

      final docs = _asList(results[1]);
      final nurses = _asList(results[2]['data']);
      final users = <Map<String, dynamic>>[
        ...docs.where((d) => d['MaTaiKhoan'] != null).map((d) => {
              'MaTaiKhoan': int.tryParse(d['MaTaiKhoan'].toString()),
              'label': '[BS] ${d['HoTen'] ?? '${d['ho'] ?? ''} ${d['ten'] ?? ''}'.trim()}',
            }),
        ...nurses.where((n) => n['MaTaiKhoan'] != null).map((n) => {
              'MaTaiKhoan': int.tryParse(n['MaTaiKhoan'].toString()),
              'label': '[Y tá] ${n['email'] ?? n['sdt'] ?? 'NV'}',
            }),
      ].where((u) => u['MaTaiKhoan'] != null).toList();

      if (!mounted) return;
      setState(() {
        _duties = _asList(results[0]['data']);
        _staffUsers = users;
        _khoas = _asList(results[3]['data']);
        _caKhams = _asList(results[4]);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openAssignSheet() async {
    if (_staffUsers.isEmpty || _caKhams.isEmpty) {
      AppNotificationService.showTopToast(
        context,
        title: 'Chưa đủ dữ liệu',
        message: 'Chưa tải được danh sách nhân viên hoặc ca trực.',
        type: TopToastType.warning,
      );
      return;
    }

    final staffIds = _staffUsers.map((u) => u['MaTaiKhoan'] as int).toList();
    final khoaIds = _khoas.map((k) => int.tryParse(k['MaKhoa']?.toString() ?? '')).whereType<int>().toList();
    final caIds = _caKhams.map((c) => int.tryParse(c['MaCa']?.toString() ?? '')).whereType<int>().toList();

    int? maTk = staffIds.isNotEmpty ? staffIds.first : null;
    int? maKhoa = khoaIds.isNotEmpty ? khoaIds.first : null;
    int? maCa = caIds.isNotEmpty ? caIds.first : null;
    DateTime ngay = DateTime.now();
    String loai = 'thuong';

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => SafeArea(
          top: false,
          child: Align(
            alignment: Alignment.bottomCenter,
            heightFactor: 1.0,
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 480),
              child: Container(
                width: double.infinity,
                decoration: const BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
                ),
                padding: EdgeInsets.fromLTRB(
                  20,
                  14,
                  20,
                  MediaQuery.of(ctx).viewInsets.bottom + 20,
                ),
                child: SingleChildScrollView(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Center(
                        child: Container(
                          width: 40,
                          height: 4,
                          decoration: BoxDecoration(
                            color: const Color(0xFFCBD5E1),
                            borderRadius: BorderRadius.circular(2),
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),
                      const Text(
                        'Phân công ca trực 24/7',
                        style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: _ink),
                      ),
                      const SizedBox(height: 14),
                      DropdownButtonFormField<int>(
                        initialValue: staffIds.contains(maTk) ? maTk : null,
                        isExpanded: true,
                        decoration: _fieldDeco('Nhân viên (Bác sĩ / Y tá)'),
                        items: _staffUsers
                            .map((u) => DropdownMenuItem<int>(
                                  value: u['MaTaiKhoan'] as int,
                                  child: Text(
                                    u['label'].toString(),
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ))
                            .toList(),
                        onChanged: (v) => setS(() => maTk = v),
                      ),
                      const SizedBox(height: 12),
                      if (_khoas.isNotEmpty) ...[
                        DropdownButtonFormField<int>(
                          initialValue: khoaIds.contains(maKhoa) ? maKhoa : null,
                          isExpanded: true,
                          decoration: _fieldDeco('Khoa trực'),
                          items: _khoas
                              .map((k) => DropdownMenuItem<int>(
                                    value: int.tryParse(k['MaKhoa']?.toString() ?? ''),
                                    child: Text(
                                      (k['TenKhoa'] ?? '').toString(),
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ))
                              .toList(),
                          onChanged: (v) => setS(() => maKhoa = v),
                        ),
                        const SizedBox(height: 12),
                      ],
                      DropdownButtonFormField<int>(
                        initialValue: caIds.contains(maCa) ? maCa : null,
                        isExpanded: true,
                        decoration: _fieldDeco('Ca trực'),
                        items: _caKhams
                            .map((c) => DropdownMenuItem<int>(
                                  value: int.tryParse(c['MaCa']?.toString() ?? ''),
                                  child: Text(
                                    '${c['TenCa'] ?? ''} (${c['GioBatDau'] ?? ''}-${c['GioKetThuc'] ?? ''})',
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ))
                            .toList(),
                        onChanged: (v) => setS(() => maCa = v),
                      ),
                      const SizedBox(height: 12),
                      InkWell(
                        borderRadius: BorderRadius.circular(14),
                        onTap: () async {
                          final d = await showDatePicker(
                            context: ctx,
                            initialDate: ngay,
                            firstDate: DateTime(2025),
                            lastDate: DateTime(2030),
                          );
                          if (d != null) setS(() => ngay = d);
                        },
                        child: Container(
                          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF6F8FB),
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(color: const Color(0xFFDCE4EE)),
                          ),
                          child: Row(
                            children: [
                              const Icon(Icons.calendar_today_rounded, size: 18, color: _brandBlue),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  'Ngày trực: ${DateFormat('dd/MM/yyyy').format(ngay)}',
                                  style: const TextStyle(color: _ink, fontWeight: FontWeight.w600),
                                ),
                              ),
                              const Text(
                                'Chọn ngày',
                                style: TextStyle(color: _brandTeal, fontSize: 12.5, fontWeight: FontWeight.w700),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      DropdownButtonFormField<String>(
                        initialValue: loai,
                        isExpanded: true,
                        decoration: _fieldDeco('Loại trực'),
                        items: const [
                          DropdownMenuItem(value: 'thuong', child: Text('Trực thường')),
                          DropdownMenuItem(value: 'cuoi_tuan', child: Text('Cuối tuần')),
                          DropdownMenuItem(value: 'ngay_le', child: Text('Ngày lễ')),
                        ],
                        onChanged: (v) => setS(() => loai = v ?? 'thuong'),
                      ),
                      const SizedBox(height: 18),
                      Row(
                        children: [
                          Expanded(
                            child: OutlinedButton(
                              onPressed: () => Navigator.pop(ctx, false),
                              style: OutlinedButton.styleFrom(
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                              child: const Text('Hủy'),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            flex: 2,
                            child: FilledButton(
                              style: FilledButton.styleFrom(
                                backgroundColor: _brandBlue,
                                padding: const EdgeInsets.symmetric(vertical: 13),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                              ),
                              onPressed: _submitting
                                  ? null
                                  : () async {
                                      setS(() => _submitting = true);
                                      try {
                                        final res = await HospitalApiService.post('/noi-tru/lich-truc', {
                                          'MaTaiKhoan': maTk,
                                          'MaKhoa': maKhoa,
                                          'ngay': DateFormat('yyyy-MM-dd').format(ngay),
                                          'MaCa': maCa,
                                          'loai_truc': loai,
                                        });
                                        if (res['success'] == true && ctx.mounted) {
                                          Navigator.pop(ctx, true);
                                        } else if (mounted) {
                                          AppNotificationService.showTopToast(
                                            context,
                                            title: 'Không thể phân công',
                                            message: res['message']?.toString() ?? 'Vui lòng thử lại.',
                                            type: TopToastType.urgent,
                                          );
                                        }
                                      } catch (e) {
                                        if (mounted) {
                                          AppNotificationService.showTopToast(
                                            context,
                                            title: 'Lỗi phân công',
                                            message: '$e',
                                            type: TopToastType.urgent,
                                          );
                                        }
                                      } finally {
                                        if (ctx.mounted) setS(() => _submitting = false);
                                      }
                                    },
                              child: Text(_submitting ? 'Đang lưu...' : 'Phân công trực'),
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
    );
    if (ok == true) {
      if (mounted) {
        AppNotificationService.showTopToast(
          context,
          title: 'Đã phân công ca trực',
          message: 'Lịch trực mới đã được cập nhật.',
          type: TopToastType.success,
        );
      }
      _loadAll();
    }
  }

  InputDecoration _fieldDeco(String label) => InputDecoration(
        labelText: label,
        filled: true,
        fillColor: const Color(0xFFF6F8FB),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: Color(0xFFDCE4EE)),
        ),
      );

  @override
  Widget build(BuildContext context) {
    final filtered = _filterType == 'all'
        ? _duties
        : _duties.where((d) {
            final confirmed = d['da_xac_nhan'] == true || d['da_xac_nhan'] == 1;
            return _filterType == 'confirmed' ? confirmed : !confirmed;
          }).toList();

    return Scaffold(
      backgroundColor: _bg,
      body: Column(
        children: [
          Container(
            decoration: const BoxDecoration(
              gradient: LinearGradient(
                colors: [_brandDark, _brandBlue, _brandTeal],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.vertical(bottom: Radius.circular(26)),
            ),
            child: SafeArea(
              bottom: false,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(8, 8, 12, 16),
                child: Row(
                  children: [
                    IconButton(
                      onPressed: () => Navigator.pop(context),
                      icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                    ),
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Phân công Lịch trực 24/7',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                          ),
                          Text(
                            'Theo dõi & điều phối ca trực toàn viện',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(color: Colors.white70, fontSize: 12),
                          ),
                        ],
                      ),
                    ),
                    IconButton(
                      onPressed: _loadAll,
                      icon: const Icon(Icons.refresh_rounded, color: Colors.white),
                    ),
                  ],
                ),
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 640),
                child: SizedBox(
                  width: double.infinity,
                  child: Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      _chip('Tất cả (${_duties.length})', 'all'),
                      _chip('Đã nhận ca', 'confirmed'),
                      _chip('Chờ xác nhận', 'pending'),
                    ],
                  ),
                ),
              ),
            ),
          ),
          Expanded(
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(maxWidth: 640),
                child: _loading
                    ? const Center(child: CircularProgressIndicator())
                    : RefreshIndicator(
                        onRefresh: _loadAll,
                        child: filtered.isEmpty
                            ? ListView(
                                physics: const AlwaysScrollableScrollPhysics(),
                                children: const [
                                  SizedBox(height: 60),
                                  MediCoreEmptyState(
                                    icon: Icons.nightlight_round,
                                    message: 'Chưa có phân công lịch trực nào.',
                                  ),
                                ],
                              )
                            : ListView.builder(
                                physics: const AlwaysScrollableScrollPhysics(),
                                padding: const EdgeInsets.fromLTRB(16, 8, 16, 88),
                                itemCount: filtered.length,
                                itemBuilder: (_, i) {
                                  final d = filtered[i];
                                  final confirmed = d['da_xac_nhan'] == true || d['da_xac_nhan'] == 1;
                                  return Container(
                                    margin: const EdgeInsets.only(bottom: 10),
                                    padding: const EdgeInsets.all(14),
                                    decoration: BoxDecoration(
                                      color: Colors.white,
                                      borderRadius: BorderRadius.circular(18),
                                      border: Border.all(color: const Color(0xFFE6ECF4)),
                                    ),
                                    child: Row(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Container(
                                          width: 42,
                                          height: 42,
                                          decoration: BoxDecoration(
                                            color: confirmed
                                                ? const Color(0xFFCCFBF1)
                                                : const Color(0xFFE6F0F8),
                                            borderRadius: BorderRadius.circular(12),
                                          ),
                                          child: Icon(
                                            confirmed ? Icons.verified_rounded : Icons.schedule_rounded,
                                            color: confirmed ? const Color(0xFF0F766E) : _brandBlue,
                                            size: 20,
                                          ),
                                        ),
                                        const SizedBox(width: 12),
                                        Expanded(
                                          child: Column(
                                            crossAxisAlignment: CrossAxisAlignment.start,
                                            children: [
                                              Text(
                                                '${d['ngay'] ?? ''} • ${d['email'] ?? d['sdt'] ?? 'Nhân sự'}',
                                                maxLines: 2,
                                                overflow: TextOverflow.ellipsis,
                                                style: const TextStyle(
                                                  color: _ink,
                                                  fontWeight: FontWeight.w800,
                                                  fontSize: 14,
                                                ),
                                              ),
                                              const SizedBox(height: 4),
                                              Text(
                                                '${d['TenCa'] ?? 'Ca #${d['MaCa']}'} • ${d['TenKhoa'] ?? 'Toàn viện'} • ${d['loai_truc'] ?? ''}',
                                                maxLines: 2,
                                                overflow: TextOverflow.ellipsis,
                                                style: const TextStyle(color: _muted, fontSize: 12.5),
                                              ),
                                              const SizedBox(height: 6),
                                              Wrap(
                                                spacing: 6,
                                                runSpacing: 4,
                                                children: [
                                                  MediCoreBadge(
                                                    text: (d['VaiTro'] ?? 'NV').toString(),
                                                    color: _brandBlue,
                                                  ),
                                                  MediCoreBadge(
                                                    text: confirmed ? 'Đã nhận ca' : 'Chờ xác nhận',
                                                    color: confirmed
                                                        ? const Color(0xFF0F766E)
                                                        : const Color(0xFFD97706),
                                                  ),
                                                ],
                                              ),
                                            ],
                                          ),
                                        ),
                                        IconButton(
                                          icon: const Icon(Icons.delete_outline_rounded, color: Color(0xFFDC2626)),
                                          onPressed: () async {
                                            await HospitalApiService.delete('/noi-tru/lich-truc/${d['id']}');
                                            _loadAll();
                                          },
                                        ),
                                      ],
                                    ),
                                  );
                                },
                              ),
                      ),
              ),
            ),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: _brandBlue,
        foregroundColor: Colors.white,
        onPressed: _openAssignSheet,
        icon: const Icon(Icons.add_rounded),
        label: const Text('Phân công trực', style: TextStyle(fontWeight: FontWeight.w700)),
      ),
    );
  }

  Widget _chip(String label, String key) {
    final selected = _filterType == key;
    return ChoiceChip(
      label: Text(label, style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: selected ? Colors.white : _ink)),
      selected: selected,
      selectedColor: _brandBlue,
      backgroundColor: Colors.white,
      side: BorderSide(color: selected ? Colors.transparent : const Color(0xFFDCE4EE)),
      onSelected: (_) => setState(() => _filterType = key),
    );
  }
}
