<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddReservationBookingIdInReservationSellerRatingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('reservation_seller_ratings', function (Blueprint $table) {
            $table->unsignedBigInteger('reservation_booking_id')->nullable()->after('id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('reservation_seller_ratings', function (Blueprint $table) {
            $table->dropColumn('reservation_booking_id');
        });
    }
}
