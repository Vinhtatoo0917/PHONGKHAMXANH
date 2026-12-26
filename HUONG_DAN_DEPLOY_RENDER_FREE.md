# Hướng Dẫn Deploy Web Portal & API MediCore Lên Server Miễn Phí 100% (Render + TiDB Cloud MySQL)

Toàn bộ cấu hình Docker (`phongkham-api/Dockerfile`, `phongkham-api/docker/start.sh`, `render.yaml`) đã được tích hợp sẵn trong repo **mà không ảnh hưởng đến máy local Laragon** của bạn.

---

## Bước 1: Tạo Database MySQL Miễn Phí 100% (Không Cần Thẻ)

Khuyên dùng **TiDB Cloud Serverless** (5 GB miễn phí trọn đời, tương thích MySQL 8, hỗ trợ SSL sẵn, không cần thẻ tín dụng):

1. Truy cập https://tidbcloud.com/ → Đăng nhập bằng **GitHub** hoặc **Google**.
2. Bấm **Create Cluster** → chọn gói **Serverless (Free)** → chọn Region **Singapore** (gần Việt Nam, nhanh nhất) → bấm **Create**.
3. Sau ~30 giây cluster tạo xong, bấm nút **Connect** (góc trên phải):
   - Bấm **Generate Password** và lưu lại 4 thông tin:
     - `Host` (VD: `gateway01.ap-southeast-1.prod.aws.tidbcloud.com`)
     - `Port`: `4000`
     - `User` (VD: `xxxx.root`)
     - `Password`
4. Import dữ liệu mẫu `phongkham_deploy_dump.sql` (đã xuất sẵn ở thư mục gốc repo):
   - Mở **SQL Editor** trên TiDB Cloud (hoặc dùng **HeidiSQL / DBeaver / MySQL Workbench** kết nối bằng 4 thông tin trên, bật SSL).
   - Chạy lệnh:
     ```sql
     CREATE DATABASE IF NOT EXISTS phongkham CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
     USE phongkham;
     ```
   - Sau đó import file `phongkham_deploy_dump.sql` vào database `phongkham`.

*(Tuỳ chọn khác: **Aiven Free MySQL** tại https://aiven.io/ — 1 GB MySQL 8 miễn phí không cần thẻ; nếu dùng Aiven thì dán nội dung `ca.pem` dạng base64 vào biến `MYSQL_SSL_CA_BASE64` trên Render).*

---

## Bước 2: Deploy Web Portal & API Lên Render.com (Miễn Phí 100%)

1. Truy cập https://render.com/ → Đăng nhập bằng tài khoản **GitHub** (`Vinhtatoo0917`).
2. Chọn **New +** → **Blueprint** → chọn repo **`Vinhtatoo0917/PHONGKHAMXANH`** (nhánh `master`).
   - Render sẽ tự nhận diện file `render.yaml` ở thư mục gốc và cấu hình sẵn Docker + Region **Singapore** + Health Check `/app/version`.
3. Điền 4 biến môi trường còn thiếu từ Bước 1:
   - `APP_URL`: dán link Render cấp cho bạn (VD: `https://phongkhamxanh-medicore.onrender.com`)
   - `DB_HOST`: Host từ TiDB Cloud
   - `DB_USERNAME`: User từ TiDB Cloud
   - `DB_PASSWORD`: Password từ TiDB Cloud
   - *(Mặc định đã điền sẵn `DB_PORT=4000`, `DB_DATABASE=phongkham`, `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`)*
4. Bấm **Apply / Create Web Service** → chờ ~3–5 phút để Render build Docker xong.
5. Khi thấy trạng thái **Live (màu xanh)**:
   - Mở thử `https://<ten-cua-ban>.onrender.com/app/version` → hiện JSON phiên bản là API đã chạy!
   - Mở `https://<ten-cua-ban>.onrender.com/portal/login` → đăng nhập Admin (`967287418` / `123456`) và dùng ngay!

---

## Bước 3: Giữ Web Thức 24/7 Miễn Phí (Không Bị Ngủ Sau 15 Phút)

Render gói Free sẽ ngủ sau 15 phút không có truy cập. Để web luôn thức 24/7:
1. Vào https://cron-job.org/ (đăng ký miễn phí).
2. Bấm **Create Cronjob**:
   - **URL**: `https://<ten-cua-ban>.onrender.com/app/version`
   - **Schedule**: Every **10 minutes**
   - Bấm **Create** → xong!

---

## Bước 4 (Tuỳ chọn): Nối App APK Vào Link Render Cố Định

Sau khi web đã chạy ổn định trên Render, chỉ cần gửi lại tôi đường dẫn `https://<ten-cua-ban>.onrender.com` và nhắn **"đổi server sang link Render và build APK"** — tôi sẽ cập nhật URL và đóng gói file APK siêu nén cho điện thoại của bạn.
