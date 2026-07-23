@extends('layouts.student')

@section('content')
<div class="space-y-6 sm:space-y-8">
    <section class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-5 shadow-sm sm:p-7">
        <p class="text-sm font-semibold text-primary">Portal Siswa</p>
        <h1 class="mt-1 text-2xl font-bold text-on-surface sm:text-3xl">Selamat datang, {{ $student->user->name }}</h1>
        <p class="mt-2 text-sm text-on-surface-variant">Silakan lihat atau unduh rapor berdasarkan tahun ajaran dan semester.</p>
    </section>

    @if(session('error'))
        <div class="rounded-xl border border-error/30 bg-error-container px-4 py-3 text-sm font-semibold text-on-error-container" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <section class="rounded-2xl border border-outline-variant bg-white p-5 shadow-sm sm:p-6" aria-labelledby="student-identity-title">
        <h2 id="student-identity-title" class="text-lg font-bold text-on-surface">Informasi Siswa</h2>
        <dl class="mt-4 grid grid-cols-1 gap-4 border-t border-outline-variant pt-4 md:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Nama Lengkap</dt>
                <dd class="mt-1 break-words font-bold text-on-surface">{{ filled($student->user->name) ? $student->user->name : '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">NIS</dt>
                <dd class="mt-1 break-words font-bold text-on-surface">{{ filled($student->nis) ? $student->nis : '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Jumlah Rapor</dt>
                <dd class="mt-1 font-bold text-on-surface">{{ $placements->count() }}</dd>
            </div>
        </dl>
    </section>

    <section aria-labelledby="report-list-title">
        <div class="mb-4">
            <p class="text-sm font-semibold text-primary">Dokumen Akademik</p>
            <h2 id="report-list-title" class="mt-1 text-xl font-bold text-on-surface sm:text-2xl">Daftar Rapor</h2>
        </div>

        <div class="overflow-hidden rounded-2xl border border-outline-variant bg-white shadow-sm">
            <div class="table-responsive">
                <table class="student-report-table" aria-label="Daftar rapor siswa">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tahun Ajaran</th>
                            <th>Kelas</th>
                            <th>Semester</th>
                            <th>Preview</th>
                            <th>Unduh PDF</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($placements as $placement)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $placement->academicPeriod->academic_year }}</td>
                                <td>{{ $placement->classAssignment->class_name }}</td>
                                <td>{{ $placement->academicPeriod->semester }}</td>
                                <td>
                                    <a
                                        href="{{ route('student.raports.preview', ['studentPlacement' => $placement->id]) }}"
                                        target="_blank"
                                        rel="noopener"
                                        title="Preview Rapor"
                                        aria-label="Preview Rapor {{ $placement->academicPeriod->academic_year }} {{ $placement->academicPeriod->semester }}"
                                        class="student-report-action student-report-action-preview"
                                    >
                                        <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                    </a>
                                </td>
                                <td>
                                    <a
                                        href="{{ route('student.raports.download', ['studentPlacement' => $placement->id]) }}"
                                        title="Unduh PDF"
                                        aria-label="Unduh PDF {{ $placement->academicPeriod->academic_year }} {{ $placement->academicPeriod->semester }}"
                                        class="student-report-action student-report-action-download"
                                    >
                                        <span class="material-symbols-outlined" aria-hidden="true">download</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-12">
                                    <span class="material-symbols-outlined text-4xl text-on-surface-variant">inbox</span>
                                    <p class="mt-2 font-semibold text-on-surface">Belum ada rapor yang tersedia.</p>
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
