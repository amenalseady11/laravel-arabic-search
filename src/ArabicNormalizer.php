<?php

namespace Ameen\ArabicSearch;

/**
 * Brings Arabic text to one spelling so that searches match the way people actually type.
 */
class ArabicNormalizer
{
    public const DIACRITICS = '/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u';

    /** @var array<string, bool> */
    protected array $options;

    /** @param  array<string, bool>  $options */
    public function __construct(array $options = [])
    {
        $this->options = $options + [
            'diacritics' => true,
            'tatweel' => true,
            'alef' => true,
            'ta_marbuta' => true,
            'alef_maqsura' => true,
            'hamza_carriers' => true,
            'digits' => true,
            'lowercase' => true,
            'punctuation' => true,
        ];
    }

    /** @param  array<string, bool>  $options  Overrides for this call. */
    public function normalize(?string $text, array $options = []): string
    {
        $o = $options + $this->options;
        $text = (string) $text;

        if ($o['diacritics']) {
            $text = preg_replace(self::DIACRITICS, '', $text) ?? $text;
        }

        $map = [];

        if ($o['tatweel']) {
            $map["\u{0640}"] = '';
        }

        if ($o['alef']) {
            $map += ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا'];
        }

        if ($o['ta_marbuta']) {
            $map['ة'] = 'ه';
        }

        if ($o['alef_maqsura']) {
            $map['ى'] = 'ي';
        }

        if ($o['hamza_carriers']) {
            $map += ['ؤ' => 'و', 'ئ' => 'ي'];
        }

        if ($o['digits']) {
            $map += [
                '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
                '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
                '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
                '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            ];
        }

        // Persian letters that show up in Arabic text pasted from some keyboards.
        $map += ['ک' => 'ك', 'ی' => 'ي'];

        $text = strtr($text, $map);

        if ($o['lowercase']) {
            $text = mb_strtolower($text, 'UTF-8');
        }

        if ($o['punctuation']) {
            $text = preg_replace('/[^\p{L}\p{N}\p{Mn}]+/u', ' ', $text) ?? $text;
        }

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /**
     * Split a search phrase into normalized words.
     *
     * @return list<string>
     */
    public function words(?string $text, int $minLength = 1): array
    {
        $words = preg_split('/\s+/u', $this->normalize($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter($words, fn ($w) => mb_strlen($w, 'UTF-8') >= $minLength)));
    }

    /** Whether $haystack contains every word of $needle, ignoring spelling differences. */
    public function contains(?string $haystack, ?string $needle): bool
    {
        $haystack = $this->normalize($haystack);

        foreach ($this->words($needle) as $word) {
            if (! str_contains($haystack, $word)) {
                return false;
            }
        }

        return true;
    }
}
