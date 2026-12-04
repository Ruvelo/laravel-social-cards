<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Contracts\HasSocialCard;
use Ruvelo\SocialCards\Exceptions\InvalidCard;
use Ruvelo\SocialCards\SocialCards;

/**
 * `<x-social-cards::meta :title="$post->title" :description="$post->excerpt" />`
 *
 * The Open Graph and X (Twitter) card tags for the page's <head>, with
 * og:image pointing at the card. Or pass `:for="$post"` (a model with
 * toSocialCard()), or `:card="$card"`.
 */
class Meta extends Component
{
    public readonly Card $socialCard;

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $theme
     */
    public function __construct(
        ?string $title = null,
        ?string $description = null,
        ?string $image = null,
        ?string $template = null,
        array $data = [],
        array $theme = [],
        ?Card $card = null,
        ?HasSocialCard $for = null,
        private readonly ?string $url = null,
        private readonly string $type = 'website',
        private readonly ?string $siteName = null,
        private readonly ?string $alt = null,
    ) {
        $card ??= $for?->toSocialCard();

        if ($card === null) {
            if ($title === null || trim($title) === '') {
                throw new InvalidCard('<x-social-cards::meta> needs a title, a :card or a :for model.');
            }

            $card = Card::make($title, $description, $image, $template, $data, $theme);
        }

        $this->socialCard = $card;
    }

    public function render(): View
    {
        $card = $this->socialCard;
        $siteName = $this->siteName ?? config('social-cards.site_name');
        $twitter = config('social-cards.twitter.site');

        return $this->view('social-cards::components.meta', [
            'card' => $card,
            'image' => SocialCards::url($card),
            'ogType' => $this->type,
            'pageUrl' => $this->url ?? url()->current(),
            'ogSiteName' => is_string($siteName) && $siteName !== '' ? $siteName : null,
            'twitterSite' => is_string($twitter) && $twitter !== '' ? '@'.ltrim($twitter, '@') : null,
            'imageAlt' => $this->alt ?? $card->title,
        ]);
    }
}
