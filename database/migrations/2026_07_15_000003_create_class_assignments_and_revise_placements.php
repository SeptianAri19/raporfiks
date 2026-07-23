<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('class_assignments')) {
            Schema::create('class_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('academic_period_id')->constrained()->restrictOnDelete();
                $table->string('class_name');
                $table->foreignId('homeroom_teacher_id')->nullable()->constrained('users')->restrictOnDelete();
                $table->timestamps();
                $table->unique(['academic_period_id', 'class_name'], 'period_class_unique');
            });
        }

        // student_period_unique can be the only index supporting the student_id FK.
        if (! Schema::hasIndex('student_placements', 'student_placements_student_id_index')) {
            Schema::table('student_placements', function (Blueprint $table) {
                $table->index('student_id', 'student_placements_student_id_index');
            });
        }

        if (Schema::hasIndex('student_placements', 'student_period_unique')) {
            Schema::table('student_placements', function (Blueprint $table) {
                $table->dropUnique('student_period_unique');
            });
        }

        $this->ensurePlacementForeignId('class_assignment_id', 'class_assignments', 'academic_period_id');
        $this->ensurePlacementForeignId('primary_teacher_id', 'users', 'class');

        DB::table('student_placements')
            ->select('academic_period_id', 'class')
            ->distinct()
            ->orderBy('academic_period_id')
            ->orderBy('class')
            ->each(function ($row) {
                $classAssignmentId = DB::table('class_assignments')
                    ->where('academic_period_id', $row->academic_period_id)
                    ->where('class_name', $row->class)
                    ->value('id');

                if ($classAssignmentId === null) {
                    $classAssignmentId = DB::table('class_assignments')->insertGetId([
                        'academic_period_id' => $row->academic_period_id,
                        'class_name' => $row->class,
                        // Legacy placements do not identify a homeroom teacher.
                        'homeroom_teacher_id' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('student_placements')
                    ->where('academic_period_id', $row->academic_period_id)
                    ->where('class', $row->class)
                    ->whereNull('class_assignment_id')
                    ->update(['class_assignment_id' => $classAssignmentId]);
            });

        if (! Schema::hasIndex('student_placements', 'student_class_assignment_unique')) {
            Schema::table('student_placements', function (Blueprint $table) {
                $table->unique(
                    ['student_id', 'class_assignment_id'],
                    'student_class_assignment_unique'
                );
            });
        }
    }

    public function down(): void
    {
        $this->assertStudentPeriodCanBeRestored();

        if (Schema::hasIndex('student_placements', 'student_class_assignment_unique')) {
            Schema::table('student_placements', function (Blueprint $table) {
                $table->dropUnique('student_class_assignment_unique');
            });
        }

        $this->dropPlacementForeignIdIfPresent('primary_teacher_id');
        $this->dropPlacementForeignIdIfPresent('class_assignment_id');

        if (! Schema::hasIndex('student_placements', 'student_period_unique')) {
            Schema::table('student_placements', function (Blueprint $table) {
                $table->unique(
                    ['student_id', 'academic_period_id'],
                    'student_period_unique'
                );
            });
        }

        if (Schema::hasIndex('student_placements', 'student_placements_student_id_index')) {
            Schema::table('student_placements', function (Blueprint $table) {
                $table->dropIndex('student_placements_student_id_index');
            });
        }

        Schema::dropIfExists('class_assignments');
    }

    private function ensurePlacementForeignId(string $column, string $foreignTable, string $after): void
    {
        if (! Schema::hasColumn('student_placements', $column)) {
            Schema::table('student_placements', function (Blueprint $table) use ($column, $after) {
                $table->foreignId($column)->nullable()->after($after);
            });
        }

        if (! Schema::hasForeignKey('student_placements', [$column])) {
            Schema::table('student_placements', function (Blueprint $table) use ($column, $foreignTable) {
                $table->foreign($column)
                    ->references('id')
                    ->on($foreignTable)
                    ->restrictOnDelete();
            });
        }
    }

    private function dropPlacementForeignIdIfPresent(string $column): void
    {
        if (! Schema::hasColumn('student_placements', $column)) {
            return;
        }

        if (Schema::hasForeignKey('student_placements', [$column])) {
            Schema::table('student_placements', function (Blueprint $table) use ($column) {
                $table->dropForeign([$column]);
            });
        }

        Schema::table('student_placements', function (Blueprint $table) use ($column) {
            $table->dropColumn($column);
        });
    }

    private function assertStudentPeriodCanBeRestored(): void
    {
        if (! Schema::hasColumn('student_placements', 'class_assignment_id')) {
            return;
        }

        $hasDuplicates = DB::table('student_placements')
            ->select('student_id', 'academic_period_id')
            ->groupBy('student_id', 'academic_period_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException(
                'Cannot roll back class assignments: a student has multiple placements in one academic period.'
            );
        }
    }
};
