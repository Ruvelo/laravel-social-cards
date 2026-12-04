<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Text;

/**
 * A font and its fallbacks. Each character is drawn with the first font that
 * has it; characters no font has (most emoji, with the bundled Inter) are
 * left out rather than drawn as empty boxes.
 */
final readonly class FontStack
{
    /** @param  list<Font>  $fonts */
    public function __construct(public array $fonts) {}

    public function primary(): Font
    {
        return $this->fonts[0];
    }

    /**
     * Split text into runs that each use one font, dropping what no font
     * covers.
     *
     * @return list<array{0: string, 1: Font}>
     */
    public function runs(string $text): array
    {
        $runs = [];
        $current = '';
        $currentFont = null;

        foreach (mb_str_split($text, 1, 'UTF-8') as $character) {
            $font = $this->fontFor($character);

            if ($font === null) {
                continue;
            }

            if ($font !== $currentFont && $current !== '' && $currentFont !== null) {
                $runs[] = [$current, $currentFont];
                $current = '';
            }

            $current .= $character;
            $currentFont = $font;
        }

        if ($current !== '' && $currentFont !== null) {
            $runs[] = [$current, $currentFont];
        }

        return $runs;
    }

    /** The text with every character no font covers removed. */
    public function clean(string $text): string
    {
        $kept = implode('', array_map(fn (array $run): string => $run[0], $this->runs($text)));

        return trim((string) preg_replace('/\s+/u', ' ', $kept));
    }

    private function fontFor(string $character): ?Font
    {
        // Spaces always use the first font, so words keep their spacing.
        if ($character === ' ') {
            return $this->fonts[0];
        }

        foreach ($this->fonts as $font) {
            if ($font->covers($character)) {
                return $font;
            }
        }

        return null;
    }
}
