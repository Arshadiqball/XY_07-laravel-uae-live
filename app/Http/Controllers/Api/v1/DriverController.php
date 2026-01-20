<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\UserFollow;
use App\Models\Post;
use App\Models\OrderModel;
use App\Models\ServiceRequest;
use App\Models\GymSubscription;
use App\Models\ReservationBooking;
use App\Models\ActivityType;
use App\Models\SettingsModel;
use App\Models\WholeSaleRequests;
use App\Models\UserDeligateServices;
use App\Models\UserTableBookings;
use App\Models\StoreTableSlotes;
use App\Models\DriverAllotedOrders;
use App\Models\ProfileImageChangeRequest;
use DB;
use Validator;


class DriverController extends Controller
{
    //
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
    public function my_profile(REQUEST $request)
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

            $data = User::where(['users.id' => $user_id])->with('bank_details','location_data','vehicle_data','active_accounts')->select(['id','name','email','dial_code','phone','user_image','user_device_token','firebase_user_key','dob','about_me','user_type_id','res_dial_code','banner_image','gender','hide_profile','rating','rated_users','wallet_amount','is_notifiable','my_refereal_code','activity_type_id','is_table_booking_available','verified','driver_verified','country_id','city_id','invite_amount_received'])->get();
            if ($data->count() > 0) {
                $user = $data->first();
                $o_data['data'] = convert_all_elements_to_string($user->toArray());
                $o_data['data']['request_count'] = (string)OrderModel::Where(['driver_id'=>$user_id])->get()->count();
                $o_data['data']['my_order_count'] = (string)OrderModel::Where(['user_id'=>$user_id])->get()->count();
                $o_data['data']['received_order_count'] = (string)0;
                $o_data['data']['currency_code'] = (string)config('global.default_currency_code');
                if($o_data['data']['bank_details'] == ''){
                    $o_data['data']['bank_details'] = (object)[];
                }
                if($o_data['data']['location_data'] == ''){
                    $o_data['data']['location_data'] = (object)[];
                }
                $o_data['data']['my_wallet_amount'] = (string)$o_data['data']['wallet_amount'];
                $o_data['data']['wallet_amount'] = (string)thousandsCurrencyFormat($o_data['data']['wallet_amount']);
                $o_data['data']['followers_count'] = (string)UserFollow::where(['follow_user_id'=>$user_id])->get()->count();
                $o_data['data']['following_count'] = (string)UserFollow::where(['user_id'=>$user_id])->get()->count();
                $o_data['data']['post_count'] = (string)Post::where(['user_id'=>$user_id])->get()->count();
                
                
                $o_data['data']['service_request_count'] = (string)ServiceRequest::Where(['user_id'=>$user_id])->get()->count();
                $o_data['data']['received_service_request_count'] = (string)ServiceRequest::Where(['store_id'=>$user_id])->get()->count();
                
                //subscription 
                $o_data['data']['gym_subscription_count'] = (string)GymSubscription::Where(['user_id'=>$user_id])->get()->count();
                $o_data['data']['received_gym_subscription_count'] = (string)GymSubscription::Where(['store_id'=>$user_id])->get()->count();
                
                //reservation 
                $o_data['data']['reservation_count'] = (string)ReservationBooking::Where(['user_id'=>$user_id])->get()->count();
                $o_data['data']['received_reservation_count'] = (string)ReservationBooking::Where(['vendor_id'=>$user_id])->get()->count();
                
                $o_data['data']['received_hotel_booking_count'] = (string)ReservationBooking::Where(['user_id'=>$user_id])->where('reservation_bookings.activity_type_id',ActivityType::HOTEL)->get()->count();
                
                $o_data['data']['ground_booking_count'] = (string)ReservationBooking::Where(['user_id'=>$user_id])->where('reservation_bookings.activity_type_id',ActivityType::PLAYGROUND)->get()->count();
                $o_data['data']['received_ground_booking_count'] = (string)ReservationBooking::Where(['user_id'=>$user_id])->where('reservation_bookings.activity_type_id',ActivityType::PLAYGROUND)->get()->count();
                
                $o_data['data']['chalet_booking_count'] = (string)ReservationBooking::Where(['user_id'=>$user_id])->where('reservation_bookings.activity_type_id',ActivityType::CHALET)->get()->count();
                $o_data['data']['received_chalet_booking_count'] = (string)ReservationBooking::Where(['vendor_id'=>$user_id])->where('reservation_bookings.activity_type_id',ActivityType::CHALET)->get()->count();
                
                $o_data['data']['deligate_request_count'] = (string)UserDeligateServices::where(['driver_id'=>$user_id])->get()->count();
                
                $o_data['data']['delivery_request_count'] =  (string)((int)$o_data['data']['deligate_request_count'] + (int)$o_data['data']['request_count']);

                $new_order= 0;
                $in_process = 0;
                if( $user->user_type_id == COMERCIAL_CENTER_USER_TYPE_ID  || $user->user_type_id == INDIVIDUAL_USER_TYPE_ID){
                    $new_order = OrderModel::Where(['store_id'=>$user_id,'status'=>config('global.order_status_pending')])->get()->count();
                    $in_process = OrderModel::Where(['store_id'=>$user_id])->whereIn('status',[config('global.order_status_accepted'),config('global.order_payment_completed'),config('global.order_status_ready_for_delivery'),config('global.order_status_driver_accepted'),config('global.order_status_dispatched')])->get()->count();
                }else if( $user->user_type_id == SERIVICE_PROVIDER_USER_TYPE_ID ){
                    $new_order = ServiceRequest::Where(['store_id'=>$user_id,'status'=>config('global.service_status_pending')])->get()->count();
                    $in_process = ServiceRequest::Where(['store_id'=>$user_id])->whereIn('status',[1,2,3,4])->get()->count();
                }else if( $user->user_type_id == WHOLESALER_USER_TYPE_ID ){
                    $new_order = WholeSaleRequests::Where(['store_id'=>$user_id,'status'=>config('global.wholesale_status_pending')])->get()->count();
                    $in_process = WholeSaleRequests::Where(['store_id'=>$user_id,'status'=>config('global.wholesale_quote_added')])->get()->count();
                }else if( $user->user_type_id == RESERVATION_USER_TYPE_ID ){
                    $new_order = ReservationBooking::Where(['vendor_id'=>$user_id,'status'=>0])->get()->count();
                    $in_process = ReservationBooking::Where(['vendor_id'=>$user_id])->whereIn('status',[2,3])->get()->count();

                    $new_gym = GymSubscription::Where(['store_id'=>$user_id,'subscription_status'=>config('global.gym_status_pending')])->get()->count();
                    $new_order = $new_order + $new_gym;
                }if( $user->user_type_id == DRIVER_USER_TYPE_ID ){
                    $my_data = User::with('vehicle_data')->find($user_id);
                    $driver_deligate_id = $my_data->vehicle_data->vehicle_type??'0';
                    $new_order = OrderModel::Where(function($q) use($driver_deligate_id,$user_id){
                        //$q->where(['driver_id'=>0,'orders.status'=>config('global.order_status_ready_for_delivery')]);
                        $q->whereIn('orders.order_id',DriverAllotedOrders::where(['order_status'=>config('global.driver_alloted_order_status_pending'),'driver_id'=>$user_id])->select('order_id'));
                    })->get()->count();
                    $in_process = OrderModel::Where(['driver_id'=>$user_id])->whereIn('status',[config('global.order_status_dispatched'),config('global.order_status_driver_accepted')])->get()->count();
                    $new_order2 = UserDeligateServices::Where(['driver_id'=>0,'service_status'=>config('global.deligate_status_waiting_for_confirmation')])->whereIn('user_deligate_services.id',DriverAllotedOrders::where(['order_status'=>config('global.driver_alloted_order_status_pending'),'driver_id'=>$user_id,'order_type'=>3])->select('order_id'))->get()->count();
                    $in_process2 = UserDeligateServices::Where(['driver_id'=>$user_id])->whereNotIn('service_status',[config('global.deligate_status_waiting_for_confirmation'),config('global.deligate_status_delivered'),config('global.deligate_status_cancelled'),config('global.deligate_status_rejected')])->get()->count();
                    $new_order= $new_order + $new_order2;
                    $in_process = $in_process + $in_process2;
                }
                $o_data['data']['new_order'] = (string) ($new_order > 0)?"1":"0";
                $o_data['data']['in_process'] = (string)$in_process;

                //table booking
                $o_data['data']['table_booking_count'] = (string)UserTableBookings::Where(['user_id'=>$user_id])->get()->count();
                $o_data['data']['received_table_booking_count'] = (string)UserTableBookings::Where(['store_id'=>$user_id])->get()->count();

                $table_booking_enabled = StoreTableSlotes::where(['store_id'=>$user_id])->get()->count();
                $o_data['data']['show_table_booking_enable_button'] = ($table_booking_enabled > 0)?"1":"0";

                $settings = SettingsModel::orderBy('id','desc')->get()->first();
                if($user->business_type_id == 1){
                    $amount = $settings->store_referal_amount;
                }else{
                    $amount = $settings->individual_referal_amount;
                }

                //$referel_text = 'Give this code to friends or someone, and after the first request , they will receive '.$amount.' '.config("global.default_currency_code").' in their wallet and '.$amount.' '.config("global.default_currency_code").' in your wallet within 8 hours';
                $referel_text  =  __('messages.refferel_text', [
                        'amount' => $amount,
                        'currency' => config("global.default_currency_code"),
                    ]);
                
                $o_data['data']['referel_text'] = $referel_text;
                $o_data['data']['currency'] = config("global.default_currency_code");
                $o_data['data']['referel_amount'] =$amount;
                
                //profile pic chage allowed check
                
                $profile_rq_check= ProfileImageChangeRequest::where(['user_id'=>$user_id,'status'=>1])->get()->count();
                $allow_profile_pic_upload = "0";
                if($profile_rq_check > 0){
                    $allow_profile_pic_upload = "1";
                }
                
                $o_data['data']['allow_profile_pic_upload'] = (string)$allow_profile_pic_upload;
                
                
                $invited_users_count = User::where(['refered_by'=>$user_id])->get()->count();
                $o_data['data']['invited_users_count'] = (string)$invited_users_count;
                
                $status = "1";
                $message = "data fetched Successfully";
            } else {
                $message = "no data to show";
            }
        }

        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function my_reviews(REQUEST $request)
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
                // $review_list =  OrderModel::Where(['driver_id'=>$user_id])->with(['customer'=>function($q){
                //     $q->select('id','name','user_image');
                // }])
                // ->select('order_id','driver_rating','driver_review','updated_at as review_date','user_id')
                // ->orderBy('order_id','desc')
                // ->skip($offset)->take($limit)
                // ->get()->toArray();
                $first = UserDeligateServices::Where(['driver_id'=>$user_id])->with(['customer'=>function($q){
                        $q->select('id','name','user_image');
                    }])
                    ->select('id','rating','review','updated_at as review_date','user_id')
                    ->orderBy('id','desc')->where('is_rated','=',1);
                    $review_list =  OrderModel::Where(['driver_id'=>$user_id])->where(function($a){
                        $a->where('driver_rating','!=',0)->orWhere('driver_review','!=','');
                    })->with(['customer'=>function($q){
                        $q->select('id','name','user_image');
                    }])
                    ->select('order_id as id','driver_rating as rating','driver_review as review','updated_at as review_date','user_id')
                    ->union($first)
                    ->orderBy('review_date','desc')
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
    
    public function request_profile_pic_change(REQUEST $request)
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
            
            
            $check_already_placed = ProfileImageChangeRequest::where(['user_id'=>$user_id,'status'=>0])->get();
            if($check_already_placed->count() > 0){
                $message = "You have already placed one request let the admin confirm your request";
            }else{
                $item=new ProfileImageChangeRequest();
                $item->user_id = $user_id;
                $item->status = 0;
                $item->created_at = gmdate('Y-m-d H:i:s');
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();
                $status = "1";
                $message = "Request placed successfully please wait for admin to approve";
            }
        }

        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
}
