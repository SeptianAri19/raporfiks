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
                    <div class="mt-4 grid grid-cols-1 gap-3 lg:grid-cols-3">
                        @foreach([
                            ['key' => 'fluency', 'label' => 'Kelancaran'],
                            ['key' => 'tajwid', 'label' => 'Tajwid'],
                            ['key' => 'makhraj', 'label' => 'Makhraj'],
                        ] as $component)
                            @php
                                $progressAchievement = $component['key'].'_achievement_arabic';
                                $finalAchievement = $component['key'].'_final_achievement_arabic';
                            @endphp
                            <section class="overflow-hidden rounded-lg border border-outline-variant">
                                <h3 class="bg-surface-container-low px-3 py-2 text-sm font-bold text-on-surface">{{ $component['label'] }}</h3>
                                <dl class="grid grid-cols-2 gap-3 p-3 text-sm">
                                    <div>
                                        <dt class="text-xs font-semibold text-on-surface-variant">Prestasi Harian</dt>
                                        <dd class="mt-1 text-lg font-bold text-on-surface" dir="rtl">{{ $record->{$progressAchievement} }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-xs font-semibold text-on-surface-variant">Prestasi Akhir</dt>
                                        <dd class="mt-1 text-lg font-bold text-on-surface" dir="rtl">{{ $record->finalAssessment?->{$finalAchievement} ?? '-' }}</dd>
                                    </div>
                                </dl>
                            </section>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>
