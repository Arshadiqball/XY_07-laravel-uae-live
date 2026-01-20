<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OTabWebhooks;
use App\Models\OrderModel;
use App\Models\OrderProductsModel;
use App\Models\CouponHistory;
use App\Models\User;
use App\Models\Cart;
use App\Models\UserDeligateServices;
use App\Models\TempServiceRequest;
use App\Models\ServiceRequest;
use App\Models\TempServiceRequestImage;
use App\Models\ServiceRequestImage;
use App\Models\TempUserTableBooking;
use App\Models\UserTableBookings;
use App\Models\TempReservationBooking;
use App\Models\ReservationBooking;
use App\Models\TempReservationBookingTimeSlot;
use App\Models\GroundBookingCart;
use App\Models\TempReservationBookingHotelDetails;
use App\Models\ReservationBookingHotelDetail;
use App\Models\RoomBookingCart;
use App\Models\ReservationProduct;
use App\Models\ChaletBookingCart;
use App\Models\GymSubscription;
use App\Models\TempGymSubscription;
use App\Models\TempOrderModel;
use App\Models\TempOrderProductsModel;
use App\Models\TempFoodOrderComboItems;
use App\Models\FoodOrderComboItems;
use App\Models\CartFood;
use DB;
use Kreait\Firebase\Contract\Database;
class ProcessOTABWebhook extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'process_otab_webhook:init {id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(Database $database)
    {
        parent::__construct();
         $this->database = $database;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $id = $this->argument("id");
        $data = OTabWebhooks::find($id);
        if($data){
            if($data->response_status == 0){
                if($data->type == "ecomerce"){
                    $hookData = json_decode($data->response);
                    if($hookData->status == "AUTHORIZED"){
                        $invoice_id = $hookData->reference->order;
                        $transaction_ref = $hookData->id??'';
                        //check alreadyinserted to order tabel
                        $check = OrderModel::where(['o_tab_auth_id'=>$transaction_ref])->get()->count();
                        if($check > 0){
                            echo "already inserted to order table"; exit;
                        }else{
                            echo $order_id = $this->ecomerce_payment_success($invoice_id,$transaction_ref,$hookData);
                            if($order_id > 0){
                                $item = OTabWebhooks::find($id);
                                $item->response_status = 1;
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();
                                echo "processed ";
                            }
                        }
                    }
                }else if($data->type == "food"){
                    $hookData = json_decode($data->response);
                    if($hookData->status == "AUTHORIZED"){
                        $invoice_id = $hookData->reference->order;
                        $transaction_ref = $hookData->id??'';
                        //check alreadyinserted to order tabel
                        $check = OrderModel::where(['o_tab_auth_id'=>$transaction_ref])->get()->count();
                        if($check > 0){
                            echo "already inserted to order table"; exit;
                        }else{
                            echo $order_id = $this->food_payment_success($transaction_ref);
                            if($order_id > 0){
                                $item = OTabWebhooks::find($id);
                                $item->response_status = 1;
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();
                                echo "processed ";
                            }
                        }
                    }
                }else if($data->type == "deligate"){
                    $hookData = json_decode($data->response);
                    if($hookData->status == "AUTHORIZED"){
                        echo $invoice_id = $hookData->reference->transaction;
                        $transaction_ref = $hookData->id??'';
                        
                            $order_id = $this->deligate_order_success($invoice_id);
                            if($order_id > 0){
                                $item = OTabWebhooks::find($id);
                                $item->response_status = 1;
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();
                                echo "processed ";
                            }
                    }
                    
                }else if($data->type == "service"){
                    $hookData = json_decode($data->response);
                    if($hookData->status == "AUTHORIZED"){
                        $invoice_id = $hookData->reference->transaction;
                        $transaction_ref = $hookData->id??'';
                        
                            $order_id = $this->service_order_success($transaction_ref);
                            if($order_id > 0){
                                $item = OTabWebhooks::find($id);
                                $item->response_status = 1;
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();
                                echo "processed ";
                            }
                    }
                    
                }
                else if($data->type == "table"){
                    $hookData = json_decode($data->response);
                    if($hookData->status == "AUTHORIZED"){
                        $invoice_id = $hookData->reference->transaction;
                        $transaction_ref = $hookData->id??'';
                        
                            $order_id = $this->table_order_success($transaction_ref);
                            if($order_id > 0){
                                $item = OTabWebhooks::find($id);
                                $item->response_status = 1;
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();
                                echo "processed ";
                            }
                    }
                    
                }
                else if($data->type == "playground"){
                    $hookData = json_decode($data->response);
                    if($hookData->status == "AUTHORIZED"){
                        $invoice_id = $hookData->reference->transaction;
                        $transaction_ref = $hookData->id??'';
                        
                            $order_id = $this->playground_order_success($transaction_ref);
                            if($order_id > 0){
                                $item = OTabWebhooks::find($id);
                                $item->response_status = 1;
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();
                                echo "processed ";
                            }
                    }
                    
                }
                else if($data->type == "hotel"){
                    $hookData = json_decode($data->response);
                    if($hookData->status == "AUTHORIZED"){
                        $invoice_id = $hookData->reference->transaction;
                        $transaction_ref = $hookData->id??'';
                        
                            $order_id = $this->hotel_order_success($transaction_ref);
                            if($order_id > 0){
                                $item = OTabWebhooks::find($id);
                                $item->response_status = 1;
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();
                                echo "processed ";
                            }
                    }
                    
                }
                else if($data->type == "chalet"){
                    $hookData = json_decode($data->response);
                    if($hookData->status == "AUTHORIZED"){
                        $invoice_id = $hookData->reference->transaction;
                        $transaction_ref = $hookData->id??'';
                        
                            $order_id = $this->chalet_order_success($transaction_ref);
                            if($order_id > 0){
                                $item = OTabWebhooks::find($id);
                                $item->response_status = 1;
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();
                                echo "processed ";
                            }
                    }
                    
                }
                else if($data->type == "gym"){
                    $hookData = json_decode($data->response);
                    if($hookData->status == "AUTHORIZED"){
                        $invoice_id = $hookData->reference->transaction;
                        $transaction_ref = $hookData->id??'';
                        
                            $order_id = $this->gym_order_success($transaction_ref);
                            if($order_id > 0){
                                $item = OTabWebhooks::find($id);
                                $item->response_status = 1;
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();
                                echo "processed ";
                            }
                    }
                    
                }
            }
        }
        return 0;
    }
    
    
    private function ecomerce_payment_success($invoice_id,$transaction_ref='',$response_data='')
    {
        sleep(30);
        
        //cehck already processd
         $ch= OrderModel::where(['o_tab_auth_id'=>$transaction_ref])->get()->count();
         if($ch > 0){
             echo "already proceesd"; exit;
         }
        DB::beginTransaction();
        try {
            $order_id=0;
            $data = \App\Models\TempOrderModel::where(['temp_id' => $invoice_id])->first();
            //printr($data->toArray());
            if ($data) {
                
                $store_id = $data->store_id??0;
                $casher_user_id=0;
                if($store_id){
                    $casher = User::where(['parent_user_id'=>$store_id,'is_default_cashier'=>1])->get();
                    if($casher->count() > 0){
                        $casher_user_id = $casher->first()->id;
                    }
                }

                $order = new OrderModel();
                $order->invoice_id = $invoice_id;
                $order->user_id = $data->user_id;
                $order->address_id = $data->address_id;
                $order->total = $data->total;
                $order->vat = $data->vat;
                $order->discount = $data->discount;
                $order->grand_total = $data->grand_total;
                $order->payment_mode = $data->payment_mode;
                $order->status = config('global.order_status_pending');
                $order->booking_date = gmdate('Y-m-d H:i:s');
                $order->request_deligate = $data->request_deligate??'';
                $order->admin_commission = $data->admin_commission;
                $order->vendor_commission = $data->vendor_commission;
                $order->shipping_charge = $data->shipping_charge;
                $order->created_at = gmdate('Y-m-d H:i:s');
                $order->user_id = $data->user_id;
                $order->coupon_code = $data->coupon_code;
                $order->coupon_id = $data->coupon_id;
                $order->store_id  = $data->store_id;
                $order->tip_amount = $data->tip_amount??0;
                $order->transaction_ref = $transaction_ref;
                $order->payment_response_data = json_encode($response_data);
                $order->o_tab_auth_id = $data->o_tab_auth_id;
                $order->casher_user_id = $casher_user_id;

                $order->save();
                // dd('q');
                $order_id = $order->order_id;

                if ($data->coupon_code) {
                    $chist = new CouponHistory();
                    $chist->order_id = $order_id;
                    $chist->coupon_id = $data->coupon_id;
                    $chist->user_id = $data->user_id;
                    $chist->coupon_code = $data->coupon_code;
                    $chist->discount = $data->discount;
                    $chist->save();
                }

                // dd($order_id);
                $order_prds_data = \App\Models\TempOrderProductsModel::where('order_id', $data->id)->get();
                $total_qty = 0;
                $total_items_qty = 0;
                $influnecers = [];
                foreach ($order_prds_data as $key=>$val) {
                    $total_qty += 1;
                    $total_items_qty += $val->quantity;
                    $order_prds = new OrderProductsModel();
                    $order_prds->order_id = $order_id;
                    $order_prds->product_id = $val->product_id;
                    $order_prds->product_attribute_id = $val->product_attribute_id;
                    $order_prds->product_type = $val->product_type;
                    $order_prds->quantity = $val->quantity;
                    $order_prds->price = $val->price;
                    $order_prds->discount = $val->discount;
                    $order_prds->total = $val->total;
                    $order_prds->vendor_id = $val->vendor_id;
                    $order_prds->order_status = config('global.order_status_pending');;
                    $order_prds->admin_commission = $val->admin_commission;
                    $order_prds->vendor_commission = $val->vendor_commission;
                    $order_prds->shipping_charge = $val->shipping_charge;
                    $order_prds->influencer_id = $val->influencer_id;
                    $order_prds->influencer_qty = $val->influencer_qty;
                    if($val->influencer_id){
                        $influnecers[$key]['inf_id']=$val->influencer_id;
                        $influnecers[$key]['product_id']=$val->product_id;
                        $influnecers[$key]['product_attribute_id']=$val->product_attribute_id;
                    }
                    $order_prds->save();
                }
                $order->total_qty = $total_qty;
                $order->total_items_qty = $total_items_qty;
                $order->save();

                \App\Models\TempOrderModel::where(['temp_id' => $invoice_id])->delete();
                \App\Models\TempOrderProductsModel::where(['id' => $data->id])->delete();

                $payObj = \App\Models\PaymentReport::where('transaction_id', $invoice_id)->get()->first();
                $payObj->payment_status = 'I';
                $payObj->save();
                $users = User::find($payObj->user_id);
                $wallet_amount_used = $payObj->wallet_amount_used;
                if ($wallet_amount_used > 0) {
                    $users = User::find($payObj->user_id);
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
                Cart::where(['user_id' => $users->id])->delete();
                Cart::where(['user_id' => $users->id])->delete();

                $title = 'Order Placed Successfully';
                $description = 'Your order has been placed successfully';
                $notification_id = time();
                $ntype = 'order_placed';
                if (!empty($users->firebase_user_key)) {
                    $notification_data["Nottifications/" . $users->firebase_user_key . "/" . $notification_id] = [
                        "title" => $title,
                        "description" => $description,
                        "notificationType" => $ntype,
                        'createdDate'     => gmdate("d-m-Y H:i:s", $notification_id),
                        "orderId" => (string) $order_id,
                        "url" => "",
                        "imageURL" => '',
                        "read" => "0",
                        "seen" => "0",
                    ];
                    $this->database->getReference()->update($notification_data);
                }
                
                if (!empty($users->user_device_token)) {
                    $r=send_single_notification($users->user_device_token, [
                        "title" => $title,
                        "body" => $description,
                        "icon" => 'myicon',
                        "sound" => 'default',
                        "click_action" => "EcomNotification"],
                        ["type" => $ntype,
                            "notificationID" => $notification_id,
                            "orderId" => (string) $order_id,
                            "imageURL" => "",
                        ]);
                    printr($r);
                }

                

                $name = $users->name ?? $users->first_name . ' ' . $users->last_name;
                exec("php " . base_path() . "/artisan send:send_order_email --uri=" . urlencode($users->email) . " --uri2=" . $order_id . " --uri3=" . urlencode($name) . " --uri4=" . $users->id . " > /dev/null 2>&1 & ");
                if( config('global.server_mode') == 'local'){
                    
                    \Artisan::call('send_status_nottification:seller '.$order_id);
                    \Artisan::call('update_stock:product '.$order_id);
                }else{
                    exec("php ".base_path()."/artisan send_status_nottification:seller ".$order_id." > /dev/null 2>&1 & "); 
                    exec("php ".base_path()."/artisan update_stock:product ".$order_id." > /dev/null 2>&1 & "); 
                }
            }
            DB::commit();
            return $order_id;
        } catch (\Exception $e) {
            DB::rollback();
            printr($e->getMessage());
            return 0;
        }
    }
    private function deligate_order_success($invoice_id){
        sleep(30);
        $order = UserDeligateServices::where(['service_invoice_id'=>$invoice_id])->get();
        if($order->count() > 0){
            $order = $order->first();
            if($order->service_status == config('global.deligate_status_waiting_for_payment')){
                $proceed_next = TRUE;
                
                if($proceed_next == TRUE){
                    $item = UserDeligateServices::find($order->id);
                    $item->payment_method = PAYMENT_TYPE_CARD;
                    $item->service_status  = config('global.deligate_status_payment_completed');
                    $order->updated_at = gmdate('Y-m-d H:i:s');
                    $item->save();

                  if( config('global.server_mode') == 'local'){
                    \Artisan::call('send_deligate_request_notification:user '.$order->id);
                    \Artisan::call('send_deligate_request_notification:driver '.$order->id);
                  }else{
                    exec("php ".base_path()."/artisan send_deligate_request_notification:user ".$order->id." > /dev/null 2>&1 & ");
                    exec("php ".base_path()."/artisan send_deligate_request_notification:driver ".$order->id." > /dev/null 2>&1 & ");
                    
                  }
                  return "1";
                }
            }else{
                $message = "Status already changed";
                return "0";
            }
        }else{
            $message = "invalid request";
            return "0";
        }
    }
     private function food_payment_success($auth_id=''){
         sleep(30);
         //cehck already processd
         $ch= OrderModel::where(['o_tab_auth_id'=>$auth_id])->get()->count();
         if($ch > 0){
             echo "already proceesd"; exit;
         }
         $order_id = 0;
        $orderData = TempOrderModel::where(['o_tab_auth_id'=>$auth_id])->get();
        if($orderData->count() == 0){
            echo 'order not found in temp'; exit;
        }
        $orderData = $orderData->first();
         DB::beginTransaction();
    
            try {
                
                
    
                $order = new OrderModel();
                $order->user_id = $user_id =$orderData->user_id;
                $order->address_id = $orderData->address_id;
                $order->total = $orderData->total;
                $order->vat = $orderData->vat;
                $order->discount = $orderData->discount;
                $order->grand_total = $orderData->grand_total;
                $order->payment_mode = $orderData->payment_mode;
                $order->invoice_id = $orderData->invoice_id;
                $order->request_deligate = $orderData->request_deligate ?? '';
                $order->coupon_code = $orderData->coupon_code ?? null;
                $order->coupon_id = $orderData->coupon_id;
                $order->shipping_charge = $orderData->shipping_charge;
                $order->store_id =$orderData->store_id;
                $order->status = config('global.order_status.pending') ?? 0;
                $order->type = OrderModel::FoodOrderCode;
                $order->transaction_ref = $auth_id;
                $order->tip_amount = $orderData->tip_amount??0;
                $order->casher_user_id = $orderData->casher_user_id;
                $order->created_at = gmdate('Y-m-d H:i:s');
                //$order->scheduled_date = ($request->scheduled_date != '')?get_date_in_timezone($request->scheduled_date,'Y-m-d H:i:s','Asia/Dubai',$request->timezone??'Asia/Dubai'):'';
                //$order->scheduled_date = ($request->scheduled_date != '')?date('Y-m-d H:i:s',strtotime($request->scheduled_date)):'';
                if($vendor_data->user_type_id == 3){
                    if($request->scheduled_date){
                        $order->scheduled_date = $orderData->scheduled_date;
                        
                        $order->scheduled_date_text = $orderData->scheduled_date_text;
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
                $cartItems = TempOrderProductsModel::where(['order_id'=>$orderData->id])->get();
                $order->o_tab_auth_id = $auth_id;
                $order->save();
                
                foreach ($cartItems as $item) {
    
                    $order_prds = new OrderProductsModel();
    
                    $order_prds->order_id = $order_id;
                    $order_prds->product_id = $item->product_id;
                    // $order_prds->promotion = $item->product->promotion;
                    $order_prds->quantity = $item->quantity;
                    $order_prds->price = $item->price;
                    $order_prds->discount = isset($item->discount) ? $item->discount : 0;
                    $order_prds->total = $item->total;
                    $order_prds->vendor_id = $item->vendor_id;
                    $order_prds->save();
                    
                    $cart_combos = TempFoodOrderComboItems::where(['order_id'=>$order_id])->get();
                    if(!empty($cart_combos)){
                        foreach($cart_combos as $combo){
                            $order_combo  = new FoodOrderComboItems();
                            $order_combo->order_id = $order_id;
                            $order_combo->order_product_id = $combo->order_product_id;
                            $order_combo->user_id  = $combo->user_id;
                            $order_combo->food_product_combo_id = $combo->food_product_combo_id;
                            $order_combo->food_product_item_id = $combo->food_product_item_id;
                            $order_combo->food_product_id = $combo->combo_item->food_product_id;
                            $order_combo->combo_quantity = $combo->combo_quantity;
                            $order_combo->combo_unit_price = $combo->combo_unit_price;
                            $order_combo->combo_total_price = $combo->combo_total_price;
                            $order_combo->created_at = gmdate('Y-m-d H:i:s');
                            $order_combo->updated_at = gmdate('Y-m-d H:i:s');
                            $order_combo->save();
                        }
                    }
                }
    
                $order->total_qty = $order->products()->count();
                $order->total_items_qty = $order->products()->sum('quantity');
                $order->save();
    
                
    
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
          
     }
     
     public function service_order_success($auth_id=''){
         sleep(30);
         //cehck already processd
         $ch= ServiceRequest::where(['o_tab_auth_id'=>$auth_id])->get()->count();
         if($ch > 0){
             echo "already proceesd"; exit;
         }
         $order_id = 0;
         $booking_data = TempServiceRequest::where(['o_tab_auth_id'=>$auth_id])->get();
            if($booking_data->count() == 0){
                $message = "invalid temp order id passed";
            }else{
                $booking_data=$booking_data->first();
                DB::beginTransaction();
                try{
                    
                    
                    
                    
                    
                    
                        $service = new ServiceRequest();
                        $service->created_at = gmdate('Y-m-d H:i:s');
                        $service->store_id = $booking_data->store_id;
                        $service->user_id = $booking_data->user_id;
                        
                        $service->service_invoice_id = $booking_data->service_invoice_id;
                    
                    $service->amount  = $booking_data->amount;
                    $service->tax     = $booking_data->tax;
                    $service->total_amount  = $booking_data->total_amount;
                    $service->latitude = $booking_data->latitude;
                    $service->longitude = $booking_data->longitude;
                    $service->location_name = $booking_data->location_name;
                    $service->updated_at = gmdate('Y-m-d H:i:s');
                    $service->description = $booking_data->description;
                    $service->status  =  $booking_data->status;
                    $service->service_date = $booking_data->service_date;
                    $service->service_time = $booking_data->service_time;
                    $service->payment_method = $booking_data->payment_method;
                    $service->transaction_ref = $auth_id;
                    $service->store_amount    = $booking_data->store_amount;
                    $service->admin_amount = $booking_data->admin_amount;
                    $service->voice_message = $booking_data->voice_message;
                    $service->otp = generate_otp(3);
                    $service->o_tab_auth_id = $booking_data->o_tab_auth_id;
                    $service->save();
                    $service_files = TempServiceRequestImage::where(['service_request_id'=>$booking_data->id])->get();
                    foreach($service_files as $file){
                        $image = new ServiceRequestImage();
                        $image->service_request_id = $service->id;
                        $image->image = $file->image;
                        $image->created_at = gmdate('Y-m-d H:i:s');
                        $image->updated_at = gmdate('Y-m-d H:i:s');
                        $image->save();
                    }
                    
                    DB::commit();
                    $status = "1";
                    $message = "Request Placed successfully";
                    if (config('global.server_mode') == 'local') {
                        \Artisan::call('service_request:seller ' . $service->id);
                        \Artisan::call('service_request:user ' . $service->id);
                    } else {
                        exec("php " . base_path() . "/artisan service_request:seller " . $service->id . " > /dev/null 2>&1 & ");
                        exec("php " . base_path() . "/artisan service_request:user " . $service->id . " > /dev/null 2>&1 & ");
                    }
                    exec("php ".base_path()."/artisan refund:service_request ".$service->id." > /dev/null 2>&1 & ");  
                    $order_id =  $service->id;
                }catch (\Exception $e) {
                    DB::rollback();
                    echo $message = "Transaction Faild: ".$e->getMessage();
                }
            }
        return $order_id;
     }
     
     public function table_order_success($auth_id=''){
         sleep(30);
         //cehck already processd
         $ch= UserTableBookings::where(['o_tab_auth_id'=>$auth_id])->get()->count();
         if($ch > 0){
             echo "already proceesd"; exit;
         }
         $order_id = 0;
         
         $booking_data= TempUserTableBooking::where(['o_tab_auth_id'=>$auth_id])->get();
            if($booking_data->count() == 0){
                $message = "invalid temp order id passed";
            }else{
                $booking_data=  $booking_data->first();

                $booking = new UserTableBookings();
               
                $booking->invoice_id = $booking_data->invoice_id;
                
                $booking->user_id    = $booking_data->user_id;
                $booking->store_id   = $booking_data->store_id;
                $booking->no_of_persons = $booking_data->no_of_persons;
                $booking->booking_date  = $booking_data->booking_date;
                $booking->booking_from  = $booking_data->booking_from;
                $booking->booking_to    =  $booking_data->booking_to;
                $booking->address_id    =$booking_data->address_id;
                $booking->table_possition_id = $booking_data->table_possition_id;
                $booking->description   = $booking_data->description;
                $booking->service_charge = $booking_data->service_charge;
                $booking->payment_method = $booking_data->payment_method;
                $booking->tax = $booking_data->tax;
                $booking->admin_amount = $booking_data->admin_amount;
                $booking->store_amount = $booking_data->store_amount;
                $booking->grand_total = $booking_data->grand_total;
                $booking->transaction_ref = $auth_id;
                $booking->booking_otp   = $booking_data->booking_otp;
                $booking->created_at    = gmdate('Y-m-d H:i:s');
                $booking->updated_at    = gmdate('Y-m-d H:i:s');
                $booking->o_tab_auth_id=$booking_data->o_tab_auth_id;
                $booking->save();
                
                $order_id = $booking->id;
    
                $status = "1";
                $message = "Booking Placed Successfully";
                
    
                $o_data  = convert_all_elements_to_string(UserTableBookings::find($booking->id)->toArray());
                exec("php " . base_path() . "/artisan table_booking:user " . $booking->id . " > /dev/null 2>&1 & ");
                exec("php " . base_path() . "/artisan table_booking:store " . $booking->id . " > /dev/null 2>&1 & ");
                exec("php ".base_path()."/artisan refund:table ".$booking->id." > /dev/null 2>&1 & ");  
            }
        return $order_id;
     }
     
     public function playground_order_success($auth_id=''){
         sleep(30);
         //cehck already processd
         $ch= ReservationBooking::where(['o_tab_auth_id'=>$auth_id])->get()->count();
         if($ch > 0){
             echo "already proceesd"; exit;
         }
         $order_id = 0;
         
         $booking_data= TempReservationBooking::where(['o_tab_auth_id'=>$auth_id])->get();
            if($booking_data->count() == 0){
                $status = "0";
                echo $message = "invalid booking id passed";
                $errors = $validator->messages();
    
                exit;
            }else{
                $booking_data = $booking_data->first();
            }
            DB::beginTransaction();
    
            try {
                $booking = new ReservationBooking();
    
                $booking->reservation_product_id = $booking_data->reservation_product_id;
                $booking->activity_type_id = $booking_data->activity_type_id;
                $booking->user_id = $user_id = $booking_data->user_id;
                $booking->booking_price =$booking_data->booking_price;
                $booking->service_charges = $booking_data->service_charges;
                $booking->tax_charges = $booking_data->tax_charges;
                $booking->total_amount = $booking_data->total_amount;
                $booking->status = $booking_data->status;
                $booking->is_paid = '0';
                $booking->start_date_time = $booking_data->start_date_time;
                $booking->end_date_time = $booking_data->end_date_time;
    
                $booking->discount = $booking_data->discount;
                $booking->payment_mode = $booking_data->payment_mode;
                $booking->coupon_code = null;
                $booking->coupon_id =  null;
                $booking->vendor_id = $booking_data->vendor_id;
                $booking->booking_id = $booking_data->booking_id;
                $booking->transaction_ref = $auth_id;
                $booking->created_at = gmdate('Y-m-d H:i:s');
                $booking->updated_at = gmdate('Y-m-d H:i:s');
                $booking->o_tab_auth_id = $booking_data->o_tab_auth_id;
                
                $booking->tip_amount = $booking_data->tip_amount;
                $booking->casher_user_id = $booking_data->casher_user_id;
    
                $booking->user_code = $booking_data->user_code;
    
                $booking->save();
    
                if ($booking) {
                    
    
                    $status = "1";
                    
                    
                    echo $message = 'Your Booking has been placed successfully ! Please wait for confirmation';
                } else {
                    $status = "0";
                    echo $message = 'Sorry! your booking could not placed';
    
                    DB::rollBack();
                    exit;
                }
    
                 
                $slot_lists = TempReservationBookingTimeSlot::where(['reservation_booking_id'=>$booking_data->id])->get();
                foreach($slot_lists as $itemslot){
                    $reservationDetails = new ReservationBookingTimeSlot();
                    $reservationDetails->reservation_booking_id = $booking->id;
                    $reservationDetails->reservation_product_id = $booking->reservation_product_id;
                    $reservationDetails->vendor_id = $itemslot->vendor_id;
                    $reservationDetails->start_time = $itemslot->start_time;
                    $reservationDetails->end_time = $itemslot->end_time;
                    $reservationDetails->date = $itemslot->date;
                    $reservationDetails->save();
                    
                }
    
                $amount_to_pay = $booking_data->total_amount;
                
    
                sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
                sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameGround);
    
                GroundBookingCart::where([
                    'user_id' => $user_id,
                    'vendor_id' => $booking_data->vendor_id,
                ])->delete();
    
                $data['booking_id'] = $booking->id;
                $data['invoice_id'] = $booking->booking_id;
    
                $o_data = $data;
                DB::commit();
                $order_id = $booking->id;
                 exec("php " . base_path() . "/artisan refund:hotel " . $booking->id . " ground > /dev/null 2>&1 & ");
            } catch (\Throwable $th) {
                DB::rollBack();
    
                $status = "0";
                $message = $th->getMessage() . ' on line ' . $th->getLine() . ' in file ' . $th->getFile();
                $errors = [];
            }
            
            return $order_id;
     }
     
     private function hotel_order_success($auth_id=''){
         sleep(30);
         //cehck already processd
         $ch= ReservationBooking::where(['o_tab_auth_id'=>$auth_id])->get()->count();
         if($ch > 0){
             echo "already proceesd"; exit;
         }
         $order_id = 0;
         $booking_data = TempReservationBooking::where(['o_tab_auth_id'=>$auth_id])->get();
        if($booking_data->count() == 0){
            $message = "invalid temp order id passed";
        }else{
            $booking_data=$booking_data->first();
            DB::beginTransaction();
    
            try {
                $booking = new ReservationBooking();
    
                $booking->reservation_product_id = $booking_data->reservation_product_id;
                $booking->activity_type_id = $booking_data->activity_type_id;
                $booking->user_id = $user_id = $booking_data->user_id;
                $booking->booking_price = $booking_data->booking_price;
                $booking->service_charges = $booking_data->service_charges;
                $booking->tax_charges = $booking_data->tax_charges;
                $booking->total_amount = $booking_data->total_amount;
                $booking->status = $booking_data->status;
                $booking->is_paid = '0';
                $booking->start_date_time = $booking_data->start_date_time;
                $booking->end_date_time = $booking_data->end_date_time;
    
                $booking->discount = $booking_data->discount;
                $booking->payment_mode = $booking_data->payment_mode;
                $booking->coupon_code = $booking_data->coupon_code;
                $booking->coupon_id = $booking_data->coupon_id;
                $booking->vendor_id = $booking_data->vendor_id;
                $booking->created_at = gmdate('Y-m-d H:i:s');
                $booking->updated_at = gmdate('Y-m-d H:i:s');
                $booking->booking_id = $booking_data->booking_id;
                $booking->transaction_ref = $auth_id;
    
                $booking->user_code = $booking_data->user_code;
                $booking->o_tab_auth_id = $booking_data->o_tab_auth_id;
                $booking->tip_amount = $booking_data->tip_amount;
                $booking->casher_user_id = $booking_data->casher_user_id;
                $booking->save();
    
                if ($booking) {
                    // $booking->booking_id = get_booking_id($booking->id);
                    // $booking->save();
    
                    $status = "1";
                    
                    $message = 'Your Booking has been placed successfully ! Please wait for confirmation';
                } else {
                    $status = "0";
                    echo $message = 'Sorry! your booking could not placed';
    
                    DB::rollBack();
                    exit;
                }
    
                $hotel_data = TempReservationBookingHotelDetails::where(['reservation_booking_id'=>$booking_data->id])->get()->first();
    
                $reservationDetails = new ReservationBookingHotelDetail();
                $reservationDetails->reservation_booking_id = $booking->id;
                $reservationDetails->reservation_product_id = $booking->reservation_product_id;
                $reservationDetails->vendor_id = $hotel_data->vendor_id;
                $reservationDetails->count = $hotel_data->count;
                $reservationDetails->days =$hotel_data->days;
                $reservationDetails->adults = $hotel_data->adults;
                $reservationDetails->children_above_two = $hotel_data->children_above_two;
                $reservationDetails->children_below_two = $hotel_data->children_below_two;
                $reservationDetails->save();
                
                $amount_to_pay = $booking_data->total_amount;
                $wallet_amount_used = 0;
                
    
                sendReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
                sendSellerReservationStatusNotification($booking->id, ReservationBooking::BookingNameHotel);
    
                RoomBookingCart::where([
                    'user_id' => $user_id
                ])->delete();
    
                
                DB::commit();
                $order_id = $booking->id;
                exec("php " . base_path() . "/artisan refund:hotel " . $booking->id . " hotel > /dev/null 2>&1 & ");
            } catch (\Throwable $th) {
                DB::rollBack();
    
                $status = "0";
                echo $message = $th->getMessage() . ' on line ' . $th->getLine() . ' in file ' . $th->getFile();
                $errors = [];
            }
        }
        return $order_id;
     }
     
     private function chalet_order_success($auth_id=''){
            sleep(30);
             //cehck already processd
             $ch= ReservationBooking::where(['o_tab_auth_id'=>$auth_id])->get()->count();
             if($ch > 0){
                 echo "already proceesd"; exit;
             }
             $order_id = 0;
            $booking_data =  TempReservationBooking::where(['o_tab_auth_id'=>$auth_id])->get();
            if($booking_data->count()==0){
                $message = "invalid temp order id";
            }else{
                $booking_data = $booking_data->first();
                $amount_to_pay =  $booking_data->total_amount;
                $product = ReservationProduct::find($booking_data->reservation_product_id);
    
                $booking = new ReservationBooking();
    
    
                $booking->reservation_product_id = $booking_data->reservation_product_id;
                $booking->activity_type_id = $booking_data->activity_type_id;
                $booking->user_id = $user_id = $booking_data->user_id;
                $booking->vendor_id = $booking_data->vendor_id;
                $booking->booking_price = $booking_data->booking_price;
                $booking->service_charges = $booking_data->service_charges;
                $booking->tax_charges = $booking_data->tax_charges;
                $booking->total_amount = $booking_data->total_amount;
                $booking->status = '0';
                $booking->is_paid = '1';
                $booking->start_date_time = $booking_data->start_date_time;
                $booking->end_date_time = $booking_data->end_date_time;
                $booking->discount = $booking_data->discount;
                $booking->coupon_code = $booking_data->coupon_code;
                $booking->coupon_id = $booking_data->coupon_id;
                $booking->user_code =$booking_data->user_code;
                $booking->vendor_code = $booking_data->vendor_code;
                $booking->created_at = gmdate('Y-m-d H:i:s');
                $booking->updated_at = gmdate('Y-m-d H:i:s');
                $booking->booking_id = $booking_data->booking_id;
                $booking->payment_mode = $booking_data->payment_mode;
                $booking->transaction_ref = $auth_id;
                $booking->o_tab_auth_id = $booking_data->o_tab_auth_id;
                $booking->tip_amount = $booking_data->tip_amount;
                $booking->casher_user_id = $booking_data->casher_user_id;
                $booking->save();
    
                if($booking){
                    $customer = User::find($user_id);
                    if($customer){
                        ChaletBookingCart::where('user_id',$user_id)->delete();
                    }
                }
    
                if($booking){
    
                    if (config('global.server_mode') == 'local') {
                        \Artisan::call('chalet_management_booking:management ' . $booking->id);
                        \Artisan::call('chalet_user_booking:user ' . $booking->id);
                    } else {
                        exec("php " . base_path() . "/artisan chalet_management_booking:management " . $booking->id . " > /dev/null 2>&1 & ");
                        exec("php " . base_path() . "/artisan chalet_user_booking:user " . $booking->id . " > /dev/null 2>&1 & ");
                    }
    
    
                    $status = "1";
                    $order_id = $booking->id;
                    
                    
                     exec("php " . base_path() . "/artisan refund:hotel " . $booking->id . " chalet > /dev/null 2>&1 & ");
                }
                else{
                    $status = "0";
                    $message = 'Sorry! your booking could not placed';
                }
            }
            return $order_id;
     }
     
     private function gym_order_success($auth_id=''){
         sleep(30);
             //cehck already processd
             $ch= GymSubscription::where(['o_tab_auth_id'=>$auth_id])->get()->count();
             if($ch > 0){
                 echo "already proceesd"; exit;
             }
             $order_id = 0;
         $list = TempGymSubscription::where(['o_tab_auth_id'=>$auth_id])->get();
            if($list->count() > 0){
                    $list = $list->first();
                    DB::beginTransaction();
                    try{
                        


                        $subscription = new GymSubscription();
                        $subscription->full_name = $list->full_name;
                        $subscription->age = $list->age;
                        $subscription->gender = $list->gender;
                        $subscription->dial_code = $list->dial_code;
                        $subscription->phone = $list->phone;
                        $subscription->email = $list->email;
                        $subscription->user_id = $user_id = $list->user_id;
                        $user = User::find($user_id);
                        
                        $subscription->store_id = $list->store_id;
                        $subscription->package_id = $list->package_id;
                        $subscription->subscription_title = $list->subscription_title;
                        $subscription->subscription_no_of_days = $list->subscription_no_of_days;
                        $subscription->payment_type = $list->payment_type;
                        $subscription->transaction_ref = $auth_id;
                        $subscription->subscription_end_date = $list->subscription_end_date;
                        $subscription->sub_total = $list->sub_total;
                        $subscription->tax = $list->tax;
                        $subscription->grand_total = $list->grand_total;
                        $subscription->service_charge = $list->service_charge;
                        $subscription->subscription_invoice_id = $list->subscription_invoice_id;
                        $subscription->created_at = gmdate('Y-m-d H:i:s');
                        $subscription->o_tab_auth_id = $list->o_tab_auth_id;
                        $subscription->tip_amount = $list->tip_amount??0;
                        $subscription->casher_user_id = $list->casher_user_id;
                        $subscription->save();

                        $user = User::find($user_id);
                        $user->gym_end_date = $list->subscription_end_date;
                        $user->active_gym_package_id = $list->package_id;
                        $user->save();

                        
                        
                        $item=TempGymSubscription::find($list->id);
                        $item->temp_status =1;
                        $item->save();
                        
                        
                        DB::commit();
                        
                        $order_id = $subscription->id;
                        $status = "1";
                        $message = "Request Placed successfully";
                        if (config('global.server_mode') == 'local') {
                            \Artisan::call('gym_subscription:seller ' . $subscription->id);
                            \Artisan::call('gym_subscription:user ' . $subscription->id);
                        } else { 
                            exec("php " . base_path() . "/artisan gym_subscription:seller " . $subscription->id . " > /dev/null 2>&1 & ");
                            exec("php " . base_path() . "/artisan gym_subscription:user " . $subscription->id . " > /dev/null 2>&1 & ");
                        }
                        exec("php ".base_path()."/artisan refund:gym ".$subscription->id." > /dev/null 2>&1 & ");  
                        
                    }catch (\Exception $e) {
                        DB::rollback();
                        $message = "Transaction Faild: ".$e->getMessage();
                    }
            }
            return $order_id;
     }
}
