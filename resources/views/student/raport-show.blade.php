@extends('layouts.student')

@section('content')
<div class="space-y-6">
<div class="mobile-stack sm:flex-row sm:items-start sm:justify-between">
        <div>
            <a href="{{ route('student.dashboard') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-primary">
                <span class="material-symbols-outlined text-lg">arrow_back</span>
                Daftar Rapor
            </a>
            <h1 class="mt-2 text-2xl font-bold text-on-surface sm:text-3xl">Detail Rapor Siswa</h1>
            <p class="mt-1 text-sm text-on-surface-variant">Prestasi harian dan prestasi akhir berdasarkan placement terpilih.</p>
        </div>
        <div class="mobile-stack sm:flex-row">
            <a href="{{ route('student.raports.preview', ['studentPlacement' => $placement->id]) }}" target="_blank" rel="noopener" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-primary px-4 py-2.5 text-sm font-bold text-primary transition hover:bg-primary/5">
                <span class="material-symbols-outlined text-xl">visibility</span>
                Preview PDF
            </a>
            <a href="{{ route('student.raports.download', ['studentPlacement' => $placement->id]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
                <span class="material-symbols-outlined text-xl">download</span>
                Unduh PDF
            </a>
        </div>
    </div>

    <section class="rounded-2xl border border-outline-variant bg-white p-5 shadow-sm sm:p-6" aria-labelledby="report-identity-title">
        <h2 id="report-identity-title" class="text-lg font-bold text-on-surface">Identitas Rapor</h2>
        <dl class="mt-4 grid grid-cols-1 gap-4 border-t border-outline-variant pt-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Nama</dt>
                <dd class="mt-1 font-bold text-on-surface">{{ $placement->student->user->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">NIS</dt>
                <dd class="mt-1 font-bold text-on-surface">{{ $placement->student->nis }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Kelas</dt>
                <dd class="mt-1 font-bold text-on-surface">{{ $placement->classAssignment->class_name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Periode</dt>
                <dd class="mt-1 font-bold text-on-surface">{{ $placement->academicPeriod->academic_year }} · {{ $placement->academicPeriod->semester }}</dd>
            </div>
        </dl>
    </section>

    @include('reports.partials.assessment-tables')
</div>
@endsection
