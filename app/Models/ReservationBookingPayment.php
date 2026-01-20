<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReservationBookingPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'invoice_number',
        'client_reference_id',
        'session_id',
        'description',
        'amount',
        'email',
        'success_url',
        'cancel_url',
        'image'

    ];

    public function reservations(){
        return $this->belongsTo(ReservationBooking::class);
    }
}
