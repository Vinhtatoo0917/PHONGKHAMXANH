import 'dart:typed_data';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../../widgets/logo_phong_kham.dart';
import '../../widgets/o_nhap_lieu.dart';
import '../../widgets/loading_overlay.dart';
import '../../controllers/register_controller.dart';
import '../../theme/app_theme.dart';
import '../home/home_view.dart';
import 'login_view.dart';

class ManHinhDangKy extends StatefulWidget {
  const ManHinhDangKy({super.key});

  @override
  State<ManHinhDangKy> createState() => _TrangThaiManHinhDangKy();
}

class _TrangThaiManHinhDangKy extends State<ManHinhDangKy> {
  final _khoaForm = GlobalKey<FormState>();
  final _oNhapHo = TextEditingController();
  final _oNhapTen = TextEditingController();
  final _oNhapCccd = TextEditingController();
  final _oNhapSdt = TextEditingController();
  final _oNhapOtp = TextEditingController();
  final _oNhapEmail = TextEditingController();
  final _oNhapMatKhau = TextEditingController();
  final _oNhapXacNhanMatKhau = TextEditingController();
  final _dichVuDangKy = DichVuDangKy();

  bool _coHienMatKhau = false;
  bool _coHienXacNhanMatKhau = false;
  bool _dangXuLy = false;
  bool _dangGuiOtp = false;
  String? _otpPreview;
  Uint8List? _avatarBytes;
  String? _avatarFilename;

  @override
  void dispose() {
    _oNhapHo.dispose();
    _oNhapTen.dispose();
    _oNhapCccd.dispose();
    _oNhapSdt.dispose();
    _oNhapOtp.dispose();
    _oNhapEmail.dispose();
    _oNhapMatKhau.dispose();
    _oNhapXacNhanMatKhau.dispose();
    super.dispose();
  }

  Future<void> _chonAnhDaiDien() async {
    try {
      final picker = ImagePicker();
      final picked = await picker.pickImage(source: ImageSource.gallery, maxWidth: 800, imageQuality: 85);
      if (picked == null) return;
      final bytes = await picked.readAsBytes();
      if (!mounted) return;
      setState(() {
        _avatarBytes = bytes;
        _avatarFilename = picked.name;
      });
    } catch (_) {
      if (mounted) _hienThongBao('Không thể chọn ảnh, vui lòng thử lại.', isError: true);
    }
  }

  Future<void> _guiOtp() async {
    setState(() => _dangGuiOtp = true);
    final res = await _dichVuDangKy.guiOtpDangKy(_oNhapSdt.text);
    if (!mounted) return;
    setState(() => _dangGuiOtp = false);
    if (res['success'] == true) {
      final otp = res['data']?['otp_preview']?.toString();
      setState(() => _otpPreview = otp);
      _hienThongBao(res['message']?.toString() ?? 'Đã gửi OTP', isError: false);
    } else {
      _hienThongBao(res['message']?.toString() ?? 'Không gửi được OTP', isError: true);
    }
  }

  Future<void> _xuLyKhiNhanNutDangKy() async {
    setState(() => _dangXuLy = true);
    try {
      final ketQua = await _dichVuDangKy.dangKy(
        ho: _oNhapHo.text,
        ten: _oNhapTen.text,
        cccd: _oNhapCccd.text,
        sdt: _oNhapSdt.text,
        otp: _oNhapOtp.text,
        email: _oNhapEmail.text,
        matKhau: _oNhapMatKhau.text,
        xacNhanMatKhau: _oNhapXacNhanMatKhau.text,
        avatarBytes: _avatarBytes,
        avatarFilename: _avatarFilename,
      );
      if (!mounted) return;
      setState(() => _dangXuLy = false);

      if (ketQua.thanhCong) {
        final user = ketQua.thongTinTaiKhoan ?? {};
        final maSoKham = user['ma_so_kham']?.toString() ?? '';
        final daDongBo = user['da_dong_bo_so_cu'] == true;
        final hoTen = user['HoTen']?.toString() ?? _oNhapSdt.text.trim();
        await showDialog<void>(
          context: context,
          barrierDismissible: false,
          builder: (ctx) => AlertDialog(
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
            title: const Row(
              children: [
                Icon(Icons.verified_rounded, color: AppColors.success, size: 28),
                SizedBox(width: 8),
                Expanded(child: Text('Tạo tài khoản thành công!', style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800))),
              ],
            ),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Chào mừng $hoTen đến với Bệnh viện MediCore.'),
                const SizedBox(height: 8),
                if (maSoKham.isNotEmpty)
                  Container(
                    width: double.infinity,
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(color: AppColors.primaryBg, borderRadius: BorderRadius.circular(12)),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          daDongBo ? 'Đã tìm thấy & đồng bộ Sổ khám bệnh theo CCCD:' : 'Đã cấp mới Sổ khám bệnh điện tử:',
                          style: const TextStyle(fontSize: 12, color: AppColors.subLabel),
                        ),
                        Text(maSoKham, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppColors.primary)),
                      ],
                    ),
                  ),
                const SizedBox(height: 8),
                const Text('Bạn có thể bổ sung CCCD/BHYT hoặc liên kết hồ sơ cũ trong mục "Hồ sơ người thân" ở Trang chủ.', style: TextStyle(fontSize: 12, color: AppColors.subLabel)),
              ],
            ),
            actions: [
              ElevatedButton(
                onPressed: () => Navigator.pop(ctx),
                child: const Text('Vào Trang chủ'),
              ),
            ],
          ),
        );
        if (!mounted) return;
        Navigator.pushAndRemoveUntil(
          context,
          MaterialPageRoute(builder: (_) => HomeView(tenNguoiDung: hoTen, email: _oNhapEmail.text.trim())),
          (_) => false,
        );
      } else {
        _hienThongBao(ketQua.thongBaoLoi ?? 'Đăng ký thất bại', isError: true);
      }
    } catch (_) {
      if (mounted) {
        setState(() => _dangXuLy = false);
        _hienThongBao('Có lỗi xảy ra. Vui lòng thử lại.', isError: true);
      }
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      body: LoadingOverlay(
        isLoading: _dangXuLy,
        child: SafeArea(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 16),
            child: Form(
              key: _khoaForm,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const SizedBox(height: 16),
                  const Center(child: LogoPhongKham()),
                  const SizedBox(height: 20),
                  Container(
                    decoration: AppDecor.card,
                    padding: const EdgeInsets.all(22),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('Đăng ký nhanh (Bước 1)', style: AppText.title2),
                        const SizedBox(height: 4),
                        Text('Xác thực SĐT bằng OTP để tạo tài khoản trong 30 giây', style: AppText.footnote),
                        const SizedBox(height: 18),

                        Center(
                          child: Column(
                            children: [
                              GestureDetector(
                                onTap: _chonAnhDaiDien,
                                child: Stack(
                                  children: [
                                    CircleAvatar(
                                      radius: 38,
                                      backgroundColor: AppColors.primaryBg,
                                      backgroundImage: _avatarBytes != null ? MemoryImage(_avatarBytes!) : null,
                                      child: _avatarBytes == null ? const Icon(Icons.person_rounded, size: 38, color: AppColors.primary) : null,
                                    ),
                                    Positioned(
                                      right: 0,
                                      bottom: 0,
                                      child: Container(
                                        padding: const EdgeInsets.all(5),
                                        decoration: const BoxDecoration(color: AppColors.primary, shape: BoxShape.circle),
                                        child: const Icon(Icons.camera_alt_rounded, size: 14, color: Colors.white),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                _avatarBytes == null ? 'Thêm ảnh đại diện (tùy chọn)' : 'Đã chọn ảnh đại diện',
                                style: AppText.caption.copyWith(color: AppColors.subLabel, fontWeight: FontWeight.w600),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 18),

                        _label('Số điện thoại *'),
                        const SizedBox(height: 6),
                        Row(
                          children: [
                            Expanded(
                              child: ONhapLieu(
                                boQuanLy: _oNhapSdt,
                                goiY: '0901234567',
                                iconTrai: Icons.phone_outlined,
                                loaiBanPhim: TextInputType.phone,
                              ),
                            ),
                            const SizedBox(width: 8),
                            SizedBox(
                              height: 48,
                              child: ElevatedButton(
                                onPressed: _dangGuiOtp ? null : _guiOtp,
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: AppColors.accent,
                                  foregroundColor: Colors.white,
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                ),
                                child: Text(_dangGuiOtp ? 'Đang gửi...' : 'Gửi OTP'),
                              ),
                            ),
                          ],
                        ),
                        if (_otpPreview != null) ...[
                          const SizedBox(height: 8),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                            decoration: BoxDecoration(
                              color: const Color(0xFFE6FFFA),
                              borderRadius: BorderRadius.circular(10),
                              border: Border.all(color: AppColors.accent.withValues(alpha: 0.4)),
                            ),
                            child: Row(
                              children: [
                                const Icon(Icons.sms_outlined, size: 16, color: AppColors.accent),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Text('Mã OTP test của bạn: $_otpPreview', style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppColors.accent)),
                                ),
                                GestureDetector(
                                  onTap: () => setState(() => _oNhapOtp.text = _otpPreview!),
                                  child: const Text('Điền nhanh', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: AppColors.primary)),
                                ),
                              ],
                            ),
                          ),
                        ],
                        const SizedBox(height: 14),

                        _label('Mã xác thực OTP (6 số) *'),
                        const SizedBox(height: 6),
                        ONhapLieu(boQuanLy: _oNhapOtp, goiY: 'Nhập 6 số OTP', iconTrai: Icons.verified_user_outlined, loaiBanPhim: TextInputType.number),
                        const SizedBox(height: 14),

                        _label('Số CCCD / CMND *'),
                        const SizedBox(height: 6),
                        ONhapLieu(boQuanLy: _oNhapCccd, goiY: '079095001234', iconTrai: Icons.credit_card_outlined, loaiBanPhim: TextInputType.number),
                        const SizedBox(height: 14),

                        Row(
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  _label('Họ (tùy chọn)'),
                                  const SizedBox(height: 6),
                                  ONhapLieu(boQuanLy: _oNhapHo, goiY: 'Nguyễn Văn', iconTrai: Icons.badge_outlined),
                                ],
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  _label('Tên (tùy chọn)'),
                                  const SizedBox(height: 6),
                                  ONhapLieu(boQuanLy: _oNhapTen, goiY: 'An', iconTrai: Icons.person_outline_rounded),
                                ],
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 14),

                        _label('Email *'),
                        const SizedBox(height: 6),
                        ONhapLieu(boQuanLy: _oNhapEmail, goiY: 'example@email.com', iconTrai: Icons.email_outlined, loaiBanPhim: TextInputType.emailAddress),
                        const SizedBox(height: 14),

                        _label('Mật khẩu *'),
                        const SizedBox(height: 6),
                        ONhapLieu(
                          boQuanLy: _oNhapMatKhau,
                          goiY: '••••••••',
                          iconTrai: Icons.lock_outline_rounded,
                          laMatKhau: true,
                          hienThiMatKhau: _coHienMatKhau,
                          khiBatTatHienThiMatKhau: () => setState(() => _coHienMatKhau = !_coHienMatKhau),
                        ),
                        const SizedBox(height: 4),
                        Text('Mật khẩu phải có chữ hoa, chữ thường và số', style: AppText.caption.copyWith(color: AppColors.subLabel, fontStyle: FontStyle.italic)),
                        const SizedBox(height: 14),

                        _label('Nhập lại mật khẩu *'),
                        const SizedBox(height: 6),
                        ONhapLieu(
                          boQuanLy: _oNhapXacNhanMatKhau,
                          goiY: '••••••••',
                          iconTrai: Icons.lock_outline_rounded,
                          laMatKhau: true,
                          hienThiMatKhau: _coHienXacNhanMatKhau,
                          khiBatTatHienThiMatKhau: () => setState(() => _coHienXacNhanMatKhau = !_coHienXacNhanMatKhau),
                        ),
                        const SizedBox(height: 22),

                        SizedBox(
                          width: double.infinity,
                          height: 50,
                          child: ElevatedButton(
                            onPressed: _dangXuLy ? null : _xuLyKhiNhanNutDangKy,
                            child: _dangXuLy
                                ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2.5))
                                : const Text('Đăng ký & Vào ứng dụng'),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 18),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Text('Đã có tài khoản? ', style: AppText.subhead.copyWith(color: AppColors.subLabel)),
                      GestureDetector(
                        onTap: () => Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => const ManHinhDangNhap())),
                        child: Text('Đăng nhập ngay', style: AppText.subhead.copyWith(color: AppColors.primary, fontWeight: FontWeight.w600)),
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

  Widget _label(String text) => Text(
        text,
        style: AppText.footnote.copyWith(fontWeight: FontWeight.w600, color: AppColors.label2),
      );
}
