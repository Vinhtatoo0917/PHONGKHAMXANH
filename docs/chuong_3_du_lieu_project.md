# DỮ LIỆU CHƯƠNG 3 — PHÂN TÍCH VÀ THIẾT KẾ HỆ THỐNG (TRÍCH TỪ PROJECT PHONGKHAMXANH / MEDICCORE)

> Tài liệu này tổng hợp nội dung viết lại phần văn bản và bảng tổng hợp của **Chương 3. Phân tích và thiết kế hệ thống** dựa trên quy trình nghiệp vụ thực tế của hệ thống **MedicCore (`PHONGKHAMXANH`)**, giữ nguyên toàn bộ bộ tiêu đề mục `3.1` – `3.6`, **20 bảng đặc tả Use Case (`Bảng 3. 2` – `Bảng 3. 21`)** và **25 sơ đồ minh họa (`Hình 3. 1` – `Hình 3. 25`)** trong file Word. Văn phong được diễn đạt tự nhiên, tránh thuật ngữ kỹ thuật nặng để người không rành về công nghệ vẫn đọc hiểu dễ dàng.

---

## Nội dung đề xuất đưa vào Chương 3

### CHƯƠNG 3. PHÂN TÍCH VÀ THIẾT KẾ HỆ THỐNG

Chương này trình bày cách hệ thống quản lý bệnh viện **MedicCore** được phân tích và sắp xếp từ quy trình khám chữa bệnh thực tế. Nội dung đi từ việc xác định ai được làm những công việc gì, các yêu cầu về độ an toàn – tốc độ, cho đến các sơ đồ mô tả từng bước phối hợp giữa bệnh nhân, nhân viên bệnh viện và kho dữ liệu chung.

---

### 3.1. Phân tích yêu cầu

#### 3.1.1. Yêu cầu chức năng thiết yếu

Để công việc tại bệnh viện diễn ra nhịp nhàng mà không bị chồng chéo, hệ thống chia rõ quyền hạn và màn hình làm việc cho **9 nhóm người dùng** (gồm 8 bộ phận nhân sự làm việc trên máy tính và người bệnh sử dụng ứng dụng trên điện thoại/trình duyệt).

*(**Bảng 3. 1: Bảng phân quyền của các vai trò** — viết lại dễ hiểu, sát thực tế project)*

| Vai trò | Chức năng chính |
| :--- | :--- |
| **Quản trị viên** | Quản lý tài khoản nhân sự và phân quyền, thiết lập danh mục khoa/phòng/giường/dịch vụ/thuốc/bệnh, xếp ca khám và lịch trực 24/7, theo dõi chấm công – tính lương, xem thống kê hoạt động và kiểm tra nhật ký thao tác hệ thống. |
| **Lễ tân (Tiếp đón)** | Tiếp đón bệnh nhân đến khám trực tiếp hoặc xác nhận lịch hẹn đặt trước, tiếp nhận ca cấp cứu theo mức độ ưu tiên, tạo/cập nhật hồ sơ hành chính, kiểm tra – duyệt thẻ bảo hiểm y tế (BHYT), cấp số thứ tự và bấm gọi loa mời bệnh nhân tại sảnh chờ. |
| **Y tá (Điều dưỡng)** | Đo và ghi nhận chỉ số sinh hiệu trước khi khám (mạch, nhiệt độ, huyết áp, chiều cao, cân nặng, độ bão hòa oxy), hỗ trợ theo dõi bệnh nhân ngoại trú, sắp xếp phòng/giường bệnh và thực hiện các y lệnh chăm sóc hằng ngày cho bệnh nhân nội trú. |
| **Bác sĩ** | Xem danh sách bệnh nhân đang chờ, gọi loa mời vào phòng khám, thăm khám và chọn mã bệnh theo chuẩn quốc tế ICD-10, lập phiếu chỉ định xét nghiệm hoặc chụp chiếu, kê đơn thuốc (có cảnh báo tương tác và tồn kho), tư vấn qua cuộc gọi video, chỉ định nhập viện và theo dõi điều trị nội trú. |
| **Kỹ thuật viên Xét nghiệm** | Nhận phiếu chỉ định xét nghiệm đã hoàn tất thủ tục, xác nhận ca trực, tiếp nhận mẫu bệnh phẩm, cập nhật tiến độ xử lý mẫu, nhập kết quả xét nghiệm và cảnh báo khi có chỉ số bất thường gửi về cho bác sĩ. |
| **Kỹ thuật viên Chẩn đoán hình ảnh** | Nhận phiếu chỉ định siêu âm, X-Quang hoặc chụp chiếu, gọi loa mời bệnh nhân vào phòng, tải hình ảnh kết quả lên hệ thống, nhập mô tả chuyên môn và trả kết quả về hồ sơ bệnh án. |
| **Dược sĩ (Kho dược)** | Quản lý danh mục thuốc, nhập lô thuốc mới kèm hạn sử dụng, kiểm soát số lượng nhập – xuất – tồn kho (cảnh báo lô sắp hết hạn), cấp phát thuốc theo đơn đã thanh toán theo nguyên tắc xuất lô hết hạn trước và xử lý đơn giao thuốc tận nhà. |
| **Thu ngân** | Tra cứu các hóa đơn chờ thanh toán, kiểm tra và áp dụng mức giảm trừ bảo hiểm y tế, thu viện phí (tiền mặt, chuyển khoản hoặc quét mã QR PayOS), thu tiền tạm ứng nội trú, xử lý hoàn tiền khi xuất viện và xuất biên lai. |
| **Bệnh nhân (Ứng dụng di động)** | Quản lý hồ sơ cá nhân và người thân, nộp ảnh thẻ BHYT, tự đặt hoặc hủy lịch khám theo 4 bước, theo dõi số thứ tự đang gọi trực tiếp, xem lại sổ khám bệnh – kết quả xét nghiệm – đơn thuốc, theo dõi tiến trình nội trú, thanh toán trực tuyến qua mã QR, nhắn tin/gọi video với bác sĩ và hỏi đáp gợi ý chuyên khoa qua trợ lý ảo. |

Chi tiết các nhóm chức năng chính của từng bộ phận trong hệ thống gồm:
- **Nhóm chức năng dành cho Quản trị viên:** Quản lý tài khoản và phân quyền chặt chẽ cho toàn bộ 9 vai trò; theo dõi nhật ký thao tác để biết ai đã chỉnh sửa dữ liệu vào lúc nào; thiết lập danh mục chuyên khoa, phòng khám, phòng bệnh, giường bệnh, ca khám, dịch vụ y tế, danh mục bệnh và kho thuốc; đồng thời hỗ trợ xếp lịch trực 24/7, theo dõi chấm công – bảng lương và xem báo cáo hoạt động toàn viện.
- **Nhóm chức năng dành cho Lễ tân (Tiếp đón):** Tiếp nhận nhanh bệnh nhân đã đặt lịch trước qua mã lịch hẹn/số điện thoại/căn cước công dân hoặc đăng ký trực tiếp tại quầy; tiếp nhận và ưu tiên các ca cấp cứu lên đầu hàng đợi; đối chiếu thông tin hành chính và duyệt giấy tờ bảo hiểm y tế trước khi chuyển thông tin sang bộ phận khám và thu ngân; cấp số thứ tự và hỗ trợ gọi loa mời bệnh nhân tại sảnh chờ.
- **Nhóm chức năng dành cho Y tá (Điều dưỡng):** Tiếp nhận bệnh nhân sau bước tiếp đón để đo các chỉ số sinh hiệu cơ bản trước khi vào gặp bác sĩ; thực hiện y lệnh chăm sóc, phát thuốc và theo dõi diễn biến sức khỏe hằng ngày đối với bệnh nhân cấp cứu hoặc điều trị nội trú; hỗ trợ xếp giường trống hoặc chuyển giường khi có yêu cầu.
- **Nhóm chức năng dành cho Bác sĩ:** Xem hàng đợi bệnh nhân tại phòng khám và bấm gọi loa mời vào khám; xem lại chỉ số sinh hiệu do y tá vừa đo và lịch sử khám trước đó; chẩn đoán bệnh theo mã quốc tế ICD-10; lập phiếu chỉ định xét nghiệm hoặc chẩn đoán hình ảnh; xem trực tiếp kết quả cận lâm sàng ngay khi có; kê đơn thuốc có kiểm tra tồn kho thực tế và cảnh báo nếu hai loại thuốc kỵ nhau; tư vấn từ xa qua tin nhắn hoặc cuộc gọi video; ra quyết định nhập viện hoặc xuất viện khi người bệnh ổn định.
- **Nhóm chức năng dành cho Kỹ thuật viên Xét nghiệm & Chẩn đoán hình ảnh:** Tiếp nhận danh sách chỉ định theo đúng phòng chuyên môn, xác nhận ca trực và kiểm tra điều kiện thanh toán trước khi thực hiện (trừ trường hợp cấp cứu); nhập mã mẫu bệnh phẩm, máy thực hiện và trả chỉ số xét nghiệm (với phòng Xét nghiệm) hoặc tải hình ảnh siêu âm/X-Quang kèm kết luận (với phòng Chẩn đoán hình ảnh) để gửi ngay về cho bác sĩ và người bệnh.
- **Nhóm chức năng dành cho Dược sĩ (Kho dược):** Quản lý danh mục thuốc, nhập từng lô thuốc mới với đầy đủ số lô và hạn sử dụng, theo dõi lượng tồn kho thực tế và nhận cảnh báo sớm với các lô cận hạn (trong vòng 90 ngày); đối chiếu đơn thuốc đã thanh toán để xuất kho cấp phát đúng thứ tự lô có hạn dùng gần nhất trước, đồng thời hỗ trợ đóng gói giao thuốc tận nhà.
- **Nhóm chức năng dành cho Thu ngân:** Tra cứu các khoản chi phí phát sinh (công khám, xét nghiệm, chụp chiếu, thuốc, giường bệnh), áp dụng đúng quyền lợi giảm trừ bảo hiểm y tế, thu tiền tại quầy hoặc đối soát thanh toán chuyển khoản tự động qua mã QR PayOS; quản lý tiền tạm ứng khi bệnh nhân nhập viện, cấn trừ viện phí và xử lý hoàn tiền minh bạch lúc ra viện.
- **Nhóm chức năng dành cho Bệnh nhân (Ứng dụng di động):** Chủ động quản lý hồ sơ cho bản thân và người thân trong gia đình; gửi ảnh thẻ bảo hiểm y tế để được duyệt trước; tự đặt hoặc hủy lịch khám 4 bước theo khung giờ còn trống của bác sĩ; theo dõi số thứ tự đang khám từ xa để không phải chen chúc chờ đợi; xem lại toàn bộ kết quả khám, đơn thuốc, biểu đồ sức khỏe và tải phiếu về máy; thanh toán viện phí trực tuyến qua mã QR và tham khảo gợi ý chuyên khoa từ trợ lý ảo khi chưa rõ triệu chứng.

---

#### 3.1.2. Yêu cầu phi chức năng

Bên cạnh các tính năng nghiệp vụ, hệ thống MedicCore cần đáp ứng bốn yêu cầu nền tảng để vận hành an toàn và thuận tiện trong môi trường bệnh viện:
- **Bảo mật và phân quyền rõ ràng:** Hồ sơ bệnh án, thông tin cá nhân và hóa đơn tài chính là dữ liệu nhạy cảm nên được bảo vệ bằng cơ chế đăng nhập riêng cho từng người. Nhân viên ở bộ phận nào chỉ được phép xem và xử lý đúng công việc của bộ phận đó. Những thông tin định danh quan trọng (như số căn cước, họ tên, ngày sinh) sau khi được đối chiếu xác minh sẽ được khóa lại để tránh sửa sai, đồng thời mọi thao tác quan trọng đều được ghi vào nhật ký hệ thống để tiện kiểm tra lại khi cần.
- **Độ chính xác và nhất quán của dữ liệu:** Với các khâu dễ xảy ra sai sót khi nhiều người cùng thao tác — như giữ khung giờ đặt khám, áp dụng mức giảm bảo hiểm y tế, trừ tồn kho thuốc theo lô hay gạch nợ hóa đơn — hệ thống áp dụng cơ chế khóa tạm dữ liệu trong lúc xử lý. Nhờ vậy, hai bệnh nhân không thể đặt trùng cùng một khung giờ của bác sĩ, và một hóa đơn không bị thu tiền hai lần.
- **Phản hồi nhanh và đồng bộ tức thì:** Mọi thay đổi như bệnh nhân vừa check-in tại quầy lễ tân, y tá vừa nhập xong huyết áp, kỹ thuật viên vừa trả kết quả xét nghiệm hay thu ngân vừa xác nhận đóng tiền đều được cập nhật ngay sang màn hình của các bộ phận liên quan mà nhân viên không cần tải lại trang nhiều lần.
- **Dễ sử dụng trên nhiều thiết bị:** Trang làm việc trên máy tính của nhân viên được bố trí gọn gàng, tối ưu thao tác nhanh và tích hợp loa đọc tên – số thứ tự bằng giọng nói tiếng Việt. Ứng dụng trên điện thoại của người bệnh được thiết kế chữ rõ ràng, nút bấm thuận tiện để mọi lứa tuổi đều có thể tự đặt lịch và theo dõi kết quả.

---

### 3.2. Thiết kế use case

Phần này mô tả bức tranh tổng thể về các chức năng mà từng nhóm người dùng có thể thực hiện trên hệ thống MedicCore. Đầu tiên là sơ đồ tổng quát cho cả 9 vai trò, sau đó tách riêng từng sơ đồ cho mỗi vai trò để dễ theo dõi nhiệm vụ cụ thể của từng người.

*(Giữ nguyên toàn bộ **3.2.1** – **3.2.9** và các hình **Hình 3. 1** – **Hình 3. 10**)*

---

### 3.3. Đặc tả use case

Để làm rõ từng chức năng ở mục 3.2 hoạt động ra sao trong thực tế, phần này trình bày bảng mô tả chi tiết cho **20 nghiệp vụ cốt lõi** (`UC-01` đến `UC-20`), bao gồm: ai là người thực hiện, các bước xử lý chính, điều kiện cần có trước khi thực hiện và cách hệ thống xử lý khi gặp tình huống phát sinh.

*(Giữ nguyên toàn bộ **3.3.1** – **3.3.20** và **Bảng 3. 2** – **Bảng 3. 21**)*

---

### 3.4. Sơ đồ hoạt động

Sơ đồ hoạt động giúp hình dung trực quan từng bước đi và các nhánh rẽ điều kiện trong 7 quy trình vận hành chính của bệnh viện (từ lúc đăng nhập, đặt lịch – tiếp đón, đo sinh hiệu – khám bệnh, làm xét nghiệm – chụp chiếu, kê đơn – xuất kho thuốc, thanh toán viện phí cho đến nhập viện – xuất viện).

*(Giữ nguyên toàn bộ **3.4.1** – **3.4.7** và **Hình 3. 11** – **Hình 3. 17**)*

---

### 3.5. Sơ đồ tuần tự

Nếu sơ đồ hoạt động tập trung vào trình tự công việc thì sơ đồ tuần tự cho thấy rõ cách người dùng, màn hình làm việc và kho dữ liệu trao đổi thông tin qua lại theo từng bước thời gian trong 7 quy trình trọng tâm của hệ thống.

*(Giữ nguyên toàn bộ **3.5.1** – **3.5.7** và **Hình 3. 18** – **Hình 3. 24**)*

---

### 3.6. Thiết kế cơ sở dữ liệu

#### 3.6.1. Sơ đồ cơ sở dữ liệu

Kho dữ liệu của hệ thống MedicCore được tổ chức gồm **68 bảng thông tin** nhằm lưu trữ đầy đủ mọi nghiệp vụ của bệnh viện. Để dễ quan sát và đối chiếu, sơ đồ dưới đây thể hiện **26 bảng dữ liệu cốt lõi** cùng các đường liên kết giữa hồ sơ bệnh nhân, lịch khám, kết luận khám, chỉ định cận lâm sàng, đơn thuốc, kho thuốc, giường bệnh nội trú và hóa đơn thanh toán.

*(Giữ nguyên **Hình 3. 25: Sơ đồ cơ sở dữ liệu hệ thống MedicCore**)*
