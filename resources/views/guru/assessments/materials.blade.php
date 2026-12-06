@extends('layouts.guru')

@section('title', 'Pilih Materi')
@section('page_title', 'Pilih Materi')

@section('content')
@php
    $selectedPlacementId = request()->integer('student_placement_id') ?: null;
@endphp
<div class="mx-auto w-full max-w-5xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    <div>
        <p class="text-sm font-semibold text-primary">Penilaian</p>
        <h1 class="mt-1 text-2xl font-bold text-on-surface sm:text-3xl">Pilih Materi</h1>
        <p class="mt-2 text-sm text-on-surface-variant">Pilih materi untuk melanjutkan ke daftar siswa.</p>
    </div>

    @include('guru.assessments.partials.period')

    @if($activePeriod)
        <section class="card-grid" aria-label="Daftar materi">
            <a href="{{ $selectedPlacementId
                ? route('guru.assessments.students.show', ['material' => 'tahfidz', 'studentPlacement' => $selectedPlacementId])
                : route('guru.assessments.students', ['material' => 'tahfidz']) }}" class="group flex min-h-44 flex-col justify-between rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-primary hover:shadow-md focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                <span class="material-symbols-outlined w-fit rounded-2xl bg-primary/10 p-3 text-3xl text-primary">menu_book</span>
                <div class="mt-7 flex items-end justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-on-surface">Materi Tahfidz</h2>
                        <p class="mt-1 text-sm text-on-surface-variant">Catatan hafalan</p>
                    </div>
                    <span class="material-symbols-outlined text-primary transition-transform group-hover:translate-x-1">arrow_forward</span>
                </div>
            </a>

            <a href="{{ $selectedPlacementId
                ? route('guru.assessments.students.show', ['material' => 'tilawah', 'studentPlacement' => $selectedPlacementId])
                : route('guru.assessments.students', ['material' => 'tilawah']) }}" class="group flex min-h-44 flex-col justify-between rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-primary hover:shadow-md focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                <span class="material-symbols-outlined w-fit rounded-2xl bg-primary/10 p-3 text-3xl text-primary">auto_stories</span>
                <div class="mt-7 flex items-end justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-on-surface">Materi Tilawah</h2>
                        <p class="mt-1 text-sm text-on-surface-variant">Catatan kelancaran, tajwid, makhroj</p>
                    </div>
                    <span class="material-symbols-outlined text-primary transition-transform group-hover:translate-x-1">arrow_forward</span>
                </div>
            </a>

            <a href="{{ $selectedPlacementId
                ? route('guru.assessments.students.show', ['material' => 'hadist', 'studentPlacement' => $selectedPlacementId])
                : route('guru.assessments.students', ['material' => 'hadist']) }}" class="group flex min-h-44 flex-col justify-between rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-sm transition hover:-translate-y-0.5 hover:border-primary hover:shadow-md focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2">
                <span class="material-symbols-outlined w-fit rounded-2xl bg-primary/10 p-3 text-3xl text-primary">library_books</span>
                <div class="mt-7 flex items-end justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-on-surface">Materi Hadist</h2>
                        <p class="mt-1 text-sm text-on-surface-variant">Catatan hafalan & penilaian hadist</p>
                    </div>
                    <span class="material-symbols-outlined text-primary transition-transform group-hover:translate-x-1">arrow_forward</span>
                </div>
            </a>
        </section>
    @endif
</div>
@endsection
