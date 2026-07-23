@extends('layouts.guru')

@section('title', 'Rekap Prestasi')
@section('page_title', 'Rekap Prestasi')

@section('content')
@php
    $statusLabels = [
        'belum_mulai' => 'Belum Mulai',
        'proses' => 'Proses',
        'selesai' => 'Selesai',
    ];
    $statusClasses = [
        'belum_mulai' => 'bg-surface-container text-on-surface-variant',
        'proses' => 'bg-amber-100 text-amber-800',
        'selesai' => 'bg-emerald-100 text-emerald-800',
    ];
@endphp

<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    <div>
        <p class="text-sm font-semibold text-primary">Rekap Kelas</p>
        <h1 class="mt-1 text-2xl font-bold text-on-surface sm:text-3xl">Rekap Prestasi Guru</h1>
        <p class="mt-2 text-sm text-on-surface-variant">Periksa kelengkapan seluruh prestasi siswa sebelum membuka Preview Rapor.</p>
    </div>

    <form method="GET" action="{{ route('guru.grade-recaps.index') }}" class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-4 shadow-sm sm:p-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="academic_year" class="mb-2 block text-sm font-semibold text-on-surface">Tahun Ajaran</label>
                <select id="academic_year" name="academic_year" class="w-full rounded-xl border-outline-variant bg-white text-sm focus:border-primary focus:ring-primary">
                    @forelse($years as $year)
                        <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                    @empty
                        <option value="">Tidak tersedia</option>
                    @endforelse
                </select>
            </div>

            <div>
                <label for="semester" class="mb-2 block text-sm font-semibold text-on-surface">Semester</label>
                <select id="semester" name="semester" class="w-full rounded-xl border-outline-variant bg-white text-sm focus:border-primary focus:ring-primary">
                    @forelse($semesters as $semester)
                        <option value="{{ $semester }}" @selected($selectedSemester === $semester)>{{ $semester }}</option>
                    @empty
                        <option value="">Tidak tersedia</option>
                    @endforelse
                </select>
            </div>

            <div>
                <label for="class_assignment_id" class="mb-2 block text-sm font-semibold text-on-surface">Kelas</label>
                <select id="class_assignment_id" name="class_assignment_id" class="w-full rounded-xl border-outline-variant bg-white text-sm focus:border-primary focus:ring-primary">
                    @forelse($classes as $class)
                        <option value="{{ $class->id }}" @selected($selectedClassId === $class->id)>{{ $class->class_name }}</option>
                    @empty
                        <option value="">Tidak tersedia</option>
                    @endforelse
                </select>
            </div>
        </div>

        <div class="mt-4 flex justify-end">
            <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
                <span class="material-symbols-outlined text-lg">filter_alt</span>
                Tampilkan Rekap
            </button>
        </div>
    </form>

    <section aria-labelledby="grade-recap-title">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="grade-recap-title" class="text-xl font-bold text-on-surface">Daftar Prestasi Siswa</h2>
                @if($selectedPeriod)
                    <p class="mt-1 text-sm text-on-surface-variant">{{ $selectedPeriod->academic_year }} · {{ $selectedPeriod->semester }}</p>
                @endif
            </div>
            <span class="text-sm font-semibold text-on-surface-variant">{{ $placements->count() }} siswa</span>
        </div>

        <div class="overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-sm">
            <div class="table-responsive">
                <table class="w-full min-w-[1250px] text-left text-sm">
                    <thead class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant">
                        <tr>
                            <th scope="col" class="px-4 py-4 font-bold">Nama</th>
                            <th scope="col" class="px-4 py-4 font-bold">NIS</th>
                            <th scope="col" class="px-4 py-4 text-center font-bold">Prestasi Harian Tahfidz</th>
                            <th scope="col" class="px-4 py-4 text-center font-bold">Prestasi Akhir Tahfidz</th>
                            <th scope="col" class="px-4 py-4 text-center font-bold">Prestasi Harian Tilawah</th>
                            <th scope="col" class="px-4 py-4 text-center font-bold">Prestasi Akhir Tilawah</th>
                            <th scope="col" class="px-4 py-4 font-bold">Status</th>
                            <th scope="col" class="px-4 py-4 font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse($placements as $placement)
                            <tr class="align-top transition hover:bg-surface-container-low/60">
                                <td class="px-4 py-4">
                                    <p class="font-bold text-on-surface">{{ $placement->student->user->name }}</p>
                                    <p class="mt-1 text-xs text-on-surface-variant">{{ $placement->classAssignment->class_name }}</p>
                                </td>
                                <td class="px-4 py-4 font-semibold text-on-surface">{{ $placement->student->nis }}</td>
                                <td class="px-4 py-4 text-center font-bold text-on-surface">{{ $placement->tahfidz_progress_count }}</td>
                                <td class="px-4 py-4 text-center font-bold text-on-surface">{{ $placement->tahfidz_final_count }}</td>
                                <td class="px-4 py-4 text-center font-bold text-on-surface">{{ $placement->tilawah_progress_count }}</td>
                                <td class="px-4 py-4 text-center font-bold text-on-surface">{{ $placement->tilawah_final_count }}</td>
                                <td class="px-4 py-4">
                                    <span data-testid="recap-status-{{ $placement->id }}" class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $statusClasses[$placement->recap_status] }}">
                                        {{ $statusLabels[$placement->recap_status] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex min-w-44 flex-col items-start gap-2">
                                        @if($placement->academicPeriod->is_active)
                                            <a href="{{ route('guru.assessments.students.show', ['material' => $placement->input_material, 'studentPlacement' => $placement->id]) }}" class="inline-flex items-center gap-1.5 font-bold text-primary hover:opacity-80">
                                                <span class="material-symbols-outlined text-lg">edit_document</span>
                                                Input Prestasi
                                            </a>
                                        @else
                                            <span title="Input prestasi hanya tersedia pada periode aktif" class="inline-flex cursor-not-allowed items-center gap-1.5 font-bold text-on-surface-variant opacity-60">
                                                <span class="material-symbols-outlined text-lg">edit_document</span>
                                                Input Prestasi
                                            </span>
                                        @endif

                                        @if($placement->recap_status === 'selesai')
                                            <a href="{{ route('guru.report-recaps.preview', ['studentPlacement' => $placement->id]) }}" class="inline-flex items-center gap-1.5 font-bold text-on-surface hover:text-primary">
                                                <span class="material-symbols-outlined text-lg">preview</span>
                                                Preview Rapor
                                            </a>
                                        @else
                                            <span title="Lengkapi seluruh prestasi akhir terlebih dahulu" aria-disabled="true" class="inline-flex cursor-not-allowed items-center gap-1.5 font-bold text-on-surface-variant opacity-60">
                                                <span class="material-symbols-outlined text-lg">preview</span>
                                                Preview Rapor
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-12 text-center">
                                    <span class="material-symbols-outlined text-4xl text-on-surface-variant">person_search</span>
                                    <p class="mt-2 font-semibold text-on-surface">Data siswa tidak ditemukan</p>
                                    <p class="mt-1 text-sm text-on-surface-variant">Pilih tahun ajaran, semester, dan kelas yang tersedia.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection
