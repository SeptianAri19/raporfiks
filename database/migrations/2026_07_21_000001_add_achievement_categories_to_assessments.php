<?php

use App\Enums\AssessmentAchievement;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addStringColumn(
            'tahfidz_progress_records',
            'daily_achievement_category',
            'daily_achievement',
        );

        Schema::table('tahfidz_final_assessments', function (Blueprint $table) {
            $table->unsignedTinyInteger('final_score')->nullable()->change();
        });
        $this->addStringColumn(
            'tahfidz_final_assessments',
            'final_achievement_category',
            'final_achievement',
        );
        $this->addStringColumn(
            'tilawah_progress_records',
            'fluency_achievement_category',
            'fluency_achievement',
        );
        $this->addStringColumn(
            'tilawah_progress_records',
            'tajwid_achievement_category',
            'tajwid_achievement',
        );
        $this->addStringColumn(
            'tilawah_progress_records',
            'makhraj_achievement_category',
            'makhraj_achievement',
        );
        $this->addStringColumn(
            'tilawah_final_assessments',
            'fluency_final_achievement_category',
            'fluency_final_achievement',
        );
        $this->addStringColumn(
            'tilawah_final_assessments',
            'tajwid_final_achievement_category',
            'tajwid_final_achievement',
        );
        $this->addStringColumn(
            'tilawah_final_assessments',
            'makhraj_final_achievement_category',
            'makhraj_final_achievement',
        );

        $this->convertTahfidzProgress();
        $this->convertTahfidzFinal();
        $this->convertTilawahProgress();
        $this->convertTilawahFinal();
    }

    public function down(): void
    {
        if (DB::table('tahfidz_final_assessments')->whereNull('final_score')->exists()) {
            throw new RuntimeException(
                'Cannot roll back achievement categories: new Tahfidz final assessments have no legacy numeric score.'
            );
        }

        Schema::table('tahfidz_final_assessments', function (Blueprint $table) {
            $table->unsignedTinyInteger('final_score')->nullable(false)->change();
        });

        $this->dropColumnsIfPresent('tilawah_final_assessments', [
            'fluency_final_achievement_category',
            'tajwid_final_achievement_category',
            'makhraj_final_achievement_category',
        ]);
        $this->dropColumnsIfPresent('tilawah_progress_records', [
            'fluency_achievement_category',
            'tajwid_achievement_category',
            'makhraj_achievement_category',
        ]);
        $this->dropColumnsIfPresent('tahfidz_final_assessments', [
            'final_achievement_category',
        ]);
        $this->dropColumnsIfPresent('tahfidz_progress_records', [
            'daily_achievement_category',
        ]);
    }

    private function convertTahfidzProgress(): void
    {
        DB::table('tahfidz_progress_records')->orderBy('id')->chunkById(200, function ($records): void {
            foreach ($records as $record) {
                $this->setCategory(
                    'tahfidz_progress_records',
                    $record->id,
                    'daily_achievement_category',
                    $record->daily_achievement,
                    $record->daily_score,
                );
            }
        });
    }

    private function convertTahfidzFinal(): void
    {
        DB::table('tahfidz_final_assessments')->orderBy('id')->chunkById(200, function ($records): void {
            foreach ($records as $record) {
                $this->setCategory(
                    'tahfidz_final_assessments',
                    $record->id,
                    'final_achievement_category',
                    $record->final_achievement,
                    $record->final_score,
                );
            }
        });
    }

    private function convertTilawahProgress(): void
    {
        DB::table('tilawah_progress_records')->orderBy('id')->chunkById(200, function ($records): void {
            foreach ($records as $record) {
                foreach (['fluency', 'tajwid', 'makhraj'] as $component) {
                    $this->setCategory(
                        'tilawah_progress_records',
                        $record->id,
                        $component.'_achievement_category',
                        $record->{$component.'_achievement'},
                        $record->{$component.'_score'},
                    );
                }
            }
        });
    }

    private function convertTilawahFinal(): void
    {
        DB::table('tilawah_final_assessments')->orderBy('id')->chunkById(200, function ($records): void {
            foreach ($records as $record) {
                foreach (['fluency', 'tajwid', 'makhraj'] as $component) {
                    $this->setCategory(
                        'tilawah_final_assessments',
                        $record->id,
                        $component.'_final_achievement_category',
                        $record->{$component.'_final_achievement'},
                        $record->{$component.'_final_score'},
                    );
                }
            }
        });
    }

    private function setCategory(
        string $table,
        int $id,
        string $column,
        ?string $achievement,
        mixed $score,
    ): void {
        $category = AssessmentAchievement::fromLegacy($achievement, $score);

        if ($category !== null) {
            DB::table($table)->where('id', $id)->update([$column => $category->value]);
        }
    }

    private function addStringColumn(string $table, string $column, string $after): void
    {
        if (Schema::hasColumn($table, $column)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column, $after) {
            $blueprint->string($column, 30)->nullable()->after($after);
        });
    }

    /**
     * @param  list<string>  $columns
     */
    private function dropColumnsIfPresent(string $table, array $columns): void
    {
        foreach ($columns as $column) {
            if (Schema::hasColumn($table, $column)) {
                Schema::table($table, function (Blueprint $blueprint) use ($column) {
                    $blueprint->dropColumn($column);
                });
            }
        }
    }
};
