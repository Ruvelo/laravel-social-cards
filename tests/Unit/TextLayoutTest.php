<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Unit;

use Ruvelo\SocialCards\Rendering\GdCanvas;
use Ruvelo\SocialCards\Tests\TestCase;
use Ruvelo\SocialCards\Text\Font;
use Ruvelo\SocialCards\Text\FontStack;
use Ruvelo\SocialCards\Text\TextStyle;
use Ruvelo\SocialCards\Theme;

class TextLayoutTest extends TestCase
{
    private GdCanvas $canvas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->canvas = new GdCanvas(1200, 630, Theme::fromConfig()->fonts);
    }

    public function test_a_short_title_keeps_its_full_size_on_one_line(): void
    {
        $block = $this->canvas->layout('Hello', 1000, new TextStyle(font: 'bold', size: 76, minSize: 40, maxLines: 3));

        $this->assertSame(['Hello'], $block->lines);
        $this->assertSame(76.0, $block->size);
        $this->assertFalse($block->truncated);
    }

    public function test_a_longer_title_wraps_then_shrinks_to_fit(): void
    {
        $title = 'Ship faster with small, boring Laravel packages that do one thing well and stay out of your way';
        $style = new TextStyle(font: 'bold', size: 76, minSize: 40, maxLines: 3);

        $block = $this->canvas->layout($title, 1056, $style);

        $this->assertLessThanOrEqual(3, count($block->lines));
        $this->assertLessThan(76.0, $block->size);
        $this->assertGreaterThanOrEqual(40.0, $block->size);
        $this->assertFalse($block->truncated);
        $this->assertSame($title, implode(' ', $block->lines));

        foreach ($block->widths as $width) {
            $this->assertLessThanOrEqual(1056, $width);
        }
    }

    public function test_text_that_cannot_fit_ends_with_an_ellipsis(): void
    {
        $title = str_repeat('Lorem ipsum dolor sit amet, consectetur adipiscing elit. ', 8);

        $block = $this->canvas->layout($title, 1056, new TextStyle(font: 'bold', size: 76, minSize: 44, maxLines: 3));

        $this->assertCount(3, $block->lines);
        $this->assertSame(44.0, $block->size);
        $this->assertTrue($block->truncated);
        $this->assertStringEndsWith('…', $block->lines[2]);

        foreach ($block->widths as $width) {
            $this->assertLessThanOrEqual(1056, $width);
        }
    }

    public function test_a_height_limit_lowers_the_line_count(): void
    {
        $block = $this->canvas->layout(str_repeat('word ', 80), 600, new TextStyle(size: 40, maxLines: 10, lineHeight: 1.25, maxHeight: 120));

        $this->assertCount(2, $block->lines);
        $this->assertLessThanOrEqual(120, $block->height());
    }

    public function test_a_word_wider_than_the_line_is_broken(): void
    {
        $block = $this->canvas->layout('https://example.com/'.str_repeat('a', 120), 500, new TextStyle(size: 40, maxLines: 10));

        $this->assertGreaterThan(1, count($block->lines));

        foreach ($block->widths as $width) {
            $this->assertLessThanOrEqual(500, $width);
        }
    }

    public function test_characters_no_font_has_are_left_out(): void
    {
        $block = $this->canvas->layout('Launch 🚀 day 👨‍👩‍👧', 1000, new TextStyle(size: 40));

        $this->assertSame(['Launch day'], $block->lines);
        $this->assertTrue($this->canvas->layout('🚀', 1000, new TextStyle(size: 40))->isEmpty());
    }

    public function test_fallback_fonts_draw_what_the_main_font_lacks(): void
    {
        $fallback = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';

        if (! is_file($fallback)) {
            $this->markTestSkipped('DejaVu Sans is not installed.');
        }

        $inter = Font::load(Theme::BUNDLED_REGULAR);
        $this->assertFalse($inter->covers('☃'));

        $stack = new FontStack([$inter, Font::load($fallback)]);
        $runs = $stack->runs('Snow ☃ day');

        $this->assertCount(3, $runs);
        $this->assertSame(['Snow ', '☃', ' day'], array_map(fn (array $run): string => $run[0], $runs));
        $this->assertSame($fallback, $runs[1][1]->path);

        config(['social-cards.fonts.fallbacks' => [$fallback]]);
        $canvas = new GdCanvas(1200, 630, Theme::fromConfig()->fonts);
        $this->assertSame(['Snow ☃ day'], $canvas->layout('Snow ☃ day', 1000, new TextStyle(size: 40))->lines);
    }

    public function test_alignment(): void
    {
        $block = $this->canvas->layout('Hi', 1000, ['size' => 40, 'align' => 'center', 'color' => '#000000']);
        $this->canvas->fill('#ffffff');
        $this->canvas->draw($block, 0, 0);

        $png = $this->canvas->png();
        $this->assertSame('#ffffff', $this->pixel($png, 5, 25));
        $this->assertSame('center', $block->style->align);
    }
}
