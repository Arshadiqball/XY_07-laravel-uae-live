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
        if (!Schema::hasColumn('users', 'teller_id')) { // 'users' is the table name
            Schema::table('users', function (Blueprint $table) {
                $table->string('teller_id')->nullable()->after('id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'teller_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('teller_id');
            });
        }
    }
};
