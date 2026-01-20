<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationBookings extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reservation_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_id')->nullable();
            $table->integer('user_id')->nullable();
            $table->integer('reservation_product_id')->nullable();
            $table->integer('activity_type_id')->nullable();
            $table->double('booking_price')->default(0);
            $table->double('service_charges')->default(0);
            $table->double('tax_charges')->default(0);
            $table->double('total_amount')->default(0);
            $table->timestamp('start_date_time')->nullable();
            $table->timestamp('end_date_time')->nullable();
            $table->enum('status',['0','1','2','3','4','5']);
            $table->enum('is_paid',[0,1]);
            $table->string('user_code')->nullable();
            $table->string('vendor_code')->nullable();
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
        Schema::dropIfExists('reservation_bookings');
    }
}
