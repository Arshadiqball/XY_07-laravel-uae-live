<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTempFoodOrderComboItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('temp_food_order_combo_items', function (Blueprint $table) {
            $table->id();
            $table->integer("order_id")->default(0);
            $table->integer("order_product_id")->default(0);
            $table->integer("user_id")->default(0);
            $table->integer("food_product_combo_id")->default(0);
            $table->integer("food_product_item_id")->default(0);
            $table->integer("food_product_id")->default(0);
            $table->integer("combo_quantity")->default(0);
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
        Schema::dropIfExists('temp_food_order_combo_items');
    }
}
