<?php

namespace App\Http\Controllers\benhnhan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    private function currentAccount(Request $request)
    {
        $token = $request->bearerToken();
        if (!$token) return null;

        return \App\Services\TokenSecurityService::findAccountByAccessToken($token);
    }

    public function show(Request $request)
    {
        $account = $this->currentAccount($request);
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Token khong hop le'], 401);
        }

        $patient = DB::table('benhnhan as bn')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->where('bn.MaTaiKhoan', $account->MaTaiKhoan)
            ->whereNull('bn.deleted_at')
            ->whereNull('bn.ngay_go_lien_ket')
            ->select(
                'bn.*',
                'skb.ma_so_kham',
                'skb.nhom_mau',
                'skb.tien_su_di_ung',
                'skb.tien_su_benh',
                'skb.nguoi_lien_he_khan',
                'skb.sdt_khan_cap'
            )
            ->orderByDesc('bn.la_mac_dinh')
            ->orderBy('bn.MaBenhNhan')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'MaTaiKhoan' => $account->MaTaiKhoan,
                'sdt' => $account->sdt,
                'email' => $account->email,
                'VaiTro' => $account->VaiTro,
                'BenhNhan' => $patient ? [
                    'MaBenhNhan' => $patient->MaBenhNhan,
                    'ho' => $patient->ho,
                    'ten' => $patient->ten,
                    'ngaysinh' => $patient->ngaysinh,
                    'gioitinh' => $patient->gioitinh,
                    'cccd' => $patient->cccd,
                    'sdt_lien_he' => $patient->sdt_lien_he,
                    'diachi' => $patient->diachi,
                    'BHYT' => $patient->BHYT,
                    'ma_so_kham' => $patient->ma_so_kham,
                    'nhom_mau' => $patient->nhom_mau,
                    'tien_su_di_ung' => $patient->tien_su_di_ung,
                    'tien_su_benh' => $patient->tien_su_benh,
                    'nguoi_lien_he_khan' => $patient->nguoi_lien_he_khan,
                    'sdt_khan_cap' => $patient->sdt_khan_cap,
                ] : null
            ]
        ]);
    }

    public function update(Request $request)
    {
        $account = $this->currentAccount($request);
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Token khong hop le'], 401);
        }

        $validated = $request->validate([
            'ho' => 'required|string|max:50',
            'ten' => 'required|string|max:50',
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('taikhoan', 'email')->ignore($account->MaTaiKhoan, 'MaTaiKhoan')
            ],
            'ngaysinh' => 'nullable|date',
            'gioitinh' => 'nullable|string|max:10',
            'cccd' => 'nullable|string|max:20',
            'sdt_lien_he' => 'nullable|string|max:20',
            'diachi' => 'nullable|string|max:255',
            'BHYT' => 'nullable|string|max:50',
            'nhom_mau' => 'nullable|string|max:10',
            'tien_su_di_ung' => 'nullable|string|max:255',
            'nguoi_lien_he_khan' => 'nullable|string|max:100',
            'sdt_khan_cap' => 'nullable|string|max:15',
            'current_password' => 'required_with:new_password|nullable|string|min:6',
            'new_password' => 'nullable|string|min:6|confirmed',
        ]);

        $changingPassword = !empty($validated['current_password']) && !empty($validated['new_password']);
        if ($changingPassword) {
            // SUP-01B / SUP-04A: Dùng chung bộ đếm chống brute-force mật khẩu với /change-password
            $failKey = 'chg_pwd_fail_acc_' . $account->MaTaiKhoan;
            $lockKey = 'chg_pwd_lock_acc_' . $account->MaTaiKhoan;
            if (Cache::has($lockKey)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn đã nhập sai mật khẩu hiện tại quá nhiều lần. Vui lòng thử lại sau 15 phút.',
                ], 429);
            }

            if (!Hash::check($validated['current_password'], $account->MatKhau)) {
                $fails = (int) Cache::get($failKey, 0) + 1;
                if ($fails >= 5) {
                    Cache::put($lockKey, 1, now()->addMinutes(15));
                    Cache::forget($failKey);
                    return response()->json([
                        'success' => false,
                        'message' => 'Bạn đã nhập sai mật khẩu hiện tại quá nhiều lần. Vui lòng thử lại sau 15 phút.',
                    ], 429);
                }
                Cache::put($failKey, $fails, now()->addMinutes(15));
                return response()->json([
                    'success' => false,
                    'message' => 'Mật khẩu hiện tại không đúng',
                ], 422);
            }
            Cache::forget($failKey);
        }

        try {
            DB::transaction(function () use ($account, $validated, $changingPassword) {
                // Update TaiKhoan
                $updateData = ['email' => $validated['email']];

                if ($changingPassword) {
                    $updateData['MatKhau'] = Hash::make($validated['new_password']);
                    $updateData['AccessToken'] = null;
                    $updateData['token_expires_at'] = null;
                    $updateData['refresh_token'] = null;
                    $updateData['refresh_token_expires_at'] = null;
                }

                DB::table('taikhoan')
                    ->where('MaTaiKhoan', $account->MaTaiKhoan)
                    ->update($updateData);

                // Update BenhNhan (khóa thông tin định danh nếu đã có CCCD theo chuẩn bệnh viện)
                $existingBn = DB::table('benhnhan')
                    ->where('MaTaiKhoan', $account->MaTaiKhoan)
                    ->whereNull('deleted_at')
                    ->whereNull('ngay_go_lien_ket')
                    ->orderByDesc('la_mac_dinh')
                    ->orderBy('MaBenhNhan')
                    ->first();

                $hasVerifiedCccd = $existingBn && !empty(trim((string) ($existingBn->cccd ?? '')));

                $bnUpdate = [
                    'diachi' => $validated['diachi'] ?? null,
                    'BHYT' => $validated['BHYT'] ?? null,
                ];
                if (array_key_exists('sdt_lien_he', $validated)) {
                    $bnUpdate['sdt_lien_he'] = !empty(trim((string) ($validated['sdt_lien_he'] ?? '')))
                        ? trim((string) $validated['sdt_lien_he'])
                        : $existingBn?->sdt_lien_he;
                }

                if (!$hasVerifiedCccd) {
                    $newCccd = !empty(trim((string) ($validated['cccd'] ?? ''))) ? trim((string) $validated['cccd']) : null;
                    if ($newCccd) {
                        $dupCccd = DB::table('benhnhan')
                            ->where('cccd', $newCccd)
                            ->whereNull('deleted_at')
                            ->when($existingBn, fn ($q) => $q->where('MaBenhNhan', '!=', $existingBn->MaBenhNhan))
                            ->exists();
                        if ($dupCccd) {
                            throw new \Exception('Số CCCD này đã tồn tại trên hồ sơ bệnh nhân khác');
                        }
                    }
                    $bnUpdate['ho'] = $validated['ho'];
                    $bnUpdate['ten'] = $validated['ten'];
                    $bnUpdate['ngaysinh'] = $validated['ngaysinh'] ?? null;
                    $bnUpdate['gioitinh'] = $validated['gioitinh'] ?? null;
                    $bnUpdate['cccd'] = $newCccd;
                }

                if ($existingBn) {
                    DB::table('benhnhan')
                        ->where('MaBenhNhan', $existingBn->MaBenhNhan)
                        ->update($bnUpdate);

                    $skbFields = [];
                    foreach (['nhom_mau', 'tien_su_di_ung', 'nguoi_lien_he_khan', 'sdt_khan_cap'] as $f) {
                        if (array_key_exists($f, $validated)) {
                            $skbFields[$f] = is_string($validated[$f]) && trim($validated[$f]) !== ''
                                ? trim($validated[$f])
                                : null;
                        }
                    }
                    if (!empty($skbFields)) {
                        $hasSkb = DB::table('so_kham_benh')->where('MaBenhNhan', $existingBn->MaBenhNhan)->exists();
                        if ($hasSkb) {
                            $skbFields['updated_at'] = now();
                            DB::table('so_kham_benh')->where('MaBenhNhan', $existingBn->MaBenhNhan)->update($skbFields);
                        } else {
                            DB::table('so_kham_benh')->insert(array_merge([
                                'MaBenhNhan' => (int) $existingBn->MaBenhNhan,
                                'ma_so_kham' => 'SKB-' . str_pad((string) $existingBn->MaBenhNhan, 6, '0', STR_PAD_LEFT),
                                'ngay_cap' => now()->toDateString(),
                                'trang_thai' => 'hoat_dong',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ], $skbFields));
                        }
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật thông tin cá nhân thành công'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function familyProfiles(Request $request)
    {
        $account = $request->attributes->get('auth_account') ?? $this->currentAccount($request);
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $rows = DB::table('benhnhan as bn')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->where('bn.MaTaiKhoan', $account->MaTaiKhoan)
            ->whereNull('bn.deleted_at')
            ->whereNull('bn.ngay_go_lien_ket')
            ->select(
                'bn.MaBenhNhan', 'bn.ho', 'bn.ten', 'bn.ngaysinh', 'bn.gioitinh',
                'bn.cccd', 'bn.sdt_lien_he', 'bn.diachi', 'bn.BHYT',
                'bn.quan_he', 'bn.la_mac_dinh',
                'skb.ma_so_kham', 'skb.nhom_mau', 'skb.tien_su_di_ung', 'skb.tien_su_benh',
                'skb.nguoi_lien_he_khan', 'skb.sdt_khan_cap'
            )
            ->orderByDesc('bn.la_mac_dinh')
            ->orderBy('bn.MaBenhNhan')
            ->get();

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function createFamilyProfile(Request $request)
    {
        $account = $request->attributes->get('auth_account') ?? $this->currentAccount($request);
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $v = $request->validate([
            'ho' => 'required|string|max:50',
            'ten' => 'required|string|max:50',
            'ngaysinh' => 'required|date',
            'gioitinh' => 'required|string|max:10',
            'quan_he' => 'nullable|string|max:30',
            'cccd' => 'nullable|string|max:20',
            'sdt_lien_he' => 'nullable|string|max:20',
            'diachi' => 'nullable|string|max:255',
            'BHYT' => 'nullable|string|max:30',
            'nhom_mau' => 'nullable|string|max:10',
            'tien_su_di_ung' => 'nullable|string|max:255',
            'tien_su_benh' => 'nullable|string|max:500',
            'nguoi_lien_he_khan' => 'nullable|string|max:100',
            'sdt_khan_cap' => 'nullable|string|max:15',
        ]);

        $newCccd = !empty(trim((string) ($v['cccd'] ?? ''))) ? trim((string) $v['cccd']) : null;
        if ($newCccd) {
            $dup = DB::table('benhnhan')
                ->where('cccd', $newCccd)
                ->whereNull('deleted_at')
                ->exists();
            if ($dup) {
                return response()->json(['success' => false, 'message' => 'Số CCCD này đã tồn tại trên hồ sơ bệnh nhân khác'], 422);
            }
        }

        $maBn = DB::transaction(function () use ($account, $v, $newCccd) {
            $id = DB::table('benhnhan')->insertGetId([
                'MaTaiKhoan' => $account->MaTaiKhoan,
                'quan_he' => $v['quan_he'] ?? 'Người thân',
                'la_mac_dinh' => 0,
                'ho' => trim($v['ho']),
                'ten' => trim($v['ten']),
                'ngaysinh' => $v['ngaysinh'],
                'gioitinh' => $v['gioitinh'],
                'cccd' => $newCccd,
                'sdt_lien_he' => !empty(trim((string) ($v['sdt_lien_he'] ?? ''))) ? trim((string) $v['sdt_lien_he']) : $account->sdt,
                'diachi' => $v['diachi'] ?? null,
                'BHYT' => $v['BHYT'] ?? null,
            ]);

            DB::table('so_kham_benh')->insert([
                'MaBenhNhan' => $id,
                'ma_so_kham' => 'SKB-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT),
                'ngay_cap' => now()->toDateString(),
                'nhom_mau' => $v['nhom_mau'] ?? null,
                'tien_su_di_ung' => !empty(trim((string) ($v['tien_su_di_ung'] ?? ''))) ? trim((string) $v['tien_su_di_ung']) : 'Không',
                'tien_su_benh' => !empty(trim((string) ($v['tien_su_benh'] ?? ''))) ? trim((string) $v['tien_su_benh']) : 'Không ghi nhận',
                'nguoi_lien_he_khan' => !empty(trim((string) ($v['nguoi_lien_he_khan'] ?? ''))) ? trim((string) $v['nguoi_lien_he_khan']) : null,
                'sdt_khan_cap' => !empty(trim((string) ($v['sdt_khan_cap'] ?? ''))) ? trim((string) $v['sdt_khan_cap']) : null,
                'trang_thai' => 'hoat_dong',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $id;
        });

        return response()->json([
            'success' => true,
            'message' => 'Đã tạo hồ sơ mới & cấp sổ khám bệnh SKB-' . str_pad((string) $maBn, 6, '0', STR_PAD_LEFT),
            'data' => ['MaBenhNhan' => $maBn],
        ], 201);
    }

    public function linkExistingProfile(Request $request)
    {
        $account = $request->attributes->get('auth_account') ?? $this->currentAccount($request);
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        // SUP-01B: Chống dò hồ sơ theo tài khoản (tối đa 5 lần sai / 15 phút, khóa tạm không khóa vĩnh viễn)
        $failKey = 'link_profile_fail_acc_' . $account->MaTaiKhoan;
        $lockKey = 'link_profile_lock_acc_' . $account->MaTaiKhoan;
        if (Cache::has($lockKey)) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn đã nhập sai thông tin liên kết quá nhiều lần. Vui lòng thử lại sau 15 phút.',
            ], 429);
        }

        $v = $request->validate([
            'ma_so_kham' => 'nullable|string|max:30',
            'cccd' => 'nullable|string|max:20',
            'ngaysinh' => 'required|date',
            'sdt_lien_he' => 'nullable|string|max:20',
            'quan_he' => 'nullable|string|max:30',
        ]);

        if (empty($v['ma_so_kham']) && empty($v['cccd'])) {
            return response()->json(['success' => false, 'message' => 'Vui lòng nhập Mã sổ khám bệnh hoặc số CCCD'], 422);
        }

        $recordFailure = function () use ($failKey, $lockKey) {
            $fails = (int) Cache::get($failKey, 0) + 1;
            if ($fails >= 5) {
                Cache::put($lockKey, 1, now()->addMinutes(15));
                Cache::forget($failKey);
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn đã nhập sai thông tin liên kết quá nhiều lần. Vui lòng thử lại sau 15 phút.',
                ], 429);
            }
            Cache::put($failKey, $fails, now()->addMinutes(15));
            return response()->json([
                'success' => false,
                'message' => 'Thông tin xác thực hồ sơ không khớp hoặc không thể liên kết',
            ], 422);
        };

        $query = DB::table('benhnhan as bn')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->whereNull('bn.deleted_at');

        if (!empty($v['ma_so_kham'])) {
            $query->where('skb.ma_so_kham', trim($v['ma_so_kham']));
        } else {
            $query->where('bn.cccd', trim($v['cccd']));
        }

        $patient = $query->select('bn.*')->first();
        if (!$patient) {
            return $recordFailure();
        }

        // Hồ sơ đang liên kết hoạt động với tài khoản khác -> từ chối với thông báo chung tránh lộ thông tin
        if ($patient->MaTaiKhoan && empty($patient->ngay_go_lien_ket) && (int) $patient->MaTaiKhoan !== (int) $account->MaTaiKhoan) {
            return $recordFailure();
        }

        // BN-01 + SUP-01B: Xác thực chéo ngày sinh + SĐT (hoặc CCCD nếu hồ sơ không có SĐT)
        $patientDob = !empty($patient->ngaysinh) ? substr((string) $patient->ngaysinh, 0, 10) : null;
        $reqDob = substr((string) $v['ngaysinh'], 0, 10);
        if (!$patientDob || $patientDob !== $reqDob) {
            return $recordFailure();
        }

        $patientSdt = !empty($patient->sdt_lien_he) ? ltrim(trim((string) $patient->sdt_lien_he), '0') : null;
        if ($patientSdt) {
            $reqSdt = ltrim(trim((string) ($v['sdt_lien_he'] ?? $account->sdt ?? '')), '0');
            if ($reqSdt !== $patientSdt) {
                return $recordFailure();
            }
        } else {
            // Nếu hồ sơ vãng lai không có SĐT: bắt buộc khớp thêm CCCD (chống dò ngày sinh bằng mã SKB tuần tự)
            $patientCccd = !empty($patient->cccd) ? trim((string) $patient->cccd) : null;
            $reqCccd = !empty($v['cccd']) ? trim((string) $v['cccd']) : null;
            if (!$patientCccd || !$reqCccd || !hash_equals($patientCccd, $reqCccd)) {
                return $recordFailure();
            }
        }

        Cache::forget($failKey);

        DB::table('benhnhan')->where('MaBenhNhan', $patient->MaBenhNhan)->update([
            'MaTaiKhoan' => $account->MaTaiKhoan,
            'ngay_go_lien_ket' => null,
            'quan_he' => $v['quan_he'] ?? ($patient->quan_he ?: 'Bản thân'),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Đã liên kết hồ sơ {$patient->ho} {$patient->ten} thành công",
        ]);
    }

    public function setDefaultProfile(Request $request, $maBenhNhan)
    {
        $account = $request->attributes->get('auth_account') ?? $this->currentAccount($request);
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $exists = DB::table('benhnhan')
            ->where('MaBenhNhan', $maBenhNhan)
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->exists();
        if (!$exists) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ'], 404);
        }

        DB::transaction(function () use ($account, $maBenhNhan) {
            DB::table('benhnhan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->update(['la_mac_dinh' => 0]);
            DB::table('benhnhan')
                ->where('MaBenhNhan', $maBenhNhan)
                ->update(['la_mac_dinh' => 1]);
        });

        return response()->json(['success' => true, 'message' => 'Đã đặt làm hồ sơ mặc định']);
    }

    /**
     * Đổi mật khẩu độc lập cho người dùng đang đăng nhập.
     * POST /change-password
     */
    public function changePassword(Request $request)
    {
        $account = $request->attributes->get('auth_account') ?? $this->currentAccount($request);
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Token không hợp lệ'], 401);
        }

        $validated = $request->validate([
            'old_password' => 'required|string|min:6',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $failKey = 'chg_pwd_fail_acc_' . $account->MaTaiKhoan;
        $lockKey = 'chg_pwd_lock_acc_' . $account->MaTaiKhoan;
        if (Cache::has($lockKey)) {
            return response()->json(['success' => false, 'message' => 'Bạn đã nhập sai mật khẩu hiện tại quá nhiều lần. Vui lòng thử lại sau 15 phút.'], 429);
        }

        if (!Hash::check($validated['old_password'], $account->MatKhau)) {
            $fails = (int) Cache::get($failKey, 0) + 1;
            if ($fails >= 5) {
                Cache::put($lockKey, 1, now()->addMinutes(15));
                Cache::forget($failKey);
                return response()->json(['success' => false, 'message' => 'Bạn đã nhập sai mật khẩu hiện tại quá nhiều lần. Vui lòng thử lại sau 15 phút.'], 429);
            }
            Cache::put($failKey, $fails, now()->addMinutes(15));
            return response()->json(['success' => false, 'message' => 'Mật khẩu hiện tại không đúng'], 422);
        }
        Cache::forget($failKey);

        DB::table('taikhoan')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->update([
                'MatKhau' => Hash::make($validated['password']),
                'AccessToken' => null,
                'token_expires_at' => null,
                'refresh_token' => null,
                'refresh_token_expires_at' => null,
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Đổi mật khẩu thành công. Vui lòng đăng nhập lại với mật khẩu mới.',
            'require_relogin' => true,
        ]);
    }

    /**
     * Cập nhật hồ sơ người thân thuộc tài khoản.
     * PUT /benhnhan/ho-so/{maBenhNhan}
     */
    public function updateFamilyProfile(Request $request, $maBenhNhan)
    {
        $account = $request->attributes->get('auth_account') ?? $this->currentAccount($request);
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $existing = DB::table('benhnhan')
            ->where('MaBenhNhan', $maBenhNhan)
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->first();

        if (!$existing) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ'], 404);
        }

        $v = $request->validate([
            'ho' => 'required|string|max:50',
            'ten' => 'required|string|max:50',
            'ngaysinh' => 'nullable|date',
            'gioitinh' => 'nullable|string|max:10',
            'quan_he' => 'nullable|string|max:30',
            'cccd' => 'nullable|string|max:20',
            'diachi' => 'nullable|string|max:255',
            'BHYT' => 'nullable|string|max:30',
            'sdt_lien_he' => 'nullable|string|max:20',
            'nhom_mau' => 'nullable|string|max:10',
            'tien_su_di_ung' => 'nullable|string|max:255',
            'tien_su_benh' => 'nullable|string|max:500',
            'nguoi_lien_he_khan' => 'nullable|string|max:100',
            'sdt_khan_cap' => 'nullable|string|max:15',
        ]);

        $hasVerifiedCccd = !empty(trim((string) ($existing->cccd ?? '')));
        $updatePayload = [
            'quan_he' => $v['quan_he'] ?? $existing->quan_he,
            'diachi' => array_key_exists('diachi', $v) ? $v['diachi'] : $existing->diachi,
            'BHYT' => array_key_exists('BHYT', $v) ? $v['BHYT'] : $existing->BHYT,
            'sdt_lien_he' => array_key_exists('sdt_lien_he', $v) ? $v['sdt_lien_he'] : $existing->sdt_lien_he,
        ];
        if (!$hasVerifiedCccd) {
            $newCccd = !empty(trim((string) ($v['cccd'] ?? ''))) ? trim((string) $v['cccd']) : $existing->cccd;
            if ($newCccd) {
                $dup = DB::table('benhnhan')
                    ->where('cccd', $newCccd)
                    ->where('MaBenhNhan', '!=', (int) $maBenhNhan)
                    ->whereNull('deleted_at')
                    ->exists();
                if ($dup) {
                    return response()->json(['success' => false, 'message' => 'Số CCCD này đã tồn tại trên hồ sơ bệnh nhân khác'], 422);
                }
            }
            $updatePayload['ho'] = trim($v['ho']);
            $updatePayload['ten'] = trim($v['ten']);
            $updatePayload['ngaysinh'] = $v['ngaysinh'] ?? $existing->ngaysinh;
            $updatePayload['gioitinh'] = $v['gioitinh'] ?? $existing->gioitinh;
            $updatePayload['cccd'] = $newCccd;
        }

        DB::transaction(function () use ($maBenhNhan, $updatePayload, $v) {
            DB::table('benhnhan')->where('MaBenhNhan', $maBenhNhan)->update($updatePayload);

            $skbFields = [];
            foreach (['nhom_mau', 'tien_su_di_ung', 'tien_su_benh', 'nguoi_lien_he_khan', 'sdt_khan_cap'] as $f) {
                if (array_key_exists($f, $v)) {
                    $skbFields[$f] = is_string($v[$f]) && trim($v[$f]) !== '' ? trim($v[$f]) : null;
                }
            }
            if (!empty($skbFields)) {
                $hasSkb = DB::table('so_kham_benh')->where('MaBenhNhan', $maBenhNhan)->exists();
                if ($hasSkb) {
                    $skbFields['updated_at'] = now();
                    DB::table('so_kham_benh')->where('MaBenhNhan', $maBenhNhan)->update($skbFields);
                } else {
                    DB::table('so_kham_benh')->insert(array_merge([
                        'MaBenhNhan' => (int) $maBenhNhan,
                        'ma_so_kham' => 'SKB-' . str_pad((string) $maBenhNhan, 6, '0', STR_PAD_LEFT),
                        'ngay_cap' => now()->toDateString(),
                        'trang_thai' => 'hoat_dong',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ], $skbFields));
                }
            }
        });

        return response()->json(['success' => true, 'message' => 'Đã cập nhật hồ sơ thành công']);
    }

    /**
     * Gỡ liên kết / xóa mềm hồ sơ người thân (không xóa hồ sơ mặc định duy nhất).
     * DELETE /benhnhan/ho-so/{maBenhNhan}
     */
    public function deleteFamilyProfile(Request $request, $maBenhNhan)
    {
        $account = $request->attributes->get('auth_account') ?? $this->currentAccount($request);
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $profiles = DB::table('benhnhan')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->get();

        $target = $profiles->firstWhere('MaBenhNhan', (int) $maBenhNhan);
        if (!$target) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hồ sơ'], 404);
        }

        if ($profiles->count() <= 1) {
            return response()->json(['success' => false, 'message' => 'Không thể gỡ hồ sơ duy nhất của tài khoản'], 422);
        }

        // Chống xung đột actor: không cho gỡ hồ sơ đang điều trị nội trú hoặc đang trong lượt khám
        $hasActiveInpatient = DB::table('nhapvien as nv')
            ->join('lichkham as lk', 'nv.MaLichKham', '=', 'lk.MaLichKham')
            ->where('lk.MaBenhNhan', $target->MaBenhNhan)
            ->whereNotIn('nv.TrangThai', ['da_xuat_vien', 'xuat_vien', 'discharged', 'cancelled', 'da_huy'])
            ->exists();
        if ($hasActiveInpatient) {
            return response()->json(['success' => false, 'message' => 'Hồ sơ này đang có đợt điều trị nội trú chưa xuất viện, không thể gỡ liên kết'], 422);
        }

        $hasActiveVisit = DB::table('lichkham')
            ->where('MaBenhNhan', $target->MaBenhNhan)
            ->whereNull('deleted_at')
            ->whereIn('TrangThai', ['checked_in', 'dang_kham', 'in_progress', 'waiting_lab'])
            ->exists();
        if ($hasActiveVisit) {
            return response()->json(['success' => false, 'message' => 'Hồ sơ này đang trong phiên khám tại bệnh viện, vui lòng hoàn tất trước khi gỡ'], 422);
        }

        DB::transaction(function () use ($account, $target, $profiles) {
            // SUP-01A: Gỡ liên kết tài khoản bằng ngay_go_lien_ket, KHÔNG xóa mềm (deleted_at giữ nguyên NULL để bảo toàn hồ sơ y tế)
            DB::table('benhnhan')
                ->where('MaBenhNhan', $target->MaBenhNhan)
                ->update([
                    'la_mac_dinh' => 0,
                    'ngay_go_lien_ket' => now(),
                ]);

            if ($target->la_mac_dinh) {
                $next = $profiles->first(fn ($p) => (int) $p->MaBenhNhan !== (int) $target->MaBenhNhan);
                if ($next) {
                    DB::table('benhnhan')->where('MaBenhNhan', $next->MaBenhNhan)->update(['la_mac_dinh' => 1]);
                }
            }
        });

        return response()->json(['success' => true, 'message' => 'Đã gỡ liên kết hồ sơ khỏi tài khoản']);
    }
}
