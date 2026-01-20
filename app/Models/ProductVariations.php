<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariations extends Model
{
    use HasFactory;
    protected $table='product_variations';
    protected $primaryKey='product_variations_id';

    public function product_variation_attribute_value(){
        return $this->belongsTo(Attribute_values::class, 'attribute_values_id', 'attribute_values_id')->select(['attribute_values_id','attribute_values','attribute_values_arabic','attribute_value_in','attribute_color']);
    }

    public function product_variation_attribute(){
        return $this->belongsTo(Attribute::class, 'attribute_id', 'attribute_id')->select(['attribute_id','attribute_name','attribute_name_arabic']);
    }
}
