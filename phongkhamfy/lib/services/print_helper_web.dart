import 'dart:js_interop';
import 'package:web/web.dart' as web;

bool printHtmlDocument(String title, String htmlBody) {
  try {
    final fullHtml = '''
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="utf-8" />
  <title>$title</title>
  <style>
    body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 24px; line-height: 1.45; }
    .header { border-bottom: 2px solid #0F4C81; padding-bottom: 10px; margin-bottom: 16px; }
    .hospital { font-size: 16px; font-weight: 800; color: #0F4C81; }
    .sub { font-size: 12px; color: #4B5563; }
    .doc-title { text-align: center; font-size: 20px; font-weight: 800; margin: 14px 0; text-transform: uppercase; }
    .box { border: 1px solid #D1D5DB; border-radius: 8px; padding: 12px; margin-bottom: 12px; }
    .row { display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 13.5px; }
    .label { color: #4B5563; }
    .val { font-weight: 700; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 13px; }
    th, td { border: 1px solid #D1D5DB; padding: 7px 8px; text-align: left; }
    th { background: #F3F4F6; }
    .sign { display: flex; justify-content: space-between; margin-top: 28px; text-align: center; font-size: 13px; }
    @media print { button { display: none; } }
  </style>
</head>
<body>
  <div class="header">
    <div class="hospital">BỆNH VIỆN MEDICORE — CƠ SỞ ĐH THỦ DẦU MỘT</div>
    <div class="sub">06 Trần Văn Ơn, P. Phú Hòa, TP. Thủ Dầu Một, Bình Dương • Tổng đài: 1900 1234</div>
  </div>
  <div class="doc-title">$title</div>
  $htmlBody
  <div class="sign">
    <div><strong>Người bệnh / Người nhận</strong><br/><em>(Ký, ghi rõ họ tên)</em></div>
    <div><strong>Bác sĩ / Nhân viên thực hiện</strong><br/><em>(Ký, đóng dấu)</em></div>
  </div>
  <script>window.onload = function() { window.print(); };</script>
</body>
</html>
''';

    final blob = web.Blob(
      [fullHtml.toJS].toJS,
      web.BlobPropertyBag(type: 'text/html;charset=utf-8'),
    );
    final url = web.URL.createObjectURL(blob);
    final opened = web.window.open(url, '_blank');
    if (opened == null) {
      final anchor = web.document.createElement('a') as web.HTMLAnchorElement;
      anchor.href = url;
      anchor.download = 'tai_lieu_in.html';
      anchor.click();
    }
    return true;
  } catch (_) {
    return false;
  }
}
