<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders_drive', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('order_id');
            $table->integer('brand_id');
            $table->integer('country_id');
            $table->integer('state_id');
            $table->integer('city_id');
            $table->string('category');
            $table->string('plate_number');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders_drive');
    }
};
