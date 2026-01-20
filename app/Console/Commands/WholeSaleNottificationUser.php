<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Database;
use App\Models\WholeSaleRequests;
use App\Models\User;

class WholeSaleNottificationUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'wholesale_request:user {service_id}';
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
        $order = WholeSaleRequests::with(['user','product'])->where('id', $service_id)->get();
        if ( $order->count() > 0 ) {
            $order = $order->first();

            $title = 'New Whole Sale Request';
            $notification_id = time();
            $description = "You have a new service request #".$order->invoice_id." ";
            $ntype = '';

            
            if($order->request_status == config('global.wholesale_status_pending'))
            {
                $title = 'New Request Placed';
                $description = "You have placed new wholesale request #".$order->invoice_id." ";
                $ntype = 'new_wholesale_request_placed';
            }
            if($order->request_status == config('global.wholesale_status_rejected'))
            {
                $title = 'Wholesale Request Rejected';
                $description = "Your wholesale request  #".$order->invoice_id." rejected by the seller";
                $ntype = 'wholesale_request_rejected_by_seller';
            }
            if($order->request_status == config('global.wholesale_quote_added'))
            {
                $title = 'Quote added';
                $description = "Quote added for invoice #".$order->invoice_id." ";
                $ntype = 'wholesale_quote_added_by_seller';
            }
            if($order->request_status == config('global.wholesale_quote_accepted'))
            {
                $title = 'Quote Accepted';
                $description = "You have successfully accepted the quote for invoice #".$order->invoice_id." ";
                $ntype = 'wholesale_quote_accepted_user';
            }
            
            if($order->request_status == config('global.wholesale_quote_rejected'))
            {
                $title = 'Quote Rejected';
                $description = "You have rejected the quote for #".$order->invoice_id." ";
                $ntype = 'wholesale_quote_rejected_user';
            }
            if($order->request_status == config('global.wholesale_on_the_way'))
            {
                $title = 'Order on the way';
                $description = "Your Wholesale request #".$order->invoice_id." has been ready for delivery";
                $ntype = 'wholesale_completed_user';
            }
            if($order->request_status == config('global.wholesale_completed'))
            {
                $title = 'Order Completed';
                $description = "Wholesale request #".$order->invoice_id." is completed";
                $ntype = 'wholesale_completed_user';
            }
            
            
            
            if($ntype != ''){
                $customer = $order->user;
                
                if (!empty($customer->firebase_user_key)) {
                    $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                        "title" => $title,
                        "description" => $description,
                        "notificationType" => $ntype,
                        "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                        "orderId" => (string) $service_id,
                        "invoiceId" => (string) $order->invoice_id,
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
                            "invoiceId" => (string) $order->invoice_id,
                            "imageURL" => "",
                        ]);
                }
                $name = $customer->name??'';


                $mailbody = view('emai_templates.wholesale', compact('order', 'name','title'));
                send_email($customer->email, "Wholesale Request", $mailbody);
            }

            
        }
        return 0;
    }
}
