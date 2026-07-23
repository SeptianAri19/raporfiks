<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tahfidz_final_assessments')) {
            Schema::create('tahfidz_final_assessments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_placement_id')->unique()->constrained()->restrictOnDelete();
                $table->foreignId('teacher_id')->constrained()->restrictOnDelete();
                $table->unsignedTinyInteger('final_score');
                $table->string('final_achievement')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tilawah_final_assessments')) {
            Schema::create('tilawah_final_assessments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_placement_id')->unique()->constrained()->restrictOnDelete();
                $table->foreignId('teacher_id')->constrained()->restrictOnDelete();
                $table->unsignedTinyInteger('final_fluency_score');
                $table->unsignedTinyInteger('final_tajwid_score');
                $table->unsignedTinyInteger('final_makhraj_score');
                $table->string('final_achievement')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tilawah_final_assessments');
        Schema::dropIfExists('tahfidz_final_assessments');
    }
};
