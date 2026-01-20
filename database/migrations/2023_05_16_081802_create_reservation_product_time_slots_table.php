<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationProductTimeSlotsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reservation_product_time_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('reservation_product_id');
            $table->foreign('reservation_product_id')->references('id')->on('reservation_products')->onDelete('cascade');
            $table->integer('start_time');
            $table->integer('end_time');
            $table->smallInteger('type')->default('1')->comment('1=available slot, 0=unavailable slot');
            $table->date('unavailable_date')->nullable();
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
        Schema::dropIfExists('reservation_product_time_slots');
    }
}
