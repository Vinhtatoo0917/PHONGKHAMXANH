<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NurseZoneAssignmentSeeder extends Seeder
{
    public function run(): void
    {
        $map = [
            6 => ['Nguyễn Thị Hồng Hạnh', 2, 2],
            43 => ['Trần Thị Lan Anh', 1, 18],
            44 => ['Lê Minh Châu', 1, 18],
            45 => ['Phạm Thu Hà', 1, 18],
            46 => ['Võ Thị Kim Ngân', 2, 2],
            47 => ['Đặng Thị Ngọc Mai', 2, 2],
            48 => ['Hoàng Thị Bích Ngọc', 3, 3],
            49 => ['Bùi Thị Thanh Tâm', 3, 3],
            50 => ['Đỗ Thị Mỹ Duyên', 4, 4],
            51 => ['Ngô Thị Phương Linh', 4, 4],
            52 => ['Dương Thị Quỳnh Như', 5, 14],
            53 => ['Hồ Thị Bảo Trân', 5, 14],
            54 => ['Phan Thị Thảo Vy', 5, 14],
            55 => ['Huỳnh Thị Minh Thư', 6, 13],
            56 => ['Vũ Thị Ngọc Ánh', 6, 13],
        ];

        foreach ($map as $id => [$name, $maKhu, $maKhoa]) {
            DB::table('taikhoan')->where('MaTaiKhoan', $id)->update([
                'ho_ten' => $name,
                'MaKhu' => $maKhu,
                'MaKhoa' => $maKhoa,
            ]);
        }

        // Also create a couple of upcoming duty shifts for Khu B nurses (including yta@gmail.com #6)
        $today = today();
        $nurseShifts = [
            [6, 2, $today->copy()->toDateString(), 1, 'thuong'],
            [46, 2, $today->copy()->toDateString(), 2, 'thuong'],
            [47, 2, $today->copy()->toDateString(), 4, 'thuong'],
            [6, 2, $today->copy()->addDay()->toDateString(), 2, 'thuong'],
            [46, 2, $today->copy()->addDay()->toDateString(), 1, 'thuong'],
        ];
        foreach ($nurseShifts as [$accId, $khoaId, $ngay, $maCa, $loai]) {
            DB::table('phan_cong_truc')->updateOrInsert(
                ['MaTaiKhoan' => $accId, 'ngay' => $ngay, 'MaCa' => $maCa],
                [
                    'MaKhoa' => $khoaId,
                    'loai_truc' => $loai,
                    'da_xac_nhan' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
