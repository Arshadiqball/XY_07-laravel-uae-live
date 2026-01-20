<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTempReservationBookingTimeSlotsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('temp_reservation_booking_time_slots', function (Blueprint $table) {
            $table->id();
            $table->integer("reservation_product_id");
            $table->integer("reservation_booking_id");
            $table->integer("start_time");
            $table->integer("end_time");
            $table->date("date");
            $table->integer("vendor_id")->default(0);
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
        Schema::dropIfExists('temp_reservation_booking_time_slots');
    }
}
