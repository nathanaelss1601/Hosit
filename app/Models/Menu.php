<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $table = 'Menus';
    protected $primaryKey = 'MenuID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['MenuID', 'Name', 'Price', 'CategoryID', 'name', 'price', 'category_id'];
    protected $casts = ['Price' => 'float'];

    public function category() { return $this->belongsTo(Category::class, 'CategoryID', 'CategoryId'); }
    public function recipes() { return $this->hasMany(Recipe::class, 'MenuID', 'MenuID'); }
    public function transactionDetails() { return $this->hasMany(TransactionDetail::class, 'MenuID', 'MenuID'); }

    public function getIdAttribute() { return $this->getRawOriginal('MenuID'); }
    public function getNameAttribute(): ?string { return $this->getRawOriginal('Name'); }
    public function getPriceAttribute(): float { return (float) $this->getRawOriginal('Price'); }
    public function getCategoryIdAttribute() { return $this->getRawOriginal('CategoryID'); }
    public function setNameAttribute($value): void { $this->attributes['Name'] = $value; }
    public function setPriceAttribute($value): void { $this->attributes['Price'] = $value; }
    public function setCategoryIdAttribute($value): void { $this->attributes['CategoryID'] = $value; }

    protected static function booted(): void
    {
        static::creating(function (Menu $menu) {
            $menu->MenuID ??= 'MNU' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 7));
        });
    }
}
