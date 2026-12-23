<?php

namespace Tests\Unit;

use App\Support\ArabicText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ArabicTextTest extends TestCase
{
    #[DataProvider('lines')]
    public function test_visual_order(string $text, string $expected)
    {
        $this->assertSame($expected, ArabicText::visual($text));
    }

    public static function lines(): array
    {
        return [
            'latin is unchanged' => ['Flutter & C++ (junior)', 'Flutter & C++ (junior)'],
            'letters join and reverse' => ['بيت', "\u{FE96}\u{FEF4}\u{FE91}"],
            'letters that never join forward' => ['دار', "\u{FEAD}\u{FE8D}\u{FEA9}"],
            'lam alef' => ['سلام', "\u{FEE1}\u{FEFC}\u{FEB3}"],
            'latin words keep their order' => ['دار Flutter Dev', "Flutter Dev \u{FEAD}\u{FE8D}\u{FEA9}"],
            'attached signs' => ['دار C++', "C++ \u{FEAD}\u{FE8D}\u{FEA9}"],
            'price' => ['دار $50', "$50 \u{FEAD}\u{FE8D}\u{FEA9}"],
            'brackets inside latin' => ['دار 50% (junior)', "50% (junior) \u{FEAD}\u{FE8D}\u{FEA9}"],
            'mirrored brackets' => ['(دار)', "(\u{FEAD}\u{FE8D}\u{FEA9})"],
            'arabic digits' => ['دار ٢٠٢٦', "٢٠٢٦ \u{FEAD}\u{FE8D}\u{FEA9}"],
        ];
    }

    public function test_clean_keeps_only_drawable_text()
    {
        $this->assertSame('محمد Ali', ArabicText::clean("مُحَمَّـد\u{200F} 😀 \n Ali"));
        $this->assertSame('', ArabicText::clean('😀'));
        $this->assertSame('', ArabicText::clean(null));
        $this->assertSame('ع', ArabicText::initial('«عمر»'));
        $this->assertSame('A', ArabicText::initial('ali'));
        $this->assertNull(ArabicText::initial('😀 !'));
    }
}
