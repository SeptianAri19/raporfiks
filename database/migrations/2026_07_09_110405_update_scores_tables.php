<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('tahfidz_scores', function (Blueprint $table) {
            $table->string('surah_awal')->nullable()->after('juz');
            $table->string('surah_akhir')->nullable()->after('surah_awal');
        });

        Schema::create('tajwid_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');
            $table->string('semester');
            $table->string('materi')->default('Metode UMMI Materi Ghorib');
            $table->integer('nilai_harian')->nullable();
            $table->string('prestasi_harian')->nullable();
            $table->integer('nilai_uts')->nullable();
            $table->string('prestasi_uts')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('tajwid_scores');
        Schema::table('tahfidz_scores', function (Blueprint $table) {
            $table->dropColumn(['surah_awal', 'surah_akhir']);
        });
    }
};
