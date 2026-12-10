<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionDetail extends Model
{
    protected $table = 'Transaction_Details';
    protected $primaryKey = 'DetailID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['DetailID', 'TransactionID', 'MenuID', 'DiscountID', 'Quantity', 'Price', 'DiscountAmount', 'SubtotalPrice'];
    protected $casts = ['Quantity' => 'float', 'Price' => 'float', 'DiscountAmount' => 'float', 'SubtotalPrice' => 'float'];

    public function transaction() { return $this->belongsTo(Transaction::class, 'TransactionID', 'TransactionID'); }
    public function menu() { return $this->belongsTo(Menu::class, 'MenuID', 'MenuID'); }
    public function discount() { return $this->belongsTo(Discount::class, 'DiscountID', 'DiscountID'); }

    public function getProductNameAttribute(): string
    {
        return (string) ($this->menu?->Name ?? $this->getRawOriginal('MenuID'));
    }

    public function getQuantityAttribute(): float
    {
        return (float) $this->getRawOriginal('Quantity');
    }

    public function getPriceAttribute(): float
    {
        return (float) $this->getRawOriginal('Price');
    }

    public function getSubtotalAttribute(): float
    {
        return (float) $this->getRawOriginal('SubtotalPrice');
    }
}
