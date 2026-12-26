<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class BusinessWorkflowStabilityTest extends TestCase
{
    use DatabaseTransactions;

    private function createAccount(string $role): array
    {
        $tok = 'stab_tok_' . Str::random(24);
        $suffix = (string) random_int(100000, 999999);
        $id = (int) DB::table('taikhoan')->insertGetId([
            'sdt' => '09' . $suffix . random_int(10, 99),
            'email' => "stab_{$role}_{$suffix}@example.test",
            'MatKhau' => Hash::make('123456'),
            'VaiTro' => $role,
            'AccessToken' => $tok,
            'token_expires_at' => now()->addHours(2),
            'trangthaihoatdong' => 'active',
            'ngaytao' => now(),
        ]);

        return ['id' => $id, 'token' => $tok];
    }

    private function createPatient(int $accId): int
    {
        return (int) DB::table('benhnhan')->insertGetId([
            'MaTaiKhoan' => $accId,
            'ho' => 'Nguyễn',
            'ten' => 'Kiểm Thử',
            'ngaysinh' => '1995-05-15',
            'gioitinh' => 'Nam',
            'la_mac_dinh' => 1,
        ]);
    }

    public function test_cancel_with_da_coc_marks_can_hoan_tien_and_frees_slot(): void
    {
        $staff = $this->createAccount('checkin');
        $patAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patAcc['id']);
        $llv = DB::table('lichlamviec')->whereDate('Ngay', '>=', now()->toDateString())->first()
            ?? DB::table('lichlamviec')->first();
        $this->assertNotNull($llv);

        $lkDeskId = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'TrangThai' => 'confirmed',
            'TrangThaiThanhToan' => 'unpaid',
            'trang_thai_coc' => 'da_coc',
            'tien_coc' => 50000,
            'TongTien' => 0,
        ]);
        $hdDeskId = (int) DB::table('hoadon')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichKham' => $lkDeskId,
            'LoaiHoaDon' => 'dat_coc',
            'TongTien' => 50000,
            'GiamBHYT' => 0,
            'SoTienPhaiTra' => 50000,
            'TrangThai' => 'pending',
            'NgayTao' => now(),
        ]);

        $this->withToken($staff['token'])
            ->postJson("/le-tan/lich-kham/{$lkDeskId}/huy", ['ly_do_huy' => 'Khách đổi lịch'])
            ->assertStatus(200)
            ->assertJsonPath('data.trang_thai_coc', 'can_hoan_tien');

        $this->assertEquals('can_hoan_tien', DB::table('lichkham')->where('MaLichKham', $lkDeskId)->value('trang_thai_coc'));
        $this->assertEquals('cancelled', DB::table('hoadon')->where('MaHoaDon', $hdDeskId)->value('TrangThai'));

        // Patient app cancel endpoint also marks can_hoan_tien when da_coc
        $lkAppId = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'TrangThai' => 'confirmed',
            'TrangThaiThanhToan' => 'unpaid',
            'trang_thai_coc' => 'da_coc',
            'tien_coc' => 50000,
            'TongTien' => 0,
        ]);

        $this->withToken($patAcc['token'])
            ->deleteJson("/lich-kham/{$lkAppId}/cancel")
            ->assertStatus(200);

        $this->assertEquals('can_hoan_tien', DB::table('lichkham')->where('MaLichKham', $lkAppId)->value('trang_thai_coc'));
    }

    public function test_inpatient_discharge_sets_bed_to_bao_tri_and_blocks_duplicate_discharge(): void
    {
        $docAcc = $this->createAccount('bacsi');
        $khoa = DB::table('khoa')->first();
        DB::table('bacsi')->insert([
            'MaTaiKhoan' => $docAcc['id'],
            'ho' => 'Bác sĩ',
            'ten' => 'Nội Trú',
            'ChuyenKhoa' => $khoa->TenKhoa ?? 'Nội tổng quát',
            'MaKhoa' => $khoa->MaKhoa ?? 1,
            'gioitinh' => 'Nam',
        ]);

        $patAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patAcc['id']);
        $llv = DB::table('lichlamviec')->first();
        $bed = DB::table('giuongbenh')->where('TrangThai', 'trong')->first()
            ?? DB::table('giuongbenh')->first();
        $this->assertNotNull($bed);

        DB::table('giuongbenh')->where('MaGiuong', $bed->MaGiuong)->update(['TrangThai' => 'co_benh_nhan']);
        $lkId = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'TrangThai' => 'examining',
            'TongTien' => 0,
        ]);
        $nvId = (int) DB::table('nhapvien')->insertGetId([
            'MaLichKham' => $lkId,
            'MaGiuong' => $bed->MaGiuong,
            'NgayNhap' => now()->subDays(2),
            'LyDo' => 'Theo dõi nội trú',
            'TrangThai' => 'dang_dieu_tri',
        ]);

        $this->withToken($docAcc['token'])
            ->postJson("/noi-tru/{$nvId}/xuat-vien", [
                'TinhTrangRaVien' => 'Khỏi bệnh',
                'kieu_xuat_vien' => 'khoi_phuc',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.TrangThaiGiuong', 'bao_tri');

        $this->assertEquals('bao_tri', DB::table('giuongbenh')->where('MaGiuong', $bed->MaGiuong)->value('TrangThai'));
        $this->assertEquals('cho_quyet_toan', DB::table('nhapvien')->where('MaNhapVien', $nvId)->value('TrangThai'));

        // Calling discharge again must fail with 422
        $this->withToken($docAcc['token'])
            ->postJson("/noi-tru/{$nvId}/xuat-vien", [
                'TinhTrangRaVien' => 'Khỏi bệnh',
            ])
            ->assertStatus(422);
    }

    public function test_fefo_requires_paid_invoice_and_blocks_doctor_overwrite_after_dispense(): void
    {
        $docAcc = $this->createAccount('bacsi');
        $khoa = DB::table('khoa')->first();
        $maBacSi = (int) DB::table('bacsi')->insertGetId([
            'MaTaiKhoan' => $docAcc['id'],
            'ho' => 'Bác sĩ',
            'ten' => 'Kê Đơn',
            'ChuyenKhoa' => $khoa->TenKhoa ?? 'Nội tổng quát',
            'MaKhoa' => $khoa->MaKhoa ?? 1,
            'gioitinh' => 'Nam',
        ]);
        $pharmAcc = $this->createAccount('duocsi');
        $patAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patAcc['id']);

        $ca = DB::table('cakham')->first();
        $pk = DB::table('phongkham')->first();
        $llvId = (int) DB::table('lichlamviec')->insertGetId([
            'MaBacSi' => $maBacSi,
            'MaCa' => $ca->MaCa ?? 1,
            'MaPhong' => $pk->MaPhong ?? 1,
            'Ngay' => now()->toDateString(),
        ]);
        $lkId = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llvId,
            'TrangThai' => 'examining',
            'TongTien' => 0,
        ]);

        $thuoc = DB::table('thuoc as t')
            ->join('lo_thuoc as l', 't.MaThuoc', '=', 'l.MaThuoc')
            ->where('l.so_don_vi_ton', '>=', 5)
            ->whereDate('l.ngay_het_han', '>', now()->toDateString())
            ->select('t.MaThuoc')
            ->first();
        $this->assertNotNull($thuoc);

        $donId = (int) DB::table('donthuoc')->insertGetId([
            'MaLichKham' => $lkId,
            'MaBacSi' => $maBacSi,
            'NgayKe' => now(),
            'trang_thai' => 'cho_cap',
        ]);
        DB::table('ct_donthuoc')->insert([
            'MaDonThuoc' => $donId,
            'MaThuoc' => $thuoc->MaThuoc,
            'LieuDung' => '1 viên/ngày',
            'SoLuong' => 2,
        ]);

        // No invoice yet -> blocked (422)
        $this->withToken($pharmAcc['token'])
            ->postJson("/duoc/don-thuoc/{$donId}/phat-thuoc")
            ->assertStatus(422);

        // Create paid invoice -> allowed (200)
        DB::table('hoadon')->insert([
            'MaBenhNhan' => $bnId,
            'MaLichKham' => $lkId,
            'TongTien' => 50000,
            'GiamBHYT' => 0,
            'SoTienPhaiTra' => 50000,
            'TrangThai' => 'paid',
            'NgayTao' => now(),
        ]);

        $this->withToken($pharmAcc['token'])
            ->postJson("/duoc/don-thuoc/{$donId}/phat-thuoc")
            ->assertStatus(200);

        $this->assertEquals('da_cap', DB::table('donthuoc')->where('MaDonThuoc', $donId)->value('trang_thai'));

        // Doctor cannot overwrite dispensed prescription
        $benh = DB::table('benh')->first();
        $this->withToken($docAcc['token'])
            ->postJson('/bacsi/ket-luan', [
                'ma_lich_kham' => $lkId,
                'ma_benh' => $benh->MaBenh ?? 1,
                'chan_doan' => 'Viêm họng',
                'tinh_trang' => 'Ổn định',
                'huong_dieu_tri' => 'Ngoại trú',
                'don_thuoc' => [
                    ['ma_thuoc' => $thuoc->MaThuoc, 'lieu_dung' => '2 viên/ngày', 'so_luong' => 4],
                ],
            ])
            ->assertStatus(422);
    }

    public function test_cashier_blocks_soft_deleted_invoice_and_emergency_does_not_reuse_old_completed_visit(): void
    {
        $cashierAcc = $this->createAccount('thungan');
        $docAcc = $this->createAccount('bacsi');
        $khoa = DB::table('khoa')->first();
        DB::table('bacsi')->insert([
            'MaTaiKhoan' => $docAcc['id'],
            'ho' => 'Bác sĩ',
            'ten' => 'Cấp Cứu',
            'ChuyenKhoa' => $khoa->TenKhoa ?? 'Cấp cứu',
            'MaKhoa' => $khoa->MaKhoa ?? 1,
            'gioitinh' => 'Nam',
        ]);
        $patAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patAcc['id']);
        $llv = DB::table('lichlamviec')->first();

        $oldCompletedLkId = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llv->MaLichLamViec,
            'TrangThai' => 'completed',
            'ThoiDiemCheckIn' => now()->subDays(10),
            'TongTien' => 0,
        ]);

        $deletedHdId = (int) DB::table('hoadon')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichKham' => $oldCompletedLkId,
            'TongTien' => 100000,
            'GiamBHYT' => 0,
            'SoTienPhaiTra' => 100000,
            'TrangThai' => 'unpaid',
            'NgayTao' => now(),
            'deleted_at' => now(),
        ]);

        $this->withToken($cashierAcc['token'])
            ->postJson("/cashier/invoices/{$deletedHdId}/mark-paid", ['payment_method' => 'tien_mat'])
            ->assertStatus(404);

        $bed = DB::table('giuongbenh')->where('TrangThai', 'trong')->first();
        $this->assertNotNull($bed);
        $ccId = (int) DB::table('ho_so_cap_cuu')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaGiuong' => $bed->MaGiuong,
            'mau_triage' => 'do',
            'mo_ta_ban_dau' => 'Khó thở cấp',
            'ket_qua_dieu_tri' => 'dang_cap_cuu',
            'thoi_diem_tiep_nhan' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withToken($docAcc['token'])
            ->postJson("/cap-cuu/{$ccId}/xu-tri", [
                'xu_tri_ban_dau' => 'Thở oxy, chuyển tuyến',
                'ket_qua_dieu_tri' => 'chuyen_vien',
                'benh_vien_chuyen_den' => 'Bệnh viện Chợ Rẫy',
            ])
            ->assertStatus(200);

        $transfer = DB::table('chuyen_khoa_chuyen_vien')->orderByDesc('id')->first();
        $this->assertNotNull($transfer);
        $this->assertNotEquals($oldCompletedLkId, (int) $transfer->MaLichKham);
    }

    public function test_cls_blocks_emr_sign_until_ktv_completes_results(): void
    {
        $docAcc = $this->createAccount('bacsi');
        $ktvAcc = $this->createAccount('ktv_xn');
        $khoa = DB::table('khoa')->first();
        $maBacSi = (int) DB::table('bacsi')->insertGetId([
            'MaTaiKhoan' => $docAcc['id'],
            'ho' => 'Bác sĩ',
            'ten' => 'Lâm Sàng',
            'ChuyenKhoa' => $khoa->TenKhoa ?? 'Nội tổng quát',
            'MaKhoa' => $khoa->MaKhoa ?? 1,
            'gioitinh' => 'Nam',
        ]);
        $patAcc = $this->createAccount('BenhNhan');
        $bnId = $this->createPatient($patAcc['id']);

        $ca = DB::table('cakham')->first();
        $pk = DB::table('phongkham')->first();
        $llvId = (int) DB::table('lichlamviec')->insertGetId([
            'MaBacSi' => $maBacSi,
            'MaCa' => $ca->MaCa ?? 1,
            'MaPhong' => $pk->MaPhong ?? 1,
            'Ngay' => now()->toDateString(),
        ]);
        $lkId = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $bnId,
            'MaLichLamViec' => $llvId,
            'TrangThai' => 'examining',
            'TongTien' => 0,
        ]);

        $dvXn = DB::table('dichvu')->where('loai_dich_vu', 'xet_nghiem')->first()
            ?? DB::table('dichvu')->first();
        $benh = DB::table('benh')->first();
        $this->assertNotNull($dvXn);

        // 1. Doctor creates CLS order -> lichkham becomes cho_ket_qua_xn
        $orderResp = $this->withToken($docAcc['token'])
            ->postJson('/bacsi/tao-phieu-chi-dinh', [
                'ma_lich_kham' => $lkId,
                'ma_bac_si_thuc_hien' => $maBacSi,
                'muc_uu_tien' => 'khan',
                'dich_vu' => [['ma_dich_vu' => $dvXn->MaDichVu]],
            ])
            ->assertStatus(200);

        $maPhieu = $orderResp->json('data.MaPhieu');
        $this->assertEquals('cho_ket_qua_xn', DB::table('lichkham')->where('MaLichKham', $lkId)->value('TrangThai'));

        // 2. Doctor saves conclusion & tries to sign EMR while CLS is pending -> blocked (422)
        $this->withToken($docAcc['token'])
            ->postJson('/bacsi/ket-luan', [
                'ma_lich_kham' => $lkId,
                'ma_benh' => $benh->MaBenh ?? 1,
                'chan_doan' => 'Theo dõi nhiễm khuẩn',
                'tinh_trang' => 'Chờ XN',
                'huong_dieu_tri' => 'Ngoại trú',
            ])
            ->assertStatus(200);

        $this->withToken($docAcc['token'])
            ->postJson("/bacsi/ho-so/{$lkId}/ky", ['ma_icd10_chinh' => 'J06.9'])
            ->assertStatus(422);

        // 3. KTV XN enters lab result -> phieuchidinh becomes completed
        $ctId = DB::table('chitietphieuchidinh')->where('MaPhieu', $maPhieu)->value('MaChiTietPhieu');
        $this->withToken($ktvAcc['token'])
            ->postJson("/can-lam-sang/xn/{$ctId}/nhap-ket-qua", [
                'gia_tri_so' => 11.5,
                'ket_qua_text' => 'Bạch cầu tăng nhẹ',
            ])
            ->assertStatus(200);

        $this->assertEquals('completed', DB::table('phieuchidinh')->where('MaPhieu', $maPhieu)->value('TrangThai'));

        // 4. Doctor signs EMR -> succeeds (200) & seals record
        $this->withToken($docAcc['token'])
            ->postJson("/bacsi/ho-so/{$lkId}/ky", ['ma_icd10_chinh' => 'J06.9'])
            ->assertStatus(200);

        $this->assertEquals('da_ky', DB::table('ketluankham')->where('MaLichKham', $lkId)->value('trang_thai'));
        $this->assertEquals('completed', DB::table('lichkham')->where('MaLichKham', $lkId)->value('TrangThai'));
    }

    public function test_scheduling_guards_prevent_room_and_doctor_and_leave_conflicts(): void
    {
        $adminAcc = $this->createAccount('admin');
        $khoa = DB::table('khoa')->first();
        $maKhoa = (int) ($khoa->MaKhoa ?? 1);
        $ca = DB::table('cakham')->first();
        $pk1 = DB::table('phongkham')->first();
        $pk2 = DB::table('phongkham')->where('MaPhong', '!=', $pk1->MaPhong)->first() ?? $pk1;

        $chiefAcc = $this->createAccount('bacsi');
        $chiefId = (int) DB::table('bacsi')->insertGetId([
            'MaTaiKhoan' => $chiefAcc['id'],
            'ho' => 'Trưởng',
            'ten' => 'Khoa',
            'ChuyenKhoa' => $khoa->TenKhoa ?? 'Nội tổng quát',
            'MaKhoa' => $maKhoa,
            'la_truong_khoa' => 1,
            'gioitinh' => 'Nam',
        ]);

        $doc2Acc = $this->createAccount('bacsi');
        $doc2Id = (int) DB::table('bacsi')->insertGetId([
            'MaTaiKhoan' => $doc2Acc['id'],
            'ho' => 'Bác sĩ',
            'ten' => 'Hai',
            'ChuyenKhoa' => $khoa->TenKhoa ?? 'Nội tổng quát',
            'MaKhoa' => $maKhoa,
            'gioitinh' => 'Nữ',
        ]);

        $futureDate = now()->addDays(95)->toDateString();
        DB::table('lichlamviec')
            ->whereDate('Ngay', $futureDate)
            ->where('MaCa', $ca->MaCa)
            ->whereIn('MaPhong', [$pk1->MaPhong, $pk2->MaPhong])
            ->delete();

        // 1. Chief schedules chiefId in pk1 -> auto-generates slots
        $res1 = $this->withToken($chiefAcc['token'])
            ->postJson('/bacsi/truong-khoa/lich-lam-viec', [
                'MaBacSi' => $chiefId,
                'Ngay' => $futureDate,
                'MaCa' => $ca->MaCa,
                'MaPhong' => $pk1->MaPhong,
            ])
            ->assertStatus(201);
        $llv1Id = (int) $res1->json('data.id');
        $this->assertGreaterThan(0, DB::table('slot_kham')->where('MaLichLamViec', $llv1Id)->count());

        // 2. Chief cannot schedule doc2Id in same room pk1 on same date+shift (422)
        $this->withToken($chiefAcc['token'])
            ->postJson('/bacsi/truong-khoa/lich-lam-viec', [
                'MaBacSi' => $doc2Id,
                'Ngay' => $futureDate,
                'MaCa' => $ca->MaCa,
                'MaPhong' => $pk1->MaPhong,
            ])
            ->assertStatus(422);

        // 3. Schedule doc2Id in pk2 -> swapping chiefId into doc2's shift must fail (422)
        $res2 = $this->withToken($chiefAcc['token'])
            ->postJson('/bacsi/truong-khoa/lich-lam-viec', [
                'MaBacSi' => $doc2Id,
                'Ngay' => $futureDate,
                'MaCa' => $ca->MaCa,
                'MaPhong' => $pk2->MaPhong,
            ])
            ->assertStatus(201);
        $llv2Id = (int) $res2->json('data.id');

        if ($pk1->MaPhong !== $pk2->MaPhong) {
            $this->withToken($chiefAcc['token'])
                ->patchJson("/bacsi/truong-khoa/lich-lam-viec/{$llv2Id}/doi-bac-si", [
                    'MaBacSi' => $chiefId,
                ])
                ->assertStatus(422);
        }

        // 4. Admin cannot assign 24/7 duty on a day with approved leave
        DB::table('don_xin_nghi_doi_ca')->insert([
            'MaTaiKhoan' => $doc2Acc['id'],
            'loai' => 'nghi_phep',
            'tu_ngay' => $futureDate,
            'den_ngay' => $futureDate,
            'ly_do' => 'Nghỉ phép năm',
            'trang_thai' => 'da_duyet',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withToken($adminAcc['token'])
            ->postJson('/noi-tru/lich-truc', [
                'MaTaiKhoan' => $doc2Acc['id'],
                'MaKhoa' => $maKhoa,
                'ngay' => $futureDate,
                'MaCa' => $ca->MaCa,
            ])
            ->assertStatus(422);
    }

    public function test_login_and_refresh_store_sha256_hashed_tokens_in_database(): void
    {
        $suffix = (string) random_int(100000, 999999);
        $sdt = '09' . $suffix . random_int(10, 99);
        $accId = (int) DB::table('taikhoan')->insertGetId([
            'sdt' => $sdt,
            'email' => "hash_test_{$suffix}@example.test",
            'MatKhau' => Hash::make('secret123'),
            'VaiTro' => 'BenhNhan',
            'trangthaihoatdong' => 'active',
            'ngaytao' => now(),
        ]);

        $loginRes = $this->postJson('/login', [
            'sdt' => $sdt,
            'MatKhau' => 'secret123',
        ])->assertStatus(200);

        $rawToken = $loginRes->json('data.token');
        $rawRefresh = $loginRes->json('data.refresh_token');
        $this->assertNotEmpty($rawToken);
        $this->assertNotEmpty($rawRefresh);

        $row = DB::table('taikhoan')->where('MaTaiKhoan', $accId)->first();
        $this->assertNotEquals($rawToken, $row->AccessToken);
        $this->assertNotEquals($rawRefresh, $row->refresh_token);
        $this->assertEquals(hash('sha256', $rawToken), $row->AccessToken);
        $this->assertEquals(hash('sha256', $rawRefresh), $row->refresh_token);

        $this->withToken($rawToken)->getJson('/me')->assertStatus(200);

        $refRes = $this->postJson('/refresh-token', ['refresh_token' => $rawRefresh])->assertStatus(200);
        $newRawToken = $refRes->json('data.token');
        $this->assertEquals(hash('sha256', $newRawToken), DB::table('taikhoan')->where('MaTaiKhoan', $accId)->value('AccessToken'));
        $this->withToken($newRawToken)->getJson('/me')->assertStatus(200);
    }
}
