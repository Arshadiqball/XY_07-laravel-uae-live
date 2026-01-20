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
            //
            $table->integer("restorent_commission_type")->default(0);
            $table->double("restorent_commission_value")->default(0);
            $table->double("gateway_commission_percentage")->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('commissions', function (Blueprint $table) {
            //
            $table->dropColumn("restorent_commission_type");
            $table->dropColumn("restorent_commission_value");
            $table->dropColumn("gateway_commission_percentage");
        });
    }
};
