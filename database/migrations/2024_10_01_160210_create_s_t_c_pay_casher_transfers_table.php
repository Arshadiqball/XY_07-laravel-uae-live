<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSTCPayCasherTransfersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('s_t_c_pay_casher_transfers', function (Blueprint $table) {
            $table->id();
            $table->integer("user_id");
            $table->double("amount")->default(0);
            $table->text("payment_order_input")->nullable();
            $table->text("payment_order_response")->nullable();
            $table->text("payment_inq_input")->nullable();
            $table->text("payment_inq_response")->nullable();
            $table->integer("transfer_status")->default(0);
            $table->text("remark")->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('s_t_c_pay_casher_transfers');
    }
}
