# DỮ LIỆU CHƯƠNG 4 — CÀI ĐẶT CHƯƠNG TRÌNH (TRÍCH TỪ PROJECT PHONGKHAMXANH / MEDICCORE)

> Tài liệu này tổng hợp nội dung viết lại **Chương 4. Cài đặt chương trình** dựa trên hệ thống thực tế **MedicCore (`PHONGKHAMXANH`)**, giữ nguyên toàn bộ cấu trúc đề mục `4.1` – `4.8` và **12 ảnh chụp màn hình thực tế (`Hình 4. 1` – `Hình 4. 12`)** trong file Word. Ngôn ngữ được viết tự nhiên, mạch lạc để người không rành về công nghệ vẫn hình dung được cách hệ thống vận hành từng bước tại bệnh viện và kết quả kiểm thử thực tế.

---

## Nguồn dữ liệu đối chiếu từ project thực tế
- **Web Portal & Máy chủ (`phongkham-api`)**: Cổng làm việc cho 8 bộ phận nhân viên bệnh viện và bộ kiểm thử tự động (`BusinessWorkflowStabilityTest`, `FourActorIntegrationTest`, `PatientEnterpriseFeaturesTest`, `PatientSecurityHardeningTest`, `WebAttendanceBlockTest`, `BlockerRemediationSupTest`, `SupplementaryAuditFixesTest`).
- **Ứng dụng Bệnh nhân (`phongkhamfy`)**: Ứng dụng đa nền tảng Flutter (23 màn hình) cùng bộ kiểm thử giao diện (`patient_core_screens_test`, `patient_enterprise_ui_test`, `four_actor_ui_flow_test`, `reception_screens_test`, `doctor_screens_test`, `admin_screens_test`, `face_feature_extractor_test`).
- **Bộ tài khoản kiểm thử thực tế (`TAI_KHOAN_TEST.md`, mật khẩu chung `123456`)**: Quản trị viên (`967287418`), Lễ tân (`934567890`), Bác sĩ (`363455203`), Y tá (`911223344`), KTV Xét nghiệm (`933445566`), KTV CĐHA (`944556677`), Dược sĩ (`922334455`), Thu ngân (`945678901`), Bệnh nhân (`363455205`).

---

## Nội dung đề xuất đưa vào Chương 4

### CHƯƠNG 4. CÀI ĐẶT CHƯƠNG TRÌNH

Chương này giới thiệu cách hệ thống **MedicCore** được đưa vào vận hành thực tế, kèm theo hình ảnh màn hình qua từng bước của quy trình khám chữa bệnh (từ lúc người bệnh đặt lịch trên điện thoại cho đến khi hoàn tất thanh toán, nhận thuốc) và kết quả kiểm thử toàn diện trên cả 9 vai trò người dùng.

---

### 4.1. Triển khai hệ thống

#### 4.1.1. Quy trình phát triển và triển khai hệ thống

Hệ thống quản lý bệnh viện MedicCore được xây dựng từng bước dựa trên quy trình khám chữa bệnh thực tế, hướng tới sự đơn giản, dễ sử dụng cho cả nhân viên y tế và người bệnh:
- Khảo sát và chuẩn hóa quy trình làm việc của 9 bộ phận trong bệnh viện (Quản trị viên, Lễ tân, Y tá, Bác sĩ, Kỹ thuật viên Xét nghiệm, Kỹ thuật viên Chẩn đoán hình ảnh, Dược sĩ, Thu ngân và Bệnh nhân) ở cả khám ngoại trú và điều trị nội trú.
- Thiết kế nơi lưu trữ dữ liệu tập trung (gồm 68 bảng thông tin) giúp kết nối xuyên suốt từ lúc đặt lịch, tiếp đón, khám bệnh, làm xét nghiệm, nhận thuốc đến thanh toán viện phí; đồng thời ngăn ngừa tình trạng trùng lịch hoặc sai lệch số liệu khi nhiều người thao tác cùng lúc.
- Xây dựng trang web làm việc dành riêng cho đội ngũ nhân viên bệnh viện (sử dụng trên máy tính tại quầy tiếp đón, phòng khám, nhà thuốc và quầy thu ngân).
- Phát triển ứng dụng trên điện thoại và trình duyệt web dành cho Bệnh nhân để chủ động đặt lịch khám, theo dõi số thứ tự, xem kết quả khám và thanh toán trực tuyến.
- Kiểm tra kỹ lưỡng từng luồng nghiệp vụ từ lúc bệnh nhân đăng ký đến khi hoàn tất khám và nhận thuốc để đảm bảo hệ thống vận hành ổn định, chính xác trước khi đưa vào sử dụng.

#### 4.1.2. Điều kiện vận hành và cài đặt hệ thống

**a) Yêu cầu thiết bị để sử dụng và vận hành:**
- Máy tính thông thường chạy Windows hoặc macOS (bộ nhớ RAM từ 8 GB trở lên) để chạy hệ thống quản lý và phục vụ nhân viên làm việc tại bệnh viện.
- Điện thoại thông minh (Android hoặc iPhone) hoặc trình duyệt web có kết nối mạng dành cho Bệnh nhân.
- Hệ thống lưu trữ dữ liệu trung tâm (MySQL) và bộ công cụ chạy trang web quản lý (Laravel) cùng ứng dụng di động (Flutter).

**b) Thiết lập hệ thống quản lý và dữ liệu bệnh viện:**
- Kết nối trang web quản lý và ứng dụng bệnh nhân về cùng một kho dữ liệu chung để mọi thông tin (lịch hẹn, kết quả khám, đơn thuốc, hóa đơn) được cập nhật tức thì.
- Khởi tạo sẵn 68 bảng dữ liệu phục vụ đầy đủ các nghiệp vụ như: tài khoản nhân sự, hồ sơ bệnh nhân, bảo hiểm y tế, lịch khám, chỉ số sinh hiệu, kết luận khám, đơn thuốc, kho thuốc, giường bệnh và hóa đơn.
- Thiết lập cơ chế bảo mật đăng nhập theo từng vai trò (bác sĩ chỉ xem và xử lý phần khám bệnh, thu ngân chỉ thu viện phí, dược sĩ quản lý cấp phát thuốc...) và tự động nhắc khi có kết quả xét nghiệm bất thường hoặc giải phóng các lịch hẹn quá hạn.

**c) Kết nối các tiện ích hỗ trợ thanh toán và tra cứu thông minh:**
- **Thanh toán chuyển khoản tự động (PayOS):** Kết nối cổng thanh toán để tạo mã QR cho bệnh nhân quét trực tiếp; ngay khi chuyển khoản thành công, hệ thống tự động gạch nợ hóa đơn mà thu ngân không cần xác nhận thủ công.
- **Trợ lý ảo tra cứu triệu chứng (Google Gemini):** Tích hợp trợ lý hỏi đáp thông minh giúp bệnh nhân tham khảo thông tin triệu chứng ban đầu và gợi ý chuyên khoa phù hợp trước khi đặt lịch.
- **Loa gọi số tự động bằng giọng nói tiếng Việt:** Hỗ trợ đọc tên và số thứ tự của bệnh nhân qua loa tại sảnh chờ, phòng khám và khu vực cận lâm sàng.

---

### 4.2. Nghiệp vụ Đặt lịch khám trực tuyến & Tiếp đón Check-in

#### 4.2.1. Bước 1: Đăng nhập & Trang chủ ứng dụng Bệnh nhân (Mobile)

*(Giữ nguyên **Hình 4. 1: Màn hình đăng nhập ứng dụng Bệnh nhân (Flutter)**)*

Người bệnh mở ứng dụng MedicCore trên điện thoại, nhập số điện thoại và mật khẩu để đăng nhập. Với người mới sử dụng lần đầu, màn hình cho phép đăng ký tài khoản nhanh hoặc khôi phục lại mật khẩu qua mã xác nhận một lần (OTP) nếu lỡ quên.

#### 4.2.2. Bước 2: Màn hình Trang chủ & Tiện ích Bệnh nhân (Mobile)

*(Giữ nguyên **Hình 4. 2: Trang chủ ứng dụng Bệnh nhân (Flutter)**)*

Sau khi đăng nhập, Trang chủ hiển thị gọn gàng các tiện ích người bệnh hay dùng nhất: Đặt lịch khám, Đăng ký gói khám sức khỏe, Trợ lý ảo tra cứu triệu chứng, Tra cứu danh mục bệnh và thẻ nhắc việc sau khi khám xong (giúp bệnh nhân biết cần đóng tiền hay đến quầy nào nhận thuốc).

#### 4.2.3. Bước 3: Đặt lịch khám 4 bước theo thời gian thực (Mobile)

*(Giữ nguyên **Hình 4. 3: Màn hình đặt lịch khám bệnh 4 bước trên điện thoại**)*

Người bệnh thực hiện đặt lịch theo 4 bước rõ ràng: chọn hồ sơ người đi khám (bản thân hoặc người thân trong gia đình), chọn hình thức khám mới/tái khám và đối tượng ưu tiên (người cao tuổi, phụ nữ mang thai, trẻ em...), chọn chuyên khoa – bác sĩ – khung giờ còn trống rồi xác nhận đặt lịch.

#### 4.2.4. Bước 4: Lễ tân tiếp nhận, Check-in & Duyệt thẻ BHYT (Web Portal)

*(Giữ nguyên **Hình 4. 4: Giao diện Lễ tân Check-in lịch hẹn & Duyệt thẻ BHYT**)*

Khi người bệnh đến bệnh viện, nhân viên Lễ tân chỉ cần tìm theo số điện thoại, căn cước công dân hoặc mã lịch hẹn để xác nhận có mặt (Check-in). Hệ thống lập tức cấp số thứ tự vào phòng khám, đồng thời cho phép Lễ tân đối chiếu và duyệt thẻ bảo hiểm y tế (BHYT) để thông tin giảm trừ tự động chuyển sang quầy Thu ngân.

#### 4.2.5. Bước 5: Bệnh nhân theo dõi số thứ tự trực tiếp (Mobile)

*(Giữ nguyên **Hình 4. 5: Màn hình theo dõi số thứ tự trực tiếp của Bệnh nhân**)*

Ngay sau khi Check-in, người bệnh có thể ngồi chờ thoải mái và theo dõi trực tiếp số thứ tự của mình cùng bảng chờ phòng khám trên điện thoại, biết chính xác còn bao nhiêu lượt nữa sẽ tới mình mà không cần đứng chen chúc trước cửa phòng.

---

### 4.3. Nghiệp vụ Đo sinh hiệu, Khám bệnh ICD-10 & Chỉ định CLS

#### 4.3.1. Bước 1: Y tá đo & ghi nhận chỉ số sinh hiệu trước khám

*(Giữ nguyên **Hình 4. 6: Giao diện Y tá đo chỉ số sinh hiệu trước khám**)*

Tại khu vực điều dưỡng, Y tá tiếp nhận người bệnh vừa Check-in để đo các chỉ số cơ bản gồm mạch, huyết áp, nhiệt độ cơ thể, nhịp thở, độ bão hòa oxy, chiều cao và cân nặng. Dữ liệu sau khi lưu sẽ xuất hiện ngay trên màn hình của Bác sĩ trước khi bệnh nhân bước vào phòng khám.

#### 4.3.2. Bước 2: Bác sĩ khám lâm sàng, chẩn đoán ICD-10, chỉ định CLS & kê đơn

*(Giữ nguyên **Hình 4. 7: Giao diện Bác sĩ khám bệnh, chẩn đoán ICD-10 & chỉ định CLS**)*

Bác sĩ bấm gọi loa mời bệnh nhân vào phòng, xem nhanh các chỉ số sinh hiệu vừa đo, thăm khám và chọn mã bệnh chính/bệnh kèm theo chuẩn quốc tế ICD-10. Nếu cần làm thêm xét nghiệm máu, siêu âm hay chụp X-Quang, bác sĩ tích chọn dịch vụ ngay bên cạnh để lập phiếu chỉ định; khi đã có đủ cơ sở, bác sĩ kê đơn thuốc với cơ chế tự động kiểm tra tồn kho và cảnh báo nếu có hai loại thuốc kỵ nhau.

---

### 4.4. Nghiệp vụ Thực hiện & Trả kết quả Cận lâm sàng

#### 4.4.1. Bước 1: KTV Xét nghiệm tiếp nhận mẫu & trả kết quả

*(Giữ nguyên **Hình 4. 8: Giao diện KTV Xét nghiệm tiếp nhận mẫu & nhập kết quả**)*

Các phiếu xét nghiệm sau khi được thanh toán (hoặc thuộc diện cấp cứu) sẽ tự động hiện lên màn hình của Kỹ thuật viên Xét nghiệm theo mức độ ưu tiên. Kỹ thuật viên tiếp nhận mẫu bệnh phẩm, nhập các chỉ số đo được và gửi kết quả; nếu có chỉ số vượt ngưỡng nguy hiểm, hệ thống sẽ đánh dấu nổi bật để bác sĩ chú ý xử lý kịp thời.

#### 4.4.2. Bước 2: KTV CĐHA thực hiện chụp chiếu & trả kết quả hình ảnh

*(Giữ nguyên **Hình 4. 9: Giao diện KTV Chẩn đoán hình ảnh trả kết quả**)*

Tương tự, Kỹ thuật viên Chẩn đoán hình ảnh (siêu âm, X-Quang, nội soi...) xem hàng chờ theo thứ tự ưu tiên, bấm gọi loa mời bệnh nhân vào phòng, thực hiện chụp chiếu rồi tải hình ảnh kèm mô tả kết luận lên hệ thống. Kết quả được đồng bộ ngay về hồ sơ để Bác sĩ đọc và Bệnh nhân có thể xem lại trên điện thoại.

---

### 4.5. Nghiệp vụ Thanh toán viện phí, BHYT & PayOS

#### 4.5.1. Thu ngân xử lý hóa đơn chờ thu, áp dụng BHYT & thu tiền

*(Giữ nguyên **Hình 4. 10: Giao diện Thu ngân xử lý hóa đơn chưa thu & áp dụng BHYT**)*

Mọi chi phí phát sinh như tiền khám, xét nghiệm, chụp chiếu và tiền thuốc được tổng hợp tự động vào danh sách chờ thu của Thu ngân. Thu ngân kiểm tra lại mức hưởng bảo hiểm y tế đã được duyệt để hệ thống tự trừ phần quỹ chi trả, sau đó thu phần còn lại bằng tiền mặt, chuyển khoản hoặc tạo mã VietQR (PayOS). Ngay khi người bệnh chuyển khoản xong, hóa đơn tự động chuyển sang trạng thái đã thanh toán và in biên lai.

---

### 4.6. Nghiệp vụ Xuất kho & Cấp phát thuốc chuẩn FEFO

#### 4.6.1. Dược sĩ duyệt đơn thuốc đã thanh toán & xuất kho theo lô FEFO

*(Giữ nguyên **Hình 4. 11: Giao diện Dược sĩ duyệt đơn & xuất kho thuốc theo chuẩn FEFO**)*

Đơn thuốc sau khi hoàn tất thanh toán sẽ chuyển ngay sang quầy Dược. Hệ thống tự động kiểm tra tồn kho và chọn xuất từ những lô thuốc có hạn sử dụng gần nhất trước (nguyên tắc FEFO) nhằm tránh tình trạng thuốc tồn lâu bị hết hạn, đồng thời ghi nhận đầy đủ lịch sử xuất kho và hướng dẫn sử dụng in trên nhãn thuốc phát cho bệnh nhân.

---

### 4.7. Nghiệp vụ Quản trị ca khám, Lịch làm việc & Nhân sự

#### 4.7.1. Quản trị viên cấu hình ca khám & xếp lịch làm việc bác sĩ

*(Giữ nguyên **Hình 4. 12: Giao diện Quản trị viên xếp ca khám & lịch làm việc**)*

Thông qua bảng điều phối trung tâm, Quản trị viên và Trưởng khoa có thể thiết lập các ca khám trong ngày, phân công bác sĩ và điều dưỡng vào từng phòng khám theo tuần, xếp lịch trực 24/7 cũng như theo dõi chấm công và bảng lương. Lịch làm việc vừa sắp xếp sẽ hiển thị ngay lên ứng dụng điện thoại để bệnh nhân chọn khung giờ đặt khám chính xác.

---

### 4.8. Kiểm thử hệ thống

Để đảm bảo hệ thống **MedicCore** hoạt động ổn định, không bị lỗi vặt hay sai lệch số liệu khi nhiều bộ phận cùng sử dụng, nhóm thực hiện đã kiểm thử đồng bộ trên cả hai mặt: chạy **30 bài kiểm thử tự động phía máy chủ** cùng **25 bài kiểm thử giao diện ứng dụng di động**, đồng thời kiểm thử trực tiếp **25 kịch bản nghiệp vụ thực tế** xuyên suốt 9 vai trò người dùng (với bộ tài khoản mẫu: Quản trị viên `967287418`, Lễ tân `934567890`, Bác sĩ `363455203`, Y tá `911223344`, KTV Xét nghiệm `933445566`, KTV CĐHA `944556677`, Dược sĩ `922334455`, Thu ngân `945678901`, Bệnh nhân `363455205`, mật khẩu `123456`).

*(**Bảng 4. 1: Bảng danh sách kịch bản kiểm thử hệ thống MedicCore** — viết lại hoàn toàn dễ hiểu, không dùng tên bảng/cột kỹ thuật)*

| Mã TC | Tên kịch bản kiểm thử | Các bước thực hiện | Kết quả mong đợi | Kết quả |
| :--- | :--- | :--- | :--- | :--- |
| **TC-01** | Đăng nhập hệ thống hợp lệ | Nhập số điện thoại `363455205` (hoặc số nhân viên) và mật khẩu `123456`, sau đó bấm Đăng nhập. | Hệ thống xác nhận đúng tài khoản và mở đúng màn hình làm việc theo vai trò tương ứng. | **Đạt** |
| **TC-02** | Chặn đăng nhập sai mật khẩu hoặc tài khoản bị khóa | Nhập sai mật khẩu hoặc đăng nhập bằng tài khoản đang bị khóa, sau đó bấm Đăng nhập. | Hệ thống từ chối truy cập và hiển thị thông báo lỗi rõ ràng để người dùng biết lý do. | **Đạt** |
| **TC-03** | Đăng ký tài khoản Bệnh nhân mới | Trên ứng dụng điện thoại, chọn Đăng ký, nhập họ tên, số điện thoại mới, email, mật khẩu rồi xác nhận. | Tạo thành công tài khoản và hồ sơ bệnh nhân mới; nếu số điện thoại đã tồn tại thì báo lỗi không cho trùng. | **Đạt** |
| **TC-04** | Đặt lịch khám trực tuyến 4 bước | Bệnh nhân chọn hồ sơ, chuyên khoa, bác sĩ và một khung giờ còn trống rồi bấm xác nhận đặt lịch. | Lưu lịch khám thành công và tự động trừ 1 suất trống của khung giờ đó để người khác không đặt trùng. | **Đạt** |
| **TC-05** | Hủy lịch khám và mở lại khung giờ | Bệnh nhân mở lịch khám đang chờ, bấm Hủy lịch và xác nhận. | Trạng thái lịch chuyển sang Đã hủy và khung giờ vừa hủy được mở lại ngay cho người bệnh khác đặt. | **Đạt** |
| **TC-06** | Tra cứu triệu chứng bằng trợ lý ảo | Bệnh nhân mở mục Tra cứu bằng AI, nhập triệu chứng (ví dụ: đau đầu, sốt nhẹ) rồi gửi. | Trợ lý ảo Google Gemini phản hồi gợi ý tham khảo và đề xuất chuyên khoa khám phù hợp. | **Đạt** |
| **TC-07** | Nộp hồ sơ thẻ BHYT trên ứng dụng | Bệnh nhân vào mục Hồ sơ BHYT, nhập số thẻ, nơi đăng ký khám ban đầu, chụp ảnh thẻ và gửi duyệt. | Thông tin và ảnh thẻ được lưu lại và chuyển ngay sang danh sách chờ Lễ tân kiểm tra duyệt. | **Đạt** |
| **TC-08** | Lễ tân Check-in lịch hẹn đặt trước | Lễ tân tìm kiếm mã lịch hẹn hoặc số điện thoại của bệnh nhân, kiểm tra thông tin rồi bấm Xác nhận Check-in. | Hệ thống ghi nhận giờ có mặt, cấp số thứ tự và đưa bệnh nhân vào hàng đợi phòng khám. | **Đạt** |
| **TC-09** | Tiếp nhận ca Cấp cứu ưu tiên | Lễ tân mở mục Tiếp nhận Cấp cứu, chọn mức độ khẩn cấp và tình trạng ban đầu rồi lưu hồ sơ. | Tạo hồ sơ cấp cứu, tự động đẩy bệnh nhân lên đầu hàng đợi Bác sĩ và cho phép xếp giường ngay. | **Đạt** |
| **TC-10** | Lễ tân kiểm tra và duyệt thẻ BHYT | Lễ tân đối chiếu thông tin thẻ BHYT mà bệnh nhân đã nộp rồi bấm Duyệt thẻ BHYT. | Trạng thái thẻ chuyển sang Đã duyệt, đồng bộ sang quầy Thu ngân để giảm trừ và báo về điện thoại bệnh nhân. | **Đạt** |
| **TC-11** | Y tá đo chỉ số sinh hiệu trước khám | Y tá chọn bệnh nhân chờ đo sinh hiệu, nhập mạch, huyết áp, nhiệt độ, nhịp thở, SpO2 rồi lưu. | Các chỉ số được lưu đầy đủ và hiển thị tức thì trên màn hình khám của Bác sĩ. | **Đạt** |
| **TC-12** | Y tá xếp giường và chuyển giường nội trú | Y tá chọn bệnh nhân có chỉ định nhập viện, chọn phòng và giường trống (hoặc chuyển sang giường mới). | Giường được gán cho bệnh nhân, cập nhật trạng thái đang sử dụng và lưu lại lịch sử chuyển giường. | **Đạt** |
| **TC-13** | Bác sĩ khám bệnh và chẩn đoán ICD-10 | Bác sĩ bấm gọi loa mời bệnh nhân vào phòng, chọn mã bệnh chính/phụ theo chuẩn ICD-10 và nhập kết luận. | Kết luận khám được lưu vào hồ sơ và hiển thị ngay trên Sổ khám bệnh trong ứng dụng của Bệnh nhân. | **Đạt** |
| **TC-14** | Bác sĩ chỉ định xét nghiệm và chụp chiếu | Tại màn hình khám, Bác sĩ tích chọn các dịch vụ cần làm (như Công thức máu, Siêu âm...) rồi lưu phiếu. | Tạo phiếu chỉ định gửi sang phòng Cận lâm sàng và tự động cộng chi phí vào hóa đơn chờ thu. | **Đạt** |
| **TC-15** | Bác sĩ kê đơn và kiểm tra tương tác thuốc | Bác sĩ tìm thuốc trong kho, nhập liều dùng, số lượng rồi xác nhận kê đơn. | Hệ thống chặn kê nếu vượt quá số lượng tồn kho và bật cảnh báo ngay nếu phát hiện hai thuốc kỵ nhau. | **Đạt** |
| **TC-16** | Bác sĩ chỉ định nhập viện hoặc xuất viện | Bác sĩ chọn chuyển điều trị nội trú (hoặc lập phiếu xuất viện khi bệnh nhân ổn định) rồi lưu. | Hồ sơ nhập/xuất viện được tạo chính xác, cập nhật trạng thái điều trị và giải phóng giường khi ra viện. | **Đạt** |
| **TC-17** | KTV Xét nghiệm nhận mẫu và trả kết quả | KTV Xét nghiệm chọn phiếu đã thanh toán, nhập mã mẫu, máy xét nghiệm và kết quả đo rồi bấm Trả kết quả. | Kết quả hiển thị ngay trên màn hình Bác sĩ và ứng dụng Bệnh nhân (đánh dấu nổi bật nếu vượt ngưỡng nguy hiểm). | **Đạt** |
| **TC-18** | KTV CĐHA tải ảnh và trả kết luận | KTV CĐHA gọi loa mời bệnh nhân, tải ảnh siêu âm/X-Quang và nhập kết luận chuyên môn rồi trả kết quả. | Hình ảnh và kết luận được lưu đầy đủ và đồng bộ tức thì lên hồ sơ bệnh án. | **Đạt** |
| **TC-19** | Thu ngân áp BHYT và thu tiền tại quầy | Thu ngân chọn hóa đơn chờ thu, kiểm tra mức giảm trừ BHYT, chọn Tiền mặt hoặc Chuyển khoản rồi xác nhận thu. | Hệ thống lưu giao dịch, chuyển hóa đơn sang Đã thanh toán và cho phép in biên lai thu tiền. | **Đạt** |
| **TC-20** | Thanh toán trực tuyến qua mã QR PayOS | Bệnh nhân hoặc Thu ngân chọn thanh toán PayOS và quét mã VietQR trên ứng dụng ngân hàng. | Hệ thống nhận xác nhận từ PayOS, tự động gạch nợ hóa đơn và ngăn ghi nhận trùng hai lần. | **Đạt** |
| **TC-21** | Thu tạm ứng nội trú và xử lý hoàn tiền | Thu ngân lập phiếu thu tiền tạm ứng khi bệnh nhân nhập viện và duyệt yêu cầu hoàn tiền chênh lệch khi ra viện. | Cập nhật chính xác số dư tạm ứng đã đóng, số tiền cấn trừ và trạng thái hoàn tiền minh bạch. | **Đạt** |
| **TC-22** | Dược sĩ nhập lô thuốc và cảnh báo cận hạn | Dược sĩ nhập lô thuốc mới (số lô, hạn sử dụng, số lượng) vào kho rồi lưu. | Cộng dồn chính xác tồn kho và tự động cảnh báo các lô đã hết hạn hoặc sắp hết hạn trong 90 ngày. | **Đạt** |
| **TC-23** | Dược sĩ xuất kho cấp phát chuẩn FEFO | Dược sĩ chọn đơn thuốc đã thanh toán và bấm Xuất kho cấp phát. | Hệ thống tự động trừ tồn kho từ lô có hạn dùng gần nhất trước (FEFO) và lưu lại lịch sử xuất kho. | **Đạt** |
| **TC-24** | Quản trị viên phân quyền và xem nhật ký | Quản trị viên tạo/sửa tài khoản nhân sự theo vai trò, gán khoa/phòng và mở xem nhật ký thao tác. | Quyền truy cập có hiệu lực ngay và mọi thao tác quan trọng đều được ghi nhận đầy đủ để tra cứu. | **Đạt** |
| **TC-25** | Quản trị viên xếp ca khám và tính lương | Quản trị viên tạo ca khám, xếp lịch làm việc/ca trực 24/7 và tổng hợp bảng chấm công tháng. | Lịch khám hiển thị đúng cho bệnh nhân đặt hẹn trên điện thoại và bảng lương được tổng hợp chính xác. | **Đạt** |
