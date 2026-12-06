<?php

namespace App\Services;

use App\Enums\AssessmentAchievement;
use App\Models\HadistFinalAssessment;
use App\Models\TahfidzFinalAssessment;
use App\Models\TilawahFinalAssessment;
use App\Support\PdfArabicText;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ReportPreviewDataBuilder
{
    private const MONTHS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * @param  Collection<int, TahfidzFinalAssessment>  $finalAssessments
     * @return array<int, array{key: string, label: string, rows: array<int, array<string, mixed>>}>
     */
    public function buildTahfidz(Collection $finalAssessments): array
    {
        $groups = [];
        $number = 1;
        $finalAssessments = $this->oldestFirst($finalAssessments);

        foreach ($finalAssessments->groupBy(
            fn (TahfidzFinalAssessment $assessment): string => $this->effectiveDate($assessment)->format('Y-m')
        ) as $monthKey => $monthlyAssessments) {
            [$year, $month] = array_map('intval', explode('-', $monthKey));
            $rows = [];

            foreach ($monthlyAssessments as $assessment) {
                $finalAchievement = AssessmentAchievement::arabicFor($assessment->final_achievement_category);

                $rows[] = [
                    'number' => $number++,
                    'competency' => $this->tahfidzCompetency($assessment),
                    'final_achievement' => $finalAchievement,
                    'final_achievement_pdf' => PdfArabicText::display($finalAchievement),
                ];
            }

            $groups[] = [
                'key' => $monthKey,
                'label' => 'Bulan '.self::MONTHS[$month].' '.$year,
                'rows' => $rows,
            ];
        }

        return $groups;
    }

    /**
     * @param  Collection<int, TilawahFinalAssessment>  $finalAssessments
     * @return array<int, array{month_label: string|null, competency: string, rows: array<int, array<string, mixed>>}>
     */
    public function buildTilawah(Collection $finalAssessments): array
    {
        $groups = [];

        foreach ($this->oldestFirst($finalAssessments)->groupBy(
            fn (TilawahFinalAssessment $assessment): string => $this->effectiveDate($assessment)->format('Y-m')
        ) as $monthKey => $monthlyAssessments) {
            [$year, $month] = array_map('intval', explode('-', $monthKey));
            $monthLabel = 'Bulan '.self::MONTHS[$month].' '.$year;

            foreach ($monthlyAssessments->values() as $index => $assessment) {
                $fluencyFinal = AssessmentAchievement::arabicFor($assessment->fluency_final_achievement_category);
                $tajwidFinal = AssessmentAchievement::arabicFor($assessment->tajwid_final_achievement_category);
                $makhrajFinal = AssessmentAchievement::arabicFor($assessment->makhraj_final_achievement_category);

                $groups[] = [
                    'month_label' => $index === 0 ? $monthLabel : null,
                    'competency' => $this->tilawahCompetency($assessment),
                    'rows' => [
                        [
                            'number' => 1,
                            'component' => 'Kelancaran',
                            'final_achievement' => $fluencyFinal,
                            'final_achievement_pdf' => PdfArabicText::display($fluencyFinal),
                        ],
                        [
                            'number' => 2,
                            'component' => 'Tajwid',
                            'final_achievement' => $tajwidFinal,
                            'final_achievement_pdf' => PdfArabicText::display($tajwidFinal),
                        ],
                        [
                            'number' => 3,
                            'component' => 'Makhraj',
                            'final_achievement' => $makhrajFinal,
                            'final_achievement_pdf' => PdfArabicText::display($makhrajFinal),
                        ],
                    ],
                ];
            }
        }

        return $groups;
    }

    /**
     * @param  Collection<int, HadistFinalAssessment>  $finalAssessments
     * @return array<int, array{key: string, label: string, rows: array<int, array<string, mixed>>}>
     */
    public function buildHadist(Collection $finalAssessments): array
    {
        $groups = [];
        $number = 1;
        $finalAssessments = $this->oldestFirst($finalAssessments);

        foreach ($finalAssessments->groupBy(
            fn (HadistFinalAssessment $assessment): string => $this->effectiveDate($assessment)->format('Y-m')
        ) as $monthKey => $monthlyAssessments) {
            [$year, $month] = array_map('intval', explode('-', $monthKey));
            $rows = [];

            foreach ($monthlyAssessments as $assessment) {
                $finalAchievement = AssessmentAchievement::arabicFor($assessment->final_achievement_category);

                $rows[] = [
                    'number' => $number++,
                    'competency' => filled($assessment->hadist_name) ? trim((string) $assessment->hadist_name) : '-',
                    'final_achievement' => $finalAchievement,
                    'final_achievement_pdf' => PdfArabicText::display($finalAchievement),
                ];
            }

            $groups[] = [
                'key' => $monthKey,
                'label' => 'Bulan '.self::MONTHS[$month].' '.$year,
                'rows' => $rows,
            ];
        }

        return $groups;
    }

    private function tahfidzCompetency(TahfidzFinalAssessment $assessment): string
    {
        if (filled($assessment->surah_name)) {
            return trim((string) $assessment->surah_name);
        }

        if ($assessment->progressRecord !== null) {
            return $this->competencyLabel(
                (string) $assessment->progressRecord->juz,
                $assessment->progressRecord->surah_or_description,
            );
        }

        return '-';
    }

    private function tilawahCompetency(TilawahFinalAssessment $assessment): string
    {
        if (filled($assessment->surah_name)) {
            return trim((string) $assessment->surah_name);
        }

        if ($assessment->progressRecord !== null) {
            return 'Tilawah '.$this->competencyLabel(
                (string) $assessment->progressRecord->juz,
                $assessment->progressRecord->surah_or_description,
            );
        }

        return '-';
    }

    private function competencyLabel(string $juz, ?string $description): string
    {
        $juz = trim((string) preg_replace('/^(?:tilawah\s+)?juz\s*/iu', '', trim($juz)));
        $juzLabel = 'Juz'.($juz !== '' ? ' '.$juz : '');
        $description = trim((string) $description);

        if ($description !== '') {
            $description = trim((string) preg_replace(
                '/^(?:tilawah\s+)?'.preg_quote($juzLabel, '/').'(?=\s|[()\-—–:]|$)\s*(?:[\-—–:]\s*)?/iu',
                '',
                $description,
            ));
            $description = trim($description, " \t\n\r\0\x0B()");
        }

        return $description === '' ? $juzLabel : $juzLabel.' ('.$description.')';
    }

    private function effectiveDate(TahfidzFinalAssessment|TilawahFinalAssessment|HadistFinalAssessment $assessment): CarbonInterface
    {
        $progressDate = $assessment instanceof HadistFinalAssessment
            ? null
            : $assessment->progressRecord?->assessment_date;

        return $assessment->assessment_date
            ?? $progressDate
            ?? $assessment->created_at
            ?? now();
    }

    /**
     * @template TRecord of TahfidzFinalAssessment|TilawahFinalAssessment|HadistFinalAssessment
     *
     * @param  Collection<int, TRecord>  $records
     * @return Collection<int, TRecord>
     */
    private function oldestFirst(Collection $records): Collection
    {
        return $records
            ->sortBy(fn (TahfidzFinalAssessment|TilawahFinalAssessment|HadistFinalAssessment $record): array => [
                $this->effectiveDate($record)->getTimestamp(),
                $record->created_at?->getTimestamp() ?? 0,
                $record->id,
            ])
            ->values();
    }
}
