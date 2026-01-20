<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddTransactionIdToSTCPayCasherTransfers extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('s_t_c_pay_casher_transfers', function (Blueprint $table) {
            //
            $table->integer("transaction_id")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('s_t_c_pay_casher_transfers', function (Blueprint $table) {
            //
            $table->dropColumn("transaction_id");
        });
    }
}
