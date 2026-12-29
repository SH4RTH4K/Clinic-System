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
        Schema::table('prescription_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('prescription_items', 'duration_mode')) {
                $table->string('duration_mode', 20)->nullable()->after('duration_days');
            }
            if (! Schema::hasColumn('prescription_items', 'duration_label')) {
                $table->string('duration_label', 100)->nullable()->after('duration_mode');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prescription_items', function (Blueprint $table): void {
            $dropCols = array_values(array_filter(
                ['duration_mode', 'duration_label'],
                fn (string $col): bool => Schema::hasColumn('prescription_items', $col)
            ));
            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
