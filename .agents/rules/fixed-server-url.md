---
trigger: always_on
description: Quy tắc bắt buộc giữ cố định đường dẫn Server API & Cloudflare Tunnel cho dự án PHONGKHAMXANH, không được tự ý đổi URL hoặc tắt tiến trình cloudflared.
---

# Quy Tắc Bắt Buộc: Không Được Đổi Đường Dẫn Server

1. **KHÔNG ĐƯỢC tự ý thay đổi đường dẫn Server API** (`ApiConfig.defaultProductionUrl` trong `phongkhamfy/lib/config/api_config.dart` và `SERVER_SETUP.md`) khi chưa có yêu cầu rõ ràng từ người dùng.
   - Đường dẫn cố định hiện tại: `https://toner-both-cyber-noticed.trycloudflare.com`
2. **KHÔNG ĐƯỢC tắt hoặc khởi động lại tiến trình `cloudflared.exe`** khi không cần thiết (vì tắt `cloudflared` sẽ làm đổi URL Quick Tunnel và khiến toàn bộ app đã cài trên điện thoại mất kết nối).
   - Khi cần nạp lại `.env` hoặc làm mới Laravel, **CHỈ được restart `php artisan serve --host=0.0.0.0 --port=8000`**, tuyệt đối giữ nguyên tiến trình `cloudflared.exe`.
3. **KHÔNG ĐƯỢC rơi về `http://10.0.2.2:8000` hoặc `ngrok` miễn phí** (`ERR_NGROK_725` / `ERR_NGROK_6024`) khi build APK phát hành cho điện thoại thật.
4. **Khi build APK phát hành (`flutter build apk --release`)**, luôn đảm bảo:
   - Giữ đúng URL cố định ở mục 1 trong cả `phongkhamfy/lib/config/api_config.dart` và cờ `--dart-define=API_BASE_URL=...`.
   - Đồng bộ `version` và `build_number` khớp nhau ở cả 3 nơi: `phongkhamfy/pubspec.yaml`, `phongkhamfy/lib/services/app_update_service.dart`, và `phongkham-api/storage/app/app_version.json`.
5. **Trường hợp bất khả kháng** (máy tính bị khởi động lại làm mất tiến trình `cloudflared.exe`):
   - Phải kiểm tra xem `cloudflared` có còn chạy không trước khi khởi chạy mới.
   - Chỉ được cập nhật URL mới khi tiến trình `cloudflared` cũ thực sự đã tắt hoàn toàn, và phải thông báo rõ ràng cho người dùng ngay lập tức.
