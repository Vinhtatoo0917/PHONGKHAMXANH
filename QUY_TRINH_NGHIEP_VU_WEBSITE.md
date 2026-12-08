# QUY TRÌNH NGHIỆP VỤ & TIẾN ĐỘ HOÀN THIỆN WEBSITE (PORTAL NHÂN VIÊN)

> **Định hướng triển khai**:
> - **Bệnh nhân**: Sử dụng chủ yếu trên **App di động (Flutter)** để đặt lịch, lấy mã QR, tải giấy tờ BHYT, xem hàng đợi, thanh toán & nhận kết quả.
> - **Các Actor nhân viên bệnh viện** (`Lễ tân`, `Y tá / Điều dưỡng`, `Bác sĩ`, `KTV Xét nghiệm`, `KTV CĐHA`, `Thu ngân`, `Dược sĩ`, `Admin`): Thao tác chính trên **Website Portal** (`/portal/*` — `phongkham-api/resources/views/portal/pages/*.blade.php`). Ưu tiên hoàn thiện chuẩn nghiệp vụ bệnh viện lớn trên Website trước cho từng actor.

---

## 1. Lộ trình nghiệp vụ tổng thể chuẩn Bệnh viện (App Bệnh nhân ↔ Website Nhân viên)

```text
[1. Bệnh nhân đặt trên App] ──► [2. Lễ tân (Web): Tra cứu SĐT/CCCD/QR -> Đối chiếu -> Check-in & Cấp STT]
                                      │ (Hoặc khách vãng lai chưa đặt trước)
                                      ▼
                             [2b. Lễ tân (Web): Kiểm tra Sổ khám bệnh (Tạo mới / Cấp lại nếu mất)
                                  -> Chọn Loại khám (BHYT/DV) & Dịch vụ -> Chỉ định Phòng/BS
                                  -> Cấp STT & In phiếu hướng dẫn lộ trình 6 bước]
                                      │
                                      ▼
                             [3. Y tá (Web): Đo dấu hiệu sinh tồn (Mạch, HA, SpO2, Nhiệt độ, BMI)]
                                      │
                                      ▼
                             [4. Bác sĩ (Web): Gọi số (1 ưu tiên : 2 thường) -> Khám -> Chỉ định CLS]
                                      │
                        ┌─────────────┴─────────────┐
                        ▼                           ▼
             [5a. KTV Xét nghiệm (Web)]   [5b. KTV CĐHA (Web)]
              Trả chỉ số & Critical Value  Upload ảnh & nhận xét
                        └─────────────┬─────────────┘
                                      ▼
                             [6. Bác sĩ (Web): Kết luận ICD-10 -> Kê đơn / Nhập viện -> Ký số]
                                      │
                                      ▼
                             [7. Thu ngân (Web): Đối chiếu BHYT/Tuyến -> Thu tiền / Quyết toán]
                                      │
                                      ▼
                             [8. Dược sĩ (Web): Xuất thuốc FEFO -> Tư vấn & Bàn giao thuốc]
```

---

## 2. Bảng theo dõi tiến độ hoàn thiện Website theo từng Actor

| STT | Actor | File Website Portal | Trạng thái | Chức năng ĐÃ HOÀN THIỆN trên Website | Chức năng CHƯA HOÀN THIỆN / CẦN LÀM TIẾP trên Website |
| :-: | :--- | :--- | :---: | :--- | :--- |
| 1 | **Lễ tân / Check-in** (`checkin`) | `portal/pages/le_tan.blade.php` | **ĐÃ HOÀN THIỆN** | - **Luồng BN đã đặt trên App & Hàng đợi trực tiếp**: Tra cứu SĐT / CCCD / #Mã LK / Mã QR, **Bật Camera quét QR**, khung đối chiếu trước khi Check-in; bảng hàng đợi gom nhóm theo **Phòng · Bác sĩ · Ca khám** hiển thị rõ **STT đang khám**, **STT tiếp theo**, số ca đang chờ, phân biệt rõ dòng **Đã check-in** vs **Chưa check-in**, modal chi tiết 4 phần & in phiếu STT.<br>- **Luồng BN vãng lai (4 bước) & In Sổ khám bệnh**: Tìm/tạo BN, kiểm tra **Sổ khám bệnh (`SKB-xxxxxx`)**, **Tạo mới / Cấp lại sổ**, **In Sổ khám bệnh đầy đủ** + **In bìa Sổ**; chip triệu chứng gợi ý chuyên khoa, 14 dịch vụ khám từ DB, lưới thẻ Phòng/Bác sĩ trực tiếp, hộp tóm tắt & **In phiếu hướng dẫn lộ trình 6 bước**.<br>- **1c. BHYT / Chuyển tuyến chuẩn BHXH**: Giải mã 15 ký tự + Tuyến KCB, bảng duyệt 6 cột & modal duyệt/từ chối đồng bộ bảng `bhyt` và `benhnhan`.<br>- **2. Nhập viện đột xuất & Phân giường nội trú**: 4 thẻ KPI giường, hỗ trợ **2 chế độ** (`Nhập viện Đột xuất không cần LK` & `Từ ca khám hôm nay`), liên hệ khẩn cấp, nguồn nhập viện/ICD-10/tạm ứng, lưới chọn giường trực quan lọc theo khoa/loại phòng, **In Phiếu Nhập Viện & Chỉ Đường**, mở khóa **Giường chờ vệ sinh 1 chạm**, bảng **BN đang điều trị nội trú**.<br>- **TV Sảnh chờ** (đọc loa), **Tiếp nhận Cấp cứu Triage**. | - Rà soát nâng cấp giao diện **Tiếp nhận Cấp cứu (Triage)** nếu cần.<br>- Tải hộ file ảnh BHYT / Giấy chuyển tuyến trực tiếp trên Web.<br>- Form đổi lịch bằng Modal dropdown thay vì `prompt()`. |
| 2 | **Y tá / Điều dưỡng** (`yta`) | `portal/pages/y_ta.blade.php` | **ĐANG HOÀN THIỆN (Đã xong Cấp cứu & Vệ sinh giường)** | - **Cấp cứu trực tiếp (`#sec-yt-emergency`)**: 4 thẻ KPI Cấp cứu, bảng ca cấp cứu xếp ưu tiên Đỏ → Vàng → Xanh → Đen, modal **Đo lại sinh hiệu / Glasgow / Ghi chăm sóc điều dưỡng** (`PATCH /cap-cuu/{id}/sinh-hieu`) tự đóng dấu giờ đẩy realtime sang Bác sĩ.<br>- **Vệ sinh giường bệnh 1 chạm (`#sec-yt-bed`)**: Tự động hiển thị giường `bao_tri` (từ xuất viện hoặc kết thúc cấp cứu) với nút **Đã vệ sinh sạch** mở khóa về `trong`.<br>- Danh sách chờ đo sinh hiệu ngoại trú, nhập sinh hiệu (tự tính BMI), Y lệnh nội trú. | - **Cảnh báo chỉ số sinh tồn bất thường** cho luồng khám ngoại trú & lọc đã đo vs chưa đo.<br>- Xem lịch sử sinh hiệu các lần khám trước.<br>- Phiếu theo dõi chăm sóc nội trú theo giờ. |
| 3 | **Bác sĩ** (`bacsi`) | `portal/pages/bac_si.blade.php` | **ĐÃ HOÀN THIỆN** | - **Lịch khám hôm nay (`#sec-queue`)**: Thanh thông tin ca trực (**Khoa · Khu · Phòng · Ca Sáng/Chiều**), 2 thẻ trực tiếp (**ĐANG KHÁM HIỆN TẠI** & **NGƯỜI TIẾP THEO**), 4 KPI tiến độ, danh sách phân nhóm dạng thẻ gọn không tràn ngang (**Đang khám / Chờ KQ CLS**, **Hàng đợi chờ khám**, **Đã khám xong kèm Chẩn đoán & Đơn thuốc**, **Vắng mặt**) hiển thị đủ Sổ khám `SKB-...`, BHYT, CCCD, Dị ứng, Nhóm máu, 6 chỉ số sinh hiệu + BMI.<br>- **Khám bệnh · Kê đơn · Chỉ định CLS · Ký số (`#sec-exam`)**: **Thẻ Định danh Bệnh nhân 3 cột chống chọn nhầm**, dropdown chuyển nhanh BN hôm nay, cảnh báo dị ứng khi kê đơn, kiểm tra an toàn thuốc **CDSS**, lọc nhanh dịch vụ CLS + nhắc tên BN ngay trên cột CLS, quy trình 3 bước rõ ràng (Khám & ICD-10 → Kê đơn & CDSS → Khóa/Ký số & In PDF).<br>- **Khoa Cấp cứu (`7. Khoa Cấp cứu`) & Chuyển viện tuyến trên**: Nhận sinh hiệu/diễn biến từ Y tá, xử trí kết thúc ca (`cho_ve` / `nhap_vien` / `chuyen_vien` / `tu_vong`), tự giải phóng giường `bao_tri`, lưu `chuyen_khoa_chuyen_vien` & **In Giấy Chuyển Tuyến BHYT**. | - Đã hoàn thiện toàn bộ các nghiệp vụ lâm sàng cốt lõi của Bác sĩ trên Website. |
| 4 | **KTV Xét nghiệm** (`ktv_xn`) | `portal/pages/ktv_xn.blade.php` | **CHƯA HOÀN THIỆN** | - Danh sách phiếu XN chờ thực hiện (ưu tiên STAT).<br>- Form nhập kết quả xét nghiệm số cơ bản. | - **Tiếp nhận mẫu / Quét mã ống mẫu (Barcode/QR)** theo quy trình thực tế phòng Lab (Chờ lấy mẫu → Đã nhận mẫu → Đang chạy máy → Duyệt kết quả).<br>- Tự động so sánh **Khoảng tham chiếu bình thường** & cảnh báo **Critical Value** khi nhập.<br>- In phiếu kết quả Xét nghiệm chuẩn A4. |
| 5 | **KTV CĐHA** (`ktv_cdha`) | `portal/pages/ktv_cdha.blade.php` | **CHƯA HOÀN THIỆN** | - Danh sách phiếu CĐHA chờ thực hiện.<br>- Upload ảnh & nhập kết quả cơ bản. | - Mẫu kết quả chuẩn theo từng loại máy (**Siêu âm, X-Quang, CT, MRI, Điện tim**) giúp điền nhanh.<br>- Xem trước nhiều ảnh đính kèm, trạng thái duyệt của Bác sĩ CĐHA & **In phiếu kết quả CĐHA có hình ảnh**. |
| 6 | **Thu ngân** (`thungan`) | `portal/pages/thu_ngan.blade.php` | **CHƯA HOÀN THIỆN** | - Danh sách hóa đơn chưa thu & hóa đơn đã thu gần đây.<br>- Tạm ứng & quyết toán nội trú cơ bản.<br>- Áp dụng BHYT & xuất XML quyết toán. | - **Chi tiết tách bảng kê BHYT vs Dịch vụ yêu cầu** trực quan trước khi thu tiền.<br>- Quản lý **Hoàn cọc** (`can_hoan_tien`) từ lịch hủy tại quầy/App.<br>- Đóng ca thu ngân (Chốt sổ doanh thu theo ca: Tiền mặt / Chuyển khoản / VNPay) & in biên lai chuẩn. |
| 7 | **Dược sĩ** (`duocsi`) | `portal/pages/duoc_si.blade.php` | **CHƯA HOÀN THIỆN** | - Danh sách đơn thuốc chờ cấp phát (FEFO).<br>- Nhập lô thuốc mới vào kho & cảnh báo tồn kho thấp. | - **Kiểm tra tương tác thuốc / dị ứng thuốc** từ Sổ khám bệnh của BN trước khi phát.<br>- Quản lý **Đơn giao thuốc tận nơi (`don_giao_thuoc`)** (Xác nhận → Đang giao → Đã giao).<br>- Cảnh báo thuốc **sắp hết hạn sử dụng (30/60/90 ngày)** & in nhãn hướng dẫn uống thuốc. |
| 8 | **Admin** (`admin`) | `portal/pages/admin.blade.php` | **CƠ BẢN TỐT — CẦN RÀ SOÁT** | - Dashboard KPI, biểu đồ doanh thu 7 ngày, trạng thái lịch khám, top bác sĩ, cảnh báo tồn kho & giường trống.<br>- Phân công lịch khám theo tuần, ca khám, ngày nghỉ lễ, nhân sự, chấm công & bảng lương. | - Rà soát màn hình duyệt lịch khám, bảng giá dịch vụ, phòng khám và xác nhận đồng bộ **Thông báo tự động đẩy sang Lễ tân** khi Admin cập nhật.<br>- Báo cáo tổng hợp doanh thu BHYT vs Dịch vụ theo khoa/tháng. |

---

## 3. Nhật ký quá trình làm việc (Work Log)

### Phiên 2026-12-05
1. **Nâng cấp Backend Check-in, Tra cứu, BHYT & Thông báo Admin**:
   - Thêm `GET /le-tan/tra-cuu-check-in` (tìm theo SĐT, CCCD, #Mã LK, Mã QR) và `POST /le-tan/benh-nhan/{id}/so-kham-benh` (kiểm tra, tạo mới & **cấp lại Sổ khám bệnh** khi mất sổ).
   - Nâng cấp `POST /le-tan/dat-lich-quay` trả đầy đủ `TenPhong`, `TenBacSi`, `ma_so_kham`, `SoThuTu`, `TenDichVu` và **lộ trình 6 bước (`lo_trinh_kham`)**.
   - Nâng cấp `POST /bhyt/kiem-tra-the` giải mã chuẩn BHXH 15 ký tự (đối tượng, quyền lợi, tỉnh/TP, tuyến KCB, tỷ lệ chi trả thực tế) và thêm `POST /le-tan/bhyt/luu-the`.
   - Thêm `NotificationService::notifyReception(...)` gửi thông báo tự động cho Lễ tân khi Admin cập nhật lịch khám, lịch làm việc, bảng giá dịch vụ.
2. **Bổ sung dữ liệu mẫu chuẩn bệnh viện lớn (`RealisticHospitalUpgradeSeeder`)**:
   - Seed 14 lịch khám hôm nay (đủ các trạng thái thực tế) + 4 lịch ngày mai, cập nhật `ly_do_kham` cho 920 lịch, đa dạng hóa 247 thẻ BHYT (9 mã đối tượng/tỉnh + thẻ hết hạn), 14 hồ sơ `ho_so_giay_to_bhyt`, 8 `tam_ung_noi_tru`, 6 `don_giao_thuoc`, 4 `lich_tu_van_video`, 25 `mau_lich_tuan`, 23 mã bệnh ICD-10.
3. **Hoàn thiện Actor Lễ tân trên cả Website Portal & App Mobile**:
   - **Website Portal (`le_tan.blade.php`)**: Hoàn thiện luồng Check-in cho BN đã đặt trên App (tra cứu SĐT/CCCD/QR + **Bật Camera quét QR** + khung đối chiếu trước khi cấp STT + in phiếu STT & lộ trình 6 bước); hoàn thiện luồng khách vãng lai 4 bước (kiểm tra / **tạo mới / cấp lại Sổ khám bệnh** + in bìa sổ + chọn loại khám/dịch vụ/phòng/bác sĩ + in phiếu hướng dẫn lộ trình); nâng cấp tra cứu & duyệt BHYT chuẩn BHXH.
   - **App Mobile (`reception_home_view.dart`)**: Tinh gọn Mobile chỉ còn 3 tab (`Check-in`, `Tổng quan`, `Chấm công`) + Chuông Thông báo từ Admin realtime.
4. **Kế hoạch bước tiếp theo (Ưu tiên hoàn thiện Website từng Actor)**:
   - Tiếp theo đề xuất làm lần lượt theo chuỗi vận hành bệnh viện: **Y tá (`y_ta.blade.php`)** → **KTV Xét nghiệm (`ktv_xn.blade.php`) & CĐHA (`ktv_cdha.blade.php`)** → **Thu ngân (`thu_ngan.blade.php`)** → **Dược sĩ (`duoc_si.blade.php`)** → rà soát **Bác sĩ & Admin**.

### Phiên 2026-12-06
1. **Hoàn thiện & kiểm thử trực tiếp trên trình duyệt Website Lễ tân (`le_tan.blade.php`)**:
   - **1. Danh sách ca khám & Check-in**: Gom nhóm rõ theo **Phòng · Bác sĩ · Ca khám**, hiển thị dải trạng thái STT trực tiếp (STT đang khám, STT kế tiếp, vị trí chờ, trạng thái Check-in) & modal chi tiết ca khám 4 phần.
   - **1c. Tra cứu & Duyệt thẻ BHYT / Chuyển tuyến**: Giải mã chuẩn BHXH 15 ký tự, quy trình nghiệp vụ 4 bước, bảng duyệt 6 cột & đồng bộ 2 bảng `bhyt` + `benhnhan`.
   - **1b. Đặt lịch tại quầy (4 bước) + In Sổ khám bệnh**: Bổ sung phân loại `dichvu.loai_dich_vu = 'kham'` (14 dịch vụ khám), chip triệu chứng gợi ý chuyên khoa, lưới 63 phòng/bác sĩ trực tiếp, chức năng **In Sổ khám bệnh đầy đủ (`printFullMedicalBook`)** ngay tại khung tìm kiếm/tiếp nhận BN.
   - **2. Nhập viện đột xuất & Phân giường nội trú (`NoiTruController.php` + `#sec-lt-admit`)**:
     - Nâng cấp `POST /noi-tru/nhap-vien` hỗ trợ nhập viện đột xuất trực tiếp bằng `MaBenhNhan` (không bắt buộc có `MaLichKham` trước — hệ thống tự tạo ca khám ưu tiên, đảm bảo `so_kham_benh`, lưu liên hệ khẩn cấp, tạo phiếu `tam_ung_noi_tru`, khóa giường `co_benh_nhan` và ghi `lich_su_chuyen_giuong`).
     - Nâng cấp `GET /noi-tru/giuong-trong` (kèm tên khoa & danh sách giường `bao_tri` chờ vệ sinh) và `GET /noi-tru/danh-sach` (kèm Sổ khám bệnh, BHYT, SĐT, CCCD, Khoa, Giá phòng).
     - Kiểm thử thành công trên trình duyệt thật: 0 lỗi console/API, tạo thành công `NV #63` (`POST /noi-tru/nhap-vien` → HTTP 201), KPI giường tự cập nhật (`42 → 41` giường trống, `33 → 34` đang điều trị), hiển thị đủ 6 giường chờ vệ sinh 1 chạm & nút **In Phiếu Nhập Viện & Chỉ Đường**.
   - **3. Tiếp nhận Cấp cứu (Triage · Sinh tồn · Glasgow · Xếp giường) (`CapCuuController.php` + `#sec-lt-emergency`)**:
     - Nâng cấp `CapCuuController::intake` & `index` (đồng bộ `ho_so_cap_cuu`, `benhnhan`, `so_kham_benh`, `giuongbenh`, `phongbenh`, `khoa`, `bacsi`) và bổ sung `PATCH /cap-cuu/{id}/bo-sung-danh-tinh` để xác minh danh tính bệnh nhân vô danh khi người nhà đến.
     - Nâng cấp giao diện 3 bước: 4 thẻ KPI Cấp cứu, 3 chế độ BN (`Tìm BN có sẵn` / `Tạo nhanh BN mới` / `Chưa rõ danh tính`), 4 nút màu Triage chuẩn quốc tế, 6 chỉ số sinh tồn + cảnh báo sinh hiệu nguy kịch tự động, thang điểm hôn mê **Glasgow (E+V+M)** tự tính, chip tình huống & xử trí ban đầu, chọn giường ICU & BS trực, **In Phiếu Tiếp Nhận Cấp Cứu**, bảng **Danh sách ca Cấp cứu trực tiếp** kèm modal **Bổ sung danh tính**.
     - Kiểm thử thành công trên trình duyệt thật: 0 lỗi console/API, `POST /cap-cuu/tiep-nhan` → HTTP 201 (`#CC-28`), `PATCH /cap-cuu/28/bo-sung-danh-tinh` → HTTP 200.
2. **Khép kín toàn bộ vòng đời kết thúc 1 ca Cấp cứu liên thông 3 Actor (`Lễ tân → Y tá → Bác sĩ → Vệ sinh giường`)**:
   - **Backend ([CapCuuController.php](file:///c:/Users/ADMIN/Documents/PHONGKHAMXANH/phongkham-api/app/Http/Controllers/CapCuuController.php) + [NotificationService.php](file:///c:/Users/ADMIN/Documents/PHONGKHAMXANH/phongkham-api/app/Services/NotificationService.php))**: Tự động bắn thông báo khẩn (`cap_cuu`) tới kíp Y tá & Bác sĩ trực khi có ca mới; bổ sung `PATCH /cap-cuu/{id}/sinh-hieu` cho Điều dưỡng đo lại sinh hiệu/Glasgow & ghi diễn biến có mốc giờ; nâng cấp `POST /cap-cuu/{id}/xu-tri` hỗ trợ giữ nguyên giường ICU khi chuyển Nội trú và tự động chuyển giường cấp cứu cũ sang `bao_tri` (chờ vệ sinh) khi kết thúc ca (`cho_ve` / `chuyen_vien` / `tu_vong`).
   - **Website Y tá ([y_ta.blade.php](file:///c:/Users/ADMIN/Documents/PHONGKHAMXANH/phongkham-api/resources/views/portal/pages/y_ta.blade.php))**: Thêm menu & giao diện **Cấp cứu (Sinh hiệu & Chăm sóc)** + nâng cấp **Vệ sinh giường bệnh 1 chạm**.
   - **Website Bác sĩ ([bac_si.blade.php](file:///c:/Users/ADMIN/Documents/PHONGKHAMXANH/phongkham-api/resources/views/portal/pages/bac_si.blade.php))**: Nâng cấp mục **7. Khoa Cấp cứu** với 4 KPI, bộ lọc, modal **Xử trí & Kết thúc ca** (hiển thị sinh hiệu & ghi chú từ Y tá, cảnh báo tự giải phóng giường, chọn giữ giường ICU khi nhập viện) và nút **In Phiếu Xử trí & Kết thúc Cấp cứu**.
   - **Kiểm thử khép kín 3 chặng trên trình duyệt thật**: `#CC-28` (`Nguyễn Văn Minh`, `Giường #49`) đi trọn vẹn: Y tá cập nhật sinh hiệu (`PATCH /cap-cuu/28/sinh-hieu` → 200) → Bác sĩ kết thúc `cho_ve` (`POST /cap-cuu/28/xu-tri` → 200, tự giải phóng `Giường #49` sang `bao_tri`) → Y tá vệ sinh 1 chạm (`POST /noi-tru/giuong/49/hoan-tat-ve-sinh` → 200, mở khóa `Giường #49` về `trong`). 0 lỗi JS console & 0 lỗi API.
   - **Chuyển viện Cấp cứu sang bệnh viện tuyến trên (`chuyen_khoa_chuyen_vien`)**: Khi Bác sĩ chọn kết quả `chuyen_vien`, form mở hộp thông tin chuyển tuyến chuẩn Bộ Y tế/BHYT (Bệnh viện tiếp nhận, Khoa ngoại viện, Phương tiện & kíp hộ tống, Lý do chuyển tuyến, Tóm tắt lâm sàng tự điền từ sinh hiệu/Glasgow), lưu trực tiếp vào bảng `chuyen_khoa_chuyen_vien` (`#CV-...`), tự giải phóng giường sang `bao_tri`, bắn thông báo khẩn cho Lễ tân đóng dấu & điều xe, và hỗ trợ **In Giấy Chuyển Tuyến Khám Bệnh, Chữa Bệnh BHYT** (A4) ở cả màn hình Bác sĩ & Lễ tân. Kiểm thử thành công trên trình duyệt thật (`#CC-23` → `#CV-3` đến `Bệnh viện Chợ Rẫy`, 0 lỗi JS/API).
