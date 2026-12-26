import 'dart:math' as math;
import 'dart:typed_data';
import 'dart:ui' as ui;
import 'package:google_mlkit_face_detection/google_mlkit_face_detection.dart';
import 'package:tflite_flutter/tflite_flutter.dart';

/// Dịch vụ trích xuất vector đặc trưng khuôn mặt bằng mạng nơ-ron sâu MobileFaceNet (TFLite).
///
/// - Đầu vào: Ảnh khuôn mặt 112x112x3 được căn chỉnh theo chuẩn ArcFace/InsightFace
///   (tâm 2 mắt đặt tại (38.29, 51.70) và (73.53, 51.50), chuẩn hóa (rgb - 127.5) / 128.0).
/// - Sử dụng Test-Time Augmentation (trung bình vector ảnh gốc + ảnh lật ngang) rồi chuẩn hóa L2.
/// - Đầu ra: Vector embedding 192 chiều (đơn vị L2), độ phân tách cực cao giữa 2 người khác nhau.
class MobileFaceNetService {
  static const String _modelAsset = 'assets/models/mobilefacenet.tflite';
  static const int _inputSize = 112;

  static Interpreter? _interpreter;
  static Future<Interpreter?>? _loadingFuture;
  static int _outputDim = 192;

  static bool get isSupported => true;

  static Future<void> warmUp() async {
    await _ensureInterpreter();
  }

  static Future<Interpreter?> _ensureInterpreter() async {
    if (_interpreter != null) return _interpreter;
    if (_loadingFuture != null) return _loadingFuture;

    _loadingFuture = _loadInterpreter();
    final result = await _loadingFuture;
    if (result == null) {
      _loadingFuture = null;
    }
    return result;
  }

  static Future<Interpreter?> _loadInterpreter() async {
    try {
      final options = InterpreterOptions()..threads = 2;
      final interp = await Interpreter.fromAsset(_modelAsset, options: options);
      final outShape = interp.getOutputTensor(0).shape;
      if (outShape.isNotEmpty) {
        _outputDim = outShape.last;
      }
      _interpreter = interp;
      return interp;
    } catch (_) {
      return null;
    }
  }

  /// Trích xuất embedding 192 chiều từ ảnh JPEG/PNG và khuôn mặt đã nhận diện bởi ML Kit.
  static Future<List<double>?> extractEmbedding(
    Uint8List imageBytes,
    Face face,
  ) async {
    final interp = await _ensureInterpreter();
    if (interp == null) return null;

    final rawLeftEye = face.landmarks[FaceLandmarkType.leftEye]?.position;
    final rawRightEye = face.landmarks[FaceLandmarkType.rightEye]?.position;
    if (rawLeftEye == null || rawRightEye == null) return null;

    // Đảm bảo eyeL luôn nằm bên trái ảnh (x nhỏ hơn) để không bao giờ xoay ngược 180°
    final eyeL = rawLeftEye.x <= rawRightEye.x ? rawLeftEye : rawRightEye;
    final eyeR = rawLeftEye.x <= rawRightEye.x ? rawRightEye : rawLeftEye;

    final dx = (eyeR.x - eyeL.x).toDouble();
    final dy = (eyeR.y - eyeL.y).toDouble();
    final eyeDist = math.sqrt(dx * dx + dy * dy);
    if (eyeDist < 18.0) return null;

    try {
      final codec = await ui.instantiateImageCodec(imageBytes);
      final frame = await codec.getNextFrame();
      final img = frame.image;
      final byteData = await img.toByteData(format: ui.ImageByteFormat.rawRgba);
      final imgW = img.width;
      final imgH = img.height;
      img.dispose();
      codec.dispose();
      if (byteData == null || imgW <= 0 || imgH <= 0) return null;

      final rgba = byteData.buffer.asUint8List();
      final cx = (eyeL.x + eyeR.x) / 2.0;
      final cy = (eyeL.y + eyeR.y) / 2.0;
      final angle = math.atan2(dy, dx);
      final cosA = math.cos(angle);
      final sinA = math.sin(angle);

      // Tạo 2 tensor 112x112x3: ảnh chuẩn và ảnh lật ngang (TTA)
      final inputOrig = Float32List(_inputSize * _inputSize * 3);
      final inputFlip = Float32List(_inputSize * _inputSize * 3);

      // Tọa độ chuẩn ArcFace 112x112: tâm 2 mắt (55.91, 51.60), khoảng cách 2 mắt = 35.24 px
      const refEyeCx = 55.9132;
      const refEyeCy = 51.5989;
      const refEyeDist = 35.2372;
      final scale = eyeDist / refEyeDist;

      for (var py = 0; py < _inputSize; py++) {
        final ny = (py - refEyeCy) * scale;
        for (var px = 0; px < _inputSize; px++) {
          final nx = (px - refEyeCx) * scale;
          final sx = cx + nx * cosA - ny * sinA;
          final sy = cy + nx * sinA + ny * cosA;

          final rgb = _sampleBilinearRgb(rgba, imgW, imgH, sx, sy);
          final nr = (rgb[0] - 127.5) / 128.0;
          final ng = (rgb[1] - 127.5) / 128.0;
          final nb = (rgb[2] - 127.5) / 128.0;

          final outIdx = (py * _inputSize + px) * 3;
          inputOrig[outIdx] = nr;
          inputOrig[outIdx + 1] = ng;
          inputOrig[outIdx + 2] = nb;

          final flipIdx = (py * _inputSize + (_inputSize - 1 - px)) * 3;
          inputFlip[flipIdx] = nr;
          inputFlip[flipIdx + 1] = ng;
          inputFlip[flipIdx + 2] = nb;
        }
      }

      final emb1 = _runInference(interp, inputOrig);
      final emb2 = _runInference(interp, inputFlip);

      final combined = List<double>.filled(_outputDim, 0.0);
      var normSq = 0.0;
      for (var i = 0; i < _outputDim; i++) {
        final v = emb1[i] + emb2[i];
        combined[i] = v;
        normSq += v * v;
      }
      final norm = math.sqrt(normSq);
      if (norm <= 1e-9) return null;
      for (var i = 0; i < _outputDim; i++) {
        combined[i] = double.parse((combined[i] / norm).toStringAsFixed(6));
      }
      return combined;
    } catch (_) {
      return null;
    }
  }

  static List<double> _runInference(Interpreter interp, Float32List inputFlat) {
    final input = inputFlat.reshape([1, _inputSize, _inputSize, 3]);
    final output = List<double>.filled(_outputDim, 0.0).reshape([1, _outputDim]);
    interp.run(input, output);
    final raw = (output[0] as List).map((e) => (e as num).toDouble()).toList();
    var normSq = 0.0;
    for (final v in raw) {
      normSq += v * v;
    }
    final norm = math.sqrt(normSq);
    if (norm <= 1e-9) return raw;
    return raw.map((v) => v / norm).toList();
  }

  static List<double> _sampleBilinearRgb(
    Uint8List rgba,
    int w,
    int h,
    double x,
    double y,
  ) {
    final cx = x.clamp(0.0, (w - 1).toDouble());
    final cy = y.clamp(0.0, (h - 1).toDouble());
    final x0 = cx.floor();
    final y0 = cy.floor();
    final x1 = math.min(x0 + 1, w - 1);
    final y1 = math.min(y0 + 1, h - 1);
    final fx = cx - x0;
    final fy = cy - y0;

    final i00 = (y0 * w + x0) * 4;
    final i10 = (y0 * w + x1) * 4;
    final i01 = (y1 * w + x0) * 4;
    final i11 = (y1 * w + x1) * 4;

    final w00 = (1.0 - fx) * (1.0 - fy);
    final w10 = fx * (1.0 - fy);
    final w01 = (1.0 - fx) * fy;
    final w11 = fx * fy;

    return [
      rgba[i00] * w00 + rgba[i10] * w10 + rgba[i01] * w01 + rgba[i11] * w11,
      rgba[i00 + 1] * w00 +
          rgba[i10 + 1] * w10 +
          rgba[i01 + 1] * w01 +
          rgba[i11 + 1] * w11,
      rgba[i00 + 2] * w00 +
          rgba[i10 + 2] * w10 +
          rgba[i01 + 2] * w01 +
          rgba[i11 + 2] * w11,
    ];
  }

  static void dispose() {
    _interpreter?.close();
    _interpreter = null;
    _loadingFuture = null;
  }
}
