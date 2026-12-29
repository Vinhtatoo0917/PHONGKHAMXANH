# Giữ nguyên mọi hàm JNI native để R8 không bao giờ làm vỡ kết nối C++/Rust/TFLite
-keepclasseswithmembernames class * {
    native <methods>;
}

# Flutter wrapper, engine & plugins
-keep class io.flutter.app.** { *; }
-keep class io.flutter.plugin.** { *; }
-keep class io.flutter.util.** { *; }
-keep class io.flutter.view.** { *; }
-keep class io.flutter.** { *; }
-keep class io.flutter.plugins.** { *; }
-dontwarn com.google.android.play.core.**

# TensorFlow Lite (MobileFaceNet JNI, Interpreter & FlatBuffers)
-keep class org.tensorflow.lite.** { *; }
-keep class com.google.flatbuffers.** { *; }
-dontwarn org.tensorflow.lite.**

# Google ML Kit (Face Detection & 3D Face Mesh 468 điểm)
-keep class com.google.mlkit.** { *; }
-keep class com.google.android.gms.internal.mlkit_** { *; }
-keep class com.google.android.odml.** { *; }
-keep class com.google.android.gms.vision.** { *; }
-dontwarn com.google.mlkit.**
-dontwarn com.google.android.gms.**

# CameraX / Camera plugin
-keep class androidx.camera.** { *; }
-dontwarn androidx.camera.**

# Geolocator / OpenFilex / SharedPreferences / WebView / Firebase Auth
-keep class com.baseflow.geolocator.** { *; }
-keep class com.crazecoder.openfile.** { *; }
-keep class dev.fluttercommunity.** { *; }
-keep class com.google.firebase.** { *; }
-keep class com.dexterous.flutterlocalnotifications.** { *; }
-dontwarn com.crazecoder.openfile.**
-dontwarn com.baseflow.geolocator.**
-dontwarn com.google.firebase.**
-dontwarn com.dexterous.flutterlocalnotifications.**
