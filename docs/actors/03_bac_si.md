# Actor 03: Bác sĩ (`bacsi`)

## 1. Thông tin chung & Tài khoản Test
- **Vai trò (`VaiTro`)**: `bacsi`
- **Tài khoản demo**: `363455203` / `123456` (ngoài ra: `967287419`, `987654321`)
- **Nền tảng sử dụng**:
  - Web Portal: `/portal/bac-si` (`phongkham-api/resources/views/portal/pages/bac_si.blade.php`)
  - Flutter: `phongkhamfy/lib/views/doctor/` (`doctor_home_view.dart`, `lich_kham_bac_si_view.dart`, `xet_nghiem_view.dart`, `doctor_tu_van_view.dart`, `doctor_mobile_hub_view.dart`) & `hospital_modules.dart` (`InpatientPanel`, `EmergencyPanel`)
- **Trạng thái kiểm thử**: **ĐÃ KIỂM THỬ & NGHIỆM THU HOÀN TẤT**

---

## 2. Chức năng & Màn hình hiện có
| Nhóm chức năng | Màn hình / Thành phần | API chính |
| :--- | :--- | :--- |
| Hàng đợi & Lịch khám | `LichKhamBacSiView`, `DoctorHomeView`, `bac_si.blade.php` | `GET /bacsi/lich-kham`, `PATCH /bacsi/lich-kham/{id}/tiep-nhan`, `POST /bacsi/hang-doi/{id}/vang-mat` |
| Khám bệnh, Kết luận & Kê đơn | `LichKhamBacSiView`, `bac_si.blade.php` | `POST /bacsi/ket-luan-kham`, `POST /bacsi/don-thuoc`, khóa/ký hồ sơ & addendum |
| Chỉ định CLS & Cảnh báo nguy hiểm | `XetNghiemView`, `DoctorHomeView`, `bac_si.blade.php` | `GET /can-lam-sang/danh-sach`, `GET /bacsi/canh-bao-nguy-hiem`, `POST .../xac-nhan`, ký CĐHA |
| Tư vấn bệnh nhân | `DoctorTuVanView` | `GET /bacsi/tu-van`, `POST /bacsi/tu-van/{id}/tra-loi` |
| Nội trú & Cấp cứu | `InpatientPanel(canOrderAndDischarge: true)`, `EmergencyPanel` | `GET /noi-tru/danh-sach`, y lệnh, xuất viện; `GET /cap-cuu/danh-sach`, `POST /cap-cuu/{id}/xu-tri` |
| Chấm công & Lương cá nhân | `StaffHrActionButton` (`staff_hr_sheet.dart`) | `/nhan-vien/cham-cong/*`, `/nhan-vien/luong` |

---

## 3. Quy trình kịch bản kiểm thử từng trường hợp
1. **Xem danh sách lịch khám & Hàng đợi**: Kiểm tra hiển thị đủ trạng thái (`confirmed`, `examining`, `cho_ket_qua_xn`, `completed`, `vang_mat`), cờ `la_uu_tien`, `doi_tuong_uu_tien`, `den_tre`, `loai_kham`.
2. **Tiếp nhận khám & Vắng mặt**: Bấm tiếp nhận (`accept: true`) chuyển `examining`; hoặc đánh dấu `vang_mat` rồi kiểm tra Lễ tân xếp lại hàng đợi.
3. **Chỉ định CLS & Cảnh báo giá trị nguy hiểm**: Mở `XetNghiemView` từ `DoctorHomeView` (kiểm tra không lỗi GetX), xem thẻ cảnh báo nguy hiểm đủ `TenDichVu` & `KetQua` và bấm xác nhận ACK.
4. **Trả lời tư vấn bệnh nhân**: Mở `DoctorTuVanView`, bấm `Trả lời bệnh nhân`, nhập nội dung và gửi phản hồi (kể cả khi gặp lỗi mạng không bị kẹt `submitting` và không lỗi dispose controller).
5. **Nội trú & Cấp cứu**: Kiểm tra ẩn nút `Vệ sinh giường` (tránh `403`), cho xuất viện, xử trí cấp cứu (kèm nhập `MaGiuong` khi chọn `nhap_vien`).

---

## 4. Kết quả kiểm thử thực tế & Lỗi đã sửa
- **Smoke test 25 GET API trên MySQL thật (`363455203`)**: **25/25 HTTP 200 OK**.
- **Flutter Widget Tests**: `doctor_screens_test.dart` & `four_actor_ui_flow_test.dart` **PASSED**.
- **Laravel PHPUnit**: **30/30 tests passed (345 assertions)**.
- **Các lỗi đã phát hiện & sửa**:
  - Sửa HTTP 500 ở `GET /can-lam-sang/danh-sach` (`CanLamSangController.php` chọn nhầm cột `p.thong_tin_lam_sang`, `p.NgayTao` → sửa thành `p.GhiChu`, `p.NgayChiDinh`).
  - Bổ sung `'vang_mat'`, các trường cảnh báo/CĐHA, `TenDichVu` & `KetQua` trong `bacsi/LichKhamController.php`, và `'den_tre'`, `'loai_kham'`.
  - Sửa `bac_si.blade.php` (`startExam` gửi `{accept: true}`, `viewFullRecord`, `signCdha` guard DOM, `loadDoctorAttendance`).
  - Sửa `XetNghiemView` an toàn GetX (`Get.isRegistered<LichKhamController>()`), thêm `dispose()` & `try/catch` ở `DoctorHomeView`, `DoctorMobileHubView`, `DoctorTuVanView` (`_DoctorReplyDialog` tách riêng để không lỗi dispose controller).
  - Ẩn nút `Vệ sinh giường` khỏi Bác sĩ trên `InpatientPanel` (`canCleanBeds: false`).

---

## 5. Đánh giá chuẩn bệnh viện lớn & Chức năng còn thiếu
- **Đánh giá**: Đáp ứng tốt quy trình khám ngoại trú, nội trú (y lệnh, xuất viện), cấp cứu Triage, cảnh báo giá trị nguy hiểm và tư vấn từ xa.
- **Điểm có thể nâng cấp thêm**:
  - Kê đơn theo mẫu bệnh án / phác đồ chuyên khoa và cảnh báo tương tác thuốc/dị ứng thuốc tự động mạnh hơn khi kê đơn.
  - Hội chẩn liên khoa nhiều bác sĩ trên cùng 1 ca nội trú/cấp cứu nặng.

---

## 6. Kiểm tra đồng bộ với các actor khác
- **Với Lễ tân**: Đồng bộ cờ ưu tiên, `vang_mat` ↔ `den_tre`, cấp cứu → nhập viện.
- **Với Bệnh nhân**: Đồng bộ kết luận khám, đơn thuốc, sổ khám bệnh, lịch tái khám, trả lời tư vấn.
- **Điểm phụ thuộc actor chưa audit sâu**: Nhập/ký kết quả XN & CĐHA phụ thuộc **KTV XN/CĐHA**; thực hiện y lệnh & chăm sóc phụ thuộc **Y tá**; phát thuốc phụ thuộc **Dược sĩ**.
