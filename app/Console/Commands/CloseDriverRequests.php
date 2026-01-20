<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use DB;
use App\Models\OrderModel;
use App\Models\OrderStatusHistroy;
use App\Models\OrderProductsModel;
use App\Models\User;
use App\Models\DriverCloseOrderRequests;
use App\Models\UserDeligateServices;
use App\Models\DriverAllotedOrders;
class CloseDriverRequests extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'close_driver:requests {id}';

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
        $requestData = DriverCloseOrderRequests::find($id);
        if($requestData){
            if($requestData->type != 3){
                    $order =  OrderModel::find($requestData->order_id);
                    DB::beginTransaction();
                    try{
                        //printr($order);
                        $item = OrderModel::find($order->order_id);
                        if(!in_array($item->status,[config("global.order_status_delivered"),config("global.order_status_cancelled"),config("global.order_status_returned"),config("global.order_status_rejected")])){
                            $item->status = config("global.order_status_delivered");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();
                        
                        
            
                            $order_history =  new OrderStatusHistroy();
                            $order_history->order_id  = $item->order_id;
                            $order_history->order_status = $item->status;
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            echo $order->type;
                            $ord_type=$order->type;
                            if($ord_type== 0){
                                $ord_type=1;
                            }
                            $driver_alloted = DriverAllotedOrders::where(['order_id'=>$order->order_id,'order_type'=>$ord_type,'driver_id'=>$order->driver_id])->get();
                            printr($driver_alloted->toArray());
                            if($driver_alloted->count() > 0){
                                $driver_alloted = $driver_alloted->first();
                                
                                $driver_order = DriverAllotedOrders::find($driver_alloted->id);
                                $driver_order->order_status = 4;
                                $driver_order->updated_at = gmdate('Y-m-d H:i:s');
                                $driver_order->save();
                                
                                $driver_user = User::find($driver_order->driver_id);
                                $driver_user->hide_profile = 0;
                                $driver_user->save();
                            }
                            DB::commit();
                            $status = "1";
                           echo  $message = "Order Closed Successfully";
                            
                             //$capture = Paypage::capture($item->transaction_ref,$item->invoice_id,$item->grand_total,'Order complete for '.$item->invoice_id); 
                            //  if($item->payment_mode == PAYMENT_TYPE_CARD){
                                
                            //     $wallet_amount_used = $item->grand_total;
                            //     if ($wallet_amount_used > 0) {
                            //         $users = User::find($item->user_id);
                            //         if ($users) {
                            //             $w_data = [
                            //                 'user_id' => $users->id,
                            //                 'wallet_amount' => $wallet_amount_used,
                            //                 'pay_type' => 'credit',
                            //                 'description' => 'Refund for the order #'.$item->invoice_id,
                            //             ];
                            //             if (wallet_history($w_data)) {
                            //                 $users->wallet_amount = $users->wallet_amount + $wallet_amount_used;
                            //                 $users->save();
                            //             }
                            //         }
                            //     }
                            //  }else if($item->payment_mode == PAYMENT_TYPE_WALLET){
                            //      $wallet_amount_used = $item->grand_total;
                            //     if ($wallet_amount_used > 0) {
                            //         $users = User::find($item->user_id);
                            //         if ($users) {
                            //             $w_data = [
                            //                 'user_id' => $users->id,
                            //                 'wallet_amount' => $wallet_amount_used,
                            //                 'pay_type' => 'credit',
                            //                 'description' => 'Refund for the order #'.$item->invoice_id,
                            //             ];
                            //             if (wallet_history($w_data)) {
                            //                 $users->wallet_amount = $users->wallet_amount + $wallet_amount_used;
                            //                 $users->save();
                            //             }
                            //         }
                            //     }
                            //  }
                             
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
                        }else{
                            echo "already processed";
                        }
                    }catch(\Exception $e){
                        DB::rollback();
                        echo $message = "Transaction Faild: ".$e->getMessage();
                    }
            }else{
                $order =  UserDeligateServices::find($requestData->order_id);
                DB::beginTransaction();
                try{
                   
                    
                            
                    $item = UserDeligateServices::find($order->id);
                    if(!in_array($item->service_status,[config("global.deligate_status_rejected"),config("global.deligate_status_delivered"),config("global.deligate_status_cancelled"),config("global.deligate_status_auto_rejected")]) ){
                                    
                            $item = UserDeligateServices::find($order->id);
                            $item->service_status = config("global.deligate_status_delivered");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();
                            
                            $driver_alloted = DriverAllotedOrders::where(['order_id'=>$order->id,'order_type'=>3,'driver_id'=>$order->driver_id])->get();
                            if($driver_alloted->count() > 0){
                                $driver_alloted = $driver_alloted->first();
                                
                                $driver_order = DriverAllotedOrders::find($driver_alloted->id);
                                $driver_order->order_status = 4;
                                $driver_order->updated_at = gmdate('Y-m-d H:i:s');
                                $driver_order->save();
                            }
        
                            DB::commit();
                            $status = "1";
                            $message = "Subscription Completed Successfully";
                            // if($item->payment_method == PAYMENT_TYPE_CARD){
                                
                            //     $wallet_amount_used = $item->grand_total;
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
            }
        }
        return 0;
    }
}
