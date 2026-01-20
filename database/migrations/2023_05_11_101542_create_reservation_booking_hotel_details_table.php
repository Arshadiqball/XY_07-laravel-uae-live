<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationBookingHotelDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reservation_booking_hotel_details', function (Blueprint $table) {
            $table->id();
            $table->integer('reservation_booking_id');
            $table->integer('reservation_product_id');
            $table->integer('vendor_id');
            $table->integer('count')->nullable()->default(1);
            $table->integer('days')->nullable()->default(1);
            $table->integer('adults')->default(1);
            $table->integer('children_above_two')->nullable();
            $table->integer('children_below_two')->nullable();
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
        Schema::dropIfExists('reservation_booking_hotel_details');
    }
}
