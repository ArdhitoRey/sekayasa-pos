<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\SupportChat;
use App\Models\SupportChatMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class SupportChatController extends Controller
{
    private function ensureCsOrSuperAdmin(Request $request): User
    {
        $user = $request->user();
        if (!$user || !in_array($user->role, ['customer_service', 'superadmin'], true)) {
            abort(403, 'Akses khusus Customer Service TANDHA.');
        }

        return $user;
    }

    private function csTypingCacheKey(int $chatId): string
    {
        return 'support_chat:cs_typing:' . $chatId;
    }

    private function pruneExpiredChatsIfDue(): void
    {
        SupportChat::releaseDueQueuedChats();
        if (Cache::add('support_chat:prune_lock', true, now()->addMinutes(15))) {
            SupportChat::pruneExpired(SupportChat::RETENTION_HOURS);
        }
    }

    private function formatChatPayload(SupportChat $chat): array
    {
        $chat->loadMissing(['user:id,name,email,phone,role', 'business:id,name', 'assignedCs:id,name,role']);
        $typing = Cache::get($this->csTypingCacheKey($chat->id));

        return [
            'id' => $chat->id,
            'session_token' => $chat->session_token,
            'status' => $chat->status,
            'visitor_name' => $chat->visitor_name ?: ($chat->user?->name ?: 'Pengunjung TANDHA'),
            'visitor_contact' => $chat->visitor_contact ?: ($chat->user?->email ?: ($chat->user?->phone ?: '-')),
            'subject' => $chat->subject,
            'source_page' => $chat->source_page,
            'business_name' => $chat->business?->name,
            'user_role' => $chat->user?->role,
            'assigned_cs_name' => $chat->assignedCs?->name,
            'cs_typing' => is_array($typing) ? $typing : null,
            'unread_for_cs' => (int) $chat->unread_for_cs,
            'unread_for_visitor' => (int) $chat->unread_for_visitor,
            'last_message_at' => optional($chat->last_message_at)->toIso8601String(),
            'queued_until' => optional($chat->queued_until)->toIso8601String(),
            'support_hours' => SupportChat::scheduleSummary(),
            'resolved_at' => optional($chat->resolved_at)->toIso8601String(),
            'created_at' => optional($chat->created_at)->toIso8601String(),
        ];
    }

    /**
     * Public CS operating hours schedule metadata.
     */
    public function hours()
    {
        SupportChat::releaseDueQueuedChats();

        return response()->json([
            'status' => 'success',
            'data' => SupportChat::scheduleSummary(),
        ]);
    }

    /**
     * Create or resume a visitor support chat session (Public or Authenticated Sanctum user).
     */
    public function session(Request $request)
    {
        $this->pruneExpiredChatsIfDue();

        $validated = $request->validate([
            'session_token' => 'nullable|string|max:64',
            'source_page' => 'nullable|string|max:120',
        ]);

        $authUser = $request->user('sanctum');
        $incomingToken = trim((string) ($validated['session_token'] ?? ''));

        $chat = null;
        if ($incomingToken !== '') {
            $candidate = SupportChat::where('session_token', $incomingToken)->first();
            if ($candidate && $candidate->isExpired()) {
                SupportChat::deleteChatsWithMessages([$candidate->id]);
                $candidate = null;
            }
            if ($candidate && (!$candidate->user_id || ($authUser && (int) $candidate->user_id === (int) $authUser->id))) {
                $chat = $candidate;
            }
        }

        if (!$chat) {
            $token = bin2hex(random_bytes(20));
            $chat = SupportChat::create([
                'session_token' => $token,
                'user_id' => $authUser?->id,
                'business_id' => $authUser?->business_id,
                'visitor_name' => $authUser?->name,
                'visitor_contact' => $authUser ? ($authUser->email ?: $authUser->phone) : null,
                'source_page' => $validated['source_page'] ?? null,
                'status' => 'bot',
                'last_message_at' => now(),
            ]);
        } elseif ($authUser && !$chat->user_id) {
            $chat->update([
                'user_id' => $authUser->id,
                'business_id' => $authUser->business_id,
                'visitor_name' => $chat->visitor_name ?: $authUser->name,
                'visitor_contact' => $chat->visitor_contact ?: ($authUser->email ?: $authUser->phone),
            ]);
        }

        $messages = $chat->messages()->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'chat' => $this->formatChatPayload($chat),
                'messages' => $messages,
            ],
        ]);
    }

    /**
     * Fetch messages for visitor widget polling.
     */
    public function visitorMessages(Request $request, string $sessionToken)
    {
        SupportChat::releaseDueQueuedChats();

        $chat = SupportChat::where('session_token', $sessionToken)->first();
        if ($chat && $chat->isExpired()) {
            SupportChat::deleteChatsWithMessages([$chat->id]);
            $chat = null;
        }
        if (!$chat) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sesi chat tidak ditemukan.',
            ], 404);
        }

        if (!$request->boolean('peek') && $chat->unread_for_visitor > 0) {
            $chat->update(['unread_for_visitor' => 0]);
        }

        $afterId = (int) $request->query('after_id', 0);
        $messagesQuery = $chat->messages();
        if ($afterId > 0) {
            $messagesQuery->where('id', '>', $afterId);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'chat' => $this->formatChatPayload($chat),
                'messages' => $messagesQuery->get(),
            ],
        ]);
    }

    /**
     * Escalate local bot conversation to in-system Customer Service queue.
     */
    public function escalate(Request $request, string $sessionToken)
    {
        $validated = $request->validate([
            'visitor_name' => 'nullable|string|max:120',
            'visitor_contact' => 'nullable|string|max:120',
            'question' => 'required|string|max:1500',
            'source_page' => 'nullable|string|max:120',
            'history' => 'nullable|array|max:8',
            'history.*.sender' => 'nullable|string|max:32',
            'history.*.text' => 'nullable|string|max:800',
        ]);

        $authUser = $request->user('sanctum');
        $chat = SupportChat::where('session_token', $sessionToken)->first();

        if (!$chat) {
            $safeToken = preg_match('/^[a-f0-9]{16,64}$/i', $sessionToken)
                ? $sessionToken
                : bin2hex(random_bytes(20));

            $chat = SupportChat::create([
                'session_token' => $safeToken,
                'user_id' => $authUser?->id,
                'business_id' => $authUser?->business_id,
                'source_page' => $validated['source_page'] ?? null,
                'status' => 'bot',
            ]);
        }

        $name = trim((string) ($validated['visitor_name'] ?? ''))
            ?: ($chat->visitor_name ?: ($authUser?->name ?: 'Pengunjung TANDHA'));
        $contact = trim((string) ($validated['visitor_contact'] ?? ''))
            ?: ($chat->visitor_contact ?: ($authUser ? ($authUser->email ?: $authUser->phone) : '-'));
        $question = trim($validated['question']);

        // Store recent local bot Q&A context on first escalation so CS understands prior context
        $history = $validated['history'] ?? [];
        $hasMessagesAlready = $chat->messages()->exists();
        if (!$hasMessagesAlready && is_array($history) && count($history) > 0) {
            $contextLines = [];
            foreach (array_slice($history, -4) as $entry) {
                $senderLabel = ($entry['sender'] ?? '') === 'user' ? 'Pengunjung' : 'Bot';
                $entryText = trim((string) ($entry['text'] ?? ''));
                if ($entryText !== '') {
                    $contextLines[] = "{$senderLabel}: " . mb_substr($entryText, 0, 220);
                }
            }
            if (count($contextLines) > 0) {
                SupportChatMessage::create([
                    'support_chat_id' => $chat->id,
                    'sender_type' => 'bot',
                    'sender_name' => 'Ringkasan FAQ Awal',
                    'message' => implode("\n", $contextLines),
                ]);
            }
        }

        $schedule = SupportChat::scheduleSummary();
        $isOpenHours = (bool) ($schedule['is_open'] ?? true);
        $nextStatus = $isOpenHours
            ? ($chat->status === 'active_cs' ? 'active_cs' : 'waiting_cs')
            : 'queued_offhours';
        $queuedUntil = $isOpenHours || empty($schedule['next_open_at'])
            ? null
            : Carbon::parse($schedule['next_open_at']);

        $chat->update([
            'user_id' => $chat->user_id ?: $authUser?->id,
            'business_id' => $chat->business_id ?: $authUser?->business_id,
            'visitor_name' => $name,
            'visitor_contact' => $contact,
            'subject' => $chat->subject ?: mb_substr($question, 0, 180),
            'source_page' => $validated['source_page'] ?? $chat->source_page,
            'status' => $nextStatus,
            'unread_for_cs' => (int) $chat->unread_for_cs + 1,
            'unread_for_visitor' => 0,
            'last_message_at' => now(),
            'queued_until' => $queuedUntil,
            'resolved_at' => null,
        ]);

        SupportChatMessage::create([
            'support_chat_id' => $chat->id,
            'sender_type' => 'visitor',
            'sender_user_id' => $authUser?->id,
            'sender_name' => $name,
            'message' => $question,
        ]);

        $ackMessage = $isOpenHours
            ? "Terima kasih {$name}. Pesan Anda sudah diteruskan ke Tim Customer Service TANDHA dan menunggu balasan langsung di ruang chat ini."
            : "Terima kasih {$name}. Saat ini di luar jam layanan Customer Service ({$schedule['hours_label']}). Chat Anda ditahan terlebih dahulu dan akan otomatis diteruskan mulai {$schedule['next_open_label']}.";

        SupportChatMessage::create([
            'support_chat_id' => $chat->id,
            'sender_type' => 'bot',
            'sender_name' => 'ASISTEN TANDHA',
            'message' => $ackMessage,
        ]);

        ActivityLog::record(
            $chat->business_id,
            $authUser?->id,
            'support_chat_escalated',
            'SupportChat',
            $chat->id,
            ['visitor_name' => $name, 'source_page' => $chat->source_page, 'status' => $nextStatus],
            $request->ip()
        );

        return response()->json([
            'status' => 'success',
            'message' => $isOpenHours
                ? 'Percakapan terhubung ke Customer Service TANDHA.'
                : "Di luar jam layanan: chat ditahan dan diteruskan {$schedule['next_open_label']}.",
            'data' => [
                'chat' => $this->formatChatPayload($chat->fresh()),
                'messages' => $chat->messages()->get(),
            ],
        ], 201);
    }

    /**
     * Visitor sends a follow-up live chat message into their CS thread.
     */
    public function sendVisitorMessage(Request $request, string $sessionToken)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        $chat = SupportChat::where('session_token', $sessionToken)->first();
        if ($chat && $chat->isExpired()) {
            SupportChat::deleteChatsWithMessages([$chat->id]);
            $chat = null;
        }
        if (!$chat) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sesi chat tidak ditemukan.',
            ], 404);
        }

        $authUser = $request->user('sanctum');
        $text = trim($validated['message']);
        $schedule = SupportChat::scheduleSummary();
        $isOpenHours = (bool) ($schedule['is_open'] ?? true);
        $wasQueued = ($chat->status === 'queued_offhours');

        if ($isOpenHours) {
            $nextStatus = in_array($chat->status, ['bot', 'resolved', 'queued_offhours'], true) ? 'waiting_cs' : $chat->status;
            $queuedUntil = null;
        } else {
            $nextStatus = 'queued_offhours';
            $queuedUntil = !empty($schedule['next_open_at']) ? Carbon::parse($schedule['next_open_at']) : null;
        }

        $msg = SupportChatMessage::create([
            'support_chat_id' => $chat->id,
            'sender_type' => 'visitor',
            'sender_user_id' => $authUser?->id,
            'sender_name' => $chat->visitor_name ?: ($authUser?->name ?: 'Pengunjung TANDHA'),
            'message' => $text,
        ]);

        if (!$isOpenHours && !$wasQueued) {
            SupportChatMessage::create([
                'support_chat_id' => $chat->id,
                'sender_type' => 'bot',
                'sender_name' => 'ASISTEN TANDHA',
                'message' => "Saat ini di luar jam layanan Customer Service ({$schedule['hours_label']}). Pesan Anda ditahan terlebih dahulu dan otomatis masuk ke antrean CS mulai {$schedule['next_open_label']}.",
            ]);
        }

        $chat->update([
            'status' => $nextStatus,
            'subject' => $chat->subject ?: mb_substr($text, 0, 180),
            'unread_for_cs' => (int) $chat->unread_for_cs + 1,
            'last_message_at' => now(),
            'queued_until' => $queuedUntil,
            'resolved_at' => null,
        ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'chat' => $this->formatChatPayload($chat->fresh()),
                'message' => $msg,
                'messages' => $chat->messages()->get(),
            ],
        ], 201);
    }

    /**
     * CS Inbox: List all escalated / active / resolved live support chats.
     */
    public function csIndex(Request $request)
    {
        $this->ensureCsOrSuperAdmin($request);
        $this->pruneExpiredChatsIfDue();

        $statusFilter = (string) $request->query('status', 'open');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = SupportChat::with(['user:id,name,email,phone,role', 'business:id,name', 'assignedCs:id,name,role', 'latestMessage'])
            ->where(function ($q) {
                $q->whereIn('status', ['waiting_cs', 'active_cs', 'queued_offhours', 'resolved'])
                    ->orWhereHas('messages');
            });

        if ($statusFilter === 'open') {
            $baseQuery->whereIn('status', ['waiting_cs', 'active_cs']);
        } elseif (in_array($statusFilter, ['waiting_cs', 'active_cs', 'queued_offhours', 'resolved'], true)) {
            $baseQuery->where('status', $statusFilter);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $baseQuery->where(function ($q) use ($like) {
                $q->where('visitor_name', 'like', $like)
                    ->orWhere('visitor_contact', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhereHas('business', function ($bq) use ($like) {
                        $bq->where('name', 'like', $like);
                    });
            });
        }

        $chats = $baseQuery
            ->orderByRaw("CASE WHEN status = 'waiting_cs' THEN 0 WHEN status = 'active_cs' THEN 1 WHEN status = 'queued_offhours' THEN 2 WHEN status = 'bot' THEN 3 ELSE 4 END")
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(function (SupportChat $chat) {
                $payload = $this->formatChatPayload($chat);
                $payload['latest_message'] = $chat->latestMessage ? [
                    'sender_type' => $chat->latestMessage->sender_type,
                    'sender_name' => $chat->latestMessage->sender_name,
                    'message' => $chat->latestMessage->message,
                    'created_at' => optional($chat->latestMessage->created_at)->toIso8601String(),
                ] : null;
                return $payload;
            });

        $waitingCount = SupportChat::where('status', 'waiting_cs')->count();
        $activeCount = SupportChat::where('status', 'active_cs')->count();
        $queuedCount = SupportChat::where('status', 'queued_offhours')->count();
        $resolvedCount = SupportChat::where('status', 'resolved')->count();
        $totalUnread = (int) SupportChat::whereIn('status', ['waiting_cs', 'active_cs'])->sum('unread_for_cs');

        return response()->json([
            'status' => 'success',
            'data' => [
                'chats' => $chats,
                'counts' => [
                    'waiting' => $waitingCount,
                    'active' => $activeCount,
                    'queued' => $queuedCount,
                    'open' => $waitingCount + $activeCount,
                    'resolved' => $resolvedCount,
                    'total_unread' => $totalUnread,
                ],
            ],
        ]);
    }

    /**
     * CS Inbox: Read full chat conversation and mark unread as read for CS.
     */
    public function csShow(Request $request, int $id)
    {
        $this->ensureCsOrSuperAdmin($request);

        $chat = SupportChat::with(['user:id,name,email,phone,role', 'business:id,name', 'assignedCs:id,name,role'])
            ->findOrFail($id);

        if ($chat->unread_for_cs > 0) {
            $chat->update(['unread_for_cs' => 0]);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'chat' => $this->formatChatPayload($chat->fresh()),
                'messages' => $chat->messages()->get(),
            ],
        ]);
    }

    /**
     * CS Inbox: Customer Service agent replies to visitor chat.
     */
    public function csReply(Request $request, int $id)
    {
        $csUser = $this->ensureCsOrSuperAdmin($request);

        $validated = $request->validate([
            'message' => 'required|string|max:2500',
        ]);

        $chat = SupportChat::findOrFail($id);
        $text = trim($validated['message']);

        $msg = SupportChatMessage::create([
            'support_chat_id' => $chat->id,
            'sender_type' => 'customer_service',
            'sender_user_id' => $csUser->id,
            'sender_name' => $csUser->name,
            'message' => $text,
        ]);

        $chat->update([
            'assigned_cs_id' => $csUser->id,
            'status' => 'active_cs',
            'unread_for_cs' => 0,
            'unread_for_visitor' => (int) $chat->unread_for_visitor + 1,
            'last_message_at' => now(),
            'queued_until' => null,
            'resolved_at' => null,
        ]);

        Cache::forget($this->csTypingCacheKey($chat->id));

        ActivityLog::record(
            $chat->business_id,
            $csUser->id,
            'support_chat_cs_replied',
            'SupportChat',
            $chat->id,
            ['cs_name' => $csUser->name],
            $request->ip()
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Balasan terkirim ke pengunjung.',
            'data' => [
                'chat' => $this->formatChatPayload($chat->fresh()),
                'message' => $msg,
            ],
        ], 201);
    }

    /**
     * CS Inbox: Broadcast ephemeral typing state for a visitor chat thread.
     */
    public function csTyping(Request $request, int $id)
    {
        $csUser = $this->ensureCsOrSuperAdmin($request);

        $validated = $request->validate([
            'is_typing' => 'required|boolean',
        ]);

        $chat = SupportChat::findOrFail($id);
        $key = $this->csTypingCacheKey($chat->id);

        if ($validated['is_typing']) {
            $payload = [
                'name' => $csUser->name,
                'at' => now()->toIso8601String(),
            ];
            Cache::put($key, $payload, now()->addSeconds(6));
        } else {
            $payload = null;
            Cache::forget($key);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'cs_typing' => $payload,
            ],
        ]);
    }

    /**
     * CS Inbox: Mark chat session resolved.
     */
    public function csResolve(Request $request, int $id)
    {
        $csUser = $this->ensureCsOrSuperAdmin($request);

        $chat = SupportChat::findOrFail($id);
        Cache::forget($this->csTypingCacheKey($chat->id));
        $chat->update([
            'assigned_cs_id' => $chat->assigned_cs_id ?: $csUser->id,
            'status' => 'resolved',
            'unread_for_cs' => 0,
            'unread_for_visitor' => (int) $chat->unread_for_visitor + 1,
            'resolved_at' => now(),
            'last_message_at' => now(),
        ]);

        SupportChatMessage::create([
            'support_chat_id' => $chat->id,
            'sender_type' => 'bot',
            'sender_name' => 'ASISTEN TANDHA',
            'message' => "Sesi live chat telah ditandai selesai oleh {$csUser->name}. Jika ada pertanyaan lain, Anda dapat menulis pesan baru kapan saja.",
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Chat ditandai selesai.',
            'data' => [
                'chat' => $this->formatChatPayload($chat->fresh()),
                'messages' => $chat->messages()->get(),
            ],
        ]);
    }

    /**
     * Superadmin only: List & create Customer Service platform agents.
     */
    public function csAgents(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Akses khusus Super Admin.');
        }

        $agents = User::where('role', 'customer_service')
            ->orderByDesc('id')
            ->get(['id', 'name', 'email', 'phone', 'is_active', 'created_at']);

        return response()->json([
            'status' => 'success',
            'data' => $agents,
        ]);
    }

    public function storeCsAgent(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Akses khusus Super Admin.');
        }

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', Rule::unique('users', 'email')],
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:6',
        ]);

        $agent = User::create([
            'name' => trim($validated['name']),
            'email' => $validated['email'],
            'phone' => trim((string) ($validated['phone'] ?? '')) ?: null,
            'password' => Hash::make($validated['password']),
            'role' => 'customer_service',
            'is_active' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Akun Customer Service berhasil dibuat.',
            'data' => $agent->only(['id', 'name', 'email', 'phone', 'role', 'is_active']),
        ], 201);
    }

    public function toggleCsAgent(Request $request, int $id)
    {
        $user = $request->user();
        if (!$user || !$user->isSuperAdmin()) {
            abort(403, 'Akses khusus Super Admin.');
        }

        $agent = User::where('role', 'customer_service')->findOrFail($id);
        $agent->update(['is_active' => !$agent->is_active]);

        return response()->json([
            'status' => 'success',
            'message' => $agent->is_active ? 'Akun Customer Service diaktifkan.' : 'Akun Customer Service dinonaktifkan.',
            'data' => $agent->only(['id', 'name', 'email', 'phone', 'role', 'is_active']),
        ]);
    }

    /**
     * Lightweight endpoint polled by TANDHA CS Android APK background monitor & Dashboard alerts.
     */
    public function csNotificationSummary(Request $request)
    {
        $this->ensureCsOrSuperAdmin($request);
        $this->pruneExpiredChatsIfDue();

        $waitingCount = SupportChat::where('status', 'waiting_cs')->count();
        $activeCount = SupportChat::where('status', 'active_cs')->count();
        $totalUnread = (int) SupportChat::whereIn('status', ['waiting_cs', 'active_cs'])->sum('unread_for_cs');

        $latestMsg = SupportChatMessage::with(['chat:id,visitor_name,visitor_contact,status,subject,source_page'])
            ->where('sender_type', 'visitor')
            ->whereHas('chat', function ($q) {
                $q->whereIn('status', ['waiting_cs', 'active_cs']);
            })
            ->latest('id')
            ->first();

        return response()->json([
            'status' => 'success',
            'data' => [
                'waiting_count' => $waitingCount,
                'active_count' => $activeCount,
                'open_count' => $waitingCount + $activeCount,
                'total_unread' => $totalUnread,
                'latest_visitor_message' => $latestMsg ? [
                    'message_id' => $latestMsg->id,
                    'chat_id' => $latestMsg->support_chat_id,
                    'visitor_name' => $latestMsg->chat?->visitor_name ?: $latestMsg->sender_name,
                    'message' => mb_substr((string) $latestMsg->message, 0, 160),
                    'status' => $latestMsg->chat?->status,
                    'created_at' => optional($latestMsg->created_at)->toIso8601String(),
                ] : null,
            ],
        ]);
    }
}
