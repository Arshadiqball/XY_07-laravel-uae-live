<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddOriginalOrderIdToTempUserDeligateRequests extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('temp_user_deligate_requests', function (Blueprint $table) {
            //
            $table->integer("original_order_id")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('temp_user_deligate_requests', function (Blueprint $table) {
            //
            $table->dropColumn("original_order_id");
        });
    }
}
