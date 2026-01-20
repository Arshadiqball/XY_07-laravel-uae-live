<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddChargeStatusToUserDeligateServices extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('user_deligate_services', function (Blueprint $table) {
            //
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
        Schema::table('user_deligate_services', function (Blueprint $table) {
            //
            $table->dropColumn("charge_status");
        });
    }
}
