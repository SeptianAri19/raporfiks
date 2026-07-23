<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseMigrationSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_final_assessment_indexes_and_foreign_keys_match_the_latest_relationships(): void
    {
        $this->assertFinalAssessmentSchema(
            'tahfidz_final_assessments',
            'tahfidz_progress_record_id',
            'tahfidz_final_placement_index',
            'tahfidz_final_assessments_student_placement_id_unique',
        );
        $this->assertFinalAssessmentSchema(
            'tilawah_final_assessments',
            'tilawah_progress_record_id',
            'tilawah_final_placement_index',
            'tilawah_final_assessments_student_placement_id_unique',
        );
    }

    public function test_student_placement_foreign_key_has_a_regular_backing_index(): void
    {
        $this->assertTrue(
            Schema::hasIndex('student_placements', 'student_placements_student_id_index')
        );
        $this->assertTrue(
            Schema::hasForeignKey('student_placements', ['student_id'])
        );
        $this->assertFalse(
            Schema::hasIndex('student_placements', 'student_period_unique')
        );
    }

    public function test_all_migrations_can_roll_back_and_run_again_on_an_isolated_database(): void
    {
        $databasePath = tempnam(sys_get_temp_dir(), 'e-raport-migration-');
        $this->assertNotFalse($databasePath);

        config()->set('database.connections.migration_audit', [
            'driver' => 'sqlite',
            'database' => $databasePath,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);

        try {
            Artisan::call('migrate', [
                '--database' => 'migration_audit',
                '--force' => true,
            ]);
            $this->assertTrue(
                Schema::connection('migration_audit')->hasTable('report_verifications')
            );

            Artisan::call('migrate:rollback', [
                '--database' => 'migration_audit',
                '--step' => 99,
                '--force' => true,
            ]);
            $this->assertFalse(
                Schema::connection('migration_audit')->hasTable('users')
            );

            Artisan::call('migrate', [
                '--database' => 'migration_audit',
                '--force' => true,
            ]);
            $this->assertTrue(
                Schema::connection('migration_audit')->hasTable('report_verifications')
            );
        } finally {
            DB::purge('migration_audit');
            @unlink($databasePath);
        }
    }

    private function assertFinalAssessmentSchema(
        string $table,
        string $progressColumn,
        string $placementIndex,
        string $oldPlacementUnique,
    ): void {
        $this->assertTrue(Schema::hasIndex($table, $placementIndex));
        $this->assertFalse(Schema::hasIndex($table, $oldPlacementUnique));
        $this->assertTrue(Schema::hasIndex($table, $table.'_'.$progressColumn.'_unique'));
        $this->assertTrue(Schema::hasForeignKey($table, ['student_placement_id']));
        $this->assertTrue(Schema::hasForeignKey($table, [$progressColumn]));
    }
}
