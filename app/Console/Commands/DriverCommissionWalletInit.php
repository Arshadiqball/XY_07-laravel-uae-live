<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OrderModel;
use App\Models\User;
use Kreait\Firebase\Contract\Database;

class DriverCommissionWalletInit extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'driver_commission:init {order_id}';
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
        $order = OrderModel::with(['driver'])->where('order_id', $order_id)->get();
        if ( $order->count() > 0 ) {
            $order = $order->first();
            
            $application_fee = 5;
            $d_charge = $order->shipping_charge;
            if($order->delivery_charge <= DELIVERY_MIN_DISTANCE_CHARGE){
                $d_charge = $order->shipping_charge - $application_fee;
            }else{
                $application_fee = ( $order->shipping_charge * 25 ) / 100;
                $d_charge = $order->shipping_charge - $application_fee;
            }

            $payamount = $d_charge;
            
            $item=OrderModel::find($order_id);
            $item->application_fee_deducted_from_delivery_charge = $application_fee;
            $item->save();
            
            
            $user = User::find($order->driver_id);
            if ($user !== null) {
                $user->wallet_amount = $user->wallet_amount + $payamount;
                $user->total_driver_ernings = $user->total_driver_ernings + $payamount;
                if ($user->save()) {
                    $data = [
                        'user_id' => $order->driver_id,
                        'wallet_amount' => $payamount,
                        'pay_type' => 'credited',
                        'pay_method' => 0,
                        'is_earning' => 1,
                        'description' => 'Earnings from order #'.$order->invoice_id,
                    ];

                    if (wallet_history($data)) {
                        $item=OrderModel::find($order_id);
                        $item->is_driver_commission_paid = 1;
                        $item->save();
                        echo "success";
                    }
                }
            }
        }
        return 0;
    }
}
