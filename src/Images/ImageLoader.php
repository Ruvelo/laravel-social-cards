<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Images;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use RuntimeException;
use Ruvelo\SocialCards\Exceptions\ImageNotAllowed;
use Ruvelo\SocialCards\Exceptions\InvalidImage;

/**
 * Turns a card's image source into checked image bytes, without letting it
 * reach anything it shouldn't.
 *
 * - Local files must sit inside `social-cards.images.roots` (public/ and
 *   storage/app/public by default), after symlinks are resolved.
 * - URLs on your own app (`asset()`, `Storage::url()`) are read from disk.
 * - Other URLs are refused unless `social-cards.images.remote.enabled` is on
 *   and the host is listed. Then the host must resolve to public addresses
 *   only, the connection is pinned to the address that was checked (no DNS
 *   rebinding), redirects aren't followed, and size and time are capped.
 */
class ImageLoader
{
    public function __construct(
        private readonly HostResolver $resolver,
        private readonly Http $http,
    ) {}

    /**
     * @param  bool  $trusted  for the configured logo: any local path is fine
     *
     * @throws ImageNotAllowed when the source isn't allowed
     * @throws InvalidImage when it's allowed but isn't a usable image
     */
    public function load(string $source, bool $trusted = false): Image
    {
        $image = $this->read(trim($source), $trusted);

        self::assertFitsInMemory($image, 'The image '.trim($source));

        return $image;
    }

    /**
     * GD decodes an image into PHP's memory, about 5 bytes a pixel: refuse
     * one that would go past `memory_limit` (a fatal error) so the card is
     * drawn without it instead. Imagick keeps pixels outside PHP's limit.
     *
     * @throws InvalidImage
     */
    public static function assertFitsInMemory(Image $image, string $source = 'The image'): void
    {
        if (strtolower((string) config('social-cards.driver', 'gd')) !== 'gd') {
            return;
        }

        $limit = self::bytes((string) ini_get('memory_limit'));

        if ($limit <= 0) {
            return;
        }

        $needed = $image->width * $image->height * 5;
        $free = $limit - memory_get_usage();

        if ($needed > $free) {
            throw new InvalidImage(sprintf(
                '%s is %d×%d: decoding it needs about %d MB, more than the %d MB PHP\'s memory_limit leaves. Use a smaller image, lower social-cards.images.max_pixels or raise memory_limit.',
                $source, $image->width, $image->height, (int) ceil($needed / 1048576), max(0, intdiv($free, 1048576)),
            ));
        }
    }

    /** A php.ini size ("128M", "1G", "-1") in bytes; 0 or less means no limit. */
    private static function bytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '-1') {
            return -1;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function read(string $source, bool $trusted): Image
    {

        if ($source === '' || str_contains($source, "\0")) {
            throw new ImageNotAllowed('The image source is empty.');
        }

        if (preg_match('#^https?://#i', $source)) {
            return $this->ownFile($source) ?? $this->remote($source);
        }

        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $source) && ! preg_match('#^[a-z]:[\\\\/]#i', $source)) {
            throw new ImageNotAllowed('Image sources are paths or http(s) URLs; "'.strtok($source, ':').':" isn\'t allowed.');
        }

        return $this->local($source, $trusted);
    }

    private function local(string $source, bool $trusted): Image
    {
        $relative = ltrim($source, '/\\');
        $candidates = $this->isAbsolute($source) ? [$source, public_path($relative)] : [public_path($relative)];

        // Storage::url() paths, even before `php artisan storage:link`.
        if (str_starts_with($relative, 'storage/')) {
            $candidates[] = storage_path('app/public/'.substr($relative, 8));
        }
        $path = null;

        foreach ($candidates as $candidate) {
            $real = realpath($candidate);

            if ($real !== false && is_file($real)) {
                $path = $real;

                break;
            }
        }

        if ($path === null) {
            throw new InvalidImage("The image {$source} doesn't exist.");
        }

        if (! $trusted && ! $this->insideRoots($path)) {
            throw new ImageNotAllowed("The image {$source} is outside the folders social-cards.images.roots allows.");
        }

        $size = filesize($path);

        if ($size === false || $size > $this->maxBytes()) {
            throw new InvalidImage("The image {$source} is larger than social-cards.images.max_bytes allows.");
        }

        return Image::fromBytes((string) file_get_contents($path), $this->maxBytes(), $this->maxPixels(), "The image {$source}");
    }

    /** A URL on this app whose file is in public/: read it from disk. */
    private function ownFile(string $url): ?Image
    {
        $parts = parse_url($url);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $requestHost = app()->bound('request') ? request()->getHost() : null;

        if (! is_array($parts) || ! isset($parts['host'], $parts['path']) || isset($parts['user'])) {
            return null;
        }

        $host = strtolower($parts['host']);

        if ($host !== strtolower((string) $appHost) && $host !== strtolower((string) $requestHost)) {
            return null;
        }

        $path = rawurldecode($parts['path']);
        $real = realpath(public_path(ltrim($path, '/')));

        if ($real === false || ! is_file($real) || ! $this->insideRoots($real)) {
            return null;
        }

        return $this->local($real, false);
    }

    private function remote(string $url): Image
    {
        if (! config('social-cards.images.remote.enabled', false)) {
            throw new ImageNotAllowed("Remote images are off, so {$url} isn't fetched. Turn on social-cards.images.remote.enabled and list the host in social-cards.images.remote.hosts.");
        }

        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            throw new ImageNotAllowed("{$url} isn't a URL the loader accepts.");
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower(trim($parts['host'], '[]'));
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        if (! in_array($port, [80, 443], true)) {
            throw new ImageNotAllowed("Images are only fetched on ports 80 and 443, not {$port}.");
        }

        if (! $this->hostAllowed($host)) {
            throw new ImageNotAllowed("{$host} isn't in social-cards.images.remote.hosts.");
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : $this->resolver->resolve($host);

        if ($addresses === []) {
            throw new InvalidImage("{$host} doesn't resolve.");
        }

        foreach ($addresses as $address) {
            if (! IpAddress::isPublic($address)) {
                throw new ImageNotAllowed("{$host} resolves to {$address}, a private or reserved address.");
            }
        }

        $max = $this->maxBytes();
        $pin = str_contains($addresses[0], ':') ? "[{$addresses[0]}]" : $addresses[0];

        try {
            $response = $this->http
                ->timeout((int) config('social-cards.images.remote.timeout', 5))
                ->connectTimeout(3)
                ->accept('image/png, image/jpeg, image/gif, image/webp')
                ->withOptions([
                    'allow_redirects' => false,
                    'curl' => [
                        CURLOPT_RESOLVE => ["{$host}:{$port}:{$pin}"],
                        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                    ],
                    'progress' => function (int|float $total, int|float $downloaded) use ($max): void {
                        if ($total > $max || $downloaded > $max) {
                            throw new RuntimeException('Too large.');
                        }
                    },
                ])
                ->get($url);
        } catch (ConnectionException|RuntimeException $e) {
            throw new InvalidImage("{$url} couldn't be fetched: ".$e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new InvalidImage("{$url} answered {$response->status()}".($response->redirect() ? ' (redirects are not followed)' : '').'.');
        }

        return Image::fromBytes($response->body(), $max, $this->maxPixels(), $url);
    }

    private function hostAllowed(string $host): bool
    {
        foreach ((array) config('social-cards.images.remote.hosts', []) as $allowed) {
            if (! is_string($allowed) || $allowed === '') {
                continue;
            }

            $allowed = strtolower(trim($allowed));

            if ($host === $allowed || (str_starts_with($allowed, '*.') && str_ends_with($host, substr($allowed, 1)))) {
                return true;
            }
        }

        return false;
    }

    private function insideRoots(string $path): bool
    {
        $roots = config('social-cards.images.roots');
        $roots = is_array($roots) ? $roots : [public_path(), storage_path('app/public')];

        foreach ($roots as $root) {
            $root = is_string($root) ? realpath($root) : false;

            if ($root !== false && str_starts_with($path, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR)) {
                return true;
            }
        }

        return false;
    }

    private function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || str_starts_with($path, '\\') || preg_match('#^[a-z]:[\\\\/]#i', $path) === 1;
    }

    private function maxBytes(): int
    {
        return max(1, (int) config('social-cards.images.max_bytes', 5 * 1024 * 1024));
    }

    private function maxPixels(): int
    {
        return max(1, (int) config('social-cards.images.max_pixels', 25_000_000));
    }
}
