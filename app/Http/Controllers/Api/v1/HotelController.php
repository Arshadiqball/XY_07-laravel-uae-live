<?php

namespace App\Http\Controllers\Api\v1;

use App\Models\VendorModel;
use App\Models\ActivityType;
use Illuminate\Http\Request;
use App\Models\ReservationProduct;
use App\Models\StoreLikes;
use App\Http\Controllers\Controller;

class HotelController extends Controller
{
    public function get_hotels(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $hotels = VendorModel::with('user_location')
            ->where('activity_type_id', ActivityType::HOTEL)
            ->where(['deleted' => 0, 'active' => 1])
            ->select('id', 'user_image', 'name', 'email', 'phone', 'dial_code', 'about_me', 'rating', 'rated_users', 'banner_image')
            ->get();

        if (count($hotels) > 0) {
            $status = "1";
            $message = "";
            $o_data['hotels'] = $hotels;
            $errors =  array();
        } else {
            $status = "0";
            $message = "No hotels found";
            $o_data =  array();
            $errors =  array();
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function get_room_list(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $user_id = getUserId($request->access_token);

        if (empty($request->hotel_id)) {
            $status = "0";
            $message = "Hotel id is required";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $hotel = VendorModel::with('user_location')
            ->where('activity_type_id', ActivityType::HOTEL)
            ->where(['deleted' => 0, 'active' => 1])
            ->select('id', 'user_image', 'name', 'email', 'phone', 'dial_code', 'about_me', 'rating', 'rated_users', 'banner_image','active','hide_profile')
            ->where('id', $request->hotel_id)
            ->addSelect(['is_liked' => StoreLikes::selectRaw('count(id)')
                    ->where('user_id', $user_id??0)
                    ->whereColumn('store_id', 'users.id')
                ])
            ->first();

        if (is_null($hotel)) {
            $status = "0";
            $message = "Hotel not found";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $limit = isset($request->limit) ? $request->limit : 10;
        $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

        $where['status'] = 1;
        $where['activity_type_id']  = ActivityType::HOTEL;
        $filter['search_text']      = $request->search_text;
        $filter['vendor_id']        = $request->hotel_id;

        $products = ReservationProduct::with('content')->select('id', 'name', 'primary_image', 'description', 'price_type', 'price', 'facilities')->where($where);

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
            $o_data['rooms'] = $list;
            $o_data['hotel'] = $hotel;
            $o_data['currency_code'] = config('global.default_currency_code');
            $errors =  array();
        } else {
            $status = "0";
            $message = "No rooms found";
            $o_data =  array();
            $errors =  array();
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function get_room_details(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $user_id = getUserId($request->access_token);

        if (empty($request->room_id)) {
            $status = "0";
            $message = "Room id is required";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $room = ReservationProduct::with(['content' => function ($q) {
            $q->select('id', 'reservation_product_id', 'content_type', 'content');
        },'hotel_detail'])->where('activity_type_id', ActivityType::HOTEL)->select('id', 'name', 'primary_image', 'cover_image', 'description', 'price_type', 'price', 'facilities')->find($request->room_id);

        if (empty($room)) {
            $status = "0";
            $message = "Room not found";
            $o_data =  array();
            $errors =  array();
            return sendResponseV1($status, $message, $errors, $o_data);
        }

        $room->isLiked = $room->isLiked($user_id);

        $status = "1";
        $message = "";
        $o_data['room'] = $room;
        $o_data['currency_code'] = config('global.default_currency_code');
        $errors = array();

        return sendResponseV1($status, $message, $errors, $o_data);
    }
}
