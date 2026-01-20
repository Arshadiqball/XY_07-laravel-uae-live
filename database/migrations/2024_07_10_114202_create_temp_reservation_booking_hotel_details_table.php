<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTempReservationBookingHotelDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('temp_reservation_booking_hotel_details', function (Blueprint $table) {
            $table->id();
            $table->integer("reservation_booking_id")->default(0);
            $table->integer("reservation_product_id")->default(0);
            $table->integer("vendor_id")->default(0);
            $table->integer("count")->default(0);
            $table->integer("days")->default(0);
            $table->integer("adults")->default(0);
            $table->integer("children_above_two")->default(0);
            $table->integer("children_below_two")->default(0);
            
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
        Schema::dropIfExists('temp_reservation_booking_hotel_details');
    }
}
