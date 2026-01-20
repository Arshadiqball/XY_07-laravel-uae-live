<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ServiceRequest;
use App\Models\User;

class AdminCommissionServiceProvider extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'service:commission {service_id}';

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
        $request_id = $this->argument('service_id');
        $order = ServiceRequest::whereId($request_id)->first();
        $admin_commission_per = User::whereId($order->store_id)->first('admin_commission_perc');
        if($admin_commission_per->admin_commission_perc != null && $admin_commission_per->admin_commission_perc > 0){
            $admin_commission = $admin_commission_per->admin_commission_perc;
        }
        else{
            $admin_commission_per = SettingsModel::first();
            $admin_commission = $admin_commission_per->admin_commission;
        }
        $commission = (($order->amount + $order->service_charges)/100)*$admin_commission;
        $order->update([
            'admin_commission' => $commission,
        ]);
        return true;
    }
}
