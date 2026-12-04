<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Rendering;

use Ruvelo\SocialCards\Exceptions\InvalidCard;

/**
 * A colour from `#rgb`, `#rgba`, `#rrggbb` or `#rrggbbaa`.
 */
final readonly class Color
{
    /**
     * @param  int<0, 255>  $red
     * @param  int<0, 255>  $green
     * @param  int<0, 255>  $blue
     * @param  float  $alpha  0 (transparent) to 1 (opaque)
     */
    public function __construct(
        public int $red,
        public int $green,
        public int $blue,
        public float $alpha = 1.0,
    ) {}

    public static function parse(self|string $color): self
    {
        if ($color instanceof self) {
            return $color;
        }

        $hex = ltrim(trim($color), '#');

        if (! preg_match('/^([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $hex)) {
            throw new InvalidCard("\"{$color}\" isn't a colour. Use a hex colour such as #3d4eff, or #00000080 for 50% black.");
        }

        if (strlen($hex) <= 4) {
            $hex = implode('', array_map(fn (string $c): string => $c.$c, str_split($hex)));
        }

        $alpha = strlen($hex) === 8 ? hexdec(substr($hex, 6, 2)) / 255 : 1.0;

        return new self(
            self::channel(substr($hex, 0, 2)),
            self::channel(substr($hex, 2, 2)),
            self::channel(substr($hex, 4, 2)),
            round($alpha, 4),
        );
    }

    public static function isValid(mixed $color): bool
    {
        return is_string($color) && preg_match('/^#?([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', trim($color)) === 1;
    }

    /** The same colour at a different opacity, 0 to 1. */
    public function withAlpha(float $alpha): self
    {
        return new self($this->red, $this->green, $this->blue, max(0.0, min(1.0, $alpha)));
    }

    /** A colour between this one (0) and another (1). */
    public function mix(self $other, float $amount): self
    {
        $amount = max(0.0, min(1.0, $amount));

        return new self(
            self::clamp($this->red + ($other->red - $this->red) * $amount),
            self::clamp($this->green + ($other->green - $this->green) * $amount),
            self::clamp($this->blue + ($other->blue - $this->blue) * $amount),
            $this->alpha + ($other->alpha - $this->alpha) * $amount,
        );
    }

    public function hex(): string
    {
        return sprintf('#%02x%02x%02x', $this->red, $this->green, $this->blue);
    }

    /** `rgba(…)` as ImageMagick reads it. */
    public function rgba(): string
    {
        return sprintf('rgba(%d,%d,%d,%s)', $this->red, $this->green, $this->blue, rtrim(rtrim(number_format($this->alpha, 4, '.', ''), '0'), '.') ?: '0');
    }

    /** Relative luminance, 0 (black) to 1 (white). */
    public function luminance(): float
    {
        $linear = static function (int $channel): float {
            $c = $channel / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $linear($this->red) + 0.7152 * $linear($this->green) + 0.0722 * $linear($this->blue);
    }

    public function isDark(): bool
    {
        return $this->luminance() < 0.4;
    }

    /** @return int<0, 255> */
    private static function channel(string $hex): int
    {
        return self::clamp(hexdec($hex));
    }

    /** @return int<0, 255> */
    private static function clamp(int|float $value): int
    {
        return max(0, min(255, (int) round($value)));
    }
}
