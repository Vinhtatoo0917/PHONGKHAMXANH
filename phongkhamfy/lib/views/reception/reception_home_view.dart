import 'dart:async';
import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import '../../config/api_config.dart';
import '../../services/hospital_api_service.dart';
import '../../services/hospital_print_service.dart';
import '../../theme/app_theme.dart';
import '../../widgets/medicore_ui.dart';
import '../../widgets/qr_camera_scanner_dialog.dart';
import '../../widgets/staff_hr_sheet.dart';
import '../auth/login_view.dart';
import '../hospital/hospital_modules.dart';

class ReceptionHomeView extends StatefulWidget {
  const ReceptionHomeView({super.key});

  @override
  State<ReceptionHomeView> createState() => _ReceptionHomeViewState();
}

class _ReceptionHomeViewState extends State<ReceptionHomeView> {
  bool _loading = true;
  bool _lookingUp = false;
  List<Map<String, dynamic>> _todayList = [];
  List<Map<String, dynamic>> _notifications = [];
  int _knownMaxNotifId = 0;
  bool _notifInitialized = false;
  final _lookupCtrl = TextEditingController();
  final _searchCtrl = TextEditingController();
  String _filter = 'all'; // all | waiting | checked_in | examining | completed | priority
  String _selectedDate = DateTime.now().toIso8601String().substring(0, 10);
  int? _selectedDoctorId;
  Timer? _rtTimer;

  @override
  void initState() {
    super.initState();
    _loadToday();
    _rtTimer = Timer.periodic(
      const Duration(seconds: 12),
      (_) => _loadToday(silent: true),
    );
  }

  @override
  void dispose() {
    _rtTimer?.cancel();
    _lookupCtrl.dispose();
    _searchCtrl.dispose();
    super.dispose();
  }

  String _statusLabel(String? st, bool checkedIn) {
    switch (st) {
      case 'pending':
        return 'Chờ xác nhận';
      case 'confirmed':
        return checkedIn ? 'Đã tiếp nhận • Chờ khám' : 'Đã cấp STT • Chờ khám';
      case 'examining':
        return 'Đang khám';
      case 'cho_ket_qua_xn':
        return 'Chờ kết quả CLS';
      case 'completed':
        return 'Hoàn thành';
      case 'vang_mat':
        return 'Vắng mặt';
      case 'no-show':
        return 'Không đến';
      case 'cancelled':
        return 'Đã hủy';
      default:
        return st ?? '';
    }
  }

  Color _statusColor(String? st, bool checkedIn) {
    switch (st) {
      case 'confirmed':
        return checkedIn ? AppColors.success : AppColors.warning;
      case 'examining':
        return Colors.blue;
      case 'cho_ket_qua_xn':
        return Colors.deepPurple;
      case 'completed':
        return Colors.teal;
      case 'vang_mat':
      case 'no-show':
      case 'cancelled':
        return AppColors.danger;
      default:
        return AppColors.subLabel;
    }
  }

  Future<void> _lookupAndOpenCheckIn() async {
    final q = _lookupCtrl.text.trim();
    if (q.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Vui lòng nhập SĐT, CCCD hoặc Mã lịch khám để tìm kiếm.'),
        ),
      );
      return;
    }
    setState(() => _lookingUp = true);
    try {
      final res = await HospitalApiService.get(
        '/le-tan/tra-cuu-check-in?q=${Uri.encodeComponent(q)}',
      );
      if (!mounted) return;
      setState(() => _lookingUp = false);
      final list = List<Map<String, dynamic>>.from(res['data'] ?? []);
      if (list.isEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Không tìm thấy lịch đặt phù hợp với "$q"'),
            backgroundColor: AppColors.warning,
          ),
        );
        return;
      }
      await _openLookupCheckInDialog(list);
    } catch (e) {
      if (!mounted) return;
      setState(() => _lookingUp = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Lỗi tra cứu lịch đặt: $e'), backgroundColor: AppColors.danger),
      );
    }
  }

  Future<void> _openLookupCheckInDialog(List<Map<String, dynamic>> matches) async {
    Map<String, dynamic> selected = matches.first;
    bool usePriority = selected['la_uu_tien'] == 1 || selected['la_uu_tien'] == true;
    String? priorityType = selected['doi_tuong_uu_tien']?.toString() ??
        selected['goi_y_uu_tien']?.toString();
    const priorityOptions = [
      'Người cao tuổi',
      'Phụ nữ mang thai',
      'Trẻ em (< 6 tuổi)',
      'Người khuyết tật',
      'Thương binh / Chính sách',
    ];
    if (priorityType == null || !priorityOptions.contains(priorityType)) {
      if (priorityType != null && priorityType.contains('80')) {
        priorityType = 'Người cao tuổi';
      } else if (priorityType != null && priorityType.contains('6')) {
        priorityType = 'Trẻ em (< 6 tuổi)';
      } else {
        priorityType = priorityOptions.first;
      }
    }
    bool submitting = false;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) {
          final checkedIn = selected['ThoiDiemCheckIn'] != null;
          final isToday = selected['is_today'] == true ||
              selected['Ngay']?.toString().substring(0, 10) ==
                  DateTime.now().toIso8601String().substring(0, 10);
          final hasBhyt = (selected['BHYT']?.toString() ?? '').isNotEmpty;
          final hasReferral = selected['co_giay_chuyen_tuyen'] == true;

          return AlertDialog(
            title: const Row(
              children: [
                Icon(Icons.fact_check_rounded, color: Colors.indigo),
                SizedBox(width: 8),
                Expanded(child: Text('Đối chiếu lịch đặt & Check-in')),
              ],
            ),
            content: SizedBox(
              width: 500,
              child: SingleChildScrollView(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    if (matches.length > 1) ...[
                      DropdownButtonFormField<int>(
                        initialValue: selected['MaLichKham'] as int?,
                        isExpanded: true,
                        decoration: InputDecoration(
                          labelText: 'Tìm thấy ${matches.length} lịch đặt — Chọn lịch cần check-in',
                          border: const OutlineInputBorder(),
                          isDense: true,
                        ),
                        items: matches.map((m) {
                          final ng = m['Ngay']?.toString().substring(0, 10) ?? '';
                          return DropdownMenuItem<int>(
                            value: m['MaLichKham'] as int?,
                            child: Text(
                              '#${m['MaLichKham']} • ${m['TenBenhNhan']} ($ng ${m['TenCa'] ?? ''}) - BS. ${m['TenBacSi']}',
                              overflow: TextOverflow.ellipsis,
                            ),
                          );
                        }).toList(),
                        onChanged: (id) {
                          final found = matches.firstWhere((e) => e['MaLichKham'] == id);
                          setDlg(() {
                            selected = found;
                            usePriority = found['la_uu_tien'] == 1 || found['la_uu_tien'] == true;
                          });
                        },
                      ),
                      const SizedBox(height: 12),
                    ],
                    if (!isToday)
                      Container(
                        width: double.infinity,
                        margin: const EdgeInsets.only(bottom: 10),
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: Colors.orange.shade50,
                          border: Border.all(color: Colors.orange.shade300),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Row(
                          children: [
                            const Icon(Icons.warning_amber_rounded, color: Colors.deepOrange),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                'Lịch khám này thuộc ngày ${selected['Ngay'] ?? ''}, không phải hôm nay. Vui lòng đổi lịch sang hôm nay nếu bệnh nhân muốn khám ngay.',
                                style: const TextStyle(fontSize: 12.5, color: Colors.deepOrange),
                              ),
                            ),
                          ],
                        ),
                      ),
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: Colors.indigo.withValues(alpha: 0.05),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: Colors.indigo.withValues(alpha: 0.2)),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  '${selected['TenBenhNhan'] ?? 'Bệnh nhân'}',
                                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                                ),
                              ),
                              MediCoreBadge(
                                text: _statusLabel(selected['TrangThai']?.toString(), checkedIn),
                                color: _statusColor(selected['TrangThai']?.toString(), checkedIn),
                              ),
                            ],
                          ),
                          const SizedBox(height: 6),
                          _infoLine('SĐT / CCCD', '${selected['sdt'] ?? 'Chưa có'} • CCCD: ${selected['cccd'] ?? 'Chưa có'}'),
                          _infoLine('Ngày sinh / GT', '${selected['ngaysinh'] ?? '-'} • ${selected['gioitinh'] ?? '-'}'),
                          _infoLine(
                            'BHYT',
                            hasBhyt
                                ? '${selected['BHYT']} (${selected['MucHuongBHYT'] ?? 80}% • ${selected['NoiDangKyKCB'] ?? 'Chưa rõ ĐKKCB'})${hasReferral ? ' • Có giấy chuyển tuyến' : ''}'
                                : 'Không có BHYT (Khám dịch vụ)',
                          ),
                          const Divider(height: 14),
                          _infoLine('Mã lịch khám', '#${selected['MaLichKham']}'),
                          _infoLine('Bác sĩ / Khoa', 'BS. ${selected['TenBacSi'] ?? '-'} (${selected['ChuyenKhoa'] ?? '-'})'),
                          _infoLine('Phòng / Ca khám', '${selected['TenPhong'] ?? 'Chờ xếp phòng'} • ${selected['TenCa'] ?? '-'} (${selected['Ngay'] ?? ''})'),
                          _infoLine('Lý do khám', '${selected['ly_do_kham'] ?? 'Chưa ghi nhận'}'),
                          _infoLine(
                            'Thanh toán / Cọc',
                            '${selected['TrangThaiThanhToan'] == 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán'}${selected['trang_thai_coc'] == 'da_thu' ? ' • Đã cọc ${selected['tien_coc'] ?? 0}đ' : ''}',
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 10),
                    if (!checkedIn) ...[
                      SwitchListTile(
                        contentPadding: EdgeInsets.zero,
                        title: const Text('Gắn đối tượng ưu tiên khi check-in'),
                        subtitle: selected['goi_y_uu_tien'] != null
                            ? Text('Gợi ý hệ thống: ${selected['goi_y_uu_tien']}', style: const TextStyle(color: Colors.deepOrange))
                            : null,
                        value: usePriority,
                        onChanged: (v) => setDlg(() => usePriority = v),
                      ),
                      if (usePriority)
                        DropdownButtonFormField<String>(
                          initialValue: priorityType,
                          decoration: const InputDecoration(
                            labelText: 'Loại đối tượng ưu tiên',
                            border: OutlineInputBorder(),
                            isDense: true,
                          ),
                          items: priorityOptions
                              .map((o) => DropdownMenuItem(value: o, child: Text(o)))
                              .toList(),
                          onChanged: (v) => setDlg(() => priorityType = v),
                        ),
                    ] else
                      Container(
                        width: double.infinity,
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: Colors.green.shade50,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          'Bệnh nhân đã tiếp nhận lúc ${selected['ThoiDiemCheckIn']} • STT #${selected['SoThuTu'] ?? '-'}',
                          style: const TextStyle(fontWeight: FontWeight.w600, color: Colors.green),
                        ),
                      ),
                  ],
                ),
              ),
            ),
            actions: [
              TextButton(
                onPressed: submitting ? null : () => Navigator.pop(ctx),
                child: const Text('Đóng'),
              ),
              if (!isToday && !checkedIn)
                OutlinedButton(
                  onPressed: submitting
                      ? null
                      : () async {
                          Navigator.pop(ctx);
                          await _openRescheduleDialog(selected);
                        },
                  child: const Text('Đổi lịch sang hôm nay'),
                ),
              if (checkedIn && HospitalPrintService.canPrint)
                OutlinedButton.icon(
                  onPressed: () => _printSttTicket(selected),
                  icon: const Icon(Icons.print_rounded, size: 16),
                  label: const Text('In phiếu STT'),
                ),
              if (!checkedIn)
                FilledButton.icon(
                  onPressed: submitting
                      ? null
                      : () async {
                          setDlg(() => submitting = true);
                          try {
                            final res = await HospitalApiService.post(
                              '/admin/lich-kham/${selected['MaLichKham']}/check-in',
                              {
                                if (usePriority && priorityType != null)
                                  'doi_tuong_uu_tien': priorityType,
                              },
                            );
                            if (!ctx.mounted) return;
                            Navigator.pop(ctx);
                            if (!mounted) return;
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(
                                content: Text(res['message']?.toString() ?? 'Tiếp nhận thành công'),
                                backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
                              ),
                            );
                            _lookupCtrl.clear();
                            _loadToday();
                            if (res['success'] == true && res['data'] is Map) {
                              final merged = Map<String, dynamic>.from(selected)
                                ..addAll(Map<String, dynamic>.from(res['data'] as Map));
                              if (HospitalPrintService.canPrint) {
                                _printSttTicket(merged);
                              }
                            }
                          } catch (e) {
                            if (ctx.mounted) setDlg(() => submitting = false);
                            if (mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text('Lỗi tiếp nhận: $e'), backgroundColor: AppColors.danger),
                              );
                            }
                          }
                        },
                  icon: const Icon(Icons.how_to_reg_rounded, size: 18),
                  label: Text(submitting ? 'Đang xử lý...' : 'Xác nhận tiếp nhận'),
                ),
            ],
          );
        },
      ),
    );
  }

  Widget _infoLine(String label, String value) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 3),
      child: RichText(
        text: TextSpan(
          style: const TextStyle(fontSize: 13, color: Colors.black87),
          children: [
            TextSpan(text: '$label: ', style: const TextStyle(fontWeight: FontWeight.w600, color: Colors.black54)),
            TextSpan(text: value),
          ],
        ),
      ),
    );
  }

  List<List<String>> _buildJourneyRows(Map<String, dynamic> item) {
    final raw = item['lo_trinh_kham'];
    if (raw is List && raw.isNotEmpty) {
      return raw.map((e) {
        final m = Map<String, dynamic>.from(e as Map);
        return [
          'Bước ${m['buoc'] ?? ''}',
          m['dia_diem']?.toString() ?? '',
          m['noi_dung']?.toString() ?? '',
        ];
      }).toList();
    }
    final phong = item['TenPhong']?.toString() ?? 'Phòng khám theo phân công';
    final bs = item['TenBacSi']?.toString() ?? '';
    final stt = item['SoThuTu']?.toString() ?? '-';
    final maSo = item['ma_so_kham']?.toString() ?? 'Theo hồ sơ BN';
    final isBhyt = (item['BHYT']?.toString() ?? '').isNotEmpty || item['hinh_thuc_kham'] == 'bhyt';
    return [
      ['Bước 1', 'Quầy Lễ tân', 'Nhận Sổ khám bệnh ($maSo) & Phiếu STT #$stt'],
      ['Bước 2', 'Bàn Điều dưỡng / Sinh hiệu', 'Đo huyết áp, nhiệt độ, mạch, SpO2 trước khi vào khám'],
      ['Bước 3', phong, 'Chờ gọi số #$stt và vào khám với BS. $bs'],
      ['Bước 4', 'Khu Cận lâm sàng (nếu có)', 'Thực hiện Xét nghiệm / Siêu âm / X-Quang theo chỉ định rồi quay lại $phong'],
      ['Bước 5', 'Quầy Thu ngân', isBhyt ? 'Đối chiếu thẻ BHYT & thanh toán đồng chi trả (nếu có)' : 'Thanh toán viện phí / dịch vụ & nhận biên lai'],
      ['Bước 6', 'Quầy Dược', 'Nộp toa thuốc để nhận thuốc và nghe hướng dẫn sử dụng'],
    ];
  }

  Future<void> _printSttTicket(Map<String, dynamic> item) async {
    final checkedIn = item['ThoiDiemCheckIn'] != null;
    final isPriority = item['la_uu_tien'] == 1 || item['la_uu_tien'] == true;
    final journeyRows = _buildJourneyRows(item);
    final fields = <(String, String)>[
      ('Số thứ tự', '#${item['SoThuTu'] ?? '-'}'),
      ('Mã lịch khám', '#${item['MaLichKham'] ?? ''}'),
      if ((item['ma_so_kham']?.toString() ?? '').isNotEmpty)
        ('Mã Sổ khám bệnh', item['ma_so_kham'].toString()),
      ('Họ tên bệnh nhân', item['TenBenhNhan']?.toString() ?? ''),
      ('Số điện thoại', item['sdt']?.toString() ?? '-'),
      ('Phòng khám cần đến', item['TenPhong']?.toString() ?? 'Chờ phân phòng'),
      ('Bác sĩ khám', 'BS. ${item['TenBacSi'] ?? ''}'),
      ('Ca khám', '${item['TenCa'] ?? ''} ${item['gio_bat_dau'] != null ? '(${item['gio_bat_dau']})' : ''}'),
      if ((item['TenDichVu']?.toString() ?? '').isNotEmpty)
        ('Dịch vụ đăng ký', item['TenDichVu'].toString()),
      ('Đối tượng', isPriority ? '${item['doi_tuong_uu_tien'] ?? 'Ưu tiên'}' : 'Thường'),
      ('BHYT', (item['BHYT']?.toString() ?? '').isNotEmpty ? item['BHYT'].toString() : 'Không (Dịch vụ)'),
      ('Trạng thái', checkedIn ? 'Đã tiếp nhận (${item['ThoiDiemCheckIn']})' : 'Đã cấp STT trực tiếp'),
    ];
    const footer = 'Vui lòng đi theo đúng lộ trình 6 bước trên. Giữ phiếu này đến khi hoàn tất nhận thuốc.';

    if (HospitalPrintService.canPrint) {
      await HospitalPrintService.printDocument(
        context,
        title: 'Phiếu Tiếp Nhận, STT & Lộ Trình Khám Bệnh',
        fields: fields,
        listHeader: const ['Bước', 'Địa điểm / Phòng', 'Việc cần làm'],
        listRows: journeyRows,
        footerNote: footer,
      );
      return;
    }

    if (!mounted) return;
    await showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Row(
          children: [
            Icon(Icons.print_rounded, color: Colors.indigo),
            SizedBox(width: 8),
            Expanded(child: Text('Phiếu Tiếp Nhận & Lộ Trình Khám')),
          ],
        ),
        content: SizedBox(
          width: 480,
          child: SingleChildScrollView(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                ...fields.map((f) => _infoLine(f.$1, f.$2)),
                const Divider(height: 16),
                const Text('LỘ TRÌNH HOÀN THÀNH VIỆC KHÁM', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
                const SizedBox(height: 8),
                ...journeyRows.map(
                  (r) => Padding(
                    padding: const EdgeInsets.only(bottom: 6),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(color: Colors.indigo.shade50, borderRadius: BorderRadius.circular(4)),
                          child: Text(r[0], style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold, color: Colors.indigo)),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: RichText(
                            text: TextSpan(
                              style: const TextStyle(fontSize: 12.5, color: Colors.black87),
                              children: [
                                TextSpan(text: '${r[1]}: ', style: const TextStyle(fontWeight: FontWeight.bold)),
                                TextSpan(text: r[2]),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 6),
                Text(footer, style: const TextStyle(fontSize: 11.5, color: Colors.black54, fontStyle: FontStyle.italic)),
              ],
            ),
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Đóng')),
        ],
      ),
    );
  }

  Future<void> _openCreatePatientDialog() async {
    final createdSdt = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (_) => const _CreatePatientDialog(),
    );
    if (createdSdt != null && createdSdt.isNotEmpty && mounted) {
      _openWalkInDialog(initialQuery: createdSdt);
    }
  }

  Future<void> _openEditIdentityDialog() async {
    final qCtrl = TextEditingController();
    List<Map<String, dynamic>> patients = [];
    Map<String, dynamic>? selected;
    final hoCtrl = TextEditingController();
    final tenCtrl = TextEditingController();
    final cccdCtrl = TextEditingController();
    final ngaySinhCtrl = TextEditingController();
    final lyDoCtrl = TextEditingController();
    String gioiTinh = 'Nam';
    bool saving = false;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Đối chiếu & Sửa định danh (CCCD)'),
          content: SizedBox(
            width: 440,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: qCtrl,
                          decoration: const InputDecoration(
                            labelText: 'Tìm BN (SĐT / CCCD / Tên)',
                          ),
                        ),
                      ),
                      IconButton(
                        icon: const Icon(Icons.search),
                        onPressed: () async {
                          try {
                            final r = await HospitalApiService.get(
                              '/le-tan/benh-nhan?q=${Uri.encodeComponent(qCtrl.text.trim())}',
                            );
                            if (!ctx.mounted) return;
                            final list = List<Map<String, dynamic>>.from(r['data'] ?? []);
                            setDlg(() {
                              patients = list;
                              if (list.isNotEmpty) {
                                selected = list.first;
                                hoCtrl.text = selected!['ho']?.toString() ?? '';
                                tenCtrl.text = selected!['ten']?.toString() ?? '';
                                cccdCtrl.text = selected!['cccd']?.toString() ?? '';
                                ngaySinhCtrl.text = selected!['ngaysinh']?.toString() ?? '';
                                final gt = selected!['gioitinh']?.toString() ?? 'Nam';
                                gioiTinh = ['Nam', 'Nữ', 'Khác'].contains(gt) ? gt : 'Nam';
                              }
                            });
                          } catch (_) {}
                        },
                      ),
                    ],
                  ),
                  if (patients.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    DropdownButtonFormField<int>(
                      initialValue: selected?['MaBenhNhan'] as int?,
                      isExpanded: true,
                      decoration: const InputDecoration(labelText: 'Chọn bệnh nhân'),
                      items: patients
                          .map(
                            (p) => DropdownMenuItem<int>(
                              value: p['MaBenhNhan'] as int?,
                              child: Text('#${p['MaBenhNhan']} - ${p['HoTen']} (${p['cccd'] ?? 'Chưa có CCCD'})'),
                            ),
                          )
                          .toList(),
                      onChanged: (id) {
                        final match = patients.firstWhere((e) => e['MaBenhNhan'] == id);
                        setDlg(() {
                          selected = match;
                          hoCtrl.text = match['ho']?.toString() ?? '';
                          tenCtrl.text = match['ten']?.toString() ?? '';
                          cccdCtrl.text = match['cccd']?.toString() ?? '';
                          ngaySinhCtrl.text = match['ngaysinh']?.toString() ?? '';
                          final gt = match['gioitinh']?.toString() ?? 'Nam';
                          gioiTinh = ['Nam', 'Nữ', 'Khác'].contains(gt) ? gt : 'Nam';
                        });
                      },
                    ),
                  ],
                  if (selected != null) ...[
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: hoCtrl,
                            decoration: const InputDecoration(labelText: 'Họ *'),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: TextField(
                            controller: tenCtrl,
                            decoration: const InputDecoration(labelText: 'Tên *'),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: cccdCtrl,
                      decoration: const InputDecoration(labelText: 'Số CCCD *'),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: ngaySinhCtrl,
                            decoration: const InputDecoration(labelText: 'Ngày sinh (YYYY-MM-DD)'),
                          ),
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: DropdownButtonFormField<String>(
                            initialValue: gioiTinh,
                            decoration: const InputDecoration(labelText: 'Giới tính'),
                            items: const [
                              DropdownMenuItem(value: 'Nam', child: Text('Nam')),
                              DropdownMenuItem(value: 'Nữ', child: Text('Nữ')),
                              DropdownMenuItem(value: 'Khác', child: Text('Khác')),
                            ],
                            onChanged: (v) => setDlg(() => gioiTinh = v ?? 'Nam'),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: lyDoCtrl,
                      decoration: const InputDecoration(
                        labelText: 'Lý do đối chiếu CCCD (bắt buộc) *',
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
          actions: [
            TextButton(
              onPressed: saving ? null : () => Navigator.pop(ctx),
              child: const Text('Đóng'),
            ),
            FilledButton(
              onPressed: (saving || selected == null)
                  ? null
                  : () async {
                      if (hoCtrl.text.trim().isEmpty ||
                          tenCtrl.text.trim().isEmpty ||
                          cccdCtrl.text.trim().isEmpty ||
                          lyDoCtrl.text.trim().isEmpty) {
                        return;
                      }
                      setDlg(() => saving = true);
                      try {
                        final r = await HospitalApiService.patch(
                          '/le-tan/benh-nhan/${selected!['MaBenhNhan']}/dinh-danh',
                          {
                            'ho': hoCtrl.text.trim(),
                            'ten': tenCtrl.text.trim(),
                            'cccd': cccdCtrl.text.trim(),
                            if (ngaySinhCtrl.text.trim().isNotEmpty)
                              'ngaysinh': ngaySinhCtrl.text.trim(),
                            'gioitinh': gioiTinh,
                            'ly_do_dieu_chinh': lyDoCtrl.text.trim(),
                          },
                        );
                        if (!ctx.mounted) return;
                        Navigator.pop(ctx);
                        if (!mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(
                            content: Text(r['message']?.toString() ?? 'Đã cập nhật định danh'),
                            backgroundColor:
                                r['success'] == true ? AppColors.success : AppColors.danger,
                          ),
                        );
                        _loadToday();
                      } catch (e) {
                        if (ctx.mounted) setDlg(() => saving = false);
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text('Lỗi cập nhật định danh: $e'), backgroundColor: AppColors.danger),
                          );
                        }
                      }
                    },
              child: Text(saving ? 'Đang lưu...' : 'Lưu định danh'),
            ),
          ],
        ),
      ),
    );
    qCtrl.dispose();
    hoCtrl.dispose();
    tenCtrl.dispose();
    cccdCtrl.dispose();
    ngaySinhCtrl.dispose();
    lyDoCtrl.dispose();
  }

  Future<void> _openWalkInDialog({String initialQuery = ''}) async {
    final booked = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      isDismissible: false,
      enableDrag: false,
      backgroundColor: Colors.transparent,
      builder: (_) => _WalkInReceptionDialog(
        initialQuery: initialQuery,
        onPrintTicket: _printSttTicket,
        onCreateNewPatient: () async {
          final sdt = await showModalBottomSheet<String>(
            context: context,
            isScrollControlled: true,
            backgroundColor: Colors.transparent,
            builder: (_) => const _CreatePatientDialog(),
          );
          return sdt;
        },
      ),
    );
    if (booked == true && mounted) {
      _loadToday();
    }
  }

  Future<void> _openPriorityDialog(Map<String, dynamic> item) async {
    final isCurrentlyPriority = item['la_uu_tien'] == 1 || item['la_uu_tien'] == true;
    String selectedType = item['doi_tuong_uu_tien']?.toString() ?? 'Người cao tuổi';
    const options = [
      'Người cao tuổi',
      'Phụ nữ mang thai',
      'Trẻ em (< 6 tuổi)',
      'Người khuyết tật',
      'Thương binh / Chính sách',
    ];
    if (!options.contains(selectedType)) selectedType = options.first;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Phân luồng đối tượng ưu tiên'),
          content: DropdownButtonFormField<String>(
            initialValue: selectedType,
            decoration: const InputDecoration(
              labelText: 'Loại đối tượng ưu tiên',
              border: OutlineInputBorder(),
            ),
            items: options
                .map((o) => DropdownMenuItem(value: o, child: Text(o)))
                .toList(),
            onChanged: (v) => setDlg(() => selectedType = v ?? options.first),
          ),
          actions: [
            if (isCurrentlyPriority)
              TextButton(
                onPressed: () async {
                  Navigator.pop(ctx);
                  await _action(
                    () => HospitalApiService.patch(
                      '/le-tan/lich-kham/${item['MaLichKham']}/uu-tien',
                      {'la_uu_tien': false},
                    ),
                  );
                },
                child: const Text('Bỏ ưu tiên', style: TextStyle(color: Colors.red)),
              ),
            TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Hủy')),
            FilledButton(
              onPressed: () async {
                Navigator.pop(ctx);
                await _action(
                  () => HospitalApiService.patch(
                    '/le-tan/lich-kham/${item['MaLichKham']}/uu-tien',
                    {'la_uu_tien': true, 'doi_tuong_uu_tien': selectedType},
                  ),
                );
              },
              child: const Text('Xác nhận ưu tiên'),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _loadToday({bool silent = false}) async {
    if (!silent) setState(() => _loading = true);
    try {
      final todayStr = DateTime.now().toIso8601String().substring(0, 10);
      final url = _selectedDate == todayStr
          ? '/admin/lich-kham-hom-nay'
          : '/admin/lich-kham-hom-nay?ngay=$_selectedDate';
      final res = await HospitalApiService.get(url);
      if (!mounted) return;
      setState(() {
        _todayList = List<Map<String, dynamic>>.from(res['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted && !silent) setState(() => _loading = false);
    }
    await _loadNotifications(silent: silent);
  }

  Future<void> _loadNotifications({bool silent = false}) async {
    try {
      final res = await HospitalApiService.get('/thong-bao');
      if (!mounted) return;
      final list = List<Map<String, dynamic>>.from(res['data'] ?? []);
      int maxId = _knownMaxNotifId;
      Map<String, dynamic>? newestUnread;
      for (final n in list) {
        final id = n['id'] is int ? n['id'] as int : int.tryParse('${n['id'] ?? 0}') ?? 0;
        if (id > maxId) {
          maxId = id;
          if (n['trang_thai'] != 'da_doc') {
            newestUnread = n;
          }
        }
      }
      final shouldAlert = _notifInitialized && maxId > _knownMaxNotifId && newestUnread != null;
      setState(() {
        _notifications = list;
        _knownMaxNotifId = maxId;
        _notifInitialized = true;
      });
      if (shouldAlert && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Thông báo mới: ${newestUnread['tieu_de'] ?? 'Cập nhật từ Admin'}'),
            backgroundColor: Colors.indigo,
            action: SnackBarAction(
              label: 'Xem',
              textColor: Colors.white,
              onPressed: _openNotificationsSheet,
            ),
          ),
        );
      }
    } catch (_) {}
  }

  int get _unreadNotifCount =>
      _notifications.where((n) => n['trang_thai'] != 'da_doc').length;

  Widget _buildNotificationBell() {
    final unread = _unreadNotifCount;
    return IconButton(
      tooltip: 'Thông báo từ Admin',
      onPressed: _openNotificationsSheet,
      icon: Stack(
        clipBehavior: Clip.none,
        children: [
          const Icon(Icons.notifications_rounded),
          if (unread > 0)
            Positioned(
              right: -4,
              top: -4,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 5, vertical: 1),
                decoration: BoxDecoration(
                  color: AppColors.danger,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  unread > 99 ? '99+' : '$unread',
                  style: const TextStyle(color: Colors.white, fontSize: 10, fontWeight: FontWeight.bold),
                ),
              ),
            ),
        ],
      ),
    );
  }

  Future<void> _openNotificationsSheet() async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheet) {
          final unread = _unreadNotifCount;
          return DraggableScrollableSheet(
            expand: false,
            initialChildSize: 0.7,
            maxChildSize: 0.92,
            minChildSize: 0.4,
            builder: (_, scrollCtrl) => Padding(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.notifications_active_rounded, color: Colors.indigo),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'Thông báo & Cập nhật từ Admin ($unread chưa đọc)',
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                        ),
                      ),
                      if (unread > 0)
                        TextButton(
                          onPressed: () async {
                            try {
                              await HospitalApiService.post('/thong-bao/da-doc-tat-ca', {});
                              await _loadNotifications(silent: true);
                              if (ctx.mounted) setSheet(() {});
                            } catch (_) {}
                          },
                          child: const Text('Đọc tất cả'),
                        ),
                    ],
                  ),
                  const Divider(),
                  Expanded(
                    child: _notifications.isEmpty
                        ? const MediCoreEmptyState(
                            icon: Icons.notifications_none_rounded,
                            message: 'Chưa có thông báo nào từ Admin.',
                          )
                        : ListView.builder(
                            controller: scrollCtrl,
                            itemCount: _notifications.length,
                            itemBuilder: (_, i) {
                              final n = _notifications[i];
                              final isRead = n['trang_thai'] == 'da_doc';
                              final isAdminUpdate = n['loai'] == 'admin_cap_nhat';
                              return Card(
                                color: isRead ? null : Colors.indigo.withValues(alpha: 0.06),
                                margin: const EdgeInsets.only(bottom: 8),
                                child: ListTile(
                                  leading: CircleAvatar(
                                    backgroundColor: isAdminUpdate ? Colors.indigo : AppColors.primary,
                                    foregroundColor: Colors.white,
                                    child: Icon(isAdminUpdate ? Icons.admin_panel_settings_rounded : Icons.campaign_rounded, size: 20),
                                  ),
                                  title: Text(
                                    n['tieu_de']?.toString() ?? 'Thông báo',
                                    style: TextStyle(fontWeight: isRead ? FontWeight.w500 : FontWeight.bold),
                                  ),
                                  subtitle: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(n['noi_dung']?.toString() ?? ''),
                                      if (n['created_at'] != null)
                                        Text(
                                          n['created_at'].toString(),
                                          style: const TextStyle(fontSize: 11, color: Colors.black45),
                                        ),
                                    ],
                                  ),
                                  trailing: isRead
                                      ? null
                                      : IconButton(
                                          tooltip: 'Đánh dấu đã đọc',
                                          icon: const Icon(Icons.done_rounded, color: AppColors.success),
                                          onPressed: () async {
                                            try {
                                              await HospitalApiService.post('/thong-bao/${n['id']}/da-doc', {});
                                              await _loadNotifications(silent: true);
                                              if (ctx.mounted) setSheet(() {});
                                            } catch (_) {}
                                          },
                                        ),
                                ),
                              );
                            },
                          ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }

  Future<void> _pickDate() async {
    final initial = DateTime.tryParse(_selectedDate) ?? DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime.now().subtract(const Duration(days: 60)),
      lastDate: DateTime.now().add(const Duration(days: 60)),
    );
    if (picked == null || !mounted) return;
    setState(() {
      _selectedDate = picked.toIso8601String().substring(0, 10);
      _selectedDoctorId = null;
    });
    _loadToday();
  }

  Future<void> _logout() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.clear();
    if (!mounted) return;
    Navigator.pushReplacement(
      context,
      MaterialPageRoute(builder: (_) => const ManHinhDangNhap()),
    );
  }

  Future<void> _action(Future<Map<String, dynamic>> Function() fn) async {
    try {
      final res = await fn();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ?? 'Hoàn tất'),
          backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
        ),
      );
      _loadToday();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Lỗi thực hiện: $e'), backgroundColor: AppColors.danger),
      );
    }
  }

  Widget _quickActionPill(IconData icon, String label, VoidCallback onTap) {
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
          border: Border.all(color: const Color(0xFFDCE4EE)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 16, color: const Color(0xFF0A4D7C)),
            const SizedBox(width: 6),
            Text(
              label,
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFF102A43)),
            ),
          ],
        ),
      ),
    );
  }

  Widget _filterChip(String label, String key) {
    final selected = _filter == key;
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: selected ? Colors.white : const Color(0xFF102A43),
        ),
      ),
      selected: selected,
      selectedColor: const Color(0xFF0A4D7C),
      backgroundColor: Colors.white,
      side: BorderSide(color: selected ? Colors.transparent : const Color(0xFFDCE4EE)),
      onSelected: (_) => setState(() => _filter = key),
    );
  }

  Widget _buildCheckInTab() {
    final checkedInCount = _todayList
        .where((e) =>
            e['ThoiDiemCheckIn'] != null &&
            (e['TrangThai'] == 'confirmed' || e['TrangThai'] == 'vang_mat'))
        .length;
    final waitingCount = _todayList
        .where((e) => e['ThoiDiemCheckIn'] == null && e['TrangThai'] != 'completed')
        .length;
    final examiningCount = _todayList
        .where((e) => e['TrangThai'] == 'examining' || e['TrangThai'] == 'cho_ket_qua_xn')
        .length;
    final completedCount = _todayList
        .where((e) => e['TrangThai'] == 'completed' || e['ThoiDiemCheckOut'] != null)
        .length;
    final priorityCount =
        _todayList.where((e) => e['la_uu_tien'] == 1 || e['la_uu_tien'] == true).length;

    // Danh sách bác sĩ có lịch trong ngày
    final Map<int, String> doctorsMap = {};
    for (final item in _todayList) {
      final id = item['MaBacSi'];
      final name = item['TenBacSi']?.toString() ?? '';
      if (id is int && name.isNotEmpty) {
        doctorsMap[id] = name;
      }
    }

    final q = _searchCtrl.text.trim().toLowerCase();
    final filtered = _todayList.where((item) {
      final checkedIn = item['ThoiDiemCheckIn'] != null;
      final st = item['TrangThai']?.toString();
      final isPriority = item['la_uu_tien'] == 1 || item['la_uu_tien'] == true;
      if (_selectedDoctorId != null && item['MaBacSi'] != _selectedDoctorId) return false;
      if (_filter == 'waiting' && (checkedIn || st == 'completed')) return false;
      if (_filter == 'checked_in' && (!checkedIn || (st != 'confirmed' && st != 'vang_mat'))) return false;
      if (_filter == 'examining' && st != 'examining' && st != 'cho_ket_qua_xn') return false;
      if (_filter == 'completed' && st != 'completed' && item['ThoiDiemCheckOut'] == null) return false;
      if (_filter == 'priority' && !isPriority) return false;
      if (q.isNotEmpty) {
        final hay =
            '${item['TenBenhNhan'] ?? ''} ${item['sdt'] ?? ''} ${item['cccd'] ?? ''} ${item['TenBacSi'] ?? ''} ${item['MaLichKham'] ?? ''} ${item['SoThuTu'] ?? ''} ${item['BHYT'] ?? ''}'
                .toLowerCase();
        if (!hay.contains(q)) return false;
      }
      return true;
    }).toList();

    return RefreshIndicator(
      onRefresh: _loadToday,
      child: ListView(
        padding: const EdgeInsets.only(bottom: 24),
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
            child: MediCoreResponsiveStats(
              children: [
                MediCoreStatCard(
                  label: 'Tổng lịch',
                  value: '${_todayList.length}',
                  icon: Icons.calendar_today_rounded,
                  color: const Color(0xFF0A4D7C),
                ),
                MediCoreStatCard(
                  label: 'Chờ khám (STT)',
                  value: '$waitingCount',
                  icon: Icons.schedule_rounded,
                  color: const Color(0xFFD97706),
                ),
                MediCoreStatCard(
                  label: 'Đã tiếp nhận',
                  value: '$checkedInCount',
                  icon: Icons.how_to_reg_rounded,
                  color: const Color(0xFF0F766E),
                ),
                MediCoreStatCard(
                  label: 'Đang khám',
                  value: '${examiningCount + completedCount}',
                  icon: Icons.medical_services_rounded,
                  color: const Color(0xFF2563EB),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Container(
                  margin: const EdgeInsets.only(bottom: 10),
                  padding: const EdgeInsets.all(14),
                  decoration: AppDecor.card,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Row(
                        children: [
                          Icon(Icons.search_rounded, size: 18, color: Color(0xFF0A4D7C)),
                          SizedBox(width: 7),
                          Expanded(
                            child: Text(
                              'Tra cứu & Đối chiếu Check-in',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14, color: Color(0xFF102A43)),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      LayoutBuilder(
                        builder: (context, constraints) {
                          final isNarrow = constraints.maxWidth < 520;
                          final inputField = TextField(
                            controller: _lookupCtrl,
                            onSubmitted: (_) => _lookupAndOpenCheckIn(),
                            decoration: InputDecoration(
                              hintText: 'Nhập SĐT, CCCD hoặc #Mã lịch khám...',
                              hintStyle: const TextStyle(color: Color(0xFF9FB3C8), fontSize: 13.5),
                              prefixIcon: const Icon(Icons.person_search_rounded, color: Color(0xFF0A4D7C), size: 20),
                              isDense: true,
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
                            ),
                          );
                          final searchBtn = FilledButton.icon(
                            onPressed: _lookingUp ? null : _lookupAndOpenCheckIn,
                            style: FilledButton.styleFrom(
                              backgroundColor: const Color(0xFF0A4D7C),
                              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                            ),
                            icon: const Icon(Icons.search_rounded, size: 17),
                            label: Text(
                              _lookingUp ? 'Đang tìm...' : 'Tìm lịch',
                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12.5),
                            ),
                          );
                          if (isNarrow) {
                            return Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                inputField,
                                const SizedBox(height: 8),
                                searchBtn,
                              ],
                            );
                          }
                          return Row(
                            children: [
                              Expanded(child: inputField),
                              const SizedBox(width: 8),
                              searchBtn,
                            ],
                          );
                        },
                      ),
                    ],
                  ),
                ),
                Wrap(
                  spacing: 8,
                  runSpacing: 8,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  children: [
                    _quickActionPill(Icons.event_available_rounded, 'Đặt lịch quầy', () => _openWalkInDialog()),
                    _quickActionPill(Icons.person_add_alt_1_rounded, 'Tạo BN mới', _openCreatePatientDialog),
                    _quickActionPill(Icons.badge_outlined, 'Sửa CCCD', _openEditIdentityDialog),
                    _quickActionPill(Icons.phonelink_setup_rounded, 'Cấp TK App', _openProvisionAccountDialog),
                    _quickActionPill(Icons.date_range_rounded, 'Ngày: $_selectedDate', _pickDate),
                  ],
                ),
                const SizedBox(height: 10),
                LayoutBuilder(
                  builder: (context, constraints) {
                    final isNarrow = constraints.maxWidth < 520;
                    final searchBox = TextField(
                      controller: _searchCtrl,
                      onChanged: (_) => setState(() {}),
                      decoration: InputDecoration(
                        hintText: 'Lọc tên, SĐT, CCCD, STT, mã lịch...',
                        hintStyle: const TextStyle(color: Color(0xFF9FB3C8), fontSize: 13),
                        prefixIcon: const Icon(Icons.search_rounded, color: Color(0xFF627D98), size: 20),
                        isDense: true,
                        filled: true,
                        fillColor: Colors.white,
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14),
                          borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                        ),
                        enabledBorder: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(14),
                          borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                        ),
                      ),
                    );
                    final doctorBox = doctorsMap.isEmpty
                        ? null
                        : DropdownButtonFormField<int?>(
                            initialValue: doctorsMap.containsKey(_selectedDoctorId) ? _selectedDoctorId : null,
                            isExpanded: true,
                            decoration: InputDecoration(
                              isDense: true,
                              filled: true,
                              fillColor: Colors.white,
                              contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(14),
                                borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                              ),
                              enabledBorder: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(14),
                                borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                              ),
                            ),
                            items: [
                              const DropdownMenuItem<int?>(value: null, child: Text('Tất cả bác sĩ')),
                              ...doctorsMap.entries.map(
                                (e) => DropdownMenuItem<int?>(
                                  value: e.key,
                                  child: Text('BS. ${e.value}', overflow: TextOverflow.ellipsis),
                                ),
                              ),
                            ],
                            onChanged: (v) => setState(() => _selectedDoctorId = v),
                          );
                    if (isNarrow || doctorBox == null) {
                      return Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          searchBox,
                          if (doctorBox != null) ...[
                            const SizedBox(height: 8),
                            doctorBox,
                          ],
                        ],
                      );
                    }
                    return Row(
                      children: [
                        Expanded(flex: 3, child: searchBox),
                        const SizedBox(width: 8),
                        Expanded(flex: 2, child: doctorBox),
                      ],
                    );
                  },
                ),
                const SizedBox(height: 10),
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  children: [
                    _filterChip('Tất cả (${_todayList.length})', 'all'),
                    _filterChip('Chưa đến ($waitingCount)', 'waiting'),
                    _filterChip('Đã tiếp nhận ($checkedInCount)', 'checked_in'),
                    _filterChip('Đang khám ($examiningCount)', 'examining'),
                    _filterChip('Hoàn tất ($completedCount)', 'completed'),
                    _filterChip('Ưu tiên ($priorityCount)', 'priority'),
                  ],
                ),
              ],
            ),
          ),
        _loading
            ? const Padding(
                padding: EdgeInsets.all(32),
                child: Center(child: CircularProgressIndicator()),
              )
            : filtered.isEmpty
                ? const MediCoreEmptyState(
                    icon: Icons.event_busy_rounded,
                    message: 'Không có lịch khám phù hợp.',
                  )
                : ListView.builder(
                    shrinkWrap: true,
                    physics: const NeverScrollableScrollPhysics(),
                    padding: const EdgeInsets.all(16),
                    itemCount: filtered.length,
                    itemBuilder: (_, i) {
                        final item = filtered[i];
                        final checkedIn = item['ThoiDiemCheckIn'] != null;
                        final st = item['TrangThai']?.toString();
                        final isPriority =
                            item['la_uu_tien'] == 1 || item['la_uu_tien'] == true;
                        final hasBhyt = (item['BHYT']?.toString() ?? '').isNotEmpty;
                        final hasReferral = item['co_giay_chuyen_tuyen'] == true;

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
                                      backgroundColor: _statusColor(st, checkedIn),
                                      foregroundColor: Colors.white,
                                      child: Text(
                                        '${item['SoThuTu'] ?? '-'}',
                                        style: const TextStyle(fontWeight: FontWeight.bold),
                                      ),
                                    ),
                                    const SizedBox(width: 12),
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            '${item['TenBenhNhan'] ?? 'Bệnh nhân'} • BS. ${item['TenBacSi'] ?? ''}',
                                            style: AppText.headline.copyWith(fontSize: 15),
                                          ),
                                          const SizedBox(height: 2),
                                          Text(
                                            '#${item['MaLichKham']} • ${item['TenPhong'] ?? 'Chờ phòng'} • Ca: ${item['TenCa'] ?? '-'} • ${checkedIn ? "Tiếp nhận: ${item['ThoiDiemCheckIn']}" : "Đã cấp STT"}',
                                            style: AppText.caption,
                                          ),
                                          if ((item['sdt'] ?? '').toString().isNotEmpty ||
                                              (item['cccd'] ?? '').toString().isNotEmpty)
                                            Text(
                                              'SĐT: ${item['sdt'] ?? '-'} • CCCD: ${item['cccd'] ?? '-'}${hasBhyt ? ' • BHYT: ${item['BHYT']}' : ''}',
                                              style: AppText.caption,
                                            ),
                                          if ((item['ly_do_kham'] ?? '').toString().isNotEmpty)
                                            Text(
                                              'Lý do: ${item['ly_do_kham']}',
                                              style: const TextStyle(fontSize: 12, color: Colors.black87),
                                            ),
                                        ],
                                      ),
                                    ),
                                    MediCoreBadge(
                                      text: _statusLabel(st, checkedIn),
                                      color: _statusColor(st, checkedIn),
                                    ),
                                  ],
                                ),
                                if (isPriority ||
                                    hasBhyt ||
                                    hasReferral ||
                                    (item['quan_he'] != null && item['quan_he'] != 'ban_than') ||
                                    st == 'vang_mat') ...[
                                  const SizedBox(height: 6),
                                  Wrap(
                                    spacing: 6,
                                    runSpacing: 4,
                                    children: [
                                      if (isPriority)
                                        MediCoreBadge(
                                          text: 'ƯU TIÊN: ${item['doi_tuong_uu_tien'] ?? 'Ưu tiên'}',
                                          color: Colors.deepOrange,
                                        ),
                                      if (hasBhyt)
                                        MediCoreBadge(
                                          text: 'BHYT ${item['MucHuongBHYT'] ?? 80}%',
                                          color: Colors.green,
                                        ),
                                      if (hasReferral)
                                        const MediCoreBadge(
                                          text: 'CHUYỂN TUYẾN',
                                          color: Colors.blue,
                                        ),
                                      if (item['quan_he'] != null && item['quan_he'] != 'ban_than')
                                        MediCoreBadge(
                                          text: 'NGƯỜI THÂN (${item['quan_he']})',
                                          color: Colors.teal,
                                        ),
                                      if (st == 'vang_mat')
                                        const MediCoreBadge(
                                          text: 'VẮNG MẶT',
                                          color: Colors.red,
                                        ),
                                    ],
                                  ),
                                ],
                                const SizedBox(height: 10),
                                Wrap(
                                  spacing: 8,
                                  runSpacing: 6,
                                  children: [
                                    OutlinedButton.icon(
                                      onPressed: () => _openPriorityDialog(item),
                                      icon: const Icon(Icons.flag_outlined, size: 16),
                                      label: Text(isPriority ? 'Đổi ưu tiên' : 'Gắn ưu tiên'),
                                    ),
                                    OutlinedButton.icon(
                                      onPressed: () => _printSttTicket(item),
                                      icon: const Icon(Icons.print_rounded, size: 16),
                                      label: const Text('In phiếu STT'),
                                    ),
                                    if (!checkedIn && st != 'completed' && st != 'cancelled')
                                      ElevatedButton.icon(
                                        onPressed: () => _action(
                                          () => HospitalApiService.post(
                                            '/admin/lich-kham/${item['MaLichKham']}/check-in',
                                          ),
                                        ),
                                        icon: const Icon(Icons.how_to_reg_rounded, size: 16),
                                        label: const Text('Check-in'),
                                      ),
                                    if (checkedIn && st != 'completed') ...[
                                      OutlinedButton(
                                        onPressed: () => _action(
                                          () => HospitalApiService.post(
                                            '/admin/lich-kham/${item['MaLichKham']}/den-tre',
                                          ),
                                        ),
                                        child: Text(st == 'vang_mat' ? 'Xếp lại hàng đợi' : 'Đến trễ'),
                                      ),
                                      if (item['ThoiDiemCheckOut'] == null)
                                        ElevatedButton(
                                          onPressed: () => _action(
                                            () => HospitalApiService.patch(
                                              '/admin/lich-kham/${item['MaLichKham']}/check-out',
                                            ),
                                          ),
                                          child: const Text('Check-out'),
                                        ),
                                    ],
                                    if (st != 'completed' && st != 'cancelled') ...[
                                      OutlinedButton(
                                        onPressed: () => _openRescheduleDialog(item),
                                        child: const Text('Đổi lịch'),
                                      ),
                                      OutlinedButton(
                                        style: OutlinedButton.styleFrom(foregroundColor: AppColors.danger),
                                        onPressed: () => _confirmCancelAtDesk(item),
                                        child: const Text('Hủy lịch'),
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
      ],
      ),
    );
  }

  Future<void> _openProvisionAccountDialog() async {
    final qCtrl = TextEditingController();
    final sdtCtrl = TextEditingController();
    List<Map<String, dynamic>> patients = [];
    int? selectedBn;
    bool saving = false;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Cấp / Liên kết tài khoản App'),
          content: SizedBox(
            width: 420,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: qCtrl,
                        decoration: const InputDecoration(labelText: 'Tìm BN (Tên / SĐT / CCCD)'),
                      ),
                    ),
                    IconButton(
                      icon: const Icon(Icons.search),
                      onPressed: () async {
                        try {
                          final r = await HospitalApiService.get(
                            '/le-tan/benh-nhan?q=${Uri.encodeComponent(qCtrl.text.trim())}',
                          );
                          if (!ctx.mounted) return;
                          final list = List<Map<String, dynamic>>.from(r['data'] ?? []);
                          setDlg(() {
                            patients = list;
                            selectedBn = list.isNotEmpty ? list.first['MaBenhNhan'] as int? : null;
                            if (list.isNotEmpty) {
                              sdtCtrl.text = list.first['sdt']?.toString() ?? '';
                            }
                          });
                        } catch (_) {}
                      },
                    ),
                  ],
                ),
                if (patients.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  DropdownButtonFormField<int>(
                    initialValue: selectedBn,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Chọn bệnh nhân'),
                    items: patients
                        .map((p) => DropdownMenuItem<int>(
                              value: p['MaBenhNhan'] as int?,
                              child: Text('#${p['MaBenhNhan']} - ${p['HoTen']}'),
                            ))
                        .toList(),
                    onChanged: (v) {
                      final p = patients.firstWhere((e) => e['MaBenhNhan'] == v, orElse: () => {});
                      setDlg(() {
                        selectedBn = v;
                        sdtCtrl.text = p['sdt']?.toString() ?? '';
                      });
                    },
                  ),
                ],
                const SizedBox(height: 8),
                TextField(
                  controller: sdtCtrl,
                  keyboardType: TextInputType.phone,
                  decoration: const InputDecoration(
                    labelText: 'SĐT đăng nhập App *',
                    hintText: 'Mật khẩu mặc định: 123456',
                  ),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: saving ? null : () => Navigator.pop(ctx), child: const Text('Đóng')),
            ElevatedButton(
              onPressed: saving || selectedBn == null
                  ? null
                  : () async {
                      setDlg(() => saving = true);
                      try {
                        final r = await HospitalApiService.post(
                          '/le-tan/benh-nhan/$selectedBn/cap-tai-khoan',
                          {if (sdtCtrl.text.trim().isNotEmpty) 'sdt': sdtCtrl.text.trim()},
                        );
                        if (!ctx.mounted) return;
                        Navigator.pop(ctx);
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                              content: Text(r['message']?.toString() ?? 'Đã cấp tài khoản'),
                              backgroundColor: r['success'] == true ? AppColors.success : AppColors.danger,
                            ),
                          );
                        }
                      } catch (e) {
                        if (ctx.mounted) setDlg(() => saving = false);
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text('Lỗi cấp tài khoản: $e'), backgroundColor: AppColors.danger),
                          );
                        }
                      }
                    },
              child: Text(saving ? 'Đang xử lý...' : 'Cấp tài khoản'),
            ),
          ],
        ),
      ),
    );
    qCtrl.dispose();
    sdtCtrl.dispose();
  }

  Future<void> _openRescheduleDialog(Map<String, dynamic> item) async {
    final today = DateTime.now().toIso8601String().substring(0, 10);
    List<Map<String, dynamic>> schedules = [];
    int? selectedLlv;
    try {
      final scRes = await HospitalApiService.get(
        '/lich-kham/available?ngay_bat_dau=$today&ngay_ket_thuc=$today&kenh=quay',
      );
      schedules = List<Map<String, dynamic>>.from(scRes['data'] ?? []);
      if (schedules.isNotEmpty) selectedLlv = schedules.first['MaLichLamViec'] as int?;
    } catch (_) {}
    if (!mounted) return;
    bool saving = false;
    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: Text('Đổi lịch #${item['MaLichKham']}'),
          content: DropdownButtonFormField<int>(
            initialValue: selectedLlv,
            isExpanded: true,
            decoration: const InputDecoration(labelText: 'Chọn bác sĩ / ca khám mới'),
            items: schedules
                .map((s) => DropdownMenuItem<int>(
                      value: s['MaLichLamViec'] as int?,
                      child: Text('BS. ${s['TenBacSi']} • ${s['TenCa']} (${s['TenPhong'] ?? ''})'),
                    ))
                .toList(),
            onChanged: (v) => setDlg(() => selectedLlv = v),
          ),
          actions: [
            TextButton(onPressed: saving ? null : () => Navigator.pop(ctx), child: const Text('Đóng')),
            ElevatedButton(
              onPressed: saving || selectedLlv == null
                  ? null
                  : () async {
                      setDlg(() => saving = true);
                      try {
                        final res = await HospitalApiService.patch(
                          '/le-tan/lich-kham/${item['MaLichKham']}/doi-lich',
                          {'ma_lich_lam_viec': selectedLlv},
                        );
                        if (!ctx.mounted) return;
                        Navigator.pop(ctx);
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                              content: Text(res['message']?.toString() ?? 'Đã đổi lịch'),
                              backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
                            ),
                          );
                          _loadToday();
                        }
                      } catch (e) {
                        if (ctx.mounted) setDlg(() => saving = false);
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text('Lỗi đổi lịch: $e'), backgroundColor: AppColors.danger),
                          );
                        }
                      }
                    },
              child: const Text('Xác nhận đổi'),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _confirmCancelAtDesk(Map<String, dynamic> item) async {
    final reasonCtrl = TextEditingController(text: 'Bệnh nhân yêu cầu hủy tại quầy');
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Hủy lịch #${item['MaLichKham']}'),
        content: TextField(
          controller: reasonCtrl,
          decoration: const InputDecoration(labelText: 'Lý do hủy', border: OutlineInputBorder()),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Không')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.danger, foregroundColor: Colors.white),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Xác nhận hủy'),
          ),
        ],
      ),
    );
    final reason = reasonCtrl.text.trim();
    reasonCtrl.dispose();
    if (ok != true) return;
    await _action(
      () => HospitalApiService.post('/le-tan/lich-kham/${item['MaLichKham']}/huy', {
        'ly_do_huy': reason.isEmpty ? 'Hủy tại quầy lễ tân' : reason,
      }),
    );
  }

  Widget _buildDashboardTab() {
    final total = _todayList.length;
    final waiting = _todayList
        .where((e) => e['ThoiDiemCheckIn'] == null && e['TrangThai'] != 'completed')
        .length;
    final checkedIn = _todayList
        .where((e) =>
            e['ThoiDiemCheckIn'] != null &&
            (e['TrangThai'] == 'confirmed' || e['TrangThai'] == 'vang_mat'))
        .length;
    final examining = _todayList
        .where((e) => e['TrangThai'] == 'examining' || e['TrangThai'] == 'cho_ket_qua_xn')
        .length;
    final completed = _todayList
        .where((e) => e['TrangThai'] == 'completed' || e['ThoiDiemCheckOut'] != null)
        .length;
    final priority =
        _todayList.where((e) => e['la_uu_tien'] == 1 || e['la_uu_tien'] == true).length;

    return RefreshIndicator(
      onRefresh: _loadToday,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF072E54), Color(0xFF0A4D7C), Color(0xFF0E7C94)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(22),
              boxShadow: [
                BoxShadow(
                  color: const Color(0xFF072E54).withValues(alpha: 0.18),
                  blurRadius: 20,
                  offset: const Offset(0, 8),
                ),
              ],
            ),
            child: Row(
              children: [
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Tổng quan Lễ tân',
                        style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                      ),
                      SizedBox(height: 4),
                      Text(
                        'Điều phối tiếp nhận & check-in tại quầy',
                        style: TextStyle(color: Colors.white70, fontSize: 12.5),
                      ),
                    ],
                  ),
                ),
                InkWell(
                  borderRadius: BorderRadius.circular(20),
                  onTap: _pickDate,
                  child: Container(
                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.18),
                      borderRadius: BorderRadius.circular(20),
                      border: Border.all(color: Colors.white.withValues(alpha: 0.25)),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.date_range_rounded, size: 15, color: Colors.white),
                        const SizedBox(width: 5),
                        Text(
                          _selectedDate,
                          style: const TextStyle(color: Colors.white, fontSize: 12, fontWeight: FontWeight.w700),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          MediCoreResponsiveStats(
            children: [
              MediCoreStatCard(
                label: 'Tổng lịch hẹn',
                value: '$total',
                icon: Icons.calendar_today_rounded,
                color: AppColors.primary,
              ),
              MediCoreStatCard(
                label: 'Chờ khám (STT)',
                value: '$waiting',
                icon: Icons.schedule_rounded,
                color: AppColors.warning,
              ),
              MediCoreStatCard(
                label: 'Đã tiếp nhận',
                value: '$checkedIn',
                icon: Icons.how_to_reg_rounded,
                color: AppColors.success,
              ),
              MediCoreStatCard(
                label: 'Đang khám / CLS',
                value: '$examining',
                icon: Icons.medical_services_rounded,
                color: Colors.blue,
              ),
              MediCoreStatCard(
                label: 'Hoàn tất',
                value: '$completed',
                icon: Icons.check_circle_rounded,
                color: Colors.teal,
              ),
              MediCoreStatCard(
                label: 'Ưu tiên',
                value: '$priority',
                icon: Icons.flag_rounded,
                color: Colors.deepOrange,
              ),
            ],
          ),
          const SizedBox(height: 16),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Thao tác nhanh tại quầy', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15)),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      FilledButton.icon(
                        onPressed: () => _openWalkInDialog(),
                        icon: const Icon(Icons.event_available_rounded, size: 18),
                        label: const Text('Đặt lịch quầy (4 bước)'),
                      ),
                      OutlinedButton.icon(
                        onPressed: _openCreatePatientDialog,
                        icon: const Icon(Icons.person_add_alt_1_rounded, size: 18),
                        label: const Text('Tạo BN mới'),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 14),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.notifications_active_rounded, color: Colors.indigo, size: 20),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'Cập nhật mới từ Admin ($_unreadNotifCount chưa đọc)',
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
                        ),
                      ),
                      TextButton(
                        onPressed: _openNotificationsSheet,
                        child: const Text('Xem tất cả'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 6),
                  if (_notifications.isEmpty)
                    const Text('Chưa có thông báo mới nào từ Admin.', style: AppText.caption)
                  else
                    ..._notifications.take(5).map((n) {
                      final isRead = n['trang_thai'] == 'da_doc';
                      return ListTile(
                        dense: true,
                        contentPadding: EdgeInsets.zero,
                        leading: Icon(
                          isRead ? Icons.notifications_none_rounded : Icons.fiber_manual_record,
                          size: isRead ? 18 : 12,
                          color: isRead ? Colors.grey : AppColors.danger,
                        ),
                        title: Text(
                          n['tieu_de']?.toString() ?? '',
                          style: TextStyle(fontWeight: isRead ? FontWeight.normal : FontWeight.bold, fontSize: 13.5),
                        ),
                        subtitle: Text(
                          n['noi_dung']?.toString() ?? '',
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontSize: 12),
                        ),
                        onTap: _openNotificationsSheet,
                      );
                    }),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isMobile = MediaQuery.of(context).size.width < 640;

    return MediCoreShell(
      title: 'Bệnh viện MediCore',
      roleLabel: 'Lễ tân & Tiếp nhận',
      accentColor: const Color(0xFF0A4D7C),
      onRefresh: _loadToday,
      onLogout: _logout,
      extraActions: isMobile
          ? null
          : [
              _buildNotificationBell(),
              const StaffHrActionButton(),
            ],
      navItems: isMobile
          ? const [
              MediCoreNavItem(icon: Icons.how_to_reg_rounded, label: 'Check-in'),
              MediCoreNavItem(icon: Icons.dashboard_rounded, label: 'Tổng quan'),
              MediCoreNavItem(icon: Icons.face_retouching_natural_rounded, label: 'Chấm công'),
            ]
          : const [
              MediCoreNavItem(icon: Icons.how_to_reg_rounded, label: 'Check-in'),
              MediCoreNavItem(icon: Icons.dashboard_rounded, label: 'Tổng quan'),
              MediCoreNavItem(icon: Icons.verified_user_rounded, label: 'Duyệt BHYT'),
              MediCoreNavItem(icon: Icons.bed_rounded, label: 'Nội trú'),
              MediCoreNavItem(icon: Icons.emergency_rounded, label: 'Cấp cứu'),
            ],
      pages: isMobile
          ? [
              _buildCheckInTab(),
              _buildDashboardTab(),
              const StaffHrSheet(asTab: true),
            ]
          : [
              _buildCheckInTab(),
              _buildDashboardTab(),
              const _ReceptionBhytAndAdvanceTab(),
              const InpatientPanel(canAdmit: true, canMonitor: false, canCleanBeds: true),
              const EmergencyPanel(),
            ],
    );
  }
}

class _ReceptionBhytAndAdvanceTab extends StatefulWidget {
  const _ReceptionBhytAndAdvanceTab();

  @override
  State<_ReceptionBhytAndAdvanceTab> createState() => _ReceptionBhytAndAdvanceTabState();
}

class _ReceptionBhytAndAdvanceTabState extends State<_ReceptionBhytAndAdvanceTab> {
  bool _loading = true;
  List<Map<String, dynamic>> _docs = [];
  List<Map<String, dynamic>> _advances = [];
  final _checkCardCtrl = TextEditingController();
  final _noiDkCtrl = TextEditingController();
  final _tuNgayCtrl = TextEditingController();
  final _denNgayCtrl = TextEditingController();
  final _docSearchCtrl = TextEditingController();
  String _tuyenKcb = 'dung_tuyen';
  String _statusFilter = 'all'; // all | cho_duyet | da_duyet | tu_choi
  String _typeFilter = 'all'; // all | the_bhyt | giay_chuyen_tuyen | cccd
  Map<String, dynamic>? _checkCardData;
  String? _checkResult;
  bool _checkValid = false;
  bool _checkingCard = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _checkCardCtrl.dispose();
    _noiDkCtrl.dispose();
    _tuNgayCtrl.dispose();
    _denNgayCtrl.dispose();
    _docSearchCtrl.dispose();
    super.dispose();
  }

  Future<void> _scanBhytQr() async {
    final scanned = await QrCameraScannerDialog.scan(
      context,
      title: 'Quét QR thẻ BHYT / VssID',
      hintText: 'Đưa mã QR trên thẻ BHYT hoặc ứng dụng VssID vào khung ngắm',
    );
    if (scanned == null || scanned.trim().isEmpty || !mounted) return;
    _checkCardCtrl.text = scanned.trim();
    await _checkBhytCard();
  }

  Future<void> _checkBhytCard() async {
    final code = _checkCardCtrl.text.trim();
    if (code.isEmpty) return;
    setState(() => _checkingCard = true);
    try {
      final res = await HospitalApiService.post('/bhyt/kiem-tra-the', {
        'so_the_bhyt': code,
        if (_noiDkCtrl.text.trim().isNotEmpty) 'noi_dk_kcb': _noiDkCtrl.text.trim(),
        if (_tuNgayCtrl.text.trim().isNotEmpty) 'ngay_bat_dau': _tuNgayCtrl.text.trim(),
        if (_denNgayCtrl.text.trim().isNotEmpty) 'ngay_het_han': _denNgayCtrl.text.trim(),
        'tuyen_kcb': _tuyenKcb,
      });
      if (!mounted) return;
      final data = res['data'] is Map ? Map<String, dynamic>.from(res['data'] as Map) : <String, dynamic>{};
      final ok = res['success'] == true;
      setState(() {
        _checkingCard = false;
        _checkValid = ok;
        _checkCardData = data.isNotEmpty ? data : null;
        if (ok && data['so_the_bhyt'] != null) {
          _checkCardCtrl.text = data['so_the_bhyt'].toString();
          if ((data['noi_dk_kcb']?.toString() ?? '').isNotEmpty && _noiDkCtrl.text.isEmpty) {
            _noiDkCtrl.text = data['noi_dk_kcb'].toString();
          }
          if ((data['ngay_bat_dau']?.toString() ?? '').isNotEmpty && _tuNgayCtrl.text.isEmpty) {
            _tuNgayCtrl.text = data['ngay_bat_dau'].toString();
          }
          if ((data['ngay_het_han']?.toString() ?? '').isNotEmpty && _denNgayCtrl.text.isEmpty) {
            _denNgayCtrl.text = data['ngay_het_han'].toString();
          }
        }
        _checkResult = ok
            ? 'Hợp lệ • Mức hưởng: ${data['muc_huong_phan_tram'] ?? 80}% • Đối tượng: ${data['ma_doi_tuong'] ?? ''}'
            : (res['message']?.toString() ?? 'Thẻ không hợp lệ');
      });
    } catch (e) {
      if (mounted) {
        setState(() {
          _checkingCard = false;
          _checkValid = false;
          _checkCardData = null;
          _checkResult = 'Lỗi kiểm tra thẻ: $e';
        });
      }
    }
  }

  Future<void> _saveCheckedCardToPatient() async {
    if (_checkCardData == null || _checkCardData!['so_the_bhyt'] == null) return;
    final qCtrl = TextEditingController();
    List<Map<String, dynamic>> patients = [];
    int? selectedBn;
    bool saving = false;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Lưu thẻ BHYT vào hồ sơ bệnh nhân'),
          content: SizedBox(
            width: 420,
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  'Số thẻ: ${_checkCardData!['so_the_bhyt']} • Mức hưởng: ${_checkCardData!['muc_huong_phan_tram']}%',
                  style: const TextStyle(fontWeight: FontWeight.w600),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: qCtrl,
                        decoration: const InputDecoration(labelText: 'Tìm BN (SĐT / CCCD / Tên)'),
                      ),
                    ),
                    IconButton(
                      icon: const Icon(Icons.search),
                      onPressed: () async {
                        try {
                          final r = await HospitalApiService.get(
                            '/le-tan/benh-nhan?q=${Uri.encodeComponent(qCtrl.text.trim())}',
                          );
                          if (!ctx.mounted) return;
                          final list = List<Map<String, dynamic>>.from(r['data'] ?? []);
                          setDlg(() {
                            patients = list;
                            selectedBn = list.isNotEmpty ? list.first['MaBenhNhan'] as int? : null;
                          });
                        } catch (_) {}
                      },
                    ),
                  ],
                ),
                if (patients.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  DropdownButtonFormField<int>(
                    initialValue: selectedBn,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Chọn bệnh nhân'),
                    items: patients
                        .map((p) => DropdownMenuItem<int>(
                              value: p['MaBenhNhan'] as int?,
                              child: Text('#${p['MaBenhNhan']} - ${p['HoTen']} (${p['sdt'] ?? ''})'),
                            ))
                        .toList(),
                    onChanged: (v) => setDlg(() => selectedBn = v),
                  ),
                ],
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: saving ? null : () => Navigator.pop(ctx), child: const Text('Đóng')),
            FilledButton(
              onPressed: saving || selectedBn == null
                  ? null
                  : () async {
                      setDlg(() => saving = true);
                      try {
                        final res = await HospitalApiService.post('/le-tan/bhyt/luu-the', {
                          'ma_benh_nhan': selectedBn,
                          'so_the_bhyt': _checkCardData!['so_the_bhyt'],
                          if (_noiDkCtrl.text.trim().isNotEmpty) 'noi_dk_kcb': _noiDkCtrl.text.trim(),
                          if (_tuNgayCtrl.text.trim().isNotEmpty) 'ngay_bat_dau': _tuNgayCtrl.text.trim(),
                          if (_denNgayCtrl.text.trim().isNotEmpty) 'ngay_het_han': _denNgayCtrl.text.trim(),
                        });
                        if (!ctx.mounted) return;
                        Navigator.pop(ctx);
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                              content: Text(res['message']?.toString() ?? 'Đã lưu thẻ BHYT'),
                              backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
                            ),
                          );
                        }
                      } catch (e) {
                        if (ctx.mounted) setDlg(() => saving = false);
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text('Lỗi lưu thẻ: $e'), backgroundColor: AppColors.danger),
                          );
                        }
                      }
                    },
              child: Text(saving ? 'Đang lưu...' : 'Lưu & Đồng bộ'),
            ),
          ],
        ),
      ),
    );
    qCtrl.dispose();
  }

  Future<void> _openDeskBhytDialog() async {
    final qCtrl = TextEditingController();
    final cardCtrl = TextEditingController();
    final noiDkCtrl = TextEditingController();
    final tuNgayCtrl = TextEditingController();
    final denNgayCtrl = TextEditingController();
    List<Map<String, dynamic>> patients = [];
    int? selectedBn;
    String docType = 'the_bhyt';
    bool saving = false;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: const Text('Tiếp nhận BHYT / Chuyển tuyến hộ BN tại quầy'),
          content: SizedBox(
            width: 440,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: qCtrl,
                          decoration: const InputDecoration(labelText: 'Tìm BN (Tên / SĐT / CCCD)'),
                        ),
                      ),
                      IconButton(
                        icon: const Icon(Icons.search),
                        onPressed: () async {
                          try {
                            final r = await HospitalApiService.get(
                              '/le-tan/benh-nhan?q=${Uri.encodeComponent(qCtrl.text.trim())}',
                            );
                            if (!ctx.mounted) return;
                            final list = List<Map<String, dynamic>>.from(r['data'] ?? []);
                            setDlg(() {
                              patients = list;
                              selectedBn = list.isNotEmpty ? list.first['MaBenhNhan'] as int? : null;
                            });
                          } catch (_) {}
                        },
                      ),
                    ],
                  ),
                  if (patients.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    DropdownButtonFormField<int>(
                      initialValue: selectedBn,
                      isExpanded: true,
                      decoration: const InputDecoration(labelText: 'Chọn bệnh nhân'),
                      items: patients
                          .map((p) => DropdownMenuItem<int>(
                                value: p['MaBenhNhan'] as int?,
                                child: Text('#${p['MaBenhNhan']} - ${p['HoTen']}'),
                              ))
                          .toList(),
                      onChanged: (v) => setDlg(() => selectedBn = v),
                    ),
                  ],
                  const SizedBox(height: 8),
                  DropdownButtonFormField<String>(
                    initialValue: docType,
                    decoration: const InputDecoration(labelText: 'Loại giấy tờ'),
                    items: const [
                      DropdownMenuItem(value: 'the_bhyt', child: Text('Thẻ BHYT')),
                      DropdownMenuItem(value: 'giay_chuyen_tuyen', child: Text('Giấy chuyển tuyến')),
                      DropdownMenuItem(value: 'cccd', child: Text('CCCD đối chiếu')),
                    ],
                    onChanged: (v) => setDlg(() => docType = v ?? 'the_bhyt'),
                  ),
                  const SizedBox(height: 8),
                  TextField(controller: cardCtrl, decoration: const InputDecoration(labelText: 'Số thẻ BHYT (15 ký tự)')),
                  const SizedBox(height: 8),
                  TextField(controller: noiDkCtrl, decoration: const InputDecoration(labelText: 'Nơi ĐKKCB ban đầu / Nơi chuyển đến')),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: tuNgayCtrl, decoration: const InputDecoration(labelText: 'Từ ngày (YYYY-MM-DD)'))),
                      const SizedBox(width: 8),
                      Expanded(child: TextField(controller: denNgayCtrl, decoration: const InputDecoration(labelText: 'Hết hạn (YYYY-MM-DD)'))),
                    ],
                  ),
                ],
              ),
            ),
          ),
          actions: [
            TextButton(onPressed: saving ? null : () => Navigator.pop(ctx), child: const Text('Hủy')),
            ElevatedButton(
              onPressed: saving || selectedBn == null
                  ? null
                  : () async {
                      setDlg(() => saving = true);
                      try {
                        final res = await HospitalApiService.post('/le-tan/giay-to-bhyt', {
                          'ma_benh_nhan': selectedBn,
                          'loai_giay_to': docType,
                          if (cardCtrl.text.trim().isNotEmpty) 'so_the_bhyt': cardCtrl.text.trim(),
                          if (noiDkCtrl.text.trim().isNotEmpty) 'noi_dk_kcb': noiDkCtrl.text.trim(),
                          if (tuNgayCtrl.text.trim().isNotEmpty) 'ngay_bat_dau': tuNgayCtrl.text.trim(),
                          if (denNgayCtrl.text.trim().isNotEmpty) 'ngay_het_han': denNgayCtrl.text.trim(),
                        });
                        if (!ctx.mounted) return;
                        Navigator.pop(ctx);
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(
                              content: Text(res['message']?.toString() ?? 'Đã lưu BHYT'),
                              backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
                            ),
                          );
                          _load();
                        }
                      } catch (e) {
                        if (ctx.mounted) setDlg(() => saving = false);
                        if (mounted) {
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text('Lỗi lưu BHYT: $e'), backgroundColor: AppColors.danger),
                          );
                        }
                      }
                    },
              child: Text(saving ? 'Đang lưu...' : 'Lưu & Duyệt ngay'),
            ),
          ],
        ),
      ),
    );
    qCtrl.dispose();
    cardCtrl.dispose();
    noiDkCtrl.dispose();
    tuNgayCtrl.dispose();
    denNgayCtrl.dispose();
  }

  Future<void> _load() async {
    if (!mounted) return;
    setState(() => _loading = true);
    try {
      final resDocs = await HospitalApiService.get('/admin/giay-to-bhyt');
      final resAdv = await HospitalApiService.get('/noi-tru/bang-ke-tam-ung');
      if (!mounted) return;
      setState(() {
        _docs = List<Map<String, dynamic>>.from(resDocs['data'] ?? []);
        _advances = List<Map<String, dynamic>>.from(resAdv['data'] ?? []);
        _loading = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _reviewDoc(
    int id,
    String status, {
    String? note,
    String? cardNo,
    String? noiDk,
    String? tuNgay,
    String? denNgay,
  }) async {
    try {
      final res = await HospitalApiService.patch('/admin/giay-to-bhyt/$id/duyet', {
        'trang_thai': status,
        'ghi_chu_duyet': note ?? (status == 'da_duyet' ? 'Lễ tân đã đối chiếu hợp lệ' : 'Thông tin chưa khớp'),
        if (cardNo != null && cardNo.isNotEmpty) 'so_the_bhyt': cardNo,
        if (noiDk != null && noiDk.isNotEmpty) 'noi_dk_kcb': noiDk,
        if (tuNgay != null && tuNgay.isNotEmpty) 'ngay_bat_dau': tuNgay,
        if (denNgay != null && denNgay.isNotEmpty) 'ngay_het_han': denNgay,
      });
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ?? 'Đã cập nhật'),
          backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
        ),
      );
      _load();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Lỗi duyệt BHYT: $e'), backgroundColor: AppColors.danger),
        );
      }
    }
  }

  Future<void> _openRejectDialog(Map<String, dynamic> d) async {
    final noteCtrl = TextEditingController(text: 'Ảnh chụp mờ / không đọc được thông tin');
    const presets = [
      'Ảnh chụp mờ / không đọc được thông tin',
      'Thẻ BHYT đã hết hạn sử dụng',
      'Họ tên / CCCD không khớp với thẻ',
      'Giấy chuyển tuyến thiếu dấu hoặc hết hiệu lực',
    ];
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Từ chối hồ sơ - ${d['TenBenhNhan'] ?? ''}'),
        content: SizedBox(
          width: 420,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: presets
                    .map((p) => ActionChip(
                          label: Text(p, style: const TextStyle(fontSize: 11.5)),
                          onPressed: () => noteCtrl.text = p,
                        ))
                    .toList(),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: noteCtrl,
                maxLines: 2,
                decoration: const InputDecoration(
                  labelText: 'Lý do từ chối gửi Bệnh nhân *',
                  border: OutlineInputBorder(),
                ),
              ),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppColors.danger, foregroundColor: Colors.white),
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Xác nhận từ chối'),
          ),
        ],
      ),
    );
    final reason = noteCtrl.text.trim();
    noteCtrl.dispose();
    if (ok == true) {
      await _reviewDoc(
        d['id'] as int,
        'tu_choi',
        note: reason.isEmpty ? 'Thông tin chưa hợp lệ' : reason,
      );
    }
  }

  Future<void> _openApproveVerifyDialog(Map<String, dynamic> d) async {
    final cardCtrl = TextEditingController(text: d['so_the_bhyt']?.toString() ?? '');
    final noiDkCtrl = TextEditingController(text: d['noi_dk_kcb']?.toString() ?? '');
    final tuNgayCtrl = TextEditingController();
    final denNgayCtrl = TextEditingController();
    final noteCtrl = TextEditingController(text: 'Lễ tân đã đối chiếu hợp lệ');

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Đối chiếu & Duyệt - ${d['TenBenhNhan'] ?? ''}'),
        content: SizedBox(
          width: 420,
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(
                  controller: cardCtrl,
                  decoration: const InputDecoration(labelText: 'Số thẻ BHYT (15 ký tự)'),
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: noiDkCtrl,
                  decoration: const InputDecoration(labelText: 'Nơi ĐKKCB ban đầu / Cơ sở chuyển đến'),
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: tuNgayCtrl,
                        decoration: const InputDecoration(labelText: 'Từ ngày (YYYY-MM-DD)'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: TextField(
                        controller: denNgayCtrl,
                        decoration: const InputDecoration(labelText: 'Hết hạn (YYYY-MM-DD)'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 8),
                TextField(
                  controller: noteCtrl,
                  decoration: const InputDecoration(labelText: 'Ghi chú duyệt'),
                ),
              ],
            ),
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Hủy')),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: const Text('Xác nhận duyệt'),
          ),
        ],
      ),
    );
    final card = cardCtrl.text.trim();
    final noiDk = noiDkCtrl.text.trim();
    final tuNgay = tuNgayCtrl.text.trim();
    final denNgay = denNgayCtrl.text.trim();
    final note = noteCtrl.text.trim();
    cardCtrl.dispose();
    noiDkCtrl.dispose();
    tuNgayCtrl.dispose();
    denNgayCtrl.dispose();
    noteCtrl.dispose();

    if (ok == true) {
      await _reviewDoc(
        d['id'] as int,
        'da_duyet',
        note: note,
        cardNo: card,
        noiDk: noiDk,
        tuNgay: tuNgay,
        denNgay: denNgay,
      );
    }
  }

  String _docTypeLabel(String type) {
    switch (type) {
      case 'the_bhyt':
        return 'Thẻ BHYT';
      case 'giay_chuyen_tuyen':
        return 'Giấy chuyển tuyến';
      case 'cccd':
        return 'CCCD đối chiếu';
      default:
        return type;
    }
  }

  Color _docTypeColor(String type) {
    switch (type) {
      case 'the_bhyt':
        return Colors.green;
      case 'giay_chuyen_tuyen':
        return Colors.blue;
      default:
        return Colors.indigo;
    }
  }

  @override
  Widget build(BuildContext context) {
    if (_loading) return const Center(child: CircularProgressIndicator());

    final pendingCount = _docs.where((d) => d['trang_thai'] == 'cho_duyet').length;
    final q = _docSearchCtrl.text.trim().toLowerCase();
    final filteredDocs = _docs.where((d) {
      if (_statusFilter != 'all' && d['trang_thai'] != _statusFilter) return false;
      if (_typeFilter != 'all' && d['loai_giay_to'] != _typeFilter) return false;
      if (q.isNotEmpty) {
        final hay =
            '${d['TenBenhNhan'] ?? ''} ${d['so_the_bhyt'] ?? ''} ${d['sdt'] ?? ''} ${d['cccd'] ?? ''} ${d['noi_dk_kcb'] ?? ''}'
                .toLowerCase();
        if (!hay.contains(q)) return false;
      }
      return true;
    }).toList();

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Card(
            margin: const EdgeInsets.only(bottom: 16),
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      const Icon(Icons.verified_user_rounded, color: AppColors.primary),
                      const SizedBox(width: 8),
                      const Expanded(
                        child: Text(
                          'Tra cứu hạn thẻ, đối tượng & mức hưởng BHYT (Chuẩn BHXH)',
                          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
                        ),
                      ),
                      OutlinedButton.icon(
                        onPressed: _scanBhytQr,
                        icon: const Icon(Icons.qr_code_scanner_rounded, size: 17),
                        label: const Text('Quét QR Thẻ'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: _checkCardCtrl,
                          decoration: const InputDecoration(
                            labelText: 'Nhập số thẻ BHYT (VD: DN4790123456789)',
                            isDense: true,
                            border: OutlineInputBorder(),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      ElevatedButton(
                        onPressed: _checkingCard ? null : _checkBhytCard,
                        child: Text(_checkingCard ? 'Đang tra...' : 'Kiểm tra thẻ'),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      SizedBox(
                        width: 220,
                        child: TextField(
                          controller: _noiDkCtrl,
                          decoration: const InputDecoration(
                            labelText: 'Nơi ĐKKCB ban đầu',
                            isDense: true,
                            border: OutlineInputBorder(),
                          ),
                        ),
                      ),
                      SizedBox(
                        width: 150,
                        child: TextField(
                          controller: _tuNgayCtrl,
                          decoration: const InputDecoration(
                            labelText: 'Từ ngày (YYYY-MM-DD)',
                            isDense: true,
                            border: OutlineInputBorder(),
                          ),
                        ),
                      ),
                      SizedBox(
                        width: 150,
                        child: TextField(
                          controller: _denNgayCtrl,
                          decoration: const InputDecoration(
                            labelText: 'Hết hạn (YYYY-MM-DD)',
                            isDense: true,
                            border: OutlineInputBorder(),
                          ),
                        ),
                      ),
                      SizedBox(
                        width: 220,
                        child: DropdownButtonFormField<String>(
                          initialValue: _tuyenKcb,
                          isExpanded: true,
                          decoration: const InputDecoration(
                            labelText: 'Tuyến KCB',
                            isDense: true,
                            border: OutlineInputBorder(),
                          ),
                          items: const [
                            DropdownMenuItem(value: 'dung_tuyen', child: Text('Đúng tuyến / Chuyển tuyến (100%)')),
                            DropdownMenuItem(value: 'thong_tuyen_huyen', child: Text('Thông tuyến huyện (100%)')),
                            DropdownMenuItem(value: 'trai_tuyen_huyen', child: Text('Trái tuyến huyện (70%)')),
                            DropdownMenuItem(value: 'trai_tuyen_tinh', child: Text('Trái tuyến tỉnh (60%)')),
                            DropdownMenuItem(value: 'trai_tuyen_tw', child: Text('Trái tuyến TW (40%)')),
                          ],
                          onChanged: (v) => setState(() => _tuyenKcb = v ?? 'dung_tuyen'),
                        ),
                      ),
                    ],
                  ),
                  if (_checkResult != null) ...[
                    const SizedBox(height: 10),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: (_checkValid ? AppColors.success : AppColors.danger).withValues(alpha: 0.08),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(
                          color: (_checkValid ? AppColors.success : AppColors.danger).withValues(alpha: 0.35),
                        ),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            _checkResult!,
                            style: TextStyle(
                              fontWeight: FontWeight.bold,
                              color: _checkValid ? AppColors.success : AppColors.danger,
                            ),
                          ),
                          if (_checkCardData != null) ...[
                            const SizedBox(height: 6),
                            if (_checkCardData!['ten_doi_tuong'] != null)
                              Text('• Đối tượng: ${_checkCardData!['ma_doi_tuong']} - ${_checkCardData!['ten_doi_tuong']}'),
                            if (_checkCardData!['mo_ta_quyen_loi'] != null)
                              Text('• Quyền lợi (mã ${_checkCardData!['ma_quyen_loi']}): ${_checkCardData!['mo_ta_quyen_loi']}'),
                            if (_checkCardData!['ten_tinh'] != null)
                              Text('• Tỉnh/TP cấp thẻ: ${_checkCardData!['ten_tinh']} (Mã ${_checkCardData!['ma_tinh']})'),
                            if (_checkCardData!['ty_le_chi_tra_thuc_te'] != null)
                              Text('• Tỷ lệ BHYT chi trả dự kiến theo tuyến: ${_checkCardData!['ty_le_chi_tra_thuc_te']}%'),
                            if (_checkValid) ...[
                              const SizedBox(height: 8),
                              OutlinedButton.icon(
                                onPressed: _saveCheckedCardToPatient,
                                icon: const Icon(Icons.save_alt_rounded, size: 16),
                                label: const Text('Lưu thẻ vào hồ sơ BN'),
                              ),
                            ],
                          ],
                        ],
                      ),
                    ),
                  ],
                ],
              ),
            ),
          ),
          Row(
            children: [
              Expanded(
                child: Text(
                  'Hồ sơ BHYT / Chuyển tuyến ($pendingCount chờ duyệt)',
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                ),
              ),
              OutlinedButton.icon(
                onPressed: _openDeskBhytDialog,
                icon: const Icon(Icons.upload_file_rounded, size: 18),
                label: const Text('Tải BHYT hộ BN'),
              ),
              const SizedBox(width: 6),
              IconButton(onPressed: _load, icon: const Icon(Icons.refresh)),
            ],
          ),
          const SizedBox(height: 8),
          TextField(
            controller: _docSearchCtrl,
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(
              hintText: 'Tìm theo tên BN, SĐT, CCCD, số thẻ BHYT, nơi ĐKKCB...',
              prefixIcon: const Icon(Icons.search_rounded),
              isDense: true,
              filled: true,
              fillColor: Colors.white,
              border: OutlineInputBorder(borderRadius: BorderRadius.circular(10)),
            ),
          ),
          const SizedBox(height: 8),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                ChoiceChip(
                  label: Text('Tất cả (${_docs.length})'),
                  selected: _statusFilter == 'all',
                  onSelected: (_) => setState(() => _statusFilter = 'all'),
                ),
                const SizedBox(width: 6),
                ChoiceChip(
                  label: Text('Chờ duyệt ($pendingCount)'),
                  selected: _statusFilter == 'cho_duyet',
                  onSelected: (_) => setState(() => _statusFilter = 'cho_duyet'),
                ),
                const SizedBox(width: 6),
                ChoiceChip(
                  label: const Text('Đã duyệt'),
                  selected: _statusFilter == 'da_duyet',
                  onSelected: (_) => setState(() => _statusFilter = 'da_duyet'),
                ),
                const SizedBox(width: 6),
                ChoiceChip(
                  label: const Text('Từ chối'),
                  selected: _statusFilter == 'tu_choi',
                  onSelected: (_) => setState(() => _statusFilter = 'tu_choi'),
                ),
                const SizedBox(width: 12),
                ChoiceChip(
                  label: const Text('Thẻ BHYT'),
                  selected: _typeFilter == 'the_bhyt',
                  onSelected: (s) => setState(() => _typeFilter = s ? 'the_bhyt' : 'all'),
                ),
                const SizedBox(width: 6),
                ChoiceChip(
                  label: const Text('Chuyển tuyến'),
                  selected: _typeFilter == 'giay_chuyen_tuyen',
                  onSelected: (s) => setState(() => _typeFilter = s ? 'giay_chuyen_tuyen' : 'all'),
                ),
              ],
            ),
          ),
          const SizedBox(height: 8),
          if (filteredDocs.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 12),
              child: Text('Không có hồ sơ BHYT nào phù hợp.', style: AppText.caption),
            )
          else
            ...filteredDocs.map((d) {
              final st = d['trang_thai']?.toString() ?? 'cho_duyet';
              final type = d['loai_giay_to']?.toString() ?? 'the_bhyt';
              final filePath = d['duong_dan_file']?.toString() ?? '';
              return Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              '${d['TenBenhNhan'] ?? ''}',
                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
                            ),
                          ),
                          MediCoreBadge(text: _docTypeLabel(type), color: _docTypeColor(type)),
                          const SizedBox(width: 6),
                          MediCoreBadge(
                            text: st == 'da_duyet'
                                ? 'Đã duyệt'
                                : (st == 'tu_choi' ? 'Từ chối' : 'Chờ duyệt'),
                            color: st == 'da_duyet'
                                ? AppColors.success
                                : (st == 'tu_choi' ? AppColors.danger : AppColors.warning),
                          ),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'Số thẻ: ${d['so_the_bhyt'] ?? '-'} • SĐT: ${d['sdt'] ?? '-'} • CCCD: ${d['cccd'] ?? '-'}',
                        style: AppText.caption,
                      ),
                      if ((d['noi_dk_kcb']?.toString() ?? '').isNotEmpty)
                        Text('Nơi ĐKKCB / Chuyển đến: ${d['noi_dk_kcb']}', style: AppText.caption),
                      if ((d['ghi_chu_duyet']?.toString() ?? '').isNotEmpty)
                        Text('Ghi chú: ${d['ghi_chu_duyet']}', style: const TextStyle(fontSize: 12, color: Colors.black87)),
                      const SizedBox(height: 8),
                      Wrap(
                        spacing: 8,
                        runSpacing: 6,
                        children: [
                          if (filePath.isNotEmpty)
                            OutlinedButton.icon(
                              icon: const Icon(Icons.image_search_rounded, size: 16),
                              label: const Text('Xem chứng từ'),
                              onPressed: () {
                                final url = filePath.startsWith('http') ? filePath : '${ApiConfig.baseUrl}$filePath';
                                showDialog<void>(
                                  context: context,
                                  builder: (ctx) => AlertDialog(
                                    title: Text('Chứng từ BHYT - ${d['TenBenhNhan'] ?? ''}'),
                                    content: SizedBox(
                                      width: 380,
                                      child: Image.network(
                                        url,
                                        fit: BoxFit.contain,
                                        cacheWidth: 1080,
                                        gaplessPlayback: true,
                                        errorBuilder: (_, _, _) => SelectableText('Không tải được ảnh xem trước.\nĐường dẫn: $url'),
                                      ),
                                    ),
                                    actions: [TextButton(onPressed: () => Navigator.pop(ctx), child: const Text('Đóng'))],
                                  ),
                                );
                              },
                            ),
                          if (st == 'cho_duyet') ...[
                            OutlinedButton(
                              style: OutlinedButton.styleFrom(foregroundColor: AppColors.danger),
                              onPressed: () => _openRejectDialog(d),
                              child: const Text('Từ chối'),
                            ),
                            OutlinedButton(
                              onPressed: () => _openApproveVerifyDialog(d),
                              child: const Text('Đối chiếu & Duyệt'),
                            ),
                            ElevatedButton(
                              onPressed: () => _reviewDoc(d['id'] as int, 'da_duyet'),
                              child: const Text('Duyệt'),
                            ),
                          ],
                        ],
                      ),
                    ],
                  ),
                ),
              );
            }),
          const SizedBox(height: 20),
          const Text('Bảng kê tạm ứng nội trú', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
          const SizedBox(height: 8),
          if (_advances.isEmpty)
            const Text('Chưa có hồ sơ tạm ứng nội trú.', style: AppText.caption)
          else
            ..._advances.take(15).map((a) => Card(
                  child: ListTile(
                    title: Text('${a['TenBenhNhan'] ?? ''} • ${a['TenPhong'] ?? ''} (${a['TenKhoa'] ?? ''})'),
                    subtitle: Text('Trạng thái: ${a['TrangThai'] ?? ''} • BHYT: ${a['BHYT'] ?? 'Không'}'),
                  ),
                )),
        ],
      ),
    );
  }
}

class _CreatePatientDialog extends StatefulWidget {
  const _CreatePatientDialog();

  @override
  State<_CreatePatientDialog> createState() => _CreatePatientDialogState();
}

class _CreatePatientDialogState extends State<_CreatePatientDialog> {
  final _hoCtrl = TextEditingController();
  final _tenCtrl = TextEditingController();
  final _sdtCtrl = TextEditingController();
  final _cccdCtrl = TextEditingController();
  final _ngaySinhCtrl = TextEditingController();
  final _bhytCtrl = TextEditingController();
  final _diaChiCtrl = TextEditingController();
  final _cccdQrCtrl = TextEditingController();
  String _gioiTinh = 'Nam';
  bool _saving = false;

  @override
  void dispose() {
    _hoCtrl.dispose();
    _tenCtrl.dispose();
    _sdtCtrl.dispose();
    _cccdCtrl.dispose();
    _ngaySinhCtrl.dispose();
    _bhytCtrl.dispose();
    _diaChiCtrl.dispose();
    _cccdQrCtrl.dispose();
    super.dispose();
  }

  Future<void> _scanCccdQr() async {
    final scanned = await QrCameraScannerDialog.scan(
      context,
      title: 'Quét QR CCCD gắn chip',
      hintText: 'Đưa mã QR trên mặt trước CCCD vào khung ngắm',
    );
    if (scanned == null || scanned.trim().isEmpty || !mounted) return;
    _cccdQrCtrl.text = scanned.trim();
    _parseQr();
  }

  void _parseQr() {
    final parts = _cccdQrCtrl.text.trim().split('|');
    if (parts.length < 6) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Chuỗi QR CCCD không đúng chuẩn (cần phân tách bởi dấu |).')),
      );
      return;
    }
    final fullName = parts[2].trim();
    final nameTokens = fullName.split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    setState(() {
      _cccdCtrl.text = parts[0].trim();
      if (nameTokens.length >= 2) {
        _tenCtrl.text = nameTokens.last;
        _hoCtrl.text = nameTokens.sublist(0, nameTokens.length - 1).join(' ');
      } else if (nameTokens.length == 1) {
        _tenCtrl.text = nameTokens.first;
      }
      final rawDob = parts[3].trim();
      if (rawDob.length == 8 && int.tryParse(rawDob) != null) {
        _ngaySinhCtrl.text = '${rawDob.substring(4, 8)}-${rawDob.substring(2, 4)}-${rawDob.substring(0, 2)}';
      }
      final g = parts[4].trim();
      if (['Nam', 'Nữ', 'Khác'].contains(g)) _gioiTinh = g;
      _diaChiCtrl.text = parts[5].trim();
    });
  }

  Future<void> _submit() async {
    if (_hoCtrl.text.trim().isEmpty || _tenCtrl.text.trim().isEmpty || _sdtCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Vui lòng nhập Họ, Tên và Số điện thoại.')),
      );
      return;
    }
    setState(() => _saving = true);
    try {
      final r = await HospitalApiService.post('/le-tan/benh-nhan', {
        'ho': _hoCtrl.text.trim(),
        'ten': _tenCtrl.text.trim(),
        'sdt': _sdtCtrl.text.trim(),
        if (_cccdCtrl.text.trim().isNotEmpty) 'cccd': _cccdCtrl.text.trim(),
        if (_ngaySinhCtrl.text.trim().isNotEmpty) 'ngaysinh': _ngaySinhCtrl.text.trim(),
        'gioitinh': _gioiTinh,
        if (_bhytCtrl.text.trim().isNotEmpty) 'BHYT': _bhytCtrl.text.trim(),
        if (_diaChiCtrl.text.trim().isNotEmpty) 'diachi': _diaChiCtrl.text.trim(),
      });
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(r['message']?.toString() ?? 'Đã tạo hồ sơ'),
          backgroundColor: r['success'] == true ? AppColors.success : AppColors.danger,
        ),
      );
      Navigator.pop(context, r['success'] == true ? _sdtCtrl.text.trim() : null);
    } catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Lỗi tạo hồ sơ: $e'), backgroundColor: AppColors.danger),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Align(
        alignment: Alignment.bottomCenter,
        heightFactor: 1.0,
        child: ConstrainedBox(
          constraints: BoxConstraints(
            maxWidth: 480,
            maxHeight: MediaQuery.of(context).size.height * 0.88,
          ),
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
              MediaQuery.of(context).viewInsets.bottom + 20,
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
                    'Tạo hồ sơ bệnh nhân mới',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: Color(0xFF102A43)),
                  ),
                  const SizedBox(height: 14),
                  TextField(
                    controller: _cccdQrCtrl,
                    decoration: const InputDecoration(
                      labelText: 'Dán / Quét QR CCCD gắn chip',
                      hintText: '079...|...|Họ Tên|DDMMYYYY|Nam|Địa chỉ',
                      isDense: true,
                    ),
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: _scanCccdQr,
                          icon: const Icon(Icons.qr_code_scanner_rounded, size: 17),
                          label: const Text('Quét QR CCCD'),
                        ),
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: OutlinedButton(
                          onPressed: _parseQr,
                          child: const Text('Tách thông tin QR'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Row(
                    children: [
                      Expanded(child: TextField(controller: _hoCtrl, decoration: const InputDecoration(labelText: 'Họ *'))),
                      const SizedBox(width: 8),
                      Expanded(child: TextField(controller: _tenCtrl, decoration: const InputDecoration(labelText: 'Tên *'))),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _sdtCtrl,
                    keyboardType: TextInputType.phone,
                    decoration: const InputDecoration(labelText: 'Số điện thoại *'),
                  ),
                  const SizedBox(height: 10),
                  TextField(controller: _cccdCtrl, decoration: const InputDecoration(labelText: 'Số CCCD')),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _ngaySinhCtrl,
                    decoration: const InputDecoration(labelText: 'Ngày sinh (YYYY-MM-DD)'),
                  ),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<String>(
                    initialValue: _gioiTinh,
                    isExpanded: true,
                    decoration: const InputDecoration(labelText: 'Giới tính'),
                    items: const [
                      DropdownMenuItem(value: 'Nam', child: Text('Nam')),
                      DropdownMenuItem(value: 'Nữ', child: Text('Nữ')),
                      DropdownMenuItem(value: 'Khác', child: Text('Khác')),
                    ],
                    onChanged: (v) => setState(() => _gioiTinh = v ?? 'Nam'),
                  ),
                  const SizedBox(height: 10),
                  TextField(controller: _bhytCtrl, decoration: const InputDecoration(labelText: 'Số thẻ BHYT (nếu có)')),
                  const SizedBox(height: 10),
                  TextField(controller: _diaChiCtrl, decoration: const InputDecoration(labelText: 'Địa chỉ')),
                  const SizedBox(height: 18),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton(
                          onPressed: _saving ? null : () => Navigator.pop(context),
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
                          onPressed: _saving ? null : _submit,
                          style: FilledButton.styleFrom(
                            backgroundColor: const Color(0xFF0A4D7C),
                            padding: const EdgeInsets.symmetric(vertical: 13),
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                          ),
                          child: Text(_saving ? 'Đang tạo...' : 'Tạo & Đặt lịch'),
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
    );
  }
}

class _WalkInReceptionDialog extends StatefulWidget {
  final String initialQuery;
  final Future<void> Function(Map<String, dynamic> item) onPrintTicket;
  final Future<String?> Function() onCreateNewPatient;

  const _WalkInReceptionDialog({
    required this.initialQuery,
    required this.onPrintTicket,
    required this.onCreateNewPatient,
  });

  @override
  State<_WalkInReceptionDialog> createState() => _WalkInReceptionDialogState();
}

class _WalkInReceptionDialogState extends State<_WalkInReceptionDialog> {
  int _step = 0; // 0: Sổ khám bệnh, 1: Loại & Dịch vụ, 2: Phòng & Bác sĩ, 3: Lộ trình & In
  bool _loadingInit = true;
  bool _searchingBn = false;
  bool _savingBook = false;
  bool _submitting = false;

  final _qCtrl = TextEditingController();
  final _nhomMauCtrl = TextEditingController();
  final _diUngCtrl = TextEditingController();
  final _tienSuCtrl = TextEditingController();
  final _lyDoCtrl = TextEditingController();

  List<Map<String, dynamic>> _patients = [];
  Map<String, dynamic>? _selectedPatient;
  List<Map<String, dynamic>> _schedules = [];
  List<Map<String, dynamic>> _services = [];

  String _hinhThucKham = 'dich_vu'; // bhyt | dich_vu | theo_yeu_cau
  String _selectedDate = DateTime.now().toIso8601String().substring(0, 10);
  bool _autoSwitchedTomorrow = false;
  bool _loadingSchedules = false;
  String? _selectedSpecialty;
  int? _selectedServiceId;
  int? _selectedLlvId;
  bool _autoCheckIn = true;
  bool _isPriority = false;
  String _priorityType = 'Người cao tuổi';
  Map<String, dynamic>? _bookedResult;

  static const _quickSymptoms = [
    'Khám sức khỏe tổng quát',
    'Sốt, ho, đau họng',
    'Đau đầu, chóng mặt',
    'Đau dạ dày, rối loạn tiêu hóa',
    'Tái khám định kỳ theo hẹn',
    'Đau lưng, đau xương khớp',
  ];

  static const _priorityOptions = [
    'Người cao tuổi',
    'Phụ nữ mang thai',
    'Trẻ em (< 6 tuổi)',
    'Người khuyết tật',
    'Thương binh / Chính sách',
  ];

  @override
  void initState() {
    super.initState();
    _qCtrl.text = widget.initialQuery;
    _initData();
  }

  @override
  void dispose() {
    _qCtrl.dispose();
    _nhomMauCtrl.dispose();
    _diUngCtrl.dispose();
    _tienSuCtrl.dispose();
    _lyDoCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadSchedulesForDate(String date, {bool allowFallbackTomorrow = false}) async {
    setState(() => _loadingSchedules = true);
    try {
      final scRes = await HospitalApiService.get(
        '/lich-kham/available?ngay_bat_dau=$date&ngay_ket_thuc=$date&kenh=quay',
      );
      var list = List<Map<String, dynamic>>.from(scRes['data'] ?? []);
      var effectiveDate = date;
      var switched = false;

      if (list.isEmpty && allowFallbackTomorrow) {
        final tmr = DateTime.now().add(const Duration(days: 1)).toIso8601String().substring(0, 10);
        final res2 = await HospitalApiService.get(
          '/lich-kham/available?ngay_bat_dau=$tmr&ngay_ket_thuc=$tmr&kenh=quay',
        );
        final list2 = List<Map<String, dynamic>>.from(res2['data'] ?? []);
        if (list2.isNotEmpty) {
          list = list2;
          effectiveDate = tmr;
          switched = true;
        }
      }

      if (!mounted) return;
      final today = DateTime.now().toIso8601String().substring(0, 10);
      setState(() {
        _selectedDate = effectiveDate;
        _autoSwitchedTomorrow = switched;
        _autoCheckIn = effectiveDate == today;
        _schedules = list;
        _selectedLlvId = list.isNotEmpty ? list.first['MaLichLamViec'] as int? : null;
        _loadingSchedules = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loadingSchedules = false);
    }
  }

  Future<void> _initData() async {
    final today = DateTime.now().toIso8601String().substring(0, 10);
    await _loadSchedulesForDate(today, allowFallbackTomorrow: true);
    try {
      final svRes = await HospitalApiService.get('/dich-vu/bang-gia?loai=kham');
      _services = List<Map<String, dynamic>>.from(svRes['data'] ?? []);
    } catch (_) {}

    if (_qCtrl.text.trim().isNotEmpty) {
      await _searchPatients();
    }
    if (mounted) setState(() => _loadingInit = false);
  }

  Future<void> _pickWalkInDate() async {
    final initial = DateTime.tryParse(_selectedDate) ?? DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime.now(),
      lastDate: DateTime.now().add(const Duration(days: 30)),
    );
    if (picked == null || !mounted) return;
    await _loadSchedulesForDate(picked.toIso8601String().substring(0, 10));
  }

  Future<void> _scanPatientQr() async {
    final scanned = await QrCameraScannerDialog.scan(
      context,
      title: 'Quét QR CCCD / Hồ sơ bệnh nhân',
      hintText: 'Đưa mã QR trên CCCD gắn chip vào khung ngắm',
    );
    if (scanned == null || scanned.trim().isEmpty || !mounted) return;
    var query = scanned.trim();
    if (query.contains('|')) {
      query = query.split('|').first.trim();
    }
    _qCtrl.text = query;
    await _searchPatients();
  }

  Future<void> _searchPatients() async {
    final q = _qCtrl.text.trim();
    if (q.isEmpty) return;
    setState(() => _searchingBn = true);
    try {
      final r = await HospitalApiService.get(
        '/le-tan/benh-nhan?q=${Uri.encodeComponent(q)}',
      );
      if (!mounted) return;
      final list = List<Map<String, dynamic>>.from(r['data'] ?? []);
      setState(() {
        _patients = list;
        _searchingBn = false;
        if (list.isNotEmpty) {
          _applySelectedPatient(list.first);
        } else {
          _selectedPatient = null;
        }
      });
    } catch (_) {
      if (mounted) setState(() => _searchingBn = false);
    }
  }

  void _applySelectedPatient(Map<String, dynamic> p) {
    _selectedPatient = p;
    _nhomMauCtrl.text = p['nhom_mau']?.toString() ?? '';
    _diUngCtrl.text = p['tien_su_di_ung']?.toString() ?? '';
    _tienSuCtrl.text = p['tien_su_benh']?.toString() ?? '';
    final hasBhyt = (p['BHYT']?.toString() ?? '').isNotEmpty;
    _hinhThucKham = hasBhyt ? 'bhyt' : 'dich_vu';
  }

  Future<void> _registerOrUpdateBook() async {
    if (_selectedPatient == null) return;
    setState(() => _savingBook = true);
    try {
      final res = await HospitalApiService.post(
        '/le-tan/benh-nhan/${_selectedPatient!['MaBenhNhan']}/so-kham-benh',
        {
          if (_nhomMauCtrl.text.trim().isNotEmpty) 'nhom_mau': _nhomMauCtrl.text.trim(),
          if (_diUngCtrl.text.trim().isNotEmpty) 'tien_su_di_ung': _diUngCtrl.text.trim(),
          if (_tienSuCtrl.text.trim().isNotEmpty) 'tien_su_benh': _tienSuCtrl.text.trim(),
        },
      );
      if (!mounted) return;
      final bookData = res['data'] is Map ? Map<String, dynamic>.from(res['data'] as Map) : null;
      setState(() {
        _savingBook = false;
        if (bookData != null) {
          _selectedPatient = {
            ..._selectedPatient!,
            'co_so_kham_benh': true,
            'ma_so_kham': bookData['ma_so_kham'],
            'ngay_cap_so': bookData['ngay_cap'],
          };
        }
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(res['message']?.toString() ?? 'Đã cập nhật Sổ khám bệnh'),
          backgroundColor: res['success'] == true ? AppColors.success : AppColors.danger,
        ),
      );
    } catch (e) {
      if (mounted) {
        setState(() => _savingBook = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Lỗi cấp Sổ khám bệnh: $e'), backgroundColor: AppColors.danger),
        );
      }
    }
  }

  Future<void> _submitBooking() async {
    if (_selectedPatient == null || _selectedLlvId == null || _lyDoCtrl.text.trim().isEmpty) {
      return;
    }
    setState(() => _submitting = true);
    try {
      final res = await HospitalApiService.post('/le-tan/dat-lich-quay', {
        'ma_benh_nhan': _selectedPatient!['MaBenhNhan'],
        'ma_lich_lam_viec': _selectedLlvId,
        'ly_do_kham': _lyDoCtrl.text.trim(),
        'hinh_thuc_kham': _hinhThucKham,
        if (_selectedServiceId != null) 'ma_dich_vu': _selectedServiceId,
        'tu_dong_check_in': _autoCheckIn,
        if (_isPriority) 'doi_tuong_uu_tien': _priorityType,
      });
      if (!mounted) return;
      if (res['success'] == true) {
        final data = res['data'] is Map ? Map<String, dynamic>.from(res['data'] as Map) : <String, dynamic>{};
        setState(() {
          _submitting = false;
          _bookedResult = data;
          _step = 3;
        });
      } else {
        setState(() => _submitting = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Không thể đặt lịch'),
            backgroundColor: AppColors.danger,
          ),
        );
      }
    } catch (e) {
      if (mounted) {
        setState(() => _submitting = false);
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Lỗi đặt lịch: $e'), backgroundColor: AppColors.danger),
        );
      }
    }
  }

  Widget _buildStepHeader() {
    const labels = [
      '1. Sổ khám',
      '2. Loại & Dịch vụ',
      '3. Phòng & BS',
      '4. Lộ trình & In',
    ];
    return Row(
      children: List.generate(labels.length, (i) {
        final active = i == _step;
        final done = i < _step;
        final color = done
            ? AppColors.success
            : (active ? Colors.indigo : Colors.grey.shade400);
        return Expanded(
          child: Container(
            margin: EdgeInsets.only(right: i < labels.length - 1 ? 6 : 0),
            padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 4),
            decoration: BoxDecoration(
              color: color.withValues(alpha: active || done ? 0.12 : 0.08),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: color),
            ),
            child: Text(
              labels[i],
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: active || done ? FontWeight.bold : FontWeight.normal,
                color: active || done ? color : Colors.black54,
              ),
            ),
          ),
        );
      }),
    );
  }

  Widget _buildStep1Book() {
    final hasBook = _selectedPatient != null &&
        (_selectedPatient!['co_so_kham_benh'] == true ||
            (_selectedPatient!['ma_so_kham']?.toString() ?? '').isNotEmpty);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        TextField(
          controller: _qCtrl,
          onSubmitted: (_) => _searchPatients(),
          decoration: const InputDecoration(
            labelText: 'Tìm BN (SĐT / CCCD / Mã BN / Mã Sổ)',
            isDense: true,
            border: OutlineInputBorder(),
          ),
        ),
        const SizedBox(height: 8),
        Wrap(
          spacing: 8,
          runSpacing: 6,
          children: [
            OutlinedButton.icon(
              onPressed: _scanPatientQr,
              icon: const Icon(Icons.qr_code_scanner_rounded, size: 17),
              label: const Text('Quét QR'),
            ),
            FilledButton.icon(
              onPressed: _searchingBn ? null : _searchPatients,
              icon: _searchingBn
                  ? const SizedBox(width: 15, height: 15, child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white))
                  : const Icon(Icons.search_rounded, size: 17),
              label: const Text('Tìm BN'),
            ),
            OutlinedButton.icon(
              onPressed: () async {
                final newSdt = await widget.onCreateNewPatient();
                if (newSdt != null && newSdt.isNotEmpty && mounted) {
                  _qCtrl.text = newSdt;
                  await _searchPatients();
                }
              },
              icon: const Icon(Icons.person_add_alt_1_rounded, size: 16),
              label: const Text('BN mới'),
            ),
          ],
        ),
        if (_patients.isNotEmpty) ...[
          const SizedBox(height: 10),
          DropdownButtonFormField<int>(
            initialValue: _selectedPatient?['MaBenhNhan'] as int?,
            isExpanded: true,
            decoration: const InputDecoration(
              labelText: 'Chọn bệnh nhân',
              isDense: true,
              border: OutlineInputBorder(),
            ),
            items: _patients
                .map((p) => DropdownMenuItem<int>(
                      value: p['MaBenhNhan'] as int?,
                      child: Text('#${p['MaBenhNhan']} - ${p['HoTen']} (${p['sdt'] ?? ''})'),
                    ))
                .toList(),
            onChanged: (id) {
              final p = _patients.firstWhere((e) => e['MaBenhNhan'] == id);
              setState(() => _applySelectedPatient(p));
            },
          ),
        ],
        if (_selectedPatient != null) ...[
          const SizedBox(height: 12),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: (hasBook ? AppColors.success : AppColors.warning).withValues(alpha: 0.08),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(
                color: (hasBook ? AppColors.success : AppColors.warning).withValues(alpha: 0.4),
              ),
            ),
            child: Row(
              children: [
                Icon(
                  hasBook ? Icons.menu_book_rounded : Icons.note_add_rounded,
                  color: hasBook ? AppColors.success : AppColors.warning,
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        hasBook
                            ? 'Đã có Sổ khám bệnh: ${_selectedPatient!['ma_so_kham']}'
                            : 'Bệnh nhân chưa có Sổ khám bệnh',
                        style: TextStyle(
                          fontWeight: FontWeight.bold,
                          color: hasBook ? AppColors.success : Colors.deepOrange,
                        ),
                      ),
                      Text(
                        hasBook
                            ? 'Ngày cấp: ${_selectedPatient!['ngay_cap_so'] ?? '-'} • BHYT: ${_selectedPatient!['BHYT'] ?? 'Không'}'
                            : 'Bấm "Cấp Sổ khám bệnh" bên cạnh hoặc hệ thống sẽ tự cấp khi hoàn tất.',
                        style: const TextStyle(fontSize: 12),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 6),
                ElevatedButton(
                  onPressed: _savingBook ? null : _registerOrUpdateBook,
                  child: Text(_savingBook
                      ? 'Đang lưu...'
                      : (hasBook ? 'Cập nhật sổ' : 'Cấp Sổ khám bệnh')),
                ),
              ],
            ),
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: TextField(
                  controller: _nhomMauCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Nhóm máu (nếu biết)',
                    isDense: true,
                    border: OutlineInputBorder(),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                flex: 2,
                child: TextField(
                  controller: _diUngCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Tiền sử dị ứng thuốc / thức ăn',
                    isDense: true,
                    border: OutlineInputBorder(),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 8),
          TextField(
            controller: _tienSuCtrl,
            decoration: const InputDecoration(
              labelText: 'Bệnh nền / Tiền sử bệnh',
              isDense: true,
              border: OutlineInputBorder(),
            ),
          ),
        ],
      ],
    );
  }

  Widget _buildStep2Service() {
    final specialties = _schedules
        .map((s) => s['ChuyenKhoa']?.toString() ?? '')
        .where((e) => e.isNotEmpty)
        .toSet()
        .toList();

    final filteredServices = _selectedSpecialty == null
        ? _services
        : _services
            .where((s) =>
                (s['TenKhoa']?.toString() ?? '').toLowerCase() ==
                _selectedSpecialty!.toLowerCase())
            .toList();
    final serviceList = filteredServices.isNotEmpty ? filteredServices : _services;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        const Text('1. Chọn hình thức khám', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 13)),
        const SizedBox(height: 6),
        Wrap(
          spacing: 8,
          children: [
            ChoiceChip(
              label: const Text('Khám BHYT'),
              selected: _hinhThucKham == 'bhyt',
              onSelected: (_) => setState(() => _hinhThucKham = 'bhyt'),
            ),
            ChoiceChip(
              label: const Text('Khám Dịch vụ'),
              selected: _hinhThucKham == 'dich_vu',
              onSelected: (_) => setState(() => _hinhThucKham = 'dich_vu'),
            ),
            ChoiceChip(
              label: const Text('Khám Theo yêu cầu'),
              selected: _hinhThucKham == 'theo_yeu_cau',
              onSelected: (_) => setState(() => _hinhThucKham = 'theo_yeu_cau'),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(
              child: Text(
                'Ngày khám: $_selectedDate${_autoSwitchedTomorrow ? ' (Tự chuyển sang ngày mai vì hôm nay đã hết ca)' : ''}',
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: Colors.indigo),
              ),
            ),
            OutlinedButton.icon(
              onPressed: _loadingSchedules ? null : _pickWalkInDate,
              icon: const Icon(Icons.calendar_month_rounded, size: 16),
              label: const Text('Đổi ngày'),
            ),
          ],
        ),
        const SizedBox(height: 10),
        if (specialties.isNotEmpty) ...[
          DropdownButtonFormField<String?>(
            initialValue: specialties.contains(_selectedSpecialty) ? _selectedSpecialty : null,
            isExpanded: true,
            decoration: const InputDecoration(
              labelText: '2. Chọn Chuyên khoa khám',
              isDense: true,
              border: OutlineInputBorder(),
            ),
            items: [
              const DropdownMenuItem<String?>(value: null, child: Text('Tất cả chuyên khoa')),
              ...specialties.map((sp) => DropdownMenuItem<String?>(value: sp, child: Text(sp))),
            ],
            onChanged: (v) {
              setState(() {
                _selectedSpecialty = v;
                final matching = _schedules.where((s) => v == null || s['ChuyenKhoa'] == v).toList();
                if (matching.isNotEmpty) {
                  _selectedLlvId = matching.first['MaLichLamViec'] as int?;
                }
              });
            },
          ),
          const SizedBox(height: 10),
        ],
        if (serviceList.isNotEmpty) ...[
          DropdownButtonFormField<int?>(
            initialValue: serviceList.any((s) => s['MaDichVu'] == _selectedServiceId) ? _selectedServiceId : null,
            isExpanded: true,
            decoration: const InputDecoration(
              labelText: '3. Chọn Dịch vụ / Gói khám (tùy chọn)',
              isDense: true,
              border: OutlineInputBorder(),
            ),
            items: [
              const DropdownMenuItem<int?>(value: null, child: Text('Khám lâm sàng tiêu chuẩn')),
              ...serviceList.map((sv) => DropdownMenuItem<int?>(
                    value: sv['MaDichVu'] as int?,
                    child: Text('${sv['TenDichVu']} (${sv['Gia'] ?? 0}đ)'),
                  )),
            ],
            onChanged: (v) => setState(() => _selectedServiceId = v),
          ),
          const SizedBox(height: 10),
        ],
        const Text('Chọn nhanh triệu chứng / lý do khám:', style: TextStyle(fontSize: 12, color: Colors.black54)),
        const SizedBox(height: 6),
        Wrap(
          spacing: 6,
          runSpacing: 6,
          children: _quickSymptoms
              .map((sym) => ActionChip(
                    label: Text(sym, style: const TextStyle(fontSize: 11.5)),
                    onPressed: () => setState(() => _lyDoCtrl.text = sym),
                  ))
              .toList(),
        ),
        const SizedBox(height: 8),
        TextField(
          controller: _lyDoCtrl,
          maxLines: 2,
          decoration: const InputDecoration(
            labelText: '4. Lý do khám / Triệu chứng chính *',
            hintText: 'VD: Đau đầu, sốt nhẹ 2 ngày, tái khám huyết áp...',
            border: OutlineInputBorder(),
          ),
        ),
      ],
    );
  }

  Widget _buildStep3RoomAndDoctor() {
    final matching = _schedules
        .where((s) => _selectedSpecialty == null || s['ChuyenKhoa'] == _selectedSpecialty)
        .toList();
    final list = matching.isNotEmpty ? matching : _schedules;
    if (list.isNotEmpty && !list.any((s) => s['MaLichLamViec'] == _selectedLlvId)) {
      _selectedLlvId = list.first['MaLichLamViec'] as int?;
    }

    Map<String, dynamic>? chosenSchedule;
    if (_selectedLlvId != null && list.isNotEmpty) {
      chosenSchedule = list.firstWhere(
        (s) => s['MaLichLamViec'] == _selectedLlvId,
        orElse: () => list.first,
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        Row(
          children: [
            Expanded(
              child: Text(
                'Chọn Phòng khám & Bác sĩ ngày $_selectedDate (${list.length} ca trống)',
                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
              ),
            ),
            TextButton.icon(
              onPressed: _loadingSchedules ? null : _pickWalkInDate,
              icon: const Icon(Icons.date_range_rounded, size: 16),
              label: const Text('Đổi ngày'),
            ),
          ],
        ),
        if (list.isEmpty)
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: Colors.orange.shade50,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: Colors.orange.shade200),
            ),
            child: const Text(
              'Không còn ca khám trống cho ngày này. Vui lòng bấm "Đổi ngày" để chọn ngày khám tiếp theo.',
              style: TextStyle(fontSize: 12.5, color: Colors.deepOrange),
            ),
          )
        else
          ConstrainedBox(
            constraints: const BoxConstraints(maxHeight: 200),
            child: ListView.builder(
              shrinkWrap: true,
              itemCount: list.length,
              itemBuilder: (_, idx) {
                final s = list[idx];
                final isSelected = s['MaLichLamViec'] == _selectedLlvId;
                return InkWell(
                  onTap: () => setState(() => _selectedLlvId = s['MaLichLamViec'] as int?),
                  borderRadius: BorderRadius.circular(8),
                  child: Container(
                    margin: const EdgeInsets.only(bottom: 6),
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: isSelected ? Colors.indigo.withValues(alpha: 0.08) : Colors.white,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: isSelected ? Colors.indigo : Colors.grey.shade300,
                        width: isSelected ? 1.6 : 1,
                      ),
                    ),
                    child: Row(
                      children: [
                        Icon(
                          isSelected ? Icons.radio_button_checked : Icons.radio_button_off,
                          color: isSelected ? Colors.indigo : Colors.grey,
                          size: 20,
                        ),
                        const SizedBox(width: 8),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '${s['TenPhong'] ?? 'Phòng khám'} • BS. ${s['TenBacSi']}',
                                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 13),
                              ),
                              Text(
                                '${s['ChuyenKhoa'] ?? 'Đa khoa'} • Ca ${s['TenCa']} (${s['GioBatDau'] ?? ''} - ${s['GioKetThuc'] ?? ''})',
                                style: const TextStyle(fontSize: 11.5, color: Colors.black54),
                              ),
                            ],
                          ),
                        ),
                        MediCoreBadge(
                          text: 'Còn ${s['SoChoTrong'] ?? '?'} chỗ',
                          color: AppColors.success,
                        ),
                      ],
                    ),
                  ),
                );
              },
            ),
          ),
        if (chosenSchedule != null) ...[
          const SizedBox(height: 8),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: Colors.blue.withValues(alpha: 0.06),
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: Colors.blue.withValues(alpha: 0.3)),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Tóm tắt: ${_selectedPatient?['HoTen'] ?? ''} (${_selectedPatient?['ma_so_kham'] ?? 'Tự cấp sổ mới'})',
                  style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12.5),
                ),
                Text(
                  'Phòng chỉ định: ${chosenSchedule['TenPhong'] ?? 'Theo phân công'} • BS. ${chosenSchedule['TenBacSi']}',
                  style: const TextStyle(fontWeight: FontWeight.w600, color: Colors.indigo, fontSize: 12.5),
                ),
                Text(
                  'Hình thức: ${_hinhThucKham == 'bhyt' ? 'Khám BHYT' : (_hinhThucKham == 'theo_yeu_cau' ? 'Theo yêu cầu' : 'Dịch vụ')} • Lý do: ${_lyDoCtrl.text.trim()}',
                  style: const TextStyle(fontSize: 12),
                ),
              ],
            ),
          ),
        ],
        const SizedBox(height: 8),
        SwitchListTile(
          contentPadding: EdgeInsets.zero,
          title: const Text('Check-in & Cấp Số Thứ Tự ngay tại quầy'),
          subtitle: const Text('Bệnh nhân vào thẳng bàn Sinh hiệu & Phòng khám'),
          value: _autoCheckIn,
          onChanged: (v) => setState(() => _autoCheckIn = v),
        ),
        SwitchListTile(
          contentPadding: EdgeInsets.zero,
          title: const Text('Đối tượng ưu tiên'),
          value: _isPriority,
          onChanged: (v) => setState(() => _isPriority = v),
        ),
        if (_isPriority)
          DropdownButtonFormField<String>(
            initialValue: _priorityType,
            decoration: const InputDecoration(
              labelText: 'Loại đối tượng ưu tiên',
              isDense: true,
              border: OutlineInputBorder(),
            ),
            items: _priorityOptions.map((o) => DropdownMenuItem(value: o, child: Text(o))).toList(),
            onChanged: (v) => setState(() => _priorityType = v ?? _priorityOptions.first),
          ),
      ],
    );
  }

  Widget _buildStep4Result() {
    final d = _bookedResult ?? {};
    final loTrinh = (d['lo_trinh_kham'] is List)
        ? List<Map<String, dynamic>>.from((d['lo_trinh_kham'] as List).map((e) => Map<String, dynamic>.from(e as Map)))
        : <Map<String, dynamic>>[
            {'buoc': 1, 'dia_diem': 'Quầy Lễ tân', 'noi_dung': 'Nhận Sổ khám bệnh (${d['ma_so_kham'] ?? ''}) & Phiếu STT'},
            {'buoc': 2, 'dia_diem': 'Bàn Điều dưỡng / Sinh hiệu', 'noi_dung': 'Đo huyết áp, nhiệt độ, mạch, SpO2'},
            {'buoc': 3, 'dia_diem': d['TenPhong'] ?? 'Phòng khám', 'noi_dung': 'Chờ gọi số #${d['SoThuTu'] ?? '-'} và khám với BS. ${d['TenBacSi'] ?? ''}'},
            {'buoc': 4, 'dia_diem': 'Khu Cận lâm sàng (nếu có)', 'noi_dung': 'Thực hiện XN / CĐHA theo chỉ định rồi quay lại phòng khám'},
            {'buoc': 5, 'dia_diem': 'Quầy Thu ngân', 'noi_dung': 'Đối chiếu BHYT / Thanh toán viện phí'},
            {'buoc': 6, 'dia_diem': 'Quầy Dược', 'noi_dung': 'Nhận thuốc theo toa & hướng dẫn sử dụng'},
          ];

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: double.infinity,
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: AppColors.success.withValues(alpha: 0.08),
            borderRadius: BorderRadius.circular(10),
            border: Border.all(color: AppColors.success.withValues(alpha: 0.4)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Icon(Icons.check_circle_rounded, color: AppColors.success),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'Tiếp nhận thành công • STT #${d['SoThuTu'] ?? '-'}',
                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16, color: AppColors.success),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Text('• Sổ khám bệnh: ${d['ma_so_kham'] ?? '-'} • Mã LK: #${d['MaLichKham'] ?? ''}'),
              Text('• Phòng khám: ${d['TenPhong'] ?? 'Theo phân công'} (BS. ${d['TenBacSi'] ?? ''})',
                  style: const TextStyle(fontWeight: FontWeight.bold)),
              Text('• Ca khám: ${d['TenCa'] ?? ''} (${d['gio_bat_dau'] ?? ''} - ${d['gio_ket_thuc'] ?? ''})'),
              if ((d['TenDichVu']?.toString() ?? '').isNotEmpty)
                Text('• Dịch vụ: ${d['TenDichVu']} (${d['TongTien'] ?? 0}đ)'),
            ],
          ),
        ),
        const SizedBox(height: 12),
        const Text(
          'LỘ TRÌNH HƯỚNG DẪN BỆNH NHÂN HOÀN THÀNH KHÁM',
          style: TextStyle(fontWeight: FontWeight.bold, fontSize: 12.5, color: Colors.indigo),
        ),
        const SizedBox(height: 8),
        ...loTrinh.map(
          (step) => Container(
            margin: const EdgeInsets.only(bottom: 6),
            padding: const EdgeInsets.all(8),
            decoration: BoxDecoration(
              color: Colors.grey.shade50,
              borderRadius: BorderRadius.circular(8),
              border: Border.all(color: Colors.grey.shade300),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                CircleAvatar(
                  radius: 11,
                  backgroundColor: Colors.indigo,
                  foregroundColor: Colors.white,
                  child: Text('${step['buoc']}', style: const TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(step['dia_diem']?.toString() ?? '', style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 12.5)),
                      Text(step['noi_dung']?.toString() ?? '', style: const TextStyle(fontSize: 12, color: Colors.black87)),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Align(
        alignment: Alignment.bottomCenter,
        heightFactor: 1.0,
        child: ConstrainedBox(
          constraints: BoxConstraints(
            maxWidth: 540,
            maxHeight: MediaQuery.of(context).size.height * 0.90,
          ),
          child: Container(
            width: double.infinity,
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
            ),
            padding: EdgeInsets.fromLTRB(
              18,
              14,
              18,
              MediaQuery.of(context).viewInsets.bottom + 18,
            ),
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
                const SizedBox(height: 12),
                const Text(
                  'Đặt lịch & Tiếp nhận tại quầy (4 bước)',
                  style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF102A43)),
                ),
                const SizedBox(height: 12),
                Flexible(
                  child: _loadingInit
                      ? const SizedBox(height: 180, child: Center(child: CircularProgressIndicator()))
                      : SingleChildScrollView(
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              _buildStepHeader(),
                              const SizedBox(height: 14),
                              if (_step == 0) _buildStep1Book(),
                              if (_step == 1) _buildStep2Service(),
                              if (_step == 2) _buildStep3RoomAndDoctor(),
                              if (_step == 3) _buildStep4Result(),
                            ],
                          ),
                        ),
                ),
                const SizedBox(height: 12),
                Wrap(
                  alignment: WrapAlignment.end,
                  spacing: 8,
                  runSpacing: 8,
                  children: [
                    if (_step < 3) ...[
                      TextButton(
                        onPressed: _submitting ? null : () => Navigator.pop(context, false),
                        child: const Text('Đóng'),
                      ),
                      if (_step > 0)
                        OutlinedButton(
                          onPressed: _submitting ? null : () => setState(() => _step -= 1),
                          child: const Text('Quay lại'),
                        ),
                      if (_step == 0)
                        FilledButton(
                          onPressed: _selectedPatient == null ? null : () => setState(() => _step = 1),
                          child: const Text('Tiếp tục: Chọn loại khám'),
                        ),
                      if (_step == 1)
                        FilledButton(
                          onPressed: () {
                            if (_lyDoCtrl.text.trim().isEmpty) {
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(content: Text('Vui lòng nhập lý do khám')),
                              );
                              return;
                            }
                            setState(() => _step = 2);
                          },
                          child: const Text('Tiếp tục: Phòng & BS'),
                        ),
                      if (_step == 2)
                        FilledButton.icon(
                          onPressed: _submitting || _selectedLlvId == null ? null : _submitBooking,
                          icon: const Icon(Icons.check_rounded, size: 18),
                          label: Text(_submitting ? 'Đang đặt lịch...' : 'Xác nhận đặt lịch'),
                        ),
                    ] else ...[
                      OutlinedButton.icon(
                        onPressed: _bookedResult == null ? null : () => widget.onPrintTicket(_bookedResult!),
                        icon: const Icon(Icons.print_rounded, size: 18),
                        label: const Text('In phiếu hướng dẫn'),
                      ),
                      FilledButton(
                        onPressed: () => Navigator.pop(context, true),
                        child: const Text('Hoàn tất'),
                      ),
                    ],
                  ],
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
