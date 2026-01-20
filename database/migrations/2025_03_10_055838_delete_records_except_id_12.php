<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::transaction(function () {
            // Check if deletion has already been performed
            $remainingRecords = DB::table('activity_type')->count();

            if ($remainingRecords > 1) { // More than one record exists
                // Ensure ID 12 exists before deleting others
                $exists = DB::table('activity_type')->where('id', 12)->exists();
                
                if ($exists) {
                    DB::table('activity_type')->where('id', '!=', 12)->delete();
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // No rollback action since deleted data cannot be restored
    }
};
