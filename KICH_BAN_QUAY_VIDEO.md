# KỊCH BẢN QUAY VIDEO BÁO CÁO NGHIỆP VỤ CHÍNH — HỆ THỐNG MEDICCORE

> **Mục tiêu:** Trình diễn một luồng nghiệp vụ y tế khép kín thực tế xuyên suốt **9 vai trò người dùng** trên cả **Ứng dụng Bệnh nhân (Flutter)** và **Cổng Quản trị / Nhân viên (Laravel Web Portal)**.
> **Thông số video:** Độ phân giải `1280x720` (HD), `30 fps`, định dạng `MP4 (H.264)`.

---

## Tổng quan cấu trúc Video (~4–5 phút)

| Phân đoạn | Thời lượng dự kiến | Vai trò / Hệ thống | Nội dung nghiệp vụ trọng tâm |
| :--- | :--- | :--- | :--- |
| **Mở đầu** | 4 giây | Intro Slide | Giới thiệu đề tài, SVTH Nguyễn Thế Vinh, GVHD ThS. Nguyễn Đình Thọ |
| **Cảnh 1** | ~45 giây | **Bệnh nhân** (Flutter App) | Đăng nhập, Trợ lý ảo AI Gemini gợi ý chuyên khoa, Đặt lịch khám 4 bước (hiển thị giá khám từng khoa, chọn BS & slot realtime) |
| **Cảnh 2** | ~30 giây | **Lễ tân** (Web Portal) | Tìm lịch hẹn & Check-in giữ nguyên STT, Duyệt thẻ BHYT, Tiếp nhận Cấp cứu (Triage) |
| **Cảnh 3** | ~25 giây | **Y tá / Điều dưỡng** (Web Portal) | Chọn BN chờ đo sinh hiệu, nhập chỉ số (Nhiệt độ, Mạch, HA, SpO2, BMI) đồng bộ sang Bác sĩ, xem Y lệnh Nội trú |
| **Cảnh 4** | ~45 giây | **Bác sĩ** (Web Portal) | Xem sinh hiệu, chọn mã ICD-10, kiểm tra cảnh báo tương tác thuốc **CDSS**, kê đơn hợp lệ, Lưu & Ký niêm phong hồ sơ (Bước A & Bước B) |
| **Cảnh 5** | ~30 giây | **KTV XN & KTV CĐHA** (Web Portal) | KTV XN xem hàng đợi STAT/Khẩn, nhập thử chỉ số cảnh báo Critical Value; KTV CĐHA mở form Upload phim & xem Lịch sử |
| **Cảnh 6** | ~35 giây | **Thu ngân & Dược sĩ** (Web Portal) | Thu ngân thu tiền hóa đơn vừa ký & xuất XML BHXH; Dược sĩ xuất kho cấp phát chuẩn **FEFO** & xem cảnh báo cận hạn 90 ngày |
| **Cảnh 7** | ~25 giây | **Bệnh nhân** (Flutter App) | Xem **Sổ khám bệnh -> Chi tiết lần khám** (đồng bộ sinh hiệu, chẩn đoán, đơn thuốc `Đã cấp phát`, hóa đơn `Đã thanh toán`), kiểm tra **Thông báo** |
| **Cảnh 8** | ~25 giây | **Quản trị viên** (Web Portal) | Dashboard KPI & biểu đồ doanh thu 7 ngày, Xếp ca khám & Lịch làm việc tuần, Lịch trực 24/7, Chính sách & Nhật ký Audit Log |
| **Kết thúc** | 3 giây | Outro Slide | Tổng kết 9 vai trò vận hành đồng bộ & cảm ơn Hội đồng |

---

## Chi tiết từng cảnh quay & Lời thuyết minh gợi ý

### Cảnh 1: Ứng dụng Bệnh nhân — Trợ lý AI & Đặt lịch khám 4 bước (`363455205`)
- **Thao tác trên màn hình:**
  1. Mở `http://127.0.0.1:8088`, chọn chip **Bệnh nhân** (`363455205` / `123456`) -> bấm **Đăng nhập ngay**.
  2. Mở **Tra cứu bằng AI** -> nhập câu hỏi triệu chứng: `"Tôi bị đau đầu, sốt nhẹ và rát họng"` -> bấm Gửi -> hiển thị phản hồi từ **Google Gemini** gợi ý chuyên khoa & bác sĩ.
  3. Quay lại Trang chủ, mở **Đặt lịch khám**:
     - **Bước 1:** Chỉ rõ các chip chuyên khoa đã hiển thị **giá khám từng khoa** (`Khoa Khám bệnh Từ 150.000đ`, `Khoa Tim mạch 180.000đ`,...), chọn **Khoa Khám bệnh**.
     - **Bước 2:** Chọn **BS. Thế Vinh — Ca Chiều (Phòng 102)**, chọn khung giờ trống (giữ khóa slot 10 phút).
     - **Bước 3:** Chọn triệu chứng `"Sốt, ho, đau họng"`, chọn dịch vụ `Khám Nội tổng quát (150.000đ)`.
     - **Bước 4:** Kiểm tra Phiếu xác nhận -> bấm **Xác nhận đặt lịch** -> hệ thống cấp mã lịch hẹn & **STT** cho đúng Ca Chiều.
- **Thuyết minh gợi ý:** *"Đầu tiên ở phía người bệnh trên ứng dụng Flutter, bệnh nhân có thể hỏi trợ lý ảo Gemini AI để được định hướng chuyên khoa, sau đó tự đặt lịch khám 4 bước theo thời gian thực với bảng giá khám minh bạch theo từng khoa và nhận ngay số thứ tự."*

### Cảnh 2: Lễ tân — Check-in, Duyệt BHYT & Cấp cứu (`934567890`)
- **Thao tác trên màn hình:**
  1. Đăng nhập Web Portal Lễ tân (`934567890`).
  2. Vào **Check-in & Lịch khám**, tìm lịch vừa đặt -> bấm **Xác nhận Check-in** (giữ nguyên STT đã cấp khi đặt online).
  3. Mở mục **Tra cứu & Duyệt thẻ BHYT** (kiểm tra thẻ `DN4792026000001`).
  4. Mở **Tiếp nhận Cấp cứu (Triage)** xem phân loại mức độ ưu tiên Đỏ/Vàng và giường trống.
- **Thuyết minh gợi ý:** *"Khi bệnh nhân đến bệnh viện, Lễ tân thực hiện check-in giữ nguyên số thứ tự đã đặt, đối chiếu duyệt thẻ BHYT và sẵn sàng tiếp nhận các ca cấp cứu ưu tiên."*

### Cảnh 3: Y tá / Điều dưỡng — Đo sinh hiệu & Y lệnh Nội trú (`911223344`)
- **Thao tác trên màn hình:**
  1. Đăng nhập Y tá (`911223344`).
  2. Vào **Danh sách chờ đo sinh hiệu**, chọn bệnh nhân vừa check-in -> bấm **Đo sinh hiệu ngay**.
  3. Nhập các chỉ số (`Nhiệt độ: 36.8`, `Mạch: 78`, `Nhịp thở: 18`, `SpO2: 98`, `Huyết áp: 120/80`, `Cân nặng: 65`, `Chiều cao: 170`) -> bấm **Lưu dấu hiệu sinh tồn & Chuyển Bác sĩ**.
  4. Xem nhanh mục **Y lệnh Nội trú** (hiển thị nhãn `Theo dõi`, `Thuốc`, cảnh báo dị ứng).
- **Thuyết minh gợi ý:** *"Y tá tiếp nhận bệnh nhân sau check-in để đo các chỉ số sinh hiệu và BMI; dữ liệu ngay lập tức đồng bộ sang màn hình Bác sĩ."*

### Cảnh 4: Bác sĩ — Khám ICD-10, Cảnh báo CDSS & Ký niêm phong (`967287419` / `363455203`)
- **Thao tác trên màn hình:**
  1. Đăng nhập Bác sĩ (`967287419` — BS. Thế Vinh, hoặc `363455203` — BS. Kiều Vi).
  2. Mở **Khám, Kê đơn & Chỉ định CLS**, chọn bệnh nhân ở dropdown `Chọn nhanh Bệnh nhân hôm nay` (hiển thị đủ sinh hiệu Y tá vừa đo).
  3. Chọn **Nhóm bệnh lý** & **Mã ICD-10 (`J02.9`)**, nhập chẩn đoán & lời dặn.
  4. Thử thêm cặp thuốc tương tác `Aspirin 81mg` + `Ibuprofen 400mg` -> bấm **Kiểm tra CDSS** để hiện cảnh báo tương tác nghiêm trọng; sau đó đổi sang `Paracetamol 500mg` + `Amoxicillin 500mg`.
  5. Bấm **Lưu Kết luận Khám & Đơn thuốc**, sau đó thực hiện **Bước A: Khóa rà soát** và **Bước B: Ký & Niêm phong**.
- **Thuyết minh gợi ý:** *"Bác sĩ xem sinh hiệu trực tiếp, chẩn đoán theo chuẩn quốc tế ICD-10, kiểm tra tương tác thuốc tự động bằng CDSS và ký niêm phong hồ sơ điện tử trước khi chuyển sang Thu ngân."*

### Cảnh 5: Cận lâm sàng — KTV Xét nghiệm (`933445566`) & KTV CĐHA (`944556677`)
- **Thao tác trên màn hình:**
  1. Đăng nhập KTV Xét nghiệm (`933445566`): Xem hàng đợi ưu tiên STAT/Khẩn, mở **Nhập kết quả XN** `#1`, nhập thử giá trị `120` để minh họa cảnh báo `↑ Cao (H) > 40`, xem **Lịch sử XN**.
  2. Đăng nhập KTV CĐHA (`944556677`): Xem hàng đợi chụp chiếu, mở **Thực hiện & Upload phim CĐHA** Ca `#899`, xem **Lịch sử & Chờ BS đọc phim**.
- **Thuyết minh gợi ý:** *"Phòng Xét nghiệm và Chẩn đoán hình ảnh tiếp nhận phiếu chỉ định theo mức độ ưu tiên, tự động cảnh báo giá trị nguy hiểm (Critical Value) và trả kết quả tức thì."*

### Cảnh 6: Thu ngân (`945678901`) & Dược sĩ (`922334455`)
- **Thao tác trên màn hình:**
  1. Đăng nhập Thu ngân (`945678901`): Vào **Hóa đơn chưa thu**, bấm **Thu tiền** (Tiền mặt) cho hóa đơn vừa ký -> xác nhận đồng bộ sang Nhà thuốc; xem **Dashboard đối chiếu két tiền** và **Xuất XML Quyết toán**.
  2. Đăng nhập Dược sĩ (`922334455`): Vào **Đơn thuốc ngoại trú (FEFO)** -> bấm **Xuất kho FEFO & Phát** -> xem **Cảnh báo Tồn kho & Cận hạn 90 ngày** -> xem **Quản lý Nhập – Xuất kho**.
- **Thuyết minh gợi ý:** *"Thu ngân thu viện phí hoặc đối soát PayOS tự động và xuất XML BHXH; ngay sau khi thanh toán, Dược sĩ thực hiện xuất kho theo nguyên tắc FEFO ưu tiên lô cận hạn."*

### Cảnh 7: Bệnh nhân — Xem Sổ khám bệnh & Thông báo (`363455205`)
- **Thao tác trên màn hình:**
  1. Quay lại ứng dụng Flutter (`127.0.0.1:8088`), mở **Sổ khám bệnh** -> bấm mở **Chi tiết lần khám** vừa hoàn tất (sinh hiệu, chẩn đoán `J02.9`, đơn thuốc `Đã cấp phát`, hóa đơn `Đã thanh toán`).
  2. Mở tab **Thông báo**, lọc theo **Hóa đơn**, mở chi tiết và xem **Cài đặt thông báo**.
- **Thuyết minh gợi ý:** *"Kết thúc quy trình, người bệnh xem lại toàn bộ hồ sơ bệnh án điện tử, đơn thuốc, trạng thái thanh toán và nhận thông báo tức thì trên điện thoại."*

### Cảnh 8: Quản trị viên — Điều hành, Xếp lịch & Audit Log (`967287418`)
- **Thao tác trên màn hình:**
  1. Đăng nhập Quản trị viên (`967287418`).
  2. Xem **Dashboard Tổng quan** (KPI & biểu đồ doanh thu 7 ngày), **Ca khám & Lịch làm việc tuần**, **Lịch trực 24/7**, và **Chính sách, Thông báo & Nhật ký Audit Log**.
- **Thuyết minh gợi ý:** *"Cuối cùng, Quản trị viên giám sát toàn bộ hoạt động bệnh viện, phân ca khám, xếp lịch trực 24/7 và truy vết nhật ký thao tác hệ thống."*
