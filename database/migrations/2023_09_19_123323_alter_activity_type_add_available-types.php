<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterActivityTypeAddAvailableTypes extends Migration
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
            $table->integer('availbale_for')->default(3)->comment('1-company,2-individual,3-both');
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
            $table->dropColumn('availbale_for');
        });
    }
}
