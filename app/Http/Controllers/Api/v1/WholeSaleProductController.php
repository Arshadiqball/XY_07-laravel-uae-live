<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\WholeSaleProducts;
use App\Models\WholeSaleProductImages;
use App\Models\VendorModel;
use App\Models\User;
use App\Models\WholeSaleRequests;
use App\Models\SettingsModel;
use App\Models\WholeSaleRequestStatusDescription;
use App\Models\UserAdress;
use DB,Validator;

class WholeSaleProductController extends Controller
{
    //
    private function validateAccesToken($access_token)
    {

        $user = User::where(['user_access_token' => $access_token])->get();

        if ($user->count() == 0) {
            http_response_code(401);
            echo json_encode([
                'status' => "0",
                'message' => 'Invalid login',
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
                    'message' => 'Invalid login',
                    'oData' => [],
                    'errors' => (object) [],
                ]);
                exit;
                return response()->json([
                    'status' => "0",
                    'message' => 'Invalid login',
                    'oData' => [],
                    'errors' => (object) [],
                ], 401);
                exit;
            }
        }
    }
    function list(Request $request) {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'store_id'     => 'required'
        ]);

        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();
            
        }else{
        

            $access_token = $request->access_token;
            $limit = isset($request->limit) ? $request->limit : 10;
            $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

            $products = WholeSaleProducts::with('productImages')->where(['store_id'=>$request->store_id,'product_status'=>1])->orderBy('id','desc')->skip($offset)->limit($limit)->get();
            if($products->count() > 0){
                $status = "1";
                $message = "data fetched successfully";
                $o_data['list'] = $products;
                $o_data['currency_code'] =  config('global.default_currency_code');
            }else{
                $message = "no data to show";
            }
            $o_data['pagination'] = ['page'=>$request->page??1,'limit'=>$limit];
            
            $o_data = convert_all_elements_to_string($o_data);
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object)$o_data], 200);
    }
    function details(Request $request) {
        $status = "1";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'product_id'     => 'required'
        ]);

        if ($validator->fails()) {
            $message = "Validation error occured";
            $errors = $validator->messages();
            
        }else{
        

            $access_token = $request->access_token;
            $limit = isset($request->limit) ? $request->limit : 10;
            $offset = isset($request->page) ? ($request->page - 1) * $request->limit : 0;

            $products = WholeSaleProducts::with('productImages')->where(['id'=>$request->product_id])->orderBy('id','desc')->get();
            if($products->count() > 0){
                $products= $products->first();
                $status = "1";
                $message = "data fetched successfully";
                $o_data['data'] = $products;
                $o_data['currency_code'] =  config('global.default_currency_code');
            }else{
                $message = "no data to show";
            }
            
            
            $o_data = convert_all_elements_to_string($o_data);
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object)$o_data], 200);
    }

    public function place_wholesale_request(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'store_id' => 'required',
            'required_quantity' => 'required',
            'product_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id = $this->validateAccesToken($request->access_token);
            DB::beginTransaction();
            try{
                $remark = $request->remark;
                $required_quantity = $request->required_quantity;
                $product_id = $request->product_id;
                $store_id = $request->store_id;

                $product = WholeSaleProducts::find($product_id);
                
                if($product->min_quantity > $required_quantity){
                    $message = "Minimum quantity of ".$product->min_quantity." needed for the purchase";
                }else{

                    // $unit_price = $product->whole_sale_price;
                    // $total      = ($unit_price * $required_quantity);
                    // $settings = SettingsModel::first();
                    // $tax_percentage = 0;
                    // if (isset($settings->tax_percentage)) {
                    //     $tax_percentage = $settings->tax_percentage;
                    // }

                    // $tax   = ($total * $tax_percentage) / 100;
                    // $grand_total = $tax + $total;
                    
                    if($request->request_id > 0){
                        $service = WholeSaleRequests::find($request->request_id);
                    }else{
                        $service = new WholeSaleRequests();
                        $service->created_at = gmdate('Y-m-d H:i:s');
                        $service->store_id = $store_id;
                        $service->user_id = $user_id;
                        $service->invoice_id = config('global.order_prefix')."WHS-".$user_id . time();
                    }
                    $service->product_id = $request->product_id;
                    
                    $service->unit_price = 0;
                    $service->updated_at = gmdate('Y-m-d H:i:s');
                    $service->remark = $remark;
                    $service->request_status  =  config('global.wholesale_status_pending');
                    $service->total_amount    = 0;
                    $service->tax    = 0;
                    $service->grand_total    = 0;
                    $service->required_quantity = $required_quantity;
                    $service->save();

                    
                    DB::commit();
                    $status = "1";
                    $message = "Request Placed successfully";
                    if (config('global.server_mode') == 'local') {
                        \Artisan::call('wholesale_request:seller ' . $service->id);
                        \Artisan::call('wholesale_request:user ' . $service->id);
                    } else { 
                        exec("php " . base_path() . "/artisan wholesale_request:seller " . $service->id . " > /dev/null 2>&1 & ");
                        exec("php " . base_path() . "/artisan wholesale_request:user " . $service->id . " > /dev/null 2>&1 & ");
                    }
                    $item = WholeSaleRequests::with(['store'=>function($q){
                        $q->select('id','name','email','user_image','user_device_token','firebase_user_key');
                    }])->where(['id'=>$service->id])->get()->first()->toArray();
                    $o_data = convert_all_elements_to_string($item);
                }
            }catch (\Exception $e) {
                DB::rollback();
                $message = "Transaction Faild: ".$e->getMessage();
            }
        }
        return response()->json(['status' => $status, 'error' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function my_wholesale_requests(REQUEST $request)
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
            $order_list = WholeSaleRequests::with(['store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone']);
            },'product'])->where('user_id', $user_id)->orderBy('id', 'desc')->skip($offset)->take($limit)->get();
            
            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = wholesale_status($val->request_status);
                if($request->timezone){
                    $order_list[$key]->booking_date = api_date_in_timezone($val->created_at,'Y-m-d H:i:s',$request->timezone);
                }else{
                    $order_list[$key]->booking_date = $val->created_at;
                }
                
                
            }
            
            $o_data['list'] = convert_all_elements_to_string($order_list);
            $o_data['currency_code'] = config('global.default_currency_code');
            $o_data['pagination']['limit'] =(string)$limit;
            $o_data['pagination']['page'] =(string)$page;
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function my_wholesale_request_details(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'request_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = WholeSaleRequests::with(['store'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone']);
            },'product'])->where('user_id', $user_id)->where(['id'=>$request->request_id])->orderBy('id', 'desc')->first();

            if ($order) {
                //$order->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($order->created_at))) . $order->order_id;
                $order->status_text = wholesale_status($order->request_status);
                
                if($request->timezone){
                    $order->booking_date = api_date_in_timezone($order->created_at,'Y-m-d H:i:s',$request->timezone);
                    
                }
                $order->currency_code = config('global.default_currency_code');
                $order->payment_text = "";
                if($order->payment_method == 1){
                    $order->payment_text = "CARD";
                }else if($order->payment_method == 2){
                    $order->payment_text = "CASH";
                }
                $status = "1";
            }else{
                $message = "Invalid Request";
            }
            $o_data = convert_all_elements_to_string($order->toArray());
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function store_wholesale_requests(REQUEST $request)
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
            $order_list = WholeSaleRequests::with(['user'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone']);
            },'product'])->where('store_id', $user_id)->orderBy('id', 'desc')->skip($offset)->take($limit)->get();
            
            foreach ($order_list as $key => $val) {
                //$order_list[$key]->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $order_list[$key]->status_text = wholesale_store_status($val->request_status);
                if($request->timezone){
                    $order_list[$key]->booking_date = api_date_in_timezone($val->created_at,'Y-m-d H:i:s',$request->timezone);
                }else{
                    $order_list[$key]->booking_date = $val->created_at;
                }
                
                
            }
            
            $o_data['list'] = convert_all_elements_to_string($order_list);
            $o_data['currency_code'] = config('global.default_currency_code');
            $o_data['pagination']['limit'] =(string)$limit;
            $o_data['pagination']['page'] =(string)$page;
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function store_wholesale_request_details(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'request_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = WholeSaleRequests::with(['user'=>function($q){
                $q->select(['id','name','user_image','dial_code','phone']);
            },'product'])->where('store_id', $user_id)->where(['id'=>$request->request_id])->orderBy('id', 'desc')->first();

            if ($order) {
                //$order->invoice_id = config('global.sale_order_prefix') . date(date('Ymd', strtotime($order->created_at))) . $order->order_id;
                $order->status_text = wholesale_store_status($order->request_status);
                
                if($request->timezone){
                    $order->booking_date = api_date_in_timezone($order->created_at,'Y-m-d H:i:s',$request->timezone);
                    
                }
                $order->currency_code = config('global.default_currency_code');
                $order->payment_text = "";
                if($order->payment_method == 1){
                    $order->payment_text = "CARD";
                }else if($order->payment_method == 2){
                    $order->payment_text = "CASH";
                }
                $status = "1";
            }else{
                $message = "Invalid Request";
            }
            $o_data = convert_all_elements_to_string($order->toArray());
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function accept_wholesale_request(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'request_id' => 'required',
            'amount'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = WholeSaleRequests::where('id', $request->request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->request_status == config('global.wholesale_status_pending')){
                        DB::beginTransaction();
                        try{
                            $settings = SettingsModel::first();
                            $tax_percentage = 0;
                            if (isset($settings->tax_percentage)) {
                                $tax_percentage = $settings->tax_percentage;
                            }
                            $item = WholeSaleRequests::find($order->id);
                            $item->request_status = config("global.wholesale_quote_added");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->unit_price = $request->amount;
                            $total = $request->amount * $item->required_quantity;
                            $tax   = ($total * $tax_percentage) / 100;
                            $item->tax = $tax;
                            $item->total_amount = $total;
                            $item->grand_total = $tax + $total;
                            $item->save();

                            $order_history =  new WholeSaleRequestStatusDescription();
                            $order_history->request_id  = $item->id;
                            $order_history->status = $item->request_status;
                            $order_history->description = wholesale_status($item->request_status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Quote Submited Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('wholesale_request:seller ' . $request->request_id);
                                \Artisan::call('wholesale_request:user ' . $request->request_id);
                            } else { 
                                exec("php " . base_path() . "/artisan wholesale_request:seller " . $request->request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan wholesale_request:user " . $request->request_id . " > /dev/null 2>&1 & ");
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "Request Already Accepted";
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
    public function reject_wholesale_request(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'request_id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = WholeSaleRequests::where('id', $request->request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->request_status == config('global.wholesale_status_pending')){
                        DB::beginTransaction();
                        try{
                            
                            $item = WholeSaleRequests::find($order->id);
                            $item->request_status = config("global.wholesale_status_rejected");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new WholeSaleRequestStatusDescription();
                            $order_history->request_id  = $item->id;
                            $order_history->status = $item->request_status;
                            $order_history->description = wholesale_status($item->request_status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Request Rejected Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('wholesale_request:seller ' . $request->request_id);
                                \Artisan::call('wholesale_request:user ' . $request->request_id);
                            } else { 
                                exec("php " . base_path() . "/artisan wholesale_request:seller " . $request->request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan wholesale_request:user " . $request->request_id . " > /dev/null 2>&1 & ");
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant reject this request now";
                    }

                }else{
                    $message = "Sorry its not your request";
                }
            } else {
                $status = "0";
                $message = "No request found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function accept_wholesale_quote(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'request_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = WholeSaleRequests::where('id', $request->request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->user_id == $user_id ){
                    if($order->request_status == config('global.wholesale_quote_added')){
                        DB::beginTransaction();
                        try{
                            
                            $item = WholeSaleRequests::find($order->id);
                            $item->request_status = config("global.wholesale_quote_accepted");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            
                            $item->save();

                            $order_history =  new WholeSaleRequestStatusDescription();
                            $order_history->request_id  = $item->id;
                            $order_history->status = $item->request_status;
                            $order_history->description = wholesale_status($item->request_status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Quote Accepted Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('wholesale_request:seller ' . $request->request_id);
                                \Artisan::call('wholesale_request:user ' . $request->request_id);
                            } else { 
                                exec("php " . base_path() . "/artisan wholesale_request:seller " . $request->request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan wholesale_request:user " . $request->request_id . " > /dev/null 2>&1 & ");
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant perform this action";
                    }

                }else{
                    $message = "Sorry its not your request";
                }
            } else {
                $status = "0";
                $message = "No request found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function reject_wholesale_quote(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'request_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = WholeSaleRequests::where('id', $request->request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->user_id == $user_id ){
                    if($order->request_status == config('global.wholesale_quote_added')){
                        DB::beginTransaction();
                        try{
                            
                            $item = WholeSaleRequests::find($order->id);
                            $item->request_status = config("global.wholesale_quote_rejected");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            
                            $item->save();

                            $order_history =  new WholeSaleRequestStatusDescription();
                            $order_history->request_id  = $item->id;
                            $order_history->status = $item->request_status;
                            $order_history->description = wholesale_status($item->request_status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Quote Rejected Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('wholesale_request:seller ' . $request->request_id);
                                \Artisan::call('wholesale_request:user ' . $request->request_id);
                            } else { 
                                exec("php " . base_path() . "/artisan wholesale_request:seller " . $request->request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan wholesale_request:user " . $request->request_id . " > /dev/null 2>&1 & ");
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant perform this action";
                    }

                }else{
                    $message = "Sorry its not your request";
                }
            } else {
                $status = "0";
                $message = "No request found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function init_wholesale_strip_payment(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $user_id = $this->validateAccesToken($request->access_token);
        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'request_id' => 'required',
            'address_id'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $order = WholeSaleRequests::where(['id'=>$request->request_id])->get();
            
            if($order->count() > 0){
                $order = $order->first();
                $amount_to_pay = $order->grand_total;
                $response = array();
                $user=User::find($user_id);
                // $data['client_reference_id'] = $order->invoice_id;
                // $data['product'] = "Live Market";
                // $data['description'] = "Product Purchase";
                // $data['quantity'] = 1;
                // $data['image'] = asset('/web_assets/images/logo-talents.png');
                // $data['success_url'] = url('/') . '/payment_response/?sessio_id={CHECKOUT_SESSION_ID}&token=' . $order->invoice_id;
                // $data['cancel_url'] = url('/') . '/payment_cancel?sessio_id={CHECKOUT_SESSION_ID}&token={$order->invoice_id}';
                // $data['amount'] = $order->grand_total * 100;
                // $data['email'] = $user->email ?? 'livemarketuser@gmail.com';

                // $stripe = new \Stripe\StripeClient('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');

                // $result = $stripe->accounts->create([
                //     'type' => 'standard',
                //     'country' => 'AE',
                //     'email' => $user->email,
                //     'capabilities' => [
                //       'card_payments' => ['requested' => true],
                //       'transfers' => ['requested' => true],
                //     ],
                //   ]);
                //   printr($result);
                //   exit;
                // $new_account_id= 'livemarket_test_'.$user_id.time();

                // $result = $stripe->accountLinks->create([
                // 'account' => $new_account_id,
                // 'refresh_url' => 'https://a2itworld.com/livemarket/reauth',
                // 'return_url' => 'https://a2itworld.com/livemarket/return',
                // 'type' => 'account_onboarding',
                // ]);
                // printr($result);
                $address = UserAdress::get_address_details($request->address_id);
        
                \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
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
        
                $data['session_id'] = $checkout_session->id;
                $ref = $checkout_session->id;
                
        
                $payment_ref = $checkout_session->client_secret;

                
                $status = "1";
                $message = "Reference generated";
                $o_data['ref_id'] = $payment_ref;
                //$o_data['invoice_id'] = $request->invoice_id;
                
            }else{
                $message = "invalid request";
            }
            //PaymentReport

        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => (object) $errors, 'oData' => (object) $o_data]);
    }

    public function complete_wholesale_payment(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'request_id' => 'required',
            'payment_method'  => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = WholeSaleRequests::where('id', $request->request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->user_id == $user_id ){
                    if($order->request_status == config('global.wholesale_quote_accepted')){
                        DB::beginTransaction();
                        try{
                            $user_data = User::find($user_id);
                            $proceed_next = TRUE;
                            if($request->payment_method == PAYMENT_TYPE_WALLET){
                                if($order->total_amount > $user_data->wallet_amount){
                                    $proceed_next = FALSE;
                                    $message = "You dont have enough amount in your wallet for direct purchase";
                                }
                            }
                            if($proceed_next == TRUE){    
                                
                                $item = WholeSaleRequests::find($order->id);
                                $item->request_status = config("global.wholesale_payment_completed");
                                
                                $item->payment_method = $request->payment_method;
                                //$item->address=$request->address_id;
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();

                                $order_history =  new WholeSaleRequestStatusDescription();
                                $order_history->request_id  = $item->id;
                                $order_history->status = $item->request_status;
                                $order_history->description = wholesale_status($item->request_status);
                                $order_history->created_at = gmdate('Y-m-d H:i:s');
                                $order_history->updated_at = gmdate('Y-m-d H:i:s');
                                $order_history->save();

                                if($request->payment_method == PAYMENT_TYPE_WALLET){
                                    $user = User::find($user_id);
                                    $user->wallet_amount = $user->wallet_amount - $order->total_amount;
                                    if ($user->save()) {
                                        $data = [
                                            'user_id' => $user_id,
                                            'wallet_amount' => $order->total_amount,
                                            'pay_type' => 'debited',
                                            'pay_method' => PAYMENT_TYPE_WALLET,
                                            'description' => 'Wholesale Payment Via Wallet for invoice #'.$item->invoice_id,
                                        ];
                                        wallet_history($data);
                                    }
                                }
                                DB::commit();
                                $status = "1";
                                $message = "Payment Completed Successfully";
                                if (config('global.server_mode') == 'local') {
                                    \Artisan::call('wholesale_request:seller ' . $request->request_id);
                                    \Artisan::call('wholesale_request:user ' . $request->request_id);
                                } else { 
                                    exec("php " . base_path() . "/artisan wholesale_request:seller " . $request->request_id . " > /dev/null 2>&1 & ");
                                    exec("php " . base_path() . "/artisan wholesale_request:user " . $request->request_id . " > /dev/null 2>&1 & ");
                                }
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant change status of  this request now";
                    }

                }else{
                    $message = "Sorry its not your request";
                }
            } else {
                $status = "0";
                $message = "No request found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function wholesale_ready_for_delivery(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'request_id' => 'required',
            
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = WholeSaleRequests::where('id', $request->request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->request_status == config('global.wholesale_payment_completed')){
                        DB::beginTransaction();
                        try{
                            
                            $item = WholeSaleRequests::find($order->id);
                            $item->request_status = config("global.wholesale_on_the_way");
                            
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new WholeSaleRequestStatusDescription();
                            $order_history->request_id  = $item->id;
                            $order_history->status = $item->request_status;
                            $order_history->description = wholesale_status($item->request_status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Order Ready for delivery";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('wholesale_request:seller ' . $request->request_id);
                                \Artisan::call('wholesale_request:user ' . $request->request_id);
                            } else { 
                                exec("php " . base_path() . "/artisan wholesale_request:seller " . $request->request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan wholesale_request:user " . $request->request_id . " > /dev/null 2>&1 & ");
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant change status of  this request now";
                    }

                }else{
                    $message = "Sorry its not your request";
                }
            } else {
                $status = "0";
                $message = "No request found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function wholesale_order_delivered(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'request_id' => 'required',
            
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = WholeSaleRequests::where('id', $request->request_id)->get();

            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->store_id == $user_id ){
                    if($order->request_status == config('global.wholesale_on_the_way')){
                        DB::beginTransaction();
                        try{
                            
                            $item = WholeSaleRequests::find($order->id);
                            $item->request_status = config("global.wholesale_completed");
                            
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new WholeSaleRequestStatusDescription();
                            $order_history->request_id  = $item->id;
                            $order_history->status = $item->request_status;
                            $order_history->description = wholesale_status($item->request_status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Order Completed";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('wholesale_request:seller ' . $request->request_id);
                                \Artisan::call('wholesale_request:user ' . $request->request_id);
                            } else { 
                                exec("php " . base_path() . "/artisan wholesale_request:seller " . $request->request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan wholesale_request:user " . $request->request_id . " > /dev/null 2>&1 & ");
                            }
                        }catch(\Exception $e){
                            DB::rollback();
                            $message = "Transaction Faild: ".$e->getMessage();
                        }
                    }else{
                        $message = "You cant change status of  this request now";
                    }

                }else{
                    $message = "Sorry its not your request";
                }
            } else {
                $status = "0";
                $message = "No request found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function rate_request(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'access_token' => 'required',
            'request_id' => 'required',
            'rating' => 'required',
            'review'=>'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = $this->validateAccesToken($request->access_token);
            $order = WholeSaleRequests::where('id', $request->request_id)->get();
            
            if ( $order->count() > 0 ) {
                $order = $order->first();
                if( $order->user_id == $user_id ){
                        $rating = $request->rating;
                        $review = $request->review;

                        $item = WholeSaleRequests::find($request->request_id);
                        $item->rating = $rating;
                        $item->review = $review;
                        $item->updated_at = gmdate('Y-m-d H:i:s');
                        $item->save();

                        //find avg
                        $avg_select = WholeSaleRequests::where(['store_id'=>$item->store_id])->where('review','!=','')->avg('rating');
                        $count_select = WholeSaleRequests::where(['store_id'=>$item->store_id])->where('review','!=','')->count('id');
                        $vendor = User::find($item->store_id);
                        $vendor->rating = $avg_select;
                        $vendor->rated_users = $count_select;
                        $vendor->save();
                        $status =  "1";
                        $message = "You have successfully rated this order";
                    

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
}
