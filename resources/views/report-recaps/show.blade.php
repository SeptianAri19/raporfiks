@extends($layout)

@section('title', 'Rekap Rapor')
@section('page_title', 'Rekap Rapor')

@section('content')
<div class="mx-auto w-full max-w-7xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    <div class="mobile-stack sm:flex-row sm:items-start sm:justify-between">
        <div>
            <p class="text-sm font-semibold text-primary">Rekap berdasarkan penempatan siswa</p>
            <h1 class="mt-1 text-2xl font-bold text-on-surface sm:text-3xl">Rekap Rapor</h1>
        </div>
        <div class="mobile-stack sm:flex-row">
            <a href="{{ $previewUrl }}" class="inline-flex items-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:opacity-90">
                <span class="material-symbols-outlined text-lg">preview</span>
                Preview Rapor
            </a>
            <a href="{{ $backUrl }}" class="inline-flex items-center gap-2 rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm font-bold text-on-surface shadow-sm transition hover:border-primary hover:text-primary">
                <span class="material-symbols-outlined text-lg">arrow_back</span>
                Kembali
            </a>
        </div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-sm" aria-labelledby="student-identity-heading">
        <div class="border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
            <h2 id="student-identity-heading" class="text-lg font-bold text-on-surface">Identitas Siswa</h2>
        </div>
        <dl class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-5">
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Nama siswa</dt>
                <dd class="mt-1.5 font-bold text-on-surface">{{ $placement->student->user->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">NIS</dt>
                <dd class="mt-1.5 font-semibold text-on-surface">{{ $placement->student->nis }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Kelas</dt>
                <dd class="mt-1.5 font-semibold text-on-surface">{{ $placement->classAssignment->class_name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Tahun ajaran</dt>
                <dd class="mt-1.5 font-semibold text-on-surface">{{ $placement->academicPeriod->academic_year }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Semester</dt>
                <dd class="mt-1.5 font-semibold text-on-surface">{{ $placement->academicPeriod->semester }}</dd>
            </div>
        </dl>
    </section>

    @include('reports.partials.assessment-tables')

    <section class="overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-sm" aria-labelledby="signatories-heading">
        <div class="border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
            <h2 id="signatories-heading" class="text-lg font-bold text-on-surface">Penandatangan</h2>
        </div>
        <div class="grid grid-cols-1 gap-4 p-5 sm:p-6 lg:grid-cols-3">
            <div class="rounded-xl border border-outline-variant bg-white p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Guru Pengampu</p>
                <div class="mt-3 space-y-3">
                    @forelse($signatories['teachers'] as $teacher)
                        <div>
                            <p class="font-bold text-on-surface">{{ $teacher['name'] }}</p>
                            <p class="mt-0.5 text-sm text-on-surface-variant">{{ $teacher['position'] }}</p>
                        </div>
                    @empty
                        <div>
                            <p class="font-bold text-on-surface">Belum diatur</p>
                            <p class="mt-0.5 text-sm text-on-surface-variant">Guru Pengampu</p>
                        </div>
                    @endforelse
                </div>
            </div>
            <div class="rounded-xl border border-outline-variant bg-white p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Wali Kelas</p>
                <p class="mt-3 font-bold text-on-surface">{{ $signatories['homeroom']['name'] }}</p>
                <p class="mt-0.5 text-sm text-on-surface-variant">{{ $signatories['homeroom']['position'] }}</p>
            </div>
            <div class="rounded-xl border border-outline-variant bg-white p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Kepala Madrasah</p>
                <p class="mt-3 font-bold text-on-surface">{{ $signatories['principal']['name'] }}</p>
                <p class="mt-0.5 text-sm text-on-surface-variant">{{ $signatories['principal']['position'] }}</p>
            </div>
        </div>
    </section>
</div>
@endsection
