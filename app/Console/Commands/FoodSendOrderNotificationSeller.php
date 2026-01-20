<?php

namespace App\Console\Commands;

use App\Models\OrderModel;
use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Database;

class FoodSendOrderNotificationSeller extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'food_send_status_nottification:seller {order_id}';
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
        $order = OrderModel::with(['products', 'customer', 'store'])->where('order_id', $order_id)->get();
        if ($order->count() > 0) {
            $order = $order->first();

            $title = 'New Order';
            $notification_id = time();
            $description = "You have a new order #" . $order->invoice_id . " ";
            $ntype = '';

            if ($order->status == config('global.order_status_pending')) {
                $title = 'New Order';
                $description = "You have a new order #" . $order->invoice_id . " ";
                $ntype = 'food_new_order';
            } else if ($order->status == config('global.order_payment_completed')) {
                $title = 'New Order';
                if($order->order_from == 1){
                    $description = "You have a new order from table: " . $order->restaurantTable->name;
                } elseif ($order->order_from == 2){
                    $description = "You have a new Drive through order";
                } else if ($order->order_from == 3) {
                    $description = "You have a new Walk-in order";
                }
                $ntype = 'food_store_order_payment_completed';
            } else if ($order->status == config('global.order_status_delivered')) {
                $title = 'Order Delivered';
                $description = "Your order #" . $order->invoice_id . " delivered";
                $ntype = 'food_store_order_delivered';
            } else if ($order->status == config('global.order_status_cancelled')) {
                $title = 'Order Cancelled';
                $description = "Your order #" . $order->invoice_id . " cancelled";
                $ntype = 'food_store_order_cancelled';
            } else if ($order->status == config('global.order_status_returned')) {
                $title = 'Order Returned';
                $description = "Your order #" . $order->invoice_id . " returned";
                $ntype = 'food_store_order_returned';
            }else if ($order->status == config('global.order_status_driver_accepted')) {
                $title = 'Order Driver Accepted';
                $description = "Your order #" . $order->invoice_id . " is accepted by driver";
                $ntype = 'food_store_driver_accepted';
            }
            else if ($order->status == config('global.order_status_dispatched')) {
                $title = 'Order Dispatched';
                $description = "Your order #" . $order->invoice_id . " dispatched";
                $ntype = 'food_store_driver_dispatched';
            }
            else if ($order->status == config('global.order_status_ready_for_delivery')) {
                $title = 'Order Ready For Delivery';
                $description = "Your order #" . $order->invoice_id . " ready for delviery";
                $ntype = 'food_store_ready_for_delivery';
            }else if ($order->status == config('global.order_status_rejected')) {
                $ntype = '';
            }
            
            $title = $order->invoice_id;


            $customer = $order->store;

            if (!empty($customer->firebase_user_key)) {
                $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                    "title" => $title,
                    "description" => $description,
                    "notificationType" => $ntype,
                    "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                    "orderId" => (string) $order_id,
                    "invoiceId" => (string) $order->invoice_id,
                    "url" => "",
                    "imageURL" => '',
                    "read" => "0",
                    "seen" => "0",
                    "order_from"=> (string)$order->order_from,
                    "table_name" => $order->restaurantTable->name??'',
                ];
                $this->database->getReference()->update($notification_data);
            }

            if (!empty($customer->user_device_token)) {
                $ret=send_single_notification(
                    $customer->user_device_token,
                    [
                        "title" => $title,
                        "body" => $description,
                        "icon" => 'myicon',
                        "sound" => 'default',
                        "click_action" => "EcomNotification"
                    ],
                    [
                        "type" => $ntype,
                        "notificationID" => $notification_id,
                        "orderId" => (string) $order_id,
                        "invoiceId" => (string) $order->invoice_id,
                        "imageURL" => "",
                    ]
                );
            }
        } else {
            info('Food Order not found with order_id : ' . $order_id);
            info('Filename: FoodSendOrderNotificationSeller.php');
        }
        return 0;
    }
}
