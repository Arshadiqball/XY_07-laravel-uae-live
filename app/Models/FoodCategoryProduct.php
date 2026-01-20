<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FoodCategoryProduct extends Model
{
    use HasFactory;
    protected $table = 'food_category_products';


    protected $guarded = ['id', 'created_at', 'updated_at'];

    function category()
    {
        return $this->belongsTo(FoodCategory::class, 'food_category_id', 'id');
    }
    public function product()
    {
        return $this->belongsTo(FoodProduct::class, 'food_product_id');
    }
}
