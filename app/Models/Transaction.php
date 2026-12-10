<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $table = 'Transactions';
    protected $primaryKey = 'TransactionID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'TransactionID', 'UserID', 'TransactionDate', 'DiscountID', 'DiscountType',
        'DiscountAmount', 'DiscountReason', 'SubTotal', 'TotalAmount', 'PaymentMethod',
    ];

    protected $casts = [
        'TransactionDate' => 'date',
        'DiscountAmount' => 'float',
        'SubTotal' => 'float',
        'TotalAmount' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'UserID', 'UserID');
    }

    public function discount()
    {
        return $this->belongsTo(Discount::class, 'DiscountID', 'DiscountID');
    }

    public function details()
    {
        return $this->hasMany(TransactionDetail::class, 'TransactionID', 'TransactionID');
    }

    // Backward-compatible alias used by existing reports/controllers.
    public function items()
    {
        return $this->details();
    }

    public function getTotalAttribute(): float
    {
        return (float) $this->getRawOriginal('TotalAmount');
    }

    public function getSubtotalAttribute(): float
    {
        return (float) $this->getRawOriginal('SubTotal');
    }

    public function getPaymentMethodAttribute(): ?string
    {
        return $this->getAttributeFromArray('PaymentMethod');
    }

    // Compatibility aliases for existing dashboard and reporting queries.
    public function getIdAttribute()
    {
        return $this->getRawOriginal('TransactionID');
    }

    public function getCreatedAtAttribute()
    {
        $date = $this->getAttribute('TransactionDate');

        return $date instanceof \Carbon\Carbon ? $date : \Carbon\Carbon::parse($date);
    }

    public function getStatusAttribute(): string
    {
        return 'completed';
    }

    public function getInvoiceNumberAttribute(): string
    {
        return (string) $this->getRawOriginal('TransactionID');
    }

    public function getCustomerNameAttribute(): string
    {
        return '';
    }

    public function getTaxAttribute(): float
    {
        return 0.0;
    }

    public function getDiscountAttribute(): float
    {
        return (float) $this->getRawOriginal('DiscountAmount');
    }

    public function getPaymentAmountAttribute(): float
    {
        return (float) $this->getRawOriginal('TotalAmount');
    }

    public function getChangeAmountAttribute(): float
    {
        return 0.0;
    }
}
