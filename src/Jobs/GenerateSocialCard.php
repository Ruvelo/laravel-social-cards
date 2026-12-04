<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Exceptions\SocialCardsException;
use Ruvelo\SocialCards\SocialCards;

/**
 * Draws and stores one card, unless it's stored already.
 */
class GenerateSocialCard implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 2;

    public function __construct(public readonly Card $card) {}

    public function handle(): void
    {
        try {
            SocialCards::generate($this->card);
        } catch (SocialCardsException $e) {
            // Retrying won't help, and with the sync queue an exception here
            // would fail the model's save. The card is drawn on its first
            // request instead, where the error shows.
            logger()->warning('Social cards: "'.$this->card->title.'" was not pre-generated. '.$e->getMessage());
        }
    }
}
