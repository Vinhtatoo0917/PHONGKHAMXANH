<?php

namespace App\Http\Controllers\DuocSi;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KhoDuocController extends Controller
{
    /**
     * Danh mục thuốc cho Dược sĩ / Admin nhập kho & đối soát tồn kho.
     * GET /duoc/thuoc
     */
    public function danhMucThuoc()
    {
        $rows = DB::table('thuoc')
            ->orderBy('TenThuoc')
            ->get(['MaThuoc', 'TenThuoc', 'DonViTinh', 'HamLuong', 'Gia', 'SoLuongTon', 'muc_canh_bao', 'duoc_bhyt_chi_tra', 'TrangThai']);

        return response()->json(['success' => true, 'data' => $rows]);
    }

    /**
     * Danh sách đơn thuốc chờ cấp phát (MediCore 9.3) — kèm định danh BN, dị ứng, tương tác thuốc & tồn kho còn hạn.
     * GET /duoc/don-thuoc-cho
     */
    public function donThuocCho()
    {
        $today = now()->toDateString();

        $orders = DB::table('donthuoc as dt')
            ->join('lichkham as lk', 'dt.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('taikhoan as tk', 'bn.MaTaiKhoan', '=', 'tk.MaTaiKhoan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('bacsi as bs', 'dt.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('ketluankham as kl', 'lk.MaLichKham', '=', 'kl.MaLichKham')
            ->leftJoin('hoadon as hd', function ($j) {
                $j->on('lk.MaLichKham', '=', 'hd.MaLichKham')
                  ->whereNotIn('hd.LoaiHoaDon', ['can_lam_sang', 'dat_coc'])
                  ->whereNull('hd.deleted_at');
            })
            ->whereNull('dt.deleted_at')
            ->whereNotIn('dt.trang_thai', ['da_cap', 'da_huy'])
            ->whereRaw("COALESCE(dt.nguon_cap_thuoc, 'tu_tuc_benh_vien') != 'mua_ngoai'")
            ->select(
                'dt.MaDonThuoc',
                'dt.MaLichKham',
                'dt.MaBacSi',
                'dt.NgayKe',
                'dt.trang_thai',
                'dt.nguon_cap_thuoc',
                'dt.ly_do_override',
                'bn.MaBenhNhan',
                'bn.gioitinh',
                'bn.ngaysinh',
                'bn.BHYT',
                DB::raw("COALESCE(NULLIF(bn.sdt_lien_he, ''), tk.sdt) as sdt"),
                'skb.ma_so_kham',
                'skb.tien_su_di_ung',
                'skb.nhom_mau',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'k.TenKhoa',
                'kl.ChanDoan',
                'kl.ma_icd10_chinh',
                DB::raw("COALESCE(hd.TrangThai, 'unpaid') as TrangThaiHoaDon")
            )
            ->orderByRaw("CASE WHEN hd.TrangThai = 'paid' OR dt.nguon_cap_thuoc = 'bhyt' THEN 0 ELSE 1 END ASC")
            ->orderBy('dt.MaDonThuoc')
            ->limit(60)
            ->get();

        foreach ($orders as $idx => $ord) {
            $ord->stt_chuan_bi = $idx + 1;
        }

        // Tồn kho còn hạn theo từng MaThuoc để Dược sĩ biết ngay đủ thuốc phát hay thiếu
        $validStockByDrug = DB::table('lo_thuoc')
            ->where('so_don_vi_ton', '>', 0)
            ->where('ngay_het_han', '>=', $today)
            ->groupBy('MaThuoc')
            ->select('MaThuoc', DB::raw('SUM(so_don_vi_ton) as valid_ton'))
            ->pluck('valid_ton', 'MaThuoc');

        foreach ($orders as $o) {
            $items = DB::table('ct_donthuoc as ct')
                ->join('thuoc as t', 'ct.MaThuoc', '=', 't.MaThuoc')
                ->where('ct.MaDonThuoc', $o->MaDonThuoc)
                ->select(
                    'ct.MaThuoc',
                    't.TenThuoc',
                    't.HamLuong',
                    't.DonViTinh',
                    't.Gia',
                    't.duoc_bhyt_chi_tra',
                    'ct.SoLuong',
                    'ct.LieuDung',
                    'ct.duong_dung',
                    'ct.so_ngay_dung',
                    'ct.huong_dan'
                )
                ->get()
                ->map(function ($it) use ($validStockByDrug) {
                    $it->ton_con_han = (int) ($validStockByDrug[$it->MaThuoc] ?? 0);
                    $it->du_ton = ($it->ton_con_han >= (int) $it->SoLuong);
                    return $it;
                });

            $warnings = [];
            // 1. Kiểm tra thiếu tồn kho còn hạn
            foreach ($items as $it) {
                if (!$it->du_ton) {
                    $warnings[] = "Thiếu tồn kho còn hạn: {$it->TenThuoc} (cần {$it->SoLuong}, còn {$it->ton_con_han})";
                }
            }
            // 2. Kiểm tra dị ứng thuốc
            $allergyLow = mb_strtolower((string) ($o->tien_su_di_ung ?? ''));
            if ($allergyLow !== '') {
                $tokens = array_filter(preg_split('/[,;\/\-]+/', $allergyLow), fn ($t) => mb_strlen(trim($t)) >= 3);
                foreach ($items as $it) {
                    $dName = mb_strtolower($it->TenThuoc ?? '');
                    foreach ($tokens as $tok) {
                        $tok = trim($tok);
                        if ($tok !== '' && str_contains($dName, $tok)) {
                            $warnings[] = "Cảnh báo dị ứng: BN dị ứng \"{$tok}\" — trùng với {$it->TenThuoc}!";
                        }
                    }
                }
            }
            // 3. Kiểm tra tương tác thuốc trong đơn
            $drugIds = $items->pluck('MaThuoc')->unique()->values()->all();
            if (count($drugIds) >= 2) {
                $inters = DB::table('tuong_tac_thuoc')
                    ->whereIn('thuoc_a_id', $drugIds)
                    ->whereIn('thuoc_b_id', $drugIds)
                    ->get();
                foreach ($inters as $in) {
                    $warnings[] = "Tương tác thuốc ({$in->muc_do}): {$in->mo_ta}";
                }
            }

            $o->chi_tiet = $items;
            $o->canh_bao_duoc = $warnings;
        }

        return response()->json(['success' => true, 'data' => $orders]);
    }

    /**
     * Nhập lô thuốc mới vào kho (MediCore 9.4).
     * POST /duoc/nhap-kho
     */
    public function nhapKho(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $validated = $request->validate([
            'MaThuoc' => 'required|integer|exists:thuoc,MaThuoc',
            'so_lo' => 'required|string|max:100',
            'nha_cung_cap' => 'nullable|string|max:255',
            'so_hoa_don_nhap' => 'nullable|string|max:100',
            'ngay_san_xuat' => 'nullable|date',
            'ngay_het_han' => 'required|date|after:today',
            'so_luong' => 'required|integer|min:1',
            'gia_nhap' => 'nullable|numeric|min:0',
            'vi_tri_kho' => 'nullable|string|max:120',
            'ghi_chu' => 'nullable|string|max:500',
        ]);

        if (!empty($validated['ngay_san_xuat']) && $validated['ngay_san_xuat'] >= $validated['ngay_het_han']) {
            return response()->json(['success' => false, 'message' => 'Hạn sử dụng (HSD) phải lớn hơn Ngày sản xuất (NSX)'], 422);
        }

        $lo = DB::transaction(function () use ($validated, $account) {
            $now = now();
            $id = DB::table('lo_thuoc')->insertGetId([
                'MaThuoc' => $validated['MaThuoc'],
                'so_lo' => trim($validated['so_lo']),
                'nha_cung_cap' => isset($validated['nha_cung_cap']) ? trim($validated['nha_cung_cap']) : null,
                'so_hoa_don_nhap' => isset($validated['so_hoa_don_nhap']) ? trim($validated['so_hoa_don_nhap']) : null,
                'ngay_san_xuat' => $validated['ngay_san_xuat'] ?? null,
                'ngay_het_han' => $validated['ngay_het_han'],
                'so_don_vi_nhap' => $validated['so_luong'],
                'so_don_vi_ton' => $validated['so_luong'],
                'gia_nhap' => $validated['gia_nhap'] ?? null,
                'vi_tri_kho' => isset($validated['vi_tri_kho']) ? trim($validated['vi_tri_kho']) : null,
                'ghi_chu' => isset($validated['ghi_chu']) ? trim($validated['ghi_chu']) : null,
                'nguoi_nhap' => $account->MaTaiKhoan ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('thuoc')
                ->where('MaThuoc', $validated['MaThuoc'])
                ->increment('SoLuongTon', $validated['so_luong']);

            return DB::table('lo_thuoc')->where('id', $id)->first();
        });

        AuditLogger::log('nhap_kho', 'lo_thuoc', $lo->id, null, $lo, $request);

        return response()->json([
            'success' => true,
            'message' => "Nhập lô {$lo->so_lo} ({$validated['so_luong']} đơn vị) thành công",
            'data' => $lo,
        ], 201);
    }

    /**
     * Nhập kho nhiều lô thuốc cùng lúc trong 1 Phiếu nhập kho (chuẩn thực tế kho dược bệnh viện).
     * POST /duoc/nhap-kho-phieu
     */
    public function nhapKhoPhieu(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        $v = $request->validate([
            'nha_cung_cap' => 'nullable|string|max:255',
            'so_hoa_don_nhap' => 'nullable|string|max:100',
            'vi_tri_kho' => 'nullable|string|max:120',
            'ghi_chu' => 'nullable|string|max:500',
            'items' => 'required|array|min:1|max:50',
            'items.*.MaThuoc' => 'required|integer|exists:thuoc,MaThuoc',
            'items.*.so_lo' => 'required|string|max:100',
            'items.*.ngay_het_han' => 'required|date|after:today',
            'items.*.so_luong' => 'required|integer|min:1',
            'items.*.gia_nhap' => 'nullable|numeric|min:0',
        ]);

        $created = DB::transaction(function () use ($v, $account) {
            $now = now();
            $out = [];
            foreach ($v['items'] as $item) {
                $id = DB::table('lo_thuoc')->insertGetId([
                    'MaThuoc' => $item['MaThuoc'],
                    'so_lo' => trim($item['so_lo']),
                    'nha_cung_cap' => isset($v['nha_cung_cap']) ? trim($v['nha_cung_cap']) : null,
                    'so_hoa_don_nhap' => isset($v['so_hoa_don_nhap']) ? trim($v['so_hoa_don_nhap']) : null,
                    'ngay_het_han' => $item['ngay_het_han'],
                    'so_don_vi_nhap' => (int) $item['so_luong'],
                    'so_don_vi_ton' => (int) $item['so_luong'],
                    'gia_nhap' => $item['gia_nhap'] ?? null,
                    'vi_tri_kho' => isset($v['vi_tri_kho']) ? trim($v['vi_tri_kho']) : null,
                    'ghi_chu' => isset($v['ghi_chu']) ? trim($v['ghi_chu']) : null,
                    'nguoi_nhap' => $account->MaTaiKhoan ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('thuoc')
                    ->where('MaThuoc', $item['MaThuoc'])
                    ->increment('SoLuongTon', (int) $item['so_luong']);

                $out[] = DB::table('lo_thuoc')->where('id', $id)->first();
            }
            return $out;
        });

        AuditLogger::log('nhap_kho_phieu', 'lo_thuoc', $created[0]->id ?? 0, null, [
            'so_hoa_don_nhap' => $v['so_hoa_don_nhap'] ?? null,
            'nha_cung_cap' => $v['nha_cung_cap'] ?? null,
            'so_dong' => count($created),
        ], $request);

        return response()->json([
            'success' => true,
            'message' => 'Đã nhập kho thành công ' . count($created) . ' lô thuốc trong phiếu nhập!',
            'data' => $created,
        ], 201);
    }

    /**
     * Danh sách các lô thuốc (sắp xếp theo hạn gần nhất - FEFO).
     * GET /duoc/lo-thuoc
     */
    public function danhSachLo(Request $request)
    {
        $query = DB::table('lo_thuoc as lt')
            ->join('thuoc as t', 'lt.MaThuoc', '=', 't.MaThuoc')
            ->leftJoin('taikhoan as tk', 'lt.nguoi_nhap', '=', 'tk.MaTaiKhoan')
            ->select(
                'lt.*',
                't.TenThuoc',
                't.DonViTinh',
                't.HamLuong',
                't.Gia',
                't.duoc_bhyt_chi_tra',
                't.SoLuongTon',
                DB::raw("COALESCE(NULLIF(tk.ho_ten, ''), tk.email) as NguoiNhap")
            )
            ->orderBy('lt.ngay_het_han');

        if ($request->filled('MaThuoc')) {
            $query->where('lt.MaThuoc', (int) $request->input('MaThuoc'));
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    /**
     * Cập nhật thông tin lưu kho / chứng từ của một lô thuốc (không làm sai lệch số lượng tồn FEFO).
     * PUT /duoc/lo-thuoc/{id}
     */
    public function capNhatLo(Request $request, int $id)
    {
        $lo = DB::table('lo_thuoc')->where('id', $id)->first();
        if (!$lo) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lô thuốc'], 404);
        }

        $v = $request->validate([
            'vi_tri_kho' => 'nullable|string|max:120',
            'nha_cung_cap' => 'nullable|string|max:255',
            'so_hoa_don_nhap' => 'nullable|string|max:100',
            'ghi_chu' => 'nullable|string|max:500',
        ]);

        $update = [
            'vi_tri_kho' => isset($v['vi_tri_kho']) ? trim($v['vi_tri_kho']) : $lo->vi_tri_kho,
            'nha_cung_cap' => isset($v['nha_cung_cap']) ? trim($v['nha_cung_cap']) : $lo->nha_cung_cap,
            'so_hoa_don_nhap' => isset($v['so_hoa_don_nhap']) ? trim($v['so_hoa_don_nhap']) : $lo->so_hoa_don_nhap,
            'ghi_chu' => isset($v['ghi_chu']) ? trim($v['ghi_chu']) : $lo->ghi_chu,
            'updated_at' => now(),
        ];

        DB::table('lo_thuoc')->where('id', $id)->update($update);
        AuditLogger::log('cap_nhat_lo_thuoc', 'lo_thuoc', $id, $lo, $update, $request);

        return response()->json([
            'success' => true,
            'message' => "Đã cập nhật thông tin lô {$lo->so_lo}",
            'data' => DB::table('lo_thuoc')->where('id', $id)->first(),
        ]);
    }

    /**
     * Cảnh báo tồn kho: sắp hết hàng, hết hàng, sắp hết hạn (30/60/90/180 ngày), đã hết hạn (MediCore 9.4).
     * GET /duoc/canh-bao-ton-kho
     */
    public function canhBaoTonKho()
    {
        $today = now()->toDateString();
        $next30Days = now()->addDays(30)->toDateString();
        $next180Days = now()->addDays(180)->toDateString();

        // Tổng hợp lô còn hạn & NCC gần nhất cho mỗi thuốc
        $batchMeta = DB::table('lo_thuoc')
            ->select('MaThuoc')
            ->selectRaw('SUM(CASE WHEN so_don_vi_ton > 0 AND DATE(ngay_het_han) >= ? THEN 1 ELSE 0 END) as so_lo_con_han', [$today])
            ->selectRaw('MIN(CASE WHEN so_don_vi_ton > 0 AND DATE(ngay_het_han) >= ? THEN ngay_het_han ELSE NULL END) as hsd_gan_nhat', [$today])
            ->selectRaw('MAX(id) as latest_batch_id')
            ->groupBy('MaThuoc')
            ->get()
            ->keyBy('MaThuoc');

        $latestBatchIds = $batchMeta->pluck('latest_batch_id')->filter()->values()->all();
        $latestBatches = $latestBatchIds
            ? DB::table('lo_thuoc')->whereIn('id', $latestBatchIds)->get(['id', 'MaThuoc', 'nha_cung_cap', 'vi_tri_kho'])->keyBy('MaThuoc')
            : collect();

        $thuocSapHet = DB::table('thuoc')
            ->whereColumn('SoLuongTon', '<', 'muc_canh_bao')
            ->orderBy('SoLuongTon')
            ->get(['MaThuoc', 'TenThuoc', 'HamLuong', 'DonViTinh', 'Gia', 'SoLuongTon', 'muc_canh_bao', 'duoc_bhyt_chi_tra'])
            ->map(function ($t) use ($batchMeta, $latestBatches) {
                $m = $batchMeta[$t->MaThuoc] ?? null;
                $lb = $latestBatches[$t->MaThuoc] ?? null;
                $t->so_lo_con_han = (int) ($m->so_lo_con_han ?? 0);
                $t->hsd_gan_nhat = $m->hsd_gan_nhat ?? null;
                $t->ncc_gan_nhat = $lb->nha_cung_cap ?? null;
                $t->vi_tri_kho = $lb->vi_tri_kho ?? 'Kho Thường';
                return $t;
            });

        $loSapHetHan180 = DB::table('lo_thuoc as lt')
            ->join('thuoc as t', 'lt.MaThuoc', '=', 't.MaThuoc')
            ->where('lt.so_don_vi_ton', '>', 0)
            ->whereBetween('lt.ngay_het_han', [$today, $next180Days])
            ->orderBy('lt.ngay_het_han')
            ->get(['lt.*', 't.TenThuoc', 't.HamLuong', 't.DonViTinh', 't.Gia', 't.duoc_bhyt_chi_tra']);

        $loSapHetHan30 = $loSapHetHan180->filter(fn ($b) => $b->ngay_het_han <= $next30Days)->values();

        $loDaHetHan = DB::table('lo_thuoc as lt')
            ->join('thuoc as t', 'lt.MaThuoc', '=', 't.MaThuoc')
            ->where('lt.so_don_vi_ton', '>', 0)
            ->where('lt.ngay_het_han', '<', $today)
            ->orderBy('lt.ngay_het_han')
            ->get(['lt.*', 't.TenThuoc', 't.HamLuong', 't.DonViTinh', 't.Gia', 't.duoc_bhyt_chi_tra']);

        return response()->json([
            'success' => true,
            'message' => 'Lấy cảnh báo tồn kho thành công',
            'data' => [
                'thuoc_sap_het' => $thuocSapHet,
                'lo_sap_het_han_30_ngay' => $loSapHetHan30,
                'lo_sap_het_han_180_ngay' => $loSapHetHan180,
                'lo_da_het_han' => $loDaHetHan,
            ],
        ]);
    }

    /**
     * Cấp phát đơn thuốc theo chuẩn FEFO (First Expired First Out - MediCore 9.3 & 17.6).
     * POST /duoc/don-thuoc/{maDonThuoc}/phat-thuoc
     */
    public function phatThuoc(Request $request, $maDonThuoc)
    {
        $account = $request->attributes->get('auth_account');
        $xacNhanThuCong = (bool) $request->input('xac_nhan_thu_cong', false);

        $donThuoc = DB::table('donthuoc')
            ->where('MaDonThuoc', $maDonThuoc)
            ->whereNull('deleted_at')
            ->first();

        if (!$donThuoc) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn thuốc'], 404);
        }

        if ($donThuoc->trang_thai === 'da_cap') {
            return response()->json(['success' => false, 'message' => 'Đơn thuốc này đã được cấp phát rồi'], 422);
        }
        if ($donThuoc->trang_thai === 'da_huy') {
            return response()->json(['success' => false, 'message' => 'Đơn thuốc này đã bị hủy'], 422);
        }

        // MediCore 17.6: chỉ phát khi hóa đơn đã thanh toán hoặc có xác nhận thủ công
        $hoaDon = DB::table('hoadon')
            ->where('MaLichKham', $donThuoc->MaLichKham)
            ->whereNull('deleted_at')
            ->orderByDesc('MaHoaDon')
            ->first();

        if ((!$hoaDon || $hoaDon->TrangThai !== 'paid') && !$xacNhanThuCong) {
            return response()->json([
                'success' => false,
                'message' => 'Hóa đơn chưa được tạo hoặc chưa thanh toán, không thể phát thuốc (hoặc cần xác nhận thủ công)',
            ], 422);
        }

        $chiTiet = DB::table('ct_donthuoc')->where('MaDonThuoc', $maDonThuoc)->get();
        if ($chiTiet->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Đơn thuốc không có chi tiết thuốc'], 422);
        }

        $today = now()->toDateString();

        $exports = DB::transaction(function () use ($chiTiet, $maDonThuoc, $today, $account) {
            $lockedDon = DB::table('donthuoc')
                ->where('MaDonThuoc', $maDonThuoc)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if (!$lockedDon) {
                abort(404, 'Không tìm thấy đơn thuốc');
            }
            if ($lockedDon->trang_thai === 'da_cap') {
                abort(422, 'Đơn thuốc này đã được cấp phát rồi');
            }
            if ($lockedDon->trang_thai === 'da_huy') {
                abort(422, 'Đơn thuốc này đã bị hủy');
            }

            $exported = [];

            foreach ($chiTiet as $item) {
                $needed = (int) $item->SoLuong;
                $batches = DB::table('lo_thuoc')
                    ->where('MaThuoc', $item->MaThuoc)
                    ->where('so_don_vi_ton', '>', 0)
                    ->where('ngay_het_han', '>=', $today)
                    ->orderBy('ngay_het_han', 'asc')
                    ->lockForUpdate()
                    ->get();

                $totalAvailable = (int) $batches->sum('so_don_vi_ton');
                if ($totalAvailable < $needed) {
                    $tenThuoc = DB::table('thuoc')->where('MaThuoc', $item->MaThuoc)->value('TenThuoc');
                    abort(422, "Thuốc {$tenThuoc} không đủ tồn kho còn hạn (cần {$needed}, còn {$totalAvailable})");
                }

                $remaining = $needed;
                foreach ($batches as $batch) {
                    if ($remaining <= 0) break;
                    $take = min($remaining, (int) $batch->so_don_vi_ton);

                    DB::table('lo_thuoc')
                        ->where('id', $batch->id)
                        ->decrement('so_don_vi_ton', $take);

                    DB::table('xuat_kho_thuoc')->insert([
                        'MaDonThuoc' => $maDonThuoc,
                        'MaThuoc' => $item->MaThuoc,
                        'lo_thuoc_id' => $batch->id,
                        'so_luong' => $take,
                        'nguoi_xuat' => $account->MaTaiKhoan ?? null,
                        'ngay_xuat' => now(),
                    ]);

                    $exported[] = [
                        'MaThuoc' => $item->MaThuoc,
                        'lo_thuoc_id' => $batch->id,
                        'so_lo' => $batch->so_lo,
                        'ngay_het_han' => $batch->ngay_het_han,
                        'so_luong' => $take,
                    ];
                    $remaining -= $take;
                }

                $curTon = (int) (DB::table('thuoc')->where('MaThuoc', $item->MaThuoc)->lockForUpdate()->value('SoLuongTon') ?? 0);
                DB::table('thuoc')
                    ->where('MaThuoc', $item->MaThuoc)
                    ->update(['SoLuongTon' => max(0, $curTon - $needed)]);
            }

            DB::table('donthuoc')
                ->where('MaDonThuoc', $maDonThuoc)
                ->update(['trang_thai' => 'da_cap']);

            return $exported;
        });

        AuditLogger::log('phat_thuoc_fefo', 'donthuoc', $maDonThuoc, ['trang_thai' => $donThuoc->trang_thai], [
            'trang_thai' => 'da_cap',
            'xuat_kho' => $exports,
        ], $request);

        // Đồng bộ thông báo sang Bệnh nhân (App) khi đã cấp phát đơn thuốc
        $bnAccId = DB::table('lichkham as lk')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->where('lk.MaLichKham', $donThuoc->MaLichKham)
            ->value('bn.MaTaiKhoan');
        if ($bnAccId) {
            NotificationService::send(
                (int) $bnAccId,
                'thong_bao_chung',
                'Nhà thuốc đã cấp phát đơn thuốc',
                "Đơn thuốc #{$maDonThuoc} của bạn đã được Dược sĩ xuất kho FEFO và cấp phát thành công. Vui lòng dùng thuốc đúng theo nhãn hướng dẫn."
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã cấp phát đơn thuốc theo chuẩn FEFO',
            'data' => [
                'MaDonThuoc' => $maDonThuoc,
                'trang_thai' => 'da_cap',
                'chi_tiet_xuat_lo' => $exports,
            ],
        ]);
    }

    /**
     * Dược sĩ gửi cảnh báo dược lâm sàng / yêu cầu xem lại đơn thuốc tới Bác sĩ kê đơn.
     * POST /duoc/don-thuoc/{maDonThuoc}/phan-hoi-bac-si
     */
    public function phanHoiBacSi(Request $request, int $maDonThuoc)
    {
        $v = $request->validate([
            'noi_dung' => 'required|string|max:500',
        ]);

        $rx = DB::table('donthuoc as dt')
            ->leftJoin('bacsi as bs', 'dt.MaBacSi', '=', 'bs.MaBacSi')
            ->where('dt.MaDonThuoc', $maDonThuoc)
            ->first(['dt.MaDonThuoc', 'bs.MaTaiKhoan as DocAccId']);

        if (!$rx) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn thuốc'], 404);
        }

        if ($rx->DocAccId) {
            NotificationService::send(
                (int) $rx->DocAccId,
                'thong_bao_chung',
                "Phản hồi Dược lâm sàng — Đơn #{$maDonThuoc}",
                trim($v['noi_dung'])
            );
        }

        AuditLogger::log('phan_hoi_don_thuoc', 'donthuoc', $maDonThuoc, null, ['noi_dung' => $v['noi_dung']], $request);

        return response()->json([
            'success' => true,
            'message' => "Đã gửi cảnh báo dược lâm sàng tới Bác sĩ kê đơn #{$maDonThuoc}",
        ]);
    }

    /**
     * Hủy / Cách ly lô thuốc đã hết hạn khỏi tồn kho khả dụng (đồng bộ Admin Audit).
     * POST /duoc/lo-thuoc/{id}/huy-het-han
     */
    public function huyLoHetHan(Request $request, int $id)
    {
        $lo = DB::table('lo_thuoc')->where('id', $id)->first();
        if (!$lo) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy lô thuốc'], 404);
        }
        $qty = (int) ($lo->so_don_vi_ton ?? 0);
        if ($qty <= 0) {
            return response()->json(['success' => false, 'message' => 'Lô thuốc này đã hết tồn kho'], 422);
        }

        DB::transaction(function () use ($lo, $qty) {
            DB::table('lo_thuoc')->where('id', $lo->id)->update([
                'so_don_vi_ton' => 0,
                'updated_at' => now(),
            ]);
            $curTon = (int) (DB::table('thuoc')->where('MaThuoc', $lo->MaThuoc)->lockForUpdate()->value('SoLuongTon') ?? 0);
            DB::table('thuoc')->where('MaThuoc', $lo->MaThuoc)->update([
                'SoLuongTon' => max(0, $curTon - $qty),
            ]);
        });

        AuditLogger::log('huy_lo_het_han', 'lo_thuoc', $lo->id, ['so_don_vi_ton' => $qty], ['so_don_vi_ton' => 0, 'ly_do' => $request->input('ly_do', 'Hủy lô hết hạn / cách ly')], $request);

        return response()->json([
            'success' => true,
            'message' => "Đã xuất hủy {$qty} đơn vị của lô {$lo->so_lo} khỏi tồn kho khả dụng",
        ]);
    }

    /**
     * Quản lý Nhập - Xuất kho & Truy xuất nguồn gốc đầy đủ (Ai nhập, Ai xuất, Chứng từ, Bệnh nhân, NCC).
     * GET /duoc/lich-su-xuat-kho
     */
    public function lichSuXuatKho()
    {
        // 1. Toàn bộ lịch sử NHẬP KHO từ lo_thuoc
        $imports = DB::table('lo_thuoc as lt')
            ->join('thuoc as t', 'lt.MaThuoc', '=', 't.MaThuoc')
            ->leftJoin('taikhoan as tk', 'lt.nguoi_nhap', '=', 'tk.MaTaiKhoan')
            ->orderByDesc('lt.created_at')
            ->orderByDesc('lt.id')
            ->limit(250)
            ->select(
                'lt.id',
                'lt.MaThuoc',
                'lt.so_lo',
                'lt.ngay_san_xuat',
                'lt.ngay_het_han',
                'lt.so_don_vi_nhap',
                'lt.so_don_vi_ton',
                'lt.gia_nhap',
                'lt.nha_cung_cap',
                'lt.so_hoa_don_nhap',
                'lt.vi_tri_kho',
                'lt.ghi_chu',
                'lt.nguoi_nhap',
                'lt.created_at',
                't.TenThuoc',
                't.HamLuong',
                't.DonViTinh',
                't.Gia',
                't.duoc_bhyt_chi_tra',
                DB::raw("COALESCE(NULLIF(tk.ho_ten, ''), tk.email, 'Hệ thống / Khởi tạo kho') as NguoiThucHien"),
                'tk.email as NguoiThucHienEmail',
                'tk.sdt as NguoiThucHienSdt',
                'tk.VaiTro as NguoiThucHienVaiTro'
            )
            ->get()
            ->map(function ($r) {
                $qty = (int) ($r->so_don_vi_nhap ?? 0);
                $price = (float) ($r->gia_nhap ?? $r->Gia ?? 0);
                return [
                    'loai' => 'NHAP',
                    'ref_id' => 'PN-' . $r->id,
                    'record_id' => (int) $r->id,
                    'batch_id' => (int) $r->id,
                    'thoi_gian' => (string) ($r->created_at ?? ''),
                    'MaThuoc' => (int) $r->MaThuoc,
                    'TenThuoc' => $r->TenThuoc,
                    'HamLuong' => $r->HamLuong,
                    'DonViTinh' => $r->DonViTinh,
                    'duoc_bhyt_chi_tra' => (bool) $r->duoc_bhyt_chi_tra,
                    'so_lo' => $r->so_lo,
                    'ngay_san_xuat' => $r->ngay_san_xuat,
                    'ngay_het_han' => $r->ngay_het_han,
                    'vi_tri_kho' => $r->vi_tri_kho ?: 'Kho Thường',
                    'so_luong' => $qty,
                    'so_ton_hien_tai' => (int) ($r->so_don_vi_ton ?? 0),
                    'don_gia' => $price,
                    'thanh_tien' => $qty * $price,
                    'nguoi_thuc_hien_id' => $r->nguoi_nhap ? (int) $r->nguoi_nhap : 0,
                    'nguoi_thuc_hien' => $r->NguoiThucHien,
                    'nguoi_thuc_hien_email' => $r->NguoiThucHienEmail,
                    'nguoi_thuc_hien_sdt' => $r->NguoiThucHienSdt,
                    'nguoi_thuc_hien_vai_tro' => $r->NguoiThucHienVaiTro ?: 'he_thong',
                    'nha_cung_cap' => $r->nha_cung_cap,
                    'so_hoa_don_nhap' => $r->so_hoa_don_nhap,
                    'ghi_chu' => $r->ghi_chu,
                    'MaDonThuoc' => null,
                    'TenBenhNhan' => null,
                    'ma_so_kham' => null,
                    'BHYT' => null,
                    'TenBacSi' => null,
                    'TenKhoa' => null,
                ];
            });

        // 2. Toàn bộ lịch sử XUẤT KHO FEFO từ xuat_kho_thuoc
        $exports = DB::table('xuat_kho_thuoc as xk')
            ->join('thuoc as t', 'xk.MaThuoc', '=', 't.MaThuoc')
            ->leftJoin('lo_thuoc as lt', 'xk.lo_thuoc_id', '=', 'lt.id')
            ->leftJoin('donthuoc as dt', 'xk.MaDonThuoc', '=', 'dt.MaDonThuoc')
            ->leftJoin('lichkham as lk', 'dt.MaLichKham', '=', 'lk.MaLichKham')
            ->leftJoin('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->leftJoin('so_kham_benh as skb', 'bn.MaBenhNhan', '=', 'skb.MaBenhNhan')
            ->leftJoin('bacsi as bs', 'dt.MaBacSi', '=', 'bs.MaBacSi')
            ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
            ->leftJoin('taikhoan as tk_x', 'xk.nguoi_xuat', '=', 'tk_x.MaTaiKhoan')
            ->orderByDesc('xk.ngay_xuat')
            ->orderByDesc('xk.id')
            ->limit(250)
            ->select(
                'xk.id',
                'xk.MaDonThuoc',
                'xk.MaThuoc',
                'xk.lo_thuoc_id',
                'xk.so_luong',
                'xk.nguoi_xuat',
                'xk.ngay_xuat',
                't.TenThuoc',
                't.HamLuong',
                't.DonViTinh',
                't.Gia',
                't.duoc_bhyt_chi_tra',
                'lt.so_lo',
                'lt.ngay_san_xuat',
                'lt.ngay_het_han',
                'lt.nha_cung_cap',
                'lt.vi_tri_kho',
                'lt.gia_nhap',
                'lt.so_don_vi_ton',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan"),
                'bn.BHYT',
                'skb.ma_so_kham',
                DB::raw("TRIM(CONCAT(COALESCE(bs.ho,''), ' ', COALESCE(bs.ten,''))) as TenBacSi"),
                'k.TenKhoa',
                DB::raw("COALESCE(NULLIF(tk_x.ho_ten, ''), tk_x.email, 'Dược sĩ trực') as NguoiThucHien"),
                'tk_x.email as NguoiThucHienEmail',
                'tk_x.sdt as NguoiThucHienSdt',
                'tk_x.VaiTro as NguoiThucHienVaiTro'
            )
            ->get()
            ->map(function ($r) {
                $qty = (int) ($r->so_luong ?? 0);
                $price = (float) ($r->Gia ?? $r->gia_nhap ?? 0);
                return [
                    'loai' => 'XUAT',
                    'ref_id' => 'PX-' . $r->id,
                    'record_id' => (int) $r->id,
                    'batch_id' => $r->lo_thuoc_id ? (int) $r->lo_thuoc_id : null,
                    'thoi_gian' => (string) ($r->ngay_xuat ?? ''),
                    'MaThuoc' => (int) $r->MaThuoc,
                    'TenThuoc' => $r->TenThuoc,
                    'HamLuong' => $r->HamLuong,
                    'DonViTinh' => $r->DonViTinh,
                    'duoc_bhyt_chi_tra' => (bool) $r->duoc_bhyt_chi_tra,
                    'so_lo' => $r->so_lo,
                    'ngay_san_xuat' => $r->ngay_san_xuat,
                    'ngay_het_han' => $r->ngay_het_han,
                    'vi_tri_kho' => $r->vi_tri_kho ?: 'Kho Thường',
                    'so_luong' => $qty,
                    'so_ton_hien_tai' => (int) ($r->so_don_vi_ton ?? 0),
                    'don_gia' => $price,
                    'thanh_tien' => $qty * $price,
                    'nguoi_thuc_hien_id' => $r->nguoi_xuat ? (int) $r->nguoi_xuat : 0,
                    'nguoi_thuc_hien' => $r->NguoiThucHien,
                    'nguoi_thuc_hien_email' => $r->NguoiThucHienEmail,
                    'nguoi_thuc_hien_sdt' => $r->NguoiThucHienSdt,
                    'nguoi_thuc_hien_vai_tro' => $r->NguoiThucHienVaiTro ?: 'duocsi',
                    'nha_cung_cap' => $r->nha_cung_cap,
                    'so_hoa_don_nhap' => null,
                    'ghi_chu' => null,
                    'MaDonThuoc' => $r->MaDonThuoc ? (int) $r->MaDonThuoc : null,
                    'TenBenhNhan' => trim((string) ($r->TenBenhNhan ?? '')) ?: null,
                    'ma_so_kham' => $r->ma_so_kham,
                    'BHYT' => $r->BHYT,
                    'TenBacSi' => trim((string) ($r->TenBacSi ?? '')) ?: null,
                    'TenKhoa' => $r->TenKhoa,
                ];
            });

        $merged = $imports->concat($exports)
            ->sortByDesc(fn ($item) => ($item['thoi_gian'] ?: '0000-00-00') . '_' . str_pad((string) $item['record_id'], 8, '0', STR_PAD_LEFT))
            ->values();

        // 3. Thống kê theo từng nhân sự (Ai nhập, Ai xuất)
        $staffMap = [];
        foreach ($merged as $tx) {
            $key = $tx['nguoi_thuc_hien_id'] > 0 ? ('acc_' . $tx['nguoi_thuc_hien_id']) : ('name_' . $tx['nguoi_thuc_hien']);
            if (!isset($staffMap[$key])) {
                $staffMap[$key] = [
                    'staff_key' => $key,
                    'ten' => $tx['nguoi_thuc_hien'],
                    'email' => $tx['nguoi_thuc_hien_email'],
                    'sdt' => $tx['nguoi_thuc_hien_sdt'],
                    'vai_tro' => $tx['nguoi_thuc_hien_vai_tro'],
                    'so_luot_nhap' => 0,
                    'sl_nhap' => 0,
                    'tien_nhap' => 0,
                    'so_luot_xuat' => 0,
                    'sl_xuat' => 0,
                    'tien_xuat' => 0,
                    'lan_cuoi' => $tx['thoi_gian'],
                ];
            }
            if ($tx['loai'] === 'NHAP') {
                $staffMap[$key]['so_luot_nhap']++;
                $staffMap[$key]['sl_nhap'] += $tx['so_luong'];
                $staffMap[$key]['tien_nhap'] += $tx['thanh_tien'];
            } else {
                $staffMap[$key]['so_luot_xuat']++;
                $staffMap[$key]['sl_xuat'] += $tx['so_luong'];
                $staffMap[$key]['tien_xuat'] += $tx['thanh_tien'];
            }
            if ($tx['thoi_gian'] > $staffMap[$key]['lan_cuoi']) {
                $staffMap[$key]['lan_cuoi'] = $tx['thoi_gian'];
            }
        }

        $summary = [
            'total_nhap_count' => $imports->count(),
            'total_nhap_qty' => (int) $imports->sum('so_luong'),
            'total_nhap_money' => (float) $imports->sum('thanh_tien'),
            'total_xuat_count' => $exports->count(),
            'total_xuat_qty' => (int) $exports->sum('so_luong'),
            'total_xuat_money' => (float) $exports->sum('thanh_tien'),
        ];

        return response()->json([
            'success' => true,
            'summary' => $summary,
            'staff_stats' => array_values($staffMap),
            'data' => $merged,
        ]);
    }

    /**
     * Dược sĩ xác nhận đã chuẩn bị xong đơn thuốc và gọi bệnh nhân lại quầy nhận thuốc.
     * POST /duoc/don-thuoc/{maDonThuoc}/goi-nhan-thuoc
     */
    public function goiNhanThuoc(Request $request, int $maDonThuoc)
    {
        $rx = DB::table('donthuoc as dt')
            ->join('lichkham as lk', 'dt.MaLichKham', '=', 'lk.MaLichKham')
            ->join('benhnhan as bn', 'lk.MaBenhNhan', '=', 'bn.MaBenhNhan')
            ->where('dt.MaDonThuoc', $maDonThuoc)
            ->whereNull('dt.deleted_at')
            ->select(
                'dt.MaDonThuoc',
                'dt.MaLichKham',
                'dt.trang_thai',
                'dt.nguon_cap_thuoc',
                'bn.MaTaiKhoan',
                DB::raw("TRIM(CONCAT(COALESCE(bn.ho,''), ' ', COALESCE(bn.ten,''))) as TenBenhNhan")
            )
            ->first();

        if (!$rx) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy đơn thuốc'], 404);
        }
        if (in_array($rx->trang_thai, ['da_cap', 'da_huy'], true)) {
            return response()->json(['success' => false, 'message' => 'Đơn thuốc đã cấp hoặc đã hủy'], 422);
        }

        DB::table('donthuoc')->where('MaDonThuoc', $maDonThuoc)->update([
            'trang_thai' => 'san_sang_nhan',
        ]);

        $quay = ($rx->nguon_cap_thuoc ?? '') === 'bhyt' ? 'Quầy phát thuốc BHYT' : 'Quầy phát thuốc Dịch vụ';
        if (!empty($rx->MaTaiKhoan)) {
            NotificationService::send(
                (int) $rx->MaTaiKhoan,
                'thong_bao_chung',
                "Mời nhận thuốc — Đơn #DT{$maDonThuoc}",
                "Đơn thuốc #DT{$maDonThuoc} đã chuẩn bị xong. Mời {$rx->TenBenhNhan} đến {$quay} để nhận thuốc.",
                true
            );
        }

        return response()->json([
            'success' => true,
            'message' => "Đã chuẩn bị xong & gọi {$rx->TenBenhNhan} lại {$quay} nhận thuốc",
            'data' => [
                'MaDonThuoc' => $maDonThuoc,
                'trang_thai' => 'san_sang_nhan',
                'TenBenhNhan' => $rx->TenBenhNhan,
                'quay' => $quay,
            ],
        ]);
    }
}
