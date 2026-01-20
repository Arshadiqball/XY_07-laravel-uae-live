<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddTgaDeliveryRegistrationFiledsToUsers extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            //
            $table->string("tga_driver_ref_id")->nullable();
            $table->string("tga_driver_identity_type_id")->nullable();
            $table->text("tga_response")->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            //
            $table->dropColumn("tga_driver_ref_id");
            $table->dropColumn("tga_driver_identity_type_id");
            $table->dropColumn("tga_response");
        });
    }
}
