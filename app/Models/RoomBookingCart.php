<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoomBookingCart extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function hotel()
    {
        return $this->belongsTo(VendorModel::class, 'hotel_id');
    }

    public function room()
    {
        return $this->belongsTo(ReservationProduct::class, 'room_id');
    }
}
