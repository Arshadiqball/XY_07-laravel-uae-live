<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AlterAddReviewBaddWordFiledsToOrders extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            //
            $table->integer("is_review_bad_word_exist")->default(0);
            $table->text("review_bad_words")->nullable();
            
            $table->integer("is_driver_review_bad_word_exist")->default(0);
            $table->text("driver_review_bad_words")->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            //
            $table->dropColumn("is_review_bad_word_exist");
            $table->dropColumn("review_bad_words");
            
            $table->dropColumn("is_driver_review_bad_word_exist");
            $table->dropColumn("driver_review_bad_words");
        });
    }
}
