<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddCahserDataToTempReservationBookings extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('temp_reservation_bookings', function (Blueprint $table) {
            //
             $table->double("tip_amount")->default(0);
            $table->double("cashier_amount")->default(0);
            $table->integer("casher_user_id")->default(0);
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
        Schema::table('temp_reservation_bookings', function (Blueprint $table) {
            //
            $table->dropColumn("tip_amount");
            $table->dropColumn("cashier_amount");
            $table->dropColumn("casher_user_id");
            $table->dropColumn("cacheier_amount_transfer_status");
        });
    }
}
