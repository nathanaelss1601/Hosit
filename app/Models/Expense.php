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

    protected $fillable = ['ExpenseID', 'UserID', 'Category', 'ExpenseDate', 'Amount', 'Description', 'user_id', 'category', 'description', 'amount', 'expense_date'];

    protected $casts = [
        'Amount' => 'float',
        'ExpenseDate' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'UserID', 'UserID');
    }

    public function getAmountAttribute(): float
    {
        return (float) $this->getAttributeFromArray('Amount');
    }

    public function getExpenseDateAttribute()
    {
        return $this->getAttribute('ExpenseDate');
    }

    public function getCategoryAttribute(): ?string
    {
        return $this->getAttributeFromArray('Category');
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->getAttributeFromArray('Description');
    }

    public function setUserIdAttribute($value): void
    {
        $this->attributes['UserID'] = $value;
    }

    public function setCategoryAttribute($value): void
    {
        $this->attributes['Category'] = $value;
    }

    public function setDescriptionAttribute($value): void
    {
        $this->attributes['Description'] = $value;
    }

    public function setAmountAttribute($value): void
    {
        $this->attributes['Amount'] = $value;
    }

    public function setExpenseDateAttribute($value): void
    {
        $this->attributes['ExpenseDate'] = $value;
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
