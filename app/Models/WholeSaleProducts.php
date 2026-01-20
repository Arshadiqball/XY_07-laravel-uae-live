<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WholeSaleProducts extends Model
{
    use HasFactory;
    public function ProductImages(){
        return $this->hasMany('App\Models\WholeSaleProductImages', 'product_id');
    }

    function store(){
        return $this->belongsTo('App\Models\User', 'store_id');
    }
}
