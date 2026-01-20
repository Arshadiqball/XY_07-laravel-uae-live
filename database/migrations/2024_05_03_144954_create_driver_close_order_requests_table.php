<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDriverCloseOrderRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('driver_close_order_requests', function (Blueprint $table) {
            $table->id();
            $table->integer("order_id");
            $table->integer("driver_id");
            $table->integer("type")->default(1)->comment("1-normal,2-food,3deligate");
            $table->integer("request_status")->default(0);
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
        Schema::dropIfExists('driver_close_order_requests');
    }
}
