<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use App\Services\SlotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class LeTanController extends Controller
{
    /**
     * Tìm bệnh nhân tại quầy theo Mã BN, SĐT hoặc CCCD (MediCore 4.3).
     * GET /le-tan/benh-nhan?q=...
     */
    public function searchPatient(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $query = DB::table('benhnhan as bn')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->whereNull('bn.deleted_at')
            ->select(
                'bn.MaBenhNhan',
                'bn.ho',
                'bn.ten',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as HoTen"),
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.cccd',
                'bn.BHYT',
                'bn.diachi',
                'tk.sdt',
                'tk.email',
                'skb.id as so_kham_benh_id',
                'skb.ma_so_kham',
                'skb.ngay_cap as ngay_cap_so',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                'skb.tien_su_benh'
            );

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('bn.MaBenhNhan', $q)
                    ->orWhere('tk.sdt', 'like', "%$q%")
                    ->orWhere('bn.cccd', 'like', "%$q%")
                    ->orWhere('skb.ma_so_kham', 'like', "%$q%")
                    ->orWhere(DB::raw("CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))"), 'like', "%$q%");
            });
        }

        $rows = $query->orderByDesc('bn.MaBenhNhan')->limit(20)->get()->map(function ($r) {
            $arr = (array) $r;
            $arr['co_so_kham_benh'] = !empty($r->ma_so_kham);
            return $arr;
        });

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Kiểm tra hoặc cấp mới Sổ khám bệnh tại quầy cho bệnh nhân.
     * POST /le-tan/benh-nhan/{id}/so-kham-benh
     */
    public function registerMedicalBook(Request $request, int $id)
    {
        $bn = DB::table('benhnhan')->where('MaBenhNhan', $id)->whereNull('deleted_at')->first();
        if (!$bn) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy bệnh nhân'], 404);
        }

        $v = $request->validate([
            'nhom_mau' => 'nullable|string|max:10',
            'tien_su_di_ung' => 'nullable|string|max:2000',
            'tien_su_benh' => 'nullable|string|max:2000',
            'nguoi_lien_he_khan' => 'nullable|string|max:100',
            'sdt_khan_cap' => 'nullable|string|max:20',
            'cap_lai' => 'nullable|boolean',
            'ly_do_cap_lai' => 'nullable|string|max:255',
        ]);

        $now = now();
        $book = DB::table('so_kham_benh')->where('MaBenhNhan', $id)->first();
        $created = false;
        $reissued = false;

        if (!$book) {
            $maSo = 'SKB-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
            $bookId = DB::table('so_kham_benh')->insertGetId([
                'MaBenhNhan' => $id,
                'ma_so_kham' => $maSo,
                'ngay_cap' => $now->toDateString(),
                'trang_thai' => 'hoat_dong',
                'nhom_mau' => $v['nhom_mau'] ?? null,
                'tien_su_di_ung' => $v['tien_su_di_ung'] ?? null,
                'tien_su_benh' => $v['tien_su_benh'] ?? null,
                'nguoi_lien_he_khan' => $v['nguoi_lien_he_khan'] ?? null,
                'sdt_khan_cap' => $v['sdt_khan_cap'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $book = DB::table('so_kham_benh')->where('id', $bookId)->first();
            $created = true;
        } else {
            $update = ['updated_at' => $now];
            foreach (['nhom_mau', 'tien_su_di_ung', 'tien_su_benh', 'nguoi_lien_he_khan', 'sdt_khan_cap'] as $f) {
                if (array_key_exists($f, $v) && $v[$f] !== null) {
                    $update[$f] = $v[$f];
                }
            }
            if (!empty($v['cap_lai'])) {
                $reissued = true;
                $update['ngay_cap'] = $now->toDateString();
                $update['trang_thai'] = 'hoat_dong';
                $lyDo = trim((string) ($v['ly_do_cap_lai'] ?? 'Bệnh nhân mất sổ / quên mang sổ'));
                $oldNote = trim((string) ($book->ghi_chu ?? ''));
                $stamp = '[' . $now->format('d/m/Y H:i') . '] Cấp lại sổ: ' . $lyDo;
                $update['ghi_chu'] = $oldNote !== '' ? ($oldNote . "\n" . $stamp) : $stamp;
            }
            if (count($update) > 1) {
                DB::table('so_kham_benh')->where('id', $book->id)->update($update);
                $book = DB::table('so_kham_benh')->where('id', $book->id)->first();
            }
        }

        $action = $created ? 'register_medical_book' : ($reissued ? 'reissue_medical_book' : 'update_medical_book');
        AuditLogger::log($action, 'so_kham_benh', $book->id, null, $book, $request);

        return response()->json([
            'success' => true,
            'message' => $created
                ? "Đã cấp Sổ khám bệnh mới ({$book->ma_so_kham})"
                : ($reissued
                    ? "Đã cấp lại Sổ khám bệnh ({$book->ma_so_kham}) thành công"
                    : "Đã cập nhật Sổ khám bệnh ({$book->ma_so_kham})"),
            'data' => $book,
        ], $created ? 201 : 200);
    }

    /**
     * Tạo hồ sơ bệnh nhân mới trực tiếp tại quầy lễ tân (MediCore 4.3).
     * POST /le-tan/benh-nhan
     */
    public function createPatient(Request $request)
    {
        $v = $request->validate([
            'ho' => 'required|string|max:50',
            'ten' => 'required|string|max:50',
            'sdt' => 'required|string|max:15|unique:taikhoan,sdt',
            'cccd' => 'nullable|string|max:20',
            'ngaysinh' => 'nullable|date',
            'gioitinh' => 'nullable|string|max:10',
            'diachi' => 'nullable|string|max:255',
            'BHYT' => 'nullable|string|max:20',
        ]);

        $maBenhNhan = DB::transaction(function () use ($v) {
            $email = 'bn_' . $v['sdt'] . '@medicore.local';
            $maTaiKhoan = DB::table('taikhoan')->insertGetId([
                'sdt' => $v['sdt'],
                'email' => $email,
                'MatKhau' => Hash::make($v['sdt']),
                'VaiTro' => 'BenhNhan',
                'trangthaihoatdong' => 'active',
                'ngaytao' => now(),
            ]);

            return DB::table('benhnhan')->insertGetId([
                'MaTaiKhoan' => $maTaiKhoan,
                'ho' => $v['ho'],
                'ten' => $v['ten'],
                'cccd' => $v['cccd'] ?? null,
                'ngaysinh' => $v['ngaysinh'] ?? null,
                'gioitinh' => $v['gioitinh'] ?? null,
                'diachi' => $v['diachi'] ?? null,
                'BHYT' => $v['BHYT'] ?? null,
            ]);
        });

        AuditLogger::log('reception_create_patient', 'benhnhan', $maBenhNhan, null, $v, $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã tạo hồ sơ bệnh nhân mới tại quầy',
            'data' => ['MaBenhNhan' => $maBenhNhan],
        ], 201);
    }

    /**
     * Đặt lịch tại quầy chuẩn quy trình bệnh viện:
     * Kiểm tra/Cấp Sổ khám bệnh -> Chọn loại khám/dịch vụ -> Chọn Phòng/Bác sĩ/Ca -> Cấp STT & Trả lộ trình khám.
     * POST /le-tan/dat-lich-quay
     */
    public function bookWalkIn(Request $request)
    {
        $v = $request->validate([
            'ma_benh_nhan' => 'required|integer|exists:benhnhan,MaBenhNhan',
            'ma_lich_lam_viec' => 'required|integer|exists:lichlamviec,MaLichLamViec',
            'slot_id' => 'nullable|integer|exists:slot_kham,id',
            'ly_do_kham' => 'required|string|max:255',
            'hinh_thuc_kham' => 'nullable|in:bhyt,dich_vu,theo_yeu_cau',
            'ma_dich_vu' => 'nullable|integer|exists:dichvu,MaDichVu',
            'tu_dong_check_in' => 'nullable|boolean',
            'doi_tuong_uu_tien' => 'nullable|string|max:80',
        ]);

        $account = $request->attributes->get('auth_account');
        $autoCheckIn = array_key_exists('tu_dong_check_in', $v) ? (bool) $v['tu_dong_check_in'] : true;
        $hinhThuc = $v['hinh_thuc_kham'] ?? 'dich_vu';

        $result = DB::transaction(function () use ($v, $account, $autoCheckIn, $hinhThuc) {
            $llv = DB::table('lichlamviec')->where('MaLichLamViec', $v['ma_lich_lam_viec'])->lockForUpdate()->first();
            if (!$llv || $llv->trang_thai === 'da_huy') {
                return ['error' => 'Lịch làm việc không khả dụng', 'status' => 422];
            }

            if (DB::table('slot_kham')->where('MaLichLamViec', $v['ma_lich_lam_viec'])->count() === 0) {
                SlotService::generateForSchedule((int) $v['ma_lich_lam_viec']);
            }

            $slotQuery = DB::table('slot_kham')
                ->where('MaLichLamViec', $v['ma_lich_lam_viec'])
                ->where('trang_thai', 'trong');

            if (!empty($v['slot_id'])) {
                $slotQuery->where('id', $v['slot_id']);
            } else {
                $slotQuery->orderByRaw("CASE WHEN kenh = 'quay' THEN 0 ELSE 1 END")->orderBy('gio_bat_dau');
            }

            $slot = $slotQuery->lockForUpdate()->first();
            if (!$slot) {
                return ['error' => 'Không còn slot trống cho ca khám này', 'status' => 409];
            }

            // 1. Đảm bảo bệnh nhân có Sổ khám bệnh (kiểm tra hoặc cấp mới)
            $book = DB::table('so_kham_benh')->where('MaBenhNhan', $v['ma_benh_nhan'])->first();
            $moiCapSo = false;
            if (!$book) {
                $maSoKham = 'SKB-' . str_pad((string) $v['ma_benh_nhan'], 6, '0', STR_PAD_LEFT);
                $bookId = DB::table('so_kham_benh')->insertGetId([
                    'MaBenhNhan' => $v['ma_benh_nhan'],
                    'ma_so_kham' => $maSoKham,
                    'ngay_cap' => now()->toDateString(),
                    'trang_thai' => 'hoat_dong',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $book = DB::table('so_kham_benh')->where('id', $bookId)->first();
                $moiCapSo = true;
            }

            // 2. Xác định dịch vụ & tổng tiền dự kiến
            $dichVu = !empty($v['ma_dich_vu'])
                ? DB::table('dichvu')->where('MaDichVu', (int) $v['ma_dich_vu'])->first()
                : null;
            $tongTien = $dichVu ? (float) ($dichVu->Gia ?? 0) : 0.0;

            // 3. Tự động cấp STT & Check-in nếu khám ngay tại quầy
            $stt = null;
            $thoiDiemCheckIn = null;
            $maNvCheckIn = null;
            $doiTuongUuTien = !empty($v['doi_tuong_uu_tien']) ? trim($v['doi_tuong_uu_tien']) : null;
            if (!$doiTuongUuTien) {
                $ngaySinh = DB::table('benhnhan')->where('MaBenhNhan', $v['ma_benh_nhan'])->value('ngaysinh');
                if ($ngaySinh) {
                    $age = \Carbon\Carbon::parse($ngaySinh)->age;
                    if ($age >= 80) {
                        $doiTuongUuTien = 'Người cao tuổi';
                    } elseif ($age < 6) {
                        $doiTuongUuTien = 'Trẻ em (< 6 tuổi)';
                    }
                }
            }

            if ($autoCheckIn) {
                $maxStt = DB::table('lichkham as lk')
                    ->join('lichlamviec as lv', 'lk.MaLichLamViec', '=', 'lv.MaLichLamViec')
                    ->where('lv.MaBacSi', $llv->MaBacSi)
                    ->whereDate('lv.Ngay', $llv->Ngay)
                    ->whereNotNull('lk.SoThuTu')
                    ->lockForUpdate()
                    ->max('lk.SoThuTu');
                $stt = ((int) $maxStt) + 1;
                $thoiDiemCheckIn = now();
                $maNvCheckIn = DB::table('nhanviencheckin')
                    ->where('MaTaiKhoan', $account->MaTaiKhoan ?? 0)
                    ->value('MaNhanVien');
            }

            $maLichKham = DB::table('lichkham')->insertGetId([
                'MaBenhNhan' => $v['ma_benh_nhan'],
                'MaLichLamViec' => $v['ma_lich_lam_viec'],
                'SoThuTu' => $stt,
                'TrangThai' => 'confirmed',
                'TrangThaiThanhToan' => 'unpaid',
                'TongTien' => $tongTien,
                'ThoiDiemCheckIn' => $thoiDiemCheckIn,
                'MaNhanVienCheckIn' => $maNvCheckIn,
                'la_uu_tien' => !empty($doiTuongUuTien) ? 1 : 0,
                'doi_tuong_uu_tien' => $doiTuongUuTien,
                'loai_kham' => 'truc_tiep',
                'ly_do_kham' => $v['ly_do_kham'],
            ]);

            if ($dichVu) {
                DB::table('chitietlichkham')->insert([
                    'MaLichKham' => $maLichKham,
                    'MaDichVu' => $dichVu->MaDichVu,
                    'SoLuong' => 1,
                    'DonGia' => $tongTien,
                    'ThanhTien' => $tongTien,
                    'MOTA' => 'Đăng ký tại quầy (' . $hinhThuc . ')',
                    'TRANGTHAIDUYET' => 'confirmed',
                ]);
            }

            DB::table('slot_kham')->where('id', $slot->id)->update([
                'trang_thai' => 'da_dat',
                'MaLichKham' => $maLichKham,
                'updated_at' => now(),
            ]);

            $bn = DB::table('benhnhan as b')
                ->leftJoin('taikhoan as t', 'b.MaTaiKhoan', '=', 't.MaTaiKhoan')
                ->where('b.MaBenhNhan', $v['ma_benh_nhan'])
                ->select(
                    DB::raw("TRIM(CONCAT(COALESCE(b.ho,''), ' ', COALESCE(b.ten,''))) as HoTen"),
                    't.sdt',
                    'b.cccd',
                    'b.BHYT'
                )
                ->first();
            $bacSi = DB::table('bacsi')->where('MaBacSi', $llv->MaBacSi)->first();
            $phong = DB::table('phongkham')->where('MaPhong', $llv->MaPhong)->first();
            $ca = DB::table('cakham')->where('MaCa', $llv->MaCa)->first();

            $tenPhong = $phong?->TenPhong ?? 'Phòng khám theo phân công';
            $tenBacSi = $bacSi ? trim(($bacSi->ho ?? '') . ' ' . ($bacSi->ten ?? '')) : '';
            $qr = 'MEDICORE:LK:' . $maLichKham . ':' . strtoupper(substr(md5('MC-' . $maLichKham . '-' . $v['ma_benh_nhan']), 0, 8));

            $loTrinh = [
                [
                    'buoc' => 1,
                    'dia_diem' => 'Quầy Lễ tân',
                    'noi_dung' => 'Nhận Sổ khám bệnh (' . $book->ma_so_kham . ') & Phiếu hướng dẫn' . ($stt ? " (STT #$stt)" : ''),
                ],
                [
                    'buoc' => 2,
                    'dia_diem' => 'Bàn Điều dưỡng / Sinh hiệu',
                    'noi_dung' => 'Đo huyết áp, nhiệt độ, mạch, SpO2 trước khi vào phòng khám',
                ],
                [
                    'buoc' => 3,
                    'dia_diem' => $tenPhong . ($bacSi?->ChuyenKhoa ? " ({$bacSi->ChuyenKhoa})" : ''),
                    'noi_dung' => "Chờ gọi số #$stt và vào khám với BS. $tenBacSi" . ($slot->gio_bat_dau ? " (dự kiến {$slot->gio_bat_dau})" : ''),
                ],
                [
                    'buoc' => 4,
                    'dia_diem' => 'Khu Cận lâm sàng (nếu có chỉ định)',
                    'noi_dung' => 'Thực hiện Xét nghiệm / Siêu âm / X-Quang theo phiếu chỉ định của bác sĩ rồi quay lại ' . $tenPhong,
                ],
                [
                    'buoc' => 5,
                    'dia_diem' => 'Quầy Thu ngân',
                    'noi_dung' => $hinhThuc === 'bhyt'
                        ? 'Đối chiếu thẻ BHYT & thanh toán phần đồng chi trả (nếu có)'
                        : 'Thanh toán viện phí / dịch vụ & nhận biên lai',
                ],
                [
                    'buoc' => 6,
                    'dia_diem' => 'Quầy Dược',
                    'noi_dung' => 'Nộp toa thuốc để nhận thuốc và nghe hướng dẫn sử dụng trước khi ra về',
                ],
            ];

            return [
                'status' => 201,
                'data' => [
                    'MaLichKham' => $maLichKham,
                    'MaQR' => $qr,
                    'SoThuTu' => $stt,
                    'ThoiDiemCheckIn' => $thoiDiemCheckIn ? $thoiDiemCheckIn->format('Y-m-d H:i:s') : null,
                    'ma_so_kham' => $book->ma_so_kham,
                    'moi_cap_so_kham' => $moiCapSo,
                    'TenBenhNhan' => $bn?->HoTen,
                    'sdt' => $bn?->sdt,
                    'cccd' => $bn?->cccd,
                    'BHYT' => $bn?->BHYT,
                    'TenBacSi' => $tenBacSi,
                    'ChuyenKhoa' => $bacSi?->ChuyenKhoa,
                    'TenPhong' => $tenPhong,
                    'TenCa' => $ca?->TenCa,
                    'Ngay' => $llv->Ngay,
                    'gio_bat_dau' => $slot->gio_bat_dau,
                    'gio_ket_thuc' => $slot->gio_ket_thuc,
                    'hinh_thuc_kham' => $hinhThuc,
                    'TenDichVu' => $dichVu?->TenDichVu,
                    'TongTien' => $tongTien,
                    'doi_tuong_uu_tien' => $doiTuongUuTien,
                    'ly_do_kham' => $v['ly_do_kham'],
                    'lo_trinh_kham' => $loTrinh,
                ],
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['success' => false, 'message' => $result['error']], $result['status']);
        }

        AuditLogger::log('walkin_book', 'lichkham', $result['data']['MaLichKham'], null, $result['data'], $request);

        return response()->json([
            'success' => true,
            'message' => 'Đặt lịch tại quầy thành công',
            'data' => $result['data'],
        ], 201);
    }

    /**
     * Tra cứu lịch khám để đối chiếu trước khi Check-in (theo SĐT, CCCD, Mã QR hoặc #Mã LK).
     * GET /le-tan/tra-cuu-check-in?q=...
     */
    public function lookupForCheckIn(Request $request)
    {
        $raw = trim((string) $request->query('q', ''));
        if ($raw === '') {
            return response()->json(['success' => false, 'message' => 'Vui lòng nhập SĐT, CCCD, Mã lịch khám hoặc quét mã QR'], 422);
        }

        $maLichKhamFromQr = null;
        if (preg_match('/^MEDICORE:LK:(\d+):([A-F0-9]{8})$/i', $raw, $m)) {
            $maLichKhamFromQr = (int) $m[1];
            $lk = DB::table('lichkham')->where('MaLichKham', $maLichKhamFromQr)->first();
            if (!$lk) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám từ mã QR'], 404);
            }
            $expected = strtoupper(substr(md5('MC-' . $lk->MaLichKham . '-' . $lk->MaBenhNhan), 0, 8));
            if (strtoupper($m[2]) !== $expected) {
                return response()->json(['success' => false, 'message' => 'Mã QR không hợp lệ hoặc đã bị giả mạo'], 422);
            }
        }

        $today = now()->toDateString();
        $query = DB::table('lichkham as lk')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->join('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->whereNull('lk.deleted_at')
            ->whereNotIn('lk.TrangThai', ['cancelled', 'rejected'])
            ->select(
                'lk.MaLichKham',
                'lk.MaBenhNhan',
                'lk.MaLichLamViec',
                'lk.SoThuTu',
                'llv.Ngay',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.ngaysinh',
                'bn.gioitinh',
                'bn.cccd',
                'bn.diachi',
                'bn.BHYT',
                'bn.quan_he',
                'tk.sdt',
                'llv.MaBacSi',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'bs.ChuyenKhoa',
                'pk.TenPhong',
                'ck.TenCa',
                'ck.GioBatDau',
                'ck.GioKetThuc',
                'lk.ThoiDiemCheckIn',
                'lk.ThoiDiemCheckOut',
                'lk.TrangThai',
                'lk.TrangThaiThanhToan',
                'lk.TongTien',
                'lk.tien_coc',
                'lk.trang_thai_coc',
                'lk.ly_do_kham',
                'lk.la_uu_tien',
                'lk.doi_tuong_uu_tien',
                'lk.loai_kham',
                'skb.ma_so_kham'
            );

        if ($maLichKhamFromQr !== null) {
            $query->where('lk.MaLichKham', $maLichKhamFromQr);
        } elseif (preg_match('/^#(\d+)$/', $raw, $m)) {
            $query->where('lk.MaLichKham', (int) $m[1]);
        } else {
            $normalizedPhone = ltrim($raw, '0');
            $isShortNumeric = preg_match('/^\d{1,7}$/', $raw) === 1;
            $query->where(function ($q) use ($raw, $normalizedPhone, $isShortNumeric) {
                $q->where('tk.sdt', $raw)
                    ->orWhere('tk.sdt', 'like', "%{$raw}%")
                    ->orWhere('bn.cccd', $raw)
                    ->orWhere('bn.cccd', 'like', "%{$raw}%")
                    ->orWhere(DB::raw("CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))"), 'like', "%{$raw}%");
                if ($normalizedPhone !== '' && $normalizedPhone !== $raw) {
                    $q->orWhere('tk.sdt', $normalizedPhone)
                        ->orWhere('tk.sdt', 'like', "%{$normalizedPhone}%");
                }
                if ($isShortNumeric) {
                    $q->orWhere('lk.MaLichKham', (int) $raw);
                }
            });
        }

        $rows = $query
            ->orderByRaw('CASE WHEN DATE(llv.Ngay) = ? THEN 0 WHEN DATE(llv.Ngay) > ? THEN 1 ELSE 2 END ASC', [$today, $today])
            ->orderBy('llv.Ngay', 'asc')
            ->orderBy('ck.GioBatDau', 'asc')
            ->limit(20)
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

        $data = $rows->map(function ($row) use ($today, $bhytMap, $referralSet) {
            $arr = (array) $row;
            $ngayStr = substr((string) ($row->Ngay ?? ''), 0, 10);
            $arr['is_today'] = $ngayStr === $today;
            $arr['MaQR'] = 'MEDICORE:LK:' . $row->MaLichKham . ':' . strtoupper(substr(md5('MC-' . $row->MaLichKham . '-' . $row->MaBenhNhan), 0, 8));
            $bhyt = $bhytMap->get($row->MaBenhNhan);
            $arr['MucHuongBHYT'] = $bhyt?->MucHuong;
            $arr['NoiDangKyKCB'] = $bhyt?->NoiDangKyKCB;
            $arr['NgayHetHanBHYT'] = $bhyt?->NgayHetHan;
            $arr['co_giay_chuyen_tuyen'] = $referralSet->has($row->MaBenhNhan);
            if (!empty($row->ngaysinh)) {
                $age = \Carbon\Carbon::parse($row->ngaysinh)->age;
                $arr['tuoi'] = $age;
                $arr['goi_y_uu_tien'] = $age >= 80 ? 'Người cao tuổi (>=80)' : ($age < 6 ? 'Trẻ em (< 6 tuổi)' : null);
            }
            return $arr;
        })->values();

        return response()->json([
            'success' => true,
            'message' => $data->isEmpty() ? 'Không tìm thấy lịch khám phù hợp' : 'Tìm thấy ' . $data->count() . ' lịch khám',
            'data' => $data,
        ]);
    }

    /**
     * Check-in bằng quét mã QR (MEDICORE:LK:<MaLichKham>:<hash>) hoặc nhập mã lịch khám (MediCore 6.2).
     * POST /admin/lich-kham/check-in-qr
     */
    public function checkInByQr(Request $request)
    {
        $v = $request->validate([
            'qr_code' => 'required|string|max:120',
        ]);

        $raw = trim($v['qr_code']);
        $maLichKham = null;

        if (preg_match('/^MEDICORE:LK:(\d+):([A-F0-9]{8})$/i', $raw, $m)) {
            $maLichKham = (int) $m[1];
            $lk = DB::table('lichkham')->where('MaLichKham', $maLichKham)->first();
            if (!$lk) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám từ mã QR'], 404);
            }
            $expected = strtoupper(substr(md5('MC-' . $lk->MaLichKham . '-' . $lk->MaBenhNhan), 0, 8));
            if (strtoupper($m[2]) !== $expected) {
                return response()->json(['success' => false, 'message' => 'Mã QR không hợp lệ'], 422);
            }
        } elseif (preg_match('/^#?(\d+)$/', $raw, $m)) {
            $maLichKham = (int) $m[1];
        } else {
            return response()->json(['success' => false, 'message' => 'Định dạng mã QR không hợp lệ'], 422);
        }

        return app(\App\Http\Controllers\benhnhan\LichKhamController::class)->checkIn($request, $maLichKham);
    }

    /**
     * Lễ tân gắn cờ đối tượng ưu tiên cho lịch khám tại quầy.
     * PATCH /le-tan/lich-kham/{maLichKham}/uu-tien
     */
    public function setPriority(Request $request, int $maLichKham)
    {
        $v = $request->validate([
            'la_uu_tien' => 'required|boolean',
            'doi_tuong_uu_tien' => 'nullable|string|max:80',
        ]);

        $lk = DB::table('lichkham')->where('MaLichKham', $maLichKham)->first();
        if (!$lk) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lịch khám'], 404);
        }

        $isPriority = (bool) $v['la_uu_tien'];
        $label = $isPriority ? trim((string) ($v['doi_tuong_uu_tien'] ?? 'Ưu tiên')) : null;

        DB::table('lichkham')->where('MaLichKham', $maLichKham)->update([
            'la_uu_tien' => $isPriority ? 1 : 0,
            'doi_tuong_uu_tien' => $label,
        ]);

        AuditLogger::log(
            'SET_PRIORITY',
            'lichkham',
            $maLichKham,
            ['la_uu_tien' => $lk->la_uu_tien, 'doi_tuong_uu_tien' => $lk->doi_tuong_uu_tien],
            ['la_uu_tien' => $isPriority ? 1 : 0, 'doi_tuong_uu_tien' => $label],
            $request
        );

        return response()->json([
            'success' => true,
            'message' => $isPriority ? "Đã gắn cờ ưu tiên ($label)" : 'Đã bỏ cờ ưu tiên',
        ]);
    }

    /**
     * Lễ tân đổi lịch / đổi bác sĩ cho lịch khám tại quầy.
     * PATCH /le-tan/lich-kham/{maLichKham}/doi-lich
     */
    public function rescheduleWalkIn(Request $request, int $maLichKham)
    {
        $v = $request->validate([
            'ma_lich_lam_viec' => 'required|integer|exists:lichlamviec,MaLichLamViec',
        ]);

        $result = DB::transaction(function () use ($maLichKham, $v) {
            $lk = DB::table('lichkham')
                ->where('MaLichKham', $maLichKham)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if (!$lk) {
                return ['error' => 'Không tìm thấy lịch khám', 'status' => 404];
            }
            if (in_array($lk->TrangThai, ['completed', 'cancelled'], true)) {
                return ['error' => 'Không thể đổi lịch đã hoàn tất hoặc đã hủy', 'status' => 422];
            }

            $newLlvId = (int) $v['ma_lich_lam_viec'];
            $llv = DB::table('lichlamviec')->where('MaLichLamViec', $newLlvId)->lockForUpdate()->first();
            if (!$llv || $llv->trang_thai === 'da_huy') {
                return ['error' => 'Lịch làm việc mới không khả dụng', 'status' => 422];
            }

            if (DB::table('slot_kham')->where('MaLichLamViec', $newLlvId)->count() === 0) {
                SlotService::generateForSchedule($newLlvId);
            }

            $newSlot = DB::table('slot_kham')
                ->where('MaLichLamViec', $newLlvId)
                ->where('trang_thai', 'trong')
                ->orderByRaw("CASE WHEN kenh = 'quay' THEN 0 ELSE 1 END")
                ->orderBy('gio_bat_dau')
                ->lockForUpdate()
                ->first();

            if (!$newSlot) {
                return ['error' => 'Lịch làm việc mới đã hết slot trống', 'status' => 409];
            }

            DB::table('slot_kham')
                ->where('MaLichKham', $maLichKham)
                ->update([
                    'trang_thai' => 'trong',
                    'MaLichKham' => null,
                    'updated_at' => now(),
                ]);

            DB::table('slot_kham')->where('id', $newSlot->id)->update([
                'trang_thai' => 'da_dat',
                'MaLichKham' => $maLichKham,
                'updated_at' => now(),
            ]);

            $updateFields = [
                'MaLichLamViec' => $newLlvId,
                'TrangThai' => 'confirmed',
            ];
            if ($lk->ThoiDiemCheckIn) {
                $maxStt = DB::table('lichkham as l')
                    ->join('lichlamviec as lv', 'l.MaLichLamViec', '=', 'lv.MaLichLamViec')
                    ->where('lv.MaBacSi', $llv->MaBacSi)
                    ->whereDate('lv.Ngay', $llv->Ngay)
                    ->whereNotNull('l.SoThuTu')
                    ->max('l.SoThuTu');
                $updateFields['SoThuTu'] = ((int) $maxStt) + 1;
            }

            DB::table('lichkham')->where('MaLichKham', $maLichKham)->update($updateFields);

            return [
                'status' => 200,
                'new_llv' => $newLlvId,
                'gio_bat_dau' => $newSlot->gio_bat_dau,
                'ma_benh_nhan' => $lk->MaBenhNhan,
                'ngay' => $llv->Ngay,
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['success' => false, 'message' => $result['error']], $result['status']);
        }

        $patientAccId = DB::table('benhnhan')->where('MaBenhNhan', $result['ma_benh_nhan'])->value('MaTaiKhoan');
        if ($patientAccId) {
            \App\Services\NotificationService::send(
                (int) $patientAccId,
                'thong_bao_chung',
                'Lễ tân đã đổi lịch khám cho bạn',
                "Lịch khám #{$maLichKham} đã được chuyển sang ngày {$result['ngay']} lúc {$result['gio_bat_dau']}."
            );
        }

        AuditLogger::log('reschedule_desk', 'lichkham', $maLichKham, null, $result, $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã đổi lịch khám tại quầy thành công',
            'data' => $result,
        ]);
    }

    /**
     * Lễ tân hủy lịch khám tại quầy (trả slot và đánh dấu chờ hoàn cọc nếu đã đóng cọc).
     * POST /le-tan/lich-kham/{maLichKham}/huy
     */
    public function cancelAtDesk(Request $request, int $maLichKham)
    {
        $v = $request->validate([
            'ly_do_huy' => 'nullable|string|max:255',
        ]);

        $account = $request->attributes->get('auth_account');
        $result = DB::transaction(function () use ($maLichKham, $v, $account) {
            $lk = DB::table('lichkham')
                ->where('MaLichKham', $maLichKham)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if (!$lk) {
                return ['error' => 'Không tìm thấy lịch khám', 'status' => 404];
            }
            if (in_array($lk->TrangThai, ['completed', 'cancelled'], true)) {
                return ['error' => 'Lịch khám đã hoàn tất hoặc đã hủy trước đó', 'status' => 422];
            }

            $updateData = [
                'TrangThai' => 'cancelled',
                'ly_do_huy' => $v['ly_do_huy'] ?? 'Hủy tại quầy lễ tân',
                'nguoi_huy' => $account->MaTaiKhoan ?? null,
            ];
            if (($lk->trang_thai_coc ?? null) === 'da_thu' && (float) ($lk->tien_coc ?? 0) > 0) {
                $updateData['trang_thai_coc'] = 'can_hoan_tien';
            }

            DB::table('lichkham')->where('MaLichKham', $maLichKham)->update($updateData);
            DB::table('slot_kham')
                ->where('MaLichKham', $maLichKham)
                ->update([
                    'trang_thai' => 'trong',
                    'MaLichKham' => null,
                    'updated_at' => now(),
                ]);

            return [
                'status' => 200,
                'trang_thai_coc' => $updateData['trang_thai_coc'] ?? $lk->trang_thai_coc,
                'ma_benh_nhan' => $lk->MaBenhNhan,
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['success' => false, 'message' => $result['error']], $result['status']);
        }

        $patientAccId = DB::table('benhnhan')->where('MaBenhNhan', $result['ma_benh_nhan'])->value('MaTaiKhoan');
        if ($patientAccId) {
            \App\Services\NotificationService::send(
                (int) $patientAccId,
                'thong_bao_chung',
                'Lịch khám đã được hủy tại quầy',
                $result['trang_thai_coc'] === 'can_hoan_tien'
                    ? "Lịch khám #{$maLichKham} đã được hủy. Bạn có thể gửi yêu cầu hoàn cọc trong mục Hoàn tiền & Tạm ứng."
                    : "Lịch khám #{$maLichKham} đã được hủy theo yêu cầu tại quầy lễ tân."
            );
        }

        AuditLogger::log('cancel_desk', 'lichkham', $maLichKham, null, $result, $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã hủy lịch khám tại quầy và trả slot trống',
            'data' => $result,
        ]);
    }

    /**
     * Lễ tân cấp / liên kết tài khoản App Bệnh nhân cho khách vãng lai tại quầy.
     * POST /le-tan/benh-nhan/{id}/cap-tai-khoan
     */
    public function provisionAppAccount(Request $request, int $id)
    {
        $v = $request->validate([
            'sdt' => 'nullable|string|max:20',
            'mat_khau' => 'nullable|string|min:6|max:50',
        ]);

        $bn = DB::table('benhnhan')->where('MaBenhNhan', $id)->whereNull('deleted_at')->first();
        if (!$bn) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy bệnh nhân'], 404);
        }
        if ($bn->MaTaiKhoan) {
            $existingAcc = DB::table('taikhoan')->where('MaTaiKhoan', $bn->MaTaiKhoan)->first();
            return response()->json([
                'success' => true,
                'message' => 'Bệnh nhân đã có tài khoản App liên kết (SĐT: ' . ($existingAcc->sdt ?? '') . ')',
                'data' => ['MaTaiKhoan' => $bn->MaTaiKhoan, 'sdt' => $existingAcc->sdt ?? null, 'already_linked' => true],
            ]);
        }

        $rawPhone = trim((string) ($v['sdt'] ?? $bn->sdt_lien_he ?? ''));
        if ($rawPhone === '') {
            return response()->json(['success' => false, 'message' => 'Vui lòng cung cấp số điện thoại để cấp tài khoản App'], 422);
        }
        $normalizedPhone = ltrim($rawPhone, '0');
        $existingByPhone = DB::table('taikhoan')
            ->where('sdt', $normalizedPhone)
            ->orWhere('sdt', $rawPhone)
            ->first();

        $createdNew = false;
        if ($existingByPhone) {
            $maTaiKhoan = (int) $existingByPhone->MaTaiKhoan;
            $loginSdt = $existingByPhone->sdt;
        } else {
            $defaultPass = $v['mat_khau'] ?? '123456';
            $loginSdt = $normalizedPhone !== '' ? $normalizedPhone : $rawPhone;
            $maTaiKhoan = DB::table('taikhoan')->insertGetId([
                'sdt' => $loginSdt,
                'MatKhau' => \Illuminate\Support\Facades\Hash::make($defaultPass),
                'VaiTro' => 'BenhNhan',
                'trangthaihoatdong' => 'active',
                'ngaytao' => now(),
            ]);
            $createdNew = true;
        }

        DB::table('benhnhan')->where('MaBenhNhan', $id)->update([
            'MaTaiKhoan' => $maTaiKhoan,
        ]);

        AuditLogger::log('provision_app_account', 'benhnhan', $id, null, [
            'MaTaiKhoan' => $maTaiKhoan,
            'created_new' => $createdNew,
        ], $request);

        return response()->json([
            'success' => true,
            'message' => $createdNew
                ? "Đã cấp tài khoản App thành công (SĐT: {$loginSdt}, MK mặc định: " . ($v['mat_khau'] ?? '123456') . ')'
                : "Đã liên kết hồ sơ với tài khoản App sẵn có (SĐT: {$loginSdt})",
            'data' => [
                'MaBenhNhan' => $id,
                'MaTaiKhoan' => $maTaiKhoan,
                'sdt' => $loginSdt,
                'created_new' => $createdNew,
            ],
        ]);
    }
}
