<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // 1. Nạp các cặp tương tác thuốc phổ biến (theo Dược thư Quốc gia)
        $interactions = [
            ['thuoc_a_id' => 8, 'thuoc_b_id' => 9, 'muc_do' => 'nghiem_trong', 'mo_ta' => 'Aspirin + Ibuprofen: Giảm tác dụng chống kết tập tiểu cầu và tăng nguy cơ xuất huyết tiêu hóa.'],
            ['thuoc_a_id' => 9, 'thuoc_b_id' => 10, 'muc_do' => 'nghiem_trong', 'mo_ta' => 'Ibuprofen + Diclofenac: Trùng nhóm NSAID, tăng nguy cơ loét dạ dày và suy thận cấp.'],
            ['thuoc_a_id' => 13, 'thuoc_b_id' => 14, 'muc_do' => 'nghiem_trong', 'mo_ta' => 'Tramadol + Morphine: Hiệp đồng ức chế hô hấp và thần kinh trung ương.'],
            ['thuoc_a_id' => 1, 'thuoc_b_id' => 7, 'muc_do' => 'trung_binh', 'mo_ta' => 'Paracetamol + Panadol Extra: Trùng hoạt chất Paracetamol, nguy cơ quá liều độc gan.'],
            ['thuoc_a_id' => 11, 'thuoc_b_id' => 8, 'muc_do' => 'trung_binh', 'mo_ta' => 'Meloxicam + Aspirin: Tăng nguy cơ kích ứng và xuất huyết đường tiêu hóa.'],
        ];

        foreach ($interactions as $row) {
            $exists = DB::table('tuong_tac_thuoc')
                ->where(function ($q) use ($row) {
                    $q->where('thuoc_a_id', $row['thuoc_a_id'])->where('thuoc_b_id', $row['thuoc_b_id']);
                })
                ->orWhere(function ($q) use ($row) {
                    $q->where('thuoc_a_id', $row['thuoc_b_id'])->where('thuoc_b_id', $row['thuoc_a_id']);
                })
                ->exists();

            if (!$exists) {
                DB::table('tuong_tac_thuoc')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        // 2. Nạp danh mục ngày nghỉ lễ Việt Nam (2026 - 2027)
        $holidays = [
            ['ngay' => '2026-01-01', 'ten_ngay_le' => 'Tết Dương lịch 2026', 'cho_phep_truc_le' => false],
            ['ngay' => '2026-04-30', 'ten_ngay_le' => 'Ngày Giải phóng miền Nam 30/4', 'cho_phep_truc_le' => false],
            ['ngay' => '2026-05-01', 'ten_ngay_le' => 'Ngày Quốc tế Lao động 1/5', 'cho_phep_truc_le' => false],
            ['ngay' => '2026-09-02', 'ten_ngay_le' => 'Ngày Quốc khánh 2/9', 'cho_phep_truc_le' => false],
            ['ngay' => '2027-01-01', 'ten_ngay_le' => 'Tết Dương lịch 2027', 'cho_phep_truc_le' => false],
            ['ngay' => '2027-04-30', 'ten_ngay_le' => 'Ngày Giải phóng miền Nam 30/4/2027', 'cho_phep_truc_le' => false],
            ['ngay' => '2027-05-01', 'ten_ngay_le' => 'Ngày Quốc tế Lao động 1/5/2027', 'cho_phep_truc_le' => false],
            ['ngay' => '2027-09-02', 'ten_ngay_le' => 'Ngày Quốc khánh 2/9/2027', 'cho_phep_truc_le' => false],
        ];

        foreach ($holidays as $h) {
            DB::table('ngay_nghi_le')->updateOrInsert(
                ['ngay' => $h['ngay']],
                array_merge($h, ['created_at' => $now, 'updated_at' => $now])
            );
        }
    }

    public function down(): void
    {
        // Giữ nguyên dữ liệu danh mục khi rollback nhẹ
    }
};
