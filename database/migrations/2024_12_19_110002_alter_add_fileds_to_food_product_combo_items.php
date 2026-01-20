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
        Schema::table('food_product_combo_items', function (Blueprint $table) {
            //
            $table->integer("is_sub_heading")->default(0);
            $table->string("sub_heading")->nullable();
            $table->integer("parent_id")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('food_product_combo_items', function (Blueprint $table) {
            //
            $table->dropColumn("is_sub_heading");
            $table->dropColumn("sub_heading");
            $table->dropColumn("parent_id");
        });
    }
};
