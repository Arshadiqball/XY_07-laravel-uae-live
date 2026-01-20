<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIndexesToTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // posts table
        Schema::table('posts', function (Blueprint $table) {
            $table->index('id');
            $table->index('user_id');
        });

        // users table
        Schema::table('users', function (Blueprint $table) {
            $table->index('id');
        });

        // user_account_types table
        Schema::table('user_account_types', function (Blueprint $table) {
            $table->index('user_id');
            $table->index('account_type_id');
        });

        // post_counters table
        Schema::table('post_counters', function (Blueprint $table) {
            $table->index('post_id');
        });

        // user_follows table
        Schema::table('user_follows', function (Blueprint $table) {
            $table->index(['user_id', 'follow_user_id']);
        });

        // post_likes table
        Schema::table('post_likes', function (Blueprint $table) {
            $table->index(['post_id', 'user_id']);
        });

        // hide_posts table
        Schema::table('hide_posts', function (Blueprint $table) {
            $table->index('user_id');
        });

        // user_locations table
        Schema::table('user_locations', function (Blueprint $table) {
            $table->index('user_id');
            $table->index(['lattitude', 'longitude']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Remove the indexes if needed.
        // Note: Dropping indexes is generally not recommended in a production environment.
    }
}
