<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\OtpResetPasswordMail;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'sdt' => 'required|string|max:15',
            'MatKhau' => 'required',
        ]);

        // Hỗ trợ cả SĐT có số 0 đầu ('0967...') và dữ liệu cũ mất số 0 ('967...')
        $sdt = trim((string) $request->sdt);
        $sdtVariants = array_values(array_unique(array_filter([
            $sdt,
            ltrim($sdt, '0'),
            str_starts_with($sdt, '0') ? $sdt : '0' . $sdt,
        ])));

        // Tìm tài khoản theo số điện thoại
        $taikhoan = DB::table('taikhoan')
            ->whereIn('sdt', $sdtVariants)
            ->first();

        if (!$taikhoan) {
            return response()->json([
                'success' => false,
                'message' => 'Số điện thoại hoặc mật khẩu không đúng'
            ], 401);
        }

        // Kiểm tra mật khẩu (hỗ trợ cả plain text và hash)
        $passwordMatch = false;

        // Kiểm tra xem mật khẩu có được hash không
        if (strlen($taikhoan->MatKhau) === 60 && str_starts_with($taikhoan->MatKhau, '$2y$')) {
            // Mật khẩu đã hash, dùng Hash::check
            $passwordMatch = Hash::check($request->MatKhau, $taikhoan->MatKhau);
        } else {
            // Mật khẩu chưa hash (plain text), so sánh trực tiếp
            $passwordMatch = ($request->MatKhau === $taikhoan->MatKhau);
        }

        if (!$passwordMatch) {
            return response()->json([
                'success' => false,
                'message' => 'Số điện thoại hoặc mật khẩu không đúng'
            ], 401);
        }

        if ($taikhoan->trangthaihoatdong !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản đã bị khóa'
            ], 403);
        }

        $token = bin2hex(random_bytes(32));
        $refreshToken = bin2hex(random_bytes(32));
        $tokenExpiresAt = now()->addMinutes(60);
        $refreshExpiresAt = now()->addDays(30);

        DB::table('taikhoan')
            ->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)
            ->update([
                'AccessToken' => $token,
                'token_expires_at' => $tokenExpiresAt,
                'refresh_token' => $refreshToken,
                'refresh_token_expires_at' => $refreshExpiresAt,
                'dangnhaplancuoi' => now()
            ]);

        $maBenhNhan = DB::table('benhnhan')
            ->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->orderByDesc('la_mac_dinh')
            ->orderBy('MaBenhNhan')
            ->value('MaBenhNhan');

        // Nếu là bác sĩ thì join bảng bacsi để lấy chuyên khoa (vd: "Khoa Xét nghiệm")
        $bacSiInfo = null;
        if (strtolower((string) $taikhoan->VaiTro) === 'bacsi') {
            $bacSiInfo = DB::table('bacsi')
                ->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)
                ->select('MaBacSi', 'ChuyenKhoa', 'ho', 'ten')
                ->first();
        }

        return response()->json([
            'success' => true,
            'message' => 'Đăng nhập thành công',
            'data' => [
                'token' => $token,
                'refresh_token' => $refreshToken,
                'expires_in' => 3600,
                'user' => [
                    'MaTaiKhoan' => $taikhoan->MaTaiKhoan,
                    'MaBenhNhan' => $maBenhNhan,
                    'email' => $taikhoan->email,
                    'sdt' => $taikhoan->sdt,
                    'VaiTro' => $taikhoan->VaiTro,
                    'avatar' => $taikhoan->avatar ?? "/uploads/avatars/avatar_{$taikhoan->MaTaiKhoan}.svg",
                    'cho_phep_chinh_sua' => (bool) ($taikhoan->cho_phep_chinh_sua ?? false),
                    // Bổ sung cho bác sĩ để Flutter nhận diện đúng tab "Công việc xét nghiệm của tôi"
                    'MaBacSi' => $bacSiInfo->MaBacSi ?? null,
                    'ChuyenKhoa' => $bacSiInfo->ChuyenKhoa ?? null,
                ]
            ]
        ], 200);
    }

    /**
     * Gửi mã OTP xác thực SĐT khi đăng ký (luồng bệnh viện lớn)
     */
    public function sendRegisterOtp(Request $request)
    {
        $request->validate([
            'sdt' => 'required|string|max:15',
        ]);

        $sdt = trim((string) $request->sdt);
        $normSdt = ltrim($sdt, '0');
        $cooldownKey = 'reg_otp_cooldown_' . $normSdt;
        $hourlyKey = 'reg_otp_hourly_' . $normSdt;

        if (Cache::has($cooldownKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng chờ 60 giây trước khi yêu cầu gửi lại mã OTP',
            ], 429);
        }

        $hourlyCount = (int) Cache::get($hourlyKey, 0);
        if ($hourlyCount >= 5) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn đã yêu cầu quá nhiều mã OTP. Vui lòng thử lại sau 1 giờ.',
            ], 429);
        }

        $sdtVariants = array_values(array_unique(array_filter([
            $sdt,
            $normSdt,
            str_starts_with($sdt, '0') ? $sdt : '0' . $sdt,
        ])));

        Cache::put($cooldownKey, 1, now()->addSeconds(60));
        Cache::put($hourlyKey, $hourlyCount + 1, now()->addHour());

        // Trả thông báo chung tránh tiết lộ SĐT đã đăng ký hay chưa
        if (DB::table('taikhoan')->whereIn('sdt', $sdtVariants)->exists()) {
            return response()->json([
                'success' => true,
                'message' => 'Nếu số điện thoại hợp lệ và chưa đăng ký, mã OTP đã được gửi.',
                'data' => ['expires_in' => 300],
            ]);
        }

        $otp = (string) random_int(100000, 999999);
        $delivery = (new \App\Services\OtpDeliveryService())->sendSmsOtp($sdt, $otp, 300);
        if (empty($delivery['sent'])) {
            Cache::forget($cooldownKey);
            return response()->json([
                'success' => false,
                'message' => $delivery['message'] ?? 'Không thể gửi mã OTP lúc này.',
            ], 503);
        }

        $key = 'reg_otp_' . $normSdt;
        Cache::put($key, $otp, now()->addMinutes(5));
        Cache::forget('reg_otp_attempts_' . $normSdt);

        $payload = [
            'expires_in' => 300,
        ];
        if (app()->environment('local', 'testing')) {
            $payload['otp_preview'] = $otp;
        }

        return response()->json([
            'success' => true,
            'message' => 'Nếu số điện thoại hợp lệ và chưa đăng ký, mã OTP đã được gửi.',
            'data' => $payload,
        ]);
    }

    /**
     * Đăng ký tài khoản mới
     */
    public function register(Request $request)
    {
        $request->validate([
            'sdt' => 'required|string|max:15',
            'email' => 'required|email',
            'MatKhau' => 'required|min:6',
            'otp' => 'required|string|size:6',
            'cccd' => 'required|string|min:9|max:20',
            'ho' => 'nullable|string|max:50',
            'ten' => 'nullable|string|max:50',
            'ngaysinh' => 'nullable|date',
            'gioitinh' => 'nullable|string|max:10',
            'diachi' => 'nullable|string|max:255',
            'BHYT' => 'nullable|string|max:30',
            'nhom_mau' => 'nullable|string|max:10',
            'tien_su_di_ung' => 'nullable|string|max:255',
            'tien_su_benh' => 'nullable|string|max:255',
            'nguoi_lien_he_khan' => 'nullable|string|max:100',
            'sdt_khan_cap' => 'nullable|string|max:15',
            'avatar_file' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'avatar' => 'nullable|string|max:255',
        ]);

        $sdt = trim((string) $request->sdt);
        $normSdt = ltrim($sdt, '0');
        $otpKey = 'reg_otp_' . $normSdt;
        $attemptsKey = 'reg_otp_attempts_' . $normSdt;
        $cachedOtp = Cache::get($otpKey);

        if (!$cachedOtp || !hash_equals((string) $cachedOtp, trim((string) $request->otp))) {
            if ($cachedOtp) {
                $attempts = (int) Cache::get($attemptsKey, 0) + 1;
                if ($attempts >= 5) {
                    Cache::forget($otpKey);
                    Cache::forget($attemptsKey);
                    return response()->json([
                        'success' => false,
                        'message' => 'Bạn đã nhập sai mã OTP quá 5 lần. Mã OTP hiện tại đã bị hủy, vui lòng yêu cầu mã mới.',
                    ], 429);
                }
                Cache::put($attemptsKey, $attempts, now()->addMinutes(5));
            }
            return response()->json([
                'success' => false,
                'message' => 'Mã OTP không đúng hoặc đã hết hạn',
            ], 422);
        }
        Cache::forget($otpKey);
        Cache::forget($attemptsKey);
        $sdtVariants = array_values(array_unique(array_filter([
            $sdt,
            ltrim($sdt, '0'),
            str_starts_with($sdt, '0') ? $sdt : '0' . $sdt,
        ])));

        // Kiểm tra số điện thoại đã tồn tại
        $existingSdt = DB::table('taikhoan')
            ->whereIn('sdt', $sdtVariants)
            ->exists();

        if ($existingSdt) {
            return response()->json([
                'success' => false,
                'message' => 'Số điện thoại đã được sử dụng'
            ], 422);
        }

        // Kiểm tra email đã tồn tại
        $existingEmail = DB::table('taikhoan')
            ->where('email', $request->email)
            ->exists();

        if ($existingEmail) {
            return response()->json([
                'success' => false,
                'message' => 'Email đã được sử dụng'
            ], 422);
        }

        $cccd = trim((string) $request->cccd);
        $existingByCccd = DB::table('benhnhan')
            ->where('cccd', $cccd)
            ->whereNull('deleted_at')
            ->first();

        if ($existingByCccd && !empty($existingByCccd->MaTaiKhoan)) {
            return response()->json([
                'success' => false,
                'message' => 'Số CCCD này đã được đăng ký với một tài khoản khác',
            ], 422);
        }

        // Tạo token
        $token = bin2hex(random_bytes(32));
        $refreshToken = bin2hex(random_bytes(32));
        $tokenExpiresAt = now()->addMinutes(60);
        $refreshExpiresAt = now()->addDays(30);

        // Thêm tài khoản mới với vai trò mặc định là BenhNhan
        $result = DB::transaction(function () use ($request, $sdt, $cccd, $existingByCccd, $token, $refreshToken, $tokenExpiresAt, $refreshExpiresAt) {
            $maTaiKhoan = DB::table('taikhoan')->insertGetId([
                'sdt' => $sdt,
                'email' => $request->email,
                'MatKhau' => Hash::make($request->MatKhau),
                'VaiTro' => 'BenhNhan', // Mặc định là Bệnh Nhân
                'AccessToken' => $token,
                'token_expires_at' => $tokenExpiresAt,
                'refresh_token' => $refreshToken,
                'refresh_token_expires_at' => $refreshExpiresAt,
                'trangthaihoatdong' => 'active',
                'ngaytao' => now(),
            ]);

            $daCoSoKham = false;
            if ($existingByCccd) {
                // BN-01: Xác thực yếu tố phụ (ngày sinh hoặc SĐT liên hệ) trước khi gán hồ sơ vãng lai theo CCCD
                $existingDob = !empty($existingByCccd->ngaysinh) ? substr((string) $existingByCccd->ngaysinh, 0, 10) : null;
                $reqDob = $request->filled('ngaysinh') ? substr((string) $request->input('ngaysinh'), 0, 10) : null;
                $existingSdtNorm = !empty($existingByCccd->sdt_lien_he) ? ltrim(trim((string) $existingByCccd->sdt_lien_he), '0') : null;
                $reqSdtNorm = ltrim($sdt, '0');

                $dobMatches = $existingDob && $reqDob && $existingDob === $reqDob;
                $sdtMatches = $existingSdtNorm && $reqSdtNorm && $existingSdtNorm === $reqSdtNorm;

                if (($existingDob || $existingSdtNorm) && !$dobMatches && !$sdtMatches) {
                    throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json([
                        'success' => false,
                        'message' => 'Thông tin ngày sinh hoặc SĐT không khớp với hồ sơ CCCD đã tồn tại',
                    ], 422));
                }

                $maBenhNhan = (int) $existingByCccd->MaBenhNhan;
                $bnUpdates = [
                    'MaTaiKhoan' => $maTaiKhoan,
                    'la_mac_dinh' => 1,
                    'sdt_lien_he' => $sdt,
                ];
                if (empty($existingByCccd->ho) && $request->filled('ho')) {
                    $bnUpdates['ho'] = trim((string) $request->input('ho'));
                }
                if (empty($existingByCccd->ten) && $request->filled('ten')) {
                    $bnUpdates['ten'] = trim((string) $request->input('ten'));
                }
                DB::table('benhnhan')->where('MaBenhNhan', $maBenhNhan)->update($bnUpdates);

                $existingBook = DB::table('so_kham_benh')->where('MaBenhNhan', $maBenhNhan)->first();
                if ($existingBook) {
                    $daCoSoKham = true;
                    $maSoKham = $existingBook->ma_so_kham;
                } else {
                    $maSoKham = 'SKB-' . str_pad((string) $maBenhNhan, 6, '0', STR_PAD_LEFT);
                    DB::table('so_kham_benh')->insert([
                        'MaBenhNhan' => $maBenhNhan,
                        'ma_so_kham' => $maSoKham,
                        'ngay_cap' => now()->toDateString(),
                        'nhom_mau' => $request->input('nhom_mau') ?: null,
                        'tien_su_di_ung' => $request->input('tien_su_di_ung') ?: 'Không',
                        'tien_su_benh' => $request->input('tien_su_benh') ?: 'Không ghi nhận',
                        'nguoi_lien_he_khan' => $request->input('nguoi_lien_he_khan') ?: null,
                        'sdt_khan_cap' => $request->input('sdt_khan_cap') ?: null,
                        'trang_thai' => 'hoat_dong',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            } else {
                $maBenhNhan = DB::table('benhnhan')->insertGetId([
                    'MaTaiKhoan' => $maTaiKhoan,
                    'ho' => trim((string) $request->input('ho', '')),
                    'ten' => trim((string) $request->input('ten', '')) ?: $sdt,
                    'ngaysinh' => $request->input('ngaysinh') ?: null,
                    'gioitinh' => $request->input('gioitinh') ?: null,
                    'cccd' => $cccd,
                    'sdt_lien_he' => $sdt,
                    'diachi' => $request->input('diachi') ?: null,
                    'BHYT' => $request->input('BHYT') ?: null,
                ]);

                $maSoKham = 'SKB-' . str_pad((string) $maBenhNhan, 6, '0', STR_PAD_LEFT);
                DB::table('so_kham_benh')->insert([
                    'MaBenhNhan' => $maBenhNhan,
                    'ma_so_kham' => $maSoKham,
                    'ngay_cap' => now()->toDateString(),
                    'nhom_mau' => $request->input('nhom_mau') ?: null,
                    'tien_su_di_ung' => $request->input('tien_su_di_ung') ?: 'Không',
                    'tien_su_benh' => $request->input('tien_su_benh') ?: 'Không ghi nhận',
                    'nguoi_lien_he_khan' => $request->input('nguoi_lien_he_khan') ?: null,
                    'sdt_khan_cap' => $request->input('sdt_khan_cap') ?: null,
                    'trang_thai' => 'hoat_dong',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return [
                'maTaiKhoan' => $maTaiKhoan,
                'maBenhNhan' => $maBenhNhan,
                'maSoKham' => $maSoKham,
                'daCoSoKham' => $daCoSoKham,
            ];
        });

        $MaTaiKhoan = $result['maTaiKhoan'];
        $maBenhNhan = $result['maBenhNhan'];
        $maSoKham = $result['maSoKham'];
        $daCoSoKham = $result['daCoSoKham'];

        $avatarDir = public_path('uploads/avatars');
        if (!is_dir($avatarDir)) {
            mkdir($avatarDir, 0777, true);
        }
        $avatarUrl = null;
        if ($request->hasFile('avatar_file')) {
            $file = $request->file('avatar_file');
            $filename = 'avatar_' . $MaTaiKhoan . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($avatarDir, $filename);
            $avatarUrl = '/uploads/avatars/' . $filename;
        } elseif ($request->filled('avatar')) {
            $avatarUrl = trim((string) $request->input('avatar'));
        } else {
            $svgFile = "avatar_{$MaTaiKhoan}.svg";
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128"><rect width="128" height="128" rx="64" fill="#475569"/><circle cx="64" cy="46" r="20" fill="rgba(255,255,255,0.92)"/><path d="M28 108c0-20 16-32 36-32s36 12 36 32" fill="rgba(255,255,255,0.92)"/><text x="64" y="51" text-anchor="middle" font-family="Arial,sans-serif" font-size="14" font-weight="bold" fill="#475569">BN</text></svg>';
            file_put_contents($avatarDir . '/' . $svgFile, $svg);
            $avatarUrl = '/uploads/avatars/' . $svgFile;
        }
        DB::table('taikhoan')->where('MaTaiKhoan', $MaTaiKhoan)->update(['avatar' => $avatarUrl]);

        $hoTen = trim(trim((string) $request->input('ho', '')) . ' ' . (trim((string) $request->input('ten', '')) ?: $request->sdt));

        return response()->json([
            'success' => true,
            'message' => $daCoSoKham ? 'Đăng ký thành công & đã đồng bộ sổ khám bệnh theo CCCD' : 'Đăng ký thành công & đã cấp sổ khám bệnh mới',
            'data' => [
                'token' => $token,
                'refresh_token' => $refreshToken,
                'expires_in' => 3600,
                'user' => [
                    'MaTaiKhoan' => $MaTaiKhoan,
                    'MaBenhNhan' => $maBenhNhan,
                    'ma_so_kham' => $maSoKham,
                    'da_dong_bo_so_cu' => $daCoSoKham,
                    'cccd' => $cccd,
                    'ho' => trim((string) $request->input('ho', '')),
                    'ten' => trim((string) $request->input('ten', '')) ?: $request->sdt,
                    'HoTen' => $hoTen,
                    'sdt' => $request->sdt,
                    'email' => $request->email,
                    'VaiTro' => 'BenhNhan',
                    'avatar' => $avatarUrl,
                ]
            ]
        ], 201);
    }

    /**
     * Đăng xuất
     */
    public function logout(Request $request)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Token không hợp lệ'
            ], 401);
        }

        // Xóa token và thu hồi refresh token (MediCore 17.7)
        DB::table('taikhoan')
            ->where('AccessToken', $token)
            ->update([
                'AccessToken' => null,
                'token_expires_at' => null,
                'refresh_token' => null,
                'refresh_token_expires_at' => null,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Đăng xuất thành công'
        ], 200);
    }

    /**
     * Làm mới AccessToken bằng refresh_token (MediCore 17.7)
     */
    public function refreshToken(Request $request)
    {
        $request->validate([
            'refresh_token' => 'required|string',
        ]);

        $account = DB::table('taikhoan')
            ->where('refresh_token', $request->refresh_token)
            ->first();

        if (!$account) {
            return response()->json([
                'success' => false,
                'message' => 'Refresh token không hợp lệ',
            ], 401);
        }

        if ($account->trangthaihoatdong !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản đã bị khóa',
            ], 403);
        }

        if (!empty($account->refresh_token_expires_at) && now()->greaterThan($account->refresh_token_expires_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Refresh token đã hết hạn, vui lòng đăng nhập lại',
            ], 401);
        }

        $newToken = bin2hex(random_bytes(32));
        $newExpiresAt = now()->addMinutes(60);

        DB::table('taikhoan')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->update([
                'AccessToken' => $newToken,
                'token_expires_at' => $newExpiresAt,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Làm mới token thành công',
            'data' => [
                'token' => $newToken,
                'expires_in' => 3600,
            ],
        ], 200);
    }

    /**
     * Gửi OTP đặt lại mật khẩu qua email
     */
    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        $emailNorm = strtolower(trim((string) $request->email));
        $cooldownKey = 'reset_otp_cooldown_' . sha1($emailNorm);
        $hourlyKey = 'reset_otp_hourly_' . sha1($emailNorm);

        if (Cache::has($cooldownKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng chờ 60 giây trước khi yêu cầu gửi lại mã xác nhận.',
            ], 429);
        }

        $hourlyCount = (int) Cache::get($hourlyKey, 0);
        if ($hourlyCount >= 5) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn đã yêu cầu quá nhiều mã xác nhận. Vui lòng thử lại sau 1 giờ.',
            ], 429);
        }

        Cache::put($cooldownKey, 1, now()->addSeconds(60));
        Cache::put($hourlyKey, $hourlyCount + 1, now()->addHour());

        $taikhoan = DB::table('taikhoan')->where('email', $request->email)->first();

        if (!$taikhoan) {
            // Thông báo chung tránh tiết lộ email đã đăng ký hay chưa
            return response()->json([
                'success' => true,
                'message' => 'Nếu email tồn tại trong hệ thống, mã xác nhận đã được gửi.',
            ], 200);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(10);

        DB::table('taikhoan')
            ->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)
            ->update([
                'otp_reset_code' => $otp,
                'otp_reset_expires_at' => $expiresAt,
            ]);
        Cache::forget('reset_otp_attempts_' . sha1($emailNorm));

        try {
            Mail::to($request->email)->send(new OtpResetPasswordMail($otp));
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể gửi email xác nhận lúc này. Vui lòng thử lại sau.',
            ], 503);
        }

        return response()->json([
            'success' => true,
            'message' => 'Nếu email tồn tại trong hệ thống, mã xác nhận đã được gửi.',
        ]);
    }

    /**
     * Xác nhận OTP và cập nhật mật khẩu mới
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'otp'      => 'required|string|size:6',
            'password' => 'required|string|min:6',
        ]);

        $taikhoan = DB::table('taikhoan')->where('email', $request->email)->first();

        $emailKey = 'reset_otp_attempts_' . sha1(strtolower(trim((string) $request->email)));

        if (!$taikhoan) {
            return response()->json([
                'success' => false,
                'message' => 'Mã xác nhận không đúng hoặc đã hết hạn',
            ], 422);
        }

        if (empty($taikhoan->otp_reset_code) || !hash_equals((string) $taikhoan->otp_reset_code, (string) $request->otp)) {
            if (!empty($taikhoan->otp_reset_code)) {
                $attempts = (int) Cache::get($emailKey, 0) + 1;
                if ($attempts >= 5) {
                    DB::table('taikhoan')->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)->update([
                        'otp_reset_code' => null,
                        'otp_reset_expires_at' => null,
                    ]);
                    Cache::forget($emailKey);
                    return response()->json([
                        'success' => false,
                        'message' => 'Bạn đã nhập sai mã xác nhận quá 5 lần. Mã đã bị hủy, vui lòng yêu cầu mã mới.',
                    ], 429);
                }
                Cache::put($emailKey, $attempts, now()->addMinutes(10));
            }
            return response()->json([
                'success' => false,
                'message' => 'Mã xác nhận không đúng hoặc đã hết hạn',
            ], 422);
        }

        if (!$taikhoan->otp_reset_expires_at || now()->isAfter($taikhoan->otp_reset_expires_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Mã xác nhận đã hết hạn, vui lòng yêu cầu mã mới',
            ], 422);
        }

        Cache::forget($emailKey);

        DB::table('taikhoan')
            ->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)
            ->update([
                'MatKhau'              => Hash::make($request->password),
                'otp_reset_code'       => null,
                'otp_reset_expires_at' => null,
                'AccessToken'          => null,
                'token_expires_at'     => null,
                'refresh_token'        => null,
                'refresh_token_expires_at' => null,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập với mật khẩu mới.',
        ]);
    }

    /**
     * Lấy thông tin user hiện tại
     */
    public function me(Request $request)
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'success' => false,
                'message' => 'Token không hợp lệ'
            ], 401);
        }

        $taikhoan = DB::table('taikhoan')
            ->where('AccessToken', $token)
            ->first();

        if (!$taikhoan) {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản không tồn tại'
            ], 404);
        }

        $maBenhNhan = DB::table('benhnhan')
            ->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->orderByDesc('la_mac_dinh')
            ->orderBy('MaBenhNhan')
            ->value('MaBenhNhan');

        // Nếu là bác sĩ thì join bảng bacsi để lấy chuyên khoa (vd: "Khoa Xét nghiệm")
        $bacSiInfo = null;
        if (strtolower((string) $taikhoan->VaiTro) === 'bacsi') {
            $bacSiInfo = DB::table('bacsi')
                ->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)
                ->select('MaBacSi', 'ChuyenKhoa', 'ho', 'ten')
                ->first();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'MaTaiKhoan' => $taikhoan->MaTaiKhoan,
                'MaBenhNhan' => $maBenhNhan,
                'email' => $taikhoan->email,
                'sdt' => $taikhoan->sdt,
                'VaiTro' => $taikhoan->VaiTro,
                'trangthaihoatdong' => $taikhoan->trangthaihoatdong,
                'MaBacSi' => $bacSiInfo->MaBacSi ?? null,
                'ChuyenKhoa' => $bacSiInfo->ChuyenKhoa ?? null,
            ]
        ], 200);
    }
}