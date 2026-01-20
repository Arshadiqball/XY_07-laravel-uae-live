<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FoodProductComboItems extends Model
{
    use HasFactory;

    protected $guarded = ['id', 'created_at', 'updated_at'];
    
    protected $appends = ['currency_code'];

    public function foodItem()
    {
        return $this->belongsTo(FoodItems::class, 'food_product_id','id');
    }

    public function foodCombo()
    {
        return $this->belongsTo(FoodProductCombo::class, 'food_product_combo_id');
    }
    
    public function getCurrencyCodeAttribute(){
        return config('global.default_currency_code');
    }
    public function sub_combo_items()
    {
        return $this->hasMany(FoodProductComboItems::class, 'parent_id','id');
    }
}
