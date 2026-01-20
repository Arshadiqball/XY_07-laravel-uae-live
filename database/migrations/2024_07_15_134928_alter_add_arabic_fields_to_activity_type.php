<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddArabicFieldsToActivityType extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('activity_type', function (Blueprint $table) {
            //
            $table->string("name_ar")->nullable();
            $table->string("individual_name_ar")->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('activity_type', function (Blueprint $table) {
            //
            $table->dropColumn("name_ar");
            $table->dropColumn("individual_name_ar");
        });
    }
}
