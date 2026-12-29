<?php

namespace App\Http\Controllers\benhnhan;

use App\Http\Controllers\Controller;
use App\Models\ChiTietLichKham;
use App\Models\DichVu;
use App\Models\LichKham;
use App\Models\LichLamViec;
use App\Http\Controllers\ChinhSachVaTaiKhamController;
use App\Services\AuditLogger;
use App\Services\SlotService;
use Illuminate\Http\Request;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class LichKhamController extends Controller
{
    private function currentAccount(Request $request)
    {
        $cached = $request->attributes->get('auth_account');
        if ($cached) {
            return $cached;
        }

        $token = $request->bearerToken();

        if (!$token) {
            return null;
        }

        return \App\Services\TokenSecurityService::findAccountByAccessToken($token);
    }

    private function currentPatientId(Request $request): ?int
    {
        $account = $this->currentAccount($request);

        if (!$account) {
            return null;
        }

        $patient = DB::table('benhnhan')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->orderByDesc('la_mac_dinh')
            ->orderBy('MaBenhNhan')
            ->first();

        if ($patient) {
            return $patient->MaBenhNhan;
        }

        if (!in_array($account->VaiTro, ['BenhNhan', 'user'], true)) {
            return null;
        }

        return DB::table('benhnhan')->insertGetId([
            'MaTaiKhoan' => $account->MaTaiKhoan,
            'ho' => '',
            'ten' => $account->sdt ?? 'Benh nhan',
        ]);
    }

    private function currentDoctorId(Request $request): ?int
    {
        $account = $this->currentAccount($request);

        if (!$account) {
            return null;
        }

        $doctor = DB::table('bacsi')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->first();

        return $doctor?->MaBacSi;
    }

    private function timeValue($value): ?string
    {
        if ($value === null) {
            return null;
        }

        return is_string($value) ? $value : $value->format('H:i:s');
    }

    private function dateValue($value): ?string
    {
        if ($value === null) {
            return null;
        }

        return is_string($value) ? substr($value, 0, 10) : $value->format('Y-m-d');
    }

    private function khoaTheoChuyenKhoa(?string $chuyenKhoa)
    {
        if (!$chuyenKhoa) {
            return null;
        }

        $khoaArr = Cache::remember('catalog_khoa_arr_v2', 300, function () {
            return DB::table('khoa')
                ->select('MaKhoa', 'TenKhoa')
                ->get()
                ->map(fn ($k) => ['MaKhoa' => (int) $k->MaKhoa, 'TenKhoa' => (string) $k->TenKhoa])
                ->all();
        });

        foreach ($khoaArr as $k) {
            if (($k['TenKhoa'] ?? '') === $chuyenKhoa) {
                return (object) $k;
            }
        }

        return null;
    }

    private function formatAppointment(LichKham $lich, ?object $preloadedSlot = null, bool $slotPreloaded = false): array
    {
        $lich->loadMissing([
            'benhNhan.taiKhoan',
            'lichLamViec.bacSi',
            'lichLamViec.caKham',
            'lichLamViec.phongKham',
            'chiTietLichKham.dichVu',
            'ketLuanKham.benh',
            'donThuoc.chiTiet.thuoc',
            'phieuChiDinh.bacSi.lichLamViec.phongKham',
            'phieuChiDinh.chiTiet.dichVu.khoa'
        ]);

        $benhNhan = $lich->benhNhan;
        $taiKhoan = $benhNhan?->taiKhoan;
        $lichLamViec = $lich->lichLamViec;
        $bacSi = $lichLamViec?->bacSi;
        $khoa = $this->khoaTheoChuyenKhoa($bacSi?->ChuyenKhoa);
        $caKham = $lichLamViec?->caKham;
        $phongKham = $lichLamViec?->phongKham;
        $bookedSlot = $slotPreloaded
            ? $preloadedSlot
            : DB::table('slot_kham')
                ->where('MaLichKham', $lich->MaLichKham)
                ->first();

        $gioDuKien = null;
        if ($bookedSlot && !empty($bookedSlot->gio_bat_dau)) {
            $gioDuKien = substr((string) $bookedSlot->gio_bat_dau, 0, 5);
        } elseif ($caKham && !empty($caKham->GioBatDau) && $lich->SoThuTu !== null) {
            try {
                $offsetMin = max(0, ((int) $lich->SoThuTu) - 1) * 15;
                $gioDuKien = \Carbon\Carbon::parse($caKham->GioBatDau)->addMinutes($offsetMin)->format('H:i');
            } catch (\Throwable $e) {
                $gioDuKien = substr((string) $caKham->GioBatDau, 0, 5);
            }
        } elseif ($caKham && !empty($caKham->GioBatDau)) {
            $gioDuKien = substr((string) $caKham->GioBatDau, 0, 5);
        }

        // Kiểm tra quá giờ khám (tính theo ngày + giờ kết thúc slot hoặc giờ kết thúc ca khám)
        $ngayKhamStr = $this->dateValue($lichLamViec->Ngay ?? null);
        $gioKetThucStr = $bookedSlot && !empty($bookedSlot->gio_ket_thuc)
            ? $this->timeValue($bookedSlot->gio_ket_thuc)
            : ($caKham && !empty($caKham->GioKetThuc) ? $this->timeValue($caKham->GioKetThuc) : null);

        $daQuaGio = false;
        if (
            $ngayKhamStr &&
            in_array($lich->TrangThai, ['pending', 'confirmed', 'vang_mat', 'no-show'], true) &&
            empty($lich->ThoiDiemCheckIn)
        ) {
            try {
                $endStr = $ngayKhamStr . ' ' . ($gioKetThucStr ?: '23:59:59');
                $endAt = \Carbon\Carbon::parse($endStr);
                if (now()->greaterThan($endAt)) {
                    $daQuaGio = true;
                }
            } catch (\Throwable $e) {
                // ignore parse errors
            }
        }

        $tienCoc = (float) ($lich->tien_coc ?? 0);
        $trangThaiCoc = $lich->trang_thai_coc;
        $matTienCoc = ($trangThaiCoc === 'mat_coc');

        // Nếu đã qua giờ khám mà bệnh nhân chưa check-in & đã đóng tiền cọc -> tự động chuyển mất cọc & gửi thông báo 1 lần
        if ($daQuaGio && $tienCoc > 0 && in_array($trangThaiCoc, ['da_coc', 'da_thu'], true)) {
            $trangThaiCoc = 'mat_coc';
            $matTienCoc = true;
            try {
                $affected = DB::table('lichkham')
                    ->where('MaLichKham', $lich->MaLichKham)
                    ->whereIn('trang_thai_coc', ['da_coc', 'da_thu'])
                    ->update(['trang_thai_coc' => 'mat_coc']);
                if ($affected > 0 && $benhNhan && !empty($benhNhan->MaTaiKhoan)) {
                    \App\Services\NotificationService::send(
                        (int) $benhNhan->MaTaiKhoan,
                        'thong_bao_chung',
                        'Trễ giờ khám & mất tiền cọc - #' . $lich->MaLichKham,
                        'Lịch khám #' . $lich->MaLichKham . ' ngày ' . $ngayKhamStr
                            . ($gioKetThucStr ? ' (kết thúc ' . substr($gioKetThucStr, 0, 5) . ')' : '')
                            . ' đã quá giờ khám nhưng bạn chưa đến. Tiền cọc '
                            . number_format($tienCoc, 0, ',', '.') . ' đ bị mất theo chính sách bệnh viện.',
                        true
                    );
                }
            } catch (\Throwable $e) {
                // không làm gián đoạn trả dữ liệu danh sách
            }
        }

        $thongBaoTreGio = null;
        if ($daQuaGio || $matTienCoc) {
            $gioLabel = $gioKetThucStr ? substr($gioKetThucStr, 0, 5) : '';
            if ($matTienCoc && $tienCoc > 0) {
                $thongBaoTreGio = 'Đã quá giờ khám'
                    . ($gioLabel ? " ({$gioLabel} {$ngayKhamStr})" : '')
                    . ' — Bạn đã trễ hẹn và mất tiền cọc '
                    . number_format($tienCoc, 0, ',', '.') . ' đ theo chính sách bệnh viện.';
            } else {
                $thongBaoTreGio = 'Đã quá giờ khám'
                    . ($gioLabel ? " ({$gioLabel} {$ngayKhamStr})" : '')
                    . ' — Bạn đã trễ lịch khám. Nếu có tiền cọc sẽ không được hoàn lại; vui lòng đặt lịch mới.';
            }
        }

        return [
            'MaLichKham' => $lich->MaLichKham,
            'MaQR' => null,
            'MaBenhNhan' => $lich->MaBenhNhan,
            'MaLichLamViec' => $lich->MaLichLamViec,
            'SoThuTu' => $lich->SoThuTu,
            'gio_du_kien' => $gioDuKien,
            'da_qua_gio' => $daQuaGio,
            'mat_tien_coc' => $matTienCoc,
            'thong_bao_tre_gio' => $thongBaoTreGio,
            'TrangThai' => $lich->TrangThai,
            'TrangThaiThanhToan' => $lich->TrangThaiThanhToan,
            'TongTien' => (float) ($lich->TongTien ?? 0),
            'LoaiKham' => $lich->loai_kham ?? 'moi',
            'LaUuTien' => (bool) ($lich->la_uu_tien ?? false),
            'DoiTuongUuTien' => $lich->doi_tuong_uu_tien,
            'LyDoKham' => $lich->ly_do_kham ?? null,
            'LyDoHuy' => $lich->ly_do_huy ?? null,
            'KhungGioSlot' => $bookedSlot ? [
                'id' => $bookedSlot->id,
                'gio_bat_dau' => $this->timeValue($bookedSlot->gio_bat_dau),
                'gio_ket_thuc' => $this->timeValue($bookedSlot->gio_ket_thuc),
            ] : null,
            'tien_coc' => $tienCoc,
            'trang_thai_coc' => $trangThaiCoc,
            'BenhNhan' => $benhNhan ? [
                'MaBenhNhan' => $benhNhan->MaBenhNhan,
                'HoTen' => trim($benhNhan->ho . ' ' . $benhNhan->ten),
                'Ho' => $benhNhan->ho,
                'Ten' => $benhNhan->ten,
                'NgaySinh' => $this->dateValue($benhNhan->ngaysinh),
                'GioiTinh' => $benhNhan->gioitinh,
                'CCCD' => $benhNhan->cccd,
                'DiaChi' => $benhNhan->diachi,
                'BHYT' => $benhNhan->BHYT,
                'Email' => $taiKhoan?->email,
                'SoDienThoai' => $taiKhoan?->sdt,
            ] : null,
            'Ngay' => $this->dateValue($lichLamViec?->Ngay),
            'TenCa' => $caKham?->TenCa,
            'GioBatDau' => $this->timeValue($caKham?->GioBatDau),
            'GioKetThuc' => $this->timeValue($caKham?->GioKetThuc),
            'TenBacSi' => $bacSi ? trim($bacSi->ho . ' ' . $bacSi->ten) : null,
            'MaKhoa' => $khoa?->MaKhoa,
            'TenKhoa' => $khoa?->TenKhoa,
            'ChuyenKhoa' => $bacSi?->ChuyenKhoa,
            'TenPhong' => $phongKham?->TenPhong,
            'KhuPhong' => $phongKham?->Khu,
            'TangPhong' => $phongKham?->Tang ?: (preg_match('/(\d)\d{2}/', (string) ($phongKham?->TenPhong ?? ''), $m) ? 'Tầng ' . $m[1] : 'Tầng 1'),
            'LoaiHinhKham' => (str_contains((string) ($lich->ly_do_kham ?? ''), '[Có BHYT]') || !empty($benhNhan?->BHYT)) ? 'bhyt' : 'dich_vu',
            'LoaiHinhKhamLabel' => (str_contains((string) ($lich->ly_do_kham ?? ''), '[Có BHYT]') || !empty($benhNhan?->BHYT)) ? 'Bảo hiểm y tế (BHYT)' : 'Dịch vụ / Không BHYT',
            'HuongDanDieuHuong' => (str_contains((string) ($lich->ly_do_kham ?? ''), '[Có BHYT]') || !empty($benhNhan?->BHYT))
                ? 'Đã cấp STT #' . ($lich->SoThuTu ?? '-') . ' — Vui lòng đến thẳng ' . ($phongKham?->TenPhong ?? 'phòng khám') . ' trước giờ hẹn 10–15 phút và mang theo CCCD + Thẻ BHYT để đối chiếu (không cần quét QR check-in).'
                : 'Đã cấp STT #' . ($lich->SoThuTu ?? '-') . ' — Vui lòng đến thẳng khu vực chờ trước cửa ' . ($phongKham?->TenPhong ?? 'phòng khám') . ' trước giờ hẹn 10–15 phút (không cần quét QR hay xếp hàng check-in).',
            'DichVu' => $lich->chiTietLichKham->map(fn ($ct) => [
                'MaDichVu' => $ct->MaDichVu,
                'TenDichVu' => $ct->dichVu?->TenDichVu,
                'SoLuong' => $ct->SoLuong,
                'Gia' => (float) ($ct->DonGia ?? 0),
                'ThanhTien' => (float) ($ct->ThanhTien ?? 0),
                'MoTa' => $ct->MOTA,
                'TrangThaiDuyet' => $ct->TRANGTHAIDUYET,
            ])->values(),
            'ThoiDiemCheckIn' => $lich->ThoiDiemCheckIn,
            'ThoiDiemCheckOut' => $lich->ThoiDiemCheckOut,
            'KetLuan' => $lich->ketLuanKham ? [
                'MaKetLuan' => $lich->ketLuanKham->MaKetLuanKham ?? $lich->ketLuanKham->MaKetLuan,
                'MaBenh' => $lich->ketLuanKham->MaBenh,
                'TenBenh' => $lich->ketLuanKham->benh?->TenBenh,
                'ChanDoan' => $lich->ketLuanKham->ChanDoan,
                'TinhTrang' => $lich->ketLuanKham->TinhTrang,
                'HuongDieuTri' => $lich->ketLuanKham->HuongDieuTri,
                'NgayKetLuan' => $lich->ketLuanKham->NgayKetLuan,
            ] : null,
            'DonThuoc' => $lich->donThuoc ? [
                'MaDonThuoc' => $lich->donThuoc->MaDonThuoc,
                'NgayKe' => $lich->donThuoc->NgayKe,
                'trang_thai' => $lich->donThuoc->trang_thai ?? 'cho_cap',
                'nguon_cap_thuoc' => $lich->donThuoc->nguon_cap_thuoc ?? 'tu_tuc_benh_vien',
                'ChiTiet' => $lich->donThuoc->chiTiet->map(fn ($ct) => [
                    'TenThuoc' => $ct->thuoc?->TenThuoc,
                    'HamLuong' => $ct->thuoc?->HamLuong,
                    'DonViTinh' => $ct->thuoc?->DonViTinh,
                    'SoLuong' => $ct->SoLuong,
                    'LieuDung' => $ct->LieuDung,
                ]),
            ] : null,
            'PhieuChiDinh' => $lich->phieuChiDinh->map(fn ($phieu) => [
                'MaPhieu' => $phieu->MaPhieu,
                'TrangThai' => $phieu->TrangThai,
                'NgayChiDinh' => $phieu->NgayChiDinh,
                'BacSiYeuCau' => $bacSi ? trim($bacSi->ho . ' ' . $bacSi->ten) : null,
                'ChuyenKhoaYeuCau' => $bacSi?->ChuyenKhoa,
                'BacSiThucHien' => $phieu->bacSi ? trim($phieu->bacSi->ho . ' ' . $phieu->bacSi->ten) : null,
                'ChuyenKhoaBacSiThucHien' => $phieu->bacSi?->ChuyenKhoa,
                'TenPhongXetNghiem' => $phieu->bacSi?->lichLamViec?->first()?->phongKham?->TenPhong,
                'KhuPhongXetNghiem' => $phieu->bacSi?->lichLamViec?->first()?->phongKham?->Khu,
                'GhiChu' => $phieu->GhiChu,
                'ChiTiet' => $phieu->chiTiet->map(fn ($ct) => [
                    'MaChiTietPhieu' => $ct->MaChiTietPhieu,
                    'TenDichVu' => $ct->dichVu?->TenDichVu,
                    'MaDichVu' => $ct->dichVu?->MaDichVu,
                    'TenKhoa' => $ct->dichVu?->khoa?->TenKhoa,
                    'Gia' => (float) ($ct->dichVu?->Gia ?? 0),
                    'TrangThai' => $ct->TrangThai,
                    'KetQua' => $ct->KetQua,
                    'ChiSo' => $ct->ChiSo,
                    'NgayCoKetQua' => $ct->NgayCoKetQua,
                ])->values(),
            ])->values(),
        ];
    }

    /**
     * Lay danh sach lich lam viec con cho trong de benh nhan chon.
     */
    public function getAvailableSchedules(Request $request)
    {
        try {
            $validated = $request->validate([
                'ngay_bat_dau' => 'required|date',
                'ngay_ket_thuc' => 'required|date|after_or_equal:ngay_bat_dau',
                'ma_khoa' => 'nullable|integer',
                'ma_bac_si' => 'nullable|integer',
            ]);

            SlotService::cleanupExpiredSlots();
            $todayStr = now()->toDateString();
            $currentTimeStr = now()->format('H:i:s');
            $kenhFilter = $request->query('kenh', 'online');

            $query = DB::table('lichlamviec as llv')
                ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
                ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
                ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
                ->where(function ($q) {
                    $q->whereNull('llv.trang_thai')->orWhere('llv.trang_thai', '!=', 'da_huy');
                })
                ->where('llv.Ngay', '>=', $todayStr)
                ->whereBetween('llv.Ngay', [$validated['ngay_bat_dau'], $validated['ngay_ket_thuc']])
                ->where(function ($q) {
                    $q->whereNull('ck.TrangThai')->orWhere('ck.TrangThai', '!=', 'inactive');
                });

            if (!empty($validated['ma_khoa'])) {
                $tenKhoaFilter = DB::table('khoa')
                    ->where('MaKhoa', $validated['ma_khoa'])
                    ->value('TenKhoa');
                $query->where(function ($sub) use ($validated, $tenKhoaFilter) {
                    $sub->where('bs.MaKhoa', (int) $validated['ma_khoa']);
                    if ($tenKhoaFilter) {
                        $sub->orWhere('bs.ChuyenKhoa', $tenKhoaFilter);
                    }
                });
            }

            if (!empty($validated['ma_bac_si'])) {
                $query->where('llv.MaBacSi', (int) $validated['ma_bac_si']);
            }

            $rows = $query
                ->select(
                    'llv.MaLichLamViec',
                    'llv.MaBacSi',
                    'llv.Ngay',
                    'llv.MaCa',
                    'bs.ho',
                    'bs.ten',
                    'bs.BangCap',
                    'bs.KinhNghiem',
                    'bs.la_truong_khoa',
                    'bs.MaKhoa as BsMaKhoa',
                    'bs.ChuyenKhoa',
                    'ck.TenCa',
                    'ck.GioBatDau',
                    'ck.GioKetThuc',
                    'ck.SoLuongToiDa',
                    'pk.TenPhong'
                )
                ->orderBy('llv.Ngay')
                ->orderBy('llv.MaCa')
                ->get();

            if ($rows->isEmpty()) {
                return response()->json(['success' => true, 'data' => []], 200);
            }

            // 1. Nạp danh mục khoa 1 lần duy nhất dạng mảng thuần (an toàn với cache unserialize)
            $khoaArr = Cache::remember('catalog_khoa_arr_v2', 300, function () {
                return DB::table('khoa')
                    ->select('MaKhoa', 'TenKhoa')
                    ->get()
                    ->map(fn ($k) => ['MaKhoa' => (int) $k->MaKhoa, 'TenKhoa' => (string) $k->TenKhoa])
                    ->all();
            });
            $khoaById = [];
            $khoaByName = [];
            foreach ($khoaArr as $k) {
                $khoaById[$k['MaKhoa']] = $k;
                $khoaByName[mb_strtolower(trim($k['TenKhoa']))] = $k;
            }

            $scheduleIds = $rows->pluck('MaLichLamViec')->all();

            // 2. Đếm tổng lịch đã đặt (khác cancelled) cho toàn bộ lịch trong 1 query GROUP BY
            $bookedCounts = DB::table('lichkham')
                ->whereIn('MaLichLamViec', $scheduleIds)
                ->whereNull('deleted_at')
                ->where('TrangThai', '!=', 'cancelled')
                ->groupBy('MaLichLamViec')
                ->select('MaLichLamViec', DB::raw('COUNT(*) as cnt'))
                ->pluck('cnt', 'MaLichLamViec');

            // 3. Thống kê slot_kham 1 lần duy nhất cho toàn bộ lịch
            $freeSlotCond = $kenhFilter === 'online'
                ? "SUM(CASE WHEN trang_thai = 'trong' AND kenh = 'online' THEN 1 ELSE 0 END)"
                : "SUM(CASE WHEN trang_thai = 'trong' THEN 1 ELSE 0 END)";
            $slotStats = DB::table('slot_kham')
                ->whereIn('MaLichLamViec', $scheduleIds)
                ->groupBy('MaLichLamViec')
                ->select(
                    'MaLichLamViec',
                    DB::raw('COUNT(*) as total_slots'),
                    DB::raw("{$freeSlotCond} as free_slots")
                )
                ->get()
                ->keyBy('MaLichLamViec');

            // Sinh slot cho các ca HÔM NAY còn hiệu lực mà chưa có slot
            $generatedToday = false;
            foreach ($rows as $row) {
                $dStr = $this->dateValue($row->Ngay);
                $endStr = $this->timeValue($row->GioKetThuc);
                if ($dStr === $todayStr && ($endStr === null || $endStr > $currentTimeStr)) {
                    $st = $slotStats->get($row->MaLichLamViec);
                    if (!$st || (int) $st->total_slots === 0) {
                        SlotService::generateForSchedule((int) $row->MaLichLamViec);
                        $generatedToday = true;
                    }
                }
            }
            if ($generatedToday) {
                SlotService::cleanupExpiredSlots();
                $todayIds = $rows->filter(fn ($r) => $this->dateValue($r->Ngay) === $todayStr)->pluck('MaLichLamViec')->all();
                if (!empty($todayIds)) {
                    $refreshed = DB::table('slot_kham')
                        ->whereIn('MaLichLamViec', $todayIds)
                        ->groupBy('MaLichLamViec')
                        ->select(
                            'MaLichLamViec',
                            DB::raw('COUNT(*) as total_slots'),
                            DB::raw("{$freeSlotCond} as free_slots")
                        )
                        ->get()
                        ->keyBy('MaLichLamViec');
                    foreach ($refreshed as $k => $v) {
                        $slotStats->put($k, $v);
                    }
                }
            }

            $schedules = $rows
                ->map(function ($row) use ($todayStr, $currentTimeStr, $khoaById, $khoaByName, $bookedCounts, $slotStats) {
                    $scheduleDate = $this->dateValue($row->Ngay);
                    $gioKetThuc = $this->timeValue($row->GioKetThuc);

                    // Ẩn ca đã kết thúc trong ngày hôm nay
                    if ($scheduleDate === $todayStr && $gioKetThuc !== null && $gioKetThuc <= $currentTimeStr) {
                        return null;
                    }

                    $chuyenKhoaKey = mb_strtolower(trim((string) ($row->ChuyenKhoa ?? '')));
                    $khoa = $khoaByName[$chuyenKhoaKey] ?? ($row->BsMaKhoa ? ($khoaById[(int) $row->BsMaKhoa] ?? null) : null);

                    $soLuongDaDat = (int) ($bookedCounts[$row->MaLichLamViec] ?? 0);
                    $soLuongToiDa = (int) ($row->SoLuongToiDa ?? 0);
                    $st = $slotStats->get($row->MaLichLamViec);
                    $totalSlots = (int) ($st->total_slots ?? 0);
                    $channelSlotsFree = (int) ($st->free_slots ?? 0);

                    $soChoTrong = $totalSlots > 0
                        ? $channelSlotsFree
                        : max($soLuongToiDa - $soLuongDaDat, 0);

                    if ($soChoTrong <= 0) {
                        return null;
                    }

                    return [
                        'MaLichLamViec' => $row->MaLichLamViec,
                        'MaBacSi' => $row->MaBacSi,
                        'TenBacSi' => trim(($row->ho ?? '') . ' ' . ($row->ten ?? '')) ?: null,
                        'BangCap' => $row->BangCap,
                        'KinhNghiem' => $row->KinhNghiem,
                        'LaTruongKhoa' => (bool) ($row->la_truong_khoa ?? false),
                        'MaKhoa' => $khoa['MaKhoa'] ?? $row->BsMaKhoa,
                        'TenKhoa' => $khoa['TenKhoa'] ?? $row->ChuyenKhoa,
                        'ChuyenKhoa' => $row->ChuyenKhoa,
                        'Ngay' => $scheduleDate,
                        'TenCa' => $row->TenCa,
                        'GioBatDau' => $this->timeValue($row->GioBatDau),
                        'GioKetThuc' => $gioKetThuc,
                        'TenPhong' => $row->TenPhong,
                        'SoChoTrong' => $soChoTrong,
                        'SoLuongToiDa' => $soLuongToiDa,
                    ];
                })
                ->filter()
                ->values();

            return response()->json([
                'success' => true,
                'data' => $schedules,
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Du lieu khong hop le',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Dat lich kham moi.
     */
    public function bookAppointment(Request $request)
    {
        try {
            $validated = $request->validate([
                'ma_benh_nhan' => 'nullable|integer|exists:benhnhan,MaBenhNhan',
                'ma_lich_lam_viec' => 'required|integer|exists:lichlamviec,MaLichLamViec',
                'slot_id' => 'nullable|integer|exists:slot_kham,id',
                'ly_do_kham' => 'nullable|string|max:255',
                'loai_kham' => 'nullable|string|in:moi,tai_kham',
                'la_uu_tien' => 'nullable|boolean',
                'doi_tuong_uu_tien' => 'nullable|string|max:50',
                'su_dung_bhyt' => 'nullable|boolean',
                'ghi_chu_di_ung' => 'nullable|string|max:120',
                'dich_vu_ids' => 'nullable|array',
                'dich_vu_ids.*' => 'integer|distinct|exists:dichvu,MaDichVu',
            ]);

            $account = $this->currentAccount($request);
            $tokenPatientId = $this->currentPatientId($request);
            $reqBnId = !empty($validated['ma_benh_nhan']) ? (int) $validated['ma_benh_nhan'] : null;
            $accountPatientIds = [];
            if ($account) {
                $accountPatientIds = DB::table('benhnhan')
                    ->where('MaTaiKhoan', $account->MaTaiKhoan)
                    ->whereNull('deleted_at')
                    ->whereNull('ngay_go_lien_ket')
                    ->pluck('MaBenhNhan')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            if ($reqBnId && $account && $account->VaiTro !== 'admin') {
                if (!in_array($reqBnId, $accountPatientIds, true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Ban khong co quyen dat lich cho benh nhan nay',
                    ], 403);
                }
                $maBenhNhan = $reqBnId;
            } else {
                $maBenhNhan = $reqBnId ?? $tokenPatientId;
            }

            if (!$maBenhNhan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Khong tim thay thong tin benh nhan',
                ], 401);
            }

            if ($account && !in_array($account->VaiTro, ['BenhNhan', 'user', 'admin'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tai khoan nay khong duoc phep dat lich kham',
                ], 403);
            }

            $dichVuIds = $validated['dich_vu_ids'] ?? [];
            $allowedLockHolders = array_values(array_unique(array_merge([$maBenhNhan], $accountPatientIds)));
            $isAdminBooking = $account && strtolower((string) $account->VaiTro) === 'admin';

            SlotService::cleanupExpiredSlots();

            $lichKham = DB::transaction(function () use ($validated, $maBenhNhan, $dichVuIds, $allowedLockHolders, $isAdminBooking) {
                $lichLamViec = LichLamViec::with(['bacSi', 'caKham'])
                    ->where('MaLichLamViec', $validated['ma_lich_lam_viec'])
                    ->lockForUpdate()
                    ->firstOrFail();
                // Khóa dòng bác sĩ để tuần tự hóa cấp STT giữa các ca/kênh (Online & Tại quầy) trong cùng ngày
                DB::table('bacsi')->where('MaBacSi', $lichLamViec->MaBacSi)->lockForUpdate()->first();
                $khoa = $this->khoaTheoChuyenKhoa($lichLamViec->bacSi?->ChuyenKhoa);

                if ($lichLamViec->trang_thai === 'da_huy') {
                    throw new HttpResponseException(response()->json([
                        'success' => false,
                        'message' => 'Ca khám này đã bị khóa/tạm ngưng',
                    ], 422));
                }

                $scheduleDate = $this->dateValue($lichLamViec->Ngay);
                $gioKetThuc = $this->timeValue($lichLamViec->caKham?->GioKetThuc);
                if (
                    $scheduleDate < now()->toDateString() ||
                    ($scheduleDate === now()->toDateString() && $gioKetThuc !== null && $gioKetThuc <= now()->format('H:i:s'))
                ) {
                    throw new HttpResponseException(response()->json([
                        'success' => false,
                        'message' => 'Không thể đặt lịch cho ca khám đã qua giờ',
                    ], 422));
                }

                if ($lichLamViec->caKham?->TrangThai === 'inactive') {
                    throw new HttpResponseException(response()->json([
                        'success' => false,
                        'message' => 'Ca kham nay dang tam ngung',
                    ], 422));
                }

                // Chỉ chặn trùng lịch với các ca ĐANG HOẠT ĐỘNG trong ngày;
                // Bệnh nhân đã khám xong (completed), đã hủy hoặc vắng mặt vẫn có thể đặt thêm ca khác trong ngày nếu còn slot & chưa qua giờ.
                $trungLich = LichKham::where('MaBenhNhan', $maBenhNhan)
                    ->whereNotIn('TrangThai', ['cancelled', 'da_huy', 'rejected', 'completed', 'no-show'])
                    ->whereHas('lichLamViec', function ($q) use ($lichLamViec) {
                        $q->where('Ngay', $this->dateValue($lichLamViec->Ngay))
                          ->where(function ($sub) use ($lichLamViec) {
                              $sub->where('MaCa', $lichLamViec->MaCa)
                                  ->orWhere('MaBacSi', $lichLamViec->MaBacSi);
                          });
                    })
                    ->exists();

                if ($trungLich) {
                    throw new HttpResponseException(response()->json([
                        'success' => false,
                        'message' => 'Hồ sơ này đã có lịch khám trùng ca hoặc trùng bác sĩ trong ngày đã chọn. Vui lòng chọn ca hoặc ngày khác.',
                    ], 422));
                }

                $appointmentsCount = LichKham::where('MaLichLamViec', $validated['ma_lich_lam_viec'])
                    ->whereNotIn('TrangThai', ['cancelled', 'rejected'])
                    ->lockForUpdate()
                    ->count();

                $soLuongDaDat = $appointmentsCount;
                $soLuongToiDa = (int) ($lichLamViec->caKham?->SoLuongToiDa ?? 0);

                if ($soLuongToiDa <= 0 || $soLuongDaDat >= $soLuongToiDa) {
                    throw new HttpResponseException(response()->json([
                        'success' => false,
                        'message' => 'Lich kham nay da day',
                    ], 422));
                }

                // BN-06: Kiểm tra kênh slot online và bắt buộc chọn slot nếu ca có slot online khả dụng
                $claimedSlot = null;
                if (!empty($validated['slot_id'])) {
                    $claimedSlot = DB::table('slot_kham')
                        ->where('id', $validated['slot_id'])
                        ->where('MaLichLamViec', $validated['ma_lich_lam_viec'])
                        ->lockForUpdate()
                        ->first();

                    if (!$claimedSlot) {
                        throw new HttpResponseException(response()->json([
                            'success' => false,
                            'message' => 'Không tìm thấy khung giờ khám thuộc ca đã chọn',
                        ], 422));
                    }

                    if (!$isAdminBooking && ($claimedSlot->kenh ?? 'online') !== 'online') {
                        throw new HttpResponseException(response()->json([
                            'success' => false,
                            'message' => 'Khung giờ này chỉ dành cho đăng ký trực tiếp tại quầy',
                        ], 422));
                    }

                    $canClaim = (
                        $claimedSlot->trang_thai === 'trong' ||
                        ($claimedSlot->trang_thai === 'dang_giu' && in_array((int) $claimedSlot->khoa_boi, $allowedLockHolders, true))
                    );

                    if (!$canClaim) {
                        throw new HttpResponseException(response()->json([
                            'success' => false,
                            'message' => 'Slot khám không khả dụng hoặc đã hết thời gian giữ',
                        ], 409));
                    }
                } elseif (!$isAdminBooking) {
                    $hasOnlineSlots = DB::table('slot_kham')
                        ->where('MaLichLamViec', $validated['ma_lich_lam_viec'])
                        ->where('kenh', 'online')
                        ->exists();
                    if ($hasOnlineSlots) {
                        throw new HttpResponseException(response()->json([
                            'success' => false,
                            'message' => 'Vui lòng chọn khung giờ khám online cụ thể',
                        ], 422));
                    }
                }

                $policy = ChinhSachVaTaiKhamController::resolvePolicy($khoa?->MaKhoa, $lichLamViec->MaBacSi);

                $doiTuongUuTien = isset($validated['doi_tuong_uu_tien']) && trim((string) $validated['doi_tuong_uu_tien']) !== ''
                    ? trim((string) $validated['doi_tuong_uu_tien'])
                    : null;
                $laUuTien = (bool) ($validated['la_uu_tien'] ?? false) || $doiTuongUuTien !== null;
                $loaiKham = $validated['loai_kham'] ?? 'moi';

                $lyDoParts = [];
                $baseLyDo = isset($validated['ly_do_kham']) ? trim((string) $validated['ly_do_kham']) : '';
                if ($baseLyDo !== '') {
                    $lyDoParts[] = $baseLyDo;
                }
                if (!empty($validated['su_dung_bhyt'])) {
                    $lyDoParts[] = '[Có BHYT]';
                }
                $diUng = isset($validated['ghi_chu_di_ung']) ? trim((string) $validated['ghi_chu_di_ung']) : '';
                if ($diUng !== '') {
                    $lyDoParts[] = '[Dị ứng/Thuốc: ' . $diUng . ']';
                }
                $lyDoFinal = !empty($lyDoParts) ? mb_substr(implode(' • ', $lyDoParts), 0, 255) : null;

                $nextStt = LichKham::nextQueueNumber((int) $validated['ma_lich_lam_viec']);

                $lichKham = LichKham::create([
                    'MaBenhNhan' => $maBenhNhan,
                    'MaLichLamViec' => $validated['ma_lich_lam_viec'],
                    'SoThuTu' => $nextStt,
                    'TrangThai' => 'confirmed',
                    'TrangThaiThanhToan' => 'unpaid',
                    'TongTien' => 0,
                    'loai_kham' => $loaiKham,
                    'la_uu_tien' => $laUuTien ? 1 : 0,
                    'doi_tuong_uu_tien' => $doiTuongUuTien,
                    'ly_do_kham' => $lyDoFinal,
                ]);

                if ($claimedSlot) {
                    DB::table('slot_kham')->where('id', $claimedSlot->id)->update([
                        'trang_thai' => 'da_dat',
                        'khoa_boi' => null,
                        'het_han_khoa' => null,
                        'MaLichKham' => $lichKham->MaLichKham,
                        'updated_at' => now(),
                    ]);
                }

                $tongTien = 0;
                if (!empty($dichVuIds)) {
                    if (!$khoa) {
                        throw new HttpResponseException(response()->json([
                            'success' => false,
                            'message' => 'Chua xac dinh khoa cua bac si da chon',
                        ], 422));
                    }

                    $dichVus = DichVu::whereIn('MaDichVu', $dichVuIds)->get()->keyBy('MaDichVu');

                    foreach ($dichVuIds as $dichVuId) {
                        $dichVu = $dichVus[$dichVuId];
                        if ($khoa && (int) $dichVu->MaKhoa !== (int) $khoa->MaKhoa) {
                            throw new HttpResponseException(response()->json([
                                'success' => false,
                                'message' => 'Dich vu khong thuoc khoa cua bac si da chon',
                            ], 422));
                        }

                        $donGia = (float) ($dichVu->Gia ?? 0);
                        $tongTien += $donGia;

                        ChiTietLichKham::create([
                            'MaLichKham' => $lichKham->MaLichKham,
                            'MaDichVu' => $dichVuId,
                            'SoLuong' => 1,
                            'DonGia' => $donGia,
                            'ThanhTien' => $donGia,
                        ]);
                    }
                }

                $depositAmount = (float) ($policy->so_tien_coc ?? 0);
                $requireDeposit = (bool) ($policy->yeu_cau_coc ?? false)
                    && $depositAmount > 0
                    && ($tongTien == 0 || $tongTien >= $depositAmount);

                $updatePayload = [
                    'TongTien' => $tongTien,
                    'TrangThai' => $requireDeposit ? 'pending' : 'confirmed',
                ];
                if ($requireDeposit) {
                    $updatePayload['tien_coc'] = (float) $policy->so_tien_coc;
                    $updatePayload['trang_thai_coc'] = 'cho_coc';
                }

                $lichKham->update($updatePayload);

                return $lichKham->fresh();
            });

            AuditLogger::log('create', 'lichkham', $lichKham->MaLichKham, null, $lichKham->toArray(), $request);

            // Tạo thông báo xác nhận cho tài khoản bệnh nhân
            try {
                if ($account) {
                    $formatted = $this->formatAppointment($lichKham);
                    $slotText = !empty($formatted['gio_du_kien'])
                        ? $formatted['gio_du_kien']
                        : (!empty($formatted['KhungGioSlot']['gio_bat_dau'])
                            ? substr($formatted['KhungGioSlot']['gio_bat_dau'], 0, 5)
                            : ($formatted['TenCa'] ?? ''));
                    $sttText = $lichKham->SoThuTu !== null ? 'STT #' . $lichKham->SoThuTu . ' • ' : '';
                    \App\Services\NotificationService::send(
                        (int) $account->MaTaiKhoan,
                        'xac_nhan_dat_lich',
                        'Đặt lịch khám #' . $lichKham->MaLichKham . ' thành công',
                        $sttText . 'BS. ' . ($formatted['TenBacSi'] ?? '') . ' • ' . ($formatted['Ngay'] ?? '') . ' (Dự kiến ' . $slotText . ') tại ' . ($formatted['TenPhong'] ?? 'Phòng khám') . '.',
                        true
                    );
                }
            } catch (\Throwable $ignore) {
            }

            return response()->json([
                'success' => true,
                'message' => 'Đặt lịch khám thành công',
                'data' => $this->formatAppointment($lichKham),
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Du lieu khong hop le',
                'errors' => $e->errors(),
            ], 422);
        } catch (HttpResponseException $e) {
            return $e->getResponse();
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lay danh sach lich kham cua benh nhan dang dang nhap.
     */
    public function getMyAppointments(Request $request)
    {
        try {
            \App\Services\AppointmentOverdueService::syncIfDue();
            $account = $this->currentAccount($request);
            $bnIds = [];
            if ($account) {
                $bnIds = DB::table('benhnhan')
                    ->where('MaTaiKhoan', $account->MaTaiKhoan)
                    ->whereNull('deleted_at')
                    ->whereNull('ngay_go_lien_ket')
                    ->pluck('MaBenhNhan')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }

            if (empty($bnIds)) {
                $fallbackId = $this->currentPatientId($request) ?? $request->query('ma_benh_nhan');
                if ($fallbackId) {
                    $bnIds = [(int) $fallbackId];
                }
            }

            if (empty($bnIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Khong tim thay thong tin benh nhan',
                ], 401);
            }

            $filterBn = $request->query('ma_benh_nhan');
            if ($filterBn && in_array((int) $filterBn, $bnIds, true)) {
                $bnIds = [(int) $filterBn];
            }

            $rawLichKhams = LichKham::whereIn('MaBenhNhan', $bnIds)
                ->with([
                    'benhNhan.taiKhoan',
                    'lichLamViec.bacSi',
                    'lichLamViec.caKham',
                    'lichLamViec.phongKham',
                    'chiTietLichKham.dichVu',
                    'ketLuanKham.benh',
                    'donThuoc.chiTiet.thuoc',
                    'phieuChiDinh.bacSi.lichLamViec.phongKham',
                    'phieuChiDinh.chiTiet.dichVu.khoa',
                ])
                ->orderBy('MaLichKham', 'desc')
                ->get();

            $slotsByAppt = $rawLichKhams->isEmpty()
                ? collect()
                : DB::table('slot_kham')
                    ->whereIn('MaLichKham', $rawLichKhams->pluck('MaLichKham')->all())
                    ->get()
                    ->keyBy('MaLichKham');

            $lichKhams = $rawLichKhams
                ->map(fn ($lich) => $this->formatAppointment($lich, $slotsByAppt->get($lich->MaLichKham), true));

            return response()->json([
                'success' => true,
                'data' => $lichKhams,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Huy lich kham.
     */
    public function cancelAppointment(Request $request, $maLichKham)
    {
        try {
            $account = $this->currentAccount($request);
            $maBenhNhan = $this->currentPatientId($request);

            if (!$account) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token khong hop le',
                ], 401);
            }

            $lichKham = LichKham::findOrFail($maLichKham);

            $accountPatientIds = DB::table('benhnhan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->pluck('MaBenhNhan')
                ->map(fn ($id) => (int) $id)
                ->all();
            if ($maBenhNhan) {
                $accountPatientIds[] = (int) $maBenhNhan;
            }

            if (!in_array((int) $lichKham->MaBenhNhan, $accountPatientIds, true) && $account->VaiTro !== 'admin') {
                return response()->json([
                    'success' => false,
                    'message' => 'Ban khong co quyen huy lich nay',
                ], 403);
            }

            if (in_array($lichKham->TrangThai, ['completed', 'cancelled', 'examining', 'cho_ket_qua_xn'], true) || !empty($lichKham->ThoiDiemCheckIn)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Khong the huy lich o trang thai hien tai',
                ], 422);
            }

            DB::transaction(function () use ($lichKham, $account, $request) {
                $updateData = [
                    'TrangThai' => 'cancelled',
                    'ly_do_huy' => $request->input('ly_do_huy', 'Bệnh nhân hủy lịch hẹn'),
                    'nguoi_huy' => $account->MaTaiKhoan ?? null,
                ];
                if (in_array($lichKham->trang_thai_coc ?? null, ['da_coc', 'da_thu'], true) && (float) ($lichKham->tien_coc ?? 0) > 0) {
                    $updateData['trang_thai_coc'] = 'can_hoan_tien';
                }

                $lichKham->update($updateData);

                DB::table('slot_kham')
                    ->where('MaLichKham', $lichKham->MaLichKham)
                    ->where('trang_thai', 'da_dat')
                    ->update([
                        'trang_thai' => 'trong',
                        'MaLichKham' => null,
                        'updated_at' => now(),
                    ]);

                DB::table('hoadon')
                    ->where('MaLichKham', $lichKham->MaLichKham)
                    ->where('LoaiHoaDon', 'dat_coc')
                    ->whereIn('TrangThai', ['pending', 'unpaid'])
                    ->whereNull('deleted_at')
                    ->update(['TrangThai' => 'cancelled']);
            });

            return response()->json([
                'success' => true,
                'message' => 'Huy lich kham thanh cong',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lay danh sach lich kham cua bac si dang dang nhap.
     */
    public function getDoctorSchedule(Request $request)
    {
        try {
            $maBacSi = $this->currentDoctorId($request);

            if (!$maBacSi) {
                return response()->json([
                    'success' => false,
                    'message' => 'Khong tim thay thong tin bac si',
                ], 401);
            }

            $validated = $request->validate([
                'ngay_bat_dau' => 'nullable|date',
                'ngay_ket_thuc' => 'nullable|date',
            ]);

            $query = LichLamViec::where('MaBacSi', $maBacSi)
                ->with(['caKham', 'phongKham', 'lichKham.benhNhan', 'lichKham.chiTietLichKham.dichVu']);

            if (!empty($validated['ngay_bat_dau'])) {
                $query->where('Ngay', '>=', $validated['ngay_bat_dau']);
            }

            if (!empty($validated['ngay_ket_thuc'])) {
                $query->where('Ngay', '<=', $validated['ngay_ket_thuc']);
            }

            $schedules = $query->orderBy('Ngay', 'asc')
                ->orderBy('MaLichLamViec', 'asc')
                ->get()
                ->map(function ($schedule) {
                    return [
                        'MaLichLamViec' => $schedule->MaLichLamViec,
                        'Ngay' => $this->dateValue($schedule->Ngay),
                        'TenCa' => $schedule->caKham?->TenCa,
                        'GioBatDau' => $this->timeValue($schedule->caKham?->GioBatDau),
                        'GioKetThuc' => $this->timeValue($schedule->caKham?->GioKetThuc),
                        'TenPhong' => $schedule->phongKham?->TenPhong,
                        'SoLuongToiDa' => $schedule->caKham?->SoLuongToiDa,
                        'LichKham' => $schedule->lichKham->map(function ($lich) {
                            return [
                                'MaLichKham' => $lich->MaLichKham,
                                'SoThuTu' => $lich->SoThuTu,
                                'TenBenhNhan' => $lich->benhNhan ? trim($lich->benhNhan->ho . ' ' . $lich->benhNhan->ten) : null,
                                'TrangThai' => $lich->TrangThai,
                                'TongTien' => (float) ($lich->TongTien ?? 0),
                                'DichVu' => $lich->chiTietLichKham->map(fn ($ct) => [
                                    'TenDichVu' => $ct->dichVu?->TenDichVu,
                                    'Gia' => (float) ($ct->DonGia ?? 0),
                                ]),
                                'ThoiDiemCheckIn' => $lich->ThoiDiemCheckIn,
                            ];
                        })->values(),
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => $schedules,
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Du lieu khong hop le',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lấy hoá đơn của bệnh nhân
     * GET /lich-kham/{maLichKham}/hoa-don
     */
    public function getHoaDon(Request $request, $maLichKham)
    {
        try {
            $account = $this->currentAccount($request);
            $bnIds = [];
            if ($account) {
                $bnIds = DB::table('benhnhan')
                    ->where('MaTaiKhoan', $account->MaTaiKhoan)
                    ->whereNull('deleted_at')
                    ->whereNull('ngay_go_lien_ket')
                    ->pluck('MaBenhNhan')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }
            if (empty($bnIds)) {
                $fallbackId = $this->currentPatientId($request);
                if ($fallbackId) {
                    $bnIds = [(int) $fallbackId];
                }
            }
            if (empty($bnIds)) {
                return response()->json(['success' => false, 'message' => 'Bệnh nhân không được xác định'], 401);
            }

            // Kiểm tra lịch khám thuộc về tài khoản (bao gồm hồ sơ người thân)
            $lichKham = DB::table('lichkham')
                ->where('MaLichKham', $maLichKham)
                ->whereIn('MaBenhNhan', $bnIds)
                ->whereNull('deleted_at')
                ->first();

            if (!$lichKham) {
                return response()->json(['success' => false, 'message' => 'Lịch khám không tồn tại'], 404);
            }

            // Lấy hoá đơn mới nhất chưa bị xóa
            $hoaDon = DB::table('hoadon as hd')
                ->leftJoin('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->leftJoin('lichkham as lk', 'hd.MaLichKham', '=', 'lk.MaLichKham')
                ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
                ->where('hd.MaLichKham', $maLichKham)
                ->whereNull('hd.deleted_at')
                ->orderByDesc('hd.MaHoaDon')
                ->select(
                    'hd.MaHoaDon',
                    'hd.MaBenhNhan',
                    DB::raw("CONCAT(bn.ho, ' ', bn.ten) as TenBenhNhan"),
                    'bn.cccd',
                    'bn.diachi',
                    'bn.BHYT',
                    DB::raw("CONCAT(bs.ho, ' ', bs.ten) as TenBacSi"),
                    'bs.ChuyenKhoa',
                    'hd.LoaiHoaDon',
                    'hd.TongTien',
                    'hd.GiamBHYT',
                    'hd.da_coc',
                    'hd.SoTienPhaiTra',
                    'hd.TrangThai',
                    'hd.NgayTao'
                )
                ->first();

            if (!$hoaDon) {
                return response()->json(['success' => false, 'message' => 'Hoá đơn không tồn tại'], 404);
            }

            // Lấy chi tiết hoá đơn (kèm phân loại để sao kê rõ Tiền khám / Dịch vụ kèm theo / Thuốc)
            $chiTiet = DB::table('ct_hoadon')
                ->where('MaHoaDon', $hoaDon->MaHoaDon)
                ->select('Loai', 'MaThamChieu', 'TenHienThi', 'SoLuong', 'DonGia', 'ThanhTien')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'hoaDon' => $hoaDon,
                    'chiTiet' => $chiTiet
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Lấy danh sách lịch khám hôm nay cho nhân viên check-in
     * GET /admin/lich-kham-hom-nay
     */
    public function getLichKhamHomNay(Request $request)
    {
        try {
            $token = $request->bearerToken();
            if (!$token) {
                return response()->json(['success' => false, 'message' => 'Token không hợp lệ'], 401);
            }

            $account = \App\Services\TokenSecurityService::findAccountByAccessToken($token);
            if (!$account || !in_array($account->VaiTro, ['admin', 'nhanvien', 'receptionist', 'checkin', 'yta'], true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền'], 403);
            }

            \App\Services\AppointmentOverdueService::syncIfDue();

            $ngay = $request->query('ngay', now()->toDateString());
            $search = trim((string) $request->query('search', ''));
            $filter = $request->query('filter', 'all'); // all, not_checked_in, checked_in, examining, completed, priority
            $maBacSi = $request->query('ma_bac_si');

            $query = DB::table('lichkham as lk')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
                ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
                ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
                ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
                ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
                ->whereDate('llv.Ngay', $ngay)
                ->whereNull('lk.deleted_at')
                ->whereNotIn('lk.TrangThai', ['cancelled', 'rejected'])
                ->select(
                    'lk.MaLichKham',
                    'lk.MaBenhNhan',
                    'lk.MaLichLamViec',
                    'lk.SoThuTu',
                    DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                    'bn.ngaysinh',
                    'bn.gioitinh',
                    'bn.cccd',
                    'bn.diachi',
                    'tk.sdt',
                    'llv.MaBacSi',
                    'llv.Ngay',
                    DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                    'bs.ChuyenKhoa',
                    'llv.MaPhong',
                    'pk.TenPhong',
                    'ck.TenCa',
                    'ck.GioBatDau',
                    'ck.GioKetThuc',
                    'lk.ThoiDiemCheckIn',
                    'lk.ThoiDiemCheckOut',
                    'lk.bat_dau_kham_luc',
                    'lk.hoan_thanh_luc',
                    'lk.TrangThai',
                    'lk.TrangThaiThanhToan',
                    'lk.TongTien',
                    'lk.tien_coc',
                    'lk.trang_thai_coc',
                    'lk.ly_do_kham',
                    'lk.la_uu_tien',
                    'lk.doi_tuong_uu_tien',
                    'lk.den_tre',
                    'lk.loai_kham',
                    'bn.quan_he',
                    'bn.la_mac_dinh',
                    'bn.BHYT',
                    'skb.ma_so_kham'
                );

            if (!empty($maBacSi)) {
                $query->where('llv.MaBacSi', (int) $maBacSi);
            }

            // Áp dụng filter
            if ($filter === 'not_checked_in') {
                $query->whereNull('lk.ThoiDiemCheckIn')
                    ->whereNotIn('lk.TrangThai', ['completed', 'no-show']);
            } elseif ($filter === 'checked_in') {
                $query->whereNotNull('lk.ThoiDiemCheckIn')
                    ->whereIn('lk.TrangThai', ['confirmed', 'vang_mat']);
            } elseif ($filter === 'examining') {
                $query->whereIn('lk.TrangThai', ['examining', 'cho_ket_qua_xn']);
            } elseif ($filter === 'completed') {
                $query->where(function ($q) {
                    $q->where('lk.TrangThai', 'completed')
                        ->orWhereNotNull('lk.ThoiDiemCheckOut');
                });
            } elseif ($filter === 'priority') {
                $query->where('lk.la_uu_tien', 1);
            }

            // Áp dụng tìm kiếm (bao gồm SĐT, CCCD, Mã lịch khám, STT, Tên BN, Tên BS)
            if ($search !== '') {
                $cleanCode = ltrim($search, '#');
                $query->where(function ($q) use ($search, $cleanCode) {
                    $q->where('bn.ho', 'like', "%{$search}%")
                      ->orWhere('bn.ten', 'like', "%{$search}%")
                      ->orWhere(DB::raw("CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))"), 'like', "%{$search}%")
                      ->orWhere('bn.cccd', 'like', "%{$search}%")
                      ->orWhere('tk.sdt', 'like', "%{$search}%")
                      ->orWhere('bs.ho', 'like', "%{$search}%")
                      ->orWhere('bs.ten', 'like', "%{$search}%")
                      ->orWhere('lk.SoThuTu', $search)
                      ->orWhere('lk.MaLichKham', $cleanCode);
                });
            }

            $rows = $query
                ->orderByRaw('CASE WHEN lk.ThoiDiemCheckIn IS NULL THEN 1 ELSE 0 END ASC')
                ->orderByDesc('lk.la_uu_tien')
                ->orderBy('lk.SoThuTu', 'asc')
                ->orderBy('ck.GioBatDau', 'asc')
                ->get();

            $bnIds = $rows->pluck('MaBenhNhan')->unique()->filter()->values()->all();
            $bhytMap = !empty($bnIds)
                ? DB::table('bhyt')
                    ->whereIn('MaBenhNhan', $bnIds)
                    ->orderByDesc('MaBHYT')
                    ->get()
                    ->groupBy('MaBenhNhan')
                    ->map(fn ($g) => $g->first())
                : collect();

            $referralSet = !empty($bnIds)
                ? DB::table('ho_so_giay_to_bhyt')
                    ->whereIn('MaBenhNhan', $bnIds)
                    ->where('loai_giay_to', 'giay_chuyen_tuyen')
                    ->where('trang_thai', 'da_duyet')
                    ->pluck('MaBenhNhan')
                    ->flip()
                : collect();

            $lichKham = $rows->map(function ($row) use ($bhytMap, $referralSet) {
                $arr = (array) $row;
                $arr['MaQR'] = null;
                $bhyt = $bhytMap->get($row->MaBenhNhan);
                $arr['MucHuongBHYT'] = $bhyt?->MucHuong;
                $arr['NoiDangKyKCB'] = $bhyt?->NoiDangKyKCB;
                $arr['NgayHetHanBHYT'] = $bhyt?->NgayHetHan;
                $arr['co_giay_chuyen_tuyen'] = $referralSet->has($row->MaBenhNhan);
                return $arr;
            })->values();

            return response()->json([
                'success' => true,
                'data' => $lichKham,
                'total' => $lichKham->count(),
                'today' => $ngay
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Check-in bệnh nhân
     * POST /admin/lich-kham/{maLichKham}/check-in
     */
    public function checkIn(Request $request, $maLichKham)
    {
        try {
            $token = $request->bearerToken();
            if (!$token) {
                return response()->json(['success' => false, 'message' => 'Token không hợp lệ'], 401);
            }

            $account = \App\Services\TokenSecurityService::findAccountByAccessToken($token);
            if (!$account || !in_array($account->VaiTro, ['admin', 'nhanvien', 'receptionist', 'checkin', 'yta'], true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền'], 403);
            }

            $updated = DB::transaction(function () use ($maLichKham, $account, $request) {
                $lichKham = DB::table('lichkham')
                    ->where('MaLichKham', $maLichKham)
                    ->lockForUpdate()
                    ->first();

                if (!$lichKham) {
                    throw new HttpResponseException(response()->json([
                        'success' => false,
                        'message' => 'Không tìm thấy lịch khám'
                    ], 404));
                }

                if (in_array($lichKham->TrangThai, ['cancelled', 'rejected', 'completed', 'no-show'], true)) {
                    throw new HttpResponseException(response()->json([
                        'success' => false,
                        'message' => 'Không thể check-in lịch khám ở trạng thái hiện tại'
                    ], 422));
                }

                if ($lichKham->ThoiDiemCheckIn) {
                    throw new HttpResponseException(response()->json([
                        'success' => false,
                        'message' => 'Bệnh nhân đã check-in rồi',
                        'ThoiDiemCheckIn' => $lichKham->ThoiDiemCheckIn
                    ], 422));
                }

                $lichLamViec = DB::table('lichlamviec')
                    ->where('MaLichLamViec', $lichKham->MaLichLamViec)
                    ->first();

                if (!$lichLamViec) {
                    throw new HttpResponseException(response()->json([
                        'success' => false,
                        'message' => 'Không tìm thấy lịch làm việc tương ứng'
                    ], 422));
                }

                // Cấp STT nếu chưa có (lịch online mới đã có STT sẵn từ lúc đặt)
                if ($lichKham->SoThuTu !== null) {
                    $nextStt = (int) $lichKham->SoThuTu;
                } else {
                    $maxStt = DB::table('lichkham as lk')
                        ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                        ->where('llv.MaBacSi', $lichLamViec->MaBacSi)
                        ->whereDate('llv.Ngay', $lichLamViec->Ngay)
                        ->whereNotNull('lk.SoThuTu')
                        ->lockForUpdate()
                        ->max('lk.SoThuTu');

                    $nextStt = ((int) $maxStt) + 1;
                }
                $maNhanVienCheckIn = DB::table('nhanviencheckin')
                    ->where('MaTaiKhoan', $account->MaTaiKhoan)
                    ->value('MaNhanVien');

                // MediCore 6.6: ưu tiên từ request -> giữ nguyên ưu tiên đã gắn trước đó -> tự nhận diện (>= 80 tuổi, < 6 tuổi)
                $doiTuongUuTien = $request->input('doi_tuong_uu_tien') ?: ($lichKham->doi_tuong_uu_tien ?? null);
                if (!$doiTuongUuTien && empty($lichKham->la_uu_tien) && $lichKham->MaBenhNhan) {
                    $ngaySinh = DB::table('benhnhan')
                        ->where('MaBenhNhan', $lichKham->MaBenhNhan)
                        ->value('ngaysinh');
                    if ($ngaySinh) {
                        $age = Carbon::parse($ngaySinh)->age;
                        if ($age >= 80) {
                            $doiTuongUuTien = 'nguoi_cao_tuoi';
                        } elseif ($age < 6) {
                            $doiTuongUuTien = 'tre_em';
                        }
                    }
                }

                $updateData = [
                    'SoThuTu' => $nextStt,
                    'ThoiDiemCheckIn' => now(),
                    'MaNhanVienCheckIn' => $maNhanVienCheckIn,
                    'la_uu_tien' => !empty($doiTuongUuTien) || !empty($lichKham->la_uu_tien),
                    'doi_tuong_uu_tien' => $doiTuongUuTien,
                ];
                if ($lichKham->TrangThai === 'pending') {
                    $updateData['TrangThai'] = 'confirmed';
                }

                DB::table('lichkham')
                    ->where('MaLichKham', $maLichKham)
                    ->update($updateData);

                return DB::table('lichkham')->where('MaLichKham', $maLichKham)->first();
            });

            AuditLogger::log('check_in', 'lichkham', $updated->MaLichKham, null, $updated, $request);

            $detail = DB::table('lichkham as lk')
                ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
                ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
                ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
                ->where('lk.MaLichKham', $updated->MaLichKham)
                ->select(
                    'bn.MaTaiKhoan',
                    DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                    DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                    'pk.TenPhong',
                    'ck.TenCa'
                )
                ->first();

            if ($detail && $detail->MaTaiKhoan) {
                \App\Services\NotificationService::send(
                    (int) $detail->MaTaiKhoan,
                    'thong_bao_chung',
                    'Check-in thành công - STT #' . $updated->SoThuTu,
                    'Bạn đã check-in lịch khám #' . $updated->MaLichKham
                        . ($detail->TenPhong ? " tại {$detail->TenPhong}" : '')
                        . ($detail->TenBacSi ? " (BS. {$detail->TenBacSi})" : '')
                        . ". Số thứ tự của bạn là #{$updated->SoThuTu}."
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Check-in thành công • STT #' . $updated->SoThuTu,
                'data' => [
                    'MaLichKham' => $updated->MaLichKham,
                    'SoThuTu' => $updated->SoThuTu,
                    'ThoiDiemCheckIn' => $updated->ThoiDiemCheckIn,
                    'TrangThai' => $updated->TrangThai,
                    'la_uu_tien' => (bool) ($updated->la_uu_tien ?? false),
                    'doi_tuong_uu_tien' => $updated->doi_tuong_uu_tien ?? null,
                    'TenBenhNhan' => $detail?->TenBenhNhan,
                    'TenBacSi' => $detail?->TenBacSi,
                    'TenPhong' => $detail?->TenPhong,
                    'TenCa' => $detail?->TenCa,
                    'MaQR' => null,
                ]
            ]);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Tự động Check-in bằng GPS khi Bệnh nhân đến phạm vi Bệnh viện và mở App.
     * POST /benhnhan/auto-checkin-gps
     */
    public function autoCheckInByGps(Request $request)
    {
        $v = $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        $account = $this->currentAccount($request);
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $hospital = config('hospital', []);
        $hospLat = (float) ($hospital['latitude'] ?? 10.9805);
        $hospLng = (float) ($hospital['longitude'] ?? 106.6745);
        $radiusM = (int) ($hospital['checkin_radius_meters'] ?? 500);
        $hospName = (string) ($hospital['name'] ?? 'Bệnh viện Đa khoa MediCore');

        // Tính khoảng cách Haversine (mét)
        $earthR = 6371000.0;
        $dLat = deg2rad((float) $v['lat'] - $hospLat);
        $dLng = deg2rad((float) $v['lng'] - $hospLng);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($hospLat)) * cos(deg2rad((float) $v['lat']))
            * sin($dLng / 2) * sin($dLng / 2);
        $distanceM = (int) round($earthR * 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a))));

        if ($distanceM > $radiusM) {
            return response()->json([
                'success' => true,
                'checked_in' => false,
                'in_range' => false,
                'distance_m' => $distanceM,
                'radius_m' => $radiusM,
                'message' => "Bạn đang cách {$hospName} {$distanceM}m (ngoài bán kính {$radiusM}m).",
            ]);
        }

        $bnIds = DB::table('benhnhan')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->pluck('MaBenhNhan')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (empty($bnIds)) {
            return response()->json([
                'success' => true,
                'checked_in' => false,
                'in_range' => true,
                'distance_m' => $distanceM,
                'radius_m' => $radiusM,
                'count' => 0,
                'appointments' => [],
            ]);
        }

        $todayStr = now()->toDateString();
        $candidates = DB::table('lichkham as lk')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->whereIn('lk.MaBenhNhan', $bnIds)
            ->whereNull('lk.deleted_at')
            ->whereNull('lk.ThoiDiemCheckIn')
            ->whereIn('lk.TrangThai', ['pending', 'confirmed'])
            ->whereDate('llv.Ngay', $todayStr)
            ->select(
                'lk.MaLichKham',
                'lk.SoThuTu',
                'lk.TrangThai',
                'lk.MaLichLamViec',
                'llv.MaBacSi',
                'llv.Ngay',
                'ck.GioKetThuc',
                'pk.TenPhong',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi")
            )
            ->get();

        $checkedList = [];
        foreach ($candidates as $cand) {
            // Không tự check-in nếu khung giờ/ca khám đã kết thúc (tránh lách quy tắc trễ giờ mất cọc)
            $slotEnd = DB::table('slot_kham')->where('MaLichKham', $cand->MaLichKham)->value('gio_ket_thuc');
            $endTimeStr = $slotEnd ?: ($cand->GioKetThuc ?: '23:59:59');
            try {
                if (now()->greaterThan(\Carbon\Carbon::parse($todayStr . ' ' . $endTimeStr))) {
                    continue;
                }
            } catch (\Throwable $e) {
                // ignore
            }

            $updated = DB::transaction(function () use ($cand) {
                $lk = DB::table('lichkham')->where('MaLichKham', $cand->MaLichKham)->lockForUpdate()->first();
                if (!$lk || $lk->ThoiDiemCheckIn || !in_array($lk->TrangThai, ['pending', 'confirmed'], true)) {
                    return null;
                }

                $stt = $lk->SoThuTu;
                if ($stt === null) {
                    $maxStt = DB::table('lichkham as l2')
                        ->join('lichlamviec as llv2', 'l2.MaLichLamViec', '=', 'llv2.MaLichLamViec')
                        ->where('llv2.MaBacSi', $cand->MaBacSi)
                        ->whereDate('llv2.Ngay', $cand->Ngay)
                        ->whereNotNull('l2.SoThuTu')
                        ->lockForUpdate()
                        ->max('l2.SoThuTu');
                    $stt = ((int) $maxStt) + 1;
                }

                DB::table('lichkham')
                    ->where('MaLichKham', $lk->MaLichKham)
                    ->update([
                        'SoThuTu' => $stt,
                        'ThoiDiemCheckIn' => now(),
                        'TrangThai' => 'confirmed',
                    ]);

                return ['MaLichKham' => (int) $lk->MaLichKham, 'SoThuTu' => (int) $stt];
            });

            if ($updated) {
                $checkedList[] = [
                    'MaLichKham' => $updated['MaLichKham'],
                    'SoThuTu' => $updated['SoThuTu'],
                    'TenPhong' => $cand->TenPhong,
                    'TenBacSi' => $cand->TenBacSi,
                ];

                AuditLogger::log('auto_checkin_gps', 'lichkham', $updated['MaLichKham'], null, [
                    'distance_m' => $distanceM,
                    'lat' => (float) $v['lat'],
                    'lng' => (float) $v['lng'],
                    'SoThuTu' => $updated['SoThuTu'],
                ], $request);

                try {
                    \App\Services\NotificationService::send(
                        (int) $account->MaTaiKhoan,
                        'thong_bao_chung',
                        'Tự động Check-in GPS thành công - STT #' . $updated['SoThuTu'],
                        'Hệ thống nhận diện bạn đã đến ' . $hospName . " (cách {$distanceM}m) và tự động xác nhận check-in lịch khám #{$updated['MaLichKham']}"
                            . ($cand->TenPhong ? " tại {$cand->TenPhong}" : '')
                            . ($cand->TenBacSi ? " (BS. {$cand->TenBacSi})" : '')
                            . ". STT của bạn là #{$updated['SoThuTu']}.",
                        true
                    );
                } catch (\Throwable $e) {
                    // ignore notification errors
                }
            }
        }

        if (empty($checkedList)) {
            return response()->json([
                'success' => true,
                'checked_in' => false,
                'in_range' => true,
                'distance_m' => $distanceM,
                'radius_m' => $radiusM,
                'count' => 0,
                'appointments' => [],
                'message' => 'Không có lịch khám hôm nay cần tự động check-in.',
            ]);
        }

        $first = $checkedList[0];
        return response()->json([
            'success' => true,
            'checked_in' => true,
            'in_range' => true,
            'distance_m' => $distanceM,
            'radius_m' => $radiusM,
            'count' => count($checkedList),
            'appointments' => $checkedList,
            'message' => "Đã tự động Check-in tại {$hospName} (cách {$distanceM}m) • STT #{$first['SoThuTu']}"
                . (!empty($first['TenPhong']) ? " — Mời bạn đến {$first['TenPhong']}!" : '!'),
        ]);
    }

    /**
     * Check-out bệnh nhân
     * PATCH /admin/lich-kham/{maLichKham}/check-out
     */
    public function checkOut(Request $request, $maLichKham)
    {
        try {
            $token = $request->bearerToken();
            if (!$token) {
                return response()->json(['success' => false, 'message' => 'Token không hợp lệ'], 401);
            }

            $account = \App\Services\TokenSecurityService::findAccountByAccessToken($token);
            if (!$account || !in_array($account->VaiTro, ['admin', 'nhanvien', 'receptionist', 'checkin', 'yta'], true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền'], 403);
            }

            $lichKham = DB::table('lichkham')->where('MaLichKham', $maLichKham)->first();
            if (!$lichKham) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám'], 404);
            }

            if (!$lichKham->ThoiDiemCheckIn) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bệnh nhân chưa check-in'
                ], 422);
            }

            // Update check-out time
            DB::table('lichkham')
                ->where('MaLichKham', $maLichKham)
                ->update([
                    'ThoiDiemCheckOut' => now(),
                ]);

            $updated = DB::table('lichkham')->where('MaLichKham', $maLichKham)->first();

            return response()->json([
                'success' => true,
                'message' => 'Check-out thành công',
                'data' => [
                    'MaLichKham' => $updated->MaLichKham,
                    'ThoiDiemCheckIn' => $updated->ThoiDiemCheckIn,
                    'ThoiDiemCheckOut' => $updated->ThoiDiemCheckOut,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Lấy danh sách hóa đơn của bệnh nhân đang đăng nhập
     */
    public function getMyInvoices(Request $request)
    {
        try {
            $account = $this->currentAccount($request);
            $bnIds = [];
            if ($account) {
                $bnIds = DB::table('benhnhan')
                    ->where('MaTaiKhoan', $account->MaTaiKhoan)
                    ->whereNull('deleted_at')
                    ->whereNull('ngay_go_lien_ket')
                    ->pluck('MaBenhNhan')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }
            if (empty($bnIds)) {
                $fallbackId = $this->currentPatientId($request);
                if ($fallbackId) {
                    $bnIds = [(int) $fallbackId];
                }
            }

            if (empty($bnIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy thông tin bệnh nhân',
                ], 401);
            }

            // Lấy danh sách hóa đơn của tất cả hồ sơ thuộc tài khoản
            $invoices = DB::table('hoadon as hd')
                ->leftJoin('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
                ->leftJoin('lichkham as lk', 'hd.MaLichKham', '=', 'lk.MaLichKham')
                ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
                ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
                ->whereIn('hd.MaBenhNhan', $bnIds)
                ->whereNull('hd.deleted_at')
                ->select(
                    'hd.MaHoaDon',
                    'hd.MaBenhNhan',
                    'hd.MaLichKham',
                    'hd.MaNhapVien',
                    DB::raw("TRIM(CONCAT(COALESCE(bn.ho, ''), ' ', COALESCE(bn.ten, ''))) as TenBenhNhan"),
                    DB::raw("TRIM(CONCAT(COALESCE(bs.ho, ''), ' ', COALESCE(bs.ten, ''))) as TenBacSi"),
                    'bs.ChuyenKhoa',
                    'lk.TrangThai as TrangThaiLichKham',
                    'lk.tien_coc as TienCocLichKham',
                    'lk.trang_thai_coc as TrangThaiCocLichKham',
                    'hd.LoaiHoaDon',
                    'hd.TongTien',
                    'hd.GiamBHYT',
                    'hd.da_coc',
                    'hd.SoTienPhaiTra',
                    'hd.tuyen_kcb',
                    'hd.he_so_tuyen',
                    'hd.da_quyet_toan_bhyt',
                    'hd.TrangThai',
                    'hd.NgayTao'
                )
                ->orderBy('hd.NgayTao', 'desc')
                ->get();

            $invoiceIds = $invoices->pluck('MaHoaDon')->all();

            $detailsByInvoice = collect();
            $paymentsByInvoice = collect();
            if (!empty($invoiceIds)) {
                $detailsByInvoice = DB::table('ct_hoadon')
                    ->whereIn('MaHoaDon', $invoiceIds)
                    ->select(
                        'MaHoaDon',
                        'Loai',
                        'MaThamChieu',
                        'TenHienThi',
                        'SoLuong',
                        'DonGia',
                        'ThanhTien'
                    )
                    ->get()
                    ->groupBy('MaHoaDon');

                $paymentsByInvoice = DB::table('thanhtoan as tt')
                    ->leftJoin('nhanvienthungan as nv', 'tt.MaThuNgan', '=', 'nv.MaThuNgan')
                    ->whereIn('tt.MaHoaDon', $invoiceIds)
                    ->select(
                        'tt.MaThanhToan',
                        'tt.MaHoaDon',
                        'tt.SoTien',
                        'tt.PhuongThuc',
                        'tt.TrangThai',
                        'tt.loai_giao_dich',
                        'tt.ThoiDiem',
                        DB::raw("TRIM(CONCAT(COALESCE(nv.Ho, ''), ' ', COALESCE(nv.Ten, ''))) as TenThuNgan")
                    )
                    ->orderBy('tt.ThoiDiem', 'desc')
                    ->get()
                    ->groupBy('MaHoaDon');
            }

            // Lấy chi tiết và lịch sử giao dịch cho mỗi hóa đơn (tối ưu không N+1)
            $invoicesWithDetails = $invoices->map(function ($invoice) use ($detailsByInvoice, $paymentsByInvoice) {
                $details = $detailsByInvoice->get($invoice->MaHoaDon, collect())->values();
                $payments = $paymentsByInvoice->get($invoice->MaHoaDon, collect())->values();

                $completedPaid = (float) $payments
                    ->filter(fn ($p) => in_array(strtolower((string) ($p->TrangThai ?? '')), ['completed', 'paid', 'success'], true))
                    ->sum('SoTien');

                $soTienPhaiTra = (float) ($invoice->SoTienPhaiTra ?? $invoice->TongTien ?? 0);
                $status = strtolower((string) ($invoice->TrangThai ?? ''));
                $conLai = in_array($status, ['paid', 'cancelled', 'da_huy', 'da_hoan_tien', 'refunded'], true)
                    ? 0.0
                    : max(0.0, $soTienPhaiTra - $completedPaid);

                $latestPayment = $payments->first();
                $daThanhToan = $status === 'paid' ? max($completedPaid, $soTienPhaiTra) : $completedPaid;

                // Sao kê chi tiết theo nhóm: Tiền khám, Dịch vụ kèm theo/CLS, Thuốc, Trừ cọc & BHYT
                $tienKham = 0.0;
                $tienDichVuKemTheo = 0.0;
                $tienThuoc = 0.0;
                $invLoaiLower = strtolower((string) ($invoice->LoaiHoaDon ?? ''));
                foreach ($details as $d) {
                    $itemLoai = strtolower((string) ($d->Loai ?? ''));
                    $amt = (float) ($d->ThanhTien ?? 0);
                    if ($itemLoai === 'thuoc' || str_contains($itemLoai, 'thuoc')) {
                        $tienThuoc += $amt;
                    } elseif (in_array($itemLoai, ['kham', 'dich_vu'], true)) {
                        $tienKham += $amt;
                    } elseif ($itemLoai === 'dat_coc') {
                        // Khoản đặt cọc riêng, không gộp vào phí khám/CLS
                    } elseif ($invLoaiLower === 'ban_thuoc' || $invLoaiLower === 'don_thuoc') {
                        $tienThuoc += $amt;
                    } else {
                        $tienDichVuKemTheo += $amt;
                    }
                }

                $saoKe = [
                    'tien_kham' => round($tienKham, 2),
                    'tien_dich_vu_kem_theo' => round($tienDichVuKemTheo, 2),
                    'tien_thuoc' => round($tienThuoc, 2),
                    'tong_chi_phi' => (float) ($invoice->TongTien ?? 0),
                    'giam_bhyt' => (float) ($invoice->GiamBHYT ?? 0),
                    'tien_coc_da_dong' => (float) ($invoice->da_coc ?? 0),
                    'so_tien_phai_tra' => $soTienPhaiTra,
                    'da_thanh_toan' => $daThanhToan,
                    'con_phai_tra' => $conLai,
                ];

                return (object) array_merge((array) $invoice, [
                    'DaThanhToan' => $daThanhToan,
                    'ConLai' => $conLai,
                    'PhuongThucGanNhat' => $latestPayment->PhuongThuc ?? null,
                    'ThoiDiemThanhToan' => $latestPayment->ThoiDiem ?? null,
                    'SaoKe' => $saoKe,
                    'ChiTiet' => $details,
                    'GiaoDich' => $payments,
                ]);
            });

            return response()->json([
                'success' => true,
                'data' => $invoicesWithDetails,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function generateOtp(Request $request, $maLichKham)
    {
        $lichKham = DB::table('lichkham')->where('MaLichKham', $maLichKham)->first();
        if (!$lichKham) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám'], 404);
        }
        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        \Illuminate\Support\Facades\Cache::put("checkin_otp_{$maLichKham}", $otp, now()->addMinutes(5));

        return response()->json([
            'success' => true,
            'message' => 'Đã tạo mã OTP check-in (hiệu lực 5 phút)',
            'data' => ['MaLichKham' => (int) $maLichKham, 'otp' => $otp],
        ]);
    }

    public function verifyOtp(Request $request, $maLichKham)
    {
        $validated = $request->validate(['otp' => 'required|string|size:6']);
        $cached = \Illuminate\Support\Facades\Cache::get("checkin_otp_{$maLichKham}");
        if (!$cached || $cached !== $validated['otp']) {
            return response()->json(['success' => false, 'message' => 'Mã OTP không đúng hoặc đã hết hạn'], 422);
        }
        \Illuminate\Support\Facades\Cache::forget("checkin_otp_{$maLichKham}");

        return response()->json([
            'success' => true,
            'message' => 'Xác thực OTP thành công',
            'data' => ['MaLichKham' => (int) $maLichKham, 'verified' => true],
        ]);
    }
}

