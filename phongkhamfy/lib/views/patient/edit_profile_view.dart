import 'dart:async';
import 'package:flutter/material.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';
import 'package:phongkhamfy/controllers/profile_controller.dart';
import 'package:phongkhamfy/widgets/loading_view.dart';
import 'package:phongkhamfy/theme/app_theme.dart';

class EditProfileView extends StatefulWidget {
  const EditProfileView({super.key});

  @override
  State<EditProfileView> createState() => _EditProfileViewState();
}

class _EditProfileViewState extends State<EditProfileView> {
  final controller = Get.put(ProfileController());
  final _formKey = GlobalKey<FormState>();

  late TextEditingController _hoController;
  late TextEditingController _tenController;
  late TextEditingController _emailController;
  late TextEditingController _cccdController;
  late TextEditingController _diachiController;
  late TextEditingController _bhytController;
  
  String? _gioiTinh;
  DateTime? _ngaySinh;
  StreamSubscription? _profileSub;

  bool get _isIdentityLocked {
    final p = controller.profile.value?['BenhNhan'];
    if (p is Map) {
      final cccd = p['cccd']?.toString().trim() ?? '';
      return cccd.isNotEmpty;
    }
    return false;
  }

  @override
  void initState() {
    super.initState();
    _initControllers();
    controller.getProfile();
    
    // Lắng nghe sự thay đổi của profile để cập nhật controller
    _profileSub = controller.profile.listen((p) {
      if (mounted) {
        setState(() {
          _updateControllerValues();
        });
      }
    });
  }

  void _initControllers() {
    _hoController = TextEditingController();
    _tenController = TextEditingController();
    _emailController = TextEditingController();
    _cccdController = TextEditingController();
    _diachiController = TextEditingController();
    _bhytController = TextEditingController();
    _updateControllerValues();
  }

  void _updateControllerValues() {
    final p = controller.profile.value?['BenhNhan'] ?? {};
    final account = controller.profile.value ?? {};
    
    _hoController.text = p['ho']?.toString() ?? '';
    _tenController.text = p['ten']?.toString() ?? '';
    _emailController.text = account['email']?.toString() ?? '';
    _cccdController.text = p['cccd']?.toString() ?? '';
    _diachiController.text = p['diachi']?.toString() ?? '';
    _bhytController.text = p['BHYT']?.toString() ?? '';
    
    _gioiTinh = p['gioitinh']?.toString();
    _ngaySinh = p['ngaysinh'] != null
        ? DateTime.tryParse(p['ngaysinh'].toString())
        : null;
  }

  @override
  void dispose() {
    _profileSub?.cancel();
    _hoController.dispose();
    _tenController.dispose();
    _emailController.dispose();
    _cccdController.dispose();
    _diachiController.dispose();
    _bhytController.dispose();
    super.dispose();
  }

  Future<void> _selectDate() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _ngaySinh ?? DateTime(2000),
      firstDate: DateTime(1900),
      lastDate: DateTime.now(),
      builder: (context, child) {
        return Theme(
          data: Theme.of(context).copyWith(
            colorScheme: ColorScheme.light(primary: AppColors.primary),
          ),
          child: child!,
        );
      },
    );

    if (picked != null) {
      setState(() => _ngaySinh = picked);
    }
  }

  void _onSave() async {
    if (!_formKey.currentState!.validate()) return;

    final data = {
      'ho': _hoController.text.trim(),
      'ten': _tenController.text.trim(),
      'email': _emailController.text.trim(),
      'ngaysinh': _ngaySinh != null ? DateFormat('yyyy-MM-dd').format(_ngaySinh!) : null,
      'gioitinh': _gioiTinh,
      'cccd': _cccdController.text.trim(),
      'diachi': _diachiController.text.trim(),
      'BHYT': _bhytController.text.trim(),
    };

    final success = await controller.updateProfile(data);
    if (success) {
      if (!mounted) return;
      
      await showDialog(
        context: context,
        barrierDismissible: false,
        builder: (context) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const SizedBox(height: 10),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: AppColors.primary.withValues(alpha: 0.1),
                  shape: BoxShape.circle,
                ),
                child: Icon(Icons.check_circle_rounded, color: AppColors.primary, size: 64),
              ),
              const SizedBox(height: 24),
              const Text(
                'Thành công!',
                style: TextStyle(fontSize: 22, fontWeight: FontWeight.w900),
              ),
              const SizedBox(height: 8),
              const Text(
                'Thông tin cá nhân của bạn đã được cập nhật thành công.',
                textAlign: TextAlign.center,
                style: TextStyle(color: Colors.grey, fontSize: 14),
              ),
              const SizedBox(height: 24),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: () => Navigator.pop(context),
                  style: FilledButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                  ),
                  child: const Text('Đóng', style: TextStyle(fontWeight: FontWeight.w800)),
                ),
              ),
            ],
          ),
        ),
      );
      
      Get.back();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.bg,
      appBar: iosAppBar(
        title: 'Thông tin cá nhân',
        leading: IconButton(
          icon: const Icon(Icons.arrow_back_ios_new_rounded),
          onPressed: () => Get.back(),
        ),
      ),
      body: Obx(() {
        if (controller.isLoading.value) {
          return const LoadingView(
            message: 'Đang tải hồ sơ...',
            isOverlay: false,
          );
        }

        return Stack(
          children: [
            SingleChildScrollView(
              padding: const EdgeInsets.fromLTRB(20, 24, 20, 100),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                          Center(
                            child: Stack(
                              children: [
                                Container(
                                  padding: const EdgeInsets.all(4),
                                  decoration: BoxDecoration(
                                    color: Colors.white,
                                    shape: BoxShape.circle,
                                    boxShadow: [
                                      BoxShadow(color: AppColors.primary.withValues(alpha: 0.1), blurRadius: 20, offset: const Offset(0, 10)),
                                    ],
                                  ),
                                  child: const CircleAvatar(
                                    radius: 50,
                                    backgroundColor: AppColors.fill,
                                    child: Icon(Icons.person_rounded, size: 50, color: AppColors.separator),
                                  ),
                                ),
                                Positioned(
                                  bottom: 0,
                                  right: 0,
                                  child: Container(
                                    padding: const EdgeInsets.all(8),
                                    decoration: BoxDecoration(color: AppColors.primary, shape: BoxShape.circle, border: Border.all(color: Colors.white, width: 3)),
                                    child: const Icon(Icons.camera_alt_rounded, color: Colors.white, size: 18),
                                  ),
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 24),
                          if (_isIdentityLocked) ...[
                            Container(
                              padding: const EdgeInsets.all(14),
                              decoration: BoxDecoration(
                                color: AppColors.infoBg,
                                borderRadius: BorderRadius.circular(14),
                                border: Border.all(
                                  color: AppColors.primary.withValues(alpha: 0.25),
                                ),
                              ),
                              child: const Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Icon(Icons.verified_user_rounded, color: AppColors.primary, size: 20),
                                  SizedBox(width: 10),
                                  Expanded(
                                    child: Text(
                                      'Hồ sơ đã định danh theo CCCD. Bạn chỉ có thể tự cập nhật Email, Địa chỉ và Số thẻ BHYT. Nếu cần sửa Họ tên, Ngày sinh, Giới tính hoặc CCCD, vui lòng mang CCCD gốc đến quầy Lễ tân.',
                                      style: TextStyle(fontSize: 12.5, color: AppColors.primary, height: 1.35),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(height: 20),
                          ],
                          _buildSectionHeader('Thông tin cơ bản'),
                          const SizedBox(height: 16),
                          _panel(
                            child: Column(
                              children: [
                                Row(
                                  children: [
                                    Expanded(child: _textField(_hoController, 'Họ', Icons.person_outline, locked: _isIdentityLocked)),
                                    const SizedBox(width: 12),
                                    Expanded(child: _textField(_tenController, 'Tên', Icons.person_outline, locked: _isIdentityLocked)),
                                  ],
                                ),
                                const SizedBox(height: 16),
                                _textField(_emailController, 'Email', Icons.email_outlined, keyboardType: TextInputType.emailAddress),
                                const SizedBox(height: 16),
                                Row(
                                  children: [
                                    Expanded(child: _datePickerField('Ngày sinh', _ngaySinh, _selectDate, locked: _isIdentityLocked)),
                                    const SizedBox(width: 12),
                                    Expanded(child: _dropdownField('Giới tính', Icons.wc_outlined, ['Nam', 'Nữ', 'Khác'], locked: _isIdentityLocked)),
                                  ],
                                ),
                              ],
                            ),
                          ),
                          const SizedBox(height: 24),
                          _buildSectionHeader('Thông tin định danh'),
                          const SizedBox(height: 16),
                          _panel(
                            child: Column(
                              children: [
                                _textField(_cccdController, 'Số CCCD/Passport', Icons.badge_outlined, locked: _isIdentityLocked),
                                const SizedBox(height: 16),
                                _textField(_bhytController, 'Số thẻ BHYT (nếu có)', Icons.health_and_safety_outlined, required: false),
                              ],
                            ),
                          ),
                          const SizedBox(height: 24),
                          _buildSectionHeader('Địa chỉ liên lạc'),
                          const SizedBox(height: 16),
                          _panel(
                            child: _textField(_diachiController, 'Địa chỉ hiện tại', Icons.location_on_outlined, maxLines: 2),
                          ),
                          const SizedBox(height: 40),
                          SizedBox(
                            width: double.infinity,
                            height: 58,
                            child: FilledButton(
                              onPressed: controller.isUpdating.value ? null : _onSave,
                              style: FilledButton.styleFrom(
                                backgroundColor: AppColors.primary,
                                elevation: 8,
                                shadowColor: AppColors.primary.withValues(alpha: 0.3),
                                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(18)),
                              ),
                              child: const Text('Lưu thay đổi', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w900)),
                            ),
                          ),
                        ],
                      ),
                    ),
            ),
            if (controller.isUpdating.value) const LoadingView(message: 'Đang lưu thông tin...'),
          ],
        );
      }),
    );
  }

  Widget _buildSectionHeader(String title) {
    return Padding(
      padding: const EdgeInsets.only(left: 4),
      child: Text(
        title,
        style: const TextStyle(color: AppColors.label, fontSize: 16, fontWeight: FontWeight.w900),
      ),
    );
  }

  Widget _panel({required Widget child}) {
    return Container(
      padding: const EdgeInsets.all(20),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(24),
        boxShadow: [
          BoxShadow(color: Colors.black.withValues(alpha: 0.02), blurRadius: 20, offset: const Offset(0, 8)),
        ],
      ),
      child: child,
    );
  }

  Widget _textField(
    TextEditingController controller,
    String label,
    IconData icon, {
    TextInputType? keyboardType,
    int? maxLines = 1,
    bool locked = false,
    bool required = true,
  }) {
    return TextFormField(
      controller: controller,
      keyboardType: keyboardType,
      maxLines: maxLines,
      readOnly: locked,
      enabled: !locked,
      style: TextStyle(
        color: locked ? AppColors.subLabel : AppColors.label,
        fontWeight: FontWeight.w700,
      ),
      decoration: _inputDecoration(label, icon, locked: locked),
      validator: (v) {
        if (!required || locked) return null;
        return v == null || v.trim().isEmpty ? 'Vui lòng nhập $label' : null;
      },
    );
  }

  Widget _datePickerField(String label, DateTime? value, VoidCallback onTap, {bool locked = false}) {
    return InkWell(
      onTap: locked ? null : onTap,
      borderRadius: BorderRadius.circular(14),
      child: InputDecorator(
        decoration: _inputDecoration(label, Icons.calendar_today_outlined, locked: locked),
        child: Text(
          value != null ? DateFormat('dd/MM/yyyy').format(value) : 'Chọn ngày',
          style: TextStyle(
            color: locked ? AppColors.subLabel : AppColors.label,
            fontWeight: FontWeight.w700,
          ),
        ),
      ),
    );
  }

  Widget _dropdownField(String label, IconData icon, List<String> options, {bool locked = false}) {
    final safeValue = options.contains(_gioiTinh) ? _gioiTinh : null;
    return DropdownButtonFormField<String>(
      key: ValueKey('gender_${safeValue ?? "none"}'),
      initialValue: safeValue,
      items: options.map((e) => DropdownMenuItem(value: e, child: Text(e))).toList(),
      decoration: _inputDecoration(label, icon, locked: locked),
      style: TextStyle(
        color: locked ? AppColors.subLabel : AppColors.label,
        fontWeight: FontWeight.w700,
      ),
      onChanged: locked ? null : (v) => setState(() => _gioiTinh = v),
    );
  }

  InputDecoration _inputDecoration(String label, IconData icon, {bool locked = false}) {
    return InputDecoration(
      labelText: label,
      labelStyle: const TextStyle(color: AppColors.subLabel, fontWeight: FontWeight.w500, fontSize: 14),
      prefixIcon: Icon(icon, color: locked ? AppColors.subLabel : AppColors.primary, size: 20),
      suffixIcon: locked ? const Icon(Icons.lock_outline_rounded, size: 16, color: AppColors.subLabel) : null,
      filled: true,
      fillColor: locked ? AppColors.fillSecond : AppColors.fill,
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
      focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide(color: AppColors.primary, width: 1.5)),
      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 16),
    );
  }
}
