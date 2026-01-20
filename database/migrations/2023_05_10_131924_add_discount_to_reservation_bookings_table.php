<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddDiscountToReservationBookingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reservation_bookings', function (Blueprint $table) {
            $table->float('discount')->default(0)->nullable();
            $table->smallInteger('payment_mode')->default('1')->nullable()->comment('1 = stripe, 2 = wallet');
            $table->string('coupon_code')->nullable();
            $table->integer('coupon_id')->nullable();
            $table->integer('vendor_id')->nullable();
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
            $table->dropColumn('discount');
            $table->dropColumn('payment_mode');
            $table->dropColumn('coupon_code');
            $table->dropColumn('coupon_id');
            $table->dropColumn('vendor_id');
        });
    }
}
