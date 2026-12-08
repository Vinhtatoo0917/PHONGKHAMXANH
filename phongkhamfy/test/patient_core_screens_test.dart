import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:phongkhamfy/services/hospital_api_service.dart';
import 'package:phongkhamfy/views/home/home_view.dart';
import 'package:phongkhamfy/views/patient/ai_tu_van_view.dart';
import 'package:phongkhamfy/views/patient/bang_gia_dich_vu_view.dart';
import 'package:phongkhamfy/views/patient/danh_gia_kham_view.dart';
import 'package:phongkhamfy/views/patient/dat_lich_kham_view.dart';
import 'package:phongkhamfy/views/patient/ho_so_nguoi_than_view.dart';
import 'package:phongkhamfy/views/patient/ket_qua_cls_view.dart';
import 'package:phongkhamfy/views/patient/nhac_uong_thuoc_view.dart';
import 'package:phongkhamfy/views/patient/noi_tru_cua_toi_view.dart';
import 'package:phongkhamfy/views/patient/so_kham_benh_view.dart';
import 'package:phongkhamfy/views/patient/tu_van_bac_si_view.dart';

void main() {
  setUp(() {
    SharedPreferences.setMockInitialValues({});
  });

  tearDown(() {
    HospitalApiService.testMockHandler = null;
  });

  Widget wrap(Widget child) => MaterialApp(home: child);

  testWidgets('DatLichKhamView hiển thị quan_he hồ sơ người thân và tải lịch khám', (tester) async {
    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path == '/admin/khoa') {
        return {
          'success': true,
          'data': [
            {'MaKhoa': 1, 'TenKhoa': 'Nội tổng quát'},
          ],
        };
      }
      if (path == '/admin/dich-vu') {
        return {
          'success': true,
          'data': [
            {'MaDichVu': 10, 'MaKhoa': 1, 'TenDichVu': 'Khám nội tổng quát', 'Gia': 150000},
          ],
        };
      }
      if (path == '/chinh-sach-dat-lich') {
        return {'success': true, 'data': {'tien_coc': 50000}};
      }
      if (path == '/benhnhan/ho-so') {
        return {
          'success': true,
          'data': [
            {'MaBenhNhan': 1, 'ho': 'Nguyễn', 'ten': 'Văn A', 'quan_he': 'Bản thân', 'la_mac_dinh': 1},
            {'MaBenhNhan': 2, 'ho': 'Nguyễn', 'ten': 'Bé B', 'quan_he': 'Con', 'la_mac_dinh': 0},
          ],
        };
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(wrap(const DatLichKhamView()));
    await tester.pumpAndSettle();

    expect(find.text('Nguyễn Văn A (Bản thân)'), findsOneWidget);
    expect(find.text('Nguyễn Bé B (Con)'), findsOneWidget);
  });

  testWidgets('BangGiaDichVuView gửi mã snake_case khi lọc danh mục Xét nghiệm', (tester) async {
    final requestedPaths = <String>[];
    HospitalApiService.testMockHandler = (method, path, body) async {
      requestedPaths.add(path);
      return {
        'success': true,
        'data': [
          {
            'MaDichVu': 1,
            'MaKhoa': 2,
            'TenDichVu': 'Tổng phân tích tế bào máu',
            'Gia': 120000,
            'loai_dich_vu': 'xet_nghiem',
            'TenKhoa': 'Xét nghiệm',
          },
        ],
      };
    };

    await tester.pumpWidget(wrap(const BangGiaDichVuView()));
    await tester.pumpAndSettle();

    expect(find.text('Tổng phân tích tế bào máu'), findsOneWidget);
    await tester.tap(find.text('Xét nghiệm').first);
    await tester.pumpAndSettle();

    expect(requestedPaths.any((p) => p.contains('loai=xet_nghiem')), isTrue);
  });

  testWidgets('TuVanBacSiView tải danh sách bác sĩ và gửi tin nhắn tư vấn', (tester) async {
    int msgFetchCount = 0;
    Map<String, dynamic>? sentMsg;

    HospitalApiService.testMockHandler = (method, path, body) async {
      if (method == 'GET' && path == '/benhnhan/tu-van') {
        return {
          'success': true,
          'data': [
            {
              'id': 5,
              'tieu_de': 'Hỏi về kết quả đường huyết',
              'noi_dung': 'Đường huyết lúc đói 6.5 có cao không?',
              'TenBacSi': 'Trần Minh Khôi',
              'trang_thai': 'da_tra_loi',
            },
          ],
        };
      }
      if (method == 'GET' && path == '/admin/bac-si') {
        return {
          'success': true,
          'data': [
            {'MaBacSi': 1, 'HoTen': 'Trần Minh Khôi', 'ChuyenKhoa': 'Nội tổng quát'},
          ],
        };
      }
      if (method == 'GET' && path == '/tu-van/5/tin-nhan') {
        msgFetchCount++;
        return {
          'success': true,
          'data': {
            'messages': [
              {'nguoi_gui_loai': 'bac_si', 'noi_dung': 'Chào bạn, bạn nên ăn kiêng tinh bột.'},
            ],
          },
        };
      }
      if (method == 'POST' && path == '/tu-van/5/tin-nhan') {
        sentMsg = body;
        return {'success': true, 'message': 'Đã gửi'};
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(wrap(const TuVanBacSiView()));
    await tester.pumpAndSettle();

    expect(find.text('Hỏi về kết quả đường huyết'), findsOneWidget);
    await tester.tap(find.text('Nhắn tin trao đổi'));
    await tester.pumpAndSettle();

    expect(msgFetchCount, 1);
    expect(find.text('Chào bạn, bạn nên ăn kiêng tinh bột.'), findsOneWidget);

    await tester.enterText(find.byType(TextField), 'Cảm ơn bác sĩ nhiều ạ');
    await tester.tap(find.byIcon(Icons.send_rounded));
    await tester.pumpAndSettle();

    expect(sentMsg?['noi_dung'], 'Cảm ơn bác sĩ nhiều ạ');
  });

  testWidgets('NoiTruCuaToiView hiển thị đúng cả 3 trạng thái nội trú', (tester) async {
    HospitalApiService.testMockHandler = (method, path, body) async {
      return {
        'success': true,
        'data': [
          {'MaNhapVien': 1, 'TenBenhNhan': 'BN A', 'TrangThai': 'dang_dieu_tri', 'TenPhong': 'P301'},
          {'MaNhapVien': 2, 'TenBenhNhan': 'BN B', 'TrangThai': 'cho_quyet_toan', 'TenPhong': 'P302'},
          {'MaNhapVien': 3, 'TenBenhNhan': 'BN C', 'TrangThai': 'da_xuat_vien', 'TenPhong': 'P303'},
        ],
      };
    };

    await tester.pumpWidget(wrap(const NoiTruCuaToiView()));
    await tester.pumpAndSettle();

    expect(find.text('Đang điều trị'), findsOneWidget);
    expect(find.text('Chờ quyết toán'), findsOneWidget);
    expect(find.text('Đã xuất viện'), findsOneWidget);
  });

  testWidgets('SoKhamBenhView, KetQuaClsView, NhacUongThuocView, HoSoNguoiThanView, DanhGiaKhamView, AiTuVanView render ổn định', (tester) async {
    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path == '/so-kham-benh/cua-toi') {
        return {
          'success': true,
          'data': {
            'so_kham_benh': {'nhom_mau': 'O+', 'tien_su_benh': 'Không'},
            'benh_nhan': {'MaBenhNhan': 1, 'ho': 'Nguyễn', 'ten': 'Văn A', 'nhom_mau': 'O+'},
            'lich_su_kham': [],
          },
        };
      }
      if (path == '/benhnhan/ket-qua-cls') {
        return {
          'success': true,
          'data': [
            {'TenDichVu': 'Siêu âm ổ bụng', 'KetQua': 'Bình thường', 'TrangThai': 'hoan_thanh'},
          ],
        };
      }
      if (path == '/benhnhan/nhac-uong-thuoc') {
        return {
          'success': true,
          'data': [
            {'MaChiTiet': 1, 'TenThuoc': 'Paracetamol 500mg', 'LieuDung': 'Sáng 1 viên, Tối 1 viên', 'SoLuong': 10, 'DonViTinh': 'Viên'},
          ],
        };
      }
      if (path == '/benhnhan/ho-so') {
        return {
          'success': true,
          'data': [
            {'MaBenhNhan': 1, 'ho': 'Nguyễn', 'ten': 'Văn A', 'quan_he': 'Bản thân', 'la_mac_dinh': 1},
          ],
        };
      }
      if (path == '/benhnhan/danh-gia') {
        return {'success': true, 'data': []};
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(wrap(const SoKhamBenhView()));
    await tester.pumpAndSettle();
    expect(find.textContaining('Nguyễn Văn A'), findsOneWidget);

    await tester.pumpWidget(wrap(const KetQuaClsView()));
    await tester.pumpAndSettle();
    expect(find.textContaining('Siêu âm ổ bụng'), findsOneWidget);

    await tester.pumpWidget(wrap(const NhacUongThuocView()));
    await tester.pumpAndSettle();
    expect(find.textContaining('Paracetamol 500mg'), findsOneWidget);

    await tester.pumpWidget(wrap(const HoSoNguoiThanView()));
    await tester.pumpAndSettle();
    expect(find.text('Mặc định'), findsOneWidget);

    await tester.pumpWidget(wrap(const DanhGiaKhamView()));
    await tester.pumpAndSettle();
    expect(find.byType(Scaffold), findsOneWidget);

    await tester.pumpWidget(wrap(const AiTuVanView()));
    await tester.pumpAndSettle();
    expect(find.byType(TextField), findsOneWidget);
  });

  testWidgets('HomeView hiển thị đủ danh mục DỊCH VỤ & TIỆN ÍCH gộp và tab Số thứ tự có dropdown bác sĩ', (tester) async {
    HospitalApiService.testMockHandler = (method, path, body) async {
      if (path == '/admin/bac-si') {
        return {
          'success': true,
          'data': [
            {'MaBacSi': '3', 'HoTen': 'Trần Minh Khôi', 'ChuyenKhoa': 'Nội tổng quát'},
          ],
        };
      }
      if (path == '/hang-doi/bac-si/3') {
        return {
          'success': true,
          'data': {'ten_phong': 'Phòng 101', 'tong_dang_cho': 2, 'thoi_gian_kham_tb_phut': 15},
        };
      }
      return {'success': true, 'data': []};
    };

    await tester.pumpWidget(wrap(const HomeView(tenNguoiDung: 'Nguyễn Văn A', email: 'a@test.com')));
    await tester.pump(const Duration(milliseconds: 300));

    await tester.scrollUntilVisible(
      find.text('DỊCH VỤ & TIỆN ÍCH'),
      300,
      scrollable: find.byType(Scrollable).first,
    );
    expect(find.text('DỊCH VỤ & TIỆN ÍCH'), findsOneWidget);
    expect(find.text('DỊCH VỤ BỆNH VIỆN LỚN'), findsNothing);

    await tester.tap(find.text('Số thứ tự'));
    await tester.pump(const Duration(milliseconds: 300));
    expect(find.textContaining('Trần Minh Khôi'), findsOneWidget);
  });
}
