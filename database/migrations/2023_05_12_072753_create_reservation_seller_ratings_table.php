<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationSellerRatingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reservation_seller_ratings', function (Blueprint $table) {
            $table->id();
            $table->integer('reservation_product_id')->nullable();
            $table->integer('vendor_id')->nullable();
            $table->integer('ratings')->nullable();
            $table->text('review')->nullable();
            $table->integer('user_id')->nullable();
            $table->enum('status', [0, 1])->default(0);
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
        Schema::dropIfExists('reservation_seller_ratings');
    }
}
