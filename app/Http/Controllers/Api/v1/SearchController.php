<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Validator;
use DB;
use Carbon\Carbon;
use App\Models\Facility;
use App\Models\User;
use App\Models\Cities;

class SearchController extends Controller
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
    
    public function get_aminity_list(REQUEST $request){
        $status = "0";
        $message = '';
        $o_data = [];
        $errros = [];
        $list = Facility::where(['status'=>1])->orderBy('name','asc')->get();
        if($list->count() > 0){
            $message = "Data fetched successfully";
            $o_data['list']  = convert_all_elements_to_string($list->toArray());
            $status = "1";
        }else{
            $message = "no data to list";
        }
        return response()->json([
                    'status' => (string)$status,
                    'message' => (string)$message,
                    'oData' => (object) $o_data,
                    'errors' => (object) $errros,
                ], 200);
        
    }
    public function get_city_list(REQUEST $request){
        $status = "0";
        $message = '';
        $o_data = [];
        $errros = [];
        $where = ['active'=>1,'deleted'=>0];
        if($request->country_id){
            $where['country_id'] = $request->country_id;
        }
        if($request->state_id){
            $where['state_id'] = $request->state_id;
        }
        
        $limit = $request->limit??20;
        $page  = $request->page??1;
        $offset = ($page - 1) * $limit;
        $list = Cities::where($where)->orderBy('sort_order','asc')->orderBy('name','asc')->skip($offset)->take($limit)->get();
        if($list->count() > 0){
            $message = "Data fetched successfully";
            $o_data['list']  = convert_all_elements_to_string($list->toArray());
            $status = "1";
        }else{
            $message = "no data to list";
        }
        return response()->json([
                    'status' => (string)$status,
                    'message' => (string)$message,
                    'oData' => (object) $o_data,
                    'errors' => (object) $errros,
                ], 200);
        
    }
    public function filter_data(REQUEST $request){
        $status = "1";
        $message = '';
        $o_data = [];
        $errros = [];
        $list = Facility::where(['status'=>1])->orderBy('name','asc')->get();
        
        $food_max_price = DB::table('food_products')->max('regular_price');
        $product_max_price = DB::table('product_selected_attribute_list')->max('regular_price');
        $reservation_max_price = DB::table('reservation_products')->max('price');
        $max_price = ($food_max_price > $product_max_price)?$food_max_price:$product_max_price;
        $max_price = ($max_price > $reservation_max_price)?$max_price:$reservation_max_price;
        
        $o_data['aminity_list']  = convert_all_elements_to_string($list->toArray());
        $o_data['price'] = ['from'=>"0",'to'=>(string)$max_price];
        $o_data['currency_code'] = config('global.default_currency_code');
        return response()->json([
                    'status' => (string)$status,
                    'message' => (string)$message,
                    'oData' => (object) $o_data,
                    'errors' => (object) $errros,
                ], 200);
        
    }
}
