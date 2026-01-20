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
        Schema::table('food_products', function (Blueprint $table) {
            Schema::table('food_products', function (Blueprint $table) {
                $table->boolean('bestseller')->default(false);
                $table->boolean('new_product')->default(false);    // Add boolean column for newproduct
                $table->boolean('sold_out')->default(false);      // Add boolean column for sold_out
                $table->softDeletes(); // Adds a 'deleted_at' timestamp column
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('food_products', function (Blueprint $table) {
            $table->dropColumn(['bestseller', 'new_product', 'sold_out']);
            $table->dropSoftDeletes(); // Removes the 'deleted_at' column
        });
    }
};
