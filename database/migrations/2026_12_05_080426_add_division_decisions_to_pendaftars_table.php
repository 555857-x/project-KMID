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
        Schema::table('pendaftars', function (Blueprint $table) {
            if (! Schema::hasColumn('pendaftars', 'division_1_status')) {
                $table->string('division_1_status', 50)->nullable()->after('division');
            }
            if (! Schema::hasColumn('pendaftars', 'division_2_status')) {
                $table->string('division_2_status', 50)->nullable()->after('division_2');
            }
            if (! Schema::hasColumn('pendaftars', 'accepted_division')) {
                $table->string('accepted_division', 100)->nullable()->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pendaftars', function (Blueprint $table) {
            $columnsToDrop = array_values(array_filter(
                ['division_1_status', 'division_2_status', 'accepted_division'],
                fn (string $column) => Schema::hasColumn('pendaftars', $column)
            ));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
