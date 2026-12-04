<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Ruvelo\SocialCards\Console\ClearCommand;
use Ruvelo\SocialCards\Console\PreviewCommand;
use Ruvelo\SocialCards\Images\HostResolver;
use Ruvelo\SocialCards\Images\ImageLoader;
use Ruvelo\SocialCards\Rendering\Renderer;

class SocialCardsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/social-cards.php', 'social-cards');

        $this->app->singletonIf(HostResolver::class);
        $this->app->bindIf(ImageLoader::class);
        $this->app->bindIf(Renderer::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'social-cards');
        Blade::componentNamespace('Ruvelo\\SocialCards\\View\\Components', 'social-cards');

        if (config('social-cards.route.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([ClearCommand::class, PreviewCommand::class]);

            $this->publishes([
                __DIR__.'/../config/social-cards.php' => config_path('social-cards.php'),
            ], 'social-cards-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/social-cards'),
            ], 'social-cards-views');
        }
    }
}
