<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $table = 'Suppliers';
    protected $primaryKey = 'SupplierID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['SupplierID', 'CompanyName', 'CPName', 'PhoneNumber', 'Description'];

    public function stockBatches() { return $this->hasMany(StockBatch::class, 'SupplierID', 'SupplierID'); }
}
