<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCasherTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('casher_transactions', function (Blueprint $table) {
            $table->id();
            $table->integer("user_id");
            $table->string("type")->comment("debit,credit")->default("credit");
            $table->text("description")->nullable();
            $table->string("amount_type")->comment("tip,commission");
            $table->double("amount")->default(0);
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
        Schema::dropIfExists('casher_transactions');
    }
}
