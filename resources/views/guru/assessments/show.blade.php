@extends('layouts.guru')

@section('title', 'Detail Siswa')
@section('page_title', 'Detail Siswa')

@section('content')
<div class="mx-auto w-full max-w-5xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-primary">Penilaian {{ $materialLabel }}</p>
            <h1 class="mt-1 text-2xl font-bold text-on-surface sm:text-3xl">Detail Siswa</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('guru.report-recaps.show', ['studentPlacement' => $placement->id]) }}" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
                <span class="material-symbols-outlined text-lg">summarize</span>
                Lihat Rekap Rapor
            </a>
            <a href="{{ route('guru.assessments.students', ['material' => $material, 'class_assignment_id' => $placement->class_assignment_id]) }}" class="inline-flex items-center gap-2 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm font-bold text-on-surface shadow-sm transition hover:border-primary hover:text-primary">
                <span class="material-symbols-outlined text-lg">arrow_back</span>
                Kembali
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="flex items-center gap-3 rounded-2xl border border-primary/20 bg-primary/10 p-4 text-sm font-semibold text-on-primary-container" role="status">
            <span class="material-symbols-outlined text-primary">check_circle</span>
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-center gap-3 rounded-2xl border border-error/20 bg-error-container p-4 text-sm font-semibold text-on-error-container" role="alert">
            <span class="material-symbols-outlined text-error">error</span>
            {{ session('error') }}
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-sm">
        <div class="flex items-center gap-4 border-b border-outline-variant bg-surface-container-low p-5 sm:p-6">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-primary/10 text-lg font-bold text-primary">
                {{ mb_strtoupper(mb_substr($placement->student->user->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <h2 class="truncate text-xl font-bold text-on-surface">{{ $placement->student->user->name }}</h2>
                <p class="mt-1 text-sm text-on-surface-variant">NIS {{ $placement->student->nis }}</p>
            </div>
        </div>

        <dl class="grid grid-cols-2 gap-x-4 gap-y-5 p-5 sm:grid-cols-3 sm:p-6 lg:grid-cols-6">
            <div class="col-span-2 sm:col-span-3 lg:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Nama</dt>
                <dd class="mt-2 font-semibold text-on-surface">{{ $placement->student->user->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">NIS</dt>
                <dd class="mt-2 font-semibold text-on-surface">{{ $placement->student->nis }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Kelas</dt>
                <dd class="mt-2 font-semibold text-on-surface">{{ $placement->classAssignment->class_name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Tahun ajaran</dt>
                <dd class="mt-2 font-semibold text-on-surface">{{ $placement->academicPeriod->academic_year }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Semester</dt>
                <dd class="mt-2 font-semibold text-on-surface">{{ $placement->academicPeriod->semester }}</dd>
            </div>
        </dl>
    </section>

    @php
        $finalTabActive = request('tab') === 'final';
    @endphp
    <section class="overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-sm" data-assessment-tabs>
        <div class="table-responsive border-b border-outline-variant px-4 sm:px-6">
            <div class="flex min-w-max gap-6" role="tablist" aria-label="Detail penilaian siswa">
                <button id="daily-tab" type="button" role="tab" aria-selected="{{ $finalTabActive ? 'false' : 'true' }}" aria-controls="daily-panel" data-tab-target="daily-panel" class="border-b-2 px-1 py-4 text-sm font-bold transition {{ $finalTabActive ? 'border-transparent text-on-surface-variant' : 'border-primary text-primary' }}">
                    Perkembangan Harian
                </button>
                <button id="final-tab" type="button" role="tab" aria-selected="{{ $finalTabActive ? 'true' : 'false' }}" aria-controls="final-panel" data-tab-target="final-panel" class="border-b-2 px-1 py-4 text-sm font-bold transition hover:text-primary {{ $finalTabActive ? 'border-primary text-primary' : 'border-transparent text-on-surface-variant' }}">
                    Penilaian Akhir
                </button>
            </div>
        </div>

        <div id="daily-panel" role="tabpanel" aria-labelledby="daily-tab" class="p-4 sm:p-6 {{ $finalTabActive ? 'hidden' : '' }}">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Perkembangan Harian</p>
                    <h2 class="mt-1 text-lg font-bold text-on-surface">Materi {{ $materialLabel }}</h2>
                </div>
                @if($material === 'tahfidz')
                    <button type="button" data-open-tahfidz-create class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
                        <span class="material-symbols-outlined text-lg">add</span>
                        Tambah Prestasi
                    </button>
                @elseif($material === 'hadist')
                    <button type="button" data-open-hadist-create class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
                        <span class="material-symbols-outlined text-lg">add</span>
                        Tambah Prestasi
                    </button>
                @else
                    <button type="button" data-open-tilawah-create class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
                        <span class="material-symbols-outlined text-lg">add</span>
                        Tambah Prestasi
                    </button>
                @endif
            </div>

            <div class="mt-5 space-y-3" aria-label="Riwayat {{ $materialLabel }}">
                @forelse($history as $record)
                    @if($material === 'tahfidz')
                        <article class="rounded-2xl border border-outline-variant bg-white p-4 shadow-sm sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal Penilaian</p>
                                <p class="mt-1 font-bold text-on-surface">{{ $record->assessment_date->format('d/m/Y') }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    data-edit-tahfidz
                                    data-action="{{ route('guru.assessments.tahfidz-progress.update', ['studentPlacement' => $placement->id, 'tahfidzProgressRecord' => $record->id]) }}"
                                    data-record-id="{{ $record->id }}"
                                    data-assessment-date="{{ $record->assessment_date->toDateString() }}"
                                    data-juz="{{ $record->juz }}"
                                    data-description="{{ $record->surah_or_description }}"
                                    data-daily-achievement-category="{{ \App\Enums\AssessmentAchievement::valueFor($record->daily_achievement_category) }}"
                                    class="inline-flex min-h-10 items-center gap-1 rounded-lg px-3 py-2 text-sm font-semibold text-primary transition hover:bg-primary/10"
                                >
                                    <span class="material-symbols-outlined text-lg">edit</span>
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('guru.assessments.tahfidz-progress.destroy', ['studentPlacement' => $placement->id, 'tahfidzProgressRecord' => $record->id]) }}" onsubmit="return confirm('Hapus prestasi harian Tahfidz ini?')">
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
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Juz</dt>
                                <dd class="mt-1 font-semibold text-on-surface">{{ $record->juz }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Surah/Keterangan</dt>
                                <dd class="mt-1 whitespace-pre-line text-sm font-medium text-on-surface">{{ $record->surah_or_description }}</dd>
                            </div>
                            <div class="detail-field">
                                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Prestasi Harian</dt>
                                <dd class="mt-1"><span class="arabic-value text-lg font-semibold text-on-surface" dir="rtl">{{ $record->daily_achievement_arabic }}</span></dd>
                            </div>
                        </dl>
                        </article>
                    @elseif($material === 'hadist')
                        <article class="rounded-2xl border border-outline-variant bg-white p-4 shadow-sm sm:p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal Penilaian</p>
                                    <p class="mt-1 font-bold text-on-surface">{{ $record->assessment_date->format('d/m/Y') }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        data-edit-hadist
                                        data-action="{{ route('guru.assessments.hadist-progress.update', ['studentPlacement' => $placement->id, 'hadistProgressRecord' => $record->id]) }}"
                                        data-record-id="{{ $record->id }}"
                                        data-assessment-date="{{ $record->assessment_date->toDateString() }}"
                                        data-title="{{ $record->title }}"
                                        data-description="{{ $record->description }}"
                                        data-daily-achievement-category="{{ \App\Enums\AssessmentAchievement::valueFor($record->daily_achievement_category) }}"
                                        class="inline-flex min-h-10 items-center gap-1 rounded-lg px-3 py-2 text-sm font-semibold text-primary transition hover:bg-primary/10"
                                    >
                                        <span class="material-symbols-outlined text-lg">edit</span>
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('guru.assessments.hadist-progress.destroy', ['studentPlacement' => $placement->id, 'hadistProgressRecord' => $record->id]) }}" onsubmit="return confirm('Hapus prestasi harian Hadist ini?')">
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
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Judul / Kitab</dt>
                                    <dd class="mt-1 font-semibold text-on-surface">{{ $record->title ?: '-' }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Hadist / Keterangan</dt>
                                    <dd class="mt-1 whitespace-pre-line text-sm font-medium text-on-surface">{{ $record->description }}</dd>
                                </div>
                                <div class="detail-field">
                                    <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Prestasi Harian</dt>
                                    <dd class="mt-1"><span class="arabic-value text-lg font-semibold text-on-surface" dir="rtl">{{ $record->daily_achievement_arabic }}</span></dd>
                                </div>
                            </dl>
                        </article>
                    @else
                        <article class="rounded-2xl border border-outline-variant bg-white p-4 shadow-sm sm:p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal Penilaian</p>
                                    <p class="mt-1 font-bold text-on-surface">{{ $record->assessment_date->format('d/m/Y') }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        data-edit-tilawah
                                        data-action="{{ route('guru.assessments.tilawah-progress.update', ['studentPlacement' => $placement->id, 'tilawahProgressRecord' => $record->id]) }}"
                                        data-record-id="{{ $record->id }}"
                                        data-assessment-date="{{ $record->assessment_date->toDateString() }}"
                                        data-juz="{{ $record->juz }}"
                                        data-description="{{ $record->surah_or_description }}"
                                        data-fluency-achievement-category="{{ \App\Enums\AssessmentAchievement::valueFor($record->fluency_achievement_category) }}"
                                        data-tajwid-achievement-category="{{ \App\Enums\AssessmentAchievement::valueFor($record->tajwid_achievement_category) }}"
                                        data-makhraj-achievement-category="{{ \App\Enums\AssessmentAchievement::valueFor($record->makhraj_achievement_category) }}"
                                        class="inline-flex min-h-10 items-center gap-1 rounded-lg px-3 py-2 text-sm font-semibold text-primary transition hover:bg-primary/10"
                                    >
                                        <span class="material-symbols-outlined text-lg">edit</span>
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('guru.assessments.tilawah-progress.destroy', ['studentPlacement' => $placement->id, 'tilawahProgressRecord' => $record->id]) }}" onsubmit="return confirm('Hapus prestasi harian Tilawah ini?')">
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
                                <div>
                                    <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Juz</dt>
                                    <dd class="mt-1 font-semibold text-on-surface">{{ $record->juz }}</dd>
                                </div>
                                <div class="sm:col-span-2">
                                    <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Surah/Keterangan</dt>
                                    <dd class="mt-1 whitespace-pre-line text-sm font-medium text-on-surface">{{ $record->surah_or_description }}</dd>
                                </div>
                                <div class="detail-field">
                                    <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Prestasi Harian Kelancaran</dt>
                                    <dd class="mt-1"><span class="arabic-value text-lg font-semibold text-on-surface" dir="rtl">{{ $record->fluency_achievement_arabic }}</span></dd>
                                </div>
                                <div class="detail-field">
                                    <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Prestasi Harian Tajwid</dt>
                                    <dd class="mt-1"><span class="arabic-value text-lg font-semibold text-on-surface" dir="rtl">{{ $record->tajwid_achievement_arabic }}</span></dd>
                                </div>
                                <div class="detail-field">
                                    <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Prestasi Harian Makhraj</dt>
                                    <dd class="mt-1"><span class="arabic-value text-lg font-semibold text-on-surface" dir="rtl">{{ $record->makhraj_achievement_arabic }}</span></dd>
                                </div>
                            </dl>
                        </article>
                    @endif
                @empty
                    <div class="rounded-2xl border border-dashed border-outline-variant bg-surface-container-low px-5 py-10 text-center">
                        <span class="material-symbols-outlined text-4xl text-on-surface-variant">history</span>
                        <p class="mt-2 font-semibold text-on-surface">Belum ada prestasi harian.</p>
                    </div>
                @endforelse
            </div>
        </div>

        @include('guru.assessments.partials.final-assessment')
    </section>

    @if($material === 'tahfidz')
        @php
            $editingRecord = old('_form_mode') === 'edit'
                ? $history->firstWhere('id', (int) old('_record_id'))
                : null;
            $isEditing = $editingRecord !== null;
            $tahfidzFormAction = $isEditing
                ? route('guru.assessments.tahfidz-progress.update', [
                    'studentPlacement' => $placement->id,
                    'tahfidzProgressRecord' => $editingRecord->id,
                ])
                : route('guru.assessments.tahfidz-progress.store', ['studentPlacement' => $placement->id]);
        @endphp

        <div id="tahfidz-modal" class="app-modal fixed inset-0 z-[70] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="tahfidz-modal-title">
            <div class="app-modal-panel max-h-[calc(100vh-2rem)] w-full max-w-xl overflow-y-auto rounded-2xl bg-white shadow-xl">
                <div class="sticky top-0 flex items-center justify-between gap-4 border-b border-outline-variant bg-white px-5 py-4 sm:px-6">
                    <h2 id="tahfidz-modal-title" class="text-lg font-bold text-on-surface">{{ $isEditing ? 'Edit Prestasi Tahfidz' : 'Tambah Prestasi Tahfidz' }}</h2>
                    <button type="button" data-close-tahfidz class="rounded-lg p-2 text-on-surface-variant transition hover:bg-surface-container-low" aria-label="Tutup popup">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form
                    id="tahfidz-progress-form"
                    method="POST"
                    action="{{ $tahfidzFormAction }}"
                    data-create-action="{{ route('guru.assessments.tahfidz-progress.store', ['studentPlacement' => $placement->id]) }}"
                    class="space-y-5 p-5 sm:p-6"
                >
                    @csrf
                    <input id="tahfidz-method" type="hidden" name="_method" value="PUT" @disabled(! $isEditing)>
                    <input id="tahfidz-form-mode" type="hidden" name="_form_mode" value="{{ $isEditing ? 'edit' : 'create' }}">
                    <input id="tahfidz-record-id" type="hidden" name="_record_id" value="{{ $editingRecord?->id }}">

                    <div>
                        <x-form.label-helper for="assessment_date" label="Tanggal Penilaian" />
                        <input id="assessment_date" name="assessment_date" type="date" required value="{{ old('assessment_date', $editingRecord?->assessment_date?->toDateString() ?? today()->toDateString()) }}" class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                        @error('assessment_date')
                            <p class="mt-1 text-sm font-medium text-error" data-validation-error>{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <x-form.label-helper for="juz" label="Juz" helper="Contoh: Juz 30" />
                        <input id="juz" name="juz" type="text" required maxlength="50" value="{{ old('juz', $editingRecord?->juz) }}" class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                        @error('juz')
                            <p class="mt-1 text-sm font-medium text-error" data-validation-error>{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <x-form.label-helper for="surah_or_description" label="Surah/Keterangan" helper="Contoh: Al-Ikhlas - Al-Falaq" />
                        <textarea id="surah_or_description" name="surah_or_description" rows="3" required maxlength="2000" class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">{{ old('surah_or_description', $editingRecord?->surah_or_description) }}</textarea>
                        @error('surah_or_description')
                            <p class="mt-1 text-sm font-medium text-error" data-validation-error>{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <x-form.label-helper for="daily_achievement_category" label="Prestasi Harian" />
                        <select id="daily_achievement_category" name="daily_achievement_category" required class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                            <option value="">Pilih prestasi</option>
                            @foreach($achievementOptions as $value => $label)
                                <option value="{{ $value }}" @selected(\App\Enums\AssessmentAchievement::valueFor(old('daily_achievement_category', $editingRecord?->daily_achievement_category)) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('daily_achievement_category')
                            <p class="mt-1 text-sm font-medium text-error" data-validation-error>{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="app-modal-footer flex flex-col-reverse gap-3 border-t border-outline-variant pt-5 sm:flex-row sm:justify-end">
                        <button type="button" data-close-tahfidz class="rounded-xl border border-outline-variant px-4 py-2.5 text-sm font-bold text-on-surface transition hover:bg-surface-container-low">Batal</button>
                        <button id="tahfidz-submit" type="submit" class="rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @elseif($material === 'tilawah')
        @php
            $editingRecord = old('_form_mode') === 'edit'
                ? $history->firstWhere('id', (int) old('_record_id'))
                : null;
            $isEditing = $editingRecord !== null;
            $tilawahFormAction = $isEditing
                ? route('guru.assessments.tilawah-progress.update', [
                    'studentPlacement' => $placement->id,
                    'tilawahProgressRecord' => $editingRecord->id,
                ])
                : route('guru.assessments.tilawah-progress.store', ['studentPlacement' => $placement->id]);
        @endphp

        <div id="tilawah-modal" class="app-modal fixed inset-0 z-[70] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="tilawah-modal-title">
            <div class="app-modal-panel max-h-[calc(100vh-2rem)] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-xl">
                <div class="sticky top-0 z-10 flex items-center justify-between gap-4 border-b border-outline-variant bg-white px-5 py-4 sm:px-6">
                    <h2 id="tilawah-modal-title" class="text-lg font-bold text-on-surface">{{ $isEditing ? 'Edit Prestasi Tilawah' : 'Tambah Prestasi Tilawah' }}</h2>
                    <button type="button" data-close-tilawah class="rounded-lg p-2 text-on-surface-variant transition hover:bg-surface-container-low" aria-label="Tutup popup">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form
                    id="tilawah-progress-form"
                    method="POST"
                    action="{{ $tilawahFormAction }}"
                    data-create-action="{{ route('guru.assessments.tilawah-progress.store', ['studentPlacement' => $placement->id]) }}"
                    class="space-y-6 p-5 sm:p-6"
                >
                    @csrf
                    <input id="tilawah-method" type="hidden" name="_method" value="PUT" @disabled(! $isEditing)>
                    <input id="tilawah-form-mode" type="hidden" name="_form_mode" value="{{ $isEditing ? 'edit' : 'create' }}">
                    <input id="tilawah-record-id" type="hidden" name="_record_id" value="{{ $editingRecord?->id }}">

                    <fieldset class="space-y-4">
                        <legend class="text-sm font-bold uppercase tracking-wider text-primary">Identitas Catatan</legend>
                        <div class="form-grid">
                            <div>
                                <x-form.label-helper for="tilawah_assessment_date" label="Tanggal Penilaian" />
                                <input id="tilawah_assessment_date" name="assessment_date" type="date" required value="{{ old('assessment_date', $editingRecord?->assessment_date?->toDateString() ?? today()->toDateString()) }}" class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                                @error('assessment_date')
                                    <p class="mt-1 text-sm font-medium text-error" data-tilawah-validation-error>{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <x-form.label-helper for="tilawah_juz" label="Juz" helper="Contoh: Juz 3" />
                                <input id="tilawah_juz" name="juz" type="text" required maxlength="50" value="{{ old('juz', $editingRecord?->juz) }}" class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                                @error('juz')
                                    <p class="mt-1 text-sm font-medium text-error" data-tilawah-validation-error>{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                        <div>
                            <x-form.label-helper for="tilawah_description" label="Surah/Keterangan" helper="Contoh: Al-Baqarah ayat 1–10" />
                            <textarea id="tilawah_description" name="surah_or_description" rows="3" required maxlength="2000" class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">{{ old('surah_or_description', $editingRecord?->surah_or_description) }}</textarea>
                            @error('surah_or_description')
                                <p class="mt-1 text-sm font-medium text-error" data-tilawah-validation-error>{{ $message }}</p>
                            @enderror
                        </div>
                    </fieldset>

                    @foreach([
                        ['key' => 'fluency', 'label' => 'Kelancaran'],
                        ['key' => 'tajwid', 'label' => 'Tajwid'],
                        ['key' => 'makhraj', 'label' => 'Makhraj'],
                    ] as $assessmentComponent)
                        @php
                            $achievementCategoryField = $assessmentComponent['key'].'_achievement_category';
                        @endphp
                        <fieldset class="rounded-2xl border border-outline-variant bg-surface-container-low p-4">
                            <legend class="px-2 text-sm font-bold uppercase tracking-wider text-primary">{{ $assessmentComponent['label'] }}</legend>
                            <x-form.label-helper :for="'tilawah_'.$achievementCategoryField" :label="'Prestasi Harian '.$assessmentComponent['label']" />
                            <select id="tilawah_{{ $achievementCategoryField }}" name="{{ $achievementCategoryField }}" required class="w-full rounded-xl border-outline-variant bg-white text-sm focus:border-primary focus:ring-primary">
                                <option value="">Pilih prestasi</option>
                                @foreach($achievementOptions as $value => $label)
                                    <option value="{{ $value }}" @selected(\App\Enums\AssessmentAchievement::valueFor(old($achievementCategoryField, $editingRecord?->{$achievementCategoryField})) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error($achievementCategoryField)
                                <p class="mt-1 text-sm font-medium text-error" data-tilawah-validation-error>{{ $message }}</p>
                            @enderror
                        </fieldset>
                    @endforeach

                    <div class="app-modal-footer flex flex-col-reverse gap-3 border-t border-outline-variant pt-5 sm:flex-row sm:justify-end">
                        <button type="button" data-close-tilawah class="rounded-xl border border-outline-variant px-4 py-2.5 text-sm font-bold text-on-surface transition hover:bg-surface-container-low">Batal</button>
                        <button id="tilawah-submit" type="submit" class="rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @elseif($material === 'hadist')
        @php
            $editingRecord = old('_form_mode') === 'edit'
                ? $history->firstWhere('id', (int) old('_record_id'))
                : null;
            $isEditing = $editingRecord !== null;
            $hadistFormAction = $isEditing
                ? route('guru.assessments.hadist-progress.update', [
                    'studentPlacement' => $placement->id,
                    'hadistProgressRecord' => $editingRecord->id,
                ])
                : route('guru.assessments.hadist-progress.store', ['studentPlacement' => $placement->id]);
        @endphp

        <div id="hadist-modal" class="app-modal fixed inset-0 z-[70] hidden items-center justify-center bg-black/50 p-4" role="dialog" aria-modal="true" aria-labelledby="hadist-modal-title">
            <div class="app-modal-panel max-h-[calc(100vh-2rem)] w-full max-w-xl overflow-y-auto rounded-2xl bg-white shadow-xl">
                <div class="sticky top-0 flex items-center justify-between gap-4 border-b border-outline-variant bg-white px-5 py-4 sm:px-6">
                    <h2 id="hadist-modal-title" class="text-lg font-bold text-on-surface">{{ $isEditing ? 'Edit Prestasi Hadist' : 'Tambah Prestasi Hadist' }}</h2>
                    <button type="button" data-close-hadist class="rounded-lg p-2 text-on-surface-variant transition hover:bg-surface-container-low" aria-label="Tutup popup">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>

                <form
                    id="hadist-progress-form"
                    method="POST"
                    action="{{ $hadistFormAction }}"
                    data-create-action="{{ route('guru.assessments.hadist-progress.store', ['studentPlacement' => $placement->id]) }}"
                    class="space-y-5 p-5 sm:p-6"
                >
                    @csrf
                    <input id="hadist-method" type="hidden" name="_method" value="PUT" @disabled(! $isEditing)>
                    <input id="hadist-form-mode" type="hidden" name="_form_mode" value="{{ $isEditing ? 'edit' : 'create' }}">
                    <input id="hadist-record-id" type="hidden" name="_record_id" value="{{ $editingRecord?->id }}">

                    <div>
                        <x-form.label-helper for="hadist_assessment_date" label="Tanggal Penilaian" />
                        <input id="hadist_assessment_date" name="assessment_date" type="date" required value="{{ old('assessment_date', $editingRecord?->assessment_date?->toDateString() ?? today()->toDateString()) }}" class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                        @error('assessment_date')<p class="mt-1 text-sm font-medium text-error" data-hadist-validation-error>{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <x-form.label-helper for="hadist_title" label="Judul / Kitab (Opsional)" helper="Contoh: Arbain Nawawi" />
                        <input id="hadist_title" name="title" type="text" maxlength="100" value="{{ old('title', $editingRecord?->title) }}" class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                        @error('title')<p class="mt-1 text-sm font-medium text-error" data-hadist-validation-error>{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <x-form.label-helper for="hadist_description" label="Hadist / Keterangan" helper="Contoh: Hadist Niat" />
                        <textarea id="hadist_description" name="description" rows="3" required maxlength="2000" class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">{{ old('description', $editingRecord?->description) }}</textarea>
                        @error('description')<p class="mt-1 text-sm font-medium text-error" data-hadist-validation-error>{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <x-form.label-helper for="hadist_daily_achievement_category" label="Prestasi Harian" />
                        <select id="hadist_daily_achievement_category" name="daily_achievement_category" required class="w-full rounded-xl border-outline-variant text-sm focus:border-primary focus:ring-primary">
                            <option value="">Pilih prestasi</option>
                            @foreach($achievementOptions as $value => $label)
                                <option value="{{ $value }}" @selected(\App\Enums\AssessmentAchievement::valueFor(old('daily_achievement_category', $editingRecord?->daily_achievement_category)) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('daily_achievement_category')<p class="mt-1 text-sm font-medium text-error" data-hadist-validation-error>{{ $message }}</p>@enderror
                    </div>

                    <div class="app-modal-footer flex flex-col-reverse gap-3 border-t border-outline-variant pt-5 sm:flex-row sm:justify-end">
                        <button type="button" data-close-hadist class="rounded-xl border border-outline-variant px-4 py-2.5 text-sm font-bold text-on-surface transition hover:bg-surface-container-low">Batal</button>
                        <button id="hadist-submit" type="submit" class="rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-assessment-tabs]').forEach((tabs) => {
            const buttons = [...tabs.querySelectorAll('[role="tab"]')];

            const activate = (activeButton) => {
                buttons.forEach((button) => {
                    const isActive = button === activeButton;
                    const panel = document.getElementById(button.dataset.tabTarget);

                    button.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    button.classList.toggle('border-primary', isActive);
                    button.classList.toggle('text-primary', isActive);
                    button.classList.toggle('border-transparent', !isActive);
                    button.classList.toggle('text-on-surface-variant', !isActive);
                    panel?.classList.toggle('hidden', !isActive);
                });
            };

            buttons.forEach((button) => button.addEventListener('click', () => activate(button)));
        });

        const modal = document.getElementById('tahfidz-modal');
        const form = document.getElementById('tahfidz-progress-form');

        if (!modal || !form) {
            return;
        }

        const title = document.getElementById('tahfidz-modal-title');
        const method = document.getElementById('tahfidz-method');
        const mode = document.getElementById('tahfidz-form-mode');
        const recordId = document.getElementById('tahfidz-record-id');
        const fields = {
            assessmentDate: document.getElementById('assessment_date'),
            juz: document.getElementById('juz'),
            description: document.getElementById('surah_or_description'),
            dailyAchievementCategory: document.getElementById('daily_achievement_category'),
        };

        const showModal = () => {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            fields.assessmentDate?.focus();
        };

        const hideModal = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        };

        const clearValidationErrors = () => {
            modal.querySelectorAll('[data-validation-error]').forEach((error) => error.classList.add('hidden'));
        };

        document.querySelector('[data-open-tahfidz-create]')?.addEventListener('click', () => {
            form.reset();
            form.action = form.dataset.createAction;
            method.disabled = true;
            mode.value = 'create';
            recordId.value = '';
            title.textContent = 'Tambah Prestasi Tahfidz';
            fields.assessmentDate.value = '{{ today()->toDateString() }}';
            clearValidationErrors();
            showModal();
        });

        document.querySelectorAll('[data-edit-tahfidz]').forEach((button) => {
            button.addEventListener('click', () => {
                form.action = button.dataset.action;
                method.disabled = false;
                mode.value = 'edit';
                recordId.value = button.dataset.recordId;
                title.textContent = 'Edit Prestasi Tahfidz';
                fields.assessmentDate.value = button.dataset.assessmentDate;
                fields.juz.value = button.dataset.juz;
                fields.description.value = button.dataset.description;
                fields.dailyAchievementCategory.value = button.dataset.dailyAchievementCategory;
                clearValidationErrors();
                showModal();
            });
        });

        modal.querySelectorAll('[data-close-tahfidz]').forEach((button) => button.addEventListener('click', hideModal));
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                hideModal();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                hideModal();
            }
        });
        form.addEventListener('submit', () => {
            const submit = document.getElementById('tahfidz-submit');
            submit.disabled = true;
            submit.textContent = 'Menyimpan...';
        });

        @if($errors->getBag('default')->any())
            showModal();
        @endif
    });

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('tilawah-modal');
        const form = document.getElementById('tilawah-progress-form');

        if (!modal || !form) {
            return;
        }

        const title = document.getElementById('tilawah-modal-title');
        const method = document.getElementById('tilawah-method');
        const mode = document.getElementById('tilawah-form-mode');
        const recordId = document.getElementById('tilawah-record-id');
        const fields = {
            assessmentDate: document.getElementById('tilawah_assessment_date'),
            juz: document.getElementById('tilawah_juz'),
            description: document.getElementById('tilawah_description'),
            fluencyAchievementCategory: document.getElementById('tilawah_fluency_achievement_category'),
            tajwidAchievementCategory: document.getElementById('tilawah_tajwid_achievement_category'),
            makhrajAchievementCategory: document.getElementById('tilawah_makhraj_achievement_category'),
        };

        const showModal = () => {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            fields.assessmentDate?.focus();
        };

        const hideModal = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        };

        const clearValidationErrors = () => {
            modal.querySelectorAll('[data-tilawah-validation-error]').forEach((error) => error.classList.add('hidden'));
        };

        document.querySelector('[data-open-tilawah-create]')?.addEventListener('click', () => {
            form.reset();
            form.action = form.dataset.createAction;
            method.disabled = true;
            mode.value = 'create';
            recordId.value = '';
            title.textContent = 'Tambah Prestasi Tilawah';
            fields.assessmentDate.value = '{{ today()->toDateString() }}';
            clearValidationErrors();
            showModal();
        });

        document.querySelectorAll('[data-edit-tilawah]').forEach((button) => {
            button.addEventListener('click', () => {
                form.action = button.dataset.action;
                method.disabled = false;
                mode.value = 'edit';
                recordId.value = button.dataset.recordId;
                title.textContent = 'Edit Prestasi Tilawah';
                fields.assessmentDate.value = button.dataset.assessmentDate;
                fields.juz.value = button.dataset.juz;
                fields.description.value = button.dataset.description;
                fields.fluencyAchievementCategory.value = button.dataset.fluencyAchievementCategory;
                fields.tajwidAchievementCategory.value = button.dataset.tajwidAchievementCategory;
                fields.makhrajAchievementCategory.value = button.dataset.makhrajAchievementCategory;
                clearValidationErrors();
                showModal();
            });
        });

        modal.querySelectorAll('[data-close-tilawah]').forEach((button) => button.addEventListener('click', hideModal));
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                hideModal();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                hideModal();
            }
        });
        form.addEventListener('submit', () => {
            const submit = document.getElementById('tilawah-submit');
            submit.disabled = true;
            submit.textContent = 'Menyimpan...';
        });

        @if($errors->getBag('default')->any())
            showModal();
        @endif
    });

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('hadist-modal');
        const form = document.getElementById('hadist-progress-form');

        if (!modal || !form) {
            return;
        }

        const title = document.getElementById('hadist-modal-title');
        const method = document.getElementById('hadist-method');
        const mode = document.getElementById('hadist-form-mode');
        const recordId = document.getElementById('hadist-record-id');
        const fields = {
            assessmentDate: document.getElementById('hadist_assessment_date'),
            title: document.getElementById('hadist_title'),
            description: document.getElementById('hadist_description'),
            dailyAchievementCategory: document.getElementById('hadist_daily_achievement_category'),
        };

        const showModal = () => {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            fields.assessmentDate?.focus();
        };

        const hideModal = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        };

        const clearValidationErrors = () => {
            modal.querySelectorAll('[data-hadist-validation-error]').forEach((error) => error.classList.add('hidden'));
        };

        document.querySelector('[data-open-hadist-create]')?.addEventListener('click', () => {
            form.reset();
            form.action = form.dataset.createAction;
            method.disabled = true;
            mode.value = 'create';
            recordId.value = '';
            title.textContent = 'Tambah Prestasi Hadist';
            fields.assessmentDate.value = '{{ today()->toDateString() }}';
            clearValidationErrors();
            showModal();
        });

        document.querySelectorAll('[data-edit-hadist]').forEach((button) => {
            button.addEventListener('click', () => {
                form.action = button.dataset.action;
                method.disabled = false;
                mode.value = 'edit';
                recordId.value = button.dataset.recordId;
                title.textContent = 'Edit Prestasi Hadist';
                fields.assessmentDate.value = button.dataset.assessmentDate;
                fields.title.value = button.dataset.title || '';
                fields.description.value = button.dataset.description;
                fields.dailyAchievementCategory.value = button.dataset.dailyAchievementCategory;
                clearValidationErrors();
                showModal();
            });
        });

        modal.querySelectorAll('[data-close-hadist]').forEach((button) => button.addEventListener('click', hideModal));
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                hideModal();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                hideModal();
            }
        });
        form.addEventListener('submit', () => {
            const submit = document.getElementById('hadist-submit');
            submit.disabled = true;
            submit.textContent = 'Menyimpan...';
        });

        @if($errors->getBag('default')->any())
            showModal();
        @endif
    });

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('final-assessment-modal');
        const form = document.getElementById('final-assessment-form');

        if (!modal || !form) {
            return;
        }

        const title = document.getElementById('final-assessment-modal-title');
        const method = document.getElementById('final-method');
        const mode = document.getElementById('final-form-mode');
        const recordId = document.getElementById('final-record-id');
        const fields = {
            assessmentDate: document.getElementById('final_assessment_date'),
            surahName: document.getElementById('final_surah_name'),
            finalAchievementCategory: document.getElementById('final_achievement_category'),
            fluencyFinalAchievementCategory: document.getElementById('fluency_final_achievement_category'),
            tajwidFinalAchievementCategory: document.getElementById('tajwid_final_achievement_category'),
            makhrajFinalAchievementCategory: document.getElementById('makhraj_final_achievement_category'),
        };

        const setValue = (field, value = '') => {
            if (field) {
                field.value = value;
            }
        };
        const showModal = () => {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.classList.add('overflow-hidden');
            fields.surahName?.focus();
        };
        const hideModal = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.classList.remove('overflow-hidden');
        };
        const clearValidationErrors = () => {
            modal.querySelectorAll('[data-final-validation-error]').forEach((error) => error.classList.add('hidden'));
        };

        document.querySelectorAll('[data-create-final]').forEach((button) => {
            button.addEventListener('click', () => {
                form.reset();
                form.action = form.dataset.createAction;
                method.disabled = true;
                mode.value = 'create';
                recordId.value = '';
                setValue(fields.assessmentDate, '{{ today()->toDateString() }}');
                setValue(fields.surahName, '');
                title.textContent = `Tambah Penilaian Akhir ${form.dataset.materialLabel}`;
                clearValidationErrors();
                showModal();
            });
        });

        document.querySelectorAll('[data-edit-final]').forEach((button) => {
            button.addEventListener('click', () => {
                form.action = button.dataset.action;
                method.disabled = false;
                mode.value = 'edit';
                recordId.value = button.dataset.recordId;
                title.textContent = `Edit Penilaian Akhir ${form.dataset.materialLabel}`;
                setValue(fields.assessmentDate, button.dataset.assessmentDate);
                setValue(fields.surahName, button.dataset.surahName);
                setValue(fields.finalAchievementCategory, button.dataset.finalAchievementCategory);
                setValue(fields.fluencyFinalAchievementCategory, button.dataset.fluencyFinalAchievementCategory);
                setValue(fields.tajwidFinalAchievementCategory, button.dataset.tajwidFinalAchievementCategory);
                setValue(fields.makhrajFinalAchievementCategory, button.dataset.makhrajFinalAchievementCategory);
                clearValidationErrors();
                showModal();
            });
        });

        modal.querySelectorAll('[data-close-final]').forEach((button) => button.addEventListener('click', hideModal));
        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                hideModal();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                hideModal();
            }
        });
        form.addEventListener('submit', () => {
            const submit = document.getElementById('final-assessment-submit');
            submit.disabled = true;
            submit.textContent = 'Menyimpan...';
        });

        if (modal.dataset.openOnError === 'true') {
            showModal();
        }
    });
</script>
@endpush
