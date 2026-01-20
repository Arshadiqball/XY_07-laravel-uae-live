<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddFieldsToOrders extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            //
            $table->double("tip_amount")->default(0);
            $table->double("cachier_amount")->default(0);
            $table->integer("cacheier_amount_transfer_status")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            //
            $table->dropColumn("tip_amount");
            $table->dropColumn("cachier_amount");
            $table->dropColumn("cacheier_amount_transfer_status");
        });
    }
}
