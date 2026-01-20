<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\VendorModel;
use App\Models\User;
use App\Models\Categories;
use App\Models\DeligateModel;
use App\Models\ProductLikes;
use App\Models\ProductModel;
use App\Models\StoreLikes;
use App\Models\Post;
use App\Models\UserFollow;
use App\Models\Stores;
use App\Models\OrderModel;
use App\Models\WholeSaleRequests;
use App\Models\GymSubscription;
use App\Models\ServiceRequest;
use App\Models\ReservationBooking;
use DB,Validator;

class StoreController extends Controller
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
            \DB::enableQueryLog();
            $seller = VendorModel::with(['user_location','activityType'=>function($q){
                 $q->select('id','name');
            }])
            ->where(['id'=>$seller_id])->select('id','user_image','name','email','phone','dial_code','about_me','rating','rated_users','banner_image','user_type_id','activity_type_id','firebase_user_key','user_device_token','is_table_booking_available','active','hide_profile')->get();
            if($seller->count() > 0){
                $seller = $seller->first();
                $categories = Categories::where(['deleted'=>0,'active'=>1,'parent_id'=>0])
                ->whereIn('id',function($q) use($seller_id){
                    $q->select('parent_id')->from('category')->join('product_category','product_category.category_id','=','category.id')->join('product','product.id','=','product_category.product_id')->where('store_id','=',$seller_id)->where(['product.deleted'=>0,'product_status'=>1]);
                })->orwhereIn('id',function($q) use($seller_id){
                    $q->select('category.id')->from('category')->join('product_category','product_category.category_id','=','category.id')->join('product','product.id','=','product_category.product_id')->where('store_id','=',$seller_id)->where(['product.deleted'=>0,'product_status'=>1]);
                })
                ->where(['deleted'=>0,'active'=>1,'parent_id'=>0])
                ->select('*',
                    \DB::raw(" (select count(distinct(p.id)) from product p join product_category pc on pc.product_id=p.id join category cat on cat.id=pc.category_id where (cat.parent_id=category.id or cat.id=category.id ) and p.deleted=0 and p.product_status=1 and store_id=".$seller_id.") as product_count ")
                    )
                ->get()->toArray();
                
                $o_data['seller_data'] = $seller->toArray();
                $o_data['seller_data']['about_me'] = (string)$o_data['seller_data']['about_me'];
                $is_liked= "0";
                if($user_id){
                    $is_liked = StoreLikes::where(['store_id' => $o_data['seller_data']['id'], 'user_id' => $user_id])->get()->count();
                }
                $o_data['seller_data']['is_liked'] = (string)$is_liked;
                $o_data['seller_data']['followers_count'] = (string)UserFollow::where(['follow_user_id'=>$seller->id])->get()->count();
                $o_data['seller_data']['following_count'] = (string)UserFollow::where(['user_id'=>$seller->id])->get()->count();
                $o_data['seller_data']['post_count'] = (string)Post::where(['user_id'=>$seller->id])->get()->count();
                $categories_list=[];
                $categories_list[] = [
                    "id" => "",
                    "name"=> __("messages.all"),
                    "image"=> "",
                    "banner_image"=> "",
                    "parent_id"=> "0",
                    "active"=> "1",
                    "deleted"=> "0",
                    "sort_order"=> "0",
                    "created_uid"=> "1",
                    "updated_uid"=> "1",
                    "created_at"=> "",
                    "updated_at"=> "",
                    "product_count"=> array_sum(array_column($categories, 'product_count'))
                ];
                
                $o_data['categories']  = array_merge($categories_list,$categories);
                
                $user_type_id = $o_data['seller_data']['user_type_id'];
                $activity_type_id = $o_data['seller_data']['activity_type_id'];
                $chat_open = "0";
                if($user_type_id==1){
                    $order_count = OrderModel::where(['store_id'=>$seller_id,'user_id'=>$user_id])->get()->count();
                    if($order_count > 0){
                        $chat_open = "1";
                    }
                }else if($user_type_id==5){
                    $order_count = WholeSaleRequests::where(['store_id'=>$seller_id,'user_id'=>$user_id])->get()->count();
                    if($order_count > 0){
                        $chat_open = "1";
                    }
                }
                else if($user_type_id==2){
                    $order_count = GymSubscription::where(['store_id'=>$seller_id,'user_id'=>$user_id])->get()->count();
                    if($order_count > 0){
                        $chat_open = "1";
                    }
                    $order_count = ReservationBooking::where(['vendor_id'=>$seller_id,'user_id'=>$user_id])->get()->count();
                    if($order_count > 0){
                        $chat_open = "1";
                    }
                }else if($user_type_id==4){
                    $order_count = ServiceRequest::where(['store_id'=>$seller_id,'user_id'=>$user_id])->get()->count();
                    if($order_count > 0){
                        $chat_open = "1";
                    }
                }
                $o_data['chat_open'] = (string)$chat_open;
                $o_data['chat_message'] = "You need to make an order or reservation or service booking to chat with the provider.";
                $status = "1";
                //dd(\DB::getQueryLog());
            }else{
                $message = "Invalid seller";
            }
            
        }

        $o_data = convert_all_elements_to_string($o_data);

        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }
    public function get_deligates(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data  =[];
        $errors  = [];
        $list = DeligateModel::where(['deligate_status'=>1])->get();
        if($list->count() > 0){
            $status = "1";
            $message = "data fetched successfully";
            $o_data['list']  = $list->toArray();
        }else{
            $message = "No data to list";
        }
        $o_data = convert_all_elements_to_string($o_data);

        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }
    public function get_vehicle_type(REQUEST $request){
        $status = "0";
        $message = "";
        $o_data  =[];
        $errors  = [];
        $list = DeligateModel::where(['deligate_status'=>1])->whereNotIn('id',[OWN_DELIGATE_ID])->get();
        if($list->count() > 0){
            $status = "1";
            $message = "data fetched successfully";
            $o_data['list']  = $list->toArray();
        }else{
            $message = "No data to list";
        }
        $o_data = convert_all_elements_to_string($o_data);

        return response()->json(['status'=>(string)$status,'message'=>$message,'oData'=>(object)$o_data,'errors'=>(object)$errors]);
    }
    public function like_dislike(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'store_id' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $store_id = $request->store_id;
            $check_exist = StoreLikes::where(['store_id' => $store_id, 'user_id' => $user_id])->get();
            if ($check_exist->count() > 0) {
                StoreLikes::where(['store_id' => $store_id, 'user_id' => $user_id])->delete();
                $status = "1";
                $message = "disliked";
            } else {
                $like = new StoreLikes();
                $like->store_id = $store_id;
                $like->user_id = $user_id;
                $like->created_at = gmdate('Y-m-d H:i:s');
                $like->save();
                if ($like->id > 0) {
                    $status = "1";
                    $message = "liked";
                } else {
                    $message = "faild to like";
                }
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function product_like_dislike(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'product_id' => 'required|numeric',
            'product_attribute_id' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $product_id = $request->product_id;
            $check_exist = ProductLikes::where(['product_id' => $product_id, 'user_id' => $user_id,'product_attribute_id'=>$request->product_attribute_id])->get();
            if ($check_exist->count() > 0) {
                ProductLikes::where(['product_id' => $product_id, 'user_id' => $user_id,'product_attribute_id'=>$request->product_attribute_id])->delete();
                $status = "1";
                $message = "disliked";
            } else {
                $like = new ProductLikes();
                $like->product_id = $product_id;
                $like->user_id = $user_id;
                $like->product_attribute_id = $request->product_attribute_id;
                $like->created_at = gmdate('Y-m-d H:i:s');
                $like->save();
                if ($like->id > 0) {
                    $status = "1";
                    $message = "liked";
                } else {
                    $message = "faild to like";
                }
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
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

        //$where['stores.deleted'] = 0;
        $where['users.active'] = 1;
        //$where['stores.verified'] = 1;
        $where['store_likes.user_id'] = $user_id;
        $filter['lat'] = $request->latitude??'';
        $filter['long'] = $request->longitude??'';

        
        $stores = Stores::get_fav_stores($where,$filter, $limit, $offset)->get();
        $user = User::find($user_id);
        $cords = [];
        foreach ($stores as $key => $val) {
            $stores[$key]->user_image = get_uploaded_image_url($val->user_image,'user_image_upload_dir');
            $stores[$key]->banner_image = get_uploaded_image_url($val->banner_image,'user_image_upload_dir');
            //$cords[$key] = $val->latitude.','.$val->longitude;
            $stores[$key]->is_liked = 1;
            // if ($user) {
            //     $is_liked = StoreLikes::where(['store_id' => $val->id, 'user_id' => $user->id])->count();
            //     if ($is_liked) {
            //         $stores[$key]->is_liked = 1;
            //     }
            // }

        }
        // $destinations = implode("|", $cords);
        // $from_latlong = $request->latitude.','.$request->longitude;
        // $distance_data = GetDrivingDistanceToMultipleLocations($from_latlong,$destinations);
        // foreach ($stores as $key => $val) {
        //     $dist = '-';
        //     $time = '-';
        //     if(isset($distance_data['rows'][0]['elements'][$key]['distance']['text'])){
        //         $dist = $distance_data['rows'][0]['elements'][$key]['distance']['text'];
        //         $time = $distance_data['rows'][0]['elements'][$key]['duration']['text'];
        //     }
        //     $stores[$key]->drive_distance = $dist;
        //     $stores[$key]->drive_time = $time;
        // }
        $o_data['list'] = convert_all_elements_to_string($stores->toArray());
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object)$o_data], 200);
    }

    public function clear_fav_list(Request $request){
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
        StoreLikes::where(['user_id'=>$user_id])->delete();
        $message = "Fav list cleared successfully";
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object)$o_data], 200);
    }
    
}
