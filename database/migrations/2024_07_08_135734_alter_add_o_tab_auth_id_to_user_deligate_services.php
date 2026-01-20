<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddOTabAuthIdToUserDeligateServices extends Migration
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
            $table->text("o_tab_auth_id")->nullable();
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
            $table->dropColumn("o_tab_auth_id");
        });
    }
}
