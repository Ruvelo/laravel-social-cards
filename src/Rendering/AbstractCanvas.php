<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Rendering;

use Ruvelo\SocialCards\Contracts\Canvas;
use Ruvelo\SocialCards\Text\Font;
use Ruvelo\SocialCards\Text\FontStack;
use Ruvelo\SocialCards\Text\TextBlock;
use Ruvelo\SocialCards\Text\TextStyle;

/**
 * Text layout shared by the drivers: font fallback, word wrapping,
 * shrinking to fit and ellipsis. A driver only measures and draws runs of
 * text in a single font.
 */
abstract class AbstractCanvas implements Canvas
{
    /** @var array<string, FontStack> */
    private array $stacks = [];

    /**
     * @param  array<string, FontStack>  $fonts  `regular` and `bold`
     */
    public function __construct(
        protected readonly int $width,
        protected readonly int $height,
        private readonly array $fonts,
    ) {}

    abstract protected function measureRun(string $text, Font $font, float $size): float;

    abstract protected function drawRun(string $text, Font $font, float $size, float $x, float $baseline, Color $color): void;

    public function width(): int
    {
        return $this->width;
    }

    public function height(): int
    {
        return $this->height;
    }

    public function measure(string $text, float $size, string $font = 'regular'): float
    {
        return $this->measureWith($this->stack($font), $text, $size);
    }

    public function text(string $text, int $x, int $y, int $width, TextStyle|array $style): TextBlock
    {
        $block = $this->layout($text, $width, $style);
        $this->draw($block, $x, $y);

        return $block;
    }

    public function layout(string $text, int $width, TextStyle|array $style): TextBlock
    {
        $style = $style instanceof TextStyle ? $style : TextStyle::from($style);
        $stack = $this->stack($style->font);
        $text = $stack->clean($text);
        $width = max(1, $width);

        if ($text === '') {
            return new TextBlock([], [], $style->size, $style, $width, false);
        }

        $max = max(1.0, $style->size);
        $min = max(1.0, min($max, $style->minSize ?? $max));
        $step = max(1.0, round(($max - $min) / 16));
        $sizes = $min < $max ? [...range($max, $min + 0.001, $step), $min] : [$max];

        foreach ($sizes as $size) {
            $lines = $this->wrap($stack, $text, $size, $width);

            if (count($lines) <= $this->lineLimit($style, $size)) {
                return $this->block($stack, $lines, $size, $style, $width, false);
            }
        }

        $limit = $this->lineLimit($style, $min);
        $lines = $this->wrap($stack, $text, $min, $width);

        return $this->block($stack, $this->truncate($stack, $lines, $limit, $min, $width), $min, $style, $width, true);
    }

    public function draw(TextBlock $block, int $x, int $y): void
    {
        $stack = $this->stack($block->style->font);
        $font = $stack->primary();
        $lineHeight = $block->lineHeight();
        $glyphHeight = ($font->ascent() + $font->descent()) * $block->size;

        foreach ($block->lines as $i => $line) {
            $baseline = $y + $i * $lineHeight + ($lineHeight - $glyphHeight) / 2 + $font->ascent() * $block->size;

            $left = match ($block->style->align) {
                'center' => $x + ($block->width - $block->widths[$i]) / 2,
                'right' => $x + $block->width - $block->widths[$i],
                default => (float) $x,
            };

            foreach ($stack->runs($line) as [$run, $runFont]) {
                $this->drawRun($run, $runFont, $block->size, $left, $baseline, $block->style->color);
                $left += $this->measureRun($run, $runFont, $block->size);
            }
        }
    }

    protected function stack(string $font): FontStack
    {
        if (isset($this->fonts[$font])) {
            return $this->fonts[$font];
        }

        // A font file a template names directly, with the regular stack's
        // fallbacks behind it.
        return $this->stacks[$font] ??= new FontStack([Font::load($font), ...($this->fonts['regular']->fonts ?? [])]);
    }

    private function measureWith(FontStack $stack, string $text, float $size): float
    {
        $width = 0.0;

        foreach ($stack->runs($text) as [$run, $font]) {
            $width += $this->measureRun($run, $font, $size);
        }

        return $width;
    }

    private function lineLimit(TextStyle $style, float $size): int
    {
        $limit = max(1, $style->maxLines);

        if ($style->maxHeight !== null) {
            $limit = min($limit, max(1, (int) floor($style->maxHeight / ($size * $style->lineHeight))));
        }

        return $limit;
    }

    /**
     * Greedy word wrap. A word wider than the line is broken between
     * characters.
     *
     * @return list<string>
     */
    private function wrap(FontStack $stack, string $text, float $size, int $width): array
    {
        $lines = [];
        $line = '';

        foreach (explode(' ', $text) as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;

            if ($this->measureWith($stack, $candidate, $size) <= $width) {
                $line = $candidate;

                continue;
            }

            if ($line !== '') {
                $lines[] = $line;
            }

            $line = $word;

            while (mb_strlen($line) > 1 && $this->measureWith($stack, $line, $size) > $width) {
                $fits = $this->longestFittingPrefix($stack, $line, $size, $width);
                $lines[] = $fits;
                $line = mb_substr($line, mb_strlen($fits));
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    private function longestFittingPrefix(FontStack $stack, string $word, float $size, int $width): string
    {
        $low = 1;
        $high = mb_strlen($word) - 1;

        while ($low < $high) {
            $middle = intdiv($low + $high + 1, 2);

            if ($this->measureWith($stack, mb_substr($word, 0, $middle), $size) <= $width) {
                $low = $middle;
            } else {
                $high = $middle - 1;
            }
        }

        return mb_substr($word, 0, $low);
    }

    /**
     * Keep the first lines and end the last one with an ellipsis.
     *
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function truncate(FontStack $stack, array $lines, int $limit, float $size, int $width): array
    {
        $kept = array_slice($lines, 0, $limit);
        $last = (string) array_pop($kept);

        while ($last !== '' && $this->measureWith($stack, $last.'…', $size) > $width) {
            $space = mb_strrpos($last, ' ');
            $last = $space === false ? mb_substr($last, 0, -1) : mb_substr($last, 0, $space);
        }

        $kept[] = rtrim($last, " \t,.;:–—-").'…';

        return $kept;
    }

    /** @param  list<string>  $lines */
    private function block(FontStack $stack, array $lines, float $size, TextStyle $style, int $width, bool $truncated): TextBlock
    {
        $widths = array_map(fn (string $line): float => $this->measureWith($stack, $line, $size), $lines);

        return new TextBlock($lines, $widths, $size, $style, $width, $truncated);
    }
}
