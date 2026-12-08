import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:phongkhamfy/services/hospital_api_service.dart';
import 'package:phongkhamfy/views/patient/bhyt_giay_to_view.dart';
import 'package:phongkhamfy/views/patient/bieu_do_suc_khoe_view.dart';
import 'package:phongkhamfy/views/patient/giao_thuoc_view.dart';
import 'package:phongkhamfy/views/patient/goi_kham_view.dart';
import 'package:phongkhamfy/views/patient/hoan_tien_tam_ung_view.dart';
import 'package:phongkhamfy/views/patient/live_queue_view.dart';
import 'package:phongkhamfy/views/patient/video_call_kham_view.dart';
import 'package:phongkhamfy/views/patient/xuat_tai_lieu_pdf_view.dart';
import 'package:phongkhamfy/widgets/qr_code_box.dart';

void main() {
  tearDown(() {
    HospitalApiService.testMockHandler = null;
  });

  Widget wrap(Widget child) => MaterialApp(home: child);

  group('1. LiveQueueView - Hàng chờ khám trực tiếp', () {
    testWidgets('Hiển thị đúng số đang gọi, số của bạn, số người phía trước và bấm Làm mới gọi lại API', (tester) async {
      int fetchCount = 0;
      HospitalApiService.testMockHandler = (method, path, body) async {
        if (method == 'GET' && path == '/benhnhan/hang-doi-cua-toi') {
          fetchCount++;
          return {
            'success': true,
            'data': [
              {
                'MaLichKham': 101,
                'TenBenhNhan': 'Nguyễn Văn A',
                'TenBacSi': 'Trần Minh Khôi',
                'ChuyenKhoa': 'Nội tổng quát',
                'TenPhong': 'Phòng 201',
                'Ngay': '2026-12-02',
                'TenCa': 'Ca Sáng',
                'TrangThai': 'confirmed',
                'so_cua_toi': 8,
                'so_dang_kham': 5,
                'so_nguoi_phia_truoc': 3,
                'thoi_gian_kham_tb_phut': 12,
                'uoc_tinh_cho_phut': 36,
              },
            ],
          };
        }
        return {'success': true, 'data': []};
      };

      await tester.pumpWidget(wrap(const LiveQueueView()));
      await tester.pumpAndSettle();

      expect(find.textContaining('Phòng 201'), findsOneWidget);
      expect(find.text('5'), findsOneWidget);
      expect(find.text('8'), findsOneWidget);
      expect(find.text('3 người'), findsOneWidget);
      expect(find.textContaining('36 phút'), findsOneWidget);
      expect(fetchCount, 1);

      // Thao tác bấm nút Làm mới trên AppBar
      await tester.tap(find.byIcon(Icons.refresh_rounded));
      await tester.pumpAndSettle();
      expect(fetchCount, 2);
    });

    testWidgets('Hiển thị thông báo rỗng và thông báo lỗi mạng đúng trạng thái', (tester) async {
      HospitalApiService.testMockHandler = (method, path, body) async => {'success': true, 'data': []};
      await tester.pumpWidget(wrap(const LiveQueueView()));
      await tester.pumpAndSettle();
      expect(find.textContaining('chưa có lịch khám nào đang chờ'), findsOneWidget);

      HospitalApiService.testMockHandler = (method, path, body) async => throw Exception('Mất kết nối máy chủ');
      await tester.tap(find.byIcon(Icons.refresh_rounded));
      await tester.pumpAndSettle();
      expect(find.textContaining('Mất kết nối máy chủ'), findsOneWidget);
    });
  });

  group('2. BieuDoSucKhoeView - Biểu đồ chỉ số sức khỏe', () {
    testWidgets('Hiển thị cảnh báo, lần đo gần nhất và thao tác chuyển đổi chỉ số bằng ChoiceChip', (tester) async {
      HospitalApiService.testMockHandler = (method, path, body) async {
        return {
          'success': true,
          'data': {
            'latest': {
              'huyet_ap_tam_thu': 148,
              'huyet_ap_tam_truong': 94,
              'nhip_tim': 84,
              'spo2': 98,
              'can_nang': 70,
              'bmi': 24.2,
              'thoi_diem_do': '2026-12-02 08:30:00',
            },
            'alerts': ['Huyết áp lần đo gần nhất đang ở mức cao, nên theo dõi định kỳ.'],
            'history': [
              {'huyet_ap_tam_thu': 130, 'nhip_tim': 76, 'bmi': 24.0, 'spo2': 99, 'can_nang': 69},
              {'huyet_ap_tam_thu': 148, 'nhip_tim': 84, 'bmi': 24.2, 'spo2': 98, 'can_nang': 70},
            ],
          },
        };
      };

      await tester.pumpWidget(wrap(const BieuDoSucKhoeView()));
      await tester.pumpAndSettle();

      expect(find.text('Cảnh báo sức khỏe'), findsOneWidget);
      expect(find.text('Huyết áp tâm thu (mmHg)'), findsOneWidget);

      // Cuộn xuống để kiểm tra thẻ Lần đo gần nhất
      await tester.drag(find.byType(ListView), const Offset(0, -300));
      await tester.pumpAndSettle();
      expect(find.textContaining('148/94 mmHg'), findsOneWidget);

      // Cuộn lên lại để bấm đổi chỉ số
      await tester.drag(find.byType(ListView), const Offset(0, 300));
      await tester.pumpAndSettle();

      // Thao tác bấm đổi sang Nhịp tim
      await tester.tap(find.text('Nhịp tim'));
      await tester.pumpAndSettle();
      expect(find.text('Nhịp tim (lần/phút)'), findsOneWidget);

      // Thao tác bấm đổi sang SpO2
      await tester.tap(find.text('SpO2'));
      await tester.pumpAndSettle();
      expect(find.text('SpO2 (%)'), findsOneWidget);
    });
  });

  group('3. BhytGiayToView - Giấy tờ BHYT & Chuyển tuyến', () {
    testWidgets('Hiển thị danh sách giấy tờ, bấm FAB mở hộp thoại tải lên và nút Gửi duyệt khóa khi chưa chọn ảnh', (tester) async {
      HospitalApiService.testMockHandler = (method, path, body) async {
        return {
          'success': true,
          'data': [
            {
              'id': 1,
              'loai_giay_to': 'the_bhyt',
              'so_the_bhyt': 'DN4790123456789',
              'noi_dk_kcb': 'BV Đa khoa MediCore',
              'trang_thai': 'da_duyet',
              'ghi_chu_duyet': 'Hợp lệ',
            },
            {
              'id': 2,
              'loai_giay_to': 'giay_chuyen_tuyen',
              'so_the_bhyt': 'GCT-2026-01',
              'trang_thai': 'cho_duyet',
            },
          ],
        };
      };

      await tester.pumpWidget(wrap(const BhytGiayToView()));
      await tester.pumpAndSettle();

      expect(find.text('Thẻ BHYT'), findsOneWidget);
      expect(find.text('Đã duyệt'), findsOneWidget);
      expect(find.text('Giấy chuyển tuyến'), findsOneWidget);
      expect(find.text('Chờ Lễ tân duyệt'), findsOneWidget);

      // Bấm FAB mở dialog
      await tester.tap(find.text('Tải giấy tờ'));
      await tester.pumpAndSettle();

      expect(find.text('Tải lên giấy tờ BHYT / Chuyển tuyến'), findsOneWidget);
      final submitBtn = tester.widget<FilledButton>(find.widgetWithText(FilledButton, 'Gửi duyệt'));
      expect(submitBtn.onPressed, isNull); // Bắt buộc chọn ảnh trước khi gửi
    });
  });

  group('4. GoiKhamView - Đặt Gói khám, VietQR và Hủy đăng ký', () {
    testWidgets('Thao tác đăng ký gói khám, xem VietQR và hủy đăng ký trên tab Gói đã đăng ký', (tester) async {
      Map<String, dynamic>? registeredBody;
      bool cancelledCalled = false;
      bool qrCalled = false;
      final List<Map<String, dynamic>> bookings = [
        {
          'id': 10,
          'ten_goi': 'Gói Tiêm Chủng Người Lớn',
          'ngay_kham_du_kien': '2026-12-05',
          'tong_tien': 790000,
          'trang_thai': 'cho_thanh_toan',
          'MaHoaDon': 501,
        },
      ];

      HospitalApiService.testMockHandler = (method, path, body) async {
        if (method == 'GET' && path == '/goi-kham') {
          return {
            'success': true,
            'data': [
              {
                'id': 1,
                'ten_goi': 'Gói Tổng Quát Tiêu Chuẩn',
                'mo_ta': 'Kiểm tra sức khỏe toàn diện',
                'danh_sach_dich_vu': ['Khám Nội', 'Xét nghiệm máu'],
                'gia_goi': 1450000,
              },
            ],
          };
        }
        if (method == 'GET' && path == '/benhnhan/goi-kham/dang-ky') {
          return {'success': true, 'data': bookings};
        }
        if (method == 'POST' && path == '/benhnhan/goi-kham/dang-ky') {
          registeredBody = body;
          return {'success': true, 'message': 'Đăng ký gói khám thành công'};
        }
        if (method == 'POST' && path == '/benhnhan/vietqr/tao-ma') {
          qrCalled = true;
          return {
            'success': true,
            'data': {
              'bank_id': 'VCB',
              'account_no': '1029384756',
              'account_name': 'BENH VIEN MEDICORE',
              'amount': 790000,
              'transfer_content': 'MEDICORE HD501',
              'qr_payload': 'VIETQR|VCB|1029384756|790000|MEDICORE HD501',
            },
          };
        }
        if (method == 'POST' && path == '/benhnhan/goi-kham/dang-ky/10/huy') {
          cancelledCalled = true;
          return {'success': true, 'message': 'Đã hủy đăng ký'};
        }
        return {'success': true, 'data': []};
      };

      await tester.pumpWidget(wrap(const GoiKhamView()));
      await tester.pumpAndSettle();

      // 1) Bấm Đăng ký ngay -> nhập ghi chú -> Xác nhận
      await tester.tap(find.text('Đăng ký ngay'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField), 'Khám buổi sáng');
      await tester.tap(find.text('Xác nhận đăng ký'));
      await tester.pumpAndSettle();

      expect(registeredBody, isNotNull);
      expect(registeredBody!['goi_kham_id'], 1);
      expect(registeredBody!['ghi_chu'], 'Khám buổi sáng');

      // 2) Đã tự chuyển sang tab Gói đã đăng ký -> bấm Thanh toán VietQR
      expect(find.text('Thanh toán VietQR'), findsOneWidget);
      await tester.tap(find.text('Thanh toán VietQR'));
      await tester.pumpAndSettle();

      expect(qrCalled, isTrue);
      expect(find.byType(QrCodeBox), findsOneWidget);
      expect(find.textContaining('MEDICORE HD501'), findsOneWidget);

      await tester.tap(find.text('Đóng'));
      await tester.pumpAndSettle();

      // 3) Bấm Hủy đăng ký
      await tester.tap(find.text('Hủy đăng ký'));
      await tester.pumpAndSettle();
      expect(cancelledCalled, isTrue);
    });
  });

  group('5. HoanTienTamUngView - Hoàn cọc & Tạm ứng nội trú', () {
    testWidgets('Gửi yêu cầu hoàn cọc và đóng tạm ứng nội trú tạo mã VietQR', (tester) async {
      Map<String, dynamic>? refundBody;
      Map<String, dynamic>? advanceBody;

      HospitalApiService.testMockHandler = (method, path, body) async {
        if (method == 'GET' && path == '/benhnhan/hoan-tien') {
          return {
            'success': true,
            'data': {
              'eligible_appointments': [
                {'MaLichKham': 202, 'tien_coc': 50000, 'trang_thai_coc': 'hoan_coc', 'Ngay': '2026-12-03'},
              ],
              'requests': [],
            },
          };
        }
        if (method == 'GET' && path == '/benhnhan/noi-tru/tam-ung') {
          return {'success': true, 'data': []};
        }
        if (method == 'GET' && path == '/benhnhan/noi-tru-cua-toi') {
          return {
            'success': true,
            'data': [
              {'MaNhapVien': 33, 'TenPhong': 'Phòng Nội 302', 'LyDo': 'Theo dõi huyết áp', 'TrangThai': 'dang_dieu_tri'},
            ],
          };
        }
        if (method == 'POST' && path == '/benhnhan/hoan-tien') {
          refundBody = body;
          return {'success': true, 'message': 'Đã gửi yêu cầu hoàn tiền'};
        }
        if (method == 'POST' && path == '/benhnhan/noi-tru/tam-ung') {
          advanceBody = body;
          return {
            'success': true,
            'data': {
              'payment': {
                'bank_id': 'VCB',
                'account_no': '1029384756',
                'amount': 3000000,
                'transfer_content': 'MEDICORE HD700',
                'qr_payload': 'VIETQR|VCB|1029384756|3000000|MEDICORE HD700',
              },
            },
          };
        }
        return {'success': true, 'data': []};
      };

      await tester.pumpWidget(wrap(const HoanTienTamUngView()));
      await tester.pumpAndSettle();

      // Tab 1: Bấm Hoàn tiền -> điền 3 trường ngân hàng -> Gửi yêu cầu
      await tester.tap(find.text('Hoàn tiền'));
      await tester.pumpAndSettle();
      final fields = find.byType(TextField);
      await tester.enterText(fields.at(0), 'Vietcombank');
      await tester.enterText(fields.at(1), '001100999888');
      await tester.enterText(fields.at(2), 'NGUYEN VAN A');
      await tester.tap(find.text('Gửi yêu cầu'));
      await tester.pumpAndSettle();

      expect(refundBody?['ma_lich_kham'], 202);
      expect(refundBody?['ngan_hang'], 'Vietcombank');
      expect(refundBody?['so_tai_khoan'], '001100999888');

      // Tab 2: Chuyển sang Tạm ứng nội trú -> nhập 3000000 -> Tạo mã VietQR
      await tester.tap(find.text('Tạm ứng nội trú'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Tạm ứng'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField), '3000000');
      await tester.tap(find.text('Tạo mã VietQR'));
      await tester.pumpAndSettle();

      expect(advanceBody?['ma_nhap_vien'], 33);
      expect(advanceBody?['so_tien'], 3000000);
      expect(find.byType(QrCodeBox), findsOneWidget);
    });
  });

  group('6. GiaoThuocView - Cấp phát & Giao thuốc tận nhà', () {
    testWidgets('Thao tác đăng ký giao thuốc tận nhà nhập địa chỉ và SĐT', (tester) async {
      Map<String, dynamic>? deliveryBody;
      HospitalApiService.testMockHandler = (method, path, body) async {
        if (method == 'GET' && path == '/benhnhan/don-thuoc-giao-nhan') {
          return {
            'success': true,
            'data': [
              {
                'MaDonThuoc': 88,
                'TenBenhNhan': 'Nguyễn Văn A',
                'NgayKe': '2026-12-02',
                'giao_thuoc_id': null,
              },
            ],
          };
        }
        if (method == 'POST' && path == '/benhnhan/don-thuoc-giao-nhan') {
          deliveryBody = body;
          return {'success': true, 'message': 'Đã đăng ký giao thuốc tận nhà'};
        }
        return {'success': true, 'data': []};
      };

      await tester.pumpWidget(wrap(const GiaoThuocView()));
      await tester.pumpAndSettle();

      await tester.tap(find.text('Chọn nhận / giao thuốc'));
      await tester.pumpAndSettle();
      final fields = find.byType(TextField);
      await tester.enterText(fields.at(0), '123 Lê Lợi, Q1');
      await tester.enterText(fields.at(1), '0987654321');
      await tester.tap(find.text('Xác nhận'));
      await tester.pumpAndSettle();

      expect(deliveryBody?['ma_don_thuoc'], 88);
      expect(deliveryBody?['hinh_thuc'], 'giao_tan_nha');
      expect(deliveryBody?['dia_chi_giao'], '123 Lê Lợi, Q1');
    });
  });

  group('7. VideoCallKhamView - Đặt lịch & Hủy Video Call', () {
    testWidgets('Thao tác bấm FAB đặt lịch Video Call và bấm Hủy lịch hiện có', (tester) async {
      Map<String, dynamic>? bookedBody;
      bool cancelled = false;

      HospitalApiService.testMockHandler = (method, path, body) async {
        if (method == 'GET' && path == '/benhnhan/video-call') {
          return {
            'success': true,
            'data': [
              {
                'id': 77,
                'TenBacSi': 'Lê Hoàng Nam',
                'ChuyenKhoa': 'Tim mạch',
                'ngay_hen': '2026-12-04',
                'gio_bat_dau': '09:00',
                'ly_do_kham': 'Đọc kết quả điện tâm đồ',
                'trang_thai': 'san_sang',
                'join_url': 'https://meet.jit.si/MEDICORE-VC-TEST123',
              },
            ],
          };
        }
        if (method == 'GET' && path == '/admin/bac-si') {
          return {
            'success': true,
            'data': [
              {'MaBacSi': 5, 'ho': 'Lê', 'ten': 'Hoàng Nam', 'ChuyenKhoa': 'Tim mạch'},
            ],
          };
        }
        if (method == 'POST' && path == '/benhnhan/video-call') {
          bookedBody = body;
          return {'success': true, 'message': 'Đã tạo lịch Video Call'};
        }
        if (method == 'POST' && path == '/benhnhan/video-call/77/huy') {
          cancelled = true;
          return {'success': true, 'message': 'Đã hủy'};
        }
        return {'success': true, 'data': []};
      };

      await tester.pumpWidget(wrap(const VideoCallKhamView()));
      await tester.pumpAndSettle();

      // Đặt mới
      await tester.tap(find.text('Đặt Video Call'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField), 'Tức ngực nhẹ khi leo cầu thang');
      await tester.tap(find.text('Đặt lịch'));
      await tester.pumpAndSettle();

      expect(bookedBody?['ma_bac_si'], 5);
      expect(bookedBody?['ly_do_kham'], 'Tức ngực nhẹ khi leo cầu thang');

      // Hủy lịch 77
      await tester.tap(find.text('Hủy'));
      await tester.pumpAndSettle();
      expect(cancelled, isTrue);
    });
  });

  group('8. XuatTaiLieuPdfView - Xuất PDF & Ẩn/Hiện VietQR theo trạng thái hóa đơn', () {
    testWidgets('Hóa đơn paid ẩn nút VietQR, hóa đơn pending hiện VietQR, bấm PDF mở tài liệu chuẩn', (tester) async {
      final calledPaths = <String>[];

      HospitalApiService.testMockHandler = (method, path, body) async {
        calledPaths.add('$method $path');
        if (method == 'GET' && path == '/benhnhan/my-invoices') {
          return {
            'success': true,
            'data': [
              {'MaHoaDon': 901, 'SoTienPhaiTra': 200000, 'TrangThai': 'paid'},
              {'MaHoaDon': 902, 'SoTienPhaiTra': 350000, 'TrangThai': 'pending'},
            ],
          };
        }
        if (method == 'GET' && path == '/benhnhan/ket-qua-kham') {
          return {
            'success': true,
            'data': [
              {'MaLichKham': 305, 'ChanDoan': 'Viêm mũi dị ứng', 'Ngay': '2026-12-01'},
            ],
          };
        }
        if (method == 'GET' && path == '/benhnhan/xuat-tai-lieu/hoa_don/901?format=json') {
          return {
            'success': true,
            'data': {
              'title': 'BIÊN LAI / HÓA ĐƠN ĐIỆN TỬ #901',
              'patient_name': 'Nguyễn Văn A',
              'meta': {'Trạng thái': 'paid', 'Phải thanh toán': '200.000 đ'},
            },
          };
        }
        if (method == 'POST' && path == '/benhnhan/vietqr/tao-ma') {
          return {
            'success': true,
            'data': {
              'bank_id': 'VCB',
              'account_no': '1029384756',
              'amount': 350000,
              'transfer_content': 'MEDICORE HD902',
              'qr_payload': 'VIETQR|VCB|1029384756|350000|MEDICORE HD902',
            },
          };
        }
        return {'success': true, 'data': []};
      };

      await tester.pumpWidget(wrap(const XuatTaiLieuPdfView()));
      await tester.pumpAndSettle();

      // Chỉ có đúng 1 nút QR (dành cho hóa đơn #902 pending; #901 paid bị ẩn QR)
      expect(find.byIcon(Icons.qr_code_2_rounded), findsOneWidget);
      expect(find.byIcon(Icons.picture_as_pdf_rounded), findsNWidgets(3));

      // Bấm xuất PDF hóa đơn #901
      await tester.tap(find.byIcon(Icons.picture_as_pdf_rounded).first);
      await tester.pumpAndSettle();
      expect(find.text('BIÊN LAI / HÓA ĐƠN ĐIỆN TỬ #901'), findsOneWidget);
      expect(find.textContaining('200.000 đ'), findsOneWidget);
      await tester.tap(find.text('Đóng'));
      await tester.pumpAndSettle();

      // Bấm VietQR cho hóa đơn #902
      await tester.tap(find.byIcon(Icons.qr_code_2_rounded));
      await tester.pumpAndSettle();
      expect(find.byType(QrCodeBox), findsOneWidget);
      expect(find.textContaining('MEDICORE HD902'), findsOneWidget);
      expect(calledPaths.contains('GET /benhnhan/xuat-tai-lieu/hoa_don/901?format=json'), isTrue);
    });
  });
}
