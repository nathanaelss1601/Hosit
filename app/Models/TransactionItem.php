<?php

namespace App\Models;

class TransactionItem extends TransactionDetail
{
    public function getIdAttribute()
    {
        return $this->getRawOriginal('DetailID');
    }

    public function getTransactionIdAttribute()
    {
        return $this->getRawOriginal('TransactionID');
    }

    public function getProductIdAttribute()
    {
        return $this->getRawOriginal('MenuID');
    }

    public function getProductNameAttribute()
    {
        return $this->menu?->name;
    }

    public function getSubtotalAttribute(): float
    {
        return (float) $this->getRawOriginal('SubtotalPrice');
    }

    public function product()
    {
        return $this->menu();
    }
}
