<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGymSubscriptionPackagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('gym_subscription_packages', function (Blueprint $table) {
            $table->id();
            $table->integer('store_id');
            $table->string('package_name');
            $table->text('package_description');
            $table->double('price')->default(0);
            $table->integer('no_of_days');
            $table->double('service_charge')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('gym_subscription_packages');
    }
}
