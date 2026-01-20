<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTempUserTableBookingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('temp_user_table_bookings', function (Blueprint $table) {
            $table->id();
            $table->string("invoice_id")->nullable();
            $table->integer("user_id");
            $table->integer("store_id");
            $table->integer("no_of_persons")->default(1);
            $table->date("booking_date")->nullable();
            $table->time("booking_from")->nullable();
            $table->time("booking_to")->nullable();
            $table->integer("booking_status")->default(0);
            $table->double("item_total")->default(0);
            $table->double("service_charge")->default(0);
            $table->double("tax")->default(0);
            $table->double("grand_total")->default(0);
            $table->integer("address_id")->deafult(0);
            $table->integer("payment_method")->deafult(1);
            $table->integer("booking_otp");
            $table->integer("table_possition_id")->default(0);
            $table->text("description")->nullable();
            $table->double("admin_amount")->default(0);
            $table->double("store_amount")->default(0);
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
        Schema::dropIfExists('temp_user_table_bookings');
    }
}
