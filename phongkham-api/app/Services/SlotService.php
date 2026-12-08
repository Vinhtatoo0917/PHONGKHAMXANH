<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SlotService
{
    /**
     * Giải phóng các slot dang_giu hết TTL và đánh dấu slot trong đã qua giờ thành da_qua (MediCore 17.1).
     */
    public static function cleanupExpiredSlots(): array
    {
        $now = now();

        $released = DB::table('slot_kham')
            ->where('trang_thai', 'dang_giu')
            ->whereNotNull('het_han_khoa')
            ->where('het_han_khoa', '<', $now)
            ->update([
                'trang_thai' => 'trong',
                'khoa_boi' => null,
                'het_han_khoa' => null,
                'updated_at' => $now,
            ]);

        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');

        $expired = DB::table('slot_kham as s')
            ->join('lichlamviec as llv', 's.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->where('s.trang_thai', 'trong')
            ->where(function ($q) use ($today, $currentTime) {
                $q->whereDate('llv.Ngay', '<', $today)
                    ->orWhere(function ($q2) use ($today, $currentTime) {
                        $q2->whereDate('llv.Ngay', '=', $today)
                            ->where('s.gio_bat_dau', '<', $currentTime);
                    });
            })
            ->update([
                's.trang_thai' => 'da_qua',
                's.updated_at' => $now,
            ]);

        $openedOnline = self::openCounterSlotsBeforeHours(2);

        return [
            'released_locks' => $released,
            'marked_passed' => $expired,
            'opened_counter_to_online' => $openedOnline,
        ];
    }

    /**
     * Tự mở slot quầy chưa đặt sang kênh online trước N giờ (MediCore 3.5).
     */
    public static function openCounterSlotsBeforeHours(int $hours = 2): int
    {
        $now = now();
        $threshold = $now->copy()->addHours($hours);
        $today = $now->toDateString();

        return DB::table('slot_kham as s')
            ->join('lichlamviec as llv', 's.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->where('s.kenh', 'quay')
            ->where('s.trang_thai', 'trong')
            ->whereDate('llv.Ngay', '=', $today)
            ->where('s.gio_bat_dau', '>=', $now->format('H:i:s'))
            ->where('s.gio_bat_dau', '<=', $threshold->format('H:i:s'))
            ->update([
                's.kenh' => 'online',
                's.mo_cho_online_luc' => $now,
                's.updated_at' => $now,
            ]);
    }

    /**
     * Sinh lịch làm việc & slot cho N tuần tới từ mau_lich_tuan, bỏ qua ngày nghỉ lễ (MediCore 3.4).
     */
    public static function generateWeeklyFromTemplates(int $weeks = 4): array
    {
        $templates = DB::table('mau_lich_tuan')->where('kich_hoat', 1)->get();
        $holidays = DB::table('ngay_nghi_le')->get()->keyBy('ngay');

        $schedulesCreated = 0;
        $slotsCreated = 0;
        $skippedHolidays = 0;

        $startDate = now()->startOfDay();
        $endDate = now()->addWeeks($weeks)->endOfDay();

        for ($d = $startDate->copy(); $d->lte($endDate); $d->addDay()) {
            $dateStr = $d->toDateString();
            $isoDay = (int) $d->dayOfWeekIso; // 1..7

            if ($holidays->has($dateStr) && !$holidays[$dateStr]->cho_phep_truc_le) {
                $skippedHolidays++;
                continue;
            }

            $laTrucLe = $holidays->has($dateStr) && $holidays[$dateStr]->cho_phep_truc_le;

            foreach ($templates->where('thu_trong_tuan', $isoDay) as $tpl) {
                $exists = DB::table('lichlamviec')
                    ->where('MaBacSi', $tpl->MaBacSi)
                    ->whereDate('Ngay', $dateStr)
                    ->where('MaCa', $tpl->MaCa)
                    ->first();

                if ($exists) {
                    $llvId = $exists->MaLichLamViec;
                } else {
                    $llvId = DB::table('lichlamviec')->insertGetId([
                        'MaBacSi' => $tpl->MaBacSi,
                        'Ngay' => $dateStr,
                        'MaCa' => $tpl->MaCa,
                        'MaPhong' => $tpl->MaPhong,
                        'trang_thai' => 'hoat_dong',
                        'quota_online' => $tpl->quota_online,
                        'quota_quay' => $tpl->quota_quay,
                        'la_truc_le' => $laTrucLe,
                    ]);
                    $schedulesCreated++;
                }

                $slotsCreated += self::generateForSchedule((int) $llvId, (int) $tpl->quota_online);
            }
        }

        return [
            'schedules_created' => $schedulesCreated,
            'slots_created' => $slotsCreated,
            'skipped_holidays' => $skippedHolidays,
        ];
    }

    /**
     * Sinh slot theo thời lượng khám của ca cho một lịch làm việc, tách quota online/quầy (MediCore 3.1 & 3.5).
     */
    public static function generateForSchedule(int $maLichLamViec, ?int $quotaOnline = null): int
    {
        $llv = DB::table('lichlamviec as llv')
            ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->where('llv.MaLichLamViec', $maLichLamViec)
            ->select(
                'llv.MaLichLamViec',
                'llv.Ngay',
                'llv.quota_online',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'ck.SoLuongToiDa',
                'ck.ThoiLuongKham'
            )
            ->first();

        if (!$llv) {
            return 0;
        }

        $start = Carbon::parse($llv->GioBatDau);
        $end = Carbon::parse($llv->GioKetThuc);
        $durationMinutes = max((int) ($llv->ThoiLuongKham ?? 15), 5);
        $maxSlots = max((int) ($llv->SoLuongToiDa ?? 12), 1);

        // Tính trước danh sách khung giờ thực tế trong ca để chia tỷ lệ online/quầy chính xác
        $windows = [];
        $cursor = $start->copy();
        while ($cursor->lt($end) && count($windows) < $maxSlots) {
            $slotEnd = $cursor->copy()->addMinutes($durationMinutes);
            if ($slotEnd->gt($end)) {
                break;
            }
            $windows[] = [$cursor->format('H:i:s'), $slotEnd->format('H:i:s')];
            $cursor->addMinutes($durationMinutes);
        }

        $totalWindows = count($windows);
        if ($totalWindows === 0) {
            return 0;
        }

        $effectiveQuota = $quotaOnline ?? ($llv->quota_online !== null ? (int) $llv->quota_online : null);
        if ($effectiveQuota !== null) {
            $onlineQuota = min(max($effectiveQuota, 0), $totalWindows);
        } else {
            $onlineQuota = (int) ceil($totalWindows * 0.7);
        }

        $created = 0;
        $now = now();

        foreach ($windows as $index => [$slotStartStr, $slotEndStr]) {
            $exists = DB::table('slot_kham')
                ->where('MaLichLamViec', $maLichLamViec)
                ->where('gio_bat_dau', $slotStartStr)
                ->exists();

            if (!$exists) {
                DB::table('slot_kham')->insert([
                    'MaLichLamViec' => $maLichLamViec,
                    'gio_bat_dau' => $slotStartStr,
                    'gio_ket_thuc' => $slotEndStr,
                    'kenh' => $index < $onlineQuota ? 'online' : 'quay',
                    'trang_thai' => 'trong',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $created++;
            }
        }

        return $created;
    }
}
