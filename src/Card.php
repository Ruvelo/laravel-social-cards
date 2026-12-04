<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards;

use Illuminate\Support\Str;
use Ruvelo\SocialCards\Exceptions\InvalidCard;
use Ruvelo\SocialCards\Rendering\Color;

/**
 * What goes on one card: a title, and optionally a description, an image,
 * a template, per-card colours and extra data for your own templates.
 *
 * Immutable and validated: text is stripped of tags and control characters,
 * whitespace is collapsed, and everything is capped at the lengths in
 * `social-cards.limits`, so whatever reaches a template is safe to draw.
 *
 *     Card::make($post->title, $post->excerpt)
 *         ->withImage($post->cover_url)
 *         ->withTemplate('image');
 */
final readonly class Card
{
    public const array THEME_KEYS = ['background', 'text', 'muted', 'accent', 'accent_alt', 'overlay'];

    /**
     * @param  array<string, string|int|float|bool|null>  $data
     * @param  array<string, string>  $theme
     */
    private function __construct(
        public string $title,
        public ?string $description,
        public ?string $image,
        public ?string $template,
        public array $data,
        public array $theme,
    ) {}

    /**
     * @param  array<string, mixed>  $data  extra values for your own templates: scalars only
     * @param  array<string, string>  $theme  colours for this card only: background, text, muted, accent, accent_alt, overlay
     */
    public static function make(
        ?string $title,
        ?string $description = null,
        ?string $image = null,
        ?string $template = null,
        array $data = [],
        array $theme = [],
    ): self {
        $title = self::text($title, self::limit('title', 200));

        if ($title === null) {
            throw new InvalidCard('A social card needs a title.');
        }

        return new self(
            $title,
            self::text($description, self::limit('description', 300)),
            self::image($image),
            self::template($template),
            self::data($data),
            self::theme($theme),
        );
    }

    /**
     * Rebuild a card from toArray(), as carried in a card URL.
     *
     * @param  array<array-key, mixed>  $card
     */
    public static function fromArray(array $card): self
    {
        $string = static fn (string $key): ?string => isset($card[$key]) && is_scalar($card[$key]) ? (string) $card[$key] : null;
        $array = static function (string $key) use ($card): array {
            $value = $card[$key] ?? [];

            if (! is_array($value)) {
                throw new InvalidCard("The card's {$key} must be an array.");
            }

            return $value;
        };

        /** @var array<string, string> $theme */
        $theme = $array('th');

        return self::make($string('t'), $string('d'), $string('i'), $string('tpl'), $array('x'), $theme);
    }

    /**
     * The card in a compact form, for URLs and cache keys. Empty values are
     * left out.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            't' => $this->title,
            'd' => $this->description,
            'i' => $this->image,
            'tpl' => $this->template,
            'x' => $this->data,
            'th' => $this->theme,
        ], fn (mixed $value): bool => $value !== null && $value !== []);
    }

    public function withTitle(string $title): self
    {
        return self::make($title, $this->description, $this->image, $this->template, $this->data, $this->theme);
    }

    public function withDescription(?string $description): self
    {
        return self::make($this->title, $description, $this->image, $this->template, $this->data, $this->theme);
    }

    /** A photo or illustration the template shows: a path under public/, a storage file, or an allowed URL. */
    public function withImage(?string $image): self
    {
        return self::make($this->title, $this->description, $image, $this->template, $this->data, $this->theme);
    }

    public function withTemplate(?string $template): self
    {
        return self::make($this->title, $this->description, $this->image, $template, $this->data, $this->theme);
    }

    /** @param  array<string, mixed>  $data */
    public function withData(array $data): self
    {
        return self::make($this->title, $this->description, $this->image, $this->template, [...$this->data, ...$data], $this->theme);
    }

    /** @param  array<string, string>  $theme */
    public function withTheme(array $theme): self
    {
        return self::make($this->title, $this->description, $this->image, $this->template, $this->data, [...$this->theme, ...$theme]);
    }

    /** One of the extra values, for your own templates. */
    public function get(string $key, string|int|float|bool|null $default = null): string|int|float|bool|null
    {
        return $this->data[$key] ?? $default;
    }

    /** Plain, single-line text, capped at a length; null when empty. */
    private static function text(?string $text, int $limit): ?string
    {
        if ($text === null) {
            return null;
        }

        $text = mb_scrub($text, 'UTF-8');
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('/[\p{Cc}\p{Cs}\p{Co}\p{Zl}\p{Zp}]+/u', ' ', $text);
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        if ($text === '') {
            return null;
        }

        return mb_strlen($text) > $limit ? rtrim(Str::limit($text, $limit - 1, '', preserveWords: true), ' ,.;:–—-').'…' : $text;
    }

    private static function image(?string $image): ?string
    {
        $image = trim((string) $image);

        if ($image === '') {
            return null;
        }

        if (strlen($image) > self::limit('image', 2048) || preg_match('/[\x00-\x1F\x7F]/', $image)) {
            throw new InvalidCard('The card image must be a path or URL of at most '.self::limit('image', 2048).' characters.');
        }

        return $image;
    }

    private static function template(?string $template): ?string
    {
        $template = trim((string) $template);

        if ($template === '') {
            return null;
        }

        if (! preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $template)) {
            throw new InvalidCard("\"{$template}\" isn't a template name: use letters, digits, dots, dashes and underscores.");
        }

        return $template;
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<string, string|int|float|bool|null>
     */
    private static function data(array $data): array
    {
        if (count($data) > self::limit('data', 20)) {
            throw new InvalidCard('A card carries at most '.self::limit('data', 20).' data values.');
        }

        $clean = [];

        foreach ($data as $key => $value) {
            if (! is_string($key) || ! preg_match('/^[A-Za-z0-9_.-]{1,40}$/', $key)) {
                throw new InvalidCard('Card data keys are short names: letters, digits, dots, dashes and underscores.');
            }

            if (is_string($value)) {
                $value = self::text($value, self::limit('description', 300));
            } elseif (is_float($value) && ! is_finite($value)) {
                $value = null;
            } elseif (! is_int($value) && ! is_float($value) && ! is_bool($value) && $value !== null) {
                throw new InvalidCard("Card data \"{$key}\" must be a string, number, boolean or null.");
            }

            $clean[$key] = $value;
        }

        ksort($clean);

        return $clean;
    }

    /**
     * @param  array<array-key, mixed>  $theme
     * @return array<string, string>
     */
    private static function theme(array $theme): array
    {
        $clean = [];

        foreach ($theme as $key => $color) {
            if (! in_array($key, self::THEME_KEYS, true)) {
                throw new InvalidCard('Card colours are '.implode(', ', self::THEME_KEYS).". \"{$key}\" isn't one of them.");
            }

            if (! Color::isValid($color)) {
                throw new InvalidCard("The card's {$key} colour must be a hex colour such as #3d4eff.");
            }

            /** @var string $color */
            $clean[$key] = strtolower('#'.ltrim(trim($color), '#'));
        }

        ksort($clean);

        return $clean;
    }

    private static function limit(string $key, int $default): int
    {
        $limit = config("social-cards.limits.{$key}", $default);

        return is_numeric($limit) && (int) $limit > 0 ? (int) $limit : $default;
    }
}
