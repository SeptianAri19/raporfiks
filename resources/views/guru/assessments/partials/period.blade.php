<section class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-4 shadow-sm sm:p-5" aria-label="Periode aktif">
    <div class="flex items-center gap-3">
        <span class="material-symbols-outlined rounded-xl bg-primary/10 p-2 text-primary">calendar_month</span>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">Periode aktif</p>
            @if($activePeriod)
                <div class="mt-1 flex flex-wrap gap-x-6 gap-y-1 text-sm">
                    <p><span class="text-on-surface-variant">Tahun ajaran:</span> <strong class="text-on-surface">{{ $activePeriod->academic_year }}</strong></p>
                    <p><span class="text-on-surface-variant">Semester:</span> <strong class="text-on-surface">{{ $activePeriod->semester }}</strong></p>
                </div>
            @else
                <p class="mt-1 text-sm font-medium text-on-surface-variant">Belum ada periode akademik aktif.</p>
            @endif
        </div>
    </div>
</section>
