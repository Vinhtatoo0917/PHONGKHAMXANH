<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RealisticHospitalUpgradeSeeder extends Seeder
{
    public function run(): void
    {
        $today = now()->toDateString();
        $now = now();

        $this->seedDiverseBhytCards();
        $this->seedBhytDocuments($now);
        $this->seedTodayAndUpcomingAppointments($today, $now);
        $this->fillMissingReasons();
        $this->seedIcd10Diseases();
        $this->seedInpatientAdvances($now);
        $this->seedPharmacyDeliveries($now);
        $this->seedVideoConsultations($today, $now);
        $this->seedWeeklyTemplates($now);
    }

    private function seedDiverseBhytCards(): void
    {
        $patients = DB::table('benhnhan')
            ->whereNull('deleted_at')
            ->orderBy('MaBenhNhan')
            ->limit(36)
            ->get();

        if ($patients->isEmpty()) {
            return;
        }

        $templates = [
            ['prefix' => 'DN479', 'muc' => 80, 'noi' => 'Bệnh viện Đa khoa MediCore TP.HCM', 'exp' => '2027-12-31', 'st' => 'con_hieu_luc'],
            ['prefix' => 'HT379', 'muc' => 95, 'noi' => 'Bệnh viện Thống Nhất TP.HCM', 'exp' => '2027-12-31', 'st' => 'con_hieu_luc'],
            ['prefix' => 'TE179', 'muc' => 100, 'noi' => 'Bệnh viện Nhi Đồng 1 TP.HCM', 'exp' => '2028-06-30', 'st' => 'con_hieu_luc'],
            ['prefix' => 'HN279', 'muc' => 100, 'noi' => 'Bệnh viện Quận 1 TP.HCM', 'exp' => '2027-12-31', 'st' => 'con_hieu_luc'],
            ['prefix' => 'CC101', 'muc' => 100, 'noi' => 'Bệnh viện Hữu Nghị Hà Nội', 'exp' => '2027-12-31', 'st' => 'con_hieu_luc'],
            ['prefix' => 'GD475', 'muc' => 80, 'noi' => 'Bệnh viện Đa khoa Đồng Nai', 'exp' => '2027-09-30', 'st' => 'con_hieu_luc'],
            ['prefix' => 'SV479', 'muc' => 80, 'noi' => 'Bệnh viện Đa khoa MediCore TP.HCM', 'exp' => '2027-08-31', 'st' => 'con_hieu_luc'],
            ['prefix' => 'CN379', 'muc' => 95, 'noi' => 'Bệnh viện Quận Bình Thạnh', 'exp' => '2027-12-31', 'st' => 'con_hieu_luc'],
            ['prefix' => 'BT279', 'muc' => 100, 'noi' => 'Bệnh viện Đa khoa MediCore TP.HCM', 'exp' => '2027-12-31', 'st' => 'con_hieu_luc'],
            ['prefix' => 'DN479', 'muc' => 80, 'noi' => 'Bệnh viện Quận 3 TP.HCM', 'exp' => '2025-12-31', 'st' => 'het_han'],
        ];

        foreach ($patients as $idx => $bn) {
            $tpl = $templates[$idx % count($templates)];
            $serial = str_pad((string) (2026000001 + $idx), 10, '0', STR_PAD_LEFT);
            $cardNo = $tpl['prefix'] . $serial;

            DB::table('benhnhan')
                ->where('MaBenhNhan', $bn->MaBenhNhan)
                ->update(['BHYT' => $cardNo]);

            $existing = DB::table('bhyt')->where('MaBenhNhan', $bn->MaBenhNhan)->first();
            $payload = [
                'MaBenhNhan' => $bn->MaBenhNhan,
                'SoTheBHYT' => $cardNo,
                'HoTenTrenThe' => trim(($bn->ho ?? '') . ' ' . ($bn->ten ?? '')),
                'NgaySinhTrenThe' => $bn->ngaysinh,
                'DiaChiDangKy' => $bn->diachi,
                'NoiDangKyKCB' => $tpl['noi'],
                'NgayBatDau' => '2026-01-01',
                'NgayHetHan' => $tpl['exp'],
                'MucHuong' => $tpl['muc'],
                'TrangThai' => $tpl['st'],
                'NguonDuLieu' => 'bhxh_dong_bo',
            ];

            if ($existing) {
                DB::table('bhyt')->where('MaBHYT', $existing->MaBHYT)->update($payload);
            } else {
                DB::table('bhyt')->insert($payload);
            }
        }
    }

    private function seedBhytDocuments($now): void
    {
        if (DB::table('ho_so_giay_to_bhyt')->count() > 0) {
            return;
        }

        $patients = DB::table('benhnhan')
            ->whereNull('deleted_at')
            ->orderBy('MaBenhNhan')
            ->limit(14)
            ->get();

        $reviewerId = DB::table('taikhoan')->whereIn('VaiTro', ['checkin', 'admin'])->value('MaTaiKhoan');

        $rows = [];
        foreach ($patients as $idx => $bn) {
            $card = $bn->BHYT ?: ('DN479' . str_pad((string) (2026100001 + $idx), 10, '0', STR_PAD_LEFT));
            $type = match ($idx % 3) {
                0 => 'the_bhyt',
                1 => 'giay_chuyen_tuyen',
                default => 'cccd',
            };
            $status = match (true) {
                $idx < 6 => 'cho_duyet',
                $idx < 12 => 'da_duyet',
                default => 'tu_choi',
            };
            $noiDk = $type === 'giay_chuyen_tuyen'
                ? 'BVĐK Đồng Nai -> BV Đa khoa MediCore TP.HCM'
                : 'Bệnh viện Đa khoa MediCore TP.HCM';

            $rows[] = [
                'MaBenhNhan' => $bn->MaBenhNhan,
                'MaLichKham' => null,
                'loai_giay_to' => $type,
                'so_the_bhyt' => $type === 'cccd' ? null : $card,
                'noi_dk_kcb' => $type === 'cccd' ? null : $noiDk,
                'duong_dan_file' => '',
                'trang_thai' => $status,
                'ghi_chu_duyet' => match ($status) {
                    'da_duyet' => 'Lễ tân đã đối chiếu hợp lệ với cổng BHXH',
                    'tu_choi' => $type === 'giay_chuyen_tuyen'
                        ? 'Giấy chuyển tuyến thiếu dấu xác nhận cơ sở KCB ban đầu'
                        : 'Ảnh chụp thẻ BHYT bị mờ, vui lòng tải lại ảnh rõ nét',
                    default => null,
                },
                'nguoi_duyet_id' => $status === 'cho_duyet' ? null : $reviewerId,
                'created_at' => $now->copy()->subHours(14 - $idx),
                'updated_at' => $now->copy()->subHours(14 - $idx),
            ];
        }

        if (!empty($rows)) {
            DB::table('ho_so_giay_to_bhyt')->insert($rows);
        }
    }

    private function seedTodayAndUpcomingAppointments(string $today, $now): void
    {
        $todayCount = DB::table('lichkham as lk')
            ->join('lichlamviec as lv', 'lk.MaLichLamViec', '=', 'lv.MaLichLamViec')
            ->whereDate('lv.Ngay', $today)
            ->whereNull('lk.deleted_at')
            ->count();

        if ($todayCount >= 10) {
            return;
        }

        $llvs = DB::table('lichlamviec')
            ->whereDate('Ngay', $today)
            ->where('trang_thai', '!=', 'da_huy')
            ->orderBy('MaLichLamViec')
            ->limit(6)
            ->get();

        if ($llvs->isEmpty()) {
            return;
        }

        $patients = DB::table('benhnhan')
            ->whereNull('deleted_at')
            ->orderBy('MaBenhNhan')
            ->limit(20)
            ->get();

        if ($patients->isEmpty()) {
            return;
        }

        $reasons = [
            'Đau đầu, chóng mặt kéo dài 3 ngày',
            'Khám định kỳ tăng huyết áp & tiểu đường',
            'Ho khan, đau họng, sốt nhẹ',
            'Đau tức ngực nhẹ khi gắng sức',
            'Đau dạ dày, ợ chua sau ăn',
            'Khám thai định kỳ quý II',
            'Viêm mũi dị ứng, nghẹt mũi',
            'Kiểm tra tổng quát & xét nghiệm máu',
            'Đau lưng, tê bì chân tay',
            'Tái khám sau điều trị nội trú',
            'Khám nhi: sốt phát ban nhẹ',
            'Đau khớp gối khi đi lại',
            'Mờ mắt, mỏi mắt khi làm việc',
            'Tư vấn kết quả xét nghiệm mỡ máu',
        ];

        $cases = [
            // Chưa check-in (Sẵn sàng test tra cứu SĐT/CCCD/QR -> Check-in)
            ['st' => 'confirmed', 'ci' => false, 'co' => false, 'uu' => 0, 'duu' => null, 'loai' => 'truc_tiep', 'coc' => 'da_thu', 'sh' => false],
            ['st' => 'confirmed', 'ci' => false, 'co' => false, 'uu' => 0, 'duu' => null, 'loai' => 'truc_tiep', 'coc' => 'chua_thu', 'sh' => false],
            ['st' => 'confirmed', 'ci' => false, 'co' => false, 'uu' => 1, 'duu' => 'Người cao tuổi', 'loai' => 'truc_tiep', 'coc' => 'da_thu', 'sh' => false],
            ['st' => 'confirmed', 'ci' => false, 'co' => false, 'uu' => 0, 'duu' => null, 'loai' => 'video_call', 'coc' => 'da_thu', 'sh' => false],
            // Chờ xác nhận
            ['st' => 'pending', 'ci' => false, 'co' => false, 'uu' => 0, 'duu' => null, 'loai' => 'truc_tiep', 'coc' => 'chua_thu', 'sh' => false],
            ['st' => 'pending', 'ci' => false, 'co' => false, 'uu' => 0, 'duu' => null, 'loai' => 'truc_tiep', 'coc' => 'da_thu', 'sh' => false],
            // Đã check-in (Chờ bác sĩ gọi)
            ['st' => 'confirmed', 'ci' => true, 'co' => false, 'uu' => 1, 'duu' => 'Phụ nữ mang thai', 'loai' => 'truc_tiep', 'coc' => 'da_thu', 'sh' => true],
            ['st' => 'confirmed', 'ci' => true, 'co' => false, 'uu' => 0, 'duu' => null, 'loai' => 'truc_tiep', 'coc' => 'da_thu', 'sh' => true],
            ['st' => 'confirmed', 'ci' => true, 'co' => false, 'uu' => 1, 'duu' => 'Trẻ em (< 6 tuổi)', 'loai' => 'truc_tiep', 'coc' => 'chua_thu', 'sh' => true],
            // Đang khám & Chờ KQ CLS
            ['st' => 'examining', 'ci' => true, 'co' => false, 'uu' => 0, 'duu' => null, 'loai' => 'truc_tiep', 'coc' => 'da_thu', 'sh' => true],
            ['st' => 'examining', 'ci' => true, 'co' => false, 'uu' => 0, 'duu' => null, 'loai' => 'truc_tiep', 'coc' => 'da_thu', 'sh' => true],
            ['st' => 'cho_ket_qua_xn', 'ci' => true, 'co' => false, 'uu' => 0, 'duu' => null, 'loai' => 'truc_tiep', 'coc' => 'da_thu', 'sh' => true],
            // Vắng mặt (để test Lễ tân xếp lại hàng đợi)
            ['st' => 'vang_mat', 'ci' => true, 'co' => false, 'uu' => 0, 'duu' => null, 'loai' => 'truc_tiep', 'coc' => 'da_thu', 'sh' => true],
            // Hoàn thành & Check-out
            ['st' => 'completed', 'ci' => true, 'co' => true, 'uu' => 0, 'duu' => null, 'loai' => 'truc_tiep', 'coc' => 'da_thu', 'sh' => true],
        ];

        $sttByDoc = [];
        foreach ($cases as $idx => $c) {
            $llv = $llvs[$idx % $llvs->count()];
            $bn = $patients[$idx % $patients->count()];

            $stt = null;
            if ($c['ci']) {
                $sttByDoc[$llv->MaBacSi] = ($sttByDoc[$llv->MaBacSi] ?? 0) + 1;
                $stt = $sttByDoc[$llv->MaBacSi];
            }

            $lkId = DB::table('lichkham')->insertGetId([
                'MaBenhNhan' => $bn->MaBenhNhan,
                'MaLichLamViec' => $llv->MaLichLamViec,
                'SoThuTu' => $stt,
                'TrangThai' => $c['st'],
                'TrangThaiThanhToan' => $c['st'] === 'completed' ? 'paid' : 'unpaid',
                'TongTien' => $c['st'] === 'completed' ? 250000 : 0,
                'ThoiDiemCheckIn' => $c['ci'] ? $now->copy()->subMinutes(55 - $idx * 3) : null,
                'ThoiDiemCheckOut' => $c['co'] ? $now->copy()->subMinutes(5) : null,
                'bat_dau_kham_luc' => in_array($c['st'], ['examining', 'cho_ket_qua_xn', 'completed'], true)
                    ? $now->copy()->subMinutes(20)
                    : null,
                'hoan_thanh_luc' => $c['st'] === 'completed' ? $now->copy()->subMinutes(8) : null,
                'la_uu_tien' => $c['uu'],
                'doi_tuong_uu_tien' => $c['duu'],
                'loai_kham' => $c['loai'],
                'tien_coc' => $c['coc'] === 'da_thu' ? 100000 : 0,
                'trang_thai_coc' => $c['coc'],
                'ly_do_kham' => $reasons[$idx % count($reasons)],
            ]);

            $freeSlot = DB::table('slot_kham')
                ->where('MaLichLamViec', $llv->MaLichLamViec)
                ->where('trang_thai', 'trong')
                ->orderBy('gio_bat_dau')
                ->first();

            if ($freeSlot) {
                DB::table('slot_kham')->where('id', $freeSlot->id)->update([
                    'trang_thai' => 'da_dat',
                    'MaLichKham' => $lkId,
                    'updated_at' => $now,
                ]);
            }

            if ($c['sh']) {
                DB::table('sinh_hieu')->insert([
                    'MaLichKham' => $lkId,
                    'nhiet_do' => 36.6 + (($idx % 4) * 0.2),
                    'huyet_ap_tam_thu' => 115 + ($idx % 5) * 4,
                    'huyet_ap_tam_truong' => 75 + ($idx % 4) * 2,
                    'nhip_tim' => 76 + ($idx % 5) * 3,
                    'spo2' => 98,
                    'chieu_cao' => 165,
                    'can_nang' => 60,
                    'bmi' => 22.0,
                    'ly_do_kham' => $reasons[$idx % count($reasons)],
                    'thoi_diem_do' => $now->copy()->subMinutes(30),
                    'updated_at' => $now,
                ]);
            }
        }

        // Thêm lịch đặt trước cho ngày mai để test cảnh báo "lịch khác ngày" & đổi lịch
        $tomorrow = now()->addDay()->toDateString();
        $tomorrowLlvs = DB::table('lichlamviec')->whereDate('Ngay', $tomorrow)->limit(4)->get();
        foreach ($tomorrowLlvs as $idx => $llv) {
            $bn = $patients[($idx + 14) % $patients->count()];
            DB::table('lichkham')->insert([
                'MaBenhNhan' => $bn->MaBenhNhan,
                'MaLichLamViec' => $llv->MaLichLamViec,
                'TrangThai' => 'confirmed',
                'TrangThaiThanhToan' => 'unpaid',
                'TongTien' => 0,
                'loai_kham' => 'truc_tiep',
                'tien_coc' => 100000,
                'trang_thai_coc' => 'da_thu',
                'ly_do_kham' => $reasons[($idx + 3) % count($reasons)],
            ]);
        }
    }

    private function fillMissingReasons(): void
    {
        $defaults = [
            'Khám sức khỏe tổng quát định kỳ',
            'Tái khám theo hẹn bác sĩ',
            'Đau đầu, mất ngủ kéo dài',
            'Kiểm tra huyết áp và tim mạch',
            'Rối loạn tiêu hóa, đau thượng vị',
        ];
        foreach ($defaults as $i => $text) {
            DB::table('lichkham')
                ->whereRaw('MOD(MaLichKham, 5) = ?', [$i])
                ->where(function ($q) {
                    $q->whereNull('ly_do_kham')->orWhere('ly_do_kham', '');
                })
                ->update(['ly_do_kham' => $text]);
        }
    }

    private function seedIcd10Diseases(): void
    {
        $items = [
            ['mabenhly' => 'J06.9', 'TenBenh' => 'Nhiễm khuẩn hô hấp trên cấp tính', 'MoTa' => 'Viêm mũi họng cấp, ho, sốt nhẹ'],
            ['mabenhly' => 'I10', 'TenBenh' => 'Tăng huyết áp vô căn', 'MoTa' => 'Theo dõi huyết áp định kỳ'],
            ['mabenhly' => 'E11', 'TenBenh' => 'Đái tháo đường type 2', 'MoTa' => 'Kiểm soát đường huyết và HbA1c'],
            ['mabenhly' => 'K29.7', 'TenBenh' => 'Viêm dạ dày, không đặc hiệu', 'MoTa' => 'Đau thượng vị, ợ chua, trào ngược'],
            ['mabenhly' => 'J18.9', 'TenBenh' => 'Viêm phổi, không đặc hiệu', 'MoTa' => 'Sốt, ho đờm, khó thở'],
            ['mabenhly' => 'N39.0', 'TenBenh' => 'Nhiễm khuẩn đường tiết niệu', 'MoTa' => 'Tiểu buốt, tiểu rắt'],
            ['mabenhly' => 'M54.5', 'TenBenh' => 'Đau thắt lưng', 'MoTa' => 'Đau vùng cột sống thắt lưng'],
            ['mabenhly' => 'L20.9', 'TenBenh' => 'Viêm da cơ địa', 'MoTa' => 'Ngứa, ban đỏ, khô da'],
            ['mabenhly' => 'H10.9', 'TenBenh' => 'Viêm kết mạc cấp', 'MoTa' => 'Đỏ mắt, chảy nước mắt'],
            ['mabenhly' => 'J30.4', 'TenBenh' => 'Viêm mũi dị ứng', 'MoTa' => 'Hắt hơi, nghẹt mũi theo mùa'],
        ];

        foreach ($items as $item) {
            $exists = DB::table('benh')->where('mabenhly', $item['mabenhly'])->exists();
            if (!$exists) {
                DB::table('benh')->insert($item);
            }
        }
    }

    private function seedInpatientAdvances($now): void
    {
        if (DB::table('tam_ung_noi_tru')->count() > 0) {
            return;
        }

        $admissions = DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->select('nv.MaNhapVien', 'lk.MaBenhNhan')
            ->orderByDesc('nv.MaNhapVien')
            ->limit(8)
            ->get();
        foreach ($admissions as $idx => $ad) {
            DB::table('tam_ung_noi_tru')->insert([
                'MaBenhNhan' => $ad->MaBenhNhan,
                'ma_nhap_vien' => $ad->MaNhapVien,
                'so_tien' => (3 + ($idx % 4) * 2) * 1000000,
                'phuong_thuc' => $idx % 2 === 0 ? 'tien_mat' : 'vnpay',
                'trang_thai' => $idx < 6 ? 'da_thu' : 'cho_thu',
                'ghi_chu' => 'Tạm ứng viện phí nội trú đợt ' . (($idx % 2) + 1),
                'created_at' => $now->copy()->subDays($idx % 3),
                'updated_at' => $now,
            ]);
        }
    }

    private function seedPharmacyDeliveries($now): void
    {
        if (DB::table('don_giao_thuoc')->count() > 0) {
            return;
        }

        $prescriptions = DB::table('donthuoc as dt')
            ->join('lichkham as lk', 'dt.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->select('dt.MaDonThuoc', 'lk.MaLichKham', 'lk.MaBenhNhan', 'bn.diachi', 'tk.sdt')
            ->orderByDesc('dt.MaDonThuoc')
            ->limit(6)
            ->get();

        $statuses = ['cho_xac_nhan', 'dang_giao', 'da_giao'];
        foreach ($prescriptions as $idx => $p) {
            DB::table('don_giao_thuoc')->insert([
                'MaBenhNhan' => $p->MaBenhNhan,
                'MaLichKham' => $p->MaLichKham,
                'MaToaThuoc' => $p->MaDonThuoc,
                'hinh_thuc' => $idx % 2 === 0 ? 'giao_tan_noi' : 'nhan_tai_quay',
                'dia_chi_giao' => $p->diachi ?: 'Quận 1, TP. Hồ Chí Minh',
                'sdt_nhan' => $p->sdt ?: '0901234567',
                'quay_nhan' => $idx % 2 === 0 ? null : 'Quầy Dược số 1',
                'trang_thai' => $statuses[$idx % count($statuses)],
                'phi_giao_hang' => $idx % 2 === 0 ? 25000 : 0,
                'ghi_chu' => 'Giao thuốc theo đơn bác sĩ',
                'created_at' => $now->copy()->subHours($idx + 1),
                'updated_at' => $now,
            ]);
        }
    }

    private function seedVideoConsultations(string $today, $now): void
    {
        if (DB::table('lich_tu_van_video')->count() > 0) {
            return;
        }

        $docs = DB::table('bacsi')->orderBy('MaBacSi')->limit(3)->get();
        $patients = DB::table('benhnhan')->whereNull('deleted_at')->orderBy('MaBenhNhan')->limit(4)->get();
        if ($docs->isEmpty() || $patients->isEmpty()) {
            return;
        }

        $slots = ['09:00:00', '10:30:00', '14:00:00', '15:30:00'];
        foreach ($patients as $idx => $bn) {
            $doc = $docs[$idx % $docs->count()];
            $code = 'MC-VID-' . strtoupper(substr(md5('VID-' . $bn->MaBenhNhan . '-' . $idx), 0, 6));
            DB::table('lich_tu_van_video')->insert([
                'MaBenhNhan' => $bn->MaBenhNhan,
                'MaBacSi' => $doc->MaBacSi,
                'ngay_hen' => $idx < 2 ? $today : now()->addDay()->toDateString(),
                'gio_bat_dau' => $slots[$idx % count($slots)],
                'ly_do_kham' => 'Tư vấn kết quả xét nghiệm & điều chỉnh đơn thuốc từ xa',
                'room_code' => $code,
                'join_url' => 'https://meet.medicore.local/' . $code,
                'trang_thai' => $idx === 0 ? 'dang_dien_ra' : 'da_dat',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function seedWeeklyTemplates($now): void
    {
        if (DB::table('mau_lich_tuan')->count() > 0) {
            return;
        }

        $docs = DB::table('bacsi')->orderBy('MaBacSi')->limit(5)->get();
        $caSang = DB::table('cakham')->orderBy('MaCa')->value('MaCa') ?? 1;
        $phongIds = DB::table('phongkham')->orderBy('MaPhong')->pluck('MaPhong')->toArray();
        if ($docs->isEmpty() || empty($phongIds)) {
            return;
        }

        foreach ($docs as $dIdx => $doc) {
            foreach ([2, 3, 4, 5, 6] as $thu) {
                DB::table('mau_lich_tuan')->insert([
                    'MaBacSi' => $doc->MaBacSi,
                    'thu_trong_tuan' => $thu,
                    'MaCa' => $caSang,
                    'MaPhong' => $phongIds[$dIdx % count($phongIds)],
                    'quota_online' => 25,
                    'quota_quay' => 10,
                    'kich_hoat' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
