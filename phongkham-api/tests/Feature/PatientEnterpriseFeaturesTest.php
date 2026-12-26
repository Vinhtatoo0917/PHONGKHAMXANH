<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PatientEnterpriseFeaturesTest extends TestCase
{
    use DatabaseTransactions;

    private function createAccount(string $role = 'BenhNhan'): array
    {
        $tok = 'ent_tok_' . Str::random(24);
        $suffix = (string) random_int(100000, 999999);
        $id = (int) DB::table('taikhoan')->insertGetId([
            'sdt' => '09' . $suffix . random_int(10, 99),
            'email' => "ent_{$role}_{$suffix}@example.test",
            'MatKhau' => Hash::make('123456'),
            'VaiTro' => $role,
            'AccessToken' => $tok,
            'token_expires_at' => now()->addHours(2),
            'trangthaihoatdong' => 'active',
            'ngaytao' => now(),
        ]);

        return ['id' => $id, 'token' => $tok];
    }

    private function createPatient(int $maTaiKhoan, array $overrides = []): int
    {
        return (int) DB::table('benhnhan')->insertGetId(array_merge([
            'MaTaiKhoan' => $maTaiKhoan,
            'quan_he' => 'Bản thân',
            'la_mac_dinh' => 1,
            'ho' => 'Nguyen',
            'ten' => 'Enterprise',
            'ngaysinh' => '1991-03-20',
            'gioitinh' => 'Nam',
            'sdt_lien_he' => '0987654321',
        ], $overrides));
    }

    /**
     * 1. Live Queue Tracking: Tính đúng số đang khám, số người phía trước và thời gian chờ ước tính.
     */
    public function test_01_live_queue_tracking_computes_position_and_eta(): void
    {
        $accA = $this->createAccount();
        $accB = $this->createAccount();
        $bnA = $this->createPatient($accA['id']);
        $bnB = $this->createPatient($accB['id']);

        $llv = DB::table('lichlamviec')->whereDate('Ngay', '>=', now()->toDateString())->first();
        $this->assertNotNull($llv);

        // Bệnh nhân B đang khám (STT 1), 1 người khác chờ (STT 2), bệnh nhân A chờ (STT 3)
        DB::table('lichkham')->insert([
            'MaBenhNhan' => $bnB,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'SoThuTu' => 1,
            'TrangThai' => 'examining',
            'ThoiDiemCheckIn' => now()->subMinutes(20),
            'TongTien' => 0,
        ]);
        DB::table('lichkham')->insert([
            'MaBenhNhan' => $bnB,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'SoThuTu' => 2,
            'TrangThai' => 'confirmed',
            'ThoiDiemCheckIn' => now()->subMinutes(15),
            'TongTien' => 0,
        ]);
        $lkA = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnA,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'SoThuTu' => 3,
            'TrangThai' => 'confirmed',
            'ThoiDiemCheckIn' => now()->subMinutes(5),
            'TongTien' => 0,
        ]);

        $res = $this->withToken($accA['token'])
            ->getJson('/benhnhan/hang-doi-cua-toi?ngay=' . substr((string) $llv->Ngay, 0, 10))
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $mine = collect($res->json('data'))->firstWhere('MaLichKham', $lkA);
        $this->assertNotNull($mine);
        $this->assertEquals(3, $mine['so_cua_toi']);
        $this->assertGreaterThanOrEqual(2, $mine['so_nguoi_phia_truoc']);
        $this->assertGreaterThan(0, $mine['uoc_tinh_cho_phut']);
    }

    /**
     * 2. Export Printable PDF/HTML Documents: Xuất hóa đơn/kết quả khám thành công cho chủ sở hữu, chặn 403 người khác.
     */
    public function test_02_export_printable_document_enforces_ownership_and_renders_html(): void
    {
        $accA = $this->createAccount();
        $accB = $this->createAccount();
        $bnA = $this->createPatient($accA['id']);
        $this->createPatient($accB['id']);

        $maHd = (int) DB::table('hoadon')->insertGetId([
            'MaBenhNhan' => $bnA,
            'LoaiHoaDon' => 'kham',
            'TongTien' => 200000,
            'GiamBHYT' => 0,
            'SoTienPhaiTra' => 200000,
            'TrangThai' => 'paid',
            'NgayTao' => now(),
        ]);

        $this->withToken($accB['token'])->get("/benhnhan/xuat-tai-lieu/hoa_don/{$maHd}")->assertStatus(403);

        $htmlRes = $this->withToken($accA['token'])->get("/benhnhan/xuat-tai-lieu/hoa_don/{$maHd}");
        $htmlRes->assertStatus(200);
        $this->assertStringContainsString('HÓA ĐƠN ĐIỆN TỬ', $htmlRes->getContent());
        $this->assertStringContainsString('window.print()', $htmlRes->getContent());
    }

    /**
     * 3. BHYT / Referral Document Upload & Staff Review.
     */
    public function test_03_bhyt_document_upload_and_reception_review(): void
    {
        $acc = $this->createAccount();
        $bnId = $this->createPatient($acc['id']);
        $staffAcc = $this->createAccount('admin');

        $fakeFile = UploadedFile::fake()->image('the_bhyt.jpg', 200, 120);

        $uploadRes = $this->withToken($acc['token'])->post('/benhnhan/giay-to-bhyt', [
            'ma_benh_nhan' => $bnId,
            'loai_giay_to' => 'the_bhyt',
            'so_the_bhyt' => 'DN4790123456789',
            'noi_dk_kcb' => 'BV Đa khoa MediCore',
            'file' => $fakeFile,
        ]);

        $uploadRes->assertStatus(201)->assertJson(['success' => true]);
        $docId = (int) $uploadRes->json('data.id');
        $relMedia = preg_replace('#^/?media/#', '', (string) $uploadRes->json('data.duong_dan_file'));
        $filePath = storage_path('app/media_vault/' . $relMedia);
        $this->assertFileExists($filePath);

        // Bệnh nhân xem danh sách
        $this->withToken($acc['token'])->getJson('/benhnhan/giay-to-bhyt')
            ->assertStatus(200)
            ->assertJsonFragment(['so_the_bhyt' => 'DN4790123456789']);

        // Lễ tân / Admin duyệt hồ sơ
        $this->withToken($staffAcc['token'])->patchJson("/admin/giay-to-bhyt/{$docId}/duyet", [
            'trang_thai' => 'da_duyet',
            'ghi_chu_duyet' => 'Thẻ hợp lệ',
        ])->assertStatus(200)->assertJsonPath('data.trang_thai', 'da_duyet');

        // Dọn file test tạm
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }

    /**
     * 4. Health Checkup Packages: Xem danh sách, đăng ký tạo hóa đơn, và hủy khi chưa thanh toán.
     */
    public function test_04_health_packages_browse_register_and_cancel(): void
    {
        $acc = $this->createAccount();
        $this->createPatient($acc['id']);

        $listRes = $this->withToken($acc['token'])->getJson('/goi-kham')->assertStatus(200);
        $packages = $listRes->json('data');
        $this->assertNotEmpty($packages);
        $pkgId = (int) $packages[0]['id'];

        $regRes = $this->withToken($acc['token'])->postJson('/benhnhan/goi-kham/dang-ky', [
            'goi_kham_id' => $pkgId,
            'ngay_kham_du_kien' => now()->addDays(3)->toDateString(),
            'ghi_chu' => 'Khám buổi sáng',
        ])->assertStatus(201)->assertJson(['success' => true]);

        $bookingId = (int) $regRes->json('data.id');
        $maHd = (int) $regRes->json('data.MaHoaDon');
        $this->assertGreaterThan(0, $maHd);

        $this->withToken($acc['token'])->getJson('/benhnhan/goi-kham/dang-ky')
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $bookingId]);

        $this->withToken($acc['token'])->postJson("/benhnhan/goi-kham/dang-ky/{$bookingId}/huy")
            ->assertStatus(200);
        $this->assertEquals('da_huy', DB::table('dang_ky_goi_kham')->where('id', $bookingId)->value('trang_thai'));
    }

    /**
     * 5. Refund Tracking & Inpatient Advance Payment (VietQR).
     */
    public function test_05_refund_tracking_and_inpatient_advance(): void
    {
        $acc = $this->createAccount();
        $bnId = $this->createPatient($acc['id']);
        $llv = DB::table('lichlamviec')->whereDate('Ngay', '>', now()->toDateString())->first();
        $this->assertNotNull($llv);

        $lkRefund = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'TrangThai' => 'cancelled',
            'tien_coc' => 50000,
            'trang_thai_coc' => 'hoan_coc',
            'TongTien' => 0,
        ]);

        // Gửi yêu cầu hoàn tiền
        $this->withToken($acc['token'])->postJson('/benhnhan/hoan-tien', [
            'ma_lich_kham' => $lkRefund,
            'ngan_hang' => 'Vietcombank',
            'so_tai_khoan' => '0011001234567',
            'ten_chu_tk' => 'NGUYEN ENTERPRISE',
        ])->assertStatus(201)->assertJsonPath('data.trang_thai', 'cho_xu_ly');

        // Chặn gửi trùng yêu cầu hoàn tiền
        $this->withToken($acc['token'])->postJson('/benhnhan/hoan-tien', [
            'ma_lich_kham' => $lkRefund,
            'ngan_hang' => 'Vietcombank',
            'so_tai_khoan' => '0011001234567',
            'ten_chu_tk' => 'NGUYEN ENTERPRISE',
        ])->assertStatus(422);

        // Tạm ứng nội trú
        $giuong = DB::table('giuongbenh')->first();
        $this->assertNotNull($giuong);
        $maNv = (int) DB::table('nhapvien')->insertGetId([
            'MaLichKham' => $lkRefund,
            'MaGiuong' => $giuong->MaGiuong,
            'NgayNhap' => now(),
            'LyDo' => 'Theo dõi nội trú',
            'TrangThai' => 'dang_dieu_tri',
        ]);

        $advRes = $this->withToken($acc['token'])->postJson('/benhnhan/noi-tru/tam-ung', [
            'ma_nhap_vien' => $maNv,
            'so_tien' => 2000000,
            'phuong_thuc' => 'vietqr',
        ])->assertStatus(201)->assertJson(['success' => true]);

        $this->assertStringContainsString('VIETQR|', (string) $advRes->json('data.payment.qr_payload'));
    }

    /**
     * 6. Health Trend Charts: Trả dữ liệu sinh hiệu lịch sử & cảnh báo chỉ số cao.
     */
    public function test_06_health_trend_charts_returns_history_and_alerts(): void
    {
        $acc = $this->createAccount();
        $bnId = $this->createPatient($acc['id']);
        $llv = DB::table('lichlamviec')->first();
        $lkId = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'TrangThai' => 'completed',
            'TongTien' => 0,
        ]);

        DB::table('sinh_hieu')->insert([
            'MaLichKham' => $lkId,
            'nhiet_do' => 36.8,
            'huyet_ap_tam_thu' => 148,
            'huyet_ap_tam_truong' => 94,
            'nhip_tim' => 82,
            'spo2' => 98,
            'can_nang' => 70,
            'chieu_cao' => 170,
            'bmi' => 24.2,
            'thoi_diem_do' => now(),
        ]);

        $res = $this->withToken($acc['token'])->getJson('/benhnhan/bieu-do-suc-khoe')->assertStatus(200);
        $this->assertCount(1, $res->json('data.history'));
        $this->assertNotEmpty($res->json('data.alerts'));
    }

    /**
     * 7. Slot Concurrency Guard: Two patients trying to lock the same slot -> second gets 409 Conflict.
     */
    public function test_07_slot_concurrency_lock_blocks_second_patient(): void
    {
        $acc1 = $this->createAccount();
        $bn1 = $this->createPatient($acc1['id']);
        $acc2 = $this->createAccount();
        $bn2 = $this->createPatient($acc2['id']);

        $llv = DB::table('lichlamviec')->whereDate('Ngay', '>=', now()->addDays(2)->toDateString())->first()
            ?? DB::table('lichlamviec')->orderByDesc('Ngay')->first();
        $this->assertNotNull($llv);
        $llvId = (int) $llv->MaLichLamViec;
        if ((string) $llv->Ngay < now()->addDays(1)->toDateString()) {
            $llvId = (int) DB::table('lichlamviec')->insertGetId([
                'MaBacSi' => $llv->MaBacSi,
                'MaCa' => $llv->MaCa,
                'MaPhong' => $llv->MaPhong,
                'Ngay' => now()->addDays(10)->toDateString(),
            ]);
        }

        $slotId = (int) DB::table('slot_kham')->insertGetId([
            'MaLichLamViec' => $llvId,
            'gio_bat_dau' => '09:00:00',
            'gio_ket_thuc' => '09:15:00',
            'trang_thai' => 'trong',
            'kenh' => 'online',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Patient 1 locks slot -> 200 OK
        $this->withToken($acc1['token'])->postJson("/lich-kham/slots/{$slotId}/lock", [
            'ma_benh_nhan' => $bn1,
        ])->assertStatus(200)->assertJson(['success' => true]);

        // Patient 2 tries to lock same slot -> 409 Conflict
        $this->withToken($acc2['token'])->postJson("/lich-kham/slots/{$slotId}/lock", [
            'ma_benh_nhan' => $bn2,
        ])->assertStatus(409)->assertJson(['success' => false]);
    }

    /**
     * 8. VietQR Generation & AI Triage Emergency Red-Flag Guard.
     */
    public function test_08_vietqr_generation_and_ai_triage_emergency_guard(): void
    {
        $acc = $this->createAccount();
        $bnId = $this->createPatient($acc['id']);

        // VietQR
        $maHd = (int) DB::table('hoadon')->insertGetId([
            'MaBenhNhan' => $bnId,
            'LoaiHoaDon' => 'kham',
            'TongTien' => 350000,
            'GiamBHYT' => 0,
            'SoTienPhaiTra' => 350000,
            'TrangThai' => 'pending',
            'NgayTao' => now(),
        ]);
        $qrRes = $this->withToken($acc['token'])->postJson('/benhnhan/vietqr/tao-ma', [
            'ma_hoa_don' => $maHd,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertEquals("MEDICORE HD{$maHd}", $qrRes->json('data.transfer_content'));
        $this->assertEquals(350000, (int) $qrRes->json('data.amount'));

        // AI Triage Emergency Red-Flag Guard ("đau ngực lan tay trái" -> is_emergency = true)
        $aiRes = $this->withToken($acc['token'])->postJson('/benhnhan/ai-tu-van', [
            'message' => 'Tôi bị đau ngực lan tay trái và vã mồ hôi',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertTrue((bool) $aiRes->json('data.is_emergency'));
    }
}
