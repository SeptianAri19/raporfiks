<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('academic_periods')) {
            Schema::create('academic_periods', function (Blueprint $table) {
                $table->id();
                $table->string('academic_year');
                $table->enum('semester', ['Ganjil', 'Genap']);
                $table->boolean('is_active')->default(false);
                $table->timestamps();
                $table->unique(['academic_year', 'semester'], 'academic_period_unique');
            });
        }

        if (! Schema::hasColumn('student_placements', 'academic_period_id')) {
            Schema::table('student_placements', function (Blueprint $table) {
                $table->foreignId('academic_period_id')->nullable()->after('student_id');
            });
        }

        if (! Schema::hasForeignKey('student_placements', ['academic_period_id'])) {
            Schema::table('student_placements', function (Blueprint $table) {
                $table->foreign('academic_period_id')
                    ->references('id')
                    ->on('academic_periods')
                    ->restrictOnDelete();
            });
        }

        DB::table('student_placements')
            ->select('academic_year', 'semester')
            ->distinct()
            ->orderBy('academic_year')
            ->orderBy('semester')
            ->each(function ($placement) {
                $periodId = DB::table('academic_periods')
                    ->where('academic_year', $placement->academic_year)
                    ->where('semester', $placement->semester)
                    ->value('id');

                if ($periodId === null) {
                    $periodId = DB::table('academic_periods')->insertGetId([
                        'academic_year' => $placement->academic_year,
                        'semester' => $placement->semester,
                        'is_active' => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('student_placements')
                    ->where('academic_year', $placement->academic_year)
                    ->where('semester', $placement->semester)
                    ->whereNull('academic_period_id')
                    ->update(['academic_period_id' => $periodId]);
            });

        Schema::table('student_placements', function (Blueprint $table) {
            $table->foreignId('academic_period_id')->nullable(false)->change();
        });

        if (! Schema::hasIndex('student_placements', 'student_period_unique')) {
            Schema::table('student_placements', function (Blueprint $table) {
                $table->unique(['student_id', 'academic_period_id'], 'student_period_unique');
            });
        }

        $now = now();
        DB::table('users')->where('role', 'guru')->orderBy('id')->each(function ($user) use ($now) {
            if (! DB::table('teachers')->where('user_id', $user->id)->exists()) {
                DB::table('teachers')->insert([
                    'user_id' => $user->id,
                    'employee_number' => null,
                    'position' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('student_placements', 'academic_period_id')) {
            // student_period_unique may be InnoDB's backing index for student_id.
            if (! Schema::hasIndex('student_placements', 'student_placements_student_id_index')) {
                Schema::table('student_placements', function (Blueprint $table) {
                    $table->index('student_id', 'student_placements_student_id_index');
                });
            }

            if (Schema::hasIndex('student_placements', 'student_period_unique')) {
                Schema::table('student_placements', function (Blueprint $table) {
                    $table->dropUnique('student_period_unique');
                });
            }

            if (Schema::hasForeignKey('student_placements', ['academic_period_id'])) {
                Schema::table('student_placements', function (Blueprint $table) {
                    $table->dropForeign(['academic_period_id']);
                });
            }

            Schema::table('student_placements', function (Blueprint $table) {
                $table->dropColumn('academic_period_id');
            });
        }

        Schema::dropIfExists('academic_periods');
    }
};
