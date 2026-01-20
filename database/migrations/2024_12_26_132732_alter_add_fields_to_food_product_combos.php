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
        Schema::table('food_product_combos', function (Blueprint $table) {
            //
            $table->string("display_block")->nullable()->default("list");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('food_product_combos', function (Blueprint $table) {
            //
            $table->dropColumn("display_block");
        });
    }
};
