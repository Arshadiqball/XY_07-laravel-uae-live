<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterActivityTypeAddFileds extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        //
        Schema::table('activity_type', function (Blueprint $table) {
            $table->string('indvidual_name')->nullable();
            $table->text('indvidual_logo')->nullable();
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
        Schema::table('activity_type', function (Blueprint $table) {
            $table->dropColumn('indvidual_name');
            $table->dropColumn('indvidual_logo');
        });
    }
}
