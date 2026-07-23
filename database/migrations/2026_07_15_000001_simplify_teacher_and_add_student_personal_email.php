<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->string('employee_number')->nullable()->change();
            $table->string('position')->nullable()->change();
        });

        if (! Schema::hasColumn('students', 'personal_email')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('personal_email')->nullable()->unique()->after('nis');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('students', 'personal_email')) {
            if (Schema::hasIndex('students', 'students_personal_email_unique')) {
                Schema::table('students', function (Blueprint $table) {
                    $table->dropUnique('students_personal_email_unique');
                });
            }

            Schema::table('students', function (Blueprint $table) {
                $table->dropColumn('personal_email');
            });
        }

        DB::table('teachers')->whereNull('employee_number')->orderBy('id')->each(function ($teacher) {
            DB::table('teachers')->where('id', $teacher->id)->update(['employee_number' => 'LEGACY-'.$teacher->id]);
        });
        DB::table('teachers')->whereNull('position')->update(['position' => '-']);

        Schema::table('teachers', function (Blueprint $table) {
            $table->string('employee_number')->nullable(false)->change();
            $table->string('position')->nullable(false)->change();
        });
    }
};
