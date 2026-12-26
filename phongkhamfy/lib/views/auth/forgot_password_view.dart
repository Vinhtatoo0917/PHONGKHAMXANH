import 'package:flutter/material.dart';
import '../../widgets/o_nhap_lieu.dart';
import '../../widgets/nut_gui_ma_xac_nhan.dart';
import '../../controllers/password_controller.dart';
import '../../theme/app_theme.dart';
import 'verify_otp_view.dart';
import '../../widgets/loading_overlay.dart';

class ManHinhQuenMatKhau extends StatefulWidget {
  const ManHinhQuenMatKhau({super.key});

  @override
  State<ManHinhQuenMatKhau> createState() => _TrangThaiManHinhQuenMatKhau();
}

class _TrangThaiManHinhQuenMatKhau extends State<ManHinhQuenMatKhau> {
  final _formKey = GlobalKey<FormState>();
  final _boQuanLySdt = TextEditingController();
  final _boQuanLyEmail = TextEditingController();
  bool _isPhoneMode = true; // Mặc định ưu tiên SĐT (SMS), chuyển tab sang Gmail dễ dàng
  bool _dangTaiDuLieu = false;
  bool _daGuiMa = false;
  final _dichVuQuenMatKhau = DichVuQuenMatKhau();

  @override
  void dispose() {
    _boQuanLySdt.dispose();
    _boQuanLyEmail.dispose();
    super.dispose();
  }

  Future<void> _xuLyGuiMaXacNhan() async {
    final identifier = _isPhoneMode
        ? _boQuanLySdt.text.trim()
        : _boQuanLyEmail.text.trim();
    setState(() => _dangTaiDuLieu = true);
    try {
      final ketQua = await _dichVuQuenMatKhau.guiMaXacNhan(
        identifier,
        isPhone: _isPhoneMode,
      );
      if (!mounted) return;
      setState(() => _dangTaiDuLieu = false);
      if (ketQua.thanhCong) {
        setState(() => _daGuiMa = true);
        _hienThiThongBao(ketQua.thongBao);
        Future.delayed(const Duration(milliseconds: 900), () {
          if (mounted) {
            Navigator.push(
              context,
              MaterialPageRoute(
                builder: (_) => ManHinhXacNhanOTP(
                  identifier: identifier,
                  isPhone: _isPhoneMode,
                  otpPreview: ketQua.otpPreview,
                ),
              ),
            );
          }
        });
      } else {
        _hienThiThongBao(ketQua.thongBao, laThatBai: true);
      }
    } catch (e) {
      if (!mounted) return;
      setState(() => _dangTaiDuLieu = false);
      _hienThiThongBao('Có lỗi xảy ra: $e', laThatBai: true);
    }
  }

  void _hienThiThongBao(String noiDung, {bool laThatBai = false}) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(noiDung, style: AppText.subhead.copyWith(color: Colors.white)),
        backgroundColor: laThatBai ? AppColors.danger : AppColors.success,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        margin: const EdgeInsets.all(16),
        duration: Duration(seconds: laThatBai ? 4 : 5),
      ),
    );
  }

  Widget _channelTab({
    required String label,
    required IconData icon,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return Expanded(
      child: GestureDetector(
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 180),
          padding: const EdgeInsets.symmetric(vertical: 11, horizontal: 8),
          decoration: BoxDecoration(
            color: selected ? AppColors.primary : Colors.transparent,
            borderRadius: BorderRadius.circular(11),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                icon,
                size: 17,
                color: selected ? Colors.white : AppColors.subLabel,
              ),
              const SizedBox(width: 6),
              Flexible(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: selected ? Colors.white : AppColors.subLabel,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: iosAppBar(
        title: 'Quên mật khẩu',
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios_new_rounded, size: 18),
          onPressed: () => Navigator.pop(context),
        ),
      ),
      body: LoadingOverlay(
        isLoading: _dangTaiDuLieu,
        child: SafeArea(
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 440),
              child: SingleChildScrollView(
                padding: const EdgeInsets.all(20),
                child: Form(
                  key: _formKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const SizedBox(height: 12),

                      // Header icon + title
                      Center(
                        child: Container(
                          width: 72,
                          height: 72,
                          decoration: BoxDecoration(
                            color: AppColors.primaryBg,
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: const Icon(Icons.lock_reset_rounded, color: AppColors.primary, size: 34),
                        ),
                      ),
                      const SizedBox(height: 16),
                      Center(child: Text('Khôi phục mật khẩu', style: AppText.title3)),
                      const SizedBox(height: 6),
                      Center(
                        child: Text(
                          _isPhoneMode
                              ? 'Nhập số điện thoại đã đăng ký để nhận mã OTP qua SMS'
                              : 'Nhập Gmail/Email đã đăng ký để nhận mã xác nhận',
                          style: AppText.subhead.copyWith(color: AppColors.subLabel),
                          textAlign: TextAlign.center,
                        ),
                      ),

                      const SizedBox(height: 24),

                      // Bộ chọn phương thức: Số điện thoại (SMS) hoặc Gmail / Email
                      Container(
                        padding: const EdgeInsets.all(4),
                        decoration: BoxDecoration(
                          color: Colors.white,
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(color: const Color(0xFFE2E8F0)),
                        ),
                        child: Row(
                          children: [
                            _channelTab(
                              label: 'Số điện thoại',
                              icon: Icons.sms_outlined,
                              selected: _isPhoneMode,
                              onTap: () => setState(() {
                                _isPhoneMode = true;
                                _daGuiMa = false;
                              }),
                            ),
                            _channelTab(
                              label: 'Gmail / Email',
                              icon: Icons.email_outlined,
                              selected: !_isPhoneMode,
                              onTap: () => setState(() {
                                _isPhoneMode = false;
                                _daGuiMa = false;
                              }),
                            ),
                          ],
                        ),
                      ),

                      const SizedBox(height: 18),

                      // Form card
                      IosSection(
                        title: _isPhoneMode ? 'Khôi phục qua SMS' : 'Khôi phục qua Gmail / Email',
                        children: [
                          Padding(
                            padding: const EdgeInsets.all(16),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  _isPhoneMode ? 'Số điện thoại đã đăng ký' : 'Gmail / Email đã đăng ký',
                                  style: AppText.footnote.copyWith(fontWeight: FontWeight.w600, color: AppColors.label2),
                                ),
                                const SizedBox(height: 8),
                                if (_isPhoneMode)
                                  ONhapLieu(
                                    boQuanLy: _boQuanLySdt,
                                    goiY: '0901234567',
                                    iconTrai: Icons.phone_outlined,
                                    loaiBanPhim: TextInputType.phone,
                                    kichHoat: !_daGuiMa,
                                  )
                                else
                                  ONhapLieu(
                                    boQuanLy: _boQuanLyEmail,
                                    goiY: 'example@gmail.com',
                                    iconTrai: Icons.email_outlined,
                                    loaiBanPhim: TextInputType.emailAddress,
                                    kichHoat: !_daGuiMa,
                                  ),
                              ],
                            ),
                          ),
                        ],
                      ),

                      const SizedBox(height: 16),

                      // Status banner
                      if (_daGuiMa)
                        Container(
                          padding: const EdgeInsets.all(14),
                          decoration: BoxDecoration(
                            color: AppColors.successBg,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: AppColors.success.withValues(alpha: 0.3)),
                          ),
                          child: Row(
                            children: [
                              const Icon(Icons.check_circle_outline_rounded, color: AppColors.success, size: 20),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  _isPhoneMode
                                      ? 'Mã OTP đã gửi qua SMS! Đang chuyển sang màn hình nhập mã...'
                                      : 'Mã đã gửi đến Gmail! Đang chuyển sang màn hình nhập mã...',
                                  style: AppText.footnote.copyWith(color: AppColors.success),
                                ),
                              ),
                            ],
                          ),
                        ),

                      const SizedBox(height: 24),

                      NutGuiMaXacNhan(dangTaiDuLieu: _dangTaiDuLieu, khiNhan: _xuLyGuiMaXacNhan),

                      const SizedBox(height: 20),

                      Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Text('Nhớ lại mật khẩu? ', style: AppText.subhead.copyWith(color: AppColors.subLabel)),
                          GestureDetector(
                            onTap: () => Navigator.pop(context),
                            child: Text('Đăng nhập', style: AppText.subhead.copyWith(color: AppColors.primary, fontWeight: FontWeight.w600)),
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
}
