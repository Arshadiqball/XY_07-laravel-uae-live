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
        Schema::table('users', function (Blueprint $table) {
            $table->string('iban_certificate')->nullable()->after('user_image');
            $table->string('passport')->nullable()->after('iban_certificate');
            $table->string('emirates_id')->nullable()->after('passport');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['iban_certificate', 'passport', 'emirates_id']);
        });
    }
};
