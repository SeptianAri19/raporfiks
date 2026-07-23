<?php

namespace Tests\Feature;

use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_page_has_working_modal_hooks_fixed_semesters_and_requested_card_order(): void
    {
        $period = AcademicPeriod::create([
            'academic_year' => '2024/2025',
            'semester' => 'Ganjil',
            'is_active' => true,
        ]);
        AcademicPeriod::create([
            'academic_year' => '2024/2025',
            'semester' => 'Genap',
        ]);
        $otherPeriod = AcademicPeriod::create([
            'academic_year' => '2025/2026',
            'semester' => 'Ganjil',
        ]);
        AcademicPeriod::create([
            'academic_year' => '2025/2026',
            'semester' => 'Genap',
        ]);
        $guru = User::factory()->create(['role' => 'guru']);
        ClassAssignment::create([
            'academic_period_id' => $period->id,
            'class_name' => 'VI A',
            'homeroom_teacher_id' => $guru->id,
        ]);

        $response = $this->actingAs($this->admin())->get(route('admin.settings.index'));

        $response
            ->assertOk()
            ->assertSee('data-open-academic-year-modal', false)
            ->assertSee('id="academicYearCreateButton"', false)
            ->assertDontSee('id="openAcademicYearModal"', false)
            ->assertSee('data-academic-year-mode="create"', false)
            ->assertSee('id="academicYearModal"', false)
            ->assertSee('function openAcademicYearModal(', false)
            ->assertSee('academic-year-edit-action', false)
            ->assertSee('data-academic-year-id="'.$period->id.'"', false)
            ->assertSee('data-academic-year-value="2024/2025"', false)
            ->assertSee('data-academic-year-update-url="'.route('admin.settings.academic-years.update', $period).'"', false)
            ->assertSee('data-academic-year-id="'.$otherPeriod->id.'"', false)
            ->assertSee('data-academic-year-value="2025/2026"', false)
            ->assertSee('data-academic-year-update-url="'.route('admin.settings.academic-years.update', $otherPeriod).'"', false)
            ->assertSee('academic-year-delete-action', false)
            ->assertSee("confirm('Yakin ingin menghapus tahun ajaran ini?')", false)
            ->assertSee('data-close-academic-year-modal', false)
            ->assertSee("button.addEventListener('click'", false)
            ->assertSee("document.addEventListener('DOMContentLoaded', initializeAcademicYearModal)", false)
            ->assertDontSee('onclick="openAcademicYearModal', false)
            ->assertSee('data-open-class-modal', false)
            ->assertSee('id="classModal"', false)
            ->assertSee('function openClassModal(', false)
            ->assertSeeText('2024/2025 — Ganjil')
            ->assertSeeText('2024/2025 — Genap')
            ->assertSee('value="Ganjil"', false)
            ->assertSee('value="Genap"', false)
            ->assertSee('settings-primary-action', false)
            ->assertSee('settings-edit-action', false)
            ->assertSee('settings-delete-action', false)
            ->assertSee("confirm('Yakin ingin menghapus data kelas ini?')", false)
            ->assertDontSee('name="teks_validasi_qr"', false);

        $html = $response->getContent();
        $this->assertOrdered($html, [
            'Tahun Ajaran dan Periode Aktif',
            'Identitas dan Kop Sekolah',
            'Kelas dan Wali Kelas',
            'Kepala Madrasah dan QR',
            'Simpan Pengaturan',
        ]);
    }

    public function test_admin_can_store_academic_year_and_both_fixed_semesters_are_created(): void
    {
        $response = $this->actingAs($this->admin())->post(
            route('admin.settings.academic-years.store'),
            [
                'settings_action' => 'academic_year',
                'academic_year' => '2025/2026',
            ],
        );

        $response
            ->assertRedirect()
            ->assertSessionHas('success', 'Tahun ajaran berhasil ditambahkan.');
        $this->assertDatabaseHas('academic_periods', [
            'academic_year' => '2025/2026',
            'semester' => 'Ganjil',
        ]);
        $this->assertDatabaseHas('academic_periods', [
            'academic_year' => '2025/2026',
            'semester' => 'Genap',
        ]);
        $this->assertSame(
            ['2025/2026'],
            json_decode(Setting::query()->where('key', 'tahun_ajaran_list')->value('value'), true),
        );

        $this->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSeeText('2025/2026')
            ->assertSeeText('2025/2026 — Ganjil')
            ->assertSeeText('2025/2026 — Genap');
    }

    public function test_academic_year_rejects_invalid_sequence_invalid_separator_and_duplicate(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.settings.academic-years.store'), ['academic_year' => '2025/2027'])
            ->assertSessionHasErrors('academic_year');
        $this->actingAs($admin)
            ->post(route('admin.settings.academic-years.store'), ['academic_year' => '2025-2026'])
            ->assertSessionHasErrors('academic_year');

        AcademicPeriod::create([
            'academic_year' => '2025/2026',
            'semester' => 'Ganjil',
        ]);
        $this->actingAs($admin)
            ->post(route('admin.settings.academic-years.store'), ['academic_year' => '2025/2026'])
            ->assertSessionHasErrors('academic_year');

        $this->assertDatabaseCount('academic_periods', 1);
    }

    public function test_academic_year_validation_reopens_the_correct_modal_with_old_input_and_inline_error(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)
            ->from(route('admin.settings.index'))
            ->followingRedirects()
            ->post(route('admin.settings.academic-years.store'), [
                'settings_action' => 'academic_year',
                'academic_year' => '2025/2027',
            ])
            ->assertOk();

        $response
            ->assertSee('value="2025/2027"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSeeText('Tahun kedua harus satu angka lebih besar dari tahun pertama.')
            ->assertSee("mode: academicYearOldInput.id ? 'edit' : 'create'", false);
    }

    public function test_admin_can_safely_edit_and_delete_an_unused_academic_year(): void
    {
        [$firstPeriod] = $this->academicYear('2024/2025');
        $this->academicYear('2025/2026');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.settings.academic-years.update', $firstPeriod), [
                'settings_action' => 'academic_year',
                'academic_year_id' => $firstPeriod->id,
                'academic_year' => '2025/2026',
            ])
            ->assertSessionHasErrors('academic_year');

        $this->actingAs($admin)
            ->put(route('admin.settings.academic-years.update', $firstPeriod), [
                'settings_action' => 'academic_year',
                'academic_year_id' => $firstPeriod->id,
                'academic_year' => '2026/2027',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Tahun ajaran berhasil diperbarui.');

        $this->assertDatabaseMissing('academic_periods', ['academic_year' => '2024/2025']);
        $this->assertDatabaseHas('academic_periods', [
            'academic_year' => '2026/2027',
            'semester' => 'Ganjil',
        ]);
        $this->assertDatabaseHas('academic_periods', [
            'academic_year' => '2026/2027',
            'semester' => 'Genap',
        ]);

        $this->delete(route('admin.settings.academic-years.destroy', $firstPeriod))
            ->assertRedirect()
            ->assertSessionHas('success', 'Tahun ajaran berhasil dihapus.');

        $this->assertDatabaseMissing('academic_periods', ['academic_year' => '2026/2027']);
        $this->assertSame(
            ['2025/2026'],
            json_decode(Setting::query()->where('key', 'tahun_ajaran_list')->value('value'), true),
        );
    }

    public function test_used_academic_year_cannot_be_edited_or_deleted(): void
    {
        [$period] = $this->academicYear('2025/2026');
        $guru = User::factory()->create(['role' => 'guru']);
        ClassAssignment::create([
            'academic_period_id' => $period->id,
            'class_name' => 'VI A',
            'homeroom_teacher_id' => $guru->id,
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.settings.academic-years.update', $period), [
                'academic_year' => '2026/2027',
            ])
            ->assertSessionHasErrors([
                'academic_year' => 'Tahun ajaran tidak dapat diubah karena sudah digunakan.',
            ]);
        $this->actingAs($admin)
            ->delete(route('admin.settings.academic-years.destroy', $period))
            ->assertSessionHasErrors([
                'academic_year' => 'Tahun ajaran tidak dapat dihapus karena sudah digunakan.',
            ]);

        $this->assertDatabaseCount('academic_periods', 2);
        $this->assertDatabaseHas('academic_periods', ['academic_year' => '2025/2026']);
    }

    public function test_changing_active_period_persists_without_changing_existing_placement_history(): void
    {
        [$oldPeriod] = $this->academicYear('2024/2025');
        [, $newPeriod] = $this->academicYear('2025/2026');
        $oldPeriod->update(['is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru']);
        $class = ClassAssignment::create([
            'academic_period_id' => $oldPeriod->id,
            'class_name' => 'V A',
            'homeroom_teacher_id' => $guru->id,
        ]);
        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'nis' => 'SETTINGS-01',
            'class' => 'V A',
        ]);
        $placement = StudentPlacement::create([
            'student_id' => $student->id,
            'academic_period_id' => $oldPeriod->id,
            'class_assignment_id' => $class->id,
            'class' => 'V A',
            'academic_year' => '2024/2025',
            'semester' => 'Ganjil',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.settings.update'), [
                'active_period_id' => $newPeriod->id,
                'kepala_sekolah' => 'Kepala Madrasah',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertFalse($oldPeriod->fresh()->is_active);
        $this->assertTrue($newPeriod->fresh()->is_active);
        $this->assertSame($oldPeriod->id, $placement->fresh()->academic_period_id);
        $this->assertSame('2024/2025', $placement->fresh()->academic_year);
        $this->assertSame('Ganjil', $placement->fresh()->semester);
        $this->get(route('admin.settings.index'))
            ->assertSee('<option value="'.$newPeriod->id.'" selected>', false);
    }

    public function test_legacy_qr_validation_text_is_not_overwritten_by_settings_form(): void
    {
        Setting::create([
            'key' => 'teks_validasi_qr',
            'value' => 'Teks legacy tetap disimpan',
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.settings.update'), [
                'kepala_sekolah' => 'Kepala Madrasah',
                'nip_kepala_sekolah' => '12345',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('settings', [
            'key' => 'teks_validasi_qr',
            'value' => 'Teks legacy tetap disimpan',
        ]);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /**
     * @return array{AcademicPeriod, AcademicPeriod}
     */
    private function academicYear(string $academicYear): array
    {
        return [
            AcademicPeriod::create([
                'academic_year' => $academicYear,
                'semester' => 'Ganjil',
            ]),
            AcademicPeriod::create([
                'academic_year' => $academicYear,
                'semester' => 'Genap',
            ]),
        ];
    }

    /**
     * @param  list<string>  $needles
     */
    private function assertOrdered(string $html, array $needles): void
    {
        $lastPosition = -1;

        foreach ($needles as $needle) {
            $position = strpos($html, $needle);

            $this->assertIsInt($position, "Teks [{$needle}] tidak ditemukan.");
            $this->assertGreaterThan($lastPosition, $position, "Urutan [{$needle}] tidak sesuai.");
            $lastPosition = $position;
        }
    }
}
