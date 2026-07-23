<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class AssessmentCompletion
{
    public static function tahfidzDailyFilled(Builder $records): void
    {
        $records->whereNotNull('daily_achievement_category');
    }

    public static function tilawahDailyFilled(Builder $records): void
    {
        $records
            ->whereNotNull('fluency_achievement_category')
            ->whereNotNull('tajwid_achievement_category')
            ->whereNotNull('makhraj_achievement_category');
    }

    public static function tahfidzCompleted(Builder $records): void
    {
        self::tahfidzDailyFilled($records);
        $records->whereHas('finalAssessment', fn (Builder $final) => $final
            ->whereNotNull('final_achievement_category'));
    }

    public static function tilawahCompleted(Builder $records): void
    {
        self::tilawahDailyFilled($records);
        $records->whereHas('finalAssessment', fn (Builder $final) => $final
            ->whereNotNull('fluency_final_achievement_category')
            ->whereNotNull('tajwid_final_achievement_category')
            ->whereNotNull('makhraj_final_achievement_category'));
    }

    public static function tahfidzIncomplete(Builder $records): void
    {
        $records->where(function (Builder $query): void {
            $query
                ->whereNull('daily_achievement_category')
                ->orWhereDoesntHave('finalAssessment')
                ->orWhereHas('finalAssessment', fn (Builder $final) => $final
                    ->whereNull('final_achievement_category'));
        });
    }

    public static function tilawahIncomplete(Builder $records): void
    {
        $records->where(function (Builder $query): void {
            $query
                ->whereNull('fluency_achievement_category')
                ->orWhereNull('tajwid_achievement_category')
                ->orWhereNull('makhraj_achievement_category')
                ->orWhereDoesntHave('finalAssessment')
                ->orWhereHas('finalAssessment', fn (Builder $final) => $final
                    ->where(function (Builder $categories): void {
                        $categories
                            ->whereNull('fluency_final_achievement_category')
                            ->orWhereNull('tajwid_final_achievement_category')
                            ->orWhereNull('makhraj_final_achievement_category');
                    }));
        });
    }
}
