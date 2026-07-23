@extends('layouts.guru')

@section('title', 'Status Kelengkapan Prestasi')
@section('page_title', 'Status Kelengkapan Prestasi')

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
        <p class="text-sm font-semibold text-primary">Monitoring Prestasi</p>
        <h1 class="mt-1 text-2xl font-bold text-on-surface sm:text-3xl">Status Kelengkapan Prestasi</h1>
        <p class="mt-2 text-sm text-on-surface-variant">Pantau prestasi harian dan prestasi akhir setiap siswa berdasarkan kelas yang Anda ampu.</p>
    </div>

    <form method="GET" action="{{ route('guru.completion-status.index') }}" class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-4 shadow-sm sm:p-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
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

            <div>
                <label for="status" class="mb-2 block text-sm font-semibold text-on-surface">Status</label>
                <select id="status" name="status" class="w-full rounded-xl border-outline-variant bg-white text-sm focus:border-primary focus:ring-primary">
                    <option value="all" @selected($selectedStatus === 'all')>Semua Status</option>
                    @foreach($statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="search" class="mb-2 block text-sm font-semibold text-on-surface">Cari Siswa</label>
                <div class="relative">
                    <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xl text-on-surface-variant">search</span>
                    <input id="search" name="search" value="{{ $search }}" type="search" placeholder="Nama atau NIS" class="w-full rounded-xl border-outline-variant py-2.5 pl-10 pr-3 text-sm focus:border-primary focus:ring-primary">
                </div>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <a href="{{ route('guru.completion-status.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-outline-variant bg-white px-4 py-2 text-sm font-bold text-on-surface transition hover:border-primary hover:text-primary">Reset</a>
            <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
                <span class="material-symbols-outlined text-lg">filter_alt</span>
                Terapkan Filter
            </button>
        </div>
    </form>

    <section aria-labelledby="student-status-title">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="student-status-title" class="text-xl font-bold text-on-surface">Daftar Siswa</h2>
                @if($selectedPeriod)
                    <p class="mt-1 text-sm text-on-surface-variant">{{ $selectedPeriod->academic_year }} · {{ $selectedPeriod->semester }}</p>
                @endif
            </div>
            <span class="text-sm font-semibold text-on-surface-variant">{{ $placements->count() }} siswa</span>
        </div>

        <div class="overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-sm">
            <div class="table-responsive">
                <table class="w-full min-w-[1000px] text-left text-sm">
                    <thead class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant">
                        <tr>
                            <th scope="col" class="px-5 py-4 font-bold">Nama</th>
                            <th scope="col" class="px-5 py-4 font-bold">NIS</th>
                            <th scope="col" class="px-5 py-4 font-bold">Status Tahfidz</th>
                            <th scope="col" class="px-5 py-4 font-bold">Status Tilawah</th>
                            <th scope="col" class="px-5 py-4 font-bold">Status Keseluruhan</th>
                            <th scope="col" class="px-5 py-4 font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse($placements as $placement)
                            @php
                                $inputMaterial = $placement->tahfidz_status !== 'selesai'
                                    ? 'tahfidz'
                                    : ($placement->tilawah_status !== 'selesai' ? 'tilawah' : 'tahfidz');
                            @endphp
                            <tr class="align-top transition hover:bg-surface-container-low/60">
                                <td class="px-5 py-4">
                                    <p class="font-bold text-on-surface">{{ $placement->student->user->name }}</p>
                                    <p class="mt-1 text-xs text-on-surface-variant">{{ $placement->classAssignment->class_name }}</p>
                                </td>
                                <td class="px-5 py-4 font-semibold text-on-surface">{{ $placement->student->nis }}</td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $statusClasses[$placement->tahfidz_status] }}">
                                        {{ $statusLabels[$placement->tahfidz_status] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $statusClasses[$placement->tilawah_status] }}">
                                        {{ $statusLabels[$placement->tilawah_status] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <span data-testid="overall-status-{{ $placement->id }}" class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $statusClasses[$placement->overall_status] }}">
                                        {{ $statusLabels[$placement->overall_status] }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex min-w-52 flex-col items-start gap-2">
                                        @if($placement->academicPeriod->is_active)
                                            <a href="{{ route('guru.assessments.students.show', ['material' => $inputMaterial, 'studentPlacement' => $placement->id]) }}" class="inline-flex items-center gap-1.5 font-bold text-primary hover:opacity-80">
                                                <span class="material-symbols-outlined text-lg">edit_document</span>
                                                Lanjut Input Prestasi
                                            </a>
                                        @else
                                            <span title="Input prestasi hanya tersedia pada periode aktif" class="inline-flex cursor-not-allowed items-center gap-1.5 font-bold text-on-surface-variant opacity-60">
                                                <span class="material-symbols-outlined text-lg">edit_document</span>
                                                Lanjut Input Prestasi
                                            </span>
                                        @endif
                                        <a href="{{ route('guru.report-recaps.show', ['studentPlacement' => $placement->id]) }}" class="inline-flex items-center gap-1.5 font-bold text-on-surface hover:text-primary">
                                            <span class="material-symbols-outlined text-lg">summarize</span>
                                            Lihat Rekap
                                        </a>
                                        @if($placement->overall_status === 'selesai')
                                            <a href="{{ route('guru.report-recaps.preview', ['studentPlacement' => $placement->id]) }}" class="inline-flex items-center gap-1.5 font-bold text-on-surface hover:text-primary">
                                                <span class="material-symbols-outlined text-lg">preview</span>
                                                Preview Rapor
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12 text-center">
                                    <span class="material-symbols-outlined text-4xl text-on-surface-variant">person_search</span>
                                    <p class="mt-2 font-semibold text-on-surface">Data siswa tidak ditemukan</p>
                                    <p class="mt-1 text-sm text-on-surface-variant">Ubah kelas, status, atau kata pencarian.</p>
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
