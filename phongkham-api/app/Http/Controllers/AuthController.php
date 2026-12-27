<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\OtpResetPasswordMail;
use App\Services\TokenSecurityService;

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
        $normPhone = ltrim($sdt, '0') ?: $sdt;
        $lockKey = 'login_lock_' . sha1($normPhone);
        $failKey = 'login_fail_' . sha1($normPhone);

        if (Cache::has($lockKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản tạm thời bị khóa 5 phút do nhập sai mật khẩu quá nhiều lần.',
            ], 429);
        }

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

        // Kiểm tra mật khẩu (hỗ trợ cả plain text và hash; tự động nâng cấp sang bcrypt nếu đang plain text)
        $passwordMatch = false;
        $needsRehash = false;

        if (strlen($taikhoan->MatKhau) === 60 && str_starts_with($taikhoan->MatKhau, '$2y$')) {
            $passwordMatch = Hash::check($request->MatKhau, $taikhoan->MatKhau);
        } else {
            $passwordMatch = hash_equals((string) $taikhoan->MatKhau, (string) $request->MatKhau);
            $needsRehash = $passwordMatch;
        }

        if (!$passwordMatch) {
            $fails = (int) Cache::get($failKey, 0) + 1;
            if ($fails >= 5) {
                Cache::put($lockKey, 1, now()->addMinutes(5));
                Cache::forget($failKey);
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn đã nhập sai mật khẩu quá 5 lần. Vui lòng thử lại sau 5 phút.',
                ], 429);
            }
            Cache::put($failKey, $fails, now()->addMinutes(10));

            return response()->json([
                'success' => false,
                'message' => 'Số điện thoại hoặc mật khẩu không đúng'
            ], 401);
        }

        Cache::forget($failKey);
        Cache::forget($lockKey);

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

        $loginUpdate = [
            'AccessToken' => TokenSecurityService::hash($token),
            'token_expires_at' => $tokenExpiresAt,
            'refresh_token' => TokenSecurityService::hash($refreshToken),
            'refresh_token_expires_at' => $refreshExpiresAt,
            'dangnhaplancuoi' => now()
        ];
        if ($needsRehash) {
            $loginUpdate['MatKhau'] = Hash::make($request->MatKhau);
        }

        DB::table('taikhoan')
            ->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)
            ->update($loginUpdate);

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
     * Gửi mã OTP xác thực đăng ký (hỗ trợ cả Gmail/Email SMTP miễn phí & SMS).
     */
    public function sendRegisterOtp(Request $request)
    {
        $channel = strtolower(trim((string) $request->input('channel', '')));
        $rawEmail = strtolower(trim((string) $request->input('email', '')));
        $rawSdt = preg_replace('/[^0-9]/', '', trim((string) $request->input('sdt', ''))) ?? '';

        if (!in_array($channel, ['email', 'sms'], true)) {
            $channel = ($rawEmail !== '' && filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) ? 'email' : 'sms';
        }

        if ($channel === 'email') {
            if ($rawEmail === '' || filter_var($rawEmail, FILTER_VALIDATE_EMAIL) === false) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vui lòng nhập địa chỉ Gmail/Email hợp lệ để nhận mã OTP.',
                ], 422);
            }
            if (DB::table('taikhoan')->whereRaw('LOWER(email) = ?', [$rawEmail])->exists()) {
                return response()->json([
                    'success' => false,
                    'code' => 'EMAIL_EXISTS',
                    'message' => 'Gmail/Email này đã được đăng ký tài khoản. Vui lòng đăng nhập hoặc dùng Quên mật khẩu.',
                ], 422);
            }

            $keyHash = sha1($rawEmail);
            $cooldownKey = 'reg_otp_email_cooldown_' . $keyHash;
            $hourlyKey = 'reg_otp_email_hourly_' . $keyHash;

            if (Cache::has($cooldownKey)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vui lòng chờ 60 giây trước khi yêu cầu gửi lại mã OTP.',
                ], 429);
            }

            $hourlyCount = (int) Cache::get($hourlyKey, 0);
            if ($hourlyCount >= 8) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn đã yêu cầu quá nhiều mã OTP. Vui lòng thử lại sau 1 giờ.',
                ], 429);
            }

            $otp = (string) random_int(100000, 999999);
            $mailRes = \App\Services\OtpMailService::sendOtp(
                $rawEmail,
                $otp,
                'Mã OTP đăng ký tài khoản MediCore',
                'đăng ký tài khoản',
                new \App\Mail\OtpRegisterMail($otp)
            );
            if (empty($mailRes['sent'])) {
                return response()->json([
                    'success' => false,
                    'message' => $mailRes['error'] ?? 'Không thể gửi mã OTP qua Gmail lúc này. Vui lòng thử lại sau.',
                ], 503);
            }

            Cache::put($cooldownKey, 1, now()->addSeconds(60));
            Cache::put($hourlyKey, $hourlyCount + 1, now()->addHour());
            Cache::put('reg_otp_email_' . $keyHash, $otp, now()->addMinutes(5));
            Cache::forget('reg_otp_email_attempts_' . $keyHash);

            if (strlen($rawSdt) >= 9 && strlen($rawSdt) <= 11) {
                $normSdt = ltrim($rawSdt, '0');
                Cache::put('reg_otp_' . $normSdt, $otp, now()->addMinutes(5));
                Cache::forget('reg_otp_attempts_' . $normSdt);
            }

            $mailer = strtolower((string) config('mail.default', 'log'));
            $payload = [
                'expires_in' => 300,
                'cooldown' => 60,
                'channel' => 'email',
                'delivery_channel' => $mailer === 'log' ? 'email_log' : 'gmail_smtp',
            ];
            if ($mailer === 'log' && app()->environment('local', 'testing')) {
                $payload['otp_preview'] = $otp;
            }

            return response()->json([
                'success' => true,
                'message' => 'Đã gửi mã OTP 6 số tới hộp thư Gmail/Email của bạn. Vui lòng kiểm tra hộp thư (kể cả mục Spam).',
                'data' => $payload,
            ]);
        }

        // Kênh SMS
        $sdt = $rawSdt;
        if (strlen($sdt) < 9 || strlen($sdt) > 11) {
            return response()->json([
                'success' => false,
                'message' => 'Số điện thoại không hợp lệ (cần 9–11 chữ số).',
            ], 422);
        }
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
        if ($hourlyCount >= 8) {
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

        if (DB::table('taikhoan')->whereIn('sdt', $sdtVariants)->exists()) {
            return response()->json([
                'success' => false,
                'code' => 'PHONE_EXISTS',
                'message' => 'Số điện thoại này đã được đăng ký tài khoản. Vui lòng đăng nhập hoặc dùng Quên mật khẩu.',
            ], 422);
        }

        $otp = (string) random_int(100000, 999999);
        $delivery = (new \App\Services\OtpDeliveryService())->sendSmsOtp($sdt, $otp, 300);
        if (empty($delivery['sent'])) {
            return response()->json([
                'success' => false,
                'message' => $delivery['message'] ?? 'Không thể gửi mã OTP lúc này.',
            ], 503);
        }

        Cache::put($cooldownKey, 1, now()->addSeconds(60));
        Cache::put($hourlyKey, $hourlyCount + 1, now()->addHour());

        $key = 'reg_otp_' . $normSdt;
        Cache::put($key, $otp, now()->addMinutes(5));
        Cache::forget('reg_otp_attempts_' . $normSdt);

        $isLocalPreview = ($delivery['driver'] ?? '') === 'local_testing';
        $payload = [
            'expires_in' => 300,
            'cooldown' => 60,
            'channel' => 'sms',
            'delivery_channel' => $delivery['driver'] ?? 'local_testing',
        ];
        if ($isLocalPreview) {
            $payload['otp_preview'] = $otp;
        }

        return response()->json([
            'success' => true,
            'message' => $isLocalPreview
                ? 'Đã tạo mã OTP xác thực (chế độ thử nghiệm nội bộ).'
                : 'Đã gửi mã OTP qua tin nhắn SMS đến số điện thoại của bạn.',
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
            'otp' => 'nullable|string|size:6',
            'firebase_id_token' => 'nullable|string|max:4096',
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

        $sdt = preg_replace('/[^0-9]/', '', trim((string) $request->sdt)) ?? '';
        $normSdt = ltrim($sdt, '0');
        $emailLower = strtolower(trim((string) $request->email));
        $emailHash = sha1($emailLower);

        $otpKeyPhone = 'reg_otp_' . $normSdt;
        $attemptsKeyPhone = 'reg_otp_attempts_' . $normSdt;
        $otpKeyEmail = 'reg_otp_email_' . $emailHash;
        $attemptsKeyEmail = 'reg_otp_email_attempts_' . $emailHash;

        // Xác thực trực tiếp qua Firebase Phone Auth ID Token (nếu client gửi lên)
        $matchedFirebasePhone = false;
        $firebaseIdToken = trim((string) $request->input('firebase_id_token', ''));
        if ($firebaseIdToken !== '') {
            $fbKey = trim((string) config('services.firebase.web_api_key', ''));
            if ($fbKey !== '') {
                try {
                    $fbResp = \Illuminate\Support\Facades\Http::timeout(12)->post(
                        "https://identitytoolkit.googleapis.com/v1/accounts:lookup?key={$fbKey}",
                        ['idToken' => $firebaseIdToken]
                    );
                    if ($fbResp->successful()) {
                        $fbPhone = (string) ($fbResp->json('users.0.phoneNumber') ?? '');
                        $fbDigits = preg_replace('/[^0-9]/', '', $fbPhone) ?? '';
                        if (str_starts_with($fbDigits, '84') && strlen($fbDigits) >= 10) {
                            $fbDigits = substr($fbDigits, 2);
                        }
                        $fbNorm = ltrim($fbDigits, '0');
                        if ($fbNorm !== '' && hash_equals($normSdt, $fbNorm)) {
                            $matchedFirebasePhone = true;
                        }
                    }
                } catch (\Throwable $e) {
                    // Fallback về kiểm tra OTP cache bên dưới
                }
            }
        }

        $cachedOtpPhone = Cache::get($otpKeyPhone);
        $cachedOtpEmail = Cache::get($otpKeyEmail);
        $submittedOtp = trim((string) ($request->otp ?? ''));

        $matchedPhone = $submittedOtp !== '' && $cachedOtpPhone && hash_equals((string) $cachedOtpPhone, $submittedOtp);
        $matchedEmail = $submittedOtp !== '' && $cachedOtpEmail && hash_equals((string) $cachedOtpEmail, $submittedOtp);

        if (!$matchedFirebasePhone && !$matchedPhone && !$matchedEmail) {
            $activeOtpKey = $cachedOtpEmail ? $otpKeyEmail : ($cachedOtpPhone ? $otpKeyPhone : null);
            $activeAttKey = $cachedOtpEmail ? $attemptsKeyEmail : $attemptsKeyPhone;
            if ($activeOtpKey) {
                $attempts = (int) Cache::get($activeAttKey, 0) + 1;
                if ($attempts >= 5) {
                    Cache::forget($otpKeyPhone);
                    Cache::forget($attemptsKeyPhone);
                    Cache::forget($otpKeyEmail);
                    Cache::forget($attemptsKeyEmail);
                    return response()->json([
                        'success' => false,
                        'message' => 'Bạn đã nhập sai mã OTP quá 5 lần. Mã OTP hiện tại đã bị hủy, vui lòng yêu cầu mã mới.',
                    ], 429);
                }
                Cache::put($activeAttKey, $attempts, now()->addMinutes(5));
            }
            return response()->json([
                'success' => false,
                'message' => 'Mã OTP không đúng hoặc đã hết hạn',
            ], 422);
        }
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
                'AccessToken' => TokenSecurityService::hash($token),
                'token_expires_at' => $tokenExpiresAt,
                'refresh_token' => TokenSecurityService::hash($refreshToken),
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

        // Chỉ hủy OTP sau khi tạo tài khoản thành công để người dùng sửa lỗi Email/CCCD không bị mất OTP
        Cache::forget($otpKeyPhone);
        Cache::forget($attemptsKeyPhone);
        Cache::forget($otpKeyEmail);
        Cache::forget($attemptsKeyEmail);

        $MaTaiKhoan = $result['maTaiKhoan'];
        $maBenhNhan = $result['maBenhNhan'];
        $maSoKham = $result['maSoKham'];
        $daCoSoKham = $result['daCoSoKham'];

        $avatarUrl = null;
        try {
            if ($request->hasFile('avatar_file')) {
                $avatarUrl = \App\Services\SecureImageService::storeUploadedFile(
                    $request->file('avatar_file'),
                    'avatars',
                    'avatar_' . $MaTaiKhoan
                );
            } elseif ($request->filled('avatar')) {
                $avatarUrl = trim((string) $request->input('avatar'));
            } else {
                $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 128 128"><rect width="128" height="128" rx="64" fill="#475569"/><circle cx="64" cy="46" r="20" fill="rgba(255,255,255,0.92)"/><path d="M28 108c0-20 16-32 36-32s36 12 36 32" fill="rgba(255,255,255,0.92)"/><text x="64" y="51" text-anchor="middle" font-family="Arial,sans-serif" font-size="14" font-weight="bold" fill="#475569">BN</text></svg>';
                $avatarUrl = \App\Services\SecureImageService::storeRawSvg($svg, 'avatars', 'avatar_' . $MaTaiKhoan);
            }
            if ($avatarUrl) {
                DB::table('taikhoan')->where('MaTaiKhoan', $MaTaiKhoan)->update(['avatar' => $avatarUrl]);
            }
        } catch (\Throwable $e) {
            // Không làm lỗi luồng đăng ký nếu ghi ảnh đại diện gặp sự cố
        }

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
        $account = TokenSecurityService::findAccountByAccessToken($token);
        if ($account) {
            DB::table('taikhoan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan)
                ->update([
                    'AccessToken' => null,
                    'token_expires_at' => null,
                    'refresh_token' => null,
                    'refresh_token_expires_at' => null,
                ]);
        }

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

        $account = TokenSecurityService::findAccountByRefreshToken($request->refresh_token);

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
                'AccessToken' => TokenSecurityService::hash($newToken),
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
     * Tìm tài khoản theo số điện thoại hoặc email (dùng cho quên/đặt lại mật khẩu).
     */
    private function findAccountByIdentifier(string $raw): array
    {
        $clean = trim($raw);
        $isEmail = filter_var($clean, FILTER_VALIDATE_EMAIL) !== false;
        if ($isEmail) {
            $emailLower = strtolower($clean);
            $acc = DB::table('taikhoan')->whereRaw('LOWER(email) = ?', [$emailLower])->first();
            return ['type' => 'email', 'key' => sha1($emailLower), 'value' => $emailLower, 'account' => $acc];
        }

        $digits = preg_replace('/[^0-9]/', '', $clean) ?? '';
        $norm = ltrim($digits, '0');
        $variants = array_values(array_unique(array_filter([
            $digits,
            $norm,
            str_starts_with($digits, '0') ? $digits : '0' . $digits,
        ])));
        $acc = empty($variants) ? null : DB::table('taikhoan')->whereIn('sdt', $variants)->first();
        return ['type' => 'sms', 'key' => sha1('phone_' . $norm), 'value' => $digits, 'account' => $acc];
    }

    /**
     * Gửi OTP đặt lại mật khẩu qua Số điện thoại (SMS) hoặc Email/Gmail.
     */
    public function forgotPassword(Request $request)
    {
        $rawIdentifier = trim((string) ($request->input('identifier') ?? $request->input('sdt') ?? $request->input('email') ?? ''));
        if ($rawIdentifier === '') {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng nhập số điện thoại hoặc Gmail/Email đã đăng ký.',
            ], 422);
        }

        $lookup = $this->findAccountByIdentifier($rawIdentifier);
        $requestedChannel = strtolower(trim((string) $request->input('channel', '')));
        $channel = in_array($requestedChannel, ['sms', 'email'], true) ? $requestedChannel : $lookup['type'];

        if ($lookup['type'] === 'sms' && (strlen($lookup['value']) < 9 || strlen($lookup['value']) > 11)) {
            return response()->json([
                'success' => false,
                'message' => 'Số điện thoại không hợp lệ (cần 9–11 chữ số) hoặc Email không đúng định dạng.',
            ], 422);
        }

        $cooldownKey = 'reset_otp_cooldown_' . $lookup['key'];
        $hourlyKey = 'reset_otp_hourly_' . $lookup['key'];

        if (Cache::has($cooldownKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Vui lòng chờ 60 giây trước khi yêu cầu gửi lại mã xác nhận.',
            ], 429);
        }

        $hourlyCount = (int) Cache::get($hourlyKey, 0);
        if ($hourlyCount >= 8) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn đã yêu cầu quá nhiều mã xác nhận. Vui lòng thử lại sau 1 giờ.',
            ], 429);
        }

        $taikhoan = $lookup['account'];
        if (!$taikhoan) {
            return response()->json([
                'success' => false,
                'message' => $lookup['type'] === 'email'
                    ? 'Không tìm thấy tài khoản với Gmail/Email này.'
                    : 'Không tìm thấy tài khoản với số điện thoại này.',
            ], 404);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expiresAt = now()->addMinutes(10);

        $deliveryChannel = $channel;
        $otpPreview = null;

        if ($channel === 'sms') {
            $targetPhone = trim((string) ($taikhoan->sdt ?? ''));
            if ($targetPhone === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản này chưa có số điện thoại để nhận SMS OTP. Vui lòng chọn khôi phục qua Gmail/Email.',
                ], 422);
            }
            $delivery = (new \App\Services\OtpDeliveryService())->sendSmsOtp($targetPhone, $otp, 600);
            if (empty($delivery['sent'])) {
                return response()->json([
                    'success' => false,
                    'message' => $delivery['message'] ?? 'Không thể gửi tin nhắn SMS OTP lúc này.',
                ], 503);
            }
            $deliveryChannel = $delivery['driver'] ?? 'sms';
            if ($deliveryChannel === 'local_testing') {
                $otpPreview = $otp;
            }
        } else {
            $targetEmail = trim((string) ($taikhoan->email ?? ''));
            if ($targetEmail === '' || filter_var($targetEmail, FILTER_VALIDATE_EMAIL) === false) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản này chưa có Gmail/Email hợp lệ. Vui lòng chọn khôi phục qua Số điện thoại (SMS).',
                ], 422);
            }
            $mailRes = \App\Services\OtpMailService::sendOtp(
                $targetEmail,
                $otp,
                'Mã OTP đặt lại mật khẩu MediCore',
                'đặt lại mật khẩu',
                new OtpResetPasswordMail($otp)
            );
            if (empty($mailRes['sent'])) {
                return response()->json([
                    'success' => false,
                    'message' => $mailRes['error'] ?? 'Không thể gửi email xác nhận lúc này. Vui lòng thử lại hoặc dùng Số điện thoại (SMS).',
                ], 503);
            }
            $deliveryChannel = $mailRes['channel'] ?? 'email';
            if ($deliveryChannel === 'email_log' && app()->environment('local', 'testing')) {
                $otpPreview = $otp;
            }
        }

        DB::table('taikhoan')
            ->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)
            ->update([
                'otp_reset_code' => TokenSecurityService::hash($otp),
                'otp_reset_expires_at' => $expiresAt,
            ]);

        Cache::put($cooldownKey, 1, now()->addSeconds(60));
        Cache::put($hourlyKey, $hourlyCount + 1, now()->addHour());
        Cache::forget('reset_otp_attempts_' . $lookup['key']);
        Cache::forget('reset_otp_attempts_acc_' . $taikhoan->MaTaiKhoan);

        $data = [
            'channel' => $channel,
            'delivery_channel' => $deliveryChannel,
            'expires_in' => 600,
            'cooldown' => 60,
        ];
        if ($otpPreview !== null) {
            $data['otp_preview'] = $otpPreview;
        }

        return response()->json([
            'success' => true,
            'message' => $channel === 'sms'
                ? ($otpPreview !== null
                    ? 'Đã tạo mã OTP khôi phục (chế độ thử nghiệm).'
                    : 'Đã gửi mã OTP đặt lại mật khẩu qua tin nhắn SMS đến số điện thoại của bạn.')
                : 'Đã gửi mã OTP đặt lại mật khẩu đến Gmail/Email của bạn.',
            'data' => $data,
        ]);
    }

    /**
     * Xác nhận OTP (từ SĐT hoặc Gmail/Email) và cập nhật mật khẩu mới.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'otp'      => 'required|string|size:6',
            'password' => 'required|string|min:6',
        ]);

        $rawIdentifier = trim((string) ($request->input('identifier') ?? $request->input('sdt') ?? $request->input('email') ?? ''));
        if ($rawIdentifier === '') {
            return response()->json([
                'success' => false,
                'message' => 'Thiếu số điện thoại hoặc Gmail/Email cần khôi phục.',
            ], 422);
        }

        $lookup = $this->findAccountByIdentifier($rawIdentifier);
        $taikhoan = $lookup['account'];

        if (!$taikhoan) {
            return response()->json([
                'success' => false,
                'message' => 'Mã xác nhận không đúng hoặc đã hết hạn',
            ], 422);
        }

        $attemptKey = 'reset_otp_attempts_acc_' . $taikhoan->MaTaiKhoan;

        $otpValid = !empty($taikhoan->otp_reset_code) && (
            hash_equals((string) $taikhoan->otp_reset_code, TokenSecurityService::hash((string) $request->otp)) ||
            hash_equals((string) $taikhoan->otp_reset_code, (string) $request->otp)
        );
        if (!$otpValid) {
            if (!empty($taikhoan->otp_reset_code)) {
                $attempts = (int) Cache::get($attemptKey, 0) + 1;
                if ($attempts >= 5) {
                    DB::table('taikhoan')->where('MaTaiKhoan', $taikhoan->MaTaiKhoan)->update([
                        'otp_reset_code' => null,
                        'otp_reset_expires_at' => null,
                    ]);
                    Cache::forget($attemptKey);
                    return response()->json([
                        'success' => false,
                        'message' => 'Bạn đã nhập sai mã xác nhận quá 5 lần. Mã đã bị hủy, vui lòng yêu cầu mã mới.',
                    ], 429);
                }
                Cache::put($attemptKey, $attempts, now()->addMinutes(10));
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

        Cache::forget($attemptKey);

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

        $taikhoan = TokenSecurityService::findAccountByAccessToken($token);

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