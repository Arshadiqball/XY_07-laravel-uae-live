<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CouponProducts extends Model
{
    use HasFactory;

    public static function insertproduct($id, $products)
    {
        CouponProducts::where('coupon_id', $id)->delete();
        if (!empty($products)) {
            foreach ($products as $value) {
                $couponprod = new CouponProducts();
                $couponprod->coupon_id   = $id;
                $couponprod->product_id = $value;
                $couponprod->save();
            }
        }
    }
}
