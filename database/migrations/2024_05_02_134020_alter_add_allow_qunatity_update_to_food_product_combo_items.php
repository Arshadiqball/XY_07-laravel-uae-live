<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddAllowQunatityUpdateToFoodProductComboItems extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('food_product_combo_items', function (Blueprint $table) {
            //
            $table->integer("allow_quantity_update")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('food_product_combo_items', function (Blueprint $table) {
            //
            $table->dropColumn("allow_quantity_update");
        });
    }
}
