<?php

namespace Ameen\ArabicSearch\Tests;

use Ameen\ArabicSearch\Facades\ArabicSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class NormalizerTest extends TestCase
{
    public static function pairs(): array
    {
        return [
            'hamza on alef' => ['أحمد', 'احمد'],
            'hamza below' => ['إبراهيم', 'ابراهيم'],
            'madda' => ['آمنة', 'امنه'],
            'ta marbuta' => ['مدرسة', 'مدرسه'],
            'alef maqsura' => ['مستشفى', 'مستشفي'],
            'hamza carriers' => ['مسؤول رئيس', 'مسوول رييس'],
            'diacritics' => ['مُحَمَّدٌ', 'محمد'],
            'tatweel' => ['جـــدة', 'جده'],
            'digits' => ['شقة ٣ غرف', 'شقه 3 غرف'],
            'punctuation and case' => ['Laravel، دورة؟', 'laravel دوره'],
            'persian letters' => ['کتاب ی', 'كتاب ي'],
        ];
    }

    #[Test]
    #[DataProvider('pairs')]
    public function it_normalizes(string $input, string $expected): void
    {
        $this->assertSame($expected, ArabicSearch::normalize($input));
    }

    #[Test]
    public function both_spellings_end_up_the_same(): void
    {
        $this->assertSame(ArabicSearch::normalize('أحمد إبراهيم'), ArabicSearch::normalize('احمد ابراهيم'));
    }

    #[Test]
    public function switches_can_be_turned_off(): void
    {
        $this->assertSame('مدرسة', ArabicSearch::normalize('مدرسة', ['ta_marbuta' => false]));
    }

    #[Test]
    public function it_splits_words_and_checks_containment(): void
    {
        $this->assertSame(['شقه', 'للايجار'], ArabicSearch::words('شقة  للإيجار شقة'));
        $this->assertTrue(ArabicSearch::contains('شقة للإيجار في جدة', 'جده ايجار'));
        $this->assertFalse(ArabicSearch::contains('شقة للإيجار في جدة', 'الرياض'));
    }
}
