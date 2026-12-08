# Danh sách Tài khoản Test theo từng Actor — Bệnh viện MediCore

> Tất cả tài khoản dưới đây đều đang ở trạng thái **`active`** trong database `phongkham` (bảng `taikhoan`).
> **Mật khẩu chung:** `123456`
> **Lưu ý khi đăng nhập:** Nhập số điện thoại (`sdt`) **không có số `0` ở đầu** (ví dụ: `967287418`).

---

## 1. Bảng tài khoản Test theo Actor

| Actor | `VaiTro` | Tài khoản (`sdt`) | Mật khẩu | Email | Trạng thái | Trang Web Portal Laravel | Nền tảng sử dụng |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Quản trị viên** | `admin` | `967287418` | `123456` | `admin@gmail.com` | `active` | `/portal/admin` | Web Portal + Flutter |
| **Lễ tân / Check-in** | `checkin` | `934567890` | `123456` | `checkin@gmail.com` | `active` | `/portal/le-tan` | Web Portal + Flutter |
| **Bác sĩ (Khám bệnh)** | `bacsi` | `363455203` | `123456` | `kieuvi15112005@gmail.com` | `active` | `/portal/bac-si` | Web Portal + Flutter |
| **Bác sĩ (Khám bệnh)** | `bacsi` | `967287419` | `123456` | `vinhtatoo0911@gmail.com` | `active` | `/portal/bac-si` | Web Portal + Flutter |
| **Bác sĩ (Xét nghiệm)** | `bacsi` | `987654321` | `123456` | `hoangvy@gmail.com` | `active` | `/portal/bac-si` | Web Portal + Flutter |
| **Y tá / Điều dưỡng** | `yta` | `911223344` | `123456` | `yta@gmail.com` | `active` | `/portal/y-ta` | Web Portal + Flutter |
| **Dược sĩ** | `duocsi` | `922334455` | `123456` | `duocsi@gmail.com` | `active` | `/portal/duoc-si` | Web Portal + Flutter |
| **KTV Xét nghiệm** | `ktv_xn` | `933445566` | `123456` | `ktvxn@gmail.com` | `active` | `/portal/ktv-xn` | Web Portal + Flutter |
| **KTV CĐHA** | `ktv_cdha` | `944556677` | `123456` | `ktvcdha@gmail.com` | `active` | `/portal/ktv-cdha` | Web Portal + Flutter |
| **Thu ngân / Kế toán** | `thungan` | `945678901` | `123456` | `thungan@gmail.com` | `active` | `/portal/thu-ngan` | Web Portal + Flutter |
| **Bệnh nhân 1** | `BenhNhan` | `363455205` | `123456` | `vinhtatoo0917@gmail.com` | `active` | *(Dùng App Flutter)* | Flutter Mobile / Web |
| **Bệnh nhân 2** | `BenhNhan` | `393653190` | `123456` | `vinh123456@gmail.com` | `active` | *(Dùng App Flutter)* | Flutter Mobile / Web |
| **Bệnh nhân 3** | `BenhNhan` | `123456789` | `123456` | `dwadwad@gmail.com` | `active` | *(Dùng App Flutter)* | Flutter Mobile / Web |

---

## 2. Hướng dẫn đăng nhập nhanh

### A. Trên Web Portal Laravel (cho Nhân viên bệnh viện)
1. Mở trình duyệt truy cập: **http://127.0.0.1:8000/portal/login**
2. Bấm các nút **Điền nhanh tài khoản demo** ở cột bên trái (hoặc nhập tay SĐT + `123456`).
3. Sau khi đăng nhập, hệ thống tự chuyển đến trang chủ riêng của actor đó.

### B. Trên Ứng dụng Flutter (`phongkhamfy` — cho cả Bệnh nhân & Nhân viên)
1. Chạy lệnh:
   ```powershell
   cd C:\Users\ADMIN\Documents\PHONGKHAMXANH\phongkhamfy
   flutter run -d chrome
   ```
2. Ở màn hình đăng nhập, bấm các chip **Tài khoản demo nhanh** ở phía dưới nút Đăng nhập để điền tự động SĐT + `123456`.
