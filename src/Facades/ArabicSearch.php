<?php

namespace Ameen\ArabicSearch\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static string normalize(?string $text, array $options = [])
 * @method static array words(?string $text, int $minLength = 1)
 * @method static bool contains(?string $haystack, ?string $needle)
 *
 * @see \Ameen\ArabicSearch\ArabicNormalizer
 */
class ArabicSearch extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Ameen\ArabicSearch\ArabicNormalizer::class;
    }
}
