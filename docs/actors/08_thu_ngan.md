# Actor 08: Thu ngân / Kế toán (`thungan`)

## 1. Thông tin chung & Tài khoản Test
- **Vai trò (`VaiTro`)**: `thungan`
- **Tài khoản demo**: `945678901` / `123456` (`thungan@gmail.com`)
- **Nền tảng sử dụng**:
  - Web Portal: `/portal/thu-ngan` (`phongkham-api/resources/views/portal/pages/thu_ngan.blade.php`)
  - Flutter: `phongkhamfy/lib/views/cashier/` (`cashier_home_view.dart`, `bhyt_xml_view.dart`, `xu_ly_thanh_toan_view.dart`)
- **Trạng thái kiểm thử**: **ĐÃ SMOKE TEST API GET (8/8 HTTP 200) & AUDIT CODE — CHƯA CHẠY WIDGET TEST RIÊNG CHO CASHIER**

---

## 2. Chức năng & Màn hình hiện có
| Nhóm chức năng | Màn hình / Thành phần | API chính |
| :--- | :--- | :--- |
| Dashboard & Thống kê thu ngân | `CashierHomeView`, `thu_ngan.blade.php` (`sec-dashboard`) | `GET /cashier/today-statistics`, `GET /cashier/all-invoices` |
| Thu tiền hóa đơn & In biên lai | `CashierHomeView`, `XuLyThanhToanView`, `thu_ngan.blade.php` | `GET /cashier/unpaid-invoices`, `GET /cashier/invoices/{id}/chi-tiet`, `POST /cashier/invoices/{id}/mark-paid` |
| Kiểm tra BHYT, Áp BHYT & Xuất XML | `BhytXmlView`, `thu_ngan.blade.php` (`sec-tn-bhyt`, `sec-tn-xml`) | `POST /bhyt/kiem-tra-the`, `POST /cashier/invoices/{id}/ap-dung-bhyt`, `GET /cashier/bhyt/quyet-toan-xml` |
| Tạm ứng & Quyết toán nội trú | `thu_ngan.blade.php` (`sec-tn-inpatient`), `CashierHomeView` (tạm ứng nhanh) | `GET /noi-tru/bang-ke-tam-ung`, `POST /noi-tru/{id}/tam-ung`, `POST /noi-tru/{id}/quyet-toan` |
| Kế toán duyệt chi trả bảng lương | `thu_ngan.blade.php` (`sec-tn-payroll`) | `GET /cashier/luong/bang-luong`, `PATCH /cashier/luong/bang-luong/{id}/trang-thai`, `GET /cashier/luong/cau-hinh` |

---

## 3. Quy trình kịch bản kiểm thử từng trường hợp
1. **Thu tiền ngoại trú (RULE-08)**: Bác sĩ chưa ký hồ sơ (`ketluankham.ky_luc` null) → Thu ngân bấm thu tiền bị chặn `422`; sau khi Bác sĩ ký → Thu ngân thu tiền mặt/chuyển khoản thành công, cập nhật `lichkham.TrangThaiThanhToan = 'paid'`.
2. **Áp dụng BHYT & Xuất XML**: Kiểm tra thẻ 15 ký tự, áp đúng tuyến/trái tuyến vào hóa đơn, xuất XML tháng.
3. **Tạm ứng & Quyết toán nội trú**: Thu nhiều đợt tạm ứng, quyết toán khi xuất viện.
4. **Duyệt chi trả lương**: Admin gửi bảng lương (`cho_ketoan_duyet`) → Thu ngân/Kế toán duyệt (`da_duyet`) hoặc chi trả (`da_chi_tra`).

---

## 4. Kết quả kiểm thử thực tế & Lỗi đã phát hiện
- **Smoke test 8 GET API trên MySQL (`945678901`)**: **8/8 HTTP 200 OK**.
- **Các lỗi nghiêm trọng phát hiện qua audit code**:
  1. **Lỗi 422 khi thu chuyển khoản/VNPay trên Web Portal**: `thu_ngan.blade.php` gửi `payment_method = 'bank_transfer'` hoặc `'vnpay'`, trong khi `HoaDonController::markInvoicePaid` chỉ chấp nhận `'in:bank,cash'`.
  2. **Dashboard Doanh thu Web luôn hiển thị `0 đ`**: `thu_ngan.blade.php` đọc `st.paid_count ?? st.tong_hoa_don_da_thanh_toan` và `st.total_revenue ?? st.tong_doanh_thu`, nhưng `getTodayStatistics` trả `{ total_pending, total_paid, total_amount }` (và `total_amount` lại cộng cả hóa đơn `pending`!).
  3. **Nút `Chi tiết` trên Flutter `CashierHomeView` mở sai màn hình**: Đẩy sang `XuLyThanhToanView()` (danh sách hóa đơn chưa thu) thay vì màn chi tiết từng dòng hóa đơn (`/cashier/invoices/{id}/chi-tiet`).
  4. **Lệch tính năng Mobile/Web**: Flutter thiếu màn Quyết toán nội trú và Duyệt lương.

---

## 5. Đánh giá chuẩn bệnh viện lớn & Chức năng còn thiếu
- **Chức năng còn thiếu thực tế**:
  - **Duyệt & Chi hoàn tiền (`yeu_cau_hoan_tien`)**: Bệnh nhân gửi yêu cầu hoàn cọc (`POST /benhnhan/hoan-tien`), nhưng Thu ngân chưa có màn hình duyệt/chi hoàn tiền.
  - **Xem/Duyệt chứng từ BHYT**: `/admin/giay-to-bhyt` đang chặn `thungan`.
  - **Chốt ca thu ngân lưu DB (Shift Handover / Cash Reconciliation)**, hủy/điều chỉnh hóa đơn (Void/Refund receipt) và chuẩn hóa XML1/XML2/XML3 theo QĐ 130.

---

## 6. Kiểm tra đồng bộ với các actor khác
- **Bác sĩ → Thu ngân**: Khóa thu tiền ngoại trú cho tới khi Bác sĩ ký hồ sơ (RULE-08); y lệnh & xuất viện nội trú đẩy sang bảng kê tạm ứng.
- **Thu ngân → Dược sĩ**: Hóa đơn `paid` mở khóa cho Dược sĩ phát thuốc ngoại trú.
- **Thu ngân → Bệnh nhân / Lễ tân**: Thanh toán cọc chuyển lịch `pending` → `confirmed`; thanh toán viện phí mở xuất PDF không còn nút VietQR.
- **Admin → Thu ngân**: Duyệt/chi trả bảng lương nhân viên.
