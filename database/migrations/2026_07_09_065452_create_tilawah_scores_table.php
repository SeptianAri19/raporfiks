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
        Schema::create('tilawah_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');
            $table->enum('semester', ['Ganjil', 'Genap']);
            $table->string('juz');
            $table->string('surah_awal');
            $table->string('ayat_awal');
            $table->string('surah_akhir');
            $table->string('ayat_akhir');
            // Komponen Kelancaran
            $table->integer('kelancaran_nh')->nullable();
            $table->string('kelancaran_ph')->nullable();
            $table->integer('kelancaran_nuts')->nullable();
            $table->string('kelancaran_puts')->nullable();
            // Komponen Tajwid
            $table->integer('tajwid_nh')->nullable();
            $table->string('tajwid_ph')->nullable();
            $table->integer('tajwid_nuts')->nullable();
            $table->string('tajwid_puts')->nullable();
            // Komponen Makhroj
            $table->integer('makhroj_nh')->nullable();
            $table->string('makhroj_ph')->nullable();
            $table->integer('makhroj_nuts')->nullable();
            $table->string('makhroj_puts')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tilawah_scores');
    }
};
