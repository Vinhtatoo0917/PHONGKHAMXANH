# Quy trình Kiểm thử & Ma trận Đồng bộ 9 Actor — Bệnh viện MediCore

Thư mục này chứa bộ tài liệu quy trình kiểm thử, phân tích nghiệp vụ thực tế, đánh giá lỗ hổng và kiểm tra đồng bộ cho từng actor trong hệ thống (`phongkham-api` + `phongkhamfy`).

## 1. Tổng hợp trạng thái 9 Actor

| STT | Actor | `VaiTro` | Tài khoản Test (`sdt` / MK `123456`) | Trạng thái Kiểm thử | Tài liệu chi tiết |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | Bệnh nhân | `BenhNhan` | `363455205` | **Đã kiểm thử & nghiệm thu** (25/25 API 200, 16/16 Flutter tests) | [01_benh_nhan.md](file:///C:/Users/ADMIN/Documents/PHONGKHAMXANH/docs/actors/01_benh_nhan.md) |
| 2 | Quản trị viên | `admin` | `967287418` | **Đã kiểm thử & nghiệm thu** (PHPUnit + Flutter tests PASS) | [02_admin.md](file:///C:/Users/ADMIN/Documents/PHONGKHAMXANH/docs/actors/02_admin.md) |
| 3 | Bác sĩ | `bacsi` | `363455203` | **Đã kiểm thử & nghiệm thu** (25/25 API 200, Flutter tests PASS) | [03_bac_si.md](file:///C:/Users/ADMIN/Documents/PHONGKHAMXANH/docs/actors/03_bac_si.md) |
| 4 | Lễ tân / Check-in | `checkin` | `934567890` | **Đã kiểm thử & nghiệm thu** (9/9 GET + 12/12 Write API, Flutter tests PASS) | [04_le_tan.md](file:///C:/Users/ADMIN/Documents/PHONGKHAMXANH/docs/actors/04_le_tan.md) |
| 5 | Y tá / Điều dưỡng | `yta` | `911223344` | Đã smoke test 8/8 GET API + audit code (cần đồng bộ Web/Flutter & test riêng) | [05_y_ta.md](file:///C:/Users/ADMIN/Documents/PHONGKHAMXANH/docs/actors/05_y_ta.md) |
| 6 | KTV Xét nghiệm | `ktv_xn` | `933445566` | Đã smoke test 3/3 GET API + audit code (phát hiện lỗi nút `Tiếp nhận` 403/404) | [06_ktv_xet_nghiem.md](file:///C:/Users/ADMIN/Documents/PHONGKHAMXANH/docs/actors/06_ktv_xet_nghiem.md) |
| 7 | KTV CĐHA | `ktv_cdha` | `944556677` | Đã smoke test 3/3 GET API + audit code (lỗi nút `Tiếp nhận` & thiếu upload file thật) | [07_ktv_cdha.md](file:///C:/Users/ADMIN/Documents/PHONGKHAMXANH/docs/actors/07_ktv_cdha.md) |
| 8 | Thu ngân / Kế toán | `thungan` | `945678901` | Đã smoke test 8/8 GET API + audit code (lỗi `bank_transfer` 422 & KPI Web `0 đ`) | [08_thu_ngan.md](file:///C:/Users/ADMIN/Documents/PHONGKHAMXANH/docs/actors/08_thu_ngan.md) |
| 9 | Dược sĩ | `duocsi` | `922334455` | Đã smoke test GET API + audit code (lỗi `GET /bacsi/thuoc` 403 & sai field `so_luong_con`) | [09_duoc_si.md](file:///C:/Users/ADMIN/Documents/PHONGKHAMXANH/docs/actors/09_duoc_si.md) |

---

## 2. Ma trận Kiểm tra Đồng bộ Liên Actor

| Luồng nghiệp vụ liên kết | Chuỗi Actor | Trạng thái đồng bộ hiện tại |
| :--- | :--- | :--- |
| Đặt lịch, Cọc, Đổi/Hủy lịch & Hoàn cọc | `admin` → `BenhNhan` ↔ `checkin` | **Ổn định** (đã kiểm thử End-to-End bằng `FourActorIntegrationTest` & `four_actor_ui_flow_test.dart`) |
| Check-in, Ưu tiên, Hàng đợi & `vang_mat` | `checkin` ↔ `bacsi` | **Ổn định** (đã sửa lỗi `checkIn` ghi đè `la_uu_tien`) |
| Hồ sơ BHYT (Nộp → Kiểm tra → Duyệt) | `BenhNhan` ↔ `checkin` | **Ổn định** (đã đồng bộ `benhnhan.BHYT` + thông báo) |
| Tiếp nhận Cấp cứu Triage & Xếp giường | `checkin`/`yta` → `bacsi` → `checkin`/`yta` | **Ổn định** (đã thêm sinh tồn + giường cấp cứu + sửa lỗi SQL `gb.SoGiuong`) |
| Đo sinh hiệu trước khám | `checkin` → `yta` → `bacsi` | **API chạy ổn**, cần đồng bộ thêm form Web `y_ta.blade.php` |
| Chỉ định CLS & Trả kết quả | `bacsi` ↔ `ktv_xn`/`ktv_cdha` → `BenhNhan` | **Cần sửa** nút `Tiếp nhận` trên Flutter (`403/404`), hỗ trợ kết quả chữ & upload file CĐHA |
| Kê đơn, Thu tiền & Cấp phát thuốc | `bacsi` → `thungan` → `duocsi` → `yta` | **Cần sửa** `bank_transfer` (`422`) & KPI của `thungan`; sửa `/bacsi/thuoc` (`403`) & `so_luong_con` của `duocsi`; bổ sung luồng **Giao thuốc tận nhà** & **Duyệt hoàn tiền** |

---

## 3. Lệnh chạy toàn bộ bộ kiểm thử tự động hiện có
- **Backend Laravel PHPUnit (MySQL `phongkham` — 30/30 tests, 345 assertions)**:
  ```powershell
  cd C:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkham-api
  $env:DB_CONNECTION="mysql"; $env:DB_DATABASE="phongkham"; php artisan test
  ```
- **Flutter Widget & Integration Tests (25/25 tests)**:
  ```powershell
  cd C:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkhamfy
  flutter test
  ```
