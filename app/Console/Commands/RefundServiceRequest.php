<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\ServiceRequestImage;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestStatusDescription;
use App\Models\SettingsModel;
use App\Models\UserAdress;
use App\Models\ProviderPackages;
use App\Models\ProviderPackageSubscriptionHistory;
use App\Models\OrderModel;
use App\Models\ReservationSellerRating;
use App\Models\UserDeligateServices;
use App\Models\UserTableBookings;
use App\Models\ReservationProductRating;
use App\Models\GymSubscription;
use DB,Validator;

class RefundServiceRequest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'refund:service_request {order_id}';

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
        $order =  ServiceRequest::find($order_id);
        DB::beginTransaction();
        try{
           
            //printr($order);
            $item = ServiceRequest::find($order->id);
            if($item->status == config("global.service_status_pending")){
                 sleep(config('global.order_reject_time_second'));
            }
            $item = ServiceRequest::find($order->id);
            if($item->status == config("global.service_status_pending") || $item->status == config("global.service_status_rejected")){
                $item->status = config("global.service_status_rejected");
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();
            
            

                $order_history =  new ServiceRequestStatusDescription();
                $order_history->service_request_id  = $item->id;
                $order_history->status = $item->status;
                $order_history->description = service_status($item->status);
                $order_history->created_at = gmdate('Y-m-d H:i:s');
                $order_history->updated_at = gmdate('Y-m-d H:i:s');
                $order_history->save();
                DB::commit();
                $status = "1";
                $message = "Service Rejected Successfully";
                if (config('global.server_mode') == 'local') {
                    \Artisan::call('service_request:seller ' . $item->id);
                    \Artisan::call('service_request:user ' . $item->id);
                } else {
                    exec("php " . base_path() . "/artisan service_request:seller " . $item->id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan service_request:user " . $item->id . " > /dev/null 2>&1 & ");
                }
                DB::commit();
                $status = "1";
               echo  $message = "Order Rejected Successfully";
                
                 //$capture = Paypage::capture($item->transaction_ref,$item->invoice_id,$item->grand_total,'Order complete for '.$item->invoice_id); 
                 if($item->payment_mode == PAYMENT_TYPE_CARD){
                    $paytab_input = array(
                        "profile_id"=>(string)config('global.paytab_profile_id')  ,
                        "tran_type"=> "refund",
                        "tran_class"=> "ecom",
                        "cart_id"=>$item->service_invoice_id,
                        "cart_currency"=> (string)config('global.default_currency_code'),
                        "cart_amount"=>$item->total_amount,
                        "cart_description"=> 'Order complete for '.$item->service_invoice_id,
                        "tran_ref"=>$item->transaction_ref
                    );
                    $resp = paytab_init($paytab_input);
                 
                     $item = ServiceRequest::find($order->id);
                     $item->payment_response_data = $resp;
                    $item->updated_at = gmdate('Y-m-d H:i:s');
                    $item->save();
                 }else if($item->payment_mode == PAYMENT_TYPE_WALLET){
                     $wallet_amount_used = $item->total_amount;
                    if ($wallet_amount_used > 0) {
                        $users = User::find($item->user_id);
                        if ($users) {
                            $w_data = [
                                'user_id' => $users->id,
                                'wallet_amount' => $wallet_amount_used,
                                'pay_type' => 'credit',
                                'description' => 'Refund for the order #'.$item->service_invoice_id,
                            ];
                            if (wallet_history($w_data)) {
                                $users->wallet_amount = $users->wallet_amount + $wallet_amount_used;
                                $users->save();
                            }
                        }
                    }
                 }
                 $users = User::find($item->user_id);
                 $users->consicutive_reject_counter= $users->consicutive_reject_counter+1;
                 $users->save();
                 
                 if($users->consicutive_reject_counte == config('global.order_reject_count')){
                    //  $users->user_access_token = '';
                    //  $users->user_device_token = '';
                     $users->hide_profile = 1;
                     $users->save();
                 }
                 
            }
        }catch(\Exception $e){
            DB::rollback();
            echo $message = "Transaction Faild: ".$e->getMessage();
        }
        return 0;
    }
}
