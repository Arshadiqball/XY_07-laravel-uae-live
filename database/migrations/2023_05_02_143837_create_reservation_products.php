<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReservationProducts extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('reservation_products', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('address')->nullable();
            $table->string('primary_image')->nullable();
            $table->string('cover_image')->nullable();
            $table->enum('price_type',['per_hour','per_day','per_week','per_month','per_year','fixed'])->nullable();
            $table->integer('price')->nullable();
            $table->text('description')->nullable();
            $table->string('currency')->nullable();
            $table->integer('account_type_id')->nullable();
            $table->integer('activity_type_id')->nullable();
            $table->integer('vendor_id')->nullable();
            $table->integer('latitude')->nullable();
            $table->integer('longitude')->nullable();
            $table->enum('status',[0,1])->default(0);
            $table->text('facilities')->nullable();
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
        Schema::dropIfExists('reservation_products');
    }
}
