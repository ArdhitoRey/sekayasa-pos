<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportChatMessage extends Model
{
    protected $fillable = [
        'support_chat_id',
        'sender_type',
        'sender_user_id',
        'sender_name',
        'message',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function chat()
    {
        return $this->belongsTo(SupportChat::class, 'support_chat_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }
}
