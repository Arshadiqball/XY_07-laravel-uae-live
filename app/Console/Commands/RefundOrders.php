<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use DB;
use App\Models\OrderModel;
use App\Models\OrderStatusHistroy;
use App\Models\OrderProductsModel;
use App\Models\User;

class RefundOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'refund:orders {order_id}';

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
        $order =  OrderModel::find($order_id);
        DB::beginTransaction();
        try{
            sleep(config('global.order_reject_time_second'));
            //printr($order);
            $item = OrderModel::find($order->order_id);
            if($item->status == config("global.order_status_pending")){
                $item->status = config("global.order_status_rejected");
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();
            
            

                $order_history =  new OrderStatusHistroy();
                $order_history->order_id  = $item->order_id;
                $order_history->order_status = $item->status;
                $order_history->created_at = gmdate('Y-m-d H:i:s');
                $order_history->updated_at = gmdate('Y-m-d H:i:s');
                $order_history->save();
                DB::commit();
                $status = "1";
               echo  $message = "Order Rejected Successfully";
                
                 //$capture = Paypage::capture($item->transaction_ref,$item->invoice_id,$item->grand_total,'Order complete for '.$item->invoice_id); 
                 if($item->payment_mode == PAYMENT_TYPE_CARD){
                    $paytab_input = array(
                        "profile_id"=>(string)config('global.paytab_profile_id')  ,
                        "tran_type"=> "refund",
                        "tran_class"=> "ecom",
                        "cart_id"=>$item->invoice_id,
                        "cart_currency"=> (string)config('global.default_currency_code'),
                        "cart_amount"=>$item->grand_total,
                        "cart_description"=> 'Order complete for '.$item->invoice_id,
                        "tran_ref"=>$item->transaction_ref
                    );
                    $resp = paytab_init($paytab_input);
                 
                     $item = OrderModel::find($order->order_id);
                     $item->payment_response_data = $resp;
                    $item->updated_at = gmdate('Y-m-d H:i:s');
                    $item->save();
                 }else if($item->payment_mode == PAYMENT_TYPE_WALLET){
                     $wallet_amount_used = $item->grand_total;
                    if ($wallet_amount_used > 0) {
                        $users = User::find($item->user_id);
                        if ($users) {
                            $w_data = [
                                'user_id' => $users->id,
                                'wallet_amount' => $wallet_amount_used,
                                'pay_type' => 'credit',
                                'description' => 'Refund for the order #'.$item->invoice_id,
                            ];
                            if (wallet_history($w_data)) {
                                $users->wallet_amount = $users->wallet_amount + $wallet_amount_used;
                                $users->save();
                            }
                        }
                    }
                 }
                 $users = User::find($item->store_id);
                 $users->consicutive_reject_counter= $users->consicutive_reject_counter+1;
                 $users->save();
                 
                 if($users->consicutive_reject_counter >= config('global.order_reject_count')){
                     //$users->user_access_token = '';
                     //$users->user_device_token = '';
                     //$users->active = 0;
                     $users->hide_profile = 1;
                     $users->save();
                 }
                 if($item->type == 1){
                     sendStatusNotification($item->order_id);
                 }else{
                    if( config('global.server_mode') == 'local'){
                        \Artisan::call('send_status_nottification:order '.$item->order_id);
                        //\Artisan::call('send_status_nottification:seller '.$item->order_id);
                    }else{
                        exec("php ".base_path()."/artisan send_status_nottification:order ".$item->order_id." > /dev/null 2>&1 & ");  
                        //exec("php ".base_path()."/artisan send_status_nottification:seller ".$item->order_id." > /dev/null 2>&1 & ");
                    }
                 }
            }
        }catch(\Exception $e){
            DB::rollback();
            echo $message = "Transaction Faild: ".$e->getMessage();
        }
        return 0;
    }
}
