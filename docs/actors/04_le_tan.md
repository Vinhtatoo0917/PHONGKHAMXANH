# Actor 04: Lễ tân / Check-in (`checkin`)

## 1. Thông tin chung & Tài khoản Test
- **Vai trò (`VaiTro`)**: `checkin`
- **Tài khoản demo**: `934567890` / `123456` (`checkin@gmail.com`)
- **Nền tảng sử dụng**:
  - Web Portal: `/portal/le-tan` (`phongkham-api/resources/views/portal/pages/le_tan.blade.php`)
  - Flutter: `phongkhamfy/lib/views/reception/reception_home_view.dart` & `hospital_modules.dart`
- **Trạng thái kiểm thử**: **ĐÃ KIỂM THỬ & NGHIỆM THU HOÀN TẤT**

---

## 2. Chức năng & Màn hình hiện có
| Nhóm chức năng | Màn hình / Thành phần | API chính |
| :--- | :--- | :--- |
| Check-in QR/OTP/Thủ công & Hàng đợi | `ReceptionHomeView` (tab Check-in), `le_tan.blade.php` | `GET /admin/lich-kham-hom-nay`, `POST /admin/lich-kham/check-in-qr`, `POST .../check-in`, `PATCH .../check-out`, `POST .../den-tre`, `POST .../generate-otp` |
| Hồ sơ vãng lai, QR CCCD & Cấp TK App | `_CreatePatientDialog`, `_openEditIdentityDialog`, `_openProvisionAccountDialog` | `GET/POST /le-tan/benh-nhan`, `PATCH /le-tan/benh-nhan/{id}/dinh-danh`, `POST .../cap-tai-khoan` |
| Đặt lịch tại quầy, Đổi/Hủy lịch & Ưu tiên | `_openWalkInDialog`, `_openRescheduleDialog`, `_confirmCancelAtDesk`, `_openPriorityDialog` | `GET /lich-kham/available?kenh=quay`, `POST /le-tan/dat-lich-quay`, `PATCH .../uu-tien`, `PATCH .../doi-lich`, `POST .../huy` |
| Tra cứu, Tải hộ & Duyệt BHYT | `_ReceptionBhytAndAdvanceTab`, `le_tan.blade.php` | `POST /bhyt/kiem-tra-the`, `GET /admin/giay-to-bhyt`, `POST /le-tan/giay-to-bhyt`, `PATCH /admin/giay-to-bhyt/{id}/duyet` |
| Nội trú & Vệ sinh giường | `InpatientPanel(canAdmit: true, canMonitor: false, canCleanBeds: true)` | `GET /noi-tru/danh-sach`, `GET /noi-tru/giuong-trong`, `POST /noi-tru/nhap-vien`, `POST /noi-tru/giuong/{id}/hoan-tat-ve-sinh`, `GET /noi-tru/bang-ke-tam-ung` |
| Tiếp nhận Cấp cứu Triage (Sinh tồn & Giường) | `EmergencyPanel`, `_EmergencyIntakeDialog` | `GET /cap-cuu/danh-sach`, `POST /cap-cuu/tiep-nhan` |
| TV Sảnh chờ & In phiếu STT | `le_tan.blade.php` (TV + loa), `HospitalPrintService` (Flutter) | Realtime từ `/admin/lich-kham-hom-nay` |

---

## 3. Quy trình kịch bản kiểm thử từng trường hợp
1. **Tiếp nhận khách vãng lai**: Tách QR CCCD gắn chip tự điền form, tạo BN mới, cấp TK App, đặt lịch tại quầy (`kenh=quay`, lưu `ly_do_kham`), in phiếu STT.
2. **Check-in, Ưu tiên & Khôi phục vắng mặt**: Gắn ưu tiên rồi Check-in (kiểm tra không bị ghi đè mất ưu tiên), tạo & xác thực OTP, xếp lại hàng đợi khi Bác sĩ đánh dấu `vang_mat`.
3. **Đổi lịch & Hủy lịch hoàn cọc**: Đổi lịch trả slot cũ & gửi thông báo; hủy lịch đã thu cọc chuyển `trang_thai_coc = 'can_hoan_tien'` và lưu `nguoi_huy = MaTaiKhoan`.
4. **BHYT**: Kiểm tra thẻ 15 ký tự (`muc_huong_phan_tram`), xem ảnh & duyệt BHYT từ App Bệnh nhân hoặc tải BHYT hộ BN tại quầy, kiểm tra đồng bộ `benhnhan.BHYT`.
5. **Cấp cứu & Nội trú**: Tiếp nhận cấp cứu vô danh (`MaBenhNhan = null`), nhập sinh tồn (Mạch, SpO2, HA, Nhiệt độ, Nhịp thở, Glasgow) & xếp giường cấp cứu (`co_benh_nhan`); mở khóa giường vệ sinh (`bao_tri` → `trong`); ẩn nút `Theo dõi` điều dưỡng (tránh `403`).

---

## 4. Kết quả kiểm thử thực tế & Lỗi đã sửa
- **Smoke test 9 GET API & 12 bước Write API thật trên MySQL (`934567890`)**: **100% HTTP 200/201 OK**.
- **Flutter Widget Tests**: `reception_screens_test.dart` & `four_actor_ui_flow_test.dart` **PASSED** (kể cả màn hình hẹp 420px).
- **Laravel PHPUnit**: **30/30 tests passed (345 assertions)**.
- **Các lỗi đã phát hiện & sửa**:
  - Bổ sung `generateOtp`/`verifyOtp`, lưu `ly_do_kham`, sửa `nguoi_huy` integer, sửa trạng thái hoàn cọc `can_hoan_tien`, gửi `NotificationService` cho Bệnh nhân.
  - Sửa lỗi `checkIn()` ghi đè mất cờ `la_uu_tien` đã gắn trước đó.
  - Sửa `layout.blade.php` key `medicore_token` để polling thông báo hoạt động.
  - Bổ sung `GET /admin/giay-to-bhyt`, `POST /le-tan/giay-to-bhyt`, `POST /le-tan/benh-nhan/{id}/cap-tai-khoan`, `PATCH .../doi-lich`, `POST .../huy`.
  - Thiết kế lại form Tiếp nhận Cấp cứu (`_EmergencyIntakeDialog` & `le_tan.blade.php`) có sinh tồn, giường cấp cứu, hình thức đến và nhận dạng vô danh.

---

## 5. Đánh giá chuẩn bệnh viện lớn & Chức năng còn thiếu
- **Đánh giá**: Rất sát thực tế bệnh viện lớn (đủ cả luồng vãng lai, BHYT, cấp cứu vô danh có sinh tồn & giường, TV sảnh chờ, đổi/hủy lịch).
- **Điểm nhỏ còn có thể bổ sung**:
  - Chế độ TV Sảnh chờ & đọc loa ngay trong ứng dụng Flutter (hiện có trên Web Portal `le_tan.blade.php`).
  - Gộp hồ sơ bệnh nhân trùng lặp (Duplicate Merge) khi khách vãng lai tạo nhiều hồ sơ.

---

## 6. Kiểm tra đồng bộ với các actor khác
- **Với Bệnh nhân**: Đồng bộ lịch đặt quầy, TK App, BHYT, thông báo đổi/hủy lịch, điều kiện hoàn cọc.
- **Với Bác sĩ**: Đồng bộ hàng đợi, ưu tiên, `vang_mat` ↔ `den_tre`, sinh tồn & giường cấp cứu, vệ sinh giường sau xuất viện.
- **Với Admin**: Đồng bộ `audit_logs`, danh sách lịch khám, giường trống, hoàn cọc.
