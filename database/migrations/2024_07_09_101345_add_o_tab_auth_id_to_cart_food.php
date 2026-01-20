<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddOTabAuthIdToCartFood extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('cart_food', function (Blueprint $table) {
            //
            $table->text("o_tab_auth_id")->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('cart_food', function (Blueprint $table) {
            //
            $table->dropColumn("o_tab_auth_id");
        });
    }
}
