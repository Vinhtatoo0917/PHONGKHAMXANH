# KỊCH BẢN KIỂM THỬ HỆ THỐNG QUẢN LÝ BỆNH VIỆN MEDICCORE (BÁO CÁO TỐT NGHIỆP)

> **Môi trường kiểm thử thực tế:**
> - **Backend & Web Portal (Laravel):** `http://127.0.0.1:8000` (Login: `/portal/login`)
> - **Ứng dụng Bệnh nhân (Flutter Web):** `http://127.0.0.1:8088`
> - **Cơ sở dữ liệu:** MySQL 8.4.3 (`phongkham`)
> - **Ngày kiểm thử:** 19/12/2026

---

## 1. Bộ tài khoản kiểm thử (9 vai trò)

| Vai trò | SĐT đăng nhập | Mật khẩu | Nền tảng kiểm thử |
| :--- | :--- | :--- | :--- |
| **Quản trị viên** | `967287418` | `123456` | Web Portal (`/portal/admin`) |
| **Lễ tân / Check-in** | `934567890` | `123456` | Web Portal (`/portal/le-tan`) |
| **Y tá / Điều dưỡng** | `911223344` | `123456` | Web Portal (`/portal/y-ta`) |
| **Bác sĩ** | `363455203` | `123456` | Web Portal (`/portal/bac-si`) |
| **KTV Xét nghiệm** | `933445566` | `123456` | Web Portal (`/portal/ktv-xn`) |
| **KTV CĐHA** | `944556677` | `123456` | Web Portal (`/portal/ktv-cdha`) |
| **Thu ngân** | `945678901` | `123456` | Web Portal (`/portal/thu-ngan`) |
| **Dược sĩ** | `922334455` | `123456` | Web Portal (`/portal/duoc-si`) |
| **Bệnh nhân** | `363455205` | `123456` | Flutter App (`http://127.0.0.1:8088`) |

*(Lưu ý: nhập số điện thoại không có số `0` ở đầu).*

---

## 2. Kịch bản kiểm thử theo 25 Test Case chuẩn báo cáo

| Mã TC | Tên kịch bản | Vai trò | Các bước thực hiện (Input / Steps) | Kết quả mong đợi | Kết quả thực tế | Đánh giá |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-01** | Đăng nhập hệ thống hợp lệ | Tất cả 9 vai trò | Nhập SĐT (vd `967287418`, `363455205`) + MK `123456`, bấm **Đăng nhập**. | Xác thực thành công (`HTTP 200`), điều hướng đúng màn hình theo vai trò. | Tất cả 9 vai trò đăng nhập/đăng xuất thành công, không lỗi 404/500. | **Đạt** |
| **TC-02** | Chặn đăng nhập sai mật khẩu | Quản trị viên / Chung | Nhập SĐT `967287418` + MK sai `sai123`, bấm **Đăng nhập**. | Từ chối truy cập (`HTTP 401`) và báo lỗi rõ ràng. | `POST /login` trả `401`, hiển thị `"Số điện thoại hoặc mật khẩu không đúng"`. | **Đạt** |
| **TC-03** | Xem sổ khám bệnh, kết quả & đơn thuốc | Bệnh nhân | Vào **Sổ khám bệnh**, chọn hồ sơ **Nguyễn Gia Bảo (`SKB-002094`)**, bấm mở **Chi tiết lần khám `#2191`**. | Hiển thị đủ sinh hiệu, chẩn đoán ICD-10, CLS, đơn thuốc & trạng thái thanh toán. | `GET /benhnhan/ket-qua-kham/2191` trả `HTTP 200`, hiển thị đủ sinh hiệu (`36.8°C`, `120/80`, `BMI 22.5`), `J02.9`, 2 thuốc `Đã cấp phát`, HĐ `#1650` `Đã thanh toán`. | **Đạt** |
| **TC-04** | Đặt lịch khám 4 bước trực tuyến | Bệnh nhân | Bước 1: Chọn hồ sơ Nguyễn Thế Long -> Bước 2: Chọn BS. Kiều Vi, Ca Sáng `19/12`, slot `10:00 - 10:15` -> Bước 3: Nhập triệu chứng `"Ho nhẹ, đau họng"` -> Bước 4: Xác nhận. | Tạo lịch thành công, cấp STT và trừ 1 chỗ trống của slot. | Tạo thành công phiếu `#2192`, STT `#2`, Phòng 101 (`POST /lich-kham/book` `200`). | **Đạt** |
| **TC-05** | Hủy lịch khám & giải phóng khung giờ | Bệnh nhân | Mở **Lịch khám của tôi**, bấm **Hủy** trên `#2192`, chọn lý do và xác nhận hủy. | Lịch chuyển sang `Đã hủy` và slot `10:00 - 10:15` mở trống lại. | `POST /lich-kham/2192/huy-co-chinh-sach` `200`; BS. Kiều Vi quay lại `Còn 7 chỗ` và slot `10:00 - 10:15` trống lại. | **Đạt** |
| **TC-06** | Tra cứu triệu chứng bằng Trợ lý ảo AI | Bệnh nhân | Mở **Tra cứu bằng AI**, gửi `"Tôi bị đau đầu, sốt nhẹ và rát họng từ hôm qua"`. | Gemini AI phản hồi gợi ý chuyên khoa & bác sĩ phù hợp. | `POST /benhnhan/ai-tu-van` `200` (`source: "gemini"`), gợi ý Khoa Tai Mũi Họng & BS. Huỳnh Mỹ Vi. | **Đạt** |
| **TC-07** | Thanh toán trực tuyến qua PayOS QR | Bệnh nhân | Vào **Hóa đơn**, chọn `#HD1650` (`52.500đ`), bấm **PayOS**. | Tạo mã VietQR PayOS động và kiểm tra trạng thái thanh toán. | `POST /payos/create-payment` & `verify-payment` trả `200`, hiển thị mã QR PayOS động. | **Đạt** |
| **TC-08** | Lễ tân Đặt lịch tại quầy & Check-in | Lễ tân | Chọn BN Nguyễn Gia Bảo (`#2094`), chọn BS. Kiều Vi Phòng 101 Ca Sáng, bấm Đặt lịch kèm Check-in. | Tạo lượt khám, cấp STT và đẩy vào hàng đợi Y tá/Bác sĩ. | Tạo `#2191` STT `#1`, trạng thái `Đã check-in • Chờ khám`, chỗ trống Ca Sáng giảm `8 -> 7`. | **Đạt** |
| **TC-09** | Tiếp nhận ca Cấp cứu ưu tiên (Triage) | Lễ tân | Mở mục **Tiếp nhận Cấp cứu**, kiểm tra form 3 bước Triage và danh sách ca cấp cứu. | Hiển thị mức độ ưu tiên (Đỏ/Vàng), sinh tồn, Glasgow, giường ICU/CC. | Tải đủ 4 thẻ KPI (5 Đỏ, 5 Vàng, 15 tổng ca, 12 giường trống) và 15 ca cấp cứu. | **Đạt** |
| **TC-10** | Lễ tân kiểm tra & duyệt thẻ BHYT | Lễ tân | Mở **Tra cứu & Duyệt thẻ BHYT**, giải mã thẻ `DN4792026000001` và lọc `Chờ duyệt`. | Giải mã đúng quyền lợi (80%) và lọc chính xác danh sách chờ duyệt. | Giải mã đúng `DN479 (80%)`, lọc ra đúng 5/14 hồ sơ chờ duyệt. | **Đạt** |
| **TC-11** | Y tá đo chỉ số sinh hiệu trước khám | Y tá | Chọn BN `#2191` ở danh sách chờ đo, nhập `36.8°C`, `Mạch 78`, `HA 120/80`, `SpO2 98%`, `NT 18`, `65kg`, `170cm` -> Lưu. | Lưu sinh hiệu, tự tính BMI và đồng bộ sang màn hình Bác sĩ. | `POST /yta/sinh-hieu` `200`, tính `BMI: 22.5`, đồng bộ tức thì sang BS. Kiều Vi. | **Đạt** |
| **TC-12** | Y tá quản lý y lệnh & giường nội trú | Y tá | Mở mục **Y lệnh Nội trú** và **Vệ sinh giường bệnh**. | Hiển thị đúng y lệnh chờ, giường chờ vệ sinh và giường trống. | Hiển thị 66 y lệnh (7 khẩn), 3 giường chờ vệ sinh (`#71-#73`), 32 giường trống. | **Đạt** |
| **TC-13** | Bác sĩ khám bệnh & chẩn đoán ICD-10 | Bác sĩ | Chọn `#2191`, xem sinh hiệu, chọn ICD-10 `J02.9`, nhóm bệnh lý, nhập chẩn đoán -> Lưu kết luận -> Khóa & Ký. | Lưu kết luận và ký niêm phong hồ sơ bất biến. | `POST /bacsi/ket-luan` `200` (`#913`), Bước A & Bước B ký niêm phong thành công (`J02.9`). | **Đạt** |
| **TC-14** | Bác sĩ tra cứu & chỉ định CLS | Bác sĩ | Tại màn hình Khám, kiểm tra danh sách 31 dịch vụ CLS và tìm `"X-Quang"`. | Lọc đúng dịch vụ và sẵn sàng lập phiếu chỉ định. | Lọc chính xác `"X-Quang ngực thẳng 140.000đ"` trong 31 dịch vụ. | **Đạt** |
| **TC-15** | Bác sĩ kê đơn & kiểm tra tương tác CDSS | Bác sĩ | Thử kê `Aspirin 81mg` + `Ibuprofen 400mg` -> bấm **Kiểm tra CDSS**; sau đó đổi sang `Paracetamol 500mg` + `Amoxicillin 500mg`. | Cảnh báo tương tác nghiêm trọng với cặp kỵ nhau; cho phép lưu đơn hợp lệ. | `POST /bacsi/cdss/kiem-tra-don` `200` cảnh báo đúng; lưu đơn `#887` an toàn. | **Đạt** |
| **TC-16** | Theo dõi số thứ tự trực tiếp | Bệnh nhân | Chuyển sang tab **Số thứ tự** -> mở **Bảng chờ phòng khám**. | Hiển thị trạng thái đồng bộ trực tiếp theo bác sĩ. | `GET /benhnhan/hang-doi-cua-toi` & `/hang-doi/bac-si/35` `HTTP 200`. | **Đạt** |
| **TC-17** | KTV Xét nghiệm tiếp nhận mẫu & cảnh báo | KTV XN | Mở hàng đợi ưu tiên (`#1` STAT), kiểm tra nút sinh Barcode, chọn máy XN, nhập thử giá trị `120`. | Tự đánh dấu cảnh báo vượt ngưỡng tham chiếu (`↑ Cao (H)`). | Hiển thị đúng cảnh báo `↑ Cao (H) > 40`, tải đủ 2 kết quả lịch sử. | **Đạt** |
| **TC-18** | KTV CĐHA upload phim & trả kết luận | KTV CĐHA | Mở **Upload phim CĐHA**, chọn ca `#899`, kiểm tra form chọn máy chụp, tải ảnh/PACS, mô tả. | Form đầy đủ, sẵn sàng lưu ảnh và đẩy BS đọc phim. | Tải đủ 4 ca chờ chụp, 13 ca lịch sử CĐHA, không lỗi HTTP. | **Đạt** |
| **TC-19** | Thu ngân áp BHYT & thu tiền tại quầy | Thu ngân | Thu hóa đơn `#788` (áp BHYT 80% giảm `122.240đ`, thu tiền mặt `30.560đ`) và thu `#1650` (`52.500đ` của `#2191`). | Gạch nợ hóa đơn, không thu trùng, đồng bộ sang Nhà thuốc. | Thu thành công `#788` (`GD #1168`) & `#1650`; XML BHXH hợp lệ; đồng bộ ngay sang Dược sĩ. | **Đạt** |
| **TC-20** | Bệnh nhân kiểm tra hồ sơ & thẻ BHYT | Bệnh nhân | Vào **Tài khoản -> Hồ sơ** và **Tiện ích -> Thẻ BHYT**, kiểm tra thẻ `DN4792026000001`. | Hiển thị trạng thái duyệt và kiểm tra hợp lệ từ API. | `GET /benhnhan/giay-to-bhyt` & `POST /bhyt/kiem-tra-the` `HTTP 200` hợp lệ. | **Đạt** |
| **TC-21** | Thu ngân xem Tạm ứng & Quyết toán Nội trú | Thu ngân | Mở tab **Tạm ứng & Quyết toán Nội trú**. | Hiển thị danh sách hồ sơ nội trú cần tạm ứng/quyết toán. | Tải thành công 36 hồ sơ nội trú, không lỗi API. | **Đạt** |
| **TC-22** | Dược sĩ kiểm tra cảnh báo tồn & cận hạn | Dược sĩ | Mở **Cảnh báo Tồn kho & Cận hạn** và **Quản lý Lô thuốc**. | Cảnh báo lô hết hạn và cận hạn <=90 ngày, tồn tối thiểu. | Hiển thị đúng 12 thuốc sắp hết, 13 lô <=90 ngày, 1 lô hết hạn, 213 lô hoạt động. | **Đạt** |
| **TC-23** | Dược sĩ xuất kho cấp phát chuẩn FEFO | Dược sĩ | Mở **Đơn thuốc ngoại trú**, tìm `#788` và `#887` (của `#2191`), bấm **Xuất kho FEFO & Phát**. | Trừ tồn kho từ lô có HSD gần nhất và lưu phiếu xuất. | Xuất `#788` tạo `PX-34` trừ lô `LOT-LOW-007` (`10 -> 9`); xuất `#887` thành công. | **Đạt** |
| **TC-24** | Quản trị viên xem Nhật ký & Chính sách | Quản trị viên | Mở **Chính sách, Thông báo & Audit**. | Hiển thị cấu hình chính sách đặt lịch và nhật ký thao tác. | Tải đủ chính sách cọc, form thông báo và 30 dòng Audit Log. | **Đạt** |
| **TC-25** | Quản trị viên xếp ca khám & lịch làm việc | Quản trị viên | Mở **Ca khám & Lịch làm việc**. | Hiển thị lịch trực theo tuần, hiệu suất bác sĩ, ca khám, ngày lễ. | Hiển thị đủ lịch tuần `14/12 – 20/12/2026`, 35 bác sĩ, không lỗi. | **Đạt** |

---

## 3. Các lỗi đã phát hiện và khắc phục trong phiên kiểm thử
1. **Lỗi SQL HTTP 500 tại API `GET /benhnhan/ket-qua-kham/{id}` (`TC-03`):**
   - *Nguyên nhân:* `PatientExtrasController.php` truy vấn các cột không tồn tại trong DB hiện hành (`lk.su_dung_bhyt`, `gb.SoGiuong`, `kdt.MaKhu`, `kdt.TenKhu`).
   - *Đã sửa:* Loại bỏ `lk.su_dung_bhyt` và ánh xạ đúng `gb.MaGiuong as SoGiuong`, `kdt.id`, `kdt.ten_khu as TenKhu`. Đã kiểm chứng lại trên Flutter App với ca `#2191` (`HTTP 200`, hiển thị đầy đủ chi tiết).
2. **Cải thiện giao diện Bác sĩ (`bac_si.blade.php`, `LichKhamController.php`):**
   - Bổ sung dấu `*` bắt buộc cho trường `Nhóm bệnh lý (Danh mục bệnh viện) *`.
   - Chuẩn hóa thông báo lưu kết luận sang tiếng Việt có dấu (`"Kết luận khám và kê đơn thành công"`).

---

## 4. Kịch bản Demo trực tiếp trước Hội đồng (5–7 phút)
1. **Phút 1 — Bệnh nhân (Flutter App `127.0.0.1:8088`):** Đăng nhập `363455205` -> Thử **Trợ lý AI Gemini** hỏi triệu chứng -> Đặt lịch khám 4 bước (hoặc xem số thứ tự trực tiếp).
2. **Phút 2 — Lễ tân (`934567890`):** Check-in giữ STT cho bệnh nhân vừa đặt (hoặc đặt tại quầy) -> Duyệt thẻ BHYT.
3. **Phút 3 — Y tá (`911223344`):** Chọn bệnh nhân vừa check-in -> Đo sinh hiệu -> Lưu & tự động chuyển sang Bác sĩ.
4. **Phút 4 — Bác sĩ (`363455203`):** Chọn bệnh nhân -> Xem sinh hiệu -> Chọn mã ICD-10 -> Thử kê cặp thuốc tương tác để trình diễn cảnh báo **CDSS** -> Đổi thuốc hợp lệ -> Lưu & Ký niêm phong hồ sơ (`Bước A -> Bước B`).
5. **Phút 5 — Thu ngân (`945678901`):** Xem hóa đơn vừa sinh (đã tự áp BHYT nếu có) -> Thu tiền mặt (hoặc cho xem QR PayOS trên App Bệnh nhân).
6. **Phút 6 — Dược sĩ (`922334455`) & Bệnh nhân:** Dược sĩ bấm **Xuất kho FEFO & Phát** -> Quay lại App Bệnh nhân mở **Sổ khám bệnh -> Chi tiết lần khám** để thấy toàn bộ kết quả, đơn thuốc `Đã cấp phát` và hóa đơn `Đã thanh toán` đồng bộ tức thì.
