<section class="overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-sm" aria-labelledby="{{ $headingId }}">
    <div class="flex items-center justify-between gap-3 border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
        <h2 id="{{ $headingId }}" class="text-lg font-bold text-on-surface">{{ $title }}</h2>
        <span class="shrink-0 rounded-full bg-primary/10 px-3 py-1 text-xs font-bold text-primary">{{ $records->count() }} data</span>
    </div>

    @if($records->isEmpty())
        <p class="p-8 text-center text-sm font-medium text-on-surface-variant">Belum ada data.</p>
    @else
        <div class="space-y-3 p-4 sm:p-5">
            @foreach($records as $record)
                <article class="rounded-xl border border-outline-variant bg-white p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Tanggal</p>
                            <p class="mt-1 font-bold text-on-surface">{{ $record->assessment_date->format('d/m/Y') }}</p>
                        </div>
                        <p class="rounded-lg bg-surface-container-low px-3 py-1.5 text-sm font-bold text-on-surface">{{ $record->juz }}</p>
                    </div>
                    <div class="mt-3 border-t border-outline-variant pt-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Surah/Keterangan</p>
                        <p class="mt-1 whitespace-pre-line text-sm font-medium text-on-surface">{{ $record->surah_or_description ?: '—' }}</p>
                    </div>
                    <dl class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="rounded-lg bg-surface-container-low p-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Prestasi Harian</dt>
                            <dd class="mt-1 text-lg font-bold text-on-surface" dir="rtl">{{ $record->daily_achievement_arabic }}</dd>
                        </div>
                        <div class="rounded-lg border border-outline-variant p-3">
                            <dt class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Prestasi Akhir</dt>
                            <dd class="mt-1 text-lg font-bold text-on-surface" dir="rtl">{{ $record->finalAssessment?->final_achievement_arabic ?? '-' }}</dd>
                        </div>
                    </dl>
                </article>
            @endforeach
        </div>
    @endif
</section>
