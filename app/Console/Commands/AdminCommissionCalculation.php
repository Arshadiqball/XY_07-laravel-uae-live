<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OrderModel;
use App\Models\User;
use App\Models\Commission;

class AdminCommissionCalculation extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'admin:commission {order_id}';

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
        $order_id = $this->argument('order_id');
        $order = OrderModel::where('order_id', $order_id)->first();
        $orderAmount = $order->grand_total; //$order->total + $order->application_fee;

        $commission = Commission::where('vendor_id', $order->store_id)
            ->where('amount_from', '<=', $orderAmount)
            ->where(function ($query) use ($orderAmount) {
                $query->whereNull('amount_to') // Treat NULL as infinite
                ->orWhere('amount_to', '>=', $orderAmount);
            })
            ->first();
        $admin_commission = $vendor_commission=$gateway_commission=0;
        $price_after_gateway_commission_and_tip=0;
        if ($commission) {
            if ($commission->gateway_commission_type === 1) {
                // Percentage-based commission
                 $gateway_commission = ( ($orderAmount * $commission->gateway_commission_percentage) / 100  ) + $commission->gateway_extra_amount;
            } else {
                // Fixed commission
                $total_amount = $commission->gateway_commission_percentage + $commission->gateway_extra_amount;
                if($total_amount <= $orderAmount){
                    $gateway_commission = $total_amount;
                }else{
                    $gateway_commission = $orderAmount;
                }
            }
            
            $price_after_gateway_commission_and_tip = $orderAmount - $gateway_commission - $order->tip_amount;
            
            
            if ($commission->restorent_commission_type === 1) {
                // Percentage-based commission
                 $admin_commission = ( ($price_after_gateway_commission_and_tip * $commission->restorent_commission_value) / 100  ) ;
            } else {
                // Fixed commission
                echo $total_amount = $commission->restorent_commission_value;
                if($total_amount <= $price_after_gateway_commission_and_tip){
                    $admin_commission = $total_amount;
                }else{
                    $admin_commission = $price_after_gateway_commission_and_tip;
                }
            }
            $vendor_commission = $orderAmount - ($admin_commission + $gateway_commission);
        }
        printr([
            'admin_commission' => ($admin_commission>0)?$admin_commission:0,
            'vendor_commission'=>($vendor_commission>0)?$vendor_commission:0,
            'gateway_commission'=>$gateway_commission
        ]);
        $order->update([
            'admin_commission' => ($admin_commission>0)?$admin_commission:0,
            'vendor_commission'=>($vendor_commission>0)?$vendor_commission:0,
            'gateway_commission'=>$gateway_commission
        ]);
        
        
        
        return true;
    }
}
