import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

/// Dialog bật Camera quét mã QR (Lịch khám, CCCD gắn chip, Thẻ BHYT).
/// Hỗ trợ Web (Chrome), Android, iOS, macOS và có fallback nhập tay nếu thiết bị không có camera.
class QrCameraScannerDialog extends StatefulWidget {
  final String title;
  final String hintText;

  const QrCameraScannerDialog({
    super.key,
    this.title = 'Quét mã QR bằng Camera',
    this.hintText = 'Đưa mã QR vào khung ngắm để quét tự động',
  });

  static Future<String?> scan(
    BuildContext context, {
    String title = 'Quét mã QR bằng Camera',
    String hintText = 'Đưa mã QR vào khung ngắm để quét tự động',
  }) {
    return showDialog<String>(
      context: context,
      builder: (_) => QrCameraScannerDialog(title: title, hintText: hintText),
    );
  }

  @override
  State<QrCameraScannerDialog> createState() => _QrCameraScannerDialogState();
}

class _QrCameraScannerDialogState extends State<QrCameraScannerDialog> {
  final MobileScannerController _controller = MobileScannerController(
    detectionSpeed: DetectionSpeed.noDuplicates,
  );
  final _manualCtrl = TextEditingController();
  bool _handled = false;
  bool _torchOn = false;

  @override
  void dispose() {
    _controller.dispose();
    _manualCtrl.dispose();
    super.dispose();
  }

  void _onDetect(BarcodeCapture capture) {
    if (_handled) return;
    for (final barcode in capture.barcodes) {
      final raw = barcode.rawValue?.trim();
      if (raw != null && raw.isNotEmpty) {
        _handled = true;
        Navigator.of(context).pop(raw);
        return;
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: Row(
        children: [
          const Icon(Icons.qr_code_scanner_rounded, color: Colors.indigo),
          const SizedBox(width: 8),
          Expanded(
            child: Text(widget.title, style: const TextStyle(fontSize: 17)),
          ),
          IconButton(
            tooltip: _torchOn ? 'Tắt đèn flash' : 'Bật đèn flash',
            icon: Icon(_torchOn ? Icons.flash_on_rounded : Icons.flash_off_rounded),
            onPressed: () async {
              await _controller.toggleTorch();
              if (mounted) setState(() => _torchOn = !_torchOn);
            },
          ),
          IconButton(
            tooltip: 'Đổi camera',
            icon: const Icon(Icons.cameraswitch_rounded),
            onPressed: () => _controller.switchCamera(),
          ),
        ],
      ),
      content: SizedBox(
        width: 420,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: SizedBox(
                height: 280,
                width: double.infinity,
                child: Stack(
                  alignment: Alignment.center,
                  children: [
                    MobileScanner(
                      controller: _controller,
                      onDetect: _onDetect,
                      errorBuilder: (context, error) => Container(
                        color: Colors.black87,
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            const Icon(Icons.videocam_off_rounded, color: Colors.white70, size: 42),
                            const SizedBox(height: 10),
                            Text(
                              'Không thể mở camera (${error.errorCode.name}).\nVui lòng cấp quyền camera hoặc nhập mã thủ công bên dưới.',
                              textAlign: TextAlign.center,
                              style: const TextStyle(color: Colors.white70, fontSize: 13),
                            ),
                          ],
                        ),
                      ),
                    ),
                    IgnorePointer(
                      child: Container(
                        width: 190,
                        height: 190,
                        decoration: BoxDecoration(
                          border: Border.all(color: Colors.lightGreenAccent, width: 2.5),
                          borderRadius: BorderRadius.circular(14),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 10),
            Text(
              widget.hintText,
              style: const TextStyle(fontSize: 12, color: Colors.black54),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _manualCtrl,
                    decoration: const InputDecoration(
                      labelText: 'Hoặc dán / nhập mã QR thủ công',
                      isDense: true,
                      border: OutlineInputBorder(),
                    ),
                    onSubmitted: (v) {
                      if (v.trim().isNotEmpty) {
                        Navigator.of(context).pop(v.trim());
                      }
                    },
                  ),
                ),
                const SizedBox(width: 8),
                ElevatedButton(
                  onPressed: () {
                    final v = _manualCtrl.text.trim();
                    if (v.isNotEmpty) Navigator.of(context).pop(v);
                  },
                  child: const Text('Dùng mã'),
                ),
              ],
            ),
          ],
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Đóng'),
        ),
      ],
    );
  }
}
