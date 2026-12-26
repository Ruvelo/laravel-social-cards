<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Text;

use Ruvelo\SocialCards\Exceptions\InvalidCard;

/**
 * A TrueType or OpenType font file, with the two things the drivers can't
 * tell us: which characters it has glyphs for (its `cmap`), and its
 * ascender and descender (for placing lines of text).
 *
 * Knowing the coverage is what makes emoji and other missing characters
 * safe: they're drawn with a fallback font that has them, or left out,
 * instead of coming out as empty boxes.
 */
final class Font
{
    /** @var array<string, self> */
    private static array $loaded = [];

    /**
     * Sorted code point ranges: [start, end] from a format 12 table, or
     * [start, end, delta, rangeOffset, rangeOffsetPosition] from format 4.
     *
     * @var list<array{0: int, 1: int, 2?: int, 3?: int, 4?: int}>
     */
    private array $ranges = [];

    private bool $coversEverything = false;

    private string $data = '';

    private float $ascent = 0.97;

    private float $descent = 0.24;

    private bool $parsed = false;

    private ?string $fingerprint = null;

    private function __construct(public readonly string $path) {}

    public static function load(string $path): self
    {
        $real = realpath($path);

        if ($real === false || ! is_file($real) || ! is_readable($real)) {
            throw new InvalidCard("The font file {$path} doesn't exist or can't be read.");
        }

        // Parsed on first use: building a card URL only needs the fingerprint.
        return self::$loaded[$real] ??= new self($real);
    }

    public static function flush(): void
    {
        self::$loaded = [];
    }

    /** Whether the font has a glyph for this character. */
    public function covers(string $character): bool
    {
        $this->parse();

        if ($this->coversEverything) {
            return true;
        }

        $code = mb_ord($character, 'UTF-8');

        if ($code === false) {
            return false;
        }

        $low = 0;
        $high = count($this->ranges) - 1;

        while ($low <= $high) {
            $middle = intdiv($low + $high, 2);
            $range = $this->ranges[$middle];

            if ($code < $range[0]) {
                $high = $middle - 1;
            } elseif ($code > $range[1]) {
                $low = $middle + 1;
            } else {
                return $this->glyphInRange($code, $range) !== 0;
            }
        }

        return false;
    }

    /** Height above the baseline, as a fraction of the font size. */
    public function ascent(): float
    {
        $this->parse();

        return $this->ascent;
    }

    /** Depth below the baseline, as a fraction of the font size. */
    public function descent(): float
    {
        $this->parse();

        return $this->descent;
    }

    /**
     * A fingerprint that changes when the file's contents do, for cache
     * keys: never the modification time, so a fresh deploy of the same font
     * keeps every card. The bundled fonts only change with a release, so
     * their size is enough; other fonts are hashed, once per process.
     */
    public function fingerprint(): string
    {
        if ($this->fingerprint !== null) {
            return $this->fingerprint;
        }

        $bundled = realpath(dirname(__DIR__, 2).'/resources/fonts');
        $name = basename($this->path);

        return $this->fingerprint = $bundled !== false && dirname($this->path) === $bundled
            ? $name.':'.(string) @filesize($this->path)
            : $name.':'.(string) @hash_file('xxh128', $this->path);
    }

    private function parse(): void
    {
        if ($this->parsed) {
            return;
        }

        $this->parsed = true;
        $data = (string) file_get_contents($this->path);
        $tables = $this->tables($data);

        if ($tables === null || ! isset($tables['cmap'])) {
            // A collection (.ttc) or a format we don't read: trust it with
            // everything rather than refuse to draw.
            $this->coversEverything = true;

            return;
        }

        if (isset($tables['head'], $tables['hhea'])) {
            $unitsPerEm = $this->uint16($data, $tables['head'] + 18);

            if ($unitsPerEm > 0) {
                $this->ascent = $this->int16($data, $tables['hhea'] + 4) / $unitsPerEm;
                $this->descent = abs($this->int16($data, $tables['hhea'] + 6)) / $unitsPerEm;
            }
        }

        $this->readCmap($data, $tables['cmap']);
    }

    /** @return array<string, int>|null table tag => offset */
    private function tables(string $data): ?array
    {
        if (strlen($data) < 12) {
            return null;
        }

        $version = substr($data, 0, 4);

        if (! in_array($version, ["\x00\x01\x00\x00", 'OTTO', 'true'], true)) {
            return null;
        }

        $count = $this->uint16($data, 4);
        $tables = [];

        for ($i = 0; $i < $count; $i++) {
            $record = 12 + $i * 16;

            if ($record + 16 > strlen($data)) {
                return null;
            }

            $tables[substr($data, $record, 4)] = $this->uint32($data, $record + 8);
        }

        return $tables;
    }

    private function readCmap(string $data, int $cmap): void
    {
        $count = $this->uint16($data, $cmap + 2);
        $best = null;
        $bestScore = 0;

        for ($i = 0; $i < $count; $i++) {
            $record = $cmap + 4 + $i * 8;
            $platform = $this->uint16($data, $record);
            $encoding = $this->uint16($data, $record + 2);
            $offset = $cmap + $this->uint32($data, $record + 4);
            $format = $this->uint16($data, $offset);

            $score = match (true) {
                $format === 12 && ($platform === 3 || $platform === 0) => 3,
                $format === 4 && $platform === 3 && $encoding === 1 => 2,
                $format === 4 && $platform === 0 => 1,
                default => 0,
            };

            if ($score > $bestScore) {
                [$best, $bestScore] = [$offset, $score];
            }
        }

        if ($best === null) {
            $this->coversEverything = true;

            return;
        }

        $this->data = $data;

        if ($this->uint16($data, $best) === 12) {
            $groups = $this->uint32($data, $best + 12);

            for ($i = 0; $i < $groups; $i++) {
                $group = $best + 16 + $i * 12;
                $this->ranges[] = [$this->uint32($data, $group), $this->uint32($data, $group + 4)];
            }

            $this->data = '';

            return;
        }

        $segments = intdiv($this->uint16($data, $best + 6), 2);
        $ends = $best + 14;
        $starts = $ends + $segments * 2 + 2;
        $deltas = $starts + $segments * 2;
        $rangeOffsets = $deltas + $segments * 2;

        for ($i = 0; $i < $segments; $i++) {
            $end = $this->uint16($data, $ends + $i * 2);
            $start = $this->uint16($data, $starts + $i * 2);

            if ($start === 0xFFFF) {
                continue;
            }

            $this->ranges[] = [
                $start,
                $end,
                $this->int16($data, $deltas + $i * 2),
                $this->uint16($data, $rangeOffsets + $i * 2),
                $rangeOffsets + $i * 2,
            ];
        }

        usort($this->ranges, fn (array $a, array $b): int => $a[0] <=> $b[0]);
    }

    /** @param  array{0: int, 1: int, 2?: int, 3?: int, 4?: int}  $range */
    private function glyphInRange(int $code, array $range): int
    {
        if (! isset($range[2], $range[3], $range[4])) {
            return 1;
        }

        if ($range[3] === 0) {
            return ($code + $range[2]) & 0xFFFF;
        }

        $position = $range[4] + $range[3] + ($code - $range[0]) * 2;
        $glyph = $this->uint16($this->data, $position);

        return $glyph === 0 ? 0 : ($glyph + $range[2]) & 0xFFFF;
    }

    private function uint16(string $data, int $offset): int
    {
        $bytes = substr($data, $offset, 2);

        $value = strlen($bytes) === 2 ? unpack('n', $bytes) : false;

        return $value === false ? 0 : (int) $value[1];
    }

    private function int16(string $data, int $offset): int
    {
        $value = $this->uint16($data, $offset);

        return $value >= 0x8000 ? $value - 0x10000 : $value;
    }

    private function uint32(string $data, int $offset): int
    {
        $bytes = substr($data, $offset, 4);

        $value = strlen($bytes) === 4 ? unpack('N', $bytes) : false;

        return $value === false ? 0 : (int) $value[1];
    }
}
