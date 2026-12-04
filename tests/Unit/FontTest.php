<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Ruvelo\SocialCards\Exceptions\InvalidCard;
use Ruvelo\SocialCards\Text\Font;
use Ruvelo\SocialCards\Theme;

class FontTest extends TestCase
{
    public function test_it_reads_which_characters_the_bundled_font_has(): void
    {
        $font = Font::load(Theme::BUNDLED_BOLD);

        foreach (['A', 'z', 'é', 'ß', 'Ω', 'Ж', '€', '…', '→', '—', ' '] as $character) {
            $this->assertTrue($font->covers($character), "Inter should have {$character}");
        }

        foreach (['😀', '🚀', '中', 'あ', "\u{FE0F}", "\u{200D}"] as $character) {
            $this->assertFalse($font->covers($character), "Inter shouldn't have U+".dechex((int) mb_ord($character)));
        }
    }

    public function test_it_reads_the_vertical_metrics(): void
    {
        $font = Font::load(Theme::BUNDLED_REGULAR);

        $this->assertEqualsWithDelta(0.969, $font->ascent(), 0.001);
        $this->assertEqualsWithDelta(0.241, $font->descent(), 0.001);
        $this->assertStringStartsWith('Inter-Regular.ttf:', $font->fingerprint());
    }

    public function test_a_missing_font_is_explained(): void
    {
        $this->expectException(InvalidCard::class);
        $this->expectExceptionMessage("doesn't exist");

        Font::load('/nowhere/Font.ttf');
    }
}
