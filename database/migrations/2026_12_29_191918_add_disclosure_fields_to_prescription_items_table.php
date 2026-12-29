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
        if (! Schema::hasTable('prescription_items')) {
            return;
        }

        $hasDurationLabel = Schema::hasColumn('prescription_items', 'duration_label');

        Schema::table('prescription_items', function (Blueprint $table) use ($hasDurationLabel): void {
            if (! Schema::hasColumn('prescription_items', 'is_secret_formula')) {
                $column = $table->boolean('is_secret_formula')->default(false);
                if ($hasDurationLabel) {
                    $column->after('duration_label');
                }
            }

            if (! Schema::hasColumn('prescription_items', 'formula_label')) {
                $column = $table->string('formula_label', 120)->nullable();
                if (Schema::hasColumn('prescription_items', 'is_secret_formula')) {
                    $column->after('is_secret_formula');
                } elseif ($hasDurationLabel) {
                    $column->after('duration_label');
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('prescription_items')) {
            return;
        }

        Schema::table('prescription_items', function (Blueprint $table): void {
            if (Schema::hasColumn('prescription_items', 'formula_label')) {
                $table->dropColumn('formula_label');
            }

            if (Schema::hasColumn('prescription_items', 'is_secret_formula')) {
                $table->dropColumn('is_secret_formula');
            }
        });
    }
};
