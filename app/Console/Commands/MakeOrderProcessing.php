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

class MakeOrderProcessing extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'make_order:processing {order_id}';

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
        $order = OrderModel::foodProductsOnly()->where([
            'order_id' => $order_id,
        ])->first();
        
        if($order->scheduled_date == ""){
            sleep(60);
           
        }else{
            exit;
        }

        

        DB::beginTransaction();
        try {
            $order = OrderModel::find($order_id);
            if($order->status == config('global.order_payment_completed')){
            
                $order->status= config('global.order_status_ready_for_delivery');
                $order->order_otp = generate_otp(3);
                $order->save();
                // $order->update([
                //     'status' => config('global.order_status_ready_for_delivery'),
                //     'order_otp' => generate_otp(3),
                // ]);
    
                $o_data['order_id'] = $order->order_id;
                $o_data['invoice_id'] = $order->invoice_id;
                $status = "1";
                $message = "Order Status changed Successfully";
                DB::commit();
                if($order->request_deligate == 2){
                    exec("php ".base_path()."/artisan send_status_nottification:order ".$order->order_id." > /dev/null 2>&1 & ");
                    exec("php ".base_path()."/artisan send_status_nottification:seller ".$order->order_id." > /dev/null 2>&1 & ");
                    sendSellerStatusNotification($order->order_id);
                }else{
                    exec("php ".base_path()."/artisan send_status_nottification:order ".$order->order_id." > /dev/null 2>&1 & ");
                    exec("php ".base_path()."/artisan send_status_nottification:seller ".$order->order_id." > /dev/null 2>&1 & ");
                    exec("php ".base_path()."/artisan assign_driver:order ".$order->order_id." food > /dev/null 2>&1 & "); 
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
