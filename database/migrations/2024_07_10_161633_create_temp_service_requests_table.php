<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTempServiceRequestsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('temp_service_requests', function (Blueprint $table) {
            $table->id();
            $table->integer("user_id");
            $table->integer("store_id");
            $table->text("description")->nullable();
            $table->string("status")->nullable();
            $table->integer("is_completed")->default(0);
            $table->text("accept_note")->nullable();
            $table->double("amount")->default(0);
            $table->double("service_charges")->default(0);
            $table->double("tax")->default(0);
            $table->double("total_amount")->default(0);
            $table->text("address")->nullable();
            $table->text("latitude")->nullable();
            $table->text("longitude")->nullable();
            $table->string("payment_method")->nullable();
            $table->string("payment_status")->nullable();
            $table->date("service_date")->nullable();
            $table->time("service_time")->nullable();
            $table->text("location_name")->nullable();
            $table->text("service_invoice_id")->nullable();
            $table->text("voice_message")->nullable();
            $table->double("admin_amount")->default(0);
            $table->double("store_amount")->default(0);
            $table->text("o_tab_auth_id")->nullable();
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
        Schema::dropIfExists('temp_service_requests');
    }
}
