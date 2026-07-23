<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('student_placements', 'primary_teacher_id')) {
            return;
        }

        if (Schema::hasForeignKey('student_placements', ['primary_teacher_id'])) {
            Schema::table('student_placements', fn (Blueprint $table) => $table->dropForeign(['primary_teacher_id']));
        }

        Schema::table('student_placements', fn (Blueprint $table) => $table->dropColumn('primary_teacher_id'));
    }

    public function down(): void
    {
        if (! Schema::hasColumn('student_placements', 'primary_teacher_id')) {
            Schema::table('student_placements', fn (Blueprint $table) => $table->foreignId('primary_teacher_id')->nullable());
        }

        if (! Schema::hasForeignKey('student_placements', ['primary_teacher_id'])) {
            Schema::table('student_placements', function (Blueprint $table) {
                $table->foreign('primary_teacher_id')
                    ->references('id')
                    ->on('users')
                    ->restrictOnDelete();
            });
        }
    }
};
