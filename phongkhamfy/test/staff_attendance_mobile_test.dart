import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:phongkhamfy/services/hospital_api_service.dart';
import 'package:phongkhamfy/views/shared/staff_portal_mobile_view.dart';

void main() {
  tearDown(() {
    HospitalApiService.testMockHandler = null;
  });

  testWidgets('StaffPortalMobileView renders HaraWork attendance, timesheet & profile tabs cleanly',
      (tester) async {
    tester.view.physicalSize = const Size(430, 900);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);

    final todayStr = DateTime.now().toIso8601String().substring(0, 10);

    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path.startsWith('/nhan-vien/cham-cong/hom-nay')) {
        return {
          'success': true,
          'data': {
            'hospital': {
              'name': 'Bệnh viện MediCore - ĐH Thủ Dầu Một',
              'address': '06 Trần Văn Ơn, Thủ Dầu Một',
              'latitude': 10.9805,
              'longitude': 106.6745,
              'checkin_radius_meters': 500,
            },
            'today_shift': {
              'nguon': 'truc',
              'loai_ca': 'truc',
              'ten_ca': 'Ca sáng',
              'gio_bat_dau': '07:30',
              'gio_ket_thuc': '11:30',
              'khoa': 'Khoa Nội',
              'da_xac_nhan': true,
            },
            'today': [
              {
                'id': 1,
                'ngay': todayStr,
                'loai_ca': 'truc',
                'TenCa': 'Ca sáng',
                'gio_checkin': '${todayStr}T07:28:00',
                'gio_checkout': null,
                'khoang_cach_m': 35.0,
                'trong_pham_vi': 1,
                'diem_tuong_dong_checkin': 0.94,
                'trang_thai': 'dung_gio',
                'trang_thai_duyet': 'cho_duyet',
              },
            ],
            'history': [
              {
                'id': 1,
                'ngay': todayStr,
                'loai_ca': 'truc',
                'TenCa': 'Ca sáng',
                'gio_checkin': '${todayStr}T07:28:00',
                'gio_checkout': '${todayStr}T11:35:00',
                'khoang_cach_m': 35.0,
                'trong_pham_vi': 1,
                'diem_tuong_dong_checkin': 0.94,
                'trang_thai': 'hoan_thanh',
                'trang_thai_duyet': 'da_duyet',
                'NguoiDuyetCong': 'Admin MediCore',
              },
            ],
            'summary': {
              'total': 1,
              'dung_gio': 1,
              'di_tre': 0,
              'da_duyet': 1,
              'cho_duyet': 0,
            },
          },
        };
      }
      if (path == '/nhan-vien/khuon-mat/trang-thai') {
        return {
          'success': true,
          'data': {
            'da_dang_ky': true,
            'dang_ky_luc': '2026-12-01 08:00:00',
            'nguong_khop': 0.88,
            'face_descriptor': List<double>.filled(32, 0.1),
          },
        };
      }
      if (path == '/thong-bao') {
        return {'success': true, 'data': []};
      }
      if (path.startsWith('/noi-tru/lich-truc')) {
        return {
          'success': true,
          'data': [
            {
              'id': 10,
              'ngay': todayStr,
              'TenCa': 'Ca sáng',
              'TenKhoa': 'Khoa Nội',
              'da_xac_nhan': 0,
            },
          ],
        };
      }
      return {'success': true, 'data': {}};
    };

    await tester.pumpWidget(
      const MaterialApp(
        home: StaffPortalMobileView(
          vaiTro: 'bacsi',
          tenNguoiDung: 'BS. Nguyễn Văn A',
          email: 'bacsi@medicore.vn',
        ),
      ),
    );
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));

    // Tab 1: Chấm công
    expect(find.text('Chấm công hôm nay'), findsOneWidget);
    expect(find.textContaining('Ca sáng (07:30 - 11:30)'), findsOneWidget);
    expect(find.text('07:28'), findsOneWidget);

    // Verify 3 photo slots on Tab 1
    expect(find.text('Mặt lần đầu'), findsOneWidget);
    expect(find.text('Ảnh vào ca'), findsOneWidget);
    expect(find.text('Ảnh ra ca'), findsOneWidget);

    // Scroll down and tap "Lịch trực sắp tới" card -> switches to Tab 3 ("Cá nhân")
    await tester.drag(find.byType(ListView).first, const Offset(0, -260));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    await tester.tap(find.text('Lịch trực sắp tới'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.text('Tài khoản nhân sự'), findsOneWidget);

    // Tab 2: Bảng công
    await tester.tap(find.text('Bảng công').last);
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.text('Bảng công tháng'), findsOneWidget);
    expect(find.text('Đúng giờ / Hoàn thành'), findsOneWidget);

    // Tab 3: Cá nhân
    await tester.tap(find.text('Cá nhân'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.text('Tài khoản nhân sự'), findsOneWidget);
    expect(find.text('Đã đăng ký khuôn mặt chuẩn'), findsOneWidget);
    expect(find.text('Lịch ca làm việc sắp tới'), findsOneWidget);
    expect(find.text('Nhận ca'), findsOneWidget);
  });
}
