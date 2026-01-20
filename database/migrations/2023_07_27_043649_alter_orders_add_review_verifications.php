<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterOrdersAddReviewVerifications extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
        Schema::table('orders', function (Blueprint $table) {
            $table->smallInteger('driver_review_verified')->default(0)->comment('0: not verified, 1: verified');
            $table->smallInteger('store_review_verified')->default(0)->comment('0: not verified, 1: verified');
        });
        Schema::table('gym_subscriptions', function (Blueprint $table) {
            $table->smallInteger('driver_review_verified')->default(0)->comment('0: not verified, 1: verified');
            $table->smallInteger('store_review_verified')->default(0)->comment('0: not verified, 1: verified');
        });
        Schema::table('service_requests', function (Blueprint $table) {
            $table->smallInteger('driver_review_verified')->default(0)->comment('0: not verified, 1: verified');
            $table->smallInteger('store_review_verified')->default(0)->comment('0: not verified, 1: verified');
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
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('driver_review_verified');
            $table->dropColumn('store_review_verified');
        });
        Schema::table('gym_subscriptions', function (Blueprint $table) {
            $table->dropColumn('driver_review_verified');
            $table->dropColumn('store_review_verified');
        });
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn('driver_review_verified');
            $table->dropColumn('store_review_verified');
        });
    }
}
