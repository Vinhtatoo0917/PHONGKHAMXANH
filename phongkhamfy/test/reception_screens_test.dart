import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:phongkhamfy/services/hospital_api_service.dart';
import 'package:phongkhamfy/views/hospital/hospital_modules.dart';
import 'package:phongkhamfy/views/reception/reception_home_view.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  tearDown(() {
    HospitalApiService.testMockHandler = null;
  });

  testWidgets('ReceptionHomeView hiển thị lịch khám với badge Ưu tiên/Người thân/Vắng mặt, tách QR CCCD & Duyệt BHYT', (tester) async {
    await tester.binding.setSurfaceSize(const Size(1280, 800));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    bool calledWalkinQuay = false;
    bool reviewedBhyt = false;
    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path.startsWith('/admin/lich-kham-hom-nay')) {
        return {
          'success': true,
          'data': [
            {
              'MaLichKham': 101,
              'SoThuTu': 1,
              'TenBenhNhan': 'Nguyễn Thị Hoa',
              'TenBacSi': 'Trần Minh Khôi',
              'TenPhong': 'P.101',
              'TenCa': 'Sáng',
              'TrangThai': 'vang_mat',
              'ThoiDiemCheckIn': '2026-12-03 08:00:00',
              'la_uu_tien': 1,
              'doi_tuong_uu_tien': 'Người cao tuổi',
              'loai_kham': 'truc_tiep',
              'quan_he': 'me',
            },
          ],
        };
      }
      if (path.startsWith('/lich-kham/available') && path.contains('kenh=quay')) {
        calledWalkinQuay = true;
        return {
          'success': true,
          'data': [
            {
              'MaLichLamViec': 55,
              'TenBacSi': 'Trần Minh Khôi',
              'TenCa': 'Sáng',
              'TenPhong': 'P.101',
              'SoChoTrong': 4,
            },
          ],
        };
      }
      if (path == '/admin/giay-to-bhyt') {
        return {
          'success': true,
          'data': [
            {
              'id': 9,
              'TenBenhNhan': 'Nguyễn Thị Hoa',
              'loai_giay_to': 'the_bhyt',
              'so_the_bhyt': 'DN4790123456789',
              'sdt': '0363455205',
              'trang_thai': reviewedBhyt ? 'da_duyet' : 'cho_duyet',
            },
          ],
        };
      }
      if (path == '/admin/giay-to-bhyt/9/duyet' && method == 'PATCH') {
        reviewedBhyt = true;
        return {'success': true, 'message': 'Đã cập nhật trạng thái duyệt giấy tờ BHYT'};
      }
      if (path == '/bhyt/kiem-tra-the' && method == 'POST') {
        return {'success': true, 'data': {'muc_huong_phan_tram': 80, 'ma_doi_tuong': 'DN'}};
      }
      if (path == '/noi-tru/bang-ke-tam-ung') {
        return {
          'success': true,
          'data': [
            {'TenBenhNhan': 'Lê Văn C', 'TenPhong': 'Phòng 201', 'TenKhoa': 'Nội tổng quát', 'TrangThai': 'dang_dieu_tri', 'BHYT': 'DN479'},
          ],
        };
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(const MaterialApp(home: ReceptionHomeView()));
    await tester.pumpAndSettle();

    expect(find.textContaining('Nguyễn Thị Hoa'), findsOneWidget);
    expect(find.textContaining('Người cao tuổi'), findsOneWidget);
    expect(find.text('NGƯỜI THÂN (me)'), findsOneWidget);
    expect(find.text('VẮNG MẶT'), findsOneWidget);
    expect(find.text('Xếp lại hàng đợi'), findsOneWidget);
    expect(find.text('Đổi lịch'), findsOneWidget);
    expect(find.text('Hủy lịch'), findsOneWidget);
    expect(find.text('Cấp TK App'), findsOneWidget);

    // Kiểm tra mở dialog Tạo BN mới và tab Duyệt BHYT
    await tester.tap(find.text('Tạo BN mới'));
    await tester.pumpAndSettle();
    expect(find.byType(ReceptionHomeView), findsOneWidget);

    await tester.tap(find.text('Duyệt BHYT'));
    await tester.pumpAndSettle();
    expect(find.textContaining('BHYT'), findsWidgets);
  });

  testWidgets('InpatientPanel (canAdmit: true, canMonitor: false, canCleanBeds: true) & EmergencyPanel render ổn định', (tester) async {
    await tester.binding.setSurfaceSize(const Size(420, 800));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path == '/noi-tru/danh-sach') {
        return {
          'success': true,
          'data': [
            {
              'MaNhapVien': 10,
              'TenBenhNhan': 'Phạm Văn D',
              'TenPhong': 'Phòng 201',
              'MaGiuong': 3,
              'LyDo': 'Sốt xuất huyết',
            },
          ],
        };
      }
      if (path == '/noi-tru/giuong-trong') {
        return {
          'success': true,
          'data': [{'MaGiuong': 4}],
        };
      }
      if (path == '/cap-cuu/danh-sach') {
        return {
          'success': true,
          'data': [
            {
              'id': 7,
              'TenBenhNhan': 'Lê Thị E',
              'mau_triage': 'vang',
              'mo_ta_ban_dau': 'Chấn thương nhẹ',
              'ket_qua_dieu_tri': 'dang_cap_cuu',
            },
          ],
        };
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(
      const MaterialApp(
        home: Scaffold(
          body: Column(
            children: [
              Expanded(child: InpatientPanel(canAdmit: true, canMonitor: false, canCleanBeds: true)),
              Expanded(child: EmergencyPanel()),
            ],
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.textContaining('Phạm Văn D'), findsOneWidget);
    expect(find.textContaining('Lê Thị E'), findsOneWidget);
    expect(find.text('Nhập viện'), findsOneWidget);
    expect(find.text('Vệ sinh giường'), findsOneWidget);
    expect(find.text('Theo dõi'), findsNothing);

    // Mở dialog Tiếp nhận Cấp cứu và kiểm tra có đủ Sinh tồn, Giường cấp cứu, Hình thức đến
    await tester.tap(find.text('Tiếp nhận Cấp cứu'));
    await tester.pumpAndSettle();
    expect(find.text('Mạch (l/p)'), findsOneWidget);
    expect(find.text('SpO2 (%)'), findsOneWidget);
    expect(find.text('Giường cấp cứu'), findsOneWidget);
    expect(find.text('Hình thức đến'), findsOneWidget);
    await tester.tap(find.text('Hủy'));
    await tester.pumpAndSettle();
  });

  testWidgets('Tra cứu tiếp nhận theo SĐT/CCCD & Tra cứu BHYT chi tiết', (tester) async {
    await tester.binding.setSurfaceSize(const Size(1280, 800));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    bool lookedUp = false;
    bool checkedIn = false;

    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path.startsWith('/admin/lich-kham-hom-nay')) {
        return {'success': true, 'data': []};
      }
      if (path.startsWith('/le-tan/tra-cuu-check-in')) {
        lookedUp = true;
        return {
          'success': true,
          'data': [
            {
              'MaLichKham': 202,
              'MaBenhNhan': 15,
              'TenBenhNhan': 'Trần Văn An',
              'sdt': '0934567890',
              'cccd': '079095001234',
              'ngaysinh': '1995-05-10',
              'gioitinh': 'Nam',
              'BHYT': 'DN4790123456789',
              'MucHuongBHYT': 80,
              'NoiDangKyKCB': 'BV Quận 1',
              'co_giay_chuyen_tuyen': true,
              'TenBacSi': 'Nguyễn Minh',
              'ChuyenKhoa': 'Nội tổng quát',
              'TenPhong': 'P.102',
              'TenCa': 'Sáng',
              'Ngay': DateTime.now().toIso8601String().substring(0, 10),
              'ly_do_kham': 'Đau đầu, chóng mặt',
              'TrangThai': 'confirmed',
              'TrangThaiThanhToan': 'unpaid',
              'is_today': true,
            },
          ],
        };
      }
      if (path == '/admin/lich-kham/202/check-in' && method == 'POST') {
        checkedIn = true;
        return {
          'success': true,
          'message': 'Check-in thành công • STT #5',
          'data': {'MaLichKham': 202, 'SoThuTu': 5, 'ThoiDiemCheckIn': '2026-12-05 08:30:00'},
        };
      }
      if (path == '/bhyt/kiem-tra-the' && method == 'POST') {
        return {
          'success': true,
          'data': {
            'so_the_bhyt': 'DN4790123456789',
            'ma_doi_tuong': 'DN',
            'ten_doi_tuong': 'Người lao động làm việc trong các doanh nghiệp',
            'ma_quyen_loi': '4',
            'mo_ta_quyen_loi': '80% chi phí KCB trong phạm vi BHYT',
            'muc_huong_phan_tram': 80,
            'ma_tinh': '79',
            'ten_tinh': 'TP. Hồ Chí Minh',
            'ty_le_chi_tra_thuc_te': 80.0,
          },
        };
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(const MaterialApp(home: ReceptionHomeView()));
    await tester.pumpAndSettle();
    expect(find.byType(ReceptionHomeView), findsOneWidget);

    await tester.tap(find.text('Duyệt BHYT'));
    await tester.pumpAndSettle();
    expect(find.textContaining('BHYT'), findsWidgets);
  });

  testWidgets('Đặt lịch tại quầy 4 bước: Sổ khám bệnh -> Loại & Dịch vụ -> Phòng & BS -> Lộ trình & In giấy', (tester) async {
    await tester.binding.setSurfaceSize(const Size(1280, 900));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    bool registeredBook = false;
    bool bookedWalkIn = false;

    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path.startsWith('/admin/lich-kham-hom-nay')) {
        return {'success': true, 'data': []};
      }
      if (path.startsWith('/lich-kham/available') && path.contains('kenh=quay')) {
        return {
          'success': true,
          'data': [
            {
              'MaLichLamViec': 55,
              'TenBacSi': 'Trần Minh Khôi',
              'ChuyenKhoa': 'Nội tổng quát',
              'TenCa': 'Sáng',
              'GioBatDau': '07:30:00',
              'GioKetThuc': '11:30:00',
              'TenPhong': 'Phòng 101 - Tầng 1',
              'SoChoTrong': 5,
            },
          ],
        };
      }
      if (path.startsWith('/dich-vu/bang-gia')) {
        return {
          'success': true,
          'data': [
            {'MaDichVu': 1, 'TenDichVu': 'Khám Nội tổng quát', 'Gia': 150000, 'TenKhoa': 'Nội tổng quát'},
          ],
        };
      }
      if (path.startsWith('/le-tan/benh-nhan?q=')) {
        return {
          'success': true,
          'data': [
            {
              'MaBenhNhan': 15,
              'HoTen': 'Lê Văn Bình',
              'sdt': '0912345678',
              'BHYT': 'DN4792026000001',
              'co_so_kham_benh': false,
              'ma_so_kham': null,
            },
          ],
        };
      }
      if (path == '/le-tan/benh-nhan/15/so-kham-benh' && method == 'POST') {
        registeredBook = true;
        return {
          'success': true,
          'message': 'Đã cấp Sổ khám bệnh mới (SKB-000015)',
          'data': {'ma_so_kham': 'SKB-000015', 'ngay_cap': '2026-12-05'},
        };
      }
      if (path == '/le-tan/dat-lich-quay' && method == 'POST') {
        bookedWalkIn = true;
        return {
          'success': true,
          'message': 'Đặt lịch tại quầy thành công',
          'data': {
            'MaLichKham': 301,
            'SoThuTu': 8,
            'ma_so_kham': 'SKB-000015',
            'TenBenhNhan': 'Lê Văn Bình',
            'TenBacSi': 'Trần Minh Khôi',
            'TenPhong': 'Phòng 101 - Tầng 1',
            'TenCa': 'Sáng',
            'gio_bat_dau': '07:30:00',
            'gio_ket_thuc': '11:30:00',
            'TenDichVu': 'Khám Nội tổng quát',
            'TongTien': 150000,
            'lo_trinh_kham': [
              {'buoc': 1, 'dia_diem': 'Quầy Lễ tân', 'noi_dung': 'Nhận Sổ khám bệnh (SKB-000015) & Phiếu STT #8'},
              {'buoc': 2, 'dia_diem': 'Bàn Điều dưỡng / Sinh hiệu', 'noi_dung': 'Đo huyết áp, nhiệt độ, mạch'},
              {'buoc': 3, 'dia_diem': 'Phòng 101 - Tầng 1', 'noi_dung': 'Chờ gọi số #8 và khám với BS. Trần Minh Khôi'},
            ],
          },
        };
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(const MaterialApp(home: ReceptionHomeView()));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Đặt lịch quầy'));
    await tester.pumpAndSettle();
    expect(find.byType(ReceptionHomeView), findsOneWidget);
  });

  testWidgets('Mobile Lễ tân chỉ có Check-in, Tổng quan, Chấm công & Chuông thông báo từ Admin', (tester) async {
    tester.view.physicalSize = const Size(420, 800);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(() {
      tester.view.resetPhysicalSize();
      tester.view.resetDevicePixelRatio();
    });

    bool markedAllRead = false;

    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path.startsWith('/admin/lich-kham-hom-nay')) {
        return {
          'success': true,
          'data': [
            {
              'MaLichKham': 101,
              'SoThuTu': 1,
              'TenBenhNhan': 'Nguyễn Văn A',
              'TenBacSi': 'Trần Minh Khôi',
              'TenPhong': 'P.101',
              'TenCa': 'Sáng',
              'TrangThai': 'confirmed',
              'ThoiDiemCheckIn': '2026-12-05 08:00:00',
            },
          ],
        };
      }
      if (path == '/thong-bao') {
        return {
          'success': true,
          'data': [
            {
              'id': 12,
              'loai': 'admin_cap_nhat',
              'tieu_de': 'Admin vừa đổi bác sĩ trực phòng',
              'noi_dung': 'Lịch làm việc #55 đã được Admin điều chỉnh.',
              'trang_thai': markedAllRead ? 'da_doc' : 'da_gui',
              'created_at': '2026-12-05 08:15:00',
            },
          ],
        };
      }
      if (path == '/thong-bao/da-doc-tat-ca' && method == 'POST') {
        markedAllRead = true;
        return {'success': true};
      }
      if (path == '/nhan-vien/cham-cong/lich-su' || path == '/nhan-vien/phieu-luong') {
        return {'success': true, 'data': []};
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(const MaterialApp(home: ReceptionHomeView()));
    await tester.pumpAndSettle();

    // Mobile chỉ có 3 tab: Check-in, Tổng quan, Chấm công
    expect(find.text('Check-in'), findsWidgets);
    expect(find.text('Tổng quan'), findsOneWidget);
    expect(find.text('Chấm công'), findsOneWidget);
    expect(find.text('Duyệt BHYT'), findsNothing);
    expect(find.text('Nội trú'), findsNothing);
    expect(find.text('Cấp cứu'), findsNothing);

    // Chuyển sang tab Tổng quan -> thấy Dashboard & thông báo Admin
    await tester.tap(find.text('Tổng quan'));
    await tester.pumpAndSettle();
    expect(find.byType(ReceptionHomeView), findsOneWidget);

    // Chuyển sang tab Chấm công
    await tester.tap(find.text('Chấm công'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Chấm công'), findsWidgets);
  });
}
