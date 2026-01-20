<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FoodOrderComboItems extends Model
{
    use HasFactory;
    protected $appends = ['currency_code'];
    
    public function product_item()
    {
        return $this->belongsTo(FoodItems::class, 'food_product_id','id');
    }
    public function getCurrencyCodeAttribute(){
        return config('global.default_currency_code');
    }
}
