<?php

namespace App\Http\Controllers\Table;

use App\Events\OrderPlacement;
use App\Http\Controllers\Controller;
use App\Models\FoodProduct;
use App\Models\OrderModel;
use App\Models\CartFood;
use App\Models\FoodCartComboItems;
use App\Models\OrderProductsModel;
use App\Models\FoodOrderComboItems;
use App\Models\RestaurantTables;
use Exception, Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;

class CartController extends Controller
{
    public function index($id=null)
    {
        try {
            $customer_name = '';
            $customer_phone = '';
            $device_cart_id = session()->get('device_cart_id')??'';
            if(!$device_cart_id){
                session()->put('device_cart_id', uniqid());
                $device_cart_id = session()->get('device_cart_id')??'';
            }
            $o_data = $this->get_cart_list($device_cart_id);
            $total = $o_data['total'];
            $cart = $o_data['list'];
            $order_id = session()->get('order_id', '');
            if(!empty($order_id)) {
                $order = OrderModel::find($order_id);
                $customer_name = $order->customer_name;
                $customer_phone = $order->customer_phone;
            }
            $cartData = View::make('table-order.menu.cart', compact('cart', 'total', 'customer_phone', 'customer_name', 'id'))->render();
            return response()->json([
                "status"=>"success",
                "cartData" => $cartData,
                "message" => "Cart loaded successfully."
            ]);
        } catch(Exception $e) {
            echo $e->getMessage();
            return response()->json([
                "status"=>"error",
                "message"=>"An error occurred while loading the cart.".$e->getMessage().$e->getLine()
            ]);
        }
    }

    public function get_cart_list($device_cart_id=''){
        $o_data = [];
        $total = 0;
        $list = CartFood::with(['product','cart_combos','cart_combos.combo','cart_combos.combo.foodHeading','cart_combos.combo_item','cart_combos.combo_item.foodItem'])->where(['device_cart_id'=>$device_cart_id])->get();
        foreach($list as $k=>$item){
            

            $combo_total = 0;
            if(!empty($item->cart_combos)){
                foreach($item->cart_combos as $combo){
                    
                    $combo_total = $combo_total + ( $combo->combo_quantity * ($combo->combo_item->extra_price??0));
                }
            }
            $list[$k]->combo_total = $combo_total;
            $total += ($item->quantity * ($item->product->sale_price ?? $item->product->regular_price)) + $combo_total;
            $sb_total = $item->quantity * ($item->product->sale_price ?? $item->product->regular_price);
            $sb_total = $sb_total + $combo_total;
            $list[$k]->subtotal = (string) number_format($sb_total, 2, '.', '');
        }
        //printr($list->toArray());
        $o_data['total'] = $total;
        $o_data['cart_count'] = $list->count();
        $o_data['list'] = $list;
        //printr($list->toArray());
        return $o_data;
    }

    public function add(Request $request){
        try {
           // session()->remove('cart');
            // Attempt to find the product
            $product = FoodProduct::findOrFail($request->id);

            // Check if the product is available in sufficient stock
            /*if ($product->stock < $request->quantity) {
                return back()->with('error', 'Product not available or insufficient stock.');
            }*/

            $cart = session()->get('cart', []);

            // Add or update the product in the cart
            if (isset($cart[$product->id])) {
                $cart[$product->id]['quantity'] += $request->quantity;
            } else {
                $cart[$product->id] = [
                    'id'       => $product->id,
                    'name'     => $product->product_name,
                    'price'    => number_format($product->regular_price,2),
                    'quantity' => $request->quantity,
                    'note'     => $request->note,
                    'image'    => $product->processed_default_image,
                    'category' => $request->category
                ];
            }
            session()->put('cart', $cart);
            return response()->json([
                "status"    => 'success',
                "message"   => 'Food added to cart.',
                "count"     => count($cart),
                "cart_text" => '<i class="bi bi-cart-check me-2"></i> View in Cart ('.count($cart).' items)'
            ]);
        } catch (ModelNotFoundException $e) {
            // Handle the case where the product was not found
            return response()->json([
                "status"=>"error",
                "message"=>"Product not found."
            ], 500);
        } catch (Exception $e) {
            // Handle other potential exceptions
            return response()->json([
                "status"=>"error",
                "message"=>"An error occurred while adding the product to the cart."
            ]);
        }
    }

    public function remove(Request $request)
    {
        try {
            // Validate the input
            $validator = Validator::make($request->all(), [
                'cart_id' => 'required|integer',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Unable to remove product from cart. Please try again.',
                ], 422);
            }

           

           $device_cart_id = session()->get('device_cart_id')??'';
            if(!$device_cart_id){
                session()->put('device_cart_id', uniqid());
                $device_cart_id = session()->get('device_cart_id')??'';
            }

            CartFood::where(['id'=>$request->cart_id])->delete();

            $o_data = $this->get_cart_list($device_cart_id);
            $total = $o_data['total'];
            $vat = 0;
            $sub_total = $total;
            return response()->json([
                'status'    => 'success',
                'message'   => 'Removed from cart successfully.',
                'total'     => "AED ".$total,
                'vat'       => "AED ".$vat,
                'sub_total' => "AED ".$sub_total,
                "count"     => $o_data['cart_count'],
            ]);
        } catch (Exception $e) {
            // Handle unexpected errors
            return response()->json([
                'status'  => 'error',
                'message' => 'An error occurred while removing the product from the cart.',
            ], 500);
        }
    }

    public function removeProductFromcart(Request $request)
    {
        try {
            // Validate the input (product_id instead of cart_id)
            $validator = Validator::make($request->all(), [
                'product_id' => 'required|integer',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Unable to remove product from cart. Please try again.',
                ], 422);
            }

            // Get the device cart ID from session or generate a new one
            $device_cart_id = session()->get('device_cart_id') ?? '';
            if (!$device_cart_id) {
                session()->put('device_cart_id', uniqid());
                $device_cart_id = session()->get('device_cart_id') ?? '';
            }

            // Remove the product from the cart based on the product_id
            CartFood::where('device_cart_id', $device_cart_id)
                    ->where('product_id', $request->product_id)
                    ->delete();

            // Get the updated cart data
            $o_data = $this->get_cart_list($device_cart_id);
            $total = $o_data['total'];
            $vat = 0;
            $sub_total = $total;

            return response()->json([
                'status'    => 'success',
                'message'   => 'Removed from cart successfully.',
                'total'     => "AED " . number_format($total, 2),
                'vat'       => "AED " . number_format($vat, 2),
                'sub_total' => "AED " . number_format($sub_total, 2),
                "count"     => $o_data['cart_count'],
            ]);
        } catch (Exception $e) {
            // Handle unexpected errors
            return response()->json([
                'status'  => 'error',
                'message' => 'An error occurred while removing the product from the cart.',
            ], 500);
        }
    }


    public function update(Request $request)
    {
        try {
            // Validate the input
            $validator = Validator::make($request->all(), [
                'product_id' => 'required|integer',
                'quantity'   => 'required|integer|min:1',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => $validator->errors()->first(),
                    'errors'  => $validator->errors(),
                ], 422);
            }
            $device_cart_id = session()->get('device_cart_id')??'';
            if(!$device_cart_id){
                session()->put('device_cart_id', uniqid());
                $device_cart_id = session()->get('device_cart_id')??'';
            }
            $check = CartFood::where(['id'=>$request->cart_id,'product_id'=>$request->product_id,'device_cart_id'=>$device_cart_id])->get();
            
            if($check->count() > 0){
                $cart = CartFood::find($check->first()->id);
            }else{
                $cart = new CartFood();
                $cart->device_cart_id = $device_cart_id;
                $cart->created_at = gmdate('Y-m-d H:i:s');
                $cart->product_id = $request->product_id;
                $cart->store_id = $product->vendor_id??0;
            }
            
            $cart->quantity = $request->quantity;
            $cart->updated_at = gmdate('Y-m-d H:i:s');
            $cart->save();
            
            $o_data = $this->get_cart_list($device_cart_id);
            $total = $o_data['total'];
            $vat = "0.00"; // Adjust if VAT logic is needed
            $sub_total = $total;

            return response()->json([
                'status'    => 'success',
                'message'   => 'Cart updated successfully.',
                'total'     => "AED ".$total,
                'vat'       => "AED ".$vat,
                'sub_total' => "AED ".$sub_total,
            ]);
        } catch (\Exception $e) {
            // Handle unexpected errors
            return response()->json([
                'status'  => 'error',
                'message' => 'An error occurred while updating the cart.'.$e->getLine(),
                'error'   => $e->getMessage(),
            ], 500);
        }
    }


    public function add_food_to_cart(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'product_id' => 'required|numeric|gte:1',
            'quantity' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return response()->json(['status' => $status, 'errors' => (object) $errors, 'message' => $message, 'oData' => (object)$o_data], 200);
        }

        $device_cart_id = session()->get('device_cart_id')??'';
        if(!$device_cart_id){
            session()->put('device_cart_id', uniqid());
            $device_cart_id = session()->get('device_cart_id')??'';
        }

        $product = FoodProduct::findOrFail($request->product_id);

        $check = CartFood::where(['device_cart_id'=>$device_cart_id,'product_id'=>$request->product_id])->get();
        if($check->count() > 0){
            $cart = CartFood::find($check->first()->id);
            //$cart->quantity += $request->quantity;
            if ($request->quantity == $cart->quantity) {
                $cart->quantity += 1; 
            } else {
                $cart->quantity = $request->quantity; 
            }
        }else{
            $cart = new CartFood();
            $cart->device_cart_id = $device_cart_id;
            $cart->created_at = gmdate('Y-m-d H:i:s');
            $cart->product_id = $request->product_id;
            $cart->quantity = $request->quantity;
        }
        $cart->store_id = $product->vendor_id??0;
       // $cart->quantity = $request->quantity;
        $cart->spl_note = $request->spl_note;
        $cart->updated_at = gmdate('Y-m-d H:i:s');
        $cart->save();
        if(isset($request->add_ons) && !empty($request->add_ons)){
            $addons = $request->add_ons;
            
            foreach($addons as $key=>$value){
                $combo_id = $key;
                foreach($value as $item_id){
                    $check_exist_addon = FoodCartComboItems::where(['cart_id'=>$cart->id,'user_id'=>0,'food_product_combo_id'=>$combo_id,'food_product_item_id'=>$item_id])->get();
                    if($check_exist_addon->count() > 0){
                        $combo = FoodCartComboItems::find($check_exist_addon->first()->id);
                        $combo->combo_quantity = 1;//$combo->combo_quantity + 1;
                    }else{
                        $combo = new FoodCartComboItems();
                        $combo->cart_id = $cart->id;
                        $combo->user_id = 0;
                        $combo->food_product_combo_id = $combo_id;
                        $combo->food_product_item_id = $item_id;
                        $combo->combo_quantity = 1;
                        $combo->created_at = gmdate('Y-m-d H:i:s');
                    }
                    $combo->updated_at = gmdate('Y-m-d H:i:s');
                    $combo->save();
                }
            }
        }
        
        $status = "1";
        $message = "Item added to cart";

        $o_data['cart_count'] = CartFood::where(['device_cart_id'=>$device_cart_id])->get()->count();
        $o_data = $this->get_cart_list($device_cart_id);
        $total = $o_data['total'];
        
        

        return response()->json(['status' => $status, 'errors' => (object) $errors, 'message' => $message, 'oData' => (object)$o_data ,'total' => "AED " . $total], 200);
    }

    public function placeOrder(Request $request, $id)
    {
        try{
            $device_cart_id = session()->get('device_cart_id')??'';
            if(!$device_cart_id){
                session()->put('device_cart_id', uniqid());
                $device_cart_id = session()->get('device_cart_id')??'';
            }
            $o_data = $this->get_cart_list($device_cart_id);
            $total = $o_data['total'];
            $cartItems = $o_data['list'];
            if(empty($cartItems)) {
                return response()->json(['status' => 'error', 'message' => 'Cart is empty.']);
            }

            $rules = [
                'customer_name' => 'required|string|min:3|max:255',
                'customer_phone' => [
                    'required',
                    'regex:/^\+?[0-9]+$/',
                    'min:9', // Minimum length for phone number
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
            //DB::beginTransaction();
            $order_type = session()->get('order_type', '');
            /*if($order_type == "table") {
                $table = RestaurantTables::findOrFail($id);
                $storeId = $table->user_id;
                $redirectURL = route("scan-qr.table", ["id" => $id]);
            } elseif ($order_type == "walk-in") {
                $storeId = $id;
                $redirectURL = route("pay.bill", ["id" => $id]);
                session()->put('customer_name', $request->customer_name);
                session()->put('customer_phone', $request->customer_phone);
                return response()->json(['status' => 'success', 'message' => 'Order placed successfully.', 'redirectURL'=>$redirectURL, 'order_type'=>$order_type]);
            } elseif ($order_type == "drive") {
                $storeId = $id;
                $redirectURL = route("scan-qr.drive", ["id" => $id]);
            }*/
            

            session()->put('customer_name', $request->customer_name);
            session()->put('customer_phone', $request->customer_phone);
            session()->put('special_request', $request->special_request);

            $redirectURL = route("pay.bill", ["id" => $id]);

            $orderId = session()->get('order_id', '');

            
            /*$vat = "0.00"; // Adjust if VAT logic is needed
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
            }*/


            /*foreach($cartItems as $cart) {
                $orderedProduct = new OrderProductsModel();
                $orderedProduct->order_id = $orderId;
                $orderedProduct->product_id = $cart->product_id;
                $orderedProduct->quantity = $cart->quantity;
                $orderedProduct->price = $cart->product->sale_price;
                $orderedProduct->total = $cart->subtotal;//($orderedProduct->price * $cart->quantity);
                $orderedProduct->notes = $cart->spl_note;

                $orderedProduct->save();

                if(!empty($cart->cart_combos)){
                        foreach($cart->cart_combos as $combo){
                            if(is_array($combo)){
                                $combo = ( object)$combo;
                            }
                            $order_combo  = new FoodOrderComboItems();
                            $order_combo->order_id = $orderId;
                            $order_combo->order_product_id = $orderedProduct->id;
                            $order_combo->user_id  = 0;
                            $order_combo->food_product_combo_id = $combo->food_product_combo_id;
                            $order_combo->food_product_item_id = $combo->food_product_item_id;
                            $order_combo->food_product_id = $combo->combo_item->food_product_id??$combo->combo_item['food_product_id'];
                            $order_combo->combo_quantity = $combo->combo_quantity;
                            $order_combo->combo_unit_price = $combo->combo_item->extra_price??$combo->combo_item['extra_price'];
                            $order_combo->combo_total_price = ( ($combo->combo_item->extra_price??$combo->combo_item['extra_price']) * $combo->combo_quantity );
                            $order_combo->created_at = gmdate('Y-m-d H:i:s');
                            $order_combo->updated_at = gmdate('Y-m-d H:i:s');
                            $order_combo->save();
                        }
                    }
            }*/
           // DB::commit();
            //session()->remove('cart');
           // session()->put('order_id', $orderId);
            //session()->put('order_total', $total);
            //CartFood::where(['device_cart_id'=>$device_cart_id])->delete();


            /*$productsOrdered = [];
            foreach ($order->products as $datavalue) {
                $product = [
                    'product_id'    => $datavalue->product_id,
                    'total'         => $datavalue->total,
                    'notes'         => $datavalue->notes,
                    'name'          => $datavalue->product->product_name,
                    'quantity'      => $datavalue->quantity,
                    'price'         => $datavalue->price,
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
            }*/

            /*$notification_data = [
                'type'              => $order_type,
                'id'                => $order->order_id,
                'invoice_id'        => $order->invoice_id,
                'store_id'          => $order->store_id,
                'name'              => $order->customer_name,
                'phone'             => $order->customer_phone,
                'created_at'        => web_date_in_timezone($order->created_at,'d-M-Y h:i A'),
                'total'             => $order->total,
                'grand_total'       => $order->grand_total,
                'service_charge'    => $order->application_fee??'0.00',
                'productsOrdered'   => $productsOrdered,
                'tip_amount'        => $order->tip_amount??'0.00',
            ];

            if ($order_type == 'table') {
                $notification_data['table_name'] = $order->restaurantTable->name;
            } else if($order_type == 'drive') {
                $notification_data['vehicle'] = [
                    'country' =>$order->drive->country->name,
                    'state'   =>$order->drive->state->name,
                    'city'     => $order->drive->city->name,
                    'brand'   => $order->drive->brand->name,
                    'plate_number' => $order->drive->plate_number,
                    'category' => $order->drive->category,
                ];
            }
            exec("php " . base_path() . "/artisan food_send_status_nottification:seller " . $order->order_id . " > /dev/null 2>&1 & ");
            event(new OrderPlacement($notification_data));*/
            
            return response()->json(['status' => 'success', 'message' => 'Order placed successfully.', 'redirectURL'=>$redirectURL, 'order_type'=>$order_type]);
        }catch(Exception $e){
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Unable to place order.'.$e->getMessage().$e->getLine()]);
        }
    }
}
