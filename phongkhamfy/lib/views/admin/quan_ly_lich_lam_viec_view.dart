import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:phongkhamfy/theme/app_theme.dart';
import '../../controllers/admin_controller.dart';
import '../../services/hospital_api_service.dart';
import '../../utils/loading_utils.dart';
import '../../widgets/loading_view.dart';

class QuanLyLichLamViecView extends StatefulWidget {
  const QuanLyLichLamViecView({super.key});

  @override
  State<QuanLyLichLamViecView> createState() => _QuanLyLichLamViecViewState();
}

class _QuanLyLichLamViecViewState extends State<QuanLyLichLamViecView> {
  final _adminController = AdminController();

  // State
  List<Map<String, dynamic>> _danhSachLichLamViec = [];
  List<Map<String, dynamic>> _danhSachLichLamViecFiltered = [];
  List<Map<String, dynamic>> _danhSachBacSi = [];
  List<Map<String, dynamic>> _danhSachCaKham = [];
  List<Map<String, dynamic>> _danhSachPhongKham = [];

  String _searchQuery = '';
  DateTime _filterNgay = DateTime.now();

  // Loading state cho lần load đầu tiên (khi mở view)
  bool _isLoading = true;

  // Form state
  DateTime _ngayChon = DateTime.now();
  int? _bacSiDuocChon;
  int? _caDuocChon;
  int? _phongDuocChon;
  bool _isEditing = false;
  int? _editingLichId;


  @override
  void initState() {
    super.initState();
    _loadData();
  }

  Future<void> _loadData() async {
    if (mounted) {
      setState(() => _isLoading = true);
    }

    try {
      final results = await Future.wait<dynamic>([
        _adminController.layDanhSachLichLamViec().catchError((e) {
          debugPrint('❌ [QL_LICH_LAM_VIEC] Lỗi tải lịch làm việc: $e');
          return <Map<String, dynamic>>[];
        }),
        _adminController.layDanhSachBacSi().catchError((e) {
          debugPrint('❌ [QL_LICH_LAM_VIEC] Lỗi tải bác sĩ: $e');
          return <Map<String, dynamic>>[];
        }),
        _adminController.layDanhSachCaKham().catchError((e) {
          debugPrint('❌ [QL_LICH_LAM_VIEC] Lỗi tải ca khám: $e');
          return <Map<String, dynamic>>[];
        }),
        _adminController.layDanhSachPhongKham().catchError((e) {
          debugPrint('❌ [QL_LICH_LAM_VIEC] Lỗi tải phòng khám: $e');
          return <Map<String, dynamic>>[];
        }),
      ]);

      if (!mounted) return;

      final danhSachLichLamViec = List<Map<String, dynamic>>.from(
        results[0] as List,
      );
      final danhSachBacSi = List<Map<String, dynamic>>.from(results[1] as List);
      final danhSachCaKham = List<Map<String, dynamic>>.from(results[2] as List);
      final danhSachPhongKham = List<Map<String, dynamic>>.from(
        results[3] as List,
      );

      setState(() {
        _danhSachLichLamViec = danhSachLichLamViec;
        _danhSachBacSi = danhSachBacSi;
        _danhSachCaKham = danhSachCaKham;
        _danhSachPhongKham = danhSachPhongKham;
        _applyFilters();
      });

      if (_danhSachLichLamViec.isEmpty &&
          _danhSachBacSi.isEmpty &&
          _danhSachCaKham.isEmpty &&
          _danhSachPhongKham.isEmpty) {
        _showSnackBar(
          'Không tải được dữ liệu lịch làm việc',
          isError: true,
        );
      }
    } catch (e) {
      if (!mounted) return;

      _showSnackBar('Lỗi tải dữ liệu: ${e.toString()}', isError: true);
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  void _applyFilters() {
    _danhSachLichLamViecFiltered = _danhSachLichLamViec.where((lich) {
      final matchSearch = (lich['TenBacSi'] ?? '').toLowerCase().contains(
        _searchQuery.toLowerCase(),
      );
      final matchDate =
          lich['Ngay'] == DateFormat('yyyy-MM-dd').format(_filterNgay);
      return matchSearch && matchDate;
    }).toList();
  }

  Future<void> _themLichLamViec() async {
    if (_bacSiDuocChon == null ||
        _caDuocChon == null ||
        _phongDuocChon == null) {
      _showSnackBar('Vui lòng chọn đầy đủ thông tin', isError: true);
      return;
    }

    LoadingUtils.showLoading(message: 'Đang tạo lịch làm việc...');
    final result = await _adminController.themLichLamViec(
      maBacSi: _bacSiDuocChon!,
      ngay: DateFormat('yyyy-MM-dd').format(_ngayChon),
      maCa: _caDuocChon!,
      maPhong: _phongDuocChon!,
    );
    LoadingUtils.hideLoading();

    if (mounted) {
      if (result['success']) {
        _showSnackBar('Thêm lịch làm việc thành công');
        Navigator.pop(context);
        _clearForm();
        await _loadData();
      } else {
        _showSnackBar(
          result['message'] ?? 'Thêm lịch làm việc thất bại',
          isError: true,
        );
      }
    }
  }

  Future<void> _xoaLichLamViec(int maLich) async {
    final confirmed =
        await showDialog<bool>(
          context: context,
          builder: (context) => AlertDialog(
            title: const Text('Xác nhận xóa'),
            content: const Text('Bạn có chắc muốn xóa lịch làm việc này?'),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(context, false),
                child: const Text('Hủy'),
              ),
              ElevatedButton(
                onPressed: () => Navigator.pop(context, true),
                style: ElevatedButton.styleFrom(backgroundColor: Colors.red),
                child: const Text('Xóa'),
              ),
            ],
          ),
        ) ??
        false;

    if (!confirmed) return;

    LoadingUtils.showLoading(message: 'Đang xóa lịch làm việc...');
    final result = await _adminController.xoaLichLamViec(maLich);
    LoadingUtils.hideLoading();

    if (mounted) {
      if (result['success']) {
        _showSnackBar('Xóa lịch làm việc thành công');
        await _loadData();
      } else {
        _showSnackBar(result['message'] ?? 'Xóa thất bại', isError: true);
      }
    }
  }

  Future<void> _capNhatLichLamViec() async {
    if (_editingLichId == null ||
        _bacSiDuocChon == null ||
        _caDuocChon == null ||
        _phongDuocChon == null) {
      _showSnackBar('Vui lòng chọn đầy đủ thông tin', isError: true);
      return;
    }

    LoadingUtils.showLoading(message: 'Đang cập nhật lịch làm việc...');
    final result = await _adminController.capNhatLichLamViec(
      maLichLamViec: _editingLichId!,
      maBacSi: _bacSiDuocChon,
      ngay: DateFormat('yyyy-MM-dd').format(_ngayChon),
      maCa: _caDuocChon,
      maPhong: _phongDuocChon,
    );
    LoadingUtils.hideLoading();

    if (mounted) {
      if (result['success']) {
        _showSnackBar('Cập nhật lịch làm việc thành công');
        Navigator.pop(context);
        _clearForm();
        await _loadData();
      } else {
        _showSnackBar(
          result['message'] ?? 'Cập nhật lịch làm việc thất bại',
          isError: true,
        );
      }
    }
  }

  Future<void> _saoChepTuanTruoc() async {
    final monday = _filterNgay.subtract(Duration(days: _filterNgay.weekday - 1));
    final prevMonday = monday.subtract(const Duration(days: 7));
    LoadingUtils.showLoading(message: 'Đang sao chép lịch từ tuần trước...');
    final res = await HospitalApiService.post('/admin/lich-lam-viec/sao-chep-tuan', {
      'tu_ngay_nguon': DateFormat('yyyy-MM-dd').format(prevMonday),
      'tu_ngay_dich': DateFormat('yyyy-MM-dd').format(monday),
    });
    LoadingUtils.hideLoading();
    if (!mounted) return;
    _showSnackBar(res['message']?.toString() ?? 'Đã sao chép tuần', isError: res['success'] != true);
    if (res['success'] == true) await _loadData();
  }

  Future<void> _doiBacSiThayThe(int maLich, int? currentBacSi) async {
    final others = _danhSachBacSi.where((b) => b['MaBacSi'] != currentBacSi).toList();
    if (others.isEmpty) {
      _showSnackBar('Không có bác sĩ khác để thay thế', isError: true);
      return;
    }
    int? chosen = others.first['MaBacSi'] as int?;
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: const Text('Đổi bác sĩ khám thay thế'),
          content: DropdownButtonFormField<int>(
            initialValue: chosen,
            decoration: const InputDecoration(labelText: 'Chọn bác sĩ thay thế (giữ nguyên lịch hẹn BN)'),
            items: others.map((b) => DropdownMenuItem<int>(
              value: b['MaBacSi'],
              child: Text(b['HoTen'] ?? '${b['ho']} ${b['ten']}'),
            )).toList(),
            onChanged: (v) => setS(() => chosen = v),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
            ElevatedButton(
              onPressed: () async {
                final res = await HospitalApiService.patch('/admin/lich-lam-viec/$maLich/doi-bac-si', {
                  'MaBacSi': chosen,
                  'ghi_chu': 'Đổi bác sĩ thay thế',
                });
                if (!ctx.mounted) return;
                _showSnackBar(res['message']?.toString() ?? 'Đã đổi bác sĩ', isError: res['success'] != true);
                if (res['success'] == true) Navigator.pop(ctx, true);
              },
              child: const Text('Xác nhận đổi'),
            ),
          ],
        ),
      ),
    );
    if (ok == true) await _loadData();
  }

  Future<void> _moDialogXepLichNhanh() async {
    if (_danhSachBacSi.isEmpty || _danhSachCaKham.isEmpty || _danhSachPhongKham.isEmpty) {
      _showSnackBar('Chưa có đủ dữ liệu Bác sĩ / Ca / Phòng khám', isError: true);
      return;
    }

    int? maBacSi = _danhSachBacSi.first['MaBacSi'] as int?;
    int? maPhong = _danhSachPhongKham.first['MaPhong'] as int?;
    DateTime tuNgay = _filterNgay;
    DateTime denNgay = _filterNgay.add(const Duration(days: 6));
    final selectedDays = <int>{1, 2, 3, 4, 5};
    final selectedShifts = _danhSachCaKham.map((c) => c['MaCa'] as int).toSet();
    const dayLabels = {1: 'T2', 2: 'T3', 3: 'T4', 4: 'T5', 5: 'T6', 6: 'T7', 7: 'CN'};

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: const Text('Xếp lịch nhanh (Tự tạo slot)'),
          content: SizedBox(
            width: 440,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  DropdownButtonFormField<int>(
                    initialValue: maBacSi,
                    decoration: const InputDecoration(labelText: 'Bác sĩ'),
                    items: _danhSachBacSi.map((b) => DropdownMenuItem<int>(
                      value: b['MaBacSi'],
                      child: Text(b['HoTen'] ?? '${b['ho']} ${b['ten']}'),
                    )).toList(),
                    onChanged: (v) => setS(() => maBacSi = v),
                  ),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<int>(
                    initialValue: maPhong,
                    decoration: const InputDecoration(labelText: 'Phòng khám'),
                    items: _danhSachPhongKham.map((p) => DropdownMenuItem<int>(
                      value: p['MaPhong'],
                      child: Text('${p['TenPhong']} (${p['Khu'] ?? ''})'),
                    )).toList(),
                    onChanged: (v) => setS(() => maPhong = v),
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          icon: const Icon(Icons.date_range, size: 16),
                          label: Text('Từ: ${DateFormat('dd/MM').format(tuNgay)}'),
                          onPressed: () async {
                            final d = await showDatePicker(
                              context: ctx,
                              initialDate: tuNgay,
                              firstDate: DateTime(2025),
                              lastDate: DateTime(2030),
                            );
                            if (d != null) setS(() => tuNgay = d);
                          },
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton.icon(
                          icon: const Icon(Icons.date_range, size: 16),
                          label: Text('Đến: ${DateFormat('dd/MM').format(denNgay)}'),
                          onPressed: () async {
                            final d = await showDatePicker(
                              context: ctx,
                              initialDate: denNgay.isBefore(tuNgay) ? tuNgay : denNgay,
                              firstDate: tuNgay,
                              lastDate: DateTime(2030),
                            );
                            if (d != null) setS(() => denNgay = d);
                          },
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  const Text('Chọn thứ làm việc:', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 6,
                    children: dayLabels.entries.map((e) {
                      final active = selectedDays.contains(e.key);
                      return FilterChip(
                        label: Text(e.value),
                        selected: active,
                        onSelected: (v) => setS(() {
                          if (v) {
                            selectedDays.add(e.key);
                          } else if (selectedDays.length > 1) {
                            selectedDays.remove(e.key);
                          }
                        }),
                      );
                    }).toList(),
                  ),
                  const SizedBox(height: 12),
                  const Text('Chọn ca khám:', style: TextStyle(fontWeight: FontWeight.w600, fontSize: 13)),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 6,
                    children: _danhSachCaKham.map((c) {
                      final id = c['MaCa'] as int;
                      final active = selectedShifts.contains(id);
                      return FilterChip(
                        label: Text(c['TenCa'] ?? 'Ca #$id'),
                        selected: active,
                        onSelected: (v) => setS(() {
                          if (v) {
                            selectedShifts.add(id);
                          } else if (selectedShifts.length > 1) {
                            selectedShifts.remove(id);
                          }
                        }),
                      );
                    }).toList(),
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
            ElevatedButton(
              onPressed: () async {
                LoadingUtils.showLoading(message: 'Đang xếp lịch & tạo slot...');
                final res = await HospitalApiService.post('/admin/lich-lam-viec/tao-nhanh', {
                  'MaBacSi': maBacSi,
                  'MaPhong': maPhong,
                  'tu_ngay': DateFormat('yyyy-MM-dd').format(tuNgay),
                  'den_ngay': DateFormat('yyyy-MM-dd').format(denNgay),
                  'thu_trong_tuan': selectedDays.toList(),
                  'ca_ids': selectedShifts.toList(),
                });
                LoadingUtils.hideLoading();
                if (!ctx.mounted) return;
                _showSnackBar(res['message']?.toString() ?? 'Đã xếp lịch', isError: res['success'] != true);
                if (res['success'] == true) Navigator.pop(ctx, true);
              },
              child: const Text('Xếp lịch ngay'),
            ),
          ],
        ),
      ),
    );
    if (ok == true) await _loadData();
  }

  Future<void> _khoaCaDotXuat(int maLich) async {
    final reasonCtrl = TextEditingController(text: 'Bác sĩ báo nghỉ đột xuất');
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Khóa ca đột xuất'),
        content: TextField(
          controller: reasonCtrl,
          decoration: const InputDecoration(labelText: 'Lý do khóa/hủy ca', border: OutlineInputBorder()),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: Colors.orange),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Xác nhận khóa ca'),
          ),
        ],
      ),
    );
    if (ok != true) return;
    LoadingUtils.showLoading(message: 'Đang khóa ca...');
    final res = await HospitalApiService.post('/admin/lich-lam-viec/$maLich/block', {
      'ghi_chu': reasonCtrl.text.trim().isEmpty ? 'Nghỉ đột xuất' : reasonCtrl.text.trim(),
    });
    LoadingUtils.hideLoading();
    if (!mounted) return;
    _showSnackBar(res['message']?.toString() ?? 'Đã khóa ca', isError: res['success'] != true);
    await _loadData();
  }

  void _dienFormChinhSua(Map<String, dynamic> lich) {
    _isEditing = true;
    _editingLichId = lich['MaLichLamViec'];
    _ngayChon = DateTime.parse(lich['Ngay']);
    _bacSiDuocChon = lich['MaBacSi'];
    _caDuocChon = lich['MaCa'];
    _phongDuocChon = lich['MaPhong'];
    _showFormDialog();
  }

  void _clearForm() {
    _bacSiDuocChon = null;
    _caDuocChon = null;
    _phongDuocChon = null;
    _ngayChon = DateTime.now();
    _isEditing = false;
    _editingLichId = null;
  }

  void _showSnackBar(String message, {bool isError = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        backgroundColor: isError ? Colors.red : AppColors.primary,
        duration: const Duration(seconds: 2),
      ),
    );
  }

  void _showFormDialog() {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (context) => StatefulBuilder(
        builder: (context, setDialogState) => Dialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          child: ConstrainedBox(
            constraints: BoxConstraints(
              maxHeight: MediaQuery.of(context).size.height * 0.8,
            ),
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
                          _isEditing
                              ? 'Chỉnh sửa lịch làm việc'
                              : 'Tạo lịch làm việc mới',
                          style: TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.bold,
                            color: AppColors.label,
                          ),
                        ),
                        IconButton(
                          onPressed: () => Navigator.pop(context),
                          icon: const Icon(Icons.close),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),
                    _buildDateField(
                      'Chọn ngày *',
                      _ngayChon,
                      (date) => setDialogState(() => _ngayChon = date),
                    ),
                    const SizedBox(height: 12),
                    _buildDropdownField(
                      'Chọn bác sĩ *',
                      _bacSiDuocChon,
                      _danhSachBacSi,
                      'MaBacSi',
                      (bacsi) =>
                          '${bacsi['ho']} ${bacsi['ten']} - ${bacsi['ChuyenKhoa']}',
                      (v) => setDialogState(() => _bacSiDuocChon = v),
                    ),
                    const SizedBox(height: 12),
                    _buildDropdownField(
                      'Chọn ca khám *',
                      _caDuocChon,
                      _danhSachCaKham,
                      'MaCa',
                      (ca) =>
                          '${ca['TenCa']} (${ca['GioBatDau']} - ${ca['GioKetThuc']})',
                      (v) => setDialogState(() => _caDuocChon = v),
                    ),
                    const SizedBox(height: 12),
                    _buildDropdownField(
                      'Chọn phòng khám *',
                      _phongDuocChon,
                      _danhSachPhongKham,
                      'MaPhong',
                      (phong) => '${phong['TenPhong']} - ${phong['Khu']}',
                      (v) => setDialogState(() => _phongDuocChon = v),
                    ),
                    const SizedBox(height: 24),
                    SizedBox(
                      width: double.infinity,
                      height: 50,
                      child: ElevatedButton.icon(
                        onPressed: _isEditing
                            ? _capNhatLichLamViec
                            : _themLichLamViec,
                        icon: Icon(_isEditing ? Icons.save : Icons.add),
                        label: Text(
                          _isEditing
                              ? 'Cập nhật lịch làm việc'
                              : 'Tạo lịch làm việc',
                          style: const TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.primary,
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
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

  Widget _buildDateField(
    String label,
    DateTime value,
    Function(DateTime) onChanged,
  ) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w600,
            color: AppColors.label,
          ),
        ),
        const SizedBox(height: 6),
        GestureDetector(
          onTap: () async {
            final now = DateTime.now();
            final today = DateTime(now.year, now.month, now.day);
            final first = value.isBefore(today) ? value : today;
            final picked = await showDatePicker(
              context: context,
              initialDate: value,
              firstDate: first,
              lastDate: today.add(const Duration(days: 365)),
            );
            if (picked != null) onChanged(picked);
          },
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            decoration: BoxDecoration(
              border: Border.all(color: AppColors.primary.withValues(alpha: 0.3)),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              children: [
                Icon(Icons.calendar_today, color: AppColors.primary, size: 20),
                const SizedBox(width: 12),
                Text(
                  DateFormat('dd/MM/yyyy').format(value),
                  style: TextStyle(
                    fontSize: 14,
                    color: AppColors.label,
                    fontWeight: FontWeight.w500,
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildDropdownField(
    String label,
    int? value,
    List<Map<String, dynamic>> items,
    String idKey,
    Function(Map<String, dynamic>) displayText,
    Function(int?) onChanged,
  ) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w600,
            color: AppColors.label,
          ),
        ),
        const SizedBox(height: 6),
        DropdownButtonFormField<int>(
          initialValue: value,
          decoration: InputDecoration(
            border: OutlineInputBorder(
              borderRadius: BorderRadius.circular(12),
              borderSide: BorderSide(color: AppColors.primary.withValues(alpha: 0.3)),
            ),
            contentPadding: const EdgeInsets.symmetric(
              horizontal: 16,
              vertical: 12,
            ),
          ),
          items: items
              .map(
                (item) => DropdownMenuItem<int>(
                  value: item[idKey] as int,
                  child: Text(
                    displayText(item).toString(),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              )
              .toList(),
          onChanged: onChanged,
          menuMaxHeight: 300,
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: iosAppBar(
        title: 'Lịch Làm Việc (Theo Tuần)',
        actions: [
          TextButton.icon(
            onPressed: _saoChepTuanTruoc,
            icon: const Icon(Icons.copy_all_rounded, size: 18),
            label: const Text('Chép tuần trước'),
          ),
        ],
      ),
      body: Column(
        children: [
          // Dải chọn nhanh 7 ngày trong tuần
          Builder(builder: (_) {
            final monday = _filterNgay.subtract(Duration(days: _filterNgay.weekday - 1));
            const labels = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
            return Container(
              color: AppColors.surface,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              child: Row(
                children: [
                  IconButton(
                    icon: const Icon(Icons.chevron_left),
                    onPressed: () => setState(() {
                      _filterNgay = _filterNgay.subtract(const Duration(days: 7));
                      _applyFilters();
                    }),
                  ),
                  Expanded(
                    child: SingleChildScrollView(
                      scrollDirection: Axis.horizontal,
                      child: Row(
                        children: List.generate(7, (idx) {
                          final d = monday.add(Duration(days: idx));
                          final selected = DateFormat('yyyy-MM-dd').format(d) == DateFormat('yyyy-MM-dd').format(_filterNgay);
                          return Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 3),
                            child: ChoiceChip(
                              label: Text('${labels[idx]} ${d.day}/${d.month}'),
                              selected: selected,
                              onSelected: (_) => setState(() {
                                _filterNgay = d;
                                _applyFilters();
                              }),
                            ),
                          );
                        }),
                      ),
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.chevron_right),
                    onPressed: () => setState(() {
                      _filterNgay = _filterNgay.add(const Duration(days: 7));
                      _applyFilters();
                    }),
                  ),
                ],
              ),
            );
          }),
          // Search & Filter
          Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              children: [
                TextField(
                  onChanged: (value) {
                    _searchQuery = value;
                    _applyFilters();
                    setState(() {});
                  },
                  decoration: InputDecoration(
                    hintText: 'Tìm kiếm bác sĩ...',
                    prefixIcon: Icon(Icons.search, color: AppColors.primary),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: BorderSide(
                        color: AppColors.primary.withValues(alpha: 0.3),
                      ),
                    ),
                    contentPadding: const EdgeInsets.symmetric(
                      horizontal: 16,
                      vertical: 12,
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                GestureDetector(
                  onTap: () async {
                    final picked = await showDatePicker(
                      context: context,
                      initialDate: _filterNgay,
                      firstDate: DateTime(2020),
                      lastDate: DateTime.now().add(
                        const Duration(days: 365),
                      ),
                    );
                    if (picked != null) {
                      _filterNgay = picked;
                      _applyFilters();
                      setState(() {});
                    }
                  },
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 16,
                      vertical: 12,
                    ),
                    decoration: BoxDecoration(
                      border: Border.all(
                        color: AppColors.primary.withValues(alpha: 0.3),
                      ),
                      borderRadius: BorderRadius.circular(12),
                      color: AppColors.primary.withValues(alpha: 0.05),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          Icons.calendar_today,
                          color: AppColors.primary,
                          size: 20,
                        ),
                        const SizedBox(width: 12),
                        Text(
                          'Lọc theo ngày: ${DateFormat('dd/MM/yyyy').format(_filterNgay)}',
                          style: TextStyle(
                            fontSize: 14,
                            color: AppColors.label,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          // List
          Expanded(
            child: _isLoading
                ? const LoadingView(
                    message: 'Đang tải lịch làm việc...',
                    isOverlay: false,
                  )
                : _danhSachLichLamViecFiltered.isEmpty
                ? Center(
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(
                          Icons.calendar_today,
                          size: 64,
                          color: AppColors.subLabel.withValues(alpha: 0.3),
                        ),
                        const SizedBox(height: 16),
                        Text(
                          'Không tìm thấy lịch làm việc',
                          style: TextStyle(
                            fontSize: 16,
                            color: AppColors.subLabel,
                          ),
                        ),
                      ],
                    ),
                  )
                : RefreshIndicator(
                    onRefresh: _loadData,
                    color: AppColors.primary,
                    child: ListView.builder(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 8,
                      ),
                      itemCount: _danhSachLichLamViecFiltered.length,
                      itemBuilder: (context, index) {
                        final lich = _danhSachLichLamViecFiltered[index];
                        return _buildLichLamViecCard(lich);
                      },
                    ),
                  ),
          ),
        ],
      ),
      floatingActionButton: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          FloatingActionButton.small(
            heroTag: 'add_single_btn',
            onPressed: () {
              _clearForm();
              _showFormDialog();
            },
            backgroundColor: Colors.teal,
            tooltip: 'Xếp 1 buổi lẻ',
            child: const Icon(Icons.add),
          ),
          const SizedBox(height: 10),
          FloatingActionButton.extended(
            heroTag: 'add_bulk_btn',
            onPressed: _moDialogXepLichNhanh,
            backgroundColor: AppColors.info,
            icon: const Icon(Icons.auto_awesome),
            label: const Text('Xếp lịch nhanh'),
          ),
        ],
      ),
    );
  }

  Widget _buildLichLamViecCard(Map<String, dynamic> lich) {
    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
      child: Container(
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(16),
          color: AppColors.surface,
        ),
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: AppColors.primary.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(
                      Icons.calendar_today,
                      color: AppColors.primary,
                      size: 24,
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'BS. ${lich['TenBacSi'] ?? 'N/A'}',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                            color: AppColors.label,
                          ),
                        ),
                        Text(
                          lich['ChuyenKhoa'] ?? '',
                          style: TextStyle(
                            fontSize: 12,
                            color: AppColors.subLabel,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ],
                    ),
                  ),
                  PopupMenuButton(
                    itemBuilder: (context) => [
                      PopupMenuItem(
                        child: const Row(
                          children: [
                            Icon(Icons.swap_horiz, size: 18, color: Colors.blue),
                            SizedBox(width: 8),
                            Text('Đổi bác sĩ thay thế'),
                          ],
                        ),
                        onTap: () => _doiBacSiThayThe(lich['MaLichLamViec'], lich['MaBacSi']),
                      ),
                      PopupMenuItem(
                        child: const Row(
                          children: [
                            Icon(Icons.block, size: 18, color: Colors.orange),
                            SizedBox(width: 8),
                            Text('Khóa ca đột xuất', style: TextStyle(color: Colors.orange)),
                          ],
                        ),
                        onTap: () => _khoaCaDotXuat(lich['MaLichLamViec']),
                      ),
                      PopupMenuItem(
                        child: const Row(
                          children: [
                            Icon(Icons.edit, size: 18),
                            SizedBox(width: 8),
                            Text('Chỉnh sửa'),
                          ],
                        ),
                        onTap: () => _dienFormChinhSua(lich),
                      ),
                      PopupMenuItem(
                        child: const Row(
                          children: [
                            Icon(Icons.delete, size: 18, color: Colors.red),
                            SizedBox(width: 8),
                            Text('Xóa', style: TextStyle(color: Colors.red)),
                          ],
                        ),
                        onTap: () =>
                            _xoaLichLamViec(lich['MaLichLamViec']),
                      ),
                    ],
                  ),
                ],
              ),
              const Divider(height: 16),
              Wrap(
                spacing: 16,
                runSpacing: 8,
                children: [
                  _buildInfoChip(
                    Icons.calendar_month,
                    'Ngày',
                    lich['Ngay'] ?? 'N/A',
                  ),
                  _buildInfoChip(
                    Icons.access_time,
                    'Ca',
                    lich['TenCa'] ?? 'N/A',
                  ),
                  _buildInfoChip(
                    Icons.location_on,
                    'Phòng',
                    lich['TenPhong'] ?? 'N/A',
                  ),
                  _buildInfoChip(Icons.domain, 'Khu', lich['Khu'] ?? 'N/A'),
                  _buildInfoChip(
                    Icons.schedule,
                    'Giờ',
                    '${lich['GioBatDau']} - ${lich['GioKetThuc']}',
                  ),
                  _buildInfoChip(
                    Icons.people_outline,
                    'Đã đặt',
                    '${lich['da_dat'] ?? 0}/${lich['tong_slot'] ?? lich['SoLuongToiDa'] ?? 0} slot',
                  ),
                  _buildInfoChip(
                    lich['trang_thai'] == 'da_huy' ? Icons.block : Icons.check_circle_outline,
                    'Trạng thái',
                    lich['trang_thai'] == 'da_huy' ? 'Đã khóa' : 'Hoạt động',
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildInfoChip(IconData icon, String label, String value) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      decoration: BoxDecoration(
        color: AppColors.primary.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 14, color: AppColors.primary),
          const SizedBox(width: 6),
          Text(
            value,
            style: TextStyle(
              fontSize: 12,
              color: AppColors.label,
              fontWeight: FontWeight.w500,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }
}