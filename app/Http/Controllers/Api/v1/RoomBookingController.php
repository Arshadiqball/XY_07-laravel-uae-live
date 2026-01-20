<?php

namespace App\Http\Controllers\Api\v1;

use stdClass;
use App\Models\User;
use App\Models\Coupons;
use App\Models\UserAdress;
use App\Models\ActivityType;
use Illuminate\Http\Request;
use App\Models\PaymentReport;
use App\Models\SettingsModel;
use App\Models\CouponHotels;
use App\Models\RoomBookingCart;
use App\Rules\ValidateCouponCode;
use App\Models\ReservationBooking;
use App\Models\ReservationProduct;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\ReservationBookingHotelDetail;
use App\Models\ReservationProductHotelDetail;
use App\Models\TempReservationBooking;
use App\Models\TempReservationBookingHotelDetails;

class RoomBookingController extends Controller
{
    public function get_room_booking_dates(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        if (empty($request->room_id)) {
            $message = "Room id is required";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $room = ReservationProduct::with('content')->select('id', 'name', 'primary_image', 'description', 'price_type', 'price', 'facilities','cover_image')->find($request->room_id);

        if (empty($room)) {
            $message = "Room not found";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $status = "1";
        $message = "";
        $o_data['room'] =  $room;
        $o_data['bookings'] = ReservationProduct::getBookedDatesForRoomType($room->id);
        $errors =  array();

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function save_booking_dates(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        
        $inputDate = $request->input('start_date');
        $convertedDate = convertArabicToEnglishNumbersIfNeeded($inputDate);
        $request->merge(['start_date' => $convertedDate]);
        
        $inputDate = $request->input('end_date');
        $convertedDate = convertArabicToEnglishNumbersIfNeeded($inputDate);
        $request->merge(['end_date' => $convertedDate]);

        $validator = Validator::make($request->all(), [
            'device_cart_id' => 'required',
            'access_token' => 'required',
            'room_id' => 'required|numeric',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
            'room_count' => 'required|numeric',
            'adults' => 'required|numeric'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $message = $validator->messages()->first().$request->start_date." ".$request->end_date;
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $room_id = $request->room_id;
        $room = ReservationProduct::with('hotel_detail')->where('activity_type_id', ActivityType::HOTEL)->find($room_id);

        if (empty($room)) {
            $message = "Room not found";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $user_id = getUserId($request->access_token);
        $device_cart_id = $request->device_cart_id;
        $start_date = $request->start_date;
        $end_date = $request->end_date;
        $room_count = $request->room_count;
        $adults = $request->adults;
        $children_above_two = $request->children_above_two??0;
        $children_below_two = $request->children_below_two??0;
        
        $hotel_details = $room->hotel_detail;
        if($hotel_details->count < $room_count){
            $message = __("messages.room_count_not_avaialble");
            return sendResponseV1($status, $message, $errors, $o_data);
        }
        $ns =$hotel_details->adults * $room_count;
        if( $ns < $adults){
           // $message = "Sorry you cant accomodate ".$adults." adult's in ".$room_count." room";
           $message =  __('messages.accommodation_error', ['adults' => $adults, 'rooms' => $room_count]);
            return sendResponseV1($status, $message, $errors, $o_data);
        }
        
        $total_members = $adults + $children_above_two;
        $allowed_members = $hotel_details->adults + $hotel_details->children_above_two;
        $allowed_members = $allowed_members * $room_count;
        if($allowed_members < $total_members){
            $message = __('messages.room_limit_reached', ['room_count' => $room_count]);
            return sendResponseV1($status, $message, $errors, $o_data);
        }
        
        $total_members = $adults + $children_above_two + $children_below_two;
        $allowed_members = $hotel_details->adults + $hotel_details->children_above_two + $hotel_details->children_below_two;
        $allowed_members = $allowed_members * $room_count;
        if($allowed_members < $total_members){
            $message = __('messages.room_limit_reached', ['room_count' => $room_count]);
            return sendResponseV1($status, $message, $errors, $o_data);
        }
        
        $bookings = ReservationBooking::with('hotel_detail')->where('reservation_product_id', $room_id)
            ->whereIn('status', [
                config('global.booking_status_reserved')
            ])
            ->whereDate('start_date_time','>=',date('Y-m-d',strtotime($start_date)))
            ->whereDate('start_date_time','<=',date('Y-m-d',strtotime($end_date)))
            ->get();
        $booked_count=0;
        foreach($bookings as $b){
            $booked_count+=$b->hotel_detail->count;
        }
        if($room_count > ($hotel_details->count - $booked_count )){
            //$message = "Sorry your required room count is not available available count is ".($hotel_details->count - $booked_count );
            $message = __('messages.room_available_count', ['min_count' => ($hotel_details->count - $booked_count )]);
            return sendResponseV1($status, $message, $errors, $o_data);
        }
        //printr($room->toArray()); exit;
        // $checkHotelConflictExists = $this->checkHotelConflictExists($room->vendor_id, $user_id, $device_cart_id);

        // if ($checkHotelConflictExists) {
        //     $status = "0";
        //     $message = "Please clear bookings from other hotels first";

        //     return sendResponseV1($status, $message, $errors, $o_data);
        // }

        // $checkIsRoomAvailable = $this->checkIsRoomAvailable($room_id, $start_date, $end_date);

        // if (!$checkIsRoomAvailable) {
        //     $status = "0";
        //     $message = "This room is already reserved";

        //     return sendResponseV1($status, $message, $errors, $o_data);
        // }

        $booking = $this->getExistingCart($device_cart_id, $user_id, $room_id, $start_date, $end_date);
        $booking->user_id = $user_id;
        $booking->device_cart_id = $device_cart_id;
        $booking->room_id = $room_id;
        $booking->start_date = $start_date;
        $booking->end_date = $end_date;
        $booking->room_count = $room_count;
        $booking->adults = $adults;
        $booking->children_above_two = $children_above_two;
        $booking->children_below_two = $children_below_two;
        $booking->hotel_id = $room->vendor_id;
        $booking->save();

        $status = "1";
        $message = "Booking dates saved";
        $o_data['booking'] = $booking->load(['hotel' => function ($q) {
            $q->with('user_location');
            $q->select('id', 'user_image', 'name', 'email', 'phone', 'dial_code', 'about_me', 'rating', 'rated_users', 'banner_image');
        }]);

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    private function checkHotelConflictExists($hotel_id, $user_id, $device_cart_id)
    {
        $booking = RoomBookingCart::where('hotel_id', '!=', $hotel_id)
            ->when($user_id > 0, function ($query) use ($user_id) {
                $query->where('user_id', $user_id);
            })
            ->when($user_id == 0, function ($query) use ($device_cart_id) {
                $query->where('device_cart_id', $device_cart_id);
            })
            ->first();

        return !is_null($booking);
    }

    private function checkIsRoomAvailable($room_id, $start_date, $end_date)
    {
        // RoomBookingCart::where('room_id', $room_id)
        //     ->where('start_date', '<=', $start_date)
        //     ->where('end_date', '>=', $end_date)
        //     ->first();
        return true;
    }

    private function getExistingCart($device_cart_id, $user_id, $room_id, $start_date, $end_date)
    {
        // $booking = RoomBookingCart::where('room_id', $room_id)
        //     ->when($user_id > 0, function ($query) use ($user_id) {
        //         $query->where('user_id', $user_id);
        //     })
        //     ->when($user_id == 0, function ($query) use ($device_cart_id) {
        //         $query->where('device_cart_id', $device_cart_id);
        //     })
        //     ->where(function ($query) use ($start_date, $end_date) {
        //         // outer dates
        //         $query->where(function ($q) use ($start_date, $end_date) {
        //             $q->where('start_date', '<=', $start_date)
        //                 ->where('end_date', '>=', $end_date);
        //         });
        //         // inner dates
        //         $query->orWhere(function ($q) use ($start_date, $end_date) {
        //             $q->where('start_date', '>=', $start_date)
        //                 ->where('end_date', '<=', $end_date);
        //         });

        //         // left dates
        //         $query->orWhere(function ($q) use ($start_date, $end_date) {
        //             $q->where('start_date', '>', $start_date)
        //                 ->where('start_date', '<', $end_date)
        //                 ->where('end_date', '>', $start_date)
        //                 ->where('end_date', '>', $end_date);
        //         });

        //         //right dates
        //         $query->orWhere(function ($q) use ($start_date, $end_date) {
        //             $q->where('start_date', '<', $start_date)
        //                 ->where('start_date', '<', $end_date)
        //                 ->where('end_date', '>', $start_date)
        //                 ->where('end_date', '<', $end_date);
        //         });
        //     })->first();

        $booking = RoomBookingCart::query()
            ->when($user_id > 0, function ($query) use ($user_id) {
                $query->where('user_id', $user_id);
            })
            ->when($user_id == 0, function ($query) use ($device_cart_id) {
                $query->where('device_cart_id', $device_cart_id);
            })
            ->first();

        return !is_null($booking) ? $booking : new RoomBookingCart();
    }

    public function checkout(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'device_cart_id' => 'required',
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $user_id = validateAccesToken($request->access_token);

        // $this->mergeGuestBookings($user_id, $request->device_cart_id);

        $booking = RoomBookingCart::with(['room' => function ($query) {
            $query->select('id', 'name', 'primary_image', 'description', 'price_type', 'price', 'tax_charges', 'service_charges', 'facilities');
        }])->where('user_id', $user_id)->first();

        if (is_null($booking)) {
            $message = "No bookings found";
            return sendResponseV1($status, $message, $errors, $o_data);
        }
        $store_data = User::find($booking->hotel_id??0);
        if($store_data->active == 0 || $store_data->hide_profile == 1){
            $status = "0";
            $message = "This hotel is currently not able to take your order";
            return sendResponseV1((string)$status, $message, $errors, $o_data);
        }
        $check_another_booking_accepted = ReservationBooking::with('hotel_detail')
        ->where(['reservation_product_id'=>$booking->room_id,'activity_type_id'=>4,'status'=>config('global.booking_status_reserved')])
        ->whereDate('start_date_time','>=',$booking->start_date)
        ->whereDate('start_date_time','<=',$booking->end_date)->get();
       // printr(['reservation_product_id'=>$booking->room_id,'activity_type_id'=>4,'status'=>config('global.booking_status_reserved')]);
         //printr($booking->toArray());
         //printr($check_another_booking_accepted->toArray());
            if($check_another_booking_accepted->count() > 0){
                //printr($check_another_booking_accepted->toArray());
                $booked_room_count = 0;
                foreach($check_another_booking_accepted as $kk){
                    $booked_room_count+=$kk->hotel_detail->count;
                }
                //echo $booked_room_count;
                $prd = ReservationProductHotelDetail::where(['reservation_product_id'=>$booking->room_id])->get()->first();
                
                if($booked_room_count >= $prd->count){
                    $message = "Another booking already accepted on this slot";
                    return sendResponseV1($status, $message, $errors, $o_data);
                }
                
                if( ( $booked_room_count + $booking->room_count )  > $prd->count){
                    $message = "Not Availble this much room";
                    return sendResponseV1($status, $message, $errors, $o_data);
                }
            }
            
        // return ($booking);
        $booking->room->isLiked = $booking->room->isLiked($user_id);
        $booking->days = getDiffInDays($booking->start_date, $booking->end_date);
        //$booking->days = getDiffInDays($booking->start_date, date('Y-m-d', strtotime($booking->end_date . ' -1 day')));
        $subtotal = ((float) $booking->room->price) * $booking->days * $booking->room_count;

        //$tax_amount = $booking->room->tax_charges * $booking->days * $booking->room_count; //$this->getTax($subtotal);
        //$service_charges =  $booking->room->service_charges * $booking->days * $booking->room_count;
        $service_charges =  $booking->room->service_charges;
        $o_data['booking'] = $booking->toArray();
        // $o_data['booking_count'] = count($o_data['booking'] ?? []);
        $o_data['currency_code'] = config('global.default_currency_code');

        $o_data['subtotal'] = number_format($subtotal, 2, '.', '');
        $o_data['service_charges'] = number_format($service_charges, 2, '.', '');
        //$o_data['tax_amount'] = number_format($tax_amount, 2, '.', '');
        $o_data['grand_total'] = number_format($subtotal  + $service_charges, 2, '.', '');
        $o_data['coupon_applied'] = "0";
        $o_data['coupon_discount'] = "0";
        
        $status = "1";
        $message = "";
        if ($request->filled('coupon_code')) {
            $validator = Validator::make($request->all(), [
                'coupon_code'  => [new ValidateCouponCode($user_id, $o_data['grand_total'])]
            ]);

            if ($validator->fails()) {
                $status = "0";
                $message = "Validation error occured";
                $errors = $validator->messages();

                return sendResponseV1($status, $message, $errors, $o_data);
            }

            $coupon = Coupons::where(['coupon_code' => $request->coupon_code, 'applied_to' => Coupons::AppliedToHotels])->first();

            if (!is_null($coupon)) {
                $data = $this->applyCoupon($coupon, $o_data, $booking->days, $booking->room_count);
                $o_data = $data['o_data'];
                $message = $data['message'];
                $errors = $data['errors'];
            } else {
                //$status = "0";
                $message = "Coupon not found";
                //$o_data =  array();
            }
        }
        
        

        $settings = SettingsModel::first();
        $tax_percentage = 0;
        
        if (isset($settings->tax_percentage)) {
            $tax_percentage = $settings->tax_percentage;
        }
        
        $tax_amount = ( $service_charges * $tax_percentage) / 100;
        $o_data['tax_amount'] = number_format($tax_amount, 2, '.', '');
        $tip_amount = $request->tip_amount??0;
        $o_data['grand_total'] = number_format($o_data['grand_total']  + $tax_amount + $tip_amount, 2, '.', '');
        $user_data = User::find($user_id);
        $o_data['wallet_balance'] = (string)$user_data->wallet_amount??0;
        $o_data['tip_amount'] = (string)$tip_amount;
        
        $show_caher_tip_section= "0";
        $store_id = $store_data->id;
        if($store_id){
            $casher = User::where(['parent_user_id'=>$store_id,'is_default_cashier'=>1])->get();
            if($casher->count() > 0){
                $show_caher_tip_section = "1";
            }
        }
        $o_data['show_casher_tip_section'] = $show_caher_tip_section;
        
        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function getTax($total)
    {
        $settings = SettingsModel::first();
        $tax_percentage = 0;
        if (isset($settings->tax_percentage)) {
            $tax_percentage = $settings->tax_percentage;
        }

        $tax_amount = ($total * $tax_percentage) / 100;

        return $tax_amount;
    }

    private function applyCoupon($coupon, $o_data, $days, $room_count)
    {
        $errors =[];
        $message = "";
        if ($coupon->applied_to == Coupons::AppliedToHotels) {
            $hotel_id = $o_data['booking']['hotel_id']??0;
            $check = CouponHotels::where(['hotel_id'=>$hotel_id,'coupon_id'=>$coupon->coupon_id])->get();
            if($check->count() > 0){
                $amount_type = $coupon->amount_type;
                $amount = $coupon->coupon_amount;
                $discount = 0;
    
                $discount = $amount;
                if ($amount_type == 1) {
                    $discount = ($o_data['subtotal'] * $amount) / 100;
                }
                $o_data['coupon_discount'] = $discount;
                $o_data['grand_total'] = $o_data['grand_total'] - $o_data['coupon_discount'];
                $o_data['coupon_applied'] = "1";
            }else{
                $errors['coupon_code'] = ['This coupon code is invalid'];
                $message = "Invalid coupon code provided";
            }
                
        }

        return ['message'=>$message,'o_data'=>$o_data,'errors'=>$errors];
    }

    private function mergeGuestBookings($user_id, $device_cart_id)
    {
        $guest_bookings = RoomBookingCart::where('user_id', 0)
            ->where('device_cart_id', $device_cart_id)
            ->get();

        foreach ($guest_bookings as $booking) {
            $booking->user_id = $user_id;
            $booking->save();
        }
    }

    public function delete_single_booking(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $user_id = validateAccesToken($request->access_token);
        $booking_id = $request->booking_id;

        $booking = RoomBookingCart::where('id', $booking_id)
            ->where('user_id', $user_id)
            ->first();

        if (is_null($booking)) {
            $message = "Booking not found";
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $booking->delete();

        $status = "1";
        $message = "Booking deleted";
        $o_data =  array();

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function delete_all_booking(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $user_id = validateAccesToken($request->access_token);

        $bookings = RoomBookingCart::where('user_id', $user_id)->get();

        if (count($bookings) == 0) {
            $message = "No bookings found";
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        foreach ($bookings as $booking) {
            $booking->delete();
        }

        $status = "1";
        $message = "All bookings deleted";
        $o_data =  array();

        return sendResponseV1($status, $message, $errors, $o_data);
    }
    
    public function payment_init_hotel(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = validateAccesToken($request->access_token);

        $checkoutResponse = $this->checkout($request);
        $cartList = $checkoutResponse->getData();
        $o_data = $cartList->oData;

        if ($cartList->status == "0") {
            return $checkoutResponse;
        }

        $rules = [
            'access_token' => 'required',
            // 'payment_type' => 'required|integer|min:1',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $grand_total =$amount_to_pay = $o_data->grand_total;

        if ((int) $amount_to_pay == 0) {
            $message = "No Bookings Found";
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $invoice_id = (string)get_booking_id(time());
        if ($grand_total > 0) { 
            $user = User::with(['state','city','country'])->where(['id' => $user_id])->get()->first();
            $address = UserAdress::get_user_default_address($user_id);
            
             $url      = "https://secure.paytabs.sa/payment/request";
             $post     = array(
                     "profile_id"=>(string)config('global.paytab_profile_id'), 
                     "tran_type"=>"auth",
                     "tran_class"=>"ecom",
                     "cart_id"=> $invoice_id,
                     "cart_description"=>"live market order purchase",
                     "cart_currency"=>config('global.default_currency_code'),
                     "cart_amount"=> (string) number_format($grand_total, 2, '.', ''),
                     "callback"=>asset('paytabs/payment'),
                     "return"=>asset('paytabs/payment')
                 );

             $header   = array("authorization:".config('global.paytab_auth_key')."","content-type:application/json");

             $postdata = json_encode($post);
             $o_data=[];
             $o_data['transaction_data'] = $post;
             $user_data= [
                 'full_name' => $user->name,
                 'email'     => $user->email??'livemarket@yopmail.com',
                 'phone'     => ($user->phone != '')?$user->phone:'9876543210',
                 'user_address'=> $address->address??'dubai mall city',
                 'city'      => $user->city->name??'dubai',
                 'state'      => $user->state->name??'dubai',
                 'country'      => $user->country->name??'Saudi Arabia',
                 'country_code'      => $user->country->prefix??'SA',
                 'postcode'=>$address->postcode??'1111'
              ];
             $o_data['user'] = convert_all_elements_to_string($user_data);
             if($address){
                $o_data['user_address'] = convert_all_elements_to_string($address->toArray());
             }else{
                 $o_data['user_address'] = (object)[];
             }
             
             $o_data['payment_ref'] = $invoice_id;
             $o_data['invoice_id'] = $invoice_id;
             $o_data['marchent_country_code'] = "SA";
            
             
            $status = "1";


        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function place_order(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = validateAccesToken($request->access_token);

        $checkoutResponse = $this->checkout($request);
        $cartList = $checkoutResponse->getData();
        $o_data = $cartList->oData;

        if ($cartList->status == "0") {
            return $checkoutResponse;
        }

        $rules = [
            'access_token' => 'required',
            // 'payment_type' => 'required|integer|min:1',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $amount_to_pay = $o_data->grand_total;

        if ((int) $amount_to_pay == 0) {
            $message = "No Bookings Found";
            return sendResponseV1($status, $message, $errors, $o_data);
        }
        
        if ($request->payment_type == 3) {
            $user = User::find($user_id);
            if ($user->wallet_amount < $amount_to_pay) {
                $status = 3;
                $message = "Insufficient wallet balance";
                return sendResponseV1($status, $message, $errors, $o_data);
            } 
        }

        DB::beginTransaction();

        try {
            $booking = new ReservationBooking();

            $booking->reservation_product_id = $o_data->booking->room_id;
            $booking->activity_type_id = ActivityType::HOTEL;
            $booking->user_id = $user_id;
            $booking->booking_price = $o_data->subtotal;
            $booking->service_charges = $o_data->service_charges;
            $booking->tax_charges = $o_data->tax_amount;
            $booking->total_amount = $o_data->grand_total;
            $booking->status = config('global.booking_status_waiting_for_confirmation');
            $booking->is_paid = '0';
            $booking->start_date_time = $o_data->booking->start_date . ' 00:00:00';
            $booking->end_date_time = $o_data->booking->end_date . ' 00:00:00';

            $booking->discount = $o_data->coupon_discount ?? 0;
            $booking->payment_mode = $request->payment_type;
            $booking->coupon_code = $request->coupon_code ?? null;
            $booking->coupon_id = $request->coupon_code ? (Coupons::where('coupon_code', $request->coupon_code)->first()->coupon_id ?? null) : null;
            $booking->vendor_id = $o_data->booking->hotel_id ?? 0;
            $booking->created_at = gmdate('Y-m-d H:i:s');
            $booking->updated_at = gmdate('Y-m-d H:i:s');
            $booking->booking_id = $request->invoice_id??get_booking_id(time());
            $booking->transaction_ref = $request->transaction_ref;

            $booking->user_code = generate_otp(3);

            $booking->save();

            if ($booking) {
                // $booking->booking_id = get_booking_id($booking->id);
                // $booking->save();

                $status = 1;
                $o_data->booking_id = $booking->id;
                $o_data->invoice_number = $booking->booking_id;
                $message = 'Your Booking has been placed successfully ! Please wait for confirmation';
            } else {
                $status = 0;
                $message = 'Sorry! your booking could not placed';

                DB::rollBack();
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            // if ($booking->coupon_id) {
            //     $couponHistory = new CouponHistory();
            //     $couponHistory->order_id = $booking->booking_id;
            //     $couponHistory->coupon_id = $booking->coupon_id;
            //     $couponHistory->user_id = $booking->user_id;
            //     $couponHistory->coupon_code = $booking->coupon_code;
            //     $couponHistory->discount = $booking->discount;
            //     $couponHistory->save();
            // }

            $reservationDetails = new ReservationBookingHotelDetail();
            $reservationDetails->reservation_booking_id = $booking->id;
            $reservationDetails->reservation_product_id = $booking->reservation_product_id;
            $reservationDetails->vendor_id = $booking->vendor_id;
            $reservationDetails->count = $o_data->booking->room_count;
            $reservationDetails->days = $o_data->booking->days;
            $reservationDetails->adults = $o_data->booking->adults;
            $reservationDetails->children_above_two = $o_data->booking->children_above_two;
            $reservationDetails->children_below_two = $o_data->booking->children_below_two;
            $reservationDetails->save();

            $wallet_amount_used = 0;
            if ($request->payment_type == 2) {
                //$o_data->payment_ref = $this->create_stripe_payment_intent($booking->booking_id,  $booking->booking_id, $amount_to_pay, $wallet_amount_used, $user_id, $o_data->tax_amount);
                $status = 1;
                $message = "Reservation Request submitted successfully";
            } elseif ($request->payment_type == 3) {
                $user = User::find($user_id);
                if ($user->wallet_amount < $amount_to_pay) {
                    $status = 0;
                    $message = "Insufficient wallet balance";
                } else {
                    $wallet_amount_used = $amount_to_pay;
                    $paymentreport = [
                        'transaction_id' => $booking->booking_id,
                        'payment_status' => 'P',
                        'user_id' => $user->id,
                        'ref_id' => $booking->booking_id,
                        'amount' => $amount_to_pay,
                        'created_at' => gmdate('Y-m-d H:i:s'),
                        'wallet_amount_used' => $wallet_amount_used,
                        'vat' => $o_data->tax_amount
                    ];

                    PaymentReport::insert($paymentreport);
                    $w_data = [
                            'user_id' => $user->id,
                            'wallet_amount' => $wallet_amount_used,
                            'pay_type' => 'debited',
                            'description' => 'Used for hotel booking',
                        ];
                        if (wallet_history($w_data)) {
                            $user->wallet_amount = $user->wallet_amount - $wallet_amount_used;
                            $user->save();
                        }

                    $status = 1;
                    $message = "Reservation Request submitted successfully";

                    //sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
                }
            } else {
                $status = 0;
                $message = "Invalid Payment Type";

                DB::rollBack();
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
            sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);

            RoomBookingCart::where([
                'user_id' => $user_id,
                'hotel_id' => $o_data->booking->hotel_id,
            ])->delete();

            $data['booking_id'] = $booking->id;
            $data['invoice_id'] = $booking->booking_id;

            $o_data = $data;
            DB::commit();
            exec("php " . base_path() . "/artisan refund:hotel " . $booking->id . " hotel > /dev/null 2>&1 & ");
        } catch (\Throwable $th) {
            DB::rollBack();

            $status = "0";
            $message = $th->getMessage() . ' on line ' . $th->getLine() . ' in file ' . $th->getFile();
            $errors = [];
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }
    
    
    public function payment_init_hotel_o_tab(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = validateAccesToken($request->access_token);

        $checkoutResponse = $this->checkout($request);
        $cartList = $checkoutResponse->getData();
        $o_data = $cartList->oData;
        //printr($o_data->booking->hotel_id);
        if ($cartList->status == "0") {
            return $checkoutResponse;
        }
        
        $store_data = User::find($o_data->booking->hotel_id??0);
        if($store_data->active == 0 || $store_data->hide_profile == 1){
            $status = "0";
            $message = "This hotel is currently not able to take your order";
            return sendResponseV1((string)$status, $message, $errors, $o_data);
        }
        
        $store_id = $store_data->id??0;
        $casher_user_id=0;
        if($store_id){
            $casher = User::where(['parent_user_id'=>$store_id,'is_default_cashier'=>1])->get();
            if($casher->count() > 0){
                $casher_user_id = $casher->first()->id;
            }
        }

        $rules = [
            'access_token' => 'required',
            // 'payment_type' => 'required|integer|min:1',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $grand_total=$amount_to_pay = $o_data->grand_total;

        if ((int) $amount_to_pay == 0) {
            $message = "No Bookings Found";
            return sendResponseV1($status, $message, $errors, $o_data);
        }
        
        if ($request->payment_type == 3) {
            $user = User::find($user_id);
            if ($user->wallet_amount < $amount_to_pay) {
                $status = "3";
                $message = "Insufficient wallet balance";
                return sendResponseV1($status, $message, $errors, $o_data);
            } 
        }
        $post     = array(
                     'amount'=>$grand_total,
                     'currency'=>'SAR',
                     'customer_initiated'=>true,
                     'threeDSecure'=>true,
                     'save_card'=>false,
                     'description'=>"Playground booking Request",
                     'metadata'=>[
                            'udf1'=>'Metadata 1'
                         ],
                      'reference'=>[
                            'transaction'=>"txn_".time(),
                            'order'=>'ord_'.time(),
                          ],
                      'receipt'=>[
                            'email'=>false,
                            'sms'=>false
                          ],
                      'customer'=>[
                            'first_name'=> $user->name??'test',
                            'email'=>$user->email??'livemarket@yopmail.com',
                            'phone'=>[
                                    'country_code'=>$user->dial_code??'',
                                    'number'=>$user->phone??'9876543210'
                                ]
                          ],
                        'merchant'=>[
                                'id'=>config('global.o_tab_marchent_id')
                            ],
                        'source'=>['id'=>$request->token_id],
                        'post'=>[
                                'url'=>(string)url('/o_tab_hotel_post')
                            ],
                        'redirect'=>['url'=>(string)url('/o_tab_hotel_success')]
                 );
            
             $ret = (object)[];
             
             $auth_id = '';
             if($request->payment_type == 1 || $request->payment_type == 4){
                $ret = o_tab_payment_create_authrize($post);
                if($ret){
                    $auth_id = $ret->id;
                }else{
                    $status = "0";
                    $message = "invalid token id";
                    $o_data = [];
                    return response()->json(['status' => (string)$status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
                }
             }

        DB::beginTransaction();

        try {
            $booking = new TempReservationBooking();

            $booking->reservation_product_id = $o_data->booking->room_id;
            $booking->activity_type_id = ActivityType::HOTEL;
            $booking->user_id = $user_id;
            $booking->booking_price = $o_data->subtotal;
            $booking->service_charges = $o_data->service_charges;
            $booking->tax_charges = $o_data->tax_amount;
            $booking->total_amount = $o_data->grand_total;
            $booking->status = config('global.booking_status_waiting_for_confirmation');
            $booking->is_paid = '0';
            $booking->start_date_time = $o_data->booking->start_date . ' 00:00:00';
            $booking->end_date_time = $o_data->booking->end_date . ' 00:00:00';

            $booking->discount = $o_data->coupon_discount ?? 0;
            $booking->payment_mode = $request->payment_type;
            $booking->coupon_code = $request->coupon_code ?? '';
            $booking->coupon_id = $request->coupon_code ? (Coupons::where('coupon_code', $request->coupon_code)->first()->coupon_id ?? 0) : 0;
            $booking->vendor_id = $o_data->booking->hotel_id ?? 0;
            $booking->created_at = gmdate('Y-m-d H:i:s');
            $booking->updated_at = gmdate('Y-m-d H:i:s');
            $booking->booking_id = get_booking_id(time());
            $booking->o_tab_auth_id = $auth_id;
            $booking->tip_amount = $request->tip_amount??0;
            $booking->casher_user_id = $casher_user_id;

            $booking->user_code = generate_otp(3);

            $booking->save();

            if ($booking) {
                // $booking->booking_id = get_booking_id($booking->id);
                // $booking->save();

                $status = "1";
                $o_data->booking_id = $booking->id;
                $o_data->invoice_number = $booking->booking_id;
                $message = 'init payment';
            } else {
                $status = "0";
                $message = 'Sorry! your booking could not placed';

                DB::rollBack();
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            

            $reservationDetails = new TempReservationBookingHotelDetails();
            $reservationDetails->reservation_booking_id = $booking->id;
            $reservationDetails->reservation_product_id = $booking->reservation_product_id;
            $reservationDetails->vendor_id = $booking->vendor_id;
            $reservationDetails->count = $o_data->booking->room_count;
            $reservationDetails->days = $o_data->booking->days;
            $reservationDetails->adults = $o_data->booking->adults;
            $reservationDetails->children_above_two = $o_data->booking->children_above_two;
            $reservationDetails->children_below_two = $o_data->booking->children_below_two;
            $reservationDetails->save();

            
            $data['o_tab_transaction']=$ret;
            $data['temp_order_id']= $booking->id;
            $data['booking_id'] = $booking->id;
            $data['invoice_id'] = $booking->booking_id;

            $o_data = $data;
            DB::commit();
            
        } catch (\Throwable $th) {
            DB::rollBack();

            $status = "0";
            $message = $th->getMessage() . ' on line ' . $th->getLine() . ' in file ' . $th->getFile();
            $errors = [];
        }

        return sendResponseV1((string)$status, $message, $errors, $o_data);
    }
    
    public function place_order_o_tab(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = validateAccesToken($request->access_token);

        

        $rules = [
            'access_token' => 'required',
            'temp_order_id'=>'required'
            // 'payment_type' => 'required|integer|min:1',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $booking_data = TempReservationBooking::where(['id'=>$request->temp_order_id])->get();
        if($booking_data->count() == 0){
            $message = "invalid temp order id passed";
        }else{
            $booking_data=$booking_data->first();
            DB::beginTransaction();
    
            try {
                $booking = new ReservationBooking();
    
                $booking->reservation_product_id = $booking_data->reservation_product_id;
                $booking->activity_type_id = $booking_data->activity_type_id;
                $booking->user_id = $booking_data->user_id;
                $booking->booking_price = $booking_data->booking_price;
                $booking->service_charges = $booking_data->service_charges;
                $booking->tax_charges = $booking_data->tax_charges;
                $booking->total_amount = $booking_data->total_amount;
                $booking->status = $booking_data->status;
                $booking->is_paid = '0';
                $booking->start_date_time = $booking_data->start_date_time;
                $booking->end_date_time = $booking_data->end_date_time;
    
                $booking->discount = $booking_data->discount;
                $booking->payment_mode = $booking_data->payment_mode;
                $booking->coupon_code = $booking_data->coupon_code;
                $booking->coupon_id = $booking_data->coupon_id;
                $booking->vendor_id = $booking_data->vendor_id;
                $booking->created_at = gmdate('Y-m-d H:i:s');
                $booking->updated_at = gmdate('Y-m-d H:i:s');
                $booking->booking_id = $booking_data->booking_id;
                $booking->transaction_ref = $request->transaction_ref;
    
                $booking->user_code = $booking_data->user_code;
                $booking->o_tab_auth_id = $booking_data->o_tab_auth_id;
                $booking->tip_amount = $booking_data->tip_amount;
                $booking->casher_user_id = $booking_data->casher_user_id;
                $booking->save();
    
                if ($booking) {
                    // $booking->booking_id = get_booking_id($booking->id);
                    // $booking->save();
    
                    $status = "1";
                    
                    $message = 'Your Booking has been placed successfully ! Please wait for confirmation';
                } else {
                    $status = "0";
                    $message = 'Sorry! your booking could not placed';
    
                    DB::rollBack();
                    return sendResponseV1((string)$status, $message, $errors, $o_data);
                }
    
                $hotel_data = TempReservationBookingHotelDetails::where(['reservation_booking_id'=>$request->temp_order_id])->get()->first();
    
                $reservationDetails = new ReservationBookingHotelDetail();
                $reservationDetails->reservation_booking_id = $booking->id;
                $reservationDetails->reservation_product_id = $booking->reservation_product_id;
                $reservationDetails->vendor_id = $hotel_data->vendor_id;
                $reservationDetails->count = $hotel_data->count;
                $reservationDetails->days =$hotel_data->days;
                $reservationDetails->adults = $hotel_data->adults;
                $reservationDetails->children_above_two = $hotel_data->children_above_two;
                $reservationDetails->children_below_two = $hotel_data->children_below_two;
                $reservationDetails->save();
                
                $amount_to_pay = $booking_data->total_amount;
                $wallet_amount_used = 0;
                if ($booking_data->payment_mode == 2) {
                    //$o_data->payment_ref = $this->create_stripe_payment_intent($booking->booking_id,  $booking->booking_id, $amount_to_pay, $wallet_amount_used, $user_id, $o_data->tax_amount);
                    $status = 1;
                    $message = "Reservation Request submitted successfully";
                } elseif ($booking_data->payment_mode == 3) {
                    $user = User::find($user_id);
                    if ($user->wallet_amount < $amount_to_pay) {
                        $status = 0;
                        $message = "Insufficient wallet balance";
                    } else {
                        $wallet_amount_used = $amount_to_pay;
                        $paymentreport = [
                            'transaction_id' => $booking->booking_id,
                            'payment_status' => 'P',
                            'user_id' => $user->id,
                            'ref_id' => $booking->booking_id,
                            'amount' => $amount_to_pay,
                            'created_at' => gmdate('Y-m-d H:i:s'),
                            'wallet_amount_used' => $wallet_amount_used,
                            'vat' => $booking_data->tax_charges
                        ];
    
                        PaymentReport::insert($paymentreport);
                        $w_data = [
                                'user_id' => $user->id,
                                'wallet_amount' => $wallet_amount_used,
                                'pay_type' => 'debited',
                                'description' => 'Used for hotel booking',
                            ];
                            if (wallet_history($w_data)) {
                                $user->wallet_amount = $user->wallet_amount - $wallet_amount_used;
                                $user->save();
                            }
    
                        $status = 1;
                        $message = "Reservation Request submitted successfully";
    
                        //sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
                    }
                } 
    
                sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
                sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
    
                RoomBookingCart::where([
                    'user_id' => $user_id
                ])->delete();
    
                $data['booking_id'] = $booking->id;
                $data['invoice_id'] = $booking->booking_id;
    
                $o_data = $data;
                DB::commit();
                exec("php " . base_path() . "/artisan refund:hotel " . $booking->id . " hotel > /dev/null 2>&1 & ");
            } catch (\Throwable $th) {
                DB::rollBack();
    
                $status = "0";
                $message = $th->getMessage() . ' on line ' . $th->getLine() . ' in file ' . $th->getFile();
                $errors = [];
            }
        }

        return sendResponseV1((string)$status, $message, $errors, $o_data);
    }

    public function init_payment(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = new stdClass();
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => 'required|exists:reservation_bookings,id',
            'payment_type' => 'required|integer|in:1,2',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        } else {

            $user_id = validateAccesToken($request->access_token);

            $reservation_booking = ReservationBooking::where('id', $request->booking_id)->where('user_id', $user_id)->first();

            if ($reservation_booking->status == config('global.booking_status_waiting_for_confirmation')) {
                $message = 'Sorry! Your Booking is not confirmed yet';
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            if ($reservation_booking->status != config('global.booking_status_booking_confirmed')) {
                $message = 'Sorry! Your Booking is already processed';
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            $amount_to_pay = $reservation_booking->total_amount;
            $wallet_amount_used = 0;
            if ($request->payment_type == 2) {
                $o_data->payment_ref = $this->create_stripe_payment_intent($reservation_booking->booking_id,  $reservation_booking->booking_id, $amount_to_pay, $wallet_amount_used, $user_id, $reservation_booking->tax_charges);
                $status = "1";
                $message = "Payment Reference created";
                $reservation_booking->payment_mode = $request->payment_type;
                $reservation_booking->save();
            } elseif ($request->payment_type == 1) {
                $user = User::find($user_id);
                if ($user->wallet_amount < $amount_to_pay) {
                    $status = "0";
                    $message = "Insufficient wallet balance";
                } else {
                    $wallet_amount_used = $amount_to_pay;
                    $paymentreport = [
                        'transaction_id' => $reservation_booking->booking_id,
                        'payment_status' => 'P',
                        'user_id' => $user->id,
                        'ref_id' => $reservation_booking->booking_id,
                        'amount' => $amount_to_pay,
                        'created_at' => gmdate('Y-m-d H:i:s'),
                        'wallet_amount_used' => $wallet_amount_used,
                        'vat' => $reservation_booking->tax_charges
                    ];

                    PaymentReport::insert($paymentreport);

                    $status = "1";
                    $message = 'Your Payment initiated! Please complete payment';
                    $reservation_booking->payment_mode = $request->payment_type;

                    $reservation_booking->save();
                }
            } else {
                $status = "0";
                $message = "Invalid Payment Type";
            }

            $booking = $reservation_booking;
            $data['booking_id'] = $booking->id;
            $data['invoice_number'] = $booking->booking_id;
            $data['payment_ref'] = $o_data->payment_ref ?? (object)[];
            $o_data = $data;
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    private function create_stripe_payment_intent($payment_token, $invoice_id, $amount_to_pay, $payment_by_wallet, $user_id, $tax_amount = 0)
    {
        $amount_to_pay = ceil($amount_to_pay);
        $user = User::where(['id' => $user_id])->get()->first();
        $response = array();
        $data['client_reference_id'] = $invoice_id;
        $data['product'] = "Live Market";
        $data['description'] = "Hotel Reservation";
        $data['quantity'] = 1;
        $data['image'] = asset('/web_assets/images/logo-talents.png');
        $data['success_url'] = url('/') . 'payment_response/?sessio_id={CHECKOUT_SESSION_ID}&token=' . $payment_token;
        $data['cancel_url'] = url('/') . 'payment_cancel?sessio_id={CHECKOUT_SESSION_ID}&token={$payment_token}';
        $data['amount'] = $amount_to_pay * 100;
        $data['email'] = $user->email ?? 'livemarketuser@gmail.com';
        $address = UserAdress::get_user_default_address($user_id);

        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
        if($address != null){
            $checkout_session = \Stripe\PaymentIntent::create([
                'amount' => $amount_to_pay * 100,
                'currency' => 'SAR',
                'description' => "product purchase",
                'shipping' => [
                    'name' => $user->name ?? $user->first_name . ' ' . $user->last_name,
                    'address' => [
                        'line1' => $address->address,
                        'city' => $address->city_name,
                        'state' => $address->state_name,
                        'country' => $address->country_name,
                    ],
                ],
            ]);
        }else{
            $checkout_session = \Stripe\PaymentIntent::create([
                'amount' => $amount_to_pay * 100,
                'currency' => 'SAR',
                'description' => "product purchase",
                'shipping' => [
                    'name' => 'Livemarket',
                    'address' => [
                        'line1' => 'adress',
                        'city' => 'dubai',
                        'state' => 'dubai',
                        'country' => 'uae',
                    ],
                ],
            ]);
        }

        $data['session_id'] = $checkout_session->id;
        $ref = $checkout_session->id;
        $paymentreport = [
            'transaction_id' => $invoice_id,
            'payment_status' => 'P',
            'user_id' => $user->id,
            'ref_id' => $ref,
            'amount' => $amount_to_pay,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'wallet_amount_used' => $payment_by_wallet,
            'vat' => $tax_amount,
        ];

        PaymentReport::insert($paymentreport);

        $payment_ref = $checkout_session->client_secret;

        return compact('invoice_id', 'payment_ref');
    }
}
