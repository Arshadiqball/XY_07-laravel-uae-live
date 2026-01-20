<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddOTabDataToUserTableBookings extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('user_table_bookings', function (Blueprint $table) {
            //
            $table->text("o_tab_auth_id")->nullable();
            $table->integer("charge_status")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('user_table_bookings', function (Blueprint $table) {
            //
            $table->dropColumn("o_tab_auth_id");
            $table->dropColumn("charge_status");
        });
    }
}
