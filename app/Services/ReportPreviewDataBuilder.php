<?php

namespace App\Services;

use App\Enums\AssessmentAchievement;
use App\Models\TahfidzProgressRecord;
use App\Models\TilawahProgressRecord;
use App\Support\PdfArabicText;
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
     * @param  Collection<int, TahfidzProgressRecord>  $progressRecords
     * @return array<int, array{key: string, label: string, rows: array<int, array<string, mixed>>}>
     */
    public function buildTahfidz(Collection $progressRecords): array
    {
        $groups = [];
        $number = 1;
        $progressRecords = $this->oldestFirst($progressRecords);

        foreach ($progressRecords->groupBy(
            fn (TahfidzProgressRecord $record): string => $record->assessment_date->format('Y-m')
        ) as $monthKey => $monthlyRecords) {
            [$year, $month] = array_map('intval', explode('-', $monthKey));
            $rows = [];

            foreach ($monthlyRecords as $record) {
                $dailyAchievement = AssessmentAchievement::arabicFor($record->daily_achievement_category);
                $finalAchievement = AssessmentAchievement::arabicFor(
                    $record->finalAssessment?->final_achievement_category,
                );

                $rows[] = [
                    'number' => $number++,
                    'competency' => $this->competencyLabel($record->juz, $record->surah_or_description),
                    'daily_achievement' => $dailyAchievement,
                    'daily_achievement_pdf' => PdfArabicText::display($dailyAchievement),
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
     * @param  Collection<int, TilawahProgressRecord>  $progressRecords
     * @return array<int, array{competency: string, rows: array<int, array<string, mixed>>}>
     */
    public function buildTilawah(Collection $progressRecords): array
    {
        $groups = [];

        foreach ($this->oldestFirst($progressRecords) as $record) {
            $final = $record->finalAssessment;
            $fluencyDaily = AssessmentAchievement::arabicFor($record->fluency_achievement_category);
            $fluencyFinal = AssessmentAchievement::arabicFor($final?->fluency_final_achievement_category);
            $tajwidDaily = AssessmentAchievement::arabicFor($record->tajwid_achievement_category);
            $tajwidFinal = AssessmentAchievement::arabicFor($final?->tajwid_final_achievement_category);
            $makhrajDaily = AssessmentAchievement::arabicFor($record->makhraj_achievement_category);
            $makhrajFinal = AssessmentAchievement::arabicFor($final?->makhraj_final_achievement_category);
            $groups[] = [
                'competency' => 'Tilawah '.$this->competencyLabel($record->juz, $record->surah_or_description),
                'rows' => [
                    [
                        'number' => 1,
                        'component' => 'Kelancaran',
                        'daily_achievement' => $fluencyDaily,
                        'daily_achievement_pdf' => PdfArabicText::display($fluencyDaily),
                        'final_achievement' => $fluencyFinal,
                        'final_achievement_pdf' => PdfArabicText::display($fluencyFinal),
                    ],
                    [
                        'number' => 2,
                        'component' => 'Tajwid',
                        'daily_achievement' => $tajwidDaily,
                        'daily_achievement_pdf' => PdfArabicText::display($tajwidDaily),
                        'final_achievement' => $tajwidFinal,
                        'final_achievement_pdf' => PdfArabicText::display($tajwidFinal),
                    ],
                    [
                        'number' => 3,
                        'component' => 'Makhraj',
                        'daily_achievement' => $makhrajDaily,
                        'daily_achievement_pdf' => PdfArabicText::display($makhrajDaily),
                        'final_achievement' => $makhrajFinal,
                        'final_achievement_pdf' => PdfArabicText::display($makhrajFinal),
                    ],
                ],
            ];
        }

        return $groups;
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

    /**
     * @template TRecord of TahfidzProgressRecord|TilawahProgressRecord
     *
     * @param  Collection<int, TRecord>  $records
     * @return Collection<int, TRecord>
     */
    private function oldestFirst(Collection $records): Collection
    {
        return $records
            ->sortBy(fn (TahfidzProgressRecord|TilawahProgressRecord $record): array => [
                $record->assessment_date->getTimestamp(),
                $record->created_at?->getTimestamp() ?? 0,
                $record->id,
            ])
            ->values();
    }
}
