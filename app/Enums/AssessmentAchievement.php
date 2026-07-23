<?php

namespace App\Enums;

enum AssessmentAchievement: string
{
    case Mumtaz = 'mumtaz';
    case JayyidJiddan = 'jayyid_jiddan';
    case Jayyid = 'jayyid';
    case Maqbul = 'maqbul';

    public function arabic(): string
    {
        return match ($this) {
            self::Mumtaz => 'ممتاز',
            self::JayyidJiddan => 'جيد جداً',
            self::Jayyid => 'جيد',
            self::Maqbul => 'مقبول',
        };
    }

    public function latin(): string
    {
        return match ($this) {
            self::Mumtaz => 'Mumtaz',
            self::JayyidJiddan => 'Jayyid Jiddan',
            self::Jayyid => 'Jayyid',
            self::Maqbul => 'Maqbul',
        };
    }

    public function range(): string
    {
        return match ($this) {
            self::Mumtaz => '90–100',
            self::JayyidJiddan => '80–89',
            self::Jayyid => '70–79',
            self::Maqbul => '0–69',
        };
    }

    public function guide(): string
    {
        return $this->arabic().' — '.$this->latin().' ('.$this->range().')';
    }

    /**
     * @return array<string, string>
     */
    public static function formOptions(): array
    {
        $options = [];

        foreach (self::cases() as $category) {
            $options[$category->value] = $category->guide();
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function arabicFor(?string $value): string
    {
        return self::tryFrom((string) $value)?->arabic() ?? '-';
    }

    public static function fromLegacy(?string $achievement, mixed $score): ?self
    {
        $achievement = trim((string) $achievement);

        foreach (self::cases() as $category) {
            if ($achievement === $category->value || $achievement === $category->arabic()) {
                return $category;
            }
        }

        if ($score === null || $score === '' || ! is_numeric($score)) {
            return null;
        }

        $score = (float) $score;

        return match (true) {
            $score >= 90 && $score <= 100 => self::Mumtaz,
            $score >= 80 && $score < 90 => self::JayyidJiddan,
            $score >= 70 && $score < 80 => self::Jayyid,
            $score >= 0 && $score < 70 => self::Maqbul,
            default => null,
        };
    }
}
