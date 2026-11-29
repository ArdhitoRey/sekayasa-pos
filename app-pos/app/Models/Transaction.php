<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'business_id',
        'outlet_id',
        'cashier_id',
        'shift_id',
        'customer_id',
        'invoice_number',
        'queue_number',
        'subtotal',
        'discount_type',
        'discount_amount',
        'discount_total',
        'tax_percentage',
        'tax_amount',
        'service_charge_amount',
        'rounding_amount',
        'total_amount',
        'paid_total',
        'due_amount',
        'payment_status', // paid, held, voided, refunded
        'receivable_status', // settled, partial, unpaid
        'receivable_due_date',
        'notes',
    ];

    protected $casts = [
        'queue_number' => 'integer',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax_percentage' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'service_charge_amount' => 'decimal:2',
        'rounding_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_total' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'receivable_due_date' => 'date:Y-m-d',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function shift()
    {
        return $this->belongsTo(CashierShift::class, 'shift_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->orderBy('id');
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }
}
