<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ComprehensiveHospitalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $today = today()->toDateString();
        $now = now();

        $doctors = DB::table('bacsi')->orderBy('MaBacSi')->get();
        $mainDoc = $doctors->first();
        $clsDocs = DB::table('bacsi')
            ->where(function ($q) {
                $q->where('ChuyenKhoa', 'like', '%Xét nghiệm%')
                  ->orWhere('ChuyenKhoa', 'like', '%Chẩn đoán hình ảnh%');
            })
            ->get();

        $patients = DB::table('benhnhan')->whereNull('deleted_at')->orderBy('MaBenhNhan')->limit(25)->get();
        $benhs = DB::table('benh')->limit(10)->get();
        $thuocs = DB::table('thuoc')->limit(12)->get();
        $dichVus = DB::table('dichvu')->where('MaKhoa', '!=', 1)->limit(10)->get();
        $roomsKham = DB::table('phongkham')->limit(10)->get();
        $cas = DB::table('cakham')->orderBy('MaCa')->get();
        $nurseAcc = DB::table('taikhoan')->where('VaiTro', 'yta')->first();
        $cashier = DB::table('nhanvienthungan')->first();

        if (!$mainDoc || $patients->isEmpty() || $thuocs->isEmpty() || $cas->isEmpty()) {
            $this->command?->warn('Thiếu dữ liệu nền (bacsi/benhnhan/thuoc/cakham).');
            return;
        }

        // Đảm bảo Bác sĩ #1 là Trưởng khoa Khoa 1 để dễ test quyền Trưởng khoa
        if ($mainDoc->MaKhoa) {
            DB::table('bacsi')->where('MaBacSi', $mainDoc->MaBacSi)->update(['la_truong_khoa' => 1]);
            DB::table('khu_dieu_tri')->where('MaKhoa', $mainDoc->MaKhoa)->update(['truong_khoa_id' => $mainDoc->MaBacSi]);
        }

        // 1. LỊCH LÀM VIỆC HÔM NAY + 3 NGÀY TỚI (cho BS chính, BS khác & BS CLS)
        $todayLlvByDoc = [];
        $activeDocs = $doctors->take(6)->merge($clsDocs)->unique('MaBacSi');
        foreach ($activeDocs as $idx => $doc) {
            $roomId = $roomsKham[$idx % max(1, $roomsKham->count())]->MaPhong ?? 1;
            foreach ([0, 1, 2, 3] as $dayOffset) {
                $dStr = today()->addDays($dayOffset)->toDateString();
                foreach ($cas->take(2) as $ca) {
                    $existing = DB::table('lichlamviec')
                        ->where('MaBacSi', $doc->MaBacSi)
                        ->whereDate('Ngay', $dStr)
                        ->where('MaCa', $ca->MaCa)
                        ->first();
                    if (!$existing) {
                        $llvId = DB::table('lichlamviec')->insertGetId([
                            'MaBacSi' => $doc->MaBacSi,
                            'Ngay' => $dStr,
                            'MaCa' => $ca->MaCa,
                            'MaPhong' => $roomId,
                            'trang_thai' => 'active',
                            'quota_online' => 20,
                            'quota_quay' => 15,
                        ]);
                    } else {
                        $llvId = $existing->MaLichLamViec;
                    }
                    if ($dayOffset === 0 && !isset($todayLlvByDoc[$doc->MaBacSi])) {
                        $todayLlvByDoc[$doc->MaBacSi] = $llvId;
                    }
                }
            }
        }

        $mainLlvId = $todayLlvByDoc[$mainDoc->MaBacSi];
        $clsDocId = $clsDocs->first()->MaBacSi ?? $mainDoc->MaBacSi;

        // 2. 16 LƯỢT KHÁM HÔM NAY ĐỦ MỌI TRẠNG THÁI + SINH HIỆU + CLS + ĐƠN THUỐC + HÓA ĐƠN
        $statuses = [
            'examining', 'examining',
            'confirmed', 'confirmed', 'confirmed', 'confirmed', 'confirmed',
            'cho_ket_qua_xn', 'cho_ket_qua_xn', 'cho_ket_qua_xn',
            'completed', 'completed', 'completed', 'completed',
            'pending', 'pending',
        ];
        $createdLkIds = [];
        foreach ($statuses as $i => $st) {
            $pat = $patients[$i % $patients->count()];
            $checkedIn = in_array($st, ['examining', 'confirmed', 'cho_ket_qua_xn', 'completed'], true);
            $lkId = DB::table('lichkham')->insertGetId([
                'MaBenhNhan' => $pat->MaBenhNhan,
                'MaLichLamViec' => $mainLlvId,
                'SoThuTu' => 101 + $i,
                'TrangThai' => $st,
                'TrangThaiThanhToan' => $st === 'completed' ? 'paid' : 'unpaid',
                'TongTien' => 250000 + ($i * 35000),
                'ThoiDiemCheckIn' => $checkedIn ? now()->subMinutes(90 - ($i * 4)) : null,
                'bat_dau_kham_luc' => in_array($st, ['examining', 'cho_ket_qua_xn', 'completed'], true) ? now()->subMinutes(60 - ($i * 3)) : null,
                'hoan_thanh_luc' => $st === 'completed' ? now()->subMinutes(15) : null,
                'la_uu_tien' => $i === 0 ? 1 : 0,
                'tien_coc' => 50000,
                'trang_thai_coc' => 'da_coc',
            ]);
            $createdLkIds[] = ['lkId' => $lkId, 'pat' => $pat, 'status' => $st];

            // Sinh hiệu cho các ca đã check-in
            if ($checkedIn && $i !== 5) {
                $w = 52 + ($i % 25);
                $h = 158 + ($i % 18);
                $bmi = round($w / (($h / 100) * ($h / 100)), 1);
                DB::table('sinh_hieu')->insert([
                    'MaLichKham' => $lkId,
                    'ma_tai_khoan_yta' => $nurseAcc->MaTaiKhoan ?? null,
                    'nhiet_do' => 36.5 + (($i % 4) * 0.4),
                    'huyet_ap_tam_thu' => 115 + (($i % 5) * 8),
                    'huyet_ap_tam_truong' => 75 + (($i % 4) * 5),
                    'nhip_tim' => 72 + ($i % 18),
                    'nhip_tho' => 18,
                    'spo2' => 97 + ($i % 3),
                    'can_nang' => $w,
                    'chieu_cao' => $h,
                    'bmi' => $bmi,
                    'di_ung' => $i % 3 === 0 ? 'Penicillin, Amoxicillin' : 'Không',
                    'ly_do_kham' => ['Đau họng, sốt nhẹ 2 ngày', 'Đau đầu, chóng mặt', 'Đau thượng vị, ợ chua', 'Kiểm tra huyết áp định kỳ'][$i % 4],
                    'thoi_diem_do' => now()->subMinutes(75 - ($i * 3)),
                    'updated_at' => $now,
                ]);
            }

            // Kết luận + Đơn thuốc + ICD-10 phụ cho các ca completed & examining đầu tiên
            if ($st === 'completed' || $i === 0) {
                $benh = $benhs[$i % max(1, $benhs->count())];
                $klId = DB::table('ketluankham')->insertGetId([
                    'MaLichKham' => $lkId,
                    'MaBacSi' => $mainDoc->MaBacSi,
                    'MaBenh' => $benh->MaBenh ?? 1,
                    'ChanDoan' => ['Viêm mũi họng cấp', 'Tăng huyết áp vô căn độ 1', 'Trào ngược dạ dày thực quản (GERD)', 'Rối loạn lipid máu'][$i % 4],
                    'TinhTrang' => 'Tỉnh táo, tiếp xúc tốt, không khó thở',
                    'HuongDieuTri' => 'Uống thuốc theo đơn, uống nhiều nước, tái khám theo hẹn',
                    'NgayKetLuan' => $now,
                    'trang_thai' => $st === 'completed' ? 'da_ky' : 'nhap',
                    'ma_icd10_chinh' => ['J00', 'I10', 'K21', 'E78.5'][$i % 4],
                    'ky_luc' => $st === 'completed' ? $now : null,
                    'ngay_tai_kham' => today()->addDays(7 + $i)->toDateString(),
                ]);

                DB::table('icd10_phu_cua_dot_kham')->updateOrInsert(
                    ['MaKetLuanKham' => $klId, 'ma_icd10' => 'R51'],
                    ['ten_benh' => 'Đau đầu', 'created_at' => $now, 'updated_at' => $now]
                );

                // Đơn thuốc chờ phát ở Nhà thuốc
                $dtId = DB::table('donthuoc')->insertGetId([
                    'MaLichKham' => $lkId,
                    'MaBacSi' => $mainDoc->MaBacSi,
                    'NgayKe' => $now,
                    'trang_thai' => $i % 2 === 0 ? 'cho_phat' : 'da_phat',
                ]);
                foreach ($thuocs->take(2) as $tIdx => $t) {
                    DB::table('ct_donthuoc')->insert([
                        'MaDonThuoc' => $dtId,
                        'MaThuoc' => $t->MaThuoc,
                        'SoLuong' => 10 + ($tIdx * 4),
                        'LieuDung' => $tIdx === 0 ? 'Sáng 1 viên, Tối 1 viên sau ăn' : 'Uống 1 viên khi đau/sốt',
                    ]);
                }
            }

            // Phiếu chỉ định CLS cho các ca cho_ket_qua_xn & completed
            if (($st === 'cho_ket_qua_xn' || $st === 'completed') && $dichVus->isNotEmpty()) {
                $isDoneCls = ($st === 'completed' || $i === 7);
                $isCritical = ($i === 7);
                $phieuId = DB::table('phieuchidinh')->insertGetId([
                    'MaLichKham' => $lkId,
                    'MaBacSi' => $clsDocId,
                    'ma_bac_si_chi_dinh' => $mainDoc->MaBacSi,
                    'NgayChiDinh' => $now,
                    'TrangThai' => $isDoneCls ? 'HoanThanh' : 'ChoThucHien',
                    'GhiChu' => 'Kiểm tra tổng quát phục vụ chẩn đoán',
                    'muc_uu_tien' => $isCritical ? 'khan' : 'thuong',
                    'la_gia_tri_nguy_hiem' => $isCritical ? 1 : 0,
                ]);
                foreach ($dichVus->take(2) as $dIdx => $dv) {
                    DB::table('chitietphieuchidinh')->insert([
                        'MaPhieu' => $phieuId,
                        'MaDichVu' => $dv->MaDichVu,
                        'TrangThai' => $isDoneCls ? 'HoanThanh' : 'ChoThucHien',
                        'KetQua' => $isDoneCls ? ($isCritical && $dIdx === 0 ? 'Glucose máu tăng cao: 18.4 mmol/L (NGUY HIỂM)' : 'Các chỉ số trong giới hạn bình thường') : null,
                        'ChiSo' => $isDoneCls ? ($isCritical && $dIdx === 0 ? '18.4 mmol/L' : 'Bình thường') : null,
                        'NgayCoKetQua' => $isDoneCls ? $now : null,
                        'la_gia_tri_nguy_hiem' => ($isCritical && $dIdx === 0) ? 1 : 0,
                    ]);
                }
            }

            // Hóa đơn ngoại trú (gồm cả unpaid để Thu ngân thu & paid để xem doanh thu)
            if ($i < 10) {
                $isPaid = $i >= 6;
                $hdId = DB::table('hoadon')->insertGetId([
                    'MaBenhNhan' => $pat->MaBenhNhan,
                    'MaLichKham' => $lkId,
                    'LoaiHoaDon' => 'ngoai_tru',
                    'TongTien' => 450000 + ($i * 50000),
                    'GiamBHYT' => $i % 2 === 0 ? 120000 : 0,
                    'SoTienPhaiTra' => (450000 + ($i * 50000)) - ($i % 2 === 0 ? 120000 : 0),
                    'TrangThai' => $isPaid ? 'paid' : 'unpaid',
                    'NgayTao' => $now,
                ]);
                DB::table('ct_hoadon')->insert([
                    [
                        'MaHoaDon' => $hdId,
                        'Loai' => 'kham_benh',
                        'MaThamChieu' => $lkId,
                        'TenHienThi' => 'Công khám chuyên khoa (Trong danh mục BHYT)',
                        'SoLuong' => 1,
                        'DonGia' => 250000,
                        'ThanhTien' => 250000,
                        'duoc_bhyt_chi_tra' => 1,
                    ],
                    [
                        'MaHoaDon' => $hdId,
                        'Loai' => 'dich_vu_yeu_cau',
                        'MaThamChieu' => $lkId,
                        'TenHienThi' => 'Gói tư vấn dinh dưỡng theo yêu cầu (Ngoài BHYT)',
                        'SoLuong' => 1,
                        'DonGia' => 200000 + ($i * 50000),
                        'ThanhTien' => 200000 + ($i * 50000),
                        'duoc_bhyt_chi_tra' => 0,
                    ],
                ]);
            }
        }

        // 3. MẪU ĐƠN THUỐC & MẪU CLS NHANH CHO BÁC SĨ
        $tplSamples = [
            ['loai' => 'don_thuoc', 'ten_mau' => 'Phác đồ Viêm họng cấp (5 ngày)', 'chi_tiet' => [
                ['ma_thuoc' => $thuocs[0]->MaThuoc, 'so_luong' => 10, 'lieu_dung' => 'Sáng 1v, Tối 1v sau ăn'],
                ['ma_thuoc' => $thuocs[1]->MaThuoc ?? $thuocs[0]->MaThuoc, 'so_luong' => 10, 'lieu_dung' => 'Uống khi sốt > 38.5°C'],
            ]],
            ['loai' => 'don_thuoc', 'ten_mau' => 'Phác đồ Tăng huyết áp duy trì (30 ngày)', 'chi_tiet' => [
                ['ma_thuoc' => $thuocs[2]->MaThuoc ?? $thuocs[0]->MaThuoc, 'so_luong' => 30, 'lieu_dung' => 'Sáng 1 viên trước ăn'],
            ]],
            ['loai' => 'don_thuoc', 'ten_mau' => 'Phác đồ Trào ngược dạ dày GERD', 'chi_tiet' => [
                ['ma_thuoc' => $thuocs[3]->MaThuoc ?? $thuocs[0]->MaThuoc, 'so_luong' => 14, 'lieu_dung' => 'Sáng 1v trước ăn 30 phút'],
            ]],
            ['loai' => 'cls', 'ten_mau' => 'Gói XN Tổng quát cơ bản', 'chi_tiet' => $dichVus->take(3)->pluck('MaDichVu')->all()],
            ['loai' => 'cls', 'ten_mau' => 'Gói Tầm soát Tim mạch - Mỡ máu', 'chi_tiet' => $dichVus->slice(1, 3)->pluck('MaDichVu')->values()->all()],
            ['loai' => 'cls', 'ten_mau' => 'Gói Tiêu hóa - Siêu âm bụng', 'chi_tiet' => $dichVus->slice(2, 2)->pluck('MaDichVu')->values()->all()],
        ];
        foreach ($tplSamples as $tpl) {
            DB::table('mau_chi_dinh_bac_si')->updateOrInsert(
                ['MaBacSi' => $mainDoc->MaBacSi, 'loai' => $tpl['loai'], 'ten_mau' => $tpl['ten_mau']],
                ['chi_tiet' => json_encode($tpl['chi_tiet'], JSON_UNESCAPED_UNICODE), 'created_at' => $now, 'updated_at' => $now]
            );
        }

        // 4. TƯ VẤN BỆNH NHÂN TRỰC TUYẾN (8 câu hỏi) & ĐÁNH GIÁ SAO (10 đánh giá)
        $questions = [
            ['Uống thuốc huyết áp buổi sáng hay tối?', 'Tôi mới được kê thuốc huyết áp, nên uống lúc mấy giờ để ổn định nhất ạ?', 'cho_tra_loi', null],
            ['Đau dạ dày có uống được sữa tươi không?', 'Em bị trào ngược dạ dày, tối hay bị nóng rát ngực, uống sữa ấm có đỡ không bác sĩ?', 'cho_tra_loi', null],
            ['Kết quả Glucose 6.8 mmol/L có nguy hiểm không?', 'Sáng nay em xét nghiệm lúc đói ra 6.8, em cần ăn kiêng thế nào ạ?', 'cho_tra_loi', null],
            ['Trẻ sốt 38.8 độ bao lâu uống lại hạ sốt?', 'Bé nhà em 5 tuổi nặng 18kg sốt 38.8 độ, cách bao nhiêu tiếng uống lại Paracetamol ạ?', 'cho_tra_loi', null],
            ['Xin tư vấn tiêm ngừa cúm mùa', 'Người bị dị ứng hải sản có tiêm được vắc-xin cúm mùa không bác sĩ?', 'cho_tra_loi', null],
            ['Đau mỏi vai gáy kéo dài 1 tuần', 'Em làm văn phòng ngồi lâu hay đau cổ vai gáy, nên tập gì ạ?', 'da_tra_loi', 'Bạn nên nghỉ giải lao mỗi 45 phút, chườm ấm vùng cổ vai 15 phút mỗi tối và đi khám chuyên khoa Cơ xương khớp nếu tê lan xuống tay.'],
            ['Lịch tái khám sau khi hết thuốc', 'Em uống hết đơn 7 ngày rồi nhưng vẫn còn ho nhẹ có cần đi khám lại không?', 'da_tra_loi', 'Bạn nên đặt lịch tái khám để bác sĩ nghe phổi và điều chỉnh thuốc kịp thời nhé.'],
            ['BHYT trái tuyến tỉnh được hưởng bao nhiêu %?', 'Em có thẻ BHYT đăng ký ở tỉnh khác, đến bệnh viện mình khám có được giảm không?', 'da_tra_loi', 'Khám ngoại trú trái tuyến hiện thanh toán tự túc, trường hợp điều trị nội trú đúng quy định tuyến tỉnh vẫn được hưởng quyền lợi BHYT.'],
        ];
        foreach ($questions as $idx => [$title, $qText, $st, $ans]) {
            $pat = $patients[$idx % $patients->count()];
            DB::table('tu_van_truc_tuyen')->insert([
                'MaBenhNhan' => $pat->MaBenhNhan,
                'MaBacSi' => $mainDoc->MaBacSi,
                'tieu_de' => $title,
                'cau_hoi' => $qText,
                'tra_loi' => $ans,
                'trang_thai' => $st,
                'created_at' => now()->subHours(24 - ($idx * 2)),
                'updated_at' => $now,
            ]);
        }

        $reviewTexts = [
            'Bác sĩ khám rất tận tâm, giải thích cặn kẽ từng chỉ số xét nghiệm.',
            'Quy trình đặt lịch nhanh, gọi số rõ ràng, bác sĩ nhẹ nhàng.',
            'Kê đơn thuốc uống 2 ngày đã đỡ hẳn, rất hài lòng!',
            'Phòng khám sạch sẽ, bác sĩ hỏi bệnh kỹ và hướng dẫn chế độ ăn uống chi tiết.',
            'Hơi đông một chút buổi sáng nhưng bác sĩ tư vấn rất chu đáo.',
        ];
        foreach (array_slice($createdLkIds, 0, 8) as $idx => $item) {
            DB::table('danh_gia_kham')->insert([
                'MaLichKham' => $item['lkId'],
                'MaBenhNhan' => $item['pat']->MaBenhNhan,
                'MaBacSi' => $mainDoc->MaBacSi,
                'so_sao' => $idx === 4 ? 4 : 5,
                'nhan_xet' => $reviewTexts[$idx % count($reviewTexts)],
                'created_at' => now()->subDays($idx % 5),
                'updated_at' => $now,
            ]);
        }

        // 5. LỊCH TRỰC 24/7, CHẤM CÔNG (CHỜ DUYỆT & ĐÃ DUYỆT), ĐƠN NGHỈ PHÉP / ĐỔI CA
        $deptDoctors = DB::table('bacsi')->where('MaKhoa', $mainDoc->MaKhoa)->limit(6)->get();
        if ($deptDoctors->isEmpty()) $deptDoctors = $doctors->take(5);

        foreach ($deptDoctors as $dIdx => $doc) {
            // Lịch trực hôm nay và 4 ngày tới
            foreach ([0, 1, 2, 3, 4] as $dayOff) {
                $dDate = today()->addDays($dayOff)->toDateString();
                $caId = $cas[($dIdx + $dayOff) % $cas->count()]->MaCa;
                DB::table('phan_cong_truc')->updateOrInsert(
                    ['MaTaiKhoan' => $doc->MaTaiKhoan, 'ngay' => $dDate, 'MaCa' => $caId],
                    [
                        'MaKhoa' => $doc->MaKhoa,
                        'loai_truc' => $dayOff === 4 ? 'cuoi_tuan' : 'thuong',
                        'da_xac_nhan' => $dayOff < 2 ? 1 : 0,
                        'xac_nhan_luc' => $dayOff < 2 ? $now : null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }

            // Chấm công 5 ngày gần nhất (hôm nay cho_duyet để Trưởng khoa duyệt, các ngày trước da_duyet)
            foreach ([0, 1, 2, 3, 4] as $back) {
                $attDate = today()->subDays($back)->toDateString();
                $existsAtt = DB::table('cham_cong_nhan_vien')
                    ->where('MaTaiKhoan', $doc->MaTaiKhoan)
                    ->whereDate('ngay', $attDate)
                    ->exists();
                if (!$existsAtt) {
                    DB::table('cham_cong_nhan_vien')->insert([
                        'MaTaiKhoan' => $doc->MaTaiKhoan,
                        'ngay' => $attDate,
                        'gio_checkin' => $attDate . ($dIdx % 3 === 2 ? ' 08:12:00' : ' 07:45:00'),
                        'gio_checkout' => $back === 0 ? null : ($attDate . ' 17:05:00'),
                        'khoang_cach_m' => 35 + ($dIdx * 12),
                        'trong_pham_vi' => 1,
                        'trang_thai' => $dIdx % 3 === 2 ? 'di_tre' : 'dung_gio',
                        'trang_thai_duyet' => $back === 0 ? 'cho_duyet' : 'da_duyet',
                        'duyet_boi' => $back === 0 ? null : $mainDoc->MaTaiKhoan,
                        'duyet_luc' => $back === 0 ? null : $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // 5 đơn nghỉ phép / đổi ca
        foreach ($deptDoctors->take(4) as $idx => $doc) {
            DB::table('don_xin_nghi_doi_ca')->insert([
                'MaTaiKhoan' => $doc->MaTaiKhoan,
                'loai' => $idx % 2 === 0 ? 'nghi_phep' : 'doi_ca',
                'tu_ngay' => today()->addDays(2 + $idx)->toDateString(),
                'den_ngay' => today()->addDays(3 + $idx)->toDateString(),
                'nguoi_nhan_thay_id' => $idx % 2 === 1 ? $mainDoc->MaTaiKhoan : null,
                'ly_do' => $idx % 2 === 0 ? 'Xin nghỉ phép giải quyết việc gia đình' : 'Đề xuất đổi ca trực do tham dự hội thảo chuyên khoa',
                'trang_thai' => $idx < 3 ? 'cho_duyet' : 'da_duyet',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 6. NỘI TRÚ (ĐANG NẰM + CHỜ QUYẾT TOÁN + CHUYỂN GIƯỜNG + Y LỆNH THUỐC FEFO + TẠM ỨNG) & CẤP CỨU
        $freeBeds = DB::table('giuongbenh as gb')
            ->join('phongbenh as pb', 'gb.MaPhong', '=', 'pb.MaPhong')
            ->where('gb.TrangThai', 'trong')
            ->select('gb.*', 'pb.GiaPhong')
            ->limit(6)
            ->get();

        foreach ($freeBeds->take(4) as $bIdx => $bed) {
            $lkItem = $createdLkIds[10 + $bIdx] ?? $createdLkIds[$bIdx];
            $isWaitingSettle = ($bIdx === 3);
            $nvId = DB::table('nhapvien')->insertGetId([
                'MaLichKham' => $lkItem['lkId'],
                'MaGiuong' => $bed->MaGiuong,
                'NgayNhap' => now()->subDays(2 + $bIdx),
                'LyDo' => ['Sốt xuất huyết theo dõi tiểu cầu', 'Viêm phổi cộng đồng cần truyền kháng sinh', 'Cơn tăng huyết áp cấp cứu đã ổn định', 'Hậu phẫu tiểu phẫu ổn định chờ ra viện'][$bIdx],
                'TrangThai' => $isWaitingSettle ? 'cho_quyet_toan' : 'dang_dieu_tri',
                'nguon_nhap_vien' => $bIdx === 2 ? 'cap_cuu' : 'ngoai_tru',
                'ma_icd10_chinh' => ['A90', 'J18.9', 'I10', 'K35'][$bIdx],
            ]);

            DB::table('giuongbenh')->where('MaGiuong', $bed->MaGiuong)->update(['TrangThai' => 'co_benh_nhan']);

            DB::table('lich_su_chuyen_giuong')->insert([
                'MaNhapVien' => $nvId,
                'MaGiuong' => $bed->MaGiuong,
                'MaPhong' => $bed->MaPhong,
                'don_gia_ngay' => $bed->GiaPhong ?? 500000,
                'tu_luc' => now()->subDays(2 + $bIdx),
                'den_luc' => $isWaitingSettle ? now() : null,
                'ly_do' => 'Phân giường nhập viện',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($isWaitingSettle) {
                DB::table('xuatvien')->insert([
                    'MaNhapVien' => $nvId,
                    'NgayXuatVien' => $now,
                    'TinhTrangRaVien' => 'Ổn định, hết sốt, ăn uống tốt',
                    'LoiCanDan' => 'Uống thuốc theo đơn ngoại trú, tái khám sau 7 ngày',
                    'kieu_xuat_vien' => 'khoi_phuc',
                    'MaBacSiChoRaVien' => $mainDoc->MaBacSi,
                ]);
            }

            // Diễn biến nội trú
            DB::table('theodoinoitru')->insert([
                [
                    'MaNhapVien' => $nvId,
                    'MaBacSi' => $mainDoc->MaBacSi,
                    'NgayGio' => now()->subDay(),
                    'TinhTrang' => 'Bệnh nhân tỉnh, tiếp xúc tốt, còn sốt nhẹ 37.8°C, HA 125/80 mmHg',
                    'GhiChu' => 'Tiếp tục truyền dịch & theo dõi sinh hiệu 6 giờ/lần',
                ],
                [
                    'MaNhapVien' => $nvId,
                    'MaBacSi' => $mainDoc->MaBacSi,
                    'NgayGio' => now()->subHours(2),
                    'TinhTrang' => 'Hết sốt (36.8°C), ăn uống được, đáp ứng điều trị tốt',
                    'GhiChu' => 'Duy trì y lệnh hiện tại',
                ],
            ]);

            // Y lệnh: 1 y lệnh thuốc chờ Dược duyệt FEFO + 1 y lệnh chăm sóc KHẨN cho Điều dưỡng
            $drug = $thuocs[$bIdx % $thuocs->count()];
            DB::table('y_lenh')->insert([
                [
                    'MaNhapVien' => $nvId,
                    'MaBacSi' => $mainDoc->MaBacSi,
                    'loai_y_lenh' => 'thuoc',
                    'MaThuoc' => $drug->MaThuoc,
                    'so_luong' => 4,
                    'noi_dung' => "Cấp phát {$drug->TenThuoc} (SL: 4) — Sáng 2, Tối 2",
                    'muc_uu_tien' => $bIdx === 0 ? 'khan' : 'thuong',
                    'trang_thai' => 'moi',
                    'trang_thai_duoc' => $bIdx % 2 === 0 ? 'cho_duoc_duyet' : 'da_xuat_kho',
                    'duoc_duyet_luc' => $bIdx % 2 === 0 ? null : $now,
                    'created_at' => $now,
                ],
                [
                    'MaNhapVien' => $nvId,
                    'MaBacSi' => $mainDoc->MaBacSi,
                    'loai_y_lenh' => 'cham_soc',
                    'MaThuoc' => null,
                    'so_luong' => null,
                    'noi_dung' => 'Đo sinh hiệu, SpO2 và theo dõi lượng dịch vào/ra mỗi 4 giờ',
                    'muc_uu_tien' => $bIdx === 0 ? 'khan' : 'thuong',
                    'trang_thai' => 'moi',
                    'trang_thai_duoc' => null,
                    'duoc_duyet_luc' => null,
                    'created_at' => $now,
                ],
            ]);

            // Tạm ứng viện phí (1-2 đợt)
            $hdId = DB::table('hoadon')->insertGetId([
                'MaBenhNhan' => $lkItem['pat']->MaBenhNhan,
                'MaLichKham' => $lkItem['lkId'],
                'MaNhapVien' => $nvId,
                'LoaiHoaDon' => 'noi_tru',
                'TongTien' => 0,
                'GiamBHYT' => 0,
                'SoTienPhaiTra' => 0,
                'TrangThai' => 'thanh_toan_1_phan',
                'NgayTao' => now()->subDays(2),
            ]);
            DB::table('thanhtoan')->insert([
                'MaHoaDon' => $hdId,
                'MaThuNgan' => $cashier->MaThuNgan ?? null,
                'SoTien' => $bIdx % 2 === 0 ? 3000000 : 2000000,
                'PhuongThuc' => $bIdx % 2 === 0 ? 'chuyen_khoan' : 'tien_mat',
                'TrangThai' => 'thanh_cong',
                'loai_giao_dich' => 'tam_ung',
                'ThoiDiem' => now()->subDays(1),
            ]);
        }

        // 7. 5 CA CẤP CỨU TRIAGE ĐỦ MÀU ĐỎ / VÀNG / XANH
        $erCases = [
            ['do', 124, 85, 89, 'Đau ngực trái dữ dội, vã mồ hôi, khó thở cấp', 'Thở oxy 6L/p, mắc monitor ECG, đặt đường truyền tĩnh mạch'],
            ['do', 118, 190, 93, 'Tăng huyết áp kịch phát, đau đầu dữ dội, yếu nửa người phải', 'Nằm đầu cao 30 độ, chụp CT sọ não khẩn'],
            ['vang', 102, 110, 96, 'Đau bụng hố chậu phải tăng dần, sốt 38.5°C', 'Nhịn ăn, truyền NaCl 0.9%, siêu âm bụng cấp cứu'],
            ['vang', 98, 120, 97, 'Tai nạn giao thông xây xát cẳng tay, nghi gãy kín cổ tay', 'Cố định nẹp tạm, giảm đau, chụp X-quang cổ tay'],
            ['xanh', 82, 120, 99, 'Rách da mu bàn tay nông do vật sắc, chảy máu ít', 'Rửa vết thương nước muối sinh lý, băng ép'],
        ];
        foreach ($erCases as $idx => [$color, $hr, $sys, $spo2, $desc, $act]) {
            $pat = $patients[(15 + $idx) % $patients->count()];
            DB::table('ho_so_cap_cuu')->insert([
                'MaBenhNhan' => $pat->MaBenhNhan,
                'MaBacSi' => $mainDoc->MaBacSi,
                'mau_triage' => $color,
                'nhip_tim' => $hr,
                'huyet_ap_tam_thu' => $sys,
                'spo2' => $spo2,
                'mo_ta_ban_dau' => $desc,
                'xu_tri_ban_dau' => $act,
                'ket_qua_dieu_tri' => 'dang_cap_cuu',
                'thoi_diem_tiep_nhan' => now()->subMinutes(50 - ($idx * 8)),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 8. LÔ THUỐC FEFO CẬN HẠN (15 NGÀY, 45 NGÀY, VÀ HẠN XA)
        foreach ($thuocs->take(4) as $tIdx => $t) {
            $expDays = [12, 25, 65, 500][$tIdx];
            DB::table('lo_thuoc')->insert([
                'MaThuoc' => $t->MaThuoc,
                'so_lo' => 'DEMO-LOT-' . date('md') . '-' . ($tIdx + 1),
                'nha_cung_cap' => 'Dược Hậu Giang / Traphaco',
                'ngay_san_xuat' => today()->subMonths(10)->toDateString(),
                'ngay_het_han' => today()->addDays($expDays)->toDateString(),
                'so_don_vi_nhap' => 100,
                'so_don_vi_ton' => 40 + ($tIdx * 15),
                'gia_nhap' => 15000,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->command?->info("Đã bơm dữ liệu mẫu toàn diện cho ngày {$today} thành công!");
    }
}
