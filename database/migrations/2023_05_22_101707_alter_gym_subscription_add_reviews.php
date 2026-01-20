<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterGymSubscriptionAddReviews extends Migration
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
            $table->double('rating')->default(0);
            $table->text('review')->nullable();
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
            $table->dropColumn('rating');
            $table->dropColumn('review');
        });
    }
}
