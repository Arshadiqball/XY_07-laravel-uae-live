<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWholeSaleRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('whole_sale_requests', function (Blueprint $table) {
            $table->id();
            $table->integer("user_id");
            $table->integer("store_id");
            $table->integer("product_id");
            $table->integer("required_quantity");
            $table->text("remark")->nullable();
            $table->integer("request_status")->default(0);
            $table->double("unit_price")->default(0);
            $table->double("total_amount")->default(0);
            $table->double('tax')->default(0);
            $table->double('grand_total')->default(0);
            $table->double('rating')->default(0);
            $table->text("review")->nullable();
            $table->string("invoice_id");
            $table->integer('payment_method')->default(0);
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
        Schema::dropIfExists('whole_sale_requests');
    }
}
