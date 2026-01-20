<?php

namespace App\Http\Controllers\Api\v1;

use App\Models\OrderModel;
use App\Models\VendorModel;
use Illuminate\Http\Request;
use App\Models\OrderProductsModel;
use App\Models\OrderStatusHistroy;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Coupons;
use App\Models\CartFood;
use App\Models\UserAdress;
use App\Models\CouponHistory;
use App\Models\PaymentReport;
use App\Models\UserDeligateServices;
use App\Models\DriverAllotedOrders;
use App\Models\FoodOrderComboItems;
use App\Models\UserVehicle;
use App\Models\TempOrderModel;
use App\Models\TempOrderProductsModel;
use App\Models\TempFoodOrderComboItems;
use App\Rules\ValidateCouponCode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;


class FoodOrderController extends Controller
{
    // returns invoice id, payemnt_ref
    public function payment_init_paytab($grand_total = 0, $invoice_id='' ,$user_id, $address_id, $tax_amount = 0,$payment_by_wallet=0,$token_id='',$payment_type=1)
    {
        $invoice_id = (string)$invoice_id;
        if ($grand_total > 0) { 
            $user = User::with(['state','city','country'])->where(['id' => $user_id])->get()->first();
            $address = UserAdress::get_address_details($address_id);
            
            //  $url      = "https://secure.paytabs.sa/payment/request";
            //  $post     = array(
            //          "profile_id"=>(string)config('global.paytab_profile_id'), 
            //          "tran_type"=>"auth",
            //          "tran_class"=>"ecom",
            //          "cart_id"=> $invoice_id,
            //          "cart_description"=>"live market order purchase",
            //          "cart_currency"=>config('global.default_currency_code'),
            //          "cart_amount"=> (string) number_format($grand_total, 2, '.', ''),
            //          "callback"=>asset('paytabs/payment'),
            //          "return"=>asset('paytabs/payment')
            //      );

            //  $header   = array("authorization:".config('global.paytab_auth_key')."","content-type:application/json");
            
            $post     = array(
                     'amount'=>round($grand_total,2),
                     'currency'=>'SAR',
                     'customer_initiated'=>true,
                     'threeDSecure'=>true,
                     'save_card'=>false,
                     'description'=>"Ecomerce Order",
                     'metadata'=>[
                            'udf1'=>'Metadata 1'
                         ],
                      'reference'=>[
                            'transaction'=>"txn_".$invoice_id,
                            'order'=>'ord_'.$invoice_id,
                          ],
                      'receipt'=>[
                            'email'=>false,
                            'sms'=>false
                          ],
                      'customer'=>[
                            'first_name'=> $user->name??'test',
                            'email'=>$user->email??'livemarket@yopmail.com',
                            'phone'=>[
                                    'country_code'=>$user->dial_code??'',
                                    'number'=>$user->phone??'9876543210'
                                ]
                          ],
                        'merchant'=>[
                                'id'=>config('global.o_tab_marchent_id')
                            ],
                        'source'=>['id'=>$token_id],
                        'post'=>[
                                'url'=>(string)url('/o_tab_food_post')
                            ],
                        'redirect'=>['url'=>(string)url('/o_tab_food_success')]
                 );
            
             $ret = (object)[];
             
             $auth_id = '';
             if($payment_type != 3){
                $ret = o_tab_payment_create_authrize($post);
                if($ret){
                    $auth_id = $ret->id;
                    
                }else{
                    $errors=[];
                    $o_data=[];
                    $status = "0";
                    $message = "invalid token id";
                    return array("status" => 0, "message" => $message);
                }
             }
             $o_data['o_tab_transaction'] = $ret;
             
             $postdata = json_encode($post);
             $o_data['transaction_data'] = $post;
             $user_data= [
                 'full_name' => $user->name,
                 'email'     => $user->email??'livemarket@yopmail.com',
                 'phone'     => ($user->phone != '')?$user->phone:'9876543210',
                 'user_address'=> $address->address??'dubai mall city',
                 'city'      => $user->city->name??'dubai',
                 'state'      => $user->state->name??'dubai',
                 'country'      => $user->country->name??'Saudi Arabia',
                 'country_code'      => $user->country->prefix??'SA',
                 'postcode'=>$address->postcode??'1111'
              ];
             $o_data['user'] = convert_all_elements_to_string($user_data);
             if($address){
                $o_data['user_address'] = convert_all_elements_to_string($address->toArray());
             }else{
                 $o_data['user_address'] = (object)[];
             }
             
             $o_data['payment_ref'] = $invoice_id;
             $o_data['marchent_country_code'] = "SA";
            
             
             $paymentreport = [
                'transaction_id' => $invoice_id,
                'payment_status' => 'P',
                'user_id' => $user->id,
                'ref_id' => $invoice_id,
                'amount' => $grand_total,
                'created_at' => gmdate('Y-m-d H:i:s'),
                'wallet_amount_used' => $payment_by_wallet,
            ];
            $subTotal = $grand_total;
            $paymentreport['vat'] = $tax_amount;
            \App\Models\PaymentReport::insert($paymentreport);

            return array("status" => 1, "message" => "Successful", "oData" => $o_data);


        }
        return array("status" => 0, "message" => "Amount is not valid");

    }
    public function payment_init(Request $request, FoodCartController $foodCartController)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = validateAccesToken($request->access_token);

        $cartList = $foodCartController->getODataListCart($user_id,'',$request);
        $rules = [
            'access_token' => 'required',
            'payment_type' => 'required|integer|min:1',
            'address_id' => 'required|integer|min:1'
        ];

        if ($request->filled('coupon_code')) {
            $rules['coupon_code'] = [
                new ValidateCouponCode($user_id, $cartList['cart_subtotal']),
                function ($attribute, $value, $fail) {
                    $coupon = Coupons::where('coupon_code', $value)->first();
                    if (!$coupon) {
                        $fail($attribute . ' is invalid.');
                    } elseif ($coupon->applied_to != '3' && $coupon->applied_to != '4') {
                        $fail("This Coupon is not available for food items");
                    }
                }
            ];

            $cartList = $foodCartController->apply_food_coupon($request)->getData()->oData;
            $cartList = json_decode(json_encode($cartList), true);
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
        }
        
        if($cartList['is_driver_available'] == 0){
            $status = "0";
            $message = __("messages.no_driver_available_to_take_order");

            return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
        }

        $amount_to_pay = $cartList['cart_grand_total'];
        if(is_array($cartList['store_details'])){
            $cartList['store_details'] = (object)$cartList['store_details'];
        }
        if($cartList['store_details']->active != 1 || $cartList['store_details']->hide_profile != 0){
            $message = "Store is currently not active to serve your request";
        }else{
            if ((int) $amount_to_pay == 0) {
                $message = "Your cart is empty";
                return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
            }
            else{
                
                $wallet_amount_used = 0;
                $temp_id =config('global.order_prefix') . $user_id . time();
                if ($request->payment_type == 1 || $request->payment_type == 3 || $request->payment_type == 4) {
                        //$o_data = $this->payment_init_stripe($payment_token = $temp_id, $invoice_id = $temp_id, $amount_to_pay, $wallet_amount_used, $user_id, $request->address_id, $cartObj->tax);
                        $data = $this->payment_init_paytab($amount_to_pay, $invoice_id=time() ,$user_id, $request->address_id??0,$cartList['tax_amount'],$wallet_amount_used,$request->token_id,$request->payment_type);
                        
                        if($data['status'] == 1){
                            $o_data = $data['oData'];
                            $o_data['invoice_id'] = (string)$temp_id;
                            
                            CartFood::where(['user_id'=>$user_id])->update(['o_tab_auth_id' => $o_data['o_tab_transaction']->id??'']);
                            $this->create_temp_order($user_id,$request);
                            $status = "1";
                            $message = $data['message']??'';
                        }else{
                            $status = "0";
                            $message = $data['message']??'';
                        }
                        
                }else{
                    $o_data['invoice_id'] = $temp_id;
                }
                
                
            }
        }

        

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    
    private function create_temp_order($user_id,$request ){
       
                $foodCartController = new FoodCartController();
                $cartList = $foodCartController->getODataListCart($user_id,'',$request);
    
                $temp_id = $request->invoice_id ??config('global.order_prefix') . $user_id . time();
                $selected_store_id=$this->getStoreIdFromCart($user_id);
                
                $casher_user_id=0;
                if($selected_store_id){
                    $casher = User::where(['parent_user_id'=>$selected_store_id,'is_default_cashier'=>1])->get();
                    if($casher->count() > 0){
                        $casher_user_id = $casher->first()->id;
                    }
                }
                
                $vendor_data = DB::table('users')->where(['id'=>$selected_store_id])->get()->first();
                //printr($vendor_data);
    
                $order = new TempOrderModel();
                $order->user_id = $user_id;
                $order->address_id = $request->address_id;
                $order->total = $cartList['cart_subtotal'];
                $order->vat = $cartList['tax_amount'];
                $order->discount = $cartList['discount'] ?? 0;
                $order->grand_total = $cartList['cart_grand_total'];
                $order->application_fee = $cartList['application_fee'];
                $order->payment_mode = $request->payment_type;
                $order->invoice_id = $temp_id;
                $order->temp_id = $temp_id;
                $order->request_deligate = $request->request_deligate ?? '';
                $order->coupon_code = $request->coupon_code ?? null;
                $order->coupon_id = $request->coupon_code ? (Coupons::where('coupon_code', $request->coupon_code)->first()->coupon_id ?? null) : null;
                $order->shipping_charge = $cartList['delivery_charge'];
                $order->store_id = $selected_store_id;
                //$order->status = config('global.order_status.pending') ?? 0;
                //$order->type = OrderModel::FoodOrderCode;
                //$order->o_tab_auth_id = $auth_id;
                $order->tip_amount = $request->tip_amount??0;
                $order->casher_user_id = $casher_user_id;
                
                //$order->scheduled_date = ($request->scheduled_date != '')?get_date_in_timezone($request->scheduled_date,'Y-m-d H:i:s','Asia/Dubai',$request->timezone??'Asia/Dubai'):'';
                //$order->scheduled_date = ($request->scheduled_date != '')?date('Y-m-d H:i:s',strtotime($request->scheduled_date)):'';
                
                if($vendor_data->user_type_id == 3){
                    if($request->scheduled_date){
                        $inputDate = $request->input('scheduled_date');
                        $convertedDate = convertArabicToEnglishNumbersIfNeeded($inputDate);
                        $request->merge(['scheduled_date' => $convertedDate]);
                        $order->scheduled_date = ($request->scheduled_date != '')?$request->scheduled_date:'';
                        //$order->scheduled_date = ($request->scheduled_date != '')?gmdate('Y-m-d H:i:s',strtotime($request->scheduled_date)):'';
                        $order->scheduled_date = ($request->scheduled_date != '')?get_date_in_timezone($request->scheduled_date,'Y-m-d H:i:s','Asia/Riyadh',$request->timezone??'Asia/Riyadh'):'';
                        $order->scheduled_date_text = $request->scheduled_date_text;
                    }
                }
    
                $order->save();
    
                $order_id = $order->id;
                $cartItems = (object) $cartList['cart_items'];
                $order->o_tab_auth_id = $cartList['cart_items'][0]->o_tab_auth_id??'';
                $order->save();
                
                foreach ($cartItems as $item) {
                    $item = (object) $item;
                    $item->product = (object) $item->product;
    
                    $order_prds = new TempOrderProductsModel();
    
                    $order_prds->order_id = $order_id;
                    $order_prds->product_id = $item->product->id;
                    // $order_prds->promotion = $item->product->promotion;
                    $order_prds->quantity = $item->quantity;
                    $order_prds->price = $item->product->sale_price;
                    $order_prds->discount = isset($item->discount) ? $item->discount : 0;
                    $order_prds->total = $item->subtotal;
                    $order_prds->vendor_id = $item->product->store_id;
                    $order_prds->save();
                    
                    if(!empty($item->cart_combos)){
                        foreach($item->cart_combos as $combo){
                            $order_combo  = new TempFoodOrderComboItems();
                            $order_combo->order_id = $order_id;
                            $order_combo->order_product_id = $order_prds->id;
                            $order_combo->user_id  = $order->user_id;
                            $order_combo->food_product_combo_id = $combo->food_product_combo_id;
                            $order_combo->food_product_item_id = $combo->food_product_item_id;
                            $order_combo->food_product_id = $combo->combo_item->food_product_id;
                            $order_combo->combo_quantity = $combo->combo_quantity;
                            $order_combo->combo_unit_price = $combo->combo_item->extra_price;
                            $order_combo->combo_total_price = ($combo->combo_item->extra_price * $combo->combo_quantity);
                            $order_combo->created_at = gmdate('Y-m-d H:i:s');
                            $order_combo->updated_at = gmdate('Y-m-d H:i:s');
                            $order_combo->save();
                        }
                    }
                }
    
    
                
    
                
            
    }
    public function order_request(Request $request, FoodCartController $foodCartController)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = validateAccesToken($request->access_token);

        $cartList = $foodCartController->getODataListCart($user_id,'',$request);

        $rules = [
            'access_token' => 'required',
            'payment_type' => 'required|integer|min:1',
            'address_id' => 'required|integer|min:1',
            'request_deligate' => 'required|integer|min:1',
        ];

        if ($request->filled('coupon_code')) {
            $rules['coupon_code'] = [
                new ValidateCouponCode($user_id, $cartList['cart_subtotal']),
                function ($attribute, $value, $fail) {
                    $coupon = Coupons::where('coupon_code', $value)->first();
                    if (!$coupon) {
                        $fail($attribute . ' is invalid.');
                    } elseif ($coupon->applied_to != '3' && $coupon->applied_to != '4') {
                        $fail("This Coupon is not available for food items");
                    }
                }
            ];

            $cartList = $foodCartController->apply_food_coupon($request)->getData()->oData;
            $cartList = json_decode(json_encode($cartList), true);
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
        }

        $amount_to_pay = $cartList['cart_grand_total'];

        if ((int) $amount_to_pay == 0) {
            $message = "Your cart is empty";
            return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
        }
        
        if ($request->payment_type == PAYMENT_TYPE_WALLET) {
                $user = User::find($user_id);
                if ($user->wallet_amount < $amount_to_pay) {
                    $status = "0";
                    $message = "Insufficient wallet balance";
                    return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
                }
        }

            DB::beginTransaction();
    
            try {
    
                $temp_id = $request->invoice_id ??config('global.order_prefix') . $user_id . time();
                $selected_store_id=$this->getStoreIdFromCart($user_id);
                
                $casher_user_id=0;
                if($selected_store_id){
                    $casher = User::where(['parent_user_id'=>$selected_store_id,'is_default_cashier'=>1])->get();
                    if($casher->count() > 0){
                        $casher_user_id = $casher->first()->id;
                    }
                }
                
                $vendor_data = DB::table('users')->where(['id'=>$selected_store_id])->get()->first();
    
                $order = new OrderModel();
                $order->user_id = $user_id;
                $order->address_id = $request->address_id;
                $order->total = $cartList['cart_subtotal'];
                $order->vat = $cartList['tax_amount'];
                $order->application_fee = $cartList['application_fee'];
                $order->discount = $cartList['discount'] ?? 0;
                $order->grand_total = $cartList['cart_grand_total'];
                $order->payment_mode = $request->payment_type;
                $order->invoice_id = $temp_id;
                $order->request_deligate = $request->request_deligate ?? '';
                $order->coupon_code = $request->coupon_code ?? null;
                $order->coupon_id = $request->coupon_code ? (Coupons::where('coupon_code', $request->coupon_code)->first()->coupon_id ?? null) : null;
                $order->shipping_charge = $cartList['delivery_charge'];
                $order->store_id = $selected_store_id;
                $order->status = config('global.order_status.pending') ?? 0;
                $order->type = OrderModel::FoodOrderCode;
                $order->transaction_ref = $request->strip_ref;
                $order->tip_amount = $request->tip_amount??0;
                $order->casher_user_id = $casher_user_id;
                $order->created_at = gmdate('Y-m-d H:i:s');
                //$order->scheduled_date = ($request->scheduled_date != '')?get_date_in_timezone($request->scheduled_date,'Y-m-d H:i:s','Asia/Dubai',$request->timezone??'Asia/Dubai'):'';
                //$order->scheduled_date = ($request->scheduled_date != '')?date('Y-m-d H:i:s',strtotime($request->scheduled_date)):'';
                if($vendor_data->user_type_id == 3){
                    if($request->scheduled_date){
                        $inputDate = $request->input('scheduled_date');
                        $convertedDate = convertArabicToEnglishNumbersIfNeeded($inputDate);
                        $request->merge(['scheduled_date' => $convertedDate]);
                        
                        $order->scheduled_date = ($request->scheduled_date != '')?$request->scheduled_date:'';
                        //$order->scheduled_date = ($request->scheduled_date != '')?gmdate('Y-m-d H:i:s',strtotime($request->scheduled_date)):'';
                        $order->scheduled_date = ($request->scheduled_date != '')?get_date_in_timezone($request->scheduled_date,'Y-m-d H:i:s','Asia/Riyadh',$request->timezone??'Asia/Riyadh'):'';
                        $order->scheduled_date_text = $request->scheduled_date_text;
                    }
                }
    
                $order->save();
    
                if ($order->coupon_code) {
                    $couponHistory = new CouponHistory();
                    $couponHistory->order_id = $order->order_id;
                    $couponHistory->coupon_id = $order->coupon_id;
                    $couponHistory->user_id = $order->user_id;
                    $couponHistory->coupon_code = $order->coupon_code;
                    $couponHistory->discount = $order->discount;
                    $couponHistory->save();
                }
    
                $order_id = $order->order_id;
                $cartItems = (object) $cartList['cart_items'];
                $order->o_tab_auth_id = $cartList['cart_items'][0]->o_tab_auth_id??'';
                $order->save();
                
                foreach ($cartItems as $item) {
                    $item = (object) $item;
                    $item->product = (object) $item->product;
    
                    $order_prds = new OrderProductsModel();
    
                    $order_prds->order_id = $order_id;
                    $order_prds->product_id = $item->product->id;
                    // $order_prds->promotion = $item->product->promotion;
                    $order_prds->quantity = $item->quantity;
                    $order_prds->price = $item->product->sale_price;
                    $order_prds->discount = isset($item->discount) ? $item->discount : 0;
                    $order_prds->total = $item->subtotal;
                    $order_prds->vendor_id = $item->product->store_id;
                    $order_prds->save();
                    
                    if(!empty($item->cart_combos)){
                        foreach($item->cart_combos as $combo){
                            if(is_array($combo)){
                                $combo = ( object)$combo;
                            }
                            $order_combo  = new FoodOrderComboItems();
                            $order_combo->order_id = $order_id;
                            $order_combo->order_product_id = $order_prds->id;
                            $order_combo->user_id  = $order->user_id;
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
                }
    
                $order->total_qty = $order->products()->count();
                $order->total_items_qty = $order->products()->sum('quantity');
                $order->save();
    
                $wallet_amount_used = 0;
                if ($request->payment_type == PAYMENT_TYPE_CARD) {
                    $o_data = $this->create_stripe_payment_intent($payment_token = $temp_id, $invoice_id = $temp_id, $amount_to_pay, $wallet_amount_used, $user_id, $request->address_id, $cartList['tax_amount']);
                    $status = "1";
                    $message = "";
                } elseif ($request->payment_type == PAYMENT_TYPE_WALLET) {
                    $user = User::find($user_id);
                    if ($user->wallet_amount < $amount_to_pay) {
                        $status = "0";
                        $message = "Insufficient wallet balance";
                    } else {
                        $wallet_amount_used = $amount_to_pay;
                        if ($wallet_amount_used > 0) {
                            $users = User::find($order->user_id);
                            if ($users) {
                                $w_data = [
                                    'user_id' => $users->id,
                                    'wallet_amount' => $wallet_amount_used,
                                    'pay_type' => 'debited',
                                    'description' => 'Used for cart checkout',
                                ];
                                if (wallet_history($w_data)) {
                                    $users->wallet_amount = $users->wallet_amount - $wallet_amount_used;
                                    $users->save();
                                }
                            }
                        }
                        $paymentreport = [
                            'transaction_id' => $temp_id,
                            'payment_status' => 'P',
                            'user_id' => $user->id,
                            'ref_id' => $temp_id,
                            'amount' => $amount_to_pay,
                            'created_at' => gmdate('Y-m-d H:i:s'),
                            'wallet_amount_used' => $wallet_amount_used,
                            'vat' => $cartList['tax_amount']
                        ];
    
                        PaymentReport::insert($paymentreport);
    
                        // $res_status = $this->process_order($temp_id);
                        // if ($res_status === 1) {
                        $status = "1";
                        $message = "Order Request submitted successfully";
                        $o_data =[
                            'invoice_id'=>(string)$order->invoice_id,
                            'payment_ref'=>''
                        ];
                        // } else {
                        //     $status = "0";
                        //     $message = "Soemthing went wrong";
                        // }
                    }
                } else {
                    $status = "0";
                    $message = "Invalid Payment Type";
                }
    
                CartFood::where(['user_id' => $user_id])->delete();
    
                sendStatusNotification($order->order_id);
                sendSellerStatusNotification($order->order_id);
                
                DB::commit();
                exec("php ".base_path()."/artisan refund:orders ".$order_id." > /dev/null 2>&1 & ");
            } catch (\Throwable $th) {
                DB::rollBack();
    
                $status = "0";
                $message = $th->getMessage();
                $errors = [];
            }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }

    public function accept_order(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $user_id = validateAccesToken($request->access_token);

        $order = OrderModel::foodProductsOnly()->where([
            'invoice_id' => $request->invoice_id
        ])->first();

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'invoice_id' => ['required', function ($attribute, $value, $fail) use ($user_id, $order) {
                if (is_null($order)) {
                    $fail('Invalid invoice id');
                } elseif ($order->status != config('global.order_status_pending')) {
                    $fail('Order already processed');
                } elseif ($order->store_id != $user_id) {
                    $fail('Sorry this is not your order');
                }
            }],
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Order already processed";
            $errors = $validator->messages();
        } else {

            //DB::beginTransaction();
            try {
                $res_status = $this->process_order($request->invoice_id);
                if ($res_status > 0) {
                    $user = User::find($order->store_id);
                    $user->consicutive_reject_counter=0;
                    $user->save();
                    $o_data['order_id'] = (string)$res_status;
                    $o_data['invoice_id'] = (string)$request->invoice_id;
                    $status = "1";
                    $message = "Order Updated Successfully".$res_status;
                    
                } else {
                    $status = "0";
                    $message = "Soemthing went wrong";
                }

                //DB::commit();
            } catch (\Throwable $th) {
                //DB::rollBack();

                $status = "0";
                $message = "Something went wrong";
                $errors = [$th->getMessage()];
            }
        }

        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }

    public function payment_response(Request $request)
    {
        $user_id = validateAccesToken($request->access_token);

        $order = OrderModel::foodProductsOnly()->where([
            'invoice_id' => $request->invoice_id,
            'user_id' => $user_id,
        ])->first();

        if (is_null($order)) {
            return response()->json(['status' => '0', 'message' => 'Order not found', 'errors' => (object)[], 'oData' => (object)[]]);
        }

        if ($request->status == 'success' && $order) {
            $order->status = config('global.order_payment_completed');
            $order->payment_mode = (int)$request->payment_type;
            $order->save();

            $report = PaymentReport::where(['transaction_id' => $request->invoice_id])->first();

            if (!is_null($report)) {
                $report->payment_status = "A";
                $report->ref_id = $request->ref_id ?? $report->ref_id;
                $report->payment_response = json_encode($request->payment_response ?? []);
                $report->updated_at = gmdate('Y-m-d H:i:s');
                $report->save();
            }

            sendStatusNotification($order->order_id);
            sendSellerStatusNotification($order->order_id);
        }

        return response()->json(['status' => '1', 'message' => 'Payment Successful', 'errors' => (object)[], 'oData' => (object)[]]);
    }

    private function create_stripe_payment_intent($payment_token, $invoice_id, $amount_to_pay, $payment_by_wallet, $user_id, $address_id, $tax_amount = 0)
    {
        $user = User::where(['id' => $user_id])->get()->first();
        $response = array();
        $data['client_reference_id'] = $invoice_id;
        $data['product'] = "Live Market";
        $data['description'] = "Product Purchase";
        $data['quantity'] = 1;
        $data['image'] = asset('/web_assets/images/logo-talents.png');
        $data['success_url'] = url('/') . 'food/payment_response/?sessio_id={CHECKOUT_SESSION_ID}&token=' . $payment_token;
        $data['cancel_url'] = url('/') . 'food/payment_cancel?sessio_id={CHECKOUT_SESSION_ID}&token={$payment_token}';
        $data['amount'] = $amount_to_pay * 100;
        $data['email'] = $user->email ?? 'livemarketuser@gmail.com';
        $address = UserAdress::get_address_details($address_id);

        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));

        $checkout_session = \Stripe\PaymentIntent::create([
            'amount' => $amount_to_pay * 100,
            'currency' => 'SAR',
            'description' => "product purchase",
            'shipping' => [
                'name' => $user->name ?? $user->first_name . ' ' . $user->last_name,
                'address' => [
                    'line1' => $address->address,
                    'city' => $address->city_name,
                    'state' => $address->state_name,
                    'country' => $address->country_name,
                ],
            ],
        ]);

        $data['session_id'] = $checkout_session->id;
        $ref = $checkout_session->id;
        $paymentreport = [
            'transaction_id' => $invoice_id,
            'payment_status' => 'P',
            'user_id' => $user->id,
            'ref_id' => $ref,
            'amount' => $amount_to_pay,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'wallet_amount_used' => $payment_by_wallet,
            'vat' => $tax_amount,
        ];

        PaymentReport::insert($paymentreport);

        $payment_ref = $checkout_session->client_secret;

        return compact('invoice_id', 'payment_ref');
    }

    private function process_order($invoice_id)
    {
        $order_id = 0;

        try {
            $order = OrderModel::foodProductsOnly()->where(['invoice_id' => $invoice_id])->first();

            if ($order) {
                $order_id = $order->order_id;
                
                $order = OrderModel::find($order_id);
                $order->status = config('global.order_payment_completed'); //config('global.order_status_pending');
                $order->booking_date = date('Y-m-d H:i:s');
                //$order->transaction_ref=$order->booking_date;

                $order->save();
                
                $order_id = $order->order_id;



                $order_prds_data = OrderProductsModel::where('order_id', $order->order_id)->get();

                foreach ($order_prds_data as $key => $val) {
                    $val->order_status = config('global.order_payment_completed'); //config('global.order_status_pending');
                    $val->save();
                }

                $order->total_qty = $order_prds_data->count();
                $order->total_items_qty = $order_prds_data->sum('quantity');
                $order->save();
                if($order->payment_method == PAYMENT_TYPE_CARD){
                    $paytab_input = array(
                        "profile_id"=>(string)config('global.paytab_profile_id')  ,
                        "tran_type"=> "capture",
                        "tran_class"=> "ecom",
                        "cart_id"=>$order->invoice_id,
                        "cart_currency"=> (string)config('global.default_currency_code'),
                        "cart_amount"=>$order->grand_total,
                        "cart_description"=> 'Order complete for '.$order->invoice_id,
                        "tran_ref"=>$order->transaction_ref
                    );
                    $resp = paytab_init($paytab_input);
                }
                

                

                sendStatusNotification($order->order_id);
                if($order->scheduled_date == ""){
                    exec("php ".base_path()."/artisan make_order:processing ".$order->order_id." > /dev/null 2>&1 & ");
                }
            }
            return $order_id;
        } catch (\Exception $e) {
            // dd($e->getMessage());
            return 0;
        }
    }

    private function getStoreIdFromCart($user_id)
    {
        $cart = CartFood::where('user_id', $user_id)->first();
        if ($cart) {
            $store_id = $cart->store_id;
        } else {
            $store_id = 0;
        }
        return $store_id;
    }
    public function preparing_order(Request $request)
    {
        // order_payment_completed= 2;
        // order_status_ready_for_delivery= 3;
        // order_status_driver_accepted = 4;
        // order_status_dispatched= 5;
        // order_status_delivered = 6;
        // order_status_cancelled = 10;
        // order_status_returned = 11;
        // order_status_rejected = 12;

        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $user_id = validateAccesToken($request->access_token);

        $order = OrderModel::foodProductsOnly()->where([
            'invoice_id' => $request->invoice_id,
        ])->first();

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'invoice_id' => ['required', function ($attribute, $value, $fail) use ($user_id, $order) {
                if (is_null($order)) {
                    $fail('Invalid invoice id');
                } elseif ($order->store_id != $user_id) {
                    $fail('Sorry this is not your order');
                } elseif ($order->status == config('global.order_status_pending')) {
                    $fail('Please accept the order first');
                } elseif ($order->status == config('global.order_status_accepted')) {
                    $fail('Payment Pending, Please wait...');
                } elseif ($order->status != config('global.order_payment_completed')) {
                    $fail('Order already processed');
                }
            }],
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();

            return sendResponseV1($status, $message, $errors, $o_data);
        }

        DB::beginTransaction();
        try {
            $order->update([
                'status' => config('global.order_status_ready_for_delivery'),
                'order_otp' => generate_otp(3),
            ]);

            $o_data['order_id'] = $order->order_id;
            $o_data['invoice_id'] = $order->invoice_id;
            $status = "1";
            $message = "Order Status changed Successfully";

            exec("php ".base_path()."/artisan assign_driver:order ".$order->order_id." food > /dev/null 2>&1 & ");  

            sendStatusNotification($order->order_id);
            sendDriverStatusNotification($order->order_id);

            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();

            $status = "0";
            $message = $th->getMessage();
            $errors = [];
        }

        return sendResponseV1($status, $message, $errors, $o_data);
    }

    public function driver_accept_order(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'order_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order = OrderModel::foodProductsOnly()->with(['products'])->where('order_id', $request->order_id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if ($order->status == config("global.order_status_ready_for_delivery")) {
                    if ($order->driver_id) {
                        $message = "Order Assigned to another driver";
                    } else {
                        DB::beginTransaction();
                        try {

                            $item = OrderModel::foodProductsOnly()->find($order->order_id);
                            $item->status = config("global.order_status_driver_accepted");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->driver_id  = $user_id;
                            $item->save();

                            $order_history =  new OrderStatusHistroy();
                            $order_history->order_id  = $item->order_id;
                            $order_history->order_status = $item->status;
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            
                            $allted_order = DriverAllotedOrders::where(['order_id'=>$order->order_id,'driver_id'=>$user_id])->get();
                            if($allted_order->count() > 0){
                                $allted_order = $allted_order->first();
                                $alloted_item = DriverAllotedOrders::find($allted_order->id);
                                $alloted_item->order_status = 1;
                                $alloted_item->updated_at=gmdate('Y-m-d H:i:s');
                                $alloted_item->save();
                            }
                            DB::commit();
                            $status = "1";
                            $message = "Order Accepted Successfully.";

                            sendStatusNotification($item->order_id);
                            sendSellerStatusNotification($item->order_id);
                        } catch (\Exception $e) {
                            DB::rollback();
                            $message = "Transaction Faild: " . $e->getMessage();
                            $errors = [];
                        }
                    }
                } else {
                    $message = "Sorry invalid request, order may be already assigned";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function driver_collect_order(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'order_id' => 'required',
            'otp' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order = OrderModel::foodProductsOnly()->with(['products'])->where('order_id', $request->order_id)->where('driver_id', '=', $user_id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if ($order->status == config("global.order_status_driver_accepted")) {
                    if ($order->order_otp == $request->otp) {
                        DB::beginTransaction();
                        try {

                            $item = OrderModel::foodProductsOnly()->find($order->order_id);
                            $item->status = config("global.order_status_dispatched");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->order_otp = generate_otp(3);
                            $item->save();

                            $order_history =  new OrderStatusHistroy();
                            $order_history->order_id  = $item->order_id;
                            $order_history->order_status = $item->status;
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Order Collected Successfully.";

                            sendStatusNotification($item->order_id);
                            sendSellerStatusNotification($item->order_id);
                        } catch (\Exception $e) {
                            DB::rollback();
                            $message = "Transaction Faild: " . $e->getMessage();
                        }
                    } else {
                        $message = "invalid Verification code";
                    }
                } else {
                    $message = "Sorry invalid request";
                }
            } else {
                $status = "0";
                $message = "No order found, or not your order";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function store_deliver_order(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'order_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order = OrderModel::foodProductsOnly()->with(['products'])->where('order_id', $request->order_id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if ($order->store_id == $user_id) {
                                DB::beginTransaction();
                                try {

                                    $item = OrderModel::foodProductsOnly()->find($order->order_id);
                                    $item->status = config("global.order_status_delivered");
                                    $item->updated_at = gmdate('Y-m-d H:i:s');
                                    $item->delivery_date = gmdate('Y-m-d H:i:s');
                                    $item->save();

                                    $order_history =  new OrderStatusHistroy();
                                    $order_history->order_id  = $item->order_id;
                                    $order_history->order_status = $item->status;
                                    $order_history->created_at = gmdate('Y-m-d H:i:s');
                                    $order_history->updated_at = gmdate('Y-m-d H:i:s');
                                    $order_history->save();
                                    DB::commit();
                                    $status = "1";
                                    $message = "Order Status Changed to Delivered.";

                                    sendStatusNotification($item->order_id);
                                    exec("php " . base_path() . "/artisan food_send_status_nottification:seller " . $item->order_id . " > /dev/null 2>&1 & ");
                                    //exec("php ".base_path()."/artisan create_charge:food ".$item->order_id." > /dev/null 2>&1 & "); 
                                    
                                    exec("php ".base_path()."/artisan distribut_casher_paymet:profit ".$item->order_id." > /dev/null 2>&1 & "); 
                                    exec("php ".base_path()."/artisan invite_payment:distribute ".$item->order_id." food > /dev/null 2>&1 & ");
                                } catch (\Exception $e) {
                                    DB::rollback();
                                    $message = "Transaction Faild: " . $e->getMessage();
                                }
                            
                      
                } else {
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function driver_deliver_order(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'order_id' => 'required',
            'otp' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order = OrderModel::foodProductsOnly()->with(['products'])->where('order_id', $request->order_id)->where('driver_id', '=', $user_id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if ($order->status == config("global.order_status_dispatched")) {
                    if ($order->order_otp == $request->otp) {
                        DB::beginTransaction();
                        try {

                            $item = OrderModel::foodProductsOnly()->find($order->order_id);
                            $item->status = config("global.order_status_delivered");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->delivery_date = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new OrderStatusHistroy();
                            $order_history->order_id  = $item->order_id;
                            $order_history->order_status = $item->status;
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Order Delivered Successfully.";
                            $allted_order = DriverAllotedOrders::where(['order_id'=>$item->order_id,'driver_id'=>$user_id])->get();
                            if($allted_order->count() > 0){
                                $allted_order = $allted_order->first();
                                $alloted_item = DriverAllotedOrders::find($allted_order->id);
                                $alloted_item->order_status = 4;
                                $alloted_item->updated_at=gmdate('Y-m-d H:i:s');
                                $alloted_item->save();
                            }

                            sendStatusNotification($item->order_id);
                            //sendSellerStatusNotification($item->order_id);
                            exec("php " . base_path() . "/artisan admin:commission " . $item->order_id . " > /dev/null 2>&1 & ");
                            exec("php " . base_path() . "/artisan driver_commission:init " . $item->order_id . " > /dev/null 2>&1 & ");
                            exec("php ".base_path()."/artisan send_status_nottification:driver ".$item->order_id." > /dev/null 2>&1 & ");
                            exec("php ".base_path()."/artisan create_charge:food ".$item->order_id." > /dev/null 2>&1 & ");  
                            
                            exec("php ".base_path()."/artisan distribut_casher_paymet:profit ".$item->order_id." > /dev/null 2>&1 & "); 
                            exec("php ".base_path()."/artisan invite_payment:distribute ".$item->order_id." food > /dev/null 2>&1 & ");
                        } catch (\Exception $e) {
                            DB::rollback();
                            $message = "Transaction Faild: " . $e->getMessage();
                        }
                    } else {
                        $message = "invalid Verification code";
                    }
                } else {
                    $message = "Sorry invalid request";
                }
            } else {
                $status = "0";
                $message = "No order found, or not your order";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function driver_orders(Request $request)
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
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order_status = $request->order_status ?? 0;
            $limit = $request->limit ?? 20;
            $page = $request->page ?? 1;
            $offset = ($page - 1) * $limit;
            //\DB::enableQueryLog();
            $order_list = OrderModel::foodProductsOnly()->with(['products' => function ($qr) {
                $qr->select('order_products.id', 'order_id', 'product_id')->join('food_products', 'food_products.id', 'order_products.product_id');
            }, 'store' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            }, 'customer'])->where('driver_id', $user_id);

            if ($order_status) {
                $order_list = $order_list->where('orders.status', $order_status);
                if ($order_status == config('global.order_status_ready_for_delivery')) {
                    $order_list = $order_list->orWhere(function ($q) {
                        $q->where(['driver_id' => 0, 'orders.status' => config('global.order_status_ready_for_delivery')]);
                    });
                }
            } else {
                $order_list = $order_list->orWhere(function ($q) {
                    $q->where(['driver_id' => 0, 'orders.status' => config('global.order_status_ready_for_delivery')]);
                });
            }

            $order_list = $order_list->orderBy('orders.order_id', 'desc')->skip($offset)->take($limit)->get();

            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = driver_order_status($val->status);
                if ($request->timezone) {
                    $order_list[$key]->booking_date = get_date_in_timezone($val->created_at, 'Y-m-d H:i:s', $request->timezone);
                    $order_list[$key]->delivery_date = get_date_in_timezone($order_list[$key]->delivery_date, 'Y-m-d H:i:s', $request->timezone);
                }

                $products = $val->products;
                foreach ($products as $pkey => $pval) {
                    $pval->product->product_images = $pval->product->getFullImagePaths();

                    $pval->product->default_image = $pval->product->product_images[0] ?? asset('/placeholder.jpg');
                }
                $order_list[$key]->products = $products;
            }

            $o_data['orders'] = convert_all_elements_to_string($order_list);
            $o_data['currency_code'] = config('global.default_currency_code');
            $o_data['pagination']['limit'] = (string)$limit;
            $o_data['pagination']['page'] = (string)$page;
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function driver_order_details(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'order_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order_id = $request->order_id;
            $order = OrderModel::foodProductsOnly()->with(['products' => function ($qr) {
                $qr->with(['combo_items','combo_items.product_item'])->select('order_products.*', 'product_name')->join('food_products', 'food_products.id', 'order_products.product_id');
            }, 'store' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone','firebase_user_key']);
            }, 'deligate', 'driver', 'store.location_data', 'customer' => function ($q) {
                $q->select('id', 'name', 'user_image', 'dial_code', 'phone', 'email','firebase_user_key');
            },'store.activityType'])->where('driver_id', $user_id)->where('order_id', $request->order_id)
                ->orWhere(function ($q) use ($order_id) {
                    $q->where('order_id', $order_id);
                    $q->where('orders.status', config('global.order_status_ready_for_delivery'));
                })
                ->first();

            if ($order != null) {
                $assign_check =  DriverAllotedOrders::where(['driver_id'=>$user_id,'order_id'=>$order_id])->whereIn('order_status',[config('global.driver_alloted_order_status_pending'),config('global.driver_alloted_order_status_completed'),config('global.driver_alloted_order_status_accepted')])->get();
                if($assign_check->count() >0 || $order->driver_id = $user_id){
                    //set view status
                    $item = OrderModel::foodProductsOnly()->find($request->order_id);
                    $item->driver_viewed = 1;
                    $item->save();
                    //$order->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($order->created_at))) . $order->order_id;
                    $order->status_text = driver_order_status($order->status);
                    $order->show_pay_button = "0";
                    if ($order->status ==  config('global.order_status_accepted')) {
                        $order->show_pay_button = "1";
                    }
                    // $order->show_cancel = "0";
                    // if ($order->status ==  config('global.order_status_pending')) {
                    //     $order->show_cancel = "1";
                    // }
                    if ($request->timezone) {
                        $order->booking_date = get_date_in_timezone($order->created_at, 'Y-m-d H:i:s', $request->timezone);
                        $order->delivery_date = get_date_in_timezone($order->delivery_date, 'Y-m-d H:i:s', $request->timezone);
                    }
                    $order->address = \App\Models\UserAdress::get_address_details($order->address_id);
                    $products = $order->products;
                    $today = gmdate("Y-m-d");
                    foreach ($products as $pkey => $pval) {
                        // $ret_applicable = $pval->ret_applicable;
                        // $ret_policy_days = $pval->ret_policy_days;
                        // unset($products[$pkey]->ret_applicable);
                        // unset($products[$pkey]->ret_policy_days);
                        // $show_return = 0;
                        // if ($pval->order_status == config('global.order_status_delivered') && $ret_applicable && $pval->delivered_on && !$pval->is_returned) {
                        //     $datetime1 = new \DateTime($today);
                        //     $datetime2 = new \DateTime($pval->delivered_on);
                        //     $interval = $datetime1->diff($datetime2);
                        //     $days = $interval->format('%a');
                        // if (abs($days) <= $ret_policy_days) {
                        //     $show_return = 1;
                        // }
                        // }
                        $products[$pkey]->order_status_text = order_status($pval->order_status);
                        // if ($pval->is_returned) {
                        //     $order_status_text = 'Return Pending';
                        //     if ($pval->ret_status == 1) {
                        //         $order_status_text = 'Returned';
                        //     }
                        //     if ($pval->ret_status == 2) {
                        //         $order_status_text = 'Return Rejected';
                        //     }
                        //     $products[$pkey]->order_status_text = $order_status_text;
                        // }
                        // $products[$pkey]->is_return_applicable = $show_return;
                        $pval->product->product_images = $pval->product->getFullImagePaths();
                        $pval->product->default_image = $pval->product->product_images[0] ?? asset('/placeholder.jpg');
                        $pval->product->image = $pval->product->product_images[0] ?? asset('/placeholder.jpg');
                        $pval->image = $pval->product->product_images[0] ?? asset('/placeholder.jpg');
                    }
                    $order->products = $products;
                    //printr($order->store->location_data->toArray());
                    $order->driver_store_distance = GetDrivingDistance($request->lattitude, $order->store->location_data->lattitude, $request->longitude, $order->store->location_data->longitude);
                    $order->user_store_distance = GetDrivingDistance($order->address->latitude, $order->store->location_data->lattitude, $order->address->longitude, $order->store->location_data->longitude);
                    //printr($order->user_store_distance);
                    $order->total_distance = [
                        'distance' => (($order->driver_store_distance['km'] + $order->user_store_distance['km']) / 1000) . " km",
                        'time' => round((($order->driver_store_distance['tm'] + $order->user_store_distance['tm']) / 60)) . " mins",
                    ];
                    $o_data = convert_all_elements_to_string($order->toArray());
                    $o_data['currency_code'] = config('global.default_currency_code');
                }else{
                    $status = "5";
                    $message = "You don't have access to this order now";
                }
            } else {
                $status = "5";
                $message = "You don't have access to this order now";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function rate_driver(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'order_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order = OrderModel::foodProductsOnly()->where('order_id', $request->order_id)->get();
            $order_id = $request->order_id;
            if ($order->count() > 0) {
                $order = $order->first();
                if ($order->user_id == $user_id) {
                    if ($order->driver_id > 0) {
                        $rating = $request->rating;
                        $review = $request->review;

                        $item = OrderModel::foodProductsOnly()->find($order_id);
                        $item->driver_rating = $rating;
                        $item->driver_review = $review;
                        $item->updated_at = gmdate('Y-m-d H:i:s');
                        $item->save();
                        
                        //find avg
                        $avg_select = OrderModel::where(['driver_id'=>$order->driver_id])->sum('driver_rating');
                        $count_select = OrderModel::where(['driver_id'=>$order->driver_id])->count('order_id');
            
                        $avg_select2 = UserDeligateServices::where(['driver_id'=>$order->driver_id])->sum('rating');
                        $count_select2 = UserDeligateServices::where(['driver_id'=>$order->driver_id])->count('id');
            
                        $avg = ($avg_select + $avg_select2) / ($count_select + $count_select2);
            
            
                        $vendor = User::find($order->driver_id);
                        if($vendor){
                            $vendor->rating = $avg;
                            $vendor->rated_users = $count_select + $count_select2;
                            $vendor->save();
                        }

                        $status =  "1";
                        $message = "You have successfully rated this driver";
                        exec("php ".base_path()."/artisan bad_word:order_review ".$item->order_id." > /dev/null 2>&1 & ");
                    } else {
                        $message = "No driver for this order";
                    }
                } else {
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function rate_store(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'order_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order = OrderModel::foodProductsOnly()->with(['products'])->where('order_id', $request->order_id)->get();
            $order_id = $request->order_id;
            if ($order->count() > 0) {
                $order = $order->first();
                if ($order->user_id == $user_id) {
                    $rating = $request->rating;
                    $review = $request->review;

                    $item = OrderModel::foodProductsOnly()->find($order_id);
                    $item->store_rating = $rating;
                    $item->store_review = $review;
                    $item->updated_at=gmdate('Y-m-d H:i:s');
                    $item->save();
                    
                    //find avg
                    $avg_select = OrderModel::where(['store_id'=>$order->store_id])->where('store_review','!=','')->avg('store_rating');
                    $count_select = OrderModel::where(['store_id'=>$order->store_id])->where('store_review','!=','')->count('order_id');
                    $vendor = User::find($order->store_id);
                    $vendor->rating = $avg_select;
                    $vendor->rated_users = $count_select;
                    $vendor->save();

                    $status =  "1";
                    $message = "You have successfully rated this restaurant";
                    exec("php ".base_path()."/artisan bad_word:order_review ".$item->order_id." > /dev/null 2>&1 & ");
                } else {
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function my_orders(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'timezone' => 'nullable'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $limit = $request->limit ?? 20;
            $page = $request->page ?? 1;
            $offset = ($page - 1) * $limit;

            $order_list = OrderModel::foodProductsOnly()->with(['products' => function ($qr) {
                $qr->select('order_products.id', 'order_id', 'product_id', 'quantity', 'price', 'discount', 'total')->join('food_products', 'food_products.id', 'order_products.product_id');
            }, 'store' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            }])->where('user_id', $user_id)->orderBy('orders.order_id', 'desc')->skip($offset)->take($limit)->get();

            foreach ($order_list as $key => $val) {
                $order_list[$key]->status_text = order_status($val->status);
                if ($request->timezone) {
                    $order_list[$key]->booking_date = get_date_in_timezone($val->created_at, 'Y-m-d H:i:s', $request->timezone);
                    $order_list[$key]->delivery_date = get_date_in_timezone($order_list[$key]->delivery_date, 'Y-m-d H:i:s', $request->timezone);
                }

                $products = $val->products;
                foreach ($products as $pkey => $pval) {
                    $products[$pkey]->product_images = $pval->product->getFullImagePaths();
                    $products[$pkey]->default_image = $pval->product->product_images[0] ?? asset('/placeholder.jpg');
                }
                $order_list[$key]->products = $products;
            }

            $o_data['list'] = convert_all_elements_to_string($order_list);
            $o_data['currency_code'] = config('global.default_currency_code');
            $o_data['pagination']['limit'] = (string)$limit;
            $o_data['pagination']['page'] = (string)$page;
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function my_received_orders(Request $request)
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
        } else {

            $user_id = validateAccesToken($request->access_token);
            $limit = $request->limit ?? 20;
            $page = $request->page ?? 1;
            $offset = ($page - 1) * $limit;
            $order_list = OrderModel::foodProductsOnly()->with(['products' => function ($qr) {
                $qr->select('order_products.id', 'order_id', 'product_id', 'quantity', 'price', 'discount', 'total')->join('food_products', 'food_products.id', 'order_products.product_id');
            },'restaurantTable'])->where('store_id', $user_id)->where("status", "2")
                    ->whereIn("order_from", [1,2, 3]);

            if($request->order_status != ""){
                if(is_numeric($request->order_status)){
                    $order_list = $order_list->where('status',$request->order_status);
                }else{
                    $status_list = explode(',',$request->order_status);
                    $order_list = $order_list->whereIn('status',$status_list);
                }
            }else{
                $order_list = $order_list->whereNotIn('status',[6]);
            }
            
            $order_list = $order_list->orderBy('orders.order_id', 'desc')->select(
                [
                    'order_id',
                    'invoice_id',
                    'total',
                    'vat',
                    'grand_total',
                    'discount',
                    'status',
                    'customer_name',
                    'customer_phone',
                    'special_request',
                    'order_from',
                    'tip_type',
                    'tip_percentage',
                    'restaurant_table_id',
                    'created_at',
                    'application_fee as service_fee',
                    'tip_type as tip_type',
                    'tip_amount as tip_amount',
                    'tip_percentage as tip_percentage'

                ]
            )->skip($offset)->take($limit)->get();
            
            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = seller_order_status($val->status,$val->request_deligate);
                // if ($request->timezone) {
                //     $order_list[$key]->booking_date = $val->created_at;//get_date_in_timezone($val->created_at, 'Y-m-d H:i:s', $request->timezone);
                // }else{
                //     $order_list[$key]->booking_date = $val->created_at;
                // }
                
                if ($request->timezone) {
                    $order_list[$key]->booking_date = web_date_in_timezone($val->created_at);//get_date_in_timezone($val->created_at, 'Y-m-d H:i:s', $request->timezone);
                }else{
                    $order_list[$key]->booking_date = web_date_in_timezone($val->created_at);
                }

                $products = $val->products;
                foreach ($products as $pkey => $pval) {
                    $products[$pkey]->product_images = $pval->product->getFullImagePaths();
                    $products[$pkey]->default_image = $pval->product->product_images[0] ?? asset('/placeholder.jpg');
                }
                $order_list[$key]->products = $products;
            }

            $o_data['list'] = convert_all_elements_to_string($order_list);
            foreach($o_data['list'] as $k=>$v){
                if(empty($v->restaurant_table)){
                    $o_data['list'][$k]->restaurant_table = (object)[];
                }
            }
            $o_data['currency_code'] = config('global.default_currency_code');
            $o_data['pagination']['limit'] = (string)$limit;
            $o_data['pagination']['page'] = (string)$page;
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function order_details(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'invoice_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order = OrderModel::foodProductsOnly()->with(['products' => function ($qr) {
                $qr->with(['combo_items','combo_items.product_item'])->select('order_products.*', 'product_name')->join('food_products', 'food_products.id', 'order_products.product_id');
            }, 'store' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone','firebase_user_key','hide_profile','active']);
            },'store.location_data', 'deligate', 'driver'])->where('user_id', $user_id)->where('invoice_id', $request->invoice_id)->first();

            if ($order) {
                //$order->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($order->created_at))) . $order->order_id;
                $order->status_text = order_status($order->status);
                $order->show_pay_button = "0";
                if ($order->status ==  config('global.order_status_accepted')) {
                    $order->show_pay_button = "1";
                }
                // $order->show_cancel = "0";
                // if ($order->status ==  config('global.order_status_pending')) {
                //     $order->show_cancel = "1";
                // }
                if ($request->timezone) {
                    $order->booking_date = get_date_in_timezone($order->created_at, 'Y-m-d H:i:s', $request->timezone??'Asia/Dubai');
                    if ($order->delivery_date) {
                        $order->delivery_date = get_date_in_timezone($order->delivery_date, 'Y-m-d H:i:s', $request->timezone??'Asia/Dubai');
                    }
                }
                $order->address = \App\Models\UserAdress::get_address_details($order->address_id);
                $products = $order->products;
                // $today = gmdate("Y-m-d");
                foreach ($products as $pkey => $pval) {
                    // $ret_applicable = $pval->ret_applicable;
                    // $ret_policy_days = $pval->ret_policy_days;
                    // unset($products[$pkey]->ret_applicable);
                    // unset($products[$pkey]->ret_policy_days);
                    // $show_return = 0;
                    // if ($pval->order_status == config('global.order_status_delivered') && $ret_applicable && $pval->delivered_on && !$pval->is_returned) {
                    //     $datetime1 = new \DateTime($today);
                    //     $datetime2 = new \DateTime($pval->delivered_on);
                    //     $interval = $datetime1->diff($datetime2);
                    //     $days = $interval->format('%a');
                    //     if (abs($days) <= $ret_policy_days) {
                    //         $show_return = 1;
                    //     }
                    // }
                    $products[$pkey]->order_status_text = order_status($pval->order_status);
                    // if ($pval->is_returned) {
                    //     $order_status_text = 'Return Pending';
                    //     if ($pval->ret_status == 1) {
                    //         $order_status_text = 'Returned';
                    //     }
                    //     if ($pval->ret_status == 2) {
                    //         $order_status_text = 'Return Rejected';
                    //     }
                    //     $products[$pkey]->order_status_text = $order_status_text;
                    // }
                    // $products[$pkey]->is_return_applicable = $show_return;
                    //
                    $products[$pkey]->product_images = $pval->product->getFullImagePaths();
                    $products[$pkey]->image = $pval->product->getFullImagePaths()[0]??'';
                    $products[$pkey]->default_image = $pval->product->product_images[0] ?? asset('/placeholder.jpg');
                    //

                }
                $order->products = $products;
                $order->currency_code = config('global.default_currency_code');
                
                if(isset($order->driver->id)){
                    $dl_Data = UserVehicle::with(['vehicle_deligate'])->where(['user_id'=>$order->driver->id])->get()->first();
                    
                    if(isset($order->deligate->deligate_icon)){
                        if(isset($dl_Data->vehicle_deligate->deligate_icon)){
                        $order->deligate->deligate_icon =str_replace("https://dc8y505855e8p.cloudfront.net/deligates/","",$dl_Data->vehicle_deligate->deligate_icon);
                        }
                    }
                }
            }

            $o_data = convert_all_elements_to_string($order->toArray());
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function received_order_details(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'order_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order = OrderModel::with(['products' => function ($qr) {
                $qr->with(['combo_items','combo_items.product_item'])->select('order_products.*', 'product_name')->join('food_products', 'food_products.id', 'order_products.product_id');
            },'store.location_data','restaurantTable'])->where('store_id', $user_id)->where('order_id', $request->order_id)->first();

            if ($order) {

                //set view status
                $item = $order;
                $item->store_viewed = 1;
                $item->save();
                //$order->invoice_id= config('global.sale_order_prefix') . date(date('Ymd', strtotime($order->created_at))) . $order->order_id;

                // $lowest_order_prd_status = OrderProductsModel::where('order_id', $request->order_id)->orderby('order_status', 'asc')->first();

                // $highest_order_prd_status = OrderProductsModel::where('order_id', $request->order_id)->orderby('order_status', 'desc')->first();
                // if (isset($lowest_order_prd_status->order_status)) {
                //     $order->status = $lowest_order_prd_status->order_status;
                //     $order->status_text = order_status($lowest_order_prd_status->order_status);
                // } else {
                //     $order->status_text = order_status($order->status);
                // }
                
                // if ($request->timezone) {
                //     $order->booking_date = get_date_in_timezone($order->created_at, 'Y-m-d H:i:s', $request->timezone);
                //     if ($order->delivery_date) {
                //         $order->delivery_date = get_date_in_timezone($order->delivery_date, 'Y-m-d H:i:s', $request->timezone);
                //     }
                // }

                    
                    $order->booking_date = web_date_in_timezone($order->created_at);
                    if ($order->delivery_date) {
                        $order->delivery_date = web_date_in_timezone($order->delivery_date);
                    }
                
                $sub_total = 0;
                $products = $order->products;
                $today = gmdate("Y-m-d");
                foreach ($products as $pkey => $pval) {
                    $product_total = $pval->quantity * $pval->price;
                    if ($pval->combo_items) {
                        foreach ($pval->combo_items as $combo) {
                            $product_total += ($combo->combo_quantity * $combo->combo_unit_price);
                        }
                    }
            
                    $sub_total += $product_total;
                    
                    
                    

                    $products[$pkey]->product_images = $pval->product->getFullImagePaths();
                    $products[$pkey]->image = $pval->product->getFullImagePaths()[0]??'';
                    $products[$pkey]->default_image = $pval->product->product_images[0] ?? asset('/placeholder.jpg');
                }
                $order->sub_total = $sub_total;
                $order->products = $products;
                $order->currency_code = config('global.default_currency_code');
                $vehicle_data = [];
                if ($order->order_from == 2 && $order->drive) {
                    $vehicle_data = [
                        'brand' => $order->drive->brand->name ,
                        'category' => $order->drive->category,
                        'plate'   => $order->drive->plate_number,
                        'country' => $order->drive->country->name,
                    ];
                }
                $o_data = $order->toArray();
                $o_data['vehicle'] = $vehicle_data;
                $o_data = convert_all_elements_to_string($o_data);
                if(empty($o_data['restaurant_table'])){
                    $o_data['restaurant_table'] = (object)[];
                }
                if(empty($o_data['vehicle'])){
                    $o_data['vehicle'] = (object)[];
                }
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function download_receipt(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'order_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occurred";
            $errors = $validator->messages();
        } else {
            $user_id = validateAccesToken($request->access_token);
            // $order = OrderModel::where("order_id", $request->order_id)
            //     ->where('store_id', $user_id)
            //     ->with('products', 'drive','store', 'driver')
            //     ->first();
            $order = OrderModel::foodProductsOnly()->with([
                    'products.product',
                    'products.combo_items',
                    'products.combo_items.product_item',
                    'customer',
                    'store',
                    'restaurantTable',
                    'driver'
                ])
                ->where('order_id', $request->order_id)
                ->first();

            if (!$order) {
                $status = "0";
                $message = "Order not found";
            } else {
                $message = "Receipt generated successfully.";
                $store = VendorModel::find($order->store_id);
                $logo = public_path('admin-assets/assets/img/tapgo.png');
                // $logo = file_exists($logo_path) 
                //     ? 'data:image/png;base64,' . base64_encode(file_get_contents($logo_path)) 
                //     : '';
                $pdf = PDF::loadView('emails.order.print', compact('order', 'logo','store'));

                $file_name = 'Order_Receipt_' . $order->order_id . '.pdf';
                $file_path = 'receipts/' . $file_name;
                Storage::disk('public')->put($file_path, $pdf->output());


                $file_url = asset('storage/' . $file_path);

                $o_data['receipt_url'] = $file_url;
                $o_data = convert_all_elements_to_string($o_data);
            }
        }

        return response()->json([
            'status' => $status,
            'errors' => (object)$errors,
            'message' => $message,
            'oData' => (object)$o_data
        ], 200);
    }




    public function cancel_order(Request $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'invoice_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order = OrderModel::with(['products'])->where('user_id', $user_id)->where('invoice_id', $request->invoice_id)->first();

            if ($order) {

                if ($order->status == config("global.order_status_pending")) {
                    // $amount_to_credit = $order->grand_total;
                    // $w_data = [
                    //     'user_id' => $user_id,
                    //     'wallet_amount' => $amount_to_credit,
                    //     'pay_type' => 'credited',
                    //     'description' => 'Order Cancelled',
                    // ];
                    // if (wallet_history($w_data)) {
                    $users = User::find($user_id);
                    // $users->wallet_amount = $users->wallet_amount + $amount_to_credit;
                    // $users->save();
                    $c_st = config('global.order_status_cancelled');
                    OrderModel::where('order_id', $order->order_id)->update(['status' => $c_st]);
                    OrderProductsModel::where('order_id', $order->order_id)->update(['order_status' => $c_st]);
                    $status = "1";
                    $message = "Your order has been cancelled successfully.";

                    $order_history =  new OrderStatusHistroy();
                    $order_history->order_id  = $order->order_id;
                    $order_history->order_status = $c_st;
                    $order_history->created_at = gmdate('Y-m-d H:i:s');
                    $order_history->updated_at = gmdate('Y-m-d H:i:s');
                    $order_history->save();
                    sendStatusNotification($order->order_id);
                    // } else {
                    //     $status = "0";
                    //     $message = "Something went wrong!! Try again";
                    // }
                } else {
                    $status = "0";
                    $message = "You can't cancel this order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function reject_order(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'invoice_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = validateAccesToken($request->access_token);
            $order = OrderModel::with(['products'])->where('invoice_id', $request->invoice_id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if ($order->store_id == $user_id) {
                    if ($order->status == config('global.order_status_pending')) {
                        DB::beginTransaction();
                        try {

                            $item = $order;
                            $item->status = config("global.order_status_rejected");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new OrderStatusHistroy();
                            $order_history->order_id  = $item->order_id;
                            $order_history->order_status = $item->status;
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            
                            $users = User::find($item->store_id);
                             $users->consicutive_reject_counter= $users->consicutive_reject_counter+1;
                             $users->save();
                             
                             if($users->consicutive_reject_counter == config('global.order_reject_count')){
                                //  $users->user_access_token = '';
                                //  $users->user_device_token = '';
                                //  $users->active = 0;
                                 $users->hide_profile = 1;
                                 $users->save();
                             }
                             if($item->payment_mode == PAYMENT_TYPE_WALLET){
                                 $wallet_amount_used = $item->grand_total;
                                if ($wallet_amount_used > 0) {
                                    $users = User::find($item->user_id);
                                    if ($users) {
                                        $w_data = [
                                            'user_id' => $users->id,
                                            'wallet_amount' => $wallet_amount_used,
                                            'pay_type' => 'credit',
                                            'description' => 'Refund for the order #'.$item->invoice_id,
                                        ];
                                        if (wallet_history($w_data)) {
                                            $users->wallet_amount = $users->wallet_amount + $wallet_amount_used;
                                            $users->save();
                                        }
                                    }
                                }
                             }
                            $status = "1";
                            $message = "Order Rejected Successfully";
                            sendStatusNotification($item->order_id);
                        } catch (\Exception $e) {
                            DB::rollback();
                            $message = "Transaction Faild: " . $e->getMessage();
                        }
                    } else {
                        $message = "You cant reject this order now";
                    }
                } else {
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
}
