<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AppointmentOverdueService
{
    /**
     * Đồng bộ lịch khám đã quá giờ nhưng bệnh nhân chưa đến (chưa check-in, chưa đo sinh hiệu, chưa vào khám).
     * Dùng cache lock 45 giây để gọi an toàn từ nhiều màn hình (Lễ tân, Bác sĩ, Thu ngân, Admin) mà không nặng DB.
     */
    public static function syncIfDue(bool $force = false): int
    {
        if (!$force && !Cache::add('medicore_overdue_appt_sync_v1', 1, 45)) {
            return 0;
        }

        try {
            $today = now()->toDateString();
            $candidates = DB::table('lichkham as lk')
                ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->whereNull('lk.deleted_at')
                ->whereNull('lk.ThoiDiemCheckIn')
                ->whereIn('lk.TrangThai', ['pending', 'confirmed'])
                ->whereDate('llv.Ngay', '<=', $today)
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('sinh_hieu as sh')
                        ->whereColumn('sh.MaLichKham', 'lk.MaLichKham');
                })
                ->select(
                    'lk.MaLichKham',
                    'lk.TrangThai',
                    'lk.tien_coc',
                    'lk.trang_thai_coc',
                    'llv.Ngay',
                    'ck.GioKetThuc',
                    'bn.MaTaiKhoan'
                )
                ->limit(150)
                ->get();

            if ($candidates->isEmpty()) {
                return 0;
            }

            $lkIds = $candidates->pluck('MaLichKham')->all();
            $slots = DB::table('slot_kham')
                ->whereIn('MaLichKham', $lkIds)
                ->pluck('gio_ket_thuc', 'MaLichKham');

            $now = now();
            $updatedCount = 0;

            foreach ($candidates as $row) {
                $ngay = substr((string) $row->Ngay, 0, 10);
                $endTime = $slots[$row->MaLichKham] ?? ($row->GioKetThuc ?: '23:59:59');
                try {
                    $endAt = Carbon::parse($ngay . ' ' . $endTime);
                } catch (\Throwable $e) {
                    continue;
                }

                if (!$now->greaterThan($endAt)) {
                    continue;
                }

                $tienCoc = (float) ($row->tien_coc ?? 0);
                $hadPaidDeposit = $tienCoc > 0 && in_array($row->trang_thai_coc, ['da_coc', 'da_thu'], true);

                $updateFields = ['TrangThai' => 'no-show'];
                if ($hadPaidDeposit) {
                    $updateFields['trang_thai_coc'] = 'mat_coc';
                }

                $affected = DB::table('lichkham')
                    ->where('MaLichKham', $row->MaLichKham)
                    ->whereNull('ThoiDiemCheckIn')
                    ->whereIn('TrangThai', ['pending', 'confirmed'])
                    ->update($updateFields);

                if ($affected > 0) {
                    $updatedCount++;

                    if ($hadPaidDeposit) {
                        AuditLogger::log('auto_overdue_forfeit', 'lichkham', $row->MaLichKham, [
                            'TrangThai' => $row->TrangThai,
                            'trang_thai_coc' => $row->trang_thai_coc,
                        ], $updateFields);

                        if (!empty($row->MaTaiKhoan)) {
                            $gioLabel = substr((string) $endTime, 0, 5);
                            NotificationService::send(
                                (int) $row->MaTaiKhoan,
                                'thong_bao_chung',
                                'Trễ giờ khám & mất tiền cọc - #' . $row->MaLichKham,
                                "Lịch khám #{$row->MaLichKham} ngày {$ngay} (kết thúc {$gioLabel}) đã quá giờ khám nhưng bạn chưa đến. Tiền cọc "
                                    . number_format($tienCoc, 0, ',', '.') . ' đ bị mất theo chính sách bệnh viện.',
                                true
                            );
                        }
                    }
                }
            }

            // Pass 2: Đóng triệt để các lịch khám của NGÀY CŨ (Ngay < hôm nay) còn treo ở trạng thái đang xử lý
            $stalePast = DB::table('lichkham as lk')
                ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->whereNull('lk.deleted_at')
                ->whereDate('llv.Ngay', '<', $today)
                ->whereIn('lk.TrangThai', ['pending', 'confirmed', 'checked_in', 'examining', 'cho_ket_qua_xn'])
                ->select('lk.MaLichKham', 'lk.TrangThai', 'lk.ThoiDiemCheckIn', 'llv.Ngay')
                ->limit(200)
                ->get();

            if ($stalePast->isNotEmpty()) {
                $staleIds = $stalePast->pluck('MaLichKham')->all();
                $hasConclusion = DB::table('ketluankham')
                    ->whereIn('MaLichKham', $staleIds)
                    ->whereNull('deleted_at')
                    ->pluck('MaLichKham')
                    ->flip();

                foreach ($stalePast as $sp) {
                    $wasExamined = isset($hasConclusion[$sp->MaLichKham])
                        || in_array($sp->TrangThai, ['examining', 'cho_ket_qua_xn'], true);
                    $newStatus = $wasExamined ? 'completed' : 'no-show';
                    $affectedPast = DB::table('lichkham')
                        ->where('MaLichKham', $sp->MaLichKham)
                        ->whereIn('TrangThai', ['pending', 'confirmed', 'checked_in', 'examining', 'cho_ket_qua_xn'])
                        ->update(['TrangThai' => $newStatus]);
                    if ($affectedPast > 0) {
                        $updatedCount++;
                    }
                }
            }

            return $updatedCount;
        } catch (\Throwable $e) {
            Log::warning('AppointmentOverdueService::syncIfDue error', ['error' => $e->getMessage()]);
            return 0;
        }
    }
}
