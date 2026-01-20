<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ReservationProduct;
use App\Models\ReservationProductContent;
use App\Models\ReservationBooking;
use App\Models\ReservationProductRating;
use App\Models\ReservationBookingPayment;
use App\Models\AccountType;
use App\Models\ActivityType;
use App\Models\Facility;
use App\Models\VendorModel;
use App\Models\User;
use Validator;
use DB;

class ChaletManagementController extends Controller
{

    private function validateAccesToken($access_token)
    {
        $user = User::where(['user_access_token' => $access_token])->get();

        if ($user->count() == 0) {
            http_response_code(401);
            echo json_encode([
                'status' => "0",
                'message' => 'Invalid login',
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
                    'message' => 'Invalid login',
                    'oData' => [],
                    'errors' => (object) [],
                ]);
                exit;
                return response()->json([
                    'status' => "0",
                    'message' => 'Invalid login',
                    'oData' => [],
                    'errors' => (object) [],
                ], 401);
                exit;
            }
        }
    }


    public function chalets_list(Request $request)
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
        }else{

            $user_id = $this->validateAccesToken($request->access_token);


            $limit = isset($request->limit) ? $request->limit : 10;
            $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

            $where['status'] = 1;
            $where['activity_type_id']  = 6;
            $where['vendor_id']  = $user_id;

            $filter['search_text']      = $request->search_text;
            $products = ReservationProduct::select('id','name','primary_image','description','price_type','price','facilities')->where($where);

            if (isset($filter['search_text']) && $filter['search_text']) {
                $srch = $filter['search_text'];
                $products->whereRaw("(name ilike '%$srch%')");
            }

            if($limit !="") {
                $products->limit($limit)->skip($offset);
            }

            $products->orderBy('created_at','desc');
            $list = $products->get();
            if($list->count() > 0){
                $list = $list->map(function ($item) use($request) {
                    $item->created_at = get_date_in_timezone($item->created_at, 'Y-m-d H:i:s', $request->timezone);
                    $item->created_at_format = get_date_in_timezone($item->created_at, 'd M Y h:iA', $request->timezone);
                    $item->completed_on = get_date_in_timezone($item->completed_on, 'd M Y h:iA', $request->timezone);
                    return $item;
                });
            }
            $o_data['list'] = $list;
            $o_data['currency_code'] =  config('global.default_currency_code');
            $o_data = convert_all_elements_to_string($o_data);
        }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }

        /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function chalets_show(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'id' => 'required'
        ]);
        $id = $request->id;

        if ($validator->fails()) {

            return response()->json([
                'status' => "0",
                'message' => "Validation error occured",
                'errors' => (object) $validator->messages(),
            ], 200);
        }


        $user_id = $this->validateAccesToken($request->access_token);
        $product = ReservationProduct::where('vendor_id',$user_id)->where('id',$id)->first();

        if (empty($product)) {

            $message = "Product not found";
            return response()->json([
                'status' => "0",
                'message' => $message,
                'errors' => (object) $errors,
            ], 200);

        }
        else{

            $data['id'] = $product->id;
            $data['name'] = $product->name;
            $data['description'] = $product->description;
            $data['primary_image'] = $product->primary_image;
            $data['cover_image'] = $product->cover_image;
            $data['address'] = $product->address;
            $data['facilities'] = $product->facilities;
            $data['currency_code'] =  config('global.default_currency_code');
            $data['gallery'] = array();
            $data['vendor']['id'] = $product->vendor->id;
            $data['vendor']['name'] = $product->vendor->name;
            $data['ratings'] = $product->ratings->where('status',1)->avg('ratings') ?? 0;
            $data['ratings'] = floor($data['ratings'] * 10) / 10;
            $data['price_type'] = $product->price_type;
            $data['price'] = $product->price;
            $data['service_charges'] = $product->service_charges;
            $data['tax_charges'] = $product->tax_charges;
            $data['tip_amount'] = $product->tip_amount;

            if(count($product->content) > 0){
                foreach($product->content as $image_index => $content){
                    $data['gallery'][] = array(
                            'type' => $content->content_type,
                            'content' => $content->content
                        );
                }
            }

            $where['status'] = 1;
            $where['activity_type_id']  = 6;
            $where['vendor_id']  = $user_id;

            $products = ReservationProduct::select('id','name','primary_image','description','price_type','price','facilities')->where($where);

            $list = $products->inRandomOrder()->limit(5)->get();

            $o_data['product'] = $data;
            $o_data['list'] = $list;
            $o_data = convert_all_elements_to_string($o_data);
        }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);

    }


    public function booking_list(Request $request){

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $limit = isset($request->limit) ? $request->limit : 10;
        $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'timezone'               => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);

            $product_ids = ReservationProduct::where('vendor_id','=',$user_id)->pluck('id');

            if(count($product_ids) > 0){
                $product_ids = $product_ids->toArray();
            }else{
                $product_ids = [];
            }

            $reservation_bookings = ReservationBooking::where('reservation_bookings.activity_type_id',6)
                        ->whereIn('reservation_bookings.reservation_product_id',$product_ids)
                        ->select('reservation_bookings.id as id','reservation_bookings.booking_id as booking_id','reservation_bookings.start_date_time','reservation_bookings.total_amount as total_amount',
                            'reservation_bookings.status as booking_status',
                            'reservation_bookings.created_at as created_at',
                            'reservation_bookings.start_date_time', 'reservation_bookings.is_paid')
                        ->addSelect(['user_name' => User::select('name')
                        ->whereColumn('reservation_bookings.user_id', 'users.id')
                        ->limit(1)])
                        ->addSelect(['user_image' => User::select('user_image')
                        ->whereColumn('reservation_bookings.user_id', 'users.id')
                        ->limit(1)])
                        ->orderBy('reservation_bookings.id','desc');

                        if(isset($request->booking_status)){
                            $reservation_bookings->where('reservation_bookings.status',$request->booking_status);
                        }

                        if($limit !="") {
                            $reservation_bookings->limit($limit)->skip($offset);
                        }
                        if($request->order_status  != ''){
                            if(is_numeric($request->order_status)){
                                $reservation_bookings = $reservation_bookings->where(['status'=>$request->order_status]);
                            }else{
                                $status_list = explode(",",$request->order_status);
                                $reservation_bookings = $reservation_bookings->whereIn('status',$status_list);
                            }
                        }



            $reservation_bookings = $reservation_bookings->get()->map(function ($item) use($request) {
                $item->user_image =  get_uploaded_image_url($item->user_image, 'user_image_upload_dir', 'placeholder.png');

                $item->booking_status_number = $item->booking_status;

                if($item->booking_status_number == 2){

                    $item->booking_status = 'Reserved';
                }else{
                    $item->booking_status = reservation_status($item->booking_status);
                }

                //$item->created_at = api_date_in_timezone($item->created_at, 'd M Y h:iA', $request->timezone);
                $item->created_at_format = api_date_in_timezone($item->created_at, 'd M Y h:iA', $request->timezone);
                $item->is_paid = get_payment_status($item->is_paid);
                return $item;
            });
            $status = "1";
            $o_data['list'] = $reservation_bookings->toArray();
            $o_data['currency_code'] =  config('global.default_currency_code');
            $o_data = convert_all_elements_to_string($o_data);

        }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);

    }

    public function booking_show(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
            'id'                     => 'required'  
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
                            'reservation_bookings.reservation_product_id')
                        ->addSelect(['activity_type' => ActivityType::select('name')
                        ->whereColumn('reservation_bookings.activity_type_id', 'activity_type.id')
                        ->limit(1)])
                        ->addSelect(['user_name' => User::select('name')
                        ->whereColumn('reservation_bookings.user_id', 'users.id')
                        ->limit(1)])
                        ->addSelect(['user_image' => User::select('user_image')
                        ->whereColumn('reservation_bookings.user_id', 'users.id')
                        ->limit(1)])
                        ->addSelect(['dial_code' => User::select('dial_code')
                        ->whereColumn('reservation_bookings.user_id', 'users.id')
                        ->limit(1)])
                        ->addSelect(['phone' => User::select('phone')
                        ->whereColumn('reservation_bookings.user_id', 'users.id')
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
            $reservation_booking['user_image'] = get_uploaded_image_url($reservation_booking['user_image'], 'user_image_upload_dir', 'placeholder.png');

            $reservation_booking['booking_status_number'] = $reservation_booking['booking_status'];

            if($reservation_booking['booking_status'] == 2){

                $reservation_booking['booking_status'] = 'Reserved';
            }else{
                $reservation_booking['booking_status'] = reservation_status($reservation_booking['booking_status']);
            }


            $reservation_booking['phone'] = '+'.$reservation_booking['dial_code']." ".$reservation_booking['phone'];

            $reservation_booking['payment_mode_text'] = "";
            if($reservation_booking['is_paid'] == "1"){

                if($reservation_booking['payment_mode'] == "2"){
                    $reservation_booking['payment_mode_text'] = "CARD";
                }else{
                    $reservation_booking['payment_mode_text'] = "WALLET";
                }

            }

            $reservation_booking['is_paid'] = get_payment_status($reservation_booking['is_paid']);

            $product = ReservationProduct::where(['id' => $reservation_booking['reservation_product_id'],'vendor_id' => $user_id])->first();

            $reservation_booking['schedule'] = (date('d M Y h:iA',strtotime($reservation_booking['start_date_time']))." - ".date('d F Y',strtotime($reservation_booking['end_date_time'])));

            //$reservation_booking['created_at'] = date('d M Y h:iA',strtotime($reservation_booking['created_at']));

            if (empty($product)) {

                $message = "Invalid Booking";
                return response()->json([
                    'status' => "0",
                    'message' => $message,
                    'errors' => (object) $errors,
                ], 200);

            }

            $data['product_id'] = $product->id;
            $data['product_name'] = $product->name;
            $data['primary_image'] = $product->primary_image;
            $data['product_price'] = $product->price;
            $data['address'] = $product->address;
            $data['latitude'] = $product->latitude;
            $data['longitude'] = $product->longitude;
            $data['facilities'] = $product->facilities;
            $data['currency_code'] =  config('global.default_currency_code');
            $data['ratings'] = $product->ratings->where('status',1)->avg('ratings') ?? 0;
            $data['ratings'] = floor($data['ratings'] * 10) / 10;
            $o_data['booking'] = $reservation_booking;
            $o_data['remaining'] = getRemainingDaysToGOChaletBooking($reservation_booking['start_date_time']);
            $o_data['product'] = $data;

        }
        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);

    }

    public function booking_response(Request $request){

        $status = "1";
        $message = "";
        $o_data = (object) [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'          => 'required',
            'booking_id'            => 'required',
            'status'                => 'required',
        ]);

        if ($validator->fails()) {

            return response()->json([
                'status' => "0",
                'message' => "Validation error occured",
                'errors' => $validator->messages(),
            ], 200);

        }


        $user_id = $this->validateAccesToken($request->access_token);
        $reservation_booking = ReservationBooking::find($request->booking_id);

        if (empty($reservation_booking)) {

            $message = "Booking not found";
            return response()->json([
                'status' => "0",
                'message' => $message,
                'errors' => (object) $errors,
            ], 200);

        }else{

            if($request->status == 1){
                $check=ReservationBooking::where(['reservation_product_id'=>$reservation_booking->reservation_product_id,'start_date_time'=>$reservation_booking->start_date_time])->whereIn('status',[config('global.booking_status_wait_for_schedule'),config('global.booking_status_completed'),config('global.booking_status_reserved')])->get();
                if($check->count() > 0){
                    $message = "Already accepted booking for this date";
                    return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
                }else{
                    $reservation_booking->status = config('global.booking_status_wait_for_schedule');
                    $message = "Booking Request accepted successfully";
                }
            }
            else if($request->status == 5){
                $reservation_booking->status = config('global.booking_status_rejected');
                $message = "Booking Request rejected successfully";
            }else{
                return response()->json([
                    'status' => "0",
                    'message' => 'Invalid status',
                    'errors' => (object) $errors,
                ], 200);
            }

            $reservation_booking->save();

            if($reservation_booking){
                if($request->status == 5){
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
                }
                $status = "1";
                if (config('global.server_mode') == 'local') {
                    \Artisan::call('chalet_management_booking:management ' . $reservation_booking->id);
                    \Artisan::call('chalet_user_booking:user ' . $reservation_booking->id);
                } else {
                    exec("php " . base_path() . "/artisan chalet_management_booking:management " . $reservation_booking->id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan chalet_user_booking:user " . $reservation_booking->id . " > /dev/null 2>&1 & ");
                }

            }

        }

        $o_data = convert_all_elements_to_string($o_data);
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }

    public function booking_verification_code(Request $request){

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

            // if(ReservationBooking::where('id',$request->id)->where('user_code_verified','0')->exists()){

            //     return response()->json([
            //         'status' => "0",
            //         'message' => "User code is not verified",
            //         'errors' => $validator->messages(),
            //     ], 200);

            // }

            //$update = ReservationBooking::where('id',$request->id)->where('vendor_code',$request->code)->where('user_code_verified','1')->update(['status' => '4','completed_on' => gmdate('d M Y h:i A')]);
            $update = ReservationBooking::where('id',$request->id)->where('user_code',$request->code)->update(['status' => '4','completed_on' => gmdate('d M Y h:i A')]);
            if($update){

                if (config('global.server_mode') == 'local') {
                    \Artisan::call('chalet_management_booking:management ' . $request->id);
                    \Artisan::call('chalet_user_booking:user ' . $request->id);
                } else {
                    exec("php " . base_path() . "/artisan chalet_management_booking:management " . $request->id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan chalet_user_booking:user " . $request->id . " > /dev/null 2>&1 & ");
                }
                exec("php " . base_path() . "/artisan create_charge:chalet " . $request->id . " > /dev/null 2>&1 & ");
                exec("php ".base_path()."/artisan distribut_casher_paymet_reservation:profit ".$request->id." > /dev/null 2>&1 & ");
                exec("php ".base_path()."/artisan invite_payment:distribute ".$request->id." chalet > /dev/null 2>&1 & ");

                $status = "1";
                $message = "Booking Completed";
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


    public function profile_details(Request $request){

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token'           => 'required',
        ]);

        if ($validator->fails()) {

            return response()->json([
                'status' => "0",
                'message' => "Validation error occured",
                'errors' => $validator->messages(),
            ], 200);

        }
        else {

            $user_id = $this->validateAccesToken($request->access_token);

            $product_ids = ReservationProduct::where('vendor_id',$user_id)->pluck('id');

            if(count($product_ids) > 0){
                $product_ids = $product_ids->toArray();
            }else{
                $product_ids = [];
            }
            $data['bookings'] = ReservationBooking::where('reservation_bookings.activity_type_id',6)
                        ->whereIn('reservation_bookings.reservation_product_id',$product_ids)
                        ->where('status',4)
                        ->where('is_paid','1')
                        ->count();

            $data['ratings'] = ReservationProductRating::whereIn('reservation_product_ratings.reservation_product_id',$product_ids)
                ->where('status',1)->avg('ratings');

            $data['ratings'] = floor($data['ratings'] * 10) / 10;

            $data['balance'] = ReservationBooking::where('reservation_bookings.activity_type_id',6)
                        ->whereIn('reservation_bookings.reservation_product_id',$product_ids)
                        ->where('status',4)
                        ->where('is_paid','1')
                        ->sum('total_amount');
            $data['currency_code'] =  config('global.default_currency_code');

            $status = "1";
            $o_data = convert_all_elements_to_string($data);
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
        }

        public function review_list(Request $request){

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
            }else{

                $user_id = $this->validateAccesToken($request->access_token);

                $product_ids = ReservationProduct::where('vendor_id',$user_id)->pluck('id');

                if(count($product_ids) > 0){
                    $product_ids = $product_ids->toArray();
                }else{
                    $product_ids = [];
                }

                $limit = isset($request->limit) ? $request->limit : 10;
                $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

                $reviews = ReservationProductRating::select('users.name as user_name','reservation_product_ratings.ratings','reservation_product_ratings.review','reservation_product_ratings.created_at as posted_at')
                    ->join('users','users.id','=','reservation_product_ratings.user_id')
                    ->whereIn('reservation_product_ratings.reservation_product_id',$product_ids)
                    ->orderBy('reservation_product_ratings.id','desc');

                if($limit !="") {
                    $reviews->limit($limit)->skip($offset);
                }


                $data['list'] = $reviews->get();

                $data['total_number_reviews'] =  ReservationProductRating::whereIn('reservation_product_ratings.reservation_product_id',$product_ids)
                    ->count();

                $data['ratings'] = ReservationProductRating::whereIn('reservation_product_ratings.reservation_product_id',$product_ids)
                ->where('status',1)->avg('ratings');

                $data['ratings'] = floor($data['ratings'] * 10) / 10;

                $status = "1";
                $o_data = convert_all_elements_to_string($data);
            }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }


    public function balance_list(Request $request){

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
        }else{

            $user_id = $this->validateAccesToken($request->access_token);

            $product_ids = ReservationProduct::where('vendor_id',$user_id)->pluck('id');

            if(count($product_ids) > 0){
                $product_ids = $product_ids->toArray();
            }else{
                $product_ids = [];
            }

            $limit = isset($request->limit) ? $request->limit : 10;
            $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

            $bookings = ReservationBooking::where('reservation_bookings.activity_type_id',6)
                        ->select('booking_id','total_amount','created_at','is_paid')
                        ->whereIn('reservation_bookings.reservation_product_id',$product_ids)
                        ->where('status',4)
                        ->orderBy('reservation_bookings.id','desc');

            if($limit !="") {
                $bookings->limit($limit)->skip($offset);
            }

            $bookings = $bookings->get()->map(function ($item) use($request) {

                $item->is_paid = $item->is_paid == "1"?'Credited':'';
                return $item;
            });

            $data['list'] = $bookings->toArray();
            $data['balance'] = ReservationBooking::where('reservation_bookings.activity_type_id',6)
                        ->whereIn('reservation_bookings.reservation_product_id',$product_ids)
                        ->where('status',4)
                        ->where('is_paid','1')
                        ->sum('total_amount');

            $data['currency_code'] =  config('global.default_currency_code');
            $status = "1";
            $o_data = convert_all_elements_to_string($data);
        }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }

    public function profile_show(Request $request){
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


            $user_id = validateAccesToken($request->access_token);
            $vendor_id = $user_id;
            $vendor = VendorModel::where('id',$user_id)->where('activity_type_id',6)->first();

            if(empty($vendor)){

                $message = "Vendor not found";
                return response()->json([
                    'status' => "0",
                    'message' => $message,
                    'errors' => (object) $errors,
                ], 200);
            }

            $status = "1";
            $product_ids = ReservationProduct::where('vendor_id',$user_id)->pluck('id');

            if(count($product_ids) > 0){
                $product_ids = $product_ids->toArray();
            }else{
                $product_ids = [];
            }

            $data['name'] = $vendor->name;
            $data['user_image'] = $vendor->user_image;
            $data['banner_image'] = $vendor->banner_image;
            $data['banner_image'] = $vendor->banner_image;
            $data['user_location'] = $vendor->user_location->location_name;
            $data['vendor_id'] = $vendor->id;

            $data['ratings'] = ReservationProductRating::whereIn('reservation_product_ratings.reservation_product_id',$product_ids)
                ->where('status',1)->avg('ratings');

            $data['new_bookings'] = ReservationBooking::where('reservation_bookings.activity_type_id',6)->whereIn('reservation_bookings.reservation_product_id',$product_ids)
                        ->where('status',0)->count();

            $data['reserved_bookings'] = ReservationBooking::where('reservation_bookings.activity_type_id',6)->whereIn('reservation_bookings.reservation_product_id',$product_ids)
                        ->where('status',2)->count();


            $data['ratings'] = floor($data['ratings'] * 10) / 10;

            $o_data = $data;

        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }
}
