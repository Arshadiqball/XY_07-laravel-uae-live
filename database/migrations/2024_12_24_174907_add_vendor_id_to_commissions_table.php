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
        Schema::table('commissions', function (Blueprint $table) {
            $table->bigInteger('vendor_id')->nullable();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->float('admin_commission_perc', 0, 0)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('commissions', function (Blueprint $table) {
            $table->dropColumn('vendor_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->float('admin_commission_perc', 0, 0)->change();
        });
    }
};
