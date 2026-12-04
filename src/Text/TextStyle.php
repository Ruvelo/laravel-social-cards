<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Text;

use Ruvelo\SocialCards\Rendering\Color;

/**
 * How a block of text is set: font, size range, line limit and colour.
 *
 * Give a `minSize` below `size` and the text shrinks until it fits in
 * `maxLines` (and `maxHeight`, if set); if it still doesn't fit at the
 * smallest size, the last line ends with an ellipsis.
 */
final readonly class TextStyle
{
    public Color $color;

    /**
     * @param  string  $font  `regular`, `bold`, or a path to a .ttf/.otf file
     * @param  'left'|'center'|'right'  $align
     */
    public function __construct(
        public string $font = 'regular',
        public float $size = 32,
        public ?float $minSize = null,
        public int $maxLines = 3,
        public float $lineHeight = 1.25,
        Color|string $color = '#16162a',
        public ?int $maxHeight = null,
        public string $align = 'left',
    ) {
        $this->color = Color::parse($color);
    }

    /**
     * From an array: `font`, `size`, `min_size`, `max_lines`, `line_height`,
     * `color`, `max_height` and `align`.
     *
     * @param  array<string, mixed>  $style
     */
    public static function from(array $style): self
    {
        $number = static fn (string $key, ?float $default): ?float => is_numeric($style[$key] ?? null) ? (float) $style[$key] : $default;
        $color = $style['color'] ?? '#16162a';
        $align = $style['align'] ?? 'left';

        return new self(
            font: is_string($style['font'] ?? null) ? $style['font'] : 'regular',
            size: $number('size', 32.0) ?? 32.0,
            minSize: $number('min_size', null),
            maxLines: (int) ($number('max_lines', 3.0) ?? 3),
            lineHeight: $number('line_height', 1.25) ?? 1.25,
            color: $color instanceof Color || is_string($color) ? $color : '#16162a',
            maxHeight: ($maxHeight = $number('max_height', null)) === null ? null : (int) $maxHeight,
            align: in_array($align, ['left', 'center', 'right'], true) ? $align : 'left',
        );
    }
}
