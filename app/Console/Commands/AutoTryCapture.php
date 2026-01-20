<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OrderModel;
use App\Models\ReservationBooking;
use App\Models\GymSubscription;
use App\Models\ServiceRequest;
class AutoTryCapture extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auto_capture:charge';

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
        $list = OrderModel::where(['charge_status'=>0,'status'=>config('global.order_status_delivered')])->where('o_tab_auth_id','!=','')->get();
        foreach($list as $item){
            if($item->oder_type==0){
            exec("php ".base_path()."/artisan create_charge:ecomerce ".$item->order_id." > /dev/null 2>&1 & ");
            }else{
                exec("php ".base_path()."/artisan create_charge:food ".$item->order_id." > /dev/null 2>&1 & ");
            }
        }
        echo "order";
        printr($list->toArray());
        
        
        
        $list = ReservationBooking::where(['charge_status'=>0,'status'=>config('global.booking_status_completed')])->where('o_tab_auth_id','!=','')->get();
        foreach($list as $booking){
            if($booking->activity_type_id == 6){
                    //chalet
                    
                    exec("php " . base_path() . "/artisan create_charge:chalet " . $booking->id . " > /dev/null 2>&1 & ");
                }
                if($booking->activity_type_id == 3){
                    //ground
                    
                    exec("php ".base_path()."/artisan create_charge:ground ".$booking->id." > /dev/null 2>&1 & ");
                }
                if($booking->activity_type_id == 4){
                    //HOtel
                    
                    exec("php ".base_path()."/artisan create_charge:hotel ".$booking->id." > /dev/null 2>&1 & ");
                }
            
        }
        echo "reservation";
        printr($list->toArray());
        
        
        $list = GymSubscription::where(['charge_status'=>0,'subscription_status'=>config('global.gym_status_completed')])->where('o_tab_auth_id','!=','')->get();
        foreach($list as $item){
            exec("php " . base_path() . "/artisan create_charge:gym " . $item->id . " > /dev/null 2>&1 & ");
        }
        
        echo "gym";
        printr($list->toArray());
        
        
        $list = ServiceRequest::where(['charge_status'=>0,'status'=>config('global.service_service_completed')])->where('o_tab_auth_id','!=','')->get();
        foreach($list as $item){
            exec("php " . base_path() . "/artisan create_charge:gym " . $item->id . " > /dev/null 2>&1 & ");
        }
        
        echo "serivce reqe";
        printr($list->toArray());
        return 0;
    }
}
