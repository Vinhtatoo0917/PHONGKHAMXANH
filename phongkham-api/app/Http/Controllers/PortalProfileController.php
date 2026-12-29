<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PortalProfileController extends Controller
{
    public function me(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $role = strtolower((string) $account->VaiTro);
        $profile = [
            'MaTaiKhoan' => $account->MaTaiKhoan,
            'sdt' => $account->sdt,
            'email' => $account->email,
            'ho_ten' => $account->ho_ten ?? '',
            'VaiTro' => $account->VaiTro,
            'avatar' => $account->avatar ?? "/uploads/avatars/avatar_{$account->MaTaiKhoan}.svg",
            'cho_phep_chinh_sua' => (bool) ($account->cho_phep_chinh_sua ?? false),
            'ho' => '',
            'ten' => '',
        ];

        if ($role === 'bacsi') {
            $bs = DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->first();
            if ($bs) {
                $profile['MaBacSi'] = $bs->MaBacSi;
                $profile['ho'] = $bs->ho ?? '';
                $profile['ten'] = $bs->ten ?? '';
                $profile['ngaysinh'] = $bs->ngaysinh;
                $profile['gioitinh'] = $bs->gioitinh;
                $profile['ChuyenKhoa'] = $bs->ChuyenKhoa;
                $profile['BangCap'] = $bs->BangCap;
                $profile['KinhNghiem'] = $bs->KinhNghiem;
                $profile['hinh_anh'] = $bs->hinh_anh ?: $profile['avatar'];
                if (empty($account->avatar) && !empty($bs->hinh_anh)) {
                    $profile['avatar'] = $bs->hinh_anh;
                }
            }
        } elseif ($role === 'checkin') {
            $nv = DB::table('nhanviencheckin')->where('MaTaiKhoan', $account->MaTaiKhoan)->first();
            if ($nv) {
                $profile['ho'] = $nv->ho ?? '';
                $profile['ten'] = $nv->ten ?? '';
            }
        } elseif ($role === 'thungan') {
            $nv = DB::table('nhanvienthungan')->where('MaTaiKhoan', $account->MaTaiKhoan)->first();
            if ($nv) {
                $profile['ho'] = $nv->Ho ?? '';
                $profile['ten'] = $nv->Ten ?? '';
            }
        }

        return response()->json(['success' => true, 'data' => $profile]);
    }

    public function updateMe(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $role = strtolower((string) $account->VaiTro);
        $canEdit = $role === 'admin' || (bool) ($account->cho_phep_chinh_sua ?? false);
        $hasAvatarInput = $request->hasFile('avatar_file') || $request->filled('avatar');

        if (!$canEdit && !$hasAvatarInput) {
            return response()->json([
                'success' => false,
                'message' => 'Admin chưa mở quyền chỉnh sửa thông tin cho tài khoản của bạn.',
            ], 403);
        }

        $validated = $request->validate([
            'email' => 'nullable|email|max:100|unique:taikhoan,email,' . $account->MaTaiKhoan . ',MaTaiKhoan',
            'ho' => 'nullable|string|max:50',
            'ten' => 'nullable|string|max:50',
            'ngaysinh' => 'nullable|date',
            'gioitinh' => 'nullable|string|max:10',
            'BangCap' => 'nullable|string|max:100',
            'KinhNghiem' => 'nullable|string|max:255',
            'avatar' => 'nullable|string|max:255',
            'avatar_file' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:8192',
        ]);

        $avatarUrl = $account->avatar;
        if ($request->hasFile('avatar_file')) {
            $avatarUrl = \App\Services\SecureImageService::storeUploadedFile(
                $request->file('avatar_file'),
                'avatars',
                'avatar_' . $account->MaTaiKhoan
            );
        } elseif (!empty($validated['avatar'])) {
            $candidateAvatar = trim($validated['avatar']);
            if (!preg_match('#^(https?://|/)#i', $candidateAvatar)) {
                return response()->json(['success' => false, 'message' => 'Đường dẫn ảnh đại diện không hợp lệ'], 422);
            }
            $avatarUrl = $candidateAvatar;
        }

        $tkUpdates = ['avatar' => $avatarUrl];
        if ($canEdit && !empty($validated['email'])) {
            $tkUpdates['email'] = trim($validated['email']);
        }
        DB::table('taikhoan')->where('MaTaiKhoan', $account->MaTaiKhoan)->update($tkUpdates);

        if ($role === 'bacsi') {
            $bsUpdates = ['hinh_anh' => $avatarUrl];
            if ($canEdit) {
                foreach (['ho', 'ten', 'ngaysinh', 'gioitinh', 'BangCap', 'KinhNghiem'] as $col) {
                    if (array_key_exists($col, $validated) && $validated[$col] !== null) {
                        $bsUpdates[$col] = $validated[$col];
                    }
                }
            }
            DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->update($bsUpdates);
            \Illuminate\Support\Facades\Cache::forget('catalog_doctors_public_v1');
        } elseif ($canEdit && $role === 'checkin') {
            $nvUpdates = [];
            if (!empty($validated['ho'])) $nvUpdates['ho'] = $validated['ho'];
            if (!empty($validated['ten'])) $nvUpdates['ten'] = $validated['ten'];
            if (!empty($validated['email'])) $nvUpdates['email'] = $validated['email'];
            if (!empty($nvUpdates)) {
                DB::table('nhanviencheckin')->where('MaTaiKhoan', $account->MaTaiKhoan)->update($nvUpdates);
            }
        } elseif ($canEdit && $role === 'thungan') {
            $nvUpdates = [];
            if (!empty($validated['ho'])) $nvUpdates['Ho'] = $validated['ho'];
            if (!empty($validated['ten'])) $nvUpdates['Ten'] = $validated['ten'];
            if (!empty($validated['email'])) $nvUpdates['Email'] = $validated['email'];
            if (!empty($nvUpdates)) {
                DB::table('nhanvienthungan')->where('MaTaiKhoan', $account->MaTaiKhoan)->update($nvUpdates);
            }
        }

        AuditLogger::log('update_profile', 'taikhoan', $account->MaTaiKhoan, null, $tkUpdates, $request);

        return $this->me($request);
    }

    /**
     * Mọi actor đều được phép cập nhật ảnh đại diện bất kỳ lúc nào.
     * POST /portal/me/avatar
     */
    public function uploadAvatar(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $request->validate([
            'avatar_file' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:8192',
        ]);

        $avatarUrl = \App\Services\SecureImageService::storeUploadedFile(
            $request->file('avatar_file'),
            'avatars',
            'avatar_' . $account->MaTaiKhoan
        );

        DB::table('taikhoan')->where('MaTaiKhoan', $account->MaTaiKhoan)->update(['avatar' => $avatarUrl]);

        $role = strtolower((string) $account->VaiTro);
        if ($role === 'bacsi') {
            DB::table('bacsi')->where('MaTaiKhoan', $account->MaTaiKhoan)->update(['hinh_anh' => $avatarUrl]);
            \Illuminate\Support\Facades\Cache::forget('catalog_doctors_public_v1');
        }

        AuditLogger::log('upload_avatar', 'taikhoan', $account->MaTaiKhoan, null, ['avatar' => $avatarUrl], $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật ảnh đại diện',
            'data' => ['avatar' => $avatarUrl],
        ]);
    }

    public function toggleEditPermission(Request $request, $maTaiKhoan)
    {
        $acc = DB::table('taikhoan')->where('MaTaiKhoan', $maTaiKhoan)->first();
        if (!$acc) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy tài khoản'], 404);
        }

        $newState = $request->has('cho_phep_chinh_sua')
            ? (int) (bool) $request->input('cho_phep_chinh_sua')
            : ($acc->cho_phep_chinh_sua ? 0 : 1);

        DB::table('taikhoan')
            ->where('MaTaiKhoan', $maTaiKhoan)
            ->update(['cho_phep_chinh_sua' => $newState]);

        AuditLogger::log('toggle_edit_permission', 'taikhoan', $maTaiKhoan, ['cho_phep_chinh_sua' => $acc->cho_phep_chinh_sua], ['cho_phep_chinh_sua' => $newState], $request);

        return response()->json([
            'success' => true,
            'message' => $newState ? 'Đã mở quyền chỉnh sửa thông tin' : 'Đã khóa quyền chỉnh sửa thông tin',
            'data' => ['MaTaiKhoan' => (int) $maTaiKhoan, 'cho_phep_chinh_sua' => (bool) $newState],
        ]);
    }

    public function bulkEditPermission(Request $request)
    {
        $allow = (int) (bool) $request->input('cho_phep_chinh_sua', true);
        DB::table('taikhoan')
            ->whereNotIn('VaiTro', ['admin', 'BenhNhan', 'benhnhan'])
            ->update(['cho_phep_chinh_sua' => $allow]);

        AuditLogger::log('bulk_edit_permission', 'taikhoan', null, null, ['cho_phep_chinh_sua' => $allow], $request);

        return response()->json([
            'success' => true,
            'message' => $allow ? 'Đã mở quyền chỉnh sửa thông tin cho toàn bộ nhân sự' : 'Đã khóa quyền chỉnh sửa thông tin toàn bộ nhân sự',
        ]);
    }

    public function uploadDoctorPhoto(Request $request, $maBacSi)
    {
        $doc = DB::table('bacsi')->where('MaBacSi', $maBacSi)->first();
        if (!$doc) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy bác sĩ'], 404);
        }

        $request->validate([
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'hinh_anh' => 'nullable|string|max:255',
        ]);

        $url = $doc->hinh_anh;
        if ($request->hasFile('photo')) {
            $url = \App\Services\SecureImageService::storeUploadedFile(
                $request->file('photo'),
                'avatars',
                'doctor_' . $maBacSi
            );
        } elseif ($request->filled('hinh_anh')) {
            $url = trim((string) $request->input('hinh_anh'));
        }

        if (!$url) {
            return response()->json(['success' => false, 'message' => 'Vui lòng chọn ảnh hoặc nhập URL ảnh'], 422);
        }

        DB::table('bacsi')->where('MaBacSi', $maBacSi)->update(['hinh_anh' => $url]);
        if ($doc->MaTaiKhoan) {
            DB::table('taikhoan')->where('MaTaiKhoan', $doc->MaTaiKhoan)->update(['avatar' => $url]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật ảnh bác sĩ',
            'data' => ['MaBacSi' => (int) $maBacSi, 'hinh_anh' => $url],
        ]);
    }
}
