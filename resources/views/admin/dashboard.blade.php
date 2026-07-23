@extends('layouts.app')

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

<div class="mx-auto w-full max-w-7xl space-y-7 p-4 sm:p-6 lg:p-8">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-semibold text-primary">Monitoring Rapor</p>
            <h1 class="mt-1 text-2xl font-bold text-on-surface sm:text-3xl">Selamat Datang, {{ auth()->user()->name }}</h1>
            <p class="mt-2 text-sm text-on-surface-variant">Pantau progres pengisian prestasi seluruh kelas pada satu periode.</p>
        </div>

        @if($selectedPeriod)
            <div class="rounded-2xl border border-outline-variant bg-surface-container-lowest px-4 py-3 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Periode Terpilih</p>
                <p class="mt-1 font-bold text-on-surface">{{ $selectedPeriod->academic_year }} · {{ $selectedPeriod->semester }}</p>
            </div>
        @endif
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-error/30 bg-error-container px-4 py-3 text-sm font-semibold text-on-error-container" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="GET" action="{{ route('admin.dashboard') }}" class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-4 shadow-sm sm:p-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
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
                    <option value="">Semua Kelas</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected($selectedClassId === $class->id)>{{ $class->class_name }}</option>
                    @endforeach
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
        </div>

        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <a href="{{ route('admin.dashboard') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-outline-variant bg-white px-4 py-2 text-sm font-bold text-on-surface transition hover:border-primary hover:text-primary">Reset</a>
            <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
                <span class="material-symbols-outlined text-lg">filter_alt</span>
                Terapkan Filter
            </button>
        </div>
    </form>

    <section aria-labelledby="statistics-title">
        <h2 id="statistics-title" class="sr-only">Ringkasan monitoring</h2>
        @php
            $statCards = [
                ['key' => 'students', 'label' => 'Total Siswa Aktif', 'icon' => 'groups'],
                ['key' => 'classes', 'label' => 'Total Kelas Aktif', 'icon' => 'school'],
                ['key' => 'not_started', 'label' => 'Belum Mulai', 'icon' => 'pending_actions'],
                ['key' => 'in_progress', 'label' => 'Sedang Proses', 'icon' => 'sync'],
                ['key' => 'complete', 'label' => 'Selesai', 'icon' => 'task_alt'],
            ];
        @endphp

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach($statCards as $card)
                <article class="flex items-center gap-4 rounded-2xl border border-outline-variant bg-surface-container-lowest p-5 shadow-sm">
                    <span class="material-symbols-outlined rounded-2xl bg-primary/10 p-3 text-2xl text-primary">{{ $card['icon'] }}</span>
                    <div>
                        <p class="text-sm font-semibold text-on-surface-variant">{{ $card['label'] }}</p>
                        <p data-testid="admin-stat-{{ $card['key'] }}" class="mt-1 text-2xl font-bold text-on-surface">{{ number_format($statistics[$card['key']]) }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="student-progress-title">
        <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-primary">Siswa</p>
                <h2 id="student-progress-title" class="mt-1 text-xl font-bold text-on-surface">Progres Pengisian Rapor</h2>
            </div>
            <span class="text-sm font-semibold text-on-surface-variant">{{ $studentProgress->total() }} siswa</span>
        </div>

        <div class="overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-sm">
            <div class="table-responsive">
                <table class="w-full min-w-[1250px] text-left text-sm">
                    <thead class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant">
                        <tr>
                            <th scope="col" class="px-4 py-4 font-bold">Nama</th>
                            <th scope="col" class="px-4 py-4 font-bold">NIS</th>
                            <th scope="col" class="px-4 py-4 font-bold">Kelas</th>
                            <th scope="col" class="px-4 py-4 font-bold">Wali Kelas</th>
                            <th scope="col" class="px-4 py-4 font-bold">Progress Tahfidz</th>
                            <th scope="col" class="px-4 py-4 font-bold">Progress Tilawah</th>
                            <th scope="col" class="px-4 py-4 font-bold">Status Keseluruhan</th>
                            <th scope="col" class="px-4 py-4 font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse($studentProgress as $placement)
                            <tr class="align-top transition hover:bg-surface-container-low/60">
                                <td class="px-4 py-4 font-bold text-on-surface">{{ $placement->student->user->name }}</td>
                                <td class="px-4 py-4 font-semibold text-on-surface">{{ $placement->student->nis }}</td>
                                <td class="px-4 py-4 font-semibold text-on-surface">{{ $placement->classAssignment->class_name }}</td>
                                <td class="px-4 py-4 text-on-surface">{{ $placement->classAssignment->homeroomTeacher?->name ?? 'Belum diatur' }}</td>
                                <td class="px-4 py-4">
                                    <div class="min-w-36">
                                        <div class="mb-1.5 flex justify-between gap-3 text-xs font-semibold text-on-surface-variant">
                                            <span>{{ $placement->tahfidz_final_count }}/{{ $placement->tahfidz_progress_count }}</span>
                                            <span>{{ $placement->tahfidz_percentage }}%</span>
                                        </div>
                                        <div class="h-2 overflow-hidden rounded-full bg-surface-container" role="progressbar" aria-label="Progress Tahfidz {{ $placement->student->user->name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $placement->tahfidz_percentage }}">
                                            <div class="h-full rounded-full bg-primary" style="width: {{ $placement->tahfidz_percentage }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="min-w-36">
                                        <div class="mb-1.5 flex justify-between gap-3 text-xs font-semibold text-on-surface-variant">
                                            <span>{{ $placement->tilawah_final_count }}/{{ $placement->tilawah_progress_count }}</span>
                                            <span>{{ $placement->tilawah_percentage }}%</span>
                                        </div>
                                        <div class="h-2 overflow-hidden rounded-full bg-surface-container" role="progressbar" aria-label="Progress Tilawah {{ $placement->student->user->name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $placement->tilawah_percentage }}">
                                            <div class="h-full rounded-full bg-primary" style="width: {{ $placement->tilawah_percentage }}%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <span data-testid="admin-status-{{ $placement->id }}" class="inline-flex rounded-full px-3 py-1 text-xs font-bold {{ $statusClasses[$placement->monitoring_status] }}">
                                        {{ $statusLabels[$placement->monitoring_status] }}
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex min-w-40 flex-col items-start gap-2">
                                        <a href="{{ route('admin.report-recaps.show', ['studentPlacement' => $placement->id]) }}" class="inline-flex items-center gap-1.5 font-bold text-primary hover:opacity-80">
                                            <span class="material-symbols-outlined text-lg">summarize</span>
                                            Lihat Rekap
                                        </a>
                                        @if($placement->monitoring_status === 'selesai')
                                            <a href="{{ route('admin.report-recaps.preview', ['studentPlacement' => $placement->id]) }}" class="inline-flex items-center gap-1.5 font-bold text-on-surface hover:text-primary">
                                                <span class="material-symbols-outlined text-lg">preview</span>
                                                Preview Rapor
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-12 text-center">
                                    <span class="material-symbols-outlined text-4xl text-on-surface-variant">monitoring</span>
                                    <p class="mt-2 font-semibold text-on-surface">Data progres tidak ditemukan</p>
                                    <p class="mt-1 text-sm text-on-surface-variant">Pilih periode, kelas, atau status lain.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($studentProgress->hasPages())
                <div class="border-t border-outline-variant bg-surface-container-low/30 p-4">
                    {{ $studentProgress->links() }}
                </div>
            @endif
        </div>
    </section>

    <section aria-labelledby="class-summary-title">
        <div class="mb-4">
            <p class="text-sm font-semibold text-primary">Kelas</p>
            <h2 id="class-summary-title" class="mt-1 text-xl font-bold text-on-surface">Ringkasan Per Kelas</h2>
        </div>

        <div class="overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-sm">
            <div class="table-responsive">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-surface-container-low text-xs uppercase tracking-wider text-on-surface-variant">
                        <tr>
                            <th scope="col" class="px-5 py-4 font-bold">Kelas</th>
                            <th scope="col" class="px-5 py-4 font-bold">Wali Kelas</th>
                            <th scope="col" class="px-5 py-4 text-center font-bold">Jumlah Siswa</th>
                            <th scope="col" class="px-5 py-4 text-center font-bold">Belum Mulai</th>
                            <th scope="col" class="px-5 py-4 text-center font-bold">Proses</th>
                            <th scope="col" class="px-5 py-4 text-center font-bold">Selesai</th>
                            <th scope="col" class="px-5 py-4 font-bold">Persentase Selesai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse($classSummaries as $class)
                            <tr class="transition hover:bg-surface-container-low/60">
                                <td class="px-5 py-4 font-bold text-on-surface">{{ $class->class_name }}</td>
                                <td class="px-5 py-4 text-on-surface">{{ $class->homeroomTeacher?->name ?? 'Belum diatur' }}</td>
                                <td class="px-5 py-4 text-center font-bold text-on-surface">{{ $class->students_count }}</td>
                                <td class="px-5 py-4 text-center font-bold text-on-surface">{{ $class->not_started_count }}</td>
                                <td class="px-5 py-4 text-center font-bold text-on-surface">{{ $class->in_progress_count }}</td>
                                <td class="px-5 py-4 text-center font-bold text-on-surface">{{ $class->complete_count }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex min-w-40 items-center gap-3">
                                        <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-surface-container" role="progressbar" aria-label="Persentase selesai kelas {{ $class->class_name }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $class->completion_percentage }}">
                                            <div class="h-full rounded-full bg-primary" style="width: {{ $class->completion_percentage }}%"></div>
                                        </div>
                                        <span class="min-w-11 text-right text-xs font-bold text-primary">{{ $class->completion_percentage }}%</span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-on-surface-variant">Belum ada kelas pada periode terpilih.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

@push('scripts')
<script>
    const periodFilters = [
        document.getElementById('academic_year'),
        document.getElementById('semester'),
    ];

    periodFilters.forEach((filter) => {
        filter?.addEventListener('change', () => {
            const classFilter = document.getElementById('class_assignment_id');
            if (classFilter) classFilter.value = '';
        });
    });
</script>
@endpush
@endsection
