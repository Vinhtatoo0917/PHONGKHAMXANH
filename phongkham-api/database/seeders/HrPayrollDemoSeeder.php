<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HrPayrollDemoSeeder extends Seeder
{
    public function run(): void
    {
        $staffRoles = ['bacsi', 'yta', 'checkin', 'thungan', 'duocsi', 'ktv_xn', 'ktv_cdha', 'admin'];
        $staff = DB::table('taikhoan')->whereIn('VaiTro', $staffRoles)->get();

        $hospLat = 10.9805;
        $hospLng = 106.6745;
        $today = today()->toDateString();

        foreach ($staff as $idx => $s) {
            // 1. Seed salary & KPI config
            $isDoc = $s->VaiTro === 'bacsi';
            DB::table('cau_hinh_luong_nhan_vien')->updateOrInsert(
                ['MaTaiKhoan' => $s->MaTaiKhoan],
                [
                    'luong_co_ban' => $isDoc ? 18500000 : ($s->VaiTro === 'admin' ? 16000000 : 10500000),
                    'phu_cap_chuc_vu' => $isDoc ? 1500000 : 500000,
                    'phu_cap_truc_dem' => $isDoc ? 350000 : 250000,
                    'phu_cap_truc_le' => $isDoc ? 700000 : 500000,
                    'don_gia_ca_kham' => $isDoc ? 40000 : 0,
                    'don_gia_chi_dinh_cls' => $isDoc ? 15000 : 0,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            // 2. Seed 5 days of attendance including today
            for ($d = 0; $d < 5; $d++) {
                $date = today()->subDays($d)->toDateString();
                $isLate = ($d === 1 && $idx % 3 === 0);
                $loaiCa = $isDoc ? 'kham' : 'hanh_chinh';
                $checkIn = $date . ($isLate ? ' 08:25:00' : ' 07:50:00');
                $checkOut = $d === 0 ? null : ($date . ' 17:05:00');
                $status = $d === 0 ? ($isLate ? 'di_muon' : 'dung_gio') : ($isLate ? 'di_muon' : 'hoan_thanh');

                DB::table('cham_cong_nhan_vien')->updateOrInsert(
                    ['MaTaiKhoan' => $s->MaTaiKhoan, 'ngay' => $date, 'loai_ca' => $loaiCa],
                    [
                        'gio_checkin' => $checkIn,
                        'gio_checkout' => $checkOut,
                        'vi_do' => $hospLat + ($idx * 0.0001),
                        'kinh_do' => $hospLng + ($idx * 0.0001),
                        'khoang_cach_m' => round(15 + ($idx * 12.5), 1),
                        'trong_pham_vi' => true,
                        'trang_thai' => $status,
                        'ghi_chu' => 'Chấm công mẫu tại ĐH Thủ Dầu Một',
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }
}
