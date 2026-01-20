<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\GymSubscriptionPackages;
use App\Models\GymSubscription;
use App\Models\SettingsModel;
use App\Models\UserAdress;
use App\Models\VendorModel;
use App\Models\TempGymSubscription;
use DB,Validator;

class GymSubscriptionController extends Controller
{
    //
    private function validateAccesToken($access_token){
        $user = User::where(['user_access_token'=>$access_token])->get();
          
        if($user->count() == 0){ 
           http_response_code(401);
                echo json_encode([
                      'status' => "0",
                      'message' => 'Session Expired Please login to continue',
                      'oData' => (object)[],
                      'errors' => (object)[]
                  ]);
                  exit;
  
        }else{
            $user=$user->first();
            if($user != null){ //$user->active == 1
              return $user->id;
            }else{
                http_response_code(401);
                echo json_encode([
                      'status' => "0",
                      'message' => 'Session Expired Please login to continue',
                      'oData' => (object)[],
                      'errors' => (object)[]
                  ]);
                  exit;
                return response()->json([
                      'status' => "0",
                      'message' => 'Session Expired Please login to continue',
                      'oData' => (object)[],
                      'errors' => (object)[]
                  ], 401);
                  exit;
            }
        }
      }
    private function getUserId($access_token){
        $user_id = 0;
        $user = User::where(['user_access_token' => $access_token])->where('user_access_token','!=','')->get();
        if($user->count()>0){
            $user_id = $user->first()->id;
        }
        return $user_id;
    }
public function get_gym_packages(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'store_id'     => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->getUserId($request->access_token);
            $list = GymSubscriptionPackages::select(['id','package_name','no_of_days','price','package_description','store_id','service_charge'])->where(['store_id'=>$request->store_id])->orderBy('id','asc')->get();
            if($list->count() > 0){
                $status = "1";
                $message = "data fetcehd successfully";
                $o_data['list'] = convert_all_elements_to_string($list->toArray());
            }else{
                $message = "no data to list";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function get_gym_package_details(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'package_id'   => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->getUserId($request->access_token);
            $list = GymSubscriptionPackages::select(['id','package_name','no_of_days','price','package_description','store_id','service_charge'])->where('id','=',$request->package_id)->get();
            if($list->count() > 0){
                $status = "1";
                $message = "data fetcehd successfully";
                $data = $list->first();
                $settings = SettingsModel::first();
                $tax_percentage = 0;
                if (isset($settings->tax_percentage)) {
                    $tax_percentage = $settings->tax_percentage;
                }
                $tip_amount = $request->tip_amount??0;
                $tax = ( ($data->service_charge) * $tax_percentage/100);
                $grand_total = $tax + $data->price + $data->service_charge + $tip_amount;
                $data->tax = $tax;
                    $data->tip_amount = $tip_amount;
                $data->grand_total = $grand_total;
                $data->currency_code = config('global.default_currency_code');
                $o_data = convert_all_elements_to_string($data->toArray());
            }else{
                $message = "no data to list";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function gym_details(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            
            'seller_user_id'=>'required'
        ]);
  
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        }else{
            $user_id = $this->getUserId($request->access_token);
            $seller_id = $request->seller_user_id;
            $show_caher_tip_section = "0";
            
            $seller = VendorModel::with(['user_location','activityType'=>function($q){
                 $q->select('id','name');
            }])
            ->where(['id'=>$seller_id])->select('id','user_image','name','email','phone','dial_code','about_me','rating','rated_users','banner_image','user_type_id','activity_type_id','hide_profile')->get();
            if($seller->count() > 0){
                $seller = $seller->first();
                $store_id=$seller->id;
                if($store_id){
                    $casher = User::where(['parent_user_id'=>$store_id,'is_default_cashier'=>1])->get();
                    if($casher->count() > 0){
                        $show_caher_tip_section = "1";
                    }
                }
                $o_data['seller_data'] = $seller->toArray();
                $o_data['seller_data']['about_me'] = (string)$o_data['seller_data']['about_me'];

                $list = GymSubscriptionPackages::select(['id','package_name','no_of_days','price','package_description','store_id','service_charge'])->where(['store_id'=>$seller_id])->orderBy('id','asc')->get();
                if($list->count() > 0){
                    $o_data['packages_list'] = convert_all_elements_to_string($list->toArray());
                }else{
                    $o_data['packages_list'] = [];
                }
                $o_data['currency_code'] = config('global.default_currency_code');
                $o_data['show_casher_tip_section'] = (string)$show_caher_tip_section;
                $status = "1";
            }else{
                $message = "Invalid seller";
            }
            
        }

        $o_data = convert_all_elements_to_string($o_data);

        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    } 
    public function init_gym_strip_payment(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'package_id' => 'required',
            //'address_id'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = GymSubscriptionPackages::where(['id'=>$request->package_id])->get();
            
            if($order->count() > 0){
                $order = $order->first();
                $user = User::with(['state','city','country'])->where(['id' => $user_id])->get()->first();
                
                //$amount_to_pay = $order->price;
                $settings = SettingsModel::first();
                $tax_percentage = 0;
                if (isset($settings->tax_percentage)) {
                    $tax_percentage = $settings->tax_percentage;
                }
                $tip_amount = $request->tip_amount??0;
                $tax = ( ($order->service_charge) * $tax_percentage/100);
                $amount_to_pay  = $tax + $order->price +  $order->service_charge + $tip_amount;
                $grand_total = $amount_to_pay;
                $invoice_id = (string)config('global.order_prefix')."GYM-".$user_id . time();
                $address = UserAdress::get_address_details($request->address_id??0);
                if($address == null){
                    $address = UserAdress::get_user_default_address($user_id);
                }
                    
                     $url      = "https://secure.paytabs.sa/payment/request";
                     $post     = array(
                             "profile_id"=>(string)config('global.paytab_profile_id'), 
                             "tran_type"=>"auth",
                             "tran_class"=>"ecom",
                             "cart_id"=> $invoice_id,
                             "cart_description"=>"live market service request",
                             "cart_currency"=>config('global.default_currency_code'),
                             "cart_amount"=> (string) number_format($grand_total, 2, '.', ''),
                             "callback"=>asset('paytabs/payment'),
                             "return"=>asset('paytabs/payment')
                         );
        
                     $header   = array("authorization:".config('global.paytab_auth_key')."","content-type:application/json");
        
                     $postdata = json_encode($post);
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
                     $o_data['ref_id'] = $invoice_id;
                     
                $status = "1";
                $message = "Reference generated";
                
                //$o_data['invoice_id'] = $request->invoice_id;
                
            }else{
                $message = "invalid request";
            }
            //PaymentReport

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    public function init_gym_strip_payment_old(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'package_id' => 'required',
            //'address_id'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = GymSubscriptionPackages::where(['id'=>$request->package_id])->get();
            
            if($order->count() > 0){
                $order = $order->first();
                //$amount_to_pay = $order->price;
                $settings = SettingsModel::first();
                $tax_percentage = 0;
                if (isset($settings->tax_percentage)) {
                    $tax_percentage = $settings->tax_percentage;
                }
                $tax = ( ($order->price+$order->service_charge) * $tax_percentage/100);
                $amount_to_pay  = $tax + $order->price +  $order->service_charge;
                $response = array();
                $user=User::find($user_id);
                $data['client_reference_id'] = $user_id.time();
                $data['product'] = "Live Market";
                $data['description'] = "Product Purchase";
                $data['quantity'] = 1;
                $data['image'] = asset('/web_assets/images/logo-talents.png');
                $data['success_url'] = url('/') . '/payment_response/?sessio_id={CHECKOUT_SESSION_ID}&token=' . $order->id.$user_id;
                $data['cancel_url'] = url('/') . '/payment_cancel?sessio_id={CHECKOUT_SESSION_ID}&token={$order->id.$user_id}';
                $data['amount'] = $amount_to_pay * 100;
                $data['email'] = $user->email ?? 'livemarketuser@gmail.com';
                $address = UserAdress::get_address_details($request->address_id);
        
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
                                'city' => $address->city_name??'',
                                'state' => $address->state_name??'',
                                'country' => $address->country_name??'',
                            ],
                        ],
                    ]);
                }else{
                    $checkout_session = \Stripe\PaymentIntent::create([
                        'amount' => $amount_to_pay * 100,
                        'currency' => 'SAR',
                        'description' => "product purchase",
                        'shipping' => [
                            'name' => 'livemarket gym',
                            'address' => [
                                'line1' => 'livemakrket',
                                'city' => 'dubai',
                                'state' => 'dubai',
                                'country' => 'uae',
                            ],
                        ],
                    ]);
                }
        
                $data['session_id'] = $checkout_session->id;
                $ref = $checkout_session->id;
                
        
                $payment_ref = $checkout_session->client_secret;

                
                $status = "1";
                $message = "Reference generated";
                $o_data['ref_id'] = $payment_ref;
                //$o_data['invoice_id'] = $request->invoice_id;
                
            }else{
                $message = "invalid request";
            }
            //PaymentReport

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    
    public function init_gym_strip_payment_o_tab(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'full_name' => 'required',
            'age' => 'required',
            'gender' => 'required',
            'dial_code'=>' required',
            'phone'=>'required',
            'email'=>'required',
            'package_id'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = GymSubscriptionPackages::where(['id'=>$request->package_id])->get();
            
            if($order->count() > 0){
                $order = $order->first();
                $store_id = $order->store_id??0;
                $store = User::find($store_id);
                if($store->hide_profile == 1){
                    $status = "0";
                    $message = "This Gym is not taking any booking now";
                    //$errors = $validator->messages();
        
                    return response()->json(['status' => (string)$status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
                }
                $casher_user_id=0;
                if($store_id){
                    $casher = User::where(['parent_user_id'=>$store_id,'is_default_cashier'=>1])->get();
                    if($casher->count() > 0){
                        $casher_user_id = $casher->first()->id;
                    }
                }
                $user = User::with(['state','city','country'])->where(['id' => $user_id])->get()->first();
                
                //$amount_to_pay = $order->price;
                $settings = SettingsModel::first();
                $tax_percentage = 0;
                if (isset($settings->tax_percentage)) {
                    $tax_percentage = $settings->tax_percentage;
                }
                $tip_amount = $request->tip_amount??0;
                $tax = ( ($order->service_charge) * $tax_percentage/100);
                $amount_to_pay  = $tax + $order->price +  $order->service_charge + $tip_amount;
                $grand_total = $amount_to_pay;
                $invoice_id = (string)config('global.order_prefix')."GYM-".$user_id . time();
                $address = UserAdress::get_address_details($request->address_id??0);
                if($address == null){
                    $address = UserAdress::get_user_default_address($user_id);
                }
                
                $proceed_next = TRUE;
                if($request->payment_type == PAYMENT_TYPE_WALLET){
                    $user_data = User::find($user_id);
                    if($grand_total > $user_data->wallet_amount){
                        $proceed_next = FALSE;
                        $message = "You dont have enough amount in your wallet for direct purchase";
                        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
                    }
                }
                
                
                    
                    //  $url      = "https://secure.paytabs.sa/payment/request";
                    //  $post     = array(
                    //          "profile_id"=>(string)config('global.paytab_profile_id'), 
                    //          "tran_type"=>"auth",
                    //          "tran_class"=>"ecom",
                    //          "cart_id"=> $invoice_id,
                    //          "cart_description"=>"live market service request",
                    //          "cart_currency"=>config('global.default_currency_code'),
                    //          "cart_amount"=> (string) number_format($grand_total, 2, '.', ''),
                    //          "callback"=>asset('paytabs/payment'),
                    //          "return"=>asset('paytabs/payment')
                    //      );
        
                    //  $header   = array("authorization:".config('global.paytab_auth_key')."","content-type:application/json");
                     $post     = array(
                                 'amount'=>$grand_total,
                                 'currency'=>'SAR',
                                 'customer_initiated'=>true,
                                 'threeDSecure'=>true,
                                 'save_card'=>false,
                                 'description'=>"Deligate service Request",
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
                                            'url'=>(string)url('/o_tab_gym_post')
                                        ],
                                    'redirect'=>['url'=>(string)url('/o_tab_gym_success')]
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
                                return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
                            }
                         }
                         
                     $o_data['o_tab_transaction'] = $ret;
                     $postdata = json_encode($post);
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
                     $o_data['temp_order_id'] =  '';
                     if($proceed_next == TRUE){
                        DB::beginTransaction();
                        try{
                            $user = User::find($user_id);
    
    
                            $subscription = new TempGymSubscription();
                            $subscription->full_name = $request->full_name;
                            $subscription->age = $request->age;
                            $subscription->gender = $request->gender;
                            $subscription->dial_code = $request->dial_code;
                            $subscription->phone = $request->phone;
                            $subscription->email = $request->email;
                            $subscription->user_id = $user_id;
                            $subscription->store_id = $order->store_id;
                            $subscription->package_id = $request->package_id;
                            $subscription->subscription_title = $order->package_name;
                            $subscription->subscription_no_of_days = $order->no_of_days;
                            $subscription->payment_type = $request->payment_type;
                            $subscription->tip_amount = $tip_amount;
                            $subscription->casher_user_id = $casher_user_id;
                            //$subscription->transaction_ref = $request->transaction_ref;
    
                            $exist_end_date = gmdate('Y-m-d');
                            if($user->gym_end_date != ''){
                               // $exist_end_date = $user->gym_end_date;
                            }
                            $new_end_date = gmdate('Y-m-d', strtotime($exist_end_date. ' + '.$order->no_of_days.' days'));
    
                            $subscription->subscription_end_date = $new_end_date;
                            $subscription->sub_total = $order->price;
                            $subscription->tax = $tax;
                            $subscription->grand_total = $grand_total;
                            $subscription->service_charge = $order->service_charge;
                            $subscription->subscription_invoice_id = $invoice_id;
                            $subscription->created_at = gmdate('Y-m-d H:i:s');
                            $subscription->o_tab_auth_id = $auth_id;
                            $subscription->save();
                            
                            
                            
    
                            DB::commit();
                            $status = "1";
                            $message = "Procced payment";
                            
                            $o_data['temp_order_id'] = (string)$subscription->id;
                            
                        }catch (\Exception $e) {
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }
                     
                     $o_data['payment_ref'] = $invoice_id;
                     $o_data['invoice_id'] = $invoice_id;
                     $o_data['marchent_country_code'] = "SA";
                     $o_data['ref_id'] = $invoice_id;
                     
                $status = "1";
                //$message = "Reference generated";
                
                //$o_data['invoice_id'] = $request->invoice_id;
                
            }else{
                $message = "invalid request";
            }
            //PaymentReport

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    public function place_gym_subscription_otab(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'temp_order_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);

            $list = TempGymSubscription::where('id','=',$request->temp_order_id)->get();
            if($list->count() > 0){
                    $list = $list->first();
                    DB::beginTransaction();
                    try{
                        $user = User::find($user_id);


                        $subscription = new GymSubscription();
                        $subscription->full_name = $list->full_name;
                        $subscription->age = $list->age;
                        $subscription->gender = $list->gender;
                        $subscription->dial_code = $list->dial_code;
                        $subscription->phone = $list->phone;
                        $subscription->email = $list->email;
                        $subscription->user_id = $list->user_id;
                        $subscription->store_id = $list->store_id;
                        $subscription->package_id = $list->package_id;
                        $subscription->subscription_title = $list->subscription_title;
                        $subscription->subscription_no_of_days = $list->subscription_no_of_days;
                        $subscription->payment_type = $list->payment_type;
                        $subscription->transaction_ref = $request->transaction_ref;
                        $subscription->subscription_end_date = $list->subscription_end_date;
                        $subscription->sub_total = $list->sub_total;
                        $subscription->tax = $list->tax;
                        $subscription->grand_total = $list->grand_total;
                        $subscription->service_charge = $list->service_charge;
                        $subscription->subscription_invoice_id = $list->subscription_invoice_id;
                        $subscription->created_at = gmdate('Y-m-d H:i:s');
                        $subscription->o_tab_auth_id = $list->o_tab_auth_id;
                        $subscription->tip_amount = $list->tip_amount??0;
                        $subscription->casher_user_id = $list->casher_user_id;
                        $subscription->save();

                        $user = User::find($user_id);
                        $user->gym_end_date = $list->subscription_end_date;
                        $user->active_gym_package_id = $list->package_id;
                        $user->save();

                        if($request->payment_type == PAYMENT_TYPE_WALLET){
                            $grand_total= $list->grand_total;
                            $user = User::find($user_id);
                            $user->wallet_amount = $user->wallet_amount - $grand_total;
                            if ($user->save()) {
                                $data = [
                                    'user_id' => $user_id,
                                    'wallet_amount' => $grand_total,
                                    'pay_type' => 'debited',
                                    'pay_method' => PAYMENT_TYPE_WALLET,
                                    'description' => 'Gym Subscription Payment Via Wallet for invoice #'.$subscription->subscription_invoice_id,
                                ];
                                wallet_history($data);
                            }
                        }
                        
                        $item=TempGymSubscription::find($list->id);
                        $item->temp_status =1;
                        $item->save();
                        

                        DB::commit();
                        $status = "1";
                        $message = "Request Placed successfully";
                        if (config('global.server_mode') == 'local') {
                            \Artisan::call('gym_subscription:seller ' . $subscription->id);
                            \Artisan::call('gym_subscription:user ' . $subscription->id);
                        } else { 
                            exec("php " . base_path() . "/artisan gym_subscription:seller " . $subscription->id . " > /dev/null 2>&1 & ");
                            exec("php " . base_path() . "/artisan gym_subscription:user " . $subscription->id . " > /dev/null 2>&1 & ");
                        }
                        exec("php ".base_path()."/artisan refund:gym ".$subscription->id." > /dev/null 2>&1 & ");  
                        $item = GymSubscription::where(['id'=>$subscription->id])->get()->first()->toArray();
                        $o_data = convert_all_elements_to_string($item);
                    }catch (\Exception $e) {
                        DB::rollback();
                        $message = "Transaction Faild: ".$e->getMessage();
                    }
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function place_gym_subscription(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'full_name' => 'required',
            'age' => 'required',
            'gender' => 'required',
            'dial_code'=>' required',
            'phone'=>'required',
            'email'=>'required',
            'package_id'=>'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);

            $list = GymSubscriptionPackages::select(['id','package_name','no_of_days','price','package_description','store_id','service_charge'])->where('id','=',$request->package_id)->get();
            if($list->count() > 0){
                $data = $list->first();
                $settings = SettingsModel::first();
                $tax_percentage = 0;
                if (isset($settings->tax_percentage)) {
                    $tax_percentage = $settings->tax_percentage;
                }
                $tax = ( ($data->price + $data->service_charge) * $tax_percentage/100);
                $grand_total = $tax + $data->price + $data->service_charge;
                $proceed_next = TRUE;
                if($request->payment_type == PAYMENT_TYPE_WALLET){
                    $user_data = User::find($user_id);
                    if($grand_total > $user_data->wallet_amount){
                        $proceed_next = FALSE;
                        $message = "You dont have enough amount in your wallet for direct purchase";
                    }
                }
                
                if($proceed_next == TRUE){
                    DB::beginTransaction();
                    try{
                        $user = User::find($user_id);


                        $subscription = new GymSubscription();
                        $subscription->full_name = $request->full_name;
                        $subscription->age = $request->age;
                        $subscription->gender = $request->gender;
                        $subscription->dial_code = $request->dial_code;
                        $subscription->phone = $request->phone;
                        $subscription->email = $request->email;
                        $subscription->user_id = $user_id;
                        $subscription->store_id = $data->store_id;
                        $subscription->package_id = $request->package_id;
                        $subscription->subscription_title = $data->package_name;
                        $subscription->subscription_no_of_days = $data->no_of_days;
                        $subscription->payment_type = $request->payment_type;
                        $subscription->transaction_ref = $request->transaction_ref;

                        $exist_end_date = gmdate('Y-m-d');
                        if($user->gym_end_date != ''){
                            $exist_end_date = $user->gym_end_date;
                        }
                        $new_end_date = gmdate('Y-m-d', strtotime($exist_end_date. ' + '.$data->no_of_days.' days'));

                        $subscription->subscription_end_date = $new_end_date;
                        $subscription->sub_total = $data->price;
                        $subscription->tax = $tax;
                        $subscription->grand_total = $grand_total;
                        $subscription->service_charge = $data->service_charge;
                        $subscription->subscription_invoice_id = $request->invoice_id??config('global.order_prefix')."GYM-".$user_id . time();
                        $subscription->created_at = gmdate('Y-m-d H:i:s');
                        $subscription->save();

                        $user = User::find($user_id);
                        $user->gym_end_date = $new_end_date;
                        $user->active_gym_package_id = $request->package_id;
                        $user->save();

                        if($request->payment_type == PAYMENT_TYPE_WALLET){
                            $user = User::find($user_id);
                            $user->wallet_amount = $user->wallet_amount - $grand_total;
                            if ($user->save()) {
                                $data = [
                                    'user_id' => $user_id,
                                    'wallet_amount' => $grand_total,
                                    'pay_type' => 'debited',
                                    'pay_method' => PAYMENT_TYPE_WALLET,
                                    'description' => 'Gym Subscription Payment Via Wallet for invoice #'.$subscription->subscription_invoice_id,
                                ];
                                wallet_history($data);
                            }
                        }
                        

                        DB::commit();
                        $status = "1";
                        $message = "Request Placed successfully";
                        if (config('global.server_mode') == 'local') {
                            \Artisan::call('gym_subscription:seller ' . $subscription->id);
                            \Artisan::call('gym_subscription:user ' . $subscription->id);
                        } else { 
                            exec("php " . base_path() . "/artisan gym_subscription:seller " . $subscription->id . " > /dev/null 2>&1 & ");
                            exec("php " . base_path() . "/artisan gym_subscription:user " . $subscription->id . " > /dev/null 2>&1 & ");
                        }
                        exec("php ".base_path()."/artisan refund:gym ".$subscription->id." > /dev/null 2>&1 & ");  
                        $item = GymSubscription::where(['id'=>$subscription->id])->get()->first()->toArray();
                        $o_data = convert_all_elements_to_string($item);
                    }catch (\Exception $e) {
                        DB::rollback();
                        $message = "Transaction Faild: ".$e->getMessage();
                    }
                }
            }else{
                $message = "invalid package selected";
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function my_subscriptions(REQUEST $request)
    {
        $status = "1";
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
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $limit = $request->limit??20;
            $page = $request->page??1;
            $offset = ($page-1) * $limit;
            $order_list = GymSubscription::with(['store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone']);
            }])->where('user_id', $user_id)->orderBy('gym_subscriptions.id', 'desc')->skip($offset)->take($limit)->get();
            
            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = gym_status($val->subscription_status);
                if($request->timezone){
                    $order_list[$key]->booking_date = get_date_in_timezone($val->created_at,'Y-m-d H:i:s',$request->timezone??'Asia/Dubai');
                }else{
                    $order_list[$key]->booking_date = $val->created_at;
                }
                
                
            }
            
            $o_data['list'] = convert_all_elements_to_string($order_list);
            $o_data['currency_code'] = config('global.default_currency_code');
            $o_data['pagination']['limit'] =(string)$limit;
            $o_data['pagination']['page'] =(string)$page;
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function my_subscription_details(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'subscription_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = GymSubscription::with(['store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone']);
            },'store.location_data'])->where('user_id', $user_id)->where(['id'=>$request->subscription_id])->orderBy('gym_subscriptions.id', 'desc')->first();

            if ($order) {
                //$order->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($order->created_at))) . $order->order_id;
                $order->status_text = gym_status($order->subscription_status);
                $order->payment_type = get_payment_text($order->payment_type);
                if($request->timezone){
                    $order->booking_date = get_date_in_timezone($order->created_at,'Y-m-d H:i:s',$request->timezone);
                    if($order->completed_on){
                        $order->completed_on = get_date_in_timezone($order->completed_on,'Y-m-d H:i:s',$request->timezone);
                    }
                }
                $order->currency_code = config('global.default_currency_code');
                $o_data = convert_all_elements_to_string($order->toArray());
                $status = "1";
            }else{
                $message = "Invalid Request";
            }
            
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function my_received_subscriptions(REQUEST $request)
    {
        $status = "1";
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
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $limit = $request->limit??20;
            $page = $request->page??1;
            $offset = ($page-1) * $limit;
            $order_status = $request->status;
            $order_list = GymSubscription::with(['store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone','firebase_user_key','user_device_token']);
            },'user'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone','firebase_user_key','user_device_token']);
            }])->where('gym_subscriptions.store_id', $user_id);

            if($request->order_status  != ''){
                if(is_numeric($request->order_status)){
                    $order_list = $order_list->where(['gym_subscriptions.subscription_status'=>$request->order_status]);
                }else{
                    $status_list = explode(",",$request->order_status);
                    $order_list = $order_list->whereIn('gym_subscriptions.subscription_status',$status_list);
                }
            }
            $order_list = $order_list->orderBy('gym_subscriptions.id', 'desc')->skip($offset)->take($limit)->get();
            
            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = gym_status($val->subscription_status);
                if($request->timezone){
                    $order_list[$key]->booking_date = get_date_in_timezone($val->created_at,'Y-m-d H:i:s',$request->timezone);
                }else{
                    $order_list[$key]->booking_date = $val->created_at;
                }
                
                
            }
            
            $o_data['list'] = convert_all_elements_to_string($order_list);
            $o_data['currency_code'] = config('global.default_currency_code');
            $o_data['pagination']['limit'] =(string)$limit;
            $o_data['pagination']['page'] =(string)$page;
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function my_received_subscription_details(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'subscription_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = GymSubscription::with(['store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone','firebase_user_key','user_device_token']);
            },'store.location_data','user'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone','firebase_user_key','user_device_token']);
            }])->where('store_id', $user_id)->where(['id'=>$request->subscription_id])->orderBy('gym_subscriptions.id', 'desc')->first();

            if ($order) {
                //$order->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($order->created_at))) . $order->order_id;
                $order->status_text = gym_status($order->subscription_status);
                $order->payment_type_text = get_payment_text($order->payment_type);
                
                if($request->timezone){
                    $order->booking_date = get_date_in_timezone($order->created_at,'Y-m-d H:i:s',$request->timezone);
                    if($order->completed_on){
                        $order->completed_on = get_date_in_timezone($order->completed_on,'Y-m-d H:i:s',$request->timezone);
                    }
                }
                $order->currency_code = config('global.default_currency_code');
                $o_data = convert_all_elements_to_string($order->toArray());
                $status = "1";
            }else{
                $message = "Invalid Request";
            }
            
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function accept_gym_subscription(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'subscription_id' => 'required',
            // 'subscription_no'=>'required',
            // 'accept_note'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = GymSubscription::where('id', $request->subscription_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->subscription_status == config('global.gym_status_pending')){
                        DB::beginTransaction();
                        try{
                            
                            $item = GymSubscription::find($order->id);
                            $item->subscription_status = config("global.gym_status_completed");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->subscription_number = $request->subscription_no;
                            $item->note = $request->accept_note;
                            $item->save();
                            
                            // if($request->payment_type == PAYMENT_TYPE_CARD){
                            //     $paytab_input = array(
                            //         "profile_id"=>(string)config('global.paytab_profile_id')  ,
                            //         "tran_type"=> "capture",
                            //         "tran_class"=> "ecom",
                            //         "cart_id"=>$order->subscription_invoice_id,
                            //         "cart_currency"=> (string)config('global.default_currency_code'),
                            //         "cart_amount"=>$order->grand_total,
                            //         "cart_description"=> 'Order complete for '.$order->subscription_invoice_id,
                            //         "tran_ref"=>$order->transaction_ref
                            //     );
                            //     $resp = paytab_init($paytab_input);
                            // }
                            
                            DB::commit();
                            $status = "1";
                            $message = "Subscription Accepted Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('gym_subscription:seller ' . $request->subscription_id);
                                \Artisan::call('gym_subscription:user ' . $request->subscription_id);
                            } else { 
                                exec("php " . base_path() . "/artisan gym_subscription:seller " . $request->subscription_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan gym_subscription:user " . $request->subscription_id . " > /dev/null 2>&1 & ");
                            }
                            exec("php " . base_path() . "/artisan create_charge:gym " . $request->subscription_id . " > /dev/null 2>&1 & ");
                            
                            exec("php ".base_path()."/artisan distribut_casher_paymet_gym:profit ".$request->subscription_id." > /dev/null 2>&1 & ");
                            exec("php ".base_path()."/artisan invite_payment:distribute ".$request->subscription_id." gym > /dev/null 2>&1 & ");
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "Request Already Accepted";
                    }

                }else{
                    $message = "Sorry its not your subscription";
                }
            } else {
                $status = "0";
                $message = "No subscription found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function reject_subscription_request(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'subscription_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = GymSubscription::where('id', $request->subscription_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->subscription_status == config('global.gym_status_pending')){
                        DB::beginTransaction();
                        try{
                            
                            $item = GymSubscription::find($order->id);
                            $item->subscription_status = config("global.gym_status_rejected");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            DB::commit();
                            $status = "1";
                            $message = "Subscription Rejected Successfully";
                            exec("php ".base_path()."/artisan refund:gym ".$request->subscription_id." > /dev/null 2>&1 & "); 
                            // if (config('global.server_mode') == 'local') {
                            //     \Artisan::call('gym_subscription:seller ' . $request->subscription_id);
                            //     \Artisan::call('gym_subscription:user ' . $request->subscription_id);
                            // } else { 
                            //     exec("php " . base_path() . "/artisan gym_subscription:seller " . $request->subscription_id . " > /dev/null 2>&1 & ");
                            //     exec("php " . base_path() . "/artisan gym_subscription:user " . $request->subscription_id . " > /dev/null 2>&1 & ");
                            // }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant reject this subscription now";
                    }

                }else{
                    $message = "Sorry its not your subscription";
                }
            } else {
                $status = "0";
                $message = "No subscription found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function rate_subscription(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'subscription_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = GymSubscription::where('id', $request->subscription_id)->get();
            
            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->user_id == $user_id ){
                        $rating = $request->rating;
                        $review = $request->review;

                        $item = GymSubscription::find($request->subscription_id);
                        $item->rating = $rating;
                        $item->review = $review;
                        $item->is_rated = 1;
                        $item->updated_at = gmdate('Y-m-d H:i:s');
                        $item->save();

                        //find avg
                        $avg_select = GymSubscription::where(['store_id'=>$item->store_id])->where('is_rated','=',1)->avg('rating');
                        $count_select = GymSubscription::where(['store_id'=>$item->store_id])->where('is_rated','=',1)->count('id');
                        $vendor = User::find($item->store_id);
                        $vendor->rating = $avg_select;
                        $vendor->rated_users = $count_select;
                        $vendor->save();
                        $status =  "1";
                        $message = "You have successfully rated this gym";
                        
                        exec("php " . base_path() . "/artisan bad_word:gym_review " . $request->subscription_id . " > /dev/null 2>&1 & ");
                    

                }else{
                    $message = "Sorry its not your subscription";
                }
            } else {
                $status = "0";
                $message = "No subscription found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
}
