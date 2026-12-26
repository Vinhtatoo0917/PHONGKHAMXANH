---
trigger: always_on
description: Quy tắc bắt buộc siêu nén APK an toàn (không lỗi runtime) cho dự án PHONGKHAMXANH mỗi khi build phát hành Flutter Android.
---

# Quy Tắc Bắt Buộc: Siêu Nén APK An Toàn (Không Lỗi)

1. **Lệnh build APK phát hành bắt buộc bỏ `x86_64` (chỉ giữ kiến trúc điện thoại thật `arm64-v8a` + `armeabi-v7a`)**:
   ```powershell
   flutter build apk --release --target-platform android-arm64,android-arm --dart-define=API_BASE_URL=https://toner-both-cyber-noticed.trycloudflare.com --dart-define=APP_VERSION=<x.y.z> --dart-define=APP_BUILD_NUMBER=<n>
   ```
   - Không chạy `flutter build apk --release` thiếu `--target-platform`, vì mặc định Flutter sẽ nhồi thêm `lib/x86_64` (~20–56 MB) chỉ dành cho máy ảo giả lập.
2. **Giữ nguyên cấu hình nén trong `phongkhamfy/android/app/build.gradle.kts`**:
   - `packaging { jniLibs { useLegacyPackaging = true; excludes += listOf("lib/x86/**", "lib/x86_64/**") } }` (nén `.so` bằng DEFLATE giảm ~60% dung lượng và loại bỏ triệt để `.so` giả lập từ AAR MLKit/TFLite).
   - `buildTypes.release`: `isMinifyEnabled = true`, `isShrinkResources = true`, kèm `proguard-rules.pro`.
   - `androidResources`: `noCompress += listOf("tflite", "lite")` (bắt buộc để TFLite nạp model không lỗi) và `localeFilters += listOf("vi", "en")`.
3. **Giữ đầy đủ rule an toàn trong `phongkhamfy/android/app/proguard-rules.pro`** để R8 không bao giờ xóa nhầm class/JNI gây crash:
   - Giữ `io.flutter.**`, `org.tensorflow.lite.**`, `com.google.mlkit.**`, `com.google.android.gms.internal.mlkit_**`, `com.google.android.odml.**`, `androidx.camera.**`, `com.baseflow.geolocator.**`, `com.crazecoder.openfile.**`, toàn bộ `native <methods>`, và `-dontwarn com.google.android.play.core.**`.
4. **Không thêm lại các thư viện native nặng không cần thiết** (như `mobile_scanner` / `libbarhopper_v3.so`, `data_table_2`); luôn nén ảnh trong `assets/` (`banner <= 1080px` JPEG Q80, `icon <= 512px` PNG).
5. **Kiểm tra sau mỗi lần build**:
   - Đảm bảo `flutter test` pass trước khi build.
   - Xác nhận dung lượng `app-release.apk` sau nén nằm ở mức tối ưu (~48–52 MB cho bản 2 ABI `arm64-v8a` + `armeabi-v7a`, không còn `lib/x86_64`).
   - Đồng bộ `version` & `build_number` ở 3 nơi (`pubspec.yaml`, `app_update_service.dart`, `app_version.json`) và xác nhận `GET /app/version` trả về bản mới nhất.
