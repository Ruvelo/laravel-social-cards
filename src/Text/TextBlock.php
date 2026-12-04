<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Text;

/**
 * Text that has been wrapped and sized, ready to draw: what
 * `Canvas::layout()` returns and `Canvas::draw()` takes.
 */
final readonly class TextBlock
{
    /**
     * @param  list<string>  $lines
     * @param  list<float>  $widths  each line's width in pixels
     */
    public function __construct(
        public array $lines,
        public array $widths,
        public float $size,
        public TextStyle $style,
        public int $width,
        public bool $truncated,
    ) {}

    /** The height of one line, in pixels. */
    public function lineHeight(): float
    {
        return $this->size * $this->style->lineHeight;
    }

    /** The height of the whole block, in pixels. */
    public function height(): int
    {
        return (int) ceil(count($this->lines) * $this->lineHeight());
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    public function text(): string
    {
        return implode("\n", $this->lines);
    }
}
