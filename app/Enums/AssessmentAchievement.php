<?php

namespace App\Enums;

enum AssessmentAchievement: string
{
    case Mumtaz = 'ممتاز';
    case JayyidJiddan = 'جيد جدا';
    case Jayyid = 'جيد';
    case Maqbul = 'مقبول';
    case Naqish = 'ناقص';

    public function arabic(): string
    {
        return $this->value;
    }

    public function latin(): string
    {
        return $this->definition()['label'];
    }

    public function range(): string
    {
        return $this->definition()['range'];
    }

    public function description(): string
    {
        return $this->definition()['description'];
    }

    public function guide(): string
    {
        return $this->arabic().' — '.$this->latin().': '.$this->description();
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
        return self::fromStored($value)?->arabic() ?? '-';
    }

    public static function valueFor(?string $value): string
    {
        return self::fromStored($value)?->value ?? (string) $value;
    }

    public static function fromLegacy(?string $achievement, mixed $score): ?self
    {
        $category = self::fromStored($achievement);

        if ($category !== null) {
            return $category;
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

    private static function fromStored(?string $value): ?self
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $category = self::tryFrom($value);

        if ($category !== null) {
            return $category;
        }

        foreach (self::cases() as $candidate) {
            if (in_array($value, $candidate->definition()['aliases'] ?? [], true)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @return array{label: string, range: string, description: string, aliases: list<string>}
     */
    private function definition(): array
    {
        return config('achievement.categories.'.$this->value);
    }
}
