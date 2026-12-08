<?php

namespace App\Http\Controllers\benhnhan;

use App\Http\Controllers\Controller;
use App\Http\Controllers\cashier\VNPayController;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PatientHospitalFeaturesController extends Controller
{
    private function linkedPatientIds(Request $request): array
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return [];
        }

        return DB::table('benhnhan')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->pluck('MaBenhNhan')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function resolveTargetPatientId(Request $request, ?int $requestedBnId = null): ?int
    {
        $ownIds = $this->linkedPatientIds($request);
        if (empty($ownIds)) {
            return null;
        }
        if ($requestedBnId !== null) {
            return in_array($requestedBnId, $ownIds, true) ? $requestedBnId : null;
        }

        $account = $request->attributes->get('auth_account');
        $defaultId = DB::table('benhnhan')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->orderByDesc('la_mac_dinh')
            ->orderBy('MaBenhNhan')
            ->value('MaBenhNhan');

        return $defaultId ? (int) $defaultId : $ownIds[0];
    }

    // =========================================================================
    // 1. LIVE QUEUE TRACKING: GET /benhnhan/hang-doi-cua-toi
    // =========================================================================
    public function myLiveQueue(Request $request)
    {
        $bnIds = $this->linkedPatientIds($request);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $ngay = $request->query('ngay', now()->toDateString());

        $myAppointments = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->leftJoin('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->where(function ($q) use ($ngay) {
                $q->whereDate('llv.Ngay', '>=', $ngay)
                  ->orWhereIn('lk.TrangThai', ['examining', 'cho_ket_qua_xn']);
            })
            ->whereIn('lk.TrangThai', ['pending', 'confirmed', 'examining', 'cho_ket_qua_xn'])
            ->whereNull('lk.deleted_at')
            ->select(
                'lk.MaLichKham',
                'lk.MaBenhNhan',
                'lk.SoThuTu',
                'lk.TrangThai',
                'lk.ThoiDiemCheckIn',
                'lk.la_uu_tien',
                'lk.doi_tuong_uu_tien',
                'lk.den_tre',
                'lk.loai_kham',
                'lk.trang_thai_coc',
                'llv.MaBacSi',
                'llv.Ngay',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'pk.TenPhong',
                'pk.Khu',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa'
            )
            ->orderByRaw("CASE WHEN lk.TrangThai IN ('examining', 'cho_ket_qua_xn') THEN 0 ELSE 1 END")
            ->orderBy('llv.Ngay')
            ->orderBy('lk.SoThuTu')
            ->get();

        $maskName = function (?string $fullName): string {
            $parts = preg_split('/\s+/u', trim((string) $fullName), -1, PREG_SPLIT_NO_EMPTY);
            if (!$parts) return 'Bệnh nhân';
            if (count($parts) === 1) return $parts[0];
            $last = array_pop($parts);
            $initials = array_map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)) . '.', $parts);
            return implode(' ', $initials) . ' ' . $last;
        };

        $result = [];
        foreach ($myAppointments as $apt) {
            $aptDate = substr((string) $apt->Ngay, 0, 10);

            // Đồng bộ 100% với QueueController::waitingRoom(): chỉ tính các ca ĐÃ check-in vào hàng gọi số thực tế
            $roomQueue = DB::table('lichkham as lk')
                ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->where('llv.MaBacSi', $apt->MaBacSi)
                ->whereDate('llv.Ngay', $aptDate)
                ->whereNotNull('lk.ThoiDiemCheckIn')
                ->whereNull('lk.deleted_at')
                ->whereIn('lk.TrangThai', ['confirmed', 'examining', 'cho_ket_qua_xn', 'completed'])
                ->select(
                    'lk.MaLichKham',
                    'lk.SoThuTu',
                    'lk.TrangThai',
                    'lk.la_uu_tien',
                    'lk.bat_dau_kham_luc',
                    'lk.hoan_thanh_luc',
                    DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
                )
                ->orderBy('lk.SoThuTu')
                ->get();

            $currentServing = $roomQueue->firstWhere('TrangThai', 'examining');
            $waitingList = $roomQueue->where('TrangThai', 'confirmed')->values();

            $durations = $roomQueue
                ->filter(fn ($r) => $r->bat_dau_kham_luc && $r->hoan_thanh_luc)
                ->map(fn ($r) => max(1, Carbon::parse($r->bat_dau_kham_luc)->diffInMinutes(Carbon::parse($r->hoan_thanh_luc))));
            $avgMin = $durations->isNotEmpty() ? (int) round($durations->avg()) : 12;

            $myNum = $apt->SoThuTu !== null ? (int) $apt->SoThuTu : null;
            $ahead = 0;
            if ($apt->TrangThai === 'examining' || $apt->TrangThai === 'cho_ket_qua_xn') {
                $ahead = 0;
            } elseif ($myNum !== null && !empty($apt->ThoiDiemCheckIn)) {
                $ahead = $roomQueue
                    ->filter(fn ($r) => in_array($r->TrangThai, ['confirmed', 'examining'], true) && $r->SoThuTu !== null && (int) $r->SoThuTu < $myNum)
                    ->count();
            } else {
                $ahead = $roomQueue->whereIn('TrangThai', ['confirmed', 'examining'])->count();
            }

            $bookedSlot = DB::table('slot_kham')
                ->where('MaLichKham', $apt->MaLichKham)
                ->first();

            $hasVitals = DB::table('sinh_hieu')
                ->where('MaLichKham', $apt->MaLichKham)
                ->exists();

            $clsPendingCount = DB::table('phieuchidinh as pcd')
                ->join('chitietphieuchidinh as ct', 'pcd.MaPhieu', '=', 'ct.MaPhieu')
                ->where('pcd.MaLichKham', $apt->MaLichKham)
                ->whereNotIn('ct.TrangThai', ['completed', 'da_duyet', 'cancelled'])
                ->count();

            $upNext = $waitingList->take(3)->map(fn ($w) => [
                'SoThuTu' => $w->SoThuTu !== null ? (int) $w->SoThuTu : null,
                'TenBenhNhan' => $maskName($w->TenBenhNhan ?? ''),
                'la_uu_tien' => (bool) ($w->la_uu_tien ?? false),
            ])->values();

            $maQr = 'MEDICORE:LK:' . $apt->MaLichKham . ':' . strtoupper(substr(md5('MC-' . $apt->MaLichKham . '-' . $apt->MaBenhNhan), 0, 8));

            $result[] = [
                'MaLichKham' => (int) $apt->MaLichKham,
                'MaBenhNhan' => (int) $apt->MaBenhNhan,
                'MaBacSi' => (int) $apt->MaBacSi,
                'MaQR' => $maQr,
                'TenBenhNhan' => $apt->TenBenhNhan,
                'TenBacSi' => $apt->TenBacSi,
                'ChuyenKhoa' => $apt->ChuyenKhoa,
                'TenPhong' => $apt->TenPhong ?? 'Đang phân phòng',
                'Khu' => $apt->Khu,
                'Ngay' => $aptDate,
                'TenCa' => $apt->TenCa,
                'GioBatDau' => $apt->GioBatDau,
                'GioKetThuc' => $apt->GioKetThuc,
                'KhungGioSlot' => $bookedSlot ? [
                    'gio_bat_dau' => $bookedSlot->gio_bat_dau,
                    'gio_ket_thuc' => $bookedSlot->gio_ket_thuc,
                ] : null,
                'TrangThai' => $apt->TrangThai,
                'LoaiKham' => $apt->loai_kham ?? 'moi',
                'trang_thai_coc' => $apt->trang_thai_coc,
                'la_uu_tien' => (bool) ($apt->la_uu_tien ?? false),
                'doi_tuong_uu_tien' => $apt->doi_tuong_uu_tien,
                'den_tre' => (bool) ($apt->den_tre ?? false),
                'da_checkin' => !empty($apt->ThoiDiemCheckIn),
                'da_do_sinh_hieu' => $hasVitals,
                'cls_cho_ket_qua' => (int) $clsPendingCount,
                'so_cua_toi' => $myNum,
                'so_dang_kham' => $currentServing?->SoThuTu ? (int) $currentServing->SoThuTu : null,
                'so_nguoi_phia_truoc' => $ahead,
                'thoi_gian_kham_tb_phut' => $avgMin,
                'uoc_tinh_cho_phut' => in_array($apt->TrangThai, ['examining', 'cho_ket_qua_xn'], true) ? 0 : ($ahead * $avgMin),
                'tong_dang_cho_phong' => $waitingList->count(),
                'chuan_bi_vao' => $upNext,
                'cap_nhat_luc' => now()->format('H:i:s'),
            ];
        }

        return response()->json(['success' => true, 'data' => $result]);
    }

    // =========================================================================
    // 2. EXPORT PRINTABLE PDF/HTML DOCUMENTS: GET /benhnhan/xuat-tai-lieu/{loai}/{id}
    // =========================================================================
    public function exportPrintableDocument(Request $request, string $loai, int $id)
    {
        $bnIds = $this->linkedPatientIds($request);
        $allowedTypes = ['don_thuoc', 'ket_qua_kham', 'ket_qua_cls', 'hoa_don'];
        if (!in_array($loai, $allowedTypes, true)) {
            return response()->json(['success' => false, 'message' => 'Loại tài liệu không hợp lệ'], 422);
        }

        $title = '';
        $patientName = '';
        $rowsHtml = '';
        $meta = [];
        $columns = ['Hạng mục', 'Chi tiết / SL', 'Kết quả / Thành tiền'];
        $rows = [];

        if ($loai === 'hoa_don') {
            $hd = DB::table('hoadon as hd')
                ->join('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->where('hd.MaHoaDon', $id)
                ->whereNull('hd.deleted_at')
                ->select('hd.*', DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"), 'bn.ngaysinh', 'bn.cccd')
                ->first();
            if (!$hd) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy hóa đơn'], 404);
            }
            if (!in_array((int) $hd->MaBenhNhan, $bnIds, true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền xuất hóa đơn này'], 403);
            }
            $items = DB::table('ct_hoadon')->where('MaHoaDon', $id)->get();
            $title = "BIÊN LAI / HÓA ĐƠN ĐIỆN TỬ #{$hd->MaHoaDon}";
            $patientName = (string) $hd->TenBenhNhan;
            $columns = ['Nội dung thu', 'Số lượng', 'Thành tiền'];
            $meta = [
                'Mã hóa đơn' => '#' . $hd->MaHoaDon,
                'Loại hóa đơn' => $hd->LoaiHoaDon,
                'Trạng thái' => $hd->TrangThai === 'paid' ? 'Đã thanh toán' : ($hd->TrangThai === 'cancelled' ? 'Đã hủy' : 'Chờ thanh toán'),
                'Tổng tiền' => number_format((float) $hd->TongTien, 0, ',', '.') . ' đ',
                'Giảm BHYT' => number_format((float) $hd->GiamBHYT, 0, ',', '.') . ' đ',
                'Phải thanh toán' => number_format((float) $hd->SoTienPhaiTra, 0, ',', '.') . ' đ',
            ];
            foreach ($items as $it) {
                $col1 = (string) ($it->TenHienThi ?? $it->Loai);
                $col2 = (string) ($it->SoLuong ?? 1);
                $col3 = number_format((float) ($it->ThanhTien ?? 0), 0, ',', '.') . ' đ';
                $rows[] = [$col1, $col2, $col3];
                $rowsHtml .= '<tr><td>' . e($col1) . '</td><td>' . e($col2) . '</td><td style="text-align:right">' . $col3 . '</td></tr>';
            }
        } elseif ($loai === 'don_thuoc') {
            $dt = DB::table('donthuoc as dt')
                ->join('lichkham as lk', 'dt.MaLichKham', '=', 'lk.MaLichKham')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->leftJoin('bacsi as bs', 'dt.MaBacSi', '=', 'bs.MaBacSi')
                ->where('dt.MaDonThuoc', $id)
                ->whereNull('dt.deleted_at')
                ->select('dt.*', 'lk.MaBenhNhan', DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"), DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"))
                ->first();
            if (!$dt) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn thuốc'], 404);
            }
            if (!in_array((int) $dt->MaBenhNhan, $bnIds, true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền xuất đơn thuốc này'], 403);
            }
            $items = DB::table('ct_donthuoc as ct')
                ->join('thuoc as t', 'ct.MaThuoc', '=', 't.MaThuoc')
                ->where('ct.MaDonThuoc', $id)
                ->select('t.TenThuoc', 't.HamLuong', 't.DonViTinh', 'ct.SoLuong', 'ct.LieuDung', 'ct.huong_dan')
                ->get();
            $title = "ĐƠN THUỐC ĐIỆN TỬ #{$dt->MaDonThuoc}";
            $patientName = (string) $dt->TenBenhNhan;
            $columns = ['Tên thuốc', 'Số lượng', 'Liều dùng & hướng dẫn'];
            $meta = [
                'Mã đơn thuốc' => '#' . $dt->MaDonThuoc,
                'Bác sĩ kê đơn' => $dt->TenBacSi ? 'BS. ' . $dt->TenBacSi : 'Bác sĩ chuyên khoa',
                'Ngày kê' => (string) ($dt->NgayKe ?? now()->toDateString()),
            ];
            foreach ($items as $it) {
                $col1 = trim((string) $it->TenThuoc . (!empty($it->HamLuong) ? ' (' . $it->HamLuong . ')' : ''));
                $col2 = trim((string) $it->SoLuong . ' ' . ($it->DonViTinh ?? ''));
                $col3 = trim(($it->LieuDung ?? '') . ' ' . ($it->huong_dan ?? ''));
                $rows[] = [$col1, $col2, $col3];
                $rowsHtml .= '<tr><td>' . e($col1) . '</td><td>' . e($col2) . '</td><td>' . e($col3) . '</td></tr>';
            }
        } elseif ($loai === 'ket_qua_kham') {
            $kl = DB::table('ketluankham as kl')
                ->join('lichkham as lk', 'kl.MaLichKham', '=', 'lk.MaLichKham')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->leftJoin('bacsi as bs', 'kl.MaBacSi', '=', 'bs.MaBacSi')
                ->where('kl.MaLichKham', $id)
                ->whereNull('kl.deleted_at')
                ->select('kl.*', 'lk.MaBenhNhan', DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"), DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"))
                ->first();
            if (!$kl) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy kết quả khám'], 404);
            }
            if (!in_array((int) $kl->MaBenhNhan, $bnIds, true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền xuất kết quả khám này'], 403);
            }
            $title = "PHIẾU KẾT QUẢ KHÁM BỆNH #{$kl->MaLichKham}";
            $patientName = (string) $kl->TenBenhNhan;
            $meta = [
                'Bác sĩ khám' => $kl->TenBacSi ? 'BS. ' . $kl->TenBacSi : 'Bác sĩ chuyên khoa',
                'Chẩn đoán' => (string) ($kl->ChanDoan ?? ''),
                'Tình trạng' => (string) ($kl->TinhTrang ?? ''),
                'Hướng điều trị' => (string) ($kl->HuongDieuTri ?? ''),
                'Ngày tái khám' => (string) ($kl->ngay_tai_kham ?? 'Không'),
            ];
        } else {
            // ket_qua_cls
            $phieu = DB::table('phieuchidinh as p')
                ->join('lichkham as lk', 'p.MaLichKham', '=', 'lk.MaLichKham')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->where('p.MaPhieu', $id)
                ->whereNull('p.deleted_at')
                ->select('p.*', 'lk.MaBenhNhan', DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"))
                ->first();
            if (!$phieu) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy phiếu cận lâm sàng'], 404);
            }
            if (!in_array((int) $phieu->MaBenhNhan, $bnIds, true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền xuất phiếu CLS này'], 403);
            }
            $items = DB::table('chitietphieuchidinh as ct')
                ->join('dichvu as dv', 'ct.MaDichVu', '=', 'dv.MaDichVu')
                ->where('ct.MaPhieu', $id)
                ->select('dv.TenDichVu', 'ct.ChiSo', 'ct.KetQua', 'ct.danh_gia')
                ->get();
            $title = "PHIẾU KẾT QUẢ CẬN LÂM SÀNG #{$phieu->MaPhieu}";
            $patientName = (string) $phieu->TenBenhNhan;
            $columns = ['Dịch vụ CLS', 'Chỉ số', 'Kết luận'];
            $meta = [
                'Mã phiếu' => '#' . $phieu->MaPhieu,
                'Ngày chỉ định' => (string) ($phieu->NgayChiDinh ?? ''),
                'Trạng thái' => (string) ($phieu->TrangThai ?? ''),
            ];
            foreach ($items as $it) {
                $col1 = (string) $it->TenDichVu;
                $col2 = (string) ($it->ChiSo ?? '');
                $col3 = (string) ($it->KetQua ?? '');
                $rows[] = [$col1, $col2, $col3];
                $rowsHtml .= '<tr><td>' . e($col1) . '</td><td>' . e($col2) . '</td><td>' . e($col3) . '</td></tr>';
            }
        }

        if ($request->query('format') === 'json') {
            return response()->json([
                'success' => true,
                'data' => [
                    'title' => $title,
                    'patient_name' => $patientName,
                    'meta' => $meta,
                    'columns' => $columns,
                    'rows' => $rows,
                    'document_type' => $loai,
                    'document_id' => $id,
                ],
            ]);
        }

        $metaHtml = '';
        foreach ($meta as $k => $v) {
            $metaHtml .= '<p><b>' . e($k) . ':</b> ' . e((string) $v) . '</p>';
        }
        $tableBlock = $rowsHtml !== ''
            ? '<table><thead><tr><th>Hạng mục</th><th>Chi tiết / SL</th><th>Kết quả / Thành tiền</th></tr></thead><tbody>' . $rowsHtml . '</tbody></table>'
            : '';

        $html = '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>' . e($title) . '</title>'
            . '<style>body{font-family:Arial,sans-serif;max-width:780px;margin:24px auto;padding:20px;color:#1f2937}h1{color:#0f766e;font-size:20px;border-bottom:2px solid #0f766e;padding-bottom:8px}table{width:100%;border-collapse:collapse;margin-top:16px}th,td{border:1px solid #cbd5e1;padding:8px;text-align:left;font-size:14px}th{background:#f1f5f9}.print-btn{margin-top:20px;padding:10px 20px;background:#0f766e;color:#fff;border:none;border-radius:8px;cursor:pointer}@media print{.print-btn{display:none}}</style>'
            . '</head><body>'
            . '<div><b>BỆNH VIỆN ĐA KHOA MEDICORE</b> — Hệ thống Hồ sơ Y tế Điện tử</div>'
            . '<h1>' . e($title) . '</h1>'
            . '<p><b>Họ tên bệnh nhân:</b> ' . e($patientName) . '</p>'
            . $metaHtml
            . $tableBlock
            . '<button class="print-btn" onclick="window.print()">In / Lưu thành PDF</button>'
            . '</body></html>';

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    // =========================================================================
    // 3. BHYT / REFERRAL DOCUMENT UPLOAD: /benhnhan/giay-to-bhyt
    // =========================================================================
    public function bhytDocumentsIndex(Request $request)
    {
        $bnIds = $this->linkedPatientIds($request);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $rows = DB::table('ho_so_giay_to_bhyt as gt')
            ->join('benhnhan as bn', 'gt.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->whereIn('gt.MaBenhNhan', $bnIds)
            ->select('gt.*', DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"))
            ->orderByDesc('gt.id')
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function bhytDocumentsStore(Request $request)
    {
        $v = $request->validate([
            'ma_benh_nhan' => 'nullable|integer',
            'ma_lich_kham' => 'nullable|integer',
            'loai_giay_to' => 'required|in:the_bhyt,giay_chuyen_tuyen,cccd',
            'so_the_bhyt' => 'nullable|string|max:40',
            'noi_dk_kcb' => 'nullable|string|max:150',
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $targetBnId = $this->resolveTargetPatientId($request, isset($v['ma_benh_nhan']) ? (int) $v['ma_benh_nhan'] : null);
        if (!$targetBnId) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền tải giấy tờ cho hồ sơ này'], 403);
        }

        $uploadDir = public_path('uploads/bhyt_docs');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $ext = strtolower($request->file('file')->getClientOriginalExtension() ?: 'jpg');
        $filename = 'bhyt_' . $targetBnId . '_' . time() . '_' . Str::random(6) . '.' . $ext;
        $request->file('file')->move($uploadDir, $filename);
        $publicPath = '/uploads/bhyt_docs/' . $filename;

        $id = DB::table('ho_so_giay_to_bhyt')->insertGetId([
            'MaBenhNhan' => $targetBnId,
            'MaLichKham' => $v['ma_lich_kham'] ?? null,
            'loai_giay_to' => $v['loai_giay_to'],
            'so_the_bhyt' => $v['so_the_bhyt'] ?? null,
            'noi_dk_kcb' => $v['noi_dk_kcb'] ?? null,
            'duong_dan_file' => $publicPath,
            'trang_thai' => 'cho_duyet',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã tải lên giấy tờ thành công, đang chờ Lễ tân duyệt',
            'data' => DB::table('ho_so_giay_to_bhyt')->where('id', $id)->first(),
        ], 201);
    }

    public function bhytDocumentsAdminIndex(Request $request)
    {
        $query = DB::table('ho_so_giay_to_bhyt as gt')
            ->join('benhnhan as bn', 'gt.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->select(
                'gt.*',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.cccd',
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.BHYT as bn_bhyt',
                'tk.sdt'
            )
            ->orderByRaw("CASE WHEN gt.trang_thai = 'cho_duyet' THEN 0 ELSE 1 END")
            ->orderByDesc('gt.id');

        if ($request->filled('trang_thai')) {
            $query->where('gt.trang_thai', $request->query('trang_thai'));
        }
        if ($request->filled('loai_giay_to')) {
            $query->where('gt.loai_giay_to', $request->query('loai_giay_to'));
        }
        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('bn.ho', 'like', "%{$q}%")
                    ->orWhere('bn.ten', 'like', "%{$q}%")
                    ->orWhere(DB::raw("CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))"), 'like', "%{$q}%")
                    ->orWhere('gt.so_the_bhyt', 'like', "%{$q}%")
                    ->orWhere('bn.cccd', 'like', "%{$q}%")
                    ->orWhere('tk.sdt', 'like', "%{$q}%");
            });
        }

        return response()->json(['success' => true, 'data' => $query->limit(100)->get()]);
    }

    public function bhytDocumentsDeskStore(Request $request)
    {
        $v = $request->validate([
            'ma_benh_nhan' => 'required|integer|exists:benhnhan,MaBenhNhan',
            'ma_lich_kham' => 'nullable|integer',
            'loai_giay_to' => 'required|in:the_bhyt,giay_chuyen_tuyen,cccd',
            'so_the_bhyt' => 'nullable|string|max:40',
            'noi_dk_kcb' => 'nullable|string|max:150',
            'ngay_bat_dau' => 'nullable|date',
            'ngay_het_han' => 'nullable|date',
            'file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'ghi_chu_duyet' => 'nullable|string|max:255',
        ]);

        $path = null;
        if ($request->hasFile('file')) {
            $uploadDir = public_path('uploads/bhyt_docs');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $file = $request->file('file');
            $filename = 'bhyt_desk_' . $v['ma_benh_nhan'] . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($uploadDir, $filename);
            $path = '/uploads/bhyt_docs/' . $filename;
        }

        $cardCode = !empty($v['so_the_bhyt']) ? strtoupper(preg_replace('/\s+/', '', $v['so_the_bhyt'])) : null;
        $account = $request->attributes->get('auth_account');
        $id = DB::table('ho_so_giay_to_bhyt')->insertGetId([
            'MaBenhNhan' => (int) $v['ma_benh_nhan'],
            'MaLichKham' => $v['ma_lich_kham'] ?? null,
            'loai_giay_to' => $v['loai_giay_to'],
            'so_the_bhyt' => $cardCode,
            'noi_dk_kcb' => $v['noi_dk_kcb'] ?? null,
            'duong_dan_file' => $path ?? '',
            'trang_thai' => 'da_duyet',
            'ghi_chu_duyet' => $v['ghi_chu_duyet'] ?? 'Lễ tân tiếp nhận & đối chiếu trực tiếp tại quầy',
            'nguoi_duyet_id' => $account->MaTaiKhoan ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($v['loai_giay_to'] === 'the_bhyt' && $cardCode) {
            $this->syncBhytCardToPatient(
                (int) $v['ma_benh_nhan'],
                $cardCode,
                $v['noi_dk_kcb'] ?? null,
                $v['ngay_bat_dau'] ?? null,
                $v['ngay_het_han'] ?? null,
                'le_tan_quay'
            );
        }

        $patientAccId = DB::table('benhnhan')->where('MaBenhNhan', (int) $v['ma_benh_nhan'])->value('MaTaiKhoan');
        if ($patientAccId) {
            \App\Services\NotificationService::send(
                (int) $patientAccId,
                'thong_bao_chung',
                'Lễ tân đã cập nhật hồ sơ BHYT cho bạn',
                'Giấy tờ BHYT của bạn đã được tiếp nhận và phê duyệt trực tiếp tại quầy.'
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã tiếp nhận và duyệt giấy tờ BHYT hộ bệnh nhân tại quầy',
            'data' => DB::table('ho_so_giay_to_bhyt')->where('id', $id)->first(),
        ], 201);
    }

    public function bhytDocumentsReview(Request $request, int $id)
    {
        $v = $request->validate([
            'trang_thai' => 'required|in:da_duyet,tu_choi',
            'ghi_chu_duyet' => 'nullable|string|max:255',
            'so_the_bhyt' => 'nullable|string|max:40',
            'noi_dk_kcb' => 'nullable|string|max:150',
            'ngay_bat_dau' => 'nullable|date',
            'ngay_het_han' => 'nullable|date',
        ]);

        $row = DB::table('ho_so_giay_to_bhyt')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy giấy tờ'], 404);
        }

        $cardCode = !empty($v['so_the_bhyt'])
            ? strtoupper(preg_replace('/\s+/', '', $v['so_the_bhyt']))
            : ($row->so_the_bhyt ?? null);
        $noiDk = $v['noi_dk_kcb'] ?? $row->noi_dk_kcb ?? null;

        $account = $request->attributes->get('auth_account');
        DB::table('ho_so_giay_to_bhyt')->where('id', $id)->update([
            'trang_thai' => $v['trang_thai'],
            'so_the_bhyt' => $cardCode,
            'noi_dk_kcb' => $noiDk,
            'ghi_chu_duyet' => $v['ghi_chu_duyet'] ?? null,
            'nguoi_duyet_id' => $account->MaTaiKhoan ?? null,
            'updated_at' => now(),
        ]);

        if ($v['trang_thai'] === 'da_duyet' && $row->loai_giay_to === 'the_bhyt' && !empty($cardCode)) {
            $this->syncBhytCardToPatient(
                (int) $row->MaBenhNhan,
                $cardCode,
                $noiDk,
                $v['ngay_bat_dau'] ?? null,
                $v['ngay_het_han'] ?? null,
                'le_tan_duyet'
            );
        }

        $patientAccId = DB::table('benhnhan')->where('MaBenhNhan', $row->MaBenhNhan)->value('MaTaiKhoan');
        if ($patientAccId) {
            \App\Services\NotificationService::send(
                (int) $patientAccId,
                'thong_bao_chung',
                $v['trang_thai'] === 'da_duyet' ? 'Hồ sơ BHYT đã được duyệt' : 'Hồ sơ BHYT bị từ chối',
                $v['trang_thai'] === 'da_duyet'
                    ? 'Giấy tờ BHYT/Chuyển tuyến của bạn đã được quầy Lễ tân đối chiếu và phê duyệt.'
                    : ('Giấy tờ BHYT chưa hợp lệ: ' . ($v['ghi_chu_duyet'] ?? 'Vui lòng tải lại ảnh rõ nét.'))
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật trạng thái duyệt giấy tờ BHYT',
            'data' => DB::table('ho_so_giay_to_bhyt')->where('id', $id)->first(),
        ]);
    }

    private function syncBhytCardToPatient(
        int $maBenhNhan,
        string $cardCode,
        ?string $noiDkKcb,
        ?string $ngayBatDau,
        ?string $ngayHetHan,
        string $nguon
    ): void {
        DB::table('benhnhan')->where('MaBenhNhan', $maBenhNhan)->update([
            'BHYT' => $cardCode,
        ]);

        $mucHuong = 80;
        if (strlen($cardCode) === 15) {
            $lvl = substr($cardCode, 2, 1);
            $mucHuong = match ($lvl) {
                '1', '2', '5' => 100,
                '3' => 95,
                default => 80,
            };
        }

        $bn = DB::table('benhnhan')->where('MaBenhNhan', $maBenhNhan)->first();
        $existing = DB::table('bhyt')->where('MaBenhNhan', $maBenhNhan)->orderByDesc('MaBHYT')->first();
        $payload = [
            'MaBenhNhan' => $maBenhNhan,
            'SoTheBHYT' => $cardCode,
            'HoTenTrenThe' => trim(($bn->ho ?? '') . ' ' . ($bn->ten ?? '')),
            'NgaySinhTrenThe' => $bn->ngaysinh ?? null,
            'DiaChiDangKy' => $bn->diachi ?? null,
            'NoiDangKyKCB' => $noiDkKcb,
            'NgayBatDau' => $ngayBatDau,
            'NgayHetHan' => $ngayHetHan,
            'MucHuong' => $mucHuong,
            'TrangThai' => (!empty($ngayHetHan) && $ngayHetHan < now()->toDateString()) ? 'het_han' : 'con_hieu_luc',
            'NguonDuLieu' => $nguon,
        ];

        if ($existing) {
            DB::table('bhyt')->where('MaBHYT', $existing->MaBHYT)->update($payload);
        } else {
            DB::table('bhyt')->insert($payload);
        }
    }

    // =========================================================================
    // 4. HEALTH CHECKUP & VACCINATION PACKAGES: /goi-kham, /benhnhan/goi-kham/dang-ky
    // =========================================================================
    public function packagesIndex(Request $request)
    {
        $query = DB::table('goi_kham')->where('kich_hoat', true);
        if ($request->filled('loai_goi')) {
            $query->where('loai_goi', $request->query('loai_goi'));
        }
        $rows = $query->orderBy('id')->get()->map(function ($r) {
            $r->danh_sach_dich_vu = json_decode((string) ($r->danh_sach_dich_vu ?? '[]'), true) ?: [];
            return $r;
        });

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function myPackageBookings(Request $request)
    {
        $bnIds = $this->linkedPatientIds($request);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $rows = DB::table('dang_ky_goi_kham as dk')
            ->join('goi_kham as g', 'dk.goi_kham_id', '=', 'g.id')
            ->join('benhnhan as bn', 'dk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('hoadon as hd', 'dk.MaHoaDon', '=', 'hd.MaHoaDon')
            ->whereIn('dk.MaBenhNhan', $bnIds)
            ->select(
                'dk.*',
                'g.ma_goi',
                'g.ten_goi',
                'g.loai_goi',
                'g.gia_goc',
                'g.danh_sach_dich_vu',
                'hd.TrangThai as TrangThaiHoaDon',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
            )
            ->orderByDesc('dk.id')
            ->get()
            ->map(function ($r) {
                // Tự đồng bộ trạng thái gói nếu Thu ngân / VNPay đã xác nhận thanh toán hóa đơn
                if ($r->trang_thai === 'cho_thanh_toan' && ($r->TrangThaiHoaDon ?? '') === 'paid') {
                    DB::table('dang_ky_goi_kham')->where('id', $r->id)->update([
                        'trang_thai' => 'da_thanh_toan',
                        'updated_at' => now(),
                    ]);
                    $r->trang_thai = 'da_thanh_toan';
                }
                $r->danh_sach_dich_vu = json_decode((string) ($r->danh_sach_dich_vu ?? '[]'), true) ?: [];
                $r->MaQR = 'MEDICORE:GOI:' . $r->id . ':' . strtoupper(substr(md5('MC-GOI-' . $r->id . '-' . $r->MaBenhNhan), 0, 8));
                return $r;
            });

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function registerPackage(Request $request)
    {
        $v = $request->validate([
            'goi_kham_id' => 'required|integer|exists:goi_kham,id',
            'ma_benh_nhan' => 'nullable|integer',
            'ngay_kham_du_kien' => 'required|date|after_or_equal:today',
            'khung_gio' => 'nullable|string|max:40',
            'ghi_chu' => 'nullable|string|max:200',
        ]);

        $targetBnId = $this->resolveTargetPatientId($request, isset($v['ma_benh_nhan']) ? (int) $v['ma_benh_nhan'] : null);
        if (!$targetBnId) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền đăng ký gói khám cho hồ sơ này'], 403);
        }

        $pkg = DB::table('goi_kham')->where('id', $v['goi_kham_id'])->where('kich_hoat', true)->first();
        if (!$pkg) {
            return response()->json(['success' => false, 'message' => 'Gói khám không tồn tại hoặc đã ngừng áp dụng'], 404);
        }

        // Chống đăng ký trùng cùng gói + cùng hồ sơ + cùng ngày
        $duplicate = DB::table('dang_ky_goi_kham')
            ->where('MaBenhNhan', $targetBnId)
            ->where('goi_kham_id', $pkg->id)
            ->whereDate('ngay_kham_du_kien', $v['ngay_kham_du_kien'])
            ->whereIn('trang_thai', ['cho_thanh_toan', 'da_thanh_toan'])
            ->exists();
        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => 'Hồ sơ này đã đăng ký gói khám này vào ngày đã chọn. Vui lòng kiểm tra mục Gói đã đăng ký.',
            ], 422);
        }

        $noteParts = [];
        if (!empty($v['khung_gio'])) {
            $noteParts[] = 'Ca: ' . trim((string) $v['khung_gio']);
        }
        if (!empty($v['ghi_chu']) && trim((string) $v['ghi_chu']) !== '') {
            $noteParts[] = trim((string) $v['ghi_chu']);
        }
        $finalNote = !empty($noteParts) ? mb_substr(implode(' • ', $noteParts), 0, 255) : null;

        $result = DB::transaction(function () use ($targetBnId, $pkg, $v, $finalNote) {
            $maHd = (int) DB::table('hoadon')->insertGetId([
                'MaBenhNhan' => $targetBnId,
                'MaLichKham' => null,
                'LoaiHoaDon' => 'goi_kham',
                'TongTien' => $pkg->gia_goi,
                'GiamBHYT' => 0,
                'SoTienPhaiTra' => $pkg->gia_goi,
                'TrangThai' => 'pending',
                'NgayTao' => now(),
            ]);

            DB::table('ct_hoadon')->insert([
                'MaHoaDon' => $maHd,
                'Loai' => 'goi_kham',
                'MaThamChieu' => $pkg->id,
                'TenHienThi' => $pkg->ten_goi,
                'SoLuong' => 1,
                'DonGia' => $pkg->gia_goi,
                'ThanhTien' => $pkg->gia_goi,
                'duoc_bhyt_chi_tra' => 0,
            ]);

            $bookingId = (int) DB::table('dang_ky_goi_kham')->insertGetId([
                'MaBenhNhan' => $targetBnId,
                'goi_kham_id' => $pkg->id,
                'ngay_kham_du_kien' => $v['ngay_kham_du_kien'],
                'ghi_chu' => $finalNote,
                'tong_tien' => $pkg->gia_goi,
                'trang_thai' => 'cho_thanh_toan',
                'MaHoaDon' => $maHd,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('dang_ky_goi_kham')->where('id', $bookingId)->first();
        });

        try {
            $account = $request->attributes->get('auth_account');
            if ($account) {
                DB::table('thong_bao')->insert([
                    'ma_tai_khoan' => $account->MaTaiKhoan,
                    'loai' => 'goi_kham',
                    'tieu_de' => 'Đăng ký ' . $pkg->ten_goi . ' thành công',
                    'noi_dung' => 'Mã đăng ký #' . $result->id . ' • Ngày khám dự kiến: ' . $v['ngay_kham_du_kien'] . '. Vui lòng thanh toán hoặc xuất trình mã QR tại quầy Lễ tân.',
                    'kenh' => 'app',
                    'la_khan_cap' => 0,
                    'trang_thai' => 'da_gui',
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $ignore) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Đăng ký gói khám thành công',
            'data' => $result,
        ], 201);
    }

    public function cancelPackageBooking(Request $request, int $id)
    {
        $bnIds = $this->linkedPatientIds($request);
        $error = null;

        DB::transaction(function () use ($id, $bnIds, &$error) {
            $booking = DB::table('dang_ky_goi_kham')->where('id', $id)->lockForUpdate()->first();
            if (!$booking) {
                $error = ['code' => 404, 'message' => 'Không tìm thấy đăng ký gói khám'];
                return;
            }
            if (!in_array((int) $booking->MaBenhNhan, $bnIds, true)) {
                $error = ['code' => 403, 'message' => 'Bạn không có quyền hủy đăng ký này'];
                return;
            }
            if ($booking->trang_thai !== 'cho_thanh_toan') {
                $error = ['code' => 422, 'message' => 'Chỉ có thể hủy đăng ký gói khám khi chưa thanh toán'];
                return;
            }

            if (!empty($booking->MaHoaDon)) {
                $hd = DB::table('hoadon')->where('MaHoaDon', $booking->MaHoaDon)->lockForUpdate()->first();
                if ($hd && $hd->TrangThai === 'paid') {
                    // Đồng bộ lại trạng thái nếu Thu ngân vừa thu tiền xong
                    DB::table('dang_ky_goi_kham')->where('id', $id)->update([
                        'trang_thai' => 'da_thanh_toan',
                        'updated_at' => now(),
                    ]);
                    $error = ['code' => 409, 'message' => 'Hóa đơn gói khám vừa được xác nhận thanh toán, không thể hủy trực tiếp trên ứng dụng'];
                    return;
                }
                if ($hd && $hd->TrangThai === 'pending') {
                    DB::table('hoadon')->where('MaHoaDon', $booking->MaHoaDon)->update([
                        'TrangThai' => 'cancelled',
                    ]);
                }
            }

            DB::table('dang_ky_goi_kham')->where('id', $id)->update([
                'trang_thai' => 'da_huy',
                'updated_at' => now(),
            ]);
        });

        if ($error) {
            return response()->json(['success' => false, 'message' => $error['message']], $error['code']);
        }

        try {
            $account = $request->attributes->get('auth_account');
            if ($account) {
                DB::table('thong_bao')->insert([
                    'ma_tai_khoan' => $account->MaTaiKhoan,
                    'loai' => 'goi_kham',
                    'tieu_de' => 'Đã hủy đăng ký gói khám #' . $id,
                    'noi_dung' => 'Đăng ký gói khám #' . $id . ' và hóa đơn chờ thanh toán liên quan đã được hủy đồng bộ.',
                    'kenh' => 'app',
                    'la_khan_cap' => 0,
                    'trang_thai' => 'da_gui',
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $ignore) {
        }

        return response()->json(['success' => true, 'message' => 'Đã hủy đăng ký gói khám và hóa đơn liên quan']);
    }

    // =========================================================================
    // 5. REFUND TRACKING & INPATIENT ADVANCE: /benhnhan/hoan-tien, /benhnhan/noi-tru/tam-ung
    // =========================================================================
    public function refundIndex(Request $request)
    {
        $bnIds = $this->linkedPatientIds($request);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => ['eligible_appointments' => [], 'requests' => []]]);
        }

        $eligible = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereIn('lk.trang_thai_coc', ['hoan_coc', 'can_hoan_tien'])
            ->where('lk.tien_coc', '>', 0)
            ->whereNull('lk.deleted_at')
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('yeu_cau_hoan_tien as yc')
                    ->whereColumn('yc.MaLichKham', 'lk.MaLichKham')
                    ->whereIn('yc.trang_thai', ['cho_xu_ly', 'dang_xu_ly', 'da_hoan_tien']);
            })
            ->select(
                'lk.MaLichKham',
                'lk.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho, ''), ' ', COALESCE(bn.ten, ''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho, ''), ' ', COALESCE(bs.ten, ''))) as TenBacSi"),
                'bs.ChuyenKhoa',
                'lk.tien_coc',
                'lk.trang_thai_coc',
                'lk.TrangThai',
                'llv.Ngay'
            )
            ->orderByDesc('lk.MaLichKham')
            ->get();

        $requests = DB::table('yeu_cau_hoan_tien as yc')
            ->leftJoin('benhnhan as bn', 'yc.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->whereIn('yc.MaBenhNhan', $bnIds)
            ->select(
                'yc.*',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho, ''), ' ', COALESCE(bn.ten, ''))) as TenBenhNhan")
            )
            ->orderByDesc('yc.id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'eligible_appointments' => $eligible,
                'requests' => $requests,
            ],
        ]);
    }

    public function refundStore(Request $request)
    {
        $v = $request->validate([
            'ma_lich_kham' => 'required|integer',
            'ngan_hang' => 'required|string|max:100',
            'so_tai_khoan' => 'required|string|max:50',
            'ten_chu_tk' => 'required|string|max:120',
            'ly_do' => 'nullable|string|max:255',
        ]);

        $bnIds = $this->linkedPatientIds($request);

        $result = DB::transaction(function () use ($v, $bnIds) {
            $lk = DB::table('lichkham')
                ->where('MaLichKham', $v['ma_lich_kham'])
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            if (!$lk) {
                return ['status' => 404, 'body' => ['success' => false, 'message' => 'Không tìm thấy lịch khám']];
            }
            if (!in_array((int) $lk->MaBenhNhan, $bnIds, true)) {
                return ['status' => 403, 'body' => ['success' => false, 'message' => 'Bạn không có quyền yêu cầu hoàn tiền cho lịch khám này']];
            }
            if (!in_array($lk->trang_thai_coc, ['hoan_coc', 'can_hoan_tien'], true) || (float) ($lk->tien_coc ?? 0) <= 0) {
                return ['status' => 422, 'body' => ['success' => false, 'message' => 'Lịch khám này không thuộc diện được hoàn cọc']];
            }

            $exists = DB::table('yeu_cau_hoan_tien')
                ->where('MaLichKham', $lk->MaLichKham)
                ->whereIn('trang_thai', ['cho_xu_ly', 'dang_xu_ly', 'da_hoan_tien'])
                ->exists();
            if ($exists) {
                return ['status' => 422, 'body' => ['success' => false, 'message' => 'Lịch khám này đã có yêu cầu hoàn tiền đang xử lý']];
            }

            $maHd = DB::table('hoadon')
                ->where('MaLichKham', $lk->MaLichKham)
                ->where('LoaiHoaDon', 'dat_coc')
                ->whereNull('deleted_at')
                ->value('MaHoaDon');

            $id = DB::table('yeu_cau_hoan_tien')->insertGetId([
                'MaBenhNhan' => $lk->MaBenhNhan,
                'MaLichKham' => $lk->MaLichKham,
                'MaHoaDon' => $maHd,
                'so_tien' => $lk->tien_coc,
                'ly_do' => trim((string) ($v['ly_do'] ?? '')) ?: 'Yêu cầu hoàn tiền cọc',
                'ngan_hang' => trim($v['ngan_hang']),
                'so_tai_khoan' => trim($v['so_tai_khoan']),
                'ten_chu_tk' => trim($v['ten_chu_tk']),
                'trang_thai' => 'cho_xu_ly',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'status' => 201,
                'body' => [
                    'success' => true,
                    'message' => 'Đã gửi yêu cầu hoàn tiền cọc tới bộ phận Thu ngân',
                    'data' => DB::table('yeu_cau_hoan_tien')->where('id', $id)->first(),
                ],
            ];
        });

        return response()->json($result['body'], $result['status']);
    }

    public function inpatientAdvancesIndex(Request $request)
    {
        $bnIds = $this->linkedPatientIds($request);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $rows = DB::table('tam_ung_noi_tru as tu')
            ->leftJoin('hoadon as hd', 'tu.MaHoaDon', '=', 'hd.MaHoaDon')
            ->whereIn('tu.MaBenhNhan', $bnIds)
            ->select(
                'tu.*',
                'hd.TrangThai as HoaDonTrangThai'
            )
            ->orderByDesc('tu.id')
            ->get()
            ->map(function ($row) {
                $hdStatus = strtolower((string) ($row->HoaDonTrangThai ?? ''));
                $tuStatus = strtolower((string) ($row->trang_thai ?? ''));
                // Đồng bộ tự động với trạng thái Hóa đơn (khi Thu ngân thu tiền hoặc VNPay chốt thành công)
                if ($hdStatus === 'paid' && $tuStatus !== 'paid') {
                    $row->trang_thai = 'paid';
                } elseif (in_array($hdStatus, ['cancelled', 'da_huy'], true)) {
                    $row->trang_thai = 'cancelled';
                }
                return $row;
            });

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function inpatientAdvanceStore(Request $request)
    {
        $v = $request->validate([
            'ma_nhap_vien' => 'required|integer',
            'so_tien' => 'required|numeric|min:50000|max:500000000',
            'phuong_thuc' => 'nullable|in:vnpay,vietqr',
            'ghi_chu' => 'nullable|string|max:255',
            'app_return_url' => 'nullable|string|max:500',
        ]);

        $bnIds = $this->linkedPatientIds($request);
        $nv = DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->where('nv.MaNhapVien', $v['ma_nhap_vien'])
            ->select('nv.*', 'lk.MaBenhNhan')
            ->first();

        if (!$nv) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ nhập viện'], 404);
        }
        if (!in_array((int) $nv->MaBenhNhan, $bnIds, true)) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền đóng tạm ứng cho hồ sơ nội trú này'], 403);
        }
        $nvStatus = strtolower((string) ($nv->TrangThai ?? ''));
        if (in_array($nvStatus, ['da_xuat_vien', 'xuat_vien', 'discharged', 'cancelled', 'da_huy'], true)) {
            return response()->json(['success' => false, 'message' => 'Hồ sơ nội trú này đã xuất viện hoặc đã đóng, không thể tạo phiếu tạm ứng mới'], 422);
        }

        $method = $v['phuong_thuc'] ?? 'vietqr';
        $amount = (float) $v['so_tien'];
        $note = trim((string) ($v['ghi_chu'] ?? '')) ?: 'Tạm ứng viện phí nội trú';

        $created = DB::transaction(function () use ($nv, $amount, $method, $note) {
            $maHd = (int) DB::table('hoadon')->insertGetId([
                'MaBenhNhan' => $nv->MaBenhNhan,
                'MaLichKham' => $nv->MaLichKham,
                'MaNhapVien' => $nv->MaNhapVien,
                'LoaiHoaDon' => 'tam_ung_noi_tru',
                'TongTien' => $amount,
                'GiamBHYT' => 0,
                'SoTienPhaiTra' => $amount,
                'TrangThai' => 'pending',
                'NgayTao' => now(),
            ]);

            DB::table('ct_hoadon')->insert([
                'MaHoaDon' => $maHd,
                'Loai' => 'tam_ung_noi_tru',
                'MaThamChieu' => $nv->MaNhapVien,
                'TenHienThi' => 'Tạm ứng viện phí Nội trú #' . $nv->MaNhapVien,
                'SoLuong' => 1,
                'DonGia' => $amount,
                'ThanhTien' => $amount,
                'duoc_bhyt_chi_tra' => 0,
            ]);

            $advId = (int) DB::table('tam_ung_noi_tru')->insertGetId([
                'MaBenhNhan' => $nv->MaBenhNhan,
                'ma_nhap_vien' => $nv->MaNhapVien,
                'so_tien' => $amount,
                'phuong_thuc' => $method,
                'trang_thai' => 'pending',
                'MaHoaDon' => $maHd,
                'ghi_chu' => $note,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return ['advance' => DB::table('tam_ung_noi_tru')->where('id', $advId)->first(), 'maHoaDon' => $maHd];
        });

        $payment = $method === 'vnpay'
            ? (new VNPayController())->buildPaymentPayload($created['maHoaDon'], $amount, $request, $v['app_return_url'] ?? null)
            : $this->buildVietQrData($created['maHoaDon'], $amount);

        return response()->json([
            'success' => true,
            'message' => 'Đã tạo phiếu tạm ứng viện phí nội trú',
            'data' => [
                'advance' => $created['advance'],
                'payment' => $payment,
            ],
        ], 201);
    }

    // =========================================================================
    // 6. HEALTH TREND CHARTS: GET /benhnhan/bieu-do-suc-khoe
    // =========================================================================
    public function healthTrends(Request $request)
    {
        $reqBn = $request->filled('ma_benh_nhan') ? (int) $request->query('ma_benh_nhan') : null;
        $targetBnId = $this->resolveTargetPatientId($request, $reqBn);
        if (!$targetBnId) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền xem biểu đồ hồ sơ này'], 403);
        }

        $points = DB::table('sinh_hieu as sh')
            ->join('lichkham as lk', 'sh.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->where('lk.MaBenhNhan', $targetBnId)
            ->whereNull('lk.deleted_at')
            ->select(
                'sh.id',
                'sh.MaLichKham',
                'sh.thoi_diem_do',
                'sh.nhiet_do',
                'sh.huyet_ap_tam_thu',
                'sh.huyet_ap_tam_truong',
                'sh.nhip_tim',
                'sh.nhip_tho',
                'sh.spo2',
                'sh.can_nang',
                'sh.chieu_cao',
                'sh.bmi',
                'llv.Ngay as NgayKham',
                'bs.ChuyenKhoa',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->orderBy('sh.thoi_diem_do')
            ->limit(30)
            ->get();

        $latest = $points->last();
        $alerts = [];
        if ($latest) {
            if (($latest->huyet_ap_tam_thu ?? 0) >= 140 || ($latest->huyet_ap_tam_truong ?? 0) >= 90) {
                $alerts[] = 'Huyết áp lần đo gần nhất đang ở mức cao (≥ 140/90 mmHg), nên theo dõi định kỳ.';
            }
            if ($latest->nhiet_do !== null && (float) $latest->nhiet_do >= 38.0) {
                $alerts[] = 'Nhiệt độ cơ thể cao (≥ 38.0°C), có dấu hiệu sốt cần lưu ý.';
            }
            if ($latest->nhip_tim !== null && ((int) $latest->nhip_tim > 110 || (int) $latest->nhip_tim < 50)) {
                $alerts[] = 'Nhịp tim nằm ngoài ngưỡng nghỉ ngơi bình thường (50–110 lần/phút).';
            }
            if ($latest->spo2 !== null && (int) $latest->spo2 < 95) {
                $alerts[] = 'SpO2 dưới 95%, cần tham khảo ý kiến bác sĩ.';
            }
            if ($latest->bmi !== null && ((float) $latest->bmi >= 25 || (float) $latest->bmi < 18.5)) {
                $alerts[] = 'Chỉ số BMI nằm ngoài ngưỡng bình thường (18.5 – 24.9).';
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'MaBenhNhan' => $targetBnId,
                'latest' => $latest,
                'alerts' => $alerts,
                'history' => $points,
            ],
        ]);
    }

    // =========================================================================
    // 7. PHARMACY DISPENSING & HOME DELIVERY: /benhnhan/don-thuoc-giao-nhan
    // =========================================================================
    public function pharmacyDeliveriesIndex(Request $request)
    {
        $bnIds = $this->linkedPatientIds($request);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $prescriptions = DB::table('donthuoc as dt')
            ->join('lichkham as lk', 'dt.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('don_giao_thuoc as dg', 'dt.MaDonThuoc', '=', 'dg.MaToaThuoc')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereNull('dt.deleted_at')
            ->select(
                'dt.MaDonThuoc',
                'dt.MaLichKham',
                'dt.NgayKe',
                'dt.trang_thai as trang_thai_don',
                'lk.MaBenhNhan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.diachi as DiaChiMacDinh',
                'bn.sdt_lien_he as SdtMacDinh',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa',
                'dg.id as giao_thuoc_id',
                'dg.hinh_thuc',
                'dg.dia_chi_giao',
                'dg.sdt_nhan',
                'dg.quay_nhan',
                'dg.trang_thai as trang_thai_giao',
                'dg.phi_giao_hang',
                'dg.ghi_chu',
                'dg.updated_at as delivery_updated_at'
            )
            ->orderByDesc('dt.MaDonThuoc')
            ->limit(30)
            ->get();

        $rxIds = $prescriptions->pluck('MaDonThuoc')->all();
        $medsByRx = collect();
        if (!empty($rxIds)) {
            $medsByRx = DB::table('ct_donthuoc as ct')
                ->join('thuoc as t', 'ct.MaThuoc', '=', 't.MaThuoc')
                ->whereIn('ct.MaDonThuoc', $rxIds)
                ->select(
                    'ct.MaDonThuoc',
                    't.TenThuoc',
                    't.DonViTinh',
                    'ct.SoLuong',
                    'ct.LieuDung'
                )
                ->get()
                ->groupBy('MaDonThuoc');
        }

        $enriched = $prescriptions->map(function ($rx) use ($medsByRx) {
            $meds = $medsByRx->get($rx->MaDonThuoc, collect())->values();
            $rxStatus = strtolower((string) ($rx->trang_thai_don ?? ''));
            $delivStatus = strtolower((string) ($rx->trang_thai_giao ?? ''));

            $dispensedAtCounter = in_array($rxStatus, ['da_phat', 'da_cap_phat'], true);
            $lockedByPharmacy = $dispensedAtCounter
                || in_array($rxStatus, ['cancelled', 'da_huy'], true)
                || in_array($delivStatus, ['dang_soan', 'san_sang_tai_quay', 'dang_giao', 'da_nhan'], true);

            return (object) array_merge((array) $rx, [
                'SoLoaiThuoc' => $meds->count(),
                'DanhSachThuoc' => $meds,
                'da_cap_phat' => $dispensedAtCounter,
                'co_the_cap_nhat' => !$lockedByPharmacy,
            ]);
        });

        return response()->json(['success' => true, 'data' => $enriched]);
    }

    public function pharmacyDeliveryStore(Request $request)
    {
        $v = $request->validate([
            'ma_don_thuoc' => 'required|integer',
            'hinh_thuc' => 'required|in:nhan_tai_quay,giao_tan_nha',
            'dia_chi_giao' => 'required_if:hinh_thuc,giao_tan_nha|nullable|string|max:255',
            'sdt_nhan' => 'required_if:hinh_thuc,giao_tan_nha|nullable|string|max:20',
            'ghi_chu' => 'nullable|string|max:255',
        ]);

        $bnIds = $this->linkedPatientIds($request);

        $result = DB::transaction(function () use ($v, $bnIds) {
            $dt = DB::table('donthuoc as dt')
                ->join('lichkham as lk', 'dt.MaLichKham', '=', 'lk.MaLichKham')
                ->where('dt.MaDonThuoc', $v['ma_don_thuoc'])
                ->whereNull('dt.deleted_at')
                ->select('dt.*', 'lk.MaBenhNhan')
                ->lockForUpdate()
                ->first();

            if (!$dt) {
                return ['status' => 404, 'body' => ['success' => false, 'message' => 'Không tìm thấy đơn thuốc']];
            }
            if (!in_array((int) $dt->MaBenhNhan, $bnIds, true)) {
                return ['status' => 403, 'body' => ['success' => false, 'message' => 'Bạn không có quyền thao tác đơn thuốc này']];
            }

            $rxStatus = strtolower((string) ($dt->trang_thai ?? ''));
            if (in_array($rxStatus, ['da_phat', 'da_cap_phat'], true)) {
                return ['status' => 422, 'body' => ['success' => false, 'message' => 'Đơn thuốc này đã được Dược sĩ cấp phát, không thể thay đổi giao nhận']];
            }
            if (in_array($rxStatus, ['cancelled', 'da_huy'], true)) {
                return ['status' => 422, 'body' => ['success' => false, 'message' => 'Đơn thuốc này đã bị hủy']];
            }

            $existing = DB::table('don_giao_thuoc')
                ->where('MaToaThuoc', $dt->MaDonThuoc)
                ->lockForUpdate()
                ->first();

            if ($existing && in_array(strtolower((string) $existing->trang_thai), ['dang_soan', 'san_sang_tai_quay', 'dang_giao', 'da_nhan'], true)) {
                return ['status' => 422, 'body' => ['success' => false, 'message' => 'Đơn thuốc đang được Dược sĩ soạn/giao hoặc đã nhận, không thể chỉnh sửa']];
            }

            $fee = $v['hinh_thuc'] === 'giao_tan_nha' ? 25000 : 0;
            $counter = $v['hinh_thuc'] === 'nhan_tai_quay' ? 'Quầy Nhà Thuốc số 1' : null;

            $payload = [
                'MaBenhNhan' => $dt->MaBenhNhan,
                'MaLichKham' => $dt->MaLichKham,
                'MaToaThuoc' => $dt->MaDonThuoc,
                'hinh_thuc' => $v['hinh_thuc'],
                'dia_chi_giao' => $v['hinh_thuc'] === 'giao_tan_nha' ? trim((string) ($v['dia_chi_giao'] ?? '')) : null,
                'sdt_nhan' => $v['hinh_thuc'] === 'giao_tan_nha' ? trim((string) ($v['sdt_nhan'] ?? '')) : null,
                'quay_nhan' => $counter,
                'trang_thai' => 'cho_soan',
                'phi_giao_hang' => $fee,
                'ghi_chu' => trim((string) ($v['ghi_chu'] ?? '')) ?: null,
                'updated_at' => now(),
            ];

            if ($existing) {
                DB::table('don_giao_thuoc')->where('id', $existing->id)->update($payload);
                $id = $existing->id;
            } else {
                $payload['created_at'] = now();
                $id = DB::table('don_giao_thuoc')->insertGetId($payload);
            }

            return [
                'status' => 201,
                'body' => [
                    'success' => true,
                    'message' => $v['hinh_thuc'] === 'giao_tan_nha'
                        ? 'Đã đăng ký giao thuốc tận nhà thành công'
                        : 'Đã đăng ký nhận thuốc tại Quầy Nhà Thuốc số 1',
                    'data' => DB::table('don_giao_thuoc')->where('id', $id)->first(),
                ],
            ];
        });

        return response()->json($result['body'], $result['status']);
    }

    // =========================================================================
    // 8. VIDEO CALL TELEMEDICINE: /benhnhan/video-call
    // =========================================================================
    public function videoCallIndex(Request $request)
    {
        $bnIds = $this->linkedPatientIds($request);
        if (empty($bnIds)) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $rows = DB::table('lich_tu_van_video as vc')
            ->join('benhnhan as bn', 'vc.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('bacsi as bs', 'vc.MaBacSi', '=', 'bs.MaBacSi')
            ->whereIn('vc.MaBenhNhan', $bnIds)
            ->select(
                'vc.*',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa'
            )
            ->orderByDesc('vc.id')
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function videoCallStore(Request $request)
    {
        $v = $request->validate([
            'ma_benh_nhan' => 'nullable|integer',
            'ma_bac_si' => 'required|integer|exists:bacsi,MaBacSi',
            'ngay_hen' => 'required|date|after_or_equal:today',
            'gio_bat_dau' => 'required|string|max:10',
            'ly_do_kham' => 'required|string|max:500',
        ]);

        $targetBnId = $this->resolveTargetPatientId($request, isset($v['ma_benh_nhan']) ? (int) $v['ma_benh_nhan'] : null);
        if (!$targetBnId) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền đặt lịch Video Call cho hồ sơ này'], 403);
        }

        $ngayHen = (string) $v['ngay_hen'];
        $gioBatDau = trim((string) $v['gio_bat_dau']);
        $maBacSi = (int) $v['ma_bac_si'];
        $lyDo = trim((string) $v['ly_do_kham']);

        $result = DB::transaction(function () use ($targetBnId, $maBacSi, $ngayHen, $gioBatDau, $lyDo) {
            // 1. Chống trùng khung giờ trên cùng Bác sĩ
            $doctorBusy = DB::table('lich_tu_van_video')
                ->where('MaBacSi', $maBacSi)
                ->where('ngay_hen', $ngayHen)
                ->where('gio_bat_dau', $gioBatDau)
                ->whereNotIn('trang_thai', ['da_huy', 'hoan_thanh'])
                ->lockForUpdate()
                ->exists();
            if ($doctorBusy) {
                return [
                    'status' => 422,
                    'body' => ['success' => false, 'message' => 'Bác sĩ đã có lịch Video Call khác vào khung giờ này, vui lòng chọn giờ khác'],
                ];
            }

            // 2. Chống trùng khung giờ trên cùng Bệnh nhân
            $patientBusy = DB::table('lich_tu_van_video')
                ->where('MaBenhNhan', $targetBnId)
                ->where('ngay_hen', $ngayHen)
                ->where('gio_bat_dau', $gioBatDau)
                ->whereNotIn('trang_thai', ['da_huy', 'hoan_thanh'])
                ->lockForUpdate()
                ->exists();
            if ($patientBusy) {
                return [
                    'status' => 422,
                    'body' => ['success' => false, 'message' => 'Bạn đã có một lịch Video Call khác vào khung giờ này'],
                ];
            }

            $roomCode = 'MEDICORE-VC-' . strtoupper(Str::random(10));
            $joinUrl = 'https://meet.jit.si/' . $roomCode;

            $id = DB::table('lich_tu_van_video')->insertGetId([
                'MaBenhNhan' => $targetBnId,
                'MaBacSi' => $maBacSi,
                'ngay_hen' => $ngayHen,
                'gio_bat_dau' => $gioBatDau,
                'ly_do_kham' => $lyDo,
                'room_code' => $roomCode,
                'join_url' => $joinUrl,
                'trang_thai' => 'san_sang',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'status' => 201,
                'body' => [
                    'success' => true,
                    'message' => 'Đã tạo lịch khám Video Call thành công',
                    'data' => DB::table('lich_tu_van_video')->where('id', $id)->first(),
                ],
            ];
        });

        if ($result['status'] === 201) {
            $docAccId = DB::table('bacsi')->where('MaBacSi', $maBacSi)->value('MaTaiKhoan');
            if ($docAccId) {
                NotificationService::send(
                    (int) $docAccId,
                    'thong_bao_chung',
                    'Lịch khám Video Call mới',
                    "Ngày {$ngayHen} lúc {$gioBatDau} • Lý do: " . mb_substr($lyDo, 0, 100)
                );
            }
        }

        return response()->json($result['body'], $result['status']);
    }

    public function videoCallCancel(Request $request, int $id)
    {
        $bnIds = $this->linkedPatientIds($request);

        $result = DB::transaction(function () use ($id, $bnIds) {
            $row = DB::table('lich_tu_van_video')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();
            if (!$row) {
                return ['status' => 404, 'body' => ['success' => false, 'message' => 'Không tìm thấy lịch Video Call'], 'row' => null];
            }
            if (!in_array((int) $row->MaBenhNhan, $bnIds, true)) {
                return ['status' => 403, 'body' => ['success' => false, 'message' => 'Bạn không có quyền hủy lịch Video Call này'], 'row' => null];
            }
            if (in_array(strtolower((string) $row->trang_thai), ['hoan_thanh', 'da_huy', 'dang_goi', 'dang_kham'], true)) {
                return ['status' => 422, 'body' => ['success' => false, 'message' => 'Không thể hủy lịch Video Call ở trạng thái hiện tại'], 'row' => null];
            }

            DB::table('lich_tu_van_video')->where('id', $id)->update([
                'trang_thai' => 'da_huy',
                'updated_at' => now(),
            ]);

            return ['status' => 200, 'body' => ['success' => true, 'message' => 'Đã hủy lịch khám Video Call'], 'row' => $row];
        });

        if ($result['status'] === 200 && !empty($result['row']?->MaBacSi)) {
            $docAccId = DB::table('bacsi')->where('MaBacSi', $result['row']->MaBacSi)->value('MaTaiKhoan');
            if ($docAccId) {
                NotificationService::send(
                    (int) $docAccId,
                    'thong_bao_chung',
                    'Bệnh nhân đã hủy lịch Video Call',
                    "Lịch ngày {$result['row']->ngay_hen} lúc {$result['row']->gio_bat_dau} đã được hủy."
                );
            }
        }

        return response()->json($result['body'], $result['status']);
    }

    // =========================================================================
    // 9. VIETQR MULTI-CHANNEL PAYMENT: POST /benhnhan/vietqr/tao-ma
    // =========================================================================
    private function buildVietQrData(int $maHoaDon, float $amount): array
    {
        $bankId = (string) env('VIETQR_BANK_ID', 'VCB');
        $accountNo = (string) env('VIETQR_ACCOUNT_NO', '1029384756');
        $accountName = (string) env('VIETQR_ACCOUNT_NAME', 'BENH VIEN DA KHOA MEDICORE');
        $addInfo = 'MEDICORE HD' . $maHoaDon;
        $amountInt = (int) round($amount);
        $qrPayload = "VIETQR|{$bankId}|{$accountNo}|{$amountInt}|{$addInfo}";
        $qrImageUrl = sprintf(
            'https://img.vietqr.io/image/%s-%s-compact2.png?amount=%d&addInfo=%s&accountName=%s',
            urlencode($bankId),
            urlencode($accountNo),
            $amountInt,
            urlencode($addInfo),
            urlencode($accountName)
        );

        return [
            'MaHoaDon' => $maHoaDon,
            'bank_id' => $bankId,
            'account_no' => $accountNo,
            'account_name' => $accountName,
            'amount' => $amountInt,
            'transfer_content' => $addInfo,
            'qr_payload' => $qrPayload,
            'qr_image_url' => $qrImageUrl,
        ];
    }

    public function generateVietQr(Request $request)
    {
        $v = $request->validate([
            'ma_hoa_don' => 'required|integer',
        ]);

        $bnIds = $this->linkedPatientIds($request);
        $hd = DB::table('hoadon')
            ->where('MaHoaDon', $v['ma_hoa_don'])
            ->whereNull('deleted_at')
            ->first();

        if (!$hd) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hóa đơn'], 404);
        }
        if (!in_array((int) $hd->MaBenhNhan, $bnIds, true)) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền tạo mã VietQR cho hóa đơn này'], 403);
        }
        if ($hd->TrangThai === 'paid') {
            return response()->json(['success' => false, 'message' => 'Hóa đơn này đã được thanh toán'], 422);
        }

        $amount = (float) ($hd->SoTienPhaiTra ?? $hd->TongTien ?? 0);
        if ($amount < 1000) {
            return response()->json(['success' => false, 'message' => 'Số tiền hóa đơn không hợp lệ'], 422);
        }

        return response()->json([
            'success' => true,
            'data' => $this->buildVietQrData((int) $hd->MaHoaDon, $amount),
        ]);
    }
}
