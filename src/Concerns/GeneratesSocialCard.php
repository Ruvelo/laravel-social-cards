<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Concerns;

use Illuminate\Database\Eloquent\Model;
use LogicException;
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Contracts\HasSocialCard;
use Ruvelo\SocialCards\Exceptions\SocialCardsException;
use Ruvelo\SocialCards\Jobs\GenerateSocialCard;
use Ruvelo\SocialCards\SocialCards;

/**
 * Draw a model's card when it's saved, so the first visitor (or crawler)
 * gets a stored file. Use it on a model that implements HasSocialCard:
 *
 *     class Post extends Model implements HasSocialCard
 *     {
 *         use GeneratesSocialCard;
 *
 *         public function toSocialCard(): Card
 *         {
 *             return Card::make($this->title, $this->excerpt);
 *         }
 *     }
 *
 * The job runs on the queue in `social-cards.pregenerate.queue` (or
 * straight away with the sync driver), after the transaction commits.
 */
trait GeneratesSocialCard
{
    public static function bootGeneratesSocialCard(): void
    {
        static::saved(function (Model $model): void {
            if (! config('social-cards.pregenerate.enabled', true) || ! $model instanceof HasSocialCard) {
                return;
            }

            // A card that can't be described (an empty title, say) must
            // never stop the model from saving: the route will say why.
            try {
                $job = new GenerateSocialCard($model->toSocialCard());
            } catch (SocialCardsException $e) {
                logger()->warning('Social cards: no card for '.$model::class.' '.$model->getKey().'. '.$e->getMessage());

                return;
            }

            $connection = config('social-cards.pregenerate.connection');
            $queue = config('social-cards.pregenerate.queue');

            dispatch($job->afterCommit()
                ->onConnection(is_string($connection) && $connection !== '' ? $connection : null)
                ->onQueue(is_string($queue) && $queue !== '' ? $queue : null));
        });
    }

    /** The card's image URL, for APIs and front ends that build their own tags. */
    public function socialCardUrl(): string
    {
        return SocialCards::url($this->socialCard());
    }

    private function socialCard(): Card
    {
        if (! $this instanceof HasSocialCard) {
            throw new LogicException(static::class.' uses GeneratesSocialCard, so it must implement '.HasSocialCard::class.'.');
        }

        return $this->toSocialCard();
    }
}
