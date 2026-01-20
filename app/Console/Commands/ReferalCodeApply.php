<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\VendorModel;
use App\Models\SettingsModel;

class ReferalCodeApply extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'referal_point:set {user_id}';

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
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        echo "removed as per client requirement no need to alote any free amount"; exit;
        $user_id = $this->argument("user_id");
        $user=VendorModel::find($user_id);
        if($user->refered_by > 0){
            $user_refered = VendorModel::find($user->refered_by);
            $settings = SettingsModel::orderBy('id','desc')->get()->first();
            if($user_refered->business_type_id == 1){
                $amount = $settings->store_referal_amount;
            }else{
                $amount = $settings->individual_referal_amount;
            }
            $data = [
                'user_id' => $user_id,
                'wallet_amount' => $amount,
                'pay_type' => 'credited',
                'pay_method' => 0,
                'description' => 'Referral earining',
            ];

            wallet_history($data);
            $users = VendorModel::find($user_id);
            $users->wallet_amount = $users->wallet_amount + $amount;
            $users->save();

            $data = [
                'user_id' => $user->refered_by,
                'wallet_amount' => $amount,
                'pay_type' => 'credited',
                'pay_method' => 0,
                'description' => 'Referral earining',
            ];

            wallet_history($data);
            $users = VendorModel::find($user->refered_by);
            $users->wallet_amount = $users->wallet_amount + $amount;
            $users->save();

            $title = 'Referral point earned';
            $notification_id = time();
            $description = "You have earned points by using referral code";
            $ntype = 'referel_earned';

            $customer = $user_refered;

            if (!empty($customer->firebase_user_key)) {
                $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                    "title" => $title,
                    "description" => $description,
                    "notificationType" => $ntype,
                    "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                    "user_id" => (string) $customer->id,
                    "url" => "",
                    "imageURL" => '',
                    "read" => "0",
                    "seen" => "0",
                ];
                $this->database->getReference()->update($notification_data);
            }

            if (!empty($customer->user_device_token)) {
                send_single_notification(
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
                        "user_id" => (string) $customer->id,
                        "imageURL" => "",
                    ]
                );
            }


            $description = "You have earned points by using referral code";
            $customer = $users;

            if (!empty($customer->firebase_user_key)) {
                $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                    "title" => $title,
                    "description" => $description,
                    "notificationType" => $ntype,
                    "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                    "user_id" => (string) $customer->id,
                    "url" => "",
                    "imageURL" => '',
                    "read" => "0",
                    "seen" => "0",
                ];
                $this->database->getReference()->update($notification_data);
            }

            if (!empty($customer->user_device_token)) {
                send_single_notification(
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
                        "user_id" => (string) $customer->id,
                        "imageURL" => "",
                    ]
                );
            }
        }
        return 0;
    }
}
