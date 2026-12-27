import 'dart:async';
import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import '../../widgets/o_nhap_lieu.dart';
import '../../widgets/loading_overlay.dart';
import '../../controllers/register_controller.dart';
import '../../services/firebase_phone_auth_service.dart';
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
  String _otpChannel = 'email'; // Mặc định Gmail (miễn phí & ổn định 100%)
  int _otpCooldownSec = 0;
  Timer? _otpTimer;
  String? _otpPreview;
  String? _firebaseVerificationId;
  String? _firebaseAutoIdToken;
  Uint8List? _avatarBytes;
  String? _avatarFilename;

  @override
  void initState() {
    super.initState();
    _oNhapMatKhau.addListener(_onPasswordChanged);
  }

  void _onPasswordChanged() {
    if (mounted) setState(() {});
  }

  @override
  void dispose() {
    _otpTimer?.cancel();
    _oNhapMatKhau.removeListener(_onPasswordChanged);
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

  void _startOtpCooldown(int seconds) {
    _otpTimer?.cancel();
    setState(() => _otpCooldownSec = seconds);
    _otpTimer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted) {
        t.cancel();
        return;
      }
      if (_otpCooldownSec <= 1) {
        t.cancel();
        setState(() => _otpCooldownSec = 0);
      } else {
        setState(() => _otpCooldownSec--);
      }
    });
  }

  Future<void> _guiOtp() async {
    if (_dangGuiOtp || _otpCooldownSec > 0) return;
    HapticFeedback.selectionClick();
    setState(() => _dangGuiOtp = true);

    // Kênh SMS trên Android di động: dùng Firebase Phone Auth gửi SMS thật trực tiếp
    if (_otpChannel == 'sms' && !kIsWeb) {
      final loiSdt = _dichVuDangKy.kiemTraSoDienThoai(_oNhapSdt.text);
      if (loiSdt != null) {
        if (mounted) setState(() => _dangGuiOtp = false);
        _hienThongBao(loiSdt, isError: true);
        return;
      }
      final fbRes = await FirebasePhoneAuthService.sendSmsOtp(_oNhapSdt.text);
      if (!mounted) return;
      setState(() {
        _dangGuiOtp = false;
        _otpPreview = null;
        if (fbRes.success) {
          _firebaseVerificationId = fbRes.verificationId;
          _firebaseAutoIdToken = fbRes.autoVerifiedIdToken;
        }
      });
      if (fbRes.success) {
        _startOtpCooldown(60);
        _hienThongBao(fbRes.message ?? 'Đã gửi mã OTP qua SMS', isError: false);
      } else {
        _hienThongBao(fbRes.message ?? 'Không gửi được SMS qua Firebase', isError: true);
      }
      return;
    }

    final res = await _dichVuDangKy.guiOtpDangKy(
      sdt: _oNhapSdt.text,
      email: _oNhapEmail.text,
      channel: _otpChannel,
    );
    if (!mounted) return;
    setState(() => _dangGuiOtp = false);
    if (res['success'] == true) {
      final otp = res['data']?['otp_preview']?.toString();
      final cooldown = int.tryParse('${res['data']?['cooldown'] ?? 60}') ?? 60;
      setState(() => _otpPreview = otp);
      _startOtpCooldown(cooldown);
      _hienThongBao(res['message']?.toString() ?? 'Đã gửi OTP', isError: false);
    } else {
      _hienThongBao(res['message']?.toString() ?? 'Không gửi được OTP', isError: true);
    }
  }

  Future<void> _xuLyKhiNhanNutDangKy() async {
    setState(() => _dangXuLy = true);
    try {
      String? firebaseIdToken;
      if (_otpChannel == 'sms' && !kIsWeb) {
        if ((_firebaseAutoIdToken ?? '').isNotEmpty) {
          firebaseIdToken = _firebaseAutoIdToken;
        } else if ((_firebaseVerificationId ?? '').isNotEmpty) {
          final smsCode = _oNhapOtp.text.trim();
          if (smsCode.length != 6) {
            if (mounted) setState(() => _dangXuLy = false);
            _hienThongBao('Vui lòng nhập đủ mã OTP 6 số nhận được từ SMS.', isError: true);
            return;
          }
          final vRes = await FirebasePhoneAuthService.verifySmsCode(
            verificationId: _firebaseVerificationId!,
            smsCode: smsCode,
          );
          if (!mounted) return;
          if (!vRes.success || (vRes.idToken ?? '').isEmpty) {
            setState(() => _dangXuLy = false);
            _hienThongBao(vRes.message ?? 'Mã OTP SMS không đúng hoặc đã hết hạn.', isError: true);
            return;
          }
          firebaseIdToken = vRes.idToken;
        } else {
          if (mounted) setState(() => _dangXuLy = false);
          _hienThongBao('Vui lòng bấm Gửi OTP để nhận mã SMS trước khi đăng ký.', isError: true);
          return;
        }
      }

      final ketQua = await _dichVuDangKy.dangKy(
        ho: _oNhapHo.text,
        ten: _oNhapTen.text,
        cccd: _oNhapCccd.text,
        sdt: _oNhapSdt.text,
        otp: _oNhapOtp.text,
        firebaseIdToken: firebaseIdToken,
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

  Widget _buildPasswordChecklist() {
    final pw = _oNhapMatKhau.text;
    final hasLen = pw.length >= 6;
    final hasUpper = RegExp(r'[A-Z]').hasMatch(pw);
    final hasLower = RegExp(r'[a-z]').hasMatch(pw);
    final hasDigit = RegExp(r'[0-9]').hasMatch(pw);

    Widget chip(String label, bool ok) {
      return AnimatedContainer(
        duration: const Duration(milliseconds: 160),
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
        decoration: BoxDecoration(
          color: ok ? const Color(0xFFDCFCE7) : const Color(0xFFF1F5F9),
          borderRadius: BorderRadius.circular(20),
          border: Border.all(
            color: ok ? const Color(0xFF86EFAC) : const Color(0xFFE2E8F0),
          ),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              ok ? Icons.check_circle_rounded : Icons.radio_button_unchecked_rounded,
              size: 13,
              color: ok ? const Color(0xFF15803D) : const Color(0xFF94A3B8),
            ),
            const SizedBox(width: 4),
            Text(
              label,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w600,
                color: ok ? const Color(0xFF166534) : const Color(0xFF64748B),
              ),
            ),
          ],
        ),
      );
    }

    return Padding(
      padding: const EdgeInsets.only(top: 8),
      child: Wrap(
        spacing: 6,
        runSpacing: 6,
        children: [
          chip('≥ 6 ký tự', hasLen),
          chip('Chữ hoa', hasUpper),
          chip('Chữ thường', hasLower),
          chip('Số', hasDigit),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF3F6FA),
      body: LoadingOverlay(
        isLoading: _dangXuLy,
        child: SafeArea(
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: SingleChildScrollView(
                keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                padding: const EdgeInsets.only(bottom: 24),
                child: Form(
                  key: _khoaForm,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      // Header cong gradient đồng bộ thiết kế flagship MediCore
                      Container(
                        padding: const EdgeInsets.fromLTRB(16, 14, 16, 26),
                        decoration: const BoxDecoration(
                          gradient: LinearGradient(
                            colors: [Color(0xFF072E54), Color(0xFF0B557A), Color(0xFF0E7C94)],
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                          borderRadius: BorderRadius.vertical(bottom: Radius.circular(28)),
                        ),
                        child: Column(
                          children: [
                            Row(
                              children: [
                                IconButton(
                                  onPressed: () => Navigator.pop(context),
                                  icon: const Icon(Icons.arrow_back_ios_new_rounded, color: Colors.white, size: 19),
                                  tooltip: 'Quay lại',
                                ),
                                const Expanded(
                                  child: Text(
                                    'Tạo tài khoản Bệnh nhân',
                                    textAlign: TextAlign.center,
                                    style: TextStyle(
                                      color: Colors.white,
                                      fontSize: 17,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                ),
                                const SizedBox(width: 48),
                              ],
                            ),
                            const SizedBox(height: 6),
                            Text(
                              'Xác thực OTP nhanh • Tự động cấp Sổ khám bệnh điện tử',
                              textAlign: TextAlign.center,
                              style: TextStyle(
                                color: Colors.white.withValues(alpha: 0.86),
                                fontSize: 12.5,
                              ),
                            ),
                          ],
                        ),
                      ),
                      Padding(
                        padding: const EdgeInsets.fromLTRB(18, 16, 18, 0),
                        child: Container(
                          decoration: AppDecor.card,
                          padding: const EdgeInsets.all(20),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                        Text('Đăng ký tài khoản', style: AppText.title2),
                        const SizedBox(height: 4),
                        Text('Xác thực OTP qua Gmail (miễn phí, ổn định) hoặc SMS', style: AppText.footnote),
                        const SizedBox(height: 14),

                        // Chọn kênh nhận mã OTP
                        Container(
                          padding: const EdgeInsets.all(4),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF1F5F9),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Row(
                            children: [
                              Expanded(
                                child: GestureDetector(
                                  onTap: () => setState(() => _otpChannel = 'email'),
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(vertical: 9),
                                    decoration: BoxDecoration(
                                      color: _otpChannel == 'email' ? AppColors.primary : Colors.transparent,
                                      borderRadius: BorderRadius.circular(9),
                                    ),
                                    child: Row(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        Icon(Icons.email_outlined, size: 15, color: _otpChannel == 'email' ? Colors.white : AppColors.subLabel),
                                        const SizedBox(width: 5),
                                        Text(
                                          'OTP qua Gmail',
                                          style: TextStyle(
                                            fontSize: 12.5,
                                            fontWeight: FontWeight.w700,
                                            color: _otpChannel == 'email' ? Colors.white : AppColors.subLabel,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                              ),
                              Expanded(
                                child: GestureDetector(
                                  onTap: () => setState(() => _otpChannel = 'sms'),
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(vertical: 9),
                                    decoration: BoxDecoration(
                                      color: _otpChannel == 'sms' ? AppColors.primary : Colors.transparent,
                                      borderRadius: BorderRadius.circular(9),
                                    ),
                                    child: Row(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        Icon(Icons.sms_outlined, size: 15, color: _otpChannel == 'sms' ? Colors.white : AppColors.subLabel),
                                        const SizedBox(width: 5),
                                        Text(
                                          'OTP qua SMS',
                                          style: TextStyle(
                                            fontSize: 12.5,
                                            fontWeight: FontWeight.w700,
                                            color: _otpChannel == 'sms' ? Colors.white : AppColors.subLabel,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 16),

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

                        _label(_otpChannel == 'email' ? 'Gmail / Email nhận OTP *' : 'Số điện thoại nhận OTP *'),
                        const SizedBox(height: 6),
                        Row(
                          children: [
                            Expanded(
                              child: _otpChannel == 'email'
                                  ? ONhapLieu(
                                      boQuanLy: _oNhapEmail,
                                      goiY: 'example@gmail.com',
                                      iconTrai: Icons.email_outlined,
                                      loaiBanPhim: TextInputType.emailAddress,
                                    )
                                  : ONhapLieu(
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
                                onPressed: (_dangGuiOtp || _otpCooldownSec > 0) ? null : _guiOtp,
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: AppColors.accent,
                                  foregroundColor: Colors.white,
                                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                                ),
                                child: Text(
                                  _dangGuiOtp
                                      ? 'Đang gửi...'
                                      : (_otpCooldownSec > 0
                                          ? 'Gửi lại (${_otpCooldownSec}s)'
                                          : 'Gửi OTP'),
                                ),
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
                                  ONhapLieu(boQuanLy: _oNhapHo, goiY: 'Nguyễn', iconTrai: Icons.badge_outlined),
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

                        _label(_otpChannel == 'email' ? 'Số điện thoại đăng nhập *' : 'Email *'),
                        const SizedBox(height: 6),
                        if (_otpChannel == 'email')
                          ONhapLieu(
                            boQuanLy: _oNhapSdt,
                            goiY: '0901234567',
                            iconTrai: Icons.phone_outlined,
                            loaiBanPhim: TextInputType.phone,
                          )
                        else
                          ONhapLieu(
                            boQuanLy: _oNhapEmail,
                            goiY: 'example@gmail.com',
                            iconTrai: Icons.email_outlined,
                            loaiBanPhim: TextInputType.emailAddress,
                          ),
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
                        _buildPasswordChecklist(),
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
    ),
    ),
    );
  }

  Widget _label(String text) => Text(
        text,
        style: AppText.footnote.copyWith(fontWeight: FontWeight.w600, color: AppColors.label2),
      );
}
