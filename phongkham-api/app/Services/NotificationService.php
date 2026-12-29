<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class NotificationService
{
    public const MANDATORY_TYPES = [
        'xac_nhan_dat_lich',
        'den_luot',
        'ket_qua_nguy_hiem',
        'critical_cls',
        'lich_bi_huy',
        'cap_cuu',
        'admin_cap_nhat',
        'doi_bac_si',
    ];

    /**
     * Chỉ các loại nhắc lịch tự động / quảng bá mới chịu giới hạn 3 tin/ngày & khung giờ yên tĩnh.
     * Mọi thông báo giao dịch thực tế (đặt lịch, check-in, gọi khám, kết quả CLS, đơn thuốc,
     * thanh toán, nhận thuốc, chấm công, hoàn tiền, gói khám...) luôn được gửi và bắn FCM Push ngay lập tức.
     */
    public const RATE_LIMITED_TYPES = [
        'nhac_lich_24h',
        'nhac_lich_2h',
        'nhac_tai_kham',
        'khuyen_mai',
        'marketing',
    ];

    /**
     * Gửi thông báo cho toàn bộ nhân viên Lễ tân / Check-in khi Admin cập nhật dữ liệu hệ thống.
     */
    public static function notifyReception(string $tieuDe, string $noiDung, bool $laKhanCap = false): int
    {
        $ids = DB::table('taikhoan')
            ->whereIn('VaiTro', ['checkin', 'receptionist', 'nhanvien'])
            ->where('trangthaihoatdong', 'active')
            ->pluck('MaTaiKhoan');

        $count = 0;
        foreach ($ids as $id) {
            if (self::send((int) $id, 'admin_cap_nhat', $tieuDe, $noiDung, $laKhanCap)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Gửi thông báo khẩn cho kíp Cấp cứu (Y tá & Bác sĩ trực) khi có ca cấp cứu mới.
     */
    public static function notifyEmergencyTeam(string $tieuDe, string $noiDung, bool $laKhanCap = true, ?int $maBacSi = null): int
    {
        $ids = DB::table('taikhoan')
            ->whereIn('VaiTro', ['yta', 'bacsi'])
            ->where('trangthaihoatdong', 'active')
            ->pluck('MaTaiKhoan')
            ->map(fn($v) => (int) $v)
            ->all();

        if ($maBacSi) {
            $docAcc = DB::table('bacsi')->where('MaBacSi', $maBacSi)->value('MaTaiKhoan');
            if ($docAcc && !in_array((int) $docAcc, $ids, true)) {
                $ids[] = (int) $docAcc;
            }
        }

        $count = 0;
        foreach (array_unique($ids) as $id) {
            if (self::send((int) $id, 'cap_cuu', $tieuDe, $noiDung, $laKhanCap)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Gửi thông báo có kiểm soát chống spam (<= 3 thông báo thường/ngày) và cài đặt người dùng (MediCore 12.3).
     */
    public static function send(
        int $maTaiKhoan,
        string $loai,
        string $tieuDe,
        string $noiDung,
        bool $laKhanCap = false,
        string $kenh = 'app'
    ): ?int {
        $isMandatory = $laKhanCap || in_array($loai, self::MANDATORY_TYPES, true);

        if (!$isMandatory) {
            $isRateLimitedType = in_array($loai, self::RATE_LIMITED_TYPES, true);

            // Thông báo nhắc lịch tự động chỉ gửi trong khung 07:00 - 21:00 (MediCore 12.3)
            if (in_array($loai, ['nhac_lich_24h', 'nhac_lich_2h', 'nhac_tai_kham'], true)) {
                $hour = (int) now()->format('H');
                if ($hour < 7 || $hour >= 21) {
                    return null;
                }
            }

            $setting = DB::table('cai_dat_thong_bao')
                ->where('ma_tai_khoan', $maTaiKhoan)
                ->where('loai', $loai)
                ->first();

            if ($setting && !$setting->bat) {
                return null;
            }

            // Chỉ áp dụng giới hạn 3 tin/ngày cho nhóm nhắc lịch tự động / quảng bá,
            // KHÔNG bao giờ chặn ngầm thông báo giao dịch thực (thanh toán, check-in, CLS, đơn thuốc, cấp thuốc, chấm công...)
            if ($isRateLimitedType) {
                $sentToday = DB::table('thong_bao')
                    ->where('ma_tai_khoan', $maTaiKhoan)
                    ->whereIn('loai', self::RATE_LIMITED_TYPES)
                    ->whereDate('created_at', now()->toDateString())
                    ->count();

                if ($sentToday >= 3) {
                    return null;
                }
            }
        }

        $id = DB::table('thong_bao')->insertGetId([
            'ma_tai_khoan' => $maTaiKhoan,
            'loai' => $loai,
            'tieu_de' => $tieuDe,
            'noi_dung' => $noiDung,
            'kenh' => $kenh,
            'la_khan_cap' => $isMandatory,
            'trang_thai' => 'da_gui',
            'created_at' => now(),
        ]);

        // Bắn đồng thời Push Notification (FCM HTTP v1) ra thanh trạng thái Android/iOS (non-blocking, an toàn)
        if ($kenh === 'app') {
            FcmPushService::sendToAccount($maTaiKhoan, $tieuDe, $noiDung, [
                'thong_bao_id' => (string) $id,
                'loai' => $loai,
                'la_khan_cap' => $isMandatory ? '1' : '0',
            ]);
        }

        return $id;
    }

    /**
     * Thông báo cho bệnh nhân & lễ tân khi bác sĩ được đổi do sự cố đột xuất.
     */
    public static function notifyDoctorSwapped(int $maLichLamViec, int $newDoctorId, ?string $reason = null): int
    {
        $llv = DB::table('lichlamviec as lv')
            ->leftJoin('cakham as ck', 'lv.MaCa', '=', 'ck.MaCa')
            ->leftJoin('phongkham as pk', 'lv.MaPhong', '=', 'pk.MaPhong')
            ->where('lv.MaLichLamViec', $maLichLamViec)
            ->first(['lv.Ngay', 'ck.TenCa', 'pk.TenPhong']);

        $doc = DB::table('bacsi')->where('MaBacSi', $newDoctorId)->first(['ho', 'ten']);
        $docName = $doc ? trim(($doc->ho ?? '') . ' ' . ($doc->ten ?? '')) : "BS #{$newDoctorId}";

        $affected = DB::table('lichkham as lk')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->where('lk.MaLichLamViec', $maLichLamViec)
            ->whereNotIn('lk.TrangThai', ['cancelled', 'rejected', 'da_huy', 'completed'])
            ->whereNotNull('bn.MaTaiKhoan')
            ->select('lk.MaLichKham', 'lk.SoThuTu', 'bn.MaTaiKhoan')
            ->get();

        $ngay = $llv ? substr((string) $llv->Ngay, 0, 10) : '';
        $ca = $llv->TenCa ?? '';
        $phong = $llv->TenPhong ?? '';
        $lyDoTxt = $reason ? " Lý do: {$reason}." : '';

        $count = 0;
        foreach ($affected as $row) {
            $sttTxt = $row->SoThuTu ? " (STT #{$row->SoThuTu})" : '';
            $sent = self::send(
                (int) $row->MaTaiKhoan,
                'doi_bac_si',
                'Thay đổi bác sĩ khám đột xuất',
                "Lịch khám #{$row->MaLichKham}{$sttTxt} ngày {$ngay} ({$ca} - {$phong}) được điều chuyển sang BS. {$docName} do bác sĩ ban đầu có việc đột xuất. STT và giờ dự kiến của bạn vẫn giữ nguyên.{$lyDoTxt}",
                true
            );
            if ($sent !== null) {
                $count++;
            }
        }

        self::notifyReception(
            'Đổi bác sĩ trực phòng',
            "Lịch làm việc #{$maLichLamViec} ngày {$ngay} ({$ca} - {$phong}) đã đổi sang BS. {$docName}. Đã gửi thông báo tới {$count} bệnh nhân."
        );

        return $count;
    }
}
