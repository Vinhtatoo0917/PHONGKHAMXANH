import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import '../config/api_config.dart';
import '../services/app_notification_service.dart';
import '../services/hospital_api_service.dart';

/// Nút ảnh đại diện dùng chung cho mọi actor (Admin, Bác sĩ, Y tá, Dược sĩ,
/// KTV XN/CĐHA, Lễ tân, Thu ngân, Bệnh nhân). Chạm để tải ảnh đại diện mới.
class ActorAvatarButton extends StatefulWidget {
  final double size;
  final String fallbackInitials;
  final Color accentColor;
  final Color? borderColor;
  final ValueChanged<String>? onUploaded;

  const ActorAvatarButton({
    super.key,
    this.size = 38,
    this.fallbackInitials = 'NV',
    this.accentColor = const Color(0xFF0A4D7C),
    this.borderColor,
    this.onUploaded,
  });

  static final ValueNotifier<String?> avatarNotifier = ValueNotifier<String?>(null);
  static String? get _cachedAvatarPath => avatarNotifier.value;
  static set _cachedAvatarPath(String? v) => avatarNotifier.value = v;
  static void clearCache() => avatarNotifier.value = null;

  static Future<void> openAvatarPickerSheet(
    BuildContext context, {
    String? currentAvatarUrl,
    required ValueChanged<String> onSuccess,
  }) async {
    final rootContext = Navigator.of(context, rootNavigator: true).context;
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => SafeArea(
        top: false,
        child: Align(
          alignment: Alignment.bottomCenter,
          heightFactor: 1.0,
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 440),
            child: Container(
              width: double.infinity,
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
              ),
              padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Container(
                      width: 40,
                      height: 4,
                      decoration: BoxDecoration(
                        color: const Color(0xFFCBD5E1),
                        borderRadius: BorderRadius.circular(2),
                      ),
                    ),
                    const SizedBox(height: 16),
                    const Text(
                      'Cập nhật ảnh đại diện',
                      style: TextStyle(
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFF102A43),
                      ),
                    ),
                    const SizedBox(height: 4),
                    const Text(
                      'Ảnh sẽ được nén WebP tối ưu dung lượng & lưu bảo mật',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 12.5, color: Color(0xFF627D98)),
                    ),
                    const SizedBox(height: 18),
                    Material(
                      color: const Color(0xFFF3F6FA),
                      borderRadius: BorderRadius.circular(14),
                      child: ListTile(
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                        leading: const CircleAvatar(
                          backgroundColor: Color(0xFFE6F0F8),
                          child: Icon(Icons.photo_library_rounded, color: Color(0xFF0A4D7C)),
                        ),
                        title: const Text('Chọn từ thư viện ảnh', style: TextStyle(fontWeight: FontWeight.w700)),
                        subtitle: const Text('JPG, PNG, WEBP — tự động tối ưu độ nét', style: TextStyle(fontSize: 12)),
                        onTap: () {
                          Navigator.pop(ctx);
                          _pickAndUpload(rootContext, ImageSource.gallery, onSuccess);
                        },
                      ),
                    ),
                    if (!kIsWeb) ...[
                      const SizedBox(height: 10),
                      Material(
                        color: const Color(0xFFF3F6FA),
                        borderRadius: BorderRadius.circular(14),
                        child: ListTile(
                          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
                          leading: const CircleAvatar(
                            backgroundColor: Color(0xFFCCFBF1),
                            child: Icon(Icons.camera_alt_rounded, color: Color(0xFF0F766E)),
                          ),
                          title: const Text('Chụp ảnh mới', style: TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: const Text('Dùng camera thiết bị', style: TextStyle(fontSize: 12)),
                          onTap: () {
                            Navigator.pop(ctx);
                            _pickAndUpload(rootContext, ImageSource.camera, onSuccess);
                          },
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  static Future<void> _pickAndUpload(
    BuildContext context,
    ImageSource source,
    ValueChanged<String> onSuccess,
  ) async {
    try {
      final picked = await ImagePicker().pickImage(
        source: source,
        maxWidth: 1600,
        maxHeight: 1600,
        imageQuality: 90,
      );
      if (picked == null) return;

      final bytes = await picked.readAsBytes();
      final res = await HospitalApiService.uploadFile(
        '/portal/me/avatar',
        fieldName: 'avatar_file',
        bytes: bytes,
        filename: picked.name.isNotEmpty ? picked.name : 'avatar.jpg',
      );

      if (!context.mounted) return;
      if (res['success'] == true) {
        final newAvatar = res['data']?['avatar']?.toString() ?? '';
        if (newAvatar.isNotEmpty) {
          _cachedAvatarPath = newAvatar;
          onSuccess(newAvatar);
        }
        AppNotificationService.showTopToast(
          context,
          title: 'Cập nhật ảnh đại diện',
          message: 'Đã lưu ảnh đại diện mới (tối ưu WebP bảo mật).',
          type: TopToastType.success,
          duration: const Duration(seconds: 3),
        );
      } else {
        AppNotificationService.showTopToast(
          context,
          title: 'Không thể tải ảnh',
          message: res['message']?.toString() ?? 'Vui lòng thử lại.',
          type: TopToastType.urgent,
        );
      }
    } catch (e) {
      if (!context.mounted) return;
      AppNotificationService.showTopToast(
        context,
        title: 'Lỗi tải ảnh đại diện',
        message: 'Không thể chọn hoặc tải ảnh lên máy chủ.',
        type: TopToastType.urgent,
      );
    }
  }

  @override
  State<ActorAvatarButton> createState() => _ActorAvatarButtonState();
}

class _ActorAvatarButtonState extends State<ActorAvatarButton> {
  String? _avatarPath;

  @override
  void initState() {
    super.initState();
    _avatarPath = ActorAvatarButton._cachedAvatarPath;
    ActorAvatarButton.avatarNotifier.addListener(_onAvatarChanged);
    if (_avatarPath == null) {
      _fetchAvatar();
    }
  }

  @override
  void dispose() {
    ActorAvatarButton.avatarNotifier.removeListener(_onAvatarChanged);
    super.dispose();
  }

  void _onAvatarChanged() {
    if (mounted) {
      setState(() => _avatarPath = ActorAvatarButton._cachedAvatarPath);
    }
  }

  Future<void> _fetchAvatar() async {
    try {
      final res = await HospitalApiService.get('/portal/me');
      if (!mounted) return;
      if (res['success'] == true && res['data'] is Map) {
        final av = res['data']['avatar']?.toString() ?? '';
        if (av.isNotEmpty && !av.endsWith('.svg')) {
          ActorAvatarButton._cachedAvatarPath = av;
          setState(() => _avatarPath = av);
        }
      }
    } catch (_) {}
  }

  String _fullUrl(String path) {
    if (path.startsWith('http://') || path.startsWith('https://')) return path;
    return '${ApiConfig.baseUrl}$path';
  }

  @override
  Widget build(BuildContext context) {
    final s = widget.size;
    final hasRaster = _avatarPath != null && _avatarPath!.isNotEmpty && !_avatarPath!.endsWith('.svg');

    return InkWell(
      borderRadius: BorderRadius.circular(s),
      onTap: () => ActorAvatarButton.openAvatarPickerSheet(
        context,
        currentAvatarUrl: _avatarPath,
        onSuccess: (newPath) {
          if (mounted) setState(() => _avatarPath = newPath);
          widget.onUploaded?.call(newPath);
        },
      ),
      child: SizedBox(
        width: s + 4,
        height: s + 4,
        child: Stack(
          clipBehavior: Clip.none,
          children: [
            Container(
              width: s,
              height: s,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: widget.accentColor.withValues(alpha: 0.16),
                border: Border.all(
                  color: widget.borderColor ?? Colors.white.withValues(alpha: 0.85),
                  width: 1.6,
                ),
              ),
              clipBehavior: Clip.antiAlias,
              child: hasRaster
                  ? Image.network(
                      _fullUrl(_avatarPath!),
                      fit: BoxFit.cover,
                      cacheWidth: 128,
                      gaplessPlayback: true,
                      errorBuilder: (_, __, ___) => _fallbackInitials(),
                    )
                  : _fallbackInitials(),
            ),
            Positioned(
              right: 0,
              bottom: 0,
              child: Container(
                width: s * 0.42,
                height: s * 0.42,
                decoration: BoxDecoration(
                  color: Colors.white,
                  shape: BoxShape.circle,
                  border: Border.all(color: widget.accentColor, width: 1.2),
                ),
                child: Icon(
                  Icons.camera_alt_rounded,
                  size: s * 0.24,
                  color: widget.accentColor,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _fallbackInitials() {
    return Center(
      child: Text(
        widget.fallbackInitials,
        style: TextStyle(
          color: widget.borderColor != null ? widget.accentColor : Colors.white,
          fontSize: widget.size * 0.36,
          fontWeight: FontWeight.w800,
        ),
      ),
    );
  }
}
