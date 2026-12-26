<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebAttendanceBlockTest extends TestCase
{
    use DatabaseTransactions;

    private function createDoctorToken(): string
    {
        $tok = 'att_tok_' . Str::random(24);
        $suffix = (string) random_int(100000, 999999);
        DB::table('taikhoan')->insert([
            'sdt' => '09' . $suffix . random_int(10, 99),
            'email' => "att_bs_{$suffix}@example.test",
            'MatKhau' => Hash::make('123456'),
            'VaiTro' => 'bacsi',
            'AccessToken' => $tok,
            'token_expires_at' => now()->addHours(2),
            'refresh_token' => 'ref_' . Str::random(24),
            'refresh_token_expires_at' => now()->addDays(7),
            'trangthaihoatdong' => 'active',
            'ngaytao' => now(),
        ]);

        return $tok;
    }

    public function test_web_client_platform_cannot_check_in(): void
    {
        $tok = $this->createDoctorToken();

        $res = $this->withHeaders([
            'Authorization' => 'Bearer ' . $tok,
            'X-Client-Platform' => 'web',
        ])->postJson('/nhan-vien/cham-cong/check-in', [
            'vi_do' => 10.9805,
            'kinh_do' => 106.6745,
        ]);

        $res->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'WEB_ATTENDANCE_DISABLED');
    }

    public function test_browser_user_agent_cannot_check_in(): void
    {
        $tok = $this->createDoctorToken();

        $res = $this->withHeaders([
            'Authorization' => 'Bearer ' . $tok,
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0',
        ])->postJson('/nhan-vien/cham-cong/check-in', [
            'vi_do' => 10.9805,
            'kinh_do' => 106.6745,
        ]);

        $res->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'WEB_ATTENDANCE_DISABLED');
    }

    public function test_web_client_platform_cannot_check_out(): void
    {
        $tok = $this->createDoctorToken();

        $res = $this->withHeaders([
            'Authorization' => 'Bearer ' . $tok,
            'X-Client-Platform' => 'web',
        ])->postJson('/nhan-vien/cham-cong/check-out', [
            'vi_do' => 10.9805,
            'kinh_do' => 106.6745,
        ]);

        $res->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'WEB_ATTENDANCE_DISABLED');
    }

    public function test_mobile_client_reaches_face_camera_validation(): void
    {
        $tok = $this->createDoctorToken();

        $res = $this->withHeaders([
            'Authorization' => 'Bearer ' . $tok,
            'X-Client-Platform' => 'mobile',
            'User-Agent' => 'Dart/3.5 (dart:io)',
        ])->postJson('/nhan-vien/cham-cong/check-in', [
            'vi_do' => 10.9805,
            'kinh_do' => 106.6745,
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'FACE_REQUIRED');
    }

    public function test_mobile_enroll_and_face_matching_checkin_checkout_lifecycle(): void
    {
        $tok = $this->createDoctorToken();
        $mobileHeaders = [
            'Authorization' => 'Bearer ' . $tok,
            'X-Client-Platform' => 'mobile',
            'User-Agent' => 'Dart/3.5 (dart:io)',
        ];
        // Valid 1x1 PNG base64 for SecureImageService::storeBase64Image
        $fakeImg = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
        $refVec = [
            0.50, 0.10, -0.50, 0.10, 0.00, 0.40, 0.00, 0.80,
            -0.30, 0.75, 0.30, 0.75, -0.40, 0.30, 0.40, 0.30,
            0.20, -0.20, 0.15, 0.55, -0.15, 0.55, 0.05, 0.90,
        ];

        // 1. Chưa đăng ký khuôn mặt chuẩn -> check-in bị chặn FACE_NOT_ENROLLED
        $beforeEnroll = $this->withHeaders($mobileHeaders)->postJson('/nhan-vien/cham-cong/check-in', [
            'vi_do' => 10.9805,
            'kinh_do' => 106.6745,
            'anh_khuon_mat_base64' => $fakeImg,
            'face_descriptor' => $refVec,
        ]);
        $beforeEnroll->assertStatus(422)->assertJsonPath('code', 'FACE_NOT_ENROLLED');

        // 2. Đăng ký khuôn mặt chuẩn lần đầu thành công
        $enroll = $this->withHeaders($mobileHeaders)->postJson('/nhan-vien/khuon-mat/dang-ky', [
            'anh_khuon_mat_base64' => $fakeImg,
            'face_descriptor' => $refVec,
        ]);
        $enroll->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.da_dang_ky', true);

        // 3. Quét khuôn mặt khác người (sai lệch lớn) -> bị từ chối FACE_MISMATCH
        $otherVec = [
            -0.50, -0.40, 0.50, -0.40, 0.30, -0.10, -0.20, -0.50,
            0.40, -0.60, -0.40, -0.60, 0.20, -0.30, -0.20, -0.30,
            -0.40, 0.50, -0.35, -0.20, 0.35, -0.20, -0.25, -0.70,
        ];
        $mismatch = $this->withHeaders($mobileHeaders)->postJson('/nhan-vien/cham-cong/check-in', [
            'vi_do' => 10.9805,
            'kinh_do' => 106.6745,
            'anh_khuon_mat_base64' => $fakeImg,
            'face_descriptor' => $otherVec,
        ]);
        $mismatch->assertStatus(422)->assertJsonPath('code', 'FACE_MISMATCH');

        // 4. Quét đúng khuôn mặt (sai số nhỏ tự nhiên) -> Check-in thành công
        $nearVec = array_map(fn ($v, $i) => $v + (($i % 2 === 0) ? 0.01 : -0.01), $refVec, array_keys($refVec));
        $checkin = $this->withHeaders($mobileHeaders)->postJson('/nhan-vien/cham-cong/check-in', [
            'vi_do' => 10.9805,
            'kinh_do' => 106.6745,
            'anh_khuon_mat_base64' => $fakeImg,
            'face_descriptor' => $nearVec,
        ]);
        $checkin->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.da_xac_thuc_khuon_mat', true);

        // 5. Check-out với khuôn mặt sai -> bị từ chối FACE_MISMATCH
        $checkoutMismatch = $this->withHeaders($mobileHeaders)->postJson('/nhan-vien/cham-cong/check-out', [
            'vi_do' => 10.9805,
            'kinh_do' => 106.6745,
            'anh_checkout_base64' => $fakeImg,
            'face_descriptor' => $otherVec,
        ]);
        $checkoutMismatch->assertStatus(422)->assertJsonPath('code', 'FACE_MISMATCH');

        // 6. Check-out với đúng khuôn mặt -> Thành công
        $checkout = $this->withHeaders($mobileHeaders)->postJson('/nhan-vien/cham-cong/check-out', [
            'vi_do' => 10.9805,
            'kinh_do' => 106.6745,
            'anh_checkout_base64' => $fakeImg,
            'face_descriptor' => $nearVec,
        ]);
        $checkout->assertStatus(200)->assertJsonPath('success', true);
    }
}
