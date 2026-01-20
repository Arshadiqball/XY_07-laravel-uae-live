<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CouponReservationProducts extends Model
{
    use HasFactory;

    protected $table = 'coupon_reservation_products';

    public $timestamps = false;

    protected $fillable = [
        'coupon_id',
        'reservation_product_id',
    ];

    public function coupon()
    {
        return $this->belongsTo(Coupons::class, 'coupon_id', 'coupon_id');
    }

    public function reservationProduct()
    {
        return $this->belongsTo(ReservationProduct::class, 'reservation_product_id', 'id');
    }
}
