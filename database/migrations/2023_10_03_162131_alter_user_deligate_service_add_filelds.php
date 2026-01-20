<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterUserDeligateServiceAddFilelds extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
        Schema::table('user_deligate_services', function (Blueprint $table) {
            $table->integer('is_driver_commission_paid')->default(0);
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
        Schema::table('user_deligate_services', function (Blueprint $table) {
            $table->dropColumn('is_driver_commission_paid');
        });
    }
}
