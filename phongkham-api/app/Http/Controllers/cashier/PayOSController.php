<?php

namespace App\Http\Controllers\cashier;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class PayOSController extends Controller
{
    private function clientId(): string
    {
        return trim((string) (config('services.payos.client_id') ?: env('PAYOS_CLIENT_ID', '')));
    }

    private function apiKey(): string
    {
        return trim((string) (config('services.payos.api_key') ?: env('PAYOS_API_KEY', '')));
    }

    private function checksumKey(): string
    {
        return trim((string) (config('services.payos.checksum_key') ?: env('PAYOS_CHECKSUM_KEY', '')));
    }

    private function apiBaseUrl(): string
    {
        return rtrim((string) (config('services.payos.api_url') ?: env('PAYOS_API_URL', 'https://api-merchant.payos.vn')), '/');
    }

    private function hasLiveCredentials(): bool
    {
        return $this->clientId() !== '' && $this->apiKey() !== '' && $this->checksumKey() !== '';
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

    private function generateOrderCode(int $maHoaDon): int
    {
        // PayOS orderCode là số nguyên dương <= 9007199254740991
        return (int) ($maHoaDon . substr((string) round(microtime(true) * 100), -5));
    }

    private function signCreatePayload(int $amount, string $cancelUrl, string $description, int $orderCode, string $returnUrl): string
    {
        $raw = "amount={$amount}&cancelUrl={$cancelUrl}&description={$description}&orderCode={$orderCode}&returnUrl={$returnUrl}";
        return hash_hmac('sha256', $raw, $this->checksumKey());
    }

    private function signDataArray(array $data): string
    {
        ksort($data);
        $parts = [];
        foreach ($data as $k => $v) {
            if ($v === null) {
                $v = '';
            } elseif (is_array($v)) {
                $v = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif (is_bool($v)) {
                $v = $v ? 'true' : 'false';
            }
            $parts[] = "{$k}={$v}";
        }
        return hash_hmac('sha256', implode('&', $parts), $this->checksumKey());
    }

    /**
     * Chốt thanh toán hóa đơn qua PayOS (idempotent, có kiểm tra hủy lịch & số tiền).
     */
    private function markInvoicePaid(int $maHoaDon, float $paidAmount, ?string $orderCodeRef = null): array
    {
        return DB::transaction(function () use ($maHoaDon, $paidAmount, $orderCodeRef) {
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
            if ($expected > 0 && abs($paidAmount - $expected) > 1.0 && abs($paidAmount - $totalPayable) > 1.0) {
                return ['ok' => false, 'code' => 'invalid_amount'];
            }

            if ($isDeposit && !empty($hoaDon->MaLichKham)) {
                $lk = DB::table('lichkham')
                    ->where('MaLichKham', $hoaDon->MaLichKham)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->first();

                if ($isCancelledInvoice || !$lk || in_array($lk->TrangThai, ['cancelled', 'rejected'], true)) {
                    $lateKey = 'payos_late_hd_' . $maHoaDon;
                    $existsLate = DB::table('thanhtoan')
                        ->where('MaHoaDon', $maHoaDon)
                        ->where('khoa_idempotency', $lateKey)
                        ->exists();
                    if (!$existsLate) {
                        DB::table('thanhtoan')->insert([
                            'MaHoaDon' => $maHoaDon,
                            'MaThuNgan' => null,
                            'SoTien' => $paidAmount,
                            'PhuongThuc' => 'payos',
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

            $idemKey = 'payos_hd_' . $maHoaDon;
            $existsPay = DB::table('thanhtoan')
                ->where('MaHoaDon', $maHoaDon)
                ->where('khoa_idempotency', $idemKey)
                ->exists();

            if (!$existsPay) {
                DB::table('thanhtoan')->insert([
                    'MaHoaDon' => $maHoaDon,
                    'MaThuNgan' => null,
                    'SoTien' => $paidAmount,
                    'PhuongThuc' => 'payos',
                    'TrangThai' => 'completed',
                    'loai_giao_dich' => $isDeposit ? 'dat_coc' : 'thanh_toan',
                    'khoa_idempotency' => $idemKey,
                    'ThoiDiem' => Carbon::now(),
                ]);
            }

            DB::table('hoadon')
                ->where('MaHoaDon', $maHoaDon)
                ->update(['TrangThai' => 'paid']);

            if ($isDeposit && !empty($hoaDon->MaLichKham)) {
                $lk = DB::table('lichkham')->where('MaLichKham', $hoaDon->MaLichKham)->lockForUpdate()->first();
                if ($lk) {
                    DB::table('lichkham')
                        ->where('MaLichKham', $hoaDon->MaLichKham)
                        ->update([
                            'tien_coc' => $totalPayable,
                            'trang_thai_coc' => 'da_coc',
                            'TrangThai' => $lk->TrangThai === 'pending' ? 'confirmed' : $lk->TrangThai,
                        ]);
                }
            } elseif (!empty($hoaDon->MaLichKham)) {
                DB::table('lichkham')
                    ->where('MaLichKham', $hoaDon->MaLichKham)
                    ->update(['TrangThaiThanhToan' => 'paid']);
            }

            if ($hoaDon->LoaiHoaDon === 'goi_kham') {
                DB::table('dang_ky_goi_kham')
                    ->where('ma_hoa_don', $maHoaDon)
                    ->where('trang_thai', 'cho_thanh_toan')
                    ->update(['trang_thai' => 'da_thanh_toan', 'updated_at' => now()]);
            }

            if ($hoaDon->LoaiHoaDon === 'tam_ung_noi_tru') {
                DB::table('tam_ung_noi_tru')
                    ->where('MaHoaDon', $maHoaDon)
                    ->whereIn('trang_thai', ['cho_thu', 'pending'])
                    ->update(['trang_thai' => 'da_thu', 'updated_at' => now()]);
            }

            try {
                $bn = DB::table('benhnhan')
                    ->where('MaBenhNhan', $hoaDon->MaBenhNhan)
                    ->first(['MaTaiKhoan', 'ho', 'ten']);
                $bnName = trim(($bn->ho ?? '') . ' ' . ($bn->ten ?? '')) ?: "BN #{$hoaDon->MaBenhNhan}";
                $amtFmt = number_format($paidAmount, 0, ',', '.') . ' đ';

                $cashierIds = DB::table('taikhoan')
                    ->whereIn('VaiTro', ['thungan', 'thu_ngan'])
                    ->where('trangthaihoatdong', 'active')
                    ->pluck('MaTaiKhoan');
                foreach ($cashierIds as $cAccId) {
                    \App\Services\NotificationService::send(
                        (int) $cAccId,
                        'thanh_toan_qr',
                        "Bệnh nhân đã thanh toán QR #{$maHoaDon}",
                        "Bệnh nhân {$bnName} vừa thanh toán {$amtFmt} cho hóa đơn #{$maHoaDon} qua mã QR PayOS.",
                        true
                    );
                }

                if ($bn && !empty($bn->MaTaiKhoan)) {
                    \App\Services\NotificationService::send(
                        (int) $bn->MaTaiKhoan,
                        'hoa_don',
                        'Xác nhận thanh toán PayOS thành công',
                        "Đã thanh toán thành công {$amtFmt} cho hóa đơn #{$maHoaDon} qua PayOS VietQR."
                    );
                }

                if (!empty($hoaDon->MaLichKham) && !in_array($hoaDon->LoaiHoaDon, ['can_lam_sang', 'dat_coc'], true)) {
                    $rx = DB::table('donthuoc')
                        ->where('MaLichKham', $hoaDon->MaLichKham)
                        ->whereNull('deleted_at')
                        ->whereNotIn('trang_thai', ['da_cap', 'da_huy'])
                        ->whereRaw("COALESCE(nguon_cap_thuoc, 'tu_tuc_benh_vien') != 'mua_ngoai'")
                        ->orderByDesc('MaDonThuoc')
                        ->first(['MaDonThuoc']);
                    if ($rx) {
                        \App\Services\NotificationService::sendToRole(
                            'duocsi',
                            'don_thuoc_da_thanh_toan',
                            "Đơn thuốc #DT{$rx->MaDonThuoc} đã thanh toán",
                            "Bệnh nhân {$bnName} đã thanh toán {$amtFmt} (HĐ #{$maHoaDon}). Vui lòng chuẩn bị thuốc theo thứ tự và bấm gọi nhận thuốc."
                        );
                    }
                }
            } catch (\Throwable $e) {
            }

            return ['ok' => true, 'code' => 'paid', 'orderCode' => $orderCodeRef];
        });
    }

    /**
     * Chọn IP LAN thực (ưu tiên 192.168.x.x / 10.x.x.x, tránh adapter ảo WSL/Hyper-V 172.16-31.x.x)
     * để điện thoại cùng Wi-Fi quét được QR Sandbox.
     */
    private function resolveLanIp(): ?string
    {
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (is_string($appHost) && filter_var($appHost, FILTER_VALIDATE_IP) && !str_starts_with($appHost, '127.')) {
            return $appHost;
        }

        $ips = @gethostbynamel(gethostname()) ?: [];
        foreach (['192.168.', '10.'] as $prefix) {
            foreach ($ips as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && str_starts_with($ip, $prefix)) {
                    return $ip;
                }
            }
        }
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && !str_starts_with($ip, '127.')) {
                return $ip;
            }
        }

        return null;
    }

    /**
     * Tạo payload payment_url PayOS dùng chung cho hóa đơn thường, CLS, gói khám, tạm ứng & đặt cọc.
     */
    public function buildPaymentPayload(int $maHoaDon, float $amountVnd, Request $request, ?string $rawAppReturnUrl = null): array
    {
        $amount = max(1000, (int) round($amountVnd));
        $orderCode = $this->generateOrderCode($maHoaDon);
        $description = mb_substr("HD {$maHoaDon}", 0, 25);

        $host = rtrim($request->getSchemeAndHttpHost(), '/');
        $returnUrl = (string) (config('services.payos.return_url') ?: env('PAYOS_RETURN_URL') ?: "{$host}/payos/return");
        $cancelUrl = (string) (config('services.payos.cancel_url') ?: env('PAYOS_CANCEL_URL') ?: "{$host}/payos/cancel");

        $appReturnUrl = $this->sanitizeAppReturnUrl($rawAppReturnUrl);
        if ($appReturnUrl) {
            Cache::put("payos_app_return_{$orderCode}", $appReturnUrl, now()->addMinutes(30));
        }
        Cache::put("payos_order_map_{$orderCode}", [
            'maHoaDon' => $maHoaDon,
            'amount' => $amount,
        ], now()->addHours(2));

        if (!$this->hasLiveCredentials()) {
            if (!app()->environment('local', 'testing')) {
                throw new \RuntimeException('PAYOS_CLIENT_ID / PAYOS_API_KEY / PAYOS_CHECKSUM_KEY chưa được cấu hình');
            }
            $sandboxUrl = "{$host}/payos/sandbox/{$orderCode}";
            $lanIp = $this->resolveLanIp();
            $qrHost = ($lanIp !== null)
                ? ($request->getScheme() . '://' . $lanIp . ($request->getPort() && !in_array((int) $request->getPort(), [80, 443], true) ? ':' . $request->getPort() : ''))
                : $host;
            $qrScanUrl = "{$qrHost}/payos/sandbox/{$orderCode}";
            return [
                'payment_url' => $sandboxUrl,
                'orderCode' => $orderCode,
                'qrCode' => $qrScanUrl,
                'sandbox_mode' => true,
            ];
        }

        $payload = [
            'orderCode' => $orderCode,
            'amount' => $amount,
            'description' => $description,
            'returnUrl' => $returnUrl,
            'cancelUrl' => $cancelUrl,
            'signature' => $this->signCreatePayload($amount, $cancelUrl, $description, $orderCode, $returnUrl),
        ];

        $res = Http::timeout(15)->withHeaders([
            'x-client-id' => $this->clientId(),
            'x-api-key' => $this->apiKey(),
            'Content-Type' => 'application/json',
        ])->post($this->apiBaseUrl() . '/v2/payment-requests', $payload);

        $json = $res->json() ?: [];
        if (!$res->ok() || ($json['code'] ?? '') !== '00' || empty($json['data']['checkoutUrl'])) {
            $errMsg = $json['desc'] ?? $json['message'] ?? ('PayOS HTTP ' . $res->status());
            throw new \RuntimeException('Không tạo được cổng PayOS: ' . $errMsg);
        }

        return [
            'payment_url' => $json['data']['checkoutUrl'],
            'orderCode' => $orderCode,
            'qrCode' => $json['data']['qrCode'] ?? null,
            'paymentLinkId' => $json['data']['paymentLinkId'] ?? null,
            'sandbox_mode' => false,
        ];
    }

    private function canAccessInvoice($authAccount, $hoaDon): bool
    {
        if (!$authAccount) {
            return false;
        }
        $role = strtolower((string) ($authAccount->VaiTro ?? ''));
        if (in_array($role, ['admin', 'cashier', 'thungan', 'thu_ngan', 'nhanvien', 'checkin'], true)) {
            return true;
        }
        $ownBnIds = DB::table('benhnhan')
            ->where('MaTaiKhoan', $authAccount->MaTaiKhoan)
            ->whereNull('deleted_at')
            ->whereNull('ngay_go_lien_ket')
            ->pluck('MaBenhNhan')
            ->map(fn ($id) => (int) $id)
            ->all();

        return in_array((int) $hoaDon->MaBenhNhan, $ownBnIds, true);
    }

    /**
     * POST /payos/create-payment
     */
    public function createPayment(Request $request)
    {
        try {
            $validated = $request->validate([
                'maHoaDon' => 'required|integer|exists:hoadon,MaHoaDon',
                'app_return_url' => 'nullable|url|max:500',
            ]);

            $maHoaDon = (int) $validated['maHoaDon'];
            $hoaDon = DB::table('hoadon')
                ->where('MaHoaDon', $maHoaDon)
                ->whereNull('deleted_at')
                ->first();

            if (!$hoaDon) {
                return response()->json(['success' => false, 'message' => 'Hóa đơn không tồn tại'], 404);
            }

            $authAccount = $request->attributes->get('auth_account');
            if (!$authAccount) {
                return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
            }
            if (!$this->canAccessInvoice($authAccount, $hoaDon)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn không có quyền thanh toán hóa đơn của bệnh nhân khác',
                ], 403);
            }

            if ($hoaDon->TrangThai === 'paid') {
                return response()->json(['success' => false, 'message' => 'Hóa đơn đã được thanh toán'], 400);
            }

            $completedPaid = (float) DB::table('thanhtoan')
                ->where('MaHoaDon', $maHoaDon)
                ->whereIn('TrangThai', ['completed', 'paid', 'success'])
                ->sum('SoTien');
            $totalPayable = (float) ($hoaDon->SoTienPhaiTra ?? $hoaDon->TongTien ?? 0);
            $amountVnd = max(0.0, $totalPayable - $completedPaid);

            if ($amountVnd <= 0) {
                return response()->json(['success' => false, 'message' => 'Hóa đơn không còn số dư cần thanh toán'], 400);
            }

            $payload = $this->buildPaymentPayload($maHoaDon, $amountVnd, $request, $validated['app_return_url'] ?? null);

            return response()->json([
                'success' => true,
                'message' => 'Tạo liên kết thanh toán PayOS thành công',
                'data' => [
                    'payment_url' => $payload['payment_url'],
                    'orderCode' => $payload['orderCode'],
                    'qrCode' => $payload['qrCode'] ?? null,
                    'sandbox_mode' => $payload['sandbox_mode'] ?? false,
                    'amount' => $amountVnd,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi tạo thanh toán PayOS: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * POST /payos/verify-payment
     */
    public function verifyPayment(Request $request)
    {
        try {
            $validated = $request->validate([
                'maHoaDon' => 'required|integer',
                'orderCode' => 'nullable',
            ]);

            $maHoaDon = (int) $validated['maHoaDon'];
            $hoaDon = DB::table('hoadon')
                ->where('MaHoaDon', $maHoaDon)
                ->whereNull('deleted_at')
                ->first();

            if (!$hoaDon) {
                return response()->json(['success' => false, 'message' => 'Hóa đơn không tồn tại'], 404);
            }

            $authAccount = $request->attributes->get('auth_account');
            if (!$authAccount) {
                return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
            }
            if (!$this->canAccessInvoice($authAccount, $hoaDon)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Bạn không có quyền kiểm tra hóa đơn của bệnh nhân khác',
                ], 403);
            }

            if ($hoaDon->TrangThai !== 'paid' && !empty($validated['orderCode']) && $this->hasLiveCredentials()) {
                $orderCode = (string) $validated['orderCode'];
                $res = Http::timeout(10)->withHeaders([
                    'x-client-id' => $this->clientId(),
                    'x-api-key' => $this->apiKey(),
                ])->get($this->apiBaseUrl() . '/v2/payment-requests/' . urlencode($orderCode));

                $json = $res->json() ?: [];
                if ($res->ok() && ($json['code'] ?? '') === '00' && strtoupper((string) ($json['data']['status'] ?? '')) === 'PAID') {
                    $paidAmt = (float) ($json['data']['amountPaid'] ?? $json['data']['amount'] ?? 0);
                    $this->markInvoicePaid($maHoaDon, $paidAmt, $orderCode);
                    $hoaDon = DB::table('hoadon')->where('MaHoaDon', $maHoaDon)->first();
                }
            }

            $thanhToan = DB::table('thanhtoan')
                ->where('MaHoaDon', $maHoaDon)
                ->orderByDesc('MaThanhToan')
                ->first();

            return response()->json([
                'success' => true,
                'data' => [
                    'maHoaDon' => $hoaDon->MaHoaDon,
                    'trangThai' => $hoaDon->TrangThai,
                    'tongTien' => $hoaDon->TongTien,
                    'soTienPhaiTra' => $hoaDon->SoTienPhaiTra,
                    'thanhToan' => $thanhToan,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi kiểm tra thanh toán PayOS: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /payos/return
     */
    public function handleReturn(Request $request)
    {
        $orderCode = (string) $request->query('orderCode', '');
        $status = strtoupper((string) $request->query('status', ''));
        $code = (string) $request->query('code', '');
        $cancel = filter_var($request->query('cancel', false), FILTER_VALIDATE_BOOLEAN);

        $map = $orderCode !== '' ? Cache::get("payos_order_map_{$orderCode}") : null;
        $maHoaDon = (int) ($map['maHoaDon'] ?? 0);
        $amount = (float) ($map['amount'] ?? 0);
        $appReturnUrl = $orderCode !== '' ? $this->sanitizeAppReturnUrl(Cache::get("payos_app_return_{$orderCode}")) : null;

        $isSuccess = !$cancel && ($status === 'PAID' || $code === '00');
        $message = $isSuccess ? 'Thanh toán PayOS thành công' : 'Thanh toán PayOS chưa hoàn tất hoặc đã hủy';

        if ($isSuccess && $maHoaDon > 0) {
            if ($this->hasLiveCredentials()) {
                $res = Http::timeout(10)->withHeaders([
                    'x-client-id' => $this->clientId(),
                    'x-api-key' => $this->apiKey(),
                ])->get($this->apiBaseUrl() . '/v2/payment-requests/' . urlencode($orderCode));
                $json = $res->json() ?: [];
                if ($res->ok() && ($json['code'] ?? '') === '00' && strtoupper((string) ($json['data']['status'] ?? '')) === 'PAID') {
                    $paidAmt = (float) ($json['data']['amountPaid'] ?? $json['data']['amount'] ?? $amount);
                    $payResult = $this->markInvoicePaid($maHoaDon, $paidAmt, $orderCode);
                    $isSuccess = (bool) ($payResult['ok'] ?? false);
                    $message = $isSuccess ? 'Thanh toán PayOS thành công' : 'Không thể chốt hóa đơn';
                } else {
                    $isSuccess = false;
                    $message = 'PayOS chưa xác nhận trạng thái PAID';
                }
            }
        }

        if ($appReturnUrl) {
            $sep = str_contains($appReturnUrl, '?') ? '&' : '?';
            return redirect()->away($appReturnUrl . $sep . http_build_query([
                'payos_status' => $isSuccess ? 'success' : 'failed',
                'orderCode' => $orderCode,
                'maHoaDon' => $maHoaDon,
                'message' => $message,
            ]));
        }

        return response(
            '<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Kết quả PayOS</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#f8fafc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}'
            . '.card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;max-width:420px;text-align:center;box-shadow:0 10px 25px rgba(15,76,129,.08)}'
            . '.badge{display:inline-block;padding:6px 14px;border-radius:999px;font-weight:700;font-size:13px;margin-bottom:12px;'
            . ($isSuccess ? 'background:#d1fae5;color:#065f46' : 'background:#fee2e2;color:#991b1b') . '}'
            . '</style></head><body><div class="card">'
            . '<div class="badge">' . ($isSuccess ? '✓ THANH TOÁN THÀNH CÔNG' : '✕ CHƯA HOÀN TẤT') . '</div>'
            . '<h2>' . e($message) . '</h2>'
            . ($maHoaDon > 0 ? '<p>Hóa đơn #' . $maHoaDon . ' • Mã GD: ' . e($orderCode) . '</p>' : '')
            . '<p style="color:#64748b;font-size:13px">Bạn có thể đóng cửa sổ này và quay lại ứng dụng MediCore.</p>'
            . '</div></body></html>',
            $isSuccess ? 200 : 400
        )->header('Content-Type', 'text/html; charset=utf-8');
    }

    /**
     * GET /payos/cancel
     */
    public function handleCancel(Request $request)
    {
        $request->query->set('cancel', 'true');
        return $this->handleReturn($request);
    }

    /**
     * POST /payos/webhook
     */
    public function handleWebhook(Request $request)
    {
        $body = $request->all();
        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        $signature = (string) ($body['signature'] ?? '');

        if ($this->hasLiveCredentials()) {
            $expectedSig = $this->signDataArray($data);
            if ($signature === '' || !hash_equals($expectedSig, $signature)) {
                return response()->json(['success' => false, 'message' => 'Invalid PayOS signature'], 400);
            }
        } elseif (!app()->environment('local', 'testing')) {
            return response()->json(['success' => false, 'message' => 'PayOS not configured'], 503);
        }

        $orderCode = (string) ($data['orderCode'] ?? '');
        $amount = (float) ($data['amount'] ?? 0);
        $code = (string) ($data['code'] ?? $body['code'] ?? '');

        if ($orderCode !== '' && $code === '00') {
            $map = Cache::get("payos_order_map_{$orderCode}");
            $maHoaDon = (int) ($map['maHoaDon'] ?? 0);
            if ($maHoaDon > 0) {
                $this->markInvoicePaid($maHoaDon, $amount, $orderCode);
            }
        }

        return response()->json(['success' => true]);
    }

    /**
     * Trang mô phỏng PayOS VietQR trên môi trường local/testing khi chưa điền key PayOS thật.
     * GET /payos/sandbox/{orderCode}
     */
    public function sandboxCheckout(string $orderCode)
    {
        if (!app()->environment('local', 'testing')) {
            abort(404);
        }
        $map = Cache::get("payos_order_map_{$orderCode}");
        if (!$map) {
            abort(404, 'Phiên thanh toán PayOS Sandbox đã hết hạn');
        }
        $maHoaDon = (int) $map['maHoaDon'];
        $amount = number_format((float) $map['amount'], 0, ',', '.');
        $confirmUrl = "/payos/sandbox/{$orderCode}/confirm";
        $cancelUrl = "/payos/cancel?orderCode={$orderCode}&cancel=true";

        return response(
            '<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>PayOS VietQR Sandbox — MediCore</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#f1f5f9;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px}'
            . '.box{background:#fff;border-radius:20px;border:1px solid #cbd5e1;max-width:420px;width:100%;overflow:hidden;box-shadow:0 16px 40px rgba(15,76,129,.12)}'
            . '.hdr{background:linear-gradient(135deg,#0f4c81,#0d9488);color:#fff;padding:20px;text-align:center}'
            . '.cnt{padding:22px;text-align:center}.amt{font-size:26px;font-weight:800;color:#0f4c81;margin:8px 0}'
            . '.btn{display:block;width:100%;padding:13px;border-radius:12px;border:none;font-weight:700;font-size:14px;cursor:pointer;margin-top:10px;text-decoration:none;box-sizing:border-box}'
            . '.ok{background:#059669;color:#fff}.cancel{background:#f1f5f9;color:#475569}</style></head>'
            . '<body><div class="box"><div class="hdr"><div style="font-size:12px;opacity:.85">CỔNG THANH TOÁN PAYOS (SANDBOX LOCAL)</div><h2 style="margin:6px 0 0">VietQR Thanh Toán Nhanh</h2></div>'
            . '<div class="cnt"><p style="margin:0;color:#475569;font-size:13px">Hóa đơn <strong>#' . $maHoaDon . '</strong> • Mã GD: <strong>' . e($orderCode) . '</strong></p>'
            . '<div class="amt">' . $amount . ' đ</div>'
            . '<p style="font-size:12px;color:#64748b">Chế độ giả lập local do chưa cấu hình <code>PAYOS_CLIENT_ID / PAYOS_API_KEY / PAYOS_CHECKSUM_KEY</code> trong <code>.env</code>.</p>'
            . '<form method="POST" action="' . e($confirmUrl) . '"><button type="submit" class="btn ok">✓ Xác nhận Đã Thanh Toán PayOS</button></form>'
            . '<a href="' . e($cancelUrl) . '" class="btn cancel">Hủy giao dịch</a></div></div></body></html>'
        )->header('Content-Type', 'text/html; charset=utf-8');
    }

    /**
     * POST /payos/sandbox/{orderCode}/confirm
     */
    public function sandboxConfirm(Request $request, string $orderCode)
    {
        if (!app()->environment('local', 'testing')) {
            abort(404);
        }
        $map = Cache::get("payos_order_map_{$orderCode}");
        if (!$map) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Phiên thanh toán đã hết hạn'], 404)
                : response('Phiên thanh toán đã hết hạn', 404);
        }
        $maHoaDon = (int) $map['maHoaDon'];
        $amount = (float) $map['amount'];
        $res = $this->markInvoicePaid($maHoaDon, $amount, $orderCode);
        if (!($res['ok'] ?? false)) {
            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => 'Không thể chốt thanh toán: ' . ($res['code'] ?? 'error')], 400)
                : response('Không thể chốt thanh toán: ' . ($res['code'] ?? 'error'), 400);
        }
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã xác nhận thanh toán QR PayOS thành công',
                'data' => ['maHoaDon' => $maHoaDon, 'orderCode' => $orderCode, 'trangThai' => 'paid'],
            ]);
        }
        return redirect("/payos/return?orderCode={$orderCode}&code=00&status=PAID");
    }
}
