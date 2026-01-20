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
        Schema::table('call_waiter', function (Blueprint $table) {
            $table->unsignedBigInteger('vendor_id')->nullable(); // Add vendor_id column
            $table->boolean('is_read')->default(0); 
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('call_waiter', function (Blueprint $table) {
            $table->dropColumn(['vendor_id', 'is_read']);
        });
    }
};
