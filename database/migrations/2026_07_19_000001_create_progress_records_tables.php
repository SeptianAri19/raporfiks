<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tahfidz_progress_records')) {
            Schema::create('tahfidz_progress_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_placement_id')->constrained()->restrictOnDelete();
                $table->foreignId('teacher_id')->constrained()->restrictOnDelete();
                $table->date('assessment_date');
                $table->string('juz', 50);
                $table->text('surah_or_description')->nullable();
                $table->unsignedTinyInteger('daily_score')->nullable();
                $table->string('daily_achievement')->nullable();
                $table->timestamps();

                $table->index('student_placement_id', 'tahfidz_progress_placement_index');
                $table->index('assessment_date', 'tahfidz_progress_date_index');
                $table->index(
                    ['student_placement_id', 'assessment_date'],
                    'tahfidz_progress_placement_date_index'
                );
            });
        }

        if (! Schema::hasTable('tilawah_progress_records')) {
            Schema::create('tilawah_progress_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_placement_id')->constrained()->restrictOnDelete();
                $table->foreignId('teacher_id')->constrained()->restrictOnDelete();
                $table->date('assessment_date');
                $table->string('juz', 50);
                $table->text('surah_or_description')->nullable();
                $table->unsignedTinyInteger('fluency_score')->nullable();
                $table->string('fluency_achievement')->nullable();
                $table->unsignedTinyInteger('tajwid_score')->nullable();
                $table->string('tajwid_achievement')->nullable();
                $table->unsignedTinyInteger('makhraj_score')->nullable();
                $table->string('makhraj_achievement')->nullable();
                $table->timestamps();

                $table->index('student_placement_id', 'tilawah_progress_placement_index');
                $table->index('assessment_date', 'tilawah_progress_date_index');
                $table->index(
                    ['student_placement_id', 'assessment_date'],
                    'tilawah_progress_placement_date_index'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tilawah_progress_records');
        Schema::dropIfExists('tahfidz_progress_records');
    }
};
