<?php

namespace App\Http\Controllers\Api\v1;

use App\Models\User;
use App\Models\ActivityType;
use Illuminate\Http\Request;
use App\Models\PaymentReport;
use App\Models\ReservationBooking;
use App\Models\ReservationProduct;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\ReservationSellerRating;
use App\Models\ReservationProductRating;
use Illuminate\Support\Facades\Validator;
use App\Models\ReservationBookingHotelDetail;
use App\Models\ReservationProductHotelDetail;

class HotelBookingController extends Controller
{
    // user
    public function index(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $limit = isset($request->limit) ? $request->limit : 10;
        $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $activity_type_id = ActivityType::HOTEL;
            $reservation_bookings = ReservationBooking::where('reservation_bookings.activity_type_id', $activity_type_id)
                ->where('reservation_bookings.user_id', $user_id)
                ->select(
                    'reservation_bookings.id as booking_id',
                    'reservation_bookings.booking_id as invoice_id',
                    'reservation_bookings.total_amount as total_amount',
                    'reservation_bookings.status as booking_status',
                    'reservation_bookings.is_paid',
                    'reservation_bookings.created_at as created_at',
                    'reservation_bookings.payment_mode as payment_mode',
                )
                ->selectRaw('DATE(reservation_bookings.start_date_time) as start_date')
                ->selectRaw('DATE(reservation_bookings.end_date_time) as end_date')
                ->addSelect(['product_name' => ReservationProduct::select('name')
                    ->whereColumn('reservation_bookings.reservation_product_id', 'reservation_products.id')
                    ->limit(1)])
                ->addSelect(['product_image' => ReservationProduct::select('primary_image')
                    ->whereColumn('reservation_bookings.reservation_product_id', 'reservation_products.id')
                    ->limit(1)])
                ->addSelect(['activity_type' => ActivityType::select('name')
                    ->whereColumn('reservation_bookings.activity_type_id', 'activity_type.id')
                    ->limit(1)])
                ->orderBy('reservation_bookings.id', 'desc');

            if ($limit != "") {
                $reservation_bookings->limit($limit)->skip($offset);
            }

            $list = $reservation_bookings->get()->toArray();

            foreach ($list as $key => $item) {
                $item['booking_status_text'] = reservation_status($item['booking_status']);
                $item['payment_mode_text'] = get_payment_mode_text($item['payment_mode']);
                $item['created_at'] = get_date_in_timezone($item['created_at'], 'Y-m-d H:i:s', $request->timezone);
                $item['product_image'] = ReservationProduct::getImagePath($item['product_image']);

                $list[$key] = $item;
            }

            $o_data['list'] = $list;
            $o_data['currency_code'] =  config('global.default_currency_code');
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    // user
    public function show(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $id = $request->booking_id;

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'booking_id'                     => 'required',
        ]);

        if ($validator->fails()) {

            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }


        $user_id = validateAccesToken($request->access_token);
        $reservation_booking = ReservationBooking::where('reservation_bookings.id', $id)
            ->where('reservation_bookings.user_id', $user_id)
            ->select(
                'reservation_bookings.id as booking_id',
                'reservation_bookings.booking_id as invoice_id',
                'reservation_bookings.booking_price as booking_price',
                'reservation_bookings.tax_charges as tax_charges',
                'reservation_bookings.service_charges as service_charges',
                'reservation_bookings.total_amount as total_amount',
                'reservation_bookings.status as booking_status',
                'reservation_bookings.is_paid',
                'reservation_bookings.reservation_product_id',
                'reservation_bookings.created_at as created_at',
                'reservation_bookings.vendor_id as vendor_id',
                'reservation_bookings.payment_mode as payment_mode',
                'reservation_bookings.user_code as user_code',
                'reservation_bookings.payment_mode as payment_mode',
                'reservation_bookings.completed_on',
                'reservation_bookings.tip_amount'
            )
            ->selectRaw('DATE(reservation_bookings.start_date_time) as start_date')
            ->selectRaw('DATE(reservation_bookings.end_date_time) as end_date')
            ->addSelect(['activity_type' => ActivityType::select('name')
                ->whereColumn('reservation_bookings.activity_type_id', 'activity_type.id')
                ->limit(1)])
            ->with(['vendor' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            },'vendor.user_location'])
            ->first();

        if (empty($reservation_booking)) {
            $status = "0";
            $message = "Booking not found";
            $errors =  $errors;

            return sendResponseV1($status, $message, $errors, $o_data);
        } else {
            $reservation_booking_array = $reservation_booking->toArray();
            $hotel_detail = ReservationBookingHotelDetail::where('reservation_booking_id', $reservation_booking->booking_id)->first();
            //$reservation_booking_array['created_at'] = get_date_in_timezone($reservation_booking_array['created_at'], 'Y-m-d H:i:s', $request->timezone);
            $reservation_booking_array['booking_status_text'] = reservation_status($reservation_booking_array['booking_status']);
            $reservation_booking_array['payment_mode_text'] = get_payment_mode_text($reservation_booking_array['payment_mode']);

            $room = ReservationProduct::find($reservation_booking_array['reservation_product_id']);

            $data['room_id'] = $room->id;
            $data['room_name'] = $room->name;
            $data['primary_image'] = $room->primary_image;
            $data['room_price'] = $room->price;
            $data['address'] = $room->address;
            $data['latitude'] = $room->latitude;
            $data['longitude'] = $room->longitude;
            $data['facilities'] = $room->facilities;
            $data['adults'] = $hotel_detail->adults ?? "0";
            $data['children_above_two'] = $hotel_detail->children_above_two ?? "0";
            $data['children_below_two'] = $hotel_detail->children_below_two ?? "0";
            $data['room_count'] = $hotel_detail->count ?? "0";
            $data['ratings'] = $room->ratings->where('status', 1)->avg('ratings') ?? 0;
            $data['currency_code'] =  config('global.default_currency_code');
            $o_data['booking'] = $reservation_booking_array;
            $o_data['show_pay_button'] = $reservation_booking->status == config('global.booking_status_booking_confirmed') ? "1" : "0";
            $o_data['remaining'] = getRemainingDaysToGo($reservation_booking->start_date);
            $o_data['subtotal'] = $reservation_booking->booking_price;
            $o_data['tax_charges'] = $reservation_booking->tax_charges;
            $o_data['service_charges'] = $reservation_booking->service_charges;
            $o_data['coupon_code'] = $reservation_booking->coupon_code ?? "";
            $o_data['coupon_applied'] = empty($reservation_booking->coupon_id) ? "0" : "1";
            $o_data['discount'] = $reservation_booking->discount ?? "0";
            $o_data['total_amount'] = $reservation_booking->total_amount;
            $o_data['tip_amount'] = (string)($reservation_booking->tip_amount??"0");
            $o_data['room'] = $data;

            $review = ReservationProductRating::where(['order_id'=>$reservation_booking->booking_id,'user_id'=>$user_id])->orderBy('id','desc')->get();
            $o_data['isRated'] = "0";
            $o_data['review_data'] = (object)[];
            if($review->count() > 0){
                $o_data['isRated'] = "1";
                $o_data['review_data'] =(object)$review->first()->toArray();
            }
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    // user
    public function booking_make_payment(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'booking_id'                     => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        } else {

            $user_id = validateAccesToken($request->access_token);

            $reservation_booking = ReservationBooking::where('id', $request->booking_id)
                // ->where('user_id', $user_id)
                ->first();

            if ($reservation_booking->status == config('global.booking_status_waiting_for_confirmation')) {
                $message = 'Sorry! Your Booking is not confirmed yet';
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            if ($reservation_booking->status != config('global.booking_status_booking_confirmed')) {
                $message = 'Sorry! Your Booking is already processed';
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            //$update = $reservation_booking->update(['status' => config('global.booking_status_reserved'), 'is_paid' => '1']);
            $update = ReservationBooking::find($request->booking_id);
            $update->status = config('global.booking_status_reserved');
            $update->is_paid = 1;
            $update->save();

            $users = User::find($reservation_booking->user_id);

            $payObj = PaymentReport::where('transaction_id', $reservation_booking->booking_id)->get()->first();

            if ($payObj) {
                $payObj->payment_status = 'I';
                $payObj->save();

                $wallet_amount_used = $payObj->wallet_amount_used;
                if ($wallet_amount_used > 0) {
                    if ($users) {
                        $w_data = [
                            'user_id' => $users->id,
                            'wallet_amount' => $wallet_amount_used,
                            'pay_type' => 'debited',
                            'description' => 'Used for hotel room reservation checkout',
                        ];
                        if (wallet_history($w_data)) {
                            $users->wallet_amount = $users->wallet_amount - $wallet_amount_used;
                            $users->save();
                        }
                    }
                }
            }


            if ($update) {
                $booking = $reservation_booking;
                $status = 1;
                $data['booking_id'] = $booking->id;
                $data['invoice_number'] = $booking->booking_id;
                $message = 'Your Payment successfully proceed! Please wait for further updates';
                $o_data = $data;

                sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
                sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
            } else {
                $status = 0;
                $message = 'Sorry! Your Payment could not placed';
            }
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    // enter verification code from customer (seller)
    public function booking_verification_code(Request $request)
    {

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'booking_id'             => 'required',
            'code'        => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        } else {

            $user_id = validateAccesToken($request->access_token);

            $reservation_booking = ReservationBooking::where('id', $request->booking_id)->where('vendor_id', $user_id)->first();

            if (is_null($reservation_booking)) {
                $message = 'Sorry! Booking not found';
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            if ($reservation_booking->status == config('global.booking_status_waiting_for_confirmation')) {
                $message = 'Sorry! Booking is not confirmed yet';
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            if ($reservation_booking->status == config('global.booking_status_booking_confirmed')) {
                $message = 'Sorry! Payemnt is pending';
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            if ($reservation_booking->status != config('global.booking_status_reserved')) {
                $message = 'Sorry! This Booking has been processed already';
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            if ($reservation_booking->user_code !== $request->code) {
                $message = 'Sorry! Your code is not valid';
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            //$update = $reservation_booking->update(['status' => config('global.booking_status_completed')]);
            $update = ReservationBooking::find($request->booking_id);
            $update->status = config('global.booking_status_completed');
            $update->completed_on = gmdate('Y-m-d H:i:s');
            $update->save();
            if ($update) {
                $status = "1";
                $message = "Booking Completed";
                $o_data = ['booking_id' => $request->booking_id];

                sendReservationStatusNotification($reservation_booking->id, ReservationBooking::BookingNameHotel);
                exec("php " . base_path() . "/artisan reservation:commission " . $reservation_booking->id . " > /dev/null 2>&1 & ");
                exec("php ".base_path()."/artisan distribut_casher_paymet_reservation:profit ".$reservation_booking->id." > /dev/null 2>&1 & ");
                exec("php ".base_path()."/artisan invite_payment:distribute ".$reservation_booking->id." hotel > /dev/null 2>&1 & ");
            } else {
                $status = "0";
                $message = "Invalid Code";
                // $o_data = ['booking_id' => $request->id];
            }
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    // user
    public function room_add_reviews(Request $request)
    {

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'booking_id'                     => 'required',
            'ratings'                => 'required',
            'comment'                => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        } else {

            $user_id = validateAccesToken($request->access_token);
            $booking = ReservationBooking::find($request->booking_id);
            $ratings = new ReservationProductRating();
            $ratings->ratings = $request->ratings;
            $ratings->review = $request->comment;
            $ratings->reservation_product_id = $booking->reservation_product_id;
            $ratings->user_id = $user_id;
            $ratings->status = 1;
            $ratings->save();

            if ($ratings) {
                $status = '1';
                $message = __("messages.review_added_successfully");
                $item=ReservationProduct::find($booking->reservation_product_id);
                $avg_select = ReservationProductRating::join('reservation_products','reservation_products.id','=','reservation_product_ratings.reservation_product_id')->where(['vendor_id'=>$item->vendor_id])->avg('ratings');
                $count_select = ReservationProductRating::join('reservation_products','reservation_products.id','=','reservation_product_ratings.reservation_product_id')->where(['vendor_id'=>$item->vendor_id])->count('reservation_product_ratings.id');
                $vendor = User::find($item->vendor_id);
                $vendor->rating = $avg_select;
                $vendor->rated_users = $count_select;
                $vendor->save();
            }
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    // user
    public function hotel_add_reviews(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $booking = ReservationBooking::where('id', $request->booking_id)->first();
            if (!is_null($booking)) {
                if ($booking->user_id == $user_id) {

                    // $item = new ReservationSellerRating();
                    // $item->ratings = $request->ratings;
                    // $item->review = $request->comment;
                    // $item->reservation_product_id = $booking->reservation_product_id;
                    // $item->vendor_id = $booking->vendor_id;
                    // $item->reservation_booking_id = $booking->id;
                    // $item->user_id = $user_id;
                    // $item->status = 1;
                    // $item->save();

                    // $status =  "1";
                    // $message = "You have successfully rated this restaurant";
                    $ratings = new ReservationProductRating();
                    $ratings->ratings = $request->ratings;
                    $ratings->review = $request->comment;
                    $ratings->reservation_product_id = $booking->reservation_product_id;
                    $ratings->user_id = $user_id;
                    $ratings->order_id = $request->booking_id;
                    $ratings->created_at = gmdate('Y-m-d H:i:s');
                    $ratings->updated_at = gmdate('Y-m-d H:i:s');
                    $ratings->save();
        
                    if($ratings){
                        //find avg
                        $item=ReservationProduct::find($booking->reservation_product_id);
                        $avg_select = ReservationProductRating::join('reservation_products','reservation_products.id','=','reservation_product_ratings.reservation_product_id')->where(['vendor_id'=>$item->vendor_id])->avg('ratings');
                        $count_select = ReservationProductRating::join('reservation_products','reservation_products.id','=','reservation_product_ratings.reservation_product_id')->where(['vendor_id'=>$item->vendor_id])->count('reservation_product_ratings.id');
                        $vendor = User::find($item->vendor_id);
                        $vendor->rating = $avg_select;
                        $vendor->rated_users = $count_select;
                        $vendor->save();
        
                        
        
                        $status = '1';
                        $message = __("messages.review_added_successfully");
                        exec("php ".base_path()."/artisan bad_word:reservation_review ".$ratings->id." > /dev/null 2>&1 & ");
                    }
                } else {
                    $message = "Sorry its not your booking";
                }
            } else {
                $status = "0";
                $message = "No booking found";
            }
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    // seller
    public function accept_booking(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => ['required'],
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = validateAccesToken($request->access_token);

            $booking = ReservationBooking::with('hotel_detail')->where([
                'id' => $request->booking_id
            ])->first();

            if (is_null($booking)) {
                $message = "Invalid booking id";
                return sendResponseV1($status, $message, $errors, $o_data);
            } 
            elseif ($booking->status != config('global.booking_status_waiting_for_confirmation')) {
                $message = "Booking already processed";
                return sendResponseV1($status, $message, $errors, $o_data);
            } 
            elseif ($booking->vendor_id != $user_id) {
                $message = "Sorry this is not your booking";
                return sendResponseV1($status, $message, $errors, $o_data);
            }
            
            $check_another_booking_accepted = ReservationBooking::with('hotel_detail')->where(['reservation_product_id'=>$booking->reservation_product_id,'activity_type_id'=>$booking->activity_type_id,'status'=>config('global.booking_status_reserved')])->whereDate('start_date_time','>=',$booking->start_date_time)->whereDate('start_date_time','<=',$booking->end_date_time)->get();
            if($check_another_booking_accepted->count() > 0){
                //printr($check_another_booking_accepted->toArray());
                $booked_room_count = 0;
                foreach($check_another_booking_accepted as $kk){
                    $booked_room_count+=$kk->hotel_detail->count;
                }
                //echo $booked_room_count;
                $prd = ReservationProductHotelDetail::where(['reservation_product_id'=>$booking->reservation_product_id])->get()->first();
                if($booked_room_count >= $prd->count){
                    $message = "Another booking already accepted on this slot";
                    return sendResponseV1($status, $message, $errors, $o_data);
                }
                if( ( $booked_room_count + $booking->hotel_detail->count )  > $prd->count){
                    $message = "Not Availble this much room";
                    return sendResponseV1($status, $message, $errors, $o_data);
                }
            }
            DB::beginTransaction();
            try {
                //$booking->status = config('global.booking_status_booking_confirmed');
                $booking->status = config('global.booking_status_reserved');
                $booking->save();

                $o_data['booking_id'] = $booking->id;
                $o_data['invoice_id'] = $booking->booking_id;
                $status = "1";
                $message = "Booking Confirmed Successfully";
                
                $paytab_input = array(
                    "profile_id"=>(string)config('global.paytab_profile_id')  ,
                    "tran_type"=> "capture",
                    "tran_class"=> "ecom",
                    "cart_id"=>$booking->booking_id,
                    "cart_currency"=> (string)config('global.default_currency_code'),
                    "cart_amount"=>$booking->total_amount,
                    "cart_description"=> 'Order complete for '.$booking->booking_id,
                    "tran_ref"=>$booking->transaction_ref
                );
                $resp = paytab_init($paytab_input);
                
                $user = User::find($user_id);
                $user->consicutive_reject_counter=0;
                $user->save();

                sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
                sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
                exec("php ".base_path()."/artisan create_charge:hotel ".$booking->id." > /dev/null 2>&1 & ");

                DB::commit();
            } catch (\Throwable $th) {
                DB::rollBack();

                $status = "0";
                $message = "Something went wrong";
                $errors = [$th->getMessage()];
            }
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    // seller
    public function reject_booking(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => ['required'],
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = validateAccesToken($request->access_token);

            $booking = ReservationBooking::where([
                'id' => $request->booking_id
            ])->where('vendor_id', $user_id)->first();

            if (is_null($booking)) {
                $message = "Invalid booking id";
                return sendResponseV1($status, $message, $errors, $o_data);
            } elseif ($booking->status != config('global.booking_status_waiting_for_confirmation')) {
                $message = "You cannot reject this booking now, Already processed";
                return sendResponseV1($status, $message, $errors, $o_data);
            } elseif ($booking->vendor_id != $user_id) {
                $message = "Sorry this is not your booking";
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            DB::beginTransaction();
            try {
                $booking->status = config('global.booking_status_rejected');

                $booking->save();
                
                
                 $users = User::find($user_id);
                 $users->consicutive_reject_counter= $users->consicutive_reject_counter+1;
                 $users->save();
                 
                 if($users->consicutive_reject_counter == config('global.order_reject_count')){
                    //  $users->user_access_token = '';
                    //  $users->user_device_token = '';
                    //  $users->active = 0;
                    $users->hide_profile = 1;
                    $users->save();
                 }

                // sendStatusNotification($booking->id);

                $o_data['booking_id'] = $booking->id;
                $o_data['invoice_id'] = $booking->booking_id;
                $status = "1";
                $message = "Booking Rejected Successfully";

                // sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
                // sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
                exec("php " . base_path() . "/artisan refund:hotel " . $booking->id . " > /dev/null 2>&1 & ");

                DB::commit();
            } catch (\Throwable $th) {
                DB::rollBack();

                $status = "0";
                $message = "Something went wrong";
                $errors = [$th->getMessage()];
            }
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    // user
    public function cancel_booking(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => ['required'],
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = validateAccesToken($request->access_token);

            $booking = ReservationBooking::where([
                'id' => $request->booking_id
            ])->where('user_id', $user_id)->first();

            if (is_null($booking)) {
                $message = "Invalid booking id";
                return sendResponseV1($status, $message, $errors, $o_data);
            } elseif ($booking->status != config('global.booking_status_waiting_for_confirmation')) {
                $message = "You cannot cancel this booking now, Already processed";
                return sendResponseV1($status, $message, $errors, $o_data);
            } elseif ($booking->user_id != $user_id) {
                $message = "Sorry this is not your booking";
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            DB::beginTransaction();
            try {
                $booking->status = config('global.reservation_status_cancelled');

                $booking->save();

                // sendStatusNotification($booking->id);

                $o_data['booking_id'] = $booking->id;
                $o_data['invoice_id'] = $booking->booking_id;
                $status = "1";
                $message = "Booking Cancelled Successfully";

                sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
                sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);

                DB::commit();
            } catch (\Throwable $th) {
                DB::rollBack();

                $status = "0";
                $message = "Something went wrong";
                $errors = [$th->getMessage()];
            }
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    //seller 
    public function seller_index(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $limit = isset($request->limit) ? $request->limit : 10;
        $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $vendor_id = validateAccesToken($request->access_token);
            $activity_type_id = ActivityType::HOTEL;
            $reservation_bookings = ReservationBooking::where('reservation_bookings.activity_type_id', $activity_type_id)
                ->where('reservation_bookings.vendor_id', $vendor_id)
                ->select(
                    'reservation_bookings.id as booking_id',
                    'reservation_bookings.booking_id as invoice_id',
                    'reservation_bookings.total_amount as total_amount',
                    'reservation_bookings.status as booking_status',
                    'reservation_bookings.is_paid',
                    'reservation_bookings.created_at as created_at',
                    'reservation_bookings.user_id as user_id',
                    'reservation_bookings.payment_mode as payment_mode',
                )
                ->selectRaw('DATE(reservation_bookings.start_date_time) as start_date')
                ->selectRaw('DATE(reservation_bookings.end_date_time) as end_date')
                ->addSelect(['product_name' => ReservationProduct::select('name')
                    ->whereColumn('reservation_bookings.reservation_product_id', 'reservation_products.id')
                    ->limit(1)])
                ->addSelect(['product_image' => ReservationProduct::select('primary_image')
                    ->whereColumn('reservation_bookings.reservation_product_id', 'reservation_products.id')
                    ->limit(1)])
                ->addSelect(['activity_type' => ActivityType::select('name')
                    ->whereColumn('reservation_bookings.activity_type_id', 'activity_type.id')
                    ->limit(1)])
                ->with(['user' => function ($query) {
                    $query->select('id', 'name', 'user_image', 'dial_code', 'phone');
                }])
                ->orderBy('reservation_bookings.id', 'desc');

            if($request->order_status  != ''){
                if(is_numeric($request->order_status)){
                    $reservation_bookings = $reservation_bookings->where(['status'=>$request->order_status]);
                }else{
                    $status_list = explode(",",$request->order_status);
                    $reservation_bookings = $reservation_bookings->whereIn('status',$status_list);
                }
            }

            if ($limit != "") {
                $reservation_bookings->limit($limit)->skip($offset);
            }

            $list = $reservation_bookings->get()->toArray();

            foreach ($list as $key => $item) {
                $item['booking_status_text'] = seller_reservation_status($item['booking_status']);
                $item['payment_mode_text'] = get_payment_mode_text($item['payment_mode']);
                $item['created_at'] = api_date_in_timezone($item['created_at'], 'Y-m-d H:i:s', $request->timezone);
                $item['product_image'] = ReservationProduct::getImagePath($item['product_image']);
                $item['show_accept_btn'] = ($item['booking_status'] == config('global.booking_status_waiting_for_confirmation')) ? "1" : "0";
                $item['show_reject_btn'] = ($item['booking_status'] == config('global.booking_status_waiting_for_confirmation')) ? "1" : "0";

                $list[$key] = $item;
            }

            $o_data['list'] = $list;
            $o_data['currency_code'] =  config('global.default_currency_code');
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    // seller
    public function seller_show(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $id = $request->booking_id;

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'booking_id'                     => 'required',
        ]);

        if ($validator->fails()) {

            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }


        $vendor_id = validateAccesToken($request->access_token);
        $reservation_booking = ReservationBooking::where('reservation_bookings.id', $id)
            ->where('reservation_bookings.vendor_id', $vendor_id)
            ->select(
                'reservation_bookings.id as booking_id',
                'reservation_bookings.booking_id as invoice_id',
                'reservation_bookings.booking_price as booking_price',
                'reservation_bookings.tax_charges as tax_charges',
                'reservation_bookings.service_charges as service_charges',
                'reservation_bookings.total_amount as total_amount',
                'reservation_bookings.status as booking_status',
                'reservation_bookings.is_paid',
                'reservation_bookings.reservation_product_id',
                'reservation_bookings.created_at as created_at',
                'reservation_bookings.vendor_id as vendor_id',
                'reservation_bookings.payment_mode as payment_mode',
                'reservation_bookings.user_id as user_id',
                'reservation_bookings.payment_mode as payment_mode',
                'reservation_bookings.completed_on',
                'reservation_bookings.tip_amount'
            )
            ->selectRaw('DATE(reservation_bookings.start_date_time) as start_date')
            ->selectRaw('DATE(reservation_bookings.end_date_time) as end_date')
            ->addSelect(['activity_type' => ActivityType::select('name')
                ->whereColumn('reservation_bookings.activity_type_id', 'activity_type.id')
                ->limit(1)])
            ->with(['vendor' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            }])
            ->with(['user' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            }])
            ->first();

        if (empty($reservation_booking)) {
            $status = "0";
            $message = "Booking not found";
            $errors =  $errors;

            return sendResponseV1($status, $message, $errors, $o_data);
        } else {
            $reservation_booking_array = $reservation_booking->toArray();
            $hotel_detail = ReservationBookingHotelDetail::where('reservation_booking_id', $reservation_booking->booking_id)->first();
            //$reservation_booking_array['created_at'] = api_date_in_timezone($reservation_booking_array['created_at'], 'Y-m-d H:i:s', $request->timezone);
            $reservation_booking_array['booking_status_text'] = seller_reservation_status($reservation_booking_array['booking_status']);
            $reservation_booking_array['payment_mode_text'] = get_payment_mode_text($reservation_booking_array['payment_mode']);

            $room = ReservationProduct::find($reservation_booking_array['reservation_product_id']);

            $data['room_id'] = $room->id;
            $data['room_name'] = $room->name;
            $data['primary_image'] = $room->primary_image;
            $data['room_price'] = $room->price;
            $data['address'] = $room->address;
            $data['latitude'] = $room->latitude;
            $data['longitude'] = $room->longitude;
            $data['facilities'] = $room->facilities;
            $data['adults'] = $hotel_detail->adults ?? "0";
            $data['children_above_two'] = $hotel_detail->children_above_two ?? "0";
            $data['children_below_two'] = $hotel_detail->children_below_two ?? "0";
            $data['room_count'] = $hotel_detail->count ?? "0";
            $data['ratings'] = $room->ratings->where('status', 1)->avg('ratings') ?? 0;
            $data['currency_code'] =  config('global.default_currency_code');
            $o_data['booking'] = $reservation_booking_array;
            $o_data['show_accept_btn'] = ($reservation_booking->status == config('global.booking_status_waiting_for_confirmation')) ? "1" : "0";
            $o_data['show_reject_btn'] = ($reservation_booking->status == config('global.booking_status_waiting_for_confirmation')) ? "1" : "0";
            $o_data['show_otp_code_input'] = $reservation_booking->status == config('global.booking_status_reserved') ? "1" : "0";
            $o_data['remaining'] = getRemainingDaysToGo($reservation_booking->start_date);
            $o_data['subtotal'] = $reservation_booking->booking_price;
            $o_data['tax_charges'] = $reservation_booking->tax_charges;
            $o_data['service_charges'] = $reservation_booking->service_charges;
            $o_data['coupon_code'] = $reservation_booking->coupon_code ?? "";
            $o_data['coupon_applied'] = empty($reservation_booking->coupon_id) ? "0" : "1";
            $o_data['discount'] = $reservation_booking->discount ?? "0";
            $o_data['total_amount'] = $reservation_booking->total_amount;
            $o_data['tip_amount'] = (string)($reservation_booking->tip_amount??0);

            $o_data['room'] = $data;
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }
}
