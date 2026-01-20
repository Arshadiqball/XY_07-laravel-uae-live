<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FoodCouponProduct extends Model
{
    use HasFactory;

    public $timestamps = false;

    public function coupon()
    {
        return $this->belongsTo(Coupons::class, 'coupon_id');
    }

    public function product()
    {
        return $this->belongsTo(FoodProduct::class, 'product_id');
    }
}
