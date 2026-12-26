<?php

namespace Tests\Feature;

use App\Mail\OtpResetPasswordMail;
use App\Services\OtpDeliveryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class BlockerRemediationSupTest extends TestCase
{
    use DatabaseTransactions;

    private function createAccount(string $role, string $password = '123456'): array
    {
        $tok = 'rem_tok_' . Str::random(24);
        $suffix = (string) random_int(100000, 999999);
        $sdt = '09' . $suffix . random_int(10, 99);
        $email = "rem_{$role}_{$suffix}@example.test";
        $id = (int) DB::table('taikhoan')->insertGetId([
            'sdt' => $sdt,
            'email' => $email,
            'MatKhau' => Hash::make($password),
            'VaiTro' => $role,
            'AccessToken' => $tok,
            'token_expires_at' => now()->addHours(2),
            'refresh_token' => 'ref_' . Str::random(24),
            'refresh_token_expires_at' => now()->addDays(7),
            'trangthaihoatdong' => 'active',
            'ngaytao' => now(),
        ]);

        return ['id' => $id, 'token' => $tok, 'email' => $email, 'sdt' => $sdt, 'password' => $password];
    }

    private function createPatient(?int $maTaiKhoan, array $overrides = []): int
    {
        return (int) DB::table('benhnhan')->insertGetId(array_merge([
            'MaTaiKhoan' => $maTaiKhoan,
            'quan_he' => 'Bản thân',
            'la_mac_dinh' => 1,
            'ho' => 'Nguyen',
            'ten' => 'RemTest',
            'ngaysinh' => '1992-05-15',
            'gioitinh' => 'Nam',
            'cccd' => null,
            'sdt_lien_he' => '0981234567',
            'diachi' => 'TP HCM',
            'BHYT' => null,
        ], $overrides));
    }

    private function signVnpay(array $params): string
    {
        $secret = (string) (config('services.vnpay.hash_secret') ?: env('VNPAY_HASH_SECRET', '3JZUEQJSDQTNQE1I0S2XUKH4WHWNE8L8'));
        ksort($params);
        $hashData = '';
        $i = 0;
        foreach ($params as $k => $v) {
            $hashData .= ($i ? '&' : '') . urlencode((string) $k) . '=' . urlencode((string) $v);
            $i = 1;
        }
        return hash_hmac('sha512', $hashData, $secret);
    }

    /**
     * SUP-01A: Sau khi tài khoản A gỡ liên kết hồ sơ người thân, A không thể truy cập/thao tác trên tất cả 7 controller;
     * tài khoản B không tự động có quyền; nhân viên/bác sĩ vẫn xem được lịch sử y tế; hồ sơ chưa gỡ hoạt động bình thường.
     */
    public function test_sup01a_unlinked_profile_blocked_across_all_endpoints_while_staff_and_active_profile_work(): void
    {
        $accA = $this->createAccount('BenhNhan');
        $accB = $this->createAccount('BenhNhan');
        $activeBnA = $this->createPatient($accA['id'], [
            'ho' => 'Tran',
            'ten' => 'Chinh',
            'la_mac_dinh' => 1,
        ]);
        $famBnA = $this->createPatient($accA['id'], [
            'ho' => 'Tran',
            'ten' => 'NguoiThan',
            'quan_he' => 'Con',
            'la_mac_dinh' => 0,
            'ngaysinh' => '2016-08-20',
        ]);
        $this->createPatient($accB['id'], ['ho' => 'Le', 'ten' => 'Khac', 'la_mac_dinh' => 1]);

        $llv = DB::table('lichlamviec')->whereDate('Ngay', '>', now()->toDateString())->first();
        $this->assertNotNull($llv);
        $doctor = DB::table('bacsi')->whereNotNull('MaTaiKhoan')->first();
        $this->assertNotNull($doctor);

        // Tạo lịch khám, hóa đơn, sinh hiệu, nhắc tái khám, slot khóa cho hồ sơ người thân trước khi gỡ liên kết
        $famLkId = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $famBnA,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'TrangThai' => 'pending',
            'TrangThaiThanhToan' => 'unpaid',
            'trang_thai_coc' => 'khong_yeu_cau',
            'TongTien' => 0,
        ]);
        $famHdId = (int) DB::table('hoadon')->insertGetId([
            'MaBenhNhan' => $famBnA,
            'MaLichKham' => $famLkId,
            'LoaiHoaDon' => 'dat_coc',
            'TongTien' => 50000,
            'GiamBHYT' => 0,
            'SoTienPhaiTra' => 50000,
            'TrangThai' => 'pending',
            'NgayTao' => now(),
        ]);
        DB::table('sinh_hieu')->insert([
            'MaLichKham' => $famLkId,
            'nhiet_do' => 36.7,
            'nhip_tim' => 78,
            'thoi_diem_do' => now(),
        ]);
        DB::table('ketluankham')->insert([
            'MaLichKham' => $famLkId,
            'MaBacSi' => $doctor->MaBacSi,
            'ChanDoan' => 'Viêm họng cấp',
            'ngay_tai_kham' => now()->addDays(7)->toDateString(),
        ]);
        $freeSlotId = (int) DB::table('slot_kham')->insertGetId([
            'MaLichLamViec' => $llv->MaLichLamViec,
            'gio_bat_dau' => '23:00:00',
            'gio_ket_thuc' => '23:15:00',
            'kenh' => 'online',
            'trang_thai' => 'trong',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $lockedByFamSlotId = (int) DB::table('slot_kham')->insertGetId([
            'MaLichLamViec' => $llv->MaLichLamViec,
            'gio_bat_dau' => '23:15:00',
            'gio_ket_thuc' => '23:30:00',
            'kenh' => 'online',
            'trang_thai' => 'dang_giu',
            'khoa_boi' => $famBnA,
            'het_han_khoa' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $famThreadId = (int) DB::table('tu_van_truc_tuyen')->insertGetId([
            'MaBenhNhan' => $famBnA,
            'MaBacSi' => $doctor->MaBacSi,
            'tieu_de' => 'Hội thoại của hồ sơ sắp gỡ',
            'cau_hoi' => 'Bé bị ho nhẹ',
            'trang_thai' => 'cho_tra_loi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1) Tài khoản A gỡ liên kết hồ sơ người thân -> giữ nguyên deleted_at = NULL, gán ngay_go_lien_ket
        $this->withToken($accA['token'])->deleteJson("/benhnhan/ho-so/{$famBnA}")->assertStatus(200);
        $famRow = DB::table('benhnhan')->where('MaBenhNhan', $famBnA)->first();
        $this->assertNull($famRow->deleted_at);
        $this->assertNotNull($famRow->ngay_go_lien_ket);

        // 2-5 & 9) Kiểm tra toàn bộ 7 controller bị chặn đối với hồ sơ đã gỡ của tài khoản A
        // 2a. ChinhSachVaTaiKhamController
        $this->withToken($accA['token'])->postJson("/lich-kham/{$famLkId}/dat-coc", ['so_tien_coc' => 50000])->assertStatus(403);
        $this->withToken($accA['token'])->postJson("/lich-kham/{$famLkId}/huy-co-chinh-sach", ['ly_do_huy' => 'Test'])->assertStatus(403);
        $remindersRes = $this->withToken($accA['token'])->getJson('/benhnhan/nhac-tai-kham')->assertStatus(200);
        $this->assertNotContains($famBnA, collect($remindersRes->json('data'))->pluck('MaBenhNhan')->all());

        // 2b. SlotController (lockSlot & unlockSlot)
        $this->withToken($accA['token'])->postJson("/lich-kham/slots/{$freeSlotId}/lock", ['ma_benh_nhan' => $famBnA])->assertStatus(403);
        $this->withToken($accA['token'])->postJson("/lich-kham/slots/{$lockedByFamSlotId}/unlock")->assertStatus(403);
        $this->assertEquals('dang_giu', DB::table('slot_kham')->where('id', $lockedByFamSlotId)->value('trang_thai'));

        // 2c. VNPayController (createPayment & verifyPayment)
        $this->withToken($accA['token'])->postJson('/vnpay/create-payment', ['maHoaDon' => $famHdId])->assertStatus(403);
        $this->withToken($accA['token'])->postJson('/vnpay/verify-payment', ['maHoaDon' => $famHdId])->assertStatus(403);

        // 2d. YTa/SinhHieuController (showByAppointment)
        $this->withToken($accA['token'])->getJson("/lich-kham/{$famLkId}/sinh-hieu")->assertStatus(403);

        // 2e. ProfileController (setDefaultProfile, updateFamilyProfile, update)
        $this->withToken($accA['token'])->patchJson("/benhnhan/ho-so/{$famBnA}/mac-dinh")->assertStatus(404);
        $this->withToken($accA['token'])->putJson("/benhnhan/ho-so/{$famBnA}", ['ho' => 'Hack', 'ten' => 'Name'])->assertStatus(404);
        $this->assertEquals('NguoiThan', DB::table('benhnhan')->where('MaBenhNhan', $famBnA)->value('ten'));

        // 2g. LichKhamController (bookAppointment & cancelAppointment) và PatientExtrasController (tuVanMessagesIndex & Store)
        $this->withToken($accA['token'])->postJson('/lich-kham/book', [
            'ma_lich_lam_viec' => $llv->MaLichLamViec,
            'ma_benh_nhan' => $famBnA,
            'slot_id' => $freeSlotId,
        ])->assertStatus(403);
        $this->withToken($accA['token'])->deleteJson("/lich-kham/{$famLkId}/cancel")->assertStatus(403);
        $this->withToken($accA['token'])->getJson("/tu-van/{$famThreadId}/tin-nhan")->assertStatus(403);
        $this->withToken($accA['token'])->postJson("/tu-van/{$famThreadId}/tin-nhan", [
            'noi_dung' => 'Nhắn trái phép sau khi gỡ liên kết',
        ])->assertStatus(403);

        // Khi Admin/Bác sĩ trả lời hội thoại cũ của hồ sơ đã gỡ -> KHÔNG gửi thông báo rò rỉ về tài khoản A cũ
        $notifBefore = DB::table('thong_bao')->where('ma_tai_khoan', $accA['id'])->count();
        $adminAccForReply = $this->createAccount('admin');
        $this->withToken($adminAccForReply['token'])->postJson("/bacsi/tu-van/{$famThreadId}/tra-loi", [
            'tra_loi' => 'Phản hồi nội bộ bác sĩ',
        ])->assertStatus(200);
        $this->assertEquals($notifBefore, DB::table('thong_bao')->where('ma_tai_khoan', $accA['id'])->count());

        // 2f. AuthController (me, login) & SoKhamBenhController (myBook) trả về hồ sơ active, không trả hồ sơ đã gỡ
        $meRes = $this->withToken($accA['token'])->getJson('/me')->assertStatus(200);
        $this->assertEquals($activeBnA, (int) $meRes->json('data.MaBenhNhan'));
        $myBookRes = $this->withToken($accA['token'])->getJson('/so-kham-benh/cua-toi')->assertStatus(200);
        $this->assertEquals($activeBnA, (int) $myBookRes->json('data.benh_nhan.MaBenhNhan'));
        $loginRes = $this->postJson('/login', ['sdt' => $accA['sdt'], 'MatKhau' => $accA['password']])->assertStatus(200);
        $this->assertEquals($activeBnA, (int) $loginRes->json('data.user.MaBenhNhan'));
        $newTokenA = (string) $loginRes->json('data.token');

        // 6) Tài khoản B không tự động có quyền truy cập hồ sơ đã gỡ
        $this->withToken($accB['token'])->getJson("/so-kham-benh/benh-nhan/{$famBnA}")->assertStatus(403);
        $this->withToken($accB['token'])->getJson("/lich-kham/{$famLkId}/sinh-hieu")->assertStatus(403);
        $this->withToken($accB['token'])->postJson('/vnpay/verify-payment', ['maHoaDon' => $famHdId])->assertStatus(403);
        $this->withToken($accB['token'])->patchJson("/benhnhan/ho-so/{$famBnA}/mac-dinh")->assertStatus(404);

        // 7) Bác sĩ / Admin vẫn xem được lịch sử y tế & sinh hiệu của hồ sơ đã gỡ
        $adminAcc = $this->createAccount('admin');
        $this->withToken($adminAcc['token'])->getJson("/so-kham-benh/benh-nhan/{$famBnA}")->assertStatus(200);
        $this->withToken($adminAcc['token'])->getJson("/lich-kham/{$famLkId}/sinh-hieu")->assertStatus(200);

        // 8) Hồ sơ chưa gỡ của tài khoản A vẫn hoạt động bình thường
        $this->withToken($newTokenA)->postJson("/lich-kham/slots/{$freeSlotId}/lock", ['ma_benh_nhan' => $activeBnA])->assertStatus(200);
        $this->withToken($newTokenA)->postJson("/lich-kham/slots/{$freeSlotId}/unlock")->assertStatus(200);
        $this->withToken($newTokenA)->putJson("/benhnhan/ho-so/{$activeBnA}", [
            'ho' => 'Tran',
            'ten' => 'ChinhUpdated',
        ])->assertStatus(200);
        $this->assertEquals('ChinhUpdated', DB::table('benhnhan')->where('MaBenhNhan', $activeBnA)->value('ten'));
    }

    /**
     * SUP-01B / SUP-04A: POST /profile/update vẫn cho cập nhật thông tin bình thường,
     * nhưng khi đổi mật khẩu phải áp dụng chung bộ đếm sai & khóa tạm 15 phút với /change-password.
     */
    public function test_sup01b_profile_update_protects_password_change_without_breaking_normal_update(): void
    {
        $acc = $this->createAccount('BenhNhan', 'Secret123');
        $bnId = $this->createPatient($acc['id'], ['ho' => 'Pham', 'ten' => 'Normal']);

        // 1) Cập nhật thông tin hồ sơ bình thường (không đổi mật khẩu) -> 200
        $this->withToken($acc['token'])->postJson('/profile/update', [
            'ho' => 'Pham',
            'ten' => 'Updated',
            'email' => $acc['email'],
            'diachi' => 'Quận 1, TP HCM',
        ])->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals('Quận 1, TP HCM', DB::table('benhnhan')->where('MaBenhNhan', $bnId)->value('diachi'));

        // 2) Thử sai current_password 5 lần qua /profile/update -> lần 5 bị khóa tạm 429
        for ($i = 1; $i <= 4; $i++) {
            $this->withToken($acc['token'])->postJson('/profile/update', [
                'ho' => 'Pham',
                'ten' => 'Updated',
                'email' => $acc['email'],
                'current_password' => 'WrongPass1',
                'new_password' => 'NewPass123',
                'new_password_confirmation' => 'NewPass123',
            ])->assertStatus(422);
        }
        $this->withToken($acc['token'])->postJson('/profile/update', [
            'ho' => 'Pham',
            'ten' => 'Updated',
            'email' => $acc['email'],
            'current_password' => 'WrongPass1',
            'new_password' => 'NewPass123',
            'new_password_confirmation' => 'NewPass123',
        ])->assertStatus(429);

        // 3) Không thể vòng sang /change-password khi đã bị khóa tạm -> 429
        $this->withToken($acc['token'])->postJson('/change-password', [
            'old_password' => 'Secret123',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertStatus(429);

        // 4) Cập nhật thông tin bình thường (không đổi mật khẩu) vẫn không bị hỏng dù khóa đổi mật khẩu đang bật
        $this->withToken($acc['token'])->postJson('/profile/update', [
            'ho' => 'Pham',
            'ten' => 'Updated',
            'email' => $acc['email'],
            'diachi' => 'Quận 3, TP HCM',
        ])->assertStatus(200);

        // 5) Sau khi hết khóa tạm, đổi mật khẩu đúng qua /profile/update thành công và thu hồi AccessToken
        Cache::forget('chg_pwd_lock_acc_' . $acc['id']);
        Cache::forget('chg_pwd_fail_acc_' . $acc['id']);
        $this->withToken($acc['token'])->postJson('/profile/update', [
            'ho' => 'Pham',
            'ten' => 'Updated',
            'email' => $acc['email'],
            'current_password' => 'Secret123',
            'new_password' => 'NewPass123',
            'new_password_confirmation' => 'NewPass123',
        ])->assertStatus(200);
        $this->assertNull(DB::table('taikhoan')->where('MaTaiKhoan', $acc['id'])->value('AccessToken'));
    }

    /**
     * SUP-02A: Kiểm thử đầy đủ luồng OTP quên mật khẩu (forgotPassword / resetPassword).
     */
    public function test_sup02a_forgot_and_reset_password_otp_security_rules(): void
    {
        Mail::fake();
        $acc = $this->createAccount('BenhNhan', 'OldPass123');
        $email = $acc['email'];
        $emailNorm = strtolower(trim($email));

        // 1) Gửi OTP quên mật khẩu -> 200, không lộ OTP trong response, lưu dạng SHA-256 trong DB
        $res1 = $this->postJson('/forgot-password', ['email' => $email])->assertStatus(200);
        Mail::assertSent(OtpResetPasswordMail::class);
        $otp1 = Mail::sent(OtpResetPasswordMail::class)->last()->otpCode;
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp1);
        $this->assertStringNotContainsString($otp1, (string) $res1->getContent());
        $this->assertEquals(
            hash('sha256', $otp1),
            (string) DB::table('taikhoan')->where('MaTaiKhoan', $acc['id'])->value('otp_reset_code')
        );

        // 2) Cooldown gửi lại trong 60s -> 429
        $this->postJson('/forgot-password', ['email' => $email])->assertStatus(429);

        // 3) Nhập sai OTP 5 lần -> vô hiệu hóa OTP hiện tại
        $wrongOtp = $otp1 === '000000' ? '111111' : '000000';
        for ($i = 1; $i <= 4; $i++) {
            $this->postJson('/reset-password', [
                'email' => $email,
                'otp' => $wrongOtp,
                'password' => 'NewPass123',
            ])->assertStatus(422);
        }
        $this->postJson('/reset-password', [
            'email' => $email,
            'otp' => $wrongOtp,
            'password' => 'NewPass123',
        ])->assertStatus(429);
        $this->assertNull(DB::table('taikhoan')->where('MaTaiKhoan', $acc['id'])->value('otp_reset_code'));

        // Nhập lại OTP cũ đúng -> bị từ chối vì đã vô hiệu
        $this->postJson('/reset-password', [
            'email' => $email,
            'otp' => $otp1,
            'password' => 'NewPass123',
        ])->assertStatus(422);

        // 4) OTP mới vô hiệu OTP cũ
        Cache::forget('reset_otp_cooldown_' . sha1($emailNorm));
        $this->postJson('/forgot-password', ['email' => $email])->assertStatus(200);
        $otp2 = Mail::sent(OtpResetPasswordMail::class)->last()->otpCode;
        Cache::forget('reset_otp_cooldown_' . sha1($emailNorm));
        $this->postJson('/forgot-password', ['email' => $email])->assertStatus(200);
        $otp3 = Mail::sent(OtpResetPasswordMail::class)->last()->otpCode;
        if ($otp2 !== $otp3) {
            $this->postJson('/reset-password', [
                'email' => $email,
                'otp' => $otp2,
                'password' => 'NewPass123',
            ])->assertStatus(422);
        }

        // 5) OTP hết hạn -> bị từ chối (422)
        DB::table('taikhoan')->where('MaTaiKhoan', $acc['id'])->update([
            'otp_reset_expires_at' => now()->subMinute(),
        ]);
        $this->postJson('/reset-password', [
            'email' => $email,
            'otp' => $otp3,
            'password' => 'NewPass123',
        ])->assertStatus(422);

        // 6) Đặt lại mật khẩu thành công với OTP hợp lệ, thu hồi token và không thể tái sử dụng OTP
        DB::table('taikhoan')->where('MaTaiKhoan', $acc['id'])->update([
            'otp_reset_expires_at' => now()->addMinutes(5),
        ]);
        $this->postJson('/reset-password', [
            'email' => $email,
            'otp' => $otp3,
            'password' => 'BrandNewPass99',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $updatedAcc = DB::table('taikhoan')->where('MaTaiKhoan', $acc['id'])->first();
        $this->assertTrue(Hash::check('BrandNewPass99', $updatedAcc->MatKhau));
        $this->assertNull($updatedAcc->AccessToken);
        $this->assertNull($updatedAcc->otp_reset_code);

        // Tái sử dụng OTP đã dùng -> 422
        $this->postJson('/reset-password', [
            'email' => $email,
            'otp' => $otp3,
            'password' => 'AnotherPass99',
        ])->assertStatus(422);
    }

    /**
     * SUP-02B: Mô phỏng APP_ENV=production thiếu từng biến cấu hình SMS -> trả HTTP 503,
     * không trả otp_preview, không giả vờ gửi thành công, không ghi OTP ra log.
     */
    public function test_sup02b_production_missing_sms_config_returns_503_and_never_leaks_otp(): void
    {
        $originalEnv = $this->app->environment();
        $loggedMessages = [];
        Log::listen(function ($event) use (&$loggedMessages) {
            $loggedMessages[] = (string) ($event->message ?? '') . ' ' . json_encode($event->context ?? []);
        });

        try {
            $this->app->detectEnvironment(fn () => 'production');

            $missingCases = [
                'missing_driver' => ['driver' => '', 'api_key' => 'k', 'endpoint' => 'https://sms.invalid/send', 'sender' => 'MEDICORE'],
                'fake_driver' => ['driver' => 'log', 'api_key' => 'k', 'endpoint' => 'https://sms.invalid/send', 'sender' => 'MEDICORE'],
                'missing_api_key' => ['driver' => 'esms', 'api_key' => '', 'endpoint' => 'https://sms.invalid/send', 'sender' => 'MEDICORE'],
                'missing_endpoint' => ['driver' => 'esms', 'api_key' => 'k', 'endpoint' => '', 'sender' => 'MEDICORE'],
            ];

            foreach ($missingCases as $caseName => $cfg) {
                Config::set('services.otp_sms', $cfg);

                // 1) Kiểm tra trực tiếp OtpDeliveryService
                $serviceRes = (new OtpDeliveryService())->sendSmsOtp('0987654321', '654321', 300);
                $this->assertFalse($serviceRes['sent'], "Case {$caseName} phải trả sent=false");

                // 2) Kiểm tra API POST /register/send-otp -> HTTP 503, không otp_preview, không cache OTP
                $sdt = '097' . random_int(1000000, 9999999);
                $resp = $this->postJson('/register/send-otp', ['sdt' => $sdt]);
                $resp->assertStatus(503)
                    ->assertJson(['success' => false])
                    ->assertJsonMissingPath('data.otp_preview');

                $this->assertNull(Cache::get('reg_otp_' . ltrim($sdt, '0')), "Case {$caseName} không được lưu OTP vào cache khi gửi thất bại");
            }

            // Không được ghi OTP dạng rõ (654321) vào log
            foreach ($loggedMessages as $msg) {
                $this->assertStringNotContainsString('654321', $msg);
            }
        } finally {
            $this->app->detectEnvironment(fn () => $originalEnv);
        }
    }

    /**
     * SUP-03A & SUP-03B: Kiểm thử lặp IPN, Return+IPN, callback vs hủy lịch (idempotent can_hoan_tien),
     * chữ ký/số tiền/vnp_TmnCode sai, và chặn đặt cọc với lịch đã quá ngày.
     */
    public function test_sup03a_and_sup03b_vnpay_edge_cases_and_past_date_deposit_block(): void
    {
        $patAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patAcc['id']);
        $llvFuture = DB::table('lichlamviec')->whereDate('Ngay', '>', now()->toDateString())->first();
        $this->assertNotNull($llvFuture);
        $tmnCode = (string) (config('services.vnpay.tmn_code') ?: env('VNPAY_TMN_CODE', 'NCXQSKDA'));

        // Case A: Callback (IPN + Return) đến khi lịch đã hủy -> giữ cancelled, không da_coc, chỉ 1 bản ghi can_hoan_tien
        $lkCancelId = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llvFuture->MaLichLamViec,
            'TrangThai' => 'pending',
            'TrangThaiThanhToan' => 'unpaid',
            'trang_thai_coc' => 'cho_coc',
            'TongTien' => 0,
        ]);
        $hdCancelId = (int) DB::table('hoadon')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichKham' => $lkCancelId,
            'LoaiHoaDon' => 'dat_coc',
            'TongTien' => 50000,
            'GiamBHYT' => 0,
            'SoTienPhaiTra' => 50000,
            'TrangThai' => 'pending',
            'NgayTao' => now(),
        ]);

        // Bệnh nhân hủy lịch trước khi callback VNPay về
        $this->withToken($patAcc['token'])->postJson("/lich-kham/{$lkCancelId}/huy-co-chinh-sach", [
            'ly_do_huy' => 'Đổi ý trước khi thanh toán xong',
        ])->assertStatus(200);

        $paramsLate = [
            'vnp_Amount' => 5000000,
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => $tmnCode,
            'vnp_TxnRef' => $hdCancelId . '_' . time(),
        ];
        $paramsLate['vnp_SecureHash'] = $this->signVnpay($paramsLate);

        // Gọi IPN 2 lần + Return 1 lần -> tất cả đều từ chối chốt cọc, chỉ có đúng 1 bản ghi can_hoan_tien
        $this->get('/vnpay/ipn?' . http_build_query($paramsLate))->assertStatus(200)->assertJson(['RspCode' => '02']);
        $this->get('/vnpay/ipn?' . http_build_query($paramsLate))->assertStatus(200)->assertJson(['RspCode' => '02']);
        $this->get('/vnpay/return?' . http_build_query($paramsLate))->assertStatus(400);

        $lkAfterCancel = DB::table('lichkham')->where('MaLichKham', $lkCancelId)->first();
        $this->assertEquals('cancelled', $lkAfterCancel->TrangThai);
        $this->assertNotEquals('da_coc', $lkAfterCancel->trang_thai_coc);
        $this->assertEquals('can_hoan_tien', DB::table('hoadon')->where('MaHoaDon', $hdCancelId)->value('TrangThai'));
        $this->assertEquals(1, DB::table('thanhtoan')->where('MaHoaDon', $hdCancelId)->where('TrangThai', 'can_hoan_tien')->count());

        // Case B: Sai chữ ký -> RspCode 97
        $badSig = $paramsLate;
        $badSig['vnp_SecureHash'] = str_repeat('a', 128);
        $this->get('/vnpay/ipn?' . http_build_query($badSig))->assertStatus(200)->assertJson(['RspCode' => '97']);

        // Case C: Return trước rồi IPN sau -> chỉ tạo 1 bản ghi thanhtoan
        $lkValidId = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llvFuture->MaLichLamViec,
            'TrangThai' => 'pending',
            'TrangThaiThanhToan' => 'unpaid',
            'trang_thai_coc' => 'cho_coc',
            'TongTien' => 0,
        ]);
        $hdValidId = (int) DB::table('hoadon')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichKham' => $lkValidId,
            'LoaiHoaDon' => 'dat_coc',
            'TongTien' => 50000,
            'GiamBHYT' => 0,
            'SoTienPhaiTra' => 50000,
            'TrangThai' => 'pending',
            'NgayTao' => now(),
        ]);
        $paramsValid = [
            'vnp_Amount' => 5000000,
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => $tmnCode,
            'vnp_TxnRef' => $hdValidId . '_' . time(),
        ];
        $paramsValid['vnp_SecureHash'] = $this->signVnpay($paramsValid);
        $this->get('/vnpay/return?' . http_build_query($paramsValid))->assertStatus(200);
        $this->get('/vnpay/ipn?' . http_build_query($paramsValid))->assertStatus(200)->assertJson(['RspCode' => '00']);
        $this->assertEquals(1, DB::table('thanhtoan')->where('MaHoaDon', $hdValidId)->count());
        $this->assertEquals('da_coc', DB::table('lichkham')->where('MaLichKham', $lkValidId)->value('trang_thai_coc'));

        // Case D (SUP-03B): Backend chặn đặt cọc cho lịch khám đã quá ngày
        $llvPast = DB::table('lichlamviec')->whereDate('Ngay', '<', now()->toDateString())->first();
        if (!$llvPast) {
            $pastLlvId = (int) DB::table('lichlamviec')->insertGetId([
                'MaBacSi' => $llvFuture->MaBacSi,
                'MaCa' => $llvFuture->MaCa,
                'MaPhong' => $llvFuture->MaPhong,
                'Ngay' => now()->subDays(2)->toDateString(),
            ]);
        } else {
            $pastLlvId = (int) $llvPast->MaLichLamViec;
        }
        $lkPastId = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $pastLlvId,
            'TrangThai' => 'pending',
            'TrangThaiThanhToan' => 'unpaid',
            'trang_thai_coc' => 'khong_yeu_cau',
            'TongTien' => 0,
        ]);
        $this->withToken($patAcc['token'])->postJson("/lich-kham/{$lkPastId}/dat-coc", [
            'so_tien_coc' => 50000,
        ])->assertStatus(422);
    }
}
