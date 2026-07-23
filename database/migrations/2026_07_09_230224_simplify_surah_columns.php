<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('tahfidz_scores', function (Blueprint $table) {
            $table->dropColumn(['surah_awal', 'surah_akhir']);
            $table->string('surah')->nullable()->after('juz');
        });
        Schema::table('tilawah_scores', function (Blueprint $table) {
            $table->dropColumn(['surah_awal', 'ayat_awal', 'surah_akhir', 'ayat_akhir']);
            $table->string('surah')->nullable()->after('juz');
        });
    }

    public function down()
    {
        Schema::table('tahfidz_scores', function (Blueprint $table) {
            $table->dropColumn('surah');
            $table->string('surah_awal')->nullable();
            $table->string('surah_akhir')->nullable();
        });
        Schema::table('tilawah_scores', function (Blueprint $table) {
            $table->dropColumn('surah');
            $table->string('surah_awal')->nullable();
            $table->string('ayat_awal')->nullable();
            $table->string('surah_akhir')->nullable();
            $table->string('ayat_akhir')->nullable();
        });
    }
};
