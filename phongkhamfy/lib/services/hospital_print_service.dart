import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/material.dart';
import 'print_helper_stub.dart'
    if (dart.library.js_interop) 'print_helper_web.dart';

class HospitalPrintService {
  static bool get canPrint => kIsWeb;

  static String _esc(String? s) {
    return (s ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;');
  }

  static Future<void> printDocument(
    BuildContext context, {
    required String title,
    required List<(String, String)> fields,
    List<String> listHeader = const [],
    List<List<String>> listRows = const [],
    String? footerNote,
  }) async {
    final fieldsHtml = fields
        .map(
          (f) =>
              '<div class="row"><span class="label">${_esc(f.$1)}:</span><span class="val">${_esc(f.$2)}</span></div>',
        )
        .join();

    var tableHtml = '';
    if (listRows.isNotEmpty) {
      final th = listHeader.map((h) => '<th>${_esc(h)}</th>').join();
      final tr = listRows
          .map(
            (r) =>
                '<tr>${r.map((c) => '<td>${_esc(c)}</td>').join()}</tr>',
          )
          .join();
      tableHtml = '<table><thead><tr>$th</tr></thead><tbody>$tr</tbody></table>';
    }

    final noteHtml = (footerNote != null && footerNote.isNotEmpty)
        ? '<p style="font-size:12.5px;color:#374151;margin-top:10px;"><strong>Ghi chú:</strong> ${_esc(footerNote)}</p>'
        : '';

    final htmlBody = '<div class="box">$fieldsHtml</div>$tableHtml$noteHtml';

    // Chỉ hỗ trợ in trên Website (kIsWeb)
    if (!kIsWeb) return;
    final ok = printHtmlDocument(_esc(title), htmlBody);
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            ok
                ? 'Đã chuẩn bị bản in (mở tab mới hoặc tải file HTML).'
                : 'Không thể mở bản in trên trình duyệt.',
          ),
          duration: const Duration(seconds: 2),
        ),
      );
    }
  }
}
