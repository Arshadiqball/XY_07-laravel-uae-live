<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ReservationBooking;
use App\Models\User;

class ReservationCommission extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservation:commission {reservation_id}';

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
        $reservation_id = $this->argument('reservation_id');
        $order = ReservationBooking::whereId($reservation_id)->first();
        $admin_commission_per = User::whereId($order->vendor_id)->first('admin_commission_perc');
        if($admin_commission_per->admin_commission_perc != null && $admin_commission_per->admin_commission_perc > 0){
            $admin_commission = $admin_commission_per->admin_commission_perc;
        }
        else{
            $admin_commission_per = SettingsModel::first();
            $admin_commission = $admin_commission_per->admin_commission;
        }
        $commission = (($order->booking_price + $order->service_charges)/100)*$admin_commission;
        $order->update([
            'admin_commission' => $commission,
        ]);
        return true;
    }
}
