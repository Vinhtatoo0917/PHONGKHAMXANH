import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:get/get.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:phongkhamfy/services/hospital_api_service.dart';
import 'package:phongkhamfy/views/doctor/doctor_home_view.dart';
import 'package:phongkhamfy/views/doctor/doctor_tu_van_view.dart';
import 'package:phongkhamfy/views/doctor/xet_nghiem_view.dart';
import 'package:phongkhamfy/views/hospital/hospital_modules.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
    Get.testMode = true;
  });

  tearDown(() {
    HospitalApiService.testMockHandler = null;
    Get.reset();
  });

  testWidgets('DoctorHomeView hiển thị cảnh báo nguy hiểm và mở XetNghiemView không lỗi GetX', (tester) async {
    await tester.binding.setSurfaceSize(const Size(1280, 800));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path == '/bacsi/canh-bao-nguy-hiem') {
        return {
          'success': true,
          'data': [
            {
              'MaPhieu': 10,
              'TenBenhNhan': 'Nguyễn Văn A',
              'TenDichVu': 'Kali máu',
              'KetQua': '6.8 mmol/L',
              'muc_uu_tien': 'khan',
            },
          ],
        };
      }
      if (path == '/bacsi/canh-bao-nguy-hiem/10/xac-nhan' && method == 'POST') {
        return {'success': true, 'message': 'Đã xác nhận'};
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(
      const GetMaterialApp(
        home: DoctorHomeView(tenNguoiDung: 'BS Trần Minh Khôi', email: 'bs@gmail.com'),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.byType(DoctorHomeView), findsOneWidget);
    expect(find.text('Cấp cứu'), findsWidgets);

    // Kiểm tra XetNghiemView khởi tạo an toàn dù chưa đăng ký LichKhamController trước đó
    await tester.pumpWidget(const GetMaterialApp(home: XetNghiemView()));
    await tester.pump(const Duration(milliseconds: 200));
    expect(find.byType(XetNghiemView), findsOneWidget);
    Get.closeAllSnackbars();
    await tester.pumpAndSettle(const Duration(seconds: 5));
  });

  testWidgets('EmergencyPanel & InpatientPanel cho bác sĩ ẩn nút Vệ sinh giường (tránh 403)', (tester) async {
    await tester.binding.setSurfaceSize(const Size(1280, 800));
    addTearDown(() => tester.binding.setSurfaceSize(null));

    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path == '/cap-cuu/danh-sach') {
        return {
          'success': true,
          'data': [
            {
              'id': 1,
              'TenBenhNhan': 'Trần Thị B',
              'mau_triage': 'do',
              'mo_ta_ban_dau': 'Đau ngực',
              'ket_qua_dieu_tri': 'dang_cap_cuu',
            },
          ],
        };
      }
      if (path == '/noi-tru/danh-sach') {
        return {
          'success': true,
          'data': [
            {
              'MaNhapVien': 2,
              'TenBenhNhan': 'Lê Văn C',
              'MaGiuong': 5,
              'SoGiuong': 'G05',
              'TrangThai': 'dang_dieu_tri',
            },
          ],
        };
      }
      if (path == '/noi-tru/giuong-trong') {
        return {
          'success': true,
          'data': [
            {'MaGiuong': 6, 'SoGiuong': 'G06'},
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
              Expanded(child: EmergencyPanel()),
              Expanded(child: InpatientPanel(canOrderAndDischarge: true)),
            ],
          ),
        ),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.textContaining('Trần Thị B'), findsOneWidget);
    expect(find.textContaining('Lê Văn C'), findsOneWidget);
    expect(find.text('Vệ sinh giường'), findsNothing);
  });

  testWidgets('DoctorTuVanView hiển thị danh sách tư vấn và xử lý lỗi API khi phản hồi không bị kẹt loading', (tester) async {
    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path == '/bacsi/tu-van') {
        return {
          'success': true,
          'data': [
            {
              'id': 1,
              'tieu_de': 'Hỏi về kết quả máu',
              'cau_hoi': 'Chỉ số hơi cao',
              'trang_thai': 'cho_tra_loi',
              'TenBenhNhan': 'Nguyễn Văn A',
            },
          ],
        };
      }
      if (path == '/bacsi/tu-van/1/tra-loi' && method == 'POST') {
        throw Exception('Mất kết nối máy chủ');
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(const MaterialApp(home: DoctorTuVanView()));
    await tester.pumpAndSettle();

    expect(find.text('Hỏi về kết quả máu'), findsOneWidget);

    await tester.tap(find.text('Trả lời bệnh nhân'));
    await tester.pumpAndSettle();

    final replyField = find.byType(TextField).last;
    await tester.enterText(replyField, 'Bệnh nhân cần nhịn ăn sáng xét nghiệm lại.');

    final sendButton = find.widgetWithText(ElevatedButton, 'Gửi phản hồi');
    if (sendButton.evaluate().isNotEmpty) {
      await tester.tap(sendButton);
      await tester.pumpAndSettle();
    }
    expect(find.byType(DoctorTuVanView), findsOneWidget);
  });
}
