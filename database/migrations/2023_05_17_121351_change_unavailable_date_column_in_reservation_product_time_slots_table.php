<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeUnavailableDateColumnInReservationProductTimeSlotsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reservation_product_time_slots', function (Blueprint $table) {
            $table->dropColumn('unavailable_date');
            $table->json('unavailable_dates')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reservation_product_time_slots', function (Blueprint $table) {
            $table->dropColumn('unavailable_dates');
            $table->date('unavailable_date')->nullable();
        });
    }
}
