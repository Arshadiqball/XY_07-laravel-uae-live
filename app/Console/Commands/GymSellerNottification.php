<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Database;
use App\Models\GymSubscription;
use App\Models\User;

class GymSellerNottification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'gym_subscription:seller {service_id}';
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
        $service_id = $this->argument('service_id');
        $order = GymSubscription::with(['user','store'])->where('id', $service_id)->get();
        if ( $order->count() > 0 ) {
            $order = $order->first();

            $title = 'New Gym Subscription';
            $notification_id = time();
            $description = "You have a new subscription request #".$order->subscription_invoice_id." ";
            $ntype = '';

            
            if($order->subscription_status == config('global.gym_status_pending'))
            {
                $title = 'New Gym Subscription';
                $description = "You have a new subscription request #".$order->subscription_invoice_id." ";
                $ntype = 'new_gym_subscription';
            }
            if($order->subscription_status == config('global.gym_status_rejected'))
            {
                $title = 'Subscription Rejected';
                $description = "You have rejected the subscription for invoice #".$order->subscription_invoice_id." ";
                $ntype = 'gym_request_rejected';
            }
            if($order->subscription_status == config('global.gym_status_completed'))
            {
                $title = 'Subscription Confirmed';
                $description = "You have confirmed the subscription for invoice #".$order->subscription_invoice_id." ";
                $ntype = 'gym_subscription_completed';
            }
            
            
            
            if($ntype != ''){
                $customer = $order->store;
                
                if (!empty($customer->firebase_user_key)) {
                    $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                        "title" => $title,
                        "description" => $description,
                        "notificationType" => $ntype,
                        "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                        "orderId" => (string) $service_id,
                        "invoiceId" => (string) $order->subscription_invoice_id,
                        "url" => "",
                        "imageURL" => '',
                        "read" => "0",
                        "seen" => "0",
                    ];
                    $this->database->getReference()->update($notification_data);
                }

                if (!empty($customer->user_device_token)) {
                    send_single_notification($customer->user_device_token, [
                        "title" => $title,
                        "body" => $description,
                        "icon" => 'myicon',
                        "sound" => 'default',
                        "click_action" => "EcomNotification"],
                        ["type" => $ntype,
                            "notificationID" => $notification_id,
                            "orderId" => (string) $service_id,
                            "invoiceId" => (string) $order->subscription_invoice_id,
                            "imageURL" => "",
                        ]);
                }
                $name = $customer->name??'';


                $mailbody = view('emai_templates.gym_subscription', compact('order', 'name','title'));
                send_email($customer->email, "Gym Subscription", $mailbody);
            }
            

            
        }
        return 0;
    }
}
