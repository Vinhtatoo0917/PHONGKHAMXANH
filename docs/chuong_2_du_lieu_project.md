# DỮ LIỆU CHƯƠNG 2 — CÔNG NGHỆ SỬ DỤNG (TRÍCH TỪ PROJECT PHONGKHAMXANH / MEDICCORE)

> Tài liệu này tổng hợp nội dung viết lại **Chương 2. Công nghệ sử dụng** dựa trên mã nguồn thực tế của hệ thống **MedicCore (`PHONGKHAMXANH`)**, giữ nguyên bộ tiêu đề mục `2.1` – `2.6` và vị trí các hình minh họa `Hình 2. 1` – `Hình 2. 5` trong file Word báo cáo. Văn phong được diễn đạt tự nhiên, gần gũi để người không chuyên về kỹ thuật vẫn dễ dàng nắm bắt vai trò của từng công cụ trong thực tế vận hành bệnh viện.

---

## Nguồn dữ liệu đối chiếu từ project thực tế
- `phongkham-api/composer.json`: PHP `^8.3`, Laravel Framework `^13.0`, PHPUnit `^12.5.12`.
- `phongkham-api/database/phongkham_schema.sql`: Cơ sở dữ liệu quan hệ MySQL gồm **68 bảng** nghiệp vụ, khóa ngoại chặt chẽ, giao dịch khóa dữ liệu chống trùng lịch/trùng thanh toán.
- `phongkhamfy/pubspec.yaml`: Flutter & Dart SDK `^3.11.4`, tích hợp `get`, `dio`, `fl_chart`, `webview_flutter`, `image_picker`, `mobile_scanner`, `camera`, `google_mlkit_face_detection`, `geolocator`.
- `phongkham-api/app/Http/Controllers/benhnhan/AiTriageController.php`: Trợ lý ảo Google Gemini hỗ trợ bệnh nhân tra cứu triệu chứng, gợi ý chuyên khoa (`recommended_khoa`), dịch vụ (`recommended_services`) và cảnh báo dấu hiệu khẩn cấp (`is_emergency`), lưu lịch sử hội thoại trong `ai_chat_messages`.
- `phongkham-api/app/Http/Controllers/cashier/PayOSController.php`: Tích hợp cổng thanh toán PayOS tạo mã chuyển khoản VietQR, ký xác thực giao dịch bằng `HMAC-SHA256` (`checksum_key`) và tự động đối soát gạch nợ hóa đơn.

---

## Nội dung đề xuất đưa vào Chương 2

### CHƯƠNG 2. CÔNG NGHỆ SỬ DỤNG

Để hệ thống quản lý bệnh viện **MedicCore** hoạt động trơn tru giữa quầy tiếp đón, phòng khám, phòng xét nghiệm, nhà thuốc, quầy thu ngân và ứng dụng trên điện thoại của người bệnh, nhóm thực hiện đã lựa chọn những công cụ và nền tảng phổ biến, ổn định và dễ bảo trì. Chương này giải thích ngắn gọn vai trò của từng công nghệ trong việc vận hành hệ thống hằng ngày.

---

### 2.1. Visual Studio Code

Visual Studio Code (viết tắt là VS Code) là phần mềm soạn thảo dùng để viết, kiểm tra và sắp xếp toàn bộ mã nguồn của dự án. Điểm thuận lợi của công cụ này là chạy nhẹ trên máy tính thông thường, hỗ trợ nhiều ngôn ngữ khác nhau và tích hợp sẵn công cụ kiểm tra lỗi ngay trong lúc làm việc.

Trong dự án MedicCore, VS Code đóng vai trò là "bàn làm việc trung tâm" để xây dựng đồng thời cả hai phần của hệ thống: trang web làm việc dành cho nhân viên bệnh viện (`phongkham-api`) và ứng dụng điện thoại dành cho người bệnh (`phongkhamfy`). Nhờ quản lý tập trung trên cùng một môi trường, việc chỉnh sửa tính năng hay kiểm tra lỗi giữa các bộ phận diễn ra nhanh chóng và đồng bộ hơn.

*(Giữ nguyên **Hình 2. 1: Giới thiệu Visual Studio Code**)*

---

### 2.2. Framework Laravel và ngôn ngữ PHP Laravel.

Laravel (xây dựng trên ngôn ngữ PHP phiên bản 8.3+, hiện sử dụng Laravel 13 trong dự án) là bộ khung phát triển web đóng vai trò như "bộ não điều phối" ở phía máy chủ của bệnh viện. Thay vì phải viết mọi tính năng bảo mật hay kết nối dữ liệu từ đầu, Laravel cung cấp sẵn cấu trúc ngăn nắp, rõ ràng và cơ chế kiểm soát quyền truy cập chặt chẽ [3].

Trong hệ thống MedicCore, Laravel đảm nhận hai nhiệm vụ chính:
- Thứ nhất, xây dựng toàn bộ trang làm việc nội bộ trên trình duyệt máy tính cho **8 bộ phận nhân sự** gồm: Quản trị viên, Lễ tân, Y tá, Bác sĩ, Kỹ thuật viên Xét nghiệm, Kỹ thuật viên Chẩn đoán hình ảnh, Dược sĩ và Thu ngân. Mỗi vai trò khi đăng nhập chỉ nhìn thấy đúng màn hình và chức năng thuộc phần việc của mình.
- Thứ hai, đóng vai trò là cầu nối dữ liệu trung gian, tiếp nhận yêu cầu từ ứng dụng điện thoại của bệnh nhân (như đặt lịch khám, xem kết quả xét nghiệm, thanh toán hóa đơn) để xử lý và phản hồi tức thì, đồng thời tự động ghi nhận nhật ký thao tác quan trọng nhằm phục vụ kiểm tra khi cần thiết.

*(Giữ nguyên **Hình 2. 2: Framework Laravel và ngôn ngữ PHP Laravel**)*

---

### 2.3. Hệ quản trị cơ sở dữ liệu MySQL

MySQL là hệ thống lưu trữ dữ liệu có cấu trúc dạng bảng, được sử dụng rất phổ biến nhờ khả năng lưu trữ lớn, tốc độ tra cứu nhanh và hoạt động ổn định cùng với Laravel [4]. Có thể hình dung MySQL giống như "kho hồ sơ điện tử trung tâm" của toàn bệnh viện, nơi mọi thông tin đều được sắp xếp theo từng ngăn riêng biệt và liên kết chặt chẽ với nhau.

Trong dự án MedicCore, MySQL lưu giữ toàn bộ **68 bảng thông tin** phục vụ xuyên suốt hành trình khám chữa bệnh: từ tài khoản nhân viên, hồ sơ bệnh nhân, thẻ bảo hiểm y tế, lịch hẹn, chỉ số sinh hiệu, kết quả khám, phiếu xét nghiệm – chụp chiếu, đơn thuốc, lô thuốc trong kho cho đến phòng giường nội trú và hóa đơn viện phí. Hệ thống cũng áp dụng cơ chế khóa dữ liệu an toàn khi xử lý các thao tác nhạy cảm (như giữ khung giờ khám hay gạch nợ hóa đơn) để tránh tình trạng hai người đặt trùng một suất hoặc sai lệch số liệu khi nhiều phòng ban thao tác cùng lúc.

*(Giữ nguyên **Hình 2. 3: Hệ quản trị cơ sở dữ liệu Mysql**)*

---

### 2.4. Framework Flutter và ngôn ngữ Dart Flutter

Flutter (sử dụng ngôn ngữ lập trình Dart) là bộ công cụ của Google cho phép tạo ra ứng dụng di động và trình duyệt web chỉ từ một bộ mã nguồn duy nhất [5]. Ưu điểm lớn nhất của cách làm này là giao diện hiển thị đồng đều, thao tác chạm mượt mà trên cả điện thoại Android, iPhone lẫn màn hình web, giúp tiết kiệm đáng kể thời gian phát triển và bảo trì.

Trong hệ thống MedicCore, Flutter được dùng để xây dựng **Ứng dụng Bệnh nhân** (`phongkhamfy`) với giao diện trực quan, dễ thao tác cho mọi lứa tuổi. Ứng dụng hỗ trợ người bệnh tự đặt hoặc hủy lịch khám theo 4 bước, quét mã QR, chụp ảnh giấy tờ bảo hiểm y tế gửi duyệt, theo dõi số thứ tự đang gọi trực tiếp, xem biểu đồ sức khỏe cá nhân, xem lại sổ khám bệnh – đơn thuốc và thanh toán viện phí trực tuyến ngay trên điện thoại.

*(Giữ nguyên **Hình 2. 4: Framework Flutter và ngôn ngữ Dart Flutter**)*

---

### 2.5. Google Gemini API

Google Gemini API là dịch vụ trí tuệ nhân tạo do Google phát triển, có khả năng đọc hiểu câu hỏi bằng tiếng Việt tự nhiên và phản hồi lại một cách mạch lạc, dễ hiểu. Thay vì người bệnh phải tự đoán xem triệu chứng của mình thuộc chuyên khoa nào trước khi đặt lịch, trợ lý ảo sẽ hỗ trợ định hướng ban đầu ngay trên ứng dụng.

Trong hệ thống MedicCore, Google Gemini được tích hợp vào tính năng **Trợ lý tra cứu triệu chứng** dành cho bệnh nhân: người dùng chỉ cần mô tả tình trạng đang gặp phải (như sốt, đau đầu, ho kéo dài...), hệ thống sẽ gợi ý chuyên khoa phù hợp, đề xuất dịch vụ khám tham khảo và cảnh báo sớm nếu phát hiện dấu hiệu cần cấp cứu. Mọi cuộc trò chuyện đều được lưu lại để người bệnh tiện xem lại, đồng thời hệ thống luôn lưu ý rõ trợ lý ảo chỉ mang tính chất tham khảo, không thay thế việc thăm khám và chẩn đoán trực tiếp của bác sĩ.

*(Giữ nguyên **Hình 2. 5: Giới thiệu Google Gemini**)*

---

### 2.6. Cổng thanh toán PayOS

PayOS là cổng thanh toán điện tử giúp kết nối trực tiếp với hệ thống ngân hàng tại Việt Nam thông qua mã chuyển khoản VietQR [6]. Người bệnh không cần nhập tay số tài khoản hay nội dung chuyển khoản phức tạp mà chỉ cần mở ứng dụng ngân hàng trên điện thoại để quét mã là có thể hoàn tất thanh toán.

Trong hệ thống MedicCore, PayOS được tích hợp cho cả ứng dụng Bệnh nhân và màn hình làm việc của Thu ngân nhằm phục vụ việc đóng tiền khám bệnh, chi phí xét nghiệm – chụp chiếu, gói khám sức khỏe, tiền đặt cọc và tạm ứng nội trú. Ngay khi giao dịch chuyển khoản thành công, cổng thanh toán sẽ gửi thông báo xác thực an toàn về máy chủ để hệ thống tự động gạch nợ hóa đơn tức thì, giúp giảm sai sót so với kiểm tra thủ công và rút ngắn thời gian chờ đợi tại quầy thu ngân.
