<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SupportChat extends Model
{
    public const RETENTION_HOURS = 24;

    protected $fillable = [
        'session_token',
        'user_id',
        'business_id',
        'visitor_name',
        'visitor_contact',
        'subject',
        'source_page',
        'status',
        'assigned_cs_id',
        'unread_for_cs',
        'unread_for_visitor',
        'last_message_at',
        'queued_until',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'unread_for_cs' => 'integer',
            'unread_for_visitor' => 'integer',
            'last_message_at' => 'datetime',
            'queued_until' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function assignedCs()
    {
        return $this->belongsTo(User::class, 'assigned_cs_id');
    }

    public function messages()
    {
        return $this->hasMany(SupportChatMessage::class)->orderBy('id');
    }

    public function latestMessage()
    {
        return $this->hasOne(SupportChatMessage::class)->latestOfMany();
    }

    public function isExpired(int $hours = self::RETENTION_HOURS): bool
    {
        $cutoff = now()->subHours(max(1, $hours));
        if ($this->status === 'queued_offhours') {
            if ($this->queued_until === null) {
                return false;
            }

            return $this->queued_until->copy()->addHours(max(1, $hours))->lessThanOrEqualTo(now());
        }

        $lastAt = $this->last_message_at ?: $this->created_at;

        return $lastAt !== null && $lastAt->lessThanOrEqualTo($cutoff);
    }

    /**
     * Evaluate current CS operating schedule (Senin–Sabtu, 08.30–17.30 WIB by default).
     */
    public static function scheduleSummary(?CarbonInterface $reference = null): array
    {
        $tz = (string) config('services.support.timezone', 'Asia/Jakarta');
        $openTime = (string) config('services.support.open_time', '08:30');
        $closeTime = (string) config('services.support.close_time', '17:30');
        $openDays = array_values(array_map('intval', (array) config('services.support.open_days', [1, 2, 3, 4, 5, 6])));
        if ($openDays === []) {
            $openDays = [1, 2, 3, 4, 5, 6];
        }
        $hoursLabel = (string) config('services.support.hours_label', 'Senin – Sabtu, 08.30 – 17.30 WIB');
        $enforce = (bool) config('services.support.enforce_hours', true);

        [$openHour, $openMin] = array_pad(array_map('intval', explode(':', $openTime)), 2, 0);
        [$closeHour, $closeMin] = array_pad(array_map('intval', explode(':', $closeTime)), 2, 0);

        $nowTz = ($reference ? $reference->copy() : now())->setTimezone($tz);
        $openToday = $nowTz->copy()->setTime($openHour, $openMin, 0);
        $closeToday = $nowTz->copy()->setTime($closeHour, $closeMin, 0);

        $isOpen = !$enforce || (
            in_array((int) $nowTz->dayOfWeekIso, $openDays, true)
            && $nowTz->greaterThanOrEqualTo($openToday)
            && $nowTz->lessThan($closeToday)
        );

        $nextOpenAt = null;
        $nextOpenLabel = '';
        $nextOpenShort = '';

        if (!$isOpen) {
            if (in_array((int) $nowTz->dayOfWeekIso, $openDays, true) && $nowTz->lessThan($openToday)) {
                $nextOpenAt = $openToday->copy();
            } else {
                $candidate = $nowTz->copy()->addDay()->setTime($openHour, $openMin, 0);
                for ($i = 0; $i < 7; $i++) {
                    if (in_array((int) $candidate->dayOfWeekIso, $openDays, true)) {
                        break;
                    }
                    $candidate->addDay();
                }
                $nextOpenAt = $candidate;
            }

            $openDisplay = str_pad((string) $openHour, 2, '0', STR_PAD_LEFT) . '.' . str_pad((string) $openMin, 2, '0', STR_PAD_LEFT);
            $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
            $dayName = $dayNames[(int) $nextOpenAt->dayOfWeekIso] ?? 'hari kerja';

            if ($nextOpenAt->toDateString() === $nowTz->toDateString()) {
                $nextOpenLabel = "hari ini pukul {$openDisplay} WIB";
                $nextOpenShort = "Hari Ini {$openDisplay} WIB";
            } elseif ($nextOpenAt->toDateString() === $nowTz->copy()->addDay()->toDateString()) {
                $nextOpenLabel = "besok pukul {$openDisplay} WIB";
                $nextOpenShort = "Besok {$openDisplay} WIB";
            } else {
                $nextOpenLabel = "hari {$dayName} pukul {$openDisplay} WIB";
                $nextOpenShort = "{$dayName} {$openDisplay} WIB";
            }
        }

        return [
            'is_open' => $isOpen,
            'timezone' => $tz,
            'open_time' => sprintf('%02d:%02d', $openHour, $openMin),
            'close_time' => sprintf('%02d:%02d', $closeHour, $closeMin),
            'open_days' => $openDays,
            'hours_label' => $hoursLabel,
            'next_open_at' => $nextOpenAt?->toIso8601String(),
            'next_open_label' => $nextOpenLabel,
            'next_open_short' => $nextOpenShort,
        ];
    }

    /**
     * Promote held off-hours CS chats into active waiting queue once opening time arrives.
     */
    public static function releaseDueQueuedChats(): int
    {
        $schedule = static::scheduleSummary();
        if (!$schedule['is_open']) {
            return 0;
        }

        $dueChats = static::query()
            ->where('status', 'queued_offhours')
            ->where(function ($q) {
                $q->whereNull('queued_until')->orWhere('queued_until', '<=', now());
            })
            ->get();

        $released = 0;
        foreach ($dueChats as $chat) {
            $chat->update([
                'status' => 'waiting_cs',
                'queued_until' => null,
                'unread_for_cs' => max(1, (int) $chat->unread_for_cs),
                'last_message_at' => now(),
                'resolved_at' => null,
            ]);

            SupportChatMessage::create([
                'support_chat_id' => $chat->id,
                'sender_type' => 'bot',
                'sender_name' => 'ASISTEN TANDHA',
                'message' => 'Jam operasional Customer Service TANDHA sudah buka. Percakapan Anda yang ditahan semalam kini diteruskan ke antrean Customer Service.',
            ]);

            $released++;
        }

        return $released;
    }

    /**
     * Delete expired/target support chats along with child messages & typing cache.
     *
     * @param  array<int, int|string>  $ids
     */
    public static function deleteChatsWithMessages(array $ids): int
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
        if ($cleanIds === []) {
            return 0;
        }

        foreach ($cleanIds as $id) {
            Cache::forget('support_chat:cs_typing:' . $id);
        }

        SupportChatMessage::whereIn('support_chat_id', $cleanIds)->delete();

        return static::whereIn('id', $cleanIds)->delete();
    }

    /**
     * Prune CS support chats older than 24 hours (1 day) to keep database lightweight.
     * Held off-hours chats retain their 24h allowance starting after queued_until.
     */
    public static function pruneExpired(int $hours = self::RETENTION_HOURS): int
    {
        $cutoff = now()->subHours(max(1, $hours));
        $totalDeleted = 0;

        static::query()
            ->where(function ($q) use ($cutoff) {
                $q->where(function ($nonQueued) use ($cutoff) {
                    $nonQueued->where('status', '!=', 'queued_offhours')
                        ->where(function ($ts) use ($cutoff) {
                            $ts->where('last_message_at', '<=', $cutoff)
                                ->orWhere(function ($q2) use ($cutoff) {
                                    $q2->whereNull('last_message_at')
                                        ->where('created_at', '<=', $cutoff);
                                });
                        });
                })->orWhere(function ($queued) use ($cutoff) {
                    $queued->where('status', 'queued_offhours')
                        ->whereNotNull('queued_until')
                        ->where('queued_until', '<=', $cutoff);
                });
            })
            ->select('id')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use (&$totalDeleted) {
                $totalDeleted += static::deleteChatsWithMessages($rows->pluck('id')->all());
            });

        return $totalDeleted;
    }
}
