<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HospitalZoneRoomBedSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            // 1. Lưu danh sách các ca nhập viện đang điều trị & ca cấp cứu có giường để ánh xạ lại sạch sẽ
            $allNhapVien = DB::table('nhapvien')->orderBy('MaNhapVien')->get();
            $activeNhapVienIds = $allNhapVien->where('TrangThai', 'dang_dieu_tri')->pluck('MaNhapVien')->values()->all();

            // 2. Xóa sạch dữ liệu Khu - Phòng bệnh - Giường bệnh cũ (chưa đồng bộ)
            DB::table('lich_su_chuyen_giuong')->truncate();
            DB::table('giuongbenh')->truncate();
            DB::table('phongbenh')->truncate();
            DB::table('khu_dieu_tri')->truncate();

            // 3. Tạo 6 Khu điều trị chuẩn theo Tầng (Tầng 1 -> Tầng 6) khớp chính xác với Khoa trong DB
            $headDoctor = fn (int $maKhoa) => DB::table('bacsi')->where('MaKhoa', $maKhoa)->orderByDesc('la_truong_khoa')->value('MaBacSi')
                ?? DB::table('bacsi')->value('MaBacSi');

            $zones = [
                [
                    'id' => 1,
                    'ten_khu' => 'Khu A — Cấp cứu & Hồi sức tích cực (ICU)',
                    'tang' => 'Tầng 1',
                    'MaKhoa' => 18, // Khoa Cấp cứu - Hồi sức
                    'mo_ta' => 'Khu tiếp nhận Cấp cứu 24/7 và Hồi sức tích cực (ICU)',
                ],
                [
                    'id' => 2,
                    'ten_khu' => 'Khu B — Nội trú Nội tổng quát',
                    'tang' => 'Tầng 2',
                    'MaKhoa' => 2, // Khoa Nội tổng quát
                    'mo_ta' => 'Khu điều trị nội trú Khoa Nội tổng quát',
                ],
                [
                    'id' => 3,
                    'ten_khu' => 'Khu C — Nội trú Tim mạch & Hồi sức CCU',
                    'tang' => 'Tầng 3',
                    'MaKhoa' => 3, // Khoa Tim mạch
                    'mo_ta' => 'Khu điều trị nội trú & Hồi sức Tim mạch (CCU)',
                ],
                [
                    'id' => 4,
                    'ten_khu' => 'Khu D — Nội trú Nhi khoa',
                    'tang' => 'Tầng 4',
                    'MaKhoa' => 4, // Khoa Nhi
                    'mo_ta' => 'Khu điều trị nội trú & Hồi sức Nhi khoa',
                ],
                [
                    'id' => 5,
                    'ten_khu' => 'Khu E — Nội trú Ngoại tổng quát & Hậu phẫu',
                    'tang' => 'Tầng 5',
                    'MaKhoa' => 14, // Khoa Ngoại tổng quát
                    'mo_ta' => 'Khu điều trị sau phẫu thuật & Ngoại tổng quát',
                ],
                [
                    'id' => 6,
                    'ten_khu' => 'Khu F — Nội trú Sản - Phụ khoa',
                    'tang' => 'Tầng 6',
                    'MaKhoa' => 13, // Khoa Sản - Phụ khoa
                    'mo_ta' => 'Khu chăm sóc thai sản & phụ khoa nội trú',
                ],
            ];

            $now = now();
            foreach ($zones as $z) {
                DB::table('khu_dieu_tri')->insert([
                    'id' => $z['id'],
                    'ten_khu' => $z['ten_khu'],
                    'tang' => $z['tang'],
                    'MaKhoa' => $z['MaKhoa'],
                    'truong_khoa_id' => $headDoctor($z['MaKhoa']),
                    'mo_ta' => $z['mo_ta'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 4. Tạo 22 Phòng bệnh đồng bộ 100% Tầng - Khu - Khoa - Loại phòng - Giá - BHYT
            $roomsSpec = [
                // Khu 1 — Tầng 1 — Khoa Cấp cứu - Hồi sức (#18)
                ['MaKhu' => 1, 'MaKhoa' => 18, 'TenPhong' => 'Phòng Cấp cứu 101',          'LoaiPhong' => 'Cấp cứu',     'GiaPhong' => 600000,  'bhyt' => 1, 'beds' => 4],
                ['MaKhu' => 1, 'MaKhoa' => 18, 'TenPhong' => 'Phòng Hồi sức ICU 102',      'LoaiPhong' => 'Hồi sức ICU', 'GiaPhong' => 1800000, 'bhyt' => 1, 'beds' => 4],
                ['MaKhu' => 1, 'MaKhoa' => 18, 'TenPhong' => 'Phòng Hồi sức ICU 103',      'LoaiPhong' => 'Hồi sức ICU', 'GiaPhong' => 1800000, 'bhyt' => 1, 'beds' => 4],

                // Khu 2 — Tầng 2 — Khoa Nội tổng quát (#2)
                ['MaKhu' => 2, 'MaKhoa' => 2,  'TenPhong' => 'Phòng Nội trú 201',          'LoaiPhong' => 'Tiêu chuẩn',  'GiaPhong' => 450000,  'bhyt' => 1, 'beds' => 4],
                ['MaKhu' => 2, 'MaKhoa' => 2,  'TenPhong' => 'Phòng Nội trú 202',          'LoaiPhong' => 'Tiêu chuẩn',  'GiaPhong' => 450000,  'bhyt' => 1, 'beds' => 4],
                ['MaKhu' => 2, 'MaKhoa' => 2,  'TenPhong' => 'Phòng Dịch vụ 203',          'LoaiPhong' => 'Dịch vụ',     'GiaPhong' => 750000,  'bhyt' => 1, 'beds' => 3],
                ['MaKhu' => 2, 'MaKhoa' => 2,  'TenPhong' => 'Phòng VIP 204',              'LoaiPhong' => 'VIP',         'GiaPhong' => 1500000, 'bhyt' => 0, 'beds' => 2],

                // Khu 3 — Tầng 3 — Khoa Tim mạch (#3)
                ['MaKhu' => 3, 'MaKhoa' => 3,  'TenPhong' => 'Phòng Tim mạch 301',         'LoaiPhong' => 'Tiêu chuẩn',  'GiaPhong' => 500000,  'bhyt' => 1, 'beds' => 4],
                ['MaKhu' => 3, 'MaKhoa' => 3,  'TenPhong' => 'Phòng Hồi sức Tim mạch 302', 'LoaiPhong' => 'Hồi sức ICU', 'GiaPhong' => 1800000, 'bhyt' => 1, 'beds' => 4],
                ['MaKhu' => 3, 'MaKhoa' => 3,  'TenPhong' => 'Phòng Dịch vụ Tim mạch 303', 'LoaiPhong' => 'Dịch vụ',     'GiaPhong' => 800000,  'bhyt' => 1, 'beds' => 3],
                ['MaKhu' => 3, 'MaKhoa' => 3,  'TenPhong' => 'Phòng VIP Tim mạch 304',     'LoaiPhong' => 'VIP',         'GiaPhong' => 1600000, 'bhyt' => 0, 'beds' => 2],

                // Khu 4 — Tầng 4 — Khoa Nhi (#4)
                ['MaKhu' => 4, 'MaKhoa' => 4,  'TenPhong' => 'Phòng Nhi khoa 401',         'LoaiPhong' => 'Nhi khoa',    'GiaPhong' => 500000,  'bhyt' => 1, 'beds' => 4],
                ['MaKhu' => 4, 'MaKhoa' => 4,  'TenPhong' => 'Phòng Nhi khoa 402',         'LoaiPhong' => 'Nhi khoa',    'GiaPhong' => 500000,  'bhyt' => 1, 'beds' => 4],
                ['MaKhu' => 4, 'MaKhoa' => 4,  'TenPhong' => 'Phòng Hồi sức Nhi 403',      'LoaiPhong' => 'Hồi sức ICU', 'GiaPhong' => 1600000, 'bhyt' => 1, 'beds' => 3],
                ['MaKhu' => 4, 'MaKhoa' => 4,  'TenPhong' => 'Phòng VIP Nhi 404',          'LoaiPhong' => 'VIP',         'GiaPhong' => 1400000, 'bhyt' => 0, 'beds' => 2],

                // Khu 5 — Tầng 5 — Khoa Ngoại tổng quát (#14)
                ['MaKhu' => 5, 'MaKhoa' => 14, 'TenPhong' => 'Phòng Hậu phẫu 501',         'LoaiPhong' => 'Tiêu chuẩn',  'GiaPhong' => 500000,  'bhyt' => 1, 'beds' => 4],
                ['MaKhu' => 5, 'MaKhoa' => 14, 'TenPhong' => 'Phòng Ngoại tổng quát 502',  'LoaiPhong' => 'Tiêu chuẩn',  'GiaPhong' => 450000,  'bhyt' => 1, 'beds' => 4],
                ['MaKhu' => 5, 'MaKhoa' => 14, 'TenPhong' => 'Phòng Dịch vụ Ngoại 503',    'LoaiPhong' => 'Dịch vụ',     'GiaPhong' => 800000,  'bhyt' => 1, 'beds' => 3],
                ['MaKhu' => 5, 'MaKhoa' => 14, 'TenPhong' => 'Phòng VIP Ngoại 504',        'LoaiPhong' => 'VIP',         'GiaPhong' => 1500000, 'bhyt' => 0, 'beds' => 2],

                // Khu 6 — Tầng 6 — Khoa Sản - Phụ khoa (#13)
                ['MaKhu' => 6, 'MaKhoa' => 13, 'TenPhong' => 'Phòng Sản khoa 601',         'LoaiPhong' => 'Tiêu chuẩn',  'GiaPhong' => 500000,  'bhyt' => 1, 'beds' => 4],
                ['MaKhu' => 6, 'MaKhoa' => 13, 'TenPhong' => 'Phòng Dịch vụ Sản 602',      'LoaiPhong' => 'Dịch vụ',     'GiaPhong' => 850000,  'bhyt' => 1, 'beds' => 3],
                ['MaKhu' => 6, 'MaKhoa' => 13, 'TenPhong' => 'Phòng VIP Sản 603',          'LoaiPhong' => 'VIP',         'GiaPhong' => 1800000, 'bhyt' => 0, 'beds' => 2],
            ];

            $bedIdsByZone = [];
            $bedMeta = [];
            foreach ($roomsSpec as $r) {
                $maPhong = DB::table('phongbenh')->insertGetId([
                    'MaKhu' => $r['MaKhu'],
                    'MaKhoa' => $r['MaKhoa'],
                    'TenPhong' => $r['TenPhong'],
                    'LoaiPhong' => $r['LoaiPhong'],
                    'GiaPhong' => $r['GiaPhong'],
                    'duoc_bhyt_chi_tra' => $r['bhyt'],
                ]);

                for ($i = 0; $i < $r['beds']; $i++) {
                    $bedId = DB::table('giuongbenh')->insertGetId([
                        'MaPhong' => $maPhong,
                        'TrangThai' => 'trong',
                    ]);
                    $bedIdsByZone[$r['MaKhu']][] = $bedId;
                    $bedMeta[$bedId] = ['MaPhong' => $maPhong, 'GiaPhong' => $r['GiaPhong']];
                }
            }

            // 5. Ánh xạ lại các hồ sơ nhapvien đang điều trị sang giường nội trú (Khu 2..6, để dành Khu 1 cho Cấp cứu/ICU)
            $inpatientPool = array_merge(
                $bedIdsByZone[2] ?? [],
                $bedIdsByZone[3] ?? [],
                $bedIdsByZone[4] ?? [],
                $bedIdsByZone[5] ?? [],
                $bedIdsByZone[6] ?? []
            );

            $usedBeds = [];
            $poolIdx = 0;
            foreach ($allNhapVien as $nv) {
                if ($nv->TrangThai === 'dang_dieu_tri') {
                    if (isset($inpatientPool[$poolIdx])) {
                        $assignedBed = $inpatientPool[$poolIdx++];
                        $usedBeds[] = $assignedBed;
                        DB::table('nhapvien')->where('MaNhapVien', $nv->MaNhapVien)->update(['MaGiuong' => $assignedBed]);
                        DB::table('giuongbenh')->where('MaGiuong', $assignedBed)->update(['TrangThai' => 'co_benh_nhan']);
                        DB::table('lich_su_chuyen_giuong')->insert([
                            'MaNhapVien' => $nv->MaNhapVien,
                            'MaGiuong' => $assignedBed,
                            'MaPhong' => $bedMeta[$assignedBed]['MaPhong'],
                            'don_gia_ngay' => $bedMeta[$assignedBed]['GiaPhong'],
                            'tu_luc' => $nv->NgayNhap ?? $now,
                            'den_luc' => null,
                            'ly_do' => 'Phân giường nội trú đồng bộ theo Khoa/Khu',
                            'chuyen_boi' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    } else {
                        $fallbackBed = $inpatientPool[0];
                        DB::table('nhapvien')->where('MaNhapVien', $nv->MaNhapVien)->update([
                            'MaGiuong' => $fallbackBed,
                            'TrangThai' => 'da_xuat_vien',
                        ]);
                    }
                } else {
                    DB::table('nhapvien')->where('MaNhapVien', $nv->MaNhapVien)->update([
                        'MaGiuong' => $inpatientPool[0],
                    ]);
                }
            }

            // 6. Đồng bộ giường cho các ca Cấp cứu đang xử lý (gán 3 ca Đỏ đầu tiên vào Phòng Cấp cứu 101 / ICU 102)
            DB::table('ho_so_cap_cuu')->update(['MaGiuong' => null]);
            $erBeds = $bedIdsByZone[1] ?? [];
            $activeRedEr = DB::table('ho_so_cap_cuu')
                ->where('ket_qua_dieu_tri', 'dang_cap_cuu')
                ->where('mau_triage', 'do')
                ->orderByDesc('thoi_diem_tiep_nhan')
                ->limit(3)
                ->get();

            foreach ($activeRedEr as $idx => $cc) {
                if (isset($erBeds[$idx])) {
                    $bedId = $erBeds[$idx];
                    $usedBeds[] = $bedId;
                    DB::table('ho_so_cap_cuu')->where('id', $cc->id)->update(['MaGiuong' => $bedId]);
                    DB::table('giuongbenh')->where('MaGiuong', $bedId)->update(['TrangThai' => 'co_benh_nhan']);
                }
            }

            // 7. Đặt 4 giường ở trạng thái chờ vệ sinh (bao_tri) trên các giường chưa có bệnh nhân
            $freeBeds = DB::table('giuongbenh')
                ->where('TrangThai', 'trong')
                ->orderByDesc('MaGiuong')
                ->limit(4)
                ->pluck('MaGiuong');

            if ($freeBeds->isNotEmpty()) {
                DB::table('giuongbenh')->whereIn('MaGiuong', $freeBeds)->update(['TrangThai' => 'bao_tri']);
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
}
