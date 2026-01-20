<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTypeToAccountNotificationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('account_notifications', function (Blueprint $table) {
            $table->smallInteger('type')->default(1)->nullable()->comment('1: user_register, 2: product_created');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('account_notifications', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
}
