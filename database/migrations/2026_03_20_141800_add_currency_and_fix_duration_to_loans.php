<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            // Add currency if it doesn't exist
            if (!Schema::hasColumn('loans', 'currency')) {
                $table->string('currency', 3)->default('USD')->after('amount');
            }
        });

        // Change duration to decimal to support fractional terms (e.g. 0.5) without requiring doctrine/dbal
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE loans MODIFY duration DECIMAL(8, 2) NOT NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            //
        });
    }
};
