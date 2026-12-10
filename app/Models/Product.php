<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Menu
{
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'cost',
        'image',
        'is_available',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'cost' => 'decimal:2',
        'is_available' => 'boolean',
    ];

    public function getIdAttribute()
    {
        return $this->getRawOriginal('MenuID');
    }

    public function getNameAttribute(): ?string
    {
        return $this->getRawOriginal('Name');
    }

    public function getPriceAttribute(): float
    {
        return (float) $this->getRawOriginal('Price');
    }

    public function getCategoryIdAttribute()
    {
        return $this->getRawOriginal('CategoryID');
    }

    public function category()
    {
        return parent::category();
    }

    public function transactionItems()
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function getUnitProfitAttribute()
    {
        return $this->price - $this->cost;
    }

    public function getProfitMarginAttribute()
    {
        return $this->price > 0 ? (($this->price - $this->cost) / $this->price) * 100 : 0;
    }
}
