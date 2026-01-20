<?php

namespace App\Models;

use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ReservationProduct extends Model
{
    use HasFactory;
    protected $table = 'reservation_products';

    public  static function getImagePath($file)
    {
        return get_uploaded_image_url($file, 'reservation_product_upload_dir', 'placeholder.png');
    }

    public function getPrimaryImageAttribute($primary_image)
    {

        return get_uploaded_image_url($primary_image, 'reservation_product_upload_dir', 'placeholder.png');
    }

    public function getCoverImageAttribute($cover_image)
    {

        return get_uploaded_image_url($cover_image, 'reservation_product_upload_dir', 'placeholder.png');
    }

    public function ratings()
    {
        return $this->hasMany(ReservationProductRating::class);
    }

    public function reservation_bookings()
    {
        return $this->hasMany(ReservationBooking::class);
    }

    public function content()
    {
        return $this->hasMany(ReservationProductContent::class);
    }

    public function account_type()
    {
        return $this->belongsTo(AccountType::class);
    }

    public function activity_type()
    {
        return $this->belongsTo(ActivityType::class);
    }

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id', 'id');
    }

    public function getFacilitiesAttribute($facilities)
    {
        $ids = json_decode($facilities);
        $array_facilities = Facility::select('id', 'name', 'icon')->whereIn('id', $ids)->get()->toArray();
        return $array_facilities ?? [];
    }

    public function likes()
    {
        return $this->hasMany(ReservationProductLike::class, 'reservation_product_id', 'id');
    }

    public function isLiked($user_id)
    {
        if (is_null($user_id) || $user_id == 0) {
            return "0";
        }
        $like = $this->likes()->where('user_id', $user_id)->first();

        if (is_null($like)) {
            return "0";
        }

        return "1";
    }

    public function hotel_detail()
    {
        return $this->hasOne(ReservationProductHotelDetail::class, 'reservation_product_id');
    }

    public function time_slots()
    {
        return $this->hasMany(ReservationProductTimeSlot::class, 'reservation_product_id');
    }

    public static function getBookedDatesForRoomType($id)
    {
        $bookings = ReservationBooking::with('hotel_detail')->where('reservation_product_id', $id)
            ->whereNotIn('status', [
                config('global.reservation_status_cancelled'),
                config('global.booking_status_rejected'),
                 config('global.booking_status_waiting_for_confirmation')
            ])
            ->get();

        $available_count = ReservationProductHotelDetail::where('reservation_product_id', $id)->first()->count ?? 0;

        $booked_dates = [];

        foreach ($bookings as $booking) {
            $booked_room_count = $booking->hotel_detail->count ?? 0;
            $start_date = $booking->start_date_time;
            $end_date = $booking->end_date_time;
            $end_date =  date('Y-m-d H:i:s',strtotime($end_date." -1 days"));
            //$end_date =  date('Y-m-d H:i:s',strtotime($end_date." -2 days"));
            $dates = CarbonPeriod::create($start_date, $end_date)->toArray();

            foreach ($dates as $date) {
                $date_str = $date->toDateString();
                //if($date_str != date('Y-m-d',strtotime($end_date))){
                    if (!isset($booked_dates[$date_str])) {
                        $booked_dates[$date_str] = 0;
                    }
    
                    $booked_dates[$date_str] += $booked_room_count;
                //}
            }
        }
        // dd($available_count,$booked_dates);
        //printr($booked_dates);

        foreach ($booked_dates as $date => $count) {
            // if rooms are available then remove this date from booked array, 
            if ($count < $available_count) {
                unset($booked_dates[$date]);
            }
        }

        $booked_dates = array_keys($booked_dates);

        return $booked_dates;
    }
    
    public static function getBookedDatesForChalet($id)
    {
        $bookings = ReservationBooking::where('reservation_product_id', $id)
            ->whereNotIn('status', [
                config('global.reservation_status_cancelled'),
                config('global.booking_status_rejected'),
                 config('global.booking_status_waiting_for_confirmation')
            ])
            ->get();

        

        $booked_dates = [];

        foreach ($bookings as $booking) {
            
            $start_date = $booking->start_date_time;
            $end_date = $booking->end_date_time;
            $end_date =  date('Y-m-d H:i:s',strtotime($end_date." -1 days"));
            $dates = CarbonPeriod::create($start_date, $end_date)->toArray();

            foreach ($dates as $date) {
                $date_str = $date->toDateString();
                    if (!isset($booked_dates[$date_str])) {
                        $booked_dates[$date_str] = 0;
                    }
    
                    
            }
        }
        // dd($available_count,$booked_dates);

        

        $booked_dates = array_keys($booked_dates);

        return $booked_dates;
    }

    public function getCreatedAttribute($value){
        return date('Y-m-d H:i:s',strtotime($value));
    }
}
