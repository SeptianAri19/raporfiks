@php
    $finalErrorBag = match ($material) {
        'tahfidz' => 'tahfidzFinal',
        'hadist' => 'hadistFinal',
        default => 'tilawahFinal',
    };
    $finalStoreRoute = match ($material) {
        'tahfidz' => route('guru.assessments.tahfidz-final-assessment.store', ['studentPlacement' => $placement->id]),
        'hadist' => route('guru.assessments.hadist-final-assessment.store', ['studentPlacement' => $placement->id]),
        default => route('guru.assessments.tilawah-final-assessment.store', ['studentPlacement' => $placement->id]),
    };
    $finalUpdateRouteFor = fn (int $id): string => match ($material) {
        'tahfidz' => route('guru.assessments.tahfidz-final-assessment.update', ['studentPlacement' => $placement->id, 'tahfidzFinalAssessmentRecord' => $id]),
        'hadist' => route('guru.assessments.hadist-final-assessment.update', ['studentPlacement' => $placement->id, 'hadistFinalAssessmentRecord' => $id]),
        default => route('guru.assessments.tilawah-final-assessment.update', ['studentPlacement' => $placement->id, 'tilawahFinalAssessmentRecord' => $id]),
    };
    $finalDestroyRouteFor = fn (int $id): string => match ($material) {
        'tahfidz' => route('guru.assessments.tahfidz-final-assessment.destroy', ['studentPlacement' => $placement->id, 'tahfidzFinalAssessmentRecord' => $id]),
        'hadist' => route('guru.assessments.hadist-final-assessment.destroy', ['studentPlacement' => $placement->id, 'hadistFinalAssessmentRecord' => $id]),
        default => route('guru.assessments.tilawah-final-assessment.destroy', ['studentPlacement' => $placement->id, 'tilawahFinalAssessmentRecord' => $id]),
    };
    $competencyInputName = $material === 'hadist' ? 'hadist_name' : 'surah_name';
    $competencyLabel = $material === 'hadist' ? 'Kompetensi Dasar (Nama Hadist)' : 'Kompetensi Dasar (Nama Surat)';
    $competencyHelper = $material === 'hadist'
        ? 'Contoh: Hadist Niat (Innamal A\'malu Binniyat)'
        : 'Contoh: An-Naba\' atau Juz 30 (An-Naba\' - An-Nazi\'at)';
    $competencyPlaceholder = $material === 'hadist'
        ? 'Masukkan nama hadist / kompetensi dasar'
        : 'Masukkan nama surat / kompetensi dasar';
    $selectedFinal = old('_final_form_mode') === 'edit'
        ? $finalAssessments->firstWhere('id', (int) old('_final_record_id'))
        : null;
    $finalIsEditing = $selectedFinal !== null;
    $finalFormRoute = $finalIsEditing
        ? $finalUpdateRouteFor($selectedFinal->id)
        : $finalStoreRoute;
    $resolveFinalDate = fn ($assessment) => $assessment?->assessment_date
        ?? ($material !== 'hadist' ? $assessment?->progressRecord?->assessment_date : null)
        ?? $assessment?->created_at;
    $resolveFinalCompetency = fn ($assessment): string => $material === 'hadist'
        ? trim((string) ($assessment?->hadist_name ?? ''))
        : (filled($assessment?->surah_name)
            ? (string) $assessment->surah_name
            : trim(collect([$assessment?->progressRecord?->juz, $assessment?->progressRecord?->surah_or_description])->filter()->implode(' — ')));
@endphp

<div id="final-panel" role="tabpanel" aria-labelledby="final-tab" class="p-4 sm:p-6 {{ $finalTabActive ? '' : 'hidden' }}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Penilaian Akhir</p>
            <h2 class="mt-1 text-lg font-bold text-on-surface">Materi {{ $materialLabel }}</h2>
            <p class="mt-1 text-sm text-on-surface-variant">Data penilaian akhir di bawah ini digunakan sebagai sumber cetak PDF Raport.</p>
        </div>
        <button type="button" data-create-final class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
            <span class="material-symbols-outlined text-lg">add</span>
            Tambah Penilaian Akhir
        </button>
    </div>

    <div class="mt-5 space-y-3" aria-label="Daftar penilaian akhir {{ $materialLabel }}">
        @forelse($finalAssessments as $finalAssessment)
            @php
                $displayDate = $resolveFinalDate($finalAssessment);
                $displayCompetency = $resolveFinalCompetency($finalAssessment);
            @endphp
            <article class="rounded-2xl border border-outline-variant bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal Penilaian</p>
                        <p class="mt-1 font-bold text-on-surface">{{ $displayDate ? $displayDate->format('d/m/Y') : '-' }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            data-edit-final
                            data-action="{{ $finalUpdateRouteFor($finalAssessment->id) }}"
                            data-record-id="{{ $finalAssessment->id }}"
                            data-assessment-date="{{ $displayDate ? $displayDate->toDateString() : today()->toDateString() }}"
                            data-surah-name="{{ $displayCompetency }}"
                            @if($material === 'tahfidz' || $material === 'hadist')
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
                        <form method="POST" action="{{ $finalDestroyRouteFor($finalAssessment->id) }}" onsubmit="return confirm('Hapus penilaian akhir {{ $materialLabel }} ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex min-h-10 items-center gap-1 rounded-lg px-3 py-2 text-sm font-semibold text-error transition hover:bg-error/10">
                                <span class="material-symbols-outlined text-lg">delete</span>
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-1 gap-4 border-t border-outline-variant pt-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="sm:col-span-2 lg:col-span-3">
                        <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">{{ $competencyLabel }}</dt>
                        <dd class="mt-1 whitespace-pre-line text-sm font-semibold text-on-surface">{{ $displayCompetency !== '' ? $displayCompetency : '-' }}</dd>
                    </div>

                    @if($material === 'tahfidz' || $material === 'hadist')
                        <div class="detail-field">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Nilai Akhir</dt>
                            <dd class="mt-1"><span class="arabic-value text-lg font-bold text-on-surface" dir="rtl">{{ $finalAssessment->final_achievement_arabic }}</span></dd>
                        </div>
                    @else
                        @foreach([
                            ['key' => 'fluency', 'label' => 'Kelancaran'],
                            ['key' => 'tajwid', 'label' => 'Tajwid'],
                            ['key' => 'makhraj', 'label' => 'Makhraj'],
                        ] as $component)
                            @php
                                $finalAchievementField = $component['key'].'_final_achievement_arabic';
                            @endphp
                            <div class="detail-field">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Nilai Akhir {{ $component['label'] }}</dt>
                                <dd class="mt-1"><span class="arabic-value text-lg font-bold text-on-surface" dir="rtl">{{ $finalAssessment->{$finalAchievementField} }}</span></dd>
                            </div>
                        @endforeach
                    @endif
                </dl>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-outline-variant bg-surface-container-low px-5 py-10 text-center">
                <span class="material-symbols-outlined text-4xl text-on-surface-variant">assignment_turned_in</span>
                <p class="mt-2 font-semibold text-on-surface">Belum ada penilaian akhir {{ $materialLabel }}.</p>
                <p class="mt-1 text-sm text-on-surface-variant">Klik tombol "Tambah Penilaian Akhir" untuk menambahkan data rapor siswa.</p>
            </div>
        @endforelse
    </div>
</div>

<div id="final-assessment-modal" class="app-modal fixed inset-0 z-[80] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="final-assessment-modal-title" data-open-on-error="{{ $errors->getBag($finalErrorBag)->any() ? 'true' : 'false' }}">
    <div class="app-modal-panel max-h-[calc(100vh-2rem)] w-full {{ $material === 'tilawah' ? 'max-w-2xl' : 'max-w-xl' }} overflow-y-auto rounded-2xl bg-white shadow-xl">
        <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-outline-variant bg-white px-5 py-4 sm:px-6">
            <h2 id="final-assessment-modal-title" class="text-lg font-bold text-on-surface">{{ $finalIsEditing ? 'Edit' : 'Tambah' }} Penilaian Akhir {{ $materialLabel }}</h2>
            <button type="button" data-close-final class="rounded-lg p-2 text-on-surface-variant transition hover:bg-surface-container-low" aria-label="Tutup popup">
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="final-assessment-form" method="POST" action="{{ $finalFormRoute }}" data-create-action="{{ $finalStoreRoute }}" data-material-label="{{ $materialLabel }}" class="space-y-5 p-5 sm:p-6">
            @csrf
            <input id="final-method" type="hidden" name="_method" value="PUT" @disabled(! $finalIsEditing)>
            <input id="final-form-mode" type="hidden" name="_final_form_mode" value="{{ $finalIsEditing ? 'edit' : 'create' }}">
            <input id="final-record-id" type="hidden" name="_final_record_id" value="{{ $finalIsEditing ? $selectedFinal->id : '' }}">

            <div>
                <x-form.label-helper for="final_assessment_date" label="Tanggal Penilaian" />
                <input id="final_assessment_date" name="assessment_date" type="date" required value="{{ old('assessment_date', $finalIsEditing ? ($resolveFinalDate($selectedFinal)?->toDateString() ?? today()->toDateString()) : today()->toDateString()) }}" class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                @error('assessment_date', $finalErrorBag)<p class="mt-1 text-sm font-medium text-error" data-final-validation-error>{{ $message }}</p>@enderror
            </div>

            <div>
                <x-form.label-helper for="final_surah_name" :label="$competencyLabel" :helper="$competencyHelper" />
                <input id="final_surah_name" name="{{ $competencyInputName }}" type="text" required maxlength="255" value="{{ old($competencyInputName, $finalIsEditing ? $resolveFinalCompetency($selectedFinal) : '') }}" placeholder="{{ $competencyPlaceholder }}" class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                @error($competencyInputName, $finalErrorBag)<p class="mt-1 text-sm font-medium text-error" data-final-validation-error>{{ $message }}</p>@enderror
            </div>

            @if($material === 'tahfidz' || $material === 'hadist')
                <div>
                    <x-form.label-helper for="final_achievement_category" label="Nilai Akhir" />
                    <select id="final_achievement_category" name="final_achievement_category" required class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                        <option value="">Pilih nilai akhir</option>
                        @foreach($achievementOptions as $value => $label)
                            <option value="{{ $value }}" @selected(\App\Enums\AssessmentAchievement::valueFor(old('final_achievement_category', $finalIsEditing ? $selectedFinal->final_achievement_category : '')) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('final_achievement_category', $finalErrorBag)<p class="mt-1 text-sm font-medium text-error" data-final-validation-error>{{ $message }}</p>@enderror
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
                        <x-form.label-helper :for="$finalAchievementCategoryField" :label="'Nilai Akhir '.$assessmentComponent['label']" />
                        <select id="{{ $finalAchievementCategoryField }}" name="{{ $finalAchievementCategoryField }}" required class="w-full rounded-xl border-outline-variant bg-white text-sm focus:border-primary focus:ring-primary">
                            <option value="">Pilih nilai akhir</option>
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
