<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartVehicle extends Model
{
    protected $table = 'cart_vehicle';
    protected $fillable = [
        'device_cart_id',
        'brand_id',
        'brand_logo',
        'city_logo', 
        'country_id',
        'city_id',
        'category',
        'plate_number',
        'customer_name',
        'customer_phone',
        'special_request'
    ];
}
