<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterUserDeligateRequestAddPaymentData extends Migration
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
            $table->text('transaction_ref')->nullable();
            $table->text('payment_response_data')->nullable();
            $table->double('admin_amount')->default(0)->nullable();
            $table->double('store_amount')->default(0)->nullable();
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
            $table->dropColumn('transaction_ref');
            $table->dropColumn('payment_response_data');
            $table->dropColumn('admin_amount')->default(0);
            $table->dropColumn('store_amount')->default(0);
        });
    }
}
