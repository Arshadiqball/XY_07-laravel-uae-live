<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTempUserDeligateRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('temp_user_deligate_requests', function (Blueprint $table) {
            $table->id();
            $table->text('service_invoice_id');
            $table->integer('user_id');
            $table->integer('deligate_service_id');
            $table->text('pickup_location')->nullable();
            $table->text('pickup_lattitude');
            $table->text('pickup_longitude');
            $table->text('dropoff_location')->nullable();
            $table->text('dropoff_lattitude');
            $table->text('dropoff_longitude');
            $table->text('service_description')->nullable();
            $table->integer('mode_of_delivery')->default(0);
            $table->string('special_care');
            
            $table->integer('service_status')->default(0);
            $table->integer('payment_method')->nullable()->default(0);
            $table->integer('driver_id')->default(0);
            $table->string('order_otp')->nullable();
            $table->text('review')->nullable();
            $table->double('rating')->default(0);
            
            $table->double('bill_total')->default(0);
            $table->double('delivery_charge')->default(0);
            $table->double('service_charge')->default(0);
            $table->double('grand_total')->default(0);
            $table->double('tax')->default(0);
            $table->double('admin_amount')->default(0);
            $table->double('store_amount')->default(0);
            $table->integer("temp_status")->default(0);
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
        Schema::dropIfExists('temp_user_deligate_requests');
    }
}
