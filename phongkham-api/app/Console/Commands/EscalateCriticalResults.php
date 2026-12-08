<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EscalateCriticalResults extends Command
{
    protected $signature = 'critical:escalate';
    protected $description = 'Tự động cảnh báo lên Trưởng khoa nếu kết quả Critical Value quá 30 phút chưa được bác sĩ ACK (MediCore 8.5)';

    public function handle(): int
    {
        $cutoff = now()->subMinutes(30);

        $overdue = DB::table('chitietphieuchidinh as ct')
            ->join('phieuchidinh as p', 'ct.MaPhieu', '=', 'p.MaPhieu')
            ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->where('ct.la_gia_tri_nguy_hiem', 1)
            ->where('ct.da_escalate_truong_khoa', 0)
            ->whereNull('p.bs_da_nhan_luc')
            ->whereNotNull('ct.NgayCoKetQua')
            ->where('ct.NgayCoKetQua', '<=', $cutoff)
            ->select(
                'ct.MaChiTietPhieu',
                'p.MaPhieu',
                'bs.MaKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'ct.ChiSo'
            )
            ->get();

        $escalated = 0;
        $now = now();

        foreach ($overdue as $item) {
            DB::table('chitietphieuchidinh')
                ->where('MaChiTietPhieu', $item->MaChiTietPhieu)
                ->update([
                    'da_escalate_truong_khoa' => 1,
                    'escalate_luc' => $now,
                ]);

            $chiefs = DB::table('bacsi')
                ->where('la_truong_khoa', 1)
                ->when($item->MaKhoa, fn ($q) => $q->where('MaKhoa', $item->MaKhoa))
                ->pluck('MaTaiKhoan')
                ->filter();

            if ($chiefs->isEmpty()) {
                $chiefs = DB::table('bacsi')->where('la_truong_khoa', 1)->pluck('MaTaiKhoan')->filter();
            }

            foreach ($chiefs as $maTaiKhoan) {
                \App\Services\NotificationService::send(
                    (int) $maTaiKhoan,
                    'ket_qua_nguy_hiem',
                    'KHẨN: Critical Value quá 30 phút chưa ACK',
                    "Bệnh nhân {$item->TenBenhNhan} (Phiếu #{$item->MaPhieu}, chỉ số {$item->ChiSo}) quá 30 phút chưa được bác sĩ xác nhận.",
                    true,
                    'app'
                );
            }

            $escalated++;
        }

        $this->info("Escalated {$escalated} overdue critical result(s).");
        return self::SUCCESS;
    }
}
