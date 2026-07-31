@php
    $finalErrorBag = $material === 'tahfidz' ? 'tahfidzFinal' : 'tilawahFinal';
    $progressIdField = $material === 'tahfidz' ? 'tahfidz_progress_record_id' : 'tilawah_progress_record_id';
    $finalStoreRoute = $material === 'tahfidz'
        ? route('guru.assessments.tahfidz-final-assessment.store', ['studentPlacement' => $placement->id])
        : route('guru.assessments.tilawah-final-assessment.store', ['studentPlacement' => $placement->id]);
    $selectedProgress = $history->firstWhere('id', (int) old('_final_progress_record_id'));
    $selectedFinal = $selectedProgress?->finalAssessment;
    $finalIsEditing = old('_final_form_mode') === 'edit'
        && $selectedFinal !== null
        && $selectedFinal->id === (int) old('_final_record_id');
    $finalFormRoute = $finalIsEditing
        ? ($material === 'tahfidz'
            ? route('guru.assessments.tahfidz-final-assessment.update', [
                'studentPlacement' => $placement->id,
                'tahfidzFinalAssessmentRecord' => $selectedFinal->id,
            ])
            : route('guru.assessments.tilawah-final-assessment.update', [
                'studentPlacement' => $placement->id,
                'tilawahFinalAssessmentRecord' => $selectedFinal->id,
            ]))
        : $finalStoreRoute;
    $selectedContext = $selectedProgress
        ? $selectedProgress->assessment_date->format('d/m/Y').' · '.$selectedProgress->juz.' — '.$selectedProgress->surah_or_description
        : '';
@endphp

<div id="final-panel" role="tabpanel" aria-labelledby="final-tab" class="p-4 sm:p-6 {{ $finalTabActive ? '' : 'hidden' }}">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Penilaian Akhir</p>
        <h2 class="mt-1 text-lg font-bold text-on-surface">Materi {{ $materialLabel }}</h2>
        <p class="mt-1 text-sm text-on-surface-variant">Pilih data perkembangan yang akan dilengkapi prestasi akhirnya.</p>
    </div>

    <div class="mt-5 space-y-3" aria-label="Daftar perkembangan untuk penilaian akhir {{ $materialLabel }}">
        @forelse($history as $record)
            @php
                $finalAssessment = $record->finalAssessment;
            @endphp
            <article class="rounded-2xl border border-outline-variant bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal Penilaian</p>
                        <p class="mt-1 font-bold text-on-surface">{{ $record->assessment_date->format('d/m/Y') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if($finalAssessment)
                            <button
                                type="button"
                                data-edit-final
                                data-action="{{ $material === 'tahfidz'
                                    ? route('guru.assessments.tahfidz-final-assessment.update', ['studentPlacement' => $placement->id, 'tahfidzFinalAssessmentRecord' => $finalAssessment->id])
                                    : route('guru.assessments.tilawah-final-assessment.update', ['studentPlacement' => $placement->id, 'tilawahFinalAssessmentRecord' => $finalAssessment->id]) }}"
                                data-progress-id="{{ $record->id }}"
                                data-record-id="{{ $finalAssessment->id }}"
                                data-context="{{ $record->assessment_date->format('d/m/Y').' · '.$record->juz.' — '.$record->surah_or_description }}"
                                @if($material === 'tahfidz')
                                    data-final-achievement-category="{{ \App\Enums\AssessmentAchievement::valueFor($finalAssessment->final_achievement_category) }}"
                                @else
                                    data-fluency-final-achievement-category="{{ \App\Enums\AssessmentAchievement::valueFor($finalAssessment->fluency_final_achievement_category) }}"
                                    data-tajwid-final-achievement-category="{{ \App\Enums\AssessmentAchievement::valueFor($finalAssessment->tajwid_final_achievement_category) }}"
                                    data-makhraj-final-achievement-category="{{ \App\Enums\AssessmentAchievement::valueFor($finalAssessment->makhraj_final_achievement_category) }}"
                                @endif
                                class="inline-flex min-h-10 items-center gap-1 rounded-lg px-3 py-2 text-sm font-semibold text-primary transition hover:bg-primary/10"
                            >
                                <span class="material-symbols-outlined text-lg">edit</span>
                                Edit
                            </button>
                            <form method="POST" action="{{ $material === 'tahfidz'
                                ? route('guru.assessments.tahfidz-final-assessment.destroy', ['studentPlacement' => $placement->id, 'tahfidzFinalAssessmentRecord' => $finalAssessment->id])
                                : route('guru.assessments.tilawah-final-assessment.destroy', ['studentPlacement' => $placement->id, 'tilawahFinalAssessmentRecord' => $finalAssessment->id]) }}" onsubmit="return confirm('Hapus penilaian akhir {{ $materialLabel }} ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-10 items-center gap-1 rounded-lg px-3 py-2 text-sm font-semibold text-error transition hover:bg-error/10">
                                    <span class="material-symbols-outlined text-lg">delete</span>
                                    Hapus
                                </button>
                            </form>
                        @else
                            <button
                                type="button"
                                data-create-final
                                data-progress-id="{{ $record->id }}"
                                data-context="{{ $record->assessment_date->format('d/m/Y').' · '.$record->juz.' — '.$record->surah_or_description }}"
                                class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90"
                            >
                                <span class="material-symbols-outlined text-lg">add</span>
                                Isi Penilaian Akhir
                            </button>
                        @endif
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-1 gap-4 border-t border-outline-variant pt-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Juz</dt>
                        <dd class="mt-1 font-semibold text-on-surface">{{ $record->juz }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Surah/Keterangan</dt>
                        <dd class="mt-1 whitespace-pre-line text-sm font-medium text-on-surface">{{ $record->surah_or_description }}</dd>
                    </div>

                    @if($material === 'tahfidz')
                        <div class="detail-field">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Prestasi Harian</dt>
                            <dd class="mt-1"><span class="arabic-value text-lg font-semibold text-on-surface" dir="rtl">{{ $record->daily_achievement_arabic }}</span></dd>
                        </div>
                        <div class="detail-field">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Prestasi Akhir</dt>
                            <dd class="mt-1"><span class="arabic-value text-lg font-bold text-on-surface" dir="rtl">{{ $finalAssessment?->final_achievement_arabic ?? '-' }}</span></dd>
                        </div>
                    @else
                        @foreach([
                            ['key' => 'fluency', 'label' => 'Kelancaran'],
                            ['key' => 'tajwid', 'label' => 'Tajwid'],
                            ['key' => 'makhraj', 'label' => 'Makhraj'],
                        ] as $component)
                            @php
                                $achievementField = $component['key'].'_achievement_arabic';
                                $finalAchievementField = $component['key'].'_final_achievement_arabic';
                            @endphp
                            <div class="detail-field">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">{{ $component['label'] }}</dt>
                                <dd class="mt-1 text-sm text-on-surface">
                                    <span class="block font-semibold">Prestasi Harian:</span>
                                    <span class="arabic-value text-lg" dir="rtl">{{ $record->{$achievementField} }}</span>
                                </dd>
                                <dd class="mt-2 text-sm text-on-surface">
                                    <span class="block font-semibold">Prestasi Akhir:</span>
                                    <span class="arabic-value text-lg" dir="rtl">{{ $finalAssessment?->{$finalAchievementField} ?? '-' }}</span>
                                </dd>
                            </div>
                        @endforeach
                    @endif
                </dl>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-outline-variant bg-surface-container-low px-5 py-10 text-center">
                <span class="material-symbols-outlined text-4xl text-on-surface-variant">history</span>
                <p class="mt-2 font-semibold text-on-surface">Belum ada data perkembangan.</p>
                <p class="mt-1 text-sm text-on-surface-variant">Penilaian akhir dapat diisi setelah data perkembangan ditambahkan.</p>
            </div>
        @endforelse
    </div>
</div>

<div id="final-assessment-modal" class="app-modal fixed inset-0 z-[80] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="final-assessment-modal-title" data-open-on-error="{{ $errors->getBag($finalErrorBag)->any() ? 'true' : 'false' }}">
    <div class="app-modal-panel max-h-[calc(100vh-2rem)] w-full {{ $material === 'tahfidz' ? 'max-w-xl' : 'max-w-2xl' }} overflow-y-auto rounded-2xl bg-white shadow-xl">
        <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-outline-variant bg-white px-5 py-4 sm:px-6">
            <h2 id="final-assessment-modal-title" class="text-lg font-bold text-on-surface">{{ $finalIsEditing ? 'Edit' : 'Isi' }} Penilaian Akhir {{ $materialLabel }}</h2>
            <button type="button" data-close-final class="rounded-lg p-2 text-on-surface-variant transition hover:bg-surface-container-low" aria-label="Tutup popup">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="final-assessment-form" method="POST" action="{{ $finalFormRoute }}" data-create-action="{{ $finalStoreRoute }}" data-material-label="{{ $materialLabel }}" class="space-y-6 p-5 sm:p-6">
            @csrf
            <input id="final-method" type="hidden" name="_method" value="PUT" @disabled(! $finalIsEditing)>
            <input id="final-form-mode" type="hidden" name="_final_form_mode" value="{{ $finalIsEditing ? 'edit' : 'create' }}">
            <input id="final-record-id" type="hidden" name="_final_record_id" value="{{ $finalIsEditing ? $selectedFinal->id : '' }}">
            <input id="final-progress-record-id" type="hidden" name="_final_progress_record_id" value="{{ $selectedProgress?->id }}">
            <input id="final-progress-id" type="hidden" name="{{ $progressIdField }}" value="{{ old($progressIdField, $selectedProgress?->id) }}" @disabled($finalIsEditing)>

            <div class="rounded-xl border border-outline-variant bg-surface-container-low p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Kompetensi Dasar</p>
                <p id="final-competency-context" class="mt-1 font-semibold text-on-surface">{{ $selectedContext }}</p>
            </div>

            @if($material === 'tahfidz')
                <div>
                    <x-form.label-helper for="final_achievement_category" label="Prestasi Akhir" />
                    <select id="final_achievement_category" name="final_achievement_category" required class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                        <option value="">Pilih prestasi</option>
                        @foreach($achievementOptions as $value => $label)
                            <option value="{{ $value }}" @selected(\App\Enums\AssessmentAchievement::valueFor(old('final_achievement_category', $finalIsEditing ? $selectedFinal->final_achievement_category : '')) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('final_achievement_category', 'tahfidzFinal')<p class="mt-1 text-sm font-medium text-error" data-final-validation-error>{{ $message }}</p>@enderror
                </div>
            @else
                @foreach([
                    ['key' => 'fluency', 'label' => 'Kelancaran'],
                    ['key' => 'tajwid', 'label' => 'Tajwid'],
                    ['key' => 'makhraj', 'label' => 'Makhraj'],
                ] as $assessmentComponent)
                    @php
                        $finalAchievementCategoryField = $assessmentComponent['key'].'_final_achievement_category';
                    @endphp
                    <fieldset class="rounded-2xl border border-outline-variant bg-surface-container-low p-4">
                        <legend class="px-2 text-sm font-bold uppercase tracking-wider text-primary">{{ $assessmentComponent['label'] }}</legend>
                        <x-form.label-helper :for="$finalAchievementCategoryField" :label="'Prestasi Akhir '.$assessmentComponent['label']" />
                        <select id="{{ $finalAchievementCategoryField }}" name="{{ $finalAchievementCategoryField }}" required class="w-full rounded-xl border-outline-variant bg-white text-sm focus:border-primary focus:ring-primary">
                            <option value="">Pilih prestasi</option>
                            @foreach($achievementOptions as $value => $label)
                                <option value="{{ $value }}" @selected(\App\Enums\AssessmentAchievement::valueFor(old($finalAchievementCategoryField, $finalIsEditing ? $selectedFinal->{$finalAchievementCategoryField} : '')) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error($finalAchievementCategoryField, 'tilawahFinal')<p class="mt-1 text-sm font-medium text-error" data-final-validation-error>{{ $message }}</p>@enderror
                    </fieldset>
                @endforeach
            @endif

            <div class="app-modal-footer flex flex-col-reverse gap-3 border-t border-outline-variant pt-5 sm:flex-row sm:justify-end">
                <button type="button" data-close-final class="rounded-xl border border-outline-variant px-4 py-2.5 text-sm font-bold text-on-surface transition hover:bg-surface-container-low">Batal</button>
                <button id="final-assessment-submit" type="submit" class="rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">Simpan</button>
            </div>
        </form>
    </div>
</div>
