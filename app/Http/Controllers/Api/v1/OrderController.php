<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\OrderModel;
use App\Models\OrderProductsModel;
use App\Models\User;
use App\Models\UserAdress;
use App\Models\OrderStatusHistroy;
use App\Models\PaymentReport;
use App\Models\UserDeligateServices;
use App\Models\DriverAllotedOrders;
use App\Models\DriverCloseOrderRequests;
use DB;
use Illuminate\Http\Request;
use Kreait\Firebase\Contract\Database;
use Validator;
use Paytabscom\Laravel_paytabs\Facades\paypage;

class OrderController extends Controller
{
    public function __construct(Database $database)
    {
        $this->database = $database;
    }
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
    public function my_received_orders(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $limit = $request->limit??20;
            $page = $request->page??1;
            $offset = ($page-1) * $limit;
            $order_list = OrderModel::with(['products' => function ($qr) {
                $qr->select('order_products.id', 'order_id', 'product_id', 'default_attribute_id','order_products.product_attribute_id')->join('product', 'product.id', 'order_products.product_id');
            },'store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone']);
            },'customer'=>function($q){
                $q->select('id','name','user_image','dial_code','phone','email');
            }])->where('store_id', $user_id)->orderBy('orders.order_id', 'desc');
            if($request->order_status  != ''){
                if(is_numeric($request->order_status)){
                    $order_list = $order_list->where(['status'=>$request->order_status]);
                }else{
                    $status_list = explode(",",$request->order_status);
                    $order_list = $order_list->whereIn('status',$status_list);
                }
            }
            $order_list = $order_list->skip($offset)->take($limit)->get();
            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = seller_order_status($val->status,$val->request_deligate);
                if($request->timezone){
                    $order_list[$key]->booking_date = $val->created_at;//get_date_in_timezone($val->created_at,'Y-m-d H:i:s',$request->timezone);
                }
                
                $products = $val->products;
                foreach ($products as $pkey => $pval) {
                    $product_image = '';
                    if ($pval->product_attribute_id) {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->where('product_attribute_id', $pval->product_attribute_id)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    } else {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->orderBy('product_attribute_id', 'DESC')->limit(1)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    }
                    $products[$pkey]->image = $product_image ? url(config('global.upload_path') . '/' . config('global.product_image_upload_dir') . $product_image) : '';
                }
                $order_list[$key]->products = $products;
            }
            
            $o_data['list'] = convert_all_elements_to_string($order_list);
            $o_data['currency_code'] = config('global.default_currency_code');
            $o_data['pagination']['limit'] =(string)$limit;
            $o_data['pagination']['page'] =(string)$page;
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function my_orders(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $limit = $request->limit??20;
            $page = $request->page??1;
            $offset = ($page-1) * $limit;
            $order_list = OrderModel::with(['products' => function ($qr) {
                $qr->select('order_products.id', 'order_id', 'product_id', 'default_attribute_id','order_products.product_attribute_id')->join('product', 'product.id', 'order_products.product_id');
            },'store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone','user_type_id','activity_type_id']);
            }])->where('user_id', $user_id)->orderBy('orders.order_id', 'desc')->skip($offset)->take($limit)->get();
            
            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = order_status($val->status);
                if($request->timezone){
                    $order_list[$key]->booking_date = $val->created_at;//get_date_in_timezone($val->created_at,'Y-m-d H:i:s',$request->timezone);
                }
                
                $products = $val->products;
                foreach ($products as $pkey => $pval) {
                    $product_image = '';
                    if ($pval->product_attribute_id) {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->where('product_attribute_id', $pval->product_attribute_id)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    } else {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->orderBy('product_attribute_id', 'DESC')->limit(1)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    }
                    $products[$pkey]->image = $product_image ? url(config('global.upload_path') . '/' . config('global.product_image_upload_dir') . $product_image) : '';
                }
                $order_list[$key]->products = $products;
            }
            
            $o_data['list'] = convert_all_elements_to_string($order_list);
            $o_data['currency_code'] = config('global.default_currency_code');
            $o_data['pagination']['limit'] =(string)$limit;
            $o_data['pagination']['page'] =(string)$page;
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function my_order_details(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $user = User::find($user_id);
            $order = OrderModel::with(['products' => function ($qr) {
                $qr->select('order_products.*', 'product_attribute_id as product_variant_id', 'default_attribute_id', 'product_name', 'ret_applicable', 'ret_policy_days', 'ret_policy')->join('product', 'product.id', 'order_products.product_id');
            },'products.product_attribute_list','products.product_attribute_list.product_variations','products.product_attribute_list.product_variations.product_variation_attribute','products.product_attribute_list.product_variations.product_variation_attribute_value','store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone','firebase_user_key','hide_profile','active']);
            },'store.location_data','deligate','driver'])->where('user_id', $user_id)->where('order_id', $request->order_id)->first();

            if ($order) {
                //$order->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($order->created_at))) . $order->order_id;
                $order->status_text = order_status($order->status);
                $order->vat = $order->vat;//number_format($order->vat,2);
                $order->total =$order->total;// number_format($order->total,2);
                $order->shipping_charge = $order->shipping_charge;//number_format($order->shipping_charge,2);
                $order->grand_total = $order->grand_total;//number_format($order->grand_total,2);
                $order->show_pay_button = "0";
                if ($order->status ==  config('global.order_status_accepted')) {
                    $order->show_pay_button = "1";
                }
                $order->show_cancel = "0";
                if ($order->status ==  config('global.order_status_pending')) {
                    $order->show_cancel = "1";
                }
                if($request->timezone){
                    $order->booking_date = get_date_in_timezone($order->created_at,'Y-m-d H:i:s',$request->timezone);
                    if($order->delivery_date){
                        $order->delivery_date = get_date_in_timezone($order->delivery_date,'Y-m-d H:i:s',$request->timezone);
                    }
                }
                $order->address = \App\Models\UserAdress::get_address_details($order->address_id);
                $products = $order->products;
                $today = gmdate("Y-m-d");
                foreach ($products as $pkey => $pval) {
                    $ret_applicable = $pval->ret_applicable;
                    $ret_policy_days = $pval->ret_policy_days;
                    unset($products[$pkey]->ret_applicable);
                    unset($products[$pkey]->ret_policy_days);
                    $show_return = 0;
                    if ($pval->order_status == config('global.order_status_delivered') && $ret_applicable && $pval->delivered_on && !$pval->is_returned) {
                        $datetime1 = new \DateTime($today);
                        $datetime2 = new \DateTime($pval->delivered_on);
                        $interval = $datetime1->diff($datetime2);
                        $days = $interval->format('%a');
                        if (abs($days) <= $ret_policy_days) {
                            $show_return = 1;
                        }
                    }
                    $products[$pkey]->order_status_text = order_status($pval->order_status);
                    if ($pval->is_returned) {
                        $order_status_text = 'Return Pending';
                        if ($pval->ret_status == 1) {
                            $order_status_text = 'Returned';
                        }
                        if ($pval->ret_status == 2) {
                            $order_status_text = 'Return Rejected';
                        }
                        $products[$pkey]->order_status_text = $order_status_text;
                    }
                    $products[$pkey]->is_return_applicable = $show_return;
                    $product_image = '';
                    if ($pval->product_attribute_id	) {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->where('product_attribute_id', $pval->product_attribute_id	)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    } else {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->orderBy('product_attribute_id', 'DESC')->limit(1)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    }
                    $product_image = $product_image ? url(config('global.upload_path') . '/' . config('global.product_image_upload_dir') . $product_image) : '';
                    // $products[$pkey]->image = $product_image ? url(config('global.upload_path') . '/' . config('global.product_image_upload_dir') . $product_image) : '';
                    
                    $products[$pkey]->image = is_null($pval->product_attribute_list) ? $product_image : $pval->product_attribute_list->getSingleImage() ?? '';
                    
                }
                
                $order->products = $products;
                
                $order->currency_code = config('global.default_currency_code');
                $order->wallet_balance = $user->wallet_amount??0;
            }
            $o_data = convert_all_elements_to_string($order->toArray());
            foreach($o_data['products'] as $l=>$c){
                    if(empty($c->product_attribute_list)){
                        $o_data['products'][$l]['product_attribute_list'] = (object)[];
                    }
                }
            if(empty($o_data['deligate'])){
                $o_data['deligate']=(object)$o_data['deligate'];
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function received_order_details(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderModel::with(['products' => function ($qr) {
                $qr->select('order_products.*', 'product_attribute_id as product_variant_id', 'default_attribute_id', 'product_name', 'ret_applicable', 'ret_policy_days', 'ret_policy')->join('product', 'product.id', 'order_products.product_id');
            },'products.product_attribute_list','products.product_attribute_list.product_variations','products.product_attribute_list.product_variations.product_variation_attribute','products.product_attribute_list.product_variations.product_variation_attribute_value','deligate','customer'=>function($q){
                $q->select('id','name','user_image','dial_code','phone','email','firebase_user_key','activity_type_id','hide_profile','active');
            },'driver','store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone','firebase_user_key','activity_type_id','hide_profile','active']);
            },'store.location_data','store.activityType'])->where('store_id', $user_id)->where('order_id', $request->order_id)->first();

            if ($order) {

                //set view status
                $item = OrderModel::find($request->order_id);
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
                $order->status_text = seller_order_status($order->status,$order->request_deligate);
                if($order->request_deligate==2 && $order->status == 3){
                    $order->status_text = "Customer Waiting";
                }
                $order->vat = $order->vat;//number_format($order->vat,2);
                $order->total = $order->total;//number_format($order->total,2);
                $order->shipping_charge = $order->shipping_charge;//number_format($order->shipping_charge,2);
                $order->grand_total = $order->grand_total;//number_format($order->grand_total,2);
                $order->show_cancel = "0";
                if ($order->status ==  config('global.order_status_pending')) {
                    $order->show_cancel = "1";
                }
                
                if($request->timezone){
                    $order->booking_date = get_date_in_timezone($order->created_at,'Y-m-d H:i:s',$request->timezone);
                    if($order->delivery_date){
                        $order->delivery_date = get_date_in_timezone($order->delivery_date,'Y-m-d H:i:s',$request->timezone);
                    }
                }
                $order->address = \App\Models\UserAdress::get_address_details($order->address_id);
                $products = $order->products;
                $today = gmdate("Y-m-d");
                foreach ($products as $pkey => $pval) {
                    $ret_applicable = $pval->ret_applicable;
                    $ret_policy_days = $pval->ret_policy_days;
                    unset($products[$pkey]->ret_applicable);
                    unset($products[$pkey]->ret_policy_days);
                    $show_return = 0;
                    if ($pval->order_status == config('global.order_status_delivered') && $ret_applicable && $pval->delivered_on && !$pval->is_returned) {
                        $datetime1 = new \DateTime($today);
                        $datetime2 = new \DateTime($pval->delivered_on);
                        $interval = $datetime1->diff($datetime2);
                        $days = $interval->format('%a');
                        if (abs($days) <= $ret_policy_days) {
                            $show_return = 1;
                        }
                    }
                    $products[$pkey]->order_status_text = order_status($pval->order_status);
                    if ($pval->is_returned) {
                        $order_status_text = 'Return Pending';
                        if ($pval->ret_status == 1) {
                            $order_status_text = 'Returned';
                        }
                        if ($pval->ret_status == 2) {
                            $order_status_text = 'Return Rejected';
                        }
                        $products[$pkey]->order_status_text = $order_status_text;
                    }
                    $products[$pkey]->is_return_applicable = $show_return;
                    $product_image = '';
                    if ($pval->product_attribute_id	) {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->where('product_attribute_id', $pval->product_attribute_id	)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    } else {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->orderBy('product_attribute_id', 'DESC')->limit(1)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    }
                    $products[$pkey]->image =get_uploaded_image_url($product_image,'product_image_upload_dir'); // $product_image ? url(config('global.upload_path') . '/' . config('global.product_image_upload_dir') . $product_image) : '';

                }
                $order->products = $products;
                $order->currency_code = config('global.default_currency_code');
                $o_data= $order->toArray();
                $o_data = convert_all_elements_to_string($o_data);
                if($o_data['deligate'] == ''){
                    $o_data['deligate'] = (object)[];
                }
            }
            
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function cancel_order(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderModel::with(['products'])->where('user_id', $user_id)->where('order_id', $request->order_id)->first();

            if ($order) {
                
                if ($order->status == config("global.order_status_pending")) {
                    $amount_to_credit = $order->grand_total;
                    $w_data = [
                        'user_id' => $user_id,
                        'wallet_amount' => $amount_to_credit,
                        'pay_type' => 'credited',
                        'description' => 'Order Cancelled',
                    ];
                    if (wallet_history($w_data)) {
                        $users = User::find($user_id);
                        $users->wallet_amount = $users->wallet_amount + $amount_to_credit;
                        $users->save();
                        $c_st = config('global.order_status_cancelled');
                        OrderModel::where('order_id', $request->order_id)->update(['status' => $c_st]);
                        OrderProductsModel::where('order_id', $request->order_id)->update(['order_status' => $c_st]);
                        $status = "1";
                        $message = "Your order has been cancelled successfully. Amount has refunded to your wallet.";

                        $order_history =  new OrderStatusHistroy();
                        $order_history->order_id  = $request->order_id;
                        $order_history->order_status = $c_st;
                        $order_history->created_at = gmdate('Y-m-d H:i:s');
                        $order_history->updated_at = gmdate('Y-m-d H:i:s');
                        $order_history->save();
                        if( config('global.server_mode') == 'local'){
                            \Artisan::call('send_status_nottification:order '.$request->order_id);
                            \Artisan::call('send_status_nottification:seller '.$item->order_id);
                            \Artisan::call('update_stock:product '.$order_id);
                        }else{
                            exec("php ".base_path()."/artisan send_status_nottification:order ".$request->order_id." > /dev/null 2>&1 & ");  
                            exec("php ".base_path()."/artisan send_status_nottification:seller ".$item->order_id." > /dev/null 2>&1 & ");
                            exec("php ".base_path()."/artisan update_stock:product ".$order_id." > /dev/null 2>&1 & "); 
                        }

                    } else {
                        $status = "0";
                        $message = "Something went wrong!! Try again";
                    }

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

    public function return_order_item(REQUEST $request)
    {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'id' => 'required',
            'reason' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderProductsModel::select('order_products.*', 'ret_applicable', 'ret_policy_days', 'ret_policy')->join('product', 'product.id', 'order_products.product_id')->where('order_products.id', $request->id)->first();

            if ($order) {
                $today = gmdate("Y-m-d");
                $is_return_applicable = 0;
                if ($order->order_status == config('global.order_status_delivered') && $order->ret_applicable && $order->delivered_on && !$order->is_returned) {
                    $datetime1 = new \DateTime($today);
                    $datetime2 = new \DateTime($order->delivered_on);
                    $interval = $datetime1->diff($datetime2);
                    $days = $interval->format('%a');
                    if (abs($days) <= $order->ret_policy_days) {
                        $is_return_applicable = 1;
                    }
                }
                if ($is_return_applicable) {
                    $update['is_returned'] = 1;
                    $update['returned_on'] = $today;
                    $update['ret_reason'] = $request->reason;
                    if (OrderProductsModel::where('id', $request->id)->update($update)) {
                        $status = "1";
                        $message = "Your return request successfully submitted. We'll notify you the status";
                        $users = User::find($user_id);
                        $title = 'Return Submitted';
                        $description = $message;
                        $notification_id = time();
                        $ntype = 'return_submitted';
                        if (!empty($users->firebase_user_key)) {
                            $notification_data["Nottifications/" . $users->firebase_user_key . "/" . $notification_id] = [
                                "title" => $title,
                                "description" => $description,
                                "notificationType" => $ntype,
                                "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                                "orderId" => (string) $request->order_id,
                                "url" => "",
                                "imageURL" => '',
                                "read" => "0",
                                "seen" => "0",
                            ];
                            $this->database->getReference()->update($notification_data);
                        }
                        if (!empty($users->user_device_token)) {
                            send_single_notification($users->user_device_token, [
                                "title" => $title,
                                "body" => $description,
                                "icon" => 'myicon',
                                "sound" => 'default',
                                "click_action" => "EcomNotification"],
                                ["type" => $ntype,
                                    "notificationID" => $notification_id,
                                    "orderId" => (string) $request->order_id,
                                    "imageURL" => "",
                                ]);
                        }
                    } else {
                        $status = "0";
                        $message = "Something went wrong!! Try again";
                    }
                } else {
                    $status = "0";
                    $message = "You can't return this item";
                }
            }else{
                $status = "0";
                $message = "No details found";
            }
        }
        return response()->json(['status' => $status, 'errors' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }


    public function accept_order(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderModel::with(['products'])->where('order_id', $request->order_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->status == config('global.order_status_pending')){
                        DB::beginTransaction();
                        try{
                            
                            $item = OrderModel::find($order->order_id);
                            $item->status = config("global.order_payment_completed");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            //$item->booking_date = gmdate('Y-m-d H:i:s');
                            $item->save();
    
                            $order_history =  new OrderStatusHistroy();
                            $order_history->order_id  = $item->order_id;
                            $order_history->order_status = $item->status;
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Order Accepted Successfully Please Wait for payment";
                            
                             //$capture = Paypage::capture($item->transaction_ref,$item->invoice_id,$item->grand_total,'Order complete for '.$item->invoice_id); 
                             
                            $paytab_input = array(
                                "profile_id"=>(string)config('global.paytab_profile_id')  ,
                                "tran_type"=> "capture",
                                "tran_class"=> "ecom",
                                "cart_id"=>$item->invoice_id,
                                "cart_currency"=> (string)config('global.default_currency_code'),
                                "cart_amount"=>$item->grand_total,
                                "cart_description"=> 'Order complete for '.$item->invoice_id,
                                "tran_ref"=>$item->transaction_ref
                            );
                            $resp = paytab_init($paytab_input);
                             $item = OrderModel::find($order->order_id);
                             $item->payment_response_data = $resp;
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();
                            
                            $user = User::find($order->store_id);
                            $user->consicutive_reject_counter=0;
                            $user->save();
                            if( config('global.server_mode') == 'local'){
                                \Artisan::call('send_status_nottification:order '.$item->order_id);
                                \Artisan::call('send_status_nottification:seller '.$item->order_id);
                            }else{
                                exec("php ".base_path()."/artisan send_status_nottification:order ".$item->order_id." > /dev/null 2>&1 & ");  
                                exec("php ".base_path()."/artisan send_status_nottification:seller ".$item->order_id." > /dev/null 2>&1 & ");
                            }
                            exec("php ".base_path()."/artisan make_ecom_order:processing ".$item->order_id." > /dev/null 2>&1 & ");
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = __("messages.order_auto_reject_popup_text");
                    }

                }else{
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function reject_order(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderModel::with(['products'])->where('order_id', $request->order_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->status == config('global.order_status_pending')){
                        DB::beginTransaction();
                        try{
                            
                            $item = OrderModel::find($order->order_id);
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
                            $status = "1";
                            $message = "Order Rejected Successfully";
                            if( config('global.server_mode') == 'local'){
                                \Artisan::call('send_status_nottification:order '.$item->order_id);
                                \Artisan::call('send_status_nottification:seller '.$item->order_id);
                                \Artisan::call('update_stock:product '.$item->order_id);
                            }else{
                                exec("php ".base_path()."/artisan send_status_nottification:order ".$item->order_id." > /dev/null 2>&1 & "); 
                                exec("php ".base_path()."/artisan send_status_nottification:seller ".$item->order_id." > /dev/null 2>&1 & "); 
                                exec("php ".base_path()."/artisan update_stock:product ".$item->order_id." > /dev/null 2>&1 & "); 
                            }
                            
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
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = __("messages.order_auto_reject_popup_text");
                    }

                }else{
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function init_strip_payment(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'invoice_id' => 'required',
            'address_id'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = OrderModel::where(['invoice_id'=>$request->invoice_id])->get();
            
            if($order->count() > 0){
                $order = $order->first();
                $amount_to_pay = $order->grand_total;
                $amount_to_pay = ceil($amount_to_pay);
                $response = array();
                $user=User::find($user_id);
                $data['client_reference_id'] = $request->invoice_id;
                $data['product'] = "Live Market";
                $data['description'] = "Product Purchase";
                $data['quantity'] = 1;
                $data['image'] = asset('/web_assets/images/logo-talents.png');
                $data['success_url'] = url('/') . '/payment_response/?sessio_id={CHECKOUT_SESSION_ID}&token=' . $request->invoice_id;
                $data['cancel_url'] = url('/') . '/payment_cancel?sessio_id={CHECKOUT_SESSION_ID}&token={$request->invoice_id}';
                $data['amount'] = $order->grand_total * 100;
                $data['email'] = $user->email ?? 'livemarketuser@gmail.com';
                $address = UserAdress::get_address_details($request->address_id);
        
                \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
                if($address != null){
                    $checkout_session = \Stripe\PaymentIntent::create([
                        'amount' => $amount_to_pay * 100,
                        'currency' => 'SAR',
                        'description' => "product purchase",
                        'shipping' => [
                            'name' => $user->name ?? $user->first_name . ' ' . $user->last_name,
                            'address' => [
                                'line1' => $address->address,
                                'city' => $address->city_name??'',
                                'state' => $address->state_name??'',
                                'country' => $address->country_name??'',
                            ],
                        ],
                    ]);
                }else{
                    $checkout_session = \Stripe\PaymentIntent::create([
                        'amount' => $amount_to_pay * 100,
                        'currency' => 'SAR',
                        'description' => "product purchase",
                        'shipping' => [
                            'name' => 'livemarket automatic',
                            'address' => [
                                'line1' => 'dubai mall city',
                                'city' => 'dubai',
                                'state' => 'united arab emirates',
                                'country' => 'UAE',
                            ],
                        ],
                    ]);
                }
        
                $data['session_id'] = $checkout_session->id;
                $ref = $checkout_session->id;
                
        
                $payment_ref = $checkout_session->client_secret;

                PaymentReport::where(['transaction_id'=>$request->invoice_id])->update(['ref_id'=>$payment_ref]);
                $status = "1";
                $message = "Reference generated";
                $o_data['ref_id'] = $payment_ref;
                $o_data['invoice_id'] = $request->invoice_id;
                
            }else{
                $message = "invalid request";
            }
            //PaymentReport

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    public function complete_payment(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $user = User::find($user_id);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'payment_type' => 'required|integer|min:1',
            'invoice_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = OrderModel::where(['invoice_id'=>$request->invoice_id])->get();
            if($order->count() > 0){
                $order = $order->first();
                if($order->status == config('global.order_status_accepted')){
                    $proceed_next = TRUE;
                    if($request->payment_type == PAYMENT_TYPE_WALLET){
                        if($order->grand_total > $user->wallet_amount){
                            $proceed_next = FALSE;
                            $message = "You dont have enough amount in your wallet for direct purchase";
                        }
                    }
                    if($proceed_next == TRUE){
                        $item = OrderModel::find($order->order_id);
                        $item->payment_mode = $request->payment_type;
                        $item->status  = config('global.order_payment_completed');
                        $item->save();

                        $payment_data = PaymentReport::Where(['transaction_id'=>$request->invoice_id])->get();
                        if($payment_data->count() > 0){
                            $report = PaymentReport::find($payment_data->first()->id);
                            $report->payment_status = "A";
                            $report->ref_id = $request->ref_id;
                            $report->payment_response = json_encode($request->payment_response);
                            $report->updated_at = gmdate('Y-m-d H:i:s');
                            $report->save();
                        }
                        $order_history =  new OrderStatusHistroy();
                        $order_history->order_id  = $order->order_id;
                        $order_history->order_status = $order->status;
                        $order_history->created_at = gmdate('Y-m-d H:i:s');
                        $order_history->updated_at = gmdate('Y-m-d H:i:s');
                        $order_history->save();
                        if($request->payment_type == PAYMENT_TYPE_WALLET){
                            $user = User::find($user_id);
                            $user->wallet_amount = $user->wallet_amount - $order->grand_total;
                            if ($user->save()) {
                                $data = [
                                    'user_id' => $user_id,
                                    'wallet_amount' => $order->grand_total,
                                    'pay_type' => 'debited',
                                    'pay_method' => PAYMENT_TYPE_WALLET,
                                    'description' => 'Order Payment Via Wallet for invoice #'.$item->invoice_id,
                                ];
                                wallet_history($data);
                            }
                        }

                        $status = "1";
                        $message = "Payment Completed Successfully";

                        if( config('global.server_mode') == 'local'){
                            \Artisan::call('send_status_nottification:order '.$item->order_id);
                            \Artisan::call('send_status_nottification:seller '.$item->order_id);
                        }else{
                            exec("php ".base_path()."/artisan send_status_nottification:order ".$item->order_id." > /dev/null 2>&1 & ");  
                            exec("php ".base_path()."/artisan send_status_nottification:seller ".$item->order_id." > /dev/null 2>&1 & ");
                        }
                    }
                }else{
                    $message = "Status already changed";
                }
            }else{
                $message = "invalid request";
            }
            //PaymentReport

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }
    public function ready_for_delivery(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderModel::with(['products'])->where('order_id', $request->order_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->status == config('global.order_payment_completed')){
                        DB::beginTransaction();
                        try{
                            
                            $item = OrderModel::find($order->order_id);
                            $item->status = config("global.order_status_ready_for_delivery");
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
                            $message = "Order Status Changed to Ready For Delivery.";
                            if( config('global.server_mode') == 'local'){
                                \Artisan::call('send_status_nottification:order '.$item->order_id);
                                \Artisan::call('send_status_nottification:driver '.$item->order_id);
                            }else{
                                exec("php ".base_path()."/artisan send_status_nottification:order ".$item->order_id." > /dev/null 2>&1 & ");  
                                //exec("php ".base_path()."/artisan send_status_nottification:driver ".$item->order_id." > /dev/null 2>&1 & ");  
                                exec("php ".base_path()."/artisan assign_driver:order ".$item->order_id." ecomerce > /dev/null 2>&1 & ");  
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant change status of this order now";
                    }

                }else{
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function store_deliver_order(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderModel::with(['products'])->where('order_id', $request->order_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if( $order->request_deligate == OWN_DELIGATE_ID ){
                        if($order->status == config('global.order_status_ready_for_delivery')){
                            if($order->order_otp == $request->otp){
                                DB::beginTransaction();
                                try{
                                    
                                    $item = OrderModel::find($order->order_id);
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
                                    if( config('global.server_mode') == 'local'){
                                        \Artisan::call('send_status_nottification:order '.$item->order_id);
                                    }else{
                                        exec("php ".base_path()."/artisan send_status_nottification:order ".$item->order_id." > /dev/null 2>&1 & ");  
                                        exec("php " . base_path() . "/artisan admin:commission " . $item->order_id . " > /dev/null 2>&1 & "); 
                                        
                                        exec("php ".base_path()."/artisan create_charge:ecomerce ".$item->order_id." > /dev/null 2>&1 & ");  
                                        
                                        exec("php ".base_path()."/artisan distribut_casher_paymet:profit ".$item->order_id." > /dev/null 2>&1 & ");  
                                        
                                        exec("php ".base_path()."/artisan invite_payment:distribute ".$item->order_id." ecomerce > /dev/null 2>&1 & ");
                                    }
                                }catch(\Exception $e){
                                    DB::rollback();
                                    $message = "Transaction Faild: ".$e->getMessage();
                                }
                            }else{
                                $message = "invalid otp";
                            }
                        }else{
                            $message = "You cant change status of this order now";
                        }
                    }else{
                        $message = "Its not own pickup";
                    }

                }else{
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function rate_driver(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderModel::where('order_id', $request->order_id)->get();
            $order_id = $request->order_id;
            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->user_id == $user_id ){
                    if($order->driver_id > 0){
                        $rating = $request->rating;
                        $review = $request->review;

                        $item = OrderModel::find($order_id);
                        $item->driver_rating = $rating;
                        $item->driver_review = $review;
                        $item->updated_at = gmdate('Y-m-d H:i:s');
                        $item->save();

                        // //find avg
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
                        
                        exec("php ".base_path()."/artisan bad_word:order_review ".$item->order_id." > /dev/null 2>&1 & ");

                        $status =  "1";
                        $message = __("messages.rate_driver_success");
                    }else{
                        $message = "No driver for this order";
                    }

                }else{
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function rate_store(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderModel::with(['products'])->where('order_id', $request->order_id)->get();
            $order_id = $request->order_id;
            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->user_id == $user_id ){
                        $rating = $request->rating;
                        $review = $request->review;

                        $item = OrderModel::find($order_id);
                        $item->store_rating = $rating;
                        $item->store_review = $review;
                        $item->updated_at = gmdate('Y-m-d H:i:s');
                        $item->save();

                        //find avg
                        $avg_select = OrderModel::where(['store_id'=>$order->store_id])->where('store_review','!=','')->avg('store_rating');
                        $count_select = OrderModel::where(['store_id'=>$order->store_id])->where('store_review','!=','')->count('order_id');
                        $vendor = User::find($order->store_id);
                        $vendor->rating = $avg_select;
                        $vendor->rated_users = $count_select;
                        $vendor->save();

                        $status =  "1";
                        $message = "You have successfully rated this store";
                        exec("php ".base_path()."/artisan bad_word:order_review ".$item->order_id." > /dev/null 2>&1 & ");
                    

                }else{
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function driver_orders(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $my_data = User::with('vehicle_data')->find($user_id);
            $driver_deligate_id = $my_data->vehicle_data->vehicle_type??'0';
            $order_status = $request->order_status??0;
            $limit = $request->limit??20;
            $page = $request->page??1;
            $offset = ($page-1) * $limit;
            //\DB::enableQueryLog();
            $order_list = OrderModel::with(['products' => function ($qr) {
                $qr->select('order_products.id', 'order_id', 'product_id', 'default_attribute_id','order_products.product_attribute_id')->join('product', 'product.id', 'order_products.product_id');
            },'store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone']);
            },'customer'])->where('driver_id', $user_id);
            
            if($order_status){
                $order_list = $order_list->where('orders.status',$order_status);
                if($order_status == config('global.order_status_ready_for_delivery')){
                    $order_list= $order_list->orWhere(function($q) use($driver_deligate_id){
                        $q->where(['driver_id'=>0,'orders.status'=>config('global.order_status_ready_for_delivery'),'orders.request_deligate'=>$driver_deligate_id]);
                    });
                }
            }else{
                $order_list= $order_list->orWhere(function($q) use($driver_deligate_id){
                    $q->where(['driver_id'=>0,'orders.status'=>config('global.order_status_ready_for_delivery'),'orders.request_deligate'=>$driver_deligate_id]);
                });
            }
            $order_list = $order_list->orderBy('orders.order_id', 'desc')->skip($offset)->take($limit)->get();
            // $query = \DB::getQueryLog();
            // dd($query);
            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = driver_order_status($val->status);
                if($request->timezone){
                    $order_list[$key]->booking_date = get_date_in_timezone($val->created_at,'Y-m-d H:i:s',$request->timezone);
                }
                
                $products = $val->products;
                foreach ($products as $pkey => $pval) {
                    $product_image = '';
                    if ($pval->product_attribute_id) {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->where('product_attribute_id', $pval->product_attribute_id)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    } else {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->orderBy('product_attribute_id', 'DESC')->limit(1)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    }
                    $products[$pkey]->image = get_uploaded_image_url($product_image,'product_image_upload_dir'); //$product_image ? url(config('global.upload_path') . '/' . config('global.product_image_upload_dir') . $product_image) : '';
                }
                $order_list[$key]->products = $products;
            }
            
            $o_data['list'] = convert_all_elements_to_string($order_list);
            $o_data['currency_code'] = config('global.default_currency_code');
            $o_data['pagination']['limit'] =(string)$limit;
            $o_data['pagination']['page'] =(string)$page;
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function driver_orders_v2(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            exec("php ".base_path()."/artisan close_uncompleted:order ".$user_id." > /dev/null 2>&1 & "); 
            $my_data = User::with('vehicle_data')->find($user_id);
            $driver_deligate_id = $my_data->vehicle_data->vehicle_type??'0';
            $order_status = $request->order_status??0;
            $limit = $request->limit??20;
            $page = $request->page??1;
            $offset = ($page-1) * $limit;
            //\DB::enableQueryLog();
            $order_list = OrderModel::with(['products' => function ($qr) {
                $qr->select('order_products.id', 'order_id', 'product_id', 'default_attribute_id','order_products.product_attribute_id')->join('product', 'product.id', 'order_products.product_id');
            },'store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone']);
            },'customer'])->where('driver_id', $user_id);
            
            if($order_status){
                $order_status_list = explode(",",$order_status);
                $order_list = $order_list->whereIn('orders.status',$order_status_list);
                if($order_status == config('global.order_status_ready_for_delivery')){
                    $order_list= $order_list->orWhere(function($q) use($driver_deligate_id,$user_id){
                        $q->where(['driver_id'=>0,'orders.status'=>config('global.order_status_ready_for_delivery')]);
                        $q->whereIn('orders.order_id',DriverAllotedOrders::where(['order_status'=>config('global.driver_alloted_order_status_pending'),'driver_id'=>$user_id])->select('order_id'));
                    });
                }
            }else{
                
                $order_list= $order_list->orWhere(function($q) use($driver_deligate_id,$user_id){
                    $q->where(['driver_id'=>0,'orders.status'=>config('global.order_status_ready_for_delivery')]);
                    $q->whereIn('orders.order_id',DriverAllotedOrders::where(['order_status'=>config('global.driver_alloted_order_status_pending'),'driver_id'=>$user_id])->select('order_id'));
                });
            }
            $order_list = $order_list->orderBy('orders.order_id', 'desc')->skip($offset)->take($limit)->get();
            // $query = \DB::getQueryLog();
            // dd($query);
            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = driver_order_status($val->status);
                if($request->timezone){
                    $order_list[$key]->booking_date = get_date_in_timezone($val->created_at,'Y-m-d H:i:s',$request->timezone);
                }
                
                $products = $val->products;
                foreach ($products as $pkey => $pval) {
                    $product_image = '';
                    if ($pval->product_attribute_id) {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->where('product_attribute_id', $pval->product_attribute_id)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    } else {
                        $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->orderBy('product_attribute_id', 'DESC')->limit(1)->first();
                        if ($det) {
                            $images = $det->image;
                            $images = explode(",", $det->image);
                            $images = array_values(array_filter($images));
                            $product_image = (count($images) > 0) ? $images[0] : $det->image;
                        }
                    }
                    $products[$pkey]->image = get_uploaded_image_url($product_image,'product_image_upload_dir'); //$product_image ? url(config('global.upload_path') . '/' . config('global.product_image_upload_dir') . $product_image) : '';
                }
                $order_list[$key]->products = $products;
            }
            
            $o_data['list'] = convert_all_elements_to_string($order_list);
            $o_data['currency_code'] = config('global.default_currency_code');
            $o_data['pagination']['limit'] =(string)$limit;
            $o_data['pagination']['page'] =(string)$page;
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function driver_order_details(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order_id=$request->order_id;
            $order = OrderModel::with(['products' => function ($qr) {
                $qr->select('order_products.*', 'product_attribute_id as product_variant_id', 'default_attribute_id', 'product_name', 'ret_applicable', 'ret_policy_days', 'ret_policy')->join('product', 'product.id', 'order_products.product_id');
            },'products.product_attribute_list','products.product_attribute_list.product_variations','products.product_attribute_list.product_variations.product_variation_attribute','products.product_attribute_list.product_variations.product_variation_attribute_value','deligate','customer'=>function($q){
                $q->select('id','name','user_image','dial_code','phone','email','firebase_user_key','activity_type_id','hide_profile','active');
            },'store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone','firebase_user_key','activity_type_id','hide_profile','active']);
            },'deligate','driver','store.location_data','customer'=>function($q){
                $q->select('id','name','user_image','dial_code','phone','email','firebase_user_key','activity_type_id','hide_profile','active');
            },'store.activityType'])->where('driver_id', $user_id)->where('order_id', $request->order_id)
            ->orWhere(function($q) use ($order_id){
                $q->where('order_id',$order_id);
                $q->where('orders.status',config('global.order_status_ready_for_delivery'));
            })
            ->first();

            if ($order != null) {
                $assign_check =  DriverAllotedOrders::where(['driver_id'=>$user_id,'order_id'=>$order_id])->whereIn('order_status',[config('global.driver_alloted_order_status_pending'),config('global.driver_alloted_order_status_completed'),config('global.driver_alloted_order_status_accepted')])->get();
                if($assign_check->count() >0 || $order->driver_id = $user_id ) {
                    //set view status
                    $item = OrderModel::find($request->order_id);
                    $item->driver_viewed = 1;
                    $item->save();
                    //$order->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($order->created_at))) . $order->order_id;
                    $order->status_text = driver_order_status($order->status);
                    $order->show_pay_button = "0";
                    if ($order->status ==  config('global.order_status_accepted')) {
                        $order->show_pay_button = "1";
                    }
                    $order->show_cancel = "0";
                    if ($order->status ==  config('global.order_status_pending')) {
                        $order->show_cancel = "1";
                    }
                    if($request->timezone){
                        $order->booking_date = get_date_in_timezone($order->created_at,'Y-m-d H:i:s',$request->timezone);
                    }
                    $order->address = \App\Models\UserAdress::get_address_details($order->address_id);
                    $products = $order->products;
                    $today = gmdate("Y-m-d");
                    foreach ($products as $pkey => $pval) {
                        $ret_applicable = $pval->ret_applicable;
                        $ret_policy_days = $pval->ret_policy_days;
                        unset($products[$pkey]->ret_applicable);
                        unset($products[$pkey]->ret_policy_days);
                        $show_return = 0;
                        if ($pval->order_status == config('global.order_status_delivered') && $ret_applicable && $pval->delivered_on && !$pval->is_returned) {
                            $datetime1 = new \DateTime($today);
                            $datetime2 = new \DateTime($pval->delivered_on);
                            $interval = $datetime1->diff($datetime2);
                            $days = $interval->format('%a');
                            if (abs($days) <= $ret_policy_days) {
                                $show_return = 1;
                            }
                        }
                        $products[$pkey]->order_status_text = order_status($pval->order_status);
                        if ($pval->is_returned) {
                            $order_status_text = 'Return Pending';
                            if ($pval->ret_status == 1) {
                                $order_status_text = 'Returned';
                            }
                            if ($pval->ret_status == 2) {
                                $order_status_text = 'Return Rejected';
                            }
                            $products[$pkey]->order_status_text = $order_status_text;
                        }
                        $products[$pkey]->is_return_applicable = $show_return;
                        $product_image = '';
                        if ($pval->product_attribute_id	) {
                            $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->where('product_attribute_id', $pval->product_attribute_id	)->first();
                            if ($det) {
                                $images = $det->image;
                                $images = explode(",", $det->image);
                                $images = array_values(array_filter($images));
                                $product_image = (count($images) > 0) ? $images[0] : $det->image;
                            }
                        } else {
                            $det = DB::table('product_selected_attribute_list')->select('image')->where('product_id', $pval->product_id)->orderBy('product_attribute_id', 'DESC')->limit(1)->first();
                            if ($det) {
                                $images = $det->image;
                                $images = explode(",", $det->image);
                                $images = array_values(array_filter($images));
                                $product_image = (count($images) > 0) ? $images[0] : $det->image;
                            }
                        }
                        $products[$pkey]->image = get_uploaded_image_url($product_image,'product_image_upload_dir'); //$product_image ? url(config('global.upload_path') . '/' . config('global.product_image_upload_dir') . $product_image) : '';
    
                    }
                    $order->products = $products;
                    $order->driver_store_distance = GetDrivingDistance($request->lattitude,$order->store->location_data->lattitude,$request->longitude,$order->store->location_data->longitude);
                    $order->user_store_distance = GetDrivingDistance($order->address->latitude,$order->store->location_data->lattitude,$order->address->longitude,$order->store->location_data->longitude);
                    
                    $order->total_distance = [
                        'distance' => (($order->driver_store_distance['km'] + $order->user_store_distance['km'])/1000)." km",
                        'time' => round((($order->driver_store_distance['tm'] + $order->user_store_distance['tm'])/60))." mins",
                    ];
                    $o_data = convert_all_elements_to_string($order->toArray());
                    $o_data['currency_code'] = config('global.default_currency_code');
                }else{
                    $status = "5";
                    $message = "You don't have access to this order now";
                }
            }else{
                $status = "5";
                $message = "You don't have access to this order now";
            }
            
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function driver_accept_order(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderModel::with(['products'])->where('order_id', $request->order_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->status == config("global.order_status_ready_for_delivery") ){
                    if($order->driver_id){
                        $message = "Order Assigned to another driver";
                    }else{
                        DB::beginTransaction();
                        try{
                            
                            $item = OrderModel::find($order->order_id);
                            $item->status = config("global.order_status_driver_accepted");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->driver_id  = $user_id;
                            $item->save();

                            // hide driver after accept order
                            $driver = User::find($user_id);
                            $driver->hide_profile = 1;
                            $driver->save(); 
                            ////////

                            $order_history =  new OrderStatusHistroy();
                            $order_history->order_id  = $item->order_id;
                            $order_history->order_status = $item->status;
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();

                            $allted_order = DriverAllotedOrders::where(['order_id'=>$item->order_id,'driver_id'=>$user_id])->get();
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
                            if( config('global.server_mode') == 'local'){
                                //\Artisan::call('send_status_nottification:order '.$item->order_id);
                                \Artisan::call('send_status_nottification:seller '.$item->order_id);
                            }else{
                                //exec("php ".base_path()."/artisan send_status_nottification:order ".$item->order_id." > /dev/null 2>&1 & "); 
                                exec("php ".base_path()."/artisan send_status_nottification:seller ".$item->order_id." > /dev/null 2>&1 & ");  
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }

                }else{
                    $message = "Sorry invalid request, order may be already assigned";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function driver_collect_order(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderModel::with(['products'])->where('order_id', $request->order_id)->where('driver_id','=',$user_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->status == config("global.order_status_driver_accepted") ){
                    if($order->order_otp == $request->otp){
                        DB::beginTransaction();
                        try{
                            
                            $item = OrderModel::find($order->order_id);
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
                            if( config('global.server_mode') == 'local'){
                                \Artisan::call('send_status_nottification:order '.$item->order_id);
                                \Artisan::call('send_status_nottification:seller '.$item->order_id);
                            }else{
                                exec("php ".base_path()."/artisan send_status_nottification:order ".$item->order_id." > /dev/null 2>&1 & "); 
                                exec("php ".base_path()."/artisan send_status_nottification:seller ".$item->order_id." > /dev/null 2>&1 & ");  
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "invalid Verification code";
                    }
                    

                }else{
                    $message = "Sorry invalid request";
                }
            } else {
                $status = "0";
                $message = "No order found, or not your order";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function driver_deliver_order(REQUEST $request)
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

            $user_id = $this->validateAccesToken($request->access_token);
            $order = OrderModel::with(['products'])->where('order_id', $request->order_id)->where('driver_id','=',$user_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->status == config("global.order_status_dispatched") ){
                    if($order->order_otp == $request->otp){
                        DB::beginTransaction();
                        try{
                            
                            $item = OrderModel::find($order->order_id);
                            $item->status = config("global.order_status_delivered");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->delivery_date = gmdate('Y-m-d H:i:s');
                            $item->save();

                            /// show driver profile after complete order
                            $driver = User::find($item->driver_id);
                            $driver->hide_profile = 0;
                            $driver->save();
                            ///////////

                            $order_history =  new OrderStatusHistroy();
                            $order_history->order_id  = $item->order_id;
                            $order_history->order_status = $item->status;
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            
                            $allted_order = DriverAllotedOrders::where(['order_id'=>$item->order_id,'driver_id'=>$user_id])->get();
                            if($allted_order->count() > 0){
                                $allted_order = $allted_order->first();
                                $alloted_item = DriverAllotedOrders::find($allted_order->id);
                                $alloted_item->order_status = 4;
                                $alloted_item->updated_at=gmdate('Y-m-d H:i:s');
                                $alloted_item->save();
                            }
                            
                            DB::commit();
                            $status = "1";
                            
                            $message = "Order Delivered Successfully.";
                            if( config('global.server_mode') == 'local'){
                                \Artisan::call('send_status_nottification:order '.$item->order_id);
                                \Artisan::call('send_status_nottification:seller '.$item->order_id);
                            }else{
                                exec("php ".base_path()."/artisan send_status_nottification:order ".$item->order_id." > /dev/null 2>&1 & ");
                                
                                //exec("php ".base_path()."/artisan send_status_nottification:seller ".$item->order_id." > /dev/null 2>&1 & "); 
                                exec("php " . base_path() . "/artisan admin:commission " . $item->order_id . " > /dev/null 2>&1 & "); 
                                exec("php " . base_path() . "/artisan driver_commission:init " . $item->order_id . " > /dev/null 2>&1 & "); 
                            }
                            \Artisan::call('send_status_nottification:driver '.$item->order_id);
                           // exec("php ".base_path()."/artisan send_status_nottification:driver ".$item->order_id." > /dev/null 2>&1 & ");
                           
                           exec("php ".base_path()."/artisan create_charge:ecomerce ".$item->order_id." > /dev/null 2>&1 & ");  
                           
                           exec("php ".base_path()."/artisan distribut_casher_paymet:profit ".$item->order_id." > /dev/null 2>&1 & ");  
                           exec("php ".base_path()."/artisan invite_payment:distribute ".$item->order_id." ecomerce > /dev/null 2>&1 & ");

                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "invalid Verification code";
                    }
                    

                }else{
                    $message = config("global.order_status_dispatched")."Sorry invalid request".$order->status;
                }
            } else {
                $status = "0";
                $message = "No order found, or not your order";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function driver_mute_all_order(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            OrderModel::where('driver_id','=',$user_id)->update(['driver_viewed'=>1]);
            $status = "1";
            $message = "Muted";
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    
    public function driver_complete_order_request(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'order_id'     => 'required',
            'type'      =>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $check = DriverCloseOrderRequests::where(['driver_id'=>$user_id,'order_id'=>$request->order_id,'type'=>$request->type])->get();
            if($check->count() > 0){
                $message = "already request sent for this order";
            }else{
                $item = new DriverCloseOrderRequests();
                $item->order_id = $request->order_id;
                $item->type = $request->type;
                $item->driver_id = $user_id;
                $item->created_at = gmdate('Y-m-d H:i:s');
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();
                $status = "1";
                $message = "Request sent to admin please wait.";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
}
