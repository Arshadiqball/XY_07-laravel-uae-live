<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Validator,DB;
use App\Models\DeligateServices;
use App\Models\User;
use App\Models\UserDeligateServices;
use App\Models\UserDeligateServiceImages;
use App\Models\SettingsModel;
use App\Models\DeligateModel;
use App\Models\DriverAllotedOrders;
use App\Models\UserAdress;

class RefundDeligateService extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'refund:deligate {order_id}';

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
        $order_id = $this->argument("order_id");
        $order =  UserDeligateServices::find($order_id);
        DB::beginTransaction();
        try{
           
            //printr($order);
            $item = UserDeligateServices::find($order->id);
            if($item->service_status == config("global.deligate_status_waiting_for_confirmation")){
                 sleep(350);
            }
                    
            $item = UserDeligateServices::find($order->id);
            if($item->service_status == config("global.deligate_status_waiting_for_confirmation")){
                            
                    $item = UserDeligateServices::find($order->id);
                    $item->service_status = config("global.deligate_status_rejected");
                    $item->updated_at = gmdate('Y-m-d H:i:s');
                    $item->save();

                    DB::commit();
                    $status = "1";
                    $message = "Subscription Rejected Successfully";
                    // if($item->payment_method == PAYMENT_TYPE_CARD){
                    //     $paytab_input = array(
                    //         "profile_id"=>(string)config('global.paytab_profile_id')  ,
                    //         "tran_type"=> "refund",
                    //         "tran_class"=> "ecom",
                    //         "cart_id"=>$item->service_invoice_id,
                    //         "cart_currency"=> (string)config('global.default_currency_code'),
                    //         "cart_amount"=>$item->grand_total,
                    //         "cart_description"=> 'Order complete for '.$item->service_invoice_id,
                    //         "tran_ref"=>$item->transaction_ref
                    //     );
                    //     $resp = paytab_init($paytab_input);
                     
                    //      $item = UserDeligateServices::find($order->id);
                    //      $item->payment_response_data = $resp;
                    //     $item->updated_at = gmdate('Y-m-d H:i:s');
                    //     $item->save();
                    //  }else if($item->payment_method == PAYMENT_TYPE_WALLET){
                    //      $wallet_amount_used = $item->grand_total;
                    //     if ($wallet_amount_used > 0) {
                    //         $users = User::find($item->user_id);
                    //         if ($users) {
                    //             $w_data = [
                    //                 'user_id' => $users->id,
                    //                 'wallet_amount' => $wallet_amount_used,
                    //                 'pay_type' => 'credit',
                    //                 'description' => 'Refund for the order #'.$item->service_invoice_id,
                    //             ];
                    //             if (wallet_history($w_data)) {
                    //                 $users->wallet_amount = $users->wallet_amount + $wallet_amount_used;
                    //                 $users->save();
                    //             }
                    //         }
                    //     }
                    //  }
                    //  $users = User::find($item->user_id);
                    //  $users->consicutive_reject_counter= $users->consicutive_reject_counter+1;
                    //  $users->save();
                     
                    //  if($users->consicutive_reject_counte == config('global.order_reject_count')){
                    //      $users->user_access_token = '';
                    //      $users->active = 1;
                    //      $users->user_device_token = '';
                    //      $users->save();
                    //  }
                    if( config('global.server_mode') == 'local'){
                        \Artisan::call('send_deligate_request_notification:user '.$order->id);
                        \Artisan::call('send_deligate_request_notification:driver '.$order->id);
                      }else{
                        exec("php ".base_path()."/artisan send_deligate_request_notification:user ".$order->id." > /dev/null 2>&1 & ");
                        exec("php ".base_path()."/artisan send_deligate_request_notification:driver ".$order->id." > /dev/null 2>&1 & ");
                        
                  }
            }
                
            
            
        }catch(\Exception $e){
            DB::rollback();
            echo $message = "Transaction Faild: ".$e->getMessage();
        }
        return 0;
    }
}
