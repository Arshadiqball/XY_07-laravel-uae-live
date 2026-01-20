<?php

namespace App\Http\Controllers\Api\v1;

use DB;
use App\Models\User;
use App\Models\Facility;
use App\Models\AccountType;
use App\Models\VendorModel;
use App\Models\ActivityType;
use Illuminate\Http\Request;
use App\Models\ReservationBooking;
use App\Models\ReservationProduct;
use App\Http\Controllers\Controller;
use App\Models\ReservationProductLike;
use App\Models\ReservationProductRating;
use App\Models\ReservationProductContent;
use Illuminate\Support\Facades\Validator;
use Carbon\CarbonPeriod;

class ReservationsProductController extends Controller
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

    private function getUserID($access_token)
    {
        $user = User::where(['user_access_token' => $access_token])->get();

        if ($user->count() == 0) {
            return 0;

        } else {
            $user = $user->first();
            if ($user != null) { //$user->active == 1
                return $user->id;
            } else {
                return 0;
            }
        }
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function chalets_list(Request $request)
    {

        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'vendor_id'    => 'required'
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
            $filter['search_text']      = $request->search_text;
            $filter['vendor_id']        = $request->vendor_id;

            $user_id = $this->validateAccesToken($request->access_token);
            $products = ReservationProduct::select('id','name','primary_image','description','price_type','price','facilities')->where($where);

            if (isset($filter['search_text']) && $filter['search_text']) {
                $srch = $filter['search_text'];
                $products->whereRaw("(name ilike '%$srch%')");
            }

            if (isset($filter['vendor_id']) && $filter['vendor_id']) {
                $products->where('vendor_id', $filter['vendor_id']);
            }

            if($limit !="") {
                $products->limit($limit)->skip($offset);
            }

            $products->orderBy('created_at','desc');
            $list = $products->get();
            
            $seller = VendorModel::with(['user_location','activityType'=>function($q){
                 $q->select('id','name');
            }])
            ->where(['id'=>$request->vendor_id])->select('id','user_image','name','email','phone','dial_code','about_me','rating','rated_users','banner_image','user_type_id','activity_type_id','hide_profile')->get()->first();

            $o_data['list'] = $list;
            $o_data['currency_code'] =  config('global.default_currency_code');
            $o_data['seller'] = $seller->toArray();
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
            'access_token' => 'nullable',
            'id'           => 'required'
        ]);

        $id = $request->id;

        if ($validator->fails()) {

            return response()->json([
                'status' => "0",
                'message' => "Validation error occured",
                'errors' => (object) $validator->messages(),
            ], 200);
        }


        $user_id = $this->getUserID($request->access_token);
        $product = ReservationProduct::find($id);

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
            $data['price_type'] = $product->price_type;
            $data['price'] = $product->price;
            $data['service_charges'] = $product->service_charges;
            $data['tax_charges'] = $product->tax_charges;
            if($user_id){
                $data['isLiked'] = $product->isLiked($user_id);
            }else{
                $data['isLiked'] = "0";
            }

            if(count($product->content) > 0){
                foreach($product->content as $image_index => $content){
                    $data['gallery'][] = array(
                            'type' => $content->content_type,
                            'content' => $content->content
                        );
                }
            }

            $o_data['product'] = $data;
            
            $store = VendorModel::where(['deleted' => 0,  'id' => $product->vendor->id])
                ->select('id', 'user_image', 'name', 'email', 'phone', 'dial_code', 'about_me', 'rating', 'rated_users', 'banner_image','active','hide_profile')
                ->first();
            $o_data['store_details'] = $store;
            $o_data['bookings'] =$bookings = ReservationProduct::getBookedDatesForChalet($product->id);
            $o_data = convert_all_elements_to_string($o_data);
        }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);

    }

    public function chalets_checkAvailability(Request $request){

        $status = "1";
        $message = "";
        $o_data = (object) [];
        $errors = (object) [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'id'   => 'required'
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
        $product = ReservationProduct::find($id);

        if (empty($product)) {

            $message = "Product not found";
            return response()->json([
                'status' => "0",
                'message' => $message,
                'errors' => (object) $errors,
            ], 200);

        }
        else{
            $startTime = date('Y-m-d H:i:s', strtotime('-7 days'));
            $endTime = date('Y-m-d H:i:s', strtotime('+365 days'));

            $reserved = ReservationBooking::select('start_date_time','end_date_time','id')
                ->whereNotIn('status', [
                    config('global.booking_status_rejected'),
                ])
                ->where(function ($query) use ($startTime, $endTime,$product) {
                $query
                    ->where('reservation_bookings.reservation_product_id',$product->id)
                    ->where('reservation_bookings.start_date_time', '>=', $startTime)
                    ->where('reservation_bookings.end_date_time', '<=', $endTime);
            })->orderBy('start_date_time','asc')->get();

            $array_dates = [];
            if(!empty($reserved)){

                foreach($reserved as $dates){
                    $period = CarbonPeriod::create($dates->start_date_time, $dates->end_date_time);
                    foreach ($period as $date) {
                        $array_dates[] = $date->format('Y-m-d');
                    }
                }
            }

            $array_dates = array_unique($array_dates);
            $status = "1";

            $a = array_values($array_dates);
            $o_data->list = $a;
            $o_data->list = [];
        }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => $o_data], 200);
    }

    public function product_like_dislike(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'id' => 'required|numeric',
            'like' => 'required|in:0,1'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = validateAccesToken($request->access_token);
            $id = $request->id;

            if ($request->like === '0') {
                ReservationProductLike::where(['reservation_product_id' => $id, 'user_id' => $user_id])->delete();
                $status = "1";
                $message = "disliked";
            } else {
                $like = ReservationProductLike::firstOrCreate(['reservation_product_id' => $id, 'user_id' => $user_id]);

                if ($like->id > 0) {
                    $status = "1";
                    $message = "liked";
                } else {
                    $message = "failed to like";
                }
            }
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    function fav_list(Request $request) {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            
        ]);

        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();
            return response()->json([
                'status' => "0",
                'message' => $message,
                'errors' => (object) $errors,
            ], 200);
        }

        $user_id = $this->validateAccesToken($request->access_token);

        $limit = isset($request->limit) ? $request->limit : 10;
        $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

        
        $stores = ReservationProductLike::with('reservation_product')->where(['user_id'=>$user_id])->skip($offset)->take($limit)->get();
        $user = User::find($user_id);
        
        foreach ($stores as $key => $val) {
            $stores[$key]->is_liked = 1;
            

        }
        
        $o_data['list'] = convert_all_elements_to_string($stores->toArray());
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object)$o_data], 200);
    }

    public function vendor_profile(Request $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'vendor_id' => 'required|numeric'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {


            $user_id = validateAccesToken($request->access_token);
            $vendor_id = $request->vendor_id;
            $vendor = VendorModel::where('id',$vendor_id)->where('activity_type_id',6)->first();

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

            $data['ratings'] = floor($data['ratings'] * 10) / 10;

            $o_data = $data;

        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function likedProducts(Request $request){
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
        ]);
        $user_id = validateAccesToken($request->access_token);
        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $ids = ReservationProductLike::where('user_id',$user_id)->pluck('reservation_product_id');
            $data = ReservationProduct::whereIn('id',$ids)->get();
            if($data){
                $status = "1";
                $message = "Data fetched Successfully";
                $o_data = $data->toArray();
                $o_data = convert_all_elements_to_string($o_data);
            }else{
                $message = "no data to show";
            }
        }
        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }
}
