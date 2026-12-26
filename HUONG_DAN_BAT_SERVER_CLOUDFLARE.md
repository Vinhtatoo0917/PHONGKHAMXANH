# Hướng Dẫn Bật Server Để App Điện Thoại Khác Mạng Truy Cập Được (Cloudflare Tunnel)

Hướng dẫn này giúp bạn mở server Laravel (`phongkham-api`) trên máy tính ra Internet bằng **Cloudflare Tunnel**, để app Flutter (`phongkhamfy`) trên điện thoại thật dùng 4G/5G hoặc Wi-Fi khác vẫn kết nối được.

---

## Điều kiện cần có

1. **Database MySQL đang chạy** (bật Laragon / MySQL trên cổng `3306`).
2. **`cloudflared.exe`** đã được tải sẵn tại: `C:\Users\ADMIN\bin\cloudflared.exe`.

---

## Bước 1: Bật server Laravel

Mở **PowerShell (cửa sổ 1)** tại thư mục dự án và chạy:

```powershell
cd C:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkham-api
php artisan serve --host=0.0.0.0 --port=8000
```

> Giữ nguyên cửa sổ này, **không tắt** trong suốt quá trình sử dụng.

---

## Bước 2: Bật Cloudflare Tunnel

Mở **PowerShell (cửa sổ 2)** và chạy:

```powershell
C:\Users\ADMIN\bin\cloudflared.exe tunnel --url http://127.0.0.1:8000
```

Đợi vài giây, màn hình sẽ hiện ra một đường dẫn dạng:

```text
https://xxxx-xxxx-xxxx-xxxx.trycloudflare.com
```

Hãy copy chính xác đường dẫn `https://...` này (không có dấu `/` ở cuối).

> Giữ nguyên cửa sổ này, **không tắt**. Nếu tắt rồi bật lại, Cloudflare sẽ cấp một đường dẫn mới khác.

---

## Bước 3: Kết nối app Flutter (`phongkhamfy`) với link Tunnel

App Flutter đã hỗ trợ sẵn biến `API_BASE_URL` trong `phongkhamfy/lib/config/api_config.dart`, bạn không cần sửa code.

Mở **PowerShell (cửa sổ 3)** tại `phongkhamfy`:

```powershell
cd C:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkhamfy
```

Chọn 1 trong 2 cách sau (thay `<LINK_TUNNEL>` bằng link bạn vừa copy ở Bước 2):

### Cách 1: Cắm cáp USB chạy trực tiếp lên điện thoại
```powershell
flutter run --dart-define=API_BASE_URL=<LINK_TUNNEL>
```

### Cách 2: Build file APK để cài lên điện thoại mang đi test
```powershell
flutter build apk --release --dart-define=API_BASE_URL=<LINK_TUNNEL>
```

Sau khi build xong, file APK nằm tại:
```text
phongkhamfy\build\app\outputs\flutter-apk\app-release.apk
```
Bạn gửi file này sang điện thoại Android và cài đặt là dùng được ở bất kỳ mạng nào.

---

## Lưu ý quan trọng

- **Giữ máy tính hoạt động**: Máy tính phải mở, không rơi vào chế độ ngủ (Sleep), và cả **2 cửa sổ** (`php artisan serve` + `cloudflared`) phải đang chạy.
- **Khi đổi link Tunnel**: Vì dùng Quick Tunnel miễn phí (`trycloudflare.com`), mỗi lần bạn tắt `cloudflared` và bật lại thì URL sẽ đổi. Khi URL đổi, bạn cần chạy lại `flutter run` hoặc build lại file APK với URL mới.
- **Chạy lại local bình thường**: Khi không dùng `--dart-define=API_BASE_URL=...`, app tự động quay về cấu hình local mặc định (`10.0.2.2:8000` cho Android Emulator, `127.0.0.1:8000` cho Web/iOS).
