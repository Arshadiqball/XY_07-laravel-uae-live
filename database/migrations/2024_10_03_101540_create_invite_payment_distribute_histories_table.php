<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInvitePaymentDistributeHistoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('invite_payment_distribute_histories', function (Blueprint $table) {
            $table->id();
            $table->integer("user_id");
            $table->double("amount")->default(0);
            $table->string("order_type");
            $table->integer("order_id")->default(0);
            $table->text("payment_order_input")->nullable();
            $table->text("payment_order_response")->nullable();
            $table->text("payment_inq_input")->nullable();
            $table->text("payment_inq_response")->nullable();
            $table->text("remark")->nullable();
            $table->integer("transfer_status")->default(0);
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
        Schema::dropIfExists('invite_payment_distribute_histories');
    }
}
