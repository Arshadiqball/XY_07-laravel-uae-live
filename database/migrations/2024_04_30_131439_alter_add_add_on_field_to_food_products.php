<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddAddOnFieldToFoodProducts extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('food_products', function (Blueprint $table) {
            //
            $table->integer("is_add_on_product_only")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('food_products', function (Blueprint $table) {
            //
            $table->dropColumn("is_add_on_product_only");
        });
    }
}
