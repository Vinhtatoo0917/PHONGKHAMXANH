# Đặc tả Nghiệp vụ Khám chữa bệnh — Actor Bác sĩ (Bệnh viện MediCore)

Tài liệu này mô tả chi tiết luồng nghiệp vụ chuẩn của **Bác sĩ** từ lúc gọi bệnh nhân vào phòng khám (có phát giọng đọc số thứ tự & họ tên) cho đến khi kê đơn ngoại trú, chỉ định cận lâm sàng (XN/CĐHA), điều trị nội trú, xuất viện khi khỏi bệnh và khóa/ký niêm phong hồ sơ bệnh án (EMR).

---

## 1. Giai đoạn 1: Gọi số thứ tự & Phát giọng nói (Voice Queue Announcement)

- **Điều kiện đầu vào:**
  - Bệnh nhân đã được **Lễ tân** check-in (có `SoThuTu`) và **Y tá** đo sinh hiệu (hoặc thuộc diện ưu tiên/cấp cứu).
- **Hành động của Bác sĩ:**
  - Bấm **Gọi số tiếp theo** hoặc bấm **Gọi** trực tiếp tại một bệnh nhân trong hàng đợi.
- **Xử lý hệ thống:**
  1. Cập nhật trạng thái lượt khám sang `dang_goi` / `dang_kham` và ghi nhận thời điểm gọi (`goi_luc`).
  2. **Phát giọng đọc tiếng Việt (Text-to-Speech `vi-VN`)** qua loa:
     > *"Xin mời bệnh nhân số thứ tự [STT], [Họ tên bệnh nhân], vào phòng khám [Tên phòng]."*
  3. Hỗ trợ nút **Bật/Tắt loa** và **Đọc lại** nếu bệnh nhân chưa nghe rõ.
  4. **Trường hợp vắng mặt (No-show):** Bác sĩ bấm **Vắng mặt / Qua lượt** (`vang_mat`) để bỏ qua lượt tạm thời, tránh nghẽn hàng đợi.

---

## 2. Giai đoạn 2: Tiếp nhận & Nhập chẩn đoán ban đầu

- Khi bệnh nhân vào phòng, màn hình tự nạp:
  - **Sinh hiệu** Y tá vừa đo (Nhiệt độ, Huyết áp, Nhịp tim, SpO2, BMI).
  - **Sổ khám bệnh** & lịch sử đơn thuốc/chẩn đoán cũ.
- Bác sĩ nhập:
  - **Chẩn đoán sơ bộ / lâm sàng** (`ChanDoan`)
  - **Tình trạng hiện tại** (`TinhTrang`)
  - **Bệnh lý** (`MaBenh`) & **Mã bệnh chính ICD-10** (chọn từ danh sách).

---

## 3. Giai đoạn 3: Phân nhánh xử lý sau chẩn đoán

### Trường hợp A: Bệnh nhẹ — Không cần Cận lâm sàng (XN / CĐHA)
1. Chọn hướng điều trị: **Ngoại trú (Kê đơn thuốc)** hoặc **Tư vấn, không dùng thuốc**.
2. Kê đơn thuốc (hệ thống kiểm tra **tương tác thuốc** & **cảnh báo dị ứng**).
3. Chuyển sang **Giai đoạn 5 (Kiểm tra điều kiện & Kết thúc hồ sơ)**.

### Trường hợp B: Cần làm Xét nghiệm (XN) hoặc Chẩn đoán hình ảnh (CĐHA)
1. Bác sĩ chọn dịch vụ XN/CĐHA cần thực hiện → bấm **Tạo phiếu chỉ định**.
2. Hệ thống chuyển trạng thái lượt khám sang `cho_ket_qua_cls` để bệnh nhân đi làm XN/CĐHA.
3. **KTV XN / KTV CĐHA** tiếp nhận và trả kết quả (nếu có chỉ số nguy hiểm — *Critical Value*, hệ thống đẩy cảnh báo đỏ cho Bác sĩ xác nhận).
4. Khi phiếu CLS đã trả kết quả xong, bệnh nhân hiển thị trạng thái **Đã có KQ CLS** để Bác sĩ **Gọi lại đọc kết quả** (phát giọng đọc: *"Xin mời bệnh nhân [Họ tên] quay lại phòng khám nhận kết quả."*).
5. Sau khi đọc kết quả CLS, Bác sĩ chọn 1 trong 3 hướng:
   - **Hướng B1:** Kê đơn thuốc ngoại trú + Hẹn tái khám → **Giai đoạn 5**.
   - **Hướng B2:** Chuyển khoa / Chuyển viện (nhập lý do chuyển) → đóng đợt khám tại khoa hiện tại.
   - **Hướng B3:** Bệnh nặng cần theo dõi → **Giai đoạn 4 (Nhập viện)**.

---

## 4. Giai đoạn 4: Điều trị Nội trú & Xuất viện (Chỉ khi khỏi hẳn / ổn định)

1. **Chỉ định nhập viện:** Bác sĩ chọn Khoa / Phòng bệnh / Giường trống và lý do nhập viện → hồ sơ chuyển sang `dang_dieu_tri`.
2. **Theo dõi hàng ngày (khi chưa khỏi):**
   - Bác sĩ ra **Y lệnh điều trị**; Y tá ghi nhận **Diễn biến sinh hiệu**.
   - Nếu cần kiểm tra lại trước khi ra viện → tạo thêm phiếu CLS.
3. **Điều kiện bắt buộc khi cho Xuất viện:**
   - **Không còn phiếu CLS nào đang chờ kết quả** (tất cả phiếu CLS của đợt khám phải ở trạng thái đã hoàn tất hoặc đã hủy).
   - Bác sĩ phải chọn **Tình trạng ra viện** là `Khỏi bệnh` (hoặc `Đỡ, giảm` / `Chuyển viện`), kèm tóm tắt điều trị và lời dặn/đơn thuốc mang về.
   - Khi bấm **Cho xuất viện**: giường bệnh chuyển sang trạng thái `can_ve_sinh`, chốt viện phí nội trú sang **Thu ngân** thanh toán.

---

## 5. Giai đoạn 5: Kiểm tra điều kiện & Kết thúc hồ sơ (Khóa + Ký số EMR)

- **Hệ thống chỉ cho phép Ký & Kết thúc hồ sơ khi thỏa mãn ĐỒNG THỜI 3 điều kiện:**
  1. Đã lưu **Kết luận khám** và chọn **Mã bệnh chính ICD-10**.
  2. **Không còn phiếu CLS nào chưa hoàn tất** (`TrangThai` đang chờ thực hiện).
  3. Nếu bệnh nhân có **Nhập viện nội trú** trong đợt khám này thì **bắt buộc phải đã Xuất viện** (`da_xuat_vien`) trước khi ký đóng hồ sơ.
- **Thao tác:**
  - **Bước A — Khóa hồ sơ (`lock`)**: tránh sửa đè dữ liệu trong lúc kiểm tra cuối.
  - **Bước B — Ký hồ sơ (`ky`)**: niêm phong pháp lý hồ sơ bệnh án; đẩy hóa đơn sang **Thu ngân** và đơn thuốc sang **Dược sĩ (FEFO)**.
  - Sau khi đã ký, mọi bổ sung/đính chính phải thực hiện qua **Ghi chú bổ sung (Addendum)**.
