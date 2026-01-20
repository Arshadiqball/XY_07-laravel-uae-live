<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationBookingCart extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('chalet_booking_carts', function (Blueprint $table) {
            $table->id();
            $table->string('device_cart_id')->nullable();
            $table->integer('user_id')->nullable();
            $table->integer('reservation_product_id')->nullable();
            $table->integer('activity_type_id')->nullable();
            $table->double('booking_price')->default(0);
            $table->double('service_charges')->default(0);
            $table->double('tax_charges')->default(0);
            $table->double('total_amount')->default(0);
            $table->timestamp('start_date_time')->nullable();
            $table->timestamp('end_date_time')->nullable();
            $table->float('discount')->default(0)->nullable();
            $table->string('coupon_code')->nullable();
            $table->integer('coupon_id')->nullable();
            $table->integer('vendor_id')->nullable();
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
        Schema::dropIfExists('chalet_booking_carts');
    }
}
