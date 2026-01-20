<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTempReservationBookingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('temp_reservation_bookings', function (Blueprint $table) {
            $table->id();
            $table->string("booking_id");
            $table->integer("user_id");
            $table->integer("reservation_product_id");
            $table->integer("activity_type_id")->default(0);
            $table->double("booking_price")->default(0);
            $table->double("service_charges")->default(0);
            $table->double("tax_charges")->default(0);
            $table->double("total_amount")->default(0);
            $table->datetime("start_date_time")->nullable();
            $table->datetime("end_date_time")->nullable();
            $table->string("status")->nullable();
            $table->string("is_paid")->nullable();
            $table->string("user_code")->nullable();
            $table->string("vendor_code")->nullable();
            $table->double("discount")->default(0);
            $table->integer("payment_mode")->default(0);
            $table->string("coupon_code")->nullable();
            $table->integer("coupon_id")->default(0);
            $table->integer("vendor_id")->deafult(0)->nullable();
            $table->string("user_code_verified")->deafult(0)->nullable();
            $table->double("admin_commission")->default(0);
            $table->text("o_tab_auth_id")->nullable();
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
        Schema::dropIfExists('temp_reservation_bookings');
    }
}
