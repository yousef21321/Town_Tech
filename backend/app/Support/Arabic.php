<?php

namespace App\Support;

class Arabic
{
    /**
     * Normalize Arabic text for search matching:
     * أ/إ/آ -> ا, ة -> ه, ى -> ي, strip diacritics/tatweel, lowercase, collapse spaces.
     */
    public static function normalize(?string $text): string
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }

        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text) ?? $text;
        $text = str_replace(['أ', 'إ', 'آ', 'ٱ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ا', 'ه', 'ي'], $text);
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return trim($text);
    }
}
