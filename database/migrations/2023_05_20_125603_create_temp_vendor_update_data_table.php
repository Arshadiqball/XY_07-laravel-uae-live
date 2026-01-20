<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTempVendorUpdateDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('temp_vendor_update_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->json('data')->nullable();
            $table->string('model_name')->nullable();
            $table->smallInteger('status')->default('0')->comment('0 = pending, 1 = approved, 2 = rejected');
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
        Schema::dropIfExists('temp_vendor_update_data');
    }
}
