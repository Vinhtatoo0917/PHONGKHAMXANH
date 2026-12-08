// Test cơ bản cho ứng dụng Flutter
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:phongkhamfy/main.dart';

void main() {
  testWidgets('App khởi động thành công', (WidgetTester tester) async {
    SharedPreferences.setMockInitialValues({});
    // Build ứng dụng và trigger một frame
    await tester.pumpWidget(const UngDungPhongKham());

    // Kiểm tra màn hình khởi động hiển thị tên bệnh viện
    expect(find.text('Bệnh viện MediCore'), findsOneWidget);
    // Cho timer 1s của splash screen chạy xong gọn gàng
    await tester.pump(const Duration(seconds: 2));
  });
}
