---
trigger: always_on
description: Quy tắc bắt buộc chỉ chạy lệnh build file APK khi người dùng yêu cầu rõ ràng, không tự ý build APK sau mỗi lần sửa code hay tối ưu.
---

# Quy Tắc Bắt Buộc: Chỉ Build APK Khi Có Yêu Cầu

1. **KHÔNG ĐƯỢC tự ý chạy `flutter build apk`** sau khi sửa code, tối ưu, sửa lỗi hay nâng cấp bảo mật.
2. **CHỈ ĐƯỢC build file APK** khi người dùng nói rõ ràng bằng các yêu cầu như: `"build file apk"`, `"build đi"`, `"đóng gói apk"`, `"xuất apk"`, `"build bản mới"`, hoặc `"phát hành apk"`.
3. **Khi người dùng chưa yêu cầu build APK**:
   - Chỉ thực hiện chỉnh sửa code, kiểm tra cú pháp (`php -l`, `flutter analyze`), và chạy kiểm thử (`flutter test` / kiểm tra API) để đảm bảo không lỗi.
   - Không tự động tăng `version` / `build_number` trong `pubspec.yaml`, `app_update_service.dart`, `app_version.json` cho đến khi người dùng yêu cầu build APK.
   - Cuối phản hồi chỉ cần báo ngắn gọn đã sửa/tối ưu xong và sẵn sàng build APK khi người dùng yêu cầu.
4. **Khi người dùng yêu cầu build APK**:
   - Tuân thủ đầy đủ 2 rule còn lại: `fixed-server-url.md` (giữ cố định URL server) và `apk-ultra-compression.md` (siêu nén `--target-platform android-arm64,android-arm`, đồng bộ version/build_number ở 3 nơi, kiểm tra `X86_COUNT=0` và `/app/version`).
