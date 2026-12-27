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
        Schema::table('symptoms', function (Blueprint $table): void {
            if (! Schema::hasColumn('symptoms', 'rubric_path')) {
                $table->string('rubric_path', 255)->nullable()->after('code')->index('symptoms_rubric_path_idx');
            }
            if (! Schema::hasColumn('symptoms', 'repertory_source')) {
                $table->string('repertory_source', 80)->nullable()->default('Kent Repertory')->after('category');
            }
            if (! Schema::hasColumn('symptoms', 'cross_references')) {
                $table->string('cross_references', 500)->nullable()->after('modalities');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('symptoms', function (Blueprint $table): void {
            if (collect(Schema::getIndexes('symptoms'))->contains(fn (array $idx): bool => $idx['name'] === 'symptoms_rubric_path_idx')) {
                $table->dropIndex('symptoms_rubric_path_idx');
            }

            $dropCols = array_values(array_filter([
                'rubric_path',
                'repertory_source',
                'cross_references',
            ], fn (string $col): bool => Schema::hasColumn('symptoms', $col)));

            if ($dropCols !== []) {
                $table->dropColumn($dropCols);
            }
        });
    }
};
