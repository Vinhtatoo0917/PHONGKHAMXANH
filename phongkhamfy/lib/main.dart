// ═══════════════════════════════════════════════════════════════
// FILE: main.dart
// MÔ TẢ: Check token khi khởi động app
// ═══════════════════════════════════════════════════════════════

import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:get/get.dart';
import 'views/auth/login_view.dart';
import 'views/home/home_view.dart';
import 'views/admin/admin_home_view.dart';
import 'views/doctor/doctor_home_view.dart';
import 'views/nurse/nurse_home_view.dart';
import 'views/cashier/cashier_home_view.dart';
import 'views/reception/reception_home_view.dart';
import 'views/pharmacy/pharmacist_home_view.dart';
import 'views/lab/lab_tech_home_view.dart';
import 'theme/app_theme.dart';
import 'controllers/auth_controller.dart';

void main() {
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
  }

  Future<void> _kiemTraToken() async {
    // Đợi 1 giây (splash screen)
    await Future.delayed(const Duration(seconds: 1));

    // Check token với database
    final userData = await _dichVuXacThuc.kiemTraToken();

    if (!mounted) return;

    if (userData != null) {
      // Token hợp lệ - kiểm tra vai trò
      final vaiTro = userData['VaiTro'] ?? 'BenhNhan';

      // DEBUG: In ra vai trò để kiểm tra
      print('🔍 [DEBUG MAIN] VaiTro từ API: "$vaiTro"');
      print('🔍 [DEBUG MAIN] Toàn bộ userData: $userData');

      if (!mounted) return;

      // So sánh không phân biệt hoa thường
      if (vaiTro.toString().toLowerCase() == 'admin') {
        print('✅ [DEBUG MAIN] Đang chuyển đến màn hình Admin');
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(
            builder: (context) => AdminHomeView(
              tenNguoiDung: userData['email'] ?? userData['sdt'] ?? 'Admin',
              email: userData['email'] ?? userData['sdt'] ?? '',
            ),
          ),
        );
      } else if (vaiTro.toString().toLowerCase() == 'bacsi') {
        print('✅ [DEBUG MAIN] Đang chuyển đến màn hình Bác sĩ');
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(
            builder: (context) => DoctorHomeView(
              tenNguoiDung:
                  userData['ten'] ?? userData['name'] ?? userData['email'] ?? 'Bác sĩ',
              email: userData['email'] ?? userData['sdt'] ?? '',
            ),
          ),
        );
      } else if (vaiTro.toString().toLowerCase() == 'yta') {
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (context) => const NurseHomeView()),
        );
      } else if (vaiTro.toString().toLowerCase() == 'thungan') {
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (context) => const CashierHomeView()),
        );
      } else if (['checkin', 'nhanvien', 'receptionist'].contains(vaiTro.toString().toLowerCase())) {
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (context) => const ReceptionHomeView()),
        );
      } else if (vaiTro.toString().toLowerCase() == 'duocsi') {
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (context) => const PharmacistHomeView()),
        );
      } else if (['ktv_xn', 'ktv_cdha'].contains(vaiTro.toString().toLowerCase())) {
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(builder: (context) => const LabTechHomeView()),
        );
      } else {
        print(
          '❌ [DEBUG MAIN] Vai trò mặc định, chuyển đến màn hình bệnh nhân',
        );
        // Vào màn hình Home bệnh nhân
        Navigator.pushReplacement(
          context,
          MaterialPageRoute(
            builder: (context) => HomeView(
              tenNguoiDung:
                  userData['ten'] ?? userData['name'] ?? userData['email'] ?? 'Người dùng',
              email: userData['email'] ?? userData['sdt'] ?? '',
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
