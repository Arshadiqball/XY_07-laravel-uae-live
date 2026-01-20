<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDriverAllotedOrdersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('driver_alloted_orders', function (Blueprint $table) {
            $table->id();
            $table->integer("driver_id");
            $table->integer("order_id");
            $table->integer("order_type")->comment("1-normal ,2-food, 3 deligate service");
            $table->integer("order_status")->default(0);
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
        Schema::dropIfExists('driver_alloted_orders');
    }
}
