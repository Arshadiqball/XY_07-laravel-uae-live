<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterUserTableBookingAddFields extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
        Schema::table('user_table_bookings', function (Blueprint $table) {
            $table->integer('table_possition_id')->default(0);
            $table->text('description')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
        Schema::table('user_table_bookings', function (Blueprint $table) {
            $table->dropColumn('table_possition_id');
            $table->dropColumn('description');
        });
    }
}
