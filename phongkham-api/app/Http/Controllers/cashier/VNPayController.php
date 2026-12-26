<?php

namespace App\Http\Controllers\cashier;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class VNPayController extends Controller
{
    private function tmnCode(): string
    {
        $val = config('services.vnpay.tmn_code') ?: env('VNPAY_TMN_CODE');
        if (!empty($val)) {
            return (string) $val;
        }
        if (app()->environment('local', 'testing') || str_contains($this->vnpUrl(), 'sandbox.vnpayment.vn')) {
            return 'NCXQSKDA';
        }
        throw new \RuntimeException('VNPAY_TMN_CODE chưa được cấu hình');
    }

    private function hashSecret(): string
    {
        $val = config('services.vnpay.hash_secret') ?: env('VNPAY_HASH_SECRET');
        if (!empty($val)) {
            return (string) $val;
        }
        if (app()->environment('local', 'testing') || str_contains($this->vnpUrl(), 'sandbox.vnpayment.vn')) {
            return '3JZUEQJSDQTNQE1I0S2XUKH4WHWNE8L8';
        }
        throw new \RuntimeException('VNPAY_HASH_SECRET chưa được cấu hình');
    }

    private function vnpUrl(): string
    {
        return (string) (config('services.vnpay.url') ?: env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'));
    }

    private function returnUrl(Request $request): string
    {
        $configured = config('services.vnpay.return_url') ?: env('VNPAY_RETURN_URL');
        return $configured ? (string) $configured : rtrim($request->getSchemeAndHttpHost(), '/') . '/vnpay/return';
    }

    private function sanitizeAppReturnUrl(?string $url): ?string
    {
        if (!$url) {
            return null;
        }
        $trimmed = trim($url);
        if (!preg_match('/^https?:\/\//i', $trimmed)) {
            return null;
        }
        return filter_var($trimmed, FILTER_VALIDATE_URL) ? $trimmed : null;
    }

    private function markInvoicePaid(int $maHoaDon, float $vnpAmount): array
    {
        return DB::transaction(function () use ($maHoaDon, $vnpAmount) {
            $hoaDon = DB::table('hoadon')
                ->where('MaHoaDon', $maHoaDon)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();
            if (!$hoaDon) {
                return ['ok' => false, 'code' => 'not_found'];
            }
            if ($hoaDon->TrangThai === 'paid') {
                return ['ok' => true, 'code' => 'already_paid'];
            }
            $isDeposit = ($hoaDon->LoaiHoaDon === 'dat_coc');
            $isCancelledInvoice = in_array(strtolower((string) $hoaDon->TrangThai), ['cancelled', 'da_huy'], true);

            if (in_array(strtolower((string) $hoaDon->TrangThai), ['da_hoan_tien', 'refunded'], true)) {
                return ['ok' => false, 'code' => 'invoice_cancelled'];
            }
            if ($isCancelledInvoice && !$isDeposit) {
                return ['ok' => false, 'code' => 'invoice_cancelled'];
            }

            $completedPaid = (float) DB::table('thanhtoan')
                ->where('MaHoaDon', $maHoaDon)
                ->whereIn('TrangThai', ['completed', 'paid', 'success'])
                ->sum('SoTien');

            $totalPayable = (float) ($hoaDon->SoTienPhaiTra ?? $hoaDon->TongTien ?? 0);
            $expected = max(0.0, $totalPayable - $completedPaid);
            if ($expected > 0 && abs($vnpAmount - $expected) > 1.0 && abs($vnpAmount - $totalPayable) > 1.0) {
                return ['ok' => false, 'code' => 'invalid_amount'];
            }

            // SUP-03A: Với hóa đơn cọc, khóa và kiểm tra lịch khám chưa bị hủy trước khi chốt tiền cọc
            if ($isDeposit && !empty($hoaDon->MaLichKham)) {
                $lk = DB::table('lichkham')
                    ->where('MaLichKham', $hoaDon->MaLichKham)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->first();

                if ($isCancelledInvoice || !$lk || in_array($lk->TrangThai, ['cancelled', 'rejected'], true)) {
                    // Ghi nhận giao dịch trễ để Thu ngân đối soát hoàn tiền thủ công (idempotent), KHÔNG đổi sang da_coc/confirmed
                    $lateKey = 'vnpay_late_hd_' . $maHoaDon;
                    $existsLate = DB::table('thanhtoan')
                        ->where('MaHoaDon', $maHoaDon)
                        ->where('khoa_idempotency', $lateKey)
                        ->exists();
                    if (!$existsLate) {
                        DB::table('thanhtoan')->insert([
                            'MaHoaDon' => $maHoaDon,
                            'MaThuNgan' => null,
                            'SoTien' => $vnpAmount,
                            'PhuongThuc' => 'vnpay',
                            'TrangThai' => 'can_hoan_tien',
                            'loai_giao_dich' => 'dat_coc_tre',
                            'khoa_idempotency' => $lateKey,
                            'ThoiDiem' => Carbon::now(),
                        ]);
                    }
                    DB::table('hoadon')
                        ->where('MaHoaDon', $maHoaDon)
                        ->update(['TrangThai' => 'can_hoan_tien']);

                    return ['ok' => false, 'code' => 'appointment_cancelled'];
                }
            }

            $idemKey = 'vnpay_hd_' . $maHoaDon;
            $dupTx = DB::table('thanhtoan')
                ->where('MaHoaDon', $maHoaDon)
                ->where('khoa_idempotency', $idemKey)
                ->exists();
            if (!$dupTx) {
                DB::table('thanhtoan')->insert([
                    'MaHoaDon' => $maHoaDon,
                    'MaThuNgan' => null,
                    'SoTien' => $vnpAmount,
                    'PhuongThuc' => 'vnpay',
                    'TrangThai' => 'completed',
                    'loai_giao_dich' => $isDeposit ? 'dat_coc' : 'thanh_toan',
                    'khoa_idempotency' => $idemKey,
                    'ThoiDiem' => Carbon::now(),
                ]);
            }

            DB::table('hoadon')
                ->where('MaHoaDon', $maHoaDon)
                ->update(['TrangThai' => 'paid']);

            if (!empty($hoaDon->MaLichKham)) {
                if ($isDeposit) {
                    $lk = DB::table('lichkham')->where('MaLichKham', $hoaDon->MaLichKham)->lockForUpdate()->first();
                    if ($lk && !in_array($lk->TrangThai, ['cancelled', 'rejected'], true)) {
                        DB::table('lichkham')
                            ->where('MaLichKham', $hoaDon->MaLichKham)
                            ->update([
                                'tien_coc' => $vnpAmount,
                                'trang_thai_coc' => 'da_coc',
                                'TrangThai' => $lk->TrangThai === 'pending' ? 'confirmed' : $lk->TrangThai,
                            ]);
                    }
                } else {
                    DB::table('lichkham')
                        ->where('MaLichKham', $hoaDon->MaLichKham)
                        ->update(['TrangThaiThanhToan' => 'paid']);
                }
            }

            return ['ok' => true, 'code' => 'paid'];
        });
    }

    /**
     * Tạo payload payment_url VNPay dùng chung cho hóa đơn thường & hóa đơn đặt cọc.
     */
    public function buildPaymentPayload(int $maHoaDonInt, float $amountVnd, Request $request, ?string $rawAppReturnUrl = null): array
    {
        $maHoaDon = (string) $maHoaDonInt;
        $soTien = (int) round($amountVnd * 100); // VNPay dùng đơn vị 100 VND
        $appReturnUrl = $this->sanitizeAppReturnUrl($rawAppReturnUrl);
        $vnp_TxnRef = $maHoaDon . '_' . time();

        if ($appReturnUrl) {
            Cache::put("vnpay_app_return_{$vnp_TxnRef}", $appReturnUrl, now()->addMinutes(30));
        }

        $inputData = [
            "vnp_Version" => "2.1.0",
            "vnp_TmnCode" => $this->tmnCode(),
            "vnp_Amount" => $soTien,
            "vnp_Command" => "pay",
            "vnp_CreateDate" => date('YmdHis'),
            "vnp_CurrCode" => "VND",
            "vnp_IpAddr" => $request->ip(),
            "vnp_Locale" => "vn",
            "vnp_OrderInfo" => "Thanh toan hoa don: " . $maHoaDon,
            "vnp_OrderType" => "other",
            "vnp_ReturnUrl" => $this->returnUrl($request),
            "vnp_TxnRef" => $vnp_TxnRef,
        ];

        ksort($inputData);
        $query = "";
        $i = 0;
        $hashdata = "";
        foreach ($inputData as $key => $value) {
            if ($i == 1) {
                $hashdata .= "&" . urlencode($key) . "=" . urlencode($value);
            } else {
                $hashdata .= urlencode($key) . "=" . urlencode($value);
                $i = 1;
            }
            $query .= urlencode($key) . "=" . urlencode($value) . '&';
        }

        $vnp_Url = $this->vnpUrl() . "?" . $query . 'vnp_SecureHash=' . hash_hmac('sha512', $hashdata, $this->hashSecret());

        return [
            'payment_url' => $vnp_Url,
            'vnp_TxnRef' => $vnp_TxnRef,
            'MaHoaDon' => $maHoaDon,
            'SoTien' => $amountVnd,
        ];
    }

    /**
     * Tạo payment link VNPay
     * POST /vnpay/create-payment
     */
    public function createPayment(Request $request)
    {
        try {
            $validated = $request->validate([
                'maHoaDon' => 'required',
                'soTien' => 'nullable|numeric|min:1000',
                'app_return_url' => 'nullable|string|max:500',
            ]);

            $maHoaDonInt = (int) $validated['maHoaDon'];
            $hoaDon = DB::table('hoadon')
                ->where('MaHoaDon', $maHoaDonInt)
                ->whereNull('deleted_at')
                ->first();

            if (!$hoaDon) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy hóa đơn'], 404);
            }

            if ($hoaDon->TrangThai === 'paid') {
                return response()->json(['success' => false, 'message' => 'Hóa đơn này đã được thanh toán'], 422);
            }
            if ($hoaDon->TrangThai === 'can_hoan_tien') {
                return response()->json(['success' => false, 'message' => 'Hóa đơn này đang chờ đối soát hoàn tiền, không thể thanh toán lại'], 422);
            }
            if (in_array(strtolower((string) $hoaDon->TrangThai), ['cancelled', 'da_huy', 'da_hoan_tien', 'refunded'], true)) {
                return response()->json(['success' => false, 'message' => 'Hóa đơn này đã bị hủy hoặc đã hoàn tiền, không thể thanh toán'], 422);
            }
            if ($hoaDon->LoaiHoaDon === 'dat_coc' && !empty($hoaDon->MaLichKham)) {
                $lk = DB::table('lichkham')
                    ->where('MaLichKham', $hoaDon->MaLichKham)
                    ->whereNull('deleted_at')
                    ->first();
                if (!$lk || in_array(strtolower((string) ($lk->TrangThai ?? '')), ['cancelled', 'rejected'], true)) {
                    return response()->json(['success' => false, 'message' => 'Lịch khám liên quan đã bị hủy, không thể thanh toán tiền cọc'], 422);
                }
            }

            $account = $request->attributes->get('auth_account');
            $role = strtolower((string) ($account->VaiTro ?? ''));
            if ($account && !in_array($role, ['admin', 'cashier', 'thungan', 'thu_ngan', 'nhanvien', 'checkin'], true)) {
                $ownBnIds = DB::table('benhnhan')
                    ->where('MaTaiKhoan', $account->MaTaiKhoan)
                    ->whereNull('deleted_at')
                    ->whereNull('ngay_go_lien_ket')
                    ->pluck('MaBenhNhan')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                if (!in_array((int) $hoaDon->MaBenhNhan, $ownBnIds, true)) {
                    return response()->json(['success' => false, 'message' => 'Bạn không có quyền thanh toán hóa đơn này'], 403);
                }
            }

            // Luôn lấy số tiền còn lại phải trả từ DB, không tin số tiền do client gửi lên (hỗ trợ thanh_toan_1_phan)
            $totalPayable = (float) ($hoaDon->SoTienPhaiTra ?? $hoaDon->TongTien ?? 0);
            $completedPaid = (float) DB::table('thanhtoan')
                ->where('MaHoaDon', $maHoaDonInt)
                ->whereIn('TrangThai', ['completed', 'paid', 'success'])
                ->sum('SoTien');
            $amountVnd = max(0.0, $totalPayable - $completedPaid);
            if ($amountVnd < 1000) {
                return response()->json(['success' => false, 'message' => 'Số tiền còn lại của hóa đơn không hợp lệ hoặc đã thanh toán đủ'], 422);
            }

            $maHoaDon = (string) $maHoaDonInt;
            $soTien = (int) round($amountVnd * 100); // VNPay dùng đơn vị 100 VND
            $appReturnUrl = $this->sanitizeAppReturnUrl($validated['app_return_url'] ?? null);

            $vnp_TxnRef = $maHoaDon . '_' . time();

            // Cache app return URL để dùng khi VNPay redirect về
            if ($appReturnUrl) {
                Cache::put("vnpay_app_return_{$vnp_TxnRef}", $appReturnUrl, now()->addMinutes(30));
            }
            $vnp_OrderInfo = "Thanh toan hoa don: " . $maHoaDon;

            $inputData = array(
                "vnp_Version" => "2.1.0",
                "vnp_TmnCode" => $this->tmnCode(),
                "vnp_Amount" => $soTien,
                "vnp_Command" => "pay",
                "vnp_CreateDate" => date('YmdHis'),
                "vnp_CurrCode" => "VND",
                "vnp_IpAddr" => $request->ip(),
                "vnp_Locale" => "vn",
                "vnp_OrderInfo" => $vnp_OrderInfo,
                "vnp_OrderType" => "other",
                "vnp_ReturnUrl" => $this->returnUrl($request),
                "vnp_TxnRef" => $vnp_TxnRef,
            );

            ksort($inputData);
            $query = "";
            $i = 0;
            $hashdata = "";
            foreach ($inputData as $key => $value) {
                if ($i == 1) {
                    $hashdata .= "&" . urlencode($key) . "=" . urlencode($value);
                } else {
                    $hashdata .= urlencode($key) . "=" . urlencode($value);
                    $i = 1;
                }
                $query .= urlencode($key) . "=" . urlencode($value) . '&';
            }

            $vnp_Url = $this->vnpUrl() . "?" . $query;
            $vnpSecureHash = hash_hmac('sha512', $hashdata, $this->hashSecret());
            $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;

            return response()->json([
                'success' => true,
                'data' => [
                    'payment_url' => $vnp_Url,
                    'vnp_TxnRef' => $vnp_TxnRef,
                    'MaHoaDon' => $maHoaDon,
                    'SoTien' => $amountVnd,
                ]
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Kiểm tra trạng thái thanh toán hóa đơn
     * POST /vnpay/verify-payment
     */
    public function verifyPayment(Request $request)
    {
        $validated = $request->validate([
            'maHoaDon' => 'required',
        ]);

        $hoaDon = DB::table('hoadon')
            ->where('MaHoaDon', (int) $validated['maHoaDon'])
            ->whereNull('deleted_at')
            ->first();

        if (!$hoaDon) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy hóa đơn'], 404);
        }

        $account = $request->attributes->get('auth_account');
        $role = strtolower((string) ($account->VaiTro ?? ''));
        if ($account && !in_array($role, ['admin', 'cashier', 'thungan', 'thu_ngan', 'nhanvien', 'checkin'], true)) {
            $ownBnIds = DB::table('benhnhan')
                ->where('MaTaiKhoan', $account->MaTaiKhoan)
                ->whereNull('deleted_at')
                ->whereNull('ngay_go_lien_ket')
                ->pluck('MaBenhNhan')
                ->map(fn ($id) => (int) $id)
                ->all();
            if (!in_array((int) $hoaDon->MaBenhNhan, $ownBnIds, true)) {
                return response()->json(['success' => false, 'message' => 'Bạn không có quyền xem hóa đơn này'], 403);
            }
        }

        $completedPaid = (float) DB::table('thanhtoan')
            ->where('MaHoaDon', $hoaDon->MaHoaDon)
            ->whereIn('TrangThai', ['completed', 'paid', 'success'])
            ->sum('SoTien');
        $latestTx = DB::table('thanhtoan')
            ->where('MaHoaDon', $hoaDon->MaHoaDon)
            ->orderByDesc('ThoiDiem')
            ->first();
        $totalPayable = (float) ($hoaDon->SoTienPhaiTra ?? $hoaDon->TongTien ?? 0);
        $conLai = $hoaDon->TrangThai === 'paid' ? 0.0 : max(0.0, $totalPayable - $completedPaid);

        return response()->json([
            'success' => true,
            'data' => [
                'MaHoaDon' => $hoaDon->MaHoaDon,
                'TrangThai' => $hoaDon->TrangThai,
                'paid' => $hoaDon->TrangThai === 'paid',
                'SoTienPhaiTra' => $totalPayable,
                'DaThanhToan' => $hoaDon->TrangThai === 'paid' ? max($completedPaid, $totalPayable) : $completedPaid,
                'ConLai' => $conLai,
                'PhuongThuc' => $latestTx->PhuongThuc ?? null,
                'ThoiDiemThanhToan' => $latestTx->ThoiDiem ?? null,
            ],
        ]);
    }

    /**
     * Return URL - Người dùng quay lại từ VNPay
     * GET /vnpay/return
     */
    public function handleReturn(Request $request)
    {
        try {
            $vnp_SecureHash = (string) $request->get('vnp_SecureHash', '');
            $vnp_HashSecret = $this->hashSecret();

            $inputData = $request->all();
            unset($inputData['vnp_SecureHash'], $inputData['vnp_SecureHashType']);
            ksort($inputData);

            $hashdata = "";
            $i = 0;
            foreach ($inputData as $key => $value) {
                if ($i == 1) {
                    $hashdata .= "&" . urlencode($key) . "=" . urlencode($value);
                } else {
                    $hashdata .= urlencode($key) . "=" . urlencode($value);
                    $i = 1;
                }
            }

            $secureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);

            $vnp_TxnRef = (string) $request->get('vnp_TxnRef', '');
            $vnp_ResponseCode = (string) $request->get('vnp_ResponseCode', '');
            $vnp_TmnCodeReq = (string) $request->get('vnp_TmnCode', '');
            $vnp_Amount = $request->get('vnp_Amount') ? ((int) $request->get('vnp_Amount')) / 100 : 0;

            $appReturnUrl = $this->sanitizeAppReturnUrl(Cache::get("vnpay_app_return_{$vnp_TxnRef}"));

            if (hash_equals($secureHash, $vnp_SecureHash) && $vnp_TmnCodeReq === $this->tmnCode()) {
                if ($vnp_ResponseCode === "00") {
                    $parts = explode('_', $vnp_TxnRef);
                    $maHoaDonInt = (int) ($parts[0] ?? 0);
                    $maHoaDonSafe = htmlspecialchars((string) $maHoaDonInt, ENT_QUOTES, 'UTF-8');

                    $payResult = $this->markInvoicePaid($maHoaDonInt, $vnp_Amount);
                    Cache::forget("vnpay_app_return_{$vnp_TxnRef}");

                    if (empty($payResult['ok'])) {
                        $errMsg = ($payResult['code'] ?? '') === 'appointment_cancelled'
                            ? 'Lịch khám đã bị hủy trước khi thanh toán hoàn tất. Giao dịch đã được ghi nhận để quầy Thu ngân đối soát hoàn tiền.'
                            : 'Số tiền thanh toán không khớp hoặc hóa đơn không tồn tại.';
                        return response('<html><body style="font-family:sans-serif;text-align:center;padding:60px">
                            <h2 style="color:#e53935">✗ Không thể xác nhận hóa đơn</h2>
                            <p>' . htmlspecialchars($errMsg, ENT_QUOTES, 'UTF-8') . '</p>
                        </body></html>', 400);
                    }

                    $sep = ($appReturnUrl && str_contains($appReturnUrl, '?')) ? '&' : '?';
                    $redirectUrlRaw = $appReturnUrl ? $appReturnUrl . $sep . 'payment=success&maHoaDon=' . $maHoaDonInt : null;
                    $redirectUrlHtml = $redirectUrlRaw ? htmlspecialchars($redirectUrlRaw, ENT_QUOTES, 'UTF-8') : null;
                    $redirectUrlJs = $redirectUrlRaw ? json_encode($redirectUrlRaw) : null;

                    return response('<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Thanh toán thành công</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    background: linear-gradient(135deg, #e8f5e9 0%, #f1f8e9 100%);
    min-height: 100vh;
    display: flex; align-items: center; justify-content: center;
  }
  .card {
    background: white;
    border-radius: 24px;
    padding: 48px 40px;
    text-align: center;
    box-shadow: 0 20px 60px rgba(0,0,0,0.08);
    max-width: 400px; width: 90%;
  }
  .icon {
    width: 80px; height: 80px;
    background: #43A047;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 24px;
    font-size: 40px;
  }
  h2 { color: #1b5e20; font-size: 24px; margin-bottom: 12px; }
  .invoice { color: #555; font-size: 16px; margin-bottom: 8px; }
  .amount { color: #43A047; font-size: 22px; font-weight: bold; margin-bottom: 24px; }
  .countdown-wrap { color: #888; font-size: 14px; margin-bottom: 20px; }
  .countdown { font-weight: bold; color: #43A047; font-size: 18px; }
  .progress {
    width: 100%; height: 4px;
    background: #e8f5e9;
    border-radius: 2px; overflow: hidden;
  }
  .progress-bar {
    height: 100%; background: #43A047;
    width: 100%; border-radius: 2px;
    transition: width linear;
  }
  .btn {
    display: inline-block; margin-top: 20px;
    padding: 12px 28px; background: #43A047; color: white;
    border-radius: 12px; text-decoration: none; font-weight: 600;
    font-size: 15px;
  }
</style>
</head>
<body>
<div class="card">
  <div class="icon">✓</div>
  <h2>Thanh toán thành công!</h2>
  <p class="invoice">Hóa đơn <b>#' . $maHoaDonSafe . '</b></p>
  <div class="countdown-wrap">
    Tự động quay lại ứng dụng sau <span class="countdown" id="cd">5</span> giây
  </div>
  <div class="progress"><div class="progress-bar" id="bar"></div></div>
  ' . ($redirectUrlHtml ? '<a class="btn" href="' . $redirectUrlHtml . '">Quay lại ngay</a>' : '') . '
</div>
<script>
  var seconds = 5;
  var bar = document.getElementById("bar");
  var cd = document.getElementById("cd");
  bar.style.transition = "width " + seconds + "s linear";
  setTimeout(function() { bar.style.width = "0%"; }, 50);
  var timer = setInterval(function() {
    seconds--;
    cd.textContent = seconds;
    if (seconds <= 0) {
      clearInterval(timer);
      ' . ($redirectUrlJs ? 'window.location.href = ' . $redirectUrlJs . ';' : 'window.close();') . '
    }
  }, 1000);
</script>
</body>
</html>');
                } else {
                    $failUrlHtml = $appReturnUrl ? htmlspecialchars($appReturnUrl . '?payment=failed', ENT_QUOTES, 'UTF-8') : null;
                    return response('<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Thanh toán thất bại</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    background: linear-gradient(135deg, #ffebee 0%, #fce4ec 100%);
    min-height: 100vh;
    display: flex; align-items: center; justify-content: center;
  }
  .card {
    background: white; border-radius: 24px;
    padding: 48px 40px; text-align: center;
    box-shadow: 0 20px 60px rgba(0,0,0,0.08);
    max-width: 400px; width: 90%;
  }
  .icon {
    width: 80px; height: 80px; background: #e53935;
    border-radius: 50%; display: flex; align-items: center;
    justify-content: center; margin: 0 auto 24px; font-size: 40px;
  }
  h2 { color: #b71c1c; font-size: 24px; margin-bottom: 12px; }
  p { color: #555; font-size: 15px; margin-bottom: 24px; }
  .btn {
    display: inline-block; padding: 12px 28px;
    background: #e53935; color: white; border-radius: 12px;
    text-decoration: none; font-weight: 600; font-size: 15px;
  }
</style>
</head>
<body>
<div class="card">
  <div class="icon">✗</div>
  <h2>Thanh toán thất bại</h2>
  <p>Giao dịch không thành công. Vui lòng thử lại.</p>
  ' . ($failUrlHtml ? '<a class="btn" href="' . $failUrlHtml . '">Quay lại ứng dụng</a>' : '<a class="btn" href="javascript:window.close()">Đóng trang này</a>') . '
</div>
</body>
</html>');
                }
            } else {
                return response('<html><body style="font-family:sans-serif;text-align:center;padding:60px">
                    <h2 style="color:#e53935">✗ Chữ ký không hợp lệ</h2>
                    <p>Vui lòng quay lại ứng dụng.</p>
                </body></html>', 400);
            }
        } catch (\Exception $e) {
            return response('<html><body style="font-family:sans-serif;text-align:center;padding:60px">
                <h2 style="color:#e53935">✗ Lỗi hệ thống</h2>
                <p>Vui lòng quay lại ứng dụng.</p>
            </body></html>', 500);
        }
    }

    /**
     * IPN Callback - VNPay gửi thông báo thanh toán
     * POST /vnpay/ipn
     */
    public function handleIPN(Request $request)
    {
        try {
            $vnp_SecureHash = (string) $request->get('vnp_SecureHash', '');
            $vnp_HashSecret = $this->hashSecret();

            $inputData = $request->all();
            unset($inputData['vnp_SecureHash'], $inputData['vnp_SecureHashType']);
            ksort($inputData);

            $hashdata = "";
            $i = 0;
            foreach ($inputData as $key => $value) {
                if ($i == 1) {
                    $hashdata .= "&" . urlencode($key) . "=" . urlencode($value);
                } else {
                    $hashdata .= urlencode($key) . "=" . urlencode($value);
                    $i = 1;
                }
            }

            $secureHash = hash_hmac('sha512', $hashdata, $vnp_HashSecret);

            $vnp_TmnCodeReq = (string) $request->get('vnp_TmnCode', '');
            if (!hash_equals($secureHash, $vnp_SecureHash) || $vnp_TmnCodeReq !== $this->tmnCode()) {
                return response()->json(['RspCode' => '97', 'Message' => 'Invalid signature or terminal']);
            }

            $vnp_TxnRef = (string) $request->get('vnp_TxnRef', '');
            $vnp_ResponseCode = (string) $request->get('vnp_ResponseCode', '');
            $vnp_Amount = $request->get('vnp_Amount') ? ((int) $request->get('vnp_Amount')) / 100 : 0;

            if ($vnp_ResponseCode === "00") {
                $parts = explode('_', $vnp_TxnRef);
                $maHoaDonInt = (int) ($parts[0] ?? 0);

                $payResult = $this->markInvoicePaid($maHoaDonInt, $vnp_Amount);
                if (empty($payResult['ok'])) {
                    if (($payResult['code'] ?? '') === 'appointment_cancelled') {
                        return response()->json(['RspCode' => '02', 'Message' => 'Appointment already cancelled; flagged for manual refund reconciliation']);
                    }
                    return response()->json(['RspCode' => '04', 'Message' => 'Invalid amount or order not found']);
                }

                return response()->json(['RspCode' => '00', 'Message' => 'Confirm Success']);
            } else {
                return response()->json(['RspCode' => '01', 'Message' => 'Payment failed']);
            }
        } catch (\Exception $e) {
            return response()->json(['RspCode' => '99', 'Message' => 'System error']);
        }
    }
}


