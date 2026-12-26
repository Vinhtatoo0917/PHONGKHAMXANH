<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SupplementaryAuditFixesTest extends TestCase
{
    use DatabaseTransactions;

    private function createAccount(string $role, string $password = '123456'): array
    {
        $tok = 'sup_tok_' . Str::random(24);
        $suffix = (string) random_int(100000, 999999);
        $id = (int) DB::table('taikhoan')->insertGetId([
            'sdt' => '09' . $suffix . random_int(10, 99),
            'email' => "sup_{$role}_{$suffix}@example.test",
            'MatKhau' => Hash::make($password),
            'VaiTro' => $role,
            'AccessToken' => $tok,
            'token_expires_at' => now()->addHours(2),
            'refresh_token' => 'ref_' . Str::random(24),
            'refresh_token_expires_at' => now()->addDays(7),
            'trangthaihoatdong' => 'active',
            'ngaytao' => now(),
        ]);

        return ['id' => $id, 'token' => $tok];
    }

    private function createPatient(?int $maTaiKhoan, array $overrides = []): int
    {
        return (int) DB::table('benhnhan')->insertGetId(array_merge([
            'MaTaiKhoan' => $maTaiKhoan,
            'quan_he' => 'Bản thân',
            'la_mac_dinh' => 1,
            'ho' => 'Nguyen',
            'ten' => 'SupTest',
            'ngaysinh' => '1993-04-10',
            'gioitinh' => 'Nam',
            'cccd' => null,
            'sdt_lien_he' => '0981112223',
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
     * SUP-05A: doctorTuVanReply phải chặn Bác sĩ B trả lời hội thoại của Bác sĩ A (403) và không ghi đè dữ liệu.
     */
    public function test_sup05a_doctor_tuvan_reply_blocks_other_doctor_and_preserves_data(): void
    {
        $patAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patAcc['id']);

        $doctors = DB::table('bacsi')->whereNotNull('MaTaiKhoan')->limit(2)->get();
        $this->assertGreaterThanOrEqual(2, $doctors->count());
        $doc1 = $doctors[0];
        $doc2 = $doctors[1];

        $doc1Tok = 'sup_doc1_' . Str::random(20);
        $doc2Tok = 'sup_doc2_' . Str::random(20);
        DB::table('taikhoan')->where('MaTaiKhoan', $doc1->MaTaiKhoan)->update([
            'AccessToken' => $doc1Tok, 'token_expires_at' => now()->addHours(2), 'trangthaihoatdong' => 'active',
        ]);
        DB::table('taikhoan')->where('MaTaiKhoan', $doc2->MaTaiKhoan)->update([
            'AccessToken' => $doc2Tok, 'token_expires_at' => now()->addHours(2), 'trangthaihoatdong' => 'active',
        ]);
        $adminAcc = $this->createAccount('admin');

        $threadId = (int) DB::table('tu_van_truc_tuyen')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaBacSi' => $doc1->MaBacSi,
            'tieu_de' => 'Hội thoại riêng của BS A',
            'cau_hoi' => 'Tôi bị đau lưng',
            'tra_loi' => null,
            'trang_thai' => 'cho_tra_loi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1) Không có token -> 401
        $this->postJson("/bacsi/tu-van/{$threadId}/tra-loi", ['tra_loi' => 'Hack'])->assertStatus(401);

        // 2) Bác sĩ B cố trả lời hội thoại của Bác sĩ A -> 403 & dữ liệu không bị thay đổi
        $this->withToken($doc2Tok)->postJson("/bacsi/tu-van/{$threadId}/tra-loi", [
            'tra_loi' => 'Bác sĩ B chen ngang',
        ])->assertStatus(403);

        $rowAfterForbidden = DB::table('tu_van_truc_tuyen')->where('id', $threadId)->first();
        $this->assertNull($rowAfterForbidden->tra_loi);
        $this->assertEquals(0, DB::table('tu_van_tin_nhan')->where('tu_van_id', $threadId)->count());

        // 3) Bác sĩ A trả lời -> 200
        $this->withToken($doc1Tok)->postJson("/bacsi/tu-van/{$threadId}/tra-loi", [
            'tra_loi' => 'Phản hồi chính thức từ BS A',
        ])->assertStatus(200)->assertJson(['success' => true]);
        $this->assertEquals(1, DB::table('tu_van_tin_nhan')->where('tu_van_id', $threadId)->count());

        // 4) Admin vẫn được phép theo chính sách route auth.token:bacsi,admin
        $this->withToken($adminAcc['token'])->postJson("/bacsi/tu-van/{$threadId}/tra-loi", [
            'tra_loi' => 'Hỗ trợ từ Admin',
        ])->assertStatus(200);
    }

    /**
     * SUP-03A: VNPay chặn lịch đã hủy, hóa đơn đã xóa mềm, sai vnp_TmnCode, sai chữ ký, sai số tiền, IPN lặp.
     */
    public function test_sup03a_vnpay_blocks_cancelled_appointment_soft_deleted_invoice_and_wrong_tmncode(): void
    {
        $patAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patAcc['id']);
        $llv = DB::table('lichlamviec')->whereDate('Ngay', '>', now()->toDateString())->first();
        $this->assertNotNull($llv);

        $tmnCode = (string) (config('services.vnpay.tmn_code') ?: env('VNPAY_TMN_CODE', 'NCXQSKDA'));

        // Case 1: Lịch đã hủy trước khi VNPay callback về -> KHÔNG được đổi sang da_coc hay confirmed
        $maLkCancelled = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'TrangThai' => 'cancelled',
            'TrangThaiThanhToan' => 'unpaid',
            'trang_thai_coc' => 'cho_coc',
            'TongTien' => 0,
        ]);
        $maHdCancelled = (int) DB::table('hoadon')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichKham' => $maLkCancelled,
            'LoaiHoaDon' => 'dat_coc',
            'TongTien' => 50000,
            'GiamBHYT' => 0,
            'SoTienPhaiTra' => 50000,
            'TrangThai' => 'pending',
            'NgayTao' => now(),
        ]);

        $params1 = [
            'vnp_Amount' => 5000000,
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => $tmnCode,
            'vnp_TxnRef' => $maHdCancelled . '_' . time(),
        ];
        $params1['vnp_SecureHash'] = $this->signVnpay($params1);

        $this->get('/vnpay/ipn?' . http_build_query($params1))->assertStatus(200)->assertJson(['RspCode' => '02']);
        $lkAfter = DB::table('lichkham')->where('MaLichKham', $maLkCancelled)->first();
        $this->assertEquals('cancelled', $lkAfter->TrangThai);
        $this->assertNotEquals('da_coc', $lkAfter->trang_thai_coc);

        // Case 2: Hóa đơn đã xóa mềm -> bị từ chối
        $maHdDeleted = (int) DB::table('hoadon')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichKham' => null,
            'LoaiHoaDon' => 'kham',
            'TongTien' => 100000,
            'GiamBHYT' => 0,
            'SoTienPhaiTra' => 100000,
            'TrangThai' => 'pending',
            'NgayTao' => now(),
            'deleted_at' => now(),
        ]);
        $params2 = [
            'vnp_Amount' => 10000000,
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => $tmnCode,
            'vnp_TxnRef' => $maHdDeleted . '_' . time(),
        ];
        $params2['vnp_SecureHash'] = $this->signVnpay($params2);
        $this->get('/vnpay/ipn?' . http_build_query($params2))->assertStatus(200)->assertJson(['RspCode' => '04']);

        // Case 3: Sai vnp_TmnCode (dù chữ ký đúng) -> bị từ chối
        $maLkValid = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'TrangThai' => 'pending',
            'TrangThaiThanhToan' => 'unpaid',
            'trang_thai_coc' => 'cho_coc',
            'TongTien' => 0,
        ]);
        $maHdValid = (int) DB::table('hoadon')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichKham' => $maLkValid,
            'LoaiHoaDon' => 'dat_coc',
            'TongTien' => 50000,
            'GiamBHYT' => 0,
            'SoTienPhaiTra' => 50000,
            'TrangThai' => 'pending',
            'NgayTao' => now(),
        ]);
        $paramsWrongTmn = [
            'vnp_Amount' => 5000000,
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => 'FAKE_TMN_999',
            'vnp_TxnRef' => $maHdValid . '_' . time(),
        ];
        $paramsWrongTmn['vnp_SecureHash'] = $this->signVnpay($paramsWrongTmn);
        $this->get('/vnpay/ipn?' . http_build_query($paramsWrongTmn))->assertStatus(200)->assertJson(['RspCode' => '97']);
        $this->assertEquals('pending', DB::table('hoadon')->where('MaHoaDon', $maHdValid)->value('TrangThai'));

        // Case 4: Sai số tiền -> từ chối
        $paramsWrongAmt = [
            'vnp_Amount' => 100000, // 1.000đ thay vì 50.000đ
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => $tmnCode,
            'vnp_TxnRef' => $maHdValid . '_' . time(),
        ];
        $paramsWrongAmt['vnp_SecureHash'] = $this->signVnpay($paramsWrongAmt);
        $this->get('/vnpay/ipn?' . http_build_query($paramsWrongAmt))->assertStatus(200)->assertJson(['RspCode' => '04']);

        // Case 5: Thanh toán hợp lệ + IPN lặp + Return lặp -> chỉ 1 dòng thanhtoan
        $paramsOk = [
            'vnp_Amount' => 5000000,
            'vnp_ResponseCode' => '00',
            'vnp_TmnCode' => $tmnCode,
            'vnp_TxnRef' => $maHdValid . '_' . time(),
        ];
        $paramsOk['vnp_SecureHash'] = $this->signVnpay($paramsOk);
        $this->get('/vnpay/ipn?' . http_build_query($paramsOk))->assertStatus(200)->assertJson(['RspCode' => '00']);
        $this->get('/vnpay/ipn?' . http_build_query($paramsOk))->assertStatus(200)->assertJson(['RspCode' => '00']);
        $this->get('/vnpay/return?' . http_build_query($paramsOk))->assertStatus(200);

        $this->assertEquals('paid', DB::table('hoadon')->where('MaHoaDon', $maHdValid)->value('TrangThai'));
        $this->assertEquals('da_coc', DB::table('lichkham')->where('MaLichKham', $maLkValid)->value('trang_thai_coc'));
        $this->assertEquals('confirmed', DB::table('lichkham')->where('MaLichKham', $maLkValid)->value('TrangThai'));
        $this->assertEquals(1, DB::table('thanhtoan')->where('MaHoaDon', $maHdValid)->count());
    }

    /**
     * SUP-02A: Giới hạn nhập sai OTP (5 lần hủy OTP) và cooldown gửi lại 60 giây.
     */
    public function test_sup02a_otp_cooldown_and_max_failed_attempts(): void
    {
        $sdt = '096' . random_int(1000000, 9999999);
        $email = 'sup_otp_' . random_int(100000, 999999) . '@example.test';
        $cccd = '079' . random_int(100000000, 999999999);

        // 1) Gửi OTP lần 1 -> 200
        $res1 = $this->postJson('/register/send-otp', ['sdt' => $sdt]);
        $res1->assertStatus(200)->assertJson(['success' => true]);
        $validOtp = (string) ($res1->json('data.otp_preview') ?? Cache::get('reg_otp_' . ltrim($sdt, '0')));
        $this->assertNotEmpty($validOtp);

        // 2) Gửi lại ngay lập tức trong vòng 60s -> 429 cooldown
        $this->postJson('/register/send-otp', ['sdt' => $sdt])->assertStatus(429);

        // 3) Nhập sai OTP 5 lần -> OTP hiện tại bị vô hiệu hóa
        $wrongOtp = $validOtp === '000000' ? '111111' : '000000';
        for ($i = 1; $i <= 5; $i++) {
            $resp = $this->postJson('/register', [
                'sdt' => $sdt,
                'email' => $email,
                'MatKhau' => '123456',
                'cccd' => $cccd,
                'otp' => $wrongOtp,
            ]);
            $this->assertContains($resp->getStatusCode(), [422, 429]);
        }

        // 4) Ngay cả khi nhập lại đúng OTP cũ sau khi vượt 5 lần sai -> bị từ chối vì OTP đã bị hủy
        $this->postJson('/register', [
            'sdt' => $sdt,
            'email' => $email,
            'MatKhau' => '123456',
            'cccd' => $cccd,
            'otp' => $validOtp,
        ])->assertStatus(422);
    }

    /**
     * SUP-01A & SUP-01B: Gỡ hồ sơ người thân KHÔNG xóa mềm (giữ nguyên deleted_at = null) nhưng tài khoản cũ không truy cập được; chống brute-force liên kết hồ sơ.
     */
    public function test_sup01a_and_sup01b_unlink_preserves_medical_record_and_locks_after_failed_attempts(): void
    {
        $acc = $this->createAccount('BenhNhan');
        $this->createPatient($acc['id'], ['la_mac_dinh' => 1]);
        $famBnId = $this->createPatient($acc['id'], [
            'ho' => 'Le',
            'ten' => 'Con',
            'quan_he' => 'Con',
            'la_mac_dinh' => 0,
            'ngaysinh' => '2015-06-01',
            'sdt_lien_he' => '0989998887',
        ]);

        // Gỡ hồ sơ -> deleted_at PHẢI giữ là NULL, nhưng tài khoản cũ không còn thấy hồ sơ trong /benhnhan/ho-so
        $this->withToken($acc['token'])->deleteJson("/benhnhan/ho-so/{$famBnId}")->assertStatus(200);
        $famRow = DB::table('benhnhan')->where('MaBenhNhan', $famBnId)->first();
        $this->assertNull($famRow->deleted_at, 'Gỡ liên kết không được xóa mềm hồ sơ y tế gốc');

        $profilesRes = $this->withToken($acc['token'])->getJson('/benhnhan/ho-so')->assertStatus(200);
        $ids = collect($profilesRes->json('data'))->pluck('MaBenhNhan')->all();
        $this->assertNotContains($famBnId, $ids);

        // Tài khoản cũ không còn xem được sổ khám bệnh của hồ sơ đã gỡ -> 403
        $this->withToken($acc['token'])->getJson("/so-kham-benh/benh-nhan/{$famBnId}")->assertStatus(403);

        // SUP-01B: Liên kết sai 5 lần liên tiếp -> khóa tạm 429
        $acc2 = $this->createAccount('BenhNhan');
        $this->createPatient($acc2['id']);
        for ($i = 1; $i <= 5; $i++) {
            $r = $this->withToken($acc2['token'])->postJson('/benhnhan/lien-ket-ho-so', [
                'ma_so_kham' => 'SKB-999999',
                'ngaysinh' => '1990-01-01',
            ]);
            $this->assertContains($r->getStatusCode(), [422, 429]);
        }
        $this->withToken($acc2['token'])->postJson('/benhnhan/lien-ket-ho-so', [
            'ma_so_kham' => 'SKB-999999',
            'ngaysinh' => '1990-01-01',
        ])->assertStatus(429);
    }

    /**
     * SUP-06A: reschedule() phải dọn slot hết hạn giữ chỗ, bắt buộc slot_id_moi nếu ca mới có slot online, và giữ nguyên slot cũ nếu thất bại.
     */
    public function test_sup06a_reschedule_requires_slot_cleans_expired_and_preserves_old_slot_on_failure(): void
    {
        $patAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patAcc['id']);

        $llvs = DB::table('lichlamviec')->whereDate('Ngay', '>', now()->toDateString())->limit(2)->get();
        $this->assertGreaterThanOrEqual(2, $llvs->count());
        $oldLlv = $llvs[0];
        $newLlv = $llvs[1];

        $maLk = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $oldLlv->MaLichLamViec,
            'TrangThai' => 'confirmed',
            'TrangThaiThanhToan' => 'unpaid',
            'TongTien' => 0,
        ]);
        $oldSlotId = (int) DB::table('slot_kham')->insertGetId([
            'MaLichLamViec' => $oldLlv->MaLichLamViec,
            'gio_bat_dau' => '22:00:00',
            'gio_ket_thuc' => '22:15:00',
            'kenh' => 'online',
            'trang_thai' => 'da_dat',
            'MaLichKham' => $maLk,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Tạo 1 slot online đang bị người khác giữ nhưng đã HẾT HẠN (5 phút trước) trên ca mới
        $expiredHoldSlotId = (int) DB::table('slot_kham')->insertGetId([
            'MaLichLamViec' => $newLlv->MaLichLamViec,
            'gio_bat_dau' => '22:15:00',
            'gio_ket_thuc' => '22:30:00',
            'kenh' => 'online',
            'trang_thai' => 'dang_giu',
            'khoa_boi' => 999999,
            'het_han_khoa' => now()->subMinutes(5),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $quaySlotId = (int) DB::table('slot_kham')->insertGetId([
            'MaLichLamViec' => $newLlv->MaLichLamViec,
            'gio_bat_dau' => '22:30:00',
            'gio_ket_thuc' => '22:45:00',
            'kenh' => 'quay',
            'trang_thai' => 'trong',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1) Bỏ trống slot_id_moi khi ca mới có slot online -> 422 và slot cũ vẫn giữ nguyên
        $this->withToken($patAcc['token'])->postJson("/lich-kham/{$maLk}/doi-lich", [
            'ma_lich_lam_viec_moi' => $newLlv->MaLichLamViec,
        ])->assertStatus(422);
        $this->assertEquals('da_dat', DB::table('slot_kham')->where('id', $oldSlotId)->value('trang_thai'));
        $this->assertEquals($oldLlv->MaLichLamViec, DB::table('lichkham')->where('MaLichKham', $maLk)->value('MaLichLamViec'));

        // 2) Chọn slot kênh quầy -> 422 và slot cũ vẫn giữ nguyên
        $this->withToken($patAcc['token'])->postJson("/lich-kham/{$maLk}/doi-lich", [
            'ma_lich_lam_viec_moi' => $newLlv->MaLichLamViec,
            'slot_id_moi' => $quaySlotId,
        ])->assertStatus(422);
        $this->assertEquals('da_dat', DB::table('slot_kham')->where('id', $oldSlotId)->value('trang_thai'));

        // 3) Chọn slot từng bị giữ nhưng đã hết hạn -> cleanupExpiredSlots giải phóng -> đổi lịch 200, slot cũ về trong, slot mới về da_dat
        $this->withToken($patAcc['token'])->postJson("/lich-kham/{$maLk}/doi-lich", [
            'ma_lich_lam_viec_moi' => $newLlv->MaLichLamViec,
            'slot_id_moi' => $expiredHoldSlotId,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertEquals('trong', DB::table('slot_kham')->where('id', $oldSlotId)->value('trang_thai'));
        $this->assertNull(DB::table('slot_kham')->where('id', $oldSlotId)->value('MaLichKham'));
        $this->assertEquals('da_dat', DB::table('slot_kham')->where('id', $expiredHoldSlotId)->value('trang_thai'));
        $this->assertEquals($maLk, DB::table('slot_kham')->where('id', $expiredHoldSlotId)->value('MaLichKham'));
    }
}
