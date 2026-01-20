<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Kreait\Firebase\Contract\Database;
use Validator,DB;
use App\Models\DeligateServices;
use App\Models\User;
use App\Models\UserDeligateServices;
use App\Models\UserDeligateServiceImages;
use App\Models\SettingsModel;
use App\Models\DeligateModel;
use App\Models\DriverAllotedOrders;
use App\Models\OrderModel;
use App\Models\UserAdress;
use App\Models\UserVehicle;
use App\Models\TempUserDeligateRequests;

class DeligateServicesController extends Controller
{
    //
    public function __construct(Database $database)
    {
        $this->database = $database;
    }
    private function getUserId($access_token){
        $user_id = 0;
        $user = User::where(['user_access_token' => $access_token])->where('user_access_token','!=','')->get();
        if($user->count()>0){
            $user_id = $user->first()->id;
        }
        return $user_id;
    }
    private function validateAccesToken($access_token)
    {

        $user = User::where(['user_access_token' => $access_token])->get();

        if ($user->count() == 0) {
            http_response_code(401);
            echo json_encode([
                'status' => "0",
                'message' => 'Session Expired Please login to continue',
                'oData' => (object)[],
                'errors' => (object) [],
            ]);
            exit;

        } else {
            $user = $user->first();
            if ($user !=null) {//$user->active == 1
                return $user->id;
            } else {
                http_response_code(401);
                echo json_encode([
                    'status' => "0",
                    'message' => 'Session Expired Please login to continue',
                    'oData' => (object)[],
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
    public function get_deligate_services(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        
            $user_id = $this->getUserId($request->access_token);
            $user = User::where(['id' => $user_id])->get()->first();
            $list = DeligateServices::where(['service_status'=>1])->orderBy('id','desc')->get();
            if($list->count() > 0){
                $status = "1";
                $message = "data fetched successfully";
                $o_data['list'] = convert_all_elements_to_string($list->toArray());
                if($user)
                 $o_data['wallet_balance'] = (string)$user->wallet_amount??0;
            }else{
                $message = "no data to list";
            }
        

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function get_deligate_payment_data(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'pickup_lattitude' => 'required',
            'pickup_longitude' => 'required',
            'dropoff_lattitude' => 'required',
            'dropoff_longitude' => 'required',
            'deligate_service_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user = User::where(['id' => $user_id])->get()->first();
            $settings = SettingsModel::orderBy('id','desc')->get()->first();
            $amount = $settings->deligate_admin_service_charge + $settings->deligate_service_driver_service_charge;
            $invoice_id = (string)config('global.order_prefix').'DS-' . time();
            $tax_percentage = 0;
            if (isset($settings->tax_percentage)) {
                $tax_percentage = $settings->tax_percentage;
            }
            if(in_array($request->deligate_service_id,[3,4])){
                $shipping = DeligateModel::find(1);
            }else{
                $shipping = DeligateModel::find(5);
            }
            $shipping_charge_per_km = $shipping->shipping_charge??1;
            
            $distance = GetDrivingDistance($request->dropoff_lattitude,$request->pickup_lattitude,$request->dropoff_longitude,$request->pickup_longitude);
            //$delivery_charge = $shipping_charge_per_km * ($distance['km']/1000);
            
            $km_d = ($distance['km']/1000);
            if($km_d  < DELIVERY_MIN_DISTANCE){
                $delivery_charge = DELIVERY_MIN_DISTANCE_CHARGE;
            }else{
                $balance_km = $km_d - DELIVERY_MIN_DISTANCE;
                $delivery_charge = DELIVERY_MIN_DISTANCE_CHARGE + ( $shipping_charge_per_km * $balance_km);
            }
            
            
            $settings = SettingsModel::first();
            
            $service_charge = $amount;
            $tax =  ($service_charge ) * ($tax_percentage/100);
            
            $grand_total = $service_charge + $tax + $delivery_charge;
            $status= "1";
            $message = "success";
            $o_data = [
                'amount'        => (string)$service_charge,
                'tax'        => (string)$tax,
                'grand_total'        => (string)$grand_total,
                'wallet_balance'=>(string)$user->wallet_amount??0,
                'delivery_charge'=>(string)$delivery_charge,
                'cuurency_code'=>(string)config('global.default_currency_code'),
                'total_km'=>(string)($distance['km']/1000),
                'km_charge'=>(string)$shipping_charge_per_km
            ];
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function deligate_payment_init(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'pickup_lattitude' => 'required',
            'pickup_longitude' => 'required',
            'dropoff_lattitude' => 'required',
            'dropoff_longitude' => 'required',
            'deligate_service_id' => 'required',
            'payment_type'=>'required',
            'files.*'    => function ($attribute, $value, $fail) {
                $is_image = Validator::make(
                    ['upload' => $value],
                    ['upload' => 'image']
                )->passes();
    
                
    
                if (!$is_image) {
                    $fail(':attribute must be image');
                }
    
                
    
                if ($is_image) {
                    $validator = Validator::make(
                        ['image' => $value],
                        ['image' => "max:10024"]
                    );
                    if ($validator->fails()) {
                        $fail(":attribute must be one megabyte or less.");
                    }
                }
            }
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $check_pendings = UserDeligateServices::where(['user_id'=>$user_id])->whereNotIn('service_status',[config('global.deligate_status_delivered'),config('global.deligate_status_cancelled'),config('global.deligate_status_rejected'),config('global.deligate_status_auto_rejected')])->get();
            
            if($check_pendings->count() >= 2){
                $status = "0";
                $message = __("messages.complete_exisiting_requests");
            }else{
                $user = User::where(['id' => $user_id])->get()->first();
                $settings = SettingsModel::orderBy('id','desc')->get()->first();
                $amount = $settings->deligate_admin_service_charge + $settings->deligate_service_driver_service_charge;
                $admin_amount = $settings->deligate_admin_service_charge;
                $store_amount = $settings->deligate_service_driver_service_charge;
                $invoice_id = (string)config('global.order_prefix').'DS-' . time();
                $tax_percentage = 0;
                if (isset($settings->tax_percentage)) {
                    $tax_percentage = $settings->tax_percentage;
                }
                if(in_array($request->deligate_service_id,[3,4])){
                    $shipping = DeligateModel::find(1);
                }else{
                    $shipping = DeligateModel::find(5);
                }
                $shipping_charge_per_km = $shipping->shipping_charge??1;
                
                $distance = GetDrivingDistance($request->dropoff_lattitude,$request->pickup_lattitude,$request->dropoff_longitude,$request->pickup_longitude);
                
                //$delivery_charge = $shipping_charge_per_km * ($distance['km']/1000);
                $km_d = ($distance['km']/1000);
                if($km_d  < DELIVERY_MIN_DISTANCE){
                    $delivery_charge = DELIVERY_MIN_DISTANCE_CHARGE;
                }else{
                    $balance_km = $km_d - DELIVERY_MIN_DISTANCE;
                    $delivery_charge = DELIVERY_MIN_DISTANCE_CHARGE + ( $shipping_charge_per_km * $balance_km);
                }
                
                $service_charge = $amount;
                $tax =  ($delivery_charge) * ($tax_percentage/100);
                $grand_total = $service_charge + $tax + $delivery_charge;
                if ($grand_total > 0) {
                    $payment_by_wallet = 0;
                    $user = User::with(['state','city','country'])->where(['id' => $user_id])->get()->first();
                    if($request->payment_type == PAYMENT_TYPE_WALLET){
                        if($user->wallet_amount < $grand_total){
                            $message ="You dont have enough balance in your wallet";
                            return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
                        }
                        $payment_by_wallet = $grand_total;
                    }
                        
                        $address = UserAdress::get_user_default_address($user_id);
                        
                        //  $url      = "https://secure.paytabs.sa/payment/request";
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
                        //'{"amount":1,"currency":"SAR","customer_initiated":true,"threeDSecure":true,"save_card":false,"description":"Test Description","metadata":{"udf1":"Metadata 1"},"reference":{"transaction":"txn_01","order":"ord_01"},"receipt":{"email":true,"sms":true},"customer":{"first_name":"test","middle_name":"test","last_name":"test","email":"test@test.com","phone":{"country_code":965,"number":51234567}},"merchant":{"id":"36815999"},
                        //"source":{"id":"src_all"},"post":{"url":"http://your_website.com/post_url"},"redirect":{"url":"http://your_website.com/redirect_url"}}'
                         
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
                        $o_data['mode_of_delivery'] = $shipping->id??1;
                        
                        
                        $status = "1";
        
        
                }
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    
    public function place_deligate_service_request(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'deligate_service_id' => 'required',
            'pickup_location' => 'required',
            'pickup_lattitude' => 'required',
            'pickup_longitude' => 'required',
            'dropoff_location' => 'required',
            'dropoff_lattitude' => 'required',
            'dropoff_longitude' => 'required',
            'service_description' => 'required',
            //'mode_of_delivery' => 'required',
            'files.*'    => function ($attribute, $value, $fail) {
                $is_image = Validator::make(
                    ['upload' => $value],
                    ['upload' => 'image']
                )->passes();
    
                
    
                if (!$is_image) {
                    $fail(':attribute must be image');
                }
    
                
    
                if ($is_image) {
                    $validator = Validator::make(
                        ['image' => $value],
                        ['image' => "max:10024"]
                    );
                    if ($validator->fails()) {
                        $fail(":attribute must be one megabyte or less.");
                    }
                }
            }
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $check_pendings = UserDeligateServices::where(['user_id'=>$user_id])->whereNotIn('service_status',[config('global.deligate_status_delivered'),config('global.deligate_status_cancelled'),config('global.deligate_status_rejected'),config('global.deligate_status_auto_rejected')])->get();
            
            if($check_pendings->count() >= 2){
                $status = "0";
                $message = __('messages.complete_exisiting_requests');
            }else{
                $user = User::where(['id' => $user_id])->get()->first();
                $settings = SettingsModel::orderBy('id','desc')->get()->first();
                $amount = $settings->deligate_admin_service_charge + $settings->deligate_service_driver_service_charge;
                $admin_amount = $settings->deligate_admin_service_charge;
                $store_amount = $settings->deligate_service_driver_service_charge;
                
                $tax_percentage = 0;
                if (isset($settings->tax_percentage)) {
                    $tax_percentage = $settings->tax_percentage;
                }
                if(in_array($request->deligate_service_id,[3,4])){
                    $shipping = DeligateModel::find(1);
                }else{
                    $shipping = DeligateModel::find(5);
                }
                $shipping_charge_per_km = $shipping->shipping_charge??1;
                
                $distance = GetDrivingDistance($request->dropoff_lattitude,$request->pickup_lattitude,$request->dropoff_longitude,$request->pickup_longitude);
                // if($distance['km'] < 1){
                //     $delivery_charge = $shipping_charge_per_km;
                // }else{
                //     $delivery_charge = $shipping_charge_per_km * ($distance['km']/1000);
                // }
                //$delivery_charge =  $distance['km'];
                
                $km_d = ($distance['km']/1000);
                if($km_d  < DELIVERY_MIN_DISTANCE){
                    $delivery_charge = DELIVERY_MIN_DISTANCE_CHARGE;
                }else{
                    $balance_km = $km_d - DELIVERY_MIN_DISTANCE;
                    $delivery_charge = DELIVERY_MIN_DISTANCE_CHARGE + ( $shipping_charge_per_km * $balance_km);
                }
                
                $service_charge = $amount;
                $tax =  ($delivery_charge ) * ($tax_percentage/100);
                $grand_total = $service_charge  + $delivery_charge + $tax;
                
                DB::beginTransaction();
                try{
                    $deligate_service_id = $request->deligate_service_id;
                    $pickup_location     = $request->pickup_location;
                    $pickup_lattitude    = $request->pickup_lattitude;
                    $pickup_longitude    = $request->pickup_longitude;
                    $dropoff_location    = $request->dropoff_location;
                    $dropoff_lattitude   = $request->dropoff_lattitude;
                    $dropoff_longitude   = $request->dropoff_longitude;
                    $service_description = $request->service_description;
                    $mode_of_delivery    = $shipping->id??$request->mode_of_delivery;
                    $special_care        = $request->special_care??'';
                    
                    $order              = new UserDeligateServices();
                    $order->service_invoice_id = $request->invoice_id??config('global.order_prefix').'DS-' . time();
                    $order->user_id             = $user_id;
                    $order->deligate_service_id = $deligate_service_id;
                    $order->pickup_location     = $pickup_location;
                    $order->pickup_lattitude    = $pickup_lattitude;
                    $order->pickup_longitude    = $pickup_longitude;
                    $order->dropoff_location    = $dropoff_location;
                    $order->dropoff_lattitude   = $dropoff_lattitude;
                    $order->dropoff_longitude   = $dropoff_longitude;
                    $order->service_description = $service_description;
                    $order->mode_of_delivery    = $mode_of_delivery;
                    $order->special_care        = $special_care??'';
                    $order->service_status      = 0;
                    $order->created_at = gmdate('Y-m-d H:i:s');
                    $order->updated_at = gmdate('Y-m-d H:i:s');
                    
                    $order->delivery_charge = $delivery_charge;
                    $order->service_charge  = $service_charge;
                    $order->tax  = $tax;
                    $order->grand_total = $grand_total;
                    $order->transaction_ref = $request->transaction_ref;
                    $order->admin_amount  = $admin_amount;
                    $order->store_amount  = $store_amount;
                    $order->o_tab_auth_id =$request->o_tab_auth_id??'';
                    $order->save();
                    
                    if($order->id){
                        $extra_file_names = [];
                      if($request->hasfile('files')) {
                          foreach($request->file('files') as $file)
                          {
                            $dir = config('global.upload_path')."/".config('global.service_image_upload_dir');
                            $file_name2 = time().uniqid().".".$file->getClientOriginalExtension();
                            $file->storeAs(config('global.service_image_upload_dir'),$file_name2,config('global.upload_bucket'));
                            $extra_file_names[] = $file_name2;
                          }
                      }
                      
                      if(!empty($extra_file_names)){
                          foreach($extra_file_names as $image){
                              if($image){
                                  $im = new UserDeligateServiceImages();
                                  $im->user_deligate_service_id = $order->id;
                                  $im->image_file_name  = $image;
                                  $im->save();
                              }
                          }
                      }
                    }
                  DB::commit();
                  $status = "1";
                  $message = "Service Request sent successfully";
                  if( config('global.server_mode') == 'local'){
                    \Artisan::call('send_deligate_request_notification:user '.$order->id);
                    \Artisan::call('send_deligate_request_notification:driver '.$order->id);
                  }else{
                    exec("php ".base_path()."/artisan send_deligate_request_notification:user ".$order->id." > /dev/null 2>&1 & ");
                    //exec("php ".base_path()."/artisan send_deligate_request_notification:driver ".$order->id." > /dev/null 2>&1 & ");
                    //echo "php ".base_path()."/artisan send_deligate_request_notification:driver ".$order->id." > /dev/null 2>&1 & ";
                    exec("php ".base_path()."/artisan assign_driver:order ".$order->id." deligate > /dev/null 2>&1 & ");
                    
                  }
                  exec("php ".base_path()."/artisan refund:deligate ".$order->id." > /dev/null 2>&1 & "); 
                  $item=UserDeligateServices::find($order->id);
                  $o_data = convert_all_elements_to_string($item->toArray());
                }catch (\Exception $e) {
                    DB::rollback();
                    $message = "Transaction Faild: ".$e->getMessage();
                }
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    
    public function place_deligate_service_request_o_tab(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'order_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $order_id = $request->order_id;
            $check = TempUserDeligateRequests::where(['id'=>$order_id,'temp_status'=>1])->get();
            if($check->count() > 0){
                $temp_data=$check->first();
                DB::beginTransaction();
                try{
                    $deligate_service_id = $request->deligate_service_id;
                    $pickup_location     = $request->pickup_location;
                    $pickup_lattitude    = $request->pickup_lattitude;
                    $pickup_longitude    = $request->pickup_longitude;
                    $dropoff_location    = $request->dropoff_location;
                    $dropoff_lattitude   = $request->dropoff_lattitude;
                    $dropoff_longitude   = $request->dropoff_longitude;
                    $service_description = $request->service_description;
                    $mode_of_delivery    = $shipping->id??$request->mode_of_delivery;
                    $special_care        = $request->special_care??'';
                    
                    $order              = new UserDeligateServices();
                    $order->service_invoice_id = $temp_data->service_invoice_id;
                    $order->user_id             = $user_id;
                    $order->deligate_service_id = $temp_data->deligate_service_id;
                    $order->pickup_location     = $temp_data->pickup_location;
                    $order->pickup_lattitude    = $temp_data->pickup_lattitude;
                    $order->pickup_longitude    = $temp_data->pickup_longitude;
                    $order->dropoff_location    = $temp_data->dropoff_location;
                    $order->dropoff_lattitude   = $temp_data->dropoff_lattitude;
                    $order->dropoff_longitude   = $temp_data->dropoff_longitude;
                    $order->service_description = $temp_data->service_description;
                    $order->mode_of_delivery    = $temp_data->mode_of_delivery;
                    $order->special_care        = $temp_data->special_care??'';
                    $order->payment_method        = $temp_data->payment_method??'';
                    $order->service_status      = 0;
                    $order->created_at = gmdate('Y-m-d H:i:s');
                    $order->updated_at = gmdate('Y-m-d H:i:s');
                    
                    $order->delivery_charge = $temp_data->delivery_charge;
                    $order->service_charge  = $temp_data->service_charge;
                    $order->tax  = $temp_data->tax;
                    $order->grand_total = $temp_data->grand_total;
                    $order->transaction_ref = $request->transaction_ref;
                    $order->admin_amount  = $temp_data->admin_amount;
                    $order->store_amount  = $temp_data->store_amount;
                    $order->o_tab_auth_id =$temp_data->o_tab_auth_id??'';
                    $order->save();
                    
                    if($order->id){
                        UserDeligateServiceImages::where(['user_deligate_service_id'=>$order_id,'is_temp'=>1])->update(['user_deligate_service_id'=>$order->id,'is_temp'=>0]);
                        
                    }
                    $temp=TempUserDeligateRequests::find($temp_data->id);
                    $temp->original_order_id = $order->id;
                    $temp->temp_status = 2;
                    $temp->save();
                  DB::commit();
                  $status = "1";
                  $message = "Service Request sent successfully";
                  if( config('global.server_mode') == 'local'){
                    \Artisan::call('send_deligate_request_notification:user '.$order->id);
                    \Artisan::call('send_deligate_request_notification:driver '.$order->id);
                  }else{
                    exec("php ".base_path()."/artisan send_deligate_request_notification:user ".$order->id." > /dev/null 2>&1 & ");
                    exec("php ".base_path()."/artisan assign_driver:order ".$order->id." deligate > /dev/null 2>&1 & ");
                    
                  }
                  exec("php ".base_path()."/artisan refund:deligate ".$order->id." > /dev/null 2>&1 & "); 
                  $item=UserDeligateServices::find($order->id);
                  $o_data = convert_all_elements_to_string($item->toArray());
                }catch (\Exception $e) {
                    DB::rollback();
                    $message = "Transaction Faild: ".$e->getMessage();
                }
                
            }else{
                $check = TempUserDeligateRequests::where(['id'=>$order_id])->get()->first();
                $status = "1";
                $message = "Service Request sent successfully!";
                $item=UserDeligateServices::find($check->original_order_id);
                $o_data = convert_all_elements_to_string($item->toArray());
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    
    public function get_user_deligate_service_requests(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset = ($page - 1) * $limit;
            $list = UserDeligateServices::with(['user','deligate_service','images','driver','delivery_type'])->where(['user_id'=>$user_id]);
            if($request->inovice_id){
                $list = $list->where('service_invoice_id','=',$request->inovice_id);
            }
            if($request->service_status != ''){
                $list = $list->where('service_status','=',$request->service_status);
            }
            if($request->from_date){
                $list = $list->where('created_at','>=',gmdate('Y-m-d',strtotime($request->from_date)));
            }
            if($request->to_date){
                $list = $list->where('created_at','>=',gmdate('Y-m-d',strtotime($request->to_date)));
            }
            $list = $list->orderBy('id','desc')->take($limit)->skip($offset)->get();
            if($list->count() > 0){
                $status = "1";
                $message = "data fetched successfully";
                $list = $list->toArray();
                foreach($list as $key=>$value){
                    $list[$key]['service_status_text'] = get_deligate_service_status_text($value['service_status']);
                    $list[$key]['created_at'] = get_date_in_timezone($value['created_at'],'d-m-Y H:i:s',$request->timezone??'Asia/Dubai');
                }
                $o_data['list'] = convert_all_elements_to_string($list);
                $o_data['currency_code'] = config('global.default_currency_code');
            }else{
                $status = "1";
                $message ='no data to list';
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function get_driver_deligate_service_requests(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $my_data = User::with('vehicle_data')->find($user_id);
            $driver_deligate_id = $my_data->vehicle_data->vehicle_type??'0';
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset = ($page - 1) * $limit;
            $order_status = $request->service_status;
            $list = UserDeligateServices::with(['user','deligate_service','images','driver','delivery_type'])->where(['driver_id'=>$user_id]);
            if($request->inovice_id){
                $list = $list->where('service_invoice_id','=',$request->inovice_id);
            }
            if($order_status){
                $list = $list->where('service_status',$order_status);
                // if($list == config('global.order_status_ready_for_delivery')){
                //     $list= $list->orWhere(function($q) use($driver_deligate_id){
                //         $q->where(['driver_id'=>0,'service_status'=>config('global.order_status_ready_for_delivery'),'mode_of_delivery'=>$driver_deligate_id]);
                //     });
                // }
            }else if($order_status===0){
                $list = $list->where('service_status',$order_status);
            }else{
                $list= $list->orWhere(function($q) use($driver_deligate_id,$user_id){
                    $v_types = [4,5];
                    $q->where(['driver_id'=>0,'service_status'=>config('global.deligate_status_waiting_for_confirmation')])->whereIn('mode_of_delivery',$v_types);
                    $q->whereIn('user_deligate_services.id',DriverAllotedOrders::where(['order_status'=>config('global.driver_alloted_order_status_pending'),'driver_id'=>$user_id])->select('order_id'));
                });
            }
            if($request->from_date){
                $list = $list->where('created_at','>=',gmdate('Y-m-d',strtotime($request->from_date)));
            }
            if($request->to_date){
                $list = $list->where('created_at','>=',gmdate('Y-m-d',strtotime($request->to_date)));
            }
            $list = $list->orderBy('id','desc')->take($limit)->skip($offset)->get();
            if($list->count() > 0){
                $status = "1";
                $message = "data fetched successfully";
                $list = $list->toArray();
                foreach($list as $key=>$value){
                    $list[$key]['service_status_text'] = get_deligate_driver_service_status_text($value['service_status']);
                    $list[$key]['created_at'] = get_date_in_timezone($value['created_at'],'d-m-Y H:i:s',$request->timezone??'Asia/Dubai');
                }
                $o_data['list'] = convert_all_elements_to_string($list);
                $o_data['currency_code'] = config('global.default_currency_code');
            }else{
                
                $message ='no data to list';
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    
    public function get_driver_deligate_service_requests_new_order(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $my_data = User::with('vehicle_data')->find($user_id);
            $driver_deligate_id = $my_data->vehicle_data->vehicle_type??'0';
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset = ($page - 1) * $limit;
            $order_status = $request->service_status;
            $list = UserDeligateServices::with(['user','deligate_service','images','driver','delivery_type'])->where(['driver_id'=>0]);
            if($request->inovice_id){
                $list = $list->where('service_invoice_id','=',$request->inovice_id);
            }
            if($order_status){
                $list = $list->where('service_status',$order_status);
                // if($list == config('global.order_status_ready_for_delivery')){
                //     $list= $list->orWhere(function($q) use($driver_deligate_id){
                //         $q->where(['driver_id'=>0,'service_status'=>config('global.order_status_ready_for_delivery'),'mode_of_delivery'=>$driver_deligate_id]);
                //     });
                // }
            }else{
                $list= $list->orWhere(function($q) use($driver_deligate_id,$user_id){
                    $q->where(['driver_id'=>0,'service_status'=>config('global.deligate_status_waiting_for_confirmation'),'mode_of_delivery'=>$driver_deligate_id]);
                    $q->whereIn('user_deligate_services.id',DriverAllotedOrders::where(['order_status'=>config('global.driver_alloted_order_status_pending'),'driver_id'=>$user_id])->select('order_id'));
                });
            }
            if($request->from_date){
                $list = $list->where('created_at','>=',gmdate('Y-m-d',strtotime($request->from_date)));
            }
            if($request->to_date){
                $list = $list->where('created_at','>=',gmdate('Y-m-d',strtotime($request->to_date)));
            }
            $list = $list->orderBy('id','desc')->take($limit)->skip($offset)->get();
            if($list->count() > 0){
                $status = "1";
                $message = "data fetched successfully";
                $list = $list->toArray();
                foreach($list as $key=>$value){
                    $list[$key]['service_status_text'] = get_deligate_driver_service_status_text($value['service_status']);
                    $list[$key]['created_at'] = get_date_in_timezone($value['created_at'],'d-m-Y H:i:s',$request->timezone??'Asia/Dubai');
                }
                $o_data['list'] = convert_all_elements_to_string($list);
                $o_data['currency_code'] = config('global.default_currency_code');
            }else{
                $message ='no data to list';
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    
    public function get_user_deligate_service_request_details(Request $request)
    {
        $status = "0"; 
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_id'   => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $service_id = $request->service_id;
            if(!is_numeric($service_id)){
                $list = UserDeligateServices::with(['user','deligate_service','images','driver','delivery_type'])->where(['user_id'=>$user_id,'service_invoice_id'=>$service_id])->get();
            }else{
                $list = UserDeligateServices::with(['user','deligate_service','images','driver','delivery_type'])->where(['user_id'=>$user_id,'id'=>$service_id])->get();
            }
            
            
            if($list->count() > 0){
                $status = "1";
                $message = "data fetched successfully";
                $list = $list->first();
                $list->service_status_text = get_deligate_service_status_text($list->service_status);
                $list->payment_status_text = get_payment_text($list->payment_method);
                if(isset($list->driver->id)){
                    $dl_Data = UserVehicle::with(['vehicle_deligate'])->where(['user_id'=>$list->driver->id])->get()->first();
                    
                    if(isset($list->delivery_type->deligate_icon)){
                        if(isset($dl_Data->vehicle_deligate->deligate_icon)){
                        $list->delivery_type->deligate_icon =str_replace("https://dc8y505855e8p.cloudfront.net/deligates/","",$dl_Data->vehicle_deligate->deligate_icon);
                        }
                    }
                }
                $list = $list->toArray();
                $list['created_at'] = get_date_in_timezone($list['created_at'],'d-m-Y H:i:s',$request->timezone??'Asia/Dubai');
                $list['completed_on'] = get_date_in_timezone($list['completed_on'],'d-m-Y H:i:s',$request->timezone??'Asia/Dubai');
                
                $o_data['data'] = convert_all_elements_to_string($list);
                $o_data['currency_code'] = config('global.default_currency_code');
            }else{
                $message ='no data to list';
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function get_driver_deligate_service_request_details(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_id'   => 'required',
            'lattitude'   => 'required',
            'longitude'   => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $my_data = User::with('vehicle_data')->find($user_id);
            $driver_deligate_id = $my_data->vehicle_data->vehicle_type??'0';
            $service_id = $request->service_id??0;
            if(!is_numeric($service_id)){
                $dat = UserDeligateServices::where(['service_invoice_id'=>$service_id])->get()->first();
                $service_id = $dat->id??0;
            }
            $assign_check =  DriverAllotedOrders::where(['driver_id'=>$user_id,'order_id'=>$service_id,'order_type'=>3])->whereIn('order_status',[config('global.driver_alloted_order_status_pending'),config('global.driver_alloted_order_status_completed'),config('global.driver_alloted_order_status_accepted')])->get();
            if($assign_check->count() >0){
                $list = UserDeligateServices::with(['user','deligate_service','images','driver','delivery_type'])->where(['driver_id'=>$user_id,'id'=>$service_id]);
                $list= $list->orWhere(function($q) use($driver_deligate_id,$service_id){
                        $q->where(['driver_id'=>0,'service_status'=>config('global.deligate_status_waiting_for_confirmation'),'id'=>$service_id]);
                    });
                $list = $list->get();
                if($list->count() > 0){
                    $status = "1";
                    $message = "data fetched successfully";
                    $list = $list->first();
                    $list->service_status_text = get_deligate_driver_service_status_text($list->service_status);
                    $list->payment_status_text = get_payment_text($list->payment_method);
                    //$list->created_at = get_date_in_timezone($list->created_at,'d-m-Y H:i:s',$request->timezone??'Asia/Dubai');
                    
                    $list->driver_store_distance = GetDrivingDistance($request->lattitude,$list->pickup_lattitude,$request->longitude,$list->pickup_longitude);
                    $list->user_store_distance = GetDrivingDistance($list->dropoff_lattitude,$list->pickup_lattitude,$list->dropoff_longitude,$list->pickup_longitude);
                    
                    $list->total_distance = [
                        'distance' => (($list->driver_store_distance['km'] + $list->user_store_distance['km'])/1000)." km",
                        'time' => round((($list->driver_store_distance['tm'] + $list->user_store_distance['tm'])/60))." mins",
                    ];
                    
                    $list = $list->toArray();
                    $list['created_at'] = get_date_in_timezone($list['created_at'],'d-m-Y H:i:s',$request->timezone??'Asia/Dubai');
                    $list['completed_on'] = get_date_in_timezone($list['completed_on'],'d-m-Y H:i:s',$request->timezone??'Asia/Dubai');
                    
                    $o_data['data'] = convert_all_elements_to_string($list);
                    $o_data['currency_code'] = config('global.default_currency_code');
                }else{
                    $message ='no data to list'.$service_id."-".$driver_deligate_id;
                }
            }else{
                $status = "5";
                $message = "You dont have access to this order now".$service_id." driver id ".$user_id;
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function driver_accept_deligate_service_request(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_id'   => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $service_id = $request->service_id;
            $order = UserDeligateServices::find($service_id);
            if($order->service_status == config('global.deligate_status_waiting_for_confirmation')){
                $order->driver_id = $user_id;
                $order->service_status = config('global.deligate_status_booking_confirmed');
                $order->updated_at = gmdate('Y-m-d H:i:s');
                $order->order_otp = generate_otp(3);
                $order->save();
                $message = "You have successfully accepted the order";
                $status = "1";
                $allted_order = DriverAllotedOrders::where(['order_id'=>$order->id,'driver_id'=>$user_id])->get();
                if($allted_order->count() > 0){
                    $allted_order = $allted_order->first();
                    $alloted_item = DriverAllotedOrders::find($allted_order->id);
                    $alloted_item->order_status = 1;
                    $alloted_item->updated_at=gmdate('Y-m-d H:i:s');
                    $alloted_item->save();
                }
                if($request->payment_method == PAYMENT_TYPE_CARD){
                    $paytab_input = array(
                        "profile_id"=>(string)config('global.paytab_profile_id')  ,
                        "tran_type"=> "capture",
                        "tran_class"=> "ecom",
                        "cart_id"=>$order->service_invoice_id,
                        "cart_currency"=> (string)config('global.default_currency_code'),
                        "cart_amount"=>$order->grand_total,
                        "cart_description"=> 'Order complete for '.$order->service_invoice_id,
                        "tran_ref"=>$order->transaction_ref
                    );
                    $resp = paytab_init($paytab_input);
                }
                if( config('global.server_mode') == 'local'){
                    \Artisan::call('send_deligate_request_notification:user '.$order->id);
                    \Artisan::call('send_deligate_request_notification:driver '.$order->id);
                  }else{
                    exec("php ".base_path()."/artisan send_deligate_request_notification:user ".$order->id." > /dev/null 2>&1 & ");
                    exec("php ".base_path()."/artisan 'send_deligate_request_notification:driver ".$order->id." > /dev/null 2>&1 & ");
                    
                  }
            }else{
                $message = "Order already accepted by another driver";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function driver_add_bill_details(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_id'   => 'required',
            'bill_amount'  => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $service_id = $request->service_id;
            $order = UserDeligateServices::with('delivery_type')->find($service_id);
            if($order->service_status == config('global.deligate_status_booking_confirmed')){
                if($order->driver_id == $user_id){
                    // $distance = GetDrivingDistance($order->dropoff_lattitude,$order->pickup_lattitude,$order->dropoff_longitude,$order->pickup_longitude);
                    // $delivery_charge = $order->delivery_type->shipping_charge * ($distance['km']/1000);
                    // $settings = SettingsModel::first();
                    //   $service_percentage = 0;
                    //   $tax_percentage = 0;
                     
                    //   if (isset($settings->deligate_service_percentage)) {
                    //       $service_percentage = $settings->deligate_service_percentage;
                    //   }
                    //   if (isset($settings->tax_percentage)) {
                    //         $tax_percentage = $settings->tax_percentage;
                    //     }
                    // $service_charge = $request->bill_amount * ($service_percentage/100);
                    // $tax =  ($request->bill_amount + $service_charge ) * ($tax_percentage/100);
                    $order->service_status = config('global.deligate_status_waiting_for_payment');
                    // $order->delivery_charge = $delivery_charge;
                    // $order->service_charge  = $service_charge;
                    // $order->tax  = $tax;
                    $order->bill_total = $request->bill_amount;
                    $order->grand_total = $order->grand_total + $order->bill_total;
                    $order->updated_at = gmdate('Y-m-d H:i:s');
                    $order->save();
                    $message = "Bill Details added successfully";
                    $status = "1";
                    if( config('global.server_mode') == 'local'){
                        \Artisan::call('send_deligate_request_notification:user '.$order->id);
                        \Artisan::call('send_deligate_request_notification:driver '.$order->id);
                      }else{
                        exec("php ".base_path()."/artisan send_deligate_request_notification:user ".$order->id." > /dev/null 2>&1 & ");
                        exec("php ".base_path()."/artisan 'send_deligate_request_notification:driver ".$order->id." > /dev/null 2>&1 & ");
                        
                      }
                }else{
                    $message = "its not your order";
                }
            }else{
                $message = "invalid order";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    
    public function init_strip_payment_old(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_id' => 'required',
            //'address_id'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = UserDeligateServices::where(['id'=>$request->service_id,'user_id'=>$user_id])->get();
            
            if($order->count() > 0){
                $order = $order->first();
                $amount_to_pay = $order->grand_total;
                $amount_to_pay = ceil($amount_to_pay);
                $response = array();
                $user=User::find($user_id);
                
                $address = UserAdress::get_address_details($request->address_id);
        
                \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
                if($address != null){
                    $checkout_session = \Stripe\PaymentIntent::create([
                        'amount' => $amount_to_pay * 100,
                        'currency' => 'SAR',
                        'description' => "deligate service",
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
                        'description' => "deligate service",
                        'shipping' => [
                            'name' => 'livemarketdeligate automate',
                            'address' => [
                                'line1' => 'livemarket dubai',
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
                $o_data['invoice_id'] = $order->service_invoice_id;
                
            }else{
                $message = "invalid request";
            }
            //PaymentReport

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    public function init_strip_payment(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_id' => 'required',
            //'address_id'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = UserDeligateServices::where(['id'=>$request->service_id,'user_id'=>$user_id])->get();
            
            if($order->count() > 0){
                $order = $order->first();
                $amount_to_pay = $order->grand_total;
                $grand_total = $amount_to_pay = ceil($amount_to_pay);
                $response = array();
                $user = User::with(['state','city','country'])->where(['id' => $user_id])->get()->first();
                $invoice_id=$order->service_invoice_id;
                $address = UserAdress::get_user_default_address($user_id);
                    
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
                                        'transaction'=>$invoice_id,
                                        'order'=>$order->id,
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
                                            'url'=>(string)url('/o_tab_deligate_post')
                                        ],
                                    'redirect'=>['url'=>(string)url('/o_tab_deligate_service_success')]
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
                         
                         $item =  UserDeligateServices::find($order->id);
                         $item->o_tab_auth_id = $auth_id;
                         $item->save();
                     $o_data['o_tab_transaction'] = $ret;
                     $postdata = json_encode($post);
                     $o_data['transaction_data'] = $post;
                     $user_data= [
                         'full_name' => $user->name,
                         'email'     => $user->email??'livemarket@yopmail.com',
                         'phone'     => ($user->phone != '')?$user->dial_code.$user->phone:'9876543210',
                         'user_address'=> $address->address??'dubai mall city',
                         'city'      => $user->city->name??'dubai',
                         'state'      => $user->state->name??'dubai',
                         'country'      => $user->country->name??'Saudi Arabia',
                         'country_code'      => $user->country->prefix??'SA',
                         'postcode'=>$address->postcode??'1111'
                      ];
                     $o_data['user'] = convert_all_elements_to_string($user_data);
                     $o_data['user_address'] = convert_all_elements_to_string($address->toArray());
                     
                     $o_data['payment_ref'] = $invoice_id;
                     $o_data['invoice_id'] = $invoice_id;
                     $o_data['marchent_country_code'] = "SA";

                
                $status = "1";
                $message = "Reference generated";
                $o_data['ref_id'] = $invoice_id;
                
            }else{
                $message = "invalid request";
            }
            //PaymentReport

        }
        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    public function complete_payment(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $user = User::find($user_id);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'payment_type' => 'required|integer|min:1',
            'invoice_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = UserDeligateServices::where(['service_invoice_id'=>$request->invoice_id])->get();
            if($order->count() > 0){
                $order = $order->first();
                if($order->service_status == config('global.deligate_status_waiting_for_payment')){
                    $proceed_next = TRUE;
                    if($request->payment_type == PAYMENT_TYPE_WALLET){
                        if($order->grand_total > $user->wallet_amount){
                            $proceed_next = FALSE;
                            $message = "You dont have enough amount in your wallet for direct purchase";
                        }
                    }
                    if($proceed_next == TRUE){
                        $item = UserDeligateServices::find($order->id);
                        $item->payment_method = $request->payment_type;
                        $item->service_status  = config('global.deligate_status_payment_completed');
                        $order->updated_at = gmdate('Y-m-d H:i:s');
                        $item->save();

                        
                        if($request->payment_type == PAYMENT_TYPE_WALLET){
                            $user = User::find($user_id);
                            $user->wallet_amount = $user->wallet_amount - $order->grand_total;
                            if ($user->save()) {
                                $data = [
                                    'user_id' => $user_id,
                                    'wallet_amount' => $order->grand_total,
                                    'pay_type' => 'debited',
                                    'pay_method' => PAYMENT_TYPE_WALLET,
                                    'description' => 'Deligate Request Payment Via Wallet for invoice #'.$item->service_invoice_id,
                                ];
                                wallet_history($data);
                            }
                        }

                        $status = "1";
                        $message = "Payment Completed Successfully";
                        $o_data = convert_all_elements_to_string($item->toArray());

                      if( config('global.server_mode') == 'local'){
                        \Artisan::call('send_deligate_request_notification:user '.$order->id);
                        \Artisan::call('send_deligate_request_notification:driver '.$order->id);
                      }else{
                        exec("php ".base_path()."/artisan send_deligate_request_notification:user ".$order->id." > /dev/null 2>&1 & ");
                        exec("php ".base_path()."/artisan send_deligate_request_notification:driver ".$order->id." > /dev/null 2>&1 & ");
                        
                      }
                    }
                }else{
                    $message = "Status already changed";
                }
            }else{
                $message = "invalid request";
            }
            //PaymentReport

        }
        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    public function driver_onthe_way(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_id'   => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $service_id = $request->service_id;
            $order = UserDeligateServices::find($service_id);
            if($order->service_status == config('global.deligate_status_payment_completed')){
                if($order->driver_id == $user_id){
                    
                    $order->service_status = config('global.deligate_status_on_the_way');
                    
                    $order->updated_at = gmdate('Y-m-d H:i:s');
                    $order->save();
                    $message = "Status updated successfully";
                    $status = "1";
                    if( config('global.server_mode') == 'local'){
                        \Artisan::call('send_deligate_request_notification:user '.$order->id);
                        \Artisan::call('send_deligate_request_notification:driver '.$order->id);
                      }else{
                        exec("php ".base_path()."/artisan send_deligate_request_notification:user ".$order->id." > /dev/null 2>&1 & ");
                        exec("php ".base_path()."/artisan 'send_deligate_request_notification:driver ".$order->id." > /dev/null 2>&1 & ");
                        
                      }
                }else{
                    $message = "its not your order";
                }
            }else{
                $message = "invalid order";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    
    public function driver_deliver_the_request(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_id'   => 'required',
            'otp'          => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $service_id = $request->service_id;
            $order = UserDeligateServices::find($service_id);
            if($order->service_status == config('global.deligate_status_on_the_way')){
                if($order->driver_id == $user_id){
                    if($order->order_otp == $request->otp){
                        $order->service_status = config('global.deligate_status_delivered');
                        $order->completed_on = gmdate('Y-m-d H:i:s');
                        $order->updated_at = gmdate('Y-m-d H:i:s');
                        $order->save();
                        $message = "Request completed successfully";
                        $status = "1";
                        $allted_order = DriverAllotedOrders::where(['order_id'=>$order->id,'driver_id'=>$user_id])->get();
                        if($allted_order->count() > 0){
                            $allted_order = $allted_order->first();
                            $alloted_item = DriverAllotedOrders::find($allted_order->id);
                            $alloted_item->order_status = 4;
                            $alloted_item->updated_at=gmdate('Y-m-d H:i:s');
                            $alloted_item->save();
                        }
                        if( config('global.server_mode') == 'local'){
                            \Artisan::call('send_deligate_request_notification:user '.$order->id);
                            \Artisan::call('send_deligate_request_notification:driver '.$order->id);
                          }else{
                            exec("php ".base_path()."/artisan send_deligate_request_notification:user ".$order->id." > /dev/null 2>&1 & ");
                            exec("php ".base_path()."/artisan send_deligate_request_notification:driver ".$order->id." > /dev/null 2>&1 & ");
                            exec("php ".base_path()."/artisan driver_commission_table_booking:init ".$order->id." > /dev/null 2>&1 & ");
                            
                            exec("php ".base_path()."/artisan create_charge:deligate ".$order->id." > /dev/null 2>&1 & ");
                            exec("php ".base_path()."/artisan invite_payment:distribute ".$order->id." deligate > /dev/null 2>&1 & ");
                          }
                    }else{
                        $message = "invalid otp provided";
                    }
                }else{
                    $message = "its not your order";
                }
            }else{
                $message = "invalid order";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    
    public function rate_deligate_order(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_id'   => 'required',
            'rating'          => 'required',
            //'review'       => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $service_id = $request->service_id;
            $order = UserDeligateServices::find($service_id);
            if($order->service_status == config('global.deligate_status_delivered')){
                if($order->user_id == $user_id){
                    
                        $order->rating = $request->rating;
                        $order->review = $request->review;
                        $order->updated_at = gmdate('Y-m-d H:i:s');
                        $order->is_rated = 1;
                        $order->save();
                        $message = "Review added successfully";
                        $status = "1";
                        
                        // //find avg
                        $avg_select = OrderModel::where(['driver_id'=>$order->driver_id])->where('driver_review','!=','')->sum('driver_rating');
                        $count_select = OrderModel::where(['driver_id'=>$order->driver_id])->where('driver_review','!=','')->count('order_id');
            
                        $avg_select2 = UserDeligateServices::where(['driver_id'=>$order->driver_id,'is_rated'=>1])->sum('rating');
                        $count_select2 = UserDeligateServices::where(['driver_id'=>$order->driver_id,'is_rated'=>1])->count('id');
            
                        $avg = ($avg_select + $avg_select2) / ($count_select + $count_select2);
            
            
                        $vendor = User::find($order->driver_id);
                        $vendor->rating = $avg;
                        $vendor->rated_users = $count_select + $count_select2;
                        $vendor->save();
                        
                        exec("php ".base_path()."/artisan bad_word:deligate_review ".$service_id." > /dev/null 2>&1 & ");
                        
                    
                }else{
                    $message = "its not your order";
                }
            }else{
                $message = "invalid order";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
}
