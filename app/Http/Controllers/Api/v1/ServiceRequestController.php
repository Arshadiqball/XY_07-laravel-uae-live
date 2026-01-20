<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\ServiceRequestImage;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestStatusDescription;
use App\Models\SettingsModel;
use App\Models\UserAdress;
use App\Models\ProviderPackages;
use App\Models\ProviderPackageSubscriptionHistory;
use App\Models\OrderModel;
use App\Models\ReservationSellerRating;
use App\Models\UserDeligateServices;
use App\Models\UserTableBookings;
use App\Models\ReservationProductRating;
use App\Models\GymSubscription;
use App\Models\TempServiceRequest;
use App\Models\TempServiceRequestImage;
use DB,Validator;

class ServiceRequestController extends Controller
{
    //
    private function getUserId($access_token){
        $user_id = 0;
        $user = User::where(['user_access_token' => $access_token])->where('user_access_token','!=','')->get();
        if($user->count()>0){
            $user_id = $user->first()->id;
        }
        return $user_id;
    }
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
      public function store_details(REQUEST $request){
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
            $seller = VendorModel::with('user_location')->where(['id'=>$seller_id])->select('id','user_image','name','email','phone','dial_code','about_me','rating','rated_users','banner_image','user_type_id')->get();
            if($seller->count() > 0){
                $seller = $seller->first();
                $categories = Categories::where(['deleted'=>0,'active'=>1,'parent_id'=>0])
                ->whereIn('id',function($q) use($seller_id){
                    $q->select('parent_id')->from('category')->join('product_category','product_category.category_id','=','category.id')->join('product','product.id','=','product_category.product_id')->where('store_id','=',$seller_id);
                })->Select('*',
                    \DB::raw(" (select count(product.id) from product join product_category pc on pc.product_id=product.id join category cat on cat.id=pc.category_id where cat.id=category.id) as product_count ")
                    )
                ->get()->toArray();
                $o_data['seller_data'] = $seller->toArray();
                $o_data['seller_data']['about_me'] = (string)$o_data['seller_data']['about_me'];
                $is_liked= "0";
                if($user_id){
                    $is_liked = StoreLikes::where(['store_id' => $o_data['seller_data']['id'], 'user_id' => $user_id])->get()->count();
                }
                $o_data['seller_data']['is_liked'] = (string)$is_liked;
                $o_data['categories']  = $categories;
                $status = "1";
            }else{
                $message = "Invalid seller";
            }

        }

        $o_data = convert_all_elements_to_string($o_data);

        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }
    public function get_service_payment_data(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'store_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user = User::where(['id' => $user_id])->get()->first();
            $settings = SettingsModel::orderBy('id','desc')->get()->first();
            $amount = $settings->admin_service_charge + $settings->service_provider_service_charge;
            $invoice_id = (string)config('global.order_prefix')."SER-".$user_id . time();
            $tax_percentage = 0;
            if (isset($settings->tax_percentage)) {
                $tax_percentage = $settings->tax_percentage;
            }
            $tax  = ($amount * $tax_percentage) / 100;
            $grand_total = $amount + $tax;
            $status= "1";
            $message = "success";
            $o_data = [
                'amount'        => (string)$amount,
                'tax'        => (string)$tax,
                'grand_total'        => (string)$grand_total,
                'wallet_balance'=>(string)$user->wallet_amount??0,
                'cuurency_code'=>(string)config('global.default_currency_code')
            ];
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function payment_init(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'store_id' => 'required',
            'payment_type'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $settings = SettingsModel::orderBy('id','desc')->get()->first();
            $amount = $settings->admin_service_charge + $settings->service_provider_service_charge;
            $invoice_id = (string)config('global.order_prefix')."SER-".$user_id . time();
            $tax_percentage = 0;
            if (isset($settings->tax_percentage)) {
                $tax_percentage = $settings->tax_percentage;
            }
            $tax  = ($amount * $tax_percentage) / 100;
            $grand_total = $amount + $tax;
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
                    
                     
                     $paymentreport = [
                        'transaction_id' => $invoice_id,
                        'payment_status' => 'P',
                        'user_id' => $user->id,
                        'ref_id' => $invoice_id,
                        'amount' => $grand_total,
                        'created_at' => gmdate('Y-m-d H:i:s'),
                        'wallet_amount_used' => $payment_by_wallet,
                    ];
                    $subTotal = $grand_total;
                    $paymentreport['vat'] = $tax_amount??0;
                    \App\Models\PaymentReport::insert($paymentreport);
                    $status = "1";
    
    
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function place_service_request(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'description' => 'required',
            // 'date' => 'required',
            // 'time' => 'required',
            'image.*','image|max:5000',
            'latitude'=>'required',
            'longitude'=>'required',
            'location_name'=>'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            DB::beginTransaction();
            try{
                $settings = SettingsModel::orderBy('id','desc')->get()->first();
                $store_amount = $settings->service_provider_service_charge;
                $admin_amount = $settings->admin_service_charge;
                $amount = $settings->admin_service_charge + $settings->service_provider_service_charge;
                $tax_percentage = 0;
                if (isset($settings->tax_percentage)) {
                    $tax_percentage = $settings->tax_percentage;
                }
                $tax  = ($amount * $tax_percentage) / 100;
                $grand_total = $amount + $tax;
                $description = $request->description;
                $date = $request->date;
                $time = $request->time;
                $store_id = $request->store_id;
                
                //check any order exist
                $check_order =  ServiceRequest::where(['store_id'=>$store_id])->whereNotIn('status',[8,11,12])->get();
                if($check_order->count() > 0){
                    return response()->json(['status' => "0", 'error' => (object)$errors, 'message' => "This service provider is not available now to accept service", 'oData' => (object)$o_data], 200);
                }
                $service_files=[];
                if($request->hasfile('image')) {
                    foreach($request->file('image') as $file)
                    {
                      $file_name2 = time().uniqid().".".$file->getClientOriginalExtension();
                      $file->storeAs(config('global.service_image_upload_dir'),$file_name2,config('global.upload_bucket'));
                      $service_files[] = $file_name2;
                    }
                }
                $voice_message_file_name= '';
                  if($file = $request->file("voice_message")){
                    $dir = config('global.upload_path')."/".config('global.post_image_upload_dir');
                    $voice_message_file_name = time().uniqid().".".$file->getClientOriginalExtension();
                    $file->storeAs(config('global.service_image_upload_dir'),$voice_message_file_name,config('global.upload_bucket'));
                  }
                
                if($request->service_request_id > 0){
                    $service = ServiceRequest::find($request->service_request_id);
                }else{
                    $service = new ServiceRequest();
                    $service->created_at = gmdate('Y-m-d H:i:s');
                    $service->store_id = $store_id;
                    $service->user_id = $user_id;
                    
                    $service->service_invoice_id = $request->invoice_id??config('global.order_prefix')."SER-".$user_id . time();
                }
                $service->amount  = $amount;
                $service->tax     = $tax;
                $service->total_amount  = $grand_total;
                $service->latitude = $request->latitude;
                $service->longitude = $request->longitude;
                $service->location_name = $request->location_name;
                $service->updated_at = gmdate('Y-m-d H:i:s');
                $service->description = $description;
                $service->status  =  config('global.service_status_pending');
                $service->service_date = date('Y-m-d H:i:s',strtotime($date));
                $service->service_time = $time;
                $service->payment_method = $request->payment_type;
                $service->transaction_ref = $request->transaction_ref;
                $service->store_amount    = $store_amount;
                $service->admin_amount = $admin_amount;
                $service->voice_message = $voice_message_file_name;
                $service->otp = generate_otp(3);
                $service->save();

                foreach($service_files as $file){
                    $image = new ServiceRequestImage();
                    $image->service_request_id = $service->id;
                    $image->image = $file;
                    $image->created_at = gmdate('Y-m-d H:i:s');
                    $image->updated_at = gmdate('Y-m-d H:i:s');
                    $image->save();
                }
                if($request->payment_type == PAYMENT_TYPE_WALLET)
                {
                   $users = User::find($service->user_id);
                    $wallet_amount_used = $service->total_amount;
                    if ($wallet_amount_used > 0) {
                        $users = User::find($service->user_id);
                        if ($users) {
                            $w_data = [
                                'user_id' => $users->id,
                                'wallet_amount' => $wallet_amount_used,
                                'pay_type' => 'debited',
                                'description' => 'Used for service checkout',
                            ];
                            if (wallet_history($w_data)) {
                                $users->wallet_amount = $users->wallet_amount - $wallet_amount_used;
                                $users->save();
                            }
                        }
                    } 
                }
                DB::commit();
                $status = "1";
                $message = "Request Placed successfully";
                if (config('global.server_mode') == 'local') {
                    \Artisan::call('service_request:seller ' . $service->id);
                    \Artisan::call('service_request:user ' . $service->id);
                } else {
                    exec("php " . base_path() . "/artisan service_request:seller " . $service->id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan service_request:user " . $service->id . " > /dev/null 2>&1 & ");
                }
                exec("php ".base_path()."/artisan refund:service_request ".$service->id." > /dev/null 2>&1 & ");  
                $item = ServiceRequest::with(['serviceRequestImages'])->where(['id'=>$service->id])->get()->first()->toArray();
                $o_data = convert_all_elements_to_string($item);
            }catch (\Exception $e) {
                DB::rollback();
                $message = "Transaction Faild: ".$e->getMessage();
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    
    public function payment_init_service_request_o_tab(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'description' => 'required',
            // 'date' => 'required',
            // 'time' => 'required',
            'image.*','image|max:5000',
            'latitude'=>'required',
            'longitude'=>'required',
            'location_name'=>'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            DB::beginTransaction();
            try{
                $settings = SettingsModel::orderBy('id','desc')->get()->first();
                $store_amount = $settings->service_provider_service_charge;
                $admin_amount = $settings->admin_service_charge;
                $amount = $settings->admin_service_charge + $settings->service_provider_service_charge;
                $tax_percentage = 0;
                if (isset($settings->tax_percentage)) {
                    $tax_percentage = $settings->tax_percentage;
                }
                $tax  = ($amount * $tax_percentage) / 100;
                $grand_total = $amount + $tax;
                $description = $request->description;
                $date = $request->date;
                $time = $request->time;
                $store_id = $request->store_id;
                $user = User::with(['state','city','country'])->where(['id' => $user_id])->get()->first();
                if($request->payment_type == PAYMENT_TYPE_WALLET){
                    if($user->wallet_amount < $grand_total){
                        $message ="You dont have enough balance in your wallet";
                        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
                    }
                    $payment_by_wallet = $grand_total;
                }
                
                $post     = array(
                                 'amount'=>$grand_total,
                                 'currency'=>'SAR',
                                 'customer_initiated'=>true,
                                 'threeDSecure'=>true,
                                 'save_card'=>false,
                                 'description'=>"service booking Request",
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
                                            'url'=>(string)url('/o_tab_sevice_post')
                                        ],
                                    'redirect'=>['url'=>(string)url('/o_service_success')]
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
                                return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
                            }
                         }
                
                //check any order exist
                $check_order =  ServiceRequest::where(['store_id'=>$store_id])->whereNotIn('status',[8,11,12])->get();
                if($check_order->count() > 0){
                    return response()->json(['status' => "0", 'error' => (object)$errors, 'message' => "This service provider is not available now to accept service", 'oData' => (object)$o_data], 200);
                }
                $service_files=[];
                if($request->hasfile('image')) {
                    foreach($request->file('image') as $file)
                    {
                      $file_name2 = time().uniqid().".".$file->getClientOriginalExtension();
                      $file->storeAs(config('global.service_image_upload_dir'),$file_name2,config('global.upload_bucket'));
                      $service_files[] = $file_name2;
                    }
                }
                $voice_message_file_name= '';
                  if($file = $request->file("voice_message")){
                    $dir = config('global.upload_path')."/".config('global.post_image_upload_dir');
                    $voice_message_file_name = time().uniqid().".".$file->getClientOriginalExtension();
                    $file->storeAs(config('global.service_image_upload_dir'),$voice_message_file_name,config('global.upload_bucket'));
                  }
                
                if($request->service_request_id > 0){
                    $service = TempServiceRequest::find($request->service_request_id);
                }else{
                    $service = new TempServiceRequest();
                    $service->created_at = gmdate('Y-m-d H:i:s');
                    $service->store_id = $store_id;
                    $service->user_id = $user_id;
                    
                    $service->service_invoice_id = config('global.order_prefix')."SER-".$user_id . time();
                }
                $service->amount  = $amount;
                $service->tax     = $tax;
                $service->total_amount  = $grand_total;
                $service->latitude = $request->latitude;
                $service->longitude = $request->longitude;
                $service->location_name = $request->location_name;
                $service->updated_at = gmdate('Y-m-d H:i:s');
                $service->description = $description;
                $service->status  =  config('global.service_status_pending');
                $service->service_date = date('Y-m-d H:i:s',strtotime($date));
                $service->service_time = $time;
                $service->payment_method = $request->payment_type;
                $service->o_tab_auth_id = $auth_id;
                $service->store_amount    = $store_amount;
                $service->admin_amount = $admin_amount;
                $service->voice_message = $voice_message_file_name;
                //$service->otp = generate_otp(3);
                $service->save();

                foreach($service_files as $file){
                    $image = new TempServiceRequestImage();
                    $image->service_request_id = $service->id;
                    $image->image = $file;
                    $image->created_at = gmdate('Y-m-d H:i:s');
                    $image->updated_at = gmdate('Y-m-d H:i:s');
                    $image->save();
                }
                
                DB::commit();
                $status = "1";
                $message = "init payment";
                $o_data['o_tab_transaction'] = $ret;
                $o_data['temp_order_id'] = (string)$service->id;
                
            }catch (\Exception $e) {
                DB::rollback();
                $message = "Transaction Faild: ".$e->getMessage();
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function place_service_request_o_tab(REQUEST $request)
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
            $booking_data = TempServiceRequest::where(['id'=>$request->temp_order_id])->get();
            if($booking_data->count() == 0){
                $message = "invalid temp order id passed";
            }else{
                $booking_data=$booking_data->first();
                DB::beginTransaction();
                try{
                    
                    
                    
                    
                    
                    
                        $service = new ServiceRequest();
                        $service->created_at = gmdate('Y-m-d H:i:s');
                        $service->store_id = $booking_data->store_id;
                        $service->user_id = $booking_data->user_id;
                        
                        $service->service_invoice_id = $booking_data->service_invoice_id;
                    
                    $service->amount  = $booking_data->amount;
                    $service->tax     = $booking_data->tax;
                    $service->total_amount  = $booking_data->total_amount;
                    $service->latitude = $booking_data->latitude;
                    $service->longitude = $booking_data->longitude;
                    $service->location_name = $booking_data->location_name;
                    $service->updated_at = gmdate('Y-m-d H:i:s');
                    $service->description = $booking_data->description;
                    $service->status  =  $booking_data->status;
                    $service->service_date = $booking_data->service_date;
                    $service->service_time = $booking_data->service_time;
                    $service->payment_method = $booking_data->payment_method;
                    $service->transaction_ref = $request->transaction_ref;
                    $service->store_amount    = $booking_data->store_amount;
                    $service->admin_amount = $booking_data->admin_amount;
                    $service->voice_message = $booking_data->voice_message;
                    $service->otp = generate_otp(3);
                    $service->o_tab_auth_id = $booking_data->o_tab_auth_id;
                    $service->save();
                    $service_files = TempServiceRequestImage::where(['service_request_id'=>$booking_data->id])->get();
                    foreach($service_files as $file){
                        $image = new ServiceRequestImage();
                        $image->service_request_id = $service->id;
                        $image->image = $file->image;
                        $image->created_at = gmdate('Y-m-d H:i:s');
                        $image->updated_at = gmdate('Y-m-d H:i:s');
                        $image->save();
                    }
                    if($booking_data->payment_method == PAYMENT_TYPE_WALLET)
                    {
                       $users = User::find($service->user_id);
                        $wallet_amount_used = $service->total_amount;
                        if ($wallet_amount_used > 0) {
                            $users = User::find($service->user_id);
                            if ($users) {
                                $w_data = [
                                    'user_id' => $users->id,
                                    'wallet_amount' => $wallet_amount_used,
                                    'pay_type' => 'debited',
                                    'description' => 'Used for service checkout',
                                ];
                                if (wallet_history($w_data)) {
                                    $users->wallet_amount = $users->wallet_amount - $wallet_amount_used;
                                    $users->save();
                                }
                            }
                        } 
                    }
                    DB::commit();
                    $status = "1";
                    $message = "Request Placed successfully";
                    if (config('global.server_mode') == 'local') {
                        \Artisan::call('service_request:seller ' . $service->id);
                        \Artisan::call('service_request:user ' . $service->id);
                    } else {
                        exec("php " . base_path() . "/artisan service_request:seller " . $service->id . " > /dev/null 2>&1 & ");
                        exec("php " . base_path() . "/artisan service_request:user " . $service->id . " > /dev/null 2>&1 & ");
                    }
                    exec("php ".base_path()."/artisan refund:service_request ".$service->id." > /dev/null 2>&1 & ");  
                    $item = ServiceRequest::with(['serviceRequestImages'])->where(['id'=>$service->id])->get()->first()->toArray();
                    $o_data = convert_all_elements_to_string($item);
                }catch (\Exception $e) {
                    DB::rollback();
                    $message = "Transaction Faild: ".$e->getMessage();
                }
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function my_service_requests(REQUEST $request)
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
            $order_list = ServiceRequest::with(['store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone','firebase_user_key','user_device_token']);
            }])->where('user_id', $user_id)->orderBy('service_requests.id', 'desc')->skip($offset)->take($limit)->get();

            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = service_status($val->status);
                if($request->timezone){
                    $order_list[$key]->booking_date = get_date_in_timezone($val->created_at,'d M Y h:iA',$request->timezone);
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
    public function my_service_details(REQUEST $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::with(['store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone','firebase_user_key','user_device_token']);
            },'serviceRequestImages'])
                ->where('user_id', $user_id)
                ->where(['id'=>$request->service_request_id])->orderBy('service_requests.id', 'desc')->first();

            if ($order) {
                $user_data = User::find($user_id);
                //$order->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($order->created_at))) . $order->order_id;
                $order->status_text = service_status($order->status);

                if($request->timezone){
                    $order->booking_date = get_date_in_timezone($order->created_at,'d M Y h:iA',$request->timezone);
                    if($order->completed_on){
                        $order->completed_on = get_date_in_timezone($order->completed_on,'d M Y h:iA',$request->timezone);
                    }
                }
                $order->currency_code = config('global.default_currency_code');
                $order->payment_text = "";
                if($order->payment_method == 1){
                    $order->payment_text = "CARD";
                }else if($order->payment_method == 2){
                    $order->payment_text = "CASH";
                }
                else if($order->payment_method == 3){
                    $order->payment_text = "WALLET";
                }
                $order->wallet_balance = $user_data->wallet_amount??0;

                if($order->review != null){
                    $rated = "1";
                }
                else{
                    $rated = "0";
                }
                $o_data = convert_all_elements_to_string($order->toArray());
                $o_data['is_rated'] = $rated;

            }else{
                $message = "Invalid Request";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function provider_service_requests(REQUEST $request)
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
            $order_list = ServiceRequest::with(['user'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone']);
            }])->where('store_id', $user_id);

            if($request->order_status  != ''){
                if(is_numeric($request->order_status)){
                    $order_list = $order_list->where(['status'=>$request->order_status]);
                }else{
                    $status_list = explode(",",$request->order_status);
                    $order_list = $order_list->whereIn('status',$status_list);
                }
            }
            $order_list=$order_list->orderBy('service_requests.id', 'desc')->skip($offset)->take($limit)->get();

            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = service_store_status($val->status);
                if($request->timezone){
                    $order_list[$key]->booking_date = get_date_in_timezone($val->created_at,'d M Y h:iA',$request->timezone);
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
    public function provider_service_details(REQUEST $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::with(['user'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone']);
            },'serviceRequestImages'])->where('store_id', $user_id)->where(['id'=>$request->service_request_id])->orderBy('service_requests.id', 'desc')->first();

            if ($order) {
                //$order->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($order->created_at))) . $order->order_id;
                $order->status_text = service_store_status($order->status);

                if($request->timezone){
                    $order->booking_date = get_date_in_timezone($order->created_at,'d M Y h:iA',$request->timezone);
                    if($order->completed_on){
                        $order->completed_on = get_date_in_timezone($order->completed_on,'d M Y h:iA',$request->timezone);
                    }
                }
                $order->currency_code = config('global.default_currency_code');
                $order->payment_text = "";
                if($order->payment_method == 1){
                    $order->payment_text = "CARD";
                }else if($order->payment_method == 2){
                    $order->payment_text = "CASH";
                }
                
                $order->distance = GetDrivingDistance($order->latitude,$request->lattitude,$order->longitude,$request->longitude);
                
                
                
            }else{
                $message = "Invalid Request";
            }
            $o_data = convert_all_elements_to_string($order->toArray());
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function accept_service_request(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required',
            //'amount'=>'required',
            //'service_charges'=>'required',
            //'accept_note'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::where('id', $request->service_request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->status == config('global.service_status_pending')){
                        DB::beginTransaction();
                        try{
                            $settings = SettingsModel::first();
                            $tax_percentage = 0;
                            if (isset($settings->tax_percentage)) {
                                $tax_percentage = $settings->tax_percentage;
                            }
                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_quote_accepted");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            //$item->amount = $request->amount;
                            //$item->service_charges = $request->service_charges;
                            // $total = $request->amount + $request->service_charges;
                            // $tax   = ($total * $tax_percentage) / 100;
                            // $item->tax = $tax;
                            // $item->total_amount = $tax + $total;
                            $item->accept_note = $request->accept_note??'';
                            $item->save();

                            // hide the store when he accept the order
                            $store = User::find($item->store_id);
                            $store->hide_profile = 1;
                            $store->save();
                            /// end

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            if($item->payment_method == PAYMENT_TYPE_CARD){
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
                            
                            $user = User::find($user_id);
                            $user->consicutive_reject_counter=0;
                            $user->save();
                            DB::commit();
                            $status = "1";
                            $message = "Quote Submited Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('service_request:seller ' . $request->service_request_id);
                                \Artisan::call('service_request:user ' . $request->service_request_id);
                            } else {
                                exec("php " . base_path() . "/artisan service_request:seller " . $request->service_request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service_request:user " . $request->service_request_id . " > /dev/null 2>&1 & ");
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "Request Already Accepted";
                    }

                }else{
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function reject_service_request(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::where('id', $request->service_request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->status == config('global.service_status_pending')){
                        DB::beginTransaction();
                        try{

                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_status_rejected");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Service Rejected Successfully";
                            exec("php ".base_path()."/artisan refund:service_request ".$request->service_request_id." > /dev/null 2>&1 & "); 
                            // if (config('global.server_mode') == 'local') {
                            //     \Artisan::call('service_request:seller ' . $request->service_request_id);
                            //     \Artisan::call('service_request:user ' . $request->service_request_id);
                            // } else {
                            //     exec("php " . base_path() . "/artisan service_request:seller " . $request->service_request_id . " > /dev/null 2>&1 & ");
                            //     exec("php " . base_path() . "/artisan service_request:user " . $request->service_request_id . " > /dev/null 2>&1 & ");
                            // }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant reject this service now";
                    }

                }else{
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No service found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function accept_quote(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::where('id', $request->service_request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->user_id == $user_id ){
                    if($order->status == config('global.service_quote_added')){
                        DB::beginTransaction();
                        try{

                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_quote_accepted");
                            $item->updated_at = gmdate('Y-m-d H:i:s');

                            $item->save();

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Quote Accepted Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('service_request:seller ' . $request->service_request_id);
                                \Artisan::call('service_request:user ' . $request->service_request_id);
                            } else {
                                exec("php " . base_path() . "/artisan service_request:seller " . $request->service_request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service_request:user " . $request->service_request_id . " > /dev/null 2>&1 & ");
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant perform this action";
                    }

                }else{
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No service found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function reject_quote(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::where('id', $request->service_request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->user_id == $user_id ){
                    if($order->status == config('global.service_quote_added')){
                        DB::beginTransaction();
                        try{

                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_quote_rejected");
                            $item->updated_at = gmdate('Y-m-d H:i:s');

                            $item->save();

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Quote Rejected Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('service_request:seller ' . $request->service_request_id);
                                \Artisan::call('service_request:user ' . $request->service_request_id);
                            } else {
                                exec("php " . base_path() . "/artisan service_request:seller " . $request->service_request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service_request:user " . $request->service_request_id . " > /dev/null 2>&1 & ");
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant perform this action";
                    }

                }else{
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No service found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function on_the_way_to_site(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::where('id', $request->service_request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->status == config('global.service_quote_accepted')){
                        DB::beginTransaction();
                        try{

                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_on_the_way");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Service Status Changed Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('service_request:seller ' . $request->service_request_id);
                                \Artisan::call('service_request:user ' . $request->service_request_id);
                            } else {
                                exec("php " . base_path() . "/artisan service_request:seller " . $request->service_request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service_request:user " . $request->service_request_id . " > /dev/null 2>&1 & ");
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant change status of  this service now";
                    }

                }else{
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No service found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function work_started(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::where('id', $request->service_request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->status == config('global.service_on_the_way')){
                        DB::beginTransaction();
                        try{
                            if($order->otp == $request->otp || !$request->otp){
                                $item = ServiceRequest::find($order->id);
                                $item->status = config("global.service_work_started");
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();
    
                                $order_history =  new ServiceRequestStatusDescription();
                                $order_history->service_request_id  = $item->id;
                                $order_history->status = $item->status;
                                $order_history->description = service_status($item->status);
                                $order_history->created_at = gmdate('Y-m-d H:i:s');
                                $order_history->updated_at = gmdate('Y-m-d H:i:s');
                                $order_history->save();
                                DB::commit();
                                $status = "1";
                                $message = "Service Status Changed Successfully";
                                if (config('global.server_mode') == 'local') {
                                    \Artisan::call('service_request:seller ' . $request->service_request_id);
                                    \Artisan::call('service_request:user ' . $request->service_request_id);
                                } else {
                                    exec("php " . base_path() . "/artisan service_request:seller " . $request->service_request_id . " > /dev/null 2>&1 & ");
                                    exec("php " . base_path() . "/artisan service_request:user " . $request->service_request_id . " > /dev/null 2>&1 & ");
                                }
                            }else{
                                $message = "Otp not matching";
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant change status of  this service now";
                    }

                }else{
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No service found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function work_completed(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required'

        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::where('id', $request->service_request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->status == config('global.service_work_started')){
                        DB::beginTransaction();
                        try{

                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_service_completed");
                            $item->complete_note = $request->note;
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->completed_on = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();

                            // show the store when work done
                            $store = User::find($item->store_id);
                            $store->hide_profile = 0;
                            $store->save();
                            /////
                            DB::commit();
                            $status = "1";
                            $message = "Service Status Changed Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('service_request:seller ' . $request->service_request_id);
                                \Artisan::call('service_request:user ' . $request->service_request_id);
                            } else {
                                exec("php " . base_path() . "/artisan service_request:seller " . $request->service_request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service_request:user " . $request->service_request_id . " > /dev/null 2>&1 & ");
                            }
                            exec("php " . base_path() . "/artisan create_charge:service_request " . $request->service_request_id . " > /dev/null 2>&1 & ");
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant change status of  this service now";
                    }

                }else{
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No service found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function init_service_strip_payment_old(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required'
            
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = ServiceRequest::where(['id'=>$request->service_request_id])->get();

            if($order->count() > 0){
                $order = $order->first();
                $amount_to_pay = $order->total_amount;
                $amount_to_pay = ceil($amount_to_pay);
                $response = array();
                $user=User::find($user_id);
                $data['client_reference_id'] = $order->service_invoice_id;
                $data['product'] = "Live Market";
                $data['description'] = "Product Purchase";
                $data['quantity'] = 1;
                $data['image'] = asset('/web_assets/images/logo-talents.png');
                $data['success_url'] = url('/') . '/payment_response/?sessio_id={CHECKOUT_SESSION_ID}&token=' . $order->service_invoice_id;
                $data['cancel_url'] = url('/') . '/payment_cancel?sessio_id={CHECKOUT_SESSION_ID}&token={$order->service_invoice_id}';
                $data['amount'] = $order->grand_total * 100;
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
                            'name' => 'livemarket app',
                            'address' => [
                                'line1' => 'address',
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
    public function init_service_strip_payment(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required'
            
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = ServiceRequest::where(['id'=>$request->service_request_id])->get();

            if($order->count() > 0){
                $order = $order->first();
                $amount_to_pay = $order->total_amount;
                $amount_to_pay = ceil($amount_to_pay);
                $invoice_id = (string)$order->service_invoice_id;
                $response = array();
                $user=User::find($user_id);
                
                $address = UserAdress::get_address_details($request->address_id);

                $url      = "https://secure.paytabs.sa/payment/request";
                 $post     = array(
                         "profile_id"=>(string)config('global.paytab_profile_id'), 
                         "tran_type"=>"sale",
                         "tran_class"=>"ecom",
                         "cart_id"=> $invoice_id,
                         "cart_description"=>"live market order purchase",
                         "cart_currency"=>config('global.default_currency_code'),
                         "cart_amount"=> (string) number_format($amount_to_pay, 2, '.', ''),
                         "callback"=>asset('paytabs/payment'),
                         "return"=>asset('paytabs/payment')
                     );
    
                 $header   = array("authorization:".config('global.paytab_auth_key')."","content-type:application/json");
    
                 $postdata = json_encode($post);
                 $o_data['transaction_data'] = $post;
                 $o_data['user_address'] = convert_all_elements_to_string($address->toArray());
                 
                 $o_data['payment_ref'] = $invoice_id;
                 $o_data['marchent_country_code'] = "SA";


                $status = "1";
                $message = "Reference generated";
                $o_data['ref_id'] = $invoice_id;
                //$o_data['invoice_id'] = $request->invoice_id;

            }else{
                $message = "invalid request";
            }
            //PaymentReport

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }

    public function complete_service_payment(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required',
            'payment_method'  => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::where('id', $request->service_request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->user_id == $user_id ){
                    $user_data = User::find($user_id);
                    if($order->status == config('global.service_work_completed')){
                        DB::beginTransaction();
                        try{
                            $proceed_next = TRUE;
                            if($request->payment_method == PAYMENT_TYPE_WALLET){
                                if($order->total_amount > $user_data->wallet_amount){
                                    $proceed_next = FALSE;
                                    $message = "You dont have enough amount in your wallet for direct purchase";
                                }
                            }
                            if($proceed_next == TRUE){
                                $item = ServiceRequest::find($order->id);
                                $item->status = config("global.service_payment_completed");
                                if($request->payment_method == 1 || $request->payment_method == PAYMENT_TYPE_WALLET){
                                    $item->status = config("global.service_service_completed");
                                }
                                $item->payment_method = $request->payment_method;
                                $item->address=$request->address_id??0;
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();

                                $order_history =  new ServiceRequestStatusDescription();
                                $order_history->service_request_id  = $item->id;
                                $order_history->status = $item->status;
                                $order_history->description = service_status($item->status);
                                $order_history->created_at = gmdate('Y-m-d H:i:s');
                                $order_history->updated_at = gmdate('Y-m-d H:i:s');
                                $order_history->save();
                                if($request->payment_method == PAYMENT_TYPE_WALLET){
                                    $user = User::find($user_id);
                                    $user->wallet_amount = $user->wallet_amount - $order->total_amount;
                                    if ($user->save()) {
                                        $data = [
                                            'user_id' => $user_id,
                                            'wallet_amount' => $order->total_amount,
                                            'pay_type' => 'debited',
                                            'pay_method' => PAYMENT_TYPE_WALLET,
                                            'description' => 'Service Payment Via Wallet for invoice #'.$item->service_invoice_id,
                                        ];
                                        wallet_history($data);
                                    }
                                }

                                DB::commit();
                                $status = "1";
                                $message = "Payment Completed Successfully";
                                if (config('global.server_mode') == 'local') {
                                    \Artisan::call('service_request:seller ' . $request->service_request_id);
                                    \Artisan::call('service_request:user ' . $request->service_request_id);
                                } else {
                                    exec("php " . base_path() . "/artisan service_request:seller " . $request->service_request_id . " > /dev/null 2>&1 & ");
                                    exec("php " . base_path() . "/artisan service_request:user " . $request->service_request_id . " > /dev/null 2>&1 & ");
                                    exec("php ".base_path()."/artisan invite_payment:distribute ".$request->service_request_id." service > /dev/null 2>&1 & ");
                                }
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant change status of  this service now";
                    }

                }else{
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No service found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function work_finished(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required',

        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::where('id', $request->service_request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->status == config('global.service_payment_completed')){
                        DB::beginTransaction();
                        try{

                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_service_completed");
                            $item->payment_note = $request->note;
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Service Finished Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('service_request:seller ' . $request->service_request_id);
                                \Artisan::call('service_request:user ' . $request->service_request_id);
                            } else {
                                exec("php " . base_path() . "/artisan service_request:seller " . $request->service_request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service_request:user " . $request->service_request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service:commission " . $request->service_request_id . " > /dev/null 2>&1 & ");
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant change status of  this service now";
                    }

                }else{
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No service found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function rate_service(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'service_request_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = ServiceRequest::where('id', $request->service_request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->user_id == $user_id ){
                    if($order->is_reviewed ==1){
                        $message = "You have already rated this service";
                    }else{
                        $rating = $request->rating;
                        $review = $request->review;

                        $item = ServiceRequest::find($request->service_request_id);
                        $item->rating = $rating;
                        $item->review = $review;
                        $item->is_reviewed = 1;
                        $item->updated_at = gmdate('Y-m-d H:i:s');
                        $item->save();

                        //find avg
                        $avg_select = ServiceRequest::where(['store_id'=>$item->store_id])->where('review','!=','')->avg('rating');
                        $count_select = ServiceRequest::where(['store_id'=>$item->store_id])->where('review','!=','')->count('id');
                        $vendor = User::find($item->store_id);
                        $vendor->rating = $avg_select;
                        $vendor->rated_users = $count_select;
                        $vendor->save();
                        $status =  "1";
                        $message = "You have successfully rated this service";
                    }


                }else{
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function get_provider_packages(REQUEST $request)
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
            $list = ProviderPackages::select(['id','package_name','no_of_days','price','description'])->orderBy('id','asc')->get();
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
    public function get_provider_package_details(REQUEST $request)
    {
        $status = "1";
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

            $user_id = $this->validateAccesToken($request->access_token);
            $list = ProviderPackages::select(['id','package_name','no_of_days','price','description'])->where('id','=',$request->package_id)->get();
            if($list->count() > 0){
                $status = "1";
                $message = "data fetcehd successfully";
                $data = $list->first();
                $settings = SettingsModel::first();
                $tax_percentage = 0;
                if (isset($settings->tax_percentage)) {
                    $tax_percentage = $settings->tax_percentage;
                }
                $tax = ($data->price * $tax_percentage/100);
                $grand_total = $tax + $data->price;
                $data->tax = $tax;
                $data->grand_total = $grand_total;
                $data->currency_code = config('global.default_currency_code');
                $o_data = convert_all_elements_to_string($data->toArray());
            }else{
                $message = "no data to list";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function subscription_payment_init(Request $request)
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
            $order = ProviderPackages::where(['id'=>$request->package_id])->get();

            if($order->count() > 0){
                $order = $order->first();
                $amount_to_pay = $order->price;
                $settings = SettingsModel::first();
                $tax_percentage = 0;
                if (isset($settings->tax_percentage)) {
                    $tax_percentage = $settings->tax_percentage;
                }
                $tax = ($amount_to_pay * $tax_percentage) / 100;
                $amount_to_pay = $amount_to_pay + $tax;
                $response = array();
                $user=User::find($user_id);
                $data['client_reference_id'] = $user_id.time();
                $data['product'] = "Live Market";
                $data['description'] = "Package Subscription";
                $data['quantity'] = 1;
                $data['image'] = asset('/web_assets/images/logo-talents.png');
                $data['success_url'] = url('/') . '/payment_response/?sessio_id={CHECKOUT_SESSION_ID}&token=' . $order->service_invoice_id;
                $data['cancel_url'] = url('/') . '/payment_cancel?sessio_id={CHECKOUT_SESSION_ID}&token={$order->service_invoice_id}';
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
                            'name' => 'livemarket',
                            'address' => [
                                'line1' => 'livemarket adddress',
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

    public function subscription_payment_complete(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'package_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = ProviderPackages::where(['id'=>$request->package_id])->get();

            if($order->count() > 0){
                $order = $order->first();
                DB::beginTransaction();
                try{
                    $amount_to_pay = $order->price;
                    $user = User::find($user_id);
                    $settings = SettingsModel::first();
                    $tax_percentage = 0;
                    if (isset($settings->tax_percentage)) {
                        $tax_percentage = $settings->tax_percentage;
                    }
                    $tax = ($amount_to_pay * $tax_percentage) / 100;
                    $amount_to_pay = $amount_to_pay + $tax;


                    $package = new ProviderPackageSubscriptionHistory();
                    $package->invoice_id = config('global.order_prefix')."SUB-".$user_id . time();
                    $package->user_id = $user_id;
                    $package->package_id = $request->package_id;
                    $package->no_of_days = $order->no_of_days;
                    $package->grand_total = $amount_to_pay;
                    $package->tax = $tax;
                    $exist_end_date = gmdate('Y-m-d');
                    if($user->pacakge_end_date != ''){
                        $exist_end_date = $user->pacakge_end_date;
                    }
                    $new_end_date = gmdate('Y-m-d', strtotime($exist_end_date. ' + '.$order->no_of_days.' days'));
                    $package->package_ending_date = $new_end_date;
                    $package->created_at = gmdate('Y-m-d H:i:s');
                    $package->updated_at = gmdate('Y-m-d H:i:s');
                    $package->save();

                    $user = User::find($user_id);
                    $user->pacakge_end_date = $new_end_date;
                    $user->active_package_id = $request->package_id;
                    $user->save();

                    DB::commit();
                    $status = "1";
                    $message = "Subscription Completed";
                    $o_data = convert_all_elements_to_string(ProviderPackageSubscriptionHistory::find($package->id)->toArray());
                //$o_data['invoice_id'] = $request->invoice_id;
                }catch(\Exception $e){
                    DB::rollback();
                    $message = "Transaction Faild: ".$e->getMessage();
                }

            }else{
                $message = "invalid request";
            }
            //PaymentReport

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    public function service_reviews(REQUEST $request)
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
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $limit = $request->limit??20;
            $page = $request->page??1;
            $offset = ($page-1) * $limit;

            $data = User::where(['users.id' => $user_id])->select(['id','name','email','dial_code','phone','user_image','rating','rated_users'])->get();
            if ($data->count() > 0) {
                $user = $data->first();
                $o_data['data'] = convert_all_elements_to_string($user->toArray());
                $review_list =  ServiceRequest::Where(['store_id'=>$user_id])->with(['user'=>function($q){
                    $q->select('id','name','user_image');
                }])
                ->select('id','rating','review','updated_at as review_date','user_id')
                ->where('review','!=','')
                ->skip($offset)->take($limit)
                ->get()->toArray();
                $o_data['data']['list'] = convert_all_elements_to_string($review_list);
                $o_data['pagination']['limit'] =(string)$limit;
                $o_data['pagination']['page'] =(string)$page;
                $status = "1";
                $message = "data fetched Successfully";
            } else {
                $message = "no data to show";
            }
        }

        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }


    public function all_reviews_list(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'nullable',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->getUserID($request->access_token);
            $limit = $request->limit??20;
            $page = $request->page??1;
            $offset = ($page-1) * $limit;
            if($request->store_id > 0){
                $user_id=$request->store_id;
            }

            $data = User::where(['users.id' => $user_id])->select(['id','name','email','dial_code','phone','user_image','rating','rated_users','user_type_id','activity_type_id'])->get();
            if ($data->count() > 0) {
                $user = $data->first();
                $o_data['data'] = convert_all_elements_to_string($user->toArray());
                $review_list = [];
                if($user->user_type_id == DRIVER_USER_TYPE_ID){
                    $first = UserDeligateServices::Where(['driver_id'=>$user_id])->with(['customer'=>function($q){
                        $q->select('id','name','user_image');
                    }])
                    ->select('id','rating','review','updated_at as review_date','user_id')
                    ->orderBy('id','desc')->where('is_rated','=',1);
                    $review_list =  OrderModel::Where(['driver_id'=>$user_id])->with(['customer'=>function($q){
                        $q->select('id','name','user_image');
                    }])
                    ->select('order_id as id','driver_rating as rating','driver_review as review','updated_at as review_date','user_id')
                    ->union($first)
                    ->orderBy('review_date','desc')
                    ->skip($offset)->take($limit)
                    ->get()->toArray();
                }else  if($user->user_type_id == 4){
                    if($user->activity_type_id == GYM_ACTIVITY_TYPE_ID){
                        $review_list =  GymSubscription::Where(['store_id'=>$user_id])->with(['customer'=>function($q){
                            $q->select('id','name','user_image');
                        }])
                        ->select('id','rating','review','updated_at as review_date','user_id')
                        ->where('review','!=','')
                        ->orderBy('updated_at','desc')
                        ->skip($offset)->take($limit)
                        ->get()->toArray();
                    }else{
                        $review_list =  ServiceRequest::Where(['store_id'=>$user_id])->with(['customer'=>function($q){
                            $q->select('id','name','user_image');
                        }])
                        ->select('id','rating','review','updated_at as review_date','user_id')
                        ->where('review','!=','')->where('review','!=',NULL)
                        ->orderBy('updated_at','desc')
                        ->skip($offset)->take($limit)
                        ->get()->toArray();
                    }
                }else  if($user->user_type_id == 1){
                    $first = UserTableBookings::Where(['store_id'=>$user_id])->with(['customer'=>function($q){
                        $q->select('id','name','user_image');
                    }])
                    ->select('id','rating','review','updated_at as review_date','user_id')
                    ->orderBy('id','desc')->where('is_rated','=',1);
                        $review_list =  OrderModel::Where(['store_id'=>$user_id])->with(['customer'=>function($q){
                            $q->select('id','name','user_image');
                        }])
                        ->select('order_id as id','store_rating as rating','store_review as review','updated_at as review_date','user_id')
                        ->where('store_review','!=',NULL)
                        ->union($first)
                        ->orderBy('review_date','desc')
                        ->skip($offset)->take($limit)
                        ->get()->toArray();
                }else  if($user->user_type_id == 2){
                    // $review_list = ReservationSellerRating::with(['customer' => function ($q) {
                    //     $q->select('id', 'name', 'user_image');
                    // }])->orderBy('updated_at','desc')->where(['vendor_id' => $user_id, 'status' => '1'])->select('id','ratings as rating','review','updated_at as review_date','user_id')->skip($offset)->take($limit)
                    // ->get()->toArray();
                    if($user->activity_type_id == GYM_ACTIVITY_TYPE_ID){
                        $review_list =  GymSubscription::Where(['store_id'=>$user_id,'is_rated'=>1])->with(['customer'=>function($q){
                            $q->select('id','name','user_image');
                        }])
                        ->select('id','rating','review','updated_at as review_date','user_id')
                        ->orderBy('updated_at','desc')
                        ->skip($offset)->take($limit)
                        ->get()->toArray();
                    }else{
                        $review_list = ReservationProductRating::with(['customer' => function ($q) {
                            $q->select('id', 'name', 'user_image');
                        }])->orderBy('reservation_product_ratings.updated_at','desc')->join('reservation_bookings','reservation_bookings.id','=','reservation_product_ratings.order_id')->where(['reservation_bookings.vendor_id' => $user_id])->select('reservation_product_ratings.id','ratings as rating','review','reservation_product_ratings.updated_at as review_date','reservation_product_ratings.user_id')->skip($offset)->take($limit)
                        ->get()->toArray();
                    }
                }
                foreach($review_list as $key=>$value){
                    if(isset($value['review_date'])){
                        //$review_list[$key]['review_date'] = get_date_in_timezone($value['review_date'],'d-m-Y H:i:s',$request->timezone??'Asia/Dubai');
                    }
                }
                $o_data['data']['list'] = convert_all_elements_to_string($review_list);
                $o_data['pagination']['limit'] =(string)$limit;
                $o_data['pagination']['page'] =(string)$page;
                $status = "1";
                $message = "data fetched Successfully";
            } else {
                $message = "no data to show";
            }
        }

        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
}
