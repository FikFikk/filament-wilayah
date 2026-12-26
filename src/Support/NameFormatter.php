<?php

namespace FikFikk\FilamentWilayah\Support;

/**
 * Turns laravolt's upper-case names into readable names:
 * "KABUPATEN BOGOR" -> "Kabupaten Bogor", "SUKAMAJU II" -> "Sukamaju II".
 */
class NameFormatter
{
    public static function format(string $raw): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $raw));

        return (string) preg_replace_callback(
            "/[\\p{L}\\p{N}']+(\\.?)/u",
            static fn (array $match): string => static::formatWord(rtrim($match[0], '.'), $match[1] === '.') . $match[1],
            $name,
        );
    }

    protected static function formatWord(string $word, bool $isAbbreviatedWithDot): string
    {
        $upper = mb_strtoupper($word);

        if (static::isRomanNumeral($upper) || preg_match('/\p{N}/u', $upper)) {
            return $upper;
        }

        // Letters-only tokens without vowels are acronyms ("SP", "MNS"),
        // unless written as a dotted abbreviation ("TGK." -> "Tgk.").
        if ((! $isAbbreviatedWithDot) && (mb_strlen($upper) > 1) && preg_match('/^\p{L}+$/u', $upper) && (! preg_match('/[AIUEO]/', $upper))) {
            return $upper;
        }

        $lower = mb_strtolower($word);

        return mb_strtoupper(mb_substr($lower, 0, 1)) . mb_substr($lower, 1);
    }

    protected static function isRomanNumeral(string $word): bool
    {
        return (bool) preg_match('/^(?=[IVX])X{0,3}(IX|IV|V?I{0,3})$/', $word);
    }
}
