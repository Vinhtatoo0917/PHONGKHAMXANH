import 'dart:typed_data';
import 'package:google_mlkit_face_detection/google_mlkit_face_detection.dart';

/// Stub cho nền tảng Web (không có dart:ffi / TFLite native).
class MobileFaceNetService {
  static bool get isSupported => false;

  static Future<void> warmUp() async {}

  static Future<List<double>?> extractEmbedding(
    Uint8List imageBytes,
    Face face,
  ) async =>
      null;

  static void dispose() {}
}
