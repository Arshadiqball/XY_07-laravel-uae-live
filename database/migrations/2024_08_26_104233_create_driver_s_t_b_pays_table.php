<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDriverSTBPaysTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('driver_s_t_b_pays', function (Blueprint $table) {
            $table->id();
            $table->integer("user_id");
            $table->double("amount")->default(0);
            $table->text("transaction_input")->nullable();
            $table->text("transaction_output")->nullable();
            $table->text("transaction_status")->default(0)->comment("0-initiated,1-completed,2-payment faild");
            $table->string("client_ref")->nullable();
            $table->string("item_ref")->nullable();
            $table->string("payment_order_ref")->nullable();
            $table->text("remark")->nullable();
            $table->integer("wallet_id")->default(0);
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
        Schema::dropIfExists('driver_s_t_b_pays');
    }
}
