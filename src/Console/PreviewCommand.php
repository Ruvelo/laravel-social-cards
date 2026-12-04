<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Console;

use Illuminate\Console\Command;
use Ruvelo\SocialCards\Card;
use Ruvelo\SocialCards\Exceptions\SocialCardsException;
use Ruvelo\SocialCards\SocialCards;

class PreviewCommand extends Command
{
    protected $signature = 'social-cards:preview
        {title : The card title}
        {--description= : The description}
        {--image= : An image path or allowed URL}
        {--template= : A template name; defaults to social-cards.template}
        {--output=social-card.png : Where to write the PNG}';

    protected $description = 'Draw a social card to a PNG file, to try templates and colours without a browser';

    public function handle(): int
    {
        $string = fn (string $option): ?string => is_string($this->option($option)) ? $this->option($option) : null;

        try {
            $title = $this->argument('title');
            $card = Card::make(is_string($title) ? $title : '', $string('description'), $string('image'), $string('template'));
            $png = SocialCards::render($card);
        } catch (SocialCardsException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $output = $string('output') ?? 'social-card.png';

        if (file_put_contents($output, $png) === false) {
            $this->components->error("Couldn't write {$output}.");

            return self::FAILURE;
        }

        $this->components->info("Wrote {$output} (1200×630, ".round(strlen($png) / 1024).' KB).');

        return self::SUCCESS;
    }
}
