<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->replacePlacementUniqueWithIndex(
            'tahfidz_final_assessments',
            'tahfidz_final_assessments_student_placement_id_unique',
            'tahfidz_final_placement_index',
        );
        $this->ensureProgressRelation(
            'tahfidz_final_assessments',
            'tahfidz_progress_record_id',
            'tahfidz_progress_records',
        );

        $this->replacePlacementUniqueWithIndex(
            'tilawah_final_assessments',
            'tilawah_final_assessments_student_placement_id_unique',
            'tilawah_final_placement_index',
        );
        $this->ensureProgressRelation(
            'tilawah_final_assessments',
            'tilawah_progress_record_id',
            'tilawah_progress_records',
        );

        $this->addNullableColumn(
            'tilawah_final_assessments',
            'fluency_final_score',
            fn (Blueprint $table) => $table->unsignedTinyInteger('fluency_final_score')->nullable()->after('teacher_id'),
        );
        $this->addNullableColumn(
            'tilawah_final_assessments',
            'fluency_final_achievement',
            fn (Blueprint $table) => $table->string('fluency_final_achievement')->nullable()->after('fluency_final_score'),
        );
        $this->addNullableColumn(
            'tilawah_final_assessments',
            'tajwid_final_score',
            fn (Blueprint $table) => $table->unsignedTinyInteger('tajwid_final_score')->nullable()->after('fluency_final_achievement'),
        );
        $this->addNullableColumn(
            'tilawah_final_assessments',
            'tajwid_final_achievement',
            fn (Blueprint $table) => $table->string('tajwid_final_achievement')->nullable()->after('tajwid_final_score'),
        );
        $this->addNullableColumn(
            'tilawah_final_assessments',
            'makhraj_final_score',
            fn (Blueprint $table) => $table->unsignedTinyInteger('makhraj_final_score')->nullable()->after('tajwid_final_achievement'),
        );
        $this->addNullableColumn(
            'tilawah_final_assessments',
            'makhraj_final_achievement',
            fn (Blueprint $table) => $table->string('makhraj_final_achievement')->nullable()->after('makhraj_final_score'),
        );

        Schema::table('tilawah_final_assessments', function (Blueprint $table) {
            $table->unsignedTinyInteger('final_fluency_score')->nullable()->change();
            $table->unsignedTinyInteger('final_tajwid_score')->nullable()->change();
            $table->unsignedTinyInteger('final_makhraj_score')->nullable()->change();
        });
    }

    public function down(): void
    {
        $this->assertPlacementUniqueCanBeRestored('tahfidz_final_assessments');
        $this->assertPlacementUniqueCanBeRestored('tilawah_final_assessments');
        $this->assertLegacyTilawahScoresCanBeRestored();

        // Restore the replacement index before removing the regular FK index.
        $this->restorePlacementUnique(
            'tahfidz_final_assessments',
            'tahfidz_final_assessments_student_placement_id_unique',
            'tahfidz_final_placement_index',
        );
        $this->restorePlacementUnique(
            'tilawah_final_assessments',
            'tilawah_final_assessments_student_placement_id_unique',
            'tilawah_final_placement_index',
        );

        Schema::table('tilawah_final_assessments', function (Blueprint $table) {
            $table->unsignedTinyInteger('final_fluency_score')->nullable(false)->change();
            $table->unsignedTinyInteger('final_tajwid_score')->nullable(false)->change();
            $table->unsignedTinyInteger('final_makhraj_score')->nullable(false)->change();
        });

        $this->dropProgressRelation('tilawah_final_assessments', 'tilawah_progress_record_id');
        $this->dropColumnsIfPresent('tilawah_final_assessments', [
            'fluency_final_score',
            'fluency_final_achievement',
            'tajwid_final_score',
            'tajwid_final_achievement',
            'makhraj_final_score',
            'makhraj_final_achievement',
        ]);

        $this->dropProgressRelation('tahfidz_final_assessments', 'tahfidz_progress_record_id');
    }

    private function replacePlacementUniqueWithIndex(
        string $table,
        string $uniqueIndex,
        string $regularIndex,
    ): void {
        if (! Schema::hasIndex($table, $regularIndex)) {
            Schema::table($table, function (Blueprint $blueprint) use ($regularIndex) {
                $blueprint->index('student_placement_id', $regularIndex);
            });
        }

        if (Schema::hasIndex($table, $uniqueIndex)) {
            Schema::table($table, function (Blueprint $blueprint) use ($uniqueIndex) {
                $blueprint->dropUnique($uniqueIndex);
            });
        }
    }

    private function ensureProgressRelation(
        string $table,
        string $column,
        string $foreignTable,
    ): void {
        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, function (Blueprint $blueprint) use ($column) {
                $blueprint->foreignId($column)->nullable()->after('id');
            });
        }

        $uniqueIndex = $table.'_'.$column.'_unique';

        if (! Schema::hasIndex($table, $uniqueIndex)) {
            Schema::table($table, function (Blueprint $blueprint) use ($column, $uniqueIndex) {
                $blueprint->unique($column, $uniqueIndex);
            });
        }

        if (! Schema::hasForeignKey($table, [$column])) {
            Schema::table($table, function (Blueprint $blueprint) use ($column, $foreignTable) {
                $blueprint->foreign($column)
                    ->references('id')
                    ->on($foreignTable)
                    ->restrictOnDelete();
            });
        }
    }

    private function addNullableColumn(
        string $table,
        string $column,
        Closure $definition,
    ): void {
        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, $definition);
        }
    }

    private function restorePlacementUnique(
        string $table,
        string $uniqueIndex,
        string $regularIndex,
    ): void {
        if (! Schema::hasIndex($table, $uniqueIndex)) {
            Schema::table($table, function (Blueprint $blueprint) use ($uniqueIndex) {
                $blueprint->unique('student_placement_id', $uniqueIndex);
            });
        }

        if (Schema::hasIndex($table, $regularIndex)) {
            Schema::table($table, function (Blueprint $blueprint) use ($regularIndex) {
                $blueprint->dropIndex($regularIndex);
            });
        }
    }

    private function dropProgressRelation(string $table, string $column): void
    {
        if (! Schema::hasColumn($table, $column)) {
            return;
        }

        if (Schema::hasForeignKey($table, [$column])) {
            Schema::table($table, function (Blueprint $blueprint) use ($column) {
                $blueprint->dropForeign([$column]);
            });
        }

        $uniqueIndex = $table.'_'.$column.'_unique';

        if (Schema::hasIndex($table, $uniqueIndex)) {
            Schema::table($table, function (Blueprint $blueprint) use ($uniqueIndex) {
                $blueprint->dropUnique($uniqueIndex);
            });
        }

        Schema::table($table, function (Blueprint $blueprint) use ($column) {
            $blueprint->dropColumn($column);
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

    private function assertPlacementUniqueCanBeRestored(string $table): void
    {
        $hasDuplicates = DB::table($table)
            ->select('student_placement_id')
            ->groupBy('student_placement_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException(
                "Cannot roll back {$table}: multiple final assessments exist for one student placement."
            );
        }
    }

    private function assertLegacyTilawahScoresCanBeRestored(): void
    {
        $hasNullLegacyScores = DB::table('tilawah_final_assessments')
            ->whereNull('final_fluency_score')
            ->orWhereNull('final_tajwid_score')
            ->orWhereNull('final_makhraj_score')
            ->exists();

        if ($hasNullLegacyScores) {
            throw new RuntimeException(
                'Cannot roll back final assessment links: new records do not contain all legacy Tilawah scores.'
            );
        }
    }
};
