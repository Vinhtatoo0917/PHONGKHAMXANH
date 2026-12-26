# AI Handoff Guide — Hệ thống Bệnh viện MediCore (`PHONGKHAMXANH`)

> **Mục đích**: Tài liệu bàn giao đầy đủ kiến trúc, tài khoản demo toàn bộ 9 vai trò, các thay đổi mới nhất, quy tắc CSDL/chống xung đột và hướng dẫn kiểm thử để AI Agent mới có thể đọc và làm tiếp ngay lập tức.

---

## 1. Kiến trúc & Môi trường chạy Local

- **Thư mục gốc**: `c:\Users\ADMIN\Documents\PHONGKHAMXANH`
- **Server Cố Định & Tunnel cho điện thoại thật**: Xem chi tiết bắt buộc tại [`SERVER_SETUP.md`](SERVER_SETUP.md) (luôn chạy MySQL + Laravel `--host=0.0.0.0 --port=8000` + Cloudflare Tunnel `cloudflared.exe`, KHÔNG dùng ngrok miễn phí, và luôn giữ `ApiConfig.defaultProductionUrl` + `--dart-define=API_BASE_URL=...` khi build APK).
- **Backend + Web Portal (Laravel + MySQL `phongkham`)**: `phongkham-api/`
  - Chạy server:
    ```powershell
    Set-Location "c:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkham-api"
    php artisan serve --host=127.0.0.1 --port=8000
    ```
  - **Quan trọng**: Toàn bộ API routes & Portal web routes nằm trong `phongkham-api/routes/web.php` (không dùng `routes/api.php`).
- **Ứng dụng Bệnh nhân (Flutter Web/Mobile)**: `phongkhamfy/`
  - Chạy server:
    ```powershell
    Set-Location "c:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkhamfy"
    flutter run -d web-server --web-hostname 127.0.0.1 --web-port 8081
    ```
  - Khi đang chạy `flutter run`, gửi `R` + Enter vào stdin để Hot Restart nhanh.

---

## 2. Danh sách Tài khoản Demo (Mật khẩu chung: `123456`)

| Vai trò | SĐT đăng nhập | Email | Giao diện |
|---|---|---|---|
| **Admin** | `967287418` | `admin@gmail.com` | `http://127.0.0.1:8000/portal/admin` |
| **Lễ tân** | `934567890` | `checkin@gmail.com` | `http://127.0.0.1:8000/portal/le-tan` |
| **Bác sĩ** | `363455203` | `kieuvi15112005@gmail.com` | `http://127.0.0.1:8000/portal/bac-si` |
| **Y tá** | `911223344` | `yta@gmail.com` | `http://127.0.0.1:8000/portal/y-ta` |
| **Dược sĩ** | `922334455` | `duocsi@gmail.com` | `http://127.0.0.1:8000/portal/duoc-si` |
| **KTV Xét nghiệm** | `933445566` | `ktvxn@gmail.com` | `http://127.0.0.1:8000/portal/ktv-xn` |
| **KTV CĐHA** | `944556677` | `ktvcdha@gmail.com` | `http://127.0.0.1:8000/portal/ktv-cdha` |
| **Thu ngân** | `945678901` | `thungan@gmail.com` | `http://127.0.0.1:8000/portal/thu-ngan` |
| **Bệnh nhân** | `908000237` (hoặc `908000299`) | `benhnhan237@gmail.com` | `http://127.0.0.1:8081/` |

---

## 3. Trạng thái Hoàn thành & Các Tính năng Mới nhất

### A. Ứng dụng Bệnh nhân (`phongkhamfy/lib/views/...`) — 23/23 màn hình lõi đã hoàn thành
Chi tiết quy chuẩn giao diện di động (`#F3F6FA`, header gradient 3-stop, `maxWidth: 440`, `TextEditingController` dispose trễ 500ms trong bottom sheet) xem tại `AI_HANDOFF_PATIENT_APP.md`.
- Đã hoàn thành thêm so với bản `AI_HANDOFF_PATIENT_APP.md` trước đó:
  - `patient/bhyt_giay_to_view.dart` (BHYT & Giấy tờ tùy thân, chặn sửa/xóa khi đã xác minh).
  - `shared/thong_bao_view.dart` + tích hợp chuông thông báo trên `home/home_view.dart`.
  - `patient/edit_profile_view.dart` (khóa trường định danh khi đã có CCCD) & `patient/change_password_view.dart` (xử lý khóa 429 & `require_relogin`).

### B. Web Portal Bệnh viện (`phongkham-api/resources/views/portal/...`)
1. **Loa gọi bệnh nhân tiếng Việt chuẩn (`/tts/vi`)**:
   - Controller: `app/Http/Controllers/TtsController.php` (`GET /tts/vi?text=...`), tách đoạn >160 ký tự, trả về `audio/mpeg` và cache tại `storage/app/tts_cache/`.
   - Helper dùng chung trong `resources/views/portal/layout.blade.php`: `window.mediCoreSpeakVi(text)` và `window.mediCoreStopSpeak()` (ưu tiên audio `/tts/vi`, fallback chỉ chọn voice `vi`/`vi-VN`, tuyệt đối không fallback giọng tiếng Anh).
   - Đã gắn vào `bac_si.blade.php`, `le_tan.blade.php` (TV sảnh chờ), `ktv_cdha.blade.php`.
2. **Xếp lịch làm việc cho KTV XN, KTV CĐHA & Nhân sự**:
   - **Admin** (`resources/views/portal/pages/admin.blade.php` — Tab `Lịch trực 24/7`): có form **Phân công Ca làm việc / Ca trực**, bộ lọc theo **Vai trò** (`ktv_xn`, `ktv_cdha`, `bacsi`, `yta`, `duocsi`, `thungan`, `checkin`) & **Ngày**, nút xóa ca.
   - **Backend** (`NoiTruController.php` + `routes/web.php`): mở `GET /noi-tru/lich-truc` và `POST /noi-tru/lich-truc/{id}/xac-nhan` cho `ktv_xn`, `ktv_cdha`, `duocsi`, `thungan`, `checkin`; thêm bộ lọc `vai_tro` và kiểm tra quyền sở hữu khi xác nhận ca.
   - **KTV XN & KTV CĐHA** (`ktv_xn.blade.php`, `ktv_cdha.blade.php`, helper `window.loadMyShiftSchedule` trong `layout.blade.php`): có mục **Lịch làm việc của tôi** và nút **Xác nhận nhận ca**.

### C. Kiểm thử E2E đã chạy & PASS
- Đã kiểm thử trực tiếp trên trình duyệt cho **toàn bộ 9 vai trò** (Patient App `8081` + 8 Actor Portal `8000`) và luồng **Admin xếp ca → KTV XN / KTV CĐHA xác nhận nhận ca** — tất cả PASS, không có lỗi JS/HTTP 500.

---

## 4. Trạng thái Git & Việc có thể làm tiếp

- **Trạng thái Git hiện tại**: Có các thay đổi chưa commit trong working tree (cả `phongkham-api` và `phongkhamfy`, bao gồm `TtsController.php`, cập nhật BHYT/Thông báo/Hồ sơ/Đổi mật khẩu, và chức năng xếp lịch KTV). Khi đẩy lên GitHub (`git push origin master`), cần chạy tương tác nếu Windows chưa lưu GitHub credentials.
- **Hướng phát triển tiếp theo (nếu người dùng yêu cầu)**:
  1. Bổ sung mục **Lịch làm việc của tôi** cho các khối nhân sự hỗ trợ còn lại (`duocsi`, `thungan`, `checkin`) dùng lại `window.loadMyShiftSchedule(...)` trong `layout.blade.php` (API backend đã mở sẵn).
  2. Tối ưu polling nền trong `portal/layout.blade.php` / các trang portal để ngừng gọi API ngay khi `localStorage.getItem('medicore_token')` bị xóa lúc đăng xuất (tránh 401 thoáng qua khi chuyển tài khoản nhanh).
  3. Hoàn thiện/kiểm tra các màn hình Flutter còn lại ngoài nhóm Bệnh nhân (nếu cần: `auth/`, `patient_mobile_hub_view.dart`).

---

## 5. Lưu ý CSDL & Quy tắc an toàn bắt buộc
- Không đoán tên cột MySQL: luôn kiểm tra nhanh bằng `php artisan tinker --execute="echo json_encode(Schema::getColumnListing('ten_bang'));"`.
- Sau khi sửa PHP luôn chạy `php -l <file.php>`.
- Sau khi sửa Dart luôn chạy `flutter analyze <file.dart>`.
- Luôn kiểm tra thực tế trên trình duyệt (`http://127.0.0.1:8000` / `http://127.0.0.1:8081`) trước khi báo hoàn thành.
