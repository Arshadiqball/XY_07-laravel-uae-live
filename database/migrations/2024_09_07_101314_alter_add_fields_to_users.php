<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddFieldsToUsers extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            //
            $table->double("cachier_total_profit")->default(0);
            $table->double("cachier_total_tips")->default(0);
            $table->double("cachier_total_commissions")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            //
            $table->dropColumn("cachier_total_profit");
            $table->dropColumn("cachier_total_tips");
            $table->dropColumn("cachier_total_commissions");
        });
    }
}
