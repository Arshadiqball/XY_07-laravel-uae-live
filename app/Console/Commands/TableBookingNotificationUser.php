<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\UserTableBookings;
use Kreait\Firebase\Contract\Database;

class TableBookingNotificationUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'table_booking:user {booking_id}';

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
        $service_id = $this->argument('booking_id');
        $order = UserTableBookings::with(['user','store'])->where('id', $service_id)->get();
        if ( $order->count() > 0 ) {
            $order = $order->first();

            $title = 'New Table Booking';
            $notification_id = time();
            $description = "You have placed a new table booking #".$order->invoice_id." ";
            $ntype = '';

            
            if($order->booking_status == config('global.table_booking_status_pending'))
            {
                $title = 'New Table Booking Placed';
                $description = "You have placed new table booking #".$order->invoice_id." ";
                $ntype = 'new_table_booking_placed_user';
            }
            if($order->booking_status == config('global.table_booking_status_accepted'))
            {
                $title = 'Table Booking Accepted';
                $description = "Your table booking  #".$order->invoice_id." accepted by the store";
                $ntype = 'table_booking_accepted_user';
            }
            if($order->booking_status == config('global.table_booking_status_rejected'))
            {
                $title = 'Table Booking Rejected';
                $description = "Your table booking  #".$order->invoice_id." rejected by the store";
                $ntype = 'table_booking_rejected_user';
            }
            if($order->booking_status == config('global.table_booking_status_completed'))
            {
                $title = 'Table Booking Completed';
                $description = "You table booking for invoice #".$order->invoice_id." is verified by store";
                $ntype = 'table_booking_completed_user';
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
                        "invoiceId" => (string) $order->service_invoice_id,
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
                            "invoiceId" => (string) $order->service_invoice_id,
                            "imageURL" => "",
                        ]);
                }
                $name = $customer->name??'';


                // $mailbody = view('emai_templates.service_request', compact('order', 'name','title'));
                // send_email($customer->email, "Service Request", $mailbody);
            }

            
        }
        return 0;
    }
}
