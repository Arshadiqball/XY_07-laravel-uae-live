<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserTableBookingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('user_table_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_id')->nullable();
            $table->integer('user_id');
            $table->integer('store_id');
            $table->integer('no_of_persons');
            $table->date('booking_date');
            $table->time('booking_from');
            $table->time('booking_to');
            $table->integer('booking_status')->default(0);

            $table->double('item_total')->default(0);
            $table->double('service_charge')->default(0);
            $table->double('tax')->default(0);
            $table->double('grand_total')->default(0);
            $table->integer('address_id')->default(0);
            $table->integer('payment_method')->default(0);
            $table->integer('booking_otp')->nullable();
            $table->datetime('completed_on')->nullable();
            $table->integer('rating')->nullable();
            $table->text('review')->nullable();
            $table->integer('is_rated')->default(0);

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
        Schema::dropIfExists('user_table_bookings');
    }
}
