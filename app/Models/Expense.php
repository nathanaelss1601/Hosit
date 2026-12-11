<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $table = 'Expenses';
    protected $primaryKey = 'ExpenseID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = [
        'ExpenseID',
        'UserID',
        'Category',
        'ExpenseDate',
        'Amount',
        'Description',
    ];

    protected $casts = [
        'Amount' => 'float',
        'ExpenseDate' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'UserID', 'UserID');
    }

    public function getIdAttribute(): ?string
    {
        return $this->getAttribute('ExpenseID');
    }

    public function getAmountAttribute(): float
    {
        return (float) $this->getAttributeFromArray('Amount');
    }

    public function getExpenseDateAttribute()
    {
        $value = $this->getRawOriginal('ExpenseDate');

        if (!$value) {
            return null;
        }

        return \Carbon\Carbon::parse($value);
    }

    public function getCategoryAttribute(): ?string
    {
        return $this->getAttributeFromArray('Category');
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->getAttributeFromArray('Description');
    }

    public function getReceiptImageUrlAttribute(): ?string
    {
        return null;
    }

    public static function getCategories()
    {
        return ['Gaji Karyawan', 'Listrik', 'Air', 'Gas', 'Bahan Baku', 'Peralatan', 'Promosi & Marketing', 'Sewa Tempat', 'Maintenance', 'Lain-lain'];
    }

    protected static function booted(): void
    {
        static::creating(function (Expense $expense) {
            $expense->ExpenseID ??= 'EXP' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 7));
        });
    }
}
