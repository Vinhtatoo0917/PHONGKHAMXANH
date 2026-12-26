# ĐẶC TẢ USE CASE — HỆ THỐNG QUẢN LÝ BỆNH VIỆN MEDICCORE (LARAVEL & FLUTTER)

Bộ đặc tả gồm **20 Use Case cốt lõi** tương ứng với **9 Actor** trong sơ đồ Use Case tổng quát và cơ sở dữ liệu `phongkham_schema.sql`.

---

## 1. Nhóm Use Case: Bệnh nhân (Flutter App)

### Bảng 3.2: Bảng đặc tả use case Đăng ký / Đăng nhập (`UC-01`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-01: Đăng ký / Đăng nhập** |
| **Mô tả** | Cho phép người dùng (bệnh nhân và nhân sự bệnh viện) đăng ký tài khoản mới hoặc xác thực danh tính để truy cập hệ thống MedicCore. |
| **Actor** | Bệnh nhân (và tất cả 9 vai trò trong hệ thống). |
| **Luồng sự kiện chính** | 1. Người dùng mở ứng dụng Flutter (hoặc Web Portal Laravel) và chọn Đăng ký hoặc Đăng nhập.<br>2. Nếu **Đăng ký**: nhập họ tên, số điện thoại (`sdt`), email, mật khẩu; hệ thống kiểm tra trùng lặp và tạo bản ghi trong bảng `taikhoan` (mặc định `VaiTro = BenhNhan`) cùng hồ sơ `benhnhan`.<br>3. Nếu **Đăng nhập**: nhập `sdt`/email và mật khẩu.<br>4. Hệ thống đối chiếu dữ liệu với bảng `taikhoan`, kiểm tra `trangthaihoatdong`, cấp `AccessToken` và `refresh_token`.<br>5. Điều hướng người dùng đến màn hình chính tương ứng với `VaiTro`. |
| **Luồng sự kiện phụ** | - **Sai thông tin đăng nhập**: Hệ thống báo lỗi `"Số điện thoại/email hoặc mật khẩu không chính xác!"`.<br>- **Tài khoản bị khóa**: Nếu `trangthaihoatdong` bị khóa, hệ thống từ chối cấp token và yêu cầu liên hệ Quản trị viên.<br>- **Đăng ký trùng SĐT/Email**: Hệ thống cảnh báo và yêu cầu dùng thông tin khác hoặc khôi phục mật khẩu qua OTP (`otp_reset_code`). |
| **Tiền điều kiện** | Thiết bị có kết nối mạng tới máy chủ API Laravel. |
| **Hậu điều kiện** | Người dùng được xác thực thành công, phiên làm việc được lưu với `AccessToken` hợp lệ. |

### Bảng 3.3: Bảng đặc tả use case Đặt / Hủy lịch khám & Gói khám (`UC-02`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-02: Đặt / Hủy lịch khám & Gói khám** |
| **Mô tả** | Bệnh nhân chủ động chọn chuyên khoa, bác sĩ, khung giờ hoặc gói khám sức khỏe để đặt lịch hẹn, hoặc hủy lịch hẹn trước giờ khám. |
| **Actor** | Bệnh nhân. |
| **Luồng sự kiện chính** | 1. Bệnh nhân chọn chức năng **Đặt lịch khám** hoặc **Đăng ký gói khám** trên ứng dụng Flutter.<br>2. Chọn hồ sơ người khám (`benhnhan`), chuyên khoa (`khoa`), bác sĩ (`bacsi`), ngày và khung giờ trống (`lichlamviec`, `slot_kham`) hoặc chọn gói từ `goi_kham`.<br>3. Hệ thống kiểm tra chính sách đặt lịch (`chinh_sach_dat_lich`) và giữ slot bằng giao dịch khóa dữ liệu.<br>4. Bệnh nhân xác nhận đặt lịch (và thanh toán tiền cọc nếu có). Hệ thống lưu vào `lichkham`, `chitietlichkham` (hoặc `dang_ky_goi_kham`).<br>5. Trường hợp **Hủy lịch**: bệnh nhân chọn lịch đang chờ và nhấn Hủy; hệ thống giải phóng `slot_kham` và ghi nhận hoàn cọc (nếu đủ điều kiện). |
| **Luồng sự kiện phụ** | - **Slot vừa hết chỗ**: Hệ thống báo `"Khung giờ đã kín, vui lòng chọn khung giờ khác"`.<br>- **Hủy quá thời hạn quy định**: Hệ thống cảnh báo theo `chinh_sach_dat_lich` trước khi xác nhận. |
| **Tiền điều kiện** | Bệnh nhân đã đăng nhập và có ít nhất một hồ sơ `benhnhan`. |
| **Hậu điều kiện** | Lịch khám được tạo/hủy thành công trong `lichkham`; trạng thái slot được cập nhật đồng bộ. |

### Bảng 3.4: Bảng đặc tả use case Xem hồ sơ bệnh án & Đơn thuốc (`UC-03`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-03: Xem hồ sơ bệnh án & Đơn thuốc** |
| **Mô tả** | Cho phép bệnh nhân tra cứu sổ khám bệnh, kết quả khám lâm sàng, kết quả cận lâm sàng và đơn thuốc đã kê. |
| **Actor** | Bệnh nhân. |
| **Luồng sự kiện chính** | 1. Bệnh nhân mở mục **Sổ khám bệnh / Hồ sơ sức khỏe** trên ứng dụng Flutter.<br>2. Hệ thống truy vấn danh sách lượt khám từ `so_kham_benh`, `lichkham` của bệnh nhân (và hồ sơ người thân liên kết).<br>3. Bệnh nhân chọn một đợt khám để xem chi tiết: kết luận & chẩn đoán (`ketluankham`), chỉ số sinh hiệu (`sinh_hieu`), kết quả XN/CĐHA (`phieuchidinh`, `chitietphieuchidinh`) và đơn thuốc (`donthuoc`, `ct_donthuoc`).<br>4. Bệnh nhân có thể tải/xuất phiếu khám hoặc đơn thuốc dạng PDF. |
| **Luồng sự kiện phụ** | - **Chưa có kết quả CLS**: Hệ thống hiển thị trạng thái đang chờ thực hiện ở các mục cận lâm sàng chưa hoàn tất. |
| **Tiền điều kiện** | Bệnh nhân đã đăng nhập và có lịch sử khám bệnh trên hệ thống. |
| **Hậu điều kiện** | Bệnh nhân nắm được đầy đủ thông tin chẩn đoán, kết quả và hướng dẫn dùng thuốc. |

### Bảng 3.5: Bảng đặc tả use case Thanh toán viện phí (`UC-04`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-04: Thanh toán viện phí** |
| **Mô tả** | Cho phép bệnh nhân xem hóa đơn phát sinh (khám bệnh, CLS, đơn thuốc, gói khám, tạm ứng) và thanh toán trực tuyến qua cổng PayOS (VietQR). |
| **Actor** | Bệnh nhân. |
| **Luồng sự kiện chính** | 1. Bệnh nhân vào mục **Thanh toán / Hóa đơn**, chọn hóa đơn chưa thanh toán (`hoadon`).<br>2. Hệ thống hiển thị chi tiết các khoản thu (`ct_hoadon`), mức giảm BHYT (`GiamBHYT`) và số tiền phải trả (`SoTienPhaiTra`).<br>3. Bệnh nhân chọn **Thanh toán qua PayOS**.<br>4. Backend Laravel gọi PayOS API tạo mã VietQR và trả về cho ứng dụng Flutter.<br>5. Bệnh nhân quét mã thanh toán; hệ thống nhận webhook/đối soát từ PayOS, lưu bản ghi `thanhtoan` (kèm `khoa_idempotency`) và cập nhật trạng thái đã thanh toán. |
| **Luồng sự kiện phụ** | - **Hủy hoặc quá thời gian giao dịch**: Giao dịch không được xác nhận, hóa đơn giữ nguyên trạng thái chờ thanh toán.<br>- **Giao dịch trùng lặp**: Cơ chế `khoa_idempotency` ngăn ghi nhận thanh toán hai lần. |
| **Tiền điều kiện** | Có hóa đơn chưa thanh toán trong `hoadon` và kết nối tới cổng PayOS. |
| **Hậu điều kiện** | Hóa đơn chuyển sang trạng thái đã thanh toán; mở khóa bước thực hiện CLS hoặc cấp phát thuốc. |

---

## 2. Nhóm Use Case: Lễ tân / Check-in (Web Portal)

### Bảng 3.6: Bảng đặc tả use case Tiếp nhận, Check-in & Cấp cứu (`UC-05`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-05: Tiếp nhận, Check-in & Cấp cứu** |
| **Mô tả** | Lễ tân xác nhận check-in cho bệnh nhân đặt lịch trước, tiếp nhận bệnh nhân khám trực tiếp hoặc tiếp nhận ca cấp cứu (Triage) và cấp số thứ tự vào hàng đợi. |
| **Actor** | Lễ tân / Check-in (`nhanviencheckin`). |
| **Luồng sự kiện chính** | 1. **Check-in lịch hẹn**: Lễ tân tìm kiếm lịch khám (`lichkham`) theo mã/SĐT/CCCD, xác nhận check-in (`ThoiDiemCheckIn`), hệ thống cấp `SoThuTu` vào hàng đợi phòng khám.<br>2. **Tiếp nhận trực tiếp**: Tạo mới lượt khám trong `lichkham`, chọn phòng khám (`phongkham`) và dịch vụ công khám.<br>3. **Tiếp nhận cấp cứu (Triage)**: Chọn phân loại mức độ cấp cứu, tạo hồ sơ trong `ho_so_cap_cuu`, ưu tiên đẩy thẳng vào hàng đợi bác sĩ/giường cấp cứu.<br>4. Lễ tân có thể bấm **Gọi loa** mời bệnh nhân tại sảnh chờ. |
| **Luồng sự kiện phụ** | - **Bệnh nhân đến trễ hoặc vắng mặt**: Đánh dấu trạng thái vắng mặt (`vang_mat`) hoặc điều phối lại khung giờ.<br>- **Thiếu thông tin bắt buộc**: Cảnh báo và không cho lưu lượt tiếp nhận. |
| **Tiền điều kiện** | Lễ tân đã đăng nhập Web Portal; phòng khám và ca làm việc (`lichlamviec`) đang hoạt động. |
| **Hậu điều kiện** | Bệnh nhân xuất hiện trong hàng đợi khám của Bác sĩ/Y tá theo đúng thứ tự ưu tiên. |

### Bảng 3.7: Bảng đặc tả use case Quản lý hồ sơ bệnh nhân & BHYT (`UC-06`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-06: Quản lý hồ sơ bệnh nhân & BHYT** |
| **Mô tả** | Lễ tân tạo mới, cập nhật thông tin hành chính bệnh nhân và kiểm tra, phê duyệt hồ sơ giấy tờ BHYT/CCCD. |
| **Actor** | Lễ tân / Check-in (`nhanviencheckin`). |
| **Luồng sự kiện chính** | 1. Lễ tân tra cứu hồ sơ trong bảng `benhnhan` hoặc tạo hồ sơ mới (họ tên, ngày sinh, giới tính, SĐT, địa chỉ, CCCD).<br>2. Kiểm tra thông tin thẻ BHYT (`bhyt`) và các giấy tờ minh chứng bệnh nhân đã nộp (`ho_so_giay_to_bhyt`).<br>3. Đối chiếu `SoTheBHYT`, `NoiDangKyKCB`, thời hạn thẻ và nhấn **Duyệt BHYT** (hoặc từ chối kèm lý do).<br>4. Hệ thống cập nhật trạng thái BHYT và gửi thông báo (`thong_bao`) về ứng dụng của bệnh nhân. |
| **Luồng sự kiện phụ** | - **Thẻ BHYT hết hạn hoặc sai thông tin**: Lễ tân từ chối duyệt và ghi rõ lý do để bệnh nhân bổ sung.<br>- **Hồ sơ đã khóa định danh**: Các trường định danh đã xác minh không cho phép sửa tùy tiện. |
| **Tiền điều kiện** | Lễ tân đã đăng nhập và có quyền quản lý tiếp đón. |
| **Hậu điều kiện** | Hồ sơ `benhnhan` và `bhyt` được chuẩn hóa để tự động áp dụng quyền lợi BHYT khi thanh toán. |

---

## 3. Nhóm Use Case: Bác sĩ (Web Portal)

### Bảng 3.8: Bảng đặc tả use case Khám bệnh & Chẩn đoán ICD-10 (`UC-07`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-07: Khám bệnh & Chẩn đoán ICD-10** |
| **Mô tả** | Bác sĩ gọi bệnh nhân từ hàng đợi vào khám, xem sinh hiệu, thăm khám lâm sàng, chọn mã bệnh ICD-10 và lưu kết luận khám. |
| **Actor** | Bác sĩ (`bacsi`). |
| **Luồng sự kiện chính** | 1. Tại màn hình hàng đợi, bác sĩ bấm **Gọi loa / Bắt đầu khám** để chuyển trạng thái lượt khám (`lichkham`).<br>2. Xem lại thông tin hành chính, tiền sử và chỉ số sinh hiệu (`sinh_hieu`) do Y tá đã đo.<br>3. Nhập triệu chứng, diễn biến bệnh lý, ghi chú bổ sung (`ghi_chu_bo_sung`).<br>4. Tìm kiếm và chọn mã bệnh chính từ danh mục `benh` (ICD-10) và các mã bệnh phụ (`icd10_phu_cua_dot_kham`).<br>5. Nhập `ChanDoan`, `HuongDieuTri` và lưu vào bảng `ketluankham`. |
| **Luồng sự kiện phụ** | - **Bệnh nhân vắng mặt khi gọi loa**: Bác sĩ chuyển trạng thái vắng mặt và gọi bệnh nhân kế tiếp.<br>- **Thiếu chẩn đoán chính**: Hệ thống cảnh báo bắt buộc chọn bệnh/chẩn đoán trước khi kết thúc lượt khám. |
| **Tiền điều kiện** | Bệnh nhân đã check-in và nằm trong hàng đợi của phòng khám bác sĩ phụ trách. |
| **Hậu điều kiện** | Kết luận khám được lưu vào `ketluankham` và đồng bộ lên sổ khám bệnh (`so_kham_benh`). |

### Bảng 3.9: Bảng đặc tả use case Chỉ định cận lâm sàng & Kê đơn thuốc (`UC-08`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-08: Chỉ định cận lâm sàng & Kê đơn thuốc** |
| **Mô tả** | Bác sĩ lập phiếu chỉ định xét nghiệm/CĐHA hoặc kê đơn thuốc cho bệnh nhân, có kiểm tra tồn kho và cảnh báo tương tác thuốc. |
| **Actor** | Bác sĩ (`bacsi`). |
| **Luồng sự kiện chính** | 1. **Chỉ định CLS**: Bác sĩ chọn dịch vụ từ `dichvu` (hoặc mẫu chỉ định `mau_chi_dinh_bac_si`), hệ thống tạo `phieuchidinh` và `chitietphieuchidinh`, đồng thời cộng chi phí vào hóa đơn.<br>2. Sau khi KTV trả kết quả CLS, bác sĩ xem kết quả trực tiếp trên màn hình khám.<br>3. **Kê đơn thuốc**: Bác sĩ tìm thuốc trong `thuoc` (hiển thị tồn kho theo thời gian thực), nhập `LieuDung`, `duong_dung`, `so_ngay_dung`, `SoLuong`.<br>4. Hệ thống tự động kiểm tra cặp tương tác (`tuong_tac_thuoc`) và lưu đơn vào `donthuoc`, `ct_donthuoc`. |
| **Luồng sự kiện phụ** | - **Thuốc không đủ tồn kho**: Hệ thống cảnh báo và chặn kê vượt quá `SoLuongTon`.<br>- **Phát hiện tương tác thuốc**: Hệ thống hiển thị cảnh báo; nếu bác sĩ vẫn kê cần nhập `ly_do_override`. |
| **Tiền điều kiện** | Lượt khám đang ở trạng thái đang khám. |
| **Hậu điều kiện** | Phiếu chỉ định và đơn thuốc được lưu, sẵn sàng để Thu ngân thu tiền và KTV/Dược sĩ thực hiện. |

### Bảng 3.10: Bảng đặc tả use case Chỉ định nhập viện / Xuất viện (`UC-09`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-09: Chỉ định nhập viện / Xuất viện** |
| **Mô tả** | Bác sĩ ra quyết định nhập viện điều trị nội trú (hoặc chuyển từ cấp cứu sang nội trú) và cho bệnh nhân xuất viện khi điều trị ổn định. |
| **Actor** | Bác sĩ (`bacsi`). |
| **Luồng sự kiện chính** | 1. **Chỉ định nhập viện**: Bác sĩ chọn chuyển điều trị nội trú, nhập `LyDo`, `ma_icd10_chinh`, `nguon_nhap_vien`; hệ thống tạo bản ghi `nhapvien`.<br>2. Trong quá trình nội trú, bác sĩ theo dõi diễn biến (`theodoinoitru`) và lập y lệnh (`y_lenh`).<br>3. **Chỉ định xuất viện**: Khi đủ điều kiện ra viện, bác sĩ chọn kiểu xuất viện (`kieu_xuat_vien`), nhập `TinhTrangRaVien`, `LoiCanDan` và lưu vào `xuatvien`. |
| **Luồng sự kiện phụ** | - **Chưa chọn giường bệnh khi nhập viện**: Y tá/Lễ tân sẽ tiếp nhận xếp giường ở bước tiếp theo.<br>- **Còn y lệnh/tài chính chưa hoàn tất khi xuất viện**: Hệ thống nhắc hoàn tất thanh toán với Thu ngân trước khi đóng hồ sơ. |
| **Tiền điều kiện** | Bệnh nhân đang được khám (để nhập viện) hoặc đang điều trị nội trú trong `nhapvien` (để xuất viện). |
| **Hậu điều kiện** | Trạng thái điều trị nội trú được cập nhật; giường bệnh được giải phóng khi xuất viện. |

---

## 4. Nhóm Use Case: Y tá / Điều dưỡng (Web Portal)

### Bảng 3.11: Bảng đặc tả use case Đo sinh hiệu & Thực hiện y lệnh (`UC-10`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-10: Đo sinh hiệu & Thực hiện y lệnh** |
| **Mô tả** | Y tá đo và nhập các chỉ số sinh hiệu cho bệnh nhân trước khi vào phòng khám hoặc thực hiện các y lệnh chăm sóc nội trú/cấp cứu. |
| **Actor** | Y tá / Điều dưỡng (`yta`). |
| **Luồng sự kiện chính** | 1. Y tá chọn bệnh nhân trong danh sách chờ đo sinh hiệu (ngoại trú) hoặc danh sách bệnh nhân cấp cứu/nội trú.<br>2. Nhập các chỉ số: mạch, huyết áp, nhiệt độ, nhịp thở, SpO2, chiều cao, cân nặng vào bảng `sinh_hieu`.<br>3. Đối với bệnh nhân nội trú/cấp cứu, y tá xem danh sách `y_lenh` do bác sĩ lập và xác nhận đã thực hiện (tiêm truyền, chăm sóc, dùng thuốc tại giường). |
| **Luồng sự kiện phụ** | - **Chỉ số vượt ngưỡng cảnh báo**: Hệ thống làm nổi bật chỉ số bất thường để bác sĩ lưu ý khi khám. |
| **Tiền điều kiện** | Bệnh nhân đã được tiếp nhận check-in hoặc đang nằm trong hồ sơ cấp cứu/nội trú. |
| **Hậu điều kiện** | Chỉ số sinh hiệu và tiến độ thực hiện y lệnh được cập nhật theo thời gian thực cho Bác sĩ. |

### Bảng 3.12: Bảng đặc tả use case Xếp giường & Theo dõi nội trú (`UC-11`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-11: Xếp giường & Theo dõi nội trú** |
| **Mô tả** | Y tá xếp phòng/giường cho bệnh nhân mới nhập viện, thực hiện chuyển giường khi cần và ghi nhận theo dõi điều trị nội trú. |
| **Actor** | Y tá / Điều dưỡng (`yta`). |
| **Luồng sự kiện chính** | 1. Xem danh sách bệnh nhân có chỉ định `nhapvien` chờ xếp giường.<br>2. Chọn khu điều trị (`khu_dieu_tri`), phòng bệnh (`phongbenh`) và giường còn trống (`giuongbenh`) để gán cho bệnh nhân.<br>3. Trường hợp **Chuyển giường**: chọn giường mới, nhập lý do; hệ thống lưu lịch sử vào `lich_su_chuyen_giuong` và giải phóng giường cũ.<br>4. Ghi nhận tình trạng chăm sóc hằng ngày vào `theodoinoitru`. |
| **Luồng sự kiện phụ** | - **Giường đã có người nằm**: Hệ thống chỉ cho phép chọn giường có trạng thái trống. |
| **Tiền điều kiện** | Có chỉ định nhập viện (`nhapvien`) và còn giường trống trong `giuongbenh`. |
| **Hậu điều kiện** | Trạng thái giường được cập nhật; lịch sử nằm giường được ghi nhận để tính viện phí nội trú. |

---

## 5. Nhóm Use Case: KTV Xét nghiệm & KTV CĐHA (Web Portal)

### Bảng 3.13: Bảng đặc tả use case Tiếp nhận mẫu & Trả kết quả xét nghiệm (`UC-12`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-12: Tiếp nhận mẫu & Trả kết quả xét nghiệm** |
| **Mô tả** | Kỹ thuật viên xét nghiệm tiếp nhận phiếu chỉ định, lấy/nhận mẫu bệnh phẩm, thực hiện xét nghiệm và nhập kết quả trả về cho bác sĩ. |
| **Actor** | KTV Xét nghiệm (`ktv_xn`). |
| **Luồng sự kiện chính** | 1. KTV xem danh sách chỉ định xét nghiệm trong `phieuchidinh` / `chitietphieuchidinh` đã thanh toán.<br>2. Bấm **Tiếp nhận mẫu**, nhập `ma_mau`, `loai_benh_pham`, `thoi_diem_lay_mau`, `may_xet_nghiem`.<br>3. Sau khi chạy mẫu, nhập giá trị kết quả, đơn vị (`don_vi_ket_qua`) và đối chiếu khoảng tham chiếu.<br>4. Xác nhận **Trả kết quả** để cập nhật trạng thái hoàn thành. |
| **Luồng sự kiện phụ** | - **Bệnh nhân chưa thanh toán**: Hệ thống cảnh báo và chặn bước thực hiện nếu dịch vụ chưa được thu tiền (trừ trường hợp cấp cứu). |
| **Tiền điều kiện** | Bác sĩ đã lập phiếu chỉ định xét nghiệm và hóa đơn đã được thanh toán. |
| **Hậu điều kiện** | Kết quả xét nghiệm hiển thị ngay trên màn hình của Bác sĩ và ứng dụng Bệnh nhân. |

### Bảng 3.14: Bảng đặc tả use case Thực hiện & Trả kết quả CĐHA (`UC-13`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-13: Thực hiện & Trả kết quả CĐHA** |
| **Mô tả** | Kỹ thuật viên Chẩn đoán hình ảnh gọi bệnh nhân, thực hiện siêu âm/X-Quang/CT, tải ảnh kết quả và nhập mô tả kết luận. |
| **Actor** | KTV Chẩn đoán hình ảnh (`ktv_cdha`). |
| **Luồng sự kiện chính** | 1. KTV chọn bệnh nhân trong hàng chờ CĐHA và có thể bấm **Gọi loa** mời vào phòng chụp/siêu âm.<br>2. Bấm **Tiếp nhận** thực hiện dịch vụ trong `chitietphieuchidinh`.<br>3. Thực hiện kỹ thuật, tải tệp hình ảnh kết quả lên hệ thống và nhập nội dung mô tả, kết luận.<br>4. Bấm **Trả kết quả** để hoàn tất y lệnh. |
| **Luồng sự kiện phụ** | - **Chưa thanh toán viện phí**: Hệ thống chặn thực hiện và thông báo cho bệnh nhân/thu ngân.<br>- **Thiếu ảnh hoặc kết luận**: Yêu cầu bổ sung trước khi xác nhận trả kết quả. |
| **Tiền điều kiện** | Có chỉ định CĐHA hợp lệ và đã thanh toán. |
| **Hậu điều kiện** | Hình ảnh và kết luận CĐHA được lưu và trả về cho Bác sĩ lâm sàng cùng Bệnh nhân. |

---

## 6. Nhóm Use Case: Dược sĩ (Web Portal)

### Bảng 3.15: Bảng đặc tả use case Quản lý kho & Lô thuốc (`UC-14`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-14: Quản lý kho & Lô thuốc** |
| **Mô tả** | Dược sĩ quản lý danh mục thuốc, nhập lô thuốc mới, theo dõi hạn sử dụng và số lượng tồn kho theo từng lô. |
| **Actor** | Dược sĩ (`duocsi`). |
| **Luồng sự kiện chính** | 1. Dược sĩ truy cập phân hệ **Kho dược**.<br>2. Thêm/cập nhật thông tin thuốc trong bảng `thuoc` (tên thuốc, hoạt chất, đơn vị tính, hàm lượng, giá bán).<br>3. Nhập lô thuốc mới vào bảng `lo_thuoc` (số lô, hạn sử dụng, số lượng nhập, giá nhập).<br>4. Hệ thống tự động cộng dồn tồn kho và cảnh báo các lô sắp hết hạn hoặc dưới ngưỡng tồn tối thiểu. |
| **Luồng sự kiện phụ** | - **Lô thuốc đã hết hạn**: Hệ thống đánh dấu cảnh báo và không cho xuất cấp phát. |
| **Tiền điều kiện** | Dược sĩ đã đăng nhập với quyền quản lý kho dược. |
| **Hậu điều kiện** | Danh mục `thuoc` và `lo_thuoc` được cập nhật chính xác phục vụ kê đơn và xuất kho. |

### Bảng 3.16: Bảng đặc tả use case Xuất kho & Cấp phát thuốc (`UC-15`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-15: Xuất kho & Cấp phát thuốc** |
| **Mô tả** | Dược sĩ kiểm tra đơn thuốc đã thanh toán, thực hiện xuất kho theo lô (ưu tiên lô sắp hết hạn – FEFO) và cấp phát cho bệnh nhân. |
| **Actor** | Dược sĩ (`duocsi`). |
| **Luồng sự kiện chính** | 1. Dược sĩ xem danh sách đơn thuốc (`donthuoc`) đã hoàn tất thanh toán.<br>2. Kiểm tra chi tiết thuốc (`ct_donthuoc`), đối chiếu bệnh nhân.<br>3. Chọn **Xuất kho & Cấp phát**: hệ thống tự động trừ tồn kho trong `lo_thuoc` theo thứ tự hạn sử dụng gần nhất (FEFO) và ghi nhận vào `xuat_kho_thuoc`.<br>4. Cập nhật trạng thái đơn thuốc thành đã cấp phát (hoặc chuyển sang quy trình giao thuốc tận nhà qua `don_giao_thuoc` nếu bệnh nhân đăng ký). |
| **Luồng sự kiện phụ** | - **Đơn thuốc chưa thanh toán**: Hệ thống chặn xuất kho.<br>- **Không đủ tồn kho ở lô hiện tại**: Hệ thống báo lỗi và giữ nguyên tồn kho. |
| **Tiền điều kiện** | Đơn thuốc đã được bác sĩ kê và bệnh nhân đã thanh toán hóa đơn thuốc. |
| **Hậu điều kiện** | Tồn kho thuốc được trừ chính xác theo từng lô; lịch sử xuất kho được lưu vết. |

---

## 7. Nhóm Use Case: Thu ngân (Web Portal)

### Bảng 3.17: Bảng đặc tả use case Lập hóa đơn & Thu viện phí (`UC-16`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-16: Lập hóa đơn & Thu viện phí** |
| **Mô tả** | Thu ngân tổng hợp chi phí khám, CLS, thuốc và giường bệnh; áp dụng giảm trừ BHYT; thu tiền mặt, chuyển khoản hoặc tạo mã PayOS. |
| **Actor** | Thu ngân (`thungan` / `nhanvienthungan`). |
| **Luồng sự kiện chính** | 1. Thu ngân tìm kiếm bệnh nhân hoặc hóa đơn chờ thu trong `hoadon` / `ct_hoadon`.<br>2. Hệ thống tự động kiểm tra quyền lợi BHYT (`bhyt`) để tính `GiamBHYT` và `SoTienPhaiTra`.<br>3. Thu ngân chọn phương thức thanh toán: **Tiền mặt**, **Chuyển khoản** hoặc **PayOS (VietQR)**.<br>4. Xác nhận thu tiền: hệ thống lưu giao dịch vào `thanhtoan` (gắn `MaThuNgan`), cập nhật trạng thái đã thanh toán cho hóa đơn và các dịch vụ liên quan.<br>5. In hoặc xuất biên lai/hóa đơn điện tử. |
| **Luồng sự kiện phụ** | - **Giao dịch PayOS thất bại/hết hạn**: Giữ nguyên trạng thái chờ thanh toán.<br>- **Tiền khách đưa không hợp lệ**: Hệ thống cảnh báo kiểm tra lại số tiền. |
| **Tiền điều kiện** | Bệnh nhân có phát sinh hóa đơn hoặc y lệnh dịch vụ/đơn thuốc chưa thanh toán. |
| **Hậu điều kiện** | Hóa đơn được tất toán; bệnh nhân được mở quyền thực hiện CLS hoặc nhận thuốc. |

### Bảng 3.18: Bảng đặc tả use case Thu tạm ứng nội trú & Hoàn tiền (`UC-17`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-17: Thu tạm ứng nội trú & Hoàn tiền** |
| **Mô tả** | Thu ngân thu tiền tạm ứng cho bệnh nhân nhập viện, cấn trừ tạm ứng khi xuất viện và xử lý các yêu cầu hoàn tiền hợp lệ. |
| **Actor** | Thu ngân (`thungan`). |
| **Luồng sự kiện chính** | 1. **Thu tạm ứng nội trú**: Chọn hồ sơ `nhapvien`, nhập số tiền tạm ứng, phương thức thu và lưu vào `tam_ung_noi_tru`.<br>2. **Quyết toán / Cấn trừ**: Khi xuất viện, hệ thống tự động đối trừ tổng tiền tạm ứng với tổng viện phí nội trú trên `hoadon`.<br>3. **Xử lý hoàn tiền**: Xem danh sách `yeu_cau_hoan_tien` (từ hủy lịch có cọc hoặc tiền dư tạm ứng), kiểm tra điều kiện và xác nhận **Duyệt hoàn tiền** (ghi nhận giao dịch hoàn trong `thanhtoan`). |
| **Luồng sự kiện phụ** | - **Yêu cầu hoàn tiền không hợp lệ**: Thu ngân từ chối và nhập lý do.<br>- **Tạm ứng chưa đủ chi phí nội trú**: Hệ thống yêu cầu thu bổ sung phần chênh lệch. |
| **Tiền điều kiện** | Bệnh nhân có hồ sơ `nhapvien` (để tạm ứng) hoặc có yêu cầu hoàn tiền hợp lệ trong `yeu_cau_hoan_tien`. |
| **Hậu điều kiện** | Số dư tạm ứng và trạng thái hoàn tiền được cập nhật chính xác, minh bạch. |

---

## 8. Nhóm Use Case: Quản trị viên (Web Portal)

### Bảng 3.19: Bảng đặc tả use case Quản lý tài khoản & Phân quyền (`UC-18`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-18: Quản lý tài khoản & Phân quyền** |
| **Mô tả** | Quản trị viên tạo mới, chỉnh sửa, khóa/mở khóa tài khoản nhân sự, phân quyền theo vai trò và theo dõi nhật ký hoạt động hệ thống. |
| **Actor** | Quản trị viên (`admin`). |
| **Luồng sự kiện chính** | 1. Admin truy cập mục **Quản lý nhân sự & Tài khoản**.<br>2. Tạo mới hoặc cập nhật tài khoản trong `taikhoan` (chọn `VaiTro`, `MaKhoa`, `MaKhu`) và tạo hồ sơ chuyên môn tương ứng (`bacsi`, `nhanviencheckin`, `nhanvienthungan`).<br>3. Khóa/mở khóa tài khoản qua `trangthaihoatdong` hoặc cấp quyền chỉnh sửa hồ sơ (`cho_phep_chinh_sua`).<br>4. Tra cứu nhật ký thao tác hệ thống trong bảng `audit_log`. |
| **Luồng sự kiện phụ** | - **Khóa tài khoản**: Tài khoản bị khóa lập tức không thể đăng nhập hoặc gọi API.<br>- **Trùng SĐT/Email**: Hệ thống báo lỗi và yêu cầu kiểm tra lại. |
| **Tiền điều kiện** | Đăng nhập bằng tài khoản có `VaiTro = admin`. |
| **Hậu điều kiện** | Tài khoản và quyền truy cập của nhân sự được cập nhật đồng bộ trên toàn hệ thống. |

### Bảng 3.20: Bảng đặc tả use case Quản lý khoa, phòng, giường & Dịch vụ (`UC-19`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-19: Quản lý khoa, phòng, giường & Dịch vụ** |
| **Mô tả** | Quản trị viên thiết lập và bảo trì các danh mục nền tảng của bệnh viện gồm chuyên khoa, phòng khám, phòng/giường bệnh, dịch vụ y tế và gói khám. |
| **Actor** | Quản trị viên (`admin`). |
| **Luồng sự kiện chính** | 1. Admin chọn danh mục cần quản lý: **Khoa** (`khoa`), **Phòng khám** (`phongkham`), **Phòng bệnh & Giường** (`phongbenh`, `giuongbenh`), **Dịch vụ** (`dichvu`) hoặc **Gói khám** (`goi_kham`).<br>2. Thực hiện thêm mới, chỉnh sửa tên, mã y tế (`madichvuyte`), đơn giá (`Gia`), loại dịch vụ (`loai_dich_vu`) hoặc gán khoa/khu.<br>3. Lưu thay đổi vào cơ sở dữ liệu. |
| **Luồng sự kiện phụ** | - **Xóa danh mục đang phát sinh dữ liệu**: Hệ thống ngăn xóa cứng để bảo toàn toàn vẹn dữ liệu lịch sử, chỉ cho phép ngừng kích hoạt. |
| **Tiền điều kiện** | Đăng nhập với quyền `admin`. |
| **Hậu điều kiện** | Các danh mục mới được áp dụng ngay cho việc đặt lịch, tiếp đón, khám bệnh và tính viện phí. |

### Bảng 3.21: Bảng đặc tả use case Quản lý lịch làm việc, Chấm công & Lương (`UC-20`)

| Thành phần | Nội dung |
| :--- | :--- |
| **Mã & Tên Use Case** | **UC-20: Quản lý lịch làm việc, Chấm công & Lương** |
| **Mô tả** | Quản trị viên sắp xếp lịch làm việc, phân công ca trực 24/7, duyệt đơn xin nghỉ/đổi ca, quản lý chấm công khuôn mặt và tính bảng lương tháng. |
| **Actor** | Quản trị viên (`admin`). |
| **Luồng sự kiện chính** | 1. Admin thiết lập ca khám (`cakham`), mẫu lịch tuần (`mau_lich_tuan`), xếp lịch làm việc bác sĩ (`lichlamviec`) và phân công ca trực 24/7 (`phan_cong_truc`).<br>2. Xem và duyệt đơn xin nghỉ/đổi ca (`don_xin_nghi_doi_ca`) của nhân viên.<br>3. Theo dõi dữ liệu chấm công nhận diện khuôn mặt (`cham_cong_nhan_vien`, `nhan_vien_khuon_mat`).<br>4. Cấu hình hệ số lương (`cau_hinh_luong_nhan_vien`) và tổng hợp bảng lương tháng (`bang_luong_thang`). |
| **Luồng sự kiện phụ** | - **Trùng ca trực hoặc phòng khám**: Hệ thống cảnh báo xung đột lịch khi phân công. |
| **Tiền điều kiện** | Đăng nhập với quyền `admin` và đã có danh sách nhân sự, ca khám, phòng khám. |
| **Hậu điều kiện** | Lịch làm việc/ca trực được công bố; bảng lương tháng được tính toán và lưu trữ chính xác. |
