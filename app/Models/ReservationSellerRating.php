<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReservationSellerRating extends Model
{
    use HasFactory;

    public function user()
    {
        return $this->belongsTo('App\Models\User', 'user_id');
    }
    function store()
    {
        return $this->belongsTo('App\Models\User', 'vendor_id');
    }
    public function reservation_booking()
    {
        return $this->belongsTo(ReservationBooking::class, 'reservation_booking_id', 'id');
    }
}
