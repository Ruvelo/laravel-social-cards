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

    public function test_the_fingerprint_follows_the_contents_not_the_modification_time(): void
    {
        $path = sys_get_temp_dir().'/social-cards-'.uniqid().'.ttf';
        copy(Theme::BUNDLED_REGULAR, $path);

        try {
            Font::flush();
            $before = Font::load($path)->fingerprint();

            touch($path, time() + 86400);
            clearstatcache();
            Font::flush();
            $this->assertSame($before, Font::load($path)->fingerprint(), 'A fresh deploy of the same file keeps the cards.');

            file_put_contents($path, 'x', FILE_APPEND);
            Font::flush();
            $this->assertNotSame($before, Font::load($path)->fingerprint());
        } finally {
            @unlink($path);
            Font::flush();
        }
    }

    public function test_the_fingerprint_does_not_parse_the_font(): void
    {
        Font::flush();
        $font = Font::load(Theme::BUNDLED_BOLD);
        $font->fingerprint();

        $this->assertFalse((new \ReflectionProperty(Font::class, 'parsed'))->getValue($font));

        $font->covers('A');
        $this->assertTrue((new \ReflectionProperty(Font::class, 'parsed'))->getValue($font));
    }

    public function test_a_missing_font_is_explained(): void
    {
        $this->expectException(InvalidCard::class);
        $this->expectExceptionMessage("doesn't exist");

        Font::load('/nowhere/Font.ttf');
    }
}
