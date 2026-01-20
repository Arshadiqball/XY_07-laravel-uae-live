<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\ActivityType;
use App\Models\PaymentReport;
use App\Models\ReservationBooking;
use App\Models\ReservationProduct;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\ReservationSellerRating;
use App\Models\ReservationProductRating;
use Illuminate\Support\Facades\Validator;
use App\Models\ReservationBookingHotelDetail;

class RefundReservationHotel extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'refund:hotel {order_id} {type}';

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
        $type = $this->argument('type');
        $order =  ReservationBooking::find($order_id);
        DB::beginTransaction();
        try{
           
            //printr($order);
            $item = ReservationBooking::find($order->id);
            $on_sleep= 0;
            if($item->status == config("global.booking_status_waiting_for_confirmation")){
                $on_sleep = 1;
                 sleep(config('global.order_reject_time_second'));
            }
            $item = ReservationBooking::find($order->id);
            if($item->status == config("global.booking_status_waiting_for_confirmation") ||  ( $item->status == config("global.booking_status_rejected") && $on_sleep == 0 ) ){
                $item->status = config("global.booking_status_rejected");
                $item->updated_at = gmdate('Y-m-d H:i:s');
                $item->save();
            
            

                DB::commit();
                $status = "1";
                $message = "Service Rejected Successfully";
                if($type == 'hotel'){
                    sendReservationStatusNotification($order->id, ReservationBooking::BookingNameHotel);
                    sendSellerReservationStatusNotification($order->id, ReservationBooking::BookingNameHotel);
                }
                if($type == 'ground'){
                    sendReservationStatusNotification($order->id, ReservationBooking::BookingNameGround);
                    sendSellerReservationStatusNotification($order->id, ReservationBooking::BookingNameGround);
                }
                if($type == 'chalet'){
                    exec("php " . base_path() . "/artisan chalet_management_booking:management " . $order->id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan chalet_user_booking:user " . $order->id . " > /dev/null 2>&1 & ");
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
                        "cart_id"=>$item->booking_id,
                        "cart_currency"=> (string)config('global.default_currency_code'),
                        "cart_amount"=>$item->total_amount,
                        "cart_description"=> 'Order complete for '.$item->booking_id,
                        "tran_ref"=>$item->transaction_ref
                    );
                    $resp = paytab_init($paytab_input);
                 
                     $item = ReservationBooking::find($order->id);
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
                                'description' => 'Refund for the order '.$item->booking_id,
                            ];
                            if (wallet_history($w_data)) {
                                $users->wallet_amount = $users->wallet_amount + $wallet_amount_used;
                                $users->save();
                            }
                        }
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
