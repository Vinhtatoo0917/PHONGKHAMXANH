# Actor 01: Bệnh nhân (`BenhNhan`)

## 1. Thông tin chung & Tài khoản Test
- **Vai trò (`VaiTro`)**: `BenhNhan`
- **Tài khoản demo**: `363455205` / `123456` (ngoài ra: `393653190`, `123456789`)
- **Nền tảng sử dụng**: Ứng dụng Flutter (`phongkhamfy/lib/views/patient/` — 25 màn hình)
- **Trạng thái kiểm thử**: **ĐÃ KIỂM THỬ & NGHIỆM THU HOÀN TẤT**

---

## 2. Chức năng & Màn hình hiện có
| Nhóm chức năng | Màn hình Flutter | API chính |
| :--- | :--- | :--- |
| Trang chủ & Số thứ tự | `home_view.dart`, `live_queue_view.dart` | `GET /benhnhan/hang-doi-cua-toi` |
| Đặt lịch & Lịch của tôi | `dat_lich_kham_view.dart`, `lich_kham_cua_toi_view.dart` | `GET /lich-kham/available`, `POST /lich-kham/book`, `GET /lich-kham/my-appointments` |
| Hồ sơ người thân & Cá nhân | `ho_so_nguoi_than_view.dart`, `edit_profile_view.dart`, `change_password_view.dart` | `GET /benhnhan/ho-so` |
| Khám bệnh, CLS & PDF | `so_kham_benh_view.dart`, `ket_qua_kham_chi_tiet_view.dart`, `ket_qua_cls_view.dart`, `xuat_tai_lieu_pdf_view.dart` | `GET /benhnhan/ket-qua-kham`, `GET /benhnhan/ket-qua-cls`, `GET /benhnhan/xuat-tai-lieu/{loai}/{id}` |
| Nhắc thuốc & Biểu đồ sức khỏe | `nhac_uong_thuoc_view.dart`, `bieu_do_suc_khoe_view.dart` | `GET /benhnhan/nhac-uong-thuoc`, `GET /benhnhan/bieu-do-suc-khoe` |
| BHYT & Gói khám | `bhyt_giay_to_view.dart`, `goi_kham_view.dart` | `GET/POST /benhnhan/giay-to-bhyt`, `GET /goi-kham`, `GET /benhnhan/goi-kham/dang-ky` |
| Hóa đơn, VietQR & Hoàn tiền | `hoa_don_cua_toi_view.dart`, `vnpay_payment_view.dart`, `hoan_tien_tam_ung_view.dart`, `noi_tru_cua_toi_view.dart` | `GET /benhnhan/my-invoices`, `GET/POST /benhnhan/hoan-tien`, `GET /benhnhan/noi-tru/tam-ung` |
| Giao thuốc & Video Call | `giao_thuoc_view.dart`, `video_call_kham_view.dart` | `GET/POST /benhnhan/don-thuoc-giao-nhan`, `GET/POST /benhnhan/video-call` |
| Tư vấn, AI & Đánh giá | `tu_van_bac_si_view.dart`, `ai_tu_van_view.dart`, `danh_gia_kham_view.dart`, `bang_gia_dich_vu_view.dart` | `GET /benhnhan/tu-van`, `GET /benhnhan/ai-tu-van/lich-su`, `GET /benhnhan/danh-gia`, `GET /dich-vu/bang-gia` |

---

## 3. Quy trình kịch bản kiểm thử từng trường hợp
1. **Đăng nhập & Tải trang chủ**: Đăng nhập SĐT `363455205`, kiểm tra danh mục Dịch vụ & Tiện ích, tab Số thứ tự trực tiếp.
2. **Đặt lịch khám cho bản thân / người thân**: Chọn hồ sơ (`quan_he`), xem chính sách cọc (`/chinh-sach-dat-lich`), tải lịch khả dụng (`/lich-kham/available`), đặt lịch & xem mã QR check-in.
3. **Nộp giấy tờ BHYT & theo dõi duyệt**: Tải ảnh thẻ BHYT trên `BhytGiayToView` (`cho_duyet`) → chờ Lễ tân duyệt → kiểm tra trạng thái đổi thành `Đã duyệt`.
4. **Hoàn tiền khi hủy lịch**: Khi lịch đã thu cọc bị hủy (bởi Bệnh nhân hoặc Lễ tân), kiểm tra hiển thị trong `eligible_appointments` tại `/benhnhan/hoan-tien` và gửi yêu cầu hoàn tiền.
5. **Xem kết quả khám, CLS, Hóa đơn, Xuất PDF & Tư vấn**: Kiểm tra tải `SoKhamBenhView`, `KetQuaClsView`, `XuatTaiLieuPdfView` (hóa đơn `paid` ẩn nút VietQR, `pending` hiện VietQR), gửi tư vấn bác sĩ & đánh giá sau khám.

---

## 4. Kết quả kiểm thử thực tế & Lỗi đã sửa
- **Smoke test 25 GET API trên MySQL thật (`363455205`)**: **25/25 HTTP 200 OK**.
- **Flutter Widget Tests**: **16/16 tests passed** (`patient_core_screens_test.dart`, `patient_enterprise_ui_test.dart`, `widget_test.dart`).
- **Laravel PHPUnit**: **30/30 tests passed (345 assertions)**.
- **Lỗi đã phát hiện & sửa**:
  - Sửa lỗi HTTP 500 `Undefined variable $request` trong `BenhNhanLichKhamController::getAvailableSchedules()` khi dùng closure `->map(...)`.
  - Đồng bộ trạng thái hoàn cọc (`can_hoan_tien`) khi Lễ tân hủy lịch giúp Bệnh nhân thấy ngay trên `HoanTienTamUngView`.

---

## 5. Đánh giá chuẩn bệnh viện lớn & Chức năng còn thiếu
- **Đánh giá**: Đạt chuẩn ứng dụng bệnh viện lớn (25 màn hình đầy đủ từ đặt lịch, BHYT, gói khám, live queue, biểu đồ sức khỏe, giao thuốc tận nhà, video call, xuất PDF, VietQR).
- **Điểm cần lưu ý thực tế**:
  - Thanh toán VNPay hiện chạy qua luồng sandbox/mô phỏng và VietQR; cần cấu hình key cổng thanh toán thật khi triển khai production.
  - Video Call hiện là lịch hẹn & phòng link; cần tích hợp SDK WebRTC/Agora thật nếu gọi video trực tiếp trong app.

---

## 6. Kiểm tra đồng bộ với các actor khác
- **Với Admin**: Đồng bộ chính sách đặt lịch & tiền cọc, bảng giá dịch vụ, banner, mẫu lịch tuần/ngày nghỉ lễ, duyệt đánh giá, duyệt hoàn tiền.
- **Với Lễ tân**: Đồng bộ check-in QR, gắn ưu tiên, duyệt/tải hộ BHYT, cấp tài khoản App cho khách vãng lai, đổi/hủy lịch gửi thông báo & mở hoàn cọc.
- **Với Bác sĩ**: Đồng bộ hàng đợi khám, tư vấn hỏi-đáp, sổ khám bệnh, kết quả CLS, đơn thuốc và lịch tái khám.
- **Điểm phụ thuộc actor chưa audit sâu**: Kết quả CLS mới phụ thuộc **KTV XN/CĐHA**, giao thuốc phụ thuộc **Dược sĩ**, đối soát hóa đơn phụ thuộc **Thu ngân**.
