import 'dart:async';
import 'dart:convert';
import 'dart:io' show Platform;
import 'dart:math' as math;
import 'dart:typed_data';
import 'dart:ui' as ui;
import 'package:camera/camera.dart';
import 'package:flutter/material.dart';
import 'package:google_mlkit_face_detection/google_mlkit_face_detection.dart';
import 'package:google_mlkit_face_mesh_detection/google_mlkit_face_mesh_detection.dart';
import '../services/mobile_facenet_service.dart';

/// Kết quả trả về sau khi quét & trích xuất đặc trưng khuôn mặt bằng camera trực tiếp.
class FaceScanResult {
  final Uint8List imageBytes;
  final String imageBase64;
  final List<double> descriptor;
  final double? similarity;
  final bool rejected;
  final String? rejectReason;

  const FaceScanResult({
    required this.imageBytes,
    required this.imageBase64,
    required this.descriptor,
    this.similarity,
    this.rejected = false,
    this.rejectReason,
  });
}

/// Trích xuất vector đặc trưng hình học khuôn mặt chuẩn hóa (bất biến theo tỉ lệ & góc nghiêng nhẹ)
/// từ các mốc (landmarks) và đường viền (contours) của Google ML Kit.
class FaceFeatureExtractor {
  static List<double>? extract(Face face) {
    final leftEye = face.landmarks[FaceLandmarkType.leftEye]?.position;
    final rightEye = face.landmarks[FaceLandmarkType.rightEye]?.position;
    if (leftEye == null || rightEye == null) return null;

    final dx = (rightEye.x - leftEye.x).toDouble();
    final dy = (rightEye.y - leftEye.y).toDouble();
    final eyeDist = math.sqrt(dx * dx + dy * dy);
    if (eyeDist < 12.0) return null;

    final cx = (leftEye.x + rightEye.x) / 2.0;
    final cy = (leftEye.y + rightEye.y) / 2.0;
    final angle = math.atan2(dy, dx);
    final cosA = math.cos(-angle);
    final sinA = math.sin(-angle);

    List<double> normPoint(num px, num py) {
      final rx = (px.toDouble() - cx) / eyeDist;
      final ry = (py.toDouble() - cy) / eyeDist;
      return [
        rx * cosA - ry * sinA,
        rx * sinA + ry * cosA,
      ];
    }

    final raw = <double>[];

    // 1. Các mốc giải phẫu chính trên khuôn mặt
    const landmarkTypes = [
      FaceLandmarkType.leftEye,
      FaceLandmarkType.rightEye,
      FaceLandmarkType.noseBase,
      FaceLandmarkType.bottomMouth,
      FaceLandmarkType.leftMouth,
      FaceLandmarkType.rightMouth,
      FaceLandmarkType.leftCheek,
      FaceLandmarkType.rightCheek,
      FaceLandmarkType.leftEar,
      FaceLandmarkType.rightEar,
    ];
    for (final t in landmarkTypes) {
      final p = face.landmarks[t]?.position;
      if (p != null) {
        raw.addAll(normPoint(p.x, p.y));
      } else {
        raw.addAll(const [0.0, 0.0]);
      }
    }

    // 2. Lấy mẫu đều từ đường viền khuôn mặt, lông mày, sống mũi, môi
    void sampleContour(FaceContourType type, int targetSamples) {
      final pts = face.contours[type]?.points;
      if (pts == null || pts.isEmpty) {
        for (var i = 0; i < targetSamples; i++) {
          raw.addAll(const [0.0, 0.0]);
        }
        return;
      }
      for (var i = 0; i < targetSamples; i++) {
        final idx = targetSamples == 1
            ? 0
            : ((i * (pts.length - 1)) / (targetSamples - 1)).round();
        final p = pts[idx];
        raw.addAll(normPoint(p.x, p.y));
      }
    }

    sampleContour(FaceContourType.face, 12);
    sampleContour(FaceContourType.leftEyebrowTop, 4);
    sampleContour(FaceContourType.rightEyebrowTop, 4);
    sampleContour(FaceContourType.noseBridge, 3);
    sampleContour(FaceContourType.noseBottom, 3);
    sampleContour(FaceContourType.upperLipTop, 4);
    sampleContour(FaceContourType.lowerLipBottom, 4);

    // 3. Các tỉ lệ hình học đặc trưng bổ sung
    final nose = face.landmarks[FaceLandmarkType.noseBase]?.position;
    final mouthL = face.landmarks[FaceLandmarkType.leftMouth]?.position;
    final mouthR = face.landmarks[FaceLandmarkType.rightMouth]?.position;
    final mouthB = face.landmarks[FaceLandmarkType.bottomMouth]?.position;
    if (nose != null) {
      final n = normPoint(nose.x, nose.y);
      raw.add(n[1]);
    } else {
      raw.add(0.0);
    }
    if (mouthL != null && mouthR != null) {
      final ml = normPoint(mouthL.x, mouthL.y);
      final mr = normPoint(mouthR.x, mouthR.y);
      raw.add((mr[0] - ml[0]).abs());
    } else {
      raw.add(0.0);
    }
    if (mouthB != null && nose != null) {
      final mb = normPoint(mouthB.x, mouthB.y);
      final n = normPoint(nose.x, nose.y);
      raw.add((mb[1] - n[1]).abs());
    } else {
      raw.add(0.0);
    }

    return normalize(raw);
  }

  /// Trích xuất vector đặc trưng phân biệt cá nhân (192 chiều):
  /// - Căn chỉnh đúng chiều 2 mắt (luôn đảm bảo eyeL.x < eyeR.x để không bao giờ bị xoay ngược 180°).
  /// - Cắt chặt vùng mặt [-0.95..+0.95] x [-0.45..+1.45] * eyeDist (loại bỏ nền/trần/tóc).
  /// - Gồm: 72 chiều HOG chồng lấp 3x3 + 64 chiều ảnh mặt 8x8 chuẩn hóa + 32 chiều màu đối lập + 24 chiều hình học.
  static Future<List<double>?> extractWithAppearance(
    Uint8List jpegBytes,
    Face face,
  ) async {
    final rawLeftEye = face.landmarks[FaceLandmarkType.leftEye]?.position;
    final rawRightEye = face.landmarks[FaceLandmarkType.rightEye]?.position;
    if (rawLeftEye == null || rawRightEye == null) return null;

    // QUAN TRỌNG: ML Kit trả leftEye là mắt trái giải phẫu (nằm BÊN PHẢI ảnh, x lớn hơn).
    // Sắp xếp theo x tăng dần để dx > 0 và góc nghiêng quanh 0° (tránh xoay ngược 180° chụp nhầm trần/tường!).
    final eyeL = rawLeftEye.x <= rawRightEye.x ? rawLeftEye : rawRightEye;
    final eyeR = rawLeftEye.x <= rawRightEye.x ? rawRightEye : rawLeftEye;

    final dx = (eyeR.x - eyeL.x).toDouble();
    final dy = (eyeR.y - eyeL.y).toDouble();
    final eyeDist = math.sqrt(dx * dx + dy * dy);
    if (eyeDist < 12.0) return null;

    try {
      final codec = await ui.instantiateImageCodec(jpegBytes);
      final frame = await codec.getNextFrame();
      final img = frame.image;
      final byteData = await img.toByteData(format: ui.ImageByteFormat.rawRgba);
      final imgW = img.width;
      final imgH = img.height;
      img.dispose();
      codec.dispose();
      if (byteData == null || imgW <= 0 || imgH <= 0) {
        return null;
      }

      final rgba = byteData.buffer.asUint8List();
      final cx = (eyeL.x + eyeR.x) / 2.0;
      final cy = (eyeL.y + eyeR.y) / 2.0;
      final angle = math.atan2(dy, dx);
      final cosA = math.cos(angle);
      final sinA = math.sin(angle);

      // Lấy mẫu lưới 32x32 chặt trong vùng khuôn mặt (lông mày -> mắt -> mũi -> miệng -> cằm)
      const gridSize = 32;
      final gray = Float64List(gridSize * gridSize);
      final rgGrid = Float64List(gridSize * gridSize);
      final byGrid = Float64List(gridSize * gridSize);

      for (var gy = 0; gy < gridSize; gy++) {
        final ny = (-0.45 + (gy + 0.5) / gridSize * 1.90) * eyeDist;
        for (var gx = 0; gx < gridSize; gx++) {
          final nx = (-0.95 + (gx + 0.5) / gridSize * 1.90) * eyeDist;
          final sx = cx + nx * cosA - ny * sinA;
          final sy = cy + nx * sinA + ny * cosA;
          final ix = sx.round().clamp(0, imgW - 1);
          final iy = sy.round().clamp(0, imgH - 1);
          final idx = (iy * imgW + ix) * 4;
          final r = rgba[idx].toDouble();
          final g = rgba[idx + 1].toDouble();
          final b = rgba[idx + 2].toDouble();
          final pos = gy * gridSize + gx;
          gray[pos] = 0.299 * r + 0.587 * g + 0.114 * b;
          rgGrid[pos] = r - g;
          byGrid[pos] = b - 0.5 * (r + g);
        }
      }

      return computeAppearanceDescriptor(
        grayGrid32: gray,
        rgGrid32: rgGrid,
        byGrid32: byGrid,
        face: face,
        eyeDist: eyeDist,
        cx: cx,
        cy: cy,
        angle: angle,
      );
    } catch (_) {
      return null;
    }
  }

  /// Tính vector 192 chiều từ lưới mặt 32x32 đã căn chỉnh + màu sắc đối lập + tỉ lệ hình học.
  static List<double> computeAppearanceDescriptor({
    required Float64List grayGrid32,
    Float64List? rgGrid32,
    Float64List? byGrid32,
    Face? face,
    double eyeDist = 100.0,
    double cx = 0.0,
    double cy = 0.0,
    double angle = 0.0,
  }) {
    const n = 32;
    // 1. Làm mịn nhẹ 3x3 (box blur) để giảm nhiễu camera & chống lệch 1-2px
    final smooth = Float64List(n * n);
    for (var y = 0; y < n; y++) {
      for (var x = 0; x < n; x++) {
        var sum = 0.0;
        var cnt = 0;
        for (var dy = -1; dy <= 1; dy++) {
          final yy = y + dy;
          if (yy < 0 || yy >= n) continue;
          for (var dx = -1; dx <= 1; dx++) {
            final xx = x + dx;
            if (xx < 0 || xx >= n) continue;
            sum += grayGrid32[yy * n + xx];
            cnt++;
          }
        }
        smooth[y * n + x] = sum / cnt;
      }
    }

    // Chuẩn hóa ánh sáng cục bộ (zero-mean, unit-std)
    var mean = 0.0;
    for (var i = 0; i < smooth.length; i++) {
      mean += smooth[i];
    }
    mean /= smooth.length;
    var variance = 0.0;
    for (var i = 0; i < smooth.length; i++) {
      final d = smooth[i] - mean;
      variance += d * d;
    }
    final std = math.sqrt(variance / smooth.length);
    final invStd = std > 1e-6 ? 1.0 / std : 1.0;

    final normGray = Float64List(n * n);
    for (var i = 0; i < n * n; i++) {
      normGray[i] = (smooth[i] - mean) * invStd;
    }

    // 2. HOG 3x3 ô chồng lấp (mỗi ô 14x14, bước nhảy 9px, 8 hướng = 72 chiều)
    final hog = List<double>.filled(72, 0.0);
    for (var cyCell = 0; cyCell < 3; cyCell++) {
      final y0 = cyCell * 9;
      for (var cxCell = 0; cxCell < 3; cxCell++) {
        final x0 = cxCell * 9;
        final cellBase = (cyCell * 3 + cxCell) * 8;
        for (var ly = 0; ly < 14; ly++) {
          final y = (y0 + ly).clamp(0, n - 1);
          final yPrev = math.max(0, y - 1);
          final yNext = math.min(n - 1, y + 1);
          for (var lx = 0; lx < 14; lx++) {
            final x = (x0 + lx).clamp(0, n - 1);
            final xPrev = math.max(0, x - 1);
            final xNext = math.min(n - 1, x + 1);
            final gx = normGray[y * n + xNext] - normGray[y * n + xPrev];
            final gy = normGray[yNext * n + x] - normGray[yPrev * n + x];
            final mag = math.sqrt(gx * gx + gy * gy);
            var ang = math.atan2(gy, gx);
            if (ang < 0) ang += 2 * math.pi;
            final bin = ((ang / (2 * math.pi)) * 8).floor() % 8;
            hog[cellBase + bin] += mag;
          }
        }
        var cMean = 0.0;
        for (var b = 0; b < 8; b++) {
          cMean += hog[cellBase + b];
        }
        cMean /= 8.0;
        var cNorm = 0.0;
        for (var b = 0; b < 8; b++) {
          hog[cellBase + b] -= cMean;
          cNorm += hog[cellBase + b] * hog[cellBase + b];
        }
        cNorm = math.sqrt(cNorm);
        if (cNorm > 1e-6) {
          for (var b = 0; b < 8; b++) {
            hog[cellBase + b] /= cNorm;
          }
        }
      }
    }

    // 3. Ảnh mặt chuẩn hóa 8x8 (64 chiều — NCC template bền vững với dịch chuyển nhỏ)
    final patch8 = List<double>.filled(64, 0.0);
    for (var py = 0; py < 8; py++) {
      for (var px = 0; px < 8; px++) {
        var sum = 0.0;
        for (var ly = 0; ly < 4; ly++) {
          for (var lx = 0; lx < 4; lx++) {
            sum += normGray[(py * 4 + ly) * n + (px * 4 + lx)];
          }
        }
        patch8[py * 8 + px] = sum / 16.0;
      }
    }

    // 4. Màu sắc đối lập 4x4 (32 chiều: R-G và B-Y chuẩn hóa zero-mean)
    final colorFeat = List<double>.filled(32, 0.0);
    if (rgGrid32 != null && byGrid32 != null) {
      final rgCells = List<double>.filled(16, 0.0);
      final byCells = List<double>.filled(16, 0.0);
      var rgMean = 0.0;
      var byMean = 0.0;
      for (var cyCell = 0; cyCell < 4; cyCell++) {
        for (var cxCell = 0; cxCell < 4; cxCell++) {
          var sRg = 0.0;
          var sBy = 0.0;
          for (var ly = 0; ly < 8; ly++) {
            for (var lx = 0; lx < 8; lx++) {
              final idx = (cyCell * 8 + ly) * n + (cxCell * 8 + lx);
              sRg += rgGrid32[idx];
              sBy += byGrid32[idx];
            }
          }
          final cIdx = cyCell * 4 + cxCell;
          rgCells[cIdx] = sRg / 64.0;
          byCells[cIdx] = sBy / 64.0;
          rgMean += rgCells[cIdx];
          byMean += byCells[cIdx];
        }
      }
      rgMean /= 16.0;
      byMean /= 16.0;
      for (var i = 0; i < 16; i++) {
        colorFeat[i] = rgCells[i] - rgMean;
        colorFeat[16 + i] = byCells[i] - byMean;
      }
    }

    // 5. Tỉ lệ hình học chuẩn hóa lệch trung bình (24 chiều)
    final geo = List<double>.filled(24, 0.0);
    if (face != null && eyeDist > 12.0) {
      final cosA = math.cos(-angle);
      final sinA = math.sin(-angle);
      List<double>? pt(FaceLandmarkType t) {
        final p = face.landmarks[t]?.position;
        if (p == null) return null;
        final rx = (p.x.toDouble() - cx) / eyeDist;
        final ry = (p.y.toDouble() - cy) / eyeDist;
        return [rx * cosA - ry * sinA, rx * sinA + ry * cosA];
      }

      final nose = pt(FaceLandmarkType.noseBase);
      final mL = pt(FaceLandmarkType.leftMouth);
      final mR = pt(FaceLandmarkType.rightMouth);
      final mB = pt(FaceLandmarkType.bottomMouth);
      final cL = pt(FaceLandmarkType.leftCheek);
      final cR = pt(FaceLandmarkType.rightCheek);
      final eL = pt(FaceLandmarkType.leftEar);
      final eR = pt(FaceLandmarkType.rightEar);

      if (nose != null) {
        geo[0] = (nose[0]) * 4.0;
        geo[1] = (nose[1] - 0.52) * 4.0;
      }
      if (mL != null && mR != null) {
        geo[2] = ((mR[0] - mL[0]).abs() - 0.72) * 4.0;
        geo[3] = (((mL[1] + mR[1]) / 2.0) - 0.96) * 4.0;
      }
      if (mB != null && nose != null) {
        geo[4] = ((mB[1] - nose[1]).abs() - 0.56) * 4.0;
      }
      if (cL != null && cR != null) {
        geo[5] = ((cR[0] - cL[0]).abs() - 1.30) * 3.0;
        geo[6] = (((cL[1] + cR[1]) / 2.0) - 0.55) * 3.0;
      }
      if (eL != null && eR != null) {
        geo[7] = ((eR[0] - eL[0]).abs() - 2.15) * 2.5;
      }
      final bb = face.boundingBox;
      if (bb.height > 0 && bb.width > 0) {
        geo[8] = ((bb.width / bb.height) - 0.85) * 4.0;
        geo[9] = ((bb.width / eyeDist) - 2.25) * 3.0;
        geo[10] = ((bb.height / eyeDist) - 2.65) * 3.0;
      }
      final facePts = face.contours[FaceContourType.face]?.points;
      if (facePts != null && facePts.length >= 16) {
        for (var k = 0; k < 12; k++) {
          final idx = ((k * (facePts.length - 1)) / 11).round();
          final p = facePts[idx];
          final rx = (p.x.toDouble() - cx) / eyeDist;
          final ry = (p.y.toDouble() - cy) / eyeDist;
          final distToCenter = math.sqrt(rx * rx + ry * ry);
          geo[12 + k] = (distToCenter - 1.25) * 2.5;
        }
      }
    }

    final hogRawNorm = normalize(hog);
    final hogFixed =
        hogRawNorm.length == 72 ? hogRawNorm : List<double>.filled(72, 0.0);
    final patchRawNorm = normalize(patch8);
    final patchFixed =
        patchRawNorm.length == 64 ? patchRawNorm : List<double>.filled(64, 0.0);
    final colorRawNorm = normalize(colorFeat);
    final colorFixed =
        colorRawNorm.length == 32 ? colorRawNorm : List<double>.filled(32, 0.0);
    final geoRawNorm = normalize(geo);
    final geoFixed =
        geoRawNorm.length == 24 ? geoRawNorm : List<double>.filled(24, 0.0);

    // Gộp cố định 192 chiều: Patch 8x8 (45%) + HOG 3x3 chồng lấp (35%) + Màu sắc (10%) + Hình học (10%)
    final combined = <double>[
      for (final v in hogFixed) v * 0.35,
      for (final v in patchFixed) v * 0.45,
      for (final v in colorFixed) v * 0.10,
      for (final v in geoFixed) v * 0.10,
    ];
    return normalize(combined);
  }

  static List<double> normalize(List<double> raw) {
    var normSq = 0.0;
    for (final v in raw) {
      normSq += v * v;
    }
    final norm = math.sqrt(normSq);
    if (norm <= 1e-9) return [];
    return raw.map((v) => double.parse((v / norm).toStringAsFixed(6))).toList();
  }

  static double cosineSimilarity(List<double> a, List<double> b) {
    final len = math.min(a.length, b.length);
    if (len == 0) return 0.0;
    var dot = 0.0;
    var na = 0.0;
    var nb = 0.0;
    for (var i = 0; i < len; i++) {
      dot += a[i] * b[i];
      na += a[i] * a[i];
      nb += b[i] * b[i];
    }
    final denom = math.sqrt(na) * math.sqrt(nb);
    if (denom <= 1e-9) return 0.0;
    return (dot / denom).clamp(-1.0, 1.0);
  }
}

/// Màn hình bật Camera trước trên điện thoại để quét khuôn mặt chuẩn hoặc đối chiếu khuôn mặt khi chấm công.
class FaceScanScreen extends StatefulWidget {
  final bool isEnrollment;
  final List<double>? referenceDescriptor;
  final double matchThreshold;
  final String title;

  const FaceScanScreen({
    super.key,
    required this.isEnrollment,
    this.referenceDescriptor,
    this.matchThreshold = 0.65,
    required this.title,
  });

  @override
  State<FaceScanScreen> createState() => _FaceScanScreenState();
}

enum _LivenessStage { frontal, turnLeft, turnRight, finalCapture }

class _FaceScanScreenState extends State<FaceScanScreen> {
  CameraController? _controller;
  CameraDescription? _frontCamera;
  late final FaceDetector _faceDetector;
  late final FaceDetector _liveDetector;
  late final FaceMeshDetector _meshDetector;

  bool _initializing = true;
  bool _processing = false;
  bool _isAnalyzingFrame = false;
  bool _faceAligned = false;
  bool _faceRejected = false;
  bool _completed = false;
  bool _mesh3dVerified = false;
  int _mesh3dPointCount = 0;
  List<Offset> _meshOverlayPoints = const [];
  Size _meshImageSize = Size.zero;
  int _stageHoldFrames = 0;
  _LivenessStage _stage = _LivenessStage.frontal;
  DateTime _lastFrameTime = DateTime.fromMillisecondsSinceEpoch(0);
  DateTime? _lastFaceSeenAt;

  String? _errorMsg;
  String _hintMsg = 'Bước 1/3: Đưa khuôn mặt vào khung hình và nhìn thẳng';

  double get _livenessProgress {
    if (_processing || _completed) return 1.0;
    switch (_stage) {
      case _LivenessStage.frontal:
        return _stageHoldFrames > 0 ? 0.16 : 0.0;
      case _LivenessStage.turnLeft:
        return 0.34;
      case _LivenessStage.turnRight:
        return 0.67;
      case _LivenessStage.finalCapture:
        return 0.92;
    }
  }

  @override
  void initState() {
    super.initState();
    _faceDetector = FaceDetector(
      options: FaceDetectorOptions(
        enableLandmarks: true,
        enableContours: true,
        enableClassification: true,
        performanceMode: FaceDetectorMode.accurate,
        minFaceSize: 0.2,
      ),
    );
    _liveDetector = FaceDetector(
      options: FaceDetectorOptions(
        enableClassification: true,
        performanceMode: FaceDetectorMode.fast,
        minFaceSize: 0.2,
      ),
    );
    _meshDetector = FaceMeshDetector(
      option: FaceMeshDetectorOptions.faceMesh,
    );
    MobileFaceNetService.warmUp();
    _initCamera();
  }

  Future<void> _initCamera() async {
    try {
      final cameras = await availableCameras();
      if (cameras.isEmpty) {
        if (mounted) {
          setState(() {
            _initializing = false;
            _errorMsg = 'Không tìm thấy camera trên thiết bị.';
          });
        }
        return;
      }
      final front = cameras.firstWhere(
        (c) => c.lensDirection == CameraLensDirection.front,
        orElse: () => cameras.first,
      );
      _frontCamera = front;
      final ctrl = CameraController(
        front,
        ResolutionPreset.medium,
        enableAudio: false,
        imageFormatGroup:
            Platform.isAndroid ? ImageFormatGroup.nv21 : ImageFormatGroup.bgra8888,
      );
      await ctrl.initialize();
      if (!mounted) {
        await ctrl.dispose();
        return;
      }
      setState(() {
        _controller = ctrl;
        _initializing = false;
      });
      await _startAutoScan();
    } catch (e) {
      if (mounted) {
        setState(() {
          _initializing = false;
          _errorMsg = 'Không thể mở camera: $e';
        });
      }
    }
  }

  Future<void> _startAutoScan() async {
    if (_completed || !mounted) return;
    final ctrl = _controller;
    if (ctrl == null || !ctrl.value.isInitialized) return;

    _stageHoldFrames = 0;
    try {
      if (!ctrl.value.isStreamingImages) {
        await ctrl.startImageStream(_onCameraImage);
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _errorMsg = 'Thiết bị không hỗ trợ luồng camera quét 3D trực tiếp: $e';
        });
      }
    }
  }

  InputImage? _buildLiveInputImage(CameraImage image) {
    final cam = _frontCamera;
    if (cam == null) return null;
    final rotation = InputImageRotationValue.fromRawValue(cam.sensorOrientation);
    if (rotation == null) return null;

    final format = InputImageFormatValue.fromRawValue(image.format.raw);
    if (format == null) return null;

    if (image.planes.isEmpty) return null;
    final plane = image.planes.first;

    return InputImage.fromBytes(
      bytes: plane.bytes,
      metadata: InputImageMetadata(
        size: Size(image.width.toDouble(), image.height.toDouble()),
        rotation: rotation,
        format: format,
        bytesPerRow: plane.bytesPerRow,
      ),
    );
  }

  Future<void> _onCameraImage(CameraImage image) async {
    if (_completed || _processing || _isAnalyzingFrame || !mounted) return;

    final now = DateTime.now();
    if (now.difference(_lastFrameTime).inMilliseconds < 250) return;
    _lastFrameTime = now;

    final inputImage = _buildLiveInputImage(image);
    if (inputImage == null) return;

    _isAnalyzingFrame = true;
    try {
      final faces = await _liveDetector.processImage(inputImage);
      List<FaceMesh> meshes = const [];
      try {
        meshes = await _meshDetector.processImage(inputImage);
      } catch (_) {}
      if (!mounted || _completed || _processing) return;

      // Trích xuất lưới 3D 468 điểm (x, y, z) từ Google ML Kit Face Mesh
      if (meshes.isNotEmpty) {
        final mesh = meshes.first;
        final pts = mesh.points;
        final camRot = _frontCamera?.sensorOrientation ?? 270;
        final rotated = camRot == 90 || camRot == 270;
        final imgW =
            (rotated ? image.height : image.width).toDouble().clamp(1.0, 99999.0);
        final imgH =
            (rotated ? image.width : image.height).toDouble().clamp(1.0, 99999.0);

        // Kiểm tra độ sâu 3D (trục Z) giữa chóp mũi và 2 bên má để chống ảnh phẳng
        if (pts.length >= 468) {
          final nose = pts[1];
          final cheekL = pts[234];
          final cheekR = pts[454];
          final faceW = (cheekR.x - cheekL.x).abs();
          final avgCheekZ = (cheekL.z + cheekR.z) / 2.0;
          final noseProtrusion = (avgCheekZ - nose.z).abs();
          if (faceW > 20.0 && (noseProtrusion / faceW) >= 0.08) {
            _mesh3dVerified = true;
          }
        }
        _mesh3dPointCount = pts.length;
        _meshImageSize = Size(imgW, imgH);
        // Lấy mẫu đều ~156 điểm để vẽ lưới 3D mượt trên khung hình
        final sampled = <Offset>[];
        for (var i = 0; i < pts.length; i += 3) {
          final p = pts[i];
          sampled.add(Offset(p.x / imgW, p.y / imgH));
        }
        _meshOverlayPoints = sampled;
      } else {
        _meshOverlayPoints = const [];
        _mesh3dPointCount = 0;
      }

      if (faces.isEmpty) {
        _stageHoldFrames = 0;
        // Nếu rời khỏi khung hình quá 3 giây thì reset lại quy trình 3D để chống tráo mặt
        final lostLong = _lastFaceSeenAt != null &&
            now.difference(_lastFaceSeenAt!).inMilliseconds > 3000;
        if (lostLong && _stage != _LivenessStage.frontal) {
          setState(() {
            _stage = _LivenessStage.frontal;
            _faceAligned = false;
            _hintMsg = 'Mất khuôn mặt — bắt đầu lại Bước 1/3: Nhìn thẳng';
          });
        } else if (_faceAligned || !_hintMsg.contains('Đưa khuôn mặt')) {
          setState(() {
            _faceAligned = false;
            _hintMsg = 'Đưa khuôn mặt vào chính giữa khung hình';
          });
        }
        return;
      }

      if (faces.length > 1) {
        _stageHoldFrames = 0;
        setState(() {
          _stage = _LivenessStage.frontal;
          _faceAligned = false;
          _hintMsg = 'Phát hiện nhiều khuôn mặt! Vui lòng chỉ đứng một mình';
        });
        return;
      }

      _lastFaceSeenAt = now;
      final face = faces.first;
      final yaw = face.headEulerAngleY ?? 0.0;
      final absYaw = yaw.abs();
      final absRoll = (face.headEulerAngleZ ?? 0.0).abs();
      final leftOpen = face.leftEyeOpenProbability ?? 1.0;
      final rightOpen = face.rightEyeOpenProbability ?? 1.0;

      if (absRoll > 16) {
        _stageHoldFrames = 0;
        setState(() {
          _faceAligned = false;
          _hintMsg = 'Giữ thẳng đầu, không nghiêng cổ';
        });
        return;
      }

      switch (_stage) {
        case _LivenessStage.frontal:
          if (absYaw <= 12 && leftOpen >= 0.50 && rightOpen >= 0.50) {
            _stageHoldFrames++;
            if (_stageHoldFrames >= 2) {
              _stageHoldFrames = 0;
              setState(() {
                _stage = _LivenessStage.turnLeft;
                _faceAligned = true;
                _hintMsg = 'Bước 2/3: Quay nhẹ khuôn mặt sang TRÁI';
              });
            } else {
              setState(() {
                _faceAligned = true;
                _hintMsg = 'Bước 1/3: Giữ thẳng mặt...';
              });
            }
          } else {
            _stageHoldFrames = 0;
            setState(() {
              _faceAligned = false;
              _hintMsg = leftOpen < 0.50 || rightOpen < 0.50
                  ? 'Bước 1/3: Mở mắt tự nhiên và nhìn thẳng'
                  : 'Bước 1/3: Nhìn thẳng trực diện vào camera';
            });
          }
          break;

        case _LivenessStage.turnLeft:
          if (yaw >= 14.0) {
            _stageHoldFrames++;
            if (_stageHoldFrames >= 1) {
              _stageHoldFrames = 0;
              setState(() {
                _stage = _LivenessStage.turnRight;
                _faceAligned = true;
                _hintMsg = 'Bước 3/3: Quay nhẹ khuôn mặt sang PHẢI';
              });
            }
          } else {
            setState(() {
              _faceAligned = false;
              _hintMsg = 'Bước 2/3: Quay nhẹ khuôn mặt sang TRÁI';
            });
          }
          break;

        case _LivenessStage.turnRight:
          if (yaw <= -14.0) {
            _stageHoldFrames++;
            if (_stageHoldFrames >= 1) {
              _stageHoldFrames = 0;
              setState(() {
                _stage = _LivenessStage.finalCapture;
                _faceAligned = true;
                _hintMsg = 'Hoàn tất quét 3D! Nhìn thẳng để tự động chụp...';
              });
            }
          } else {
            setState(() {
              _faceAligned = false;
              _hintMsg = 'Bước 3/3: Quay nhẹ khuôn mặt sang PHẢI';
            });
          }
          break;

        case _LivenessStage.finalCapture:
          if (absYaw <= 10 &&
              absRoll <= 10 &&
              leftOpen >= 0.55 &&
              rightOpen >= 0.55 &&
              _mesh3dVerified) {
            _stageHoldFrames++;
            if (_stageHoldFrames >= 2) {
              _stageHoldFrames = 0;
              await _captureAndVerify();
            } else {
              setState(() {
                _faceAligned = true;
                _hintMsg = 'Giữ nguyên khuôn mặt — đang tự động chụp...';
              });
            }
          } else {
            _stageHoldFrames = 0;
            setState(() {
              _faceAligned = false;
              _hintMsg = !_mesh3dVerified
                  ? 'Đang đo chiều sâu khuôn mặt 3D (468 điểm)...'
                  : 'Nhìn thẳng lại vào camera để chốt ảnh xác thực';
            });
          }
          break;
      }
    } catch (_) {
      // Bỏ qua lỗi frame đơn lẻ, tiếp tục quét frame kế tiếp
    } finally {
      _isAnalyzingFrame = false;
    }
  }

  Future<void> _stopStreamSafely() async {
    final ctrl = _controller;
    if (ctrl != null && ctrl.value.isInitialized && ctrl.value.isStreamingImages) {
      try {
        await ctrl.stopImageStream();
      } catch (_) {}
    }
  }

  @override
  void dispose() {
    _completed = true;
    _stopStreamSafely();
    _controller?.dispose();
    _liveDetector.close();
    _faceDetector.close();
    _meshDetector.close();
    super.dispose();
  }

  Future<void> _resumeAfterRetryDelay() async {
    await Future.delayed(const Duration(milliseconds: 1100));
    if (!mounted || _completed) return;
    setState(() {
      _processing = false;
      _faceAligned = false;
      // Giữ ở bước chốt ảnh cuối nếu đã qua bước quay trái/phải
      _stage = _LivenessStage.finalCapture;
    });
    await _startAutoScan();
  }

  Future<void> _captureAndVerify() async {
    final ctrl = _controller;
    if (ctrl == null || !ctrl.value.isInitialized || _processing || _completed) {
      return;
    }

    setState(() {
      _processing = true;
      _errorMsg = null;
      _hintMsg = 'Đang tự động chụp & xác thực khuôn mặt...';
    });

    try {
      await _stopStreamSafely();
      final xfile = await ctrl.takePicture();
      final inputImage = InputImage.fromFilePath(xfile.path);
      final faces = await _faceDetector.processImage(inputImage);

      if (faces.isEmpty) {
        if (!mounted) return;
        setState(() {
          _hintMsg = 'Chưa thấy rõ khuôn mặt. Đang tự động quét lại...';
        });
        await _resumeAfterRetryDelay();
        return;
      }
      if (faces.length > 1) {
        if (!mounted) return;
        setState(() {
          _hintMsg = 'Phát hiện nhiều khuôn mặt. Vui lòng chỉ đứng một mình.';
        });
        await _resumeAfterRetryDelay();
        return;
      }

      final face = faces.first;
      final yaw = (face.headEulerAngleY ?? 0).abs();
      final roll = (face.headEulerAngleZ ?? 0).abs();
      if (yaw > 12 || roll > 12) {
        if (!mounted) return;
        setState(() {
          _hintMsg = 'Giữ đầu thẳng, nhìn trực diện vào camera...';
        });
        await _resumeAfterRetryDelay();
        return;
      }

      final leftOpen = face.leftEyeOpenProbability ?? 1.0;
      final rightOpen = face.rightEyeOpenProbability ?? 1.0;
      if (leftOpen < 0.55 || rightOpen < 0.55) {
        if (!mounted) return;
        setState(() {
          _hintMsg = 'Vui lòng mở mắt tự nhiên khi quét...';
        });
        await _resumeAfterRetryDelay();
        return;
      }

      final leftEye = face.landmarks[FaceLandmarkType.leftEye]?.position;
      final rightEye = face.landmarks[FaceLandmarkType.rightEye]?.position;
      if (leftEye != null && rightEye != null) {
        final dx = (rightEye.x - leftEye.x).toDouble();
        final dy = (rightEye.y - leftEye.y).toDouble();
        if (math.sqrt(dx * dx + dy * dy) < 40.0) {
          if (!mounted) return;
          setState(() {
            _hintMsg = 'Đưa điện thoại lại gần khuôn mặt hơn...';
          });
          await _resumeAfterRetryDelay();
          return;
        }
      }

      final bytes = await xfile.readAsBytes();
      final List<double>? descriptor = MobileFaceNetService.isSupported
          ? await MobileFaceNetService.extractEmbedding(bytes, face)
          : await FaceFeatureExtractor.extractWithAppearance(bytes, face);
      if (descriptor == null || descriptor.isEmpty) {
        if (!mounted) return;
        setState(() {
          _hintMsg = 'Không trích xuất được đặc trưng khuôn mặt AI. Đang quét lại...';
        });
        await _resumeAfterRetryDelay();
        return;
      }

      double? similarity;
      if (!widget.isEnrollment &&
          widget.referenceDescriptor != null &&
          widget.referenceDescriptor!.isNotEmpty) {
        similarity = FaceFeatureExtractor.cosineSimilarity(
          widget.referenceDescriptor!,
          descriptor,
        );
        if (similarity < widget.matchThreshold) {
          final pct = (similarity * 100).toStringAsFixed(1);
          final reqPct = (widget.matchThreshold * 100).toStringAsFixed(0);
          final reason =
              'Khuôn mặt không khớp tài khoản ($pct%, yêu cầu >= $reqPct%). Đã hủy chấm công.';
          _completed = true;
          if (!mounted) return;
          setState(() {
            _processing = false;
            _faceAligned = false;
            _faceRejected = true;
            _hintMsg = reason;
          });
          await Future.delayed(const Duration(milliseconds: 1600));
          if (!mounted) return;
          Navigator.of(context).pop(
            FaceScanResult(
              imageBytes: Uint8List(0),
              imageBase64: '',
              descriptor: const [],
              similarity: similarity,
              rejected: true,
              rejectReason: reason,
            ),
          );
          return;
        }
      }

      final b64 = 'data:image/jpeg;base64,${base64Encode(bytes)}';
      _completed = true;
      if (!mounted) return;
      Navigator.of(context).pop(
        FaceScanResult(
          imageBytes: bytes,
          imageBase64: b64,
          descriptor: descriptor,
          similarity: similarity,
        ),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _hintMsg = 'Đang thử lại camera...';
      });
      await _resumeAfterRetryDelay();
    }
  }

  Widget _buildCameraPreview() {
    final ctrl = _controller;
    if (ctrl == null || !ctrl.value.isInitialized) {
      return const SizedBox.shrink();
    }
    final previewSize = ctrl.value.previewSize;
    if (previewSize == null) {
      return CameraPreview(ctrl);
    }
    // Trên điện thoại dọc, previewSize từ cảm biến là ngang (width > height),
    // nên khung dọc đúng tỉ lệ có width = previewSize.height, height = previewSize.width.
    final isPortrait =
        MediaQuery.of(context).orientation == Orientation.portrait;
    final boxW = isPortrait ? previewSize.height : previewSize.width;
    final boxH = isPortrait ? previewSize.width : previewSize.height;

    return ClipRect(
      child: FittedBox(
        fit: BoxFit.cover,
        child: SizedBox(
          width: boxW,
          height: boxH,
          child: CameraPreview(ctrl),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        title: Text(widget.title),
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
      ),
      body: _initializing
          ? const Center(child: CircularProgressIndicator(color: Colors.white))
          : _errorMsg != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Text(
                      _errorMsg!,
                      style: const TextStyle(color: Colors.white),
                      textAlign: TextAlign.center,
                    ),
                  ),
                )
              : Stack(
                  fit: StackFit.expand,
                  children: [
                    _buildCameraPreview(),
                    CustomPaint(
                      painter: _FaceOvalPainter(
                        isEnrollment: widget.isEnrollment,
                        isAligned: _faceAligned || _processing,
                        isRejected: _faceRejected,
                        progress: _livenessProgress,
                        meshPoints: _meshOverlayPoints,
                        meshImageSize: _meshImageSize,
                      ),
                    ),
                    // Thanh tiến trình 3 bước quét 3D + Hướng dẫn trực tiếp
                    Positioned(
                      left: 16,
                      right: 16,
                      top: 12,
                      child: Column(
                        children: [
                          Row(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              _stepChip(
                                '1. Thẳng',
                                done: _stage.index > _LivenessStage.frontal.index,
                                active: _stage == _LivenessStage.frontal,
                              ),
                              const SizedBox(width: 6),
                              _stepChip(
                                '2. Trái',
                                done: _stage.index > _LivenessStage.turnLeft.index,
                                active: _stage == _LivenessStage.turnLeft,
                              ),
                              const SizedBox(width: 6),
                              _stepChip(
                                '3. Phải',
                                done: _stage.index > _LivenessStage.turnRight.index,
                                active: _stage == _LivenessStage.turnRight,
                              ),
                            ],
                          ),
                          const SizedBox(height: 10),
                          Container(
                            width: double.infinity,
                            padding: const EdgeInsets.symmetric(
                              horizontal: 14,
                              vertical: 10,
                            ),
                            decoration: BoxDecoration(
                              color: _faceRejected
                                  ? const Color(0xFFDC2626).withValues(alpha: 0.94)
                                  : (_faceAligned || _processing)
                                      ? const Color(0xFF0F766E).withValues(alpha: 0.88)
                                      : Colors.black.withValues(alpha: 0.68),
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: Text(
                              _hintMsg,
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 13.5,
                                fontWeight: FontWeight.w700,
                              ),
                              textAlign: TextAlign.center,
                            ),
                          ),
                          if (!_faceRejected &&
                              (_stage == _LivenessStage.turnLeft ||
                                  _stage == _LivenessStage.turnRight)) ...[
                            const SizedBox(height: 10),
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 16,
                                vertical: 8,
                              ),
                              decoration: BoxDecoration(
                                color: const Color(0xFF0A4D7C).withValues(alpha: 0.92),
                                borderRadius: BorderRadius.circular(24),
                                border: Border.all(color: Colors.white38),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  if (_stage == _LivenessStage.turnLeft)
                                    const Icon(
                                      Icons.arrow_back_rounded,
                                      color: Colors.white,
                                      size: 20,
                                    ),
                                  const SizedBox(width: 6),
                                  Text(
                                    _stage == _LivenessStage.turnLeft
                                        ? 'QUAY SANG TRÁI'
                                        : 'QUAY SANG PHẢI',
                                    style: const TextStyle(
                                      color: Colors.white,
                                      fontSize: 13.5,
                                      fontWeight: FontWeight.w800,
                                      letterSpacing: 0.5,
                                    ),
                                  ),
                                  const SizedBox(width: 6),
                                  if (_stage == _LivenessStage.turnRight)
                                    const Icon(
                                      Icons.arrow_forward_rounded,
                                      color: Colors.white,
                                      size: 20,
                                    ),
                                ],
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                    Positioned(
                      left: 20,
                      right: 20,
                      bottom: 28,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 16,
                          vertical: 13,
                        ),
                        decoration: BoxDecoration(
                          color: _faceRejected
                              ? const Color(0xFFDC2626).withValues(alpha: 0.92)
                              : Colors.black.withValues(alpha: 0.74),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: _faceRejected
                                ? const Color(0xFFFCA5A5)
                                : (_faceAligned || _processing)
                                    ? const Color(0xFF22C55E)
                                    : Colors.white24,
                          ),
                        ),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            if (_faceRejected)
                              const Icon(
                                Icons.cancel_rounded,
                                color: Colors.white,
                                size: 20,
                              )
                            else
                              SizedBox(
                                width: 16,
                                height: 16,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: (_faceAligned || _processing)
                                      ? const Color(0xFF22C55E)
                                      : Colors.white,
                                ),
                              ),
                            const SizedBox(width: 10),
                            Flexible(
                              child: Text(
                                _faceRejected
                                    ? 'Sai khuôn mặt — Đang tắt chấm công...'
                                    : (_processing
                                        ? 'Đang xác thực AI MobileFaceNet...'
                                        : 'Quét 3D Mesh (${_mesh3dPointCount > 0 ? '$_mesh3dPointCount điểm' : 'đang dò'}) • ${(_livenessProgress * 100).round()}%'),
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 13.5,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
    );
  }
  Widget _stepChip(String label, {required bool done, required bool active}) {
    final bg = done
        ? const Color(0xFF16A34A)
        : active
            ? const Color(0xFF0A4D7C)
            : Colors.black.withValues(alpha: 0.55);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(
          color: done
              ? const Color(0xFF86EFAC)
              : active
                  ? Colors.white70
                  : Colors.white24,
        ),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (done) ...[
            const Icon(Icons.check_rounded, size: 13, color: Colors.white),
            const SizedBox(width: 4),
          ],
          Text(
            label,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 11.5,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }
}

class _FaceOvalPainter extends CustomPainter {
  final bool isEnrollment;
  final bool isAligned;
  final bool isRejected;
  final double progress;
  final List<Offset> meshPoints;
  final Size meshImageSize;
  _FaceOvalPainter({
    required this.isEnrollment,
    required this.isAligned,
    this.isRejected = false,
    this.progress = 0.0,
    this.meshPoints = const [],
    this.meshImageSize = Size.zero,
  });

  @override
  void paint(Canvas canvas, Size size) {
    // Vẽ lưới điểm 3D Face Mesh (468 điểm lấy mẫu) trực tiếp lên khuôn mặt
    if (!isRejected && meshPoints.isNotEmpty) {
      final dotPaint = Paint()
        ..color = (isAligned
                ? const Color(0xFF34D399)
                : const Color(0xFF38BDF8))
            .withValues(alpha: 0.72)
        ..style = PaintingStyle.fill;
      // Ánh xạ tọa độ chuẩn hóa sang khung FittedBox.cover của camera trước (lật gương X)
      var scaleX = size.width;
      var scaleY = size.height;
      var offsetX = 0.0;
      var offsetY = 0.0;
      if (meshImageSize.width > 0 && meshImageSize.height > 0) {
        final imgAspect = meshImageSize.width / meshImageSize.height;
        final viewAspect = size.width / size.height;
        if (viewAspect > imgAspect) {
          scaleX = size.width;
          scaleY = size.width / imgAspect;
          offsetY = (size.height - scaleY) / 2.0;
        } else {
          scaleY = size.height;
          scaleX = size.height * imgAspect;
          offsetX = (size.width - scaleX) / 2.0;
        }
      }
      for (final p in meshPoints) {
        final dx = offsetX + (1.0 - p.dx) * scaleX;
        final dy = offsetY + p.dy * scaleY;
        if (dx >= 0 && dx <= size.width && dy >= 0 && dy <= size.height) {
          canvas.drawCircle(Offset(dx, dy), 1.6, dotPaint);
        }
      }
    }

    final ovalRect = Rect.fromCenter(
      center: Offset(size.width / 2, size.height * 0.48),
      width: size.width * 0.68,
      height: size.height * 0.44,
    );
    final overlay = Path()
      ..addRect(Rect.fromLTWH(0, 0, size.width, size.height))
      ..addOval(ovalRect)
      ..fillType = PathFillType.evenOdd;
    canvas.drawPath(
      overlay,
      Paint()
        ..color = isRejected
            ? const Color(0xFFDC2626).withValues(alpha: 0.38)
            : Colors.black.withValues(alpha: 0.48),
    );

    // Viền nền oval
    final baseBorder = Paint()
      ..color = isRejected ? const Color(0xFFEF4444) : Colors.white38
      ..style = PaintingStyle.stroke
      ..strokeWidth = isRejected ? 5.0 : 3.0;
    canvas.drawOval(ovalRect, baseBorder);

    // Vòng tiến trình 3D màu xanh lá chạy quanh khung oval
    if (!isRejected && progress > 0) {
      final arcPaint = Paint()
        ..color = const Color(0xFF22C55E)
        ..style = PaintingStyle.stroke
        ..strokeWidth = 5.0
        ..strokeCap = StrokeCap.round;
      canvas.drawArc(
        ovalRect,
        -math.pi / 2,
        2 * math.pi * progress.clamp(0.0, 1.0),
        false,
        arcPaint,
      );
    }
  }

  @override
  bool shouldRepaint(covariant _FaceOvalPainter oldDelegate) =>
      oldDelegate.isEnrollment != isEnrollment ||
      oldDelegate.isAligned != isAligned ||
      oldDelegate.isRejected != isRejected ||
      oldDelegate.progress != progress ||
      oldDelegate.meshPoints != meshPoints;
}
