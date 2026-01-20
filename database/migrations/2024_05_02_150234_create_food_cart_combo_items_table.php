<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFoodCartComboItemsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('food_cart_combo_items', function (Blueprint $table) {
            $table->id();
            $table->integer("cart_id");
            $table->integer("user_id");
            $table->integer("food_product_combo_id");
            $table->integer("food_product_item_id");
            $table->integer("combo_quantity")->default(1);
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
        Schema::dropIfExists('food_cart_combo_items');
    }
}
