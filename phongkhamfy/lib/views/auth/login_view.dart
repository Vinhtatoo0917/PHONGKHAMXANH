import 'package:flutter/material.dart';
import '../../widgets/logo_phong_kham.dart';
import '../../widgets/loading_overlay.dart';
import '../../controllers/auth_controller.dart';
import '../../helpers/map_helper.dart';
import '../../theme/app_theme.dart';
import 'register_view.dart';
import 'forgot_password_view.dart';
import '../home/home_view.dart';
import '../admin/admin_home_view.dart';
import '../doctor/doctor_home_view.dart';
import '../cashier/cashier_home_view.dart';
import '../nurse/nurse_home_view.dart';
import '../reception/reception_home_view.dart';
import '../pharmacy/pharmacist_home_view.dart';
import '../lab/lab_tech_home_view.dart';

class ManHinhDangNhap extends StatefulWidget {
  const ManHinhDangNhap({super.key});

  @override
  State<ManHinhDangNhap> createState() => _TrangThaiManHinhDangNhap();
}

class _TrangThaiManHinhDangNhap extends State<ManHinhDangNhap> {
  final _khoaForm = GlobalKey<FormState>();
  final _oNhapEmail = TextEditingController();
  final _oNhapMatKhau = TextEditingController();
  final _dichVuDangNhap = DichVuXacThuc();

  bool _coHienMatKhau = false;
  bool _dangXuLy = false;

  @override
  void dispose() {
    _oNhapEmail.dispose();
    _oNhapMatKhau.dispose();
    super.dispose();
  }

  Future<void> _xuLyKhiNhanNutDangNhap() async {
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
        final tenHienThi = thongTinUser['ten'] ?? thongTinUser['name'] ?? thongTinUser['sdt'] ?? 'Người dùng';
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
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(noiDung, style: AppText.subhead.copyWith(color: Colors.white)),
        backgroundColor: isError ? AppColors.danger : AppColors.success,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        margin: const EdgeInsets.all(16),
      ),
    );
  }

  void _chuyenSangManHinhChinh(Map<String, dynamic> thongTinNguoiDung) {
    final vaiTro = (thongTinNguoiDung['VaiTro'] ?? 'BenhNhan').toString().toLowerCase();

    Widget target;
    if (vaiTro == 'admin') {
      target = AdminHomeView(
        tenNguoiDung: thongTinNguoiDung['email'] ?? thongTinNguoiDung['sdt'] ?? 'Admin',
        email: thongTinNguoiDung['email'] ?? thongTinNguoiDung['sdt'] ?? '',
      );
    } else if (vaiTro == 'bacsi') {
      target = DoctorHomeView(
        tenNguoiDung: thongTinNguoiDung['ten'] ?? thongTinNguoiDung['name'] ?? 'Bác sĩ',
        email: thongTinNguoiDung['email'] ?? thongTinNguoiDung['sdt'] ?? '',
      );
    } else if (vaiTro == 'thungan') {
      target = const CashierHomeView();
    } else if (vaiTro == 'yta') {
      target = const NurseHomeView();
    } else if (['checkin', 'nhanvien', 'receptionist'].contains(vaiTro)) {
      target = const ReceptionHomeView();
    } else if (vaiTro == 'duocsi') {
      target = const PharmacistHomeView();
    } else if (['ktv_xn', 'ktv_cdha'].contains(vaiTro)) {
      target = LabTechHomeView(role: vaiTro);
    } else {
      target = HomeView(
        tenNguoiDung: thongTinNguoiDung['ten'] ?? thongTinNguoiDung['name'] ?? 'Người dùng',
        email: thongTinNguoiDung['email'] ?? thongTinNguoiDung['sdt'] ?? '',
      );
    }

    Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => target));
  }

  void _fillDemo(String sdt) {
    _oNhapEmail.text = sdt;
    _oNhapMatKhau.text = '123456';
  }

  Widget _buildLoginForm() {
    return Form(
      key: _khoaForm,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text('Đăng nhập hệ thống', style: AppText.title2.copyWith(fontWeight: FontWeight.w800)),
          const SizedBox(height: 4),
          const Text('Nhập số điện thoại và mật khẩu để tiếp tục', style: AppText.footnote),
          const SizedBox(height: 22),
          TextFormField(
            controller: _oNhapEmail,
            keyboardType: TextInputType.phone,
            decoration: const InputDecoration(
              labelText: 'Số điện thoại',
              hintText: 'VD: 967287418',
              prefixIcon: Icon(Icons.phone_rounded),
            ),
            validator: (v) => (v == null || v.trim().isEmpty) ? 'Vui lòng nhập số điện thoại' : null,
          ),
          const SizedBox(height: 14),
          TextFormField(
            controller: _oNhapMatKhau,
            obscureText: !_coHienMatKhau,
            decoration: InputDecoration(
              labelText: 'Mật khẩu',
              prefixIcon: const Icon(Icons.lock_rounded),
              suffixIcon: IconButton(
                icon: Icon(_coHienMatKhau ? Icons.visibility_off_rounded : Icons.visibility_rounded),
                onPressed: () => setState(() => _coHienMatKhau = !_coHienMatKhau),
              ),
            ),
            validator: (v) => (v == null || v.isEmpty) ? 'Vui lòng nhập mật khẩu' : null,
          ),
          Align(
            alignment: Alignment.centerRight,
            child: TextButton(
              onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const ManHinhQuenMatKhau())),
              child: const Text('Quên mật khẩu?'),
            ),
          ),
          const SizedBox(height: 6),
          SizedBox(
            height: 48,
            child: ElevatedButton(
              onPressed: _dangXuLy ? null : _xuLyKhiNhanNutDangNhap,
              child: const Text('Đăng nhập', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700)),
            ),
          ),
          const SizedBox(height: 16),
          const Text('Tài khoản demo nhanh (MK: 123456):', style: AppText.caption),
          const SizedBox(height: 8),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              _demoChip('Admin', '967287418'),
              _demoChip('Lễ tân', '934567890'),
              _demoChip('Bác sĩ', '363455203'),
              _demoChip('Y tá', '911223344'),
              _demoChip('Dược sĩ', '922334455'),
              _demoChip('KTV XN', '933445566'),
              _demoChip('Thu ngân', '945678901'),
              _demoChip('Bệnh nhân', '363455205'),
            ],
          ),
          const SizedBox(height: 16),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              const Text('Chưa có tài khoản? ', style: AppText.footnote),
              TextButton(
                onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const ManHinhDangKy())),
                child: const Text('Đăng ký ngay'),
              ),
            ],
          ),
          const SizedBox(height: 12),
          const HospitalDirectionsCard(),
        ],
      ),
    );
  }

  Widget _demoChip(String label, String sdt) {
    return ActionChip(
      label: Text(label, style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600)),
      padding: EdgeInsets.zero,
      visualDensity: VisualDensity.compact,
      onPressed: () => _fillDemo(sdt),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isWide = MediaQuery.of(context).size.width >= 860;

    return Scaffold(
      backgroundColor: AppColors.bg,
      body: LoadingOverlay(
        isLoading: _dangXuLy,
        message: 'Đang đăng nhập...',
        child: SafeArea(
          child: Center(
            child: SingleChildScrollView(
              padding: const EdgeInsets.all(20),
              child: ConstrainedBox(
                constraints: BoxConstraints(maxWidth: isWide ? 960 : 440),
                child: isWide
                    ? Container(
                        decoration: AppDecor.card,
                        clipBehavior: Clip.antiAlias,
                        child: Row(
                          children: [
                            Expanded(
                              child: Container(
                                padding: const EdgeInsets.all(36),
                                decoration: const BoxDecoration(
                                  gradient: LinearGradient(
                                    colors: [AppColors.primary, AppColors.accent],
                                    begin: Alignment.topLeft,
                                    end: Alignment.bottomRight,
                                  ),
                                ),
                                child: const Column(
                                  mainAxisSize: MainAxisSize.min,
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Icon(Icons.local_hospital_rounded, color: Colors.white, size: 48),
                                    SizedBox(height: 20),
                                    Text(
                                      'BỆNH VIỆN MEDICORE',
                                      style: TextStyle(color: Colors.white, fontSize: 24, fontWeight: FontWeight.w800, letterSpacing: 1),
                                    ),
                                    SizedBox(height: 10),
                                    Text(
                                      'Hệ thống quản lý bệnh viện đa khoa hiện đại — đồng bộ xuyên suốt trên Điện thoại, Tablet và Máy tính.',
                                      style: TextStyle(color: Colors.white70, fontSize: 14, height: 1.5),
                                    ),
                                    SizedBox(height: 28),
                                    Text('© 2026 Bệnh viện MediCore', style: TextStyle(color: Colors.white60, fontSize: 12)),
                                  ],
                                ),
                              ),
                            ),
                            Expanded(
                              child: Padding(
                                padding: const EdgeInsets.all(32),
                                child: _buildLoginForm(),
                              ),
                            ),
                          ],
                        ),
                      )
                    : Container(
                        padding: const EdgeInsets.all(24),
                        decoration: AppDecor.card,
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            const LogoPhongKham(size: 72),
                            const SizedBox(height: 20),
                            _buildLoginForm(),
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
}
