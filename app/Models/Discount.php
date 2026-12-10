<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $table = 'Discounts';
    protected $primaryKey = 'DiscountID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['DiscountID', 'Name', 'Type', 'Value', 'MinPurchase', 'MaxDiscount', 'StartDate', 'EndDate', 'Is_Active'];
    protected $casts = ['Value' => 'float', 'MinPurchase' => 'float', 'MaxDiscount' => 'float', 'StartDate' => 'date', 'EndDate' => 'date', 'Is_Active' => 'boolean'];

    public function transactions() { return $this->hasMany(Transaction::class, 'DiscountID', 'DiscountID'); }
    public function transactionDetails() { return $this->hasMany(TransactionDetail::class, 'DiscountID', 'DiscountID'); }
}
