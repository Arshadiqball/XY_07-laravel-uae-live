<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddOTabAuthIdToReservationBookings extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reservation_bookings', function (Blueprint $table) {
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
        Schema::table('reservation_bookings', function (Blueprint $table) {
            //
            $table->dropColumn("o_tab_auth_id");
        });
    }
}
