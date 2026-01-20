<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddApplicationFeeDeductedFromDeliveryChargeToUserDeligateServices extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('user_deligate_services', function (Blueprint $table) {
            //
            $table->double("application_fee_deducted_from_delivery_charge")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('user_deligate_services', function (Blueprint $table) {
            //
            $table->dropColumn("application_fee_deducted_from_delivery_charge");
        });
    }
}
