<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterGymSubscriptionAddIsRated extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
        Schema::table('gym_subscriptions', function (Blueprint $table) {
            $table->integer('is_rated')->default(0);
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
        Schema::table('gym_subscriptions', function (Blueprint $table) {
            $table->dropColumn('is_rated');
        });
    }
}
