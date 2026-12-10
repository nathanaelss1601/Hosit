<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recipe extends Model
{
    protected $table = 'Recipes';
    protected $primaryKey = 'RecipeID';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['RecipeID', 'MenuID', 'StockID', 'Quantity'];
    protected $casts = ['Quantity' => 'float'];

    public function menu() { return $this->belongsTo(Menu::class, 'MenuID', 'MenuID'); }
    public function stock() { return $this->belongsTo(Stock::class, 'StockID', 'StockID'); }
}
