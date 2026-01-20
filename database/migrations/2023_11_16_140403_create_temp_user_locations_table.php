<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTempUserLocationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::create('temp_user_locations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('temp_user_id');
            $table->string('lattitude');
            $table->string('longitude');
            $table->text('location_name')->nullable();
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
        Schema::dropIfExists('temp_user_locations');
    }
}
