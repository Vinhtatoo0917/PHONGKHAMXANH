# Actor 09: Dược sĩ (`duocsi`)

## 1. Thông tin chung & Tài khoản Test
- **Vai trò (`VaiTro`)**: `duocsi`
- **Tài khoản demo**: `922334455` / `123456` (`duocsi@gmail.com`)
- **Nền tảng sử dụng**:
  - Web Portal: `/portal/duoc-si` (`phongkham-api/resources/views/portal/pages/duoc_si.blade.php`)
  - Flutter: `phongkhamfy/lib/views/pharmacy/pharmacist_home_view.dart`
- **Trạng thái kiểm thử**: **ĐÃ SMOKE TEST API GET (4/5 HTTP 200, 1 LỖI 403 `/bacsi/thuoc`) & AUDIT CODE — CHƯA CHẠY WIDGET TEST RIÊNG**

---

## 2. Chức năng & Màn hình hiện có
| Nhóm chức năng | Màn hình / Thành phần | API chính |
| :--- | :--- | :--- |
| Cấp phát đơn ngoại trú (FEFO) | `PharmacistHomeView` (Tab 1), `duoc_si.blade.php` (`sec-ds-dispense`) | `GET /duoc/don-thuoc-cho`, `GET /duoc/don-thuoc/{id}/chi-tiet`, `POST /duoc/don-thuoc/{id}/phat-thuoc` |
| Duyệt xuất thuốc y lệnh nội trú | `duoc_si.blade.php` (`sec-ds-dispense`) | `GET /duoc/y-lenh-noi-tru`, `POST /duoc/y-lenh-noi-tru/{id}/duyet-xuat` |
| Nhập kho & Quản lý lô thuốc FEFO | `PharmacistHomeView` (Tab 2), `duoc_si.blade.php` (`sec-ds-import`, `sec-ds-batches`) | `GET /duoc/lo-thuoc`, `POST /duoc/nhap-kho` |
| Cảnh báo tồn kho & cận hạn | `PharmacistHomeView` (Tab 3), `duoc_si.blade.php` (`sec-dashboard`, `sec-ds-warn`) | `GET /duoc/canh-bao-ton-kho` |
| Chấm công & Phiếu lương | `StaffHrActionButton` | `/nhan-vien/cham-cong/*`, `/nhan-vien/phieu-luong` |

---

## 3. Quy trình kịch bản kiểm thử từng trường hợp
1. **Cấp phát đơn ngoại trú theo FEFO**: Bác sĩ kê đơn → Thu ngân thu tiền (`paid`) → Dược sĩ thấy trong `/duoc/don-thuoc-cho` → phát thuốc trừ lô hạn gần nhất trước (FEFO).
2. **Duyệt y lệnh thuốc nội trú**: Bác sĩ tạo y lệnh thuốc nội trú → Dược sĩ bấm `Duyệt xuất kho` (`da_xuat_kho`) → Y tá mới được bấm hoàn thành thực hiện y lệnh.
3. **Nhập lô mới & Cảnh báo cận hạn**: Tải danh mục thuốc để chọn nhập lô → kiểm tra cảnh báo tồn kho thấp và lô sắp hết hạn (<= 60/90 ngày).

---

## 4. Kết quả kiểm thử thực tế & Lỗi đã phát hiện
- **Smoke test GET API trên MySQL (`922334455`)**:
  - `GET /duoc/don-thuoc-cho`, `/duoc/lo-thuoc`, `/duoc/canh-bao-ton-kho`, `/duoc/y-lenh-noi-tru`: **HTTP 200 OK**.
  - **`GET /bacsi/thuoc`: HTTP 403 Forbidden** (lỗi thực tế!).
- **Các lỗi nghiêm trọng phát hiện**:
  1. **Dropdown chọn thuốc khi Nhập kho bị rỗng (`403`)**: Cả `duoc_si.blade.php` và `pharmacist_home_view.dart` đều gọi `GET /bacsi/thuoc` (chỉ mở cho `bacsi`), khiến Dược sĩ không tải được danh mục thuốc để nhập lô mới!
  2. **Sai tên trường `so_luong_con` trên `duoc_si.blade.php`**: Backend `lo_thuoc` trả về `so_don_vi_ton`, nhưng Web Portal đọc `b.so_luong_con` (luôn `undefined` → cảnh báo FEFO không hiện và cột tồn kho hiện `undefined`).
  3. **Flutter nhập kho lỗi im lặng**: `_openImportDialog` không hiện `SnackBar` báo lỗi khi API trả về thất bại.
  4. **Thiếu trên Flutter**: Chưa có màn duyệt y lệnh thuốc nội trú (`/duoc/y-lenh-noi-tru`).

---

## 5. Đánh giá chuẩn bệnh viện lớn & Chức năng còn thiếu
- **Chức năng còn thiếu thực tế**:
  - **Quản lý Giao thuốc tận nhà**: Bệnh nhân đã có màn `GiaoThuocView` (`POST /benhnhan/don-thuoc-giao-nhan`), nhưng Dược sĩ chưa có API/UI xem đơn giao, đóng gói & cập nhật trạng thái vận chuyển.
  - **Hủy lô hết hạn / Kiểm kê / Trả thuốc nhà cung cấp / Nhập trả thuốc nội trú**.
  - **Dược lâm sàng**: Cảnh báo tương tác thuốc / dị ứng thuốc và cấp phát một phần khi kho thiếu một mặt hàng.

---

## 6. Kiểm tra đồng bộ với các actor khác
- **Bác sĩ → Thu ngân → Dược sĩ**: Đơn ngoại trú cần Thu ngân thu tiền (`paid`) trước khi Dược sĩ phát (trừ tick xác nhận thủ công).
- **Bác sĩ → Dược sĩ → Y tá**: Y lệnh thuốc nội trú bắt buộc qua bước `duyet-xuat` của Dược sĩ trước khi Y tá thực hiện.
- **Bệnh nhân ↔ Dược sĩ**: Đang đứt gãy ở luồng **Giao thuốc tận nhà** (chưa có màn hình xử lý phía Dược sĩ).
