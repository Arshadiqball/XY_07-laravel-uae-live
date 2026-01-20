<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DriverAllotedOrders;
use App\Models\OrderModel;
use App\Models\UserDeligateServices;

class CloseUncompletedOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'close_uncompleted:order {id}';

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
        $driver_id = $this->argument("id");
        $driver_order_list = OrderModel::where(['driver_id'=>$driver_id,'status'=>config('global.order_status_driver_accepted')])->get()->toArray();
        $order_ids = array_column($driver_order_list,'order_id');
        $list = DriverAllotedOrders::where(['driver_id'=>$driver_id,'order_status'=>config('global.driver_alloted_order_status_completed')])->whereIn('order_id',$order_ids)->get();
        foreach($list as $key){
                $order=OrderModel::find($key->order_id);
                if($key->order_status == config('global.driver_alloted_order_status_completed')){
                    $order->order_status =config('global.order_status_delivered');
                    $order->save();
                }
        }
        return 0;
    }
}
