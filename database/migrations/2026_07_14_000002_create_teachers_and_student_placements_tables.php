<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('employee_number')->unique();
            $table->string('position');
            $table->timestamps();
        });

        Schema::create('student_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('class');
            $table->string('academic_year');
            $table->enum('semester', ['Ganjil', 'Genap']);
            $table->timestamps();
        });

        Schema::create('placement_teacher', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_placement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['student_placement_id', 'teacher_id'], 'placement_teacher_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('placement_teacher');
        Schema::dropIfExists('student_placements');
        Schema::dropIfExists('teachers');
    }
};
