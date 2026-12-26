<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Look
    |--------------------------------------------------------------------------
    |
    | `template` is used when a card doesn't name one: simple, image or split,
    | or one of yours from `templates` (name => class implementing
    | Ruvelo\SocialCards\Contracts\Template).
    |
    | `theme` colours are hex: #rrggbb, or #rrggbbaa with opacity. The overlay
    | darkens photos in the `image` template.
    |
    | `logo` is a PNG, JPEG, GIF or WebP: a path under public/ (e.g.
    | "images/logo.png"), an absolute path, or a URL allowed below. SVG isn't
    | supported by GD: export a PNG. Without a logo, templates show the
    | site name's initial on the accent gradient.
    |
    | `domain` is shown on the card; null uses app.url's host.
    |
    */

    'template' => env('SOCIAL_CARDS_TEMPLATE', 'simple'),

    'templates' => [],

    'theme' => [
        'background' => '#ffffff',
        'text' => '#16162a',
        'muted' => '#4b4b63',
        'accent' => '#3d4eff',
        'accent_alt' => '#a78bfa',
        'overlay' => '#11111cd9',
    ],

    'logo' => null,

    'site_name' => env('APP_NAME'),

    'domain' => null,

    /*
    |--------------------------------------------------------------------------
    | Fonts
    |--------------------------------------------------------------------------
    |
    | Inter is bundled (regular and semibold; Latin, Greek and Cyrillic). Use
    | your own .ttf/.otf files with `regular` and `bold`. Characters none of
    | the fonts have, such as emoji, are left out rather than drawn as boxes;
    | add `fallbacks` for other scripts, e.g. a Noto Sans CJK file.
    |
    */

    'fonts' => [
        'regular' => null,
        'bold' => null,
        'fallbacks' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Twitter / X
    |--------------------------------------------------------------------------
    |
    | Your site's @handle, for the twitter:site tag.
    |
    */

    'twitter' => [
        'site' => env('SOCIAL_CARDS_TWITTER'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Drawing and storage
    |--------------------------------------------------------------------------
    |
    | `driver` is gd (bundled with PHP) or imagick (if installed). Cards are
    | stored on `disk` under `directory` and keyed by their content, so a
    | change of title, template, colour or font makes a new file.
    |
    | `serve`: `file` sends the stored PNG from PHP and works with any disk;
    | `redirect` sends the browser to the disk's URL (a public disk with
    | `php artisan storage:link`, or S3), so PHP only handles the first
    | request.
    |
    */

    'driver' => env('SOCIAL_CARDS_DRIVER', 'gd'),

    'disk' => env('SOCIAL_CARDS_DISK', 'public'),

    'directory' => 'social-cards',

    'serve' => env('SOCIAL_CARDS_SERVE', 'file'),

    'cache_seconds' => 604800,

    /*
    |--------------------------------------------------------------------------
    | Route
    |--------------------------------------------------------------------------
    |
    | Card images are served from /{path}/{key}.png. Every URL is signed by
    | your app, so nobody can make it draw cards you didn't describe. No
    | `web` middleware: images need no session or cookies, which keeps them
    | cacheable by CDNs.
    |
    | Signatures cover the path and query only by default (`absolute` false),
    | so they stay valid behind proxies and across http/https or www.
    |
    */

    'route' => [
        'enabled' => true,
        'path' => env('SOCIAL_CARDS_PATH', 'social-cards'),
        'domain' => null,
        'middleware' => [],
    ],

    'signed_urls' => [
        'absolute' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Images
    |--------------------------------------------------------------------------
    |
    | Card images can be local files inside `roots` (after symlinks are
    | resolved), or URLs on your own app, which are read from public/.
    |
    | Other URLs are never fetched unless `remote.enabled` is on and the host
    | is in `remote.hosts` (exact, or "*.example.com"). Even then, hosts that
    | resolve to private or reserved addresses are refused, redirects aren't
    | followed, and downloads stop at `max_bytes`.
    |
    | `max_pixels` refuses images whose header claims more pixels, before
    | they're decoded. With GD, an image that would need more memory to
    | decode (about 5 bytes a pixel) than `memory_limit` leaves is refused
    | too, and the card is drawn without it.
    |
    */

    'images' => [
        'roots' => [
            public_path(),
            storage_path('app/public'),
        ],
        'remote' => [
            'enabled' => env('SOCIAL_CARDS_REMOTE_IMAGES', false),
            'hosts' => [],
            'timeout' => 5,
        ],
        'max_bytes' => 5 * 1024 * 1024,
        'max_pixels' => 25_000_000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Limits
    |--------------------------------------------------------------------------
    |
    | Longer text is cut at a word with an ellipsis before it reaches a card
    | (and the meta tags). `data` is the number of extra values a card can
    | carry for your own templates.
    |
    */

    'limits' => [
        'title' => 200,
        'description' => 300,
        'image' => 2048,
        'data' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | Pre-generation
    |--------------------------------------------------------------------------
    |
    | Models that implement HasSocialCard and use the GeneratesSocialCard
    | trait draw their card when saved, on this queue connection and queue
    | (null: your defaults), after the transaction commits.
    |
    */

    'pregenerate' => [
        'enabled' => env('SOCIAL_CARDS_PREGENERATE', true),
        'connection' => null,
        'queue' => null,
    ],

];
