<?php

namespace App\Support;

class PdfArabicText
{
    /**
     * Dompdf does not shape or reorder Arabic text. These presentation-form
     * glyphs are stored in visual order so the five fixed report labels render
     * joined and right-to-left with the bundled DejaVu Sans font.
     */
    private const GLYPHS = [
        'ممتاز' => "\u{FEAF}\u{FE8E}\u{FE98}\u{FEE4}\u{FEE3}",
        'جيد جدا' => "\u{FE8D}\u{FEAA}\u{FE9F} \u{FEAA}\u{FEF4}\u{FE9F}",
        'جيد' => "\u{FEAA}\u{FEF4}\u{FE9F}",
        'مقبول' => "\u{FEDD}\u{FEEE}\u{FE92}\u{FED8}\u{FEE3}",
        'ناقص' => "\u{FEBA}\u{FED7}\u{FE8E}\u{FEE7}",
    ];

    public static function display(string $text): string
    {
        return self::GLYPHS[$text] ?? $text;
    }
}
