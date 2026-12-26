import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:phongkhamfy/services/hospital_api_service.dart';
import 'package:phongkhamfy/views/admin/admin_home_view.dart';
import 'package:phongkhamfy/views/admin/mau_lich_tuan_ngay_le_view.dart';
import 'package:phongkhamfy/views/admin/quan_ly_banner_view.dart';
import 'package:phongkhamfy/views/admin/quan_ly_danh_gia_view.dart';
import 'package:phongkhamfy/views/admin/quan_ly_phong_benh_view.dart';
import 'package:phongkhamfy/views/admin/quan_ly_tu_van_view.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  tearDown(() {
    HospitalApiService.testMockHandler = null;
  });

  Widget wrap(Widget child) => MaterialApp(home: child);

  testWidgets('AdminHomeView hiển thị KPI tổng quan, Audit Log và tab Chính sách/Thông báo', (tester) async {
    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path == '/admin/dashboard-stats') {
        return {
          'success': true,
          'data': {'total_patients': 120, 'total_doctors': 18, 'today_appointments': 24, 'revenue': 15000000},
        };
      }
      if (path.startsWith('/admin/audit-logs')) {
        return {
          'success': true,
          'data': [
            {'hanh_dong': 'UPDATE', 'bang_du_lieu': 'lichkham', 'ban_ghi_id': 12, 'vai_tro': 'admin', 'created_at': '2026-12-03 10:00'},
          ],
        };
      }
      if (path == '/chinh-sach-dat-lich') {
        return {'success': true, 'data': {'yeu_cau_coc': true, 'so_tien_coc': 50000, 'hoan_coc_truoc_gio': 24}};
      }
      if (path == '/noi-tru/giuong-trong') {
        return {'success': true, 'data': [{'MaGiuong': 1}, {'MaGiuong': 2}]};
      }
      if (path == '/duoc/canh-bao-ton-kho') {
        return {'success': true, 'data': {'thuoc_sap_het': []}};
      }
      if (path == '/admin/khoa') {
        return {'success': true, 'data': [{'MaKhoa': 1, 'TenKhoa': 'Nội tổng quát'}]};
      }
      if (path == '/admin/bac-si') {
        return {'success': true, 'data': [{'MaBacSi': 1, 'HoTen': 'BS Trần Minh Khôi'}]};
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(wrap(const AdminHomeView(tenNguoiDung: 'Admin MediCore', email: 'admin@gmail.com')));
    await tester.pumpAndSettle();

    expect(find.text('120'), findsOneWidget);
    expect(find.text('18'), findsOneWidget);
    expect(find.text('Lịch khám'), findsOneWidget);
    expect(find.text('Nhân viên'), findsOneWidget);
  });

  testWidgets('QuanLyBannerView, QuanLyPhongBenhView, QuanLyDanhGiaView, QuanLyTuVanView render và thao tác an toàn', (tester) async {
    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path == '/admin/banners') {
        return {
          'success': true,
          'data': [
            {'id': 1, 'tag': 'ƯU ĐÃI', 'tieu_de': 'Gói Tổng Quát', 'mo_ta': 'Giảm 20%', 'hinh_anh': '', 'mau_nen': '#0F4C81', 'hanh_dong': 'dat_lich', 'thu_tu': 1, 'trang_thai': 1},
          ],
        };
      }
      if (path == '/admin/phong-benh') {
        return {
          'success': true,
          'data': [
            {
              'MaPhong': 1,
              'TenPhong': 'Phòng Nội 301',
              'LoaiPhong': 'VIP',
              'GiaPhong': 800000,
              'giuong_trong': 1,
              'tong_giuong': 1,
              'giuong': [{'MaGiuong': 10, 'TrangThai': 'trong'}],
            },
          ],
        };
      }
      if (path.startsWith('/admin/danh-gia')) {
        return {
          'success': true,
          'data': {
            'stats': {'avg_stars': 4.8, 'total': 10, 'low_count': 0},
            'by_doctor': [],
            'list': [],
          },
        };
      }
      if (path == '/admin/tu-van') {
        return {
          'success': true,
          'data': [
            {'id': 9, 'tieu_de': 'Hỏi thuốc huyết áp', 'TenBenhNhan': 'Nguyễn A', 'MaBacSi': '1', 'trang_thai': 'cho_phan_cong'},
          ],
        };
      }
      if (path == '/admin/bac-si') {
        return {
          'success': true,
          'data': [
            {'MaBacSi': '1', 'HoTen': 'Trần Minh Khôi', 'ChuyenKhoa': 'Tim mạch'},
          ],
        };
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(wrap(const QuanLyBannerView()));
    await tester.pumpAndSettle();
    expect(find.text('Gói Tổng Quát'), findsOneWidget);

    await tester.pumpWidget(wrap(const QuanLyPhongBenhView()));
    await tester.pumpAndSettle();
    expect(find.textContaining('Phòng Nội 301'), findsOneWidget);

    await tester.pumpWidget(wrap(const QuanLyDanhGiaView()));
    await tester.pumpAndSettle();
    expect(find.textContaining('4.8'), findsOneWidget);

    await tester.pumpWidget(wrap(const QuanLyTuVanView()));
    await tester.pumpAndSettle();
    expect(find.text('Hỏi thuốc huyết áp'), findsOneWidget);
  });

  testWidgets('MauLichTuanVaNgayLeView cập nhật nhãn FAB khi chuyển sang tab Ngày nghỉ lễ', (tester) async {
    HospitalApiService.testMockHandler = (method, path, body) async => {'success': true, 'data': []};

    await tester.pumpWidget(wrap(const MauLichTuanVaNgayLeView()));
    await tester.pumpAndSettle();

    expect(find.text('Thêm mẫu tuần'), findsOneWidget);
    await tester.tap(find.text('Ngày nghỉ lễ'));
    await tester.pumpAndSettle();
    expect(find.text('Thêm ngày lễ'), findsOneWidget);
  });

  testWidgets('AdminHomeView trên mobile chỉ hiển thị chức năng điều hành phù hợp', (tester) async {
    tester.view.physicalSize = const Size(420, 800);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(() {
      tester.view.resetPhysicalSize();
      tester.view.resetDevicePixelRatio();
    });

    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path == '/admin/dashboard-stats') {
        return {
          'success': true,
          'data': {'total_patients': 120, 'total_doctors': 18, 'today_appointments': 24, 'revenue': 15000000},
        };
      }
      if (path == '/duoc/canh-bao-ton-kho') {
        return {'success': true, 'data': {'thuoc_sap_het': [{'id': 1}]}};
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(wrap(const AdminHomeView(tenNguoiDung: 'Admin MediCore', email: 'admin@gmail.com')));
    await tester.pumpAndSettle();

    // 4 tab mobile: Tổng quan, Thông báo, Audit Log, Chấm công
    expect(find.byType(AdminHomeView), findsOneWidget);
    expect(find.text('Tổng quan'), findsOneWidget);
    expect(find.text('Thông báo'), findsOneWidget);
    expect(find.text('Audit Log'), findsOneWidget);
    expect(find.text('Chấm công'), findsOneWidget);
    expect(find.text('Cọc & Thông báo'), findsNothing);

    // Các danh mục cấu hình nặng không hiện trên mobile
    expect(find.text('Banner QC'), findsNothing);
    expect(find.text('Mẫu tuần & Lễ'), findsNothing);
    expect(find.text('Thuốc'), findsNothing);
  });
}
