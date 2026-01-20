<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Database;
use App\Models\UserDeligateServices;
use App\Models\User;

class DeligateRequestNotificationDriver extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'send_deligate_request_notification:driver {order_id}';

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
        $order_id = $this->argument('order_id');
        $order = UserDeligateServices::with(['user','driver'])->where('id', $order_id)->get();
        if ( $order->count() > 0 ) {
            $order = $order->first();

            $notification_id = time();
            
            $ntype = '';

            if($order->service_status == config('global.deligate_status_waiting_for_confirmation')){
                $title = 'New Order';
                $description = "You have a new request #".$order->service_invoice_id." ";
                $ntype = 'deligate_new_order_driver';
                $v_types = [4,5];
                if($order->deligate_service_id	== 3 || $order->deligate_service_id	== 4){
                    $v_types = [1,3];
                }
                //echo $order->request_deligate;
                
                    $driver_list = User::where(['user_type_id'=>DRIVER_USER_TYPE_ID,'hide_profile'=>0,'is_notifiable'=>1,'driver_verified'=>1])->join('user_vehicle','user_vehicle.user_id','users.id')->whereIn('vehicle_type',$v_types)->get();
                    
                    $notification_data=[];
                    $fcm_tokens=[];
                    foreach( $driver_list as $driver ){
                        if (!empty($driver->firebase_user_key)) {
                            $notification_data["Nottifications/" . $driver->firebase_user_key . "/" . $notification_id] = [
                                "title" => $title,
                                "description" => $description,
                                "notificationType" => $ntype,
                                "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                                "orderId" => (string) $order_id,
                                "invoiceId" => (string) $order->service_invoice_id,
                                "url" => "",
                                "imageURL" => '',
                                "read" => "0",
                                "seen" => "0",
                            ];
                            
                        }
        
                        if (!empty($driver->user_device_token)) {
                            $fcm_tokens[]=$driver->user_device_token;
                            
                        }
                    }
                    if($notification_data){
                        $this->database->getReference()->update($notification_data);
                    }
                    //printr($fcm_tokens);
                    if(!empty($fcm_tokens)){
                        $res = send_multicast_notification($fcm_tokens,
                        [
                            "title" => $title,
                            "body" => $description,
                            "icon" => 'myicon',
                            "sound" => 'default',
                            "click_action" => "EcomNotification"],
                            ["type" => $ntype,
                                "notificationID" => $notification_id,
                                "orderId" => (string) $order_id,
                                "invoiceId" => (string) $order->service_invoice_id,
                                "imageURL" => "",
                            ]);
                        printr($res);
                      }
                


            }else if($order->service_status == config('global.deligate_status_booking_confirmed')){
                $title = 'Request Accepted';
                $description = "Request #".$order->service_invoice_id." has been accepted.";
                $ntype = 'deligate_request_accepted_driver';
            }else if($order->service_status == config('global.deligate_status_waiting_for_payment')){
                $title = '';
                $description = "Your order #".$order->service_invoice_id." delivered";
                $ntype = '';
            }else if($order->service_status == config('global.deligate_status_payment_completed')){
                $title = 'Payment Completed';
                $description = "Payment for your request #".$order->service_invoice_id." has been completed";
                $ntype = 'deligate_payment_completed_driver';
            }else if($order->service_status == config('global.deligate_status_on_the_way')){
                $title = 'Request on the way';
                $description = "Request #".$order->service_invoice_id." on the way";
                $ntype = 'deligate_service_on_the_way_driver';
            }else if($order->service_status == config('global.deligate_status_delivered')){
                $title = 'Request Completed';
                $description = "Request #".$order->service_invoice_id." is complted";
                $ntype = 'deligate_service_completed_driver';
            }
            
            
            if($ntype != 'deligate_new_order_driver' && $ntype != ''){
                $customer = $order->driver;
                
                if (!empty($customer->firebase_user_key)) {
                    $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                        "title" => $title,
                        "description" => $description,
                        "notificationType" => $ntype,
                        "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                        "orderId" => (string) $order_id,
                        "invoiceId" => (string) $order->service_invoice_id,
                        "url" => "",
                        "imageURL" => '',
                        "read" => "0",
                        "seen" => "0",
                    ];
                    $this->database->getReference()->update($notification_data);
                }

                if (!empty($customer->user_device_token)) {
                    $r = send_single_notification($customer->user_device_token, [
                        "title" => $title,
                        "body" => $description,
                        "icon" => 'myicon',
                        "sound" => 'default',
                        "click_action" => "EcomNotification"],
                        ["type" => $ntype,
                            "notificationID" => $notification_id,
                            "orderId" => (string) $order_id,
                            "invoiceId" => (string) $order->service_invoice_id,
                            "imageURL" => "",
                        ]);
                    printr($r);
                }
            }
        }
        return 0;
    }
}
