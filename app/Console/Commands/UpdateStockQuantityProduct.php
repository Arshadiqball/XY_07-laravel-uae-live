<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ProductModel;
use App\Models\ProductAttribute;
use App\Models\OrderModel;
use App\Models\OrderProductsModel;

class UpdateStockQuantityProduct extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'update_stock:product {order_id}';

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
        $order = $order_list = OrderModel::with(['products','store'=>function($q){
            $q->select(['id','name','user_image','dial_code','phone']);
        }])->where('order_id', $order_id)->get()->first();
        foreach($order->products as $item){
            if($item->order_status == config('global.order_status_pending')){
                
                $product = ProductAttribute::find($item->product_attribute_id);
                $new_quantity = $product->stock_quantity - $item->quantity;
                $product->stock_quantity = ($new_quantity > 0 )?$new_quantity:0;
                $product->save();
            }else if($item->order_status == config('global.order_status_cancelled') || $item->order_status == config('global.order_status_rejected')){
                
                $product = ProductAttribute::find($item->product_attribute_id);
                $new_quantity = $product->stock_quantity + $item->quantity;
                $product->stock_quantity = $new_quantity;
                $product->save();
            }
        }
        return 0;
    }
}
