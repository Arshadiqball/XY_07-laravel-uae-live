<?php

namespace App\Http\Controllers\Api\v1;

use App\Models\User;
use App\Models\Coupons;
use App\Models\CartFood;
use App\Models\UserAdress;
use App\Models\FoodProduct;
use Illuminate\Http\Request;
use App\Models\SettingsModel;
use App\Models\FoodCouponProduct;
use App\Models\FoodCouponCategory;
use App\Models\FoodCategoryProduct;
use App\Models\UserLocations;
use App\Models\DeligateModel;
use App\Models\DriverAllotedOrders;
use App\Models\FoodCartComboItems;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class FoodCartController extends Controller
{
    public function list_food_cart(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'device_cart_id' => 'required',
            'access_token' => 'required',
            'coupon_code' => 'nullable'
        ]);

        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();

            return response()->json(['status' => $status, 'errors' => (object) $errors, 'message' => $message, 'oData' => (object)$o_data], 200);
        }

        $user_id = validateAccesToken($request->access_token);
        $device_cart_id = $request->device_cart_id;

        $this->combineCart($user_id, $device_cart_id);

        $status = "1";
        $user = User::find($user_id);

        if ($request->filled('coupon_code')) {
            $coupon_data = $this->apply_food_coupon($request)->getData();
            $o_data = $coupon_data->oData;
            $o_data->wallet_balance = (string) $user->wallet_amount ?? 0;

            if (!isset($o_data->cart_items) || count($o_data->cart_items) == 0) {
                $status = "0";
                $message = "No items in cart";
            }
        } else {
            $o_data = $this->getODataListCart($user_id, $device_cart_id,$request);
            $o_data['wallet_balance'] = (string) $user->wallet_amount ?? 0;

            if (!isset($o_data['cart_items']) || count($o_data['cart_items']) == 0) {
                $status = "0";
                $message = "No items in cart";
            }
        }


        return response()->json(['status' => $status, 'errors' => (object) $errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    
    public function list_food_cart_device(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'device_cart_id' => 'required',
            
            'coupon_code' => 'nullable'
        ]);

        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();

            return response()->json(['status' => $status, 'errors' => (object) $errors, 'message' => $message, 'oData' => (object)$o_data], 200);
        }

        $user_id = getUserId($request->access_token);
        $device_cart_id = $request->device_cart_id;

        //$this->combineCart($user_id, $device_cart_id);

        $status = "1";
        
            $o_data = $this->getODataListCartDevice($user_id, $device_cart_id,$request);
            //$o_data['wallet_balance'] = (string) $user->wallet_amount ?? 0;

            if (!isset($o_data['cart_items']) || count($o_data['cart_items']) == 0) {
                $status = "0";
                $message = "No items in cart";
            }
        


        return response()->json(['status' => $status, 'errors' => (object) $errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    private function combineCart($user_id, $device_cart_id)
    {
        CartFood::where(['device_cart_id' => $device_cart_id])->update([
            'user_id' => $user_id
        ]);
    }

    public function add_food_to_cart(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'product_id' => 'required|numeric|gte:1',
            'store_id' => 'required|numeric|gte:1',
            'device_cart_id' => 'required',
            'quantity' => 'required',
            'access_token' => 'nullable'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return response()->json(['status' => $status, 'errors' => (object) $errors, 'message' => $message, 'oData' => (object)$o_data], 200);
        }

        $user_id = getUserId($request->access_token);
        $device_cart_id = $request->device_cart_id;
        $product_id = $request->product_id;
        $store_id = $request->store_id;
        $store_data = User::find($store_id);
        if($store_data->active == 0 || $store_data->hide_profile == 1){
            $message = "This store is currently not able to take your order";
        }else{
            $quantity = $request->quantity ?? 1;
            $update_quantity = $request->update_quantity ?? 0;
            //$update_quantity=1;
    
            $cart_check = CartFood::where('store_id', '!=', $store_id)
                ->where(['user_id' => $user_id])->when($user_id == 0, function ($query) use ($device_cart_id) {
                    return $query->where(['device_cart_id' => $device_cart_id]);
                })->get();
    
            if ($cart_check->count() > 0) {
                $status = "4";
                $message = __("messages.cart_cantains_another_stores_product");
    
                return response()->json(['status' => $status, 'errors' => (object) $errors, 'message' => $message, 'oData' => (object)$o_data], 200);
            }
    
    
            $product = FoodProduct::where([
                'deleted' => 0,
                'product_status' => '1',
                'id' => $product_id,
                'store_id' => $store_id
            ])->first();
    
            if (is_null($product)) {
                $status = "3";
                $message = "Product not found";
    
                return response()->json(['status' => $status, 'errors' => (object) $errors, 'message' => $message, 'oData' => (object)$o_data], 200);
            }
    
    
            $i_data['user_id'] = $user_id;
            $i_data['product_id'] = $product_id;
            $i_data['device_cart_id'] = $request->device_cart_id;
            $i_data['quantity'] = $quantity;
            $i_data['store_id'] = $store_id;
    
            $cart = CartFood::where([
                "product_id" => $i_data['product_id'],
                'user_id' => $user_id
            ])->when($user_id == 0, function ($query) use ($device_cart_id) {
                return $query->where(['device_cart_id' => $device_cart_id]);
            })->orderby("id", "asc")->first();
    
            if (is_null($cart)) {
                $cart = CartFood::create($i_data);
                $message = "Product added to your cart";
                
            } else {
                $qty = $update_quantity == 1 ? $cart->quantity + $quantity : $quantity;
                $cart->update([
                    "quantity" => $qty,
                    "store_id" => $store_id
                ]);
                $message = "Cart Updated";
            }
            if($update_quantity ==0){
                FoodCartComboItems::where(['cart_id'=>$cart->id])->delete();
            }
            if(isset($request->add_ons) && !empty($request->add_ons)){
                $addons = $request->add_ons;
                
                foreach($addons as $key=>$value){
                    $combo_id = $key;
                    foreach($value as $item_id=>$itemQuantity){
                        $check_exist_addon = FoodCartComboItems::where(['cart_id'=>$cart->id,'user_id'=>$user_id,'food_product_combo_id'=>$combo_id,'food_product_item_id'=>$item_id])->get();
                        if($check_exist_addon->count() > 0){
                            $combo = FoodCartComboItems::find($check_exist_addon->first()->id);
                            $combo->combo_quantity = $combo->combo_quantity + $itemQuantity;
                        }else{
                            $combo = new FoodCartComboItems();
                            $combo->cart_id = $cart->id;
                            $combo->user_id = $user_id;
                            $combo->food_product_combo_id = $combo_id;
                            $combo->food_product_item_id = $item_id;
                            $combo->combo_quantity = $itemQuantity;
                            $combo->created_at = gmdate('Y-m-d H:i:s');
                        }
                        $combo->updated_at = gmdate('Y-m-d H:i:s');
                        $combo->save();
                    }
                }
            }
    
            $status = "1";
    
            $o_data = $this->getODataListCart($user_id, $device_cart_id);
        }

        return response()->json(['status' => $status, 'errors' => (object) $errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function delete_individual_cart_item(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'device_cart_id' => 'required',
            'access_token' => 'nullable',
            'cart_id' => 'required|numeric|gte:1|exists:cart_food,id'
        ]);

        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data, 200);
        }

        $user_id = validateAccesToken($request->access_token);
        $device_cart_id = $request->device_cart_id;
        $cart_id = $request->cart_id;

        if ($user_id > 0) {
            CartFood::where(function ($q) use ($user_id, $device_cart_id) {
                $q->where(['user_id' => $user_id])->orWhere(['device_cart_id' => $device_cart_id]);
            })->where(['id' => $cart_id])->delete();
        } else {
            CartFood::where(['device_cart_id' => $device_cart_id])->where(['id' => $cart_id])->delete();
        }

        $status = "1";
        $message = "Item removed from cart";

        return sendResponseV1($status, $message, $errors, $o_data, 200);
    }

    public function empty_cart(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'device_cart_id' => 'required',
            'access_token' => 'nullable',
        ]);

        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data, 200);
        }

        $user_id = getUserId($request->access_token);
        $device_cart_id = $request->device_cart_id;

        if ($user_id > 0) {
            CartFood::where(['user_id' => $user_id])->orWhere(['device_cart_id' => $device_cart_id])->delete();
        } else {
            CartFood::where(['device_cart_id' => $device_cart_id])->delete();
        }

        $status = "1";
        $message = "Cart emptied";

        return sendResponseV1($status, $message, $errors, $o_data, 200);
    }

    public function reduce_cart(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'device_cart_id' => 'required',
            'access_token' => 'nullable',
            'cart_id' => 'required|numeric|gte:1|exists:cart_food,id'
        ]);

        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data, 200);
        }

        $user_id = validateAccesToken($request->access_token);
        $device_cart_id = $request->device_cart_id;

        if ($user_id > 0) {
            $cart = CartFood::where(function ($q) use ($user_id, $device_cart_id) {
                $q->where(['user_id' => $user_id])->orWhere(['device_cart_id' => $device_cart_id]);
            })
                ->where('id', $request->cart_id)
                ->first();
        } else {
            $cart = CartFood::where(['device_cart_id' => $device_cart_id])
                ->where('id', $request->cart_id)
                ->first();
        }

        if (is_null($cart)) {
            $status = "0";
            $message = "Cart item not found";
            return sendResponseV1($status, $message, $errors, $o_data, 200);
        } elseif ($cart->quantity > 1) {
            $cart->update([
                'quantity' => $cart->quantity - 1
            ]);
        } else {
            $cart->delete();
        }

        $status = "1";
        $message = "Cart Reduced";

        return sendResponseV1($status, $message, $errors, $o_data, 200);
    }

    public function getODataListCart($user_id, $device_cart_id = null,$request=[])
    {
        $is_driver_available = 1;
        $allow_order_to_place = 1;
        $customer_user_id=0;
        $d_store_id=0;
        $application_fee=5;
        $tip_amount = $request->tip_amount??0;
        $default_address =  UserAdress::get_user_default_address($user_id);
        $carts = CartFood::with(['product' => function ($q) {
            $q->select('id', 'store_id', 'product_name', 'regular_price', 'sale_price', 'is_veg', 'promotion', 'product_images', 'pieces');
        },'cart_combos','cart_combos.combo','cart_combos.combo.foodHeading','cart_combos.combo_item','cart_combos.combo_item.foodItem'])->where(['user_id' => $user_id])->when($user_id == 0, function ($query) use ($device_cart_id) {
            return $query->where(['device_cart_id' => $device_cart_id]);
        })->get();

        $total = 0;
        $carts = $carts->map(function ($item) use (&$total,&$d_store_id,&$customer_user_id) {
            $d_store_id = $item->store_id;
            $customer_user_id = $item->user_id;
            $item->product->product_images = $item->product->getFullImagePaths();
            $item->product->default_image = $item->product->product_images[0] ?? asset('/placeholder.jpg');
            
            $item->coupon_applied = "0";
            $combo_total = 0;
            if(!empty($item->cart_combos)){
                foreach($item->cart_combos as $combo){
                    
                    $combo_total = $combo_total + ( $combo->combo_quantity * $combo->combo_item->extra_price);
                }
            }
            $item->combo_total = $combo_total;
            $total += ($item->quantity * ($item->product->sale_price ?? $item->product->regular_price)) + $combo_total;
            $sb_total = $item->quantity * ($item->product->sale_price ?? $item->product->regular_price);
            $sb_total = $sb_total + $combo_total;
            $item->subtotal = (string) number_format($sb_total, 2, '.', '');
            return $item;
        });
        

        $settings = SettingsModel::first();
        $tax_percentage = 0;
        $delivery_charge = 0;
        if (isset($settings->tax_percentage)) {
            $tax_percentage = $settings->tax_percentage;
        }

        // if (isset($settings->shipping_charge)) {
        //     $delivery_charge = $settings->shipping_charge;
        // }
        if($request){
            if($request->deligate_id){
                $deligate = DeligateModel::find($request->deligate_id);
                $delivery_charge = $deligate->shipping_charge??0;
            }else{
                $request->deligate_id="5";
                $deligate = DeligateModel::find($request->deligate_id);
                $delivery_charge = $deligate->shipping_charge??0;
            }
           $store_data = UserLocations::where(['user_id'=>$request->store_id??0])->orderBy('id','desc')->get()->first();
           $d_adress_id= 0;
           if($default_address != null){
             $d_adress_id =$default_address->id;
           }
           
           $customer_address =  UserAdress::get_address_details($request->address_id??$d_adress_id);
           //printr($customer_address->toArray());
           if($store_data != null && $customer_address != null){
                $distance = GetDrivingDistance($customer_address->latitude,$store_data->lattitude,$customer_address->longitude,$store_data->longitude);
                
                // if($distance['km'] > 1){
                //     if($request->deligate_id){
                //         $delivery_charge = ($deligate->shipping_charge??0) * ($distance['km']/1000);
                //     }
                // }
                $km_d = ($distance['km']/1000);
                if($km_d  < DELIVERY_MIN_DISTANCE){
                    $delivery_charge = DELIVERY_MIN_DISTANCE_CHARGE;
                }else{
                    $balance_km = $km_d - DELIVERY_MIN_DISTANCE;
                    $delivery_charge = DELIVERY_MIN_DISTANCE_CHARGE + ( ($deligate->shipping_charge??0) * $balance_km);
                }
                
                if($km_d > DELIVERY_MAX_DISTANCE){
                    $allow_order_to_place = 0;
                }
            }else{
                $delivery_charge = 0;
            }
        }
        
        if(isset($request->deligate_id)){
            if($request->deligate_id == 2){
                $delivery_charge=0;
                 $tax_amount = ( $application_fee * $tax_percentage) / 100;
              }else{
                $application_fee = 0;
                $tax_amount = ( $delivery_charge * $tax_percentage) / 100;
                if($customer_address){
                    $driver_count  = $this->check_driver_exist($store_data->lattitude,$customer_address->longitude,$customer_user_id,$request->deligate_id);
                    if($driver_count  <= 0 ){
                        $is_driver_available = 0;
                    }
                }
              }
        }else{
            $tax_amount = ($delivery_charge * $tax_percentage) / 100;
        }
        
        

        $o_data['cart_items'] = convert_all_elements_to_string($carts);
        $o_data['cart_count'] = (string) $carts->count();
        $o_data['currency_code'] = config('global.default_currency_code');
        $o_data['cart_subtotal'] = (string) number_format($total, 2, '.', '');
        $o_data['tax_amount'] = (string) number_format($tax_amount, 2, '.', '');
        $o_data['delivery_charge'] = (string) number_format($delivery_charge, 2, '.', '');
        $o_data['cart_grand_total'] = (string) number_format($total + $tax_amount + $delivery_charge + $tip_amount + $application_fee, 2, '.', '');
        $o_data['tip_amount'] = (string)$tip_amount;
        $o_data['application_fee'] = (string)$application_fee;
        $o_data['coupon_applied'] = "0";
        $o_data['is_driver_available'] = (string)$is_driver_available;
        $o_data['allow_order_to_place'] = (string)$allow_order_to_place;


        $o_data['address_list'] = UserAdress::get_address_list($user_id)->toArray() ?? [];
        $o_data['address_list'] = convertNullToEmptyString($o_data['address_list'], true);

        $o_data = convert_all_elements_to_string($o_data);
        $o_data['default_address'] = (object)[];
        $o_data['deligate_id'] = $request->deligate_id??"5";

        
        if ($default_address != null) {
            $default_address = $default_address->toArray();
            $o_data['default_address'] = convertNullToEmptyString($default_address, false);
        }
        
        $o_data['store_details']=(object)[];
        if($request){
            if($request->store_id){
                $store_data = \DB::table('users')->where(['id'=>$request->store_id])->get()->first();
                if($store_data){
                    $o_data['store_details'] = convert_all_elements_to_string($store_data);
                }
            }else{
                if($d_store_id){
                    $store_data = \DB::table('users')->where(['id'=>$d_store_id])->get()->first();
                    if($store_data){
                        $o_data['store_details'] = convert_all_elements_to_string($store_data);
                    }
                }
            }
        }else{
            if($d_store_id){
                $store_data = \DB::table('users')->where(['id'=>$d_store_id])->get()->first();
                if($store_data){
                    $o_data['store_details'] = convert_all_elements_to_string($store_data);
                }
            }
        }
        $show_caher_tip_section="0";
        if($d_store_id){
            $casher = User::where(['parent_user_id'=>$d_store_id,'is_default_cashier'=>1])->get();
            if($casher->count() > 0){
                $show_caher_tip_section = "1";
            }
        }
        $o_data['show_casher_tip_section'] = $show_caher_tip_section;

        return $o_data;
    }
    
    public function check_driver_exist($latitude, $longitude, $customer_user_id, $deligate_id) {
    // Subquery to calculate distance and filter by necessary conditions
    $distanceQuery = User::select([
                        'users.id',
                        \DB::raw("6371 * acos(cos(radians(" . $latitude . "))
                        * cos(radians(driver_lattitude::float))
                        * cos(radians(driver_longitude::float) - radians(" . $longitude . "))
                        + sin(radians(" . $latitude . "))
                        * sin(radians(driver_lattitude::float))) AS distance")
                    ])
                    ->whereNotIn('users.id', DriverAllotedOrders::where(['order_status' => config('global.driver_alloted_order_status_pending')])->select('driver_id'))
                    ->whereNotIn('users.id', DriverAllotedOrders::where(['order_status' => config('global.driver_alloted_order_status_accepted')])->select('driver_id'))
                    ->where('users.id', '!=', $customer_user_id)
                    ->where([
                        'user_type_id' => DRIVER_USER_TYPE_ID,
                        'hide_profile' => 0,
                        'is_notifiable' => 1,
                        'driver_verified' => 1,
                        'active' => 1
                    ])
                    ->whereNotNull('driver_lattitude')
                    ->where('driver_lattitude', '!=', 0)
                    ->whereNotNull('user_access_token')
                    ->where('user_device_token', '!=', '')
                    ->join('user_vehicle', 'user_vehicle.user_id', 'users.id');

    if ($deligate_id == 5 || $deligate_id == 4) {
        $distanceQuery = $distanceQuery->whereIn('vehicle_type', [5, 4]);
    } else {
        $distanceQuery = $distanceQuery->whereIn('vehicle_type', [3, 6]);
    }

    // Use a derived table to filter by distance and join to get full user details
    $users = \DB::table(\DB::raw("({$distanceQuery->toSql()}) as distance_table"))
                ->mergeBindings($distanceQuery->getQuery())  // Bind parameters from the subquery
                ->where('distance', '<=', 20)  // Filter by 20 km radius
                ->join('users', 'users.id', '=', 'distance_table.id') // Join to get complete user info
                ->orderBy('distance', 'asc')
                ->get();

    return $users->count();
}
    
    public function getODataListCartDevice($user_id=0, $device_cart_id = null)
    {
        $carts = CartFood::with(['product' => function ($q) {
            $q->select('id', 'store_id', 'product_name', 'regular_price', 'sale_price', 'is_veg', 'promotion', 'product_images', 'pieces');
        }])->where(['user_id' => $user_id,'device_cart_id' => $device_cart_id])->get();

        $total = 0;
        $carts = $carts->map(function ($item) use (&$total) {
            $total += $item->quantity * ($item->product->sale_price ?? $item->product->regular_price);
            $item->product->product_images = $item->product->getFullImagePaths();
            $item->product->default_image = $item->product->product_images[0] ?? asset('/placeholder.jpg');
            $item->subtotal = (string) number_format($item->quantity * ($item->product->sale_price ?? $item->product->regular_price), 2, '.', '');
            $item->coupon_applied = "0";
            return $item;
        });

        $settings = SettingsModel::first();
        $tax_percentage = 0;
        $delivery_charge = 0;
        if (isset($settings->tax_percentage)) {
            $tax_percentage = $settings->tax_percentage;
        }

        if (isset($settings->shipping_charge)) {
            $delivery_charge = $settings->shipping_charge;
        }
        $tax_amount = ($total * $tax_percentage) / 100;

        $o_data['cart_items'] = convert_all_elements_to_string($carts);
        $o_data['cart_count'] = (string) $carts->count();
        $o_data['currency_code'] = config('global.default_currency_code');
        $o_data['cart_subtotal'] = (string) number_format($total, 2, '.', '');
        $o_data['tax_amount'] = (string) number_format($tax_amount, 2, '.', '');
        $o_data['delivery_charge'] = (string) number_format($delivery_charge, 2, '.', '');
        $o_data['cart_grand_total'] = (string) number_format($total + $tax_amount + $delivery_charge, 2, '.', '');
        $o_data['coupon_applied'] = "0";
        $o_data['deligate_id'] = $request->deligate_id??"5";


        $o_data['address_list'] = UserAdress::get_address_list($user_id)->toArray() ?? [];
        $o_data['address_list'] = convertNullToEmptyString($o_data['address_list'], true);

        $o_data = convert_all_elements_to_string($o_data);
        $o_data['default_address'] = (object)[];

        $default_address =  UserAdress::get_user_default_address($user_id);
        if ($default_address != null) {
            $default_address = $default_address->toArray();
            $o_data['default_address'] = convertNullToEmptyString($default_address, false);
        }

        return $o_data;
    }

    public function apply_food_coupon(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'coupon_code' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = validateAccesToken($request->access_token);
            $coupon = Coupons::where(['coupon_code' => $request->coupon_code, 'coupon_status' => 1])->where('start_date', '<=', date('Y-m-d'))->where('coupon_end_date', '>=', date('Y-m-d'))->first();
            if ($coupon) {
                $o_data = $this->getODataListCart($user_id,'',$request);
                
                if ($o_data['cart_count'] == 0) {
                    $status = "0";
                    $message = "No items in cart";
                    $errors = $validator->messages();
                    $o_data = [];
                } else if ($o_data['cart_grand_total'] < $coupon->minimum_amount) {
                    $status = "0";
                    $message = "Minimum order amount should be " . $coupon->minimum_amount;
                    $errors = $validator->messages();
                    $o_data = [];
                } else {
                    $applied_to = $coupon->applied_to;
                    $amount_type = $coupon->amount_type;
                    $amount = $coupon->coupon_amount;
                    $coupon_categories = FoodCouponCategory::where('coupon_id', $coupon->coupon_id)->get()->toArray();
                    $coupon_categories = array_column($coupon_categories, 'category_id');
                    $coupon_products = FoodCouponProduct::where('coupon_id', $coupon->coupon_id)->get()->toArray();
                    $coupon_products = array_column($coupon_products, 'product_id');
                    $discount = 0;
                    $is_applied = 0;
                    foreach ($o_data['cart_items'] as $key => $val) {
                        if ($applied_to == 3) {
                            $products_categories = FoodCategoryProduct::where('food_product_id', $val->product->id)->pluck('food_category_id')->toArray();
                            if (count(array_intersect($products_categories, $coupon_categories)) > 0) {
                                $dis = $amount;
                                if ($amount_type == 1) {
                                    $dis = ($val->subtotal * $amount) / 100;
                                }
                                $val->coupon_discount = $dis;
                                $val->grand_total = $val->subtotal - $dis;
                                $val->coupon_applied = "1";
                                $discount += $dis;
                                $is_applied = 1;
                            } else {
                                $val->coupon_discount = 0;
                                $val->coupon_applied = "0";
                                $val->grand_total = $val->subtotal;
                            }
                        } elseif ($applied_to == 4) {
                            if(empty($coupon_products)){
                                $dis = $amount;
                                    if ($amount_type == 1) {
                                        $dis = ($val->subtotal * $amount) / 100;
                                    }
                                    $val->coupon_discount = $dis;
                                    $val->grand_total = $val->subtotal - $dis;
                                    $val->coupon_applied = "1";
                                    $discount += $dis;
                                    $is_applied = 1;
                            }else{
                                if (in_array($val->product->id, $coupon_products) > 0) {
                                    $dis = $amount;
                                    if ($amount_type == 1) {
                                        $dis = ($val->subtotal * $amount) / 100;
                                    }
                                    $val->coupon_discount = $dis;
                                    $val->grand_total = $val->subtotal - $dis;
                                    $val->coupon_applied = "1";
                                    $discount += $dis;
                                    $is_applied = 1;
                                } else {
                                    $val->coupon_discount = 0;
                                    $val->coupon_applied = "0";
                                    $val->grand_total = $val->subtotal;
                                }
                            }
                        } else {
                            //$o_data = null;
                            $status = "0";
                            $message = "This Coupon is not available for food items";
                            $errors = $validator->messages();
                        }
                        $o_data['cart_items'][$key] = $val;
                    }
                    //printr($o_data['cart_grand_total']);
                    //printr($o_data);
                    $o_data['discount'] = number_format($discount, 2, '.', '');
                    $o_data['coupon_applied'] = ($is_applied ==1)?"1":"0";
                    $o_data['cart_grand_total'] = number_format($o_data['cart_grand_total'] - $discount, 2, '.', '');
                }
            } else {
                $o_data = null;
                $status = "0";
                $message = "Invalid Coupon";
                $errors = $validator->messages();
            }
        }

        $o_data['address_list'] = UserAdress::get_address_list($user_id);
        $o_data = convert_all_elements_to_string($o_data);
        $o_data['default_address'] = (object)[];

        $default_address =  UserAdress::get_user_default_address($user_id);
        if ($default_address != null) {
            $default_address = $default_address->toArray();
            $o_data['default_address'] = convertNullToEmptyString($default_address, false);
        }
        if(empty($o_data['store_details'])){
            $o_data['store_details'] = (object)[];
        }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object)$o_data]);
    }
}
