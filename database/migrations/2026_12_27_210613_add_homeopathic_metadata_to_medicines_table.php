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
        Schema::table('medicines', function (Blueprint $table): void {
            if (! Schema::hasColumn('medicines', 'abbreviation')) {
                $table->string('abbreviation', 32)->nullable()->after('name')->index('medicines_abbreviation_idx');
            }
            if (! Schema::hasColumn('medicines', 'common_name')) {
                $table->string('common_name', 255)->nullable()->after('abbreviation');
            }
            if (! Schema::hasColumn('medicines', 'kingdom')) {
                $table->string('kingdom', 50)->nullable()->after('common_name')->index('medicines_kingdom_idx');
            }
            if (! Schema::hasColumn('medicines', 'family')) {
                $table->string('family', 120)->nullable()->after('kingdom');
            }
            if (! Schema::hasColumn('medicines', 'miasm')) {
                $table->string('miasm', 50)->nullable()->after('family')->index('medicines_miasm_idx');
            }
            if (! Schema::hasColumn('medicines', 'thermal_state')) {
                $table->string('thermal_state', 30)->nullable()->after('miasm')->index('medicines_thermal_state_idx');
            }
            if (! Schema::hasColumn('medicines', 'keynotes')) {
                $table->text('keynotes')->nullable()->after('default_instruction');
            }
            if (! Schema::hasColumn('medicines', 'relationships')) {
                $table->string('relationships', 500)->nullable()->after('keynotes');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table): void {
            foreach (['medicines_abbreviation_idx', 'medicines_kingdom_idx', 'medicines_miasm_idx', 'medicines_thermal_state_idx'] as $index) {
                if (collect(Schema::getIndexes('medicines'))->contains(fn (array $idx): bool => $idx['name'] === $index)) {
                    $table->dropIndex($index);
                }
            }

            $dropCols = array_values(array_filter([
                'abbreviation',
                'common_name',
                'kingdom',
                'family',
                'miasm',
                'thermal_state',
                'keynotes',
                'relationships',
            ], fn (string $col): bool => Schema::hasColumn('medicines', $col)));

            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
