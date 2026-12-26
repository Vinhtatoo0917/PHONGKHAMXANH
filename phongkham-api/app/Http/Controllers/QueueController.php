<?php

namespace App\Http\Controllers;

use App\Models\LichKham;

use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QueueController extends Controller
{
    /**
     * Màn hình phòng chờ theo bác sĩ trong ngày (MediCore 6.3).
     * GET /hang-doi/bac-si/{maBacSi}
     */
    public function waitingRoom(Request $request, $maBacSi)
    {
        $ngay = $request->query('ngay', now()->toDateString());

        $bacSi = DB::table('bacsi')->where('MaBacSi', $maBacSi)->first();
        if (!$bacSi) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy bác sĩ'], 404);
        }

        $appointments = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->where('llv.MaBacSi', $maBacSi)
            ->whereBetween('llv.Ngay', [$ngay, $ngay])
            ->whereNotNull('lk.SoThuTu')
            ->whereNull('lk.deleted_at')
            ->whereIn('lk.TrangThai', ['pending', 'confirmed', 'examining', 'cho_ket_qua_xn', 'completed'])
            ->select(
                'lk.MaLichKham',
                'lk.SoThuTu',
                'lk.TrangThai',
                'lk.la_uu_tien',
                'lk.doi_tuong_uu_tien',
                'lk.den_tre',
                'lk.ThoiDiemCheckIn',
                'lk.bat_dau_kham_luc',
                'lk.hoan_thanh_luc',
                'pk.TenPhong',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
            )
            ->orderBy('lk.SoThuTu')
            ->get();

        // Tính thời gian khám trung bình hôm nay (mặc định 15 phút)
        $durations = $appointments
            ->filter(fn ($a) => $a->bat_dau_kham_luc && $a->hoan_thanh_luc)
            ->map(fn ($a) => max(1, Carbon::parse($a->bat_dau_kham_luc)->diffInMinutes(Carbon::parse($a->hoan_thanh_luc))));
        $avgMinutes = $durations->isNotEmpty() ? (int) round($durations->avg()) : 15;

        $maskName = function (?string $fullName): string {
            $parts = preg_split('/\s+/u', trim((string) $fullName), -1, PREG_SPLIT_NO_EMPTY);
            if (!$parts) return 'Bệnh nhân';
            if (count($parts) === 1) return $parts[0];
            $last = array_pop($parts);
            $initials = array_map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)) . '.', $parts);
            return implode(' ', $initials) . ' ' . $last;
        };

        $dangKhamRaw = $appointments->firstWhere('TrangThai', 'examining');
        $dangKham = null;
        if ($dangKhamRaw) {
            $dangKham = (array) $dangKhamRaw;
            $dangKham['TenBenhNhan'] = $maskName($dangKhamRaw->TenBenhNhan ?? '');
            unset($dangKham['doi_tuong_uu_tien']);
        }
        $dangCho = $appointments->whereIn('TrangThai', ['pending', 'confirmed'])->values();

        $waitingWithEta = $dangCho->map(function ($item, $idx) use ($avgMinutes, $maskName) {
            $arr = (array) $item;
            $arr['TenBenhNhan'] = $maskName($item->TenBenhNhan ?? '');
            unset($arr['doi_tuong_uu_tien']);
            $arr['uoc_tinh_cho_phut'] = ($idx + 1) * $avgMinutes;
            return $arr;
        });

        return response()->json([
            'success' => true,
            'message' => 'Lấy trạng thái hàng đợi thành công',
            'data' => [
                'ngay' => $ngay,
                'bac_si' => [
                    'MaBacSi' => $bacSi->MaBacSi,
                    'TenBacSi' => trim(($bacSi->ho ?? '') . ' ' . ($bacSi->ten ?? '')),
                    'ChuyenKhoa' => $bacSi->ChuyenKhoa,
                ],
                'ten_phong' => ($dangKham['TenPhong'] ?? null) ?? ($dangCho->first()->TenPhong ?? null),
                'thoi_gian_kham_tb_phut' => $avgMinutes,
                'dang_kham' => $dangKham,
                'chuan_bi_vao' => $waitingWithEta->take(3)->values(),
                'danh_sach_cho' => $waitingWithEta,
                'tong_dang_cho' => $waitingWithEta->count(),
            ],
        ]);
    }

    /**
     * Bác sĩ gọi bệnh nhân tiếp theo theo tỉ lệ 1 ưu tiên : 2 thường (MediCore 6.4 & 6.6).
     * POST /bacsi/hang-doi/goi-tiep-theo
     */
    public function callNext(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $maBacSi = DB::table('bacsi')
            ->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)
            ->value('MaBacSi');

        if (!$maBacSi && $request->filled('ma_bac_si') && strtolower((string) ($account->VaiTro ?? '')) === 'admin') {
            $maBacSi = (int) $request->input('ma_bac_si');
        }

        if (!$maBacSi) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy thông tin bác sĩ'], 401);
        }

        $ngay = $request->input('ngay', now()->toDateString());

        $next = DB::transaction(function () use ($maBacSi, $ngay) {
            $waiting = DB::table('lichkham as lk')
                ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->where('llv.MaBacSi', $maBacSi)
                ->whereBetween('llv.Ngay', [$ngay, $ngay])
                ->whereIn('lk.TrangThai', ['pending', 'confirmed'])
                ->whereNotNull('lk.SoThuTu')
                ->whereNull('lk.deleted_at')
                ->orderByRaw("CASE WHEN lk.ThoiDiemCheckIn IS NOT NULL THEN 0 WHEN lk.TrangThai = 'confirmed' THEN 1 ELSE 2 END ASC")
                ->orderBy('lk.SoThuTu')
                ->lockForUpdate()
                ->select('lk.*')
                ->get();

            if ($waiting->isEmpty()) {
                return null;
            }

            $priorityQueue = $waiting->where('la_uu_tien', 1)->values();
            $normalQueue = $waiting->where('la_uu_tien', '!=', 1)->values();

            // Kiểm tra 2 lượt gọi gần nhất hôm nay để đảm bảo tỉ lệ 1 ưu tiên : 2 thường
            $recentCalled = DB::table('lichkham as lk')
                ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->where('llv.MaBacSi', $maBacSi)
                ->whereDate('llv.Ngay', $ngay)
                ->whereNotNull('lk.bat_dau_kham_luc')
                ->whereNull('lk.deleted_at')
                ->orderByDesc('lk.bat_dau_kham_luc')
                ->limit(2)
                ->pluck('lk.la_uu_tien');

            $shouldPickPriority = false;
            if ($priorityQueue->isNotEmpty()) {
                if ($normalQueue->isEmpty()) {
                    $shouldPickPriority = true;
                } elseif ($recentCalled->isEmpty()) {
                    $shouldPickPriority = true;
                } else {
                    // Nếu 2 lượt gần nhất đều là thường -> tới lượt ưu tiên
                    $recentAllNormal = $recentCalled->count() >= 2 && $recentCalled->every(fn ($v) => (int) $v === 0);
                    $shouldPickPriority = $recentAllNormal;
                }
            }

            $selected = $shouldPickPriority ? $priorityQueue->first() : ($normalQueue->first() ?? $priorityQueue->first());

            $callUpdate = [
                'TrangThai' => 'examining',
                'bat_dau_kham_luc' => now(),
            ];
            if (empty($selected->ThoiDiemCheckIn)) {
                $callUpdate['ThoiDiemCheckIn'] = now();
            }
            DB::table('lichkham')
                ->where('MaLichKham', $selected->MaLichKham)
                ->update($callUpdate);

            return DB::table('lichkham as lk')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
                ->where('lk.MaLichKham', $selected->MaLichKham)
                ->select(
                    'lk.*',
                    'pk.TenPhong',
                    DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
                )
                ->first();
        });

        if (!$next) {
            return response()->json([
                'success' => false,
                'message' => 'Không còn bệnh nhân nào đang chờ trong hàng đợi',
            ], 404);
        }

        AuditLogger::log('call_next', 'lichkham', $next->MaLichKham, ['TrangThai' => 'confirmed'], $next, $request);

        try {
            broadcast(new \App\Events\QueueUpdated((int) $maBacSi, $next));
        } catch (\Throwable $e) {
            // Không chặn luồng HTTP nếu chưa bật Reverb/WebSocket server
        }

        return response()->json([
            'success' => true,
            'message' => "Mời số {$next->SoThuTu} ({$next->TenBenhNhan}) vào phòng khám",
            'data' => $next,
        ]);
    }

    /**
     * Đánh dấu bệnh nhân vắng mặt khi gọi số không vào phòng.
     * POST /bacsi/hang-doi/{maLichKham}/vang-mat
     */
    public function markNoShow(Request $request, $maLichKham)
    {
        $lk = DB::table('lichkham')->where('MaLichKham', $maLichKham)->whereNull('deleted_at')->first();
        if (!$lk) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lượt khám'], 404);
        }

        DB::table('lichkham')->where('MaLichKham', $maLichKham)->update([
            'TrangThai' => 'vang_mat',
        ]);

        AuditLogger::log('queue_no_show', 'lichkham', $maLichKham, ['TrangThai' => $lk->TrangThai], ['TrangThai' => 'vang_mat'], $request);

        return response()->json(['success' => true, 'message' => "Đã đánh dấu số {$lk->SoThuTu} vắng mặt / qua lượt"]);
    }

    /**
     * Ghi nhận bệnh nhân đến trễ — xếp vào cuối hàng đợi của bác sĩ hôm nay (MediCore 6.5 Lựa chọn A).
     * POST /admin/lich-kham/{maLichKham}/den-tre
     */
    public function markLate(Request $request, $maLichKham)
    {
        $updated = DB::transaction(function () use ($maLichKham) {
            $lichKham = DB::table('lichkham')
                ->where('MaLichKham', $maLichKham)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if (!$lichKham || ($lichKham->SoThuTu === null && !$lichKham->ThoiDiemCheckIn)) {
                return null;
            }

            $llv = DB::table('lichlamviec')->where('MaLichLamViec', $lichKham->MaLichLamViec)->first();
            if (!$llv) {
                return null;
            }

            $newStt = LichKham::nextQueueNumber((int) $lichKham->MaLichLamViec);

            DB::table('lichkham')
                ->where('MaLichKham', $maLichKham)
                ->update([
                    'SoThuTu' => $newStt,
                    'den_tre' => true,
                    'TrangThai' => 'confirmed',
                ]);

            return DB::table('lichkham')->where('MaLichKham', $maLichKham)->first();
        });

        if (!$updated) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy lịch khám đã check-in để đánh dấu đến trễ',
            ], 404);
        }

        AuditLogger::log('mark_late', 'lichkham', $maLichKham, null, [
            'SoThuTu' => $updated->SoThuTu,
            'den_tre' => true,
        ], $request);

        return response()->json([
            'success' => true,
            'message' => "Đã xếp bệnh nhân đến trễ vào cuối hàng (STT mới: {$updated->SoThuTu})",
            'data' => $updated,
        ]);
    }
}
