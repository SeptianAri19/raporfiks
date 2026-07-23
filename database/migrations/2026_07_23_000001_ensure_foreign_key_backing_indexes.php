<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->ensureIndex(
            'student_placements',
            'student_id',
            'student_placements_student_id_index',
        );
        $this->ensureIndex(
            'tahfidz_final_assessments',
            'student_placement_id',
            'tahfidz_final_placement_index',
        );
        $this->ensureIndex(
            'tilawah_final_assessments',
            'student_placement_id',
            'tilawah_final_placement_index',
        );
    }

    public function down(): void
    {
        /*
         * The transition migrations own these indexes and remove them only
         * after restoring a safe replacement. Removing a possibly pre-existing
         * backing index here could break a foreign key on older databases.
         */
    }

    private function ensureIndex(string $table, string $column, string $index): void
    {
        if (! Schema::hasIndex($table, $index)) {
            Schema::table($table, function (Blueprint $blueprint) use ($column, $index) {
                $blueprint->index($column, $index);
            });
        }
    }
};
