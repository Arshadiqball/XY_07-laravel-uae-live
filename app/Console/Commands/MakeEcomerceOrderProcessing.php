<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OrderModel;
use App\Models\OrderProductsModel;
use App\Models\OrderStatusHistroy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Coupons;
use App\Models\CartFood;
use App\Models\UserAdress;
use App\Models\CouponHistory;
use App\Models\PaymentReport;
use App\Models\UserDeligateServices;
use App\Models\DriverAllotedOrders;


class MakeEcomerceOrderProcessing extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make_ecom_order:processing {order_id}';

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
        $order = OrderModel::where([
            'order_id' => $order_id,
        ])->first();
        
        //sleep(60);
        
        if($order->scheduled_date == ""){
            sleep(60);
           
        }else{
            exit;
        }

        

        DB::beginTransaction();
        try {
            $item = OrderModel::find($order_id);
            if($order->status == config('global.order_payment_completed')){
                $item->status = config("global.order_status_ready_for_delivery");
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->order_otp = generate_otp(3);
                $item->save();
    
                $order_history =  new OrderStatusHistroy();
                $order_history->order_id  = $item->order_id;
                $order_history->order_status = $item->status;
                $order_history->created_at = gmdate('Y-m-d H:i:s');
                $order_history->updated_at = gmdate('Y-m-d H:i:s');
                $order_history->save();
                DB::commit();
                $status = "1";
                $message = "Order Status Changed to Ready For Delivery.";
                if( config('global.server_mode') == 'local'){
                    \Artisan::call('send_status_nottification:order '.$item->order_id);
                    \Artisan::call('send_status_nottification:driver '.$item->order_id);
                }else{
                    exec("php ".base_path()."/artisan send_status_nottification:order ".$item->order_id." > /dev/null 2>&1 & ");  
                    exec("php ".base_path()."/artisan send_status_nottification:seller ".$item->order_id." > /dev/null 2>&1 & ");  
                    //exec("php ".base_path()."/artisan send_status_nottification:driver ".$item->order_id." > /dev/null 2>&1 & ");  
                    exec("php ".base_path()."/artisan assign_driver:order ".$item->order_id." ecomerce > /dev/null 2>&1 & ");  
                }
            }
                            
            

            

            
            echo "ss";
        } catch (\Throwable $th) {
            DB::rollBack();

            $status = "0";
            echo $message = $th->getMessage();
            $errors = [];
        }
        
        return 0;
    }
}
