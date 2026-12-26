import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../services/hospital_api_service.dart';
import '../../widgets/actor_avatar_button.dart';

class EditProfileView extends StatefulWidget {
  const EditProfileView({super.key});

  @override
  State<EditProfileView> createState() => _EditProfileViewState();
}

class _EditProfileViewState extends State<EditProfileView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);

  static const List<String> _genders = ['Nam', 'Nữ', 'Khác'];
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

  final _formKey = GlobalKey<FormState>();
  final _hoCtrl = TextEditingController();
  final _tenCtrl = TextEditingController();
  final _emailCtrl = TextEditingController();
  final _sdtLienHeCtrl = TextEditingController();
  final _cccdCtrl = TextEditingController();
  final _bhytCtrl = TextEditingController();
  final _diachiCtrl = TextEditingController();
  final _diUngCtrl = TextEditingController();
  final _khanTenCtrl = TextEditingController();
  final _khanSdtCtrl = TextEditingController();

  bool _loading = true;
  bool _saving = false;
  String? _error;

  String _accountPhone = '';
  String _maSoKham = '';
  bool _isIdentityLocked = false;
  String? _gioiTinh;
  String? _nhomMau;
  DateTime? _ngaySinh;

  @override
  void initState() {
    super.initState();
    _loadProfile();
  }

  @override
  void dispose() {
    _hoCtrl.dispose();
    _tenCtrl.dispose();
    _emailCtrl.dispose();
    _sdtLienHeCtrl.dispose();
    _cccdCtrl.dispose();
    _bhytCtrl.dispose();
    _diachiCtrl.dispose();
    _diUngCtrl.dispose();
    _khanTenCtrl.dispose();
    _khanSdtCtrl.dispose();
    super.dispose();
  }

  String _initials() {
    final full = '${_hoCtrl.text} ${_tenCtrl.text}'.trim();
    if (full.isEmpty) return 'BN';
    final parts = full.split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.length == 1) return parts.first[0].toUpperCase();
    return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
  }

  Future<void> _loadProfile() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await HospitalApiService.get('/profile');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is Map) {
        final data = Map<String, dynamic>.from(res['data'] as Map);
        final bn = data['BenhNhan'] is Map
            ? Map<String, dynamic>.from(data['BenhNhan'] as Map)
            : <String, dynamic>{};

        final cccd = (bn['cccd']?.toString() ?? '').trim();
        final gender = (bn['gioitinh']?.toString() ?? '').trim();
        final blood = (bn['nhom_mau']?.toString() ?? '').trim();

        String fmtVnPhone(String s) {
          final t = s.trim();
          return RegExp(r'^[35789]\d{8}$').hasMatch(t) ? '0$t' : t;
        }

        setState(() {
          _accountPhone = fmtVnPhone(data['sdt']?.toString() ?? '');
          _maSoKham = (bn['ma_so_kham']?.toString() ?? '').trim();
          _isIdentityLocked = cccd.isNotEmpty;

          _hoCtrl.text = (bn['ho']?.toString() ?? '').trim();
          _tenCtrl.text = (bn['ten']?.toString() ?? '').trim();
          _emailCtrl.text = (data['email']?.toString() ?? '').trim();
          final contactPhone = (bn['sdt_lien_he']?.toString() ?? '').trim();
          _sdtLienHeCtrl.text = contactPhone.isEmpty ? _accountPhone : fmtVnPhone(contactPhone);
          _cccdCtrl.text = cccd;
          _bhytCtrl.text = (bn['BHYT']?.toString() ?? '').trim();
          _diachiCtrl.text = (bn['diachi']?.toString() ?? '').trim();
          _diUngCtrl.text = (bn['tien_su_di_ung']?.toString() ?? '').trim();
          _khanTenCtrl.text = (bn['nguoi_lien_he_khan']?.toString() ?? '').trim();
          _khanSdtCtrl.text = (bn['sdt_khan_cap']?.toString() ?? '').trim();

          _gioiTinh = _genders.contains(gender) ? gender : null;
          _nhomMau = _bloodTypes.contains(blood) ? blood : null;
          _ngaySinh = bn['ngaysinh'] != null
              ? DateTime.tryParse(bn['ngaysinh'].toString())
              : null;
          _loading = false;
        });
      } else {
        setState(() {
          _error = res['message']?.toString() ?? 'Không tải được hồ sơ cá nhân';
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

  Future<void> _pickDob() async {
    if (_isIdentityLocked) return;
    final picked = await showDatePicker(
      context: context,
      initialDate: _ngaySinh ?? DateTime(1995, 1, 1),
      firstDate: DateTime(1900),
      lastDate: DateTime.now(),
    );
    if (!mounted) return;
    if (picked != null) {
      setState(() => _ngaySinh = picked);
    }
  }

  Future<void> _onSave() async {
    if (!_formKey.currentState!.validate() || _saving) return;
    setState(() => _saving = true);

    try {
      final res = await HospitalApiService.post('/profile/update', {
        'ho': _hoCtrl.text.trim(),
        'ten': _tenCtrl.text.trim(),
        'email': _emailCtrl.text.trim(),
        'sdt_lien_he': _sdtLienHeCtrl.text.trim(),
        'ngaysinh': _ngaySinh != null ? DateFormat('yyyy-MM-dd').format(_ngaySinh!) : null,
        'gioitinh': _gioiTinh,
        'cccd': _cccdCtrl.text.trim(),
        'BHYT': _bhytCtrl.text.trim(),
        'diachi': _diachiCtrl.text.trim(),
        'nhom_mau': _nhomMau,
        'tien_su_di_ung': _diUngCtrl.text.trim(),
        'nguoi_lien_he_khan': _khanTenCtrl.text.trim(),
        'sdt_khan_cap': _khanSdtCtrl.text.trim(),
      });
      if (!mounted) return;
      setState(() => _saving = false);

      if (res['success'] == true) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Cập nhật thông tin cá nhân thành công'),
            backgroundColor: const Color(0xFF0F766E),
          ),
        );
        Navigator.pop(context, true);
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Cập nhật thất bại'),
            backgroundColor: const Color(0xFFDC2626),
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _saving = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Lỗi lưu hồ sơ: ${e.toString().replaceFirst('Exception: ', '')}'),
          backgroundColor: const Color(0xFFDC2626),
        ),
      );
    }
  }

  InputDecoration _decor(String label, IconData icon, {bool locked = false, String? hint}) {
    return InputDecoration(
      labelText: label,
      hintText: hint,
      labelStyle: const TextStyle(fontSize: 13, color: _muted),
      hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
      prefixIcon: Icon(icon, size: 19, color: locked ? _muted : _brandBlue),
      suffixIcon: locked ? const Icon(Icons.lock_outline_rounded, size: 16, color: _muted) : null,
      filled: true,
      fillColor: locked ? const Color(0xFFE2E8F0).withValues(alpha: 0.55) : _bg,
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

  Widget _sectionCard(String title, IconData icon, List<Widget> children) {
    return Container(
      margin: const EdgeInsets.only(bottom: 14),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [
          BoxShadow(color: Colors.black.withValues(alpha: 0.03), blurRadius: 8, offset: const Offset(0, 2)),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 18, color: _brandBlue),
              const SizedBox(width: 8),
              Text(
                title,
                style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800, color: _ink),
              ),
            ],
          ),
          const SizedBox(height: 14),
          ...children,
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final fullName = '${_hoCtrl.text} ${_tenCtrl.text}'.trim();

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
                    padding: const EdgeInsets.fromLTRB(8, 8, 12, 18),
                    child: Column(
                      children: [
                        Row(
                          children: [
                            IconButton(
                              onPressed: () => Navigator.pop(context),
                              icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 20),
                            ),
                            const Expanded(
                              child: Text(
                                'Thông tin cá nhân',
                                style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                              ),
                            ),
                            IconButton(
                              onPressed: _loadProfile,
                              tooltip: 'Làm mới',
                              icon: const Icon(Icons.refresh_rounded, color: Colors.white),
                            ),
                          ],
                        ),
                        if (!_loading && _error == null) ...[
                          const SizedBox(height: 8),
                          Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 8),
                            child: Row(
                              children: [
                                ActorAvatarButton(
                                  size: 54,
                                  fallbackInitials: _initials(),
                                  accentColor: _brandBlue,
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        fullName.isNotEmpty ? fullName : 'Bệnh nhân MediCore',
                                        style: const TextStyle(color: Colors.white, fontSize: 16, fontWeight: FontWeight.w800),
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                      ),
                                      const SizedBox(height: 4),
                                      Wrap(
                                        spacing: 6,
                                        runSpacing: 4,
                                        children: [
                                          if (_maSoKham.isNotEmpty) _headerPill(_maSoKham),
                                          if (_accountPhone.isNotEmpty) _headerPill('TK: $_accountPhone'),
                                          if (_isIdentityLocked) _headerPill('Đã xác thực CCCD'),
                                        ],
                                      ),
                                    ],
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
                                    onPressed: _loadProfile,
                                    style: FilledButton.styleFrom(backgroundColor: _brandBlue),
                                    child: const Text('Thử lại'),
                                  ),
                                ],
                              ),
                            ),
                          )
                        : Form(
                            key: _formKey,
                            child: ListView(
                              keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                              padding: const EdgeInsets.fromLTRB(14, 14, 14, 28),
                              children: [
                                if (_isIdentityLocked)
                                  Container(
                                    margin: const EdgeInsets.only(bottom: 14),
                                    padding: const EdgeInsets.all(12),
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFFFFBEB),
                                      borderRadius: BorderRadius.circular(14),
                                      border: Border.all(color: const Color(0xFFFDE68A)),
                                    ),
                                    child: const Row(
                                      crossAxisAlignment: CrossAxisAlignment.start,
                                      children: [
                                        Icon(Icons.verified_user_rounded, color: Color(0xFFB45309), size: 19),
                                        SizedBox(width: 9),
                                        Expanded(
                                          child: Text(
                                            'Hồ sơ đã định danh CCCD theo chuẩn bệnh viện. Bạn có thể tự cập nhật Email, SĐT liên hệ, Địa chỉ, BHYT & Thông tin y tế. Liên hệ Lễ tân nếu cần sửa Họ tên / Ngày sinh / CCCD.',
                                            style: TextStyle(fontSize: 12, color: Color(0xFF92400E), height: 1.4),
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                _sectionCard('Thông tin định danh', Icons.badge_outlined, [
                                  Row(
                                    children: [
                                      Expanded(
                                        flex: 3,
                                        child: TextFormField(
                                          controller: _hoCtrl,
                                          enabled: !_isIdentityLocked,
                                          decoration: _decor('Họ & tên đệm *', Icons.person_outline, locked: _isIdentityLocked),
                                          validator: (v) => (!_isIdentityLocked && (v == null || v.trim().isEmpty)) ? 'Nhập họ' : null,
                                        ),
                                      ),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        flex: 2,
                                        child: TextFormField(
                                          controller: _tenCtrl,
                                          enabled: !_isIdentityLocked,
                                          decoration: _decor('Tên *', Icons.person_outline, locked: _isIdentityLocked),
                                          validator: (v) => (!_isIdentityLocked && (v == null || v.trim().isEmpty)) ? 'Nhập tên' : null,
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 12),
                                  Row(
                                    children: [
                                      Expanded(
                                        child: InkWell(
                                          onTap: _isIdentityLocked ? null : _pickDob,
                                          borderRadius: BorderRadius.circular(12),
                                          child: InputDecorator(
                                            decoration: _decor('Ngày sinh', Icons.calendar_today_outlined, locked: _isIdentityLocked),
                                            child: Text(
                                              _ngaySinh != null ? DateFormat('dd/MM/yyyy').format(_ngaySinh!) : 'Chưa cập nhật',
                                              style: TextStyle(
                                                fontSize: 13.5,
                                                fontWeight: FontWeight.w700,
                                                color: _isIdentityLocked ? _muted : _ink,
                                              ),
                                            ),
                                          ),
                                        ),
                                      ),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: DropdownButtonFormField<String>(
                                          initialValue: _gioiTinh,
                                          decoration: _decor('Giới tính', Icons.wc_outlined, locked: _isIdentityLocked),
                                          items: _genders.map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                                          onChanged: _isIdentityLocked ? null : (v) => setState(() => _gioiTinh = v),
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 12),
                                  TextFormField(
                                    controller: _cccdCtrl,
                                    enabled: !_isIdentityLocked,
                                    keyboardType: TextInputType.number,
                                    decoration: _decor('Số CCCD / Định danh', Icons.credit_card_outlined, locked: _isIdentityLocked),
                                  ),
                                ]),
                                _sectionCard('Liên hệ & Bảo hiểm y tế', Icons.contact_mail_outlined, [
                                  TextFormField(
                                    controller: _emailCtrl,
                                    keyboardType: TextInputType.emailAddress,
                                    decoration: _decor('Email *', Icons.email_outlined),
                                    validator: (v) {
                                      final t = (v ?? '').trim();
                                      if (t.isEmpty || !t.contains('@')) return 'Vui lòng nhập email hợp lệ';
                                      return null;
                                    },
                                  ),
                                  const SizedBox(height: 12),
                                  TextFormField(
                                    controller: _sdtLienHeCtrl,
                                    keyboardType: TextInputType.phone,
                                    decoration: _decor('SĐT liên hệ', Icons.phone_outlined),
                                  ),
                                  const SizedBox(height: 12),
                                  TextFormField(
                                    controller: _bhytCtrl,
                                    decoration: _decor('Số thẻ BHYT', Icons.health_and_safety_outlined, hint: 'VD: DN4012024100299'),
                                  ),
                                  const SizedBox(height: 12),
                                  TextFormField(
                                    controller: _diachiCtrl,
                                    maxLines: 2,
                                    decoration: _decor('Địa chỉ cư trú', Icons.location_on_outlined),
                                  ),
                                ]),
                                _sectionCard('Thông tin y tế & Khẩn cấp', Icons.medical_information_outlined, [
                                  DropdownButtonFormField<String>(
                                    initialValue: _nhomMau,
                                    decoration: _decor('Nhóm máu', Icons.bloodtype_outlined),
                                    items: _bloodTypes.map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
                                    onChanged: (v) => setState(() => _nhomMau = v),
                                  ),
                                  const SizedBox(height: 12),
                                  TextFormField(
                                    controller: _diUngCtrl,
                                    decoration: _decor('Tiền sử dị ứng thuốc / thức ăn', Icons.warning_amber_outlined, hint: 'VD: Không / Hải sản / Penicillin'),
                                  ),
                                  const SizedBox(height: 12),
                                  Row(
                                    children: [
                                      Expanded(
                                        child: TextFormField(
                                          controller: _khanTenCtrl,
                                          decoration: _decor('Người liên hệ khẩn', Icons.person_pin_outlined),
                                        ),
                                      ),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: TextFormField(
                                          controller: _khanSdtCtrl,
                                          keyboardType: TextInputType.phone,
                                          decoration: _decor('SĐT khẩn cấp', Icons.phone_in_talk_outlined),
                                        ),
                                      ),
                                    ],
                                  ),
                                ]),
                                const SizedBox(height: 6),
                                SizedBox(
                                  width: double.infinity,
                                  height: 50,
                                  child: FilledButton.icon(
                                    onPressed: _saving ? null : _onSave,
                                    icon: _saving
                                        ? const SizedBox(
                                            width: 18,
                                            height: 18,
                                            child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                          )
                                        : const Icon(Icons.save_rounded, size: 19),
                                    label: Text(
                                      _saving ? 'Đang lưu...' : 'Lưu thay đổi',
                                      style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                                    ),
                                    style: FilledButton.styleFrom(
                                      backgroundColor: _brandBlue,
                                      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _headerPill(String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.18),
        borderRadius: BorderRadius.circular(10),
      ),
      child: Text(
        text,
        style: const TextStyle(color: Colors.white, fontSize: 11, fontWeight: FontWeight.w700),
      ),
    );
  }
}
