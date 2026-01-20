<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterSettingsAddServiceFixedChargeAdminAndProvider extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
         Schema::table('settings', function (Blueprint $table) {
            $table->double('admin_service_charge')->nullable()->default(0);
            $table->text('service_provider_service_charge')->default(0)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('admin_service_charge');
            $table->dropColumn('service_provider_service_charge');
        });
    }
}
