@extends('layouts.guru')

@section('title', 'Pilih Siswa')
@section('page_title', 'Pilih Siswa')

@section('content')
<div class="mx-auto w-full max-w-5xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('guru.assessments.materials') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-primary">
                <span class="material-symbols-outlined text-lg">arrow_back</span>
                Pilih Materi
            </a>
            <h1 class="mt-2 text-2xl font-bold text-on-surface sm:text-3xl">Pilih Siswa</h1>
            <p class="mt-1 text-sm text-on-surface-variant">Materi {{ $materialLabel }}</p>
        </div>
    </div>

    @include('guru.assessments.partials.period')

    <form method="GET" action="{{ route('guru.assessments.students', ['material' => $material]) }}" class="form-grid rounded-2xl border border-outline-variant bg-surface-container-lowest p-4 shadow-sm sm:p-5">
        <div>
            <label for="class_assignment_id" class="mb-2 block text-sm font-semibold text-on-surface">Kelas</label>
            <select id="class_assignment_id" name="class_assignment_id" onchange="this.form.submit()" class="w-full rounded-xl border-outline-variant bg-white text-sm focus:border-primary focus:ring-primary">
                @forelse($classes as $class)
                    <option value="{{ $class->id }}" @selected($selectedClassId === $class->id)>{{ $class->class_name }}</option>
                @empty
                    <option value="">Tidak ada kelas yang diampu</option>
                @endforelse
            </select>
        </div>

        <div>
            <label for="search" class="mb-2 block text-sm font-semibold text-on-surface">Cari siswa</label>
            <div class="flex gap-2">
                <div class="relative min-w-0 flex-1">
                    <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xl text-on-surface-variant">search</span>
                    <input id="search" name="search" value="{{ $search }}" type="search" placeholder="Nama atau NIS" class="w-full rounded-xl border-outline-variant py-2.5 pl-10 pr-3 text-sm focus:border-primary focus:ring-primary">
                </div>
                <button type="submit" class="rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">Cari</button>
            </div>
        </div>
    </form>

    <section aria-label="Daftar siswa">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="font-bold text-on-surface">Daftar Siswa</h2>
            <span class="text-sm text-on-surface-variant">{{ $placements->count() }} siswa</span>
        </div>

        <div class="space-y-3">
            @forelse($placements as $placement)
                <a href="{{ route('guru.assessments.students.show', ['material' => $material, 'studentPlacement' => $placement->id]) }}" class="group flex items-center gap-4 rounded-2xl border border-outline-variant bg-surface-container-lowest p-4 shadow-sm transition hover:border-primary hover:shadow-md focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 sm:p-5">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary/10 font-bold text-primary">
                        {{ mb_strtoupper(mb_substr($placement->student->user->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="truncate font-bold text-on-surface">{{ $placement->student->user->name }}</h3>
                        <p class="mt-1 text-sm text-on-surface-variant">NIS {{ $placement->student->nis }}</p>
                    </div>
                    <span class="material-symbols-outlined shrink-0 text-primary transition-transform group-hover:translate-x-1">chevron_right</span>
                </a>
            @empty
                <div class="rounded-2xl border border-dashed border-outline-variant bg-surface-container-lowest px-5 py-10 text-center">
                    <span class="material-symbols-outlined text-4xl text-on-surface-variant">person_search</span>
                    <p class="mt-2 font-semibold text-on-surface">Siswa tidak ditemukan</p>
                    <p class="mt-1 text-sm text-on-surface-variant">Pilih kelas lain atau ubah kata pencarian.</p>
                </div>
            @endforelse
        </div>
    </section>
</div>
@endsection
