<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'transaction_id',
        'payment_method', // cash, transfer, qris, ewallet
        'amount_paid',
        'change_amount',
        'reference_number',
        'payment_type',
        'collected_by_user_id',
        'notes',
    ];

    protected $casts = [
        'amount_paid' => 'decimal:2',
        'change_amount' => 'decimal:2',
    ];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }

    public function collector()
    {
        return $this->belongsTo(User::class, 'collected_by_user_id');
    }
}
