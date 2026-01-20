<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationBookingTimeSlotsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reservation_booking_time_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reservation_product_id');
            $table->foreign('reservation_product_id')->references('id')->on('reservation_products')->onDelete('cascade');
            $table->foreignId('reservation_booking_id')->constrained()->onDelete('cascade');
            $table->integer('start_time');
            $table->integer('end_time');
            $table->date('date');
            $table->unsignedBigInteger('vendor_id')->nullable();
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
        Schema::dropIfExists('reservation_booking_time_slots');
    }
}
