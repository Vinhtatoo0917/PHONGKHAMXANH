# Actor 05: Y tá / Điều dưỡng (`yta`)

## 1. Thông tin chung & Tài khoản Test
- **Vai trò (`VaiTro`)**: `yta`
- **Tài khoản demo**: `911223344` / `123456` (`yta@gmail.com`)
- **Nền tảng sử dụng**:
  - Web Portal: `/portal/y-ta` (`phongkham-api/resources/views/portal/pages/y_ta.blade.php`)
  - Flutter: `phongkhamfy/lib/views/nurse/nurse_home_view.dart` & `hospital_modules.dart`
- **Trạng thái kiểm thử**: **ĐÃ SMOKE TEST API GET (8/8 HTTP 200) & AUDIT CODE — CHƯA CHẠY WIDGET TEST RIÊNG CHO NURSE**

---

## 2. Chức năng & Màn hình hiện có
| Nhóm chức năng | Màn hình / Thành phần | API chính |
| :--- | :--- | :--- |
| Hàng đợi đo sinh hiệu | `NurseHomeView` (Tab 1), `y_ta.blade.php` (`sec-yt-wait`, `sec-yt-vitals`) | `GET /yta/danh-sach-cho`, `POST /yta/sinh-hieu`, `GET /lich-kham/{id}/sinh-hieu` |
| Y lệnh điều dưỡng nội trú | `y_ta.blade.php` (`sec-yt-orders`) | `GET /yta/y-lenh-noi-tru`, `POST /yta/y-lenh/{id}/thuc-hien` |
| Nội trú & Theo dõi điều dưỡng | `InpatientPanel` (Tab 2 Flutter) | `GET /noi-tru/danh-sach`, `GET /noi-tru/giuong-trong`, `POST /noi-tru/{id}/theo-doi`, `GET /noi-tru/{id}/nhat-ky`, `GET /noi-tru/lich-truc` |
| Vệ sinh giường (`bao_tri` → `trong`) | `y_ta.blade.php` (`sec-yt-bed`), `InpatientPanel` | `POST /noi-tru/giuong/{maGiuong}/hoan-tat-ve-sinh` |
| Tiếp nhận Cấp cứu Triage | `EmergencyPanel` (Tab 3 Flutter) | `GET /cap-cuu/danh-sach`, `POST /cap-cuu/tiep-nhan` |
| Chấm công & Phiếu lương | `StaffHrActionButton` (`staff_hr_sheet.dart`) | `/nhan-vien/cham-cong/*`, `/nhan-vien/phieu-luong` |

---

## 3. Quy trình kịch bản kiểm thử từng trường hợp
1. **Đo sinh hiệu trước khám**: Lễ tân check-in bệnh nhân → Y tá thấy trong `/yta/danh-sach-cho` → nhập `nhiet_do`, `spo2`, `huyet_ap_tam_thu/truong`, `nhip_tim`, `nhip_tho`, `can_nang`, `chieu_cao` → Bác sĩ mở `/bacsi/lich-kham` thấy đủ chỉ số sinh hiệu và cảnh báo bất thường.
2. **Thực hiện Y lệnh nội trú**: Bác sĩ tạo y lệnh thuốc → Dược sĩ duyệt xuất kho (`da_xuat_kho`) → Y tá bấm thực hiện (`POST /yta/y-lenh/{id}/thuc-hien`) → kiểm tra chặn `422` nếu Dược sĩ chưa xuất kho, và kiểm tra gửi thông báo ngược cho Bác sĩ khi hoàn tất.
3. **Theo dõi điều dưỡng & Cấp cứu Triage**: Ghi nhật ký `/noi-tru/{id}/theo-doi`, tiếp nhận cấp cứu vô danh có sinh tồn & xếp giường cấp cứu.
4. **Vệ sinh giường**: Bác sĩ cho xuất viện (`bao_tri`) → Y tá xác nhận sạch (`trong`).

---

## 4. Kết quả kiểm thử thực tế & Lỗi đã phát hiện
- **Smoke test 8 GET API trên MySQL (`911223344`)**: **8/8 HTTP 200 OK** (đã sửa lỗi SQL `gb.SoGiuong` ở `CapCuuController::index()` gây HTTP 500 trên `/cap-cuu/danh-sach`).
- **Các lỗi còn tồn tại phát hiện qua audit code**:
  1. **Lệch tính năng giữa Web và Flutter**: Web `y_ta.blade.php` thiếu Cấp cứu (`/cap-cuu/*`), danh sách/theo dõi nội trú (`/noi-tru/danh-sach`, `/theo-doi`), lịch trực và thiếu 4 trường sinh hiệu (`nhip_tim`, `nhip_tho`, `diem_dau`, `ly_do_kham`); ngược lại Flutter `NurseHomeView` thiếu màn hình **Y lệnh nội trú (`/yta/y-lenh-noi-tru`)** và **Lịch trực (`/noi-tru/lich-truc`)**.
  2. **`NoiTruController::markBedReady` không kiểm tra trạng thái hiện tại**: Cho phép chuyển bất kỳ giường nào (kể cả `co_benh_nhan`) thành `trong`.
  3. **`NoiTruController::addMonitoringNote` ghi `MaBacSi = 0` khi `yta` gọi**: Chưa lưu `MaTaiKhoan` của điều dưỡng ghi nhật ký.

---

## 5. Đánh giá chuẩn bệnh viện lớn & Chức năng còn thiếu
- **Chức năng còn thiếu thực tế**:
  - Bảng theo dõi sinh hiệu theo chuỗi thời gian (Vital Signs Trend) thay vì ghi đè 1 dòng cho mỗi lịch khám.
  - Chuyển giường nội trú (`chuyen-giuong`) và danh sách giường đang chờ vệ sinh (`bao_tri`) trực quan thay vì nhập tay `MaGiuong`.
  - Bàn giao ca trực điều dưỡng (Shift Handover).

---

## 6. Kiểm tra đồng bộ với các actor khác
- **Lễ tân → Y tá → Bác sĩ**: Đồng bộ check-in → sinh hiệu → khám bệnh.
- **Bác sĩ ↔ Dược sĩ ↔ Y tá**: Y lệnh thuốc nội trú bị khóa cho đến khi Dược sĩ duyệt xuất kho FEFO; khi Y tá hoàn thành sẽ báo về Bác sĩ.
- **Bác sĩ ↔ Y tá ↔ Lễ tân**: Xuất viện → vệ sinh giường → phân giường mới.
