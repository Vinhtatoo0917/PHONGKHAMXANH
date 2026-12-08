import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:qr/qr.dart';

/// Widget vẽ mã QR chuẩn ISO bằng CustomPainter thuần (không phụ thuộc qr_flutter).
class QrCodeBox extends StatelessWidget {
  final String data;
  final double size;
  final bool showCopyButton;

  const QrCodeBox({
    super.key,
    required this.data,
    this.size = 180,
    this.showCopyButton = true,
  });

  Future<void> _copy(BuildContext context) async {
    await Clipboard.setData(ClipboardData(text: data));
    if (!context.mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('Đã sao chép mã QR: $data'),
        duration: const Duration(seconds: 2),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (data.isEmpty) {
      return SizedBox(
        width: size,
        height: size,
        child: const Center(child: Icon(Icons.qr_code_2_rounded, size: 64)),
      );
    }

    late final QrImage qrImage;
    try {
      final qrCode = QrCode(
        payload: QrPayload.fromString(data),
        errorCorrectLevel: QrErrorCorrectLevel.medium,
      );
      qrImage = QrImage(qrCode);
    } catch (_) {
      return SizedBox(
        width: size,
        height: size,
        child: Center(
          child: Text(data, textAlign: TextAlign.center, style: const TextStyle(fontSize: 12)),
        ),
      );
    }

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        InkWell(
          onTap: showCopyButton ? () => _copy(context) : null,
          borderRadius: BorderRadius.circular(14),
          child: Container(
            width: size,
            height: size,
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: Colors.grey.shade300),
            ),
            child: CustomPaint(
              size: Size.square(size - 20),
              painter: _QrPainter(qrImage),
            ),
          ),
        ),
        if (showCopyButton) ...[
          const SizedBox(height: 10),
          OutlinedButton.icon(
            onPressed: () => _copy(context),
            icon: const Icon(Icons.copy_rounded, size: 16),
            label: const Text('Sao chép mã QR', style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
            style: OutlinedButton.styleFrom(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
          ),
        ],
      ],
    );
  }
}

class _QrPainter extends CustomPainter {
  final QrImage qrImage;
  _QrPainter(this.qrImage);

  @override
  void paint(Canvas canvas, Size size) {
    final count = qrImage.moduleCount;
    if (count <= 0) return;

    final cellSize = size.width / count;
    final paint = Paint()
      ..color = Colors.black
      ..style = PaintingStyle.fill;

    for (var row = 0; row < count; row++) {
      for (var col = 0; col < count; col++) {
        if (qrImage.isDark(row, col)) {
          canvas.drawRect(
            Rect.fromLTWH(col * cellSize, row * cellSize, cellSize + 0.3, cellSize + 0.3),
            paint,
          );
        }
      }
    }
  }

  @override
  bool shouldRepaint(covariant _QrPainter oldDelegate) => oldDelegate.qrImage != qrImage;
}
