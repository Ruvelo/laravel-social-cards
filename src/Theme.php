<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards;

use Ruvelo\SocialCards\Exceptions\InvalidCard;
use Ruvelo\SocialCards\Exceptions\SocialCardsException;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Images\ImageLoader;
use Ruvelo\SocialCards\Rendering\Color;
use Ruvelo\SocialCards\Text\Font;
use Ruvelo\SocialCards\Text\FontStack;

/**
 * The look shared by every card: colours, logo, site name, domain and
 * fonts, from `config/social-cards.php`, with a card's own colours on top.
 */
final class Theme
{
    public const string BUNDLED_REGULAR = __DIR__.'/../resources/fonts/Inter-Regular.ttf';

    public const string BUNDLED_BOLD = __DIR__.'/../resources/fonts/Inter-SemiBold.ttf';

    /**
     * Logo file hashes, once per process.
     *
     * @var array<string, string>
     */
    private static array $hashes = [];

    private ?Image $logoImage = null;

    private bool $logoLoaded = false;

    /**
     * @param  array<string, Color>  $colors
     * @param  array<string, FontStack>  $fonts
     */
    public function __construct(
        private readonly array $colors,
        public readonly ?string $logo,
        public readonly ?string $siteName,
        public readonly ?string $domain,
        public readonly array $fonts,
    ) {}

    /** @param  array<string, string>  $overrides  a card's own colours */
    public static function fromConfig(array $overrides = []): self
    {
        $defaults = [
            'background' => '#ffffff',
            'text' => '#16162a',
            'muted' => '#4b4b63',
            'accent' => '#3d4eff',
            'accent_alt' => '#a78bfa',
            'overlay' => '#11111cd9',
        ];

        $configured = config('social-cards.theme', []);
        $colors = [];

        foreach ($defaults as $key => $default) {
            $value = $overrides[$key] ?? (is_array($configured) ? ($configured[$key] ?? null) : null) ?? $default;

            if (! is_string($value) || ! Color::isValid($value)) {
                throw new InvalidCard("social-cards.theme.{$key} must be a hex colour such as #3d4eff.");
            }

            $colors[$key] = Color::parse($value);
        }

        $logo = config('social-cards.logo');
        $siteName = config('social-cards.site_name');
        $domain = config('social-cards.domain');

        if (! is_string($domain) || $domain === '') {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST);
            $domain = is_string($host) && $host !== 'localhost' ? (string) preg_replace('/^www\./', '', $host) : null;
        }

        return new self(
            $colors,
            is_string($logo) && $logo !== '' ? $logo : null,
            is_string($siteName) && trim($siteName) !== '' ? trim($siteName) : null,
            $domain,
            self::fonts(),
        );
    }

    public function color(string $name): Color
    {
        return $this->colors[$name] ?? throw new InvalidCard("There's no theme colour called {$name}.");
    }

    public function background(): Color
    {
        return $this->colors['background'];
    }

    public function text(): Color
    {
        return $this->colors['text'];
    }

    public function muted(): Color
    {
        return $this->colors['muted'];
    }

    public function accent(): Color
    {
        return $this->colors['accent'];
    }

    public function accentAlt(): Color
    {
        return $this->colors['accent_alt'];
    }

    public function overlay(): Color
    {
        return $this->colors['overlay'];
    }

    /**
     * The logo, loaded once; null without one or when it can't be used
     * (the reason is logged).
     */
    public function logo(): ?Image
    {
        if (! $this->logoLoaded) {
            $this->logoLoaded = true;

            try {
                $this->logoImage = $this->logo === null ? null : app(ImageLoader::class)->load($this->logo, trusted: true);
            } catch (SocialCardsException $e) {
                logger()->warning('Social cards: the logo is left out. '.$e->getMessage());
            }
        }

        return $this->logoImage;
    }

    /** The first letter of the site name, for templates that show a mark without a logo. */
    public function initial(): string
    {
        return mb_strtoupper(mb_substr($this->siteName ?? '•', 0, 1));
    }

    /**
     * Everything that changes how a card looks, for cache keys.
     *
     * @return array<string, mixed>
     */
    public function fingerprint(): array
    {
        $logo = $this->logo;

        // The logo's contents, not its modification time, so a fresh deploy
        // of the same file keeps every card.
        if ($logo !== null && ! preg_match('#^https?://#i', $logo)) {
            $path = is_file($logo) ? $logo : public_path(ltrim($logo, '/'));
            $logo .= is_file($path) ? ':'.(self::$hashes[$path] ??= (string) hash_file('xxh128', $path)) : '';
        }

        return [
            'colors' => array_map(fn (Color $color): string => $color->rgba(), $this->colors),
            'logo' => $logo,
            'site' => $this->siteName,
            'domain' => $this->domain,
            'fonts' => array_map(fn (FontStack $stack): array => array_map(fn (Font $font): string => $font->fingerprint(), $stack->fonts), $this->fonts),
        ];
    }

    /** @return array<string, FontStack> */
    private static function fonts(): array
    {
        $fallbacks = array_map(
            fn (mixed $path): Font => Font::load((string) $path),
            array_values(array_filter((array) config('social-cards.fonts.fallbacks', []), fn (mixed $path): bool => is_string($path) && $path !== '')),
        );

        $font = static function (string $key, string $bundled): Font {
            $path = config("social-cards.fonts.{$key}");

            return Font::load(is_string($path) && $path !== '' ? $path : $bundled);
        };

        return [
            'regular' => new FontStack([$font('regular', self::BUNDLED_REGULAR), ...$fallbacks]),
            'bold' => new FontStack([$font('bold', self::BUNDLED_BOLD), ...$fallbacks]),
        ];
    }
}
