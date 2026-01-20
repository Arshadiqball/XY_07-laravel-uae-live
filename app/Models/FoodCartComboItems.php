<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FoodCartComboItems extends Model
{
    use HasFactory;
    
    public function combo()
    {
        return $this->belongsTo(FoodProductCombo::class, 'food_product_combo_id','id');
    }
    public function combo_item()
    {
        return $this->belongsTo(FoodProductComboItems::class, 'food_product_item_id','id');
    }
}
