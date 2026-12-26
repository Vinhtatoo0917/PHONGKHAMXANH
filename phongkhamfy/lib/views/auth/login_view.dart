import 'package:flutter/material.dart';
import '../../services/app_notification_service.dart';
import '../../widgets/loading_overlay.dart';
import '../../controllers/auth_controller.dart';
import '../../helpers/map_helper.dart';
import '../../theme/app_theme.dart';
import 'register_view.dart';
import 'forgot_password_view.dart';
import '../home/home_view.dart';
import '../shared/staff_portal_mobile_view.dart';

class ManHinhDangNhap extends StatefulWidget {
  const ManHinhDangNhap({super.key});

  @override
  State<ManHinhDangNhap> createState() => _TrangThaiManHinhDangNhap();
}

class _TrangThaiManHinhDangNhap extends State<ManHinhDangNhap>
    with SingleTickerProviderStateMixin {
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _brandMint = Color(0xFF14B8A6);
  static const Color _pageBg = Color(0xFFF3F6FA);
  static const Color _ink = Color(0xFF102A43);
  static const Color _muted = Color(0xFF627D98);
  static const Color _inputBg = Color(0xFFF6F8FB);
  static const Color _inputBorder = Color(0xFFDCE4EE);

  static const List<({String label, String sdt, IconData icon})> _demoAccounts = [
    (label: 'Bệnh nhân', sdt: '363455205', icon: Icons.person_rounded),
    (label: 'Bác sĩ', sdt: '363455203', icon: Icons.medical_services_rounded),
    (label: 'Admin', sdt: '967287418', icon: Icons.admin_panel_settings_rounded),
    (label: 'Lễ tân', sdt: '934567890', icon: Icons.support_agent_rounded),
    (label: 'Y tá', sdt: '911223344', icon: Icons.health_and_safety_rounded),
    (label: 'Dược sĩ', sdt: '922334455', icon: Icons.medication_rounded),
    (label: 'KTV XN', sdt: '933445566', icon: Icons.science_rounded),
    (label: 'KTV CĐHA', sdt: '944556677', icon: Icons.image_search_rounded),
    (label: 'Thu ngân', sdt: '945678901', icon: Icons.payments_rounded),
  ];

  final _khoaForm = GlobalKey<FormState>();
  final _oNhapEmail = TextEditingController();
  final _oNhapMatKhau = TextEditingController();
  final _dichVuDangNhap = DichVuXacThuc();

  late final AnimationController _animCtrl;
  late final Animation<double> _fadeAnim;
  late final Animation<Offset> _slideAnim;

  bool _coHienMatKhau = false;
  bool _dangXuLy = false;
  bool _moTatCaDemo = false;
  String? _selectedDemoSdt;

  @override
  void initState() {
    super.initState();
    _animCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 650),
    );
    _fadeAnim = CurvedAnimation(parent: _animCtrl, curve: Curves.easeOutCubic);
    _slideAnim = Tween<Offset>(
      begin: const Offset(0, 0.05),
      end: Offset.zero,
    ).animate(CurvedAnimation(parent: _animCtrl, curve: Curves.easeOutCubic));
    _animCtrl.forward();
  }

  @override
  void dispose() {
    _animCtrl.dispose();
    _oNhapEmail.dispose();
    _oNhapMatKhau.dispose();
    super.dispose();
  }

  Future<void> _xuLyKhiNhanNutDangNhap() async {
    FocusScope.of(context).unfocus();
    if (!(_khoaForm.currentState?.validate() ?? false)) return;
    setState(() => _dangXuLy = true);
    try {
      final ketQua = await _dichVuDangNhap.dangNhap(
        _oNhapEmail.text.trim(),
        _oNhapMatKhau.text,
      );
      if (!mounted) return;
      setState(() => _dangXuLy = false);
      if (ketQua.thanhCong) {
        final thongTinUser = ketQua.thongTinNguoiDung!;
        final rawPhone = (thongTinUser['sdt']?.toString() ?? '').trim();
        final fmtPhone = RegExp(r'^[35789]\d{8}$').hasMatch(rawPhone) ? '0$rawPhone' : rawPhone;
        final tenHienThi = [
          thongTinUser['ho_ten'],
          thongTinUser['HoTen'],
          thongTinUser['ten'],
          thongTinUser['name'],
          fmtPhone,
        ].map((v) => v?.toString().trim() ?? '').firstWhere((v) => v.isNotEmpty, orElse: () => 'Người dùng');
        _hienThongBao('Đăng nhập thành công! Chào $tenHienThi', isError: false);
        await Future.delayed(const Duration(milliseconds: 500));
        if (mounted) _chuyenSangManHinhChinh(thongTinUser);
      } else {
        _hienThongBao(ketQua.thongBaoLoi ?? 'Đăng nhập thất bại', isError: true);
      }
    } catch (_) {
      if (!mounted) return;
      setState(() => _dangXuLy = false);
      _hienThongBao('Có lỗi xảy ra. Vui lòng thử lại.', isError: true);
    }
  }

  void _hienThongBao(String noiDung, {required bool isError}) {
    AppNotificationService.showTopToast(
      context,
      title: isError ? 'Không thể đăng nhập' : 'Đăng nhập thành công',
      message: noiDung,
      type: isError ? TopToastType.urgent : TopToastType.success,
      duration: const Duration(seconds: 3),
    );
  }

  void _chuyenSangManHinhChinh(Map<String, dynamic> thongTinNguoiDung) {
    final vaiTro = (thongTinNguoiDung['VaiTro'] ?? 'BenhNhan').toString().toLowerCase();

    Widget target;
    if ([
      'admin',
      'bacsi',
      'thungan',
      'yta',
      'checkin',
      'nhanvien',
      'receptionist',
      'duocsi',
      'ktv_xn',
      'ktv_cdha',
    ].contains(vaiTro)) {
      target = StaffPortalMobileView(
        vaiTro: vaiTro,
        tenNguoiDung: thongTinNguoiDung['ten'] ??
            thongTinNguoiDung['name'] ??
            thongTinNguoiDung['email'] ??
            thongTinNguoiDung['sdt'] ??
            'Nhân viên',
        email: thongTinNguoiDung['email'] ?? thongTinNguoiDung['sdt'] ?? '',
      );
    } else {
      target = HomeView(
        tenNguoiDung: thongTinNguoiDung['ten'] ?? thongTinNguoiDung['name'] ?? 'Người dùng',
        email: thongTinNguoiDung['email'] ?? thongTinNguoiDung['sdt'] ?? '',
      );
    }

    Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => target));
  }

  void _fillDemo(String sdt) {
    setState(() {
      _selectedDemoSdt = sdt;
      _oNhapEmail.text = sdt;
      _oNhapMatKhau.text = '123456';
    });
  }

  InputDecoration _inputDecoration({
    required String label,
    String? hint,
    required IconData prefixIcon,
    Widget? suffixIcon,
  }) {
    return InputDecoration(
      labelText: label,
      hintText: hint,
      labelStyle: const TextStyle(color: _muted, fontSize: 14, fontWeight: FontWeight.w500),
      hintStyle: const TextStyle(color: Color(0xFF9FB3C8), fontSize: 14),
      prefixIcon: Padding(
        padding: const EdgeInsets.only(left: 12, right: 8),
        child: Container(
          width: 34,
          height: 34,
          decoration: BoxDecoration(
            color: const Color(0xFFE6F0F8),
            borderRadius: BorderRadius.circular(10),
          ),
          child: Icon(prefixIcon, color: _brandBlue, size: 18),
        ),
      ),
      prefixIconConstraints: const BoxConstraints(minWidth: 54, minHeight: 36),
      suffixIcon: suffixIcon,
      filled: true,
      fillColor: _inputBg,
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: const BorderSide(color: _inputBorder),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: const BorderSide(color: _inputBorder),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: const BorderSide(color: _brandBlue, width: 1.7),
      ),
      errorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: const BorderSide(color: AppColors.danger),
      ),
      focusedErrorBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: const BorderSide(color: AppColors.danger, width: 1.7),
      ),
    );
  }

  Widget _buildAppIconBadge({double size = 72}) {
    return Container(
      width: size + 16,
      height: size + 16,
      padding: const EdgeInsets.all(6),
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: Colors.white.withValues(alpha: 0.10),
        border: Border.all(color: Colors.white.withValues(alpha: 0.24), width: 1.2),
      ),
      child: Container(
        padding: const EdgeInsets.all(3),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.22),
          borderRadius: BorderRadius.circular(size * 0.29),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.22),
              blurRadius: 20,
              offset: const Offset(0, 10),
            ),
          ],
        ),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(size * 0.25),
          child: Image.asset('assets/icon/app_icon.png', fit: BoxFit.cover),
        ),
      ),
    );
  }

  Widget _buildLoginForm({required bool showHeaderInside}) {
    return AutofillGroup(
      child: Form(
      key: _khoaForm,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      showHeaderInside ? 'Chào mừng trở lại' : 'Đăng nhập',
                      style: const TextStyle(
                        color: _ink,
                        fontSize: 22,
                        fontWeight: FontWeight.w800,
                        letterSpacing: -0.4,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      showHeaderInside
                          ? 'Đăng nhập bằng số điện thoại để tiếp tục'
                          : 'Truy cập hồ sơ bệnh án & đặt lịch khám',
                      style: const TextStyle(color: _muted, fontSize: 13),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                decoration: BoxDecoration(
                  color: const Color(0xFFCCFBF1),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(Icons.verified_user_rounded, size: 13, color: Color(0xFF0F766E)),
                    SizedBox(width: 4),
                    Text(
                      'Bảo mật',
                      style: TextStyle(
                        color: Color(0xFF0F766E),
                        fontSize: 11,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 20),
          TextFormField(
            controller: _oNhapEmail,
            keyboardType: TextInputType.phone,
            textInputAction: TextInputAction.next,
            autofillHints: const [AutofillHints.telephoneNumber, AutofillHints.username],
            onChanged: (_) => setState(() {}),
            decoration: _inputDecoration(
              label: 'Số điện thoại',
              hint: 'VD: 908000299',
              prefixIcon: Icons.phone_iphone_rounded,
              suffixIcon: _oNhapEmail.text.isNotEmpty
                  ? IconButton(
                      icon: const Icon(Icons.close_rounded, size: 18, color: _muted),
                      onPressed: () {
                        _oNhapEmail.clear();
                        setState(() => _selectedDemoSdt = null);
                      },
                    )
                  : null,
            ),
            validator: (v) =>
                (v == null || v.trim().isEmpty) ? 'Vui lòng nhập số điện thoại' : null,
          ),
          const SizedBox(height: 14),
          TextFormField(
            controller: _oNhapMatKhau,
            obscureText: !_coHienMatKhau,
            textInputAction: TextInputAction.done,
            autofillHints: const [AutofillHints.password],
            onFieldSubmitted: (_) => _xuLyKhiNhanNutDangNhap(),
            decoration: _inputDecoration(
              label: 'Mật khẩu',
              hint: 'Nhập mật khẩu của bạn',
              prefixIcon: Icons.lock_outline_rounded,
              suffixIcon: IconButton(
                icon: Icon(
                  _coHienMatKhau ? Icons.visibility_off_rounded : Icons.visibility_rounded,
                  color: _muted,
                  size: 20,
                ),
                onPressed: () => setState(() => _coHienMatKhau = !_coHienMatKhau),
              ),
            ),
            validator: (v) => (v == null || v.isEmpty) ? 'Vui lòng nhập mật khẩu' : null,
          ),
          const SizedBox(height: 6),
          Align(
            alignment: Alignment.centerRight,
            child: TextButton(
              onPressed: () => Navigator.push(
                context,
                MaterialPageRoute(builder: (_) => const ManHinhQuenMatKhau()),
              ),
              style: TextButton.styleFrom(
                foregroundColor: _brandBlue,
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              ),
              child: const Text(
                'Quên mật khẩu?',
                style: TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
              ),
            ),
          ),
          const SizedBox(height: 8),
          Container(
            height: 52,
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [_brandDark, _brandBlue, _brandTeal],
                begin: Alignment.centerLeft,
                end: Alignment.centerRight,
              ),
              borderRadius: BorderRadius.circular(16),
              boxShadow: [
                BoxShadow(
                  color: _brandBlue.withValues(alpha: 0.34),
                  blurRadius: 18,
                  offset: const Offset(0, 8),
                ),
              ],
            ),
            child: Stack(
              children: [
                Positioned(
                  top: 0,
                  left: 16,
                  right: 16,
                  child: Container(
                    height: 1,
                    decoration: BoxDecoration(
                      gradient: LinearGradient(
                        colors: [
                          Colors.white.withValues(alpha: 0),
                          Colors.white.withValues(alpha: 0.35),
                          Colors.white.withValues(alpha: 0),
                        ],
                      ),
                    ),
                  ),
                ),
                Material(
                  color: Colors.transparent,
                  child: InkWell(
                    borderRadius: BorderRadius.circular(16),
                    onTap: _dangXuLy ? null : _xuLyKhiNhanNutDangNhap,
                    child: Center(
                      child: _dangXuLy
                          ? const SizedBox(
                              width: 22,
                              height: 22,
                              child: CircularProgressIndicator(
                                strokeWidth: 2.4,
                                color: Colors.white,
                              ),
                            )
                          : const Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Text(
                                  'Đăng nhập ngay',
                                  style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 15.5,
                                    fontWeight: FontWeight.w700,
                                    letterSpacing: 0.2,
                                  ),
                                ),
                                SizedBox(width: 8),
                                Icon(Icons.arrow_forward_rounded, color: Colors.white, size: 18),
                              ],
                            ),
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              const Text('Chưa có tài khoản? ', style: TextStyle(color: _muted, fontSize: 13.5)),
              GestureDetector(
                onTap: () => Navigator.push(
                  context,
                  MaterialPageRoute(builder: (_) => const ManHinhDangKy()),
                ),
                child: const Text(
                  'Đăng ký tài khoản',
                  style: TextStyle(
                    color: _brandTeal,
                    fontSize: 13.5,
                    fontWeight: FontWeight.w700,
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
      ),
    );
  }

  Widget _buildDemoSection() {
    final visibleAccounts = _moTatCaDemo ? _demoAccounts : _demoAccounts.take(3).toList();
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: const Color(0xFFE2E8F0)),
        boxShadow: [
          BoxShadow(
            color: _brandDark.withValues(alpha: 0.04),
            blurRadius: 14,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Container(
                width: 30,
                height: 30,
                decoration: BoxDecoration(
                  color: const Color(0xFFE6F0F8),
                  borderRadius: BorderRadius.circular(9),
                ),
                child: const Icon(Icons.bolt_rounded, color: _brandBlue, size: 17),
              ),
              const SizedBox(width: 9),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Trải nghiệm nhanh (Demo)',
                      style: TextStyle(
                        color: _ink,
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    Text(
                      'Chạm để điền sẵn SĐT • MK: 123456',
                      style: TextStyle(color: _muted, fontSize: 11),
                    ),
                  ],
                ),
              ),
              TextButton(
                onPressed: () => setState(() => _moTatCaDemo = !_moTatCaDemo),
                style: TextButton.styleFrom(
                  foregroundColor: _brandTeal,
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                  minimumSize: Size.zero,
                  tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
                child: Text(
                  _moTatCaDemo ? 'Thu gọn' : '8 vai trò',
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: visibleAccounts.map((acc) {
              final selected = _selectedDemoSdt == acc.sdt;
              return InkWell(
                borderRadius: BorderRadius.circular(11),
                onTap: () => _fillDemo(acc.sdt),
                child: AnimatedContainer(
                  duration: const Duration(milliseconds: 160),
                  padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 8),
                  decoration: BoxDecoration(
                    gradient: selected
                        ? const LinearGradient(colors: [_brandBlue, _brandTeal])
                        : null,
                    color: selected ? null : const Color(0xFFF6F8FB),
                    borderRadius: BorderRadius.circular(11),
                    border: Border.all(
                      color: selected ? Colors.transparent : const Color(0xFFDCE4EE),
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        acc.icon,
                        size: 14,
                        color: selected ? Colors.white : _brandBlue,
                      ),
                      const SizedBox(width: 6),
                      Text(
                        acc.label,
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: selected ? Colors.white : _ink,
                        ),
                      ),
                    ],
                  ),
                ),
              );
            }).toList(),
          ),
        ],
      ),
    );
  }

  Widget _heroStatChip(IconData icon, String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.13),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, color: _brandMint, size: 13),
          const SizedBox(width: 5),
          Text(
            text,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 11,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildMobileBody() {
    return FadeTransition(
      opacity: _fadeAnim,
      child: SlideTransition(
        position: _slideAnim,
        child: SingleChildScrollView(
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: Stack(
                children: [
                  // Nền gradient header cong phía sau (dùng Stack thay Transform.translate để căn giữa chuẩn & không lệch hit-test)
                  Positioned(
                    top: 0,
                    left: 0,
                    right: 0,
                    child: Container(
                      height: 315,
                      decoration: const BoxDecoration(
                        gradient: LinearGradient(
                          colors: [_brandDark, _brandBlue, _brandTeal],
                          begin: Alignment.topLeft,
                          end: Alignment.bottomRight,
                        ),
                        borderRadius: BorderRadius.vertical(bottom: Radius.circular(34)),
                      ),
                      child: Stack(
                        children: [
                          Positioned(
                            top: -42,
                            right: -30,
                            child: Container(
                              width: 150,
                              height: 150,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: Colors.white.withValues(alpha: 0.06),
                              ),
                            ),
                          ),
                          Positioned(
                            bottom: 16,
                            left: -34,
                            child: Container(
                              width: 110,
                              height: 110,
                              decoration: BoxDecoration(
                                shape: BoxShape.circle,
                                color: Colors.white.withValues(alpha: 0.05),
                              ),
                            ),
                          ),
                          Positioned(
                            left: 0,
                            right: 0,
                            bottom: 24,
                            height: 44,
                            child: CustomPaint(painter: _EcgWavePainter()),
                          ),
                        ],
                      ),
                    ),
                  ),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      SafeArea(
                        bottom: false,
                        child: SizedBox(
                          width: double.infinity,
                          child: Padding(
                            padding: const EdgeInsets.fromLTRB(20, 20, 20, 24),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.center,
                              children: [
                                _buildAppIconBadge(size: 72),
                                const SizedBox(height: 14),
                                const Text(
                                  'BỆNH VIỆN MEDICORE',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 20,
                                    fontWeight: FontWeight.w800,
                                    letterSpacing: 1.4,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  'Chăm sóc sức khỏe chuẩn mực & tận tâm',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(
                                    color: Colors.white.withValues(alpha: 0.78),
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w500,
                                  ),
                                ),
                                const SizedBox(height: 12),
                                Wrap(
                                  spacing: 8,
                                  runSpacing: 6,
                                  alignment: WrapAlignment.center,
                                  children: [
                                    _heroStatChip(Icons.schedule_rounded, 'Đặt lịch 24/7'),
                                    _heroStatChip(Icons.description_rounded, 'Hồ sơ số'),
                                    _heroStatChip(Icons.qr_code_2_rounded, 'Thanh toán QR'),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                      Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 16),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            Container(
                              padding: const EdgeInsets.all(22),
                              decoration: BoxDecoration(
                                color: Colors.white,
                                borderRadius: BorderRadius.circular(24),
                                border: Border.all(
                                  color: Colors.white.withValues(alpha: 0.9),
                                  width: 1.5,
                                ),
                                boxShadow: [
                                  BoxShadow(
                                    color: _brandDark.withValues(alpha: 0.11),
                                    blurRadius: 30,
                                    offset: const Offset(0, 14),
                                  ),
                                ],
                              ),
                              child: _buildLoginForm(showHeaderInside: false),
                            ),
                            const SizedBox(height: 14),
                            _buildDemoSection(),
                            const SizedBox(height: 14),
                            const HospitalDirectionsCard(),
                            const SizedBox(height: 14),
                            const Center(
                              child: Text(
                                '© 2026 Bệnh viện MediCore • Chuẩn Y khoa Số',
                                style: TextStyle(color: _muted, fontSize: 11.5),
                              ),
                            ),
                            const SizedBox(height: 20),
                          ],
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

  Widget _buildWideBody() {
    return FadeTransition(
      opacity: _fadeAnim,
      child: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 980),
              child: Container(
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(28),
                  boxShadow: [
                    BoxShadow(
                      color: _brandDark.withValues(alpha: 0.12),
                      blurRadius: 36,
                      offset: const Offset(0, 16),
                    ),
                  ],
                ),
                clipBehavior: Clip.antiAlias,
                child: IntrinsicHeight(
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Expanded(
                      flex: 5,
                      child: Container(
                        padding: const EdgeInsets.all(36),
                        decoration: const BoxDecoration(
                          gradient: LinearGradient(
                            colors: [_brandDark, _brandBlue, _brandTeal],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                        ),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            _buildAppIconBadge(size: 74),
                            const SizedBox(height: 22),
                            const Text(
                              'BỆNH VIỆN MEDICORE',
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: 24,
                                fontWeight: FontWeight.w800,
                                letterSpacing: 1.1,
                              ),
                            ),
                            const SizedBox(height: 10),
                            Text(
                              'Hệ thống bệnh viện đa khoa thông minh — kết nối liền mạch Bệnh nhân, Bác sĩ và toàn bộ khối Y tế.',
                              style: TextStyle(
                                color: Colors.white.withValues(alpha: 0.82),
                                fontSize: 14,
                                height: 1.55,
                              ),
                            ),
                            const SizedBox(height: 24),
                            _wideFeatureRow(
                              Icons.calendar_month_rounded,
                              'Đặt lịch khám & theo dõi số thứ tự trực tuyến',
                            ),
                            const SizedBox(height: 10),
                            _wideFeatureRow(
                              Icons.assignment_turned_in_rounded,
                              'Tra cứu hồ sơ bệnh án, kết quả XN & đơn thuốc',
                            ),
                            const SizedBox(height: 10),
                            _wideFeatureRow(
                              Icons.verified_user_rounded,
                              'Bảo mật định danh CCCD & BHYT điện tử',
                            ),
                            const SizedBox(height: 28),
                            Text(
                              '© 2026 Bệnh viện MediCore',
                              style: TextStyle(
                                color: Colors.white.withValues(alpha: 0.6),
                                fontSize: 12,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    Expanded(
                      flex: 6,
                      child: Padding(
                        padding: const EdgeInsets.all(32),
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          crossAxisAlignment: CrossAxisAlignment.stretch,
                          children: [
                            _buildLoginForm(showHeaderInside: true),
                            const SizedBox(height: 16),
                            _buildDemoSection(),
                            const SizedBox(height: 14),
                            const HospitalDirectionsCard(),
                          ],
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
      ),
    );
  }

  Widget _wideFeatureRow(IconData icon, String text) {
    return Row(
      children: [
        Container(
          width: 28,
          height: 28,
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.14),
            borderRadius: BorderRadius.circular(8),
          ),
          child: Icon(icon, color: Colors.white, size: 15),
        ),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            text,
            style: TextStyle(
              color: Colors.white.withValues(alpha: 0.9),
              fontSize: 13,
              fontWeight: FontWeight.w500,
            ),
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final isWide = MediaQuery.of(context).size.width >= 860;

    return Scaffold(
      backgroundColor: _pageBg,
      body: LoadingOverlay(
        isLoading: _dangXuLy,
        message: 'Đang đăng nhập...',
        child: isWide ? _buildWideBody() : _buildMobileBody(),
      ),
    );
  }
}

class _EcgWavePainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = Colors.white.withValues(alpha: 0.10)
      ..strokeWidth = 2.0
      ..style = PaintingStyle.stroke
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;

    final midY = size.height * 0.55;
    final w = size.width;
    final path = Path()
      ..moveTo(0, midY)
      ..lineTo(w * 0.18, midY)
      ..lineTo(w * 0.21, midY - 6)
      ..lineTo(w * 0.24, midY + 8)
      ..lineTo(w * 0.27, midY - 16)
      ..lineTo(w * 0.30, midY + 13)
      ..lineTo(w * 0.33, midY - 4)
      ..lineTo(w * 0.36, midY)
      ..lineTo(w * 0.66, midY)
      ..lineTo(w * 0.69, midY - 6)
      ..lineTo(w * 0.72, midY + 8)
      ..lineTo(w * 0.75, midY - 15)
      ..lineTo(w * 0.78, midY + 12)
      ..lineTo(w * 0.81, midY - 4)
      ..lineTo(w * 0.84, midY)
      ..lineTo(w, midY);

    canvas.drawPath(path, paint);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
