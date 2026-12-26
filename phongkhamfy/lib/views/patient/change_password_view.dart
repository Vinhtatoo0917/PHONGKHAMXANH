import 'package:flutter/material.dart';
import 'package:phongkhamfy/services/hospital_api_service.dart';
import 'package:phongkhamfy/services/session_manager.dart';
import 'package:phongkhamfy/views/auth/login_view.dart';

class ChangePasswordView extends StatefulWidget {
  const ChangePasswordView({super.key});

  @override
  State<ChangePasswordView> createState() => _ChangePasswordViewState();
}

class _ChangePasswordViewState extends State<ChangePasswordView> {
  static const Color _bg = Color(0xFFF3F6FA);
  static const Color _brandDark = Color(0xFF072E54);
  static const Color _brandBlue = Color(0xFF0A4D7C);
  static const Color _brandTeal = Color(0xFF0E7C94);
  static const Color _muted = Color(0xFF627D98);

  final _oldCtrl = TextEditingController();
  final _newCtrl = TextEditingController();
  final _confirmCtrl = TextEditingController();
  final _formKey = GlobalKey<FormState>();

  bool _showOld = false;
  bool _showNew = false;
  bool _showConfirm = false;
  bool _isLoading = false;

  @override
  void dispose() {
    _oldCtrl.dispose();
    _newCtrl.dispose();
    _confirmCtrl.dispose();
    super.dispose();
  }

  ({String label, double progress, Color color}) _strengthInfo(String pwd) {
    if (pwd.isEmpty) {
      return (label: 'Chưa nhập', progress: 0, color: const Color(0xFFCBD5E1));
    }
    int score = 0;
    if (pwd.length >= 6) score++;
    if (pwd.length >= 8) score++;
    if (RegExp(r'[A-Za-z]').hasMatch(pwd) && RegExp(r'\d').hasMatch(pwd)) score++;
    if (RegExp(r'[^A-Za-z0-9]').hasMatch(pwd)) score++;

    if (score <= 1) {
      return (label: 'Yếu', progress: 0.3, color: const Color(0xFFDC2626));
    }
    if (score == 2) {
      return (label: 'Trung bình', progress: 0.65, color: const Color(0xFFD97706));
    }
    return (label: 'Mạnh', progress: 1.0, color: const Color(0xFF0F766E));
  }

  Future<void> _handleChangePassword() async {
    if (!_formKey.currentState!.validate() || _isLoading) return;
    setState(() => _isLoading = true);

    try {
      final res = await HospitalApiService.post('/change-password', {
        'old_password': _oldCtrl.text,
        'password': _newCtrl.text,
        'password_confirmation': _confirmCtrl.text,
      });
      if (!mounted) return;

      if (res['success'] == true) {
        final requireRelogin = res['require_relogin'] == true;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Đổi mật khẩu thành công'),
            backgroundColor: const Color(0xFF0F766E),
          ),
        );
        if (requireRelogin) {
          await SessionManager().clearSession();
          if (!mounted) return;
          Navigator.pushAndRemoveUntil(
            context,
            MaterialPageRoute(builder: (_) => const ManHinhDangNhap()),
            (_) => false,
          );
        } else {
          Navigator.pop(context, true);
        }
      } else {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(res['message']?.toString() ?? 'Đổi mật khẩu thất bại'),
            backgroundColor: const Color(0xFFDC2626),
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Lỗi: ${e.toString().replaceFirst('Exception: ', '')}'),
          backgroundColor: const Color(0xFFDC2626),
        ),
      );
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  InputDecoration _decor(String label, String hint, bool visible, VoidCallback onToggle) {
    return InputDecoration(
      labelText: label,
      hintText: hint,
      labelStyle: const TextStyle(fontSize: 13, color: _muted),
      hintStyle: const TextStyle(fontSize: 13, color: Color(0xFF94A3B8)),
      prefixIcon: const Icon(Icons.lock_outline_rounded, size: 19, color: _brandBlue),
      suffixIcon: IconButton(
        onPressed: onToggle,
        icon: Icon(
          visible ? Icons.visibility_rounded : Icons.visibility_off_rounded,
          size: 19,
          color: _muted,
        ),
      ),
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

  Widget _ruleRow(bool passed, String text) {
    return Padding(
      padding: const EdgeInsets.only(top: 5),
      child: Row(
        children: [
          Icon(
            passed ? Icons.check_circle_rounded : Icons.radio_button_unchecked_rounded,
            size: 15,
            color: passed ? const Color(0xFF0F766E) : _muted,
          ),
          const SizedBox(width: 7),
          Text(
            text,
            style: TextStyle(
              fontSize: 12,
              fontWeight: passed ? FontWeight.w700 : FontWeight.w500,
              color: passed ? const Color(0xFF0F766E) : _muted,
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final newPwd = _newCtrl.text;
    final strength = _strengthInfo(newPwd);
    final hasMin6 = newPwd.length >= 6;
    final diffOld = newPwd.isNotEmpty && newPwd != _oldCtrl.text;
    final hasAlphaNum = RegExp(r'[A-Za-z]').hasMatch(newPwd) && RegExp(r'\d').hasMatch(newPwd);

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
                                'Đổi mật khẩu',
                                style: TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800),
                              ),
                              Text(
                                'Bảo mật tài khoản Bệnh viện MediCore',
                                style: TextStyle(color: Colors.white70, fontSize: 11.5),
                              ),
                            ],
                          ),
                        ),
                        Container(
                          padding: const EdgeInsets.all(9),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.16),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: const Icon(Icons.shield_outlined, color: Colors.white, size: 22),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
              Expanded(
                child: SingleChildScrollView(
                  keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
                  padding: const EdgeInsets.fromLTRB(14, 14, 14, 28),
                  child: Form(
                    key: _formKey,
                    child: Column(
                      children: [
                        Container(
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFEFF6FF),
                            borderRadius: BorderRadius.circular(14),
                            border: Border.all(color: const Color(0xFFBFDBFE)),
                          ),
                          child: const Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Icon(Icons.info_outline_rounded, size: 18, color: _brandBlue),
                              SizedBox(width: 9),
                              Expanded(
                                child: Text(
                                  'Sau khi đổi mật khẩu thành công, phiên đăng nhập hiện tại sẽ tự động đăng xuất để đảm bảo an toàn cho hồ sơ y tế của bạn.',
                                  style: TextStyle(fontSize: 12, color: _brandDark, height: 1.4),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 14),
                        Container(
                          padding: const EdgeInsets.all(16),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(18),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.03),
                                blurRadius: 8,
                                offset: const Offset(0, 2),
                              ),
                            ],
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              TextFormField(
                                controller: _oldCtrl,
                                obscureText: !_showOld,
                                onChanged: (_) => setState(() {}),
                                decoration: _decor(
                                  'Mật khẩu hiện tại *',
                                  'Nhập mật khẩu đang sử dụng',
                                  _showOld,
                                  () => setState(() => _showOld = !_showOld),
                                ),
                                validator: (v) => (v == null || v.isEmpty) ? 'Vui lòng nhập mật khẩu hiện tại' : null,
                              ),
                              const SizedBox(height: 14),
                              TextFormField(
                                controller: _newCtrl,
                                obscureText: !_showNew,
                                onChanged: (_) => setState(() {}),
                                decoration: _decor(
                                  'Mật khẩu mới *',
                                  'Tối thiểu 6 ký tự',
                                  _showNew,
                                  () => setState(() => _showNew = !_showNew),
                                ),
                                validator: (v) {
                                  if (v == null || v.isEmpty) return 'Vui lòng nhập mật khẩu mới';
                                  if (v.length < 6) return 'Mật khẩu phải có ít nhất 6 ký tự';
                                  if (v == _oldCtrl.text) return 'Mật khẩu mới phải khác mật khẩu hiện tại';
                                  return null;
                                },
                              ),
                              if (newPwd.isNotEmpty) ...[
                                const SizedBox(height: 10),
                                Row(
                                  children: [
                                    Expanded(
                                      child: ClipRRect(
                                        borderRadius: BorderRadius.circular(6),
                                        child: LinearProgressIndicator(
                                          value: strength.progress,
                                          minHeight: 6,
                                          backgroundColor: const Color(0xFFE2E8F0),
                                          valueColor: AlwaysStoppedAnimation<Color>(strength.color),
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 10),
                                    Text(
                                      strength.label,
                                      style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: strength.color),
                                    ),
                                  ],
                                ),
                              ],
                              const SizedBox(height: 6),
                              _ruleRow(hasMin6, 'Ít nhất 6 ký tự'),
                              _ruleRow(diffOld, 'Khác mật khẩu hiện tại'),
                              _ruleRow(hasAlphaNum, 'Kết hợp chữ và số (khuyến nghị)'),
                              const SizedBox(height: 14),
                              TextFormField(
                                controller: _confirmCtrl,
                                obscureText: !_showConfirm,
                                decoration: _decor(
                                  'Xác nhận mật khẩu mới *',
                                  'Nhập lại mật khẩu mới',
                                  _showConfirm,
                                  () => setState(() => _showConfirm = !_showConfirm),
                                ),
                                validator: (v) {
                                  if (v == null || v.isEmpty) return 'Vui lòng xác nhận mật khẩu mới';
                                  if (v != _newCtrl.text) return 'Mật khẩu xác nhận không trùng khớp';
                                  return null;
                                },
                              ),
                              const SizedBox(height: 20),
                              SizedBox(
                                width: double.infinity,
                                height: 48,
                                child: FilledButton.icon(
                                  onPressed: _isLoading ? null : _handleChangePassword,
                                  icon: _isLoading
                                      ? const SizedBox(
                                          width: 18,
                                          height: 18,
                                          child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                        )
                                      : const Icon(Icons.lock_reset_rounded, size: 19),
                                  label: Text(
                                    _isLoading ? 'Đang cập nhật...' : 'Cập nhật mật khẩu',
                                    style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
                                  ),
                                  style: FilledButton.styleFrom(
                                    backgroundColor: _brandBlue,
                                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(13)),
                                  ),
                                ),
                              ),
                            ],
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
      ),
    );
  }
}
