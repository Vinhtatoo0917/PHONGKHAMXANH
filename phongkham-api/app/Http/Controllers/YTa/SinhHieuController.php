<?php

namespace App\Http\Controllers\YTa;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SinhHieuController extends Controller
{
    /**
     * Danh sách bệnh nhân đã check-in hôm nay chờ / đã đo sinh hiệu (MediCore 7.1).
     * GET /yta/danh-sach-cho
     */
    public function waitingList(Request $request)
    {
        $ngay = $request->query('ngay', now()->toDateString());

        $rows = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->leftJoin('sinh_hieu as sh', 'lk.MaLichKham', '=', 'sh.MaLichKham')
            ->where('llv.Ngay', $ngay)
            ->whereNotNull('lk.SoThuTu')
            ->whereNotIn('lk.TrangThai', ['cancelled', 'rejected', 'no-show', 'huy'])
            ->whereNull('lk.deleted_at')
            ->select(
                'lk.MaLichKham',
                'lk.SoThuTu',
                'lk.TrangThai',
                'lk.ThoiDiemCheckIn',
                'lk.la_uu_tien',
                'lk.doi_tuong_uu_tien',
                'lk.ly_do_kham as ly_do_dat_lich',
                'bn.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.BHYT',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as sdt"),
                'skb.ma_so_kham',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                'skb.tien_su_benh',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa',
                'k.TenKhoa',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'pk.TenPhong',
                'sh.id as sinh_hieu_id',
                'sh.nhiet_do',
                'sh.huyet_ap_tam_thu',
                'sh.huyet_ap_tam_truong',
                'sh.nhip_tim',
                'sh.nhip_tho',
                'sh.spo2',
                'sh.can_nang',
                'sh.chieu_cao',
                'sh.bmi',
                'sh.diem_dau',
                'sh.di_ung',
                'sh.ly_do_kham',
                'sh.ghi_chu',
                'sh.thoi_diem_do'
            )
            ->orderByRaw('CASE WHEN sh.id IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('lk.la_uu_tien')
            ->orderByRaw('lk.SoThuTu IS NULL, lk.SoThuTu ASC')
            ->get()
            ->map(function ($r) {
                $r->canh_bao_bat_thuong = (
                    ($r->spo2 && (int) $r->spo2 < 94)
                    || ($r->nhiet_do && (float) $r->nhiet_do >= 38.0)
                    || ($r->huyet_ap_tam_thu && ((int) $r->huyet_ap_tam_thu >= 140 || (int) $r->huyet_ap_tam_thu < 90))
                    || ($r->nhip_tim && ((int) $r->nhip_tim > 110 || (int) $r->nhip_tim < 50))
                );
                return $r;
            });

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách chờ đo sinh hiệu thành công',
            'ngay' => $ngay,
            'data' => $rows,
        ]);
    }

    /**
     * Y tá nhập / cập nhật dấu hiệu sinh tồn (MediCore 7.1).
     * POST /yta/sinh-hieu
     */
    public function upsert(Request $request)
    {
        $validated = $request->validate([
            'MaLichKham' => 'required|integer|exists:lichkham,MaLichKham',
            'nhiet_do' => 'nullable|numeric|min:30|max:45',
            'huyet_ap_tam_thu' => 'nullable|integer|min:40|max:300',
            'huyet_ap_tam_truong' => 'nullable|integer|min:20|max:200',
            'nhip_tim' => 'nullable|integer|min:20|max:250',
            'nhip_tho' => 'nullable|integer|min:5|max:80',
            'spo2' => 'nullable|integer|min:50|max:100',
            'can_nang' => 'nullable|numeric|min:1|max:350',
            'chieu_cao' => 'nullable|numeric|min:30|max:250',
            'diem_dau' => 'nullable|integer|min:0|max:10',
            'di_ung' => 'nullable|string|max:1000',
            'ly_do_kham' => 'nullable|string|max:1000',
            'ghi_chu' => 'nullable|string|max:1000',
        ], [
            'nhiet_do.min' => 'Nhiệt độ phải từ 30 đến 45 °C.',
            'nhiet_do.max' => 'Nhiệt độ phải từ 30 đến 45 °C.',
            'huyet_ap_tam_thu.min' => 'Huyết áp tâm thu phải từ 40 đến 300 mmHg.',
            'huyet_ap_tam_thu.max' => 'Huyết áp tâm thu phải từ 40 đến 300 mmHg.',
            'huyet_ap_tam_truong.min' => 'Huyết áp tâm trương phải từ 20 đến 200 mmHg.',
            'huyet_ap_tam_truong.max' => 'Huyết áp tâm trương phải từ 20 đến 200 mmHg.',
            'nhip_tim.min' => 'Mạch / Nhịp tim phải từ 20 đến 250 lần/phút.',
            'nhip_tim.max' => 'Mạch / Nhịp tim phải từ 20 đến 250 lần/phút.',
            'nhip_tho.min' => 'Nhịp thở phải từ 5 đến 80 lần/phút.',
            'nhip_tho.max' => 'Nhịp thở phải từ 5 đến 80 lần/phút.',
            'spo2.min' => 'SpO2 phải từ 50 đến 100%.',
            'spo2.max' => 'SpO2 phải từ 50 đến 100%.',
            'can_nang.min' => 'Cân nặng phải từ 1 đến 350 kg.',
            'can_nang.max' => 'Cân nặng phải từ 1 đến 350 kg.',
            'chieu_cao.min' => 'Chiều cao phải từ 30 đến 250 cm.',
            'chieu_cao.max' => 'Chiều cao phải từ 30 đến 250 cm.',
        ]);

        $account = $request->attributes->get('auth_account');

        $bmi = null;
        if (!empty($validated['can_nang']) && !empty($validated['chieu_cao']) && (float) $validated['chieu_cao'] > 0) {
            $heightM = ((float) $validated['chieu_cao']) / 100.0;
            $bmi = round(((float) $validated['can_nang']) / ($heightM * $heightM), 1);
        }

        $payload = [
            'ma_tai_khoan_yta' => $account->MaTaiKhoan ?? null,
            'nhiet_do' => $validated['nhiet_do'] ?? null,
            'huyet_ap_tam_thu' => $validated['huyet_ap_tam_thu'] ?? null,
            'huyet_ap_tam_truong' => $validated['huyet_ap_tam_truong'] ?? null,
            'nhip_tim' => $validated['nhip_tim'] ?? null,
            'nhip_tho' => $validated['nhip_tho'] ?? null,
            'spo2' => $validated['spo2'] ?? null,
            'can_nang' => $validated['can_nang'] ?? null,
            'chieu_cao' => $validated['chieu_cao'] ?? null,
            'bmi' => $bmi,
            'diem_dau' => $validated['diem_dau'] ?? null,
            'di_ung' => $validated['di_ung'] ?? null,
            'ly_do_kham' => $validated['ly_do_kham'] ?? null,
            'ghi_chu' => $validated['ghi_chu'] ?? null,
        ];

        $existing = DB::table('sinh_hieu')
            ->where('MaLichKham', $validated['MaLichKham'])
            ->first();

        if ($existing) {
            $payload['updated_at'] = now();
            DB::table('sinh_hieu')
                ->where('id', $existing->id)
                ->update($payload);
            $record = DB::table('sinh_hieu')->where('id', $existing->id)->first();
            AuditLogger::log('update', 'sinh_hieu', $existing->id, $existing, $record, $request);
        } else {
            $payload['MaLichKham'] = $validated['MaLichKham'];
            $payload['thoi_diem_do'] = now();
            $id = DB::table('sinh_hieu')->insertGetId($payload);
            $record = DB::table('sinh_hieu')->where('id', $id)->first();
            AuditLogger::log('create', 'sinh_hieu', $id, null, $record, $request);
        }

        // Đồng bộ tiền sử dị ứng mới ghi nhận sang Sổ khám bệnh nếu sổ chưa có
        if (!empty($validated['di_ung']) && !in_array(mb_strtolower(trim($validated['di_ung'])), ['không', 'khong', 'chưa ghi nhận', 'none', '-'], true)) {
            $maBn = DB::table('lichkham')->where('MaLichKham', $validated['MaLichKham'])->value('MaBenhNhan');
            if ($maBn) {
                $skb = DB::table('so_kham_benh')->where('MaBenhNhan', $maBn)->first();
                if ($skb && empty(trim((string) ($skb->tien_su_di_ung ?? '')))) {
                    DB::table('so_kham_benh')->where('id', $skb->id)->update([
                        'tien_su_di_ung' => trim($validated['di_ung']),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Lưu dấu hiệu sinh tồn thành công',
            'data' => $record,
        ]);
    }

    /**
     * Xem dấu hiệu sinh tồn của một lịch khám (Y tá, Bác sĩ, Admin, hoặc chính Bệnh nhân đó - RULE-04).
     * GET /lich-kham/{maLichKham}/sinh-hieu
     */
    public function showByAppointment(Request $request, $maLichKham)
    {
        $account = $request->attributes->get('auth_account');
        $role = strtolower((string) ($account->VaiTro ?? ''));

        $lichKham = DB::table('lichkham')
            ->where('MaLichKham', $maLichKham)
            ->whereNull('deleted_at')
            ->first();

        if (!$lichKham) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám'], 404);
        }

        if (in_array($role, ['benhnhan', 'user'], true)) {
            $ownIds = DB::table('benhnhan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->pluck('MaBenhNhan')
                ->map(fn ($id) => (int) $id)
                ->all();
            if (!in_array((int) $lichKham->MaBenhNhan, $ownIds, true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền xem hồ sơ này'], 403);
            }
        } elseif (!in_array($role, ['yta', 'bacsi', 'admin'], true)) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền xem sinh hiệu'], 403);
        }

        $sinhHieu = DB::table('sinh_hieu')->where('MaLichKham', $maLichKham)->first();

        return response()->json([
            'success' => true,
            'message' => 'Lấy dấu hiệu sinh tồn thành công',
            'data' => $sinhHieu,
        ]);
    }
}
