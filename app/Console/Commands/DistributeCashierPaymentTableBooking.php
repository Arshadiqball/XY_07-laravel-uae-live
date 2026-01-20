<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\UserTableBookings;
use App\Models\SettingsModel;
use App\Models\User;
use App\Models\CasherTransactions;

class DistributeCashierPaymentTableBooking extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'distribut_casher_paymet_table:profit {id}';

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
        $id = $this->argument("id");
        $order = UserTableBookings::where(['id'=>$id])->get()->first();
        if($order){
            if($order->booking_status == config('global.table_booking_status_completed')){
                if($order->casher_user_id > 0){
                    $settings = SettingsModel::first();
                    $casherData = User::find($order->casher_user_id);
                    if($casherData){
                        
                            $commssion = $settings->saudi_casher_commission;
                        
                        $order_item = UserTableBookings::find($order->id);
                        $order_item->cachier_amount = $commssion;
                        $order_item->save();
                        
                        if($commssion > 0){
                            $transaction = new CasherTransactions();
                            $transaction->user_id = $casherData->id;
                            $transaction->type = 'credit';
                            $transaction->amount_type = 'commission';
                            $transaction->amount = $commssion;
                            $transaction->description = "Commission received from table booking #".$order->invoice_id;
                            $transaction->created_at = gmdate('Y-m-d H:i:s');
                            $transaction->updated_at = gmdate('Y-m-d H:i:s');
                            $transaction->save();
                            
                            $casherData->	cachier_total_commissions	= $casherData->	cachier_total_commissions + $commssion;
                            $casherData->cachier_total_profit	= $casherData->cachier_total_profit + $commssion;
                            $casherData->save();
                        }
                        if($order->tip_amount > 0){
                            $transaction = new CasherTransactions();
                            $transaction->user_id = $casherData->id;
                            $transaction->type = 'credit';
                            $transaction->amount_type = 'tip';
                            $transaction->amount = $order->tip_amount;
                            $transaction->description = "Tip amount received from table booking #".$order->invoice_id;
                            $transaction->created_at = gmdate('Y-m-d H:i:s');
                            $transaction->updated_at = gmdate('Y-m-d H:i:s');
                            $transaction->save();
                            
                            $casherData->cachier_total_tips	= $casherData->cachier_total_tips + $order->tip_amount;
                            $casherData->cachier_total_profit	= $casherData->cachier_total_profit + $order->tip_amount;
                            $casherData->save();
                        }
                        
                        $order_item->cacheier_amount_transfer_status = 1;
                        $order_item->save();
                        
                        
                    
                    }
                }
            }
        }
        return 0;
    }
}
