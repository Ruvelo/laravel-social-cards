<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Http\Controllers;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Ruvelo\SocialCards\Exceptions\InvalidCard;
use Ruvelo\SocialCards\Exceptions\UnknownTemplate;
use Ruvelo\SocialCards\SocialCards;
use Symfony\Component\HttpFoundation\Response;

/**
 * GET /social-cards/{key}.png?card=…&signature=…
 *
 * The first request draws the card and stores it on the disk; later ones
 * serve the stored file, or redirect to it when `serve` is `redirect`.
 */
class CardImageController
{
    public function __invoke(Request $request, string $key): Response
    {
        $absolute = (bool) config('social-cards.signed_urls.absolute', false);

        if (! $request->hasValidSignature($absolute)) {
            abort(403, 'This social card link is not signed by this app.');
        }

        $encoded = $request->query('card');

        if (! is_string($encoded) || strlen($encoded) > 16384) {
            abort(404);
        }

        try {
            $card = SocialCards::decode($encoded);
            $path = SocialCards::generate($card);
        } catch (InvalidCard|UnknownTemplate) {
            // Signed, but no longer valid: a template removed, or limits
            // tightened since the link was made.
            abort(404);
        }

        $disk = SocialCards::disk();

        if (config('social-cards.serve') === 'redirect' && $disk instanceof FilesystemAdapter) {
            return new RedirectResponse($disk->url($path), 302, ['Cache-Control' => 'public, max-age=3600']);
        }

        return $this->file($disk, $path);
    }

    private function file(Filesystem $disk, string $path): Response
    {
        $maxAge = max(0, (int) config('social-cards.cache_seconds', 604800));

        return response((string) $disk->get($path), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => "public, max-age={$maxAge}",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
