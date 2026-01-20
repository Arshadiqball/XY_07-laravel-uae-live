<?php

namespace App\Http\Controllers\Api\v1;

use Carbon\Carbon;
use App\Models\User;
use Carbon\CarbonPeriod;
use App\Models\UserAdress;
use App\Models\ActivityType;
use Illuminate\Http\Request;
use App\Models\PaymentReport;
use App\Models\SettingsModel;
use App\Models\GroundBookingCart;
use App\Models\ReservationBooking;
use App\Models\ReservationProduct;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\ReservationSellerRating;
use Illuminate\Support\Facades\Validator;
use App\Models\ReservationBookingTimeSlot;
use App\Models\ReservationProductTimeSlot;
use App\Models\ReservationProductRating;
use App\Models\TempReservationBooking;
use App\Models\TempReservationBookingTimeSlot;
use stdClass;

class PlaygroundBookingController extends Controller
{
    public function get_booking_dates(Request $request)
    {
        date_default_timezone_set("Asia/Riyadh");
        $slots = ReservationProductTimeSlot::where('reservation_product_id', $request->ground_id)->get();
        $modifiedSlots = [];

        $page = $request->input('page', 1);
        $limit = $request->input('limit', 6);

        $startDate = Carbon::now()->addDays(($page - 1) * $limit)->startOfDay();
        $endDate = $startDate->copy()->addDays($limit);

        $period = CarbonPeriod::create($startDate, $endDate, CarbonPeriod::EXCLUDE_END_DATE);
        
        $alread_booked_dates = \DB::table('reservation_booking_time_slots')->Join('reservation_bookings','reservation_bookings.id','=','reservation_booking_time_slots.reservation_booking_id')
        ->where('date','>=',$startDate)
        ->where('date','<=',$endDate)
        ->where(['reservation_booking_time_slots.reservation_product_id'=>$request->ground_id])
        ->whereIn('reservation_bookings.status',[config('global.booking_status_booking_confirmed'),config('global.booking_status_wait_for_schedule'),config('global.booking_status_reserved'),config('global.booking_status_completed')])
        ->select(['reservation_booking_time_slots.date','reservation_booking_time_slots.start_time'])->get()->toArray();
        $date_wise_selected=[];
        foreach($alread_booked_dates as $dd){
            $date_wise_selected[$dd->date][] = $dd->start_time;
        }
        
        //printr($alread_booked_dates); exit;
        
        
        foreach ($period as $date) {
            $date = $date->format('Y-m-d');
            $formattedSlots = [];
            foreach ($slots as $slot) {
                $unavailableDates = $slot->unavailable_dates;
                $isAvailable = true;

                $current_time = Carbon::now();
                $target_time = Carbon::createFromFormat('H:i', convertIntToTime($slot->start_time));

                $createdAtDate = Carbon::parse($date)->toDateString();
                $todayDate = Carbon::now()->toDateString();


                if (is_array($unavailableDates) && count($unavailableDates) > 0) {
                    if (in_array($date, $unavailableDates)) {
                        $isAvailable = false;
                    }
                }
                
                if(in_array($slot->start_time,$date_wise_selected[$createdAtDate]??[])){
                    $isAvailable = false;
                }
                
                if ($todayDate == $createdAtDate && $current_time->lessThan($target_time) || $todayDate < $createdAtDate) {
                    $formattedSlots[] = [
                        'id' => $slot->id,
                        // 'reservation_product_id' => $slot->reservation_product_id,
                        'start_time' => $slot->start_time,
                        'end_time' => $slot->end_time,
                        'slot_value' => $slot->getSlotValue(),
                        // 'type' => $slot->type,
                        // 'unavailable_date' => $slot->unavailable_date,
                        // 'vendor_id' => $slot->vendor_id,
                        // 'created_at' => $slot->created_at,
                        // 'updated_at' => $slot->updated_at,
                        'is_available' => $isAvailable,
                    ];
                }
                
            }

            $formattedDate = Carbon::parse($date)->format('d');
            $formattedFullDate = Carbon::parse($date)->format('d F Y');
            $formattedDay = Carbon::parse($date)->format('D');
            $formattedMonthYear = Carbon::parse($date)->format('F Y');

            $modifiedSlots[] = [
                'month_year' => $formattedMonthYear,
                'date' => $formattedDate,
                'day' => $formattedDay,
                'full_date' => $formattedFullDate,
                'slots' => $formattedSlots,
            ];
        }

        return [
            'data' => $modifiedSlots,
            'current_page' => $page,
            'limit' => $limit,
        ];
    }

    public function save_booking_dates(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        
        $inputDate = $request->input('date');
        $convertedDate = convertArabicToEnglishNumbersIfNeeded($inputDate);
        $request->merge(['date' => $convertedDate]);

        $validator = Validator::make($request->all(), [
            'device_cart_id' => 'required',
            'access_token' => 'required',
            'ground_id' => 'required|numeric',
            'slot_id' => 'required|exists:reservation_product_time_slots,id',
            'date' => 'required|date_format:Y-m-d',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $ground_id = $request->ground_id;
        $ground = ReservationProduct::where('activity_type_id', ActivityType::PLAYGROUND)->find($ground_id);

        if (empty($ground)) {
            $message = "Ground not found";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $user_id = getUserId($request->access_token);
        $device_cart_id = $request->device_cart_id;
        $slot_id = $request->slot_id;
        $date = $request->date;

        // $checkVendorConflictExists = $this->checkVendorConflictExists($ground->vendor_id, $user_id, $device_cart_id);

        // if ($checkVendorConflictExists) {
        //     $status = "0";
        //     $message = "Please clear bookings from other vendors first";

        //     return sendResponseV1($status, $message, $errors, $o_data);
        // }

        // $checkIsGroundAvailable = $this->checkIsGroundAvailable($ground_id, $slot_id);

        // if (!$checkIsGroundAvailable) {
        //     $status = "0";
        //     $message = "This Ground is already reserved";

        //     return sendResponseV1($status, $message, $errors, $o_data);
        // }

        $booking = $this->getExistingCart($device_cart_id, $user_id);
        $booking->user_id = $user_id;
        $booking->device_cart_id = $device_cart_id;
        $booking->ground_id = $ground_id;
        $booking->slot_id = $slot_id;
        $booking->date = $date;
        $booking->vendor_id = $ground->vendor_id;
        $booking->slot_id_list = $request->slot_ids;
        $booking->save();

        $status = "1";
        $message = "Booking saved";
        // $o_data['booking'] = $booking->load(['vendor' => function ($q) {
        //     $q->with('user_location');
        //     $q->select('id', 'user_image', 'name', 'email', 'phone', 'dial_code', 'about_me', 'rating', 'rated_users', 'banner_image');
        // }]);

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    private function getExistingCart($device_cart_id, $user_id)
    {
        $booking = GroundBookingCart::query()
            ->when($user_id > 0, function ($query) use ($user_id) {
                $query->where('user_id', $user_id);
            })
            ->when($user_id == 0, function ($query) use ($device_cart_id) {
                $query->where('device_cart_id', $device_cart_id);
            })
            ->first();

        return !is_null($booking) ? $booking : new GroundBookingCart();
    }

    public function checkout(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            // 'device_cart_id' => 'required',
            'access_token' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $user_id = validateAccesToken($request->access_token);
        $user = User::find($user_id);
        // $this->mergeGuestBookings($user_id, $request->device_cart_id);

        $booking = GroundBookingCart::with(['ground' => function ($query) {
            $query->select('id', 'name', 'primary_image', 'description', 'price_type', 'price', 'tax_charges', 'service_charges');
        }])->where('user_id', $user_id)->first();

        if (is_null($booking)) {
            $message = "No bookings found";
            return sendResponseV1($status, $message, $errors, $o_data);
        }
        
        $booking->slot_lists = $booking->slot_list();
        //printr($booking->toArray());
        foreach($booking->slot_lists as $itemslot){
                $check_list = ReservationBookingTimeSlot::where(['reservation_booking_time_slots.vendor_id'=>$booking->vendor_id,'reservation_booking_time_slots.reservation_product_id'=>$itemslot->reservation_product_id,'date'=>$booking->date,'start_time'=> $itemslot->start_time,'end_time'=>$itemslot->end_time])
                ->join('reservation_bookings','reservation_bookings.id','reservation_booking_time_slots.reservation_booking_id')
                ->where(['reservation_bookings.status'=>3])
                ->get();
                //printr($check_list->toArray());
                if($check_list->count() > 0){
                    $message = "Sorry selected time slot is not available now";
                    return sendResponseV1($status, $message, $errors, $o_data);
                }
                // $reservationDetails = new ReservationBookingTimeSlot(['vendor_id'=>$booking->vendor_id]);
                // $reservationDetails->reservation_booking_id = $booking->id;
                // $reservationDetails->reservation_product_id = $booking->reservation_product_id;
                // $reservationDetails->vendor_id = $booking->vendor_id;
                // $reservationDetails->start_time = $itemslot->start_time;
                // $reservationDetails->end_time = $itemslot->end_time;
                // $reservationDetails->date = $o_data->booking->date;
                // $reservationDetails->save();
                
            }
            
        $booking->ground->isLiked = $booking->ground->isLiked($user_id);
        $booking->hours = $booking->slot->end_time - $booking->slot->start_time;
        $booking->slot_value = $booking->slot->getSlotValue();
        $subtotal = ((float) $booking->ground->price) *  $booking->hours;
        $subtotal = $subtotal * count($booking->slot_lists);
        $tip_amount = $request->tip_amount??0;
        // $tax_amount = $booking->ground->tax_charges *  $booking->hours; //$this->getTax($subtotal);
        // $service_charges =  $booking->ground->service_charges * $booking->hours;
        
        $tax_amount = $booking->ground->tax_charges; //$this->getTax($subtotal);
        $service_charges =  $booking->ground->service_charges;
        
        $o_data['booking'] = $booking->toArray();
        // $o_data['booking_count'] = count($o_data['booking'] ?? []);
        $o_data['currency_code'] = config('global.default_currency_code');
        $o_data['wallet_balance'] = $user->wallet_amount??0;

        $o_data['subtotal'] = number_format($subtotal, 2, '.', '');
        $o_data['service_charges'] = number_format($service_charges, 2, '.', '');
        $o_data['tax_amount'] = number_format($tax_amount, 2, '.', '');
        $o_data['grand_total'] = number_format($subtotal + $tax_amount + $service_charges + $tip_amount, 2, '.', '');
        $o_data['tip_amount'] = $tip_amount;
        
        $store_id = $booking->vendor_id??0;
        $o_data['vendor_id'] = (string)$store_id;
        $show_caher_tip_section= "0";
        if($store_id){
            $casher = User::where(['parent_user_id'=>$store_id,'is_default_cashier'=>1])->get();
            if($casher->count() > 0){
                $show_caher_tip_section = "1";
            }
        }
        $o_data['show_casher_tip_section'] = $show_caher_tip_section;

        $status = "1";
        $message = "";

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
    
    public function payment_init_ground(Request $request)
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
            'payment_type' => 'required|integer|min:1',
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
    
    public function payment_init_ground_o_tab(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = validateAccesToken($request->access_token);

        $checkoutResponse = $this->checkout($request);
        $cartList = $checkoutResponse->getData();
        $booking_data = $o_data = $cartList->oData;

        if ($cartList->status == "0") {
            return $checkoutResponse;
        }
        
        $store = User::find($booking_data->vendor_id);
        if($store->hide_profile == 1){
            $status = "0";
            $message = "Playground is not taking any booking now";
            //$errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $rules = [
            'access_token' => 'required',
            'payment_type' => 'required|integer|min:1',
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
            return sendResponseV1((string)$status, $message, $errors, $o_data);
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
                                            'url'=>(string)url('/o_tab_post_playground')
                                        ],
                                    'redirect'=>['url'=>(string)url('/o_tab_playground_success')]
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
            $store_id = $booking_data->vendor_id??0;
            $casher_user_id=0;
            if($store_id){
                $casher = User::where(['parent_user_id'=>$store_id,'is_default_cashier'=>1])->get();
                if($casher->count() > 0){
                    $casher_user_id = $casher->first()->id;
                }
            }
            TempReservationBooking::where(['reservation_product_id'=>$o_data->booking->ground_id,'activity_type_id'=> ActivityType::PLAYGROUND,'user_id'=>$user_id])->delete();
            $booking = new TempReservationBooking();

            $booking->reservation_product_id = $o_data->booking->ground_id;
            $booking->activity_type_id = ActivityType::PLAYGROUND;
            $booking->user_id = $user_id;
            $booking->booking_price = $o_data->subtotal;
            $booking->service_charges = $o_data->service_charges;
            $booking->tax_charges = $o_data->tax_amount;
            $booking->total_amount = $o_data->grand_total;
            $booking->status = config('global.booking_status_waiting_for_confirmation');
            $booking->is_paid = '0';
            $booking->start_date_time = $o_data->booking->date . ' ' . convertIntToTime($o_data->booking->slot->start_time) . ':00';
            $booking->end_date_time = $o_data->booking->date . ' ' . convertIntToTime($o_data->booking->slot->end_time) . ':00';

            $booking->discount = $o_data->coupon_discount ?? 0;
            $booking->payment_mode = $request->payment_type;
            $booking->coupon_code = '';
            $booking->coupon_id =  0;
            $booking->vendor_id = $o_data->booking->vendor_id ?? 0;
            $booking->booking_id = (string)get_booking_id(time());;
            $booking->o_tab_auth_id	 = $auth_id;
            $booking->created_at = gmdate('Y-m-d H:i:s');
            $booking->updated_at = gmdate('Y-m-d H:i:s');
            $booking->tip_amount = $request->tip_amount??0;
            $booking->casher_user_id = $casher_user_id;

            $booking->user_code = generate_otp(3);

            $booking->save();

            if ($booking) {
                

                $status = "1";
                $o_data = [];
                $o_data['o_tab_transaction'] = $ret;
                $o_data['temp_order_id'] = $booking->id;
                $message = 'Initaiate payment now';
            } else {
                $status = "0";
                $message = 'Sorry! your booking could not placed';

                DB::rollBack();
                return sendResponseV1((string)$status, $message, $errors, $o_data);
            }

            
            
            foreach($booking_data->booking->slot_lists as $itemslot){
                $reservationDetails = new TempReservationBookingTimeSlot();
                $reservationDetails->reservation_booking_id = $booking->id;
                $reservationDetails->reservation_product_id = $booking->reservation_product_id;
                $reservationDetails->vendor_id = $booking->vendor_id;
                $reservationDetails->start_time = $itemslot->start_time;
                $reservationDetails->end_time = $itemslot->end_time;
                $reservationDetails->date = $booking_data->booking->date;
                $reservationDetails->save();
                
            }

            
            

           

            // GroundBookingCart::where([
            //     'user_id' => $user_id,
            //     'vendor_id' => $o_data->booking->vendor_id,
            // ])->delete();

            

            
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

            return sendResponseV1((string)$status, $message, $errors, $o_data);
        }

        $booking_data= TempReservationBooking::where(['id'=>$request->temp_order_id])->get();
        if($booking_data->count() == 0){
            $status = "0";
            $message = "invalid booking id passed";
            $errors = $validator->messages();

            return sendResponseV1((string)$status, $message, $errors, $o_data);
        }else{
            $booking_data = $booking_data->first();
        }
        DB::beginTransaction();

        try {
            $booking = new ReservationBooking();

            $booking->reservation_product_id = $booking_data->reservation_product_id;
            $booking->activity_type_id = $booking_data->activity_type_id;
            $booking->user_id = $booking_data->user_id;
            $booking->booking_price =$booking_data->booking_price;
            $booking->service_charges = $booking_data->service_charges;
            $booking->tax_charges = $booking_data->tax_charges;
            $booking->total_amount = $booking_data->total_amount;
            $booking->status = $booking_data->status;
            $booking->is_paid = '0';
            $booking->start_date_time = $booking_data->start_date_time;
            $booking->end_date_time = $booking_data->end_date_time;

            $booking->discount = $booking_data->discount;
            $booking->payment_mode = $booking_data->payment_mode;
            $booking->coupon_code = null;
            $booking->coupon_id =  null;
            $booking->vendor_id = $booking_data->vendor_id;
            $booking->booking_id = $booking_data->booking_id;
            $booking->transaction_ref = $request->transaction_ref;
            $booking->created_at = gmdate('Y-m-d H:i:s');
            $booking->updated_at = gmdate('Y-m-d H:i:s');
            $booking->o_tab_auth_id = $booking_data->o_tab_auth_id;
            
            $booking->tip_amount = $booking_data->tip_amount;
            $booking->casher_user_id = $booking_data->casher_user_id;

            $booking->user_code = $booking_data->user_code;

            $booking->save();

            if ($booking) {
                

                $status = "1";
                $o_data['booking_id'] = $booking->id;
                $o_data['invoice_number'] = $booking->booking_id;
                $message = 'Your Booking has been placed successfully ! Please wait for confirmation';
            } else {
                $status = "0";
                $message = 'Sorry! your booking could not placed';

                DB::rollBack();
                return sendResponseV1((string)$status, $message, $errors, $o_data);
            }

             
            $slot_lists = TempReservationBookingTimeSlot::where(['reservation_booking_id'=>$request->temp_order_id])->get();
            foreach($slot_lists as $itemslot){
                $reservationDetails = new ReservationBookingTimeSlot();
                $reservationDetails->reservation_booking_id = $booking->id;
                $reservationDetails->reservation_product_id = $booking->reservation_product_id;
                $reservationDetails->vendor_id = $itemslot->vendor_id;
                $reservationDetails->start_time = $itemslot->start_time;
                $reservationDetails->end_time = $itemslot->end_time;
                $reservationDetails->date = $itemslot->date;
                $reservationDetails->save();
                
            }

            $amount_to_pay = $booking_data->total_amount;
            if ($booking_data->payment_mode == 3) {
                $user = User::find($user_id);
                
                    $wallet_amount_used = $amount_to_pay;
                    $paymentreport = [
                        'transaction_id' => $booking->id,
                        'payment_status' => 'P',
                        'user_id' => $user->id,
                        'ref_id' => $booking->id,
                        'amount' => $amount_to_pay,
                        'created_at' => gmdate('Y-m-d H:i:s'),
                        'wallet_amount_used' => $wallet_amount_used,
                        'vat' => $booking->tax_charges
                    ];

                    PaymentReport::insert($paymentreport);
                    
                    $w_data = [
                        'user_id' => $user->id,
                        'wallet_amount' => $wallet_amount_used,
                        'pay_type' => 'debited',
                        'description' => 'Used for playground booking',
                    ];
                    if (wallet_history($w_data)) {
                        $user->wallet_amount = $user->wallet_amount - $wallet_amount_used;
                        $user->save();
                    }

                
            }

            sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
            sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);

            GroundBookingCart::where([
                'user_id' => $user_id,
                'vendor_id' => $booking_data->vendor_id,
            ])->delete();

            $data['booking_id'] = $booking->id;
            $data['invoice_id'] = $booking->booking_id;

            $o_data = $data;
            DB::commit();
             exec("php " . base_path() . "/artisan refund:hotel " . $booking->id . " ground > /dev/null 2>&1 & ");
        } catch (\Throwable $th) {
            DB::rollBack();

            $status = "0";
            $message = $th->getMessage() . ' on line ' . $th->getLine() . ' in file ' . $th->getFile();
            $errors = [];
        }

        return sendResponseV1((string)$status, $message, $errors, $o_data);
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
                $status = "3";
                $message = "Insufficient wallet balance";
                return sendResponseV1($status, $message, $errors, $o_data);
            }
        }

        DB::beginTransaction();

        try {
            $booking = new ReservationBooking();

            $booking->reservation_product_id = $o_data->booking->ground_id;
            $booking->activity_type_id = ActivityType::PLAYGROUND;
            $booking->user_id = $user_id;
            $booking->booking_price = $o_data->subtotal;
            $booking->service_charges = $o_data->service_charges;
            $booking->tax_charges = $o_data->tax_amount;
            $booking->total_amount = $o_data->grand_total;
            $booking->status = config('global.booking_status_waiting_for_confirmation');
            $booking->is_paid = '0';
            $booking->start_date_time = $o_data->booking->date . ' ' . convertIntToTime($o_data->booking->slot->start_time) . ':00';
            $booking->end_date_time = $o_data->booking->date . ' ' . convertIntToTime($o_data->booking->slot->end_time) . ':00';

            $booking->discount = $o_data->coupon_discount ?? 0;
            $booking->payment_mode = $request->payment_type;
            $booking->coupon_code = null;
            $booking->coupon_id =  null;
            $booking->vendor_id = $o_data->booking->vendor_id ?? 0;
            $booking->booking_id = $request->invoice_id??get_booking_id($booking->id);
            $booking->transaction_ref = $request->transaction_ref;
            $booking->created_at = gmdate('Y-m-d H:i:s');
            $booking->updated_at = gmdate('Y-m-d H:i:s');

            $booking->user_code = generate_otp(3);

            $booking->save();

            if ($booking) {
                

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

            // $reservationDetails = new ReservationBookingTimeSlot();
            // $reservationDetails->reservation_booking_id = $booking->id;
            // $reservationDetails->reservation_product_id = $booking->reservation_product_id;
            // $reservationDetails->vendor_id = $booking->vendor_id;
            // $reservationDetails->start_time = $o_data->booking->slot->start_time;
            // $reservationDetails->end_time = $o_data->booking->slot->end_time;
            // $reservationDetails->date = $o_data->booking->date;
            // $reservationDetails->save();
            
            foreach($o_data->booking->slot_lists as $itemslot){
                $reservationDetails = new ReservationBookingTimeSlot();
                $reservationDetails->reservation_booking_id = $booking->id;
                $reservationDetails->reservation_product_id = $booking->reservation_product_id;
                $reservationDetails->vendor_id = $booking->vendor_id;
                $reservationDetails->start_time = $itemslot->start_time;
                $reservationDetails->end_time = $itemslot->end_time;
                $reservationDetails->date = $o_data->booking->date;
                $reservationDetails->save();
                
            }

            // $wallet_amount_used = 0;
            // if ($request->payment_type == 2) {
            //     $o_data->payment_ref = $this->create_stripe_payment_intent($booking->booking_id,  $booking->booking_id, $amount_to_pay, $wallet_amount_used, $user_id, $o_data->tax_amount);
            //     $status = "1";
            //     $message = "";
            // } elseif ($request->payment_type == 1) {
            //     $user = User::find($user_id);
            //     if ($user->wallet_amount < $amount_to_pay) {
            //         $status = "0";
            //         $message = "Insufficient wallet balance";
            //     } else {
            //         $wallet_amount_used = $amount_to_pay;
            //         $paymentreport = [
            //             'transaction_id' => $booking->booking_id,
            //             'payment_status' => 'P',
            //             'user_id' => $user->id,
            //             'ref_id' => $booking->booking_id,
            //             'amount' => $amount_to_pay,
            //             'created_at' => gmdate('Y-m-d H:i:s'),
            //             'wallet_amount_used' => $wallet_amount_used,
            //             'vat' => $o_data->tax_amount
            //         ];

            //         PaymentReport::insert($paymentreport);

            //         $status = "1";
            //         $message = "Reservation Request submitted successfully";

            //         sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
            //     }
            // } else {
            //     $status = "0";
            //     $message = "Invalid Payment Type";

            //     DB::rollBack();
            //     return sendResponseV1($status, $message, $errors, $o_data);
            // }
            if ($request->payment_type == 3) {
                $user = User::find($user_id);
                
                    $wallet_amount_used = $amount_to_pay;
                    $paymentreport = [
                        'transaction_id' => $booking->id,
                        'payment_status' => 'P',
                        'user_id' => $user->id,
                        'ref_id' => $booking->id,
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
                        'description' => 'Used for playground booking',
                    ];
                    if (wallet_history($w_data)) {
                        $user->wallet_amount = $user->wallet_amount - $wallet_amount_used;
                        $user->save();
                    }

                
            }

            sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
            sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);

            GroundBookingCart::where([
                'user_id' => $user_id,
                'vendor_id' => $o_data->booking->vendor_id,
            ])->delete();

            $data['booking_id'] = $booking->id;
            $data['invoice_id'] = $booking->booking_id;

            $o_data = $data;
            DB::commit();
             exec("php " . base_path() . "/artisan refund:hotel " . $booking->id . " ground > /dev/null 2>&1 & ");
        } catch (\Throwable $th) {
            DB::rollBack();

            $status = "0";
            $message = $th->getMessage() . ' on line ' . $th->getLine() . ' in file ' . $th->getFile();
            $errors = [];
        }

        return sendResponseV1($status, $message, $errors, $o_data);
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
                $message = "Payment initiated successfully";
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
                }
                $reservation_booking->payment_mode = $request->payment_type;
                $reservation_booking->save();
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
        $user = User::where(['id' => $user_id])->get()->first();
        $response = array();
        $data['client_reference_id'] = $invoice_id;
        $data['product'] = "Live Market";
        $data['description'] = "Playground Reservation";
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
                    'name' => 'livemarket',
                    'address' => [
                        'line1' => 'address ',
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
            $activity_type_id = ActivityType::PLAYGROUND;
            $reservation_bookings = ReservationBooking::where('reservation_bookings.activity_type_id', $activity_type_id)
                ->where('reservation_bookings.user_id', $user_id)
                ->select(
                    'reservation_bookings.id as booking_id',
                    'reservation_bookings.booking_id as invoice_id',
                    'reservation_bookings.total_amount as total_amount',
                    'reservation_bookings.status as booking_status',
                    'reservation_bookings.is_paid',
                    'reservation_bookings.created_at as created_at',
                    'reservation_bookings.start_date_time',
                    'reservation_bookings.end_date_time',
                    'reservation_bookings.payment_mode as payment_mode',
                )
                ->selectRaw('DATE(reservation_bookings.start_date_time) as date')
                ->addSelect(['product_name' => ReservationProduct::select('name')
                    ->whereColumn('reservation_bookings.reservation_product_id', 'reservation_products.id')
                    ->limit(1)])
                ->addSelect(['area' => ReservationProduct::select('area')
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
                $item['created_at'] = api_date_in_timezone($item['created_at'], 'Y-m-d H:i:s', $request->timezone);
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
                'reservation_bookings.start_date_time',
                'reservation_bookings.end_date_time',
                'reservation_bookings.tip_amount',
                'reservation_bookings.payment_mode as payment_mode',
            )
            ->selectRaw('DATE(reservation_bookings.start_date_time) as date')
            ->addSelect(['activity_type' => ActivityType::select('name')
                ->whereColumn('reservation_bookings.activity_type_id', 'activity_type.id')
                ->limit(1)])
            ->addSelect(['area' => ReservationProduct::select('area')
                ->whereColumn('reservation_bookings.reservation_product_id', 'reservation_products.id')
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
            $time_slot = ReservationBookingTimeSlot::where('reservation_booking_id', $reservation_booking->booking_id)->first();
            //$reservation_booking_array['created_at'] = api_date_in_timezone($reservation_booking_array['created_at'], 'Y-m-d H:i:s', $request->timezone);
            $reservation_booking_array['booking_status_text'] = reservation_status($reservation_booking_array['booking_status']);
            $reservation_booking_array['payment_mode_text'] = get_payment_mode_text($reservation_booking_array['payment_mode']);
            $time_slot_list = ReservationBookingTimeSlot::where('reservation_booking_id', $reservation_booking->booking_id)->get()->toArray();

            $ground = ReservationProduct::find($reservation_booking_array['reservation_product_id']);

            $data['ground_id'] = $ground->id;
            $data['ground_name'] = $ground->name;
            $data['primary_image'] = $ground->primary_image;
            $data['ground_price'] = $ground->price;
            $data['area'] = $ground->area;
            $data['address'] = $ground->address;
            $data['latitude'] = $ground->latitude;
            $data['longitude'] = $ground->longitude;
            $data['ratings'] = $ground->ratings->where('status', 1)->avg('ratings') ?? 0;
            $data['currency_code'] =  config('global.default_currency_code');
            $o_data['booking'] = $reservation_booking_array;
            $o_data['booking']['slot_value'] = ($time_slot) ? $time_slot->getSlotValue() : "";
            $o_data['show_pay_button'] = $reservation_booking->status == config('global.booking_status_booking_confirmed') ? "1" : "0";
            $o_data['remaining'] = getRemainingDaysToGo($reservation_booking->start_date_time);
            $o_data['subtotal'] = $reservation_booking->booking_price;
            $o_data['tax_charges'] = $reservation_booking->tax_charges;
            $o_data['service_charges'] = $reservation_booking->service_charges;
            $o_data['total_amount'] = $reservation_booking->total_amount;
            $o_data['tip_amount'] = (string)($reservation_booking->tip_amount??0);
            $o_data['slots_list'] = convert_all_elements_to_string($time_slot_list);
            $o_data['ground'] = $data;
            $review = ReservationProductRating::where(['order_id'=>$reservation_booking->booking_id])->get();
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
    public function booking_complete_payment(Request $request)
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

            DB::beginTransaction();
            try {
                $reservation_booking = ReservationBooking::where('id', $request->booking_id)->where('user_id', $user_id)->first();

                if ($reservation_booking->status == config('global.booking_status_waiting_for_confirmation')) {
                    $message = 'Sorry! Your Booking is not confirmed yet';
                    return sendResponseV1($status, $message, $errors, $o_data);
                }

                if ($reservation_booking->status != config('global.booking_status_booking_confirmed')) {
                    $message = 'Sorry! Your Booking is already processed';
                    return sendResponseV1($status, $message, $errors, $o_data);
                }

                $up = ReservationBooking::find($request->booking_id);
                $up->status = config('global.booking_status_reserved');
                $up->is_paid = 1;
                $up->save();
                //$update = $reservation_booking->update(['status' => config('global.booking_status_reserved'), 'is_paid' => '1']);

                $payObj = PaymentReport::where('transaction_id', $reservation_booking->booking_id)->get()->first();
                $payObj->payment_status = 'I';
                $payObj->save();

                $users = User::find($reservation_booking->user_id);
                $wallet_amount_used = $payObj->wallet_amount_used;
                if ($wallet_amount_used > 0) {
                    if ($users) {
                        $w_data = [
                            'user_id' => $users->id,
                            'wallet_amount' => $wallet_amount_used,
                            'pay_type' => 'debited',
                            'description' => 'Used for playground reservation checkout',
                        ];
                        if (wallet_history($w_data)) {
                            $users->wallet_amount = $users->wallet_amount - $wallet_amount_used;
                            $users->save();
                        }
                    }
                }
                $booking = $reservation_booking;
                $status = 1;
                $data['booking_id'] = $booking->id;
                $data['invoice_number'] = $booking->booking_id;
                $message = 'Your Payment successfully processed! Please wait for further updates';
                $o_data = $data;

                sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
                sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
                exec("php " . base_path() . "/artisan reservation:commission " . $booking->id . " > /dev/null 2>&1 & ");

                DB::commit();
            } catch (\Throwable $th) {
                DB::rollBack();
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
            $update->save();
            if ($update) {
                exec("php ".base_path()."/artisan distribut_casher_paymet_reservation:profit ".$request->booking_id." > /dev/null 2>&1 & ");
                exec("php ".base_path()."/artisan invite_payment:distribute ".$request->booking_id." playground > /dev/null 2>&1 & ");
                $status = "1";
                $message = "Booking Completed";
                $o_data = ['booking_id' => $request->booking_id];

                sendReservationStatusNotification($reservation_booking->id, ReservationBooking::BookingNameGround);
            } else {
                $status = "0";
                $message = "Invalid Code";
                // $o_data = ['booking_id' => $request->id];
            }
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    // user
    public function ground_add_reviews(Request $request)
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
                    

                    // $status =  "1";
                    // $message = "You have successfully rated this playground";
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

            $booking = ReservationBooking::with(['booked_time_slot'])->where([
                'id' => $request->booking_id
            ])->where('vendor_id', $user_id)->first();

            if (is_null($booking)) {
                $message = "Invalid booking id";
                return sendResponseV1($status, $message, $errors, $o_data);
            } elseif ($booking->status != config('global.booking_status_waiting_for_confirmation')) {
                $message = "Booking already processed";
                return sendResponseV1($status, $message, $errors, $o_data);
            } elseif ($booking->vendor_id != $user_id) {
                $message = "Sorry this is not your booking";
                return sendResponseV1($status, $message, $errors, $o_data);
            }
            
            $check_another_booking_accepted = ReservationBooking::join('reservation_booking_time_slots','reservation_booking_id','reservation_bookings.id')
            ->where(['reservation_booking_time_slots.reservation_product_id'=>$booking->reservation_product_id,'activity_type_id'=>$booking->activity_type_id,'status'=>config('global.booking_status_reserved')])
            ->whereDate('start_date_time','>=',$booking->start_date_time)
            ->whereDate('start_date_time','<=',$booking->end_date_time)
            ->where(['start_time'=>$booking->booked_time_slot->start_time,'end_time'=>$booking->booked_time_slot->end_time])
            ->where('reservation_bookings.id','!=',$booking->id)
            ->get();
            if($check_another_booking_accepted->count() > 0){
                $message = "Another booking already accepted on this slot";
                return sendResponseV1($status, $message, $errors, $o_data);
            }
            
            DB::beginTransaction();
            try {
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

                sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
                sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
                exec("php ".base_path()."/artisan create_charge:ground ".$booking->id." > /dev/null 2>&1 & ");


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

                // sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
                // sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
                exec("php " . base_path() . "/artisan refund:hotel " . $booking->id . " ground > /dev/null 2>&1 & ");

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
            ])->where('user_id', $user_id)->where('activity_type_id', ActivityType::PLAYGROUND)->first();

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

                sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
                sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);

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
            $activity_type_id = ActivityType::PLAYGROUND;
            $reservation_bookings = ReservationBooking::where('reservation_bookings.activity_type_id', $activity_type_id)
                ->where('reservation_bookings.vendor_id', $vendor_id)
                ->select(
                    'reservation_bookings.id as booking_id',
                    'reservation_bookings.booking_id as invoice_id',
                    'reservation_bookings.total_amount as total_amount',
                    'reservation_bookings.status as booking_status',
                    'reservation_bookings.is_paid',
                    'reservation_bookings.created_at as created_at',
                    'reservation_bookings.start_date_time',
                    'reservation_bookings.end_date_time',
                    'reservation_bookings.user_id as user_id',
                    'reservation_bookings.payment_mode as payment_mode',
                )
                ->selectRaw('DATE(reservation_bookings.start_date_time) as date')
                ->addSelect(['product_name' => ReservationProduct::select('name')
                    ->whereColumn('reservation_bookings.reservation_product_id', 'reservation_products.id')
                    ->limit(1)])
                ->addSelect(['area' => ReservationProduct::select('area')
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
                }])->orderBy('reservation_bookings.id', 'desc');
                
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
                'reservation_bookings.start_date_time',
                'reservation_bookings.end_date_time',
                'reservation_bookings.tip_amount',
                'reservation_bookings.user_id as user_id',
                'reservation_bookings.payment_mode as payment_mode',
            )
            ->selectRaw('DATE(reservation_bookings.start_date_time) as date')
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
            $time_slot = ReservationBookingTimeSlot::where('reservation_booking_id', $reservation_booking->booking_id)->first();
            $time_slot_list = ReservationBookingTimeSlot::where('reservation_booking_id', $reservation_booking->booking_id)->get()->toArray();
            //$reservation_booking_array['created_at'] = api_date_in_timezone($reservation_booking_array['created_at'], 'Y-m-d H:i:s', $request->timezone);
            $reservation_booking_array['booking_status_text'] = reservation_status($reservation_booking_array['booking_status']);
            $reservation_booking_array['payment_mode_text'] = get_payment_mode_text($reservation_booking_array['payment_mode']);

            $ground = ReservationProduct::find($reservation_booking_array['reservation_product_id']);

            $data['ground_id'] = $ground->id;
            $data['ground_name'] = $ground->name;
            $data['primary_image'] = $ground->primary_image;
            $data['ground_price'] = $ground->price;
            $data['area'] = $ground->area;
            $data['address'] = $ground->address;
            $data['latitude'] = $ground->latitude;
            $data['longitude'] = $ground->longitude;
            $data['ratings'] = $ground->ratings->where('status', 1)->avg('ratings') ?? 0;
            $data['currency_code'] =  config('global.default_currency_code');
            $o_data['booking'] = $reservation_booking_array;
            $o_data['booking']['slot_value'] = (!empty($time_slot))?$time_slot->getSlotValue():"";
            $o_data['slots_list'] = convert_all_elements_to_string($time_slot_list);
            $o_data['show_pay_button'] = $reservation_booking->status == config('global.booking_status_booking_confirmed') ? "1" : "0";
            $o_data['remaining'] = getRemainingDaysToGo($reservation_booking->start_date_time);
            $o_data['subtotal'] = $reservation_booking->booking_price;
            $o_data['tax_charges'] = $reservation_booking->tax_charges;
            $o_data['service_charges'] = $reservation_booking->service_charges;
            $o_data['total_amount'] = $reservation_booking->total_amount;
            $o_data['tip_amount'] = (string)($reservation_booking->tip_amount??0);
            $o_data['ground'] = $data;
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }
}
