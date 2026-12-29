// ═══════════════════════════════════════════════════════════════
// FILE: main.dart
// MÔ TẢ: Check token khi khởi động app
// ═══════════════════════════════════════════════════════════════

import 'dart:ui' show PlatformDispatcher;
import 'package:flutter/foundation.dart' show kDebugMode;
import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:get/get.dart';
import 'views/auth/login_view.dart';
import 'views/home/home_view.dart';
import 'views/shared/staff_portal_mobile_view.dart';
import 'theme/app_theme.dart';
import 'controllers/auth_controller.dart';
import 'services/app_update_service.dart';
import 'services/firebase_phone_auth_service.dart';
import 'services/push_notification_service.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  FirebasePhoneAuthService.ensureInitialized().then((_) {
    PushNotificationService.init();
  });

  // Giới hạn bộ nhớ đệm ảnh hợp lý (60MB / 120 ảnh) tránh tràn RAM trên máy Android tầm trung
  PaintingBinding.instance.imageCache.maximumSize = 120;
  PaintingBinding.instance.imageCache.maximumSizeBytes = 60 << 20;

  // Chặn crash toàn cục cho lỗi Flutter UI & lỗi bất đồng bộ ngoài ý muốn
  FlutterError.onError = (FlutterErrorDetails details) {
    if (kDebugMode) {
      FlutterError.presentError(details);
    }
  };
  PlatformDispatcher.instance.onError = (Object error, StackTrace stack) {
    return true;
  };
  ErrorWidget.builder = (FlutterErrorDetails details) {
    return Material(
      color: const Color(0xFFF3F6FA),
      child: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: const Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(Icons.info_outline_rounded, color: Color(0xFF0A4D7C), size: 36),
                SizedBox(height: 10),
                Text(
                  'Đang làm mới giao diện',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: Color(0xFF0F172A)),
                ),
                SizedBox(height: 4),
                Text(
                  'Vui lòng quay lại hoặc kéo xuống để tải lại dữ liệu.',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 12.5, color: Color(0xFF64748B)),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  };

  runApp(const UngDungPhongKham());
}

class UngDungPhongKham extends StatelessWidget {
  const UngDungPhongKham({super.key});

  @override
  Widget build(BuildContext context) {
    return GetMaterialApp(
      title: 'Bệnh viện MediCore',
      debugShowCheckedModeBanner: false,
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      supportedLocales: const [Locale('vi', 'VN'), Locale('en', 'US')],
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(
          seedColor: AppColors.primary,
          primary: AppColors.primary,
          secondary: AppColors.accent,
          surface: AppColors.surface,
          brightness: Brightness.light,
        ),
        scaffoldBackgroundColor: AppColors.bg,
        useMaterial3: true,
        fontFamily: 'Roboto',
        pageTransitionsTheme: const PageTransitionsTheme(
          builders: {
            TargetPlatform.android: ZoomPageTransitionsBuilder(),
            TargetPlatform.iOS: ZoomPageTransitionsBuilder(),
            TargetPlatform.windows: FadeUpwardsPageTransitionsBuilder(),
          },
        ),
        cardTheme: CardThemeData(
          color: AppColors.surface,
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
            side: const BorderSide(color: AppColors.separator),
          ),
        ),
        elevatedButtonTheme: ElevatedButtonThemeData(
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.primary,
            foregroundColor: Colors.white,
            elevation: 0,
            padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 12),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
        outlinedButtonTheme: OutlinedButtonThemeData(
          style: OutlinedButton.styleFrom(
            foregroundColor: AppColors.primary,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
          ),
        ),
        inputDecorationTheme: InputDecorationTheme(
          filled: true,
          fillColor: AppColors.fill,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: BorderSide.none,
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: const BorderSide(color: AppColors.separator),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(12),
            borderSide: const BorderSide(color: AppColors.primary, width: 1.5),
          ),
        ),
      ),
      builder: (context, child) {
        return GestureDetector(
          behavior: HitTestBehavior.translucent,
          onTap: () => FocusManager.instance.primaryFocus?.unfocus(),
          child: child ?? const SizedBox.shrink(),
        );
      },
      home: const ManHinhKhoiDong(),
    );
  }
}

// ═══════════════════════════════════════════════════════════════
// MÀN HÌNH KHỞI ĐỘNG - CHECK TOKEN
// ═══════════════════════════════════════════════════════════════
class ManHinhKhoiDong extends StatefulWidget {
  const ManHinhKhoiDong({super.key});

  @override
  State<ManHinhKhoiDong> createState() => _TrangThaiManHinhKhoiDong();
}

class _TrangThaiManHinhKhoiDong extends State<ManHinhKhoiDong> {
  final _dichVuXacThuc = DichVuXacThuc();

  @override
  void initState() {
    super.initState();
    _kiemTraToken();
    AppUpdateService.checkForUpdate();
  }

  Future<void> _kiemTraToken() async {
    // Khởi động nhanh mượt mà, luôn bọc try/catch chống treo màn hình splash
    await Future.delayed(const Duration(milliseconds: 350));

    Map<String, dynamic>? userData;
    try {
      userData = await _dichVuXacThuc
          .kiemTraToken()
          .timeout(const Duration(seconds: 12), onTimeout: () => null);
    } catch (_) {
      userData = null;
    }

    if (!mounted) return;

    if (userData != null) {
      final safeUser = userData;
      // Token hợp lệ - kiểm tra vai trò
      final vaiTro = safeUser['VaiTro'] ?? 'BenhNhan';

      // DEBUG: In ra vai trò để kiểm tra
      print('🔍 [DEBUG MAIN] VaiTro từ API: "$vaiTro"');
      print('🔍 [DEBUG MAIN] Toàn bộ userData: $safeUser');

      if (!mounted) return;

      final roleLower = vaiTro.toString().toLowerCase();
      if ([
        'admin',
        'bacsi',
        'yta',
        'thungan',
        'checkin',
        'nhanvien',
        'receptionist',
        'duocsi',
        'ktv_xn',
        'ktv_cdha',
      ].contains(roleLower)) {
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(
            builder: (context) => StaffPortalMobileView(
              vaiTro: roleLower,
              tenNguoiDung: safeUser['ten'] ?? safeUser['name'] ?? safeUser['email'] ?? safeUser['sdt'] ?? 'Nhân viên',
              email: safeUser['email'] ?? safeUser['sdt'] ?? '',
            ),
          ),
        );
      } else {
        // Vào màn hình Home bệnh nhân
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(
            builder: (context) => HomeView(
              tenNguoiDung:
                  safeUser['ten'] ?? safeUser['name'] ?? safeUser['email'] ?? 'Người dùng',
              email: safeUser['email'] ?? safeUser['sdt'] ?? '',
            ),
          ),
        );
      }
    } else {
      // Không có token hoặc token không hợp lệ - về Login
      Navigator.pushReplacement(
        context,
        MaterialPageRoute(builder: (context) => const ManHinhDangNhap()),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF0F4F8),
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(
              Icons.local_hospital,
              size: 80,
              color: const Color(0xFF0D47A1),
            ),
            const SizedBox(height: 24),
            const Text(
              'Bệnh viện MediCore',
              style: TextStyle(
                fontSize: 28,
                fontWeight: FontWeight.bold,
                color: Color(0xFF172033),
              ),
            ),
            const SizedBox(height: 16),
            const CircularProgressIndicator(
              valueColor: AlwaysStoppedAnimation<Color>(Color(0xFF0D47A1)),
            ),
          ],
        ),
      ),
    );
  }
}
