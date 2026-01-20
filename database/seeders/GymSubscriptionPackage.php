<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class GymSubscriptionPackage extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        //
        $data = [
            [
                'package_name' => 'Subscription for a month',
                'no_of_days'   => 30,
                'price'        => 100,
                'created_at'   => gmdate('Y-m-d H:i:s'),
                'updated_at'   => gmdate('Y-m-d H:i:s'),
                'package_description' => 'Description test',
                'store_id'     => 288
            ],
            [
                'package_name' => 'Subscription for 3 months',
                'no_of_days'   => 90,
                'price'        => 250,
                'created_at'   => gmdate('Y-m-d H:i:s'),
                'updated_at'   => gmdate('Y-m-d H:i:s'),
                'package_description' => 'Description test',
                'store_id'     => 288
            ],
            [
                'package_name' => 'Subscription for 6 months',
                'no_of_days'   => 180,
                'price'        => 450,
                'created_at'   => gmdate('Y-m-d H:i:s'),
                'updated_at'   => gmdate('Y-m-d H:i:s'),
                'package_description' => 'Description test',
                'store_id'     => 288
            ]
        ];
        if(!empty($data)){
            DB::table('gym_subscription_packages')->truncate();
            //$statement = "ALTER TABLE country AUTO_INCREMENT = 1;";
            //DB::unprepared($statement);
            DB::table('gym_subscription_packages')->insert($data);
        }
    }
}
