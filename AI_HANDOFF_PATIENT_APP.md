# AI Handoff Guide — Bệnh viện MediCore (`PHONGKHAMXANH`)

> **Mục đích file này**: Cung cấp đầy đủ ngữ cảnh kiến trúc, chuẩn giao diện, quy tắc chống xung đột nghiệp vụ đa actor, lưu ý lược đồ CSDL, tiến độ hiện tại và quy trình kiểm thử để bất kỳ AI Coding Agent nào có thể đọc và tiếp tục công việc ngay lập tức mà không bị lệch thiết kế hay phát sinh lỗi hồi quy.

---

## 1. Tổng quan Workspace & Môi trường chạy

- **Thư mục gốc**: `c:\Users\ADMIN\Documents\PHONGKHAMXANH`
- **Backend (Laravel API + MySQL `phongkham`)**: `c:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkham-api`
  - Khởi chạy local:
    ```powershell
    Set-Location "c:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkham-api"
    php artisan serve --host=127.0.0.1 --port=8000
    ```
  - Lưu ý: **Toàn bộ API routes nằm trong `phongkham-api/routes/web.php`** (không dùng `routes/api.php`).
- **Frontend (Flutter Patient App Web / Mobile)**: `c:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkhamfy`
  - Khởi chạy local (Web Server để test di động `430×900`):
    ```powershell
    Set-Location "c:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkhamfy"
    flutter run -d web-server --web-hostname 127.0.0.1 --web-port 8081
    ```
  - Khi đang chạy `flutter run`, gửi `R\n` vào stdin để Hot Restart nhanh (~3s).

### Tài khoản Demo (Mật khẩu mặc định: `123456`)
| SĐT đăng nhập | Họ tên | Mã BN / SKB | Dữ liệu mẫu sẵn có |
|---|---|---|---|
| `908000299` | Dương Hữu Huy | `BN#299` / `SKB-00299` | Hóa đơn (`#1124` chờ thanh toán, `#409`, `#216` đã trả), lượt khám hoàn tất (`#439`, `#232`), 2 đơn thuốc (`#409`, `#216`), nội trú đang điều trị (`#63`, Phòng Nhi khoa 402), lịch sử sinh hiệu, chat tư vấn (`#101`) |
| `908000008` | Võ Thùy Linh | `BN#8` / `SKB-00008` | 6 lượt khám, 2 phiếu kết quả CLS (`#897`) |

---

## 2. Chuẩn Giao diện Di động (BẮT BUỘC GIỮ ĐỒNG NHẤT)

Mọi màn hình trong `phongkhamfy/lib/views/patient/` phải tuân thủ thống nhất thiết kế flagship y khoa di động sau:

- **Khung di động căn giữa**:
  ```dart
  Scaffold(
    backgroundColor: const Color(0xFFF3F6FA),
    body: Center(
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 440),
        child: Column(...),
      ),
    ),
  )
  ```
- **Bảng màu chuẩn**:
  - Background nền: `#F3F6FA`
  - Header cong 3-stop gradient (`BorderRadius.vertical(bottom: Radius.circular(26))`):
    - `_brandDark = Color(0xFF072E54)`
    - `_brandBlue = Color(0xFF0A4D7C)`
    - `_brandTeal = Color(0xFF0E7C94)`
  - Chữ chính `_ink = Color(0xFF102A43)`, chữ phụ `_muted = Color(0xFF627D98)`
  - Trạng thái: Thành công/Đã thanh toán (`#0F766E` trên `#CCFBF1`), Chờ xử lý (`#B45309` trên `#FEF3C7`), Lỗi/Cảnh báo (`#DC2626` trên `#FEE2E2`), Thông tin (`#1D4ED8` trên `#DBEAFE`)
- **Nguyên tắc UX di động**:
  - Dùng `showModalBottomSheet` (căn giữa `maxWidth: 440`, bo góc trên `24`) thay cho `AlertDialog` chật hẹp khi có form nhiều trường.
  - **QUAN TRỌNG (Tránh crash Flutter Web/Mobile)**: Khi tạo `TextEditingController` cục bộ bên trong hàm mở `showModalBottomSheet`, **KHÔNG gọi `.dispose()` ngay lập tức sau `await showModalBottomSheet(...)`** (vì animation đóng sheet ~200ms vẫn đang rebuild `TextField`). Luôn giải phóng trễ:
    ```dart
    Future<void>.delayed(const Duration(milliseconds: 500), () {
      ctrl.dispose();
    });
    ```
  - Phong cách y khoa nghiêm túc, rõ ràng, dễ chạm trên điện thoại, **không gắn nhãn AI màu mè không cần thiết**.
  - Lưu ý icon: `Icons.stethoscope_rounded` **không tồn tại** trong phiên bản Flutter này — dùng `Icons.medical_services_rounded` / `Icons.medical_services_outlined`.

---

## 3. Lưu ý CSDL & Chống xung đột đa Actor (CRITICAL)

### Lược đồ bảng hay nhầm tên cột (đã kiểm chứng thực tế trên MySQL `phongkham`)
- `benhnhan`: `MaBenhNhan`, `MaTaiKhoan`, `ho`, `ten`, `ngaysinh`, `gioitinh`, `cccd`, `sdt_lien_he`, `diachi`, `BHYT`, `quan_he`, `la_mac_dinh`, `ngay_go_lien_ket`, `deleted_at`. (Cột `diachi` và `sdt_lien_he` viết thường!).
- `nhanvienthungan`: **KHÔNG có bảng `nhanvien`**! Bảng thu ngân là `nhanvienthungan` (`MaThuNgan`, `Ho`, `Ten`, `SDT`, `Email`).
- `donthuoc`: cột trạng thái là **`trang_thai`** (snake_case, giá trị `da_ky`, `cho_phat`, `da_phat`), KHÔNG phải `TrangThai`.
- `ct_hoadon`: cột `duoc_bhyt_chi_tra` là **`TINYINT(1) NOT NULL`** — luôn phải truyền giá trị (`0` hoặc `1`) khi insert!
- `hoadon`: có các trường `MaLichKham`, `MaNhapVien`, `LoaiHoaDon`, `TongTien`, `GiamBHYT`, `da_coc`, `SoTienPhaiTra`, `tuyen_kcb`, `he_so_tuyen`, `da_quyet_toan_bhyt`, `TrangThai` (`paid`, `unpaid`, `pending`, `thanh_toan_1_phan`, `can_hoan_tien`, `cancelled`, `da_huy`, `da_hoan_tien`).
- `y_lenh`: bảng y lệnh nội trú là `y_lenh` (KHÔNG phải `y_lenh_noi_tru`).

### Quy tắc đồng bộ không xung đột với các Actor khác
1. **Lễ tân & BHYT**:
   - Hồ sơ bệnh nhân đã có `cccd` → **khóa** `ho`, `ten`, `ngaysinh`, `gioitinh`, `cccd` ở phía bệnh nhân; chỉ Lễ tân mới được sửa định danh.
   - Gỡ liên kết hồ sơ người thân chỉ cập nhật `ngay_go_lien_ket = now()` (không xóa mềm `deleted_at`), và **chặn gỡ** nếu hồ sơ đang nằm viện nội trú hoặc đang trong phiên khám (`checked_in`, `dang_kham`, `in_progress`, `waiting_lab`).
2. **Thu ngân & Thanh toán (`hoadon` / `thanhtoan` / `VNPay`)**:
   - Luôn đọc số tiền còn lại từ DB (`max(0, SoTienPhaiTra - completedPaid)`), không tin số tiền client gửi.
   - Chặn tạo link VNPay nếu hóa đơn đã `paid`, `can_hoan_tien`, `cancelled`, `da_huy`, `da_hoan_tien`, hoặc là cọc của lịch khám đã hủy.
   - Mọi thao tác tạo/hủy/chốt thanh toán đều bọc `DB::transaction` + `lockForUpdate()`.
3. **Bác sĩ**:
   - Đặt/hủy Video Call khóa `lockForUpdate()`, kiểm tra trùng khung giờ trên cả Bác sĩ lẫn Bệnh nhân, và gửi thông báo qua `NotificationService::send`.
   - Không cho hủy lịch Video Call khi đang diễn ra (`dang_goi`, `dang_kham`) hoặc đã `hoan_thanh`.
4. **Dược sĩ**:
   - Trong Giao thuốc tận nhà (`don_giao_thuoc`), **chặn chỉnh sửa** nếu đơn đã cấp phát (`da_phat` / `da_cap_phat`) hoặc Dược sĩ đã chuyển sang `dang_soan`, `san_sang_tai_quay`, `dang_giao`, `da_nhan`.

---

## 4. Tiến độ các màn hình Patient App

### A. Đã hoàn thành & Kiểm thử trực tiếp 100% (`0` lỗi console, `0` lỗi API)
| # | Chức năng | Frontend (`phongkhamfy/lib/views/...`) | Backend liên quan |
|---|---|---|---|
| 1 | Trang chủ Bệnh nhân & Banner | `home/home_view.dart` | `BannerController.php` |
| 2 | Đặt lịch khám 4 bước | `patient/dat_lich_kham_view.dart` | `benhnhan/LichKhamController.php`, `LichKham.php` |
| 3 | Lịch khám của tôi (Đổi/Hủy lịch) | `patient/lich_kham_cua_toi_view.dart` | `PatientJourneyController.php`, `ChinhSachVaTaiKhamController.php` |
| 4 | Số thứ tự trực tiếp | `patient/live_queue_view.dart` | `PatientHospitalFeaturesController::myLiveQueue` |
| 5 | Gói khám sức khỏe | `patient/goi_kham_view.dart` | `PatientHospitalFeaturesController` (package methods) |
| 6 | Bảng giá dịch vụ & Ước tính BHYT | `patient/bang_gia_dich_vu_view.dart` | `PatientExtrasController::bangGiaDichVu` |
| 7 | Kết quả Cận lâm sàng | `patient/ket_qua_cls_view.dart` | `PatientExtrasController::ketQuaCls` |
| 8 | Sổ khám bệnh & Chi tiết lần khám | `patient/so_kham_benh_view.dart`, `patient/ket_qua_kham_chi_tiet_view.dart` | `PatientExtrasController::ketQuaKhamDetail` |
| 9 | Nội trú của tôi | `patient/noi_tru_cua_toi_view.dart` | `PatientJourneyController::myInpatientStays` |
| 10 | Nhắc uống thuốc | `patient/nhac_uong_thuoc_view.dart` | `PatientExtrasController::nhacUongThuoc` |
| 11 | Biểu đồ sức khỏe | `patient/bieu_do_suc_khoe_view.dart` | `PatientHospitalFeaturesController::healthTrends` |
| 12 | Xuất tài liệu PDF | `patient/xuat_tai_lieu_pdf_view.dart` | `PatientHospitalFeaturesController::exportPrintableDocument` |
| 13 | Hóa đơn của tôi & Thanh toán VNPay | `patient/hoa_don_cua_toi_view.dart`, `patient/vnpay_payment_view.dart` | `LichKhamController::getMyInvoices`, `cashier/VNPayController.php` |
| 14 | Hoàn tiền & Tạm ứng nội trú | `patient/hoan_tien_tam_ung_view.dart` | `PatientHospitalFeaturesController` (`refund*`, `inpatientAdvance*`) |
| 15 | Giao thuốc tận nhà | `patient/giao_thuoc_view.dart` | `PatientHospitalFeaturesController` (`pharmacyDeliver*`) |
| 16 | Hỏi Bác sĩ (Chat tư vấn) | `patient/tu_van_bac_si_view.dart` | `PatientExtrasController` (`tuVan*`) |
| 17 | Khám Video Call từ xa | `patient/video_call_kham_view.dart` | `PatientHospitalFeaturesController` (`videoCall*`) |
| 18 | Tra triệu chứng (Phiếu triệu chứng nhanh) | `patient/ai_tu_van_view.dart` | `AiTriageController.php` |
| 19 | Đánh giá sau khám | `patient/danh_gia_kham_view.dart` | `PatientExtrasController` (`danhGia*`) |
| 20 | Hồ sơ người thân | `patient/ho_so_nguoi_than_view.dart` | `benhnhan/ProfileController.php` |

### B. Các màn hình Patient App CÒN LẠI cần làm tiếp
1. **Thẻ BHYT & Giấy tờ cá nhân**:
   - Frontend: `phongkhamfy/lib/views/patient/bhyt_giay_to_view.dart`
   - Backend: `PatientHospitalFeaturesController.php` (các route `/benhnhan/bhyt-giay-to*` trong `routes/web.php`)
   - Lưu ý nghiệp vụ: Chặn sửa/xóa giấy tờ đã được Lễ tân/Thu ngân xác minh (`da_duyet` / `verified`), hỗ trợ chọn hồ sơ người thân, xem ảnh phóng to (`InteractiveViewer`) và trạng thái duyệt rõ ràng.
2. **Chỉnh sửa thông tin cá nhân**:
   - Frontend: `phongkhamfy/lib/views/patient/edit_profile_view.dart`
   - Backend: `benhnhan/ProfileController::show` & `update`
   - Lưu ý nghiệp vụ: Tôn trọng khóa định danh khi đã có CCCD (chỉ cho sửa email, địa chỉ, BHYT; khóa Họ tên, Ngày sinh, Giới tính, CCCD kèm giải thích rõ ràng).
3. **Đổi mật khẩu**:
   - Frontend: `phongkhamfy/lib/views/patient/change_password_view.dart`
   - Backend: `benhnhan/ProfileController::changePassword` (`POST /change-password`)
   - Lưu ý nghiệp vụ: Hiển thị rõ yêu cầu mật khẩu, xử lý khóa tạm 15 phút khi sai 5 lần (`HTTP 429`), và tự đăng xuất về màn hình Đăng nhập khi backend trả `require_relogin: true`.
4. *(Kiểm tra thêm nếu user yêu cầu)*:
   - `phongkhamfy/lib/views/patient/patient_mobile_hub_view.dart` (kiểm tra còn dùng ở đâu không).
   - Luồng Đăng nhập / Đăng ký / Quên mật khẩu (`phongkhamfy/lib/views/auth/`).

---

## 5. Quy trình chuẩn khi làm lại mỗi chức năng

1. **Đọc trước khi sửa**: Đọc file Dart cũ + Controller PHP + kiểm tra `DESCRIBE <bảng>` trong MySQL bằng `php artisan tinker --execute="..."` để không bao giờ đoán tên cột.
2. **Nâng cấp Backend trước**: Thêm đầy đủ trường, loại bỏ N+1 query, thêm `DB::transaction` + `lockForUpdate()` và kiểm tra xung đột đa actor → chạy `php -l <file.php>`.
3. **Viết lại Frontend**: Áp dụng chuẩn giao diện Mục 2 → chạy `flutter analyze <file.dart>` (0 error, 0 warning; bỏ qua duy nhất info `material.dart` của Flutter 3.47).
4. **Hot Restart & Kiểm thử trực tiếp trên trình duyệt (`430×900`)**:
   - Gửi `R\n` tới tiến trình `flutter run`.
   - Mở `http://127.0.0.1:8081` ở kích thước di động `430×900`, đăng nhập `908000299` / `123456`.
   - Kiểm tra đầy đủ luồng đọc/tạo/sửa/hủy, đảm bảo **`0` lỗi console** và **`0` lỗi HTTP >= 400**.
   - Chụp và xem lại ảnh chụp màn hình để kiểm duyệt bố cục trước khi báo hoàn thành cho người dùng.
