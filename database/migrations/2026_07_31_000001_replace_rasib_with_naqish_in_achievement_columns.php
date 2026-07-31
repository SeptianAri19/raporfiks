<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<string, list<string>>
     */
    private array $achievementColumns = [
        'tahfidz_scores' => [
            'prestasi_harian',
            'prestasi_uts',
        ],
        'tilawah_scores' => [
            'kelancaran_ph',
            'kelancaran_puts',
            'tajwid_ph',
            'tajwid_puts',
            'makhroj_ph',
            'makhroj_puts',
        ],
        'tajwid_scores' => [
            'prestasi_harian',
            'prestasi_uts',
        ],
        'tahfidz_progress_records' => [
            'daily_achievement',
            'daily_achievement_category',
        ],
        'tilawah_progress_records' => [
            'fluency_achievement',
            'fluency_achievement_category',
            'tajwid_achievement',
            'tajwid_achievement_category',
            'makhraj_achievement',
            'makhraj_achievement_category',
        ],
        'tahfidz_final_assessments' => [
            'final_achievement',
            'final_achievement_category',
        ],
        'tilawah_final_assessments' => [
            'final_achievement',
            'fluency_final_achievement',
            'fluency_final_achievement_category',
            'tajwid_final_achievement',
            'tajwid_final_achievement_category',
            'makhraj_final_achievement',
            'makhraj_final_achievement_category',
        ],
    ];

    public function up(): void
    {
        $this->replace('راسب', 'ناقص');
    }

    public function down(): void
    {
        $this->replace('ناقص', 'راسب');
    }

    private function replace(string $from, string $to): void
    {
        foreach ($this->achievementColumns as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                DB::table($table)
                    ->where($column, $from)
                    ->update([$column => $to]);
            }
        }
    }
};
