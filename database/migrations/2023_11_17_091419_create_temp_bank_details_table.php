<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTempBankDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('temp_bank_details', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('bank_name', 600)->nullable();
            $table->string('company_account', 600)->nullable();
            $table->integer('code_type')->default(0);
            $table->string('account_no', 600)->nullable();
            $table->string('branch_code', 300)->nullable();
            $table->string('branch_name', 300)->nullable();
            $table->string('bank_statement_doc', 600)->nullable();
            $table->string('credit_card_sta_doc', 600)->nullable();
            $table->integer('country')->default(0);
            $table->integer('temp_user_id');
            $table->timestamps();
            $table->string('iban_code')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('temp_bank_details');
    }
}
