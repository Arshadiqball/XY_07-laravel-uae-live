<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddStcPayTransferStatusToCasherTransactions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('casher_transactions', function (Blueprint $table) {
            //
            $table->integer("stc_pay_transfer_status")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('casher_transactions', function (Blueprint $table) {
            //
            $table->dropColumn("stc_pay_transfer_status");
        });
    }
}
