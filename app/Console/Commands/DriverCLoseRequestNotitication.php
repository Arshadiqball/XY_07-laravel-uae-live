<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Database;
use App\Models\DriverCloseOrderRequests;
use App\Models\User;

class DriverCLoseRequestNotitication extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'driver_close_order_request:accept {id}';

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
        $id = $this->argument('id');
        $data = DriverCloseOrderRequests::with(['user'])->where(['id'=>$id])->get()->first();
        
        if($data){
            if($data->request_status == 0){
                echo "not accepted yet"; exit;
            }
            $customer = $data->user;
            $notification_id = time();
            $title = 'Request Accepted';
            $description = "Your order close request has been accepted by admin.";
            $ntype = 'driver_close_order_request_accepted';
                
                if (!empty($customer->firebase_user_key)) {
                    $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                        "title" => $title,
                        "description" => $description,
                        "notificationType" => $ntype,
                        "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                        "Id" => (string) $id,
                        "user_id" => (string) $customer->id,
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
                            "Id" => (string) $id,
                            "user_id" => (string)  $customer->id,
                            "imageURL" => "",
                        ]);
                    printr($r);
                }
        }
        return 0;
    }
}
