<?php

namespace App\Http\Controllers\benhnhan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AiTriageController extends Controller
{
    private function persistExchange(
        ?int $accountId,
        string $sessionId,
        string $userMessage,
        array $aiResult
    ): void {
        if (!$accountId) {
            return;
        }

        $now = now();
        $existingTitle = DB::table('ai_chat_messages')
            ->where('MaTaiKhoan', $accountId)
            ->where('session_id', $sessionId)
            ->value('session_title');

        $title = $existingTitle ?: mb_substr($userMessage, 0, 80);

        DB::table('ai_chat_messages')->insert([
            [
                'MaTaiKhoan' => $accountId,
                'session_id' => $sessionId,
                'session_title' => $title,
                'role' => 'user',
                'content' => $userMessage,
                'recommended_khoa' => null,
                'recommended_services' => null,
                'is_emergency' => false,
                'source' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'MaTaiKhoan' => $accountId,
                'session_id' => $sessionId,
                'session_title' => $title,
                'role' => 'model',
                'content' => (string) ($aiResult['reply'] ?? ''),
                'recommended_khoa' => $aiResult['recommended_khoa'] ?? null,
                'recommended_services' => !empty($aiResult['recommended_services'])
                    ? json_encode($aiResult['recommended_services'], JSON_UNESCAPED_UNICODE)
                    : null,
                'is_emergency' => (bool) ($aiResult['is_emergency'] ?? false),
                'source' => $aiResult['source'] ?? null,
                'created_at' => $now->copy()->addSecond(),
                'updated_at' => $now->copy()->addSecond(),
            ],
        ]);
    }

    public function sessions(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $rows = DB::table('ai_chat_messages')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->select(
                'session_id',
                DB::raw('MAX(session_title) as session_title'),
                DB::raw('COUNT(*) as message_count'),
                DB::raw('MAX(created_at) as last_at'),
                DB::raw('MAX(id) as last_id')
            )
            ->groupBy('session_id')
            ->orderByDesc('last_id')
            ->limit(30)
            ->get();

        $lastIds = $rows->pluck('last_id')->all();
        $lastMessages = empty($lastIds)
            ? collect()
            : DB::table('ai_chat_messages')->whereIn('id', $lastIds)->pluck('content', 'id');

        $data = $rows->map(fn ($r) => [
            'session_id' => $r->session_id,
            'session_title' => $r->session_title ?: 'Cuộc trò chuyện AI',
            'message_count' => (int) $r->message_count,
            'last_message' => mb_substr((string) ($lastMessages[$r->last_id] ?? ''), 0, 100),
            'last_at' => $r->last_at,
        ])->values();

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function sessionMessages(Request $request, string $sessionId)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        $rows = DB::table('ai_chat_messages')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->where('session_id', $sessionId)
            ->orderBy('id')
            ->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'role' => $m->role,
                'content' => $m->content,
                'recommended_khoa' => $m->recommended_khoa,
                'recommended_services' => $m->recommended_services ? json_decode($m->recommended_services, true) : [],
                'is_emergency' => (bool) $m->is_emergency,
                'source' => $m->source,
                'created_at' => $m->created_at,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'session_id' => $sessionId,
                'messages' => $rows,
            ],
        ]);
    }

    public function deleteSession(Request $request, string $sessionId)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        DB::table('ai_chat_messages')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->where('session_id', $sessionId)
            ->delete();

        return response()->json(['success' => true, 'message' => 'Đã xóa cuộc trò chuyện']);
    }

    public function clearHistory(Request $request)
    {
        $account = $request->attributes->get('auth_account');
        if (!$account) {
            return response()->json(['success' => false, 'message' => 'Chưa đăng nhập'], 401);
        }

        DB::table('ai_chat_messages')
            ->where('MaTaiKhoan', $account->MaTaiKhoan)
            ->delete();

        return response()->json(['success' => true, 'message' => 'Đã xóa toàn bộ lịch sử trò chuyện AI']);
    }

    public function chat(Request $request)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:1500',
            'session_id' => 'nullable|string|max:64',
            'history' => 'nullable|array|max:12',
            'history.*.role' => 'nullable|string|in:user,model',
            'history.*.text' => 'nullable|string|max:2000',
        ]);

        $account = $request->attributes->get('auth_account');
        $accountId = $account ? (int) $account->MaTaiKhoan : null;
        $sessionId = !empty($validated['session_id']) ? trim($validated['session_id']) : (string) Str::uuid();

        $message = trim($validated['message']);
        $history = $validated['history'] ?? [];

        if (empty($history) && $accountId) {
            $history = DB::table('ai_chat_messages')
                ->where('MaTaiKhoan', $accountId)
                ->where('session_id', $sessionId)
                ->orderByDesc('id')
                ->limit(10)
                ->get()
                ->reverse()
                ->map(fn ($m) => ['role' => $m->role, 'text' => $m->content])
                ->values()
                ->all();
        }

        $khoas = DB::table('khoa')
            ->select('MaKhoa', 'TenKhoa')
            ->orderBy('TenKhoa')
            ->get()
            ->toArray();

        $services = DB::table('dichvu as dv')
            ->leftJoin('khoa as k', 'dv.MaKhoa', '=', 'k.MaKhoa')
            ->select('dv.MaDichVu', 'dv.TenDichVu', 'dv.Gia', 'k.TenKhoa')
            ->orderBy('dv.TenDichVu')
            ->get()
            ->toArray();

        $finalResult = null;

        // 1. Free Tier Gemini (Google AI Studio) if configured
        $geminiKey = config('services.gemini.api_key') ?: env('GEMINI_API_KEY');
        if (!empty($geminiKey)) {
            $finalResult = $this->callGemini($geminiKey, $message, $history, $khoas, $services);
        }

        // 2. Free Tier Groq (Llama 3.3 70B) if configured
        if ($finalResult === null) {
            $groqKey = config('services.groq.api_key') ?: env('GROQ_API_KEY');
            if (!empty($groqKey)) {
                $finalResult = $this->callOpenAiCompatible(
                    'https://api.groq.com/openai/v1/chat/completions',
                    $groqKey,
                    config('services.groq.model') ?: env('GROQ_MODEL', 'llama-3.3-70b-versatile'),
                    'groq',
                    $message,
                    $history,
                    $khoas,
                    $services
                );
            }
        }

        // 3. Free Local Ollama if configured
        if ($finalResult === null) {
            $ollamaUrl = config('services.ollama.base_url') ?: env('OLLAMA_BASE_URL');
            if (!empty($ollamaUrl)) {
                $finalResult = $this->callOpenAiCompatible(
                    rtrim($ollamaUrl, '/') . '/v1/chat/completions',
                    'ollama',
                    config('services.ollama.model') ?: env('OLLAMA_MODEL', 'qwen2.5:7b'),
                    'ollama',
                    $message,
                    $history,
                    $khoas,
                    $services
                );
            }
        }

        // 4. 100% Free Built-in Vietnamese Medical Triage & Health Q&A Engine
        if ($finalResult === null) {
            $finalResult = $this->ruleBasedTriage($message, $services);
        }

        // 5. Hard safety override: never miss red-flag emergency symptoms even if LLM returns is_emergency=false
        $matchedRedFlag = $this->detectEmergencyRedFlag($message);
        if ($matchedRedFlag !== null && empty($finalResult['is_emergency'])) {
            $finalResult['is_emergency'] = true;
            $finalResult['recommended_khoa'] = 'Cấp cứu';
            $finalResult['reply'] = "⚠️ CẢNH BÁO KHẨN CẤP: Triệu chứng bạn mô tả (\"{$matchedRedFlag}\") có thể là dấu hiệu nguy hiểm cần được xử trí y tế ngay lập tức.\n\n"
                . "• Vui lòng gọi Cấp cứu 115 ngay hoặc đến khoa Cấp cứu gần nhất.\n\n"
                . ($finalResult['reply'] ?? '');
        }

        $finalResult = $this->enrichWithSchedulingRecommendations($finalResult, $message);

        $this->persistExchange($accountId, $sessionId, $message, $finalResult);
        $finalResult['session_id'] = $sessionId;

        return response()->json([
            'success' => true,
            'data' => $finalResult,
        ]);
    }

    private function buildSystemPrompt(array $khoas, array $services): string
    {
        $khoaText = implode(', ', array_map(fn($k) => $k->TenKhoa, $khoas));
        $serviceText = implode("\n", array_map(
            fn($s) => "- {$s->TenDichVu} ({$s->TenKhoa}, " . number_format((float) $s->Gia, 0, ',', '.') . "đ)",
            $services
        ));

        return <<<PROMPT
Bạn là Trợ lý AI Tư vấn Sức khỏe & Định hướng Chuyên khoa của Bệnh viện Đại học Y Dược (Phòng Khám Xanh).
Nhiệm vụ của bạn:
1. Lắng nghe triệu chứng hoặc câu hỏi sức khỏe của bệnh nhân bằng tiếng Việt thân thiện, dễ hiểu.
2. Gợi ý bệnh nhân nên khám chuyên khoa nào và dịch vụ/xét nghiệm nào phù hợp CHỈ DỰA TRÊN danh sách có thật của bệnh viện dưới đây.
3. Trả lời các câu hỏi sức khỏe thường gặp (chuẩn bị trước xét nghiệm/nội soi, dinh dưỡng, sinh hoạt, phòng bệnh) một cách khoa học, an toàn.
4. TUYỆT ĐỐI KHÔNG kê đơn thuốc, KHÔNG khẳng định chẩn đoán thay bác sĩ.
5. Nếu có dấu hiệu cấp cứu nguy hiểm (đau ngực dữ dội, khó thở nặng, yếu liệt nửa người, méo miệng, ngất xỉu, nôn/ho ra máu, sốt cao co giật), phải đặt "is_emergency": true và khuyên gọi 115 ngay.

Danh sách chuyên khoa hiện có: {$khoaText}

Danh sách dịch vụ hiện có:
{$serviceText}

Hãy trả về ĐÚNG định dạng JSON sau (không thêm markdown):
{
  "reply": "Câu trả lời chi tiết, rõ ràng bằng tiếng Việt",
  "recommended_khoa": "Tên chuyên khoa phù hợp nhất hoặc null",
  "recommended_loai_kham": "moi hoặc tai_kham",
  "recommended_su_dung_bhyt": false,
  "recommended_service_names": ["Tên dịch vụ khớp chính xác trong danh sách trên"],
  "is_emergency": false
}
PROMPT;
    }

    private function callGemini(
        string $apiKey,
        string $message,
        array $history,
        array $khoas,
        array $services
    ): ?array {
        $systemPrompt = $this->buildSystemPrompt($khoas, $services);

        $contents = [];
        foreach ($history as $turn) {
            if (!is_array($turn)) continue;
            $role = ($turn['role'] ?? 'user') === 'model' ? 'model' : 'user';
            $text = trim((string) ($turn['text'] ?? ''));
            if ($text !== '') {
                $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
            }
        }
        $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

        try {
            $model = env('GEMINI_MODEL', 'gemini-3-flash-preview');
            $resp = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(30)
                ->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    [
                    'systemInstruction' => [
                        'parts' => [['text' => $systemPrompt]],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.3,
                        'responseMimeType' => 'application/json',
                    ],
                ]
            );

            if (!$resp->successful()) {
                return null;
            }

            return $this->parseJsonAiResponse(
                (string) $resp->json('candidates.0.content.parts.0.text'),
                $services,
                'gemini'
            );
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function callOpenAiCompatible(
        string $endpoint,
        string $apiKey,
        string $model,
        string $source,
        string $message,
        array $history,
        array $khoas,
        array $services
    ): ?array {
        $messages = [
            ['role' => 'system', 'content' => $this->buildSystemPrompt($khoas, $services)],
        ];
        foreach ($history as $turn) {
            if (!is_array($turn)) continue;
            $role = ($turn['role'] ?? 'user') === 'model' ? 'assistant' : 'user';
            $text = trim((string) ($turn['text'] ?? ''));
            if ($text !== '') {
                $messages[] = ['role' => $role, 'content' => $text];
            }
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        try {
            $resp = Http::timeout(15)
                ->withToken($apiKey)
                ->post($endpoint, [
                    'model' => $model,
                    'temperature' => 0.3,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => $messages,
                ]);

            if (!$resp->successful()) {
                return null;
            }

            return $this->parseJsonAiResponse(
                (string) $resp->json('choices.0.message.content'),
                $services,
                $source
            );
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function parseJsonAiResponse(string $rawText, array $services, string $source): ?array
    {
        $parsed = json_decode($rawText, true);
        if (!is_array($parsed) || empty($parsed['reply'])) {
            return null;
        }

        $names = is_array($parsed['recommended_service_names'] ?? null)
            ? $parsed['recommended_service_names']
            : [];

        return [
            'reply' => (string) $parsed['reply'],
            'recommended_khoa' => $parsed['recommended_khoa'] ?? null,
            'recommended_loai_kham' => $parsed['recommended_loai_kham'] ?? null,
            'recommended_su_dung_bhyt' => $parsed['recommended_su_dung_bhyt'] ?? null,
            'recommended_services' => $this->matchServicesByName($services, $names),
            'is_emergency' => (bool) ($parsed['is_emergency'] ?? false),
            'source' => $source,
        ];
    }

    private function enrichWithSchedulingRecommendations(array $result, string $message): array
    {
        $lower = mb_strtolower($message);
        $isFollowUp = ($result['recommended_loai_kham'] ?? null) === 'tai_kham'
            || str_contains($lower, 'tái khám')
            || str_contains($lower, 'tai kham')
            || str_contains($lower, 'khám lại')
            || str_contains($lower, 'đọc kết quả');

        $useBhyt = !empty($result['recommended_su_dung_bhyt'])
            || str_contains($lower, 'bhyt')
            || str_contains($lower, 'bảo hiểm');

        $result['recommended_loai_kham'] = $isFollowUp ? 'tai_kham' : 'moi';
        $result['recommended_su_dung_bhyt'] = $useBhyt;
        $result['recommended_schedule'] = null;

        if (empty($result['is_emergency']) && !empty($result['recommended_khoa'])) {
            $result['recommended_schedule'] = $this->findBestAutoSchedule((string) $result['recommended_khoa']);
        }

        return $result;
    }

    private function findBestAutoSchedule(string $recommendedKhoa): ?array
    {
        try {
            \App\Services\SlotService::cleanupExpiredSlots();

            $khoa = DB::table('khoa')
                ->where('TenKhoa', $recommendedKhoa)
                ->orWhere('TenKhoa', 'like', '%' . $recommendedKhoa . '%')
                ->first();

            $today = now()->toDateString();
            $currentTime = now()->format('H:i:s');

            $query = DB::table('lichlamviec as llv')
                ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
                ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
                ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
                ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
                ->where(function ($q) {
                    $q->whereNull('llv.trang_thai')->orWhere('llv.trang_thai', '!=', 'da_huy');
                })
                ->whereDate('llv.Ngay', '>=', $today)
                ->where(function ($q) {
                    $q->whereNull('ck.TrangThai')->orWhere('ck.TrangThai', '!=', 'inactive');
                })
                ->select(
                    'llv.MaLichLamViec',
                    'llv.Ngay',
                    'llv.MaBacSi',
                    'llv.MaPhong',
                    'bs.ho',
                    'bs.ten',
                    'bs.BangCap',
                    'bs.MaKhoa',
                    'bs.ChuyenKhoa',
                    'bs.la_truong_khoa',
                    'ck.TenCa',
                    'ck.GioKetThuc',
                    'pk.TenPhong',
                    'k.TenKhoa'
                );

            if ($khoa) {
                $query->where(function ($q) use ($khoa, $recommendedKhoa) {
                    $q->where('bs.MaKhoa', $khoa->MaKhoa)
                        ->orWhere('bs.ChuyenKhoa', 'like', '%' . $khoa->TenKhoa . '%')
                        ->orWhere('bs.ChuyenKhoa', 'like', '%' . $recommendedKhoa . '%');
                });
            } else {
                $query->where('bs.ChuyenKhoa', 'like', '%' . $recommendedKhoa . '%');
            }

            $candidates = $query
                ->orderBy('llv.Ngay')
                ->orderBy('ck.GioBatDau')
                ->orderByDesc('bs.la_truong_khoa')
                ->limit(15)
                ->get();

            // Fallback: nếu chuyên khoa gợi ý chưa có ca trống sắp tới, lấy ca trống sớm nhất của bệnh viện
            if ($candidates->isEmpty()) {
                $candidates = DB::table('lichlamviec as llv')
                    ->join('bacsi as bs', 'llv.MaBacSi', '=', 'bs.MaBacSi')
                    ->join('cakham as ck', 'llv.MaCa', '=', 'ck.MaCa')
                    ->leftJoin('phongkham as pk', 'llv.MaPhong', '=', 'pk.MaPhong')
                    ->leftJoin('khoa as k', 'bs.MaKhoa', '=', 'k.MaKhoa')
                    ->where(function ($q) {
                        $q->whereNull('llv.trang_thai')->orWhere('llv.trang_thai', '!=', 'da_huy');
                    })
                    ->whereDate('llv.Ngay', '>=', $today)
                    ->where(function ($q) {
                        $q->whereNull('ck.TrangThai')->orWhere('ck.TrangThai', '!=', 'inactive');
                    })
                    ->select(
                        'llv.MaLichLamViec',
                        'llv.Ngay',
                        'llv.MaBacSi',
                        'llv.MaPhong',
                        'bs.ho',
                        'bs.ten',
                        'bs.BangCap',
                        'bs.MaKhoa',
                        'bs.ChuyenKhoa',
                        'bs.la_truong_khoa',
                        'ck.TenCa',
                        'ck.GioKetThuc',
                        'pk.TenPhong',
                        'k.TenKhoa'
                    )
                    ->orderBy('llv.Ngay')
                    ->orderBy('ck.GioBatDau')
                    ->limit(10)
                    ->get();
            }

            foreach ($candidates as $llv) {
                $ngay = substr((string) $llv->Ngay, 0, 10);
                if ($ngay === $today && !empty($llv->GioKetThuc) && $llv->GioKetThuc <= $currentTime) {
                    continue;
                }

                $totalSlots = DB::table('slot_kham')
                    ->where('MaLichLamViec', $llv->MaLichLamViec)
                    ->count();
                if ($totalSlots === 0) {
                    \App\Services\SlotService::generateForSchedule((int) $llv->MaLichLamViec);
                }

                $slotQ = DB::table('slot_kham')
                    ->where('MaLichLamViec', $llv->MaLichLamViec)
                    ->where('trang_thai', 'trong')
                    ->where('kenh', 'online');
                if ($ngay === $today) {
                    $slotQ->where('gio_bat_dau', '>', $currentTime);
                }
                $slot = $slotQ->orderBy('gio_bat_dau')->first();

                if (!$slot) {
                    continue;
                }

                $stt = DB::table('slot_kham')
                    ->where('MaLichLamViec', $llv->MaLichLamViec)
                    ->where('gio_bat_dau', '<=', $slot->gio_bat_dau)
                    ->count();

                return [
                    'MaLichLamViec' => (int) $llv->MaLichLamViec,
                    'MaKhoa' => $llv->MaKhoa ? (int) $llv->MaKhoa : ($khoa?->MaKhoa ? (int) $khoa->MaKhoa : null),
                    'TenKhoa' => $llv->TenKhoa ?: ($llv->ChuyenKhoa ?: $recommendedKhoa),
                    'MaBacSi' => (int) $llv->MaBacSi,
                    'TenBacSi' => trim(($llv->ho ?? '') . ' ' . ($llv->ten ?? '')),
                    'BangCap' => $llv->BangCap,
                    'MaPhong' => $llv->MaPhong ? (int) $llv->MaPhong : null,
                    'TenPhong' => $llv->TenPhong ?: 'Phòng khám',
                    'Ngay' => $ngay,
                    'TenCa' => $llv->TenCa ?: 'Ca khám',
                    'slot_id' => (int) $slot->id,
                    'KhungGio' => substr((string) $slot->gio_bat_dau, 0, 5) . ' - ' . substr((string) $slot->gio_ket_thuc, 0, 5),
                    'STT' => $stt > 0 ? $stt : 1,
                ];
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    private function matchServicesByName(array $services, array $names): array
    {
        $matched = [];
        foreach ($services as $s) {
            foreach ($names as $n) {
                if (mb_stripos($s->TenDichVu, (string) $n) !== false ||
                    mb_stripos((string) $n, $s->TenDichVu) !== false) {
                    $matched[] = [
                        'MaDichVu' => $s->MaDichVu,
                        'TenDichVu' => $s->TenDichVu,
                        'Gia' => $s->Gia,
                        'TenKhoa' => $s->TenKhoa,
                    ];
                    break;
                }
            }
        }
        return array_slice($matched, 0, 4);
    }

    private function detectEmergencyRedFlag(string $message): ?string
    {
        $q = mb_strtolower($message, 'UTF-8');
        $emergencyKeywords = [
            'đau ngực dữ dội', 'đau ngực lan tay trái', 'đau ngực trái', 'tức ngực khó thở',
            'khó thở', 'ngất', 'co giật', 'yếu liệt', 'liệt nửa người',
            'méo miệng', 'nói ngọng', 'nôn ra máu', 'ho ra máu', 'cấp cứu',
            'tai nạn', 'chảy máu nhiều', 'đau tim',
        ];
        foreach ($emergencyKeywords as $kw) {
            if (mb_strpos($q, $kw) !== false) {
                return $kw;
            }
        }
        return null;
    }

    private function ruleBasedTriage(string $message, array $services): array
    {
        $q = mb_strtolower($message, 'UTF-8');

        // 1. Red-flag emergency symptoms
        $kw = $this->detectEmergencyRedFlag($message);
        if ($kw !== null) {
            return [
                'reply' => "⚠️ CẢNH BÁO KHẨN CẤP: Triệu chứng bạn mô tả (\"{$kw}\") có thể là dấu hiệu nguy hiểm cần được xử trí y tế ngay lập tức.\n\n"
                    . "• Vui lòng nhấn nút Gọi Cấp cứu 115 ngay bên dưới hoặc đến khoa Cấp cứu gần nhất.\n"
                    . "• Không tự ý lái xe hoặc chờ đợi thêm nếu đang khó thở, đau ngực hoặc choáng váng.",
                'recommended_khoa' => 'Cấp cứu',
                'recommended_services' => [],
                'is_emergency' => true,
                'source' => 'free_engine',
            ];
        }

        // 2. Cardiology & Blood pressure Q&A
        if ($this->hasAny($q, ['tim', 'huyết áp', 'hồi hộp', 'đánh trống ngực', 'tức ngực', 'nhịp tim', 'mỡ máu'])) {
            return [
                'reply' => "Với các vấn đề về tim mạch hoặc huyết áp, bạn nên đăng ký khám tại Khoa Tim mạch (hoặc Khoa Nội tổng quát).\n\n"
                    . "• Chỉ số huyết áp bình thường ở người lớn thường quanh 120/80 mmHg; nếu thường xuyên ≥ 140/90 mmHg nên đi kiểm tra sớm.\n"
                    . "• Trước khi đo huyết áp cần ngồi nghỉ 5–10 phút, không uống cà phê hay hút thuốc.",
                'recommended_khoa' => 'Khoa Tim mạch',
                'recommended_services' => $this->matchServicesByName($services, [
                    'Điện tâm đồ (ECG)',
                    'Siêu âm Doppler tim',
                    'Xét nghiệm Lipid máu',
                ]),
                'is_emergency' => false,
                'source' => 'free_engine',
            ];
        }

        // 3. Gastroenterology / Stomach
        if ($this->hasAny($q, ['dạ dày', 'bao tử', 'ợ chua', 'trào ngược', 'đau bụng', 'tiêu hóa', 'đại tràng', 'táo bón', 'tiêu chảy', 'buồn nôn', 'đầy hơi'])) {
            return [
                'reply' => "Các triệu chứng bạn nêu thường liên quan đến đường tiêu hóa (viêm loét dạ dày, trào ngược hoặc rối loạn tiêu hóa). Bạn nên khám Khoa Nội tổng quát.\n\n"
                    . "Bác sĩ có thể cân nhắc Siêu âm ổ bụng tổng quát hoặc Nội soi dạ dày không đau. Lưu ý: nếu nội soi dạ dày, bạn cần nhịn ăn ít nhất 6–8 tiếng trước khi làm.",
                'recommended_khoa' => 'Khoa Nội tổng quát',
                'recommended_services' => $this->matchServicesByName($services, [
                    'Khám Nội tổng quát',
                    'Siêu âm ổ bụng tổng quát',
                    'Nội soi dạ dày không đau',
                ]),
                'is_emergency' => false,
                'source' => 'free_engine',
            ];
        }

        // 4. Endocrinology / Diabetes / Thyroid
        if ($this->hasAny($q, ['tiểu đường', 'đái tháo đường', 'đường huyết', 'khát nước', 'tiểu nhiều', 'tuyến giáp', 'bướu cổ', 'nội tiết', 'hba1c'])) {
            return [
                'reply' => "Triệu chứng của bạn phù hợp để thăm khám tại Khoa Nội tiết - Đái tháo đường.\n\n"
                    . "• Các xét nghiệm cơ bản gồm Định lượng Glucose (nhịn ăn 8 tiếng trước khi lấy máu), Định lượng HbA1c (đánh giá đường huyết 3 tháng) hoặc Siêu âm tuyến giáp.\n"
                    . "• Nên hạn chế nước ngọt, tinh bột tinh chế và duy trì đi bộ 30 phút mỗi ngày.",
                'recommended_khoa' => 'Khoa Nội tiết - Đái tháo đường',
                'recommended_services' => $this->matchServicesByName($services, [
                    'Định lượng Glucose',
                    'Định lượng HbA1c',
                    'Siêu âm tuyến giáp',
                ]),
                'is_emergency' => false,
                'source' => 'free_engine',
            ];
        }

        // 5. Neurology / Headache / Neck / Sleep
        if ($this->hasAny($q, ['đau đầu', 'chóng mặt', 'mất ngủ', 'tê bì', 'thần kinh', 'đau vai gáy', 'cột sống cổ', 'hoa mắt', 'tiền đình', 'ngủ'])) {
            return [
                'reply' => "Với các biểu hiện như đau đầu, chóng mặt, mất ngủ hoặc tê bì vai gáy, bạn nên đặt lịch tại Khoa Thần kinh.\n\n"
                    . "• Để cải thiện giấc ngủ: nên ngủ đúng giờ, hạn chế màn hình điện thoại 30–60 phút trước khi ngủ và tránh caffeine sau 14h.\n"
                    . "• Nếu đau cổ lan xuống tay, bác sĩ có thể chỉ định Chụp MRI cột sống cổ.",
                'recommended_khoa' => 'Khoa Thần kinh',
                'recommended_services' => $this->matchServicesByName($services, [
                    'Tổng phân tích tế bào máu ngoại vi',
                    'Chụp MRI cột sống cổ',
                ]),
                'is_emergency' => false,
                'source' => 'free_engine',
            ];
        }

        // 6. ENT / Fever / Cold (dùng word-boundary cho từ ngắn như "ho", "tai" để tránh khớp nhầm "cho", "hỏi", "không", "tại")
        if (
            $this->hasAny($q, ['họng', 'mũi', 'xoang', 'ù tai', 'đau tai', 'khàn tiếng', 'amidan', 'sổ mũi', 'cảm cúm', 'sốt']) ||
            preg_match('/(?<![\p{L}\p{N}])(ho|tai)(?![\p{L}\p{N}])/u', $q) === 1
        ) {
            return [
                'reply' => "Các triệu chứng vùng tai, mũi, họng (đau họng, nghẹt mũi, viêm xoang, ù tai, ho kéo dài) nên được khám tại Khoa Tai Mũi Họng (hoặc Khoa Khám bệnh nếu kèm sốt toàn thân).\n\n"
                    . "• Trong thời gian chờ khám: súc miệng nước muối sinh lý, uống đủ nước ấm, nghỉ ngơi và theo dõi thân nhiệt.\n"
                    . "• Nếu ho kéo dài trên 2 tuần hoặc đau ngực, bác sĩ có thể chỉ định X-Quang ngực thẳng.",
                'recommended_khoa' => 'Khoa Tai Mũi Họng',
                'recommended_services' => $this->matchServicesByName($services, [
                    'Khám Nội tổng quát',
                    'X-Quang ngực thẳng',
                ]),
                'is_emergency' => false,
                'source' => 'free_engine',
            ];
        }

        // 7. Pediatrics
        if ($this->hasAny($q, ['trẻ', 'bé', 'em bé', 'con nhỏ', 'nhi', 'biếng ăn'])) {
            return [
                'reply' => "Đối với trẻ em, bạn nên đưa bé đến khám tại Khoa Nhi để được bác sĩ chuyên khoa nhi đánh giá theo cân nặng và độ tuổi.\n\n"
                    . "Nếu bé sốt trên 38.5°C, hãy chườm ấm và dùng hạ sốt đúng liều cân nặng theo hướng dẫn y tế; nếu bé li bì, bỏ bú hoặc sốt cao không hạ, hãy đưa đi khám ngay.",
                'recommended_khoa' => 'Khoa Nhi',
                'recommended_services' => $this->matchServicesByName($services, [
                    'Khám chuyên khoa Nhi',
                ]),
                'is_emergency' => false,
                'source' => 'free_engine',
            ];
        }

        // 8. Health Q&A: Fasting before blood test
        if ($this->hasAny($q, ['nhịn ăn', 'xét nghiệm máu', 'lấy máu', 'trước khi khám'])) {
            return [
                'reply' => "Hướng dẫn chuẩn bị trước khi xét nghiệm máu:\n"
                    . "• Nên nhịn ăn 8–10 tiếng (chỉ uống nước lọc) nếu bạn làm xét nghiệm đường huyết (Glucose), mỡ máu (Lipid máu), chức năng gan/thận hoặc khám tổng quát buổi sáng.\n"
                    . "• Tránh rượu bia, cà phê, nước ngọt trong vòng 12–24 giờ trước khi lấy máu.\n"
                    . "• Nếu đang uống thuốc điều trị huyết áp/tim mạch hàng ngày, hãy hỏi bác sĩ xem có uống trước khi lấy máu hay mang theo để uống ngay sau khi lấy máu.",
                'recommended_khoa' => 'Khoa Khám bệnh',
                'recommended_services' => $this->matchServicesByName($services, [
                    'Khám Nội tổng quát',
                    'Định lượng Glucose',
                    'Xét nghiệm Lipid máu',
                ]),
                'is_emergency' => false,
                'source' => 'free_engine',
            ];
        }

        // 9. Health Q&A: Nutrition / Water / Exercise
        if ($this->hasAny($q, ['uống nước', 'dinh dưỡng', 'ăn uống', 'tập thể dục', 'giảm cân', 'tăng đề kháng'])) {
            return [
                'reply' => "Lời khuyên dinh dưỡng & sinh hoạt lành mạnh hàng ngày:\n"
                    . "• Uống khoảng 1.5–2 lít nước mỗi ngày (tùy cân nặng và mức độ vận động).\n"
                    . "• Ăn đa dạng rau xanh, trái cây ít ngọt, đạm nạc; giảm muối (< 5g/ngày), giảm đồ chiên rán và nước ngọt.\n"
                    . "• Vận động vừa sức ít nhất 150 phút/tuần (như đi bộ nhanh 30 phút x 5 ngày/tuần) giúp cải thiện tim mạch, đường huyết và giấc ngủ.",
                'recommended_khoa' => 'Khoa Khám bệnh',
                'recommended_services' => $this->matchServicesByName($services, [
                    'Khám Nội tổng quát',
                ]),
                'is_emergency' => false,
                'source' => 'free_engine',
            ];
        }

        // 10. General checkup / liver / kidney / gout
        if ($this->hasAny($q, ['tổng quát', 'định kỳ', 'gan', 'thận', 'gout', 'axit uric', 'acid uric', 'nước tiểu', 'viêm gan'])) {
            return [
                'reply' => "Để kiểm tra sức khỏe tổng quát hoặc tầm soát chức năng gan, thận, mỡ máu, gout, bạn nên đăng ký tại Khoa Khám bệnh (Khám Nội tổng quát).\n\n"
                    . "Gói kiểm tra cơ bản thường gồm khám lâm sàng, tổng phân tích tế bào máu, men gan, chức năng thận, mỡ máu, đường huyết và siêu âm ổ bụng.",
                'recommended_khoa' => 'Khoa Khám bệnh',
                'recommended_services' => $this->matchServicesByName($services, [
                    'Khám Nội tổng quát',
                    'Xét nghiệm chức năng Gan',
                    'Xét nghiệm chức năng Thận',
                    'Siêu âm ổ bụng tổng quát',
                ]),
                'is_emergency' => false,
                'source' => 'free_engine',
            ];
        }

        // 11. Default helpful response
        return [
            'reply' => "Cảm ơn bạn đã chia sẻ! Để tôi tư vấn chính xác hơn nên khám khoa nào hoặc làm xét nghiệm gì, bạn có thể mô tả thêm:\n"
                . "• Bạn đang gặp triệu chứng gì (ví dụ: đau bụng, đau đầu, tức ngực, ho sốt, tê tay chân...)?\n"
                . "• Triệu chứng kéo dài bao lâu rồi, và cho người lớn hay trẻ nhỏ?\n\n"
                . "Nếu bạn muốn kiểm tra sức khỏe định kỳ chung, bạn có thể bắt đầu bằng Khám Nội tổng quát tại Khoa Khám bệnh.",
            'recommended_khoa' => 'Khoa Khám bệnh',
            'recommended_services' => $this->matchServicesByName($services, [
                'Khám Nội tổng quát',
            ]),
            'is_emergency' => false,
            'source' => 'free_engine',
        ];
    }

    private function hasAny(string $text, array $keywords): bool
    {
        foreach ($keywords as $kw) {
            if (mb_strpos($text, $kw) !== false) {
                return true;
            }
        }
        return false;
    }
}
