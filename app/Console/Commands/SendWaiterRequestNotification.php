<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RestaurantTables;

use Kreait\Firebase\Contract\Database;

class SendWaiterRequestNotification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-waiter-request-notification {table_id} {call_waiter_id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function __construct(Database $database)
     {
         parent::__construct();
         $this->database = $database;
     }
    public function handle()
    {
        //
        $table_id = $this->argument("table_id");
        $call_waiter_id = $this->argument("call_waiter_id");
        $data = RestaurantTables::with(['user'])->where(['id'=>$table_id])->get()->first();
        if($data){
            $title = 'New Waiter Request';
            $notification_id = time();
            $description = "You have a new waiter request for table " . $data->name . " ";
            $ntype = 'waiter_request';
        }

        $customer = $data->user;
            if (!empty($customer->firebase_user_key)) {
                $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                    "title" => $title,
                    "description" => $description,
                    "notificationType" => $ntype,
                    "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                    "table_id" => (string) $table_id,
                    "call_waiter_id" => (string) $call_waiter_id,
                    "url" => "",
                    "imageURL" => '',
                    "read" => "0",
                    "seen" => "0",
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
                        "table_id" => (string) $table_id,
                        "call_waiter_id" => (string) $call_waiter_id,
                        "imageURL" => "",
                    ]
                );
            }
    }
}
