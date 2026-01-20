<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddTgaFildesToUserDeligateServices extends Migration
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
            $table->string("tga_order_ref")->nullable();
            $table->text("tga_input")->nullable();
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
            $table->dropColumn("tga_order_ref");
            $table->dropColumn("tga_input");
        });
    }
}
