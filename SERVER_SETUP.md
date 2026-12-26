# Cấu Hình Server Cố Định — MediCore (PHONGKHAMXANH)

> **DÀNH CHO AI & DEVELOPER:** Đọc file này trước khi bật server, sửa kết nối API, hoặc build file APK phát hành cho điện thoại thật.

---

## 1. Kiến trúc Server Cố Định (3 tiến trình bắt buộc)

Hệ thống cần **đúng 3 tiến trình** chạy song song trên máy Windows này:

| # | Dịch vụ | Cổng / Địa chỉ | Lệnh khởi chạy chuẩn | Lưu ý quan trọng |
|---|---|---|---|---|
| 1 | **MySQL (Laragon)** | `127.0.0.1:3306` | `& "C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe" --defaults-file="C:\laragon\bin\mysql\mysql-8.4.3-winx64\my.ini" --console` | Phải chạy trước Laravel. |
| 2 | **Laravel Backend (`phongkham-api`)** | `http://0.0.0.0:8000` | `cd C:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkham-api; & "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" artisan serve --host=0.0.0.0 --port=8000` | Nếu `php.exe` chạy lâu bị chậm/tăng CPU, chỉ cần restart tiến trình này — **KHÔNG tắt `cloudflared`**. |
| 3 | **Cloudflare Tunnel (`cloudflared`)** | Trỏ vào `http://127.0.0.1:8000` | `& "C:\Users\ADMIN\bin\cloudflared.exe" tunnel --url http://127.0.0.1:8000` | **GIỮ NGUYÊN tiến trình này không tắt** để giữ URL public cố định. |

---

## 2. URL Public Cố Định Hiện Tại

- **URL đang chạy cố định:**
  ```text
  https://toner-both-cyber-noticed.trycloudflare.com
  ```
- **API Version Check:** `https://toner-both-cyber-noticed.trycloudflare.com/app/version`
- **Link tải APK mới nhất:** `https://toner-both-cyber-noticed.trycloudflare.com/app/download-apk`
- **Web Portal cục bộ:** `http://127.0.0.1:8000/portal/login`

### Tuyệt đối KHÔNG dùng ngrok miễn phí
- Tên miền `spectator-maternity-enclosure.ngrok-free.dev` thuộc gói ngrok miễn phí (giới hạn 1 GB/tháng), đã vượt hạn mức (`ERR_NGROK_725` — lỗi `HTTP 403`) và hiện màn hình cảnh báo `ERR_NGROK_6024` khi mở trên trình duyệt.
- Luôn dùng **Cloudflare Tunnel (`cloudflared.exe`)**: không giới hạn băng thông, không có trang cảnh báo, tải file APK 160 MB ổn định.

---

## 3. Quy Tắc BẮT BUỘC Khi AI Build APK (Chống lỗi `10.0.2.2` / Không kết nối được Server)

> **Cảnh báo lịch sử:** Nếu build APK mà `ApiConfig.baseUrl` rơi về `http://10.0.2.2:8000` (địa chỉ chỉ dành cho Android Emulator), điện thoại thật sẽ treo 20 giây rồi báo *"Không thể kết nối đến server"*.

1. **Kiểm tra `defaultProductionUrl`** trong `phongkhamfy/lib/config/api_config.dart`:
   - Luôn đảm bảo `ApiConfig.defaultProductionUrl` trùng khớp 100% với URL Cloudflare Tunnel đang chạy (không có dấu `/` ở cuối).
2. **Luôn truyền `--dart-define=API_BASE_URL` khi build APK:**
   ```powershell
   cd C:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkhamfy
   flutter build apk --release --dart-define=API_BASE_URL=https://toner-both-cyber-noticed.trycloudflare.com
   ```
3. **Phát hành OTA đầy đủ 4 bước sau khi build (BẮT BUỘC ĐỒNG BỘ CẢ 3 NƠI):**
   - Tăng `version: X.Y.Z+BUILD` trong `phongkhamfy/pubspec.yaml`.
   - **Cập nhật `currentVersion` và `currentBuildNumber` (`defaultValue`) trong `phongkhamfy/lib/services/app_update_service.dart` khớp 100% với `pubspec.yaml`** (nếu quên, app cài xong vẫn báo có bản cập nhật lặp vô hạn!).
   - Copy `phongkhamfy\build\app\outputs\flutter-apk\app-release.apk` sang `phongkham-api\public\downloads\app-release.apk`.
   - Cập nhật `version` và `build_number` trong `phongkham-api\storage\app\app_version.json`.
   - Kiểm tra trực tiếp bằng lệnh:
     ```powershell
     Invoke-RestMethod -Uri "https://toner-both-cyber-noticed.trycloudflare.com/app/version" -TimeoutSec 10
     ```

---

## 4. Quy Trình Kiểm Tra Sức Khỏe Server Nhanh (Cho AI)

Chạy 1 lệnh PowerShell để xác minh cả 3 dịch vụ và tốc độ phản hồi:

```powershell
Get-Process -Name mysqld,php,cloudflared -ErrorAction SilentlyContinue | Select-Object Name,Id,CPU,StartTime | Format-Table -AutoSize
$sw = [System.Diagnostics.Stopwatch]::StartNew()
Invoke-WebRequest -Uri "http://127.0.0.1:8000/app/version" -TimeoutSec 5 -UseBasicParsing | Select-Object StatusCode
Write-Output "Local latency: $($sw.ElapsedMilliseconds)ms"
$sw.Restart()
Invoke-WebRequest -Uri "https://toner-both-cyber-noticed.trycloudflare.com/app/version" -TimeoutSec 8 -UseBasicParsing | Select-Object StatusCode
Write-Output "Tunnel latency: $($sw.ElapsedMilliseconds)ms"
```

- **Bình thường:** Local `< 250ms`, Tunnel `< 800ms`.
- **Nếu `php.exe` chậm hoặc CPU tăng cao:** Chỉ restart `php artisan serve --host=0.0.0.0 --port=8000`, **không** restart `cloudflared.exe`.
- **Nếu máy tính bị tắt/restart làm `cloudflared.exe` mất tiến trình:**
  1. Bật lại `mysqld`, `php artisan serve --host=0.0.0.0 --port=8000`, và `cloudflared.exe tunnel --url http://127.0.0.1:8000`.
  2. Lấy URL mới do Cloudflare cấp, cập nhật vào `SERVER_SETUP.md` (file này) và `ApiConfig.defaultProductionUrl` trong `phongkhamfy/lib/config/api_config.dart`, sau đó build lại APK.

---

## 5. Nâng Cấp Lên URL Cố Định Vĩnh Viễn (Kể Cả Khi Tắt Máy)

Quick Tunnel (`*.trycloudflare.com`) giữ URL cố định miễn là tiến trình `cloudflared.exe` còn chạy. Nếu muốn URL **không bao giờ đổi kể cả khi khởi động lại máy tính**, thực hiện 1 lần với tên miền Cloudflare miễn phí (Cloudflare Named Tunnel):

```powershell
C:\Users\ADMIN\bin\cloudflared.exe tunnel login
C:\Users\ADMIN\bin\cloudflared.exe tunnel create phongkhamxanh
C:\Users\ADMIN\bin\cloudflared.exe tunnel route dns phongkhamxanh api.tenmiencuaban.com
```
Sau đó tạo `C:\Users\ADMIN\.cloudflared\config.yml` trỏ `api.tenmiencuaban.com` → `http://127.0.0.1:8000` và chạy `cloudflared.exe service install` để tự khởi động cùng Windows.
