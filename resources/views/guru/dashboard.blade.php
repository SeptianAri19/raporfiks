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
                                @php
                                    $storedPhoneNumber = trim((string) $placement->student->phone_number);
                                    $whatsappNumber = preg_replace('/\D+/', '', $storedPhoneNumber) ?? '';
                                    if (str_starts_with($whatsappNumber, '0')) {
                                        $whatsappNumber = '62'.substr($whatsappNumber, 1);
                                    }
                                    $whatsappMessage = "Assalamu'alaikum warahmatullahi wabarakatuh.\n\nKami informasikan bahwa rapor Tahfidz dan Tilawah ananda {$placement->student->user->name} telah diperbarui dan sudah dapat dilihat melalui E-Raport MIM Al-Akbar Pandeyan.\n\nSilakan akses:\nhttps://rapor.mimalakbarpandeyan.sch.id\n\nTerima kasih.";
                                    $whatsappUrl = $whatsappNumber !== ''
                                        ? 'https://wa.me/'.$whatsappNumber.'?text='.rawurlencode($whatsappMessage)
                                        : null;
                                @endphp
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('guru.assessments.materials', ['student_placement_id' => $placement->id]) }}" class="guru-dashboard-view" title="Lihat Detail Siswa" aria-label="Lihat Detail Siswa">
                                        <span class="material-symbols-outlined" aria-hidden="true">visibility</span>
                                    </a>
                                    @if($whatsappUrl)
                                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer" class="guru-dashboard-view" title="Kirim WhatsApp ke {{ $placement->student->user->name }}" aria-label="Kirim WhatsApp ke {{ $placement->student->user->name }}">
                                            <svg data-testid="whatsapp-icon" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.009-.371-.011-.57-.011-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479s1.065 2.875 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.262.489 1.693.625.712.227 1.36.195 1.871.118.57-.085 1.758-.719 2.006-1.413.248-.694.248-1.29.173-1.414-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.981.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884a9.82 9.82 0 0 1 7.021 2.91 9.82 9.82 0 0 1 2.9 7.026c-.002 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/>
                                            </svg>
                                        </a>
                                    @else
                                        <span class="guru-dashboard-view cursor-not-allowed opacity-40" title="No HP belum tersedia" aria-label="No HP belum tersedia" aria-disabled="true">
                                            <svg data-testid="whatsapp-icon" width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.009-.371-.011-.57-.011-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479s1.065 2.875 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.262.489 1.693.625.712.227 1.36.195 1.871.118.57-.085 1.758-.719 2.006-1.413.248-.694.248-1.29.173-1.414-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.981.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884a9.82 9.82 0 0 1 7.021 2.91 9.82 9.82 0 0 1 2.9 7.026c-.002 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/>
                                            </svg>
                                        </span>
                                    @endif
                                </div>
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
