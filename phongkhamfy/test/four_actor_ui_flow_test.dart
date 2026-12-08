import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:get/get.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:phongkhamfy/services/hospital_api_service.dart';
import 'package:phongkhamfy/views/admin/admin_home_view.dart';
import 'package:phongkhamfy/views/doctor/doctor_home_view.dart';
import 'package:phongkhamfy/views/doctor/doctor_tu_van_view.dart';
import 'package:phongkhamfy/views/patient/bhyt_giay_to_view.dart';
import 'package:phongkhamfy/views/reception/reception_home_view.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
    Get.testMode = true;
  });

  tearDown(() {
    HospitalApiService.testMockHandler = null;
    Get.reset();
  });

  testWidgets('Kịch bản thao tác màn hình 4 actor đồng bộ (Admin -> Bệnh nhân -> Lễ tân -> Bác sĩ)', (tester) async {
    await tester.binding.setSurfaceSize(const Size(1280, 820));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    // Shared in-memory state mô phỏng Backend dùng chung giữa 4 actor
    String bhytStatus = 'cho_duyet';
    String apptStatus = 'confirmed';
    String? checkedInAt;
    String consultStatus = 'cho_tra_loi';
    String? consultReply;
    bool criticalAcked = false;

    HospitalApiService.testMockHandler = (method, path, body) async {
      // Admin endpoints
      if (path == '/admin/dashboard-stats') {
        return {
          'success': true,
          'data': {'total_patients': 250, 'total_doctors': 22, 'today_appointments': 35, 'revenue': 28500000},
        };
      }
      if (path.startsWith('/admin/audit-logs')) return {'success': true, 'data': []};
      if (path == '/chinh-sach-dat-lich') {
        return {'success': true, 'data': {'yeu_cau_coc': true, 'so_tien_coc': 50000, 'hoan_coc_truoc_gio': 24}};
      }
      if (path == '/admin/khoa') return {'success': true, 'data': [{'MaKhoa': 1, 'TenKhoa': 'Nội tổng quát'}]};
      if (path == '/admin/bac-si') return {'success': true, 'data': [{'MaBacSi': 1, 'HoTen': 'BS Trần Minh Khôi'}]};
      if (path == '/duoc/canh-bao-ton-kho') return {'success': true, 'data': {'thuoc_sap_het': []}};

      // Patient BHYT endpoints
      if (path == '/benhnhan/ho-so') {
        return {'success': true, 'data': [{'MaBenhNhan': 1, 'ho': 'Nguyễn', 'ten': 'Văn A', 'quan_he': 'Bản thân'}]};
      }
      if (path == '/benhnhan/giay-to-bhyt') {
        return {
          'success': true,
          'data': [
            {
              'id': 9,
              'TenBenhNhan': 'Nguyễn Văn A',
              'loai_giay_to': 'the_bhyt',
              'so_the_bhyt': 'DN4790123456789',
              'noi_dk_kcb': 'BV Chợ Rẫy',
              'trang_thai': bhytStatus,
            },
          ],
        };
      }

      // Reception endpoints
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
              'TrangThai': apptStatus,
              'ThoiDiemCheckIn': checkedInAt,
              'la_uu_tien': 1,
              'doi_tuong_uu_tien': 'Người cao tuổi',
            },
          ],
        };
      }
      if (path == '/admin/lich-kham/101/check-in' && method == 'POST') {
        checkedInAt = '2026-12-03 08:15:00';
        return {'success': true, 'message': 'Check-in thành công! STT #1'};
      }
      if (path == '/admin/giay-to-bhyt') {
        return {
          'success': true,
          'data': [
            {
              'id': 9,
              'TenBenhNhan': 'Nguyễn Văn A',
              'loai_giay_to': 'the_bhyt',
              'so_the_bhyt': 'DN4790123456789',
              'sdt': '0363455205',
              'trang_thai': bhytStatus,
            },
          ],
        };
      }
      if (path == '/bhyt/kiem-tra-the' && method == 'POST') {
        return {'success': true, 'data': {'muc_huong_phan_tram': 80, 'ma_doi_tuong': 'DN'}};
      }
      if (path == '/admin/giay-to-bhyt/9/duyet' && method == 'PATCH') {
        bhytStatus = (body?['trang_thai'] ?? 'da_duyet').toString();
        return {'success': true, 'message': 'Đã duyệt giấy tờ BHYT'};
      }
      if (path == '/noi-tru/bang-ke-tam-ung' || path == '/noi-tru/danh-sach' || path == '/noi-tru/giuong-trong' || path == '/cap-cuu/danh-sach') {
        return {'success': true, 'data': []};
      }

      // Doctor endpoints
      if (path == '/bacsi/canh-bao-nguy-hiem') {
        return {
          'success': true,
          'data': criticalAcked
              ? []
              : [{'MaPhieu': 20, 'TenBenhNhan': 'Nguyễn Văn A', 'TenDichVu': 'Kali máu', 'KetQua': '6.8 mmol/L'}],
        };
      }
      if (path == '/bacsi/canh-bao-nguy-hiem/20/xac-nhan' && method == 'POST') {
        criticalAcked = true;
        return {'success': true, 'message': 'Đã xác nhận cảnh báo'};
      }
      if (path == '/bacsi/tu-van') {
        return {
          'success': true,
          'data': [
            {
              'id': 1,
              'tieu_de': 'Hỏi về kết quả đường huyết',
              'cau_hoi': 'Chỉ số 7.2 có cao không bác sĩ?',
              'trang_thai': consultStatus,
              'tra_loi': consultReply,
              'TenBenhNhan': 'Nguyễn Văn A',
            },
          ],
        };
      }
      if (path == '/bacsi/tu-van/1/tra-loi' && method == 'POST') {
        consultStatus = 'da_tra_loi';
        consultReply = body?['tra_loi']?.toString();
        return {'success': true, 'message': 'Đã gửi phản hồi'};
      }
      return {'success': true, 'data': []};
    };

    // 1. Màn hình ADMIN: Kiểm tra KPI 250 bệnh nhân & tab
    await tester.pumpWidget(const MaterialApp(home: AdminHomeView(tenNguoiDung: 'Admin', email: 'admin@gmail.com')));
    await tester.pumpAndSettle();
    expect(find.text('250'), findsOneWidget);

    // 2. Màn hình BỆNH NHÂN (BHYT): Kiểm tra hồ sơ ban đầu đang chờ duyệt
    await tester.pumpWidget(const MaterialApp(home: BhytGiayToView()));
    await tester.pumpAndSettle();
    expect(find.text('DN4790123456789'), findsOneWidget);
    expect(find.text('Chờ Lễ tân duyệt'), findsWidgets);

    // 3. Màn hình LỄ TÂN: Check-in cho bệnh nhân -> kiểm tra thẻ chuyển sang Đã check-in
    await tester.pumpWidget(const MaterialApp(home: ReceptionHomeView()));
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(ElevatedButton, 'Check-in'));
    await tester.pumpAndSettle();
    expect(find.text('Check-out'), findsOneWidget);

    // Lễ tân chuyển tab Duyệt BHYT -> Kiểm tra thẻ 15 ký tự -> Bấm Duyệt
    await tester.tap(find.text('Duyệt BHYT'));
    await tester.pumpAndSettle();
    await tester.enterText(
      find.widgetWithText(TextField, 'Nhập số thẻ BHYT (VD: DN4790123456789)'),
      'DN4790123456789',
    );
    await tester.tap(find.text('Kiểm tra thẻ'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Mức hưởng: 80%'), findsOneWidget);

    await tester.tap(find.text('Duyệt'));
    await tester.pumpAndSettle();
    expect(bhytStatus, 'da_duyet');

    // 4. Màn hình BỆNH NHÂN (BHYT): Mở lại thấy đồng bộ thành Đã duyệt
    await tester.pumpWidget(const MaterialApp(home: BhytGiayToView()));
    await tester.pumpAndSettle();
    expect(find.text('Đã duyệt'), findsWidgets);

    // 5. Màn hình BÁC SĨ: Mở DoctorHomeView & trả lời tư vấn trên DoctorTuVanView
    await tester.pumpWidget(const GetMaterialApp(home: DoctorHomeView(tenNguoiDung: 'BS Khôi', email: 'bs@gmail.com')));
    await tester.pumpAndSettle();
    expect(find.byType(DoctorHomeView), findsOneWidget);

    await tester.pumpWidget(const MaterialApp(home: Scaffold(body: DoctorTuVanView())));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Trả lời bệnh nhân'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField).last, 'Bệnh nhân nên kiểm tra HbA1c định kỳ.');
    await tester.tap(find.text('Gửi phản hồi'));
    await tester.pumpAndSettle();
    expect(consultStatus, 'da_tra_loi');
  });
}
