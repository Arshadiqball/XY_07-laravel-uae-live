<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\StoreTableSlotes;
use App\Models\UserTableBookings;
use App\Models\TablePostions;
use Validator,DB;
use App\Models\SettingsModel;
use App\Models\UserAdress;
use App\Models\TempUserTableBooking;

class TableBookingController extends Controller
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

    public function get_slots(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $inputDate = $request->input('date');
        $convertedDate = convertArabicToEnglishNumbersIfNeeded($inputDate);
        $request->merge(['date' => $convertedDate]);
        
        $validator = Validator::make($request->all(), [
            'store_id' => 'required',
            'date'     => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->getUserId($request->access_token);
            $store_id = $request->store_id;
            $date     = $request->date;
            $day      = date('D',strtotime($date));
            $store_data = User::find($store_id);
            if($store_data->is_table_booking_available	== 1){
                $availablity = StoreTableSlotes::where(['store_id'=>$store_id,'is_available'=>1,'day'=>strtolower($day)])->get();
                if($availablity->count() > 0){
                    $availablity = $availablity->first();
                    $opening_hour = $availablity->time_from;
                    $opening_to   = $availablity->time_to;
                    $slot_minute = $store_data->slot_gap??30;
                    $slot_difference = $store_data->slot_difference??30;

                    $slots2=$slots = SplitTime($date." ".$opening_hour,$date." ".$opening_to,$slot_minute,$slot_difference);
                    array_pop($slots);
                    array_shift($slots2);
                    
                    
                    $slot_list = [];
                    // foreach($slots as $index=>$slot){
                    //     $slot_list[]=[
                    //         'slot_text' => $slot." - ".$slots2[$index],
                    //         'slot_from'=>$slot,
                    //         'slot_to' => $slots2[$index],
                    //         'is_available'=>"1"
                    //     ];
                    // }
                    //new
                    $StartTime    = strtotime ($date." ".$opening_hour); //Get Timestamp
                    $EndTime      = strtotime ($date." ".$opening_to);
                    
                    while ($StartTime <= $EndTime) //Run loop
                    {
                        $slot = date ("G:i", $StartTime);
                        $StartTime += ($slot_minute * 60);
                        $slot2 = date ("G:i", $StartTime);
                        $StartTime += ($slot_difference * 60);
                        //$booked_count = UserTableBookings::where(['store_id'=>$store_id,'booking_date'=>$date,'booking_status'=>config('global.table_booking_status_accepted'),'booking_from'=>$slot.":00",'booking_to'=>$slot2.":00"])->get()->sum('no_of_persons');
                        $booked_count = UserTableBookings::where(['store_id'=>$store_id,'booking_date'=>$date,'booking_from'=>$slot.":00",'booking_to'=>$slot2.":00"])->whereIn('booking_status',[config('global.table_booking_status_accepted'),config('global.table_booking_status_completed')])->get()->count();
                        $is_available="1";
                        if($booked_count >= $store_data->no_of_seats){ //$store_data->no_of_seats
                            $is_available="0";
                        }
                        $max_no_of_seats_can_be_selected=$store_data->no_of_seats-$booked_count;
                        
                        $slot_list[]=[
                            'slot_text' => $slot." - ".$slot2,
                            'slot_from'=>$slot,
                            'slot_to' => $slot2,
                            'is_available'=>$is_available,
                            'booked_count'=>(string)$booked_count,
                            'max_no_of_seats_can_be_selected'=>(string)$max_no_of_seats_can_be_selected
                        ];
                    }
                    //end
                    if(!empty($slot_list)){
                        $status = "1";
                        $message = "slots listing";
                        $o_data['slot_list'] = $slot_list;
                        $settings = SettingsModel::orderBy('id','desc')->get()->first();
                        $amount = $settings->table_booking_admin_charge + $settings->table_booking_store_charge;
                        
                        $tax_percentage = 0;
                        if (isset($settings->tax_percentage)) {
                            $tax_percentage = $settings->tax_percentage;
                        }
                        $service_charge = $amount;
                        $tax =  ($service_charge ) * ($tax_percentage/100);
                        
                        $grand_total = $service_charge + $tax;
                        $o_data['service_charge'] = (string)$service_charge;
                        $o_data['tax'] = (string)$tax;
                        $tip_amount = $request->tip_amount??0;
                        $o_data['tip_amount'] = (string)$tip_amount;
                        $o_data['grand_total'] = (string)($grand_total + $tip_amount);
                        $user = User::where(['id' => $user_id])->get()->first();
                        $o_data['wallet_balance'] = "0";
                        if($user){
                        $o_data['wallet_balance'] = (string)$user->wallet_amount??0;
                        }
                        $o_data['currency_code'] = (string)config('global.default_currency_code');
                        $o_data['max_no_of_seats_can_be_selected'] = (string)$store_data->no_of_seats;
                        
                        $show_caher_tip_section="0";
                        $d_store_id = $request->store_id;
                        if($d_store_id){
                            $casher = User::where(['parent_user_id'=>$d_store_id,'is_default_cashier'=>1])->get();
                            if($casher->count() > 0){
                                $show_caher_tip_section = "1";
                            }
                        }
                        $o_data['show_casher_tip_section'] = $show_caher_tip_section;
        
                    }else{
                        $message = "No slots to list";
                    }
                }else{
                    $message = "No slots available for this day";
                }
            }else{
                $message = "No booking availble for this store now";
            }
            
            
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    
    public function table_booking_payment_init(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'payment_type'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user = User::where(['id' => $user_id])->get()->first();
            $settings = SettingsModel::orderBy('id','desc')->get()->first();
            $amount = $settings->table_booking_admin_charge + $settings->table_booking_store_charge;
            $invoice_id = (string)"LM-TB-".time();
            $tax_percentage = 0;
            if (isset($settings->tax_percentage)) {
                $tax_percentage = $settings->tax_percentage;
            }
            
            $service_charge = $amount;
            $tax =  ($service_charge ) * ($tax_percentage/100);
            $tip_amount = $request->tip_amount??0;
            
            $grand_total = $service_charge + $tax + $tip_amount;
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
                    
                    $status = "1";
    
    
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function place_booking(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        
        $inputDate = $request->input('date');
        $convertedDate = convertArabicToEnglishNumbersIfNeeded($inputDate);
        $request->merge(['date' => $convertedDate]);
        
        
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'store_id' => 'required',
            'date'     => 'required',
            'no_of_person'=>'required',
            'booking_from'=>'required',
            'booking_to'  => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $settings = SettingsModel::orderBy('id','desc')->get()->first();
            $amount = $settings->table_booking_admin_charge + $settings->table_booking_store_charge;
            $admin_amount = $settings->table_booking_admin_charge;
            $store_amount = $settings->table_booking_store_charge;
            $invoice_id = (string)"LM-TB-".time();
            $tax_percentage = 0;
            if (isset($settings->tax_percentage)) {
                $tax_percentage = $settings->tax_percentage;
            }
            
            $service_charge = $amount;
            $tax =  ($service_charge ) * ($tax_percentage/100);
            
            $grand_total = $service_charge + $tax;
            
            $store_id = $request->store_id;
            $date     = $request->date;
            $day      = date('D',strtotime($date));
            $store_data = User::find($store_id);
            $no_of_person = $request->no_of_person;
            $booking_from = $request->booking_from;
            $booking_to   = $request->booking_to;

            $booking = new UserTableBookings();
            if($request->invoice_id==''){
                $booking->invoice_id = "LM-TB-".time();
            }else{
                $booking->invoice_id = $request->invoice_id??"LM-TB-".time();
            }
            $booking->user_id    = $user_id;
            $booking->store_id   = $store_id;
            $booking->no_of_persons = $no_of_person;
            $booking->booking_date  = $date;
            $booking->booking_from  = $booking_from;
            $booking->booking_to    = $booking_to;
            $booking->address_id    = $request->address_id;
            $booking->table_possition_id = $request->table_possition_id??0;
            $booking->description   = $request->description;
            $booking->service_charge = $service_charge;
            $booking->payment_method = $request->payment_type??1;
            $booking->tax = $tax;
            $booking->admin_amount = $admin_amount;
            $booking->store_amount = $store_amount;
            $booking->grand_total = $grand_total;
            $booking->transaction_ref = $request->transaction_ref;
            $booking->booking_otp   = generate_otp(3);
            $booking->created_at    = gmdate('Y-m-d H:i:s');
            $booking->updated_at    = gmdate('Y-m-d H:i:s');
            $booking->save();

            $status = "1";
            $message = "Booking Placed Successfully";
            if($request->payment_type == PAYMENT_TYPE_WALLET)
            {
               $users = User::find($user_id);
                $wallet_amount_used = $grand_total;
                if ($wallet_amount_used > 0) {
                    $users = User::find($user_id);
                    if ($users) {
                        $w_data = [
                            'user_id' => $users->id,
                            'wallet_amount' => $wallet_amount_used,
                            'pay_type' => 'debited',
                            'description' => 'Used for table booking',
                        ];
                        if (wallet_history($w_data)) {
                            $users->wallet_amount = $users->wallet_amount - $wallet_amount_used;
                            $users->save();
                        }
                    }
                } 
            }

            $o_data  = convert_all_elements_to_string(UserTableBookings::find($booking->id)->toArray());
            exec("php " . base_path() . "/artisan table_booking:user " . $booking->id . " > /dev/null 2>&1 & ");
            exec("php " . base_path() . "/artisan table_booking:store " . $booking->id . " > /dev/null 2>&1 & ");
            exec("php ".base_path()."/artisan refund:table ".$booking->id." > /dev/null 2>&1 & ");  
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    
    public function table_booking_payment_init_o_tab(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $inputDate = $request->input('date');
        $convertedDate = convertArabicToEnglishNumbersIfNeeded($inputDate);
        $request->merge(['date' => $convertedDate]);
        
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'store_id' => 'required',
            'date'     => 'required',
            'no_of_person'=>'required',
            'booking_from'=>'required',
            'booking_to'  => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $settings = SettingsModel::orderBy('id','desc')->get()->first();
            $amount = $settings->table_booking_admin_charge + $settings->table_booking_store_charge;
            $admin_amount = $settings->table_booking_admin_charge;
            $store_amount = $settings->table_booking_store_charge;
            $invoice_id = (string)"LM-TB-".time();
            $tax_percentage = 0;
            if (isset($settings->tax_percentage)) {
                $tax_percentage = $settings->tax_percentage;
            }
            
            $store_id = $request->store_id??0;
            $casher_user_id=0;
            if($store_id){
                $casher = User::where(['parent_user_id'=>$store_id,'is_default_cashier'=>1])->get();
                if($casher->count() > 0){
                    $casher_user_id = $casher->first()->id;
                }
            }
            
            $service_charge = $amount;
            $tax =  ($service_charge ) * ($tax_percentage/100);
            $tip_amount = $request->tip_amount??0;
            $grand_total = $service_charge + $tax + $tip_amount;
            
            $payment_by_wallet = 0;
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
                     'description'=>"Table Booking",
                     'metadata'=>[
                            'udf1'=>'Metadata 1'
                         ],
                      'reference'=>[
                            'transaction'=>"tbl_".time(),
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
                                'url'=>(string)url('/o_tab_table_post')
                            ],
                        'redirect'=>['url'=>(string)url('/o_tab_tablebooking_success')]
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
             
             
            
            $store_id = $request->store_id;
            $date     = $request->date;
            $day      = date('D',strtotime($date));
            $store_data = User::find($store_id);
            $no_of_person = $request->no_of_person;
            $booking_from = $request->booking_from;
            $booking_to   = $request->booking_to;

            $booking = new TempUserTableBooking();
            $booking->invoice_id = "LM-TB-".time();
            
            $booking->user_id    = $user_id;
            $booking->store_id   = $store_id;
            $booking->no_of_persons = $no_of_person;
            $booking->booking_date  = $date;
            $booking->booking_from  = $booking_from;
            $booking->booking_to    = $booking_to;
            $booking->address_id    = $request->address_id;
            $booking->table_possition_id = $request->table_possition_id??0;
            $booking->description   = $request->description;
            $booking->service_charge = $service_charge;
            $booking->payment_method = $request->payment_type??1;
            $booking->tax = $tax;
            $booking->admin_amount = $admin_amount;
            $booking->store_amount = $store_amount;
            $booking->grand_total = $grand_total;
            $booking->tip_amount = $request->tip_amount??0;
            $booking->booking_otp   = generate_otp(3);
            $booking->created_at    = gmdate('Y-m-d H:i:s');
            $booking->updated_at    = gmdate('Y-m-d H:i:s');
            $booking->o_tab_auth_id = $auth_id;
            $booking->casher_user_id = $casher_user_id;
            $booking->save();

            $status = "1";
            $message = "initate payment";
            $o_data['o_tab_transaction'] = $ret;
            $o_data['temp_order_id']= (string)$booking->id;

            
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function place_booking_o_tab(Request $request)
    {
        $status = "1";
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
            $booking_data= TempUserTableBooking::where(['id'=>$request->temp_order_id])->get();
            if($booking_data->count() == 0){
                $message = "invalid temp order id passed";
            }else{
                $booking_data=  $booking_data->first();

            $booking = new UserTableBookings();
           
            $booking->invoice_id = $booking_data->invoice_id;
            
            $booking->user_id    = $booking_data->user_id;
            $booking->store_id   = $booking_data->store_id;
            $booking->no_of_persons = $booking_data->no_of_persons;
            $booking->booking_date  = $booking_data->booking_date;
            $booking->booking_from  = $booking_data->booking_from;
            $booking->booking_to    =  $booking_data->booking_to;
            $booking->address_id    =$booking_data->address_id;
            $booking->table_possition_id = $booking_data->table_possition_id;
            $booking->description   = $booking_data->description;
            $booking->service_charge = $booking_data->service_charge;
            $booking->payment_method = $booking_data->payment_method;
            $booking->tax = $booking_data->tax;
            $booking->admin_amount = $booking_data->admin_amount;
            $booking->store_amount = $booking_data->store_amount;
            $booking->grand_total = $booking_data->grand_total;
            $booking->transaction_ref = $request->transaction_ref;
            $booking->booking_otp   = $booking_data->booking_otp;
            $booking->created_at    = gmdate('Y-m-d H:i:s');
            $booking->updated_at    = gmdate('Y-m-d H:i:s');
            $booking->o_tab_auth_id=$booking_data->o_tab_auth_id;
            $booking->tip_amount=$booking_data->tip_amount;
            $booking->casher_user_id=$booking_data->casher_user_id;
            $booking->save();

            $status = "1";
            $message = "Booking Placed Successfully";
            if($booking_data->payment_method == PAYMENT_TYPE_WALLET)
            {
               $users = User::find($user_id);
                $wallet_amount_used = $booking_data->grand_total;
                if ($wallet_amount_used > 0) {
                    $users = User::find($user_id);
                    if ($users) {
                        $w_data = [
                            'user_id' => $users->id,
                            'wallet_amount' => $wallet_amount_used,
                            'pay_type' => 'debited',
                            'description' => 'Used for table booking',
                        ];
                        if (wallet_history($w_data)) {
                            $users->wallet_amount = $users->wallet_amount - $wallet_amount_used;
                            $users->save();
                        }
                    }
                } 
            }

            $o_data  = convert_all_elements_to_string(UserTableBookings::find($booking->id)->toArray());
            exec("php " . base_path() . "/artisan table_booking:user " . $booking->id . " > /dev/null 2>&1 & ");
            exec("php " . base_path() . "/artisan table_booking:store " . $booking->id . " > /dev/null 2>&1 & ");
            exec("php ".base_path()."/artisan refund:table ".$booking->id." > /dev/null 2>&1 & ");  
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function my_bookings(Request $request)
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
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset = ($page - 1) * $limit;
            $list = UserTableBookings::with(['store' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            },'store.location_data','user' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            },'address'])->where(['user_id'=>$user_id])->orderBy('id','desc')->take($limit)->skip($offset)->get();
            if($list->count() > 0){
                $list = convert_all_elements_to_string($list->toArray());
                foreach($list as $key=>$value){
                    $list[$key]['booking_status_text'] = get_table_booking_status_text($value['booking_status']);
                }
                $o_data['list'] = $list;
                $message = "data fetched successfully";
            }else{
                $message = "no data to list";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function my_booking_details(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id'   => 'required'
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
            $list = UserTableBookings::with(['store' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            },'store.location_data','user' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            },'address','table_possition'])->where(['user_id'=>$user_id,'id'=>$request->booking_id])->get();
            if($list->count() > 0){
                $o_data = convert_all_elements_to_string($list->first()->toArray());
                $o_data['booking_status_text'] = get_table_booking_status_text($o_data['booking_status']);
                $o_data['booking_from'] = date('H:i',strtotime($o_data['booking_from']));
                $o_data['booking_to'] = date('H:i',strtotime($o_data['booking_to']));
                $o_data['booking_date'] = date('d-M-Y',strtotime($o_data['booking_date']));
                //$o_data['completed_on'] = date('d-M-Y h:iA',strtotime($o_data['completed_on']));
                $message = "data fetched successfully";
            }else{
                $message = "no data to list";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function my_received_bookings(Request $request)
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
            $page = $request->page??1;
            $limit = $request->limit??10;
            $offset = ($page - 1) * $limit;
            $list = UserTableBookings::with(['store' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            },'store.location_data','user' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            },'address','table_possition'])->where(['store_id'=>$user_id])->orderBy('id','desc')->take($limit)->skip($offset)->get();
            if($list->count() > 0){
                $list = convert_all_elements_to_string($list->toArray());
                foreach($list as $key=>$value){
                    $list[$key]['booking_status_text'] = get_table_booking_status_text($value['booking_status']);
                }
                $o_data['list'] = $list;
                $message = "data fetched successfully";
            }else{
                $message = "no data to list";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function my_received_booking_details(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id'   => 'required'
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
            $list = UserTableBookings::with(['store' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            },'store.location_data','user' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            },'address','table_possition'])->where(['store_id'=>$user_id,'id'=>$request->booking_id])->get();
            if($list->count() > 0){
                $o_data = convert_all_elements_to_string($list->first()->toArray());
                $o_data['booking_status_text'] = get_table_booking_status_text($o_data['booking_status']);
                $o_data['booking_from'] = date('H:i',strtotime($o_data['booking_from']));
                $o_data['booking_to'] = date('H:i',strtotime($o_data['booking_to']));
                $o_data['booking_date'] = date('d-M-Y',strtotime($o_data['booking_date']));
                //$o_data['completed_on'] = date('d-M-Y h:iA',strtotime($o_data['completed_on']));
                $message = "data fetched successfully";
            }else{
                $message = "no data to list";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function accept_table_booking(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id'   => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $store_data = User::find($user_id);
            $order = UserTableBookings::where(['id'=>$request->booking_id,'store_id'=>$user_id])->get();
            if($order->count() > 0){
                $order = $order->first();
                if($order->booking_status == config('global.table_booking_status_pending')){
                    $booked_list = UserTableBookings::where(['store_id'=>$user_id,'booking_date'=>$order->booking_date,'booking_status'=>config('global.table_booking_status_accepted'),'booking_from'=>$order->booking_from,'booking_to'=>$order->booking_to])->get();
                    // $booked_count=0;
                    // foreach($booked_list as $k){
                    //     $booked_count+=$k->no_of_persons;
                    // }
                    $booked_count=$booked_list->count();
                    
                    if($booked_count >= $store_data->no_of_seats){ //$store_data->no_of_seats
                       $message = "Maxmium no of booking accepted for this slot";
                    }else{
                            $item = UserTableBookings::find($request->booking_id);
                            $item->booking_status = config('global.table_booking_status_accepted');
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();
                            $status = "1";
                            $message = "Booking accepted successfully";
                            if($item->payment_method == PAYMENT_TYPE_CARD){
                                $paytab_input = array(
                                    "profile_id"=>(string)config('global.paytab_profile_id')  ,
                                    "tran_type"=> "capture",
                                    "tran_class"=> "ecom",
                                    "cart_id"=>$order->invoice_id,
                                    "cart_currency"=> (string)config('global.default_currency_code'),
                                    "cart_amount"=>$order->grand_total,
                                    "cart_description"=> 'booking complete for '.$order->invoice_id,
                                    "tran_ref"=>$order->transaction_ref
                                );
                               // $resp = paytab_init($paytab_input);
                            }
                            
                            $user = User::find($user_id);
                            $user->consicutive_reject_counter=0;
                            $user->save();
                            exec("php " . base_path() . "/artisan table_booking:user " . $item->id . " > /dev/null 2>&1 & ");
                            exec("php " . base_path() . "/artisan table_booking:store " . $item->id . " > /dev/null 2>&1 & ");
                            exec("php ".base_path()."/artisan create_charge:table_booking ".$item->id." > /dev/null 2>&1 & ");
                    }
                }else{
                    $message = "you cant change the status now";
                }
            }else{
                $message = "Invalid order";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function reject_table_booking(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id'   => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $order = UserTableBookings::where(['id'=>$request->booking_id,'store_id'=>$user_id])->get();
            if($order->count() > 0){
                $order = $order->first();
                if($order->booking_status == config('global.table_booking_status_pending')){
                    $item = UserTableBookings::find($request->booking_id);
                    $item->booking_status = config('global.table_booking_status_rejected');
                    $item->updated_at = gmdate('Y-m-d H:i:s');
                    $item->save();
                    $status = "1";
                    $message = "Booking rejected successfully";
                    // exec("php " . base_path() . "/artisan table_booking:user " . $item->id . " > /dev/null 2>&1 & ");
                    // exec("php " . base_path() . "/artisan table_booking:store " . $item->id . " > /dev/null 2>&1 & ");
                    exec("php ".base_path()."/artisan refund:table ".$request->booking_id." > /dev/null 2>&1 & "); 
                }else{
                    $message = "you cant change the status now";
                }
            }else{
                $message = "Invalid order";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function complete_table_booking(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id'   => 'required',
            'otp'          => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $order = UserTableBookings::where(['id'=>$request->booking_id,'store_id'=>$user_id])->get();
            if($order->count() > 0){
                $order = $order->first();
                if($order->booking_otp == $request->otp){
                    if($order->booking_status == config('global.table_booking_status_accepted')){
                        $item = UserTableBookings::find($request->booking_id);
                        $item->booking_status = config('global.table_booking_status_completed');
                        $item->updated_at = gmdate('Y-m-d H:i:s');
                        $item->completed_on = gmdate('Y-m-d H:i:s');
                        $item->save();
                        $status = "1";
                        $message = "Booking accepted successfully";
                        exec("php " . base_path() . "/artisan table_booking:user " . $item->id . " > /dev/null 2>&1 & ");
                        exec("php " . base_path() . "/artisan table_booking:store " . $item->id . " > /dev/null 2>&1 & ");
                        exec("php ".base_path()."/artisan invite_payment:distribute ".$item->id." table > /dev/null 2>&1 & ");
                        exec("php ".base_path()."/artisan distribut_casher_paymet_table:profit ".$item->id." > /dev/null 2>&1 & ");
                    }else{
                        $message = "you cant change the status now";
                    }
                }else{
                    $message = "invalid otp provided";
                }
            }else{
                $message = "Invalid order";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function add_table_review(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'booking_id'   => 'required',
            'rating'          => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $order = UserTableBookings::where(['id'=>$request->booking_id,'user_id'=>$user_id])->get();
            if($order->count() > 0){
                $order = $order->first();
                    if($order->booking_status == config('global.table_booking_status_completed')){
                        $item = UserTableBookings::find($request->booking_id);
                        $item->rating = $request->rating;
                        $item->updated_at = gmdate('Y-m-d H:i:s');
                        $item->review = $request->review;
                        $item->is_rated = 1;
                        $item->save();
                        $status = "1";
                        $message = __("messages.review_added_successfully");
                        
                        exec("php ".base_path()."/artisan bad_word:table_review ".$item->id." > /dev/null 2>&1 & ");
                        
                    }else{
                        $message = "Booking not completed yet";
                    }
                
            }else{
                $message = "Invalid order";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function get_table_positions(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $list = TablePostions::where(['status'=>1])->orderBy('position_name','asc')->get();
        if($list->count() > 0){
            $o_data['list'] = convert_all_elements_to_string($list->toArray());
            $message = "data fetched successfully";
        }else{
            $message = "no data to show";
            $status  = "0";
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
}
