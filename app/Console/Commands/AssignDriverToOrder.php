<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DriverAllotedOrders;
use App\Models\User;
use App\Models\OrderModel;
use App\Models\UserDeligateServices;
use Kreait\Firebase\Contract\Database;
use DB;

class AssignDriverToOrder extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assign_driver:order {order_id} {order_type}';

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
        $order_type = $this->argument("order_type");
        $order_id   = $this->argument("order_id");
        $this->selectDriver($order_id,$order_type);
        
        return 0;
    }
    

    public function selectDriver($order_id,$order_type){
        $last_fetched_driver_user_id = 0;
        if($order_id < 1334 && $order_type != 'deligate'){
            return 1; exit;
        }
        if($order_type == 'ecomerce'){
            $d_type = 1;
        }elseif($order_type == 'deligate'){
            $d_type = 3;
        }elseif($order_type == 'food'){
            $d_type = 1;
        }
        $v_types=[];
        sleep(15);
        $check = DriverAllotedOrders::where(['order_id'=>$order_id,'order_type'=>$d_type])->whereIn('order_status',[config('global.driver_alloted_order_status_accepted'),config('global.driver_alloted_order_status_completed')])->get();
        //printr($check->toArray());
        if($check->count() > 0){
            echo "driver accepted";
            return true; exit;
        }
        $latitude = '';
        $longitude = '';
        $d_type = 1;
        $customer_user_id = 0;
        DB::beginTransaction();
        if($order_type == 'ecomerce'){
            $d_type = 1;
            $order = OrderModel::with(['store','store.location_data'])->where('order_id', $order_id)->get();
            if($order->count() > 0){
                $order = $order->first();
                $customer_user_id = $order->user_id;
                $deligate_id = $order->request_deligate;
                if( $order->request_deligate != OWN_DELIGATE_ID && $order->status=3 ){
                    if($order->push_counter <= 10){
                    $latitude = round($order->store->location_data->lattitude,8);
                    $longitude = round($order->store->location_data->longitude,8);
                    }else{
                        echo "no lat no long";
                        return true; exit;
                    }
                }
                
                if($order->request_deligate == 2){
                    echo "own pickup"; exit;
                }
                
            }
        }elseif($order_type == 'deligate'){
            $d_type = 3;
            $order = UserDeligateServices::where('id', $order_id)->get();
            if($order->count() > 0){
                $order = $order->first();
                $customer_user_id = $order->user_id;
                $deligate_id = $order->mode_of_delivery;
                $v_types = [4,5];
                if($order->deligate_service_id	== 3 || $order->deligate_service_id	== 4){
                    $v_types = [6,3];
                }
                
                
                    if($order->push_counter <= 10){
                        $latitude = round($order->pickup_lattitude,8);
                        $longitude = round($order->pickup_longitude,8);
                    }else{
                        echo "push limit";
                        return true; exit;
                    }
                
                
            }
        }elseif($order_type == 'food'){
            $d_type = 1;
            $order = OrderModel::with(['store','store.location_data'])->where('order_id', $order_id)->get();
            if($order->count() > 0){
                $order = $order->first();
                $customer_user_id = $order->user_id;
                $deligate_id = $order->request_deligate;
                
                if( $order->status=3 ){
                    if($order->push_counter <= 10){
                    $latitude = round($order->store->location_data->lattitude,8);
                    $longitude = round($order->store->location_data->longitude,8);
                    }else{
                        echo "food no lat no long";
                        return true; exit;
                    }
                }
                if($order->request_deligate == 2){
                    echo "own pickup"; exit;
                }
                
            }
        }
        $more_usrs = 1;
        if($latitude != '' && $longitude != ''){
            // $haversine = "(
            //     6371 * acos(cos(radians(" . $latitude . "))
            //                 * cos(radians(lattitude::float))
            //                 * cos(radians(longitude::float) - radians(" . $longitude . "))
            //                 + sin(radians(" .$latitude. "))
            //                 * sin(radians(lattitude::float)))
            // )";
           \DB::enableQueryLog();
            
            
            //     $users = User::select(["users.*",\DB::raw("6371 * acos(cos(radians(" . $latitude . "))
            //                     * cos(radians(driver_lattitude::float))
            //                     * cos(radians(driver_longitude::float) - radians(" . $longitude . "))
            //                     + sin(radians(" .$latitude. "))
            //                     * sin(radians(driver_lattitude::float))) AS distance")])
            //     //->selectRaw("$haversine AS distance")
            //     ->whereNotIn('users.id',DriverAllotedOrders::where(['order_status'=>config('global.driver_alloted_order_status_pending')])->select('driver_id'))
            //     ->whereNotIn('users.id',DriverAllotedOrders::where(['order_id'=>$order_id])->select('driver_id'))
            //     ->whereNotIn('users.id',DriverAllotedOrders::where(['order_status'=>config('global.driver_alloted_order_status_accepted')])->select('driver_id'))
            //     ->where('users.id','!=',$customer_user_id)
            //     ->where(['user_type_id'=>DRIVER_USER_TYPE_ID,'hide_profile'=>0,'is_notifiable'=>1,'driver_verified'=>1,'active'=>1])->join('user_vehicle','user_vehicle.user_id','users.id');
            //     if($deligate_id == 5 || $deligate_id == 4){
            //         $users=$users->whereIn('vehicle_type',[5,4]);
            //     }else{
            //         $users=$users->whereIn('vehicle_type',[3,6]);
            //     }
            //     //$users=$users->where(['vehicle_type'=>$deligate_id]);
            
            // $users=$users->where('driver_lattitude','!=',NUll);
            // $users=$users->where('driver_lattitude','!=',0);
            // $users=$users->where('user_access_token','!=',NULL);
            // $users=$users->where('user_device_token','!=','');
            // echo $users->orderby("distance", "asc")->get()->count();
            // printr($users->orderby("distance", "asc")->get()->toArray());
            // //dd(DB::getQueryLog());
            // $users=$users->orderby("distance", "asc")
            // ->limit(1)
            // ->get();
            
            $distanceQuery = User::select([
                        'users.id',
                        \DB::raw("6371 * acos(cos(radians(" . $latitude . "))
                        * cos(radians(driver_lattitude::float))
                        * cos(radians(driver_longitude::float) - radians(" . $longitude . "))
                        + sin(radians(" . $latitude . "))
                        * sin(radians(driver_lattitude::float))) AS distance")
                    ])
                    ->whereNotIn('users.id', DriverAllotedOrders::where(['order_status' => config('global.driver_alloted_order_status_pending')])->select('driver_id'))
                    ->whereNotIn('users.id', DriverAllotedOrders::where(['order_status' => config('global.driver_alloted_order_status_accepted')])->select('driver_id'))
                    
                    ->where('users.id', '!=', $customer_user_id)
                    ->where([
                        'user_type_id' => DRIVER_USER_TYPE_ID,
                        'hide_profile' => 0,
                        'is_notifiable' => 1,
                        'driver_verified' => 1,
                        'active' => 1
                    ])
                    ->whereNotNull('driver_lattitude')
                    ->where('driver_lattitude', '!=', 0)
                    ->whereNotNull('user_access_token')
                    ->where('user_device_token', '!=', '')
                    ->join('user_vehicle', 'user_vehicle.user_id', 'users.id');

            if ($deligate_id == 5 || $deligate_id == 4) {
                $distanceQuery = $distanceQuery->whereIn('vehicle_type', [5, 4]);
            } else {
                $distanceQuery = $distanceQuery->whereIn('vehicle_type', [3, 6]);
            }
        
            // Use a derived table to filter by distance and join to get full user details
            $users = \DB::table(\DB::raw("({$distanceQuery->toSql()}) as distance_table"))
                        ->mergeBindings($distanceQuery->getQuery())  // Bind parameters from the subquery
                        ->where('distance', '<=', 5000000)  // Filter by 50 km radius
                        ->join('users', 'users.id', '=', 'distance_table.id') // Join to get complete user info
                        ->orderBy('distance', 'asc')
                        ->limit(1)
                        ->get();
            
            if($users->count() > 0){
                $customer = $users->first();
                echo $customer->name."---";
                $check = DriverAllotedOrders::where(['order_id'=>$order_id,'order_status'=>config('global.driver_alloted_order_status_pending')])->get();
                if($check->count() > 0){
                    DriverAllotedOrders::where(['order_id'=>$order_id,'order_status'=>config('global.driver_alloted_order_status_pending')])->update(['order_status'=>config('global.driver_alloted_order_status_no_response'),'updated_at'=>gmdate('Y-m-d H:i:s')]);
                }
                    $allote = new DriverAllotedOrders();
                    $allote->driver_id = $last_fetched_driver_user_id = $customer->id;
                    $allote->order_id  = $order_id;
                    $allote->order_type = $d_type;
                    $allote->order_status = config('global.driver_alloted_order_status_pending');
                    $allote->created_at = gmdate('Y-m-d H:i:s');
                    $allote->updated_at = gmdate('Y-m-d H:i:s');
                    $allote->save();
                    DB::commit();
                    $action='push sent to driver '.$customer->id.' for order '.$order_id;
                    file_put_contents('driver_push_log.txt', $action."\r ",FILE_APPEND);
                    
                    if($order_type == 'ecomerce'){
                        $title = 'New Order';
                        $description = "You have a new order #".$order->invoice_id." ";
                        $ntype = 'driver_new_order';
                        
                    }elseif($order_type == 'deligate'){
                        $title = 'New Order';
                        $description = "You have a new request #".$order->service_invoice_id." ";
                        $ntype = 'deligate_new_order_driver';
                    }elseif($order_type == 'food'){
                        $title = 'New Order';
                        $description = "You have a new order #" . $order->invoice_id . " ";
                        $ntype = 'food_driver_new_order';
                    }

                    $notification_id = time();
                    if (!empty($customer->firebase_user_key)) {
                        $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                            "title" => $title,
                            "description" => $description,
                            "notificationType" => $ntype,
                            "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                            "orderId" => (string) $order_id,
                            "invoiceId" => (string) $order->invoice_id,
                            "url" => "",
                            "imageURL" => '',
                            "read" => "0",
                            "seen" => "0",
                        ];
                        $this->database->getReference()->update($notification_data);
                    }

                    if (!empty($customer->user_device_token)) {
                        send_single_notification($customer->user_device_token, [
                            "title" => $title,
                            "body" => $description,
                            "icon" => 'myicon',
                            "sound" => 'default',
                            "click_action" => "EcomNotification"],
                            ["type" => $ntype,
                                "notificationID" => $notification_id,
                                "orderId" => (string) $order_id,
                                "invoiceId" => (string) $order->invoice_id,
                                "imageURL" => "",
                            ]);
                    }

                    if($order_type == 'ecomerce'){
                        $item = OrderModel::find($order_id);
                        echo $item->push_counter = $item->push_counter + 1;
                        $item->save();
                    }elseif($order_type == 'deligate'){
                        $item = UserDeligateServices::find($order_id);
                        echo $item->push_counter = $item->push_counter + 1;
                        $item->save();
                    }elseif($order_type == 'food'){
                        $item = OrderModel::find($order_id);
                        echo $item->push_counter = $item->push_counter + 1;
                        $item->save();
                    }
            }else{
                $more_usrs = 0;
                echo "no driver";
            }
        }

        if($order_type == 'ecomerce'){
            $orderData = OrderModel::find($order_id);
        }elseif($order_type == 'food'){
            $orderData = OrderModel::find($order_id);
        }elseif($order_type == 'deligate'){
            $orderData = UserDeligateServices::find($order_id);
        }
        
        $user_id=$orderData->user_id;
        if($orderData->push_counter <= 10 && $more_usrs == 1){
            echo "reached more top";
            if($order_type == 'deligate'){
                
                    sleep(25);
                    $this->hide_last_driver($order_id,$order_type);
                    sleep(5);
                    $this->selectDriver($order_id,$order_type);
                
            }else{
                if($orderData->status == 3){
                    sleep(30);
                    $this->hide_last_driver($order_id,$order_type);
                    
                    $this->selectDriver($order_id,$order_type);
                }
            }
            
        }else{
            echo "reached else";
            DB::beginTransaction();
            sleep(15);
            $this->hide_last_driver($order_id,$order_type);
            if($order_type == 'ecomerce'){
                $orderData = OrderModel::find($order_id);
                if($orderData->status == config('global.order_status_ready_for_delivery')){
                    $orderData->status = config('global.order_status_rejected');
                    $orderData->updated_at = gmdate('Y-m-d H:i:s');
                    $orderData->save();
                    exec("php ".base_path()."/artisan send_status_nottification:order ".$orderData->order_id." > /dev/null 2>&1 & ");
                    $payamount = $orderData->grand_total;
                    $user = User::find($orderData->user_id);
                    if ($user !== null) {
                        $user->wallet_amount = $user->wallet_amount + $payamount;
                        if ($user->save()) {
                            $data = [
                                'user_id' => $user_id,
                                'wallet_amount' => $payamount,
                                'pay_type' => 'credited',
                                'pay_method' => 0,
                                'description' => 'Order refund for #'.$orderData->invoice_id,
                            ];
    
                            wallet_history($data);
                        }
                    }
                }
            }elseif($order_type == 'food'){
                $orderData = OrderModel::find($order_id);
                if($orderData->status == config('global.order_status_ready_for_delivery')){
                    $orderData->status = config('global.order_status_rejected');
                    $orderData->updated_at = gmdate('Y-m-d H:i:s');
                    $orderData->save();
                    exec("php ".base_path()."/artisan send_status_nottification:order ".$orderData->order_id." > /dev/null 2>&1 & ");
                    sendSellerStatusNotification($orderData->order_id);
                    $payamount = $orderData->grand_total;
                    $user = User::find($orderData->user_id);
                    if ($user !== null) {
                        $user->wallet_amount = $user->wallet_amount + $payamount;
                        if ($user->save()) {
                            $data = [
                                'user_id' => $user_id,
                                'wallet_amount' => $payamount,
                                'pay_type' => 'credited',
                                'pay_method' => 0,
                                'description' => 'Order refund for #'.$orderData->invoice_id,
                            ];
    
                            wallet_history($data);
                        }
                    }
                }
            }elseif($order_type == 'deligate'){
                $orderData = UserDeligateServices::find($order_id);
                if($orderData->service_status == config('global.deligate_status_waiting_for_confirmation')){
                    $orderData->service_status	 = config('global.deligate_status_rejected');
                    $orderData->updated_at = gmdate('Y-m-d H:i:s');
                    $orderData->save();
                    exec("php ".base_path()."/artisan send_deligate_request_notification:user ".$orderData->id." > /dev/null 2>&1 & ");
                    $payamount = $orderData->grand_total;
                    $user = User::find($orderData->user_id);
                    // if ($user !== null) {
                    //     $user->wallet_amount = $user->wallet_amount + $payamount;
                    //     if ($user->save()) {
                    //         $data = [
                    //             'user_id' => $orderData->user_id,
                    //             'wallet_amount' => $payamount,
                    //             'pay_type' => 'credited',
                    //             'pay_method' => 0,
                    //             'description' => 'Order refund for #'.$orderData->service_invoice_id,
                    //         ];
    
                    //         wallet_history($data);
                    //     }
                    // }
                }
            }
            $last_alloted_order = DriverAllotedOrders::where(['order_status'=>0,'order_id'=>$order_id])->orderBy('id','desc')->get();
            if($last_alloted_order->count() > 0){
                
                $last_alloted_order = $last_alloted_order->first();
                $item = DriverAllotedOrders::find($last_alloted_order->id);
                $item->order_status = 3;
                $item->save();
            }
            DB::commit();
        }
        
    }
    
    public function hide_last_driver($order_id,$order_type){
        echo "hiding....";
        if($order_type == 'ecomerce'){
            $d_type = 1;
        }elseif($order_type == 'deligate'){
            $d_type = 3;
        }elseif($order_type == 'food'){
            $d_type = 1;
        }
        $rejected_drivers = DriverAllotedOrders::where(['order_id'=>$order_id,'order_type'=>$d_type,'order_status'=>config('global.driver_alloted_order_status_pending'),'is_hide_profile_done'=>0])->select(['*'])->orderBy('id','desc')->limit(1)->get();
        printr($rejected_drivers->toArray());
        if($rejected_drivers->count() > 0){
            $driver = $rejected_drivers->first();
            User::where('id','=',$driver->driver_id)->update(['hide_profile'=>1]);
            $alloted_item = DriverAllotedOrders::find($driver->id);
            $alloted_item->is_hide_profile_done = 1;
            $alloted_item->save();
            $action='hide push sent to driver '.$driver->id.' for order '.$order_id;
            file_put_contents('driver_push_log.txt', $action."\r ",FILE_APPEND);
            sleep(19);
            // $driver_ids = array_column($rejected_drivers->toArray(),'driver_id');
            // User::whereIn('id',$driver_ids)->update(['hide_profile'=>1]);
            
            $customer = User::find($driver->driver_id);
                        $title = 'Profile Auto hidden';
                        $description = "Your profile is automaticly hidden since you have rejected one order. turn on for getting new orders";
                        $ntype = 'profile_auto_hidden';
                

                    $notification_id = time();
                    if (!empty($customer->firebase_user_key)) {
                        $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                            "title" => $title,
                            "description" => $description,
                            "notificationType" => $ntype,
                            "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                            "driverId" => (string) $customer->id,
                            "url" => "",
                            "imageURL" => '',
                            "read" => "0",
                            "seen" => "0",
                        ];
                        $this->database->getReference()->update($notification_data);
                    }

                    if (!empty($customer->user_device_token)) {
                        send_single_notification($customer->user_device_token, [
                            "title" => $title,
                            "body" => $description,
                            "icon" => 'myicon',
                            "sound" => 'default',
                            "click_action" => "EcomNotification"],
                            ["type" => $ntype,
                                "notificationID" => $notification_id,
                                "driverId" => (string) $customer->id,
                                "imageURL" => "",
                            ]);
                    }
            echo "hiding complete....";
        }
    }
}
