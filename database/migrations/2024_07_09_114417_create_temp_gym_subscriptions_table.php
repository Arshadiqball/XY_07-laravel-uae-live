<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTempGymSubscriptionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('temp_gym_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->integer("user_id");
            $table->integer("store_id");
            $table->integer("package_id");
            $table->string("subscription_title")->nullable();
            $table->integer("subscription_no_of_days")->deafult(0);
            $table->date('subscription_end_date')->nullable();
            $table->integer("subscription_status")->default(0);
            $table->string("full_name")->nullable();
            $table->string("dial_code")->nullable();
            $table->string("phone")->nullable();
            $table->string("age")->nullable();
            $table->string("gender")->nullable();
            $table->string("email")->nullable();
            $table->double("sub_total")->default(0);
            $table->double("tax")->default(0);
            $table->double("service_charge")->default(0);
            $table->double("grand_total")->default(0);
            $table->string("subscription_invoice_id")->nullable();
            $table->string("subscription_number")->nullable();
            $table->text("note")->nullable();
            $table->integer("payment_type")->default(0);
            $table->text("o_tab_auth_id")->nullable();
            $table->integer("temp_status")->default(0);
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
        Schema::dropIfExists('temp_gym_subscriptions');
    }
}
