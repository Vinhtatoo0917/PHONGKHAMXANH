<?php

namespace App\Http\Controllers\cashier;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BHYTController extends Controller
{
    private const OBJECT_LABELS = [
        'DN' => 'Người lao động làm việc trong các doanh nghiệp',
        'HX' => 'Người lao động trong hợp tác xã, liên hiệp HTX',
        'CH' => 'Người lao động trong cơ quan nhà nước, đơn vị sự nghiệp',
        'NN' => 'Người lao động làm việc trong cơ quan tổ chức nước ngoài',
        'TK' => 'Người lao động trong các tổ chức khác',
        'HC' => 'Cán bộ, công chức, viên chức',
        'XK' => 'Người hoạt động không chuyên trách ở xã, phường, thị trấn',
        'HT' => 'Người hưởng lương hưu, trợ cấp mất sức lao động hàng tháng',
        'TB' => 'Người hưởng trợ cấp TNLĐ-BNN hàng tháng',
        'NO' => 'Người nghỉ việc hưởng trợ cấp ốm đau dài ngày',
        'CT' => 'Người từ đủ 80 tuổi trở lên hưởng trợ cấp tuất hàng tháng',
        'XB' => 'Cán bộ xã, phường, thị trấn đã nghỉ việc hưởng trợ cấp',
        'TN' => 'Người hưởng trợ cấp thất nghiệp',
        'CC' => 'Người có công với cách mạng, Cựu chiến binh',
        'CK' => 'Người có công khác',
        'CB' => 'Cán bộ xã già yếu nghỉ việc',
        'KC' => 'Người tham gia kháng chiến',
        'HD' => 'Đại biểu Quốc hội, HĐND các cấp',
        'TE' => 'Trẻ em dưới 6 tuổi',
        'BT' => 'Người thuộc diện hưởng trợ cấp bảo trợ xã hội hàng tháng',
        'HN' => 'Người thuộc hộ gia đình nghèo',
        'DT' => 'Người dân tộc thiểu số sinh sống tại vùng khó khăn',
        'DK' => 'Người đang sinh sống tại vùng kinh tế - xã hội đặc biệt khó khăn',
        'XD' => 'Người đang sinh sống tại xã đảo, huyện đảo',
        'TS' => 'Thân nhân của người có công với cách mạng',
        'CN' => 'Người thuộc hộ gia đình cận nghèo',
        'HS' => 'Học sinh',
        'SV' => 'Sinh viên',
        'GB' => 'Người thuộc hộ gia đình làm nông, lâm, ngư, diêm nghiệp',
        'GD' => 'Người tham gia BHYT theo hộ gia đình',
    ];

    private const PROVINCE_NAMES = [
        '01' => 'TP. Hà Nội', '02' => 'Hà Giang', '04' => 'Cao Bằng', '06' => 'Bắc Kạn',
        '08' => 'Tuyên Quang', '10' => 'Lào Cai', '11' => 'Điện Biên', '12' => 'Lai Châu',
        '14' => 'Sơn La', '15' => 'Yên Bái', '17' => 'Hòa Bình', '19' => 'Thái Nguyên',
        '20' => 'Lạng Sơn', '22' => 'Quảng Ninh', '24' => 'Bắc Giang', '25' => 'Phú Thọ',
        '26' => 'Vĩnh Phúc', '27' => 'Bắc Ninh', '30' => 'Hải Dương', '31' => 'TP. Hải Phòng',
        '33' => 'Hưng Yên', '34' => 'Thái Bình', '35' => 'Hà Nam', '36' => 'Nam Định',
        '37' => 'Ninh Bình', '38' => 'Thanh Hóa', '40' => 'Nghệ An', '42' => 'Hà Tĩnh',
        '44' => 'Quảng Bình', '45' => 'Quảng Trị', '46' => 'Thừa Thiên Huế', '48' => 'TP. Đà Nẵng',
        '49' => 'Quảng Nam', '51' => 'Quảng Ngãi', '52' => 'Bình Định', '54' => 'Phú Yên',
        '56' => 'Khánh Hòa', '58' => 'Ninh Thuận', '60' => 'Bình Thuận', '62' => 'Kon Tum',
        '64' => 'Gia Lai', '66' => 'Đắk Lắk', '67' => 'Đắk Nông', '68' => 'Lâm Đồng',
        '70' => 'Bình Phước', '72' => 'Tây Ninh', '74' => 'Bình Dương', '75' => 'Đồng Nai',
        '77' => 'Bà Rịa - Vũng Tàu', '79' => 'TP. Hồ Chí Minh', '80' => 'Long An', '82' => 'Tiền Giang',
        '83' => 'Bến Tre', '84' => 'Trà Vinh', '86' => 'Vĩnh Long', '87' => 'Đồng Tháp',
        '89' => 'An Giang', '91' => 'Kiên Giang', '92' => 'TP. Cần Thơ', '93' => 'Hậu Giang',
        '94' => 'Sóc Trăng', '95' => 'Bạc Liêu', '96' => 'Cà Mau', '97' => 'Bộ Quốc phòng', '98' => 'Bộ Công an',
    ];

    private const TUYEN_FACTORS = [
        'dung_tuyen' => 1.0,
        'thong_tuyen_huyen' => 1.0,
        'trai_tuyen_huyen' => 0.7,
        'trai_tuyen_tinh' => 0.6,
        'trai_tuyen_tw' => 0.4,
    ];

    private function parseCardCode(string $raw): array
    {
        $code = strtoupper(preg_replace('/\s+/', '', $raw));
        if (strlen($code) !== 15) {
            return ['valid' => false, 'message' => 'Số thẻ BHYT phải đúng 15 ký tự (VD: DN4790123456789)'];
        }

        $objectCode = substr($code, 0, 2);
        $benefitLevel = substr($code, 2, 1);
        $provinceCode = substr($code, 3, 2);
        $serial = substr($code, 5, 10);

        if (!array_key_exists($objectCode, self::OBJECT_LABELS)) {
            return ['valid' => false, 'message' => "Mã đối tượng BHYT '$objectCode' không hợp lệ"];
        }

        if (!in_array($benefitLevel, ['1', '2', '3', '4', '5'], true) || !ctype_digit($provinceCode) || !ctype_digit($serial)) {
            return ['valid' => false, 'message' => 'Cấu trúc số thẻ BHYT không hợp lệ (mã quyền lợi 1-5, mã tỉnh 2 số, mã BHXH 10 số)'];
        }

        $mucHuong = match ($benefitLevel) {
            '1', '2', '5' => 100,
            '3' => 95,
            default => 80,
        };

        $benefitDesc = match ($benefitLevel) {
            '1' => '100% chi phí KCB (không áp dụng giới hạn tỷ lệ thanh toán)',
            '2' => '100% chi phí KCB (có giới hạn tỷ lệ thanh toán theo danh mục)',
            '3' => '95% chi phí KCB trong phạm vi BHYT',
            '4' => '80% chi phí KCB trong phạm vi BHYT',
            '5' => '100% chi phí KCB kể cả ngoài phạm vi (Lực lượng vũ trang)',
        };

        return [
            'valid' => true,
            'so_the_bhyt' => $code,
            'ma_doi_tuong' => $objectCode,
            'ten_doi_tuong' => self::OBJECT_LABELS[$objectCode],
            'ma_quyen_loi' => $benefitLevel,
            'mo_ta_quyen_loi' => $benefitDesc,
            'muc_huong_phan_tram' => $mucHuong,
            'ma_tinh' => $provinceCode,
            'ten_tinh' => self::PROVINCE_NAMES[$provinceCode] ?? "Tỉnh/TP mã $provinceCode",
            'ma_bhxh' => $serial,
        ];
    }

    /**
     * Kiểm tra định dạng, giải mã chuẩn BHXH & hiệu lực thẻ BHYT 15 ký tự (MediCore 11.2).
     * POST /bhyt/kiem-tra-the
     */
    public function validateCard(Request $request)
    {
        $validated = $request->validate([
            'so_the_bhyt' => 'required|string',
            'ngay_bat_dau' => 'nullable|date',
            'ngay_het_han' => 'nullable|date',
            'noi_dk_kcb' => 'nullable|string|max:255',
            'tuyen_kcb' => 'nullable|in:dung_tuyen,thong_tuyen_huyen,trai_tuyen_huyen,trai_tuyen_tinh,trai_tuyen_tw',
            'ma_benh_nhan' => 'nullable|integer',
        ]);

        $raw = trim($validated['so_the_bhyt']);
        $ngayBatDau = $validated['ngay_bat_dau'] ?? null;
        $ngayHetHan = $validated['ngay_het_han'] ?? null;
        $noiDkKcb = $validated['noi_dk_kcb'] ?? null;

        // Hỗ trợ chuỗi QR thẻ BHYT (phân tách bằng |)
        if (str_contains($raw, '|')) {
            $parts = explode('|', $raw);
            $raw = trim($parts[0] ?? '');
            if (!$noiDkKcb && !empty($parts[5])) {
                $noiDkKcb = trim($parts[5]);
            }
            if (!$ngayBatDau && !empty($parts[6]) && preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', trim($parts[6]), $dm)) {
                $ngayBatDau = "{$dm[3]}-{$dm[2]}-{$dm[1]}";
            }
            if (!$ngayHetHan && !empty($parts[7]) && preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', trim($parts[7]), $dm)) {
                $ngayHetHan = "{$dm[3]}-{$dm[2]}-{$dm[1]}";
            }
        }

        $parsed = $this->parseCardCode($raw);
        if (!$parsed['valid']) {
            return response()->json([
                'success' => false,
                'message' => $parsed['message'],
            ], 422);
        }

        $today = now()->toDateString();
        $isExpired = !empty($ngayHetHan) && $ngayHetHan < $today;
        $notStarted = !empty($ngayBatDau) && $ngayBatDau > $today;

        $coChuyenTuyen = false;
        if (!empty($validated['ma_benh_nhan'])) {
            $coChuyenTuyen = DB::table('ho_so_giay_to_bhyt')
                ->where('MaBenhNhan', (int) $validated['ma_benh_nhan'])
                ->where('loai_giay_to', 'giay_chuyen_tuyen')
                ->where('trang_thai', 'da_duyet')
                ->exists();
        }

        $tuyen = $validated['tuyen_kcb'] ?? ($coChuyenTuyen ? 'dung_tuyen' : 'dung_tuyen');
        $heSoTuyen = self::TUYEN_FACTORS[$tuyen] ?? 1.0;
        $tyLeThucTe = round($parsed['muc_huong_phan_tram'] * $heSoTuyen, 1);

        return response()->json([
            'success' => !$isExpired && !$notStarted,
            'message' => $isExpired
                ? 'Thẻ BHYT đã hết hạn sử dụng'
                : ($notStarted ? 'Thẻ BHYT chưa đến ngày hiệu lực' : 'Thẻ BHYT hợp lệ & còn hiệu lực'),
            'data' => [
                'so_the_bhyt' => $parsed['so_the_bhyt'],
                'ma_doi_tuong' => $parsed['ma_doi_tuong'],
                'ten_doi_tuong' => $parsed['ten_doi_tuong'],
                'ma_quyen_loi' => $parsed['ma_quyen_loi'],
                'mo_ta_quyen_loi' => $parsed['mo_ta_quyen_loi'],
                'muc_huong_phan_tram' => $parsed['muc_huong_phan_tram'],
                'ma_tinh' => $parsed['ma_tinh'],
                'ten_tinh' => $parsed['ten_tinh'],
                'ma_bhxh' => $parsed['ma_bhxh'],
                'noi_dk_kcb' => $noiDkKcb,
                'ngay_bat_dau' => $ngayBatDau,
                'ngay_het_han' => $ngayHetHan,
                'con_hieu_luc' => !$isExpired && !$notStarted,
                'co_giay_chuyen_tuyen' => $coChuyenTuyen,
                'tuyen_kcb' => $tuyen,
                'he_so_tuyen' => $heSoTuyen,
                'ty_le_chi_tra_thuc_te' => $tyLeThucTe,
            ],
        ], ($isExpired || $notStarted) ? 422 : 200);
    }

    /**
     * Lễ tân lưu / đồng bộ thông tin thẻ BHYT đã đối chiếu vào hồ sơ Bệnh nhân.
     * POST /le-tan/bhyt/luu-the
     */
    public function saveCardForPatient(Request $request)
    {
        $v = $request->validate([
            'ma_benh_nhan' => 'required|integer|exists:benhnhan,MaBenhNhan',
            'so_the_bhyt' => 'required|string',
            'ho_ten_tren_the' => 'nullable|string|max:255',
            'ngay_sinh_tren_the' => 'nullable|date',
            'dia_chi_dang_ky' => 'nullable|string|max:255',
            'noi_dk_kcb' => 'nullable|string|max:255',
            'ngay_bat_dau' => 'nullable|date',
            'ngay_het_han' => 'nullable|date',
        ]);

        $parsed = $this->parseCardCode($v['so_the_bhyt']);
        if (!$parsed['valid']) {
            return response()->json(['success' => false, 'message' => $parsed['message']], 422);
        }

        $today = now()->toDateString();
        $isExpired = !empty($v['ngay_het_han']) && $v['ngay_het_han'] < $today;
        $trangThai = $isExpired ? 'het_han' : 'con_hieu_luc';

        $bn = DB::table('benhnhan')->where('MaBenhNhan', (int) $v['ma_benh_nhan'])->first();
        $hoTen = $v['ho_ten_tren_the'] ?: trim(($bn->ho ?? '') . ' ' . ($bn->ten ?? ''));

        $existing = DB::table('bhyt')->where('MaBenhNhan', (int) $v['ma_benh_nhan'])->orderByDesc('MaBHYT')->first();
        $payload = [
            'MaBenhNhan' => (int) $v['ma_benh_nhan'],
            'SoTheBHYT' => $parsed['so_the_bhyt'],
            'HoTenTrenThe' => $hoTen,
            'NgaySinhTrenThe' => $v['ngay_sinh_tren_the'] ?? $bn->ngaysinh ?? null,
            'DiaChiDangKy' => $v['dia_chi_dang_ky'] ?? $bn->diachi ?? null,
            'NoiDangKyKCB' => $v['noi_dk_kcb'] ?? null,
            'NgayBatDau' => $v['ngay_bat_dau'] ?? null,
            'NgayHetHan' => $v['ngay_het_han'] ?? null,
            'MucHuong' => $parsed['muc_huong_phan_tram'],
            'TrangThai' => $trangThai,
            'NguonDuLieu' => 'le_tan_tra_cuu',
        ];

        if ($existing) {
            DB::table('bhyt')->where('MaBHYT', $existing->MaBHYT)->update($payload);
            $bhytId = $existing->MaBHYT;
        } else {
            $bhytId = DB::table('bhyt')->insertGetId($payload);
        }

        DB::table('benhnhan')->where('MaBenhNhan', (int) $v['ma_benh_nhan'])->update([
            'BHYT' => $parsed['so_the_bhyt'],
        ]);

        AuditLogger::log('save_bhyt_card', 'bhyt', $bhytId, $existing, $payload, $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu & đồng bộ thông tin thẻ BHYT vào hồ sơ bệnh nhân',
            'data' => DB::table('bhyt')->where('MaBHYT', $bhytId)->first(),
        ]);
    }

    /**
     * Áp dụng giảm trừ BHYT theo mức hưởng & hệ số tuyến cho hóa đơn (MediCore 11.3).
     * Đồng bộ thẻ BHYT sang hồ sơ bệnh nhân (nếu có nhập thẻ mới), cập nhật hóa đơn & gửi thông báo BN.
     * POST /cashier/invoices/{maHoaDon}/ap-dung-bhyt
     */
    public function applyToInvoice(Request $request, $maHoaDon)
    {
        $validated = $request->validate([
            'tuyen_kcb' => 'required|in:dung_tuyen,thong_tuyen_huyen,trai_tuyen_huyen,trai_tuyen_tinh,trai_tuyen_tw',
            'muc_huong' => 'nullable|integer|min:0|max:100',
            'so_the_bhyt' => 'nullable|string|max:120',
            'noi_dk_kcb' => 'nullable|string|max:255',
            'ngay_bat_dau' => 'nullable|date',
            'ngay_het_han' => 'nullable|date',
        ]);

        $invoice = DB::table('hoadon')->where('MaHoaDon', $maHoaDon)->whereNull('deleted_at')->first();
        if (!$invoice) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hóa đơn'], 404);
        }

        if ($invoice->TrangThai === 'paid') {
            return response()->json(['success' => false, 'message' => 'Hóa đơn đã thanh toán, không thể áp dụng lại BHYT'], 422);
        }
        if (($invoice->LoaiHoaDon ?? '') === 'dat_coc') {
            return response()->json(['success' => false, 'message' => 'Không áp dụng giảm trừ BHYT cho hóa đơn đặt cọc'], 422);
        }

        // Nếu Thu ngân truyền số thẻ BHYT hợp lệ -> giải mã mức hưởng & đồng bộ sang bảng bhyt + benhnhan
        $parsedCard = null;
        if (!empty($validated['so_the_bhyt'])) {
            $rawCard = trim($validated['so_the_bhyt']);
            if (str_contains($rawCard, '|')) {
                $rawCard = trim(explode('|', $rawCard)[0] ?? '');
            }
            $parsed = $this->parseCardCode($rawCard);
            if (!$parsed['valid']) {
                return response()->json(['success' => false, 'message' => $parsed['message']], 422);
            }
            $parsedCard = $parsed;

            $existingBhyt = DB::table('bhyt')->where('MaBenhNhan', $invoice->MaBenhNhan)->orderByDesc('MaBHYT')->first();
            $bn = DB::table('benhnhan')->where('MaBenhNhan', $invoice->MaBenhNhan)->first();
            $bhytPayload = [
                'MaBenhNhan' => $invoice->MaBenhNhan,
                'SoTheBHYT' => $parsed['so_the_bhyt'],
                'HoTenTrenThe' => trim(($bn->ho ?? '') . ' ' . ($bn->ten ?? '')),
                'NoiDangKyKCB' => $validated['noi_dk_kcb'] ?? ($existingBhyt->NoiDangKyKCB ?? null),
                'NgayBatDau' => $validated['ngay_bat_dau'] ?? ($existingBhyt->NgayBatDau ?? null),
                'NgayHetHan' => $validated['ngay_het_han'] ?? ($existingBhyt->NgayHetHan ?? null),
                'MucHuong' => $parsed['muc_huong_phan_tram'],
                'TrangThai' => 'con_hieu_luc',
                'NguonDuLieu' => 'thu_ngan_ap_bhyt',
            ];
            if ($existingBhyt) {
                DB::table('bhyt')->where('MaBHYT', $existingBhyt->MaBHYT)->update($bhytPayload);
            } else {
                DB::table('bhyt')->insert($bhytPayload);
            }
            DB::table('benhnhan')->where('MaBenhNhan', $invoice->MaBenhNhan)->update([
                'BHYT' => $parsed['so_the_bhyt'],
            ]);
        }

        $latestBhyt = DB::table('bhyt')
            ->where('MaBenhNhan', $invoice->MaBenhNhan)
            ->orderByDesc('MaBHYT')
            ->first();

        $effectiveExpiry = $validated['ngay_het_han'] ?? ($latestBhyt->NgayHetHan ?? null);
        if (!empty($effectiveExpiry) && substr((string) $effectiveExpiry, 0, 10) < now()->toDateString()) {
            return response()->json([
                'success' => false,
                'message' => 'Thẻ BHYT đã hết hạn sử dụng (' . substr((string) $effectiveExpiry, 0, 10) . '), không thể áp dụng giảm trừ',
            ], 422);
        }

        $mucHuong = $validated['muc_huong']
            ?? ($parsedCard['muc_huong_phan_tram'] ?? null)
            ?? ($latestBhyt->MucHuong ?? null)
            ?? 80;

        $heSoTuyen = self::TUYEN_FACTORS[$validated['tuyen_kcb']];
        $tongTien = (float) ($invoice->TongTien ?? 0);

        // Tách danh mục BHYT vs Dịch vụ yêu cầu (chỉ áp % BHYT cho các dòng duoc_bhyt_chi_tra = 1)
        $ctRows = DB::table('ct_hoadon')->where('MaHoaDon', $maHoaDon)->get();
        if ($ctRows->isNotEmpty()) {
            $tienTrongBhyt = (float) $ctRows->where('duoc_bhyt_chi_tra', true)->sum('ThanhTien');
            $tienDichVuYeuCau = max(0.0, $tongTien - $tienTrongBhyt);
        } else {
            $tienTrongBhyt = $tongTien;
            $tienDichVuYeuCau = 0.0;
        }

        $giamBhyt = round($tienTrongBhyt * ($mucHuong / 100.0) * $heSoTuyen, 2);
        $daCoc = (float) ($invoice->da_coc ?? 0);
        $phaiTra = max(0, round($tongTien - $giamBhyt - $daCoc, 2));

        DB::table('hoadon')->where('MaHoaDon', $maHoaDon)->update([
            'GiamBHYT' => $giamBhyt,
            'SoTienPhaiTra' => $phaiTra,
            'tuyen_kcb' => $validated['tuyen_kcb'],
            'he_so_tuyen' => $heSoTuyen,
        ]);

        $updated = DB::table('hoadon')->where('MaHoaDon', $maHoaDon)->first();
        AuditLogger::log('apply_bhyt', 'hoadon', $maHoaDon, $invoice, $updated, $request);

        // Đồng bộ thông báo sang App Bệnh nhân
        try {
            $bnAccId = DB::table('benhnhan')->where('MaBenhNhan', $invoice->MaBenhNhan)->value('MaTaiKhoan');
            if ($bnAccId) {
                \App\Services\NotificationService::send(
                    (int) $bnAccId,
                    'thong_bao_chung',
                    'Đã áp dụng BHYT vào hóa đơn #' . $maHoaDon,
                    'Quỹ BHYT chi trả ' . number_format($giamBhyt, 0, ',', '.') . ' đ (mức hưởng ' . $mucHuong . '%, hệ số ' . $heSoTuyen . '). Số tiền bạn cần thanh toán còn ' . number_format($phaiTra, 0, ',', '.') . ' đ.'
                );
            }
        } catch (\Throwable $e) {
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã áp dụng BHYT vào hóa đơn #' . $maHoaDon . ' (Quỹ BHYT trả: ' . number_format($giamBhyt, 0, ',', '.') . ' đ • BN trả: ' . number_format($phaiTra, 0, ',', '.') . ' đ)',
            'data' => [
                'invoice' => $updated,
                'muc_huong' => (int) $mucHuong,
                'he_so_tuyen' => $heSoTuyen,
                'tien_trong_bhyt' => $tienTrongBhyt,
                'tien_dich_vu_yeu_cau' => $tienDichVuYeuCau,
                'giam_bhyt' => $giamBhyt,
                'phai_tra' => $phaiTra,
            ],
        ]);
    }

    /**
     * Lấy danh sách hồ sơ BHYT đã thanh toán trong kỳ để Đối soát & Xuất XML (chuẩn 4210 / TT22-BYT).
     */
    private function fetchSettlementRows(string $thang, ?string $tuyenFilter = null)
    {
        $bhytLatest = DB::table('bhyt')
            ->select('MaBenhNhan', DB::raw('MAX(MaBHYT) as max_id'))
            ->groupBy('MaBenhNhan');

        $query = DB::table('hoadon as hd')
            ->join('benhnhan as bn', 'hd.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoinSub($bhytLatest, 'bl', fn ($j) => $j->on('bn.MaBenhNhan', '=', 'bl.MaBenhNhan'))
            ->leftJoin('bhyt', 'bl.max_id', '=', 'bhyt.MaBHYT')
            ->leftJoin('lichkham as lk', 'hd.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('lichlamviec as llv', 'lk.MaLichLamViec', '=', 'llv.MaLichLamViec')
            ->leftJoin('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('ketluankham as kl', function ($j) {
                $j->on('hd.MaLichKham', '=', 'kl.MaLichKham')->whereNull('kl.deleted_at');
            })
            ->where('hd.TrangThai', 'paid')
            ->where('hd.GiamBHYT', '>', 0)
            ->whereNull('hd.deleted_at')
            ->whereRaw("DATE_FORMAT(hd.NgayTao, '%Y-%m') = ?", [$thang])
            ->select(
                'hd.MaHoaDon',
                'hd.MaLichKham',
                'hd.NgayTao',
                'hd.TongTien',
                'hd.GiamBHYT',
                'hd.SoTienPhaiTra',
                'hd.tuyen_kcb',
                'hd.he_so_tuyen',
                'bn.MaBenhNhan',
                'bn.ngaysinh',
                'bn.gioitinh',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as HoTen"),
                DB::raw("COALESCE(NULLIF(bhyt.SoTheBHYT, ''), bn.BHYT) as SoTheBHYT"),
                'bhyt.NoiDangKyKCB',
                'bhyt.MucHuong',
                'kl.ma_icd10_chinh',
                'kl.ChanDoan',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'k.TenKhoa'
            )
            ->orderByDesc('hd.NgayTao')
            ->orderByDesc('hd.MaHoaDon');

        if ($tuyenFilter && $tuyenFilter !== 'all') {
            if ($tuyenFilter === 'dung_tuyen') {
                $query->where(function ($q) {
                    $q->whereNull('hd.tuyen_kcb')->orWhereIn('hd.tuyen_kcb', ['dung_tuyen', 'thong_tuyen_huyen']);
                });
            } elseif ($tuyenFilter === 'trai_tuyen') {
                $query->whereIn('hd.tuyen_kcb', ['trai_tuyen_huyen', 'trai_tuyen_tinh', 'trai_tuyen_tw']);
            }
        }

        return $query->get()->map(function ($r) {
            $warns = [];
            $card = trim((string) ($r->SoTheBHYT ?? ''));
            if (strlen($card) !== 15) {
                $warns[] = 'Thiếu / sai mã thẻ BHYT 15 ký tự';
            }
            if (empty($r->ma_icd10_chinh)) {
                $warns[] = 'Thiếu mã bệnh ICD-10 (BS chưa gắn)';
            }
            $r->tuyen_kcb = $r->tuyen_kcb ?: 'dung_tuyen';
            $r->MucHuong = (int) ($r->MucHuong ?: 80);
            $r->canh_bao = $warns;
            $r->hop_le = count($warns) === 0;
            return $r;
        });
    }

    /**
     * Xem trước & Đối soát hồ sơ BHYT trước khi xuất XML Quyết toán hàng tháng.
     * GET /cashier/bhyt/quyet-toan-preview?thang=2026-11
     */
    public function previewXml(Request $request)
    {
        $thang = $request->query('thang', now()->format('Y-m'));
        $tuyen = $request->query('tuyen', 'all');
        $rows = $this->fetchSettlementRows($thang, $tuyen);

        $availableMonths = DB::table('hoadon')
            ->where('TrangThai', 'paid')
            ->where('GiamBHYT', '>', 0)
            ->whereNull('deleted_at')
            ->selectRaw("DATE_FORMAT(NgayTao, '%Y-%m') as ym, COUNT(*) as cnt")
            ->groupBy('ym')
            ->orderByDesc('ym')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'thang' => $thang,
                'summary' => [
                    'so_ho_so' => $rows->count(),
                    'so_hop_le' => $rows->where('hop_le', true)->count(),
                    'so_canh_bao' => $rows->where('hop_le', false)->count(),
                    'tong_chi_phi' => (float) $rows->sum('TongTien'),
                    'tong_bhyt_de_nghi' => (float) $rows->sum('GiamBHYT'),
                    'tong_bn_cung_chi_tra' => (float) $rows->sum('SoTienPhaiTra'),
                ],
                'available_months' => $availableMonths,
                'rows' => $rows->values(),
            ],
        ]);
    }

    /**
     * Xuất XML quyết toán BHYT hàng tháng theo chuẩn QĐ 4210/QĐ-BYT & TT 22/2023/TT-BYT (MediCore 11.6).
     * GET /cashier/bhyt/quyet-toan-xml?thang=2026-11
     */
    public function exportXml(Request $request)
    {
        $thang = $request->query('thang', now()->format('Y-m'));
        $tuyen = $request->query('tuyen', 'all');
        $rows = $this->fetchSettlementRows($thang, $tuyen);

        $hdIds = $rows->pluck('MaHoaDon')->all();
        $ctByHd = empty($hdIds)
            ? collect()
            : DB::table('ct_hoadon')->whereIn('MaHoaDon', $hdIds)->get()->groupBy('MaHoaDon');

        $xml = new \SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><GIAMDINHHS></GIAMDINHHS>');
        $thongTin = $xml->addChild('THONGTINDONVI');
        $thongTin->addChild('MA_CSKCB', '74001');
        $thongTin->addChild('TEN_CSKCB', htmlspecialchars((string) (config('hospital.name') ?? 'BỆNH VIỆN MEDICORE - ĐH THỦ DẦU MỘT')));
        $thongTin->addChild('KY_QUYET_TOAN', htmlspecialchars($thang));
        $thongTin->addChild('NGAY_LAP_BAO_CAO', now()->format('Y-m-d H:i:s'));
        $thongTin->addChild('SO_LUONG_HOSO', (string) $rows->count());
        $thongTin->addChild('TONG_CHI_PHI_KY', (string) round((float) $rows->sum('TongTien'), 2));
        $thongTin->addChild('TONG_BHYT_DE_NGHI', (string) round((float) $rows->sum('GiamBHYT'), 2));
        $thongTin->addChild('TONG_BN_CUNG_CHI_TRA', (string) round((float) $rows->sum('SoTienPhaiTra'), 2));

        $ds = $xml->addChild('DANHSACH_HOSO');
        foreach ($rows as $r) {
            $hs = $ds->addChild('HOSO');
            $hs->addChild('MA_HOA_DON', (string) $r->MaHoaDon);
            $hs->addChild('MA_BN', (string) $r->MaBenhNhan);
            $hs->addChild('HO_TEN', htmlspecialchars((string) $r->HoTen));
            $hs->addChild('NGAY_SINH', htmlspecialchars((string) ($r->ngaysinh ?? '')));
            $hs->addChild('GIOI_TINH', htmlspecialchars((string) ($r->gioitinh ?? '')));
            $hs->addChild('MA_THE', htmlspecialchars((string) ($r->SoTheBHYT ?? '')));
            $hs->addChild('MA_DKBD', htmlspecialchars((string) ($r->NoiDangKyKCB ?? '74001')));
            $hs->addChild('MUC_HUONG', (string) $r->MucHuong);
            $hs->addChild('TEN_KHOA', htmlspecialchars((string) ($r->TenKhoa ?? '')));
            $hs->addChild('BAC_SI_KHAM', htmlspecialchars((string) ($r->TenBacSi ?? '')));
            $hs->addChild('MA_BENH_CHINH', htmlspecialchars((string) ($r->ma_icd10_chinh ?? '')));
            $hs->addChild('CHAN_DOAN', htmlspecialchars((string) ($r->ChanDoan ?? '')));
            $hs->addChild('TUYEN_KCB', htmlspecialchars((string) ($r->tuyen_kcb ?? 'dung_tuyen')));
            $hs->addChild('TONG_CHI_PHI', (string) $r->TongTien);
            $hs->addChild('TIEN_BHYT_TT', (string) $r->GiamBHYT);
            $hs->addChild('TIEN_BN_TT', (string) $r->SoTienPhaiTra);
            $hs->addChild('NGAY_LAP', (string) $r->NgayTao);

            $ctNode = $hs->addChild('CHI_TIET_DICH_VU');
            foreach ($ctByHd->get($r->MaHoaDon, collect()) as $ct) {
                $m = $ctNode->addChild('MUC');
                $m->addChild('TEN_DICH_VU', htmlspecialchars((string) ($ct->TenHienThi ?? $ct->MoTa ?? $ct->Loai ?? 'Dịch vụ y tế')));
                $m->addChild('SO_LUONG', (string) ($ct->SoLuong ?? 1));
                $m->addChild('DON_GIA', (string) ($ct->DonGia ?? 0));
                $m->addChild('THANH_TIEN', (string) ($ct->ThanhTien ?? 0));
                $m->addChild('TRONG_BHYT', !empty($ct->duoc_bhyt_chi_tra) ? '1' : '0');
            }
        }

        // Format XML đẹp dễ đọc
        $dom = dom_import_simplexml($xml)->ownerDocument;
        $dom->formatOutput = true;
        $xmlString = $dom->saveXML();

        AuditLogger::log('export_bhyt_xml', 'hoadon', 0, null, [
            'ky_quyet_toan' => $thang,
            'so_ho_so' => $rows->count(),
            'tong_bhyt_de_nghi' => (float) $rows->sum('GiamBHYT'),
        ], $request);

        return response($xmlString, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"quyet-toan-bhyt-{$thang}.xml\"",
        ]);
    }
}
