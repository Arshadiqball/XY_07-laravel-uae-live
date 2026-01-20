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
        Schema::table('orders', function (Blueprint $table) {
            $table->smallInteger('tip_type')->default(0)->after('tip_amount')->comment('0 - No Tip, 1 - Percentage, 2 - Custom');
            $table->decimal('tip_percentage', 5, 2)->default(0)->after('tip_type');
            $table->smallInteger('paid_type')->default(0)->after('tip_percentage')->comment('0 - Full Paid, 1 - Split Paid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('tip_type');
            $table->dropColumn('tip_percentage');
            $table->dropColumn('paid_type');
        });
    }
};
