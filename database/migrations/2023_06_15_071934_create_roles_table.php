<?php

use App\Models\Role;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateRolesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('role');
            $table->smallInteger('status')->default(0)->nullable()->comment('0=inactive, 1=active');
            $table->smallInteger('is_admin_role')->default(0)->nullable()->comment('0=not admin role, 1=admin role');
            $table->timestamps();
            $table->softDeletes();
        });

        Role::create([
            'role' => 'Super Admin',
            'status' => '1',
            'is_admin_role' => '1'
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('roles');
    }
}
