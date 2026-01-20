<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFoodOrderComboItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('food_order_combo_items', function (Blueprint $table) {
            $table->id();
            $table->integer("order_id");
            $table->integer("order_product_id");
            $table->integer("user_id");
            $table->integer("food_product_combo_id");
            $table->integer("food_product_item_id");
            $table->integer("food_product_id")->default(0);
            $table->integer("combo_quantity")->default(1);
            $table->double("combo_unit_price")->default(0);
            $table->double("combo_total_price")->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('food_order_combo_items');
    }
}
