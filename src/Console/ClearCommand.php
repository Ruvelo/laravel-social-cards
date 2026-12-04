<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Console;

use Illuminate\Console\Command;
use Ruvelo\SocialCards\SocialCards;

class ClearCommand extends Command
{
    protected $signature = 'social-cards:clear
        {--days= : Only delete cards not drawn in this many days}';

    protected $description = 'Delete stored social card images; they are drawn again on their next request';

    public function handle(): int
    {
        $days = $this->option('days');

        if ($days !== null && (! is_numeric($days) || (int) $days < 0)) {
            $this->components->error('--days takes a number of days, such as --days=30.');

            return self::FAILURE;
        }

        $count = SocialCards::clear($days === null ? null : (int) $days);

        $this->components->info($count === 1 ? 'Deleted 1 social card.' : "Deleted {$count} social cards.");

        return self::SUCCESS;
    }
}
