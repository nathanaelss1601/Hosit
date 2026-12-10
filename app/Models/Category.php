<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $table = 'Categories';
    protected $primaryKey = 'CategoryId';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['CategoryId', 'CategoryName', 'name'];

    public function menus()
    {
        return $this->hasMany(Menu::class, 'CategoryID', 'CategoryId');
    }

    // Backward-compatible alias for existing views/controllers.
    public function products()
    {
        return $this->menus();
    }

    public function getNameAttribute(): ?string
    {
        return $this->getRawOriginal('CategoryName');
    }

    public function getIdAttribute()
    {
        return $this->getRawOriginal('CategoryId');
    }

    public function setNameAttribute($value): void
    {
        $this->attributes['CategoryName'] = $value;
    }

    protected static function booted(): void
    {
        static::creating(function (Category $category) {
            $category->CategoryId ??= 'CAT' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 7));
        });
    }
}
