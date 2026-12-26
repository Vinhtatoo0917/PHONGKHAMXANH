# Quy Tắc Bắt Buộc: Luôn Kiểm Thử Sau Khi Chỉnh Sửa Chức Năng

1. **KHÔNG BAO GIỜ báo hoàn thành** sau khi thêm, sửa hoặc xóa chức năng mà chưa chạy kiểm thử xác nhận hoạt động thực tế.
2. **Khi chỉnh sửa Backend Laravel (`phongkham-api`)**:
   - Chạy kiểm tra cú pháp `php -l` cho mọi file `.php` đã chỉnh sửa.
   - Chạy `php artisan route:clear` (nếu có sửa `routes/`) và `php artisan view:cache` (nếu có sửa `.blade.php`).
   - Kiểm thử endpoint API liên quan để chắc chắn trả về đúng cấu trúc JSON, không lỗi HTTP 4xx/5xx và không lỗi truy vấn CSDL.
3. **Khi chỉnh sửa Web Portal (`resources/views/portal/**`)**:
   - Mở trình duyệt và **thao tác kiểm thử trực tiếp trên màn hình** bằng đúng tài khoản actor liên quan (Admin, Bác sĩ/Trưởng khoa, Lễ tân, Thu ngân, Dược sĩ, Y tá, v.v.).
   - Xác nhận đầy đủ: hiển thị UI đúng, form/nút/modal/bộ lọc/xuất file hoạt động đúng, **0 lỗi JS Console** và **0 lỗi HTTP 4xx/5xx**.
   - Đính kèm kết quả kiểm thử (và ảnh chụp màn hình nếu có thao tác UI) trong báo cáo cho người dùng.
4. **Khi chỉnh sửa App Flutter (`phongkhamfy`)**:
   - Chạy `flutter analyze` (0 error) và `flutter test` (100% pass).
   - Với các thay đổi UI hoặc luồng người dùng quan trọng, kiểm thử trực tiếp trên giao diện khi có thể.
5. **Khi phát hiện lỗi trong quá trình kiểm thử**:
   - Sửa triệt để tất cả lỗi phát hiện được và **kiểm thử lại** cho tới khi đạt **0 lỗi** mới chốt hoàn thành.
6. **Phối hợp với các rule hiện có**:
   - Tuân thủ `build-apk-on-demand.md`: kiểm thử chỉ dùng `flutter analyze` / `flutter test` / chạy kiểm thử web/API, **KHÔNG** tự ý chạy `flutter build apk` khi người dùng chưa yêu cầu.
   - Tuân thủ `fixed-server-url.md`: **KHÔNG** tắt hoặc khởi động lại `cloudflared.exe` trong quá trình kiểm thử.
