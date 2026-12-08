<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController
{
    public function dashboardStats(Request $request)
    {
        $date = $request->query('date') ?? today()->toDateString();
        $date = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();

        // Lịch khám hôm nay (join lichlamviec vì Ngay nằm ở lichlamviec)
        $lichKham = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->whereDate('llv.Ngay', $date)
            ->whereNull('lk.deleted_at')
            ->count();

        // Tiền được thêm vào hôm nay (từ hóa đơn, cột NgayTao)
        $revenue = DB::table('hoadon')
            ->whereDate('NgayTao', $date)
            ->whereNull('deleted_at')
            ->sum('TongTien') ?? 0;

        // Bác sĩ trực hôm nay (count distinct doctors)
        $bacSiTruc = DB::table('lichlamviec')
            ->whereDate('Ngay', $date)
            ->distinct('MaBacSi')
            ->count('MaBacSi');

        $totalPatients = DB::table('benhnhan')->whereNull('deleted_at')->count();
        $totalDoctors = DB::table('bacsi')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'lichKham' => (int) $lichKham,
                'revenue' => (float) $revenue,
                'bacSiTruc' => (int) $bacSiTruc,
                'total_patients' => (int) $totalPatients,
                'total_doctors' => (int) $totalDoctors,
                'today_appointments' => (int) $lichKham,
            ]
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
