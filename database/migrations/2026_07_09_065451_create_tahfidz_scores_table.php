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
        Schema::create('tahfidz_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year'); // Contoh: 2023/2024
            $table->enum('semester', ['Ganjil', 'Genap']);
            $table->string('month_year'); // Contoh: November 2023
            $table->string('juz');
            $table->integer('nilai_harian')->nullable();
            $table->string('prestasi_harian')->nullable();
            $table->integer('nilai_uts')->nullable();
            $table->string('prestasi_uts')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tahfidz_scores');
    }
};
