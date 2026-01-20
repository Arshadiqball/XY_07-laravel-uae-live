<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OrderModel;
use App\Models\OrderProductsModel;
use App\Models\OrderStatusHistroy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Coupons;
use App\Models\CartFood;
use App\Models\UserAdress;
use App\Models\CouponHistory;
use App\Models\PaymentReport;
use App\Models\UserDeligateServices;
use App\Models\DriverAllotedOrders;
use Kreait\Firebase\Contract\Database;

class ScheduledOrderProcessing extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scheduled_order:process';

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
        date_default_timezone_set("Asia/Riyadh");
        $new_time = date("Y-m-d H:i:s", strtotime('+10 minutes'));
        $list =  OrderModel::foodProductsOnly()->where('scheduled_date','!=',NULL)->where('scheduled_date','<=',$new_time)->where(['status'=>config('global.order_payment_completed')])->get();
        
        
        foreach($list as $key=>$value){
            $order = OrderModel::foodProductsOnly()->where([
                'order_id' => $value->order_id,
            ])->first();
            
            if($order->scheduled_date != ""){
                
               
            
        
                
        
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
        
                    
        
                    DB::commit();
                } catch (\Throwable $th) {
                    DB::rollBack();
        
                    $status = "0";
                    $message = $th->getMessage();
                    $errors = [];
                }
            }
        }
        
        $new_time = date("Y-m-d H:i:s", strtotime('+1 hour'));
        $list =  OrderModel::with('customer','store')->foodProductsOnly()->where('scheduled_date','!=',NULL)->where(['is_push_sent_to_store'=>0])->where('scheduled_date','<=',$new_time)->where(['status'=>config('global.order_payment_completed')])->get();
        foreach($list as $key=>$value){
            $order = OrderModel::foodProductsOnly()->where([
                'order_id' => $value->order_id,
            ])->first();
            
            if($order->scheduled_date != ""){
                
               
            
        
                $title = 'Order Reminder';
                $description = "You have one order to be processed in 1 hour";
                $ntype = 'order_reminder';
                $notification_id = time();
        
                
                try {
                    
                    if( $ntype != ''){
                        $customer = $value->store;
                        
                        if (!empty($customer->firebase_user_key)) {
                            $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                                "title" => $title,
                                "description" => $description,
                                "notificationType" => $ntype,
                                "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                                "orderId" => (string) $value->order_id,
                                "invoiceId" => (string) $order->invoice_id,
                                "orderType"=>(string)$order->order_type,
                                "url" => "",
                                "imageURL" => '',
                                "read" => "0",
                                "seen" => "0",
                            ];
                            $this->database->getReference()->update($notification_data);
                        }
        
                        if (!empty($customer->user_device_token)) {
                            $ret = send_single_notification($customer->user_device_token, [
                                "title" => $title,
                                "body" => $description,
                                "icon" => 'myicon',
                                "sound" => 'default',
                                "click_action" => "EcomNotification"],
                                ["type" => $ntype,
                                    "notificationID" => $notification_id,
                                    "orderId" => (string) $value->order_id,
                                    "orderType"=>(string)$order->order_type,
                                    "invoiceId" => (string) $order->invoice_id,
                                    "imageURL" => "",
                                ]);
                            printr($ret);
                        }
                        
                    }
                    
                    $item = OrderModel::find($value->order_id);
                    $item->is_push_sent_to_store = 1;
                    $item->save();
                   
                } catch (\Throwable $th) {
                    DB::rollBack();
        
                    $status = "0";
                    $message = $th->getMessage();
                    $errors = [];
                }
            }
        }
        //send_email("sooraj.a2solution@gmail.com", "Scheduled Order", "hi");
        return 0;
    }
}
