<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('food_categories', function (Blueprint $table) {
            $table->bigInteger('store_id')->nullable();
            $table->softDeletes(); // Adds a 'deleted_at' column for soft deletes
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('food_categories', function (Blueprint $table) {
            $table->dropColumn('store_id');
            $table->dropSoftDeletes();
        });
    }
};
