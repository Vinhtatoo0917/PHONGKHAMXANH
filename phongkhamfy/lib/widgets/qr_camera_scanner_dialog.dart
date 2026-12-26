import 'package:flutter/material.dart';

/// Hộp thoại nhập/dán mã BHYT / CCCD gọn nhẹ (không phụ thuộc mobile_scanner).
class QrCameraScannerDialog {
  static Future<String?> scan(
    BuildContext context, {
    String title = 'Nhập mã BHYT / CCCD',
    String hintText = 'Nhập hoặc dán chuỗi mã thẻ BHYT / CCCD',
  }) async {
    final ctrl = TextEditingController();
    final res = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(title),
        content: TextField(
          controller: ctrl,
          autofocus: true,
          decoration: InputDecoration(
            hintText: hintText,
            border: const OutlineInputBorder(),
          ),
          onSubmitted: (v) => Navigator.pop(ctx, v.trim()),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: const Text('Đóng'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, ctrl.text.trim()),
            child: const Text('Xác nhận'),
          ),
        ],
      ),
    );
    ctrl.dispose();
    return res;
  }
}
