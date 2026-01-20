<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DriverCloseOrderRequests extends Model
{
    use HasFactory;
    public function order()
    {
        return $this->hasOne(OrderModel::class,'order_id','order_id');
    }
    public function deligate_request()
    {
        return $this->hasOne(UserDeligateServices::class,'id','order_id');
    }
    public function user()
      {
        return $this->hasOne(User::class, 'id', 'driver_id');
      }
}
