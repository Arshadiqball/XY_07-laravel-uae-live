<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Rules\ValidateCouponCode;
use App\Models\ReservationProduct;
use App\Models\ReservationBooking;
use App\Models\ReservationProductRating;
use App\Models\ReservationBookingPayment;
use App\Models\ReservationBookingPromo;
use App\Models\ChaletBookingCart;
use App\Models\ActivityType;
use App\Models\User;
use App\Models\UserAdress;
use App\Models\Coupons;
use App\Models\PaymentReport;
use App\Models\TempReservationBooking;
use Validator;
use DB;
use Carbon\Carbon;
class ReservationBookingController extends Controller
{

    private function validateAccesToken($access_token)
    {
        $user = User::where(['user_access_token' => $access_token])->get();

        if ($user->count() == 0) {
            http_response_code(401);
            echo json_encode([
                'status' => "0",
                'message' => 'Session Expired Please login to continue',
                'oData' => [],
                'errors' => (object) [],
            ]);
            exit;

        } else {
            $user = $user->first();
            if ($user != null) { //$user->active == 1
                return $user->id;
            } else {
                http_response_code(401);
                echo json_encode([
                    'status' => "0",
                    'message' => 'Session Expired Please login to continue',
                    'oData' => [],
                    'errors' => (object) [],
                ]);
                exit;
                return response()->json([
                    'status' => "0",
                    'message' => 'Session Expired Please login to continue',
                    'oData' => [],
                    'errors' => (object) [],
                ], 401);
                exit;
            }
        }
    }

    public function chalets_list(Request $request){

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $limit = isset($request->limit) ? $request->limit : 10;
        $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

        $validator = Validator::make($request->all(), [
            //'access_token'           => 'required',
            'timezone'               => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $reservation_bookings = ReservationBooking::where('reservation_bookings.activity_type_id',6)
                        ->where('reservation_bookings.user_id',$user_id)
                        ->select('reservation_bookings.id as id','reservation_bookings.booking_id as booking_id','reservation_bookings.start_date_time',
                            'reservation_bookings.total_amount as total_amount',
                            'reservation_bookings.status as booking_status',
                            'reservation_bookings.created_at as created_at',
                            'reservation_bookings.start_date_time', 'reservation_bookings.is_paid')
                        ->addSelect(['product_name' => ReservationProduct::select('name')
                        ->whereColumn('reservation_bookings.reservation_product_id', 'reservation_products.id')
                        ->limit(1)])
                        ->addSelect(['product_image' => ReservationProduct::select('primary_image')
                        ->whereColumn('reservation_bookings.reservation_product_id', 'reservation_products.id')
                        ->limit(1)])
                        ->addSelect(['activity_type' => ActivityType::select('name')
                        ->whereColumn('reservation_bookings.activity_type_id', 'activity_type.id')
                        ->limit(1)])
                        ->orderBy('reservation_bookings.id','desc');

                        if($limit !="") {
                            $reservation_bookings->limit($limit)->skip($offset);
                        }

            $reservation_bookings = $reservation_bookings->get()->map(function ($item) use($request) {
                $item->product_image =  get_uploaded_image_url($item->product_image, 'reservation_product_upload_dir', 'placeholder.png');
                 $item->booking_status_number = $item->booking_status;
                 $item->booking_status = reservation_status($item->booking_status);
                 $item->is_paid = get_payment_status($item->is_paid);
                 //$item->created_at = get_date_in_timezone($item->created_at, 'Y-m-d H:i:s', $request->timezone);
                 $item->created_at_format = get_date_in_timezone($item->created_at, 'd M Y h:iA', $request->timezone);
                 //$item->completed_on = get_date_in_timezone($item->completed_on, 'd M Y h:iA', $request->timezone);
                return $item;
            });

            $status = "1";
            $o_data['list'] = $reservation_bookings->toArray();
            $o_data['currency_code'] =  config('global.default_currency_code');
            $o_data = convert_all_elements_to_string($o_data);

        }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);

    }



    public function checkout(Request $request){

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        
        $inputDate = $request->input('start_date_time');
        $convertedDate = convertArabicToEnglishNumbersIfNeeded($inputDate);
        $request->merge(['start_date_time' => $convertedDate]);
        
        $inputDate = $request->input('end_date_time');
        $convertedDate = convertArabicToEnglishNumbersIfNeeded($inputDate);
        $request->merge(['end_date_time' => $convertedDate]);

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'reservation_product_id' => 'required',
            'start_date_time'        => 'required|date|after:yesterday',
            'end_date_time'          => 'required|date|after:yesterday',
            'device_cart_id'         => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $to = \Carbon\Carbon::parse($request->end_date_time);
            $from = \Carbon\Carbon::parse($request->start_date_time);

            $days = $to->diffInDays($from);
            $days = $days > 0 ? $days:1;

            $user_id = $this->validateAccesToken($request->access_token);
            $user = User::find($user_id);
            $product = ReservationProduct::find($request->reservation_product_id);

            if (empty($product)) {

                $message = "Product not found";
                return response()->json([
                    'status' => "0",
                    'message' => $message,
                    'errors' => (object) $errors,
                ], 200);

            }
           // \DB::enableQueryLog();
            // $check_dates = ReservationBooking::where(['reservation_product_id'=>$product->id])
            //     ->where('start_date_time','>=',date('Y-m-d H:i:s',strtotime($request->start_date_time)))
            //     ->where('start_date_time','<=',date('Y-m-d H:i:s',strtotime($request->end_date_time)))
            //     ->whereIn('status',[config('global.booking_status_booking_confirmed'),config('global.booking_status_wait_for_schedule'),config('global.booking_status_reserved')])
            //     ->orWhere('end_date_time','<=',date('Y-m-d H:i:s',strtotime($request->end_date_time)))
            //     ->where('end_date_time','>=',date('Y-m-d H:i:s',strtotime($request->start_date_time)))
            //     ->where(['reservation_product_id'=>$product->id])
            //     ->whereIn('status',[config('global.booking_status_booking_confirmed'),config('global.booking_status_wait_for_schedule'),config('global.booking_status_reserved')])
            //     ->get();
            //new code minuseing one day from end date
            $check_dates = ReservationBooking::where('reservation_product_id', $product->id)
            ->where(function ($query) use ($request) {
                $query->where('start_date_time', '>=', date('Y-m-d H:i:s',strtotime($request->start_date_time)))
                      ->where('start_date_time', '<=', date('Y-m-d H:i:s',strtotime($request->end_date_time)));
            })
            ->where(function ($query) use ($request) {
                $query->orWhere(DB::raw("end_date_time - INTERVAL '1 day'"), '<=', date('Y-m-d H:i:s',strtotime($request->end_date_time)))
                      ->where(DB::raw("end_date_time - INTERVAL '1 day'"), '>=', date('Y-m-d H:i:s',strtotime($request->start_date_time)));
            })
            ->whereIn('status', [
                config('global.booking_status_booking_confirmed'),
                config('global.booking_status_wait_for_schedule'),
                config('global.booking_status_reserved')
            ])
            ->get();
            
            //dd(\DB::getQueryLog());
            if($check_dates->count() > 0){
                $status = "5";
                $message = "Already have one booking in this dates ";
                $o_data = (object)$o_data;
            }else{
                $cart = new ChaletBookingCart();
                $cart->device_cart_id = $request->device_cart_id;
                $cart->reservation_product_id = $product->id;
                $cart->activity_type_id = $product->activity_type_id;
                $cart->user_id = $user_id;
                $cart->vendor_id = $product->vendor_id;
                $cart->booking_price = ($days * $product->price);
                //$cart->service_charges = ($days * $product->service_charges);
                $cart->service_charges = ($product->service_charges);
                $cart->tax_charges = ($product->tax_charges);
                //$cart->total_amount = $days * ($product->tax_charges + $product->service_charges + $product->price);
                $cart->total_amount = ($days *  $product->price) + ($product->tax_charges + $product->service_charges);
                $cart->start_date_time = date('Y-m-d H:i:s',strtotime($request->start_date_time));
                $cart->end_date_time = date('Y-m-d H:i:s',strtotime($request->end_date_time));
                $cart->created_at = gmdate('Y-m-d H:i:s');
                $cart->updated_at = gmdate('Y-m-d H:i:s');
                $cart->save();
    
                if($cart){
    
                    $status = "1";
                    $data['device_cart_id'] = $cart->device_cart_id;
                    $data['schedule'] = (date('d F Y',strtotime($cart->start_date_time))." - ".date('d F Y',strtotime($cart->end_date_time)));
                    $data['product_name'] = $product->name;
                    $data['product_price'] = $product->price;
                    $data['facilities'] = $product->facilities;
                    $data['currency_code'] =  config('global.default_currency_code');
                    $data['subtotal'] = $cart->booking_price;
                    $data['service_charges'] = $cart->service_charges;
                    $data['tax_charges'] = $cart->tax_charges;
                    $data['total_amount'] = $cart->total_amount + ($request->tip_amount??0);
                    $data['discount'] = $cart->discount;
                    $data['tip_amount'] = (string)$request->tip_amount??0;
                    $data['coupon_applied'] = ($cart->coupon_code != null) ? "1":"0";
                    
                    $show_caher_tip_section= "0";
                    $store_id = $product->vendor_id;
                    if($store_id){
                        $casher = User::where(['parent_user_id'=>$store_id,'is_default_cashier'=>1])->get();
                        if($casher->count() > 0){
                            $show_caher_tip_section = "1";
                        }
                    }
                    $data['show_casher_tip_section'] = $show_caher_tip_section;
    
    
                    $o_data = $data;
                    $o_data['wallet_balance'] = $user->wallet_amount??0;
                }
                else{
                    $status = "0";
                    $message = 'Sorry! Cannot be checkout';
                }
            }

        }
        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }


    public function getCart(Request $request){

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'device_cart_id'         => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);

            $cart = ChaletBookingCart::where('device_cart_id',$request->device_cart_id)->orderBy('created_at', 'desc')->first();

            if (empty($cart)) {

                $message = "Cart not found";
                return response()->json([
                    'status' => "0",
                    'message' => $message,
                ], 200);

            }

            if($cart){

                $product = ReservationProduct::find($cart->reservation_product_id);

                $status = "1";
                $data['device_cart_id'] = $cart->device_cart_id;
                $data['schedule'] = (date('d F Y',strtotime($cart->start_date_time))." - ".date('d F Y',strtotime($cart->end_date_time)));
                $data['product_name'] = $product->name;
                $data['product_price'] = $product->price;
                $data['facilities'] = $product->facilities;
                $data['currency_code'] =  config('global.default_currency_code');
                $data['subtotal'] = $cart->booking_price;
                $data['service_charges'] = $cart->service_charges;
                $data['tax_charges'] = $cart->tax_charges;
                $data['total_amount'] = $cart->total_amount;
                $data['discount'] = $cart->discount;
                $data['coupon_applied'] = ($cart->coupon_code != null) ? "1":"0";

                $o_data = $data;
            }
            else{
                $status = "0";
                $message = 'Sorry! Cart Not Found';
            }

        }
        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }
    
    public function chalets_payment_init(Request $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'payment_type' => 'required',
            'device_cart_id'=>'required'
            
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {


            $user_id = $this->validateAccesToken($request->access_token);

            $cart = ChaletBookingCart::where('device_cart_id',$request->device_cart_id)->orderBy('created_at', 'desc')->first();

            if (empty($cart)) {

                $message = "Cart not found";
                return response()->json([
                    'status' => "0",
                    'message' => $message,
                ], 200);

            }
            // $check_dates = ReservationBooking::where(['reservation_product_id'=>$cart->reservation_product_id])
            //     ->where('start_date_time','>=',date('Y-m-d H:i:s',strtotime($cart->start_date_time)))
            //     ->where('start_date_time','<=',date('Y-m-d H:i:s',strtotime($cart->end_date_time)))
            //     ->whereIn('status',[config('global.booking_status_booking_confirmed'),config('global.booking_status_wait_for_schedule'),config('global.booking_status_reserved')])
            //     ->orWhere('end_date_time','<=',date('Y-m-d H:i:s',strtotime($cart->end_date_time)))
            //     ->where('end_date_time','>=',date('Y-m-d H:i:s',strtotime($cart->start_date_time)))
            //     ->where(['reservation_product_id'=>$cart->reservation_product_id])
            //     ->whereIn('status',[config('global.booking_status_booking_confirmed'),config('global.booking_status_wait_for_schedule'),config('global.booking_status_reserved')])
            //     ->get();
            
            $check_dates = ReservationBooking::where('reservation_product_id', $cart->reservation_product_id)
            ->where(function ($query) use ($cart) {
                $query->where('start_date_time', '>=', date('Y-m-d H:i:s',strtotime($cart->start_date_time)))
                      ->where('start_date_time', '<=', date('Y-m-d H:i:s',strtotime($cart->end_date_time)));
            })
            ->where(function ($query) use ($cart) {
                $query->orWhere(DB::raw("end_date_time - INTERVAL '1 day'"), '<=', date('Y-m-d H:i:s',strtotime($cart->end_date_time)))
                      ->where(DB::raw("end_date_time - INTERVAL '1 day'"), '>=', date('Y-m-d H:i:s',strtotime($cart->start_date_time)));
            })
            ->whereIn('status', [
                config('global.booking_status_booking_confirmed'),
                config('global.booking_status_wait_for_schedule'),
                config('global.booking_status_reserved')
            ])
            ->get();
            //dd(\DB::getQueryLog());
            if($check_dates->count() > 0){
                $status = "5";
                $message = "Already have one booking in this dates ";
                $o_data = (object)$o_data;
                
            }else{
                
                $grand_total = $cart->total_amount;
    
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
            }

        }
        
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }

    public function chalets_payment_init_o_tab(Request $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'device_cart_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {


            $user_id = $this->validateAccesToken($request->access_token);

            $cart = ChaletBookingCart::where('device_cart_id',$request->device_cart_id)->orderBy('created_at', 'desc')->first();

            if (empty($cart)) {

                $message = "Cart not found";
                return response()->json([
                    'status' => "0",
                    'message' => $message,
                ], 200);

            }
            
            $store = User::find($cart->vendor_id);
            if($store->hide_profile == 1){
                $status = "0";
                $message = "Chalet is not taking any booking now";
                //$errors = $validator->messages();
    
                return response()->json(['status' => (string)$status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
            }
            // $check_dates = ReservationBooking::where(['reservation_product_id'=>$cart->reservation_product_id])
            //     ->where('start_date_time','>=',date('Y-m-d H:i:s',strtotime($request->start_date_time)))
            //     ->where('start_date_time','<=',date('Y-m-d H:i:s',strtotime($request->end_date_time)))
            //     ->whereIn('status',[config('global.booking_status_booking_confirmed'),config('global.booking_status_wait_for_schedule'),config('global.booking_status_reserved')])
            //     ->orWhere('end_date_time','<=',date('Y-m-d H:i:s',strtotime($request->end_date_time)))
            //     ->where('end_date_time','>=',date('Y-m-d H:i:s',strtotime($request->start_date_time)))
            //     ->where(['reservation_product_id'=>$cart->reservation_product_id])
            //     ->whereIn('status',[config('global.booking_status_booking_confirmed'),config('global.booking_status_wait_for_schedule'),config('global.booking_status_reserved')])
            //     ->get();
            $check_dates = ReservationBooking::where('reservation_product_id', $cart->reservation_product_id)
            ->where(function ($query) use ($cart) {
                $query->where('start_date_time', '>=', date('Y-m-d H:i:s',strtotime($cart->start_date_time)))
                      ->where('start_date_time', '<=', date('Y-m-d H:i:s',strtotime($cart->end_date_time)));
            })
            ->where(function ($query) use ($cart) {
                $query->orWhere(DB::raw("end_date_time - INTERVAL '1 day'"), '<=', date('Y-m-d H:i:s',strtotime($cart->end_date_time)))
                      ->where(DB::raw("end_date_time - INTERVAL '1 day'"), '>=', date('Y-m-d H:i:s',strtotime($cart->start_date_time)));
            })
            ->whereIn('status', [
                config('global.booking_status_booking_confirmed'),
                config('global.booking_status_wait_for_schedule'),
                config('global.booking_status_reserved')
            ])
            ->get();
            //dd(\DB::getQueryLog());
            if($check_dates->count() > 0){
                
                $message = "Already have one booking in this dates ";
            }else{
                $grand_total =$amount_to_pay =  $cart->total_amount + ($request->tip_amount??0);
                 $user = User::find($user_id);
                $post     = array(
                                 'amount'=>$grand_total,
                                 'currency'=>'SAR',
                                 'customer_initiated'=>true,
                                 'threeDSecure'=>true,
                                 'save_card'=>false,
                                 'description'=>"Chalet booking Request",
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
                                            'url'=>(string)url('/o_tab_chalet_post')
                                        ],
                                    'redirect'=>['url'=>(string)url('/o_tab_chalet_success')]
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
                $store_id = $cart->vendor_id??0;
                $casher_user_id=0;
                if($store_id){
                    $casher = User::where(['parent_user_id'=>$store_id,'is_default_cashier'=>1])->get();
                    if($casher->count() > 0){
                        $casher_user_id = $casher->first()->id;
                    }
                }
                         
                $product = ReservationProduct::find($cart->reservation_product_id);
    
                $booking = new TempReservationBooking();
    
    
                $booking->reservation_product_id = $cart->reservation_product_id;
                $booking->activity_type_id = $cart->activity_type_id;
                $booking->user_id = $user_id;
                $booking->vendor_id = $cart->vendor_id;
                $booking->booking_price = $cart->booking_price;
                $booking->service_charges = $cart->service_charges;
                $booking->tax_charges = $cart->tax_charges;
                $booking->total_amount = $cart->total_amount + ($request->tip_amount??0);
                $booking->status = '0';
                $booking->is_paid = '1';
                $booking->start_date_time = $cart->start_date_time;
                $booking->end_date_time = $cart->end_date_time;
                $booking->end_date_time = $cart->end_date_time;
                $booking->discount = $cart->discount;
                $booking->coupon_code = $cart->coupon_code??'';
                $booking->coupon_id = $cart->coupon_id??0;
                $booking->vendor_code = $booking->user_code = generate_otp(3);
                //$booking->vendor_code = generate_otp(3);
                $booking->created_at = gmdate('Y-m-d H:i:s');
                $booking->updated_at = gmdate('Y-m-d H:i:s');
                $booking->booking_id = get_booking_id(time());
                $booking->payment_mode = $request->payment_type;
                $booking->o_tab_auth_id = $auth_id;
                $booking->tip_amount = $request->tip_amount??0;
                $booking->casher_user_id = $casher_user_id;
                $booking->save();
    
                if($booking){
                    
                   $status = "1";
                   $message = "payment init";
                   $o_data['o_tab_transaction'] = (object)$ret;
                    $o_data['temp_order_id'] = $booking->id;
                }
    
                
            }

        }
        $o_data = convert_all_elements_to_string($o_data);
        if(empty($o_data['o_tab_transaction'])){
            $o_data['o_tab_transaction'] = (object)[];
        }
        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object)$o_data], 200);
    }
    public function chalets_store_o_tab(Request $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'temp_order_id' => 'required',
            'device_cart_id'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {


            $user_id = $this->validateAccesToken($request->access_token);
            $booking_data =  TempReservationBooking::where(['id'=>$request->temp_order_id])->get();
            if($booking_data->count()==0){
                $message = "invalid temp order id";
            }else{
                $booking_data = $booking_data->first();
                $amount_to_pay =  $booking_data->total_amount;
                $product = ReservationProduct::find($booking_data->reservation_product_id);
    
                $booking = new ReservationBooking();
    
    
                $booking->reservation_product_id = $booking_data->reservation_product_id;
                $booking->activity_type_id = $booking_data->activity_type_id;
                $booking->user_id = $booking_data->user_id;
                $booking->vendor_id = $booking_data->vendor_id;
                $booking->booking_price = $booking_data->booking_price;
                $booking->service_charges = $booking_data->service_charges;
                $booking->tax_charges = $booking_data->tax_charges;
                $booking->total_amount = $booking_data->total_amount;
                $booking->status = '0';
                $booking->is_paid = '1';
                $booking->start_date_time = $booking_data->start_date_time;
                $booking->end_date_time = $booking_data->end_date_time;
                $booking->discount = $booking_data->discount;
                $booking->coupon_code = $booking_data->coupon_code;
                $booking->coupon_id = $booking_data->coupon_id;
                $booking->user_code =$booking_data->user_code;
                $booking->vendor_code = $booking_data->vendor_code;
                $booking->created_at = gmdate('Y-m-d H:i:s');
                $booking->updated_at = gmdate('Y-m-d H:i:s');
                $booking->booking_id = $booking_data->booking_id;
                $booking->payment_mode = $booking_data->payment_mode;
                $booking->transaction_ref = $request->transaction_ref;
                $booking->o_tab_auth_id = $booking_data->o_tab_auth_id;
                $booking->tip_amount = $booking_data->tip_amount;
                $booking->casher_user_id = $booking_data->casher_user_id;
                $booking->save();
    
                if($booking){
                    
                    ChaletBookingCart::where('device_cart_id',$request->device_cart_id)->delete();
                }
    
                if($booking){
    
                    if (config('global.server_mode') == 'local') {
                        \Artisan::call('chalet_management_booking:management ' . $booking->id);
                        \Artisan::call('chalet_user_booking:user ' . $booking->id);
                    } else {
                        exec("php " . base_path() . "/artisan chalet_management_booking:management " . $booking->id . " > /dev/null 2>&1 & ");
                        exec("php " . base_path() . "/artisan chalet_user_booking:user " . $booking->id . " > /dev/null 2>&1 & ");
                    }
    
    
                    $status = "1";
                    $data['booking_id'] = $booking->id;
                    $data['invoice_number'] = $booking->booking_id;
                    $data['message_title'] = 'Thank you';
                    $data['message'] = 'Your Booking has been placed successfully ! Please wait for confirmation';
                    $o_data = $data;
                    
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
                                'vat' => $o_data->tax_amount??0
                            ];
        
                            PaymentReport::insert($paymentreport);
                            
                            $w_data = [
                                'user_id' => $user->id,
                                'wallet_amount' => $wallet_amount_used,
                                'pay_type' => 'debited',
                                'description' => 'Used for chalet booking',
                            ];
                            if (wallet_history($w_data)) {
                                $user->wallet_amount = $user->wallet_amount - $wallet_amount_used;
                                $user->save();
                            }
        
                        
                    }
                     exec("php " . base_path() . "/artisan refund:hotel " . $booking->id . " chalet > /dev/null 2>&1 & ");
                }
                else{
                    $status = "0";
                    $message = 'Sorry! your booking could not placed';
                }
            }
            

        }
        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }
    
    public function chalets_store(Request $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'device_cart_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {


            $user_id = $this->validateAccesToken($request->access_token);

            $cart = ChaletBookingCart::where('device_cart_id',$request->device_cart_id)->orderBy('created_at', 'desc')->first();

            if (empty($cart)) {

                $message = "Cart not found";
                return response()->json([
                    'status' => "0",
                    'message' => $message,
                ], 200);

            }
            $check_dates = ReservationBooking::where(['reservation_product_id'=>$cart->reservation_product_id])
                ->where('start_date_time','>=',date('Y-m-d H:i:s',strtotime($request->start_date_time)))
                ->where('start_date_time','<=',date('Y-m-d H:i:s',strtotime($request->end_date_time)))
                ->whereIn('status',[config('global.booking_status_booking_confirmed'),config('global.booking_status_wait_for_schedule'),config('global.booking_status_reserved')])
                ->orWhere('end_date_time','<=',date('Y-m-d H:i:s',strtotime($request->end_date_time)))
                ->where('end_date_time','>=',date('Y-m-d H:i:s',strtotime($request->start_date_time)))
                ->where(['reservation_product_id'=>$cart->reservation_product_id])
                ->whereIn('status',[config('global.booking_status_booking_confirmed'),config('global.booking_status_wait_for_schedule'),config('global.booking_status_reserved')])
                ->get();
            //dd(\DB::getQueryLog());
            if($check_dates->count() > 0){
                
                $message = "Already have one booking in this dates ";
            }else{
                $amount_to_pay =  $cart->total_amount;
                $product = ReservationProduct::find($cart->reservation_product_id);
    
                $booking = new ReservationBooking();
    
    
                $booking->reservation_product_id = $cart->reservation_product_id;
                $booking->activity_type_id = $cart->activity_type_id;
                $booking->user_id = $user_id;
                $booking->vendor_id = $cart->vendor_id;
                $booking->booking_price = $cart->booking_price;
                $booking->service_charges = $cart->service_charges;
                $booking->tax_charges = $cart->tax_charges;
                $booking->total_amount = $cart->total_amount;
                $booking->status = '0';
                $booking->is_paid = '1';
                $booking->start_date_time = $cart->start_date_time;
                $booking->end_date_time = $cart->end_date_time;
                $booking->end_date_time = $cart->end_date_time;
                $booking->discount = $cart->discount;
                $booking->coupon_code = $cart->coupon_code;
                $booking->coupon_id = $cart->coupon_id;
                $booking->user_code = generate_otp(3);
                $booking->vendor_code = generate_otp(3);
                $booking->created_at = gmdate('Y-m-d H:i:s');
                $booking->updated_at = gmdate('Y-m-d H:i:s');
                $booking->booking_id = $request->invoice_id??get_booking_id($booking->id);
                $booking->payment_mode = $request->payment_type;
                $booking->transaction_ref = $request->transaction_ref;
                $booking->save();
    
                if($booking){
                    
                    ChaletBookingCart::where('device_cart_id',$request->device_cart_id)->delete();
                }
    
                if($booking){
    
                    if (config('global.server_mode') == 'local') {
                        \Artisan::call('chalet_management_booking:management ' . $booking->id);
                        \Artisan::call('chalet_user_booking:user ' . $booking->id);
                    } else {
                        exec("php " . base_path() . "/artisan chalet_management_booking:management " . $booking->id . " > /dev/null 2>&1 & ");
                        exec("php " . base_path() . "/artisan chalet_user_booking:user " . $booking->id . " > /dev/null 2>&1 & ");
                    }
    
    
                    $status = "1";
                    $data['booking_id'] = $booking->id;
                    $data['invoice_number'] = $booking->booking_id;
                    $data['message_title'] = 'Thank you';
                    $data['message'] = 'Your Booking has been placed successfully ! Please wait for confirmation';
                    $o_data = $data;
                    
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
                                'vat' => $o_data->tax_amount??0
                            ];
        
                            PaymentReport::insert($paymentreport);
                            
                            $w_data = [
                                'user_id' => $user->id,
                                'wallet_amount' => $wallet_amount_used,
                                'pay_type' => 'debited',
                                'description' => 'Used for chalet booking',
                            ];
                            if (wallet_history($w_data)) {
                                $user->wallet_amount = $user->wallet_amount - $wallet_amount_used;
                                $user->save();
                            }
        
                        
                    }
                     exec("php " . base_path() . "/artisan refund:hotel " . $booking->id . " chalet > /dev/null 2>&1 & ");
                }
                else{
                    $status = "0";
                    $message = 'Sorry! your booking could not placed';
                }
            }

        }
        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }

    public function chalets_show(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'id'                     => 'required',
            'timezone'=>'required'
        ]);
        $id = $request->id;
        if ($validator->fails()) {

            return response()->json([
                'status' => "0",
                'message' => "Validation error occured",
                'errors' => $validator->messages(),
            ], 200);

        }


        $user_id = $this->validateAccesToken($request->access_token);
        $reservation_booking = ReservationBooking::where('reservation_bookings.id',$id)
                        ->select('reservation_bookings.id as id',
                            'reservation_bookings.booking_id as booking_id',
                            'reservation_bookings.start_date_time',
                            'reservation_bookings.booking_price as booking_price',
                            'reservation_bookings.tax_charges as tax_charges',
                            'reservation_bookings.service_charges as service_charges',
                            'reservation_bookings.total_amount as total_amount',
                            'reservation_bookings.discount as discount_amount',
                            'reservation_bookings.status as booking_status',
                            'reservation_bookings.start_date_time',
                            'reservation_bookings.end_date_time',
                            'reservation_bookings.created_at',
                            'reservation_bookings.is_paid',
                            'reservation_bookings.payment_mode',
                            'reservation_bookings.user_code',
                            'reservation_bookings.user_code_verified',
                            'reservation_bookings.completed_on',
                            'reservation_bookings.user_id',
                            'reservation_bookings.tip_amount',
                            'reservation_bookings.reservation_product_id')
                        ->addSelect(['activity_type' => ActivityType::select('name')
                        ->whereColumn('reservation_bookings.activity_type_id', 'activity_type.id')
                        ->limit(1)])
                        ->first();

        if (empty($reservation_booking)) {

            $message = "Booking not found";
            return response()->json([
                'status' => "0",
                'message' => $message,
                'errors' => (object) $errors,
            ], 200);

        }
        else{
            $reservation_booking = $reservation_booking->toArray();
            $product = ReservationProduct::find($reservation_booking['reservation_product_id']);
            $reservation_booking['schedule'] = (date('d F Y',strtotime($reservation_booking['start_date_time']))." - ".date('d F Y',strtotime($reservation_booking['end_date_time'])));

            // $reservation_booking['created_at'] = date('d-m-Y H:i:s',strtotime($reservation_booking['created_at']));
//            $reservation_booking['created_at'] = api_date_in_timezone($reservation_booking['created_at'], 'Y-m-d H:i:s', $request->timezone);
            //$reservation_booking['created_at'] = get_date_in_timezone($reservation_booking['created_at'], 'd M Y h:iA', $request->timezone);
            //dd($reservation_booking['created_at']);
            $reservation_booking['booking_status_number'] = $reservation_booking['booking_status'];
            $reservation_booking['booking_status'] = reservation_status($reservation_booking['booking_status']);
            $reservation_booking['payment_mode_text'] = "";
            if($reservation_booking['is_paid'] == "1"){

                if($reservation_booking['payment_mode'] == "2"){
                    $reservation_booking['payment_mode_text'] = "CARD";
                }else{
                    $reservation_booking['payment_mode_text'] = "WALLET";
                }

            }
            
            $vendor_data = User::with('location_data')->where(['id'=>$product->vendor_id])->get()->first();

            $reservation_booking['is_paid'] = get_payment_status($reservation_booking['is_paid']);
            $data['product_id'] = $product->id;
            $data['product_name'] = $product->name;
            $data['primary_image'] = $product->primary_image;
            $data['product_price'] = $product->price;
            $data['address'] = $product->address;
            $data['latitude'] = $vendor_data->location_data->lattitude??"'";
            $data['longitude'] = $vendor_data->location_data->longitude??'';
            $data['facilities'] = $product->facilities;
            $data['vendor_contact'] = "+".$product->vendor->dial_code." ".$product->vendor->phone;
            $data['currency_code'] =  config('global.default_currency_code');
            $data['ratings'] = $product->ratings->where('status',1)->avg('ratings') ?? 0;
            $data['ratings'] = floor($data['ratings'] * 10) / 10;
            $o_data['booking'] = $reservation_booking;
            $o_data['show_pay_button'] = $reservation_booking['booking_status_number'] == '1' ? "1" : "0";
            $o_data['remaining'] = getRemainingDaysToGOChaletBooking($reservation_booking['start_date_time']);
            $is_rated = $product->ratings->where('user_id',$user_id)->where(['order_id'=>$id])->first();
            if($is_rated){
                $o_data['is_rated'] = 1;
            }
            else{
                $o_data['is_rated'] = 0;
            }
            $review = ReservationProductRating::where(['reservation_product_id'=>$reservation_booking['reservation_product_id'],'user_id'=>$reservation_booking['user_id'],'order_id'=>$id])->get();
            
            $o_data['review_data'] = new \stdClass();
            if($review->count() > 0){
                
                $o_data['review_data'] =(object)$review->first()->toArray();
            }
            
            $o_data['product'] = $data;

        }
        $o_data = convert_all_elements_to_string($o_data);
        if(empty($o_data['review_data'])){
            $o_data['review_data'] = (object)$o_data['review_data'];
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);

    }

    public function chalets_verification_code(Request $request){

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'id'             => 'required',
            'code'        => 'required',
        ]);

        if ($validator->fails()) {

            return response()->json([
                'status' => "0",
                'message' => "Validation error occured",
                'errors' => $validator->messages(),
            ], 200);

        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $update = ReservationBooking::where('id',$request->id)->where('user_id',$user_id)->where('user_code',$request->code)->update(['user_code_verified' => '1','completed_on'=>gmdate('Y-m-d H:i:s')]);
            if($update){
                $status = "1";
                $message = "Booking Code Verified";
                $o_data = ['booking_id' => $request->id];
            }
            else{
                $status = "0";
                $message = "Booking Invalid Code";
                $o_data = ['booking_id' => $request->id];
            }
        }
        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }

    public function chalets_make_payment(Request $request){

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'id'                     => 'required',
            'payment_type'           => 'required',
        ]);

        if ($validator->fails()) {

            return response()->json([
                'status' => "0",
                'message' => "Validation error occured",
                'errors' => (object)$validator->messages(),
                'oData'=>(object)[]
            ], 200);

        } else {

            $user_id = $this->validateAccesToken($request->access_token);

            $booking = ReservationBooking::find($request->id);
            $booking->payment_mode = $request->payment_type;
            $booking->save();

            $amount_to_pay = $booking->total_amount;
            $wallet_amount_used = 0;
            if ($request->payment_type == 2) {
                $data['payment_ref'] = $this->create_stripe_payment_intent($booking->booking_id,  $booking->booking_id, $amount_to_pay, $wallet_amount_used, $user_id, $booking->tax_charges);
                $status = "1";
                $message = "";
            } elseif ($request->payment_type == 1) {
                $user = User::find($user_id);

                if ($user->wallet_amount < $amount_to_pay) {
                    return response()->json([
                        'status' => "0",
                        'message' => "Insufficient wallet balance",
                        'errors' => (object)[],
                        'oData'=>(object)[]
                    ], 200);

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
                        'vat' => $booking->tax_charges
                    ];

                    ReservationBooking::where('id',$request->id)->where('user_id',$user_id)->update(['status' => config('global.booking_status_wait_for_schedule'),'is_paid' => '1']);
                    PaymentReport::insert($paymentreport);

                    $status = "1";
                    $message = "Payment done successfully";
                    $errors = [];
                }
            } else {
                $status = "0";
                $message = "Invalid Payment Type";

                DB::rollBack();
                return sendResponseV1($status, $message, $errors, $o_data);
            }

            $otp = generate_otp(3);

            ReservationBooking::where('id',$request->id)->where('user_id',$user_id)->update(['user_code' => $otp, 'user_code_verified' => '1', 'vendor_code' => $otp]);

            $status = "1";
            $message = "Reference generated";
            $data['booking_id'] = $booking->id;
            $data['message_title'] = 'Thank you';
            $data['message'] = 'Your Payment successfully proceed! Please wait for further updates';
            $o_data = $data;

        }
        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }

    public function complete_chalet_payment(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);

            $booking = ReservationBooking::find($request->booking_id);

            if(empty($booking)){
                return response()->json([
                    'status' => "0",
                    'message' => "Booking not found",
                    'oData'=>(object)[],
                    'errors'=>(object)[]
                ], 200);
            }


            if($booking->user_id == $user_id){

                $booking->status = config('global.booking_status_wait_for_schedule');
                $booking->is_paid = "1";
                $booking->save();

                $status = "1";
                $message = "Payment Completed Successfully";
                if (config('global.server_mode') == 'local') {
                    \Artisan::call('chalet_management_booking:management ' . $request->booking_id);
                    \Artisan::call('chalet_user_booking:user ' . $request->booking_id);
                } else {
                    exec("php " . base_path() . "/artisan chalet_management_booking:management " . $request->booking_id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan chalet_user_booking:user " . $request->booking_id . " > /dev/null 2>&1 & ");
                }
            }else{

                $message = "Sorry its not your booking";
            }

        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function chalets_add_reviews(Request $request){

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

            return response()->json([
                'status' => "0",
                'message' => "Validation error occured",
                'errors' => $validator->messages(),
            ], 200);

        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $booking = ReservationBooking::find($request->booking_id);

            if (empty($booking)) {

                $message = "Booking not found";
                return response()->json([
                    'status' => "0",
                    'message' => $message,
                    'errors' => (object) $errors,
                ], 200);

            }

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

                if (config('global.server_mode') == 'local') {
                    //\Artisan::call('chalet_management_review:management ' . $booking->id);
                    //\Artisan::call('chalet_user_review:user ' . $booking->id);
                } else {
                    //exec("php " . base_path() . "/artisan chalet_management_review:management " . $booking->id . " > /dev/null 2>&1 & ");
                    //exec("php " . base_path() . "/artisan chalet_user_review:user " . $booking->id . " > /dev/null 2>&1 & ");
                }

                $status = '1';
                $message = __("messages.review_added_successfully");
                exec("php ".base_path()."/artisan bad_word:reservation_review ".$ratings->id." > /dev/null 2>&1 & ");
            }
        }
        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data], 200);
    }


    public function promo_code(Request $request){

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'device_cart_id'             => 'required',
        ]);

        if ($validator->fails()) {

            return response()->json([
                'status' => "0",
                'message' => "Validation error occured",
                'errors' => $validator->messages(),
            ], 200);

        } else {

            $user_id = $this->validateAccesToken($request->access_token);

            $cart = ChaletBookingCart::where('device_cart_id',$request->device_cart_id)->orderBy('created_at', 'desc')->first();

            if (empty($cart)) {

                $message = "Cart not found";
                return response()->json([
                    'status' => "0",
                    'message' => $message,
                ], 200);

            }

            $days = getDiffInDays($cart->start_date_time, $cart->end_date_time);
            $subtotal = $cart->booking_price;
            $tax_amount = $cart->tax_charges;
            $service_charges =  $cart->service_charges;
            $total_amount =  $cart->total_amount;

            $o_data['subtotal'] = number_format($subtotal, 2, '.', '');
            $o_data['service_charges'] = number_format($service_charges, 2, '.', '');
            $o_data['tax_amount'] = number_format($tax_amount, 2, '.', '');
            $o_data['grand_total'] = number_format($total_amount, 2, '.', '');
            $o_data['coupon_applied'] = "0";
            $o_data['coupon_discount'] = "0";

            $status = "1";
            $message = "";

            if ($request->filled('coupon_code')) {

                $validator = Validator::make($request->all(), [
                    'coupon_code'  => [new ValidateCouponCode($user_id, $o_data['subtotal'])]
                ]);

                if ($validator->fails()) {
                    $status = "0";
                    $message = "Validation error occured";
                    $errors = $validator->messages();

                    return sendResponseV1($status, $message, $errors, $o_data);
                }

                $coupon = Coupons::where(['coupon_code' => $request->coupon_code, 'applied_to' => Coupons::AppliedToChalets])->first();

                if (!is_null($coupon)) {
                    $o_data = $this->applyCoupon($coupon, $o_data, $days);

                    $cart->total_amount = $o_data['grand_total'];
                    $cart->discount = $o_data['coupon_discount'] ?? 0;
                    $cart->coupon_code = $request->coupon_code ?? null;
                    $cart->coupon_id = $request->coupon_code ? (Coupons::where('coupon_code', $request->coupon_code)->first()->coupon_id ?? null) : null;
                    $cart->save();

                } else {
                    $status = "0";
                    $message = "Coupon code not found";
                    $o_data =  array();
                }
            }else{
                $o_data = $this->removeCoupon($cart);
            }

        }

        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data], 200);
    }


    private function applyCoupon($coupon, $o_data, $days)
    {
        if ($coupon->applied_to == Coupons::AppliedToChalets) {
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
        }

        return $o_data;
    }

    private function removeCoupon($cart)
    {

        $cart->total_amount = ($cart->total_amount + $cart->discount);
        $cart->discount = 0;
        $cart->coupon_code = null;
        $cart->coupon_id = null;
        $cart->save();

        $subtotal = $cart->booking_price;
        $tax_amount = $cart->tax_charges;
        $service_charges =  $cart->service_charges;

        $o_data['subtotal'] = number_format($subtotal, 2, '.', '');
        $o_data['service_charges'] = number_format($service_charges, 2, '.', '');
        $o_data['tax_amount'] = number_format($tax_amount, 2, '.', '');

        $o_data['coupon_discount'] = $cart->discount;
        $o_data['grand_total'] = $cart->total_amount;
        $o_data['coupon_applied'] = "0";

        return $o_data;
    }


    private function create_stripe_payment_intent($payment_token, $invoice_id, $amount_to_pay, $payment_by_wallet, $user_id, $tax_amount = 0)
    {
        $amount_to_pay = ceil($amount_to_pay);
        $user = User::where(['id' => $user_id])->get()->first();
        $response = array();
        $data['client_reference_id'] = $invoice_id;
        $data['product'] = "Live Market";
        $data['description'] = "Chalet Reservation";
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
                        'line1' => $address->address ?? $user->address,
                        'city' => $address->city_name ?? '',
                        'state' => $address->state_name ?? '',
                        'country' => $address->country_name ?? '',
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
                        'line1' => 'address',
                        'city' => 'dubai',
                        'state' => 'dubai',
                        'country' =>  'uae',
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
