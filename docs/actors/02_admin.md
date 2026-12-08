# Actor 02: Quản trị viên (`admin`)

## 1. Thông tin chung & Tài khoản Test
- **Vai trò (`VaiTro`)**: `admin`
- **Tài khoản demo**: `967287418` / `123456` (`admin@gmail.com`)
- **Nền tảng sử dụng**:
  - Web Portal: `/portal/admin` (`phongkham-api/resources/views/portal/pages/admin.blade.php`)
  - Flutter: `phongkhamfy/lib/views/admin/` (`admin_home_view.dart`, `mau_lich_tuan_ngay_le_view.dart`, `quan_ly_banner_view.dart`, `quan_ly_danh_gia_view.dart`, `quan_ly_phong_benh_view.dart`, `quan_ly_tu_van_view.dart`, ...) & `admin_medicore_panel.dart`
- **Trạng thái kiểm thử**: **ĐÃ KIỂM THỬ & NGHIỆM THU HOÀN TẤT**

---

## 2. Chức năng & Màn hình hiện có
| Nhóm chức năng | Màn hình Flutter / Portal | API chính |
| :--- | :--- | :--- |
| Dashboard KPI & Audit Log | `AdminHomeView`, `admin.blade.php` | `GET /admin/dashboard-stats`, `GET /admin/audit-logs` |
| Quản lý Khoa, Phòng khám, Ca, Dịch vụ | `AdminHomeView`, `admin.blade.php` | `/admin/khoa`, `/admin/phong-kham/*`, `/admin/ca-kham`, `/admin/dich-vu` |
| Quản lý Bác sĩ, Nhân viên & Lịch làm việc | `AdminHomeView`, `MauLichTuanVaNgayLeView` | `/admin/bac-si`, `/admin/lich-lam-viec`, `/admin/mau-lich-tuan`, `/admin/ngay-nghi-le` |
| Chính sách cọc & Giá trị tham chiếu CLS | `AdminHomeView` | `GET/PUT /chinh-sach-dat-lich` |
| Quản lý Phòng bệnh & Giường nội trú | `QuanLyPhongBenhView` | `/admin/phong-benh`, `/noi-tru/giuong-trong` |
| Quản lý Banner, Đánh giá & Tư vấn | `QuanLyBannerView`, `QuanLyDanhGiaView`, `QuanLyTuVanView` | `/admin/banners`, `/admin/danh-gia`, `/admin/tu-van` |
| Quản trị MediCore (Hoàn tiền, Gói khám, BHYT, Giao thuốc) | `admin_medicore_panel.dart` | Các endpoint quản trị MediCore |

---

## 3. Quy trình kịch bản kiểm thử từng trường hợp
1. **KPI & Audit Log**: Mở `AdminHomeView`, xác nhận số liệu thống kê tổng quan (`total_patients`, `total_doctors`, `today_appointments`, `revenue`) và lịch sử thao tác (`audit-logs`).
2. **Quản lý danh mục & Lịch tuần**: Tạo/sửa khoa, ca khám, phòng khám, bác sĩ; chuyển tab `Mẫu lịch tuần` ↔ `Ngày nghỉ lễ` kiểm tra cập nhật nhãn FAB và tạo lịch nghỉ lễ.
3. **Cấu hình Chính sách đặt lịch**: Thay đổi `yeu_cau_coc` / `so_tien_coc` và kiểm tra Bệnh nhân đọc lại qua `GET /chinh-sach-dat-lich`.
4. **Quản lý Banner, Phòng bệnh, Đánh giá, Tư vấn**: Render danh sách, ẩn/hiện đánh giá, phân công bác sĩ tư vấn, thêm/sửa phòng bệnh và banner.
5. **Kiểm tra phân quyền**: Đảm bảo `BenhNhan`, `checkin`, `bacsi` bị chặn `403` khi gọi `/admin/dashboard-stats`.

---

## 4. Kết quả kiểm thử thực tế & Lỗi đã sửa
- **Laravel PHPUnit**: **30/30 tests passed (345 assertions)** (gồm `FourActorIntegrationTest`).
- **Flutter Widget Tests**: `admin_screens_test.dart` & `four_actor_ui_flow_test.dart` **PASSED** (không lỗi tràn layout, `AdminHomeView` hiển thị KPI, `MauLichTuanVaNgayLeView` đổi FAB đúng tab, 4 màn quản lý CRUD render ổn định).

---

## 5. Đánh giá chuẩn bệnh viện lớn & Chức năng còn thiếu
- **Đánh giá**: Đáp ứng tốt vai trò điều hành tổng hợp của bệnh viện (từ nhân sự, lịch làm việc, chính sách tài chính đến kiểm duyệt nội dung & audit log).
- **Điểm có thể mở rộng thêm theo chuẩn bệnh viện lớn**:
  - Xuất báo cáo doanh thu / công suất giường / hiệu suất bác sĩ ra Excel/PDF theo khoảng ngày.
  - Quản lý phân quyền chi tiết (RBAC động) và nhật ký đăng nhập/khóa tài khoản trực quan hơn trên giao diện.

---

## 6. Kiểm tra đồng bộ với các actor khác
- **Với Bệnh nhân**: Chính sách cọc, bảng giá, banner, lịch làm việc, đánh giá & tư vấn đồng bộ trực tiếp.
- **Với Bác sĩ & Lễ tân**: Lịch làm việc, ca khám, phòng khám, giường bệnh do Admin tạo được Bác sĩ & Lễ tân sử dụng ngay; mọi thao tác quan trọng của Lễ tân/Bác sĩ đều ghi về `audit_logs` để Admin giám sát.
