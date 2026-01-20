<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DriverAllotedOrders;
use App\Models\OrderModel;
use App\Models\UserDeligateServices;

class CloseDriverOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'close_driver:order';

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
        $date = gmdate("Y-m-d H:i:s");
        $time = strtotime($date);
        $time = $time - (60 * 60);
        $date = date("Y-m-d H:i:s", $time);
        $list = DriverAllotedOrders::where('created_at','<=',$date)->where(['order_status'=>config('global.driver_alloted_order_status_pending')])->get();
        foreach($list as $key){
            if($key->order_type==3){
                $order=UserDeligateServices::find($key->order_id);
                
                $item = DriverAllotedOrders::find($key->id);
                if($order->service_status == config('global.deligate_status_delivered')){
                    $item->order_status =config('global.driver_alloted_order_status_completed');
                }else{
                    $item->order_status =config('global.driver_alloted_order_status_no_response');
                }
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();
            }else{
                
                $order=OrderModel::find($key->order_id);
                
                $item = DriverAllotedOrders::find($key->id);
                if($order->status == config('global.order_status_delivered')){
                    $item->order_status =config('global.driver_alloted_order_status_completed');
                }else{
                    $item->order_status =config('global.driver_alloted_order_status_no_response');
                }
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();
            }
        }
        
        $list = DriverAllotedOrders::where('created_at','<=',$date)->where(['order_status'=>config('global.driver_alloted_order_status_accepted')])->get();
        foreach($list as $key){
            if($key->order_type==3){
                $order=UserDeligateServices::find($key->order_id);
                
                if($order->service_status == config('global.deligate_status_delivered')){
                    $item = DriverAllotedOrders::find($key->id);
                    $item->order_status =config('global.driver_alloted_order_status_completed');
                    $item->updated_at = gmdate('Y-m-d H:i:s');
                    $item->save();
                }
                    
            }else{
                
                $order=OrderModel::find($key->order_id);
                echo $key->order_id;
                if($order->status == config('global.order_status_delivered')){
                    $item = DriverAllotedOrders::find($key->id);
                    $item->order_status =config('global.driver_alloted_order_status_completed');
                    $item->updated_at = gmdate('Y-m-d H:i:s');
                    $item->save();
                }
                    
            }
        }
        return 0;
    }
}
