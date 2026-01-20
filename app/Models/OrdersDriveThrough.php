<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OrdersDriveThrough extends Model
{
    use softDeletes;
    protected $table    = 'orders_drive';
    protected $fillable = ['order_id', 'brand_id', 'country_id', 'state_id', 'city_id', 'category', 'plate_number','special_request'];
    public function order()
    {
        return $this->belongsTo(OrderModel::class, 'order_id');
    }

    public function country()
    {
        return $this->hasOne(CountryModel::class, 'id', 'country_id');
    }

    public function state(){
        return $this->hasOne(States::class, 'id', 'state_id');
    }

    public function city(){
        return $this->hasOne(Cities::class, 'id', 'city_id');
    }

    public function brand(){
        return  $this->hasOne(VehicleBrands::class, 'id', 'brand_id');
    }
}
