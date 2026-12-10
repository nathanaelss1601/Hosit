<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockLog extends Model
{
    protected $table = 'Stock_Logs';
    protected $primaryKey = 'LogID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['LogID', 'StockID', 'Type', 'Quantity', 'LogDate', 'InDate', 'ExpDate'];
    protected $casts = ['Quantity' => 'float', 'LogDate' => 'date', 'InDate' => 'date', 'ExpDate' => 'date'];

    public function stock() { return $this->belongsTo(Stock::class, 'StockID', 'StockID'); }
}
