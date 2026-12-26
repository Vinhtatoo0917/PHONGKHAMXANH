# DỮ LIỆU CHƯƠNG 5 — KẾT LUẬN VÀ KIẾN NGHỊ (TRÍCH TỪ PROJECT PHONGKHAMXANH / MEDICCORE)

> Tài liệu này tổng hợp nội dung viết lại **Chương 5. Kết luận và kiến nghị** dựa trên kết quả thực tế của hệ thống **MedicCore (`PHONGKHAMXANH`)**, giữ nguyên bộ tiêu đề mục `5.1` – `5.2` và `Bảng 5. 1` trong file Word báo cáo. Ngôn ngữ được viết tự nhiên, giải thích rõ các thuật ngữ chuyên môn để người không rành về công nghệ vẫn đọc hiểu trọn vẹn.

---

## Nội dung đề xuất đưa vào Chương 5

### CHƯƠNG 5. KẾT LUẬN VÀ KIẾN NGHỊ

Chương này tổng kết lại những kết quả thực tế mà đề tài “Xây dựng hệ thống quản lý bệnh viện MedicCore trên nền tảng Laravel và Flutter” đã đạt được, thẳng thắn nhìn nhận một số điểm còn hạn chế khi đối chiếu với môi trường bệnh viện lớn, đồng thời đề xuất hướng hoàn thiện trong giai đoạn tiếp theo.

---

### 5.1. Kết luận

#### 5.1.1. Các phần đã làm được

Sau quá trình tìm hiểu quy trình khám chữa bệnh thực tế, thiết kế và xây dựng phần mềm, hệ thống **MedicCore** đã hoàn thành đầy đủ các mục tiêu ban đầu với sự kết nối thông suốt giữa nhân viên y tế và người bệnh:
- **Xây dựng hoàn chỉnh hệ thống hai đầu đồng bộ:** Gồm trang làm việc trên máy tính cho **8 bộ phận nhân sự bệnh viện** (Quản trị viên, Lễ tân, Y tá, Bác sĩ, Kỹ thuật viên Xét nghiệm, Kỹ thuật viên Chẩn đoán hình ảnh, Dược sĩ và Thu ngân) cùng ứng dụng trên điện thoại và trình duyệt web cho **Bệnh nhân**, tất cả dùng chung một kho dữ liệu tập trung gồm **68 bảng thông tin**.
- **Số hóa khép kín quy trình khám ngoại trú và nội trú:** Từ lúc bệnh nhân tự đặt lịch khám 4 bước trên điện thoại, đến quầy lễ tân check-in hoặc tiếp nhận ca cấp cứu ưu tiên, kiểm tra duyệt thẻ bảo hiểm y tế, y tá đo sinh hiệu, bác sĩ khám chẩn đoán theo mã bệnh quốc tế ICD-10, chỉ định và trả kết quả xét nghiệm – chụp chiếu, kê đơn có kiểm tra tồn kho và cảnh báo thuốc kỵ nhau, cấp phát thuốc ưu tiên lô sắp hết hạn trước (FEFO), cho đến sắp xếp giường bệnh nội trú và làm thủ tục ra viện.
- **Tích hợp các tiện ích hỗ trợ thực tế:** Hỗ trợ thanh toán chuyển khoản nhanh qua mã QR (PayOS) giúp tự động gạch nợ hóa đơn mà thu ngân không phải đối chiếu thủ công; tích hợp trợ lý ảo hỏi đáp triệu chứng bằng tiếng Việt (Google Gemini) giúp người bệnh chọn đúng chuyên khoa; tích hợp loa đọc tên và số thứ tự bằng giọng nói tiếng Việt tại khu vực chờ.
- **Kiểm thử kỹ lưỡng trước khi nghiệm thu:** Hệ thống đã vượt qua **30 bài kiểm thử tự động phía máy chủ**, **25 bài kiểm thử giao diện ứng dụng di động** và **25 kịch bản vận hành thực tế** trên đầy đủ 9 vai trò người dùng, đảm bảo số liệu chính xác và không xảy ra tình trạng trùng lịch khám hay thu tiền hai lần.

*(**Bảng 5. 1: Đánh giá mức độ hoàn thành các chức năng của hệ thống**)*

| STT | Phân hệ chức năng | Nội dung đã hoàn thiện | Mức độ |
| :---: | :--- | :--- | :---: |
| **1** | **Phân hệ Bệnh nhân (Ứng dụng di động)** | Đăng ký/đăng nhập, đặt hoặc hủy lịch khám 4 bước, theo dõi số thứ tự trực tiếp, xem sổ khám bệnh – kết quả – đơn thuốc, nộp thẻ BHYT, thanh toán mã QR PayOS và hỏi đáp trợ lý ảo. | **Hoàn thành** |
| **2** | **Phân hệ Lễ tân / Tiếp đón** | Tiếp nhận khách đặt lịch và khách vãng lai, tiếp nhận ca cấp cứu ưu tiên, bấm gọi loa mời bệnh nhân tại sảnh chờ, kiểm tra và duyệt hồ sơ thẻ BHYT. | **Hoàn thành** |
| **3** | **Phân hệ Y tá / Điều dưỡng** | Đo và lưu chỉ số sinh hiệu trước khi khám, sắp xếp hoặc chuyển giường bệnh nội trú, thực hiện y lệnh chăm sóc hằng ngày. | **Hoàn thành** |
| **4** | **Phân hệ Bác sĩ** | Khám lâm sàng và chẩn đoán theo mã bệnh ICD-10, lập phiếu chỉ định xét nghiệm/chụp chiếu, kê đơn có kiểm tra tương tác thuốc và tồn kho, chỉ định nhập/xuất viện. | **Hoàn thành** |
| **5** | **Phân hệ KTV Xét nghiệm & CĐHA** | Tiếp nhận phiếu chỉ định đã thanh toán (hoặc cấp cứu), nhập chỉ số xét nghiệm, cảnh báo kết quả nguy hiểm, tải ảnh siêu âm/X-Quang và trả kết luận. | **Hoàn thành** |
| **6** | **Phân hệ Dược sĩ (Kho dược)** | Quản lý danh mục thuốc, nhập lô thuốc mới, cảnh báo lô sắp hết hạn trong 90 ngày và xuất kho cấp phát đúng thứ tự lô hết hạn gần nhất trước (FEFO). | **Hoàn thành** |
| **7** | **Phân hệ Thu ngân** | Tổng hợp hóa đơn khám – cận lâm sàng – thuốc, áp dụng giảm trừ BHYT, thu tiền mặt/chuyển khoản/PayOS, thu tạm ứng nội trú và xử lý hoàn tiền. | **Hoàn thành** |
| **8** | **Phân hệ Quản trị viên** | Quản lý tài khoản và phân quyền 9 vai trò, thiết lập danh mục khoa/phòng/giường/dịch vụ, xếp ca khám và lịch trực 24/7, chấm công – tính lương và xem nhật ký thao tác. | **Hoàn thành** |

#### 5.1.2. Các phần chưa làm được

Bên cạnh các chức năng cốt lõi đã vận hành ổn định, đối chiếu với thực tế tại các bệnh viện quy mô lớn thì hệ thống vẫn còn một số hạn chế cần tiếp tục hoàn thiện:
- **Chưa kết nối trực tiếp với máy xét nghiệm và máy chụp chiếu chuyên dụng:** Hiện tại, kỹ thuật viên vẫn thao tác nhập chỉ số xét nghiệm và tải tệp hình ảnh lên phần mềm thông qua màn hình web, chưa lấy số liệu tự động trực tiếp từ phần cứng máy xét nghiệm hay hệ thống lưu trữ ảnh y khoa chuyên sâu của bệnh viện.
- **Một số tính năng mở rộng mới dừng ở mức mô phỏng quy trình:** Dịch vụ đặt giao thuốc tận nhà chưa kết nối trực tiếp với đơn vị vận chuyển bên ngoài, và việc xem trực tiếp tệp ảnh y khoa độ phân giải cao trên điện thoại vẫn cần tối ưu thêm khi triển khai thực tế.
- **Chưa tích hợp chữ ký số chuyên dụng và liên thông cổng Bảo hiểm xã hội quốc gia:** Việc ký xác thực hồ sơ bệnh án điện tử bằng thiết bị chữ ký số (USB Token) và gửi dữ liệu quyết toán tự động lên Cổng giám định BHYT quốc gia chưa được kết nối trực tiếp trong phạm vi đồ án này.

---

### 5.2. Kiến nghị

Để hệ thống **MedicCore** có thể áp dụng rộng rãi vào thực tế và đáp ứng đầy đủ các quy định chuyển đổi số ngành y tế trong thời gian tới, nhóm thực hiện đề xuất bốn hướng phát triển tiếp theo:
- **Kết nối tự động với thiết bị xét nghiệm và chẩn đoán hình ảnh:** Bổ sung chuẩn trao đổi dữ liệu y tế quốc tế (HL7/FHIR và DICOM) để kết quả từ máy xét nghiệm, máy siêu âm hay X-Quang tự động truyền thẳng vào hồ sơ bệnh nhân, giúp kỹ thuật viên không phải nhập tay.
- **Tích hợp chữ ký số và liên thông BHYT trực tiếp:** Bổ sung tính năng ký số cho bác sĩ trên hồ sơ bệnh án điện tử và hoàn thiện xuất tệp dữ liệu đạt chuẩn để gửi trực tiếp lên Cổng giám định Bảo hiểm xã hội Việt Nam.
- **Mở rộng kết nối giao nhận thuốc và theo dõi sức khỏe dài hạn:** Kết nối thêm các đơn vị giao hàng thực tế cho dịch vụ giao thuốc tận nhà và bổ sung biểu đồ theo dõi chỉ số sức khỏe theo thời gian (huyết áp, đường huyết...) cho bệnh nhân điều trị ngoại trú lâu dài.
- **Triển khai trên hạ tầng máy chủ đám mây kèm sao lưu tự động:** Đưa hệ thống lên môi trường máy chủ trực tuyến ổn định kết hợp sao lưu dữ liệu tự động hằng ngày để đảm bảo an toàn thông tin và sẵn sàng phục hồi nhanh nếu có sự cố.
