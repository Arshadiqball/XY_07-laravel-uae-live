<?php

namespace App\Http\Controllers\Table;

use App\Events\OrderPlacement;
use App\Http\Controllers\Controller;
use App\Models\CartVehicle;
use App\Models\Cities;
use App\Models\CountryModel;
use App\Models\FoodCategory;
use App\Models\Article;
use App\Models\FoodProduct;
use App\Models\OrderModel;
use App\Models\RestaurantTiming;
use App\Models\OrderProductsModel;
use App\Models\RestaurantTables;
use App\Models\States;
use App\Models\User;
use App\Models\VehicleBrands;
use App\Models\VehicleCategories;
use App\Models\CartFood;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use \Illuminate\Support\Str;
use Carbon\Carbon;
use function PHPUnit\Framework\matches;

class MenuController extends Controller
{
    public function index($id){
        $cart       = session()->get('cart', []);
        $order_type = session()->get('order_type', '');
        $device_cart_id = session()->get('device_cart_id')??'';
        if(!$device_cart_id){
            session()->put('device_cart_id', uniqid());
            $device_cart_id = session()->get('device_cart_id')??'';
        }
        $cartItems = CartFood::where('device_cart_id', $device_cart_id)->pluck('product_id')->toArray();
        
        $cartProducts = CartFood::with(['product','cart_combos','cart_combos.combo','cart_combos.combo.foodHeading','cart_combos.combo_item','cart_combos.combo_item.foodItem'])->where(['device_cart_id'=>$device_cart_id])->get();
        $total = 0;  


        foreach($cartProducts as $k => $item) {

            $combo_total = 0;

            
            if(!empty($item->cart_combos)) {
                foreach($item->cart_combos as $combo) {
                    $combo_total += ($combo->combo_quantity * ($combo->combo_item->extra_price??0));
                }
            }

            
            $productPrice = $item->product->sale_price ?? $item->product->regular_price;

            
            $itemTotal = ($productPrice * $item->quantity) + $combo_total;

            
            $cartProducts[$k]->subtotal = number_format($itemTotal, 2, '.', '');

            
            $total += $itemTotal;

            
            $cartProducts[$k]->combo_total = $combo_total;
        }

        
        $total = number_format($total, 2, '.', '');


      
        $cartCount  = CartFood::where(['device_cart_id'=>$device_cart_id])->get()->count();
        $table = "";
        $restaurant = "";
        if($order_type == "table") {
            
            $table      = RestaurantTables::findOrFail($id);
            
            $restaurant     = User::findOrFail($table->user_id);
            
            $storeId    = $table->user_id;
            $banner     = $table->user->banner_image;
            $logo_banner     = $table->user->user_image;
        } elseif ($order_type == "walk-in") {
            $restaurant     = User::findOrFail($id);
            $storeId        = $id;
            $banner         = $restaurant->banner_image;
            $logo_banner         = $restaurant->user_image;
        }
        elseif ($order_type == "drive") {
            $restaurant     = User::findOrFail($id);
            $storeId        = $id;
            $banner         = $restaurant->banner_image;
            $logo_banner         = $restaurant->user_image;
        }
        $restaurantTimings = RestaurantTiming::where('vendor_id', $storeId)->first();
        $currentDay = strtolower(date('l')); 
        $closingTime = $restaurantTimings ? Carbon::parse($restaurantTimings->{$currentDay . '_close'})->format('h:i A') : null;
        $timezone = 'Asia/Dubai';
        $closingTimecheck = $restaurantTimings ? Carbon::parse($restaurantTimings->{$currentDay . '_close'},$timezone) : null;
        $openingTimecheck = $restaurantTimings ? Carbon::parse($restaurantTimings->{$currentDay . '_open'},$timezone) : null;
        if ($openingTimecheck && $closingTimecheck && $closingTimecheck->lessThanOrEqualTo($openingTimecheck)) {
            $closingTimecheck = $closingTimecheck->addDay(); // 👈 Shift to next day
        }
        $categories = FoodCategory::with(['allChildren', 'products' => function ($query) use ($storeId) {
            $query->where('store_id', $storeId);
            $query->where('product_status', 1);
        }])
            ->where('parent_id', 0)
            ->where('deleted', 0)
            ->where('active', 1)
            ->where('store_id', $storeId)
            ->get();

        $products =FoodCategory::with(['products' => function ($query) use ($storeId) {
            $query->where('store_id', $storeId);
            $query->where('product_status', 1);
        },'products.foodProductCombo.combo_items','products.foodProductCombo.foodHeading','products.foodProductCombo.combo_items.foodItem'])->whereHas('products', function ($query) use ($storeId) {
            $query->where('store_id', $storeId);

        })
        ->where('deleted', 0)
            ->where('active', 1)
        ->where("store_id", $storeId)
            ->get();
        return view('table-order.menu.index', compact( 'banner','restaurantTimings','openingTimecheck','closingTimecheck','closingTime', 'id', 'categories', 'products', 'cartCount','cartItems','total','table','restaurant','order_type','logo_banner'));
    }

    public function foodDetails($id) {
        try {
            $food = FoodProduct::with(['foodProductCombo.combo_items_sub_titles','foodProductCombo.foodHeading','foodProductCombo.combo_items_sub_titles.foodItem','foodProductCombo.combo_items_sub_titles.sub_combo_items','foodProductCombo.combo_items_sub_titles.sub_combo_items.foodItem','foodProductCombo.combo_items_without_sub_titles','foodProductCombo.combo_items_without_sub_titles.foodItem','foodProductCombo.combo_items_without_sub_titles.sub_combo_items','foodProductCombo.combo_items_without_sub_titles.sub_combo_items.foodItem'])->where('id',$id)->get()->first();
            //printr($food->foodProductCombo->toArray()); exit;
            $storeId = $food->store_id ?? null;

            $restaurantTimings = RestaurantTiming::where('vendor_id', $storeId)->first();
            $currentDay = strtolower(now()->format('l'));
            $timezone = 'Asia/Dubai';
            $closingTime = $restaurantTimings ? Carbon::parse($restaurantTimings->{$currentDay . '_close'},$timezone) : null;
            $openingTime = $restaurantTimings ? Carbon::parse($restaurantTimings->{$currentDay . '_open'},$timezone) : null;
            $currentTime = $currentTime = now()->setTimezone($timezone);
            if ($openingTime && $closingTime && $closingTime->lessThanOrEqualTo($openingTime)) {
                $closingTime = $closingTime->addDay();
            }
 
            //$currentTime = now()->format('h:i A');
            
            //$isClosed = $closingTime && $currentTime->greaterThan($closingTime);
            $isClosed = (!$openingTime || !$closingTime) || $currentTime->lessThan($openingTime) || $currentTime->greaterThan($closingTime);
            $device_cart_id = session()->get('device_cart_id') ?? '';
            $quantityInCart = CartFood::where('device_cart_id', $device_cart_id)->where('product_id', $id)->sum('quantity');
            $current_item_data= CartFood::with(['cart_combos','cart_combos.combo','cart_combos.combo.foodHeading','cart_combos.combo_item'])->where(['device_cart_id'=>$device_cart_id])->where('product_id', $id)->get()->first();
            //printr($current_item_data->toArray());
            $food_product_combo_ids = [];
            $food_product_item_ids=[];
            if($current_item_data){
                foreach($current_item_data->cart_combos as $dc){
                    $food_product_combo_ids[]= $dc->food_product_combo_id;
                    $food_product_item_ids[$dc->food_product_combo_id][]= $dc->food_product_item_id;
                }
            }
            
            //printr($food_product_item_ids);
            $view = view('table-order.menu.product_details',compact('food','quantityInCart','closingTime','openingTime','currentTime','isClosed','current_item_data','food_product_combo_ids','food_product_item_ids'))->render();
            $o_data = ['html'=>$view];
            return response()->json(['status' => '1', 'message' => 'data fetched successfully','oData'=>$o_data]);
        }catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Unable to get food details.'.$e->getMessage()]);
        }
    }

    public function placeOrder(Request $request, $id)
    {
        try{
            $cartItems = session()->get('cart', []);
            if(empty($cartItems)) {
                return response()->json(['status' => 'error', 'message' => 'Cart is empty.']);
            }

            $rules = [
                'customer_name' => 'required|string|min:3|max:255',
                'customer_phone' => [
                    'required',
                    'regex:/^\+?[0-9]+$/',
                    'min:10', // Minimum length for phone number
                    'max:15', // Maximum length for phone number
                ],
            ];

            // Custom error messages
            $messages = [
                'customer_name.required' => 'Customer name is required.',
                'customer_name.string' => 'Customer name must be a string.',
                'customer_name.min' => 'Customer name must be at least 3 characters.',
                'customer_name.max' => 'Customer name cannot exceed 255 characters.',
                'customer_phone.required' => 'Customer phone number is required.',
                'customer_phone.regex' => 'Customer phone must only contain numbers and an optional leading "+".',
                'customer_phone.min' => 'Customer phone must be at least 10 digits.',
                'customer_phone.max' => 'Customer phone cannot exceed 15 digits.',
            ];

            // Perform validation
            $validator = Validator::make($request->all(), $rules, $messages);

            if ($validator->fails()) {
                // Return validation errors as JSON response
                return response()->json([
                    'status' => 'error',
                    'errors' => $validator->errors(),
                ], 422);
            }
            DB::beginTransaction();
            $order_type = session()->get('order_type', '');
            if($order_type == "table") {
                $table = RestaurantTables::findOrFail($id);
                $storeId = $table->user_id;
                $redirectURL = route("scan-qr.booking", ["id" => $id]);
            } elseif ($order_type == "walk-in") {
                $storeId = $id;
                $redirectURL = route("scan-qr.walk-in", ["id" => $id]);
            } elseif ($order_type == "drive") {
                $storeId = $id;
                $redirectURL = route("scan-qr.drive", ["id" => $id]);
            }

            $orderId = session()->get('order_id', '');

            $total = number_format(array_reduce($cartItems, function ($carry, $item) {
                return $carry + ($item['price'] * $item['quantity']);
            }, 0), 2);
            $vat = "0.00"; // Adjust if VAT logic is needed
            if(!empty($orderId)) {
                $order = OrderModel::find($orderId);
                $order->customer_name = $request->customer_name;
                $order->customer_phone = $request->customer_phone;
                $total = ($order->total+$total);
                $sub_total = $total;
                $order->total       = $total;
                $order->vat         = $vat;
                $order->grand_total = $sub_total;
                $order->save();
            } else {
                $order = new OrderModel();

                $order->type = 1;
                $order->order_from = match ($order_type) {
                    'table' => 1,
                    'drive' => 2,
                    'walk-in' => 3,
                    default => '0',

                };
                if($order_type == "table") {
                    $order->restaurant_table_id = $id;
                }


                $sub_total = $total;
                $order->total       = $total;
                $order->vat         = $vat;
                $order->grand_total = $sub_total;
                $order->status = config('global.order_status_pending');
                $order->booking_date = gmdate('Y-m-d H:i:s');
                $order->created_at = gmdate('Y-m-d H:i:s');
                $order->store_id  = $storeId;
                $order->customer_name = $request->customer_name;
                $order->customer_phone = $request->customer_phone;
                $order->save();
                $orderId = $order->order_id;
                $order->invoice_id = config('global.order_prefix').$orderId.time();
                $order->save();
            }


            foreach($cartItems as $cart) {
                $orderedProduct = new OrderProductsModel();
                $orderedProduct->order_id = $orderId;
                $orderedProduct->product_id = $cart['id'];
                $orderedProduct->quantity = $cart['quantity'];
                $orderedProduct->price = $cart['price'];
                $orderedProduct->total = ($cart['price'] * $cart['quantity']);
                $orderedProduct->notes = $cart['note'];

                $orderedProduct->save();
            }
            DB::commit();
            session()->remove('cart');
            session()->put('order_id', $orderId);
            session()->put('order_total', $total);


            $productsOrdered = [];
            foreach ($order->products as $datavalue) {
                $product = [
                    'product_id'    => $datavalue->product_id,
                    'quantity'      => $datavalue->quantity,
                    'price'         => $datavalue->price,
                    'total'         => $datavalue->total,
                    'notes'         => $datavalue->notes,
                    'name'          => $datavalue->product->product_name,
                    'quantity'      => $datavalue->quantity,
                    'price'         => $datavalue->sale_price,
                ];
                if(isset($datavalue->combo_items) && !empty($datavalue->combo_items)){
                    $combo_items = [];
                    foreach($datavalue->combo_items as $combo){
                        $combo_items[] = [
                            'product_name'    => $combo->product_item->product_name,
                            'quantity'        => $combo->combo_quantity,
                            'price'           => $combo->combo_unit_price,
                        ];
                    }
                    $product['combo_items'] = $combo_items;
                }

                $productsOrdered[] = $product;
            }

            $notification_data = [
                'type'              => $order_type,
                'id'                => $order->order_id,
                'invoice_id'        => $order->invoice_id,
                'store_id'          => $order->store_id,
                'name'              => $order->customer_name,
                'phone'             => $order->customer_phone,
                'created_at'        => web_date_in_timezone($order->created_at,'d-M-Y h:i A'),
                'total'             => $order->total,
                'grand_total'       => $order->grand_total,
                'service_charge'    => $order->application_fee,
                'productsOrdered'   => $productsOrdered,
            ];
            event(new OrderPlacement($notification_data));
            return response()->json(['status' => 'success', 'message' => 'Order placed successfully.', 'redirectURL'=>$redirectURL]);
        }catch(Exception $e){
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Unable to place order.']);
        }
    }

    public function afterOrder($id){
        $table = RestaurantTables::findOrFail($id);
        $restaurantName = $table->user->name;
        $logo           = $table->user->user_image;
        return view('table-order.menu.after-order', compact('restaurantName', 'logo', 'id'));
    }

    public function termsAndConditions(){
        $page = Article::find(2);
        return view('table-order.terms-and-conditions',compact('page'));
    }

    public function aboutUs(){
        return view('table-order.about-us');
    }

    public function addVehicle($id){
        $vehicleBrand = VehicleBrands::orderBy("name", "asc")->get();
        $countries    = CountryModel::orderBy("name", "asc")->where("deleted", 0)->get();
        $categories = VehicleCategories::orderBy("name", "asc")->get();
        return view('table-order.menu.add-vehicle', compact('id', 'vehicleBrand', 'countries', 'categories'));
    }

    public function getStates($id){
        try {
            $states = States::where("country_id", $id)
                ->where("deleted", 0)
                ->orderBy("name", "asc")
                ->get();
            $statesData = "";
            foreach($states as $state){
                $statesData.= '<li class="list-group-item list-group-item-action" data-bs-dismiss="offcanvas" data-value="'.$state->id.'">'.$state->name.'</li>';
            }
            return response()->json([
                'status' => 'success',
                'statesData' => $statesData,
                'message'=>'States fetch successfully.'
            ]);
        }catch (Exception){
            return response()->json(['status' => 'error', 'message' => 'Unable to get states.']);
        }

    }

    public function getCities($id) {
        try {
            $cities = Cities::where("country_id", $id)
                ->where("deleted", 0)
                ->where("active", 1)
                ->orderBy("name", "asc")
                ->get();
            $citiesData = "";
            foreach($cities as $city){
                $imagePath = isset($city->plate_image) && $city->plate_image ? asset('storage/cities/' . $city->plate_image) : asset('images/placeholder.png');
                $citiesData.= '<li class="list-group-item list-group-item-action" data-bs-dismiss="offcanvas" data-value="'.$city->id.'" data-image="' . $imagePath . '">'.$city->name.'</li>';
            }
            return response()->json([
                'status' => 'success',
                'citiesData' => $citiesData,
                'message'=>'Cities fetch successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unable to get cities.'
            ]);
        }
    }


    public function saveVehicle(Request $request){
        try {
            $device_cart_id = session()->get('device_cart_id', '');
            $validator = Validator::make($request->all(), [
                'brandValue'    => 'required',
                'countryValue'  => 'required',
               // 'stateValue'    => 'required',
               'brandLogoPath'  => 'required',
               'regionViewPath'  => 'required',
                'cityValue'     => 'required',
                'categoryValue' => 'required',
                'plate_number'  => 'required',
                'customer_name' => 'required|string|min:3',
                'mobile' => [
                    'required',
                    'regex:/^\+?[0-9]+$/',
                    'min:10',
                    'max:15'
                ],
            ],[
                'mobile.required' => 'Mobile number is required.',
                'mobile.regex'    => 'mobile must only contain numbers and an optional leading "+".',
                'mobile.min'      => 'Mobile must be at least 10 digits.',
                'mobile.max'      => 'Mobile cannot exceed 15 digits.'
            ]);

            // Check if validation fails
            if ($validator->fails()) {
                return response()->json([
                    'status'=> 'success',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $cartVehicle                 = new CartVehicle();
            $cartVehicle->device_cart_id = $device_cart_id;
            $cartVehicle->brand_id       = $request->brandValue;
            $cartVehicle->brand_logo      = $request->input('brandLogoPath', 'default-logo.png');
            $cartVehicle->city_logo      = $request->input('regionViewPath', 'default-logo.png');
            $cartVehicle->country_id     = $request->countryValue;
           // $cartVehicle->state_id       = $request->stateValue;
            $cartVehicle->city_id        = $request->cityValue;
            $cartVehicle->category       = $request->categoryValue;
            $cartVehicle->plate_number   = $request->plate_number;
            $cartVehicle->customer_name  = $request->customer_name;
            $cartVehicle->customer_phone = $request->mobile;
            $cartVehicle->special_request = $request->special_request;
            $cartVehicle->save();
            return response()->json([
                'status'=> 'success',
                'message' => 'Form submitted successfully!',
                'redirectURL' => route('pay.bill', ['id'=>session()->get('identifier')])
            ]);
        }catch (Exception $e) {
            echo $e->getMessage();
            return response()->json([
                'status' => 'error',
                'message' => 'Unable to save vehicle.'
            ]);
        }
    }
}
