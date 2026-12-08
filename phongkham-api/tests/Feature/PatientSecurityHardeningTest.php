<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PatientSecurityHardeningTest extends TestCase
{
    use DatabaseTransactions;

    private function createAccount(string $role, ?string $token = null, string $password = '123456'): array
    {
        $tok = $token ?: ('test_tok_' . Str::random(24));
        $suffix = (string) random_int(100000, 999999);
        $id = DB::table('taikhoan')->insertGetId([
            'sdt' => '09' . $suffix . random_int(10, 99),
            'email' => "test_{$role}_{$suffix}@example.test",
            'MatKhau' => Hash::make($password),
            'VaiTro' => $role,
            'AccessToken' => $tok,
            'token_expires_at' => now()->addHours(2),
            'refresh_token' => 'ref_' . Str::random(24),
            'refresh_token_expires_at' => now()->addDays(7),
            'trangthaihoatdong' => 'active',
            'ngaytao' => now(),
        ]);

        return ['id' => $id, 'token' => $tok, 'account' => DB::table('taikhoan')->where('MaTaiKhoan', $id)->first()];
    }

    private function createPatient(?int $maTaiKhoan, array $overrides = []): int
    {
        return (int) DB::table('benhnhan')->insertGetId(array_merge([
            'MaTaiKhoan' => $maTaiKhoan,
            'quan_he' => 'Bản thân',
            'la_mac_dinh' => 1,
            'ho' => 'Nguyen',
            'ten' => 'Test',
            'ngaysinh' => '1992-05-15',
            'gioitinh' => 'Nam',
            'cccd' => null,
            'sdt_lien_he' => '0988776655',
            'diachi' => 'TP HCM',
            'BHYT' => null,
        ], $overrides));
    }

    /**
     * BN-01: Không thể liên kết hồ sơ người khác chỉ bằng mã sổ khám; chỉ liên kết được khi khớp ngày sinh + SĐT.
     */
    public function test_bn01_link_profile_requires_dob_and_phone_verification(): void
    {
        $attacker = $this->createAccount('BenhNhan');
        $this->createPatient($attacker['id']);

        $walkInBnId = $this->createPatient(null, [
            'ho' => 'Tran',
            'ten' => 'VangLai',
            'ngaysinh' => '1988-08-20',
            'sdt_lien_he' => '0911223344',
        ]);
        $skbCode = 'SKB-' . str_pad((string) $walkInBnId, 6, '0', STR_PAD_LEFT);
        DB::table('so_kham_benh')->insert([
            'MaBenhNhan' => $walkInBnId,
            'ma_so_kham' => $skbCode,
            'ngay_cap' => now()->toDateString(),
            'trang_thai' => 'hoat_dong',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1) Chỉ gửi mã sổ khám (thiếu ngày sinh) -> 422
        $resMissingDob = $this->withToken($attacker['token'])->postJson('/benhnhan/lien-ket-ho-so', [
            'ma_so_kham' => $skbCode,
        ]);
        $resMissingDob->assertStatus(422);

        // 2) Sai ngày sinh -> 422
        $resWrongDob = $this->withToken($attacker['token'])->postJson('/benhnhan/lien-ket-ho-so', [
            'ma_so_kham' => $skbCode,
            'ngaysinh' => '1990-01-01',
            'sdt_lien_he' => '0911223344',
        ]);
        $resWrongDob->assertStatus(422);

        // 3) Đúng ngày sinh nhưng sai SĐT -> 422
        $resWrongPhone = $this->withToken($attacker['token'])->postJson('/benhnhan/lien-ket-ho-so', [
            'ma_so_kham' => $skbCode,
            'ngaysinh' => '1988-08-20',
            'sdt_lien_he' => '0900000000',
        ]);
        $resWrongPhone->assertStatus(422);

        // Hồ sơ vẫn chưa bị chiếm
        $this->assertNull(DB::table('benhnhan')->where('MaBenhNhan', $walkInBnId)->value('MaTaiKhoan'));

        // 4) Đúng cả mã sổ khám + ngày sinh + SĐT -> 200
        $resOk = $this->withToken($attacker['token'])->postJson('/benhnhan/lien-ket-ho-so', [
            'ma_so_kham' => $skbCode,
            'ngaysinh' => '1988-08-20',
            'sdt_lien_he' => '0911223344',
            'quan_he' => 'Bố / Mẹ',
        ]);
        $resOk->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals($attacker['id'], DB::table('benhnhan')->where('MaBenhNhan', $walkInBnId)->value('MaTaiKhoan'));

        // 5) Xóa/gỡ hồ sơ người thân dùng ngay_go_lien_ket (giữ nguyên deleted_at = null để bảo toàn hồ sơ y tế)
        $resDel = $this->withToken($attacker['token'])->deleteJson("/benhnhan/ho-so/{$walkInBnId}");
        $resDel->assertStatus(200)->assertJson(['success' => true]);
        $unlinkedRow = DB::table('benhnhan')->where('MaBenhNhan', $walkInBnId)->first();
        $this->assertNull($unlinkedRow->deleted_at);
        $this->assertNotNull($unlinkedRow->ngay_go_lien_ket);
        $this->assertEquals($attacker['id'], $unlinkedRow->MaTaiKhoan);
    }

    /**
     * BN-02: Không thể đăng ký nếu thiếu hoặc sai OTP; đăng ký thành công với OTP đúng.
     */
    public function test_bn02_register_requires_valid_otp(): void
    {
        $sdt = '097' . random_int(1000000, 9999999);
        $email = 'reg_' . random_int(100000, 999999) . '@example.test';
        $cccd = '079' . random_int(100000000, 999999999);

        // 1) Thiếu OTP -> 422
        $resNoOtp = $this->postJson('/register', [
            'sdt' => $sdt,
            'email' => $email,
            'MatKhau' => '123456',
            'cccd' => $cccd,
            'ho' => 'Le',
            'ten' => 'Tester',
        ]);
        $resNoOtp->assertStatus(422);

        // 2) Gửi OTP -> lấy OTP hợp lệ trong môi trường testing
        $otpRes = $this->postJson('/register/send-otp', ['sdt' => $sdt]);
        $otpRes->assertStatus(200)->assertJson(['success' => true]);
        $validOtp = (string) ($otpRes->json('data.otp_preview') ?? Cache::get('reg_otp_' . ltrim($sdt, '0')));
        $this->assertNotEmpty($validOtp);

        // 3) Sai OTP -> 422
        $resWrongOtp = $this->postJson('/register', [
            'sdt' => $sdt,
            'email' => $email,
            'MatKhau' => '123456',
            'cccd' => $cccd,
            'otp' => $validOtp === '000000' ? '111111' : '000000',
            'ho' => 'Le',
            'ten' => 'Tester',
        ]);
        $resWrongOtp->assertStatus(422);

        // 4) Đúng OTP -> 201 thành công
        $resOk = $this->postJson('/register', [
            'sdt' => $sdt,
            'email' => $email,
            'MatKhau' => '123456',
            'cccd' => $cccd,
            'otp' => $validOtp,
            'ho' => 'Le',
            'ten' => 'Tester',
        ]);
        $resOk->assertStatus(201)->assertJson(['success' => true]);
    }

    /**
     * BN-03: Bệnh nhân không thể tự xác nhận đã cọc miễn phí; chỉ xác nhận sau VNPay callback hợp lệ hoặc Thu ngân thu tiền mặt.
     */
    public function test_bn03_deposit_requires_vnpay_callback_or_cashier_confirmation(): void
    {
        $patientAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patientAcc['id']);
        $cashierAcc = $this->createAccount('thungan');

        $llv = DB::table('lichlamviec')->whereDate('Ngay', '>', now()->toDateString())->first();
        $this->assertNotNull($llv, 'Cần có lịch làm việc tương lai trong DB');

        $maLk = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'TrangThai' => 'pending',
            'TrangThaiThanhToan' => 'unpaid',
            'TongTien' => 0,
        ]);

        // 1) Bệnh nhân cố gọi phuong_thuc=cash -> 403
        $resCashForbidden = $this->withToken($patientAcc['token'])->postJson("/lich-kham/{$maLk}/dat-coc", [
            'phuong_thuc' => 'cash',
            'so_tien_coc' => 50000,
        ]);
        $resCashForbidden->assertStatus(403);

        // 2) Bệnh nhân gọi phuong_thuc=vnpay -> tạo hóa đơn cọc chờ thanh toán, KHÔNG tự đổi sang da_coc / confirmed
        $resInit = $this->withToken($patientAcc['token'])->postJson("/lich-kham/{$maLk}/dat-coc", [
            'phuong_thuc' => 'vnpay',
            'so_tien_coc' => 50000,
        ]);
        $resInit->assertStatus(200)
            ->assertJson(['success' => true, 'requires_payment' => true]);
        $maHoaDon = (int) $resInit->json('data.MaHoaDon');
        $this->assertGreaterThan(0, $maHoaDon);
        $this->assertNotEmpty($resInit->json('data.payment_url'));

        $lkAfterInit = DB::table('lichkham')->where('MaLichKham', $maLk)->first();
        $this->assertEquals('cho_coc', $lkAfterInit->trang_thai_coc);
        $this->assertEquals('pending', $lkAfterInit->TrangThai);

        // 3) Giả mạo chữ ký VNPay IPN -> bị từ chối (RspCode=97), trạng thái vẫn chưa cọc
        $resFakeIpn = $this->get('/vnpay/ipn?vnp_TxnRef=' . $maHoaDon . '_123&vnp_Amount=5000000&vnp_ResponseCode=00&vnp_SecureHash=invalid_hash');
        $resFakeIpn->assertStatus(200)->assertJson(['RspCode' => '97']);
        $this->assertEquals('cho_coc', DB::table('lichkham')->where('MaLichKham', $maLk)->value('trang_thai_coc'));

        // 4) Thu ngân xác nhận thu tiền mặt hợp lệ cho hóa đơn cọc -> chốt paid + da_coc + confirmed
        $resCashier = $this->withToken($cashierAcc['token'])->postJson("/cashier/invoices/{$maHoaDon}/mark-paid", [
            'payment_method' => 'cash',
        ]);
        $resCashier->assertStatus(200)->assertJson(['success' => true]);

        $lkAfterPay = DB::table('lichkham')->where('MaLichKham', $maLk)->first();
        $this->assertEquals('da_coc', $lkAfterPay->trang_thai_coc);
        $this->assertEquals('confirmed', $lkAfterPay->TrangThai);

        // 5) Gọi thanh toán lặp -> bị từ chối (400 / 422), không tạo giao dịch trùng
        $resDup = $this->withToken($cashierAcc['token'])->postJson("/cashier/invoices/{$maHoaDon}/mark-paid", [
            'payment_method' => 'cash',
        ]);
        $resDup->assertStatus(400);
        $this->assertEquals(1, DB::table('thanhtoan')->where('MaHoaDon', $maHoaDon)->count());

        // 6) Kiểm thử xác nhận cọc qua VNPay IPN với chữ ký hợp lệ cho 1 lịch khác
        $maLk2 = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'TrangThai' => 'pending',
            'TrangThaiThanhToan' => 'unpaid',
            'TongTien' => 0,
        ]);
        $resInit2 = $this->withToken($patientAcc['token'])->postJson("/lich-kham/{$maLk2}/dat-coc", [
            'phuong_thuc' => 'vnpay',
            'so_tien_coc' => 50000,
        ]);
        $resInit2->assertStatus(200)->assertJson(['requires_payment' => true]);
        $maHd2 = (int) $resInit2->json('data.MaHoaDon');
        $actualDeposit2 = (float) $resInit2->json('data.SoTienCoc');
        $vnpSecret = (string) (config('services.vnpay.hash_secret') ?: env('VNPAY_HASH_SECRET', '3JZUEQJSDQTNQE1I0S2XUKH4WHWNE8L8'));
        $vnpTmnCode = (string) (config('services.vnpay.tmn_code') ?: env('VNPAY_TMN_CODE', 'NCXQSKDA'));
        $ipnParams = [
            'vnp_Amount' => (int) round($actualDeposit2 * 100),
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => $vnpTmnCode,
            'vnp_TxnRef' => $maHd2 . '_' . time(),
        ];
        ksort($ipnParams);
        $hashData = http_build_query($ipnParams);
        $ipnParams['vnp_SecureHash'] = hash_hmac('sha512', $hashData, $vnpSecret);
        $resValidIpn = $this->get('/vnpay/ipn?' . http_build_query($ipnParams));
        $resValidIpn->assertStatus(200)->assertJson(['RspCode' => '00']);

        $lk2After = DB::table('lichkham')->where('MaLichKham', $maLk2)->first();
        $this->assertEquals('da_coc', $lk2After->trang_thai_coc);
        $this->assertEquals('confirmed', $lk2After->TrangThai);
        $this->assertEquals(1, DB::table('thanhtoan')->where('MaHoaDon', $maHd2)->count());
    }

    /**
     * BN-04: Không thể truy cập route trái vai trò & route Auth có middleware throttle.
     */
    public function test_bn04_role_guards_and_auth_throttle(): void
    {
        $patientAcc = $this->createAccount('BenhNhan');

        // Bệnh nhân không được truy cập /admin/banners và /lich-kham/doctor-schedule
        $this->withToken($patientAcc['token'])->getJson('/admin/banners')->assertStatus(403);
        $this->withToken($patientAcc['token'])->getJson('/lich-kham/doctor-schedule')->assertStatus(403);

        // Không có token -> 401
        $this->flushHeaders()->getJson('/lich-kham/doctor-schedule')->assertStatus(401);

        // Kiểm tra route /login và /register/send-otp đã gắn middleware throttle
        $routes = app('router')->getRoutes();
        $loginRoute = $routes->match(\Illuminate\Http\Request::create('/login', 'POST'));
        $otpRoute = $routes->match(\Illuminate\Http\Request::create('/register/send-otp', 'POST'));
        $this->assertTrue(
            collect($loginRoute->gatherMiddleware())->contains(fn ($m) => str_starts_with((string) $m, 'throttle')),
            '/login phải có middleware throttle'
        );
        $this->assertTrue(
            collect($otpRoute->gatherMiddleware())->contains(fn ($m) => str_starts_with((string) $m, 'throttle')),
            '/register/send-otp phải có middleware throttle'
        );
    }

    /**
     * BN-05: Bác sĩ không thể đọc hoặc gửi tin nhắn vào hội thoại tư vấn của bác sĩ khác.
     */
    public function test_bn05_doctor_cannot_access_other_doctors_telehealth_thread(): void
    {
        $patientAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patientAcc['id']);

        $doctors = DB::table('bacsi')->whereNotNull('MaTaiKhoan')->limit(2)->get();
        $this->assertGreaterThanOrEqual(2, $doctors->count(), 'Cần ít nhất 2 bác sĩ trong DB');

        $doc1 = $doctors[0];
        $doc2 = $doctors[1];
        $doc1Tok = 'tok_doc1_' . Str::random(20);
        $doc2Tok = 'tok_doc2_' . Str::random(20);
        DB::table('taikhoan')->where('MaTaiKhoan', $doc1->MaTaiKhoan)->update([
            'AccessToken' => $doc1Tok,
            'token_expires_at' => now()->addHours(2),
            'trangthaihoatdong' => 'active',
        ]);
        DB::table('taikhoan')->where('MaTaiKhoan', $doc2->MaTaiKhoan)->update([
            'AccessToken' => $doc2Tok,
            'token_expires_at' => now()->addHours(2),
            'trangthaihoatdong' => 'active',
        ]);

        $threadId = (int) DB::table('tu_van_truc_tuyen')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaBacSi' => $doc1->MaBacSi,
            'tieu_de' => 'Tư vấn riêng tư',
            'cau_hoi' => 'Triệu chứng cá nhân',
            'trang_thai' => 'cho_tra_loi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Bác sĩ 2 cố đọc hoặc gửi tin vào hội thoại của Bác sĩ 1 -> 403
        $this->withToken($doc2Tok)->getJson("/tu-van/{$threadId}/tin-nhan")->assertStatus(403);
        $this->withToken($doc2Tok)->postJson("/tu-van/{$threadId}/tin-nhan", ['noi_dung' => 'Xin chào'])->assertStatus(403);

        // Bác sĩ 1 (đúng bác sĩ phụ trách) và bệnh nhân sở hữu -> 200 / 201
        $this->withToken($doc1Tok)->getJson("/tu-van/{$threadId}/tin-nhan")->assertStatus(200);
        $this->withToken($patientAcc['token'])->getJson("/tu-van/{$threadId}/tin-nhan")->assertStatus(200);
    }

    /**
     * BN-06: Lưu ly_do_kham vào lichkham và chặn bệnh nhân khóa/đặt slot kênh quầy.
     */
    public function test_bn06_saves_ly_do_kham_and_blocks_counter_slots(): void
    {
        $patientAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patientAcc['id']);

        $llv = DB::table('lichlamviec')->whereDate('Ngay', '>', now()->toDateString())->first();
        $this->assertNotNull($llv);

        $quaySlotId = (int) DB::table('slot_kham')->insertGetId([
            'MaLichLamViec' => $llv->MaLichLamViec,
            'gio_bat_dau' => '23:00:00',
            'gio_ket_thuc' => '23:15:00',
            'kenh' => 'quay',
            'trang_thai' => 'trong',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $onlineSlotId = (int) DB::table('slot_kham')->insertGetId([
            'MaLichLamViec' => $llv->MaLichLamViec,
            'gio_bat_dau' => '23:15:00',
            'gio_ket_thuc' => '23:30:00',
            'kenh' => 'online',
            'trang_thai' => 'trong',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1) Khóa slot kênh quầy -> 422
        $this->withToken($patientAcc['token'])->postJson("/lich-kham/slots/{$quaySlotId}/lock")->assertStatus(422);

        // 2) Đặt lịch bằng slot kênh quầy -> 422
        $this->withToken($patientAcc['token'])->postJson('/lich-kham/book', [
            'ma_benh_nhan' => $bnId,
            'ma_lich_lam_viec' => $llv->MaLichLamViec,
            'slot_id' => $quaySlotId,
            'ly_do_kham' => 'Đau đầu kéo dài',
        ])->assertStatus(422);

        // 3) Đặt lịch bằng slot kênh online -> 200 và lưu đúng ly_do_kham
        $bookOk = $this->withToken($patientAcc['token'])->postJson('/lich-kham/book', [
            'ma_benh_nhan' => $bnId,
            'ma_lich_lam_viec' => $llv->MaLichLamViec,
            'slot_id' => $onlineSlotId,
            'ly_do_kham' => 'Đau đầu kéo dài 3 ngày',
        ]);
        $bookOk->assertStatus(200)->assertJson(['success' => true]);
        $maLk = (int) $bookOk->json('data.MaLichKham');
        $this->assertEquals('Đau đầu kéo dài 3 ngày', DB::table('lichkham')->where('MaLichKham', $maLk)->value('ly_do_kham'));
        $this->assertEquals('Đau đầu kéo dài 3 ngày', $bookOk->json('data.LyDoKham'));
    }

    /**
     * BN-07: Chặn trùng CCCD khi tạo hồ sơ và thu hồi token cũ sau khi đổi mật khẩu.
     */
    public function test_bn07_duplicate_cccd_blocked_and_password_change_revokes_old_token(): void
    {
        $acc1 = $this->createAccount('BenhNhan', null, 'OldPass123');
        $dupCccd = '079' . random_int(100000000, 999999999);
        $this->createPatient($acc1['id'], ['cccd' => $dupCccd]);

        $acc2 = $this->createAccount('BenhNhan', null, 'OldPass123');
        $this->createPatient($acc2['id']);

        // 1) Tạo hồ sơ người thân trùng CCCD -> 422
        $resDup = $this->withToken($acc2['token'])->postJson('/benhnhan/ho-so', [
            'ho' => 'Pham',
            'ten' => 'TrungCCCD',
            'ngaysinh' => '1995-03-10',
            'gioitinh' => 'Nữ',
            'cccd' => $dupCccd,
        ]);
        $resDup->assertStatus(422);

        // 2) Đổi mật khẩu thành công -> token cũ bị thu hồi ngay
        $resChange = $this->withToken($acc1['token'])->postJson('/change-password', [
            'old_password' => 'OldPass123',
            'password' => 'NewPass456',
            'password_confirmation' => 'NewPass456',
        ]);
        $resChange->assertStatus(200)->assertJson(['success' => true, 'require_relogin' => true]);

        // 3) Dùng lại token cũ gọi /profile -> 401
        $this->withToken($acc1['token'])->getJson('/profile')->assertStatus(401);
    }
}
