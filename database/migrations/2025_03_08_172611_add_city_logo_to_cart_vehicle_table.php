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
        Schema::table('cart_vehicle', function (Blueprint $table) {
            $table->string('city_logo')->nullable()->after('brand_logo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cart_vehicle', function (Blueprint $table) {
            $table->dropColumn('city_logo');
        });
    }
};
