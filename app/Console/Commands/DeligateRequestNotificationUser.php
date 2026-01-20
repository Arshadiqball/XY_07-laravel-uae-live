<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Database;
use App\Models\UserDeligateServices;
use App\Models\User;
class DeligateRequestNotificationUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'send_deligate_request_notification:user {order_id}';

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
                $description = "You have placed a new request #".$order->service_invoice_id." ";
                $ntype = 'deligate_new_order';
                

            }else if($order->service_status == config('global.deligate_status_booking_confirmed')){
                $title = 'Request Accepted';
                $description = "Request #".$order->service_invoice_id." has been accepted by one driver.";
                $ntype = 'deligate_request_accepted';
            }else if($order->service_status == config('global.deligate_status_waiting_for_payment')){
                $title = 'Request Payement Waiting';
                $description = "Your reqeust #".$order->service_invoice_id." waiting for payment";
                $ntype = 'deligate_waiting_for_payment';
            }else if($order->service_status == config('global.deligate_status_payment_completed')){
                $title = 'Payment Completed';
                $description = "Payment for your request #".$order->service_invoice_id." has been completed";
                $ntype = 'deligate_payment_completed';
            }else if($order->service_status == config('global.deligate_status_on_the_way')){
                $title = 'Request on the way';
                $description = "Request #".$order->service_invoice_id." on the way";
                $ntype = 'deligate_service_on_the_way';
            }else if($order->service_status == config('global.deligate_status_delivered')){
                $title = 'Request Completed';
                $description = "Request #".$order->service_invoice_id." is completed";
                $ntype = 'deligate_service_completed';
            }else if($order->service_status == config('global.deligate_status_rejected')){
                $title = 'Request Rejected';
                $description = "Request #".$order->service_invoice_id." is rejected";
                $ntype = 'deligate_service_rejected';
            }
            
            
            if( $ntype != ''){
                $customer = $order->user;
                
                if (!empty($customer->firebase_user_key)) {
                    echo $customer->firebase_user_key;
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
                    $ret = send_single_notification($customer->user_device_token, [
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
                    printr($ret);
                }
            }
        }
        return 0;
    }
}
