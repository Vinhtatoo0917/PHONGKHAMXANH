<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class StatisticsController
{
    public function overview(Request $request)
    {
        $from = $request->query('from', Carbon::now()->startOfMonth()->toDateString());
        $to   = $request->query('to',   Carbon::today()->toDateString());

        $cacheKey = 'admin_statistics_v1_' . md5($from . '|' . $to);
        $payload = Cache::remember($cacheKey, 20, function () use ($from, $to) {
        // ── Theo trạng thái + Tổng lịch khám (gộp 2 truy vấn thành 1) ──
        $byStatus = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->whereBetween('llv.Ngay', [$from, $to])
            ->select('lk.TrangThai', DB::raw('COUNT(*) as total'))
            ->groupBy('lk.TrangThai')
            ->get()
            ->keyBy('TrangThai');

        $totalAppointments = (int) $byStatus->sum('total');

        // ── Doanh thu (gộp 4 truy vấn hoadon thành 1 truy vấn GROUP BY) ─
        $fromStart = $from . ' 00:00:00';
        $toEnd = $to . ' 23:59:59';

        $invoiceSummary = DB::table('hoadon')
            ->whereBetween('NgayTao', [$fromStart, $toEnd])
            ->whereIn('TrangThai', ['paid', 'pending'])
            ->select(
                'TrangThai',
                DB::raw('COUNT(*) as cnt'),
                DB::raw('COALESCE(SUM(SoTienPhaiTra), 0) as total')
            )
            ->groupBy('TrangThai')
            ->get()
            ->keyBy('TrangThai');

        $revenue        = (float) ($invoiceSummary['paid']->total ?? 0);
        $pendingRevenue = (float) ($invoiceSummary['pending']->total ?? 0);
        $paidCount      = (int) ($invoiceSummary['paid']->cnt ?? 0);
        $pendingCount   = (int) ($invoiceSummary['pending']->cnt ?? 0);

        // ── Bệnh nhân mới (đăng ký trong khoảng) ────────────────────
        $newPatients = DB::table('taikhoan')
            ->where('VaiTro', 'benhnhan')
            ->whereBetween('ngaytao', [$fromStart, $toEnd])
            ->count();

        $totalPatients = DB::table('benhnhan')->count();

        // ── Bác sĩ trực (có lịch làm việc) ──────────────────────────
        $activeDoctors = DB::table('lichlamviec')
            ->whereBetween('Ngay', [$from, $to])
            ->distinct('MaBacSi')
            ->count('MaBacSi');

        // ── Doanh thu 7 ngày gần nhất (gộp 7 truy vấn thành 1 truy vấn) ─
        $sevenStart = Carbon::today()->subDays(6)->toDateString() . ' 00:00:00';
        $sevenEnd   = Carbon::today()->toDateString() . ' 23:59:59';
        $dailyMap = DB::table('hoadon')
            ->whereBetween('NgayTao', [$sevenStart, $sevenEnd])
            ->where('TrangThai', 'paid')
            ->select(DB::raw('DATE(NgayTao) as d'), DB::raw('COALESCE(SUM(SoTienPhaiTra), 0) as total'))
            ->groupBy(DB::raw('DATE(NgayTao)'))
            ->pluck('total', 'd');

        $revenueByDay = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i)->toDateString();
            $revenueByDay[] = ['date' => $date, 'revenue' => (float) ($dailyMap[$date] ?? 0)];
        }

        // ── Top 5 bác sĩ nhiều lịch khám nhất ───────────────────────
        $topDoctors = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->whereBetween('llv.Ngay', [$from, $to])
            ->select(
                DB::raw("CONCAT(bs.ho, ' ', bs.ten) as tenBacSi"),
                'bs.ChuyenKhoa',
                DB::raw('COUNT(*) as soLichKham')
            )
            ->groupBy('llv.MaBacSi', 'bs.ho', 'bs.ten', 'bs.ChuyenKhoa')
            ->orderByDesc('soLichKham')
            ->limit(5)
            ->get();

        // ── Bệnh nhân theo giới tính ─────────────────────────────────
        $genderStats = DB::table('benhnhan')
            ->select('gioitinh', DB::raw('COUNT(*) as total'))
            ->groupBy('gioitinh')
            ->get()
            ->keyBy('gioitinh');

        // ── Lịch khám theo chuyên khoa ───────────────────────────────
        $bySpecialty = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->whereBetween('llv.Ngay', [$from, $to])
            ->select('bs.ChuyenKhoa', DB::raw('COUNT(*) as total'))
            ->groupBy('bs.ChuyenKhoa')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        return [
            'period' => ['from' => $from, 'to' => $to],
            'overview' => [
                'totalAppointments' => (int)$totalAppointments,
                'revenue'           => (float)$revenue,
                'pendingRevenue'    => (float)$pendingRevenue,
                'paidCount'         => (int)$paidCount,
                'pendingCount'      => (int)$pendingCount,
                'newPatients'       => (int)$newPatients,
                'totalPatients'     => (int)$totalPatients,
                'activeDoctors'     => (int)$activeDoctors,
            ],
            'appointmentsByStatus' => [
                'completed' => (int)($byStatus['completed']->total ?? 0),
                'confirmed' => (int)($byStatus['confirmed']->total ?? 0),
                'pending'   => (int)($byStatus['pending']->total   ?? 0),
                'cancelled' => (int)($byStatus['cancelled']->total ?? 0),
                'checked_in'=> (int)($byStatus['checked_in']->total?? 0),
            ],
            'revenueByDay' => $revenueByDay,
            'topDoctors'   => $topDoctors->map(fn ($r) => (array) $r)->all(),
            'bySpecialty'  => $bySpecialty->map(fn ($r) => (array) $r)->all(),
            'genderStats'  => [
                'nam'  => (int)($genderStats['Nam']->total  ?? $genderStats['nam']->total  ?? 0),
                'nu'   => (int)($genderStats['Nữ']->total   ?? $genderStats['nu']->total   ?? 0),
                'other'=> (int)($genderStats['other']->total ?? 0),
            ],
        ];
        });

        return response()->json([
            'success' => true,
            'data' => $payload,
        ]);
    }
}
