<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Concerns\GeneratesSocialCard;
use Ruvelo\SocialCards\Contracts\HasSocialCard;

/**
 * @property string $title
 * @property string|null $excerpt
 */
class Post extends Model implements HasSocialCard
{
    use GeneratesSocialCard;

    protected $guarded = [];

    public function toSocialCard(): Card
    {
        return Card::make($this->title, $this->excerpt);
    }
}
