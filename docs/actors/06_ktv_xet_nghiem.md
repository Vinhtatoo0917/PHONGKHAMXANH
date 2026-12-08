# Actor 06: Kỹ thuật viên Xét nghiệm (`ktv_xn`)

## 1. Thông tin chung & Tài khoản Test
- **Vai trò (`VaiTro`)**: `ktv_xn`
- **Tài khoản demo**: `933445566` / `123456` (`ktvxn@gmail.com`)
- **Nền tảng sử dụng**:
  - Web Portal: `/portal/ktv-xn` (`phongkham-api/resources/views/portal/pages/ktv_xn.blade.php`)
  - Flutter: `phongkhamfy/lib/views/lab/lab_tech_home_view.dart` (`role: 'ktv_xn'`)
- **Trạng thái kiểm thử**: **ĐÃ SMOKE TEST API GET (3/3 HTTP 200) & AUDIT CODE — CHƯA CHẠY WIDGET TEST RIÊNG**

---

## 2. Chức năng & Màn hình hiện có
| Nhóm chức năng | Màn hình / Thành phần | API chính |
| :--- | :--- | :--- |
| Danh sách phiếu chỉ định XN | `LabTechHomeView`, `ktv_xn.blade.php` (`sec-dashboard`, `sec-xn-pending`) | `GET /can-lam-sang/danh-sach?loai=xn` |
| Nhập & Ký kết quả XN | `LabTechHomeView`, `ktv_xn.blade.php` (`sec-xn-input`) | `POST /can-lam-sang/xn/{maChiTietPhieu}/nhap-ket-qua` |
| Chấm công & Phiếu lương | `StaffHrActionButton` | `GET /nhan-vien/cham-cong/hom-nay`, `GET /nhan-vien/phieu-luong` |

---

## 3. Quy trình kịch bản kiểm thử từng trường hợp
1. **Nhận chỉ định từ Bác sĩ**: Bác sĩ tạo phiếu chỉ định XN (Thường / Khẩn / STAT) → KTV XN thấy trong `/can-lam-sang/danh-sach?loai=xn` sắp theo mức độ ưu tiên.
2. **Tiếp nhận mẫu (Flutter)**: Bấm nút `Tiếp nhận` trên `LabTechHomeView` (kiểm tra lỗi route `404`/`403` cần sửa).
3. **Nhập kết quả & Cảnh báo nguy hiểm**: Nhập `gia_tri_so`, đánh dấu `la_gia_tri_nguy_hiem = true` → kiểm tra gửi `thong_bao` (`critical_cls`) sang Bác sĩ và hiển thị trên `KetQuaClsView` của Bệnh nhân.

---

## 4. Kết quả kiểm thử thực tế & Lỗi đã phát hiện
- **Smoke test 3 GET API trên MySQL (`933445566`)**: **3/3 HTTP 200 OK**.
- **Lỗi nghiêm trọng phát hiện qua audit code**:
  1. **Nút `Tiếp nhận` trên Flutter bị hỏng (`404`/`403`)**: `LabTechHomeView._receiveSample` gọi `PATCH /phieu-chi-dinh/$maPhieu/tiep-nhan`, nhưng route thật là `/bacsi/phieu-chi-dinh/{maPhieu}/tiep-nhan` và chỉ cho `auth.token:bacsi` (`routes/web.php:388`). Web Portal `ktv_xn.blade.php` không có nút tiếp nhận mẫu.
  2. **Chỉ nhập được số (`gia_tri_so => required|numeric`)**: Các xét nghiệm định tính/chữ (nhóm máu, test nhanh, vi sinh, tổng phân tích nước tiểu) không nhập được giá trị chữ nếu không nhập số giả.
  3. **Thiếu guard loại dịch vụ**: `nhapKetQuaXn` không kiểm tra `dv.loai_dich_vu != 'cdha'`.

---

## 5. Đánh giá chuẩn bệnh viện lớn & Chức năng còn thiếu
- **Chức năng còn thiếu thực tế**:
  - Hỗ trợ kết quả định tính (text/enum: Âm tính / Dương tính / Nhóm máu).
  - Tự động đối chiếu khoảng tham chiếu (`gia_tri_tham_chieu`) để tự gợi ý cờ bất thường / giá trị nguy hiểm.
  - Quản lý mẫu bệnh phẩm (mã barcode ống mẫu, từ chối mẫu vỡ/hỏng yêu cầu lấy lại mẫu), lịch sử phiếu đã hoàn thành & kiểm chuẩn nội kiểm (QC).

---

## 6. Kiểm tra đồng bộ với các actor khác
- **Bác sĩ → KTV XN → Bác sĩ & Bệnh nhân**: Phiếu chỉ định từ Bác sĩ chảy về KTV XN; sau khi KTV XN ký kết quả sẽ gửi `thong_bao` sang Bác sĩ (và cảnh báo nguy hiểm để Bác sĩ ACK) đồng thời hiển thị lên Sổ khám/Kết quả CLS của Bệnh nhân.
- **Lỗ hổng đồng bộ hiện tại**: Nút `Tiếp nhận` mẫu của KTV trên Flutter đang gọi sai route/quyền của Bác sĩ.
