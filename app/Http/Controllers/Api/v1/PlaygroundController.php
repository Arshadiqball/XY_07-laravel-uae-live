<?php

namespace App\Http\Controllers\Api\v1;

use App\Models\VendorModel;
use App\Models\ActivityType;
use Illuminate\Http\Request;
use App\Models\ReservationProduct;
use App\Models\FavGrounds;
use App\Models\ReservationProductLike;
use App\Models\StoreLikes;
use App\Http\Controllers\Controller;

class PlaygroundController extends Controller
{
    public function get_playground_vendors(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $playground = VendorModel::with('user_location')
            ->where('activity_type_id', ActivityType::PLAYGROUND)
            ->where(['deleted' => 0, 'active' => 1])
            ->select('id', 'user_image', 'name', 'email', 'phone', 'dial_code', 'about_me', 'rating', 'rated_users', 'banner_image')
            ->get();

        if (count($playground) > 0) {
            $status = "1";
            $message = "";
            $o_data['playground'] = $playground;
            $errors =  array();
        } else {
            $status = "0";
            $message = "No playground found";
            $o_data =  array();
            $errors =  array();
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function get_ground_list(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $user_id = getUserId($request->access_token);

        if (empty($request->vendor_id)) {
            $status = "0";
            $message = "Vendor id is required";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $vendor = VendorModel::with('user_location')
            ->where('activity_type_id', ActivityType::PLAYGROUND)
            ->where(['deleted' => 0, 'active' => 1])
            ->select('id', 'user_image', 'name', 'email', 'phone', 'dial_code', 'about_me', 'rating', 'rated_users', 'banner_image','active','hide_profile')
            ->addSelect(['isFav' =>StoreLikes::selectRaw('count(id)')
                ->where('user_id', $user_id)
                ->whereColumn('store_id', 'users.id')
            ])
            ->where('id', $request->vendor_id)
            ->first();

        if (is_null($vendor)) {
            $status = "0";
            $message = "Vendor not found";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $limit = isset($request->limit) ? $request->limit : 10;
        $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

        $where['status'] = 1;
        $where['activity_type_id']  = ActivityType::PLAYGROUND;
        $filter['search_text']      = $request->search_text;
        $filter['vendor_id']        = $request->vendor_id;

        $products = ReservationProduct::with(['content' => function ($q) {
            $q->select('id', 'reservation_product_id', 'content_type', 'content');
        }])->select('id', 'name', 'primary_image', 'cover_image', 'description', 'price_type', 'price', 'area')
        ->addSelect(['isFav' => ReservationProductLike::selectRaw('count(id)')
            ->where('user_id', $user_id)
            ->whereColumn('reservation_product_id', 'reservation_products.id')
        ])
        ->where($where);

        if (isset($filter['search_text']) && $filter['search_text']) {
            $srch = $filter['search_text'];
            $products->whereRaw("(name ilike '%$srch%')");
        }

        if (isset($filter['vendor_id']) && $filter['vendor_id']) {
            $products->where('vendor_id', $filter['vendor_id']);
        }

        if ($limit != "") {
            $products->limit($limit)->skip($offset);
        }

        $products->orderBy('created_at', 'desc');
        $list = $products->get();


        $list = $list->map(function ($item) use ($user_id) {
            $item->isLiked = $item->isLiked($user_id);
            return $item;
        });

        if (count($list) > 0) {
            $status = "1";
            $message = "";
            $o_data['vendor'] = $vendor;
            $o_data['grounds'] = $list;
            $o_data['currency_code'] = config('global.default_currency_code');
            $errors =  array();
        } else {
            $status = "0";
            $message = "No grounds found";
            $o_data =  array();
            $errors =  array();
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function get_ground_details(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $user_id = getUserId($request->access_token);

        if (empty($request->ground_id)) {
            $status = "0";
            $message = "ground id is required";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $ground = ReservationProduct::with(['content' => function ($q) {
            $q->select('id', 'reservation_product_id', 'content_type', 'content');
        }])
        ->addSelect(['is_liked' => ReservationProductLike::selectRaw('count(id)')
                    ->where('user_id', $user_id??0)
                    ->whereColumn('reservation_product_id', 'reservation_products.id')
        ])
        ->where('activity_type_id', ActivityType::PLAYGROUND)->select('id', 'name', 'primary_image', 'description', 'price_type', 'price', 'area')->find($request->ground_id);

        if (empty($ground)) {
            $status = "0";
            $message = "Ground not found";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $ground->isLiked = $ground->isLiked($user_id);

        $status = "1";
        $message = "";
        $o_data['ground'] = $ground;
        $o_data['currency_code'] = config('global.default_currency_code');
        $errors = array();

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function toggle_fav(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'ground_id' => 'required|numeric'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            $product_id = $request->ground_id;
            $check_exist = FavGrounds::where(['ground_id' => $product_id, 'user_id' => $user_id])->get();
            if ($check_exist->count() > 0) {
                FavGrounds::where(['ground_id' => $product_id, 'user_id' => $user_id])->delete();
                $status = "1";
                $message = "disliked";
            } else {
                $like = new FavGrounds();
                $like->groud_id = $product_id;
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

        
        $stores = FavGrounds::with('ground','user')->skip($offset)->take($limit)->get();
        $user = User::find($user_id);
        
        foreach ($stores as $key => $val) {
            $stores[$key]->is_liked = 1;
            

        }
        
        $o_data['list'] = convert_all_elements_to_string($stores->toArray());
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object)$o_data], 200);
    }
}
