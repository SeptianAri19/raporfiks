<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addIndependentFields('tahfidz_final_assessments');
        $this->addIndependentFields('tilawah_final_assessments');
    }

    public function down(): void
    {
        $this->dropIndependentFields('tilawah_final_assessments');
        $this->dropIndependentFields('tahfidz_final_assessments');
    }

    private function addIndependentFields(string $table): void
    {
        if (! Schema::hasColumn($table, 'assessment_date')) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->date('assessment_date')->nullable()->after('teacher_id');
            });
        }

        if (! Schema::hasColumn($table, 'surah_name')) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->text('surah_name')->nullable()->after('assessment_date');
            });
        }
    }

    private function dropIndependentFields(string $table): void
    {
        $columns = array_values(array_filter(
            ['surah_name', 'assessment_date'],
            fn (string $column): bool => Schema::hasColumn($table, $column),
        ));

        if ($columns !== []) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                $blueprint->dropColumn($columns);
            });
        }
    }
};
