@extends('layouts.guru')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
<div class="mx-auto w-full max-w-6xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    <div>
        <h1 class="text-2xl font-bold text-on-surface sm:text-3xl">Dashboard Guru</h1>
        <p class="mt-2 text-sm text-on-surface-variant">Daftar siswa yang Anda ampu.</p>
    </div>

    <section class="mt-6 overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-sm" aria-labelledby="student-list-title">
        <div class="toolbar-responsive border-b border-outline-variant bg-surface-container-low px-4 py-4 sm:px-5 lg:flex-row lg:items-center lg:justify-between">
            <h2 id="student-list-title" class="text-lg font-bold text-on-surface">Daftar Siswa</h2>
            <form method="GET" class="toolbar-responsive w-full sm:flex-row lg:w-auto" aria-label="Filter siswa">
                <input type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau NIS" class="min-w-0 rounded-lg border-outline-variant px-3 py-2 text-sm focus:border-primary focus:ring-primary sm:w-64">
                <select name="class_assignment_id" class="min-w-0 rounded-lg border-outline-variant px-3 py-2 text-sm focus:border-primary focus:ring-primary sm:w-56">
                    <option value="">Semua kelas</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected($classAssignmentId === $class->id)>
                            {{ $class->class_name }} — {{ $class->academicPeriod->academic_year }} {{ $class->academicPeriod->semester }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-bold text-white transition hover:opacity-90">Cari</button>
                @if($search !== '' || $classAssignmentId !== null)
                    <a href="{{ route('guru.dashboard') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-outline-variant bg-white px-4 py-2 text-sm font-bold text-on-surface transition hover:border-primary hover:text-primary">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-responsive">
            <table class="guru-dashboard-table" aria-label="Daftar siswa yang diampu">
                <thead>
                    <tr>
                        <th class="guru-dashboard-number">No</th>
                        <th class="guru-dashboard-nis">NIS</th>
                        <th class="guru-dashboard-name">Nama</th>
                        <th class="guru-dashboard-class">Kelas</th>
                        <th class="guru-dashboard-action">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($placements as $placement)
                        <tr>
                            <td class="guru-dashboard-number">{{ ($placements->firstItem() ?? 0) + $loop->index }}</td>
                            <td class="guru-dashboard-nis">{{ $placement->student->nis }}</td>
                            <td class="guru-dashboard-name">{{ $placement->student->user->name }}</td>
                            <td class="guru-dashboard-class">{{ $placement->classAssignment->class_name }}</td>
                            <td class="guru-dashboard-action">
                                <a href="{{ route('guru.assessments.materials', ['student_placement_id' => $placement->id]) }}" class="guru-dashboard-view" title="Lihat Detail Siswa" aria-label="Lihat Detail Siswa">
                                    <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="guru-dashboard-empty">
                                {{ $search !== '' || $classAssignmentId !== null
                                    ? 'Siswa tidak ditemukan.'
                                    : 'Belum ada siswa yang ditempatkan kepada Anda.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($placements->hasPages())
            <div class="border-t border-outline-variant px-4 py-4 sm:px-5">{{ $placements->links() }}</div>
        @endif
    </section>
</div>
@endsection
