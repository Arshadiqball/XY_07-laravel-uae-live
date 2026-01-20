<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('temp_user_locations', function (Blueprint $table) {
            $table->foreign(['temp_user_id'])->references(['id'])->on('temp_users')->onDelete('CASCADE');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('temp_user_locations', function (Blueprint $table) {
            $table->dropForeign('temp_user_locations_temp_user_id_foreign');
        });
    }
};
