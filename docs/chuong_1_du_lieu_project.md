# DỮ LIỆU CHƯƠNG 1 — TỔNG QUAN ĐỀ TÀI (TRÍCH XUẤT TỪ PROJECT `PHONGKHAMXANH`)

> **Nguồn đối chiếu trực tiếp trong workspace:** `AI_HANDOFF.md`, `AI_HANDOFF_PATIENT_APP.md`, `QUY_TRINH_NGHIEP_VU_WEBSITE.md`, `phongkham_schema.sql`, `phongkham-api/composer.json`, `phongkhamfy/pubspec.yaml`.

---

## I. Tóm tắt dữ liệu thực tế từ project `PHONGKHAMXANH`

| Hạng mục | Thông tin thực tế trong project |
| :--- | :--- |
| **Tên hệ thống** | Hệ thống Quản lý Bệnh viện **MediCore** (`PHONGKHAMXANH`) |
| **Nền tảng sử dụng** | **Laravel 13 (PHP 8.3)** cho Cổng làm việc Website & Máy chủ dữ liệu; **Flutter (Dart)** cho Ứng dụng Bệnh nhân đa nền tảng; **MySQL** (`68` bảng) |
| **Số lượng vai trò (9 Actor)** | **8 vai trò nhân sự trên Web Portal:** Quản trị viên (`admin`), Lễ tân (`checkin`), Y tá (`yta`), Bác sĩ (`bacsi`), KTV Xét nghiệm (`ktv_xn`), KTV Chẩn đoán hình ảnh (`ktv_cdha`), Dược sĩ (`duocsi`), Thu ngân (`thungan`).<br>**1 vai trò người dùng cuối trên App di động:** Bệnh nhân (`BenhNhan`, 23/23 màn hình lõi). |
| **Nghiệp vụ ngoại trú & cấp cứu** | Đặt lịch khám 4 bước trên App / tại quầy, quét mã QR Check-in, cấp **Sổ khám bệnh (`SKB-xxxxxx`)**, phiếu lộ trình 6 bước, loa gọi số tiếng Việt (`/tts/vi`), đo sinh hiệu (tự tính BMI), khám bệnh chuẩn ICD-10, kiểm tra dị ứng & tương tác thuốc, chỉ định & trả kết quả Xét nghiệm / CĐHA, tiếp nhận Cấp cứu Triage 4 mức (kèm thang điểm Glasgow). |
| **Nghiệp vụ nội trú, dược & thu ngân** | Nhập viện đột xuất / từ ca khám, xếp giường & vệ sinh giường 1 chạm, theo dõi y lệnh nội trú; quản lý lô thuốc & xuất kho chuẩn **FEFO** (hạn gần nhất trước), đơn giao thuốc tận nhà; giải mã thẻ **BHYT 15 ký tự** chuẩn BHXH, thanh toán VietQR qua **PayOS**, thu tạm ứng nội trú & hoàn tiền. |
| **Quản trị & tiện ích thông minh** | Xếp lịch làm việc & ca trực 24/7 cho toàn bộ nhân sự, chấm công khuôn mặt & tính lương KPI, nhật ký thao tác hệ thống (`audit_log`), trợ lý AI tra cứu triệu chứng (**Google Gemini**). |

---

## II. Nội dung Chương 1 chuẩn bị đưa vào Word (Viết tự nhiên, dễ hiểu cho người không rành công nghệ)

# CHƯƠNG 1. TỔNG QUAN ĐỀ TÀI

Chương này giới thiệu khái quát về đề tài nghiên cứu, xuất phát điểm từ thực tế hoạt động tại các cơ sở khám chữa bệnh, mục tiêu cần đạt, cách thức thực hiện cũng như phạm vi và đối tượng mà hệ thống MediCore hướng tới phục vụ.

## 1.1. Tên đề tài
Xây dựng hệ thống quản lý bệnh viện MedicCore trên nền tảng Laravel và Flutter.

## 1.2. Lý do chọn đề tài
Trong hoạt động khám chữa bệnh hằng ngày tại nhiều bệnh viện và phòng khám hiện nay, khâu tiếp đón, ghi nhận hồ sơ, chỉ định xét nghiệm, kê đơn thuốc và thu viện phí vẫn còn phụ thuộc nhiều vào giấy tờ thủ công hoặc các phần mềm rời rạc giữa từng phòng ban. Điều này khiến thông tin từ quầy lễ tân đến phòng khám, phòng xét nghiệm, nhà thuốc và quầy thu ngân dễ bị đứt gãy, nhân viên phải mất thời gian hỏi lại hoặc nhập lại nhiều lần, làm người bệnh phải chờ đợi lâu và dễ phát sinh nhầm lẫn.

Bên cạnh đó, theo định hướng chuyển đổi số ngành y tế và Thông tư 46/2018/TT-BYT [1] của Bộ Y tế về hồ sơ bệnh án điện tử, các cơ sở y tế cần từng bước chuẩn hóa dữ liệu khám chữa bệnh tập trung để quản lý xuyên suốt cả quá trình khám ngoại trú lẫn điều trị nội trú. Ở phía người bệnh, nhu cầu được chủ động đặt lịch trước qua điện thoại, theo dõi số thứ tự từ xa, xem lại kết quả khám – đơn thuốc và thanh toán không tiền mặt ngày càng trở nên thiết yếu.

Từ nhu cầu thực tiễn đó, đề tài “Xây dựng hệ thống quản lý bệnh viện MedicCore trên nền tảng Laravel và Flutter” được thực hiện nhằm mang lại một hệ thống thống nhất: đội ngũ nhân viên bệnh viện có một cổng làm việc chung trên máy tính cho từng bộ phận, còn người bệnh có một ứng dụng gọn nhẹ trên điện thoại, giúp rút ngắn thời gian chờ đợi và nâng cao chất lượng phục vụ.

## 1.3. Mục tiêu đề tài
Đề tài hướng tới việc xây dựng hệ thống quản lý bệnh viện MediCore hoạt động đồng bộ, dễ sử dụng và gắn kết chặt chẽ mọi khâu trong hành trình khám chữa bệnh, cụ thể gồm các mục tiêu sau:

**Đối với quy trình khám chữa bệnh và điều trị:**
- Số hóa trọn vẹn quy trình khám ngoại trú: từ lúc bệnh nhân đặt lịch hẹn, đến quầy lễ tân đối chiếu thông tin (hoặc quét mã QR) để lấy số thứ tự và Sổ khám bệnh, qua phòng y tá đo huyết áp – sinh hiệu, vào phòng bác sĩ khám bệnh, đi làm xét nghiệm hoặc chụp chiếu, thanh toán viện phí (có áp dụng bảo hiểm y tế) cho đến khi nhận thuốc ra về.
- Hỗ trợ quy trình cấp cứu và điều trị nội trú: tiếp nhận ca cấp cứu theo mức độ ưu tiên, theo dõi sinh hiệu, sắp xếp phòng và giường bệnh, thực hiện y lệnh chăm sóc hằng ngày, thu tạm ứng và làm thủ tục xuất viện.

**Đối với công tác quản trị nội bộ bệnh viện:**
- Phân chia rõ ràng quyền hạn và màn hình làm việc riêng cho 8 bộ phận nhân sự trên máy tính (Quản trị viên, Lễ tân, Y tá, Bác sĩ, Kỹ thuật viên Xét nghiệm, Kỹ thuật viên Chẩn đoán hình ảnh, Dược sĩ và Thu ngân), đảm bảo mỗi người chỉ thao tác đúng phần việc của mình.
- Hỗ trợ sắp xếp ca khám và lịch trực 24/7, theo dõi chấm công – bảng lương, kiểm soát kho thuốc theo từng lô và ưu tiên xuất những lô sắp hết hạn sử dụng trước, đồng thời hạn chế tối đa tình trạng trùng lịch hoặc sai lệch số liệu khi nhiều bộ phận làm việc cùng lúc.

**Đối với trải nghiệm của người bệnh:**
- Phát triển ứng dụng trên điện thoại (với 23 màn hình chức năng) giúp người bệnh tự đặt hoặc hủy lịch khám cho bản thân và người thân, nộp giấy tờ bảo hiểm y tế, theo dõi số thứ tự trực tiếp, xem lại sổ khám bệnh – kết quả xét nghiệm – đơn thuốc, thanh toán qua mã QR và tra cứu nhanh triệu chứng trước khi đi khám.

## 1.4. Phương pháp nghiên cứu
Để sản phẩm bám sát nhu cầu sử dụng thực tế, đề tài được triển khai theo ba giai đoạn chính:
- **Tìm hiểu thực tế và thiết kế quy trình:** Nghiên cứu quy trình vận hành thực tế của 9 nhóm người dùng tại bệnh viện (8 bộ phận nhân viên và người bệnh), từ đó sắp xếp thành luồng công việc liền mạch từ tiếp đón, đo sinh hiệu, khám bệnh, cận lâm sàng, thu ngân – bảo hiểm y tế, cấp phát thuốc đến nội trú, đồng thời xây dựng kho lưu trữ dữ liệu tập trung gồm 68 bảng thông tin.
- **Xây dựng hệ thống và tích hợp tiện ích:** Phát triển trang làm việc trên máy tính cho nhân viên bệnh viện (Laravel) và ứng dụng di động cho người bệnh (Flutter) dùng chung một nguồn dữ liệu thời gian thực; tích hợp thêm thanh toán chuyển khoản bằng mã QR (PayOS), trợ lý hỏi đáp triệu chứng (Google Gemini) và loa gọi số tự động bằng giọng nói tiếng Việt.
- **Kiểm tra và hoàn thiện:** Chạy kiểm thử toàn bộ 9 vai trò người dùng theo từng kịch bản thực tế (đặt lịch, check-in, cấp cứu, đo sinh hiệu, khám bệnh, xét nghiệm, thanh toán, xuất kho thuốc và xếp lịch trực) để kịp thời điều chỉnh giao diện và đảm bảo hệ thống vận hành ổn định.

## 1.5. Phạm vi nghiên cứu
Về mặt nghiệp vụ, đề tài tập trung xây dựng và đồng bộ các hoạt động cốt lõi diễn ra hằng ngày tại bệnh viện gồm: đặt lịch khám trực tuyến và tại quầy, quét mã QR check-in, quản lý hàng đợi và loa gọi số tiếng Việt, tiếp nhận cấp cứu, đo sinh hiệu, khám lâm sàng theo mã bệnh quốc tế ICD-10, kiểm tra an toàn khi kê đơn, chỉ định và trả kết quả xét nghiệm – chẩn đoán hình ảnh, quản lý kho thuốc theo lô và hạn sử dụng, quản lý nhập viện – giường bệnh nội trú, cùng khâu thu viện phí – đối chiếu bảo hiểm y tế – hoàn tiền. Đề tài chưa đi sâu vào các nghiệp vụ kế toán tài sản cố định hay kết nối trực tiếp phần cứng máy xét nghiệm chuyên dụng.

Về mặt triển khai, hệ thống được chia thành hai phần kết nối đồng bộ: cổng làm việc trên trình duyệt máy tính dành cho 8 vai trò nhân sự bệnh viện và ứng dụng di động dành cho người bệnh, hỗ trợ thêm thanh toán trực tuyến qua mã QR và tra cứu gợi ý chuyên khoa.

## 1.6. Đối tượng nghiên cứu
Đối tượng phục vụ của hệ thống là toàn bộ 9 nhóm người dùng tham gia vào chu trình khám chữa bệnh tại bệnh viện, gồm khối nhân viên bệnh viện (Quản trị viên, Lễ tân, Y tá, Bác sĩ, Kỹ thuật viên Xét nghiệm, Kỹ thuật viên Chẩn đoán hình ảnh, Dược sĩ, Thu ngân) và khối người bệnh cùng hồ sơ người thân liên kết.

Về quy trình và dữ liệu, đề tài tập trung nghiên cứu cách luân chuyển thông tin thống nhất giữa các phòng ban để hồ sơ bệnh án, kết quả xét nghiệm, đơn thuốc và hóa đơn viện phí luôn đồng bộ, minh bạch và dễ tra cứu.
