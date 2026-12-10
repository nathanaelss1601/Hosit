<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    protected $table = 'Stocks';
    protected $primaryKey = 'StockID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['StockID', 'Name', 'Unit', 'MinStock'];
    protected $casts = ['MinStock' => 'float'];

    public function recipes() { return $this->hasMany(Recipe::class, 'StockID', 'StockID'); }
    public function batches() { return $this->hasMany(StockBatch::class, 'StockID', 'StockID'); }
    public function logs() { return $this->hasMany(StockLog::class, 'StockID', 'StockID'); }
}
