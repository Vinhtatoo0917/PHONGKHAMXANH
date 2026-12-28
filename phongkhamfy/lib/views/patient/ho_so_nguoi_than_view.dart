import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';
import 'so_kham_benh_view.dart';

class HoSoNguoiThanView extends StatefulWidget {
  const HoSoNguoiThanView({super.key});

  @override
  State<HoSoNguoiThanView> createState() => _HoSoNguoiThanViewState();
}

class _HoSoNguoiThanViewState extends State<HoSoNguoiThanView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  static const List<String> _genders = ['Nam', 'Nữ', 'Khác'];
  static const List<String> _relations = [
    'Bản thân',
    'Con',
    'Bố / Mẹ',
    'Vợ / Chồng',
    'Người thân',
    'Khác',
  ];
  static const List<String> _bloodTypes = [
    'O+',
    'A+',
    'B+',
    'AB+',
    'O-',
    'A-',
    'B-',
    'AB-',
  ];

  final TextEditingController _searchCtrl = TextEditingController();
  List<Map<String, dynamic>> _profiles = [];
  bool _loading = true;
  String? _error;
  String _query = '';

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  String _formatDateVi(dynamic raw) {
    final dt = DateTime.tryParse(raw?.toString() ?? '');
    return dt != null ? DateFormat('dd/MM/yyyy').format(dt) : (raw?.toString() ?? '—');
  }

  String _initials(Map<String, dynamic> p) {
    final full = '${p['ho'] ?? ''} ${p['ten'] ?? ''}'.trim();
    if (full.isEmpty) return 'BN';
    final parts = full.split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await HospitalApiService.get('/benhnhan/ho-so');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is List) {
        setState(() {
          _profiles = (res['data'] as List)
              .whereType<Map>()
              .map((e) => Map<String, dynamic>.from(e))
              .toList();
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được danh sách hồ sơ';
          _loading = false;
        });
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = 'Lỗi kết nối: ${e.toString().replaceFirst('Exception: ', '')}';
        _loading = false;
      });
    }
  }

  void _snack(String msg, bool ok) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(msg),
        backgroundColor: ok ? const Color(0xFF0F766E) : const Color(0xFFDC2626),
      ),
    );
  }

  InputDecoration _fieldDecor(String label, {String? hint, Widget? suffixIcon}) {
    return InputDecoration(
      labelText: label,
      hintText: hint,
      suffixIcon: suffixIcon,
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

  Future<void> _showCreateSheet() async {
    final hoCtrl = TextEditingController();
    final tenCtrl = TextEditingController();
    final dobCtrl = TextEditingController(text: '1995-01-01');
    final cccdCtrl = TextEditingController();
    final bhytCtrl = TextEditingController();
    final sdtCtrl = TextEditingController();
    final diachiCtrl = TextEditingController();
    final diungCtrl = TextEditingController(text: 'Không');
    final khanTenCtrl = TextEditingController();
    final khanSdtCtrl = TextEditingController();
    String gioitinh = 'Nam';
    String quanHe = 'Con';
    String nhomMau = 'O+';
    bool submitting = false;
    String? formError;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Container(
                margin: const EdgeInsets.only(top: 36),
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
                        const Text(
                          'Tạo hồ sơ người thân mới',
                          style: TextStyle(
                            fontSize: 17.5,
                            fontWeight: FontWeight.w800,
                            color: _ink,
                          ),
                        ),
                        const SizedBox(height: 4),
                        const Text(
                          'Hệ thống sẽ tự động cấp Mã Sổ khám bệnh (SKB) để đặt lịch và lưu lịch sử khám riêng.',
                          style: TextStyle(fontSize: 12, color: _muted),
                        ),
                        const SizedBox(height: 14),
                        Row(
                          children: [
                            Expanded(
                              flex: 3,
                              child: TextField(
                                controller: hoCtrl,
                                onChanged: (_) => setS(() => formError = null),
                                decoration: _fieldDecor('Họ & tên đệm *', hint: 'VD: Nguyễn Văn'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              flex: 2,
                              child: TextField(
                                controller: tenCtrl,
                                onChanged: (_) => setS(() => formError = null),
                                decoration: _fieldDecor('Tên *', hint: 'VD: An'),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: dobCtrl,
                          readOnly: true,
                          onTap: () async {
                            final initial = DateTime.tryParse(dobCtrl.text.trim()) ?? DateTime(1995, 1, 1);
                            final picked = await showDatePicker(
                              context: ctx,
                              initialDate: initial,
                              firstDate: DateTime(1900),
                              lastDate: DateTime.now(),
                            );
                            if (!ctx.mounted) return;
                            if (picked != null) {
                              setS(() {
                                dobCtrl.text = DateFormat('yyyy-MM-dd').format(picked);
                                formError = null;
                              });
                            }
                          },
                          decoration: _fieldDecor(
                            'Ngày sinh *',
                            suffixIcon: const Icon(Icons.calendar_today_rounded, size: 18, color: _brandBlue),
                          ),
                        ),
                        const SizedBox(height: 12),
                        const Text('Giới tính', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _muted)),
                        const SizedBox(height: 6),
                        Row(
                          children: _genders.map((g) {
                            final sel = gioitinh == g;
                            return Expanded(
                              child: Padding(
                                padding: EdgeInsets.only(right: g != _genders.last ? 8 : 0),
                                child: GestureDetector(
                                  onTap: () => setS(() => gioitinh = g),
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(vertical: 9),
                                    alignment: Alignment.center,
                                    decoration: BoxDecoration(
                                      color: sel ? _brandBlue : _bg,
                                      borderRadius: BorderRadius.circular(10),
                                      border: Border.all(color: sel ? _brandBlue : const Color(0xFFD9E2EC)),
                                    ),
                                    child: Text(
                                      g,
                                      style: TextStyle(
                                        fontSize: 12.5,
                                        fontWeight: FontWeight.w800,
                                        color: sel ? Colors.white : _ink,
                                      ),
                                    ),
                                  ),
                                ),
                              ),
                            );
                          }).toList(),
                        ),
                        const SizedBox(height: 12),
                        const Text('Quan hệ với chủ tài khoản', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: _muted)),
                        const SizedBox(height: 6),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: _relations.map((r) {
                            final sel = quanHe == r;
                            return GestureDetector(
                              onTap: () => setS(() => quanHe = r),
                              child: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 6),
                                decoration: BoxDecoration(
                                  color: sel ? _brandBlue : _bg,
                                  borderRadius: BorderRadius.circular(10),
                                  border: Border.all(color: sel ? _brandBlue : const Color(0xFFD9E2EC)),
                                ),
                                child: Text(
                                  r,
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
                        Row(
                          children: [
                            Expanded(
                              child: DropdownButtonFormField<String>(
                                initialValue: nhomMau,
                                decoration: _fieldDecor('Nhóm máu'),
                                items: _bloodTypes.map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                                onChanged: (v) => setS(() => nhomMau = v ?? 'O+'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              flex: 2,
                              child: TextField(
                                controller: sdtCtrl,
                                keyboardType: TextInputType.phone,
                                decoration: _fieldDecor('SĐT liên hệ', hint: 'Mặc định theo TK'),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: cccdCtrl,
                          keyboardType: TextInputType.number,
                          decoration: _fieldDecor('Số CCCD (12 số)', hint: 'Tùy chọn (khóa định danh sau khi lưu)'),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: bhytCtrl,
                          decoration: _fieldDecor('Số thẻ BHYT', hint: 'VD: DN4791234567890'),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: diachiCtrl,
                          decoration: _fieldDecor('Địa chỉ cư trú'),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: diungCtrl,
                          decoration: _fieldDecor('Tiền sử dị ứng thuốc / thức ăn'),
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            Expanded(
                              child: TextField(
                                controller: khanTenCtrl,
                                decoration: _fieldDecor('Người liên hệ khẩn'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: TextField(
                                controller: khanSdtCtrl,
                                keyboardType: TextInputType.phone,
                                decoration: _fieldDecor('SĐT khẩn cấp'),
                              ),
                            ),
                          ],
                        ),
                        if (formError != null) ...[
                          const SizedBox(height: 10),
                          Text(
                            formError!,
                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFFDC2626)),
                          ),
                        ],
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: submitting ? null : () => Navigator.pop(ctx),
                                style: OutlinedButton.styleFrom(
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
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
                                        if (hoCtrl.text.trim().isEmpty || tenCtrl.text.trim().isEmpty || dobCtrl.text.trim().isEmpty) {
                                          setS(() => formError = 'Vui lòng nhập đầy đủ Họ, Tên và Ngày sinh.');
                                          return;
                                        }
                                        setS(() => submitting = true);
                                        try {
                                          final res = await HospitalApiService.post('/benhnhan/ho-so', {
                                            'ho': hoCtrl.text.trim(),
                                            'ten': tenCtrl.text.trim(),
                                            'ngaysinh': dobCtrl.text.trim(),
                                            'gioitinh': gioitinh,
                                            'quan_he': quanHe,
                                            'nhom_mau': nhomMau,
                                            if (cccdCtrl.text.trim().isNotEmpty) 'cccd': cccdCtrl.text.trim(),
                                            if (bhytCtrl.text.trim().isNotEmpty) 'BHYT': bhytCtrl.text.trim(),
                                            if (sdtCtrl.text.trim().isNotEmpty) 'sdt_lien_he': sdtCtrl.text.trim(),
                                            if (diachiCtrl.text.trim().isNotEmpty) 'diachi': diachiCtrl.text.trim(),
                                            'tien_su_di_ung': diungCtrl.text.trim(),
                                            if (khanTenCtrl.text.trim().isNotEmpty) 'nguoi_lien_he_khan': khanTenCtrl.text.trim(),
                                            if (khanSdtCtrl.text.trim().isNotEmpty) 'sdt_khan_cap': khanSdtCtrl.text.trim(),
                                          });
                                          if (!ctx.mounted) return;
                                          if (res['success'] == true) {
                                            FocusManager.instance.primaryFocus?.unfocus();
                                            Navigator.pop(ctx);
                                            _snack(res['message']?.toString() ?? 'Đã tạo hồ sơ thành công', true);
                                            _load();
                                          } else {
                                            setS(() {
                                              submitting = false;
                                              formError = res['message']?.toString() ?? 'Tạo hồ sơ thất bại';
                                            });
                                          }
                                        } catch (e) {
                                          if (!ctx.mounted) return;
                                          setS(() {
                                            submitting = false;
                                            formError = e.toString().replaceFirst('Exception: ', '');
                                          });
                                        }
                                      },
                                icon: submitting
                                    ? const SizedBox(
                                        width: 15,
                                        height: 15,
                                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                      )
                                    : const Icon(Icons.person_add_alt_1_rounded, size: 17),
                                label: Text(
                                  submitting ? 'Đang tạo...' : 'Tạo hồ sơ',
                                  style: const TextStyle(fontWeight: FontWeight.w800),
                                ),
                                style: FilledButton.styleFrom(
                                  backgroundColor: _brandBlue,
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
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

    Future<void>.delayed(const Duration(milliseconds: 1500), () {
      hoCtrl.dispose();
      tenCtrl.dispose();
      dobCtrl.dispose();
      cccdCtrl.dispose();
      bhytCtrl.dispose();
      sdtCtrl.dispose();
      diachiCtrl.dispose();
      diungCtrl.dispose();
      khanTenCtrl.dispose();
      khanSdtCtrl.dispose();
    });
  }

  Future<void> _showLinkSheet() async {
    final skbCtrl = TextEditingController();
    final cccdCtrl = TextEditingController();
    final dobCtrl = TextEditingController();
    final sdtCtrl = TextEditingController();
    String quanHe = 'Bố / Mẹ';
    bool submitting = false;
    String? formError;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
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
                        const Text(
                          'Liên kết hồ sơ đã từng khám',
                          style: TextStyle(fontSize: 17.5, fontWeight: FontWeight.w800, color: _ink),
                        ),
                        const SizedBox(height: 8),
                        Container(
                          padding: const EdgeInsets.all(11),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: const Color(0xFFBFDBFE)),
                          ),
                          child: const Row(
                            children: [
                              Icon(Icons.verified_user_outlined, size: 18, color: _brandBlue),
                              SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  'Nhập Mã Sổ khám bệnh (VD: SKB-000001) hoặc số CCCD kèm Ngày sinh & SĐT đã đăng ký tại quầy Lễ tân để xác thực bảo mật.',
                                  style: TextStyle(fontSize: 12, color: _brandDark),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 14),
                        TextField(
                          controller: skbCtrl,
                          onChanged: (_) => setS(() => formError = null),
                          decoration: _fieldDecor('Mã Sổ khám bệnh (SKB-...)'),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: cccdCtrl,
                          keyboardType: TextInputType.number,
                          onChanged: (_) => setS(() => formError = null),
                          decoration: _fieldDecor('Hoặc số CCCD (12 số)'),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: dobCtrl,
                          readOnly: true,
                          onTap: () async {
                            final initial = DateTime.tryParse(dobCtrl.text.trim()) ?? DateTime(1990, 1, 1);
                            final picked = await showDatePicker(
                              context: ctx,
                              initialDate: initial,
                              firstDate: DateTime(1900),
                              lastDate: DateTime.now(),
                            );
                            if (!ctx.mounted) return;
                            if (picked != null) {
                              setS(() {
                                dobCtrl.text = DateFormat('yyyy-MM-dd').format(picked);
                                formError = null;
                              });
                            }
                          },
                          decoration: _fieldDecor(
                            'Ngày sinh xác thực *',
                            suffixIcon: const Icon(Icons.calendar_today_rounded, size: 18, color: _brandBlue),
                          ),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: sdtCtrl,
                          keyboardType: TextInputType.phone,
                          decoration: _fieldDecor('SĐT đã đăng ký tại quầy (nếu có)'),
                        ),
                        const SizedBox(height: 12),
                        DropdownButtonFormField<String>(
                          initialValue: quanHe,
                          decoration: _fieldDecor('Quan hệ'),
                          items: _relations.map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                          onChanged: (v) => setS(() => quanHe = v ?? 'Người thân'),
                        ),
                        if (formError != null) ...[
                          const SizedBox(height: 10),
                          Text(
                            formError!,
                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFFDC2626)),
                          ),
                        ],
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: submitting ? null : () => Navigator.pop(ctx),
                                style: OutlinedButton.styleFrom(
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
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
                                        if (skbCtrl.text.trim().isEmpty && cccdCtrl.text.trim().isEmpty) {
                                          setS(() => formError = 'Vui lòng nhập Mã Sổ khám bệnh hoặc số CCCD.');
                                          return;
                                        }
                                        if (dobCtrl.text.trim().isEmpty) {
                                          setS(() => formError = 'Vui lòng chọn Ngày sinh để xác thực hồ sơ.');
                                          return;
                                        }
                                        setS(() => submitting = true);
                                        try {
                                          final res = await HospitalApiService.post('/benhnhan/lien-ket-ho-so', {
                                            if (skbCtrl.text.trim().isNotEmpty) 'ma_so_kham': skbCtrl.text.trim(),
                                            if (cccdCtrl.text.trim().isNotEmpty) 'cccd': cccdCtrl.text.trim(),
                                            'ngaysinh': dobCtrl.text.trim(),
                                            if (sdtCtrl.text.trim().isNotEmpty) 'sdt_lien_he': sdtCtrl.text.trim(),
                                            'quan_he': quanHe,
                                          });
                                          if (!ctx.mounted) return;
                                          if (res['success'] == true) {
                                            Navigator.pop(ctx);
                                            _snack(res['message']?.toString() ?? 'Đã liên kết hồ sơ thành công', true);
                                            _load();
                                          } else {
                                            setS(() {
                                              submitting = false;
                                              formError = res['message']?.toString() ?? 'Liên kết thất bại';
                                            });
                                          }
                                        } catch (e) {
                                          if (!ctx.mounted) return;
                                          setS(() {
                                            submitting = false;
                                            formError = e.toString().replaceFirst('Exception: ', '');
                                          });
                                        }
                                      },
                                icon: submitting
                                    ? const SizedBox(
                                        width: 15,
                                        height: 15,
                                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                      )
                                    : const Icon(Icons.link_rounded, size: 18),
                                label: Text(
                                  submitting ? 'Đang xác thực...' : 'Liên kết ngay',
                                  style: const TextStyle(fontWeight: FontWeight.w800),
                                ),
                                style: FilledButton.styleFrom(
                                  backgroundColor: _brandBlue,
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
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

    Future<void>.delayed(const Duration(milliseconds: 1500), () {
      skbCtrl.dispose();
      cccdCtrl.dispose();
      dobCtrl.dispose();
      sdtCtrl.dispose();
    });
  }

  Future<void> _showEditSheet(Map<String, dynamic> p) async {
    final hoCtrl = TextEditingController(text: p['ho']?.toString() ?? '');
    final tenCtrl = TextEditingController(text: p['ten']?.toString() ?? '');
    final dobCtrl = TextEditingController(text: (p['ngaysinh']?.toString() ?? '').split(' ').first);
    final bhytCtrl = TextEditingController(text: p['BHYT']?.toString() ?? '');
    final sdtCtrl = TextEditingController(text: p['sdt_lien_he']?.toString() ?? '');
    final diachiCtrl = TextEditingController(text: p['diachi']?.toString() ?? '');
    final diungCtrl = TextEditingController(text: p['tien_su_di_ung']?.toString() ?? '');
    final khanTenCtrl = TextEditingController(text: p['nguoi_lien_he_khan']?.toString() ?? '');
    final khanSdtCtrl = TextEditingController(text: p['sdt_khan_cap']?.toString() ?? '');
    final hasCccd = (p['cccd']?.toString().trim() ?? '').isNotEmpty;
    String quanHe = _relations.contains(p['quan_he']?.toString()) ? p['quan_he'].toString() : 'Người thân';
    String nhomMau = _bloodTypes.contains(p['nhom_mau']?.toString()) ? p['nhom_mau'].toString() : 'O+';
    bool submitting = false;
    String? formError;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.only(bottom: MediaQuery.of(ctx).viewInsets.bottom),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Container(
                margin: const EdgeInsets.only(top: 36),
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
                          'Cập nhật hồ sơ • ${p['ma_so_kham'] ?? '#BN${p['MaBenhNhan']}'}',
                          style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: _ink),
                        ),
                        const SizedBox(height: 8),
                        if (hasCccd)
                          Container(
                            margin: const EdgeInsets.only(bottom: 12),
                            padding: const EdgeInsets.all(10),
                            decoration: BoxDecoration(
                              color: const Color(0xFFFFFBEB),
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(color: const Color(0xFFFDE68A)),
                            ),
                            child: const Row(
                              children: [
                                Icon(Icons.lock_outline_rounded, size: 17, color: Color(0xFFB45309)),
                                SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    'Hồ sơ đã xác thực CCCD nên Họ tên & Ngày sinh được khóa theo chuẩn bệnh viện. Liên hệ Lễ tân nếu cần điều chỉnh.',
                                    style: TextStyle(fontSize: 11.5, color: Color(0xFF92400E)),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        Row(
                          children: [
                            Expanded(
                              flex: 3,
                              child: TextField(
                                controller: hoCtrl,
                                enabled: !hasCccd,
                                decoration: _fieldDecor('Họ & tên đệm *'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              flex: 2,
                              child: TextField(
                                controller: tenCtrl,
                                enabled: !hasCccd,
                                decoration: _fieldDecor('Tên *'),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: dobCtrl,
                          readOnly: true,
                          enabled: !hasCccd,
                          onTap: hasCccd
                              ? null
                              : () async {
                                  final initial = DateTime.tryParse(dobCtrl.text.trim()) ?? DateTime(1995, 1, 1);
                                  final picked = await showDatePicker(
                                    context: ctx,
                                    initialDate: initial,
                                    firstDate: DateTime(1900),
                                    lastDate: DateTime.now(),
                                  );
                                  if (!ctx.mounted) return;
                                  if (picked != null) {
                                    setS(() => dobCtrl.text = DateFormat('yyyy-MM-dd').format(picked));
                                  }
                                },
                          decoration: _fieldDecor(
                            'Ngày sinh',
                            suffixIcon: const Icon(Icons.calendar_today_rounded, size: 18),
                          ),
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            Expanded(
                              child: DropdownButtonFormField<String>(
                                initialValue: quanHe,
                                decoration: _fieldDecor('Quan hệ'),
                                items: _relations.map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                                onChanged: (v) => setS(() => quanHe = v ?? 'Người thân'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: DropdownButtonFormField<String>(
                                initialValue: nhomMau,
                                decoration: _fieldDecor('Nhóm máu'),
                                items: _bloodTypes.map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                                onChanged: (v) => setS(() => nhomMau = v ?? 'O+'),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: bhytCtrl,
                          decoration: _fieldDecor('Số thẻ BHYT'),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: sdtCtrl,
                          keyboardType: TextInputType.phone,
                          decoration: _fieldDecor('SĐT liên hệ'),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: diachiCtrl,
                          decoration: _fieldDecor('Địa chỉ cư trú'),
                        ),
                        const SizedBox(height: 12),
                        TextField(
                          controller: diungCtrl,
                          decoration: _fieldDecor('Tiền sử dị ứng'),
                        ),
                        const SizedBox(height: 12),
                        Row(
                          children: [
                            Expanded(
                              child: TextField(
                                controller: khanTenCtrl,
                                decoration: _fieldDecor('Người liên hệ khẩn'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: TextField(
                                controller: khanSdtCtrl,
                                keyboardType: TextInputType.phone,
                                decoration: _fieldDecor('SĐT khẩn cấp'),
                              ),
                            ),
                          ],
                        ),
                        if (formError != null) ...[
                          const SizedBox(height: 10),
                          Text(
                            formError!,
                            style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: Color(0xFFDC2626)),
                          ),
                        ],
                        const SizedBox(height: 16),
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: submitting ? null : () => Navigator.pop(ctx),
                                style: OutlinedButton.styleFrom(
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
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
                                        if (hoCtrl.text.trim().isEmpty || tenCtrl.text.trim().isEmpty) {
                                          setS(() => formError = 'Vui lòng nhập đầy đủ Họ và Tên.');
                                          return;
                                        }
                                        setS(() => submitting = true);
                                        try {
                                          final res = await HospitalApiService.put('/benhnhan/ho-so/${p['MaBenhNhan']}', {
                                            'ho': hoCtrl.text.trim(),
                                            'ten': tenCtrl.text.trim(),
                                            if (dobCtrl.text.trim().isNotEmpty) 'ngaysinh': dobCtrl.text.trim(),
                                            'quan_he': quanHe,
                                            'BHYT': bhytCtrl.text.trim().isEmpty ? null : bhytCtrl.text.trim(),
                                            'sdt_lien_he': sdtCtrl.text.trim().isEmpty ? null : sdtCtrl.text.trim(),
                                            'diachi': diachiCtrl.text.trim().isEmpty ? null : diachiCtrl.text.trim(),
                                            'nhom_mau': nhomMau,
                                            'tien_su_di_ung': diungCtrl.text.trim().isEmpty ? 'Không' : diungCtrl.text.trim(),
                                            'nguoi_lien_he_khan': khanTenCtrl.text.trim().isEmpty ? null : khanTenCtrl.text.trim(),
                                            'sdt_khan_cap': khanSdtCtrl.text.trim().isEmpty ? null : khanSdtCtrl.text.trim(),
                                          });
                                          if (!ctx.mounted) return;
                                          if (res['success'] == true) {
                                            Navigator.pop(ctx);
                                            _snack(res['message']?.toString() ?? 'Đã cập nhật hồ sơ', true);
                                            _load();
                                          } else {
                                            setS(() {
                                              submitting = false;
                                              formError = res['message']?.toString() ?? 'Cập nhật thất bại';
                                            });
                                          }
                                        } catch (e) {
                                          if (!ctx.mounted) return;
                                          setS(() {
                                            submitting = false;
                                            formError = e.toString().replaceFirst('Exception: ', '');
                                          });
                                        }
                                      },
                                icon: submitting
                                    ? const SizedBox(
                                        width: 15,
                                        height: 15,
                                        child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                      )
                                    : const Icon(Icons.save_rounded, size: 17),
                                label: Text(
                                  submitting ? 'Đang lưu...' : 'Lưu thay đổi',
                                  style: const TextStyle(fontWeight: FontWeight.w800),
                                ),
                                style: FilledButton.styleFrom(
                                  backgroundColor: _brandBlue,
                                  padding: const EdgeInsets.symmetric(vertical: 12),
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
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

    Future<void>.delayed(const Duration(milliseconds: 1500), () {
      hoCtrl.dispose();
      tenCtrl.dispose();
      dobCtrl.dispose();
      bhytCtrl.dispose();
      sdtCtrl.dispose();
      diachiCtrl.dispose();
      diungCtrl.dispose();
      khanTenCtrl.dispose();
      khanSdtCtrl.dispose();
    });
  }

  Future<void> _setDefault(Map<String, dynamic> p) async {
    try {
      final res = await HospitalApiService.patch('/benhnhan/ho-so/${p['MaBenhNhan']}/mac-dinh');
      if (!mounted) return;
      _snack(res['message']?.toString() ?? 'Đã đặt mặc định', res['success'] == true);
      if (res['success'] == true) _load();
    } catch (e) {
      if (!mounted) return;
      _snack('Lỗi: ${e.toString().replaceFirst('Exception: ', '')}', false);
    }
  }

  Future<void> _confirmUnlink(Map<String, dynamic> p) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dCtx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: const Text('Gỡ liên kết hồ sơ?', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 16.5)),
        content: Text(
          'Bạn có chắc muốn gỡ hồ sơ "${p['ho'] ?? ''} ${p['ten'] ?? ''}" khỏi tài khoản này?\n\nLưu ý: Hồ sơ bệnh án và lịch sử khám tại bệnh viện vẫn được bảo toàn an toàn.',
          style: const TextStyle(fontSize: 13.5, color: _ink),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(dCtx, false), child: const Text('Hủy')),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: const Color(0xFFDC2626)),
            onPressed: () => Navigator.pop(dCtx, true),
            child: const Text('Gỡ liên kết'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;
    try {
      final res = await HospitalApiService.delete('/benhnhan/ho-so/${p['MaBenhNhan']}');
      if (!mounted) return;
      _snack(res['message']?.toString() ?? 'Đã gỡ liên kết', res['success'] == true);
      if (res['success'] == true) _load();
    } catch (e) {
      if (!mounted) return;
      _snack('Lỗi: ${e.toString().replaceFirst('Exception: ', '')}', false);
    }
  }

  List<Map<String, dynamic>> get _filteredProfiles {
    final q = _query.trim().toLowerCase();
    if (q.isEmpty) return _profiles;
    return _profiles.where((p) {
      final name = '${p['ho'] ?? ''} ${p['ten'] ?? ''}'.toLowerCase();
      final skb = (p['ma_so_kham']?.toString() ?? '').toLowerCase();
      final cccd = (p['cccd']?.toString() ?? '').toLowerCase();
      final rel = (p['quan_he']?.toString() ?? '').toLowerCase();
      return name.contains(q) || skb.contains(q) || cccd.contains(q) || rel.contains(q);
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    final bhytCount = _profiles.where((p) => (p['BHYT']?.toString().trim() ?? '').isNotEmpty).length;
    final skbCount = _profiles.where((p) => (p['ma_so_kham']?.toString().trim() ?? '').isNotEmpty).length;
    final filtered = _filteredProfiles;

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
                  borderRadius: BorderRadius.vertical(bottom: Radius.circular(26)),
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
                              icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                            ),
                            const Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    'Hồ sơ người thân',
                                    style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                                  ),
                                  Text(
                                    'Quản lý hồ sơ gia đình & sổ khám bệnh liên kết',
                                    style: TextStyle(color: Colors.white70, fontSize: 11.5),
                                  ),
                                ],
                              ),
                            ),
                            IconButton(
                              onPressed: _load,
                              tooltip: 'Làm mới',
                              icon: const Icon(Icons.refresh_rounded, color: Colors.white),
                            ),
                          ],
                        ),
                        const SizedBox(height: 10),
                        Row(
                          children: [
                            Expanded(child: _headerStat('Tổng hồ sơ', '${_profiles.length}', Icons.groups_outlined)),
                            const SizedBox(width: 8),
                            Expanded(child: _headerStat('Có BHYT', '$bhytCount', Icons.verified_user_outlined)),
                            const SizedBox(width: 8),
                            Expanded(child: _headerStat('Đã cấp sổ', '$skbCount', Icons.menu_book_outlined)),
                          ],
                        ),
                        const SizedBox(height: 12),
                        Container(
                          height: 42,
                          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14)),
                          child: TextField(
                            controller: _searchCtrl,
                            onChanged: (v) => setState(() => _query = v),
                            style: const TextStyle(fontSize: 13.5, color: _ink),
                            decoration: InputDecoration(
                              hintText: 'Tìm họ tên, mã SKB, CCCD, quan hệ...',
                              hintStyle: const TextStyle(fontSize: 13, color: _muted),
                              prefixIcon: const Icon(Icons.search_rounded, size: 20, color: _muted),
                              suffixIcon: _query.isNotEmpty
                                  ? IconButton(
                                      onPressed: () {
                                        _searchCtrl.clear();
                                        setState(() => _query = '');
                                      },
                                      icon: const Icon(Icons.close_rounded, size: 18, color: _muted),
                                    )
                                  : null,
                              border: InputBorder.none,
                              contentPadding: const EdgeInsets.symmetric(vertical: 11),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              // Quick action buttons
              Padding(
                padding: const EdgeInsets.fromLTRB(14, 12, 14, 6),
                child: Row(
                  children: [
                    Expanded(
                      child: FilledButton.icon(
                        onPressed: _showCreateSheet,
                        icon: const Icon(Icons.person_add_alt_1_rounded, size: 17),
                        label: const Text('Tạo hồ sơ mới', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800)),
                        style: FilledButton.styleFrom(
                          backgroundColor: _brandBlue,
                          padding: const EdgeInsets.symmetric(vertical: 11),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: _showLinkSheet,
                        icon: const Icon(Icons.link_rounded, size: 17),
                        label: const Text('Liên kết hồ sơ cũ', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800)),
                        style: OutlinedButton.styleFrom(
                          foregroundColor: _brandBlue,
                          backgroundColor: Colors.white,
                          side: const BorderSide(color: Color(0xFFBFDBFE)),
                          padding: const EdgeInsets.symmetric(vertical: 11),
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              Expanded(
                child: _loading
                    ? const Center(child: CircularProgressIndicator(color: _brandBlue))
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
                                    style: FilledButton.styleFrom(backgroundColor: _brandBlue),
                                    child: const Text('Thử lại'),
                                  ),
                                ],
                              ),
                            ),
                          )
                        : RefreshIndicator(
                            onRefresh: _load,
                            color: _brandBlue,
                            child: filtered.isEmpty
                                ? ListView(
                                    padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 64),
                                    children: [
                                      Icon(Icons.family_restroom_outlined, size: 52, color: Colors.grey.shade400),
                                      const SizedBox(height: 12),
                                      const Text(
                                        'Không tìm thấy hồ sơ bệnh nhân nào.',
                                        textAlign: TextAlign.center,
                                        style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w700, color: _ink),
                                      ),
                                    ],
                                  )
                                : ListView.builder(
                                    padding: const EdgeInsets.fromLTRB(14, 6, 14, 24),
                                    itemCount: filtered.length,
                                    itemBuilder: (_, idx) => _buildProfileCard(filtered[idx]),
                                  ),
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
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 9),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
      ),
      child: Row(
        children: [
          Icon(icon, color: Colors.white70, size: 17),
          const SizedBox(width: 7),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(value, style: const TextStyle(color: Colors.white, fontSize: 14.5, fontWeight: FontWeight.w900)),
                Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(color: Colors.white70, fontSize: 10.5),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildProfileCard(Map<String, dynamic> p) {
    final isDef = p['la_mac_dinh'] == 1 || p['la_mac_dinh'] == true;
    final fullName = '${p['ho'] ?? ''} ${p['ten'] ?? ''}'.trim();
    final rel = (p['quan_he']?.toString() ?? '').trim().isNotEmpty ? p['quan_he'].toString() : 'Bản thân';
    final skb = (p['ma_so_kham']?.toString() ?? '').trim();
    final bhyt = (p['BHYT']?.toString() ?? '').trim();
    final cccd = (p['cccd']?.toString() ?? '').trim();
    final blood = (p['nhom_mau']?.toString() ?? '').trim();
    final allergy = (p['tien_su_di_ung']?.toString() ?? '').trim();
    final hasAllergy = allergy.isNotEmpty && allergy.toLowerCase() != 'không';
    final address = (p['diachi']?.toString() ?? '').trim();

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(
          color: isDef ? _brandBlue : const Color(0xFFE2E8F0),
          width: isDef ? 1.5 : 1,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.035),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              CircleAvatar(
                radius: 22,
                backgroundColor: isDef ? _brandBlue : const Color(0xFFE0F2FE),
                child: Text(
                  _initials(p),
                  style: TextStyle(
                    fontWeight: FontWeight.w800,
                    fontSize: 14,
                    color: isDef ? Colors.white : _brandBlue,
                  ),
                ),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            fullName.isNotEmpty ? fullName : 'Bệnh nhân #${p['MaBenhNhan']}',
                            style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: _ink),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        if (isDef)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
                            decoration: BoxDecoration(
                              color: const Color(0xFFCCFBF1),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: const Text(
                              'Mặc định',
                              style: TextStyle(fontSize: 11, fontWeight: FontWeight.w800, color: Color(0xFF0F766E)),
                            ),
                          )
                        else
                          InkWell(
                            onTap: () => _setDefault(p),
                            borderRadius: BorderRadius.circular(10),
                            child: Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3.5),
                              decoration: BoxDecoration(
                                color: _bg,
                                borderRadius: BorderRadius.circular(10),
                                border: Border.all(color: const Color(0xFFD9E2EC)),
                              ),
                              child: const Text(
                                'Đặt mặc định',
                                style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: _brandBlue),
                              ),
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Wrap(
                      spacing: 6,
                      runSpacing: 4,
                      children: [
                        _chip(rel, _brandBlue, const Color(0xFFEFF6FF)),
                        if (skb.isNotEmpty) _chip(skb, const Color(0xFF0F766E), const Color(0xFFCCFBF1)),
                        if (blood.isNotEmpty) _chip('Nhóm máu $blood', const Color(0xFFB91C1C), const Color(0xFFFEE2E2)),
                      ],
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(color: _bg, borderRadius: BorderRadius.circular(12)),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Ngày sinh: ${_formatDateVi(p['ngaysinh'])} • Giới tính: ${p['gioitinh'] ?? '—'}',
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600, color: _ink),
                ),
                const SizedBox(height: 3),
                Text(
                  'CCCD: ${cccd.isNotEmpty ? cccd : 'Chưa cập nhật'} • BHYT: ${bhyt.isNotEmpty ? bhyt : 'Không'}',
                  style: const TextStyle(fontSize: 12, color: _muted),
                ),
                if (address.isNotEmpty) ...[
                  const SizedBox(height: 3),
                  Text('Địa chỉ: $address', style: const TextStyle(fontSize: 12, color: _muted), maxLines: 1, overflow: TextOverflow.ellipsis),
                ],
                if (hasAllergy) ...[
                  const SizedBox(height: 4),
                  Text(
                    'Cảnh báo dị ứng: $allergy',
                    style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: Color(0xFFDC2626)),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () {
                    final maBn = int.tryParse(p['MaBenhNhan']?.toString() ?? '');
                    if (maBn != null) {
                      Navigator.push(context, MaterialPageRoute(builder: (_) => SoKhamBenhView(maBenhNhan: maBn)));
                    }
                  },
                  icon: const Icon(Icons.menu_book_rounded, size: 15),
                  label: const Text('Sổ khám', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: _brandBlue,
                    side: const BorderSide(color: Color(0xFFBFDBFE)),
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ),
              const SizedBox(width: 8),
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () => _showEditSheet(p),
                  icon: const Icon(Icons.edit_outlined, size: 15),
                  label: const Text('Cập nhật', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: _ink,
                    side: const BorderSide(color: Color(0xFFD9E2EC)),
                    padding: const EdgeInsets.symmetric(vertical: 8),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                ),
              ),
              if (!isDef && _profiles.length > 1) ...[
                const SizedBox(width: 8),
                IconButton(
                  tooltip: 'Gỡ liên kết hồ sơ',
                  onPressed: () => _confirmUnlink(p),
                  style: IconButton.styleFrom(
                    backgroundColor: const Color(0xFFFEE2E2),
                    foregroundColor: const Color(0xFFDC2626),
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
                  ),
                  icon: const Icon(Icons.link_off_rounded, size: 18),
                ),
              ],
            ],
          ),
        ],
      ),
    );
  }

  Widget _chip(String text, Color fg, Color bg) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2.5),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(8)),
      child: Text(text, style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: fg)),
    );
  }
}
