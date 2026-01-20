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
        Schema::create('temp_payment_refs', function (Blueprint $table) {
            $table->id();
            $table->string("order_type")->nullable();
            $table->string("session_id")->nullable();
            $table->double("init_value")->default(0);
            $table->string("tip_type")->nullable();
            $table->double("tip_amount")->default(0);
            $table->double("percentage")->default(0);
            $table->double("service_fee")->default(0);
            $table->integer("payment_mode")->default(0);
            $table->integer("store_id")->default(0);
            $table->string("gateway_inovice_id")->nullable();
            
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('temp_payment_refs');
    }
};
