# Actor 07: Kỹ thuật viên Chẩn đoán hình ảnh (`ktv_cdha`)

## 1. Thông tin chung & Tài khoản Test
- **Vai trò (`VaiTro`)**: `ktv_cdha`
- **Tài khoản demo**: `944556677` / `123456` (`ktvcdha@gmail.com`)
- **Nền tảng sử dụng**:
  - Web Portal: `/portal/ktv-cdha` (`phongkham-api/resources/views/portal/pages/ktv_cdha.blade.php`)
  - Flutter: `phongkhamfy/lib/views/lab/lab_tech_home_view.dart` (`role: 'ktv_cdha'`)
- **Trạng thái kiểm thử**: **ĐÃ SMOKE TEST API GET (3/3 HTTP 200) & AUDIT CODE — CHƯA CHẠY WIDGET TEST RIÊNG**

---

## 2. Chức năng & Màn hình hiện có
| Nhóm chức năng | Màn hình / Thành phần | API chính |
| :--- | :--- | :--- |
| Danh sách chỉ định CĐHA | `LabTechHomeView`, `ktv_cdha.blade.php` (`sec-dashboard`, `sec-cd-pending`) | `GET /can-lam-sang/danh-sach?loai=cdha` |
| Tải kết quả & Mô tả hình ảnh | `LabTechHomeView`, `ktv_cdha.blade.php` (`sec-cd-upload`) | `POST /can-lam-sang/cdha/{maChiTietPhieu}/upload-ket-qua` |
| Chấm công & Phiếu lương | `StaffHrActionButton` | `GET /nhan-vien/cham-cong/hom-nay`, `GET /nhan-vien/phieu-luong` |

---

## 3. Quy trình kịch bản kiểm thử từng trường hợp
1. **Nhận chỉ định CĐHA từ Bác sĩ**: Bác sĩ chỉ định Siêu âm/X-quang/CT → KTV CĐHA thấy trong `/can-lam-sang/danh-sach?loai=cdha`.
2. **Upload kết quả & chuyển Bác sĩ đọc phim**: KTV CĐHA nhập `file_ket_qua` + `mo_ta_cdha` (`POST /can-lam-sang/cdha/{id}/upload-ket-qua`) → trạng thái chuyển `processing` / `nhap` để Bác sĩ ký đọc phim (`POST /can-lam-sang/cdha/{id}/ky-doc-phim`).
3. **Bệnh nhân xem kết quả**: Sau khi Bác sĩ ký đọc phim, Bệnh nhân xem được trong `KetQuaClsView`.

---

## 4. Kết quả kiểm thử thực tế & Lỗi đã phát hiện
- **Smoke test 3 GET API trên MySQL (`944556677`)**: **3/3 HTTP 200 OK**.
- **Các lỗi còn tồn tại phát hiện qua audit code**:
  1. **Lỗi nút `Tiếp nhận` trên Flutter (`404`/`403`)**: Giống `ktv_xn`, gọi nhầm `PATCH /phieu-chi-dinh/$maPhieu/tiep-nhan`.
  2. **Chưa có upload file ảnh/DICOM thật**: `uploadCdha` chỉ nhận chuỗi `file_ket_qua` (`string|max:255`), chưa có multipart file upload trên cả Web lẫn Flutter.
  3. **Ca đã upload vẫn nằm lẫn trong hàng chờ & không báo Bác sĩ**: `uploadCdha` đặt `TrangThai = 'processing'`, nên `danhSachCho` (`TrangThai != 'completed'`) tiếp tục trả lại ca đã upload mà `ktv_cdha.blade.php` không hiện badge trạng thái; đồng thời không gửi `thong_bao` sang Bác sĩ biết phim đã sẵn sàng đọc (`cho_doc`).

---

## 5. Đánh giá chuẩn bệnh viện lớn & Chức năng còn thiếu
- **Chức năng còn thiếu thực tế**:
  - Upload nhiều ảnh X-quang / Siêu âm / file PDF / DICOM thực tế từ máy chụp và trình xem ảnh (Image/DICOM Viewer).
  - Phân biệt rõ tab `Chờ chụp` vs `Đã chụp (Chờ BS đọc)` vs `Đã hoàn tất`.
  - Gửi thông báo tự động cho Bác sĩ khi KTV đã đẩy ảnh lên.

---

## 6. Kiểm tra đồng bộ với các actor khác
- **Bác sĩ → KTV CĐHA → Bác sĩ → Bệnh nhân**: Bác sĩ chỉ định → KTV CĐHA chụp & đẩy mô tả (`nhap`) → Bác sĩ ký đọc phim (`ky-doc-phim`) → Bệnh nhân xem kết quả.
- **Lỗ hổng đồng bộ hiện tại**: Thiếu thông báo từ KTV CĐHA báo Bác sĩ khi đã có phim cần đọc, và nút `Tiếp nhận` trên Flutter đang lỗi quyền/route.
