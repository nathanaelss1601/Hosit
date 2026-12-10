<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockBatch extends Model
{
    protected $table = 'Stock_Batches';
    protected $primaryKey = 'BatchID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['BatchID', 'StockID', 'InitialQuantity', 'SupplierID', 'PurchasePrice', 'InDate', 'ExpDate'];
    protected $casts = ['InitialQuantity' => 'float', 'PurchasePrice' => 'float', 'InDate' => 'date', 'ExpDate' => 'date'];

    public function stock() { return $this->belongsTo(Stock::class, 'StockID', 'StockID'); }
    public function supplier() { return $this->belongsTo(Supplier::class, 'SupplierID', 'SupplierID'); }
}
