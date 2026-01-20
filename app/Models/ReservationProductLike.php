<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReservationProductLike extends Model
{
    use HasFactory;

    protected $guarded = [
        'id'
    ];

    public function reservation_product() {
        return $this->belongsTo('App\Models\ReservationProduct', 'reservation_product_id', 'id');
    }
    public function user(){
        return $this->belongsTo('App\Models\User', 'user_id', 'id');
      }
}
