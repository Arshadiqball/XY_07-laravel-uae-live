<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Kreait\Firebase\Contract\Database;
use App\Models\WalletHistory;

class WalletRechargePush extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'wallet_history:push {history_id}';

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
        $history_id = $this->argument("history_id");
        $notification_id=time();
        $data = WalletHistory::with('customer')->find($history_id);
        if($data->pay_type =='credit' || $data->pay_type=='credited'){
            $title = 'Wallet Transaction';
            $description = "your wallet is credited with ".config('global.default_currency_code')." ".$data->wallet_amount;
            $ntype = 'wallet_push';
        }else{
            $title = 'Wallet Transaction';
            $description = "your wallet is debited with ".config('global.default_currency_code')." ".$data->wallet_amount;
            $ntype = 'wallet_push';
        }
        //$description=$data->description;
        $customer = $data->customer;

        if (!empty($customer->firebase_user_key)) {
            $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                "title" => $title,
                "description" => $description,
                "notificationType" => $ntype,
                "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                "history_id" => (string) $history_id,
                "url" => "",
                "imageURL" => '',
                "read" => "0",
                "seen" => "0",
            ];
            $this->database->getReference()->update($notification_data);
        }

        if (!empty($customer->user_device_token)) {
            $ret =send_single_notification(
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
                    "history_id" => (string) $history_id,
                    "imageURL" => "",
                ]
            );
            printr($ret);
        }
        return 0;
    }
}
