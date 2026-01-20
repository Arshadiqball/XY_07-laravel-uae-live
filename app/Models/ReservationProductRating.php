<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReservationProductRating extends Model
{
    use HasFactory;

    public function getRatingsAttribute($ratings){
        return floor($ratings * 10) / 10;
    }

    public function reservation_product(){
        return $this->belongsTo(ReservationProduct::class);
    }
    public function user()
    {
        return $this->belongsTo('App\Models\User', 'user_id');
    }
    public function customer()
    {
        return $this->belongsTo('App\Models\User', 'user_id');
    }
    function store()
    {
        return $this->belongsTo('App\Models\User', 'vendor_id');
    }
}
