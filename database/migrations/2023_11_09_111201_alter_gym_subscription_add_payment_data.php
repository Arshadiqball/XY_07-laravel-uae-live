<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterGymSubscriptionAddPaymentData extends Migration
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
            $table->text('transaction_ref')->nullable();
            $table->text('payment_response_data')->nullable();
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
            $table->dropColumn('transaction_ref');
            $table->dropColumn('payment_response_data');
        });
    }
}
