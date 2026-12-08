<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RealisticHospitalSeeder extends Seeder
{
    private function bulkInsert(string $table, array $rows, int $chunkSize = 500): void
    {
        foreach (array_chunk($rows, $chunkSize) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        $truncateTables = [
            'audit_log', 'thong_bao', 'xuat_kho_thuoc', 'lo_thuoc',
            'thanhtoan', 'ct_hoadon', 'hoadon', 'vnpay_transactions',
            'ct_donthuoc', 'donthuoc', 'ghi_chu_bo_sung', 'icd10_phu_cua_dot_kham',
            'ketluankham', 'chuyen_khoa_chuyen_vien',
            'chitietphieuchidinh', 'phieuchidinh', 'sinh_hieu',
            'chitietlichkham', 'slot_kham', 'lichkham', 'lichlamviec',
            'theodoinoitru', 'y_lenh', 'xuatvien', 'nhapvien', 'giuongbenh', 'phongbenh',
            'ho_so_cap_cuu', 'phan_cong_truc', 'mau_lich_tuan', 'chinh_sach_dat_lich',
            'bhyt', 'so_kham_benh', 'benhnhan', 'bacsi', 'nhanviencheckin', 'nhanvienthungan',
            'phongkham', 'cakham', 'khoa', 'taikhoan',
        ];

        foreach ($truncateTables as $t) {
            if (DB::getSchemaBuilder()->hasTable($t)) {
                DB::table($t)->truncate();
            }
        }

        $now = Carbon::now();
        $today = $now->toDateString();
        $pw = Hash::make('123456');

        // 1. 18 CHUYÊN KHOA
        $khoas = [
            ['MaKhoa' => 1, 'TenKhoa' => 'Khoa Khám bệnh', 'machuyenkhoa' => 'KB'],
            ['MaKhoa' => 2, 'TenKhoa' => 'Khoa Nội tổng quát', 'machuyenkhoa' => 'NTQ'],
            ['MaKhoa' => 3, 'TenKhoa' => 'Khoa Tim mạch', 'machuyenkhoa' => 'TM'],
            ['MaKhoa' => 4, 'TenKhoa' => 'Khoa Nhi', 'machuyenkhoa' => 'NHI'],
            ['MaKhoa' => 5, 'TenKhoa' => 'Khoa Tai Mũi Họng', 'machuyenkhoa' => 'TMH'],
            ['MaKhoa' => 6, 'TenKhoa' => 'Khoa Xét nghiệm', 'machuyenkhoa' => 'XN'],
            ['MaKhoa' => 7, 'TenKhoa' => 'Khoa Chẩn đoán hình ảnh', 'machuyenkhoa' => 'CDHA'],
            ['MaKhoa' => 8, 'TenKhoa' => 'Khoa Hô hấp', 'machuyenkhoa' => 'HH'],
            ['MaKhoa' => 9, 'TenKhoa' => 'Khoa Tiêu hóa - Gan mật', 'machuyenkhoa' => 'TH'],
            ['MaKhoa' => 10, 'TenKhoa' => 'Khoa Thần kinh', 'machuyenkhoa' => 'TK'],
            ['MaKhoa' => 11, 'TenKhoa' => 'Khoa Nội tiết - Đái tháo đường', 'machuyenkhoa' => 'NT'],
            ['MaKhoa' => 12, 'TenKhoa' => 'Khoa Cơ xương khớp', 'machuyenkhoa' => 'CXK'],
            ['MaKhoa' => 13, 'TenKhoa' => 'Khoa Sản - Phụ khoa', 'machuyenkhoa' => 'SAN'],
            ['MaKhoa' => 14, 'TenKhoa' => 'Khoa Ngoại tổng quát', 'machuyenkhoa' => 'NGQ'],
            ['MaKhoa' => 15, 'TenKhoa' => 'Khoa Chấn thương chỉnh hình', 'machuyenkhoa' => 'CTCH'],
            ['MaKhoa' => 16, 'TenKhoa' => 'Khoa Mắt', 'machuyenkhoa' => 'MAT'],
            ['MaKhoa' => 17, 'TenKhoa' => 'Khoa Da liễu', 'machuyenkhoa' => 'DL'],
            ['MaKhoa' => 18, 'TenKhoa' => 'Khoa Cấp cứu - Hồi sức', 'machuyenkhoa' => 'CC'],
        ];
        DB::table('khoa')->insert($khoas);

        // 2. 30 PHÒNG KHÁM & CẬN LÂM SÀNG
        $rooms = [];
        for ($i = 1; $i <= 30; $i++) {
            $khoaId = (($i - 1) % 18) + 1;
            $tang = 'Tầng ' . (intdiv($i - 1, 10) + 1);
            $khu = ($khoaId === 6 || $khoaId === 7) ? 'Khu Cận lâm sàng' : ($i % 2 === 0 ? 'Khu A' : 'Khu B');
            $prefix = $khoaId === 6 ? 'Phòng XN-' : ($khoaId === 7 ? 'Phòng CĐHA-' : 'Phòng ');
            $rooms[] = [
                'MaPhong' => $i,
                'TenPhong' => $prefix . (100 + $i),
                'MaKhoa' => $khoaId,
                'Khu' => "{$tang} - {$khu}",
            ];
        }
        DB::table('phongkham')->insert($rooms);

        // 3. 4 CA KHÁM
        DB::table('cakham')->insert([
            ['MaCa' => 1, 'TenCa' => 'Ca Sáng', 'SoLuongToiDa' => 30, 'ThoiLuongKham' => 15, 'GioBatDau' => '07:00:00', 'GioKetThuc' => '11:30:00', 'TrangThai' => 'active'],
            ['MaCa' => 2, 'TenCa' => 'Ca Chiều', 'SoLuongToiDa' => 30, 'ThoiLuongKham' => 15, 'GioBatDau' => '13:00:00', 'GioKetThuc' => '17:30:00', 'TrangThai' => 'active'],
            ['MaCa' => 3, 'TenCa' => 'Ca Tối', 'SoLuongToiDa' => 20, 'ThoiLuongKham' => 15, 'GioBatDau' => '18:00:00', 'GioKetThuc' => '21:00:00', 'TrangThai' => 'active'],
            ['MaCa' => 4, 'TenCa' => 'Ca Đêm (Trực)', 'SoLuongToiDa' => 15, 'ThoiLuongKham' => 20, 'GioBatDau' => '21:00:00', 'GioKetThuc' => '23:59:00', 'TrangThai' => 'active'],
        ]);

        // 4. AVATAR GENERATOR & TÀI KHOẢN
        $avatarDir = public_path('uploads/avatars');
        if (!is_dir($avatarDir)) {
            mkdir($avatarDir, 0777, true);
        }

        $palette = [
            'admin' => ['#0F4C81', 'AD'],
            'bacsi' => ['#0D9488', 'BS'],
            'yta' => ['#0284C7', 'YT'],
            'checkin' => ['#2563EB', 'LT'],
            'duocsi' => ['#7C3AED', 'DS'],
            'ktv_xn' => ['#D97706', 'XN'],
            'ktv_cdha' => ['#0891B2', 'CD'],
            'thungan' => ['#059669', 'TN'],
            'BenhNhan' => ['#475569', 'BN'],
        ];

        $accountsRows = [
            ['MaTaiKhoan' => 1, 'sdt' => '967287418', 'email' => 'admin@gmail.com', 'VaiTro' => 'admin', 'cho_phep_chinh_sua' => 1],
            ['MaTaiKhoan' => 2, 'sdt' => '934567890', 'email' => 'checkin@gmail.com', 'VaiTro' => 'checkin', 'cho_phep_chinh_sua' => 0],
            ['MaTaiKhoan' => 3, 'sdt' => '363455203', 'email' => 'kieuvi15112005@gmail.com', 'VaiTro' => 'bacsi', 'cho_phep_chinh_sua' => 1],
            ['MaTaiKhoan' => 4, 'sdt' => '967287419', 'email' => 'vinhtatoo0911@gmail.com', 'VaiTro' => 'bacsi', 'cho_phep_chinh_sua' => 1],
            ['MaTaiKhoan' => 5, 'sdt' => '987654321', 'email' => 'hoangvy@gmail.com', 'VaiTro' => 'bacsi', 'cho_phep_chinh_sua' => 0],
            ['MaTaiKhoan' => 6, 'sdt' => '911223344', 'email' => 'yta@gmail.com', 'VaiTro' => 'yta', 'cho_phep_chinh_sua' => 0],
            ['MaTaiKhoan' => 7, 'sdt' => '922334455', 'email' => 'duocsi@gmail.com', 'VaiTro' => 'duocsi', 'cho_phep_chinh_sua' => 0],
            ['MaTaiKhoan' => 8, 'sdt' => '933445566', 'email' => 'ktvxn@gmail.com', 'VaiTro' => 'ktv_xn', 'cho_phep_chinh_sua' => 0],
            ['MaTaiKhoan' => 9, 'sdt' => '944556677', 'email' => 'ktvcdha@gmail.com', 'VaiTro' => 'ktv_cdha', 'cho_phep_chinh_sua' => 0],
            ['MaTaiKhoan' => 10, 'sdt' => '945678901', 'email' => 'thungan@gmail.com', 'VaiTro' => 'thungan', 'cho_phep_chinh_sua' => 0],
        ];

        $nextTk = 11;

        // 32 additional doctors (total 35 doctors)
        $docTkIds = [3, 4, 5];
        for ($d = 4; $d <= 35; $d++) {
            $tkId = $nextTk++;
            $docTkIds[] = $tkId;
            $accountsRows[] = [
                'MaTaiKhoan' => $tkId,
                'sdt' => '912000' . str_pad((string) $d, 3, '0', STR_PAD_LEFT),
                'email' => "bacsi{$d}@medicore.vn",
                'VaiTro' => 'bacsi',
                'cho_phep_chinh_sua' => $d % 3 === 0 ? 1 : 0,
            ];
        }

        // Additional staff: 14 yta, 7 checkin, 5 thungan, 5 duocsi, 5 ktv_xn, 4 ktv_cdha, 1 admin
        $extraStaffRoles = array_merge(
            array_fill(0, 14, 'yta'),
            array_fill(0, 7, 'checkin'),
            array_fill(0, 5, 'thungan'),
            array_fill(0, 5, 'duocsi'),
            array_fill(0, 5, 'ktv_xn'),
            array_fill(0, 4, 'ktv_cdha'),
            ['admin']
        );
        $checkinStaffTkIds = [2];
        $thunganStaffTkIds = [10];
        foreach ($extraStaffRoles as $sIdx => $role) {
            $tkId = $nextTk++;
            if ($role === 'checkin') $checkinStaffTkIds[] = $tkId;
            if ($role === 'thungan') $thunganStaffTkIds[] = $tkId;
            $accountsRows[] = [
                'MaTaiKhoan' => $tkId,
                'sdt' => '915000' . str_pad((string) ($sIdx + 1), 3, '0', STR_PAD_LEFT),
                'email' => "{$role}.nv{$sIdx}@medicore.vn",
                'VaiTro' => $role,
                'cho_phep_chinh_sua' => 0,
            ];
        }

        // 300 patients (preserving 3 test patients)
        $patientTkIds = [];
        $testPatients = [
            ['sdt' => '363455205', 'email' => 'vinhtatoo0917@gmail.com'],
            ['sdt' => '393653190', 'email' => 'vinh123456@gmail.com'],
            ['sdt' => '123456789', 'email' => 'dwadwad@gmail.com'],
        ];
        foreach ($testPatients as $tp) {
            $tkId = $nextTk++;
            $patientTkIds[] = $tkId;
            $accountsRows[] = [
                'MaTaiKhoan' => $tkId,
                'sdt' => $tp['sdt'],
                'email' => $tp['email'],
                'VaiTro' => 'BenhNhan',
                'cho_phep_chinh_sua' => 1,
            ];
        }
        for ($p = 4; $p <= 300; $p++) {
            $tkId = $nextTk++;
            $patientTkIds[] = $tkId;
            $accountsRows[] = [
                'MaTaiKhoan' => $tkId,
                'sdt' => '9080' . str_pad((string) $p, 5, '0', STR_PAD_LEFT),
                'email' => "benhnhan{$p}@gmail.com",
                'VaiTro' => 'BenhNhan',
                'cho_phep_chinh_sua' => 1,
            ];
        }

        $insertAccounts = [];
        foreach ($accountsRows as $acc) {
            [$bg, $code] = $palette[$acc['VaiTro']] ?? ['#334155', 'US'];
            $file = "avatar_{$acc['MaTaiKhoan']}.svg";
            if (!file_exists($avatarDir . '/' . $file)) {
                $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128"><rect width="128" height="128" rx="64" fill="' . $bg . '"/><circle cx="64" cy="46" r="20" fill="rgba(255,255,255,0.92)"/><path d="M28 108c0-20 16-32 36-32s36 12 36 32" fill="rgba(255,255,255,0.92)"/><text x="64" y="51" text-anchor="middle" font-family="Arial,sans-serif" font-size="14" font-weight="bold" fill="' . $bg . '">' . $code . '</text></svg>';
                file_put_contents($avatarDir . '/' . $file, $svg);
            }
            $insertAccounts[] = [
                'MaTaiKhoan' => $acc['MaTaiKhoan'],
                'sdt' => $acc['sdt'],
                'email' => $acc['email'],
                'MatKhau' => $pw,
                'VaiTro' => $acc['VaiTro'],
                'avatar' => '/uploads/avatars/' . $file,
                'cho_phep_chinh_sua' => $acc['cho_phep_chinh_sua'],
                'trangthaihoatdong' => 'active',
                'ngaytao' => $now->copy()->subDays(rand(1, 60)),
            ];
        }
        $this->bulkInsert('taikhoan', $insertAccounts);

        $hoPool = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Huỳnh', 'Phan', 'Vũ', 'Võ', 'Đặng', 'Bùi', 'Đỗ', 'Hồ', 'Ngô', 'Dương'];
        $demNam = ['Văn', 'Minh', 'Quốc', 'Hoàng', 'Đức', 'Thanh', 'Thế', 'Tấn', 'Công', 'Hữu'];
        $demNu = ['Thị', 'Ngọc', 'Thu', 'Bảo', 'Thanh', 'Mỹ', 'Kim', 'Phương', 'Thùy', 'Anh'];
        $tenNam = ['Hùng', 'Dũng', 'Tuấn', 'Khang', 'Long', 'Vinh', 'Quân', 'Bảo', 'Thịnh', 'Phúc', 'Tài', 'Nam', 'Khải', 'Danh', 'Huy'];
        $tenNu = ['Lan', 'Hương', 'Mai', 'Trang', 'Vy', 'Vi', 'Ngọc', 'Thảo', 'Linh', 'Hà', 'Anh', 'Chi', 'Yến', 'Nhi', 'Thư'];

        // Staff profile tables
        $ciRows = [];
        foreach ($checkinStaffTkIds as $idx => $tkId) {
            $ciRows[] = [
                'MaTaiKhoan' => $tkId,
                'Ho' => $hoPool[$idx % count($hoPool)] . ' Thị',
                'Ten' => $tenNu[$idx % count($tenNu)],
                'SDT' => $accountsRows[$tkId - 1]['sdt'],
                'Email' => $accountsRows[$tkId - 1]['email'],
                'TrangThai' => 'active',
            ];
        }
        $this->bulkInsert('nhanviencheckin', $ciRows);

        $tnRows = [];
        foreach ($thunganStaffTkIds as $idx => $tkId) {
            $tnRows[] = [
                'MaTaiKhoan' => $tkId,
                'Ho' => $hoPool[($idx + 3) % count($hoPool)] . ' Minh',
                'Ten' => $tenNu[($idx + 2) % count($tenNu)],
                'SDT' => $accountsRows[$tkId - 1]['sdt'],
                'Email' => $accountsRows[$tkId - 1]['email'],
                'TrangThai' => 'active',
                'NgayBatDauLam' => '2024-01-15',
            ];
        }
        $this->bulkInsert('nhanvienthungan', $tnRows);

        // 5. 35 BÁC SĨ
        $degrees = ['GS.TS.BS', 'PGS.TS.BS', 'TS.BS', 'BS.CKII', 'BS.CKI', 'ThS.BS'];
        $khoaNames = array_column($khoas, 'TenKhoa', 'MaKhoa');
        $doctorsRows = [
            ['MaBacSi' => 1, 'MaTaiKhoan' => 3, 'ho' => 'Kiều', 'ten' => 'Vi', 'ngaysinh' => '1988-11-15', 'gioitinh' => 'Nữ', 'ChuyenKhoa' => 'Khoa Nội tổng quát', 'MaKhoa' => 2, 'la_truong_khoa' => 1, 'BangCap' => 'ThS.BS Nội khoa', 'KinhNghiem' => '10 năm kinh nghiệm điều trị bệnh lý nội khoa', 'hinh_anh' => '/uploads/avatars/avatar_3.svg'],
            ['MaBacSi' => 2, 'MaTaiKhoan' => 4, 'ho' => 'Thế', 'ten' => 'Vinh', 'ngaysinh' => '1985-09-11', 'gioitinh' => 'Nam', 'ChuyenKhoa' => 'Khoa Khám bệnh', 'MaKhoa' => 1, 'la_truong_khoa' => 1, 'BangCap' => 'BS.CKII Đa khoa', 'KinhNghiem' => '12 năm kinh nghiệm khám chữa bệnh tổng quát', 'hinh_anh' => '/uploads/avatars/avatar_4.svg'],
            ['MaBacSi' => 3, 'MaTaiKhoan' => 5, 'ho' => 'Hoàng', 'ten' => 'Vy', 'ngaysinh' => '1990-05-20', 'gioitinh' => 'Nữ', 'ChuyenKhoa' => 'Khoa Xét nghiệm', 'MaKhoa' => 6, 'la_truong_khoa' => 1, 'BangCap' => 'BS.CKI Huyết học', 'KinhNghiem' => '8 năm phụ trách xét nghiệm lâm sàng', 'hinh_anh' => '/uploads/avatars/avatar_5.svg'],
        ];
        for ($d = 4; $d <= 35; $d++) {
            $tkId = $docTkIds[$d - 1];
            $isMale = $d % 2 === 0;
            $khoaId = (($d - 1) % 18) + 1;
            $doctorsRows[] = [
                'MaBacSi' => $d,
                'MaTaiKhoan' => $tkId,
                'ho' => $hoPool[$d % count($hoPool)] . ' ' . ($isMale ? $demNam[$d % count($demNam)] : $demNu[$d % count($demNu)]),
                'ten' => $isMale ? $tenNam[$d % count($tenNam)] : $tenNu[$d % count($tenNu)],
                'ngaysinh' => Carbon::create(1972 + ($d % 20), ($d % 12) + 1, ($d % 28) + 1)->toDateString(),
                'gioitinh' => $isMale ? 'Nam' : 'Nữ',
                'ChuyenKhoa' => $khoaNames[$khoaId],
                'MaKhoa' => $khoaId,
                'la_truong_khoa' => ($d <= 18 && !in_array($khoaId, [1, 2, 6], true)) ? 1 : 0,
                'BangCap' => $degrees[$d % count($degrees)],
                'KinhNghiem' => (6 + ($d % 18)) . ' năm kinh nghiệm tại ' . $khoaNames[$khoaId],
                'hinh_anh' => "/uploads/avatars/avatar_{$tkId}.svg",
            ];
        }
        $this->bulkInsert('bacsi', $doctorsRows);

        // 6. 300 BỆNH NHÂN + SỔ KHÁM BỆNH + BHYT
        $streets = ['Lê Lợi', 'Nguyễn Huệ', 'Hai Bà Trưng', 'Cách Mạng Tháng 8', 'Điện Biên Phủ', 'Võ Văn Ngân', 'Phan Xích Long', 'Cộng Hòa', 'Nguyễn Trãi', 'Pasteur', 'Lý Thường Kiệt', 'Trường Chinh'];
        $districts = ['Q.1', 'Q.3', 'Q.5', 'Q.10', 'Bình Thạnh', 'Phú Nhuận', 'Tân Bình', 'TP. Thủ Đức', 'Gò Vấp'];
        $bloodTypes = ['O+', 'A+', 'B+', 'AB+', 'O-', 'A-'];

        $bnRows = [];
        $skbRows = [];
        $bhytRows = [];
        foreach ($patientTkIds as $idx => $tkId) {
            $bnId = $idx + 1;
            $isMale = $bnId % 2 === 1;
            $ho = $hoPool[$bnId % count($hoPool)] . ' ' . ($isMale ? $demNam[$bnId % count($demNam)] : $demNu[$bnId % count($demNu)]);
            $ten = $isMale ? $tenNam[$bnId % count($tenNam)] : $tenNu[$bnId % count($tenNu)];
            if ($bnId === 1) { $ho = 'Nguyễn Thế'; $ten = 'Long'; }
            if ($bnId === 2) { $ho = 'Trần Minh'; $ten = 'Vinh'; }

            $dob = Carbon::create(1955 + ($bnId % 55), ($bnId % 12) + 1, ($bnId % 28) + 1)->toDateString();
            $addr = ($bnId * 3) . ' ' . $streets[$bnId % count($streets)] . ', ' . $districts[$bnId % count($districts)] . ', TP.HCM';
            $hasBhyt = ($bnId % 5 !== 0);
            $soBhyt = $hasBhyt ? ($bnId % 10 === 0 ? 'TE1012024' : 'DN4012024') . str_pad((string) (100000 + $bnId), 6, '0', STR_PAD_LEFT) : null;

            $bnRows[] = [
                'MaBenhNhan' => $bnId,
                'MaTaiKhoan' => $tkId,
                'ho' => $ho,
                'ten' => $ten,
                'ngaysinh' => $dob,
                'gioitinh' => $isMale ? 'Nam' : 'Nữ',
                'cccd' => '079' . str_pad((string) (100000000 + $bnId * 137), 9, '0', STR_PAD_LEFT),
                'sdt_lien_he' => $accountsRows[$tkId - 1]['sdt'],
                'diachi' => $addr,
                'BHYT' => $soBhyt,
                'la_benh_nhan_chua_ro' => 0,
            ];

            $skbRows[] = [
                'MaBenhNhan' => $bnId,
                'ma_so_kham' => 'SKB-' . str_pad((string) $bnId, 5, '0', STR_PAD_LEFT),
                'ngay_cap' => $now->copy()->subDays(rand(10, 120))->toDateString(),
                'nhom_mau' => $bloodTypes[$bnId % count($bloodTypes)],
                'tien_su_benh' => $bnId % 4 === 0 ? 'Tăng huyết áp' : ($bnId % 5 === 0 ? 'Đái tháo đường tuýp 2' : 'Không ghi nhận'),
                'tien_su_di_ung' => $bnId % 11 === 0 ? 'Dị ứng Penicillin' : 'Không',
                'nguoi_lien_he_khan' => 'Người thân ' . $ten,
                'sdt_khan_cap' => '0909' . str_pad((string) (100000 + $bnId), 6, '0', STR_PAD_LEFT),
                'trang_thai' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if ($soBhyt) {
                $bhytRows[] = [
                    'MaBenhNhan' => $bnId,
                    'SoTheBHYT' => $soBhyt,
                    'HoTenTrenThe' => mb_strtoupper($ho . ' ' . $ten),
                    'NgaySinhTrenThe' => $dob,
                    'DiaChiDangKy' => $addr,
                    'NoiDangKyKCB' => 'Bệnh viện Đa khoa MediCore TP.HCM',
                    'NgayBatDau' => '2026-01-01',
                    'NgayHetHan' => '2026-12-31',
                    'MucHuong' => str_starts_with($soBhyt, 'TE') ? 100 : 80,
                    'TrangThai' => 'con_hieu_luc',
                    'NguonDuLieu' => 'cong_bhxh',
                ];
            }
        }
        $this->bulkInsert('benhnhan', $bnRows);
        $this->bulkInsert('so_kham_benh', $skbRows);
        $this->bulkInsert('bhyt', $bhytRows);

        // 7. KHO THUỐC FEFO (222 lô cho toàn bộ 111 thuốc)
        $medicines = DB::table('thuoc')->orderBy('MaThuoc')->get();
        $loRows = [];
        foreach ($medicines as $mIdx => $med) {
            if ($mIdx < 12) {
                // 12 thuốc tồn thấp dưới ngưỡng cảnh báo
                $qty = 4 + ($mIdx % 12);
                $loRows[] = [
                    'MaThuoc' => $med->MaThuoc,
                    'so_lo' => 'LOT-LOW-' . str_pad((string) ($mIdx + 1), 3, '0', STR_PAD_LEFT),
                    'nha_cung_cap' => 'Dược Hậu Giang (DHG)',
                    'ngay_san_xuat' => $now->copy()->subMonths(8)->toDateString(),
                    'ngay_het_han' => $now->copy()->addMonths(3)->toDateString(),
                    'so_don_vi_nhap' => 100,
                    'so_don_vi_ton' => $qty,
                    'gia_nhap' => round((float) $med->Gia * 0.7, 2),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                DB::table('thuoc')->where('MaThuoc', $med->MaThuoc)->update(['SoLuongTon' => $qty]);
            } else {
                $q1 = 120 + ($mIdx * 7) % 180;
                $q2 = 250 + ($mIdx * 5) % 250;
                $loRows[] = [
                    'MaThuoc' => $med->MaThuoc,
                    'so_lo' => 'LOT-26A-' . str_pad((string) ($mIdx + 1), 3, '0', STR_PAD_LEFT),
                    'nha_cung_cap' => 'Traphaco Pharma',
                    'ngay_san_xuat' => $now->copy()->subMonths(4)->toDateString(),
                    'ngay_het_han' => $now->copy()->addMonths(7)->toDateString(),
                    'so_don_vi_nhap' => $q1,
                    'so_don_vi_ton' => $q1,
                    'gia_nhap' => round((float) $med->Gia * 0.65, 2),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $loRows[] = [
                    'MaThuoc' => $med->MaThuoc,
                    'so_lo' => 'LOT-26B-' . str_pad((string) ($mIdx + 1), 3, '0', STR_PAD_LEFT),
                    'nha_cung_cap' => 'Imexpharm',
                    'ngay_san_xuat' => $now->copy()->subMonths(1)->toDateString(),
                    'ngay_het_han' => $now->copy()->addMonths(20)->toDateString(),
                    'so_don_vi_nhap' => $q2,
                    'so_don_vi_ton' => $q2,
                    'gia_nhap' => round((float) $med->Gia * 0.68, 2),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                DB::table('thuoc')->where('MaThuoc', $med->MaThuoc)->update(['SoLuongTon' => $q1 + $q2]);
            }
        }
        $this->bulkInsert('lo_thuoc', $loRows);

        // 8. LỊCH LÀM VIỆC (-30 ngày đến +14 ngày) & SLOT KHÁM
        $llvMap = [];
        $slotRows = [];
        for ($dOffset = -30; $dOffset <= 14; $dOffset++) {
            $dStr = $now->copy()->addDays($dOffset)->toDateString();
            for ($docId = 1; $docId <= 35; $docId++) {
                // Past days: subset of doctors to keep seeding fast; Today & next 7 days: almost all doctors
                if ($dOffset < 0 && ($docId > 15 && ($docId + $dOffset) % 2 !== 0)) continue;
                foreach ([1, 2] as $caId) {
                    if ($dOffset > 0 && ($docId + $dOffset) % 5 === 0 && $caId === 2) continue;
                    $phongId = (($docId - 1) % 30) + 1;
                    $llvId = DB::table('lichlamviec')->insertGetId([
                        'MaBacSi' => $docId,
                        'Ngay' => $dStr,
                        'MaCa' => $caId,
                        'MaPhong' => $phongId,
                        'trang_thai' => 'hoat_dong',
                        'quota_online' => 22,
                        'quota_quay' => 8,
                        'la_truc_le' => 0,
                    ]);
                    $llvMap[$dStr][$docId][$caId] = $llvId;

                    if ($dOffset >= 0 && $dOffset <= 7) {
                        $startHour = $caId === 1 ? 7 : 13;
                        for ($s = 0; $s < 10; $s++) {
                            $st = Carbon::parse($dStr)->setTime($startHour, 0)->addMinutes($s * 25);
                            $et = $st->copy()->addMinutes(25);
                            $slotRows[] = [
                                'MaLichLamViec' => $llvId,
                                'gio_bat_dau' => $st->format('H:i:s'),
                                'gio_ket_thuc' => $et->format('H:i:s'),
                                'kenh' => $s < 7 ? 'online' : 'quay',
                                'trang_thai' => 'trong',
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                }
            }
            if ($dOffset === 0) {
                $llvMap[$dStr][2][3] = DB::table('lichlamviec')->insertGetId([
                    'MaBacSi' => 2, 'Ngay' => $dStr, 'MaCa' => 3, 'MaPhong' => 1,
                    'trang_thai' => 'hoat_dong', 'quota_online' => 12, 'quota_quay' => 8, 'la_truc_le' => 0,
                ]);
            }
        }
        $this->bulkInsert('slot_kham', $slotRows);

        // Catalog lookups
        $examSvcs = DB::table('dichvu')->where('MaKhoa', 1)->get();
        if ($examSvcs->isEmpty()) $examSvcs = DB::table('dichvu')->limit(3)->get();
        $xnSvcs = DB::table('dichvu')->where('loai_dich_vu', 'xet_nghiem')->get();
        if ($xnSvcs->isEmpty()) $xnSvcs = DB::table('dichvu')->where('MaKhoa', '!=', 1)->limit(5)->get();
        $cdhaSvcs = DB::table('dichvu')->where('loai_dich_vu', 'cdha')->get();
        if ($cdhaSvcs->isEmpty()) $cdhaSvcs = DB::table('dichvu')->where('MaKhoa', '!=', 1)->skip(5)->limit(4)->get();
        $wellMedIds = DB::table('thuoc')->where('SoLuongTon', '>', 50)->limit(25)->pluck('MaThuoc')->toArray();

        // 9. LỊCH KHÁM QUÁ KHỨ (-30 đến -1 ngày): ~850 lượt khám thực tế
        $ctLkRows = [];
        $shRows = [];
        $ctDonRows = [];
        $ctHdRows = [];
        $ttRows = [];
        $addendumRows = [];

        for ($dOffset = -30; $dOffset <= -1; $dOffset++) {
            $dStr = $now->copy()->addDays($dOffset)->toDateString();
            $dayLlv = $llvMap[$dStr] ?? [];
            $docIdsToday = array_keys($dayLlv);
            if (empty($docIdsToday)) continue;

            // 28 appointments per day -> ~840 past appointments
            for ($k = 1; $k <= 28; $k++) {
                $docId = $docIdsToday[$k % count($docIdsToday)];
                $caId = ($k % 2 === 0) ? 2 : 1;
                $llvId = $dayLlv[$docId][$caId] ?? reset($dayLlv[$docId]);
                $bnId = (($k * 7 + abs($dOffset) * 11) % 300) + 1;
                $visitTime = Carbon::parse($dStr)->setTime($caId === 1 ? 8 : 14, ($k * 7) % 55);

                $isCancelled = ($k === 28);
                $isNoShow = ($k === 27);
                $status = $isCancelled ? 'cancelled' : ($isNoShow ? 'no-show' : 'completed');

                $svc = $examSvcs[$k % count($examSvcs)];
                $fee = (float) ($svc->Gia ?? 150000);
                $totalAmt = $fee + (($k % 3) * 180000);

                $lkId = DB::table('lichkham')->insertGetId([
                    'MaBenhNhan' => $bnId,
                    'SoThuTu' => $k,
                    'TrangThai' => $status,
                    'TrangThaiThanhToan' => $status === 'completed' ? 'paid' : 'unpaid',
                    'TongTien' => $totalAmt,
                    'la_uu_tien' => $k <= 4 ? 1 : 0,
                    'doi_tuong_uu_tien' => $k <= 4 ? 'nguoi_cao_tuoi' : 'binh_thuong',
                    'ThoiDiemCheckIn' => $status === 'completed' ? $visitTime->copy()->subMinutes(20) : null,
                    'bat_dau_kham_luc' => $status === 'completed' ? $visitTime->copy()->subMinutes(10) : null,
                    'hoan_thanh_luc' => $status === 'completed' ? $visitTime->copy()->addMinutes(15) : null,
                    'ThoiDiemCheckOut' => $status === 'completed' ? $visitTime->copy()->addMinutes(25) : null,
                    'MaNhanVienCheckIn' => $checkinStaffTkIds[$k % count($checkinStaffTkIds)],
                    'MaLichLamViec' => $llvId,
                ]);

                $ctLkRows[] = [
                    'MaLichKham' => $lkId, 'MaDichVu' => $svc->MaDichVu,
                    'SoLuong' => 1, 'DonGia' => $fee, 'ThanhTien' => $fee,
                    'MOTA' => 'Khám chuyên khoa', 'TRANGTHAIDUYET' => 'approved',
                ];

                if ($status === 'completed') {
                    $shRows[] = [
                        'MaLichKham' => $lkId, 'ma_tai_khoan_yta' => 6,
                        'nhiet_do' => 36.5 + (($k % 5) * 0.3), 'huyet_ap_tam_thu' => 112 + (($k % 6) * 6),
                        'huyet_ap_tam_truong' => 72 + (($k % 4) * 4), 'nhip_tim' => 72 + ($k % 20),
                        'nhip_tho' => 18, 'spo2' => 97 + ($k % 3), 'can_nang' => 52 + ($k % 25),
                        'chieu_cao' => 158 + ($k % 18), 'bmi' => 22.1,
                        'di_ung' => $bnId % 11 === 0 ? 'Penicillin' : 'Không',
                        'ly_do_kham' => 'Khám bệnh định kỳ / triệu chứng lâm sàng',
                        'thoi_diem_do' => $visitTime->copy()->subMinutes(15),
                    ];

                    $maBenh = (($bnId + $docId) % 15) + 1;
                    $klState = $k % 5 === 0 ? 'nhap' : ($k % 7 === 0 ? 'co_bo_sung' : 'da_ky');
                    $klId = DB::table('ketluankham')->insertGetId([
                        'MaLichKham' => $lkId, 'MaBacSi' => $docId, 'MaBenh' => $maBenh,
                        'ChanDoan' => 'Theo dõi điều trị ngoại trú ổn định',
                        'TinhTrang' => 'Tỉnh táo, sinh hiệu trong giới hạn bình thường',
                        'HuongDieuTri' => 'Kê đơn thuốc',
                        'NgayKetLuan' => $visitTime,
                        'trang_thai' => $klState,
                        'ma_icd10_chinh' => 'J00',
                        'ky_luc' => $klState !== 'nhap' ? $visitTime->copy()->addMinutes(5) : null,
                    ]);

                    if ($klState === 'co_bo_sung') {
                        $addendumRows[] = [
                            'MaKetLuanKham' => $klId, 'MaBacSi' => $docId,
                            'noi_dung' => 'Bổ sung hướng dẫn chế độ ăn uống và lịch tái khám sau 7 ngày.',
                            'ky_luc' => $visitTime->copy()->addMinutes(12), 'created_at' => $visitTime->copy()->addMinutes(12),
                        ];
                    }

                    $donId = DB::table('donthuoc')->insertGetId([
                        'MaLichKham' => $lkId, 'MaBacSi' => $docId, 'NgayKe' => $visitTime,
                    ]);
                    $m1 = $wellMedIds[$k % count($wellMedIds)];
                    $m2 = $wellMedIds[($k + 3) % count($wellMedIds)];
                    $ctDonRows[] = ['MaDonThuoc' => $donId, 'MaThuoc' => $m1, 'LieuDung' => 'Sáng 1 viên, Tối 1 viên sau ăn', 'SoLuong' => 10, 'duong_dung' => 'uong', 'so_ngay_dung' => 5];
                    $ctDonRows[] = ['MaDonThuoc' => $donId, 'MaThuoc' => $m2, 'LieuDung' => 'Ngày 1 lần sau ăn trưa', 'SoLuong' => 5, 'duong_dung' => 'uong', 'so_ngay_dung' => 5];

                    $hdId = DB::table('hoadon')->insertGetId([
                        'MaLichKham' => $lkId, 'MaBenhNhan' => $bnId,
                        'TongTien' => $totalAmt, 'GiamBHYT' => 0, 'SoTienPhaiTra' => $totalAmt,
                        'TrangThai' => 'paid', 'NgayTao' => $visitTime->copy()->addMinutes(20),
                    ]);
                    $ctHdRows[] = [
                        'MaHoaDon' => $hdId, 'Loai' => 'dich_vu', 'MaThamChieu' => $svc->MaDichVu,
                        'TenHienThi' => $svc->TenDichVu, 'SoLuong' => 1, 'DonGia' => $totalAmt, 'ThanhTien' => $totalAmt,
                    ];
                    $ttRows[] = [
                        'MaHoaDon' => $hdId, 'MaThuNgan' => 1, 'SoTien' => $totalAmt,
                        'PhuongThuc' => $k % 3 === 0 ? 'vnpay' : 'tien_mat',
                        'TrangThai' => 'thanh_cong', 'loai_giao_dich' => 'thanh_toan',
                        'ThoiDiem' => $visitTime->copy()->addMinutes(22),
                    ];
                }
            }
        }

        $this->bulkInsert('chitietlichkham', $ctLkRows);
        $this->bulkInsert('sinh_hieu', $shRows);
        $this->bulkInsert('ghi_chu_bo_sung', $addendumRows);
        $this->bulkInsert('ct_donthuoc', $ctDonRows);
        $this->bulkInsert('ct_hoadon', $ctHdRows);
        $this->bulkInsert('thanhtoan', $ttRows);

        // 10. HÔM NAY (45 lượt khám trải đều mọi trạng thái cho tất cả actor)
        for ($i = 1; $i <= 45; $i++) {
            $bnId = (($i * 5) % 300) + 1;
            // First 12 belong to test doctors (1, 2, 3) & remaining across doctors 1..20
            $docId = $i <= 10 ? 2 : ($i <= 18 ? 1 : (($i % 20) + 1));
            $caId = ($i % 3 === 0 && isset($llvMap[$today][$docId][2])) ? 2 : 1;
            $llvId = $llvMap[$today][$docId][$caId];

            if ($i <= 8) {
                // Chờ Lễ tân check-in
                $status = 'confirmed'; $checkedIn = false; $hasVitals = false;
            } elseif ($i <= 16) {
                // Đã check-in, chờ Y tá đo sinh hiệu
                $status = 'confirmed'; $checkedIn = true; $hasVitals = false;
            } elseif ($i <= 26) {
                // Đã đo sinh hiệu, chờ Bác sĩ khám
                $status = 'confirmed'; $checkedIn = true; $hasVitals = true;
            } elseif ($i <= 32) {
                // Bác sĩ đang khám
                $status = 'examining'; $checkedIn = true; $hasVitals = true;
            } elseif ($i <= 39) {
                // Chờ kết quả XN / CĐHA
                $status = 'cho_ket_qua_xn'; $checkedIn = true; $hasVitals = true;
            } else {
                // Hoàn tất hôm nay (mix paid & unpaid)
                $status = 'completed'; $checkedIn = true; $hasVitals = true;
            }

            $lkId = DB::table('lichkham')->insertGetId([
                'MaBenhNhan' => $bnId,
                'SoThuTu' => $i,
                'TrangThai' => $status,
                'TrangThaiThanhToan' => ($status === 'completed' && $i >= 43) ? 'paid' : 'unpaid',
                'TongTien' => 250000,
                'la_uu_tien' => $i % 6 === 0 ? 1 : 0,
                'doi_tuong_uu_tien' => $i % 6 === 0 ? 'nguoi_cao_tuoi' : 'binh_thuong',
                'ThoiDiemCheckIn' => $checkedIn ? $now->copy()->subMinutes(120 - $i * 2) : null,
                'bat_dau_kham_luc' => in_array($status, ['examining', 'cho_ket_qua_xn', 'completed'], true) ? $now->copy()->subMinutes(60 - $i) : null,
                'hoan_thanh_luc' => $status === 'completed' ? $now->copy()->subMinutes(15) : null,
                'MaNhanVienCheckIn' => $checkedIn ? 2 : null,
                'MaLichLamViec' => $llvId,
            ]);

            $svc = $examSvcs[$i % count($examSvcs)];
            DB::table('chitietlichkham')->insert([
                'MaLichKham' => $lkId, 'MaDichVu' => $svc->MaDichVu,
                'SoLuong' => 1, 'DonGia' => $svc->Gia ?? 150000, 'ThanhTien' => $svc->Gia ?? 150000,
                'MOTA' => 'Khám bệnh hôm nay', 'TRANGTHAIDUYET' => 'approved',
            ]);

            if ($hasVitals) {
                DB::table('sinh_hieu')->insert([
                    'MaLichKham' => $lkId, 'ma_tai_khoan_yta' => 6,
                    'nhiet_do' => 36.6 + (($i % 5) * 0.4), 'huyet_ap_tam_thu' => 115 + (($i % 6) * 5),
                    'huyet_ap_tam_truong' => 75 + (($i % 4) * 3), 'nhip_tim' => 74 + ($i % 18),
                    'nhip_tho' => 18, 'spo2' => 96 + ($i % 4), 'can_nang' => 55 + ($i % 22),
                    'chieu_cao' => 160 + ($i % 15), 'bmi' => 22.4,
                    'diem_dau' => $i % 5, 'di_ung' => $i % 9 === 0 ? 'Penicillin' : 'Không',
                    'ly_do_kham' => 'Sốt, ho, đau họng / Kiểm tra sức khỏe',
                    'thoi_diem_do' => $now->copy()->subMinutes(90 - $i),
                ]);
            }

            if ($status === 'cho_ket_qua_xn') {
                $isCrit = ($i === 33 || $i === 34);
                $isCdha = ($i >= 36);
                $phieuId = DB::table('phieuchidinh')->insertGetId([
                    'MaLichKham' => $lkId,
                    'MaBacSi' => 3,
                    'ma_bac_si_chi_dinh' => $docId,
                    'NgayChiDinh' => $now->copy()->subMinutes(35),
                    'TrangThai' => $i >= 38 ? 'processing' : 'pending',
                    'GhiChu' => $isCdha ? 'Chụp X-Quang / Siêu âm chẩn đoán' : 'Xét nghiệm huyết học & sinh hóa máu',
                    'muc_uu_tien' => $isCrit ? 'stat' : ($i % 2 === 0 ? 'khan' : 'thuong'),
                    'la_gia_tri_nguy_hiem' => $isCrit ? 1 : 0,
                ]);

                if (!$isCdha) {
                    $xSvc = $xnSvcs[$i % count($xnSvcs)];
                    DB::table('chitietphieuchidinh')->insert([
                        'MaPhieu' => $phieuId, 'MaDichVu' => $xSvc->MaDichVu,
                        'TrangThai' => 'pending', 'la_gia_tri_nguy_hiem' => $isCrit ? 1 : 0,
                    ]);
                } else {
                    $cSvc = $cdhaSvcs[$i % count($cdhaSvcs)];
                    $isWaitingRead = ($i >= 38);
                    DB::table('chitietphieuchidinh')->insert([
                        'MaPhieu' => $phieuId, 'MaDichVu' => $cSvc->MaDichVu,
                        'TrangThai' => $isWaitingRead ? 'processing' : 'pending',
                        'trang_thai_ket_qua' => $isWaitingRead ? 'cho_doc_phim' : 'cho_thuc_hien',
                        'FileKetQua' => $isWaitingRead ? '/uploads/cdha/xq_nguc_sample.jpg' : null,
                        'mo_ta_cdha' => $isWaitingRead ? 'Phim X-Quang ngực thẳng rõ nét, chờ BS đọc kết luận' : null,
                        'NgayCoKetQua' => $isWaitingRead ? $now->copy()->subMinutes(10) : null,
                    ]);
                }
            }

            if ($status === 'completed') {
                DB::table('ketluankham')->insert([
                    'MaLichKham' => $lkId, 'MaBacSi' => $docId, 'MaBenh' => ($i % 15) + 1,
                    'ChanDoan' => 'Viêm họng cấp / Rối loạn tiêu hóa nhẹ',
                    'TinhTrang' => 'Tỉnh táo, ổn định',
                    'HuongDieuTri' => 'Kê đơn thuốc',
                    'NgayKetLuan' => $now->copy()->subMinutes(20),
                    'trang_thai' => 'da_ky', 'ma_icd10_chinh' => 'J02',
                    'ky_luc' => $now->copy()->subMinutes(15),
                ]);

                $donId = DB::table('donthuoc')->insertGetId([
                    'MaLichKham' => $lkId, 'MaBacSi' => $docId, 'NgayKe' => $now->copy()->subMinutes(20),
                ]);
                DB::table('ct_donthuoc')->insert([
                    ['MaDonThuoc' => $donId, 'MaThuoc' => $wellMedIds[$i % count($wellMedIds)], 'LieuDung' => 'Sáng 1 viên, Tối 1 viên', 'SoLuong' => 10, 'duong_dung' => 'uong', 'so_ngay_dung' => 5],
                    ['MaDonThuoc' => $donId, 'MaThuoc' => $wellMedIds[($i + 2) % count($wellMedIds)], 'LieuDung' => 'Ngày 1 lần sau ăn', 'SoLuong' => 5, 'duong_dung' => 'uong', 'so_ngay_dung' => 5],
                ]);

                $hdStatus = ($i >= 43) ? 'paid' : 'unpaid';
                $amt = 250000 + (($i % 3) * 100000);
                $hdId = DB::table('hoadon')->insertGetId([
                    'MaLichKham' => $lkId, 'MaBenhNhan' => $bnId,
                    'TongTien' => $amt, 'GiamBHYT' => 0, 'SoTienPhaiTra' => $amt,
                    'TrangThai' => $hdStatus, 'NgayTao' => $now->copy()->subMinutes(12),
                ]);
                DB::table('ct_hoadon')->insert([
                    'MaHoaDon' => $hdId, 'Loai' => 'dich_vu', 'MaThamChieu' => $svc->MaDichVu,
                    'TenHienThi' => $svc->TenDichVu, 'SoLuong' => 1, 'DonGia' => $amt, 'ThanhTien' => $amt,
                ]);
                if ($hdStatus === 'paid') {
                    DB::table('thanhtoan')->insert([
                        'MaHoaDon' => $hdId, 'MaThuNgan' => 1, 'SoTien' => $amt,
                        'PhuongThuc' => 'tien_mat', 'TrangThai' => 'thanh_cong',
                        'loai_giao_dich' => 'thanh_toan', 'ThoiDiem' => $now->copy()->subMinutes(8),
                    ]);
                }
            }
        }

        // 11. NỘI TRÚ: 20 PHÒNG BỆNH, 80 GIƯỜNG, 30 BỆNH NHÂN ĐANG ĐIỀU TRỊ
        $roomTypes = [
            ['Tiêu chuẩn', 450000], ['Dịch vụ', 750000], ['VIP', 1500000], ['Hồi sức ICU', 1800000], ['Nhi khoa', 500000],
        ];
        $bedIds = [];
        $bedStatuses = [];
        for ($r = 1; $r <= 20; $r++) {
            [$type, $price] = $roomTypes[$r % count($roomTypes)];
            $pbId = DB::table('phongbenh')->insertGetId([
                'TenPhong' => "Phòng Nội trú {$r}0" . ($r % 5 + 1),
                'LoaiPhong' => $type,
                'GiaPhong' => $price,
            ]);
            for ($g = 1; $g <= 4; $g++) {
                $idx = count($bedIds);
                $st = $idx < 30 ? 'co_benh_nhan' : ($idx < 36 ? 'bao_tri' : 'trong');
                $bedIds[] = DB::table('giuongbenh')->insertGetId([
                    'MaPhong' => $pbId,
                    'TrangThai' => $st,
                ]);
                $bedStatuses[] = $st;
            }
        }

        $yLenhRows = [];
        $theoDoiRows = [];
        for ($nv = 0; $nv < 30; $nv++) {
            $docId = ($nv % 15) + 1;
            $nvId = DB::table('nhapvien')->insertGetId([
                'MaLichKham' => ($nv * 3) + 1,
                'MaGiuong' => $bedIds[$nv],
                'NgayNhap' => $now->copy()->subDays(($nv % 6) + 1),
                'LyDo' => 'Điều trị nội trú theo phác đồ chuyên khoa',
                'TrangThai' => 'dang_dieu_tri',
                'nguon_nhap_vien' => $nv % 4 === 0 ? 'cap_cuu' : 'ngoai_tru',
                'ma_icd10_chinh' => $nv % 2 === 0 ? 'J18' : 'I10',
            ]);
            $yLenhRows[] = ['MaNhapVien' => $nvId, 'MaBacSi' => $docId, 'loai_y_lenh' => 'thuoc', 'noi_dung' => 'Truyền dịch NaCl 0.9% + Kháng sinh theo y lệnh', 'muc_uu_tien' => $nv < 5 ? 'khan' : 'thuong', 'trang_thai' => 'chua_thuc_hien', 'created_at' => $now];
            $yLenhRows[] = ['MaNhapVien' => $nvId, 'MaBacSi' => $docId, 'loai_y_lenh' => 'theo_doi', 'noi_dung' => 'Theo dõi mạch, nhiệt độ, huyết áp mỗi 4 giờ', 'muc_uu_tien' => 'thuong', 'trang_thai' => 'da_thuc_hien', 'created_at' => $now];
            $theoDoiRows[] = ['MaNhapVien' => $nvId, 'MaBacSi' => $docId, 'NgayGio' => $now->copy()->subHours(3), 'TinhTrang' => 'Bệnh nhân tỉnh táo, sinh hiệu ổn định', 'GhiChu' => 'Tiếp tục điều trị'];
        }
        $this->bulkInsert('y_lenh', $yLenhRows);
        $this->bulkInsert('theodoinoitru', $theoDoiRows);

        // 12. 18 CA CẤP CỨU
        $triageColors = ['do', 'vang', 'xanh', 'den'];
        $ccRows = [];
        for ($c = 1; $c <= 18; $c++) {
            $color = $triageColors[($c - 1) % 4];
            $g1 = $color === 'do' ? 2 : 4;
            $g2 = $color === 'do' ? 3 : 5;
            $g3 = $color === 'do' ? 4 : 6;
            $ccRows[] = [
                'MaBenhNhan' => ($c * 13) % 300 + 1,
                'ma_tai_khoan_tiep_nhan' => 6,
                'MaBacSi' => ($c % 10) + 1,
                'mau_triage' => $color,
                'glasgow_mo_mat' => $g1,
                'glasgow_loi_noi' => $g2,
                'glasgow_van_dong' => $g3,
                'diem_glasgow' => $g1 + $g2 + $g3,
                'nhiet_do' => $color === 'do' ? 39.2 : 37.3,
                'huyet_ap_tam_thu' => $color === 'do' ? 85 : 135,
                'huyet_ap_tam_truong' => $color === 'do' ? 55 : 85,
                'nhip_tim' => $color === 'do' ? 124 : 88,
                'spo2' => $color === 'do' ? 89 : 97,
                'mo_ta_ban_dau' => "Ca cấp cứu #{$c} - mức độ {$color}",
                'xu_tri_ban_dau' => 'Thở oxy, thiết lập đường truyền tĩnh mạch, theo dõi monitor',
                'ket_qua_dieu_tri' => $c <= 10 ? 'dang_cap_cuu' : ($c <= 15 ? 'nhap_vien' : 'cho_ve'),
                'thoi_diem_tiep_nhan' => $now->copy()->subMinutes($c * 15),
            ];
        }
        $this->bulkInsert('ho_so_cap_cuu', $ccRows);

        // 13. 60 LỊCH TRỰC 24/7
        $ytaTkIds = DB::table('taikhoan')->where('VaiTro', 'yta')->pluck('MaTaiKhoan')->toArray();
        $trucRows = [];
        for ($d = 0; $d < 10; $d++) {
            $dStr = $now->copy()->addDays($d)->toDateString();
            for ($k = 1; $k <= 6; $k++) {
                $tkId = $k <= 4 ? $docTkIds[$k + $d] : $ytaTkIds[($k + $d) % count($ytaTkIds)];
                $trucRows[] = [
                    'MaTaiKhoan' => $tkId,
                    'MaKhoa' => (($k + $d) % 18) + 1,
                    'ngay' => $dStr,
                    'MaCa' => 4,
                    'loai_truc' => $d % 7 >= 5 ? 'cuoi_tuan' : 'thuong',
                    'da_xac_nhan' => $d < 3 ? 1 : 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        $this->bulkInsert('phan_cong_truc', $trucRows);

        // 14. CHÍNH SÁCH & AUDIT LOG
        DB::table('chinh_sach_dat_lich')->insert([
            'pham_vi' => 'toan_vien', 'pham_vi_id' => null,
            'yeu_cau_coc' => 1, 'so_tien_coc' => 100000, 'hoan_coc_truoc_gio' => 24,
            'created_at' => $now, 'updated_at' => $now,
        ]);

        DB::table('audit_log')->insert([
            ['ma_tai_khoan' => 1, 'vai_tro' => 'admin', 'hanh_dong' => 'seed_large_hospital', 'bang_du_lieu' => 'all', 'ban_ghi_id' => 1, 'created_at' => $now],
            ['ma_tai_khoan' => 6, 'vai_tro' => 'yta', 'hanh_dong' => 'create', 'bang_du_lieu' => 'sinh_hieu', 'ban_ghi_id' => 1, 'created_at' => $now],
            ['ma_tai_khoan' => 4, 'vai_tro' => 'bacsi', 'hanh_dong' => 'sign', 'bang_du_lieu' => 'ketluankham', 'ban_ghi_id' => 1, 'created_at' => $now],
        ]);

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
}
