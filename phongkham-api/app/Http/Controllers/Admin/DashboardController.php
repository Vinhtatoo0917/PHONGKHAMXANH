<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController
{
    public function dashboardStats(Request $request)
    {
        $rawDate = trim((string) $request->query('date', ''));
        $dateStr = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) ? $rawDate : today()->toDateString();

        $data = Cache::remember("admin_dashboard_stats_v1_{$dateStr}", 15, function () use ($dateStr) {
            $dayStart = $dateStr . ' 00:00:00';
            $dayEnd = $dateStr . ' 23:59:59';

            // Lịch khám hôm nay (join lichlamviec vì Ngay nằm ở lichlamviec)
            $lichKham = DB::table('lichkham as lk')
                ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->whereBetween('llv.Ngay', [$dateStr, $dateStr])
                ->whereNull('lk.deleted_at')
                ->count();

            // Doanh thu đã thanh toán hôm nay (sargable whereBetween tận dụng index NgayTao)
            $revenue = DB::table('hoadon')
                ->whereBetween('NgayTao', [$dayStart, $dayEnd])
                ->where('TrangThai', 'paid')
                ->whereNull('deleted_at')
                ->sum('SoTienPhaiTra') ?? 0;

            // Bác sĩ trực hôm nay (count distinct doctors)
            $bacSiTruc = DB::table('lichlamviec')
                ->whereBetween('Ngay', [$dateStr, $dateStr])
                ->distinct('MaBacSi')
                ->count('MaBacSi');

            $totalPatients = DB::table('benhnhan')->whereNull('deleted_at')->count();
            $totalDoctors = DB::table('bacsi')->count();

            return [
                'lichKham' => (int) $lichKham,
                'revenue' => (float) $revenue,
                'bacSiTruc' => (int) $bacSiTruc,
                'total_patients' => (int) $totalPatients,
                'total_doctors' => (int) $totalDoctors,
                'today_appointments' => (int) $lichKham,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function doctorSchedules(Request $request)
    {
        $date = $request->query('date') ?? today()->toDateString();
        $date = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();

        $schedules = DB::table('lichlamviec')
            ->whereDate('Ngay', $date)
            ->select('MaBacSi', 'Ngay', 'MaCa')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $schedules->count() > 0 ? $schedules : []
        ]);
    }
}
