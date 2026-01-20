<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        DB::table('wholesale_orders')->truncate();
        DB::table('wholesale_order_items')->truncate();
        DB::table('wholesale_orders')->insert([
            'user_id' => 77,
            'vendor_id' => 74,
            'status_id' => 0,
            'approved' => 1,
            'order_number' => '#0001',
            'total_quantity' => 3,
            'total_amount' => 124,
            'shipping_address' => "Near Aiprport",
            'delivery_option' => 1,
            'payment_method' => 1,
            'admin_commission'=>12.4,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        DB::table('wholesale_order_items')->insert([
            'wholesale_order_id' => 1,
            'menu_item_id' => 1,
            'quantity' => 1,
            'price' => 100,
            'total_amount' => 100,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        DB::table('wholesale_order_items')->insert([
            'wholesale_order_id' => 1,
            'menu_item_id' => 2,
            'quantity' => 2,
            'price' => 12,
            'total_amount' => 24,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        // DB::table('videos')->insert([
        //     'vendor_id' => 74,
        //     'video' => '/uploads/videos/sample_vid_1.mp4',
        //     'created_at' => gmdate('Y-m-d H:i:s'),
        //     'updated_at' => gmdate('Y-m-d H:i:s'),
        // ]);
        // DB::table('videos')->insert([
        //     'vendor_id' => 74,
        //     'video' => '/uploads/videos/sample_vid_2.mp4',
        //     'created_at' => gmdate('Y-m-d H:i:s'),
        //     'updated_at' => gmdate('Y-m-d H:i:s'),
        // ]);
        // DB::table('videos')->insert([
        //     'vendor_id' => 77,
        //     'video' => '/uploads/videos/sample_vid_3.mp4',
        //     'created_at' => gmdate('Y-m-d H:i:s'),
        //     'updated_at' => gmdate('Y-m-d H:i:s'),
        // ]);

        // DB::table('photos')->insert([
        //     'vendor_id' => 74,
        //     'image' => '/uploads/photos/sample_pic_1.jpg',
        //     'created_at' => gmdate('Y-m-d H:i:s'),
        //     'updated_at' => gmdate('Y-m-d H:i:s'),
        // ]);
        // DB::table('photos')->insert([
        //     'vendor_id' => 74,
        //     'image' => '/uploads/photos/sample_pic_2.jpg',
        //     'created_at' => gmdate('Y-m-d H:i:s'),
        //     'updated_at' => gmdate('Y-m-d H:i:s'),
        // ]);
        // DB::table('photos')->insert([
        //     'vendor_id' => 77,
        //     'image' => '/uploads/photos/sample_pic_3.jpg',
        //     'created_at' => gmdate('Y-m-d H:i:s'),
        //     'updated_at' => gmdate('Y-m-d H:i:s'),
        // ]);
        // DB::table('photos')->insert([
        //     'vendor_id' => 100,
        //     'image' => '/uploads/photos/sample_pic_4.jpg',
        //     'created_at' => gmdate('Y-m-d H:i:s'),
        //     'updated_at' => gmdate('Y-m-d H:i:s'),
        // ]);
    }
}
