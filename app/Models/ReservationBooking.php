<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class ReservationBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'admin_commission'
    ];

    protected $guarded = ['id'];

    protected $table = 'reservation_bookings';

    const BookingNameHotel = 'Hotel';
    const BookingNameGround = 'Playground';

    public function activity_type()
    {
        return $this->belongsTo(ActivityType::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withDefault([
            'id' => "0",
            'name' => '',
            'email' => "",
            'dial_code' => "",
            'phone' => "",
            'firebase_user_key' => "",
            'user_device_token' => "",
            'user_image' => ''
        ]);
    }

    public function customer()
    {
        return $this->hasOne(User::class, 'id', 'user_id')->withDefault([
            'id' => "0",
            'name' => '',
            'email' => "",
            'dial_code' => "",
            'phone' => "",
            'firebase_user_key' => "",
            'user_device_token' => "",
            'user_image' => ''
        ]);
    }

    public function reservation_products()
    {
        return $this->belongsTo(ReservationProduct::class, 'reservation_product_id', 'id');
    }

    public function reservation_payment()
    {
        return $this->hasOne(ReservationBookingPayment::class);
    }

    public function vendor()
    {
        return $this->belongsTo(VendorModel::class, 'vendor_id',);
    }

    public function hotel_detail()
    {
        return $this->hasOne(ReservationBookingHotelDetail::class, 'reservation_booking_id');
    }

    public function diffInDays()
    {
        $to = \Carbon\Carbon::parse($this->end_date_time);
        $from = \Carbon\Carbon::parse($this->start_date_time);

        $days = $to->diffInDays($from);
        $days = $days > 0 ? $days : 1;

        return $days;
    }

    public function bookingTimeSlot()
    {
        return $this->hasOne(ReservationBookingTimeSlot::class, 'reservation_booking_id');
    }
    
    public function booked_time_slot()
    {
        return $this->hasOne(ReservationBookingTimeSlot::class, 'reservation_booking_id');
    }

    public function ratings()
    {
        return $this->hasOne(ReservationSellerRating::class, 'reservation_booking_id');
    }

    public function getStatusText()
    {
        return seller_reservation_status($this->status);
    }

    public function getCreatedAtAttribute($date)
    {
        return date('Y-m-d H:i:s',strtotime($date));
        return Carbon::createFromFormat('Y-m-d H:i:s', $this->attributes['created_at'])->format('d M Y h:iA');
    }

    public function getUpdatedAtAttribute($date)
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', $this->attributes['updated_at'])->format('d M Y h:iA');
    }

    public function getStartDateTime($date)
    {
        return Carbon::createFromFormat('Y-m-d H:i:s', $this->attributes['start_date_time'])->format('d M Y h:iA');
    }

    public function getCompletedOnAttribute($date){
        return date('Y-m-d H:i:s',strtotime($date));
    }

}
