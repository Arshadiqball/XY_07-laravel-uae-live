<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Kreait\Firebase\Contract\Database;
use DB;

class PropmtForDriveFaceVerification extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'prompt_verification:driver';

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
        $list = User::where(['user_type_id'=>DRIVER_USER_TYPE_ID])->get();
        if($list->count() > 0){
            $list = $list->toArray();
            $title = "Validate your identity";
            $description = "Please validate and identify yourself";
            $ntype = "identity_verification";
            $notification_id = time();
            $result = array_chunk($list,900);
            //printr($result);
            foreach($result as $items){
                $notification_data=[];
                $fcm_tokens=[];
                foreach($items as $driver){
                        //printr($driver['firebase_user_key']);
                        if (!empty($driver['firebase_user_key'])) {
                            $notification_data["UserChecks/" . $driver['firebase_user_key'] ] = [
                                "driver_id_verification_status" => "0",
                            ];
                            
                        }
        
                        if (!empty($driver['user_device_token'])) {
                            $fcm_tokens[]=$driver['user_device_token'];
                            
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
                            "driverId" => (string) $driver['id'],
                            "imageURL" => "",
                        ]);
                    printr($res);
                  }
            }
        }
        return 0;
    }
}
