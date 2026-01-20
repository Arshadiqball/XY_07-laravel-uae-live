<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOTabWebhooksTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('o_tab_webhooks', function (Blueprint $table) {
            $table->id();
            $table->text("response");
            $table->integer("response_status")->default(0);
            $table->string("type")->comment("ecomerce,deligate,food");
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
        Schema::dropIfExists('o_tab_webhooks');
    }
}
