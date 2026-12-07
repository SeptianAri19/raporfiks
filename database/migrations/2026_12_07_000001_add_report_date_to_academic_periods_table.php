<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('academic_periods', 'report_date')) {
            Schema::table('academic_periods', function (Blueprint $table) {
                $table->date('report_date')->nullable()->after('is_active');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('academic_periods', 'report_date')) {
            Schema::table('academic_periods', function (Blueprint $table) {
                $table->dropColumn('report_date');
            });
        }
    }
};
