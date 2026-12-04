<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Ruvelo\SocialCards\Http\Controllers\CardImageController;

Route::group([
    'prefix' => trim((string) config('social-cards.route.path', 'social-cards'), '/'),
    'domain' => config('social-cards.route.domain'),
    'middleware' => (array) config('social-cards.route.middleware', []),
], function (): void {
    Route::get('{key}.png', CardImageController::class)
        ->where('key', '[a-f0-9]{40}')
        ->name('social-cards.show');
});
