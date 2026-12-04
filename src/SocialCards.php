<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Ruvelo\SocialCards\Contracts\Template;
use Ruvelo\SocialCards\Events\SocialCardGenerated;
use Ruvelo\SocialCards\Events\SocialCardsCleared;
use Ruvelo\SocialCards\Exceptions\InvalidCard;
use Ruvelo\SocialCards\Exceptions\UnknownTemplate;
use Ruvelo\SocialCards\Images\Image;
use Ruvelo\SocialCards\Images\ImageLoader;
use Ruvelo\SocialCards\Rendering\Renderer;
use Ruvelo\SocialCards\Templates\ImageTemplate;
use Ruvelo\SocialCards\Templates\SimpleTemplate;
use Ruvelo\SocialCards\Templates\SplitTemplate;

/**
 * The package's PHP API.
 *
 *     SocialCards::url(Card::make($post->title, $post->excerpt));
 *     SocialCards::generate($card);            // draw and store now
 *     SocialCards::template('event', EventCard::class);
 *     SocialCards::clear();
 */
final class SocialCards
{
    /**
     * Bump when a change to the package changes how cards look, so stored
     * cards are drawn again after an upgrade.
     */
    public const string RENDER_VERSION = '1';

    public const array BUILT_IN = [
        'simple' => SimpleTemplate::class,
        'image' => ImageTemplate::class,
        'split' => SplitTemplate::class,
    ];

    /** @var array<string, class-string<Template>|Template> */
    private static array $templates = [];

    // --- Cards and URLs ------------------------------------------------------

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $theme
     */
    public static function card(string $title, ?string $description = null, ?string $image = null, ?string $template = null, array $data = [], array $theme = []): Card
    {
        return Card::make($title, $description, $image, $template, $data, $theme);
    }

    /**
     * The card's image URL, for og:image: signed, so only cards your app
     * describes can be drawn, and keyed by content, so a changed title gets
     * a new URL that social networks fetch afresh.
     */
    public static function url(Card $card): string
    {
        self::resolveTemplate($card->template);

        $absolute = (bool) config('social-cards.signed_urls.absolute', false);
        $url = URL::signedRoute('social-cards.show', [
            'key' => self::key($card),
            'card' => self::encode($card),
        ], absolute: $absolute);

        return $absolute ? $url : url($url);
    }

    /**
     * The content hash a card is stored under: the card, its template and
     * that template's version, the theme, fonts and driver. Change any of
     * them and the card is drawn again.
     */
    public static function key(Card $card): string
    {
        $template = self::resolveTemplate($card->template);

        $fingerprint = [
            'v' => self::RENDER_VERSION,
            'driver' => Renderer::driver(),
            'template' => [$card->template ?? self::defaultTemplate(), $template::class, $template->version()],
            'card' => $card->toArray(),
            'theme' => Theme::fromConfig($card->theme)->fingerprint(),
        ];

        return substr(hash('sha256', (string) json_encode($fingerprint)), 0, 40);
    }

    /** Where the card is stored on the disk. */
    public static function path(Card|string $card): string
    {
        $key = $card instanceof Card ? self::key($card) : $card;
        $directory = trim((string) config('social-cards.directory', 'social-cards'), '/');

        return ($directory === '' ? '' : $directory.'/').substr($key, 0, 2).'/'.$key.'.png';
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    public static function diskName(): string
    {
        $disk = config('social-cards.disk');

        return is_string($disk) && $disk !== '' ? $disk : 'public';
    }

    // --- Drawing ---------------------------------------------------------------

    /** Draw a card and return the PNG bytes, without storing anything. */
    public static function render(Card $card): string
    {
        return app(Renderer::class)->render($card);
    }

    /**
     * Draw and store a card unless it's stored already. Returns its path on
     * the disk. Concurrent requests for the same new card draw it once.
     */
    public static function generate(Card $card, bool $force = false): string
    {
        $path = self::path($card);
        $disk = self::disk();

        if (! $force && $disk->exists($path)) {
            return $path;
        }

        $store = Cache::getStore();

        if ($store instanceof LockProvider) {
            $store->lock('social-cards:'.basename($path), 30)->block(20, function () use ($card, $path, $disk, $force): void {
                if ($force || ! $disk->exists($path)) {
                    self::store($card, $path, $disk);
                }
            });
        } else {
            self::store($card, $path, $disk);
        }

        return $path;
    }

    /** Delete a card's stored image; true if there was one. */
    public static function forget(Card $card): bool
    {
        $path = self::path($card);

        return self::disk()->exists($path) && self::disk()->delete($path);
    }

    /**
     * Delete stored cards: all of them, or those not written for `$days`
     * days. Returns how many were deleted.
     */
    public static function clear(?int $days = null): int
    {
        $disk = self::disk();
        $directory = trim((string) config('social-cards.directory', 'social-cards'), '/');
        $cutoff = $days === null ? null : now()->subDays($days)->getTimestamp();
        $deleted = 0;

        foreach ($disk->allFiles($directory) as $file) {
            if (! str_ends_with($file, '.png')) {
                continue;
            }

            if ($cutoff !== null && $disk->lastModified($file) >= $cutoff) {
                continue;
            }

            if ($disk->delete($file)) {
                $deleted++;
            }
        }

        if ($days === null) {
            foreach (array_reverse($disk->allDirectories($directory)) as $empty) {
                if ($disk->allFiles($empty) === []) {
                    $disk->deleteDirectory($empty);
                }
            }
        }

        SocialCardsCleared::dispatch($deleted);

        return $deleted;
    }

    /**
     * Load an image the way card images are loaded: inside the allowed
     * folders, or from an allowed host. For your own templates.
     */
    public static function image(string $source): Image
    {
        return app(ImageLoader::class)->load($source);
    }

    // --- Templates -------------------------------------------------------------

    /**
     * Register a template, or replace a built-in one.
     *
     * @param  class-string<Template>|Template  $template
     */
    public static function template(string $name, string|Template $template): void
    {
        if (! preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $name)) {
            throw new InvalidCard("\"{$name}\" isn't a template name: use letters, digits, dots, dashes and underscores.");
        }

        if (is_string($template) && ! is_subclass_of($template, Template::class)) {
            throw new UnknownTemplate("{$template} doesn't implement ".Template::class.'.');
        }

        self::$templates[$name] = $template;
    }

    /**
     * Every template by name: the built-in ones, `social-cards.templates`,
     * and those registered in code.
     *
     * @return array<string, class-string<Template>|Template>
     */
    public static function templates(): array
    {
        $configured = config('social-cards.templates', []);

        /** @var array<string, class-string<Template>|Template> $templates */
        $templates = [...self::BUILT_IN, ...(is_array($configured) ? $configured : []), ...self::$templates];

        return $templates;
    }

    public static function defaultTemplate(): string
    {
        $default = config('social-cards.template');

        return is_string($default) && $default !== '' ? $default : 'simple';
    }

    public static function resolveTemplate(?string $name): Template
    {
        $name ??= self::defaultTemplate();
        $template = self::templates()[$name] ?? null;

        if ($template === null) {
            throw new UnknownTemplate("There's no social card template called \"{$name}\". Register it with SocialCards::template() or in social-cards.templates.");
        }

        if (is_string($template)) {
            $template = app($template);
        }

        if (! $template instanceof Template) {
            throw new UnknownTemplate("The \"{$name}\" template doesn't implement ".Template::class.'.');
        }

        return $template;
    }

    /** Forget templates registered in code. For tests. */
    public static function flush(): void
    {
        self::$templates = [];
    }

    // --- Card URLs -------------------------------------------------------------

    /** @internal The card as a URL-safe string. */
    public static function encode(Card $card): string
    {
        return rtrim(strtr(base64_encode((string) json_encode($card->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
    }

    /** @internal The card from encode(); throws InvalidCard for anything else. */
    public static function decode(string $encoded): Card
    {
        $json = base64_decode(strtr($encoded, '-_', '+/'), true);
        $data = $json === false ? null : json_decode($json, true, 4);

        if (! is_array($data)) {
            throw new InvalidCard('The card in this URL can\'t be read.');
        }

        return Card::fromArray($data);
    }

    private static function store(Card $card, string $path, Filesystem $disk): void
    {
        $disk->put($path, self::render($card), ['visibility' => 'public', 'ContentType' => 'image/png']);

        SocialCardGenerated::dispatch($card, self::diskName(), $path);
    }
}
