<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class FourActorIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    private function createAccount(string $role): array
    {
        $tok = 'int_tok_' . Str::random(24);
        $suffix = (string) random_int(100000, 999999);
        $id = (int) DB::table('taikhoan')->insertGetId([
            'sdt' => '09' . $suffix . random_int(10, 99),
            'email' => "int_{$role}_{$suffix}@example.test",
            'MatKhau' => Hash::make('123456'),
            'VaiTro' => $role,
            'AccessToken' => $tok,
            'token_expires_at' => now()->addHours(2),
            'trangthaihoatdong' => 'active',
            'ngaytao' => now(),
        ]);

        return ['id' => $id, 'token' => $tok];
    }

    private function createScheduleContext(): array
    {
        $docAcc = $this->createAccount('bacsi');
        $khoaRow = DB::table('khoa')->first();
        $khoaId = $khoaRow ? (int) $khoaRow->MaKhoa : 1;
        $tenKhoa = $khoaRow ? $khoaRow->TenKhoa : 'Nội tổng quát';
        $maBacSi = (int) DB::table('bacsi')->insertGetId([
            'MaTaiKhoan' => $docAcc['id'],
            'ho' => 'Bác sĩ',
            'ten' => 'Tích Hợp',
            'ChuyenKhoa' => $tenKhoa,
            'gioitinh' => 'Nam',
        ]);
        $maPhong = (int) DB::table('phongkham')->insertGetId([
            'TenPhong' => 'Phòng TH ' . Str::random(3),
            'MaKhoa' => $khoaId,
        ]);
        $maCa = (int) DB::table('cakham')->insertGetId([
            'TenCa' => 'Ca Tích Hợp ' . Str::random(3),
            'GioBatDau' => '08:00:00',
            'GioKetThuc' => '23:55:00',
            'SoLuongToiDa' => 10,
        ]);
        $llv1 = (int) DB::table('lichlamviec')->insertGetId([
            'MaBacSi' => $maBacSi,
            'MaCa' => $maCa,
            'MaPhong' => $maPhong,
            'Ngay' => now()->toDateString(),
            'trang_thai' => 'hoat_dong',
        ]);
        $llv2 = (int) DB::table('lichlamviec')->insertGetId([
            'MaBacSi' => $maBacSi,
            'MaCa' => $maCa,
            'MaPhong' => $maPhong,
            'Ngay' => now()->addDay()->toDateString(),
            'trang_thai' => 'hoat_dong',
        ]);

        foreach ([$llv1, $llv2] as $llv) {
            DB::table('slot_kham')->insert([
                [
                    'MaLichLamViec' => $llv,
                    'gio_bat_dau' => '08:30:00',
                    'gio_ket_thuc' => '09:00:00',
                    'kenh' => 'online',
                    'trang_thai' => 'trong',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'MaLichLamViec' => $llv,
                    'gio_bat_dau' => '09:00:00',
                    'gio_ket_thuc' => '09:30:00',
                    'kenh' => 'quay',
                    'trang_thai' => 'trong',
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        return [
            'doctor' => $docAcc,
            'ma_bac_si' => $maBacSi,
            'llv1' => $llv1,
            'llv2' => $llv2,
        ];
    }

    public function test_scenario_1_and_4_admin_patient_reception_doctor_full_flow(): void
    {
        $admin = $this->createAccount('admin');
        $reception = $this->createAccount('checkin');
        $patientAcc = $this->createAccount('BenhNhan');
        $maBenhNhan = (int) DB::table('benhnhan')->insertGetId([
            'MaTaiKhoan' => $patientAcc['id'],
            'quan_he' => 'Bản thân',
            'la_mac_dinh' => 1,
            'ho' => 'Nguyễn',
            'ten' => 'An Toàn',
            'ngaysinh' => '1958-01-10',
            'gioitinh' => 'Nam',
            'sdt_lien_he' => '0912345678',
        ]);

        $ctx = $this->createScheduleContext();
        $doctor = $ctx['doctor'];
        $today = now()->toDateString();

        // Admin kiểm tra thống kê & chính sách
        $this->withHeader('Authorization', 'Bearer ' . $admin['token'])
            ->getJson('/admin/dashboard-stats')
            ->assertStatus(200);

        // Bệnh nhân xem lịch khả dụng
        $this->withHeader('Authorization', 'Bearer ' . $patientAcc['token'])
            ->getJson("/lich-kham/available?ngay_bat_dau={$today}&ngay_ket_thuc={$today}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // Tạo lịch khám cho bệnh nhân trong ca hôm nay
        $maLk = (int) DB::table('lichkham')->insertGetId([
            'MaBenhNhan' => $maBenhNhan,
            'MaLichLamViec' => $ctx['llv1'],
            'TrangThai' => 'confirmed',
            'TrangThaiThanhToan' => 'unpaid',
            'TongTien' => 0,
            'loai_kham' => 'truc_tiep',
        ]);

        // Lễ tân gắn ưu tiên + check-in
        $this->withHeader('Authorization', 'Bearer ' . $reception['token'])
            ->patchJson("/le-tan/lich-kham/{$maLk}/uu-tien", [
                'la_uu_tien' => true,
                'doi_tuong_uu_tien' => 'Người cao tuổi',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->withHeader('Authorization', 'Bearer ' . $reception['token'])
            ->postJson("/admin/lich-kham/{$maLk}/check-in")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // Bác sĩ thấy bệnh nhân kèm la_uu_tien = true
        $docRes = $this->withHeader('Authorization', 'Bearer ' . $doctor['token'])
            ->getJson("/bacsi/lich-kham?ngay_bat_dau={$today}&ngay_ket_thuc={$today}")
            ->assertStatus(200);
        $lkFound = collect($docRes->json('data'))->flatMap(fn ($s) => $s['LichKham'] ?? [])->firstWhere('MaLichKham', $maLk);
        $this->assertNotNull($lkFound);
        $this->assertTrue((bool) ($lkFound['la_uu_tien'] ?? false));
        $this->assertSame('Người cao tuổi', $lkFound['doi_tuong_uu_tien'] ?? null);

        // Kịch bản 4: Bác sĩ đánh dấu vắng mặt -> Lễ tân xếp lại hàng đợi -> Bác sĩ thấy den_tre = true
        $this->withHeader('Authorization', 'Bearer ' . $doctor['token'])
            ->postJson("/bacsi/hang-doi/{$maLk}/vang-mat")
            ->assertStatus(200);

        $this->assertSame('vang_mat', DB::table('lichkham')->where('MaLichKham', $maLk)->value('TrangThai'));

        $this->withHeader('Authorization', 'Bearer ' . $reception['token'])
            ->postJson("/admin/lich-kham/{$maLk}/den-tre")
            ->assertStatus(200);

        $docResAfter = $this->withHeader('Authorization', 'Bearer ' . $doctor['token'])
            ->getJson("/bacsi/lich-kham?ngay_bat_dau={$today}&ngay_ket_thuc={$today}")
            ->assertStatus(200);
        $lkAfter = collect($docResAfter->json('data'))->flatMap(fn ($s) => $s['LichKham'] ?? [])->firstWhere('MaLichKham', $maLk);
        $this->assertTrue((bool) ($lkAfter['den_tre'] ?? false));
        $this->assertSame('confirmed', $lkAfter['TrangThai'] ?? null);

        // Bác sĩ tiếp nhận khám
        $this->withHeader('Authorization', 'Bearer ' . $doctor['token'])
            ->patchJson("/bacsi/lich-kham/{$maLk}/tiep-nhan", ['accept' => true])
            ->assertStatus(200);
    }

    public function test_scenario_2_and_3_walkin_provision_reschedule_cancel_refund_and_bhyt(): void
    {
        $reception = $this->createAccount('checkin');
        $ctx = $this->createScheduleContext();

        // Lễ tân tạo BN vãng lai + cấp TK App
        $phone = '098' . random_int(1000000, 9999999);
        $createBn = $this->withHeader('Authorization', 'Bearer ' . $reception['token'])
            ->postJson('/le-tan/benh-nhan', [
                'ho' => 'Trần',
                'ten' => 'Vãng Lai',
                'sdt' => $phone,
                'gioitinh' => 'Nữ',
            ])
            ->assertStatus(201);
        $bnId = (int) $createBn->json('data.MaBenhNhan');

        $provRes = $this->withHeader('Authorization', 'Bearer ' . $reception['token'])
            ->postJson("/le-tan/benh-nhan/{$bnId}/cap-tai-khoan", ['sdt' => $phone])
            ->assertStatus(200)
            ->assertJsonPath('success', true);
        $patientAccId = (int) $provRes->json('data.MaTaiKhoan');
        $patientToken = 'pat_tok_' . Str::random(20);
        DB::table('taikhoan')->where('MaTaiKhoan', $patientAccId)->update([
            'AccessToken' => $patientToken,
            'token_expires_at' => now()->addHours(2),
        ]);

        // Lễ tân đặt lịch tại quầy (kiểm tra ly_do_kham lưu DB)
        $walkinRes = $this->withHeader('Authorization', 'Bearer ' . $reception['token'])
            ->postJson('/le-tan/dat-lich-quay', [
                'ma_benh_nhan' => $bnId,
                'ma_lich_lam_viec' => $ctx['llv1'],
                'ly_do_kham' => 'Sốt nhẹ và ho',
            ])
            ->assertStatus(201);
        $maLk = (int) $walkinRes->json('data.MaLichKham');
        $this->assertSame('Sốt nhẹ và ho', DB::table('lichkham')->where('MaLichKham', $maLk)->value('ly_do_kham'));

        // Đổi lịch sang llv2 -> slot llv1 được trả trống, Bệnh nhân nhận thông báo
        $this->withHeader('Authorization', 'Bearer ' . $reception['token'])
            ->patchJson("/le-tan/lich-kham/{$maLk}/doi-lich", ['ma_lich_lam_viec' => $ctx['llv2']])
            ->assertStatus(200);
        $this->assertSame($ctx['llv2'], (int) DB::table('lichkham')->where('MaLichKham', $maLk)->value('MaLichLamViec'));
        $this->assertSame(2, DB::table('slot_kham')->where('MaLichLamViec', $ctx['llv1'])->where('trang_thai', 'trong')->count());

        // Giả lập đã thu cọc -> Lễ tân hủy lịch -> Bệnh nhân thấy trong danh sách đủ điều kiện hoàn tiền
        DB::table('lichkham')->where('MaLichKham', $maLk)->update([
            'tien_coc' => 50000,
            'trang_thai_coc' => 'da_thu',
        ]);
        $this->withHeader('Authorization', 'Bearer ' . $reception['token'])
            ->postJson("/le-tan/lich-kham/{$maLk}/huy", ['ly_do_huy' => 'Khách xin hủy tại quầy'])
            ->assertStatus(200);

        $lkRow = DB::table('lichkham')->where('MaLichKham', $maLk)->first();
        $this->assertSame('cancelled', $lkRow->TrangThai);
        $this->assertSame($reception['id'], (int) $lkRow->nguoi_huy);
        $this->assertSame('can_hoan_tien', $lkRow->trang_thai_coc);

        $refundList = $this->withHeader('Authorization', 'Bearer ' . $patientToken)
            ->getJson('/benhnhan/hoan-tien')
            ->assertStatus(200);
        $eligibleIds = collect($refundList->json('data.eligible_appointments'))->pluck('MaLichKham')->all();
        $this->assertContains($maLk, $eligibleIds);

        // Kịch bản 3: Kiểm tra thẻ BHYT + Tải BHYT hộ BN -> đồng bộ benhnhan.BHYT & thong_bao
        $this->withHeader('Authorization', 'Bearer ' . $reception['token'])
            ->postJson('/bhyt/kiem-tra-the', ['so_the_bhyt' => 'DN4790123456789'])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->withHeader('Authorization', 'Bearer ' . $reception['token'])
            ->postJson('/le-tan/giay-to-bhyt', [
                'ma_benh_nhan' => $bnId,
                'loai_giay_to' => 'the_bhyt',
                'so_the_bhyt' => 'DN4790123456789',
                'noi_dk_kcb' => 'BV Chợ Rẫy',
            ])
            ->assertStatus(201);

        $this->assertSame('DN4790123456789', DB::table('benhnhan')->where('MaBenhNhan', $bnId)->value('BHYT'));
        $notifCount = DB::table('thong_bao')->where('ma_tai_khoan', $patientAccId)->count();
        $this->assertGreaterThanOrEqual(3, $notifCount);
    }

    public function test_scenario_5_role_isolation_conflicts_are_blocked(): void
    {
        $patient = $this->createAccount('BenhNhan');
        $reception = $this->createAccount('checkin');
        $doctor = $this->createAccount('bacsi');

        // Bệnh nhân bị chặn khỏi endpoint của Admin, Bác sĩ, Lễ tân
        $this->withHeader('Authorization', 'Bearer ' . $patient['token'])->getJson('/admin/dashboard-stats')->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer ' . $patient['token'])->getJson('/bacsi/lich-kham')->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer ' . $patient['token'])->getJson('/le-tan/benh-nhan')->assertStatus(403);

        // Lễ tân bị chặn khỏi endpoint Admin, Bác sĩ, Y lệnh/Theo dõi điều dưỡng
        $this->withHeader('Authorization', 'Bearer ' . $reception['token'])->getJson('/admin/dashboard-stats')->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer ' . $reception['token'])->getJson('/bacsi/lich-kham')->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer ' . $reception['token'])->postJson('/noi-tru/1/theo-doi', [])->assertStatus(403);

        // Bác sĩ bị chặn khỏi endpoint Admin và Vệ sinh giường (chỉ Y tá/Lễ tân)
        $this->withHeader('Authorization', 'Bearer ' . $doctor['token'])->getJson('/admin/dashboard-stats')->assertStatus(403);
        $this->withHeader('Authorization', 'Bearer ' . $doctor['token'])->postJson('/noi-tru/giuong/1/hoan-tat-ve-sinh')->assertStatus(403);
    }
}
