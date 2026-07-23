<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addCategoryAndIndex(
            'tahfidz_progress_records',
            'tahfidz_progress_placement_category_date_index',
        );
        $this->addCategoryAndIndex(
            'tilawah_progress_records',
            'tilawah_progress_placement_category_date_index',
        );
    }

    public function down(): void
    {
        $this->dropCategoryAndIndex(
            'tilawah_progress_records',
            'tilawah_progress_placement_category_date_index',
        );
        $this->dropCategoryAndIndex(
            'tahfidz_progress_records',
            'tahfidz_progress_placement_category_date_index',
        );
    }

    private function addCategoryAndIndex(string $table, string $index): void
    {
        if (! Schema::hasColumn($table, 'category')) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->enum('category', ['perkembangan', 'penilaian_akhir'])
                    ->default('perkembangan')
                    ->after('teacher_id');
            });
        }

        if (! Schema::hasIndex($table, $index)) {
            Schema::table($table, function (Blueprint $blueprint) use ($index) {
                $blueprint->index(
                    ['student_placement_id', 'category', 'assessment_date'],
                    $index
                );
            });
        }
    }

    private function dropCategoryAndIndex(string $table, string $index): void
    {
        if (Schema::hasIndex($table, $index)) {
            Schema::table($table, function (Blueprint $blueprint) use ($index) {
                $blueprint->dropIndex($index);
            });
        }

        if (Schema::hasColumn($table, 'category')) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn('category');
            });
        }
    }
};
