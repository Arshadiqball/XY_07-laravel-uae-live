<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGymSubscriptionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('gym_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->integer('store_id');
            $table->integer('package_id');
            $table->string("subscription_title");
            $table->integer('subscription_no_of_days');
            $table->date('subscription_end_date');
            $table->integer('subscription_status')->default(0);
            $table->string("full_name");
            $table->string("dial_code");
            $table->string("phone");
            $table->string("age");
            $table->string("gender");
            $table->string("email");
            $table->double("sub_total")->default(0);
            $table->double('tax')->default(0);
            $table->double("service_charge")->default(0);
            $table->double('grand_total')->default(0);
            $table->string("subscription_invoice_id");
            $table->string("subscription_number")->nullable();
            $table->text("note")->nullable();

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
        Schema::dropIfExists('gym_subscriptions');
    }
}
