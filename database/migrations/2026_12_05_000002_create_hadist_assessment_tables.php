<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('hadist_progress_records')) {
            Schema::create('hadist_progress_records', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_placement_id')->constrained()->restrictOnDelete();
                $table->foreignId('teacher_id')->constrained()->restrictOnDelete();
                $table->date('assessment_date');
                $table->string('title', 100)->nullable();
                $table->text('description')->nullable();
                $table->string('daily_achievement_category', 30)->nullable();
                $table->timestamps();

                $table->index('student_placement_id', 'hadist_progress_placement_index');
                $table->index('assessment_date', 'hadist_progress_date_index');
            });
        }

        if (! Schema::hasTable('hadist_final_assessments')) {
            Schema::create('hadist_final_assessments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_placement_id')->constrained()->restrictOnDelete();
                $table->foreignId('teacher_id')->constrained()->restrictOnDelete();
                $table->date('assessment_date')->nullable();
                $table->text('hadist_name')->nullable();
                $table->string('final_achievement_category', 30)->nullable();
                $table->timestamps();

                $table->index('student_placement_id', 'hadist_final_placement_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hadist_final_assessments');
        Schema::dropIfExists('hadist_progress_records');
    }
};
