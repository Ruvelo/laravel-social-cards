# Contributing to Laravel Social Cards

Thanks for helping! Bug reports, docs fixes and features are all welcome.

## Before you start

- **Bugs:** [open an issue](https://github.com/Ruvelo/laravel-social-cards/issues/new/choose) with the steps to reproduce, or go straight to a pull request with a failing test.
- **Features:** open an issue first if it's more than a small change, so we can agree on the shape before you spend time on it. New built-in templates are welcome when they're as simple as the current ones.
- **Security issues:** don't open an issue. See [SECURITY.md](https://github.com/Ruvelo/.github/blob/main/SECURITY.md).

## Setup

You need PHP 8.3+ with GD (FreeType) and Composer; Imagick is optional, and its tests are skipped without it. No browser, no database server.

```bash
git clone https://github.com/<you>/laravel-social-cards && cd laravel-social-cards
composer install
composer check
```

`composer check` runs exactly what CI runs:

| Command | What it does |
|---|---|
| `composer test` | PHPUnit, through Orchestra Testbench |
| `composer lint` | Code style check (Laravel Pint) |
| `composer format` | Fix code style |
| `composer analyse` | Static analysis (PHPStan level 8 with Larastan) |
| `composer samples` | Draw the sample cards into `art/` |

## Making a change

1. Branch from `main`.
2. Write a test that fails without your change. Feature tests live in `tests/Feature`, unit tests in `tests/Unit`.
3. Keep the public API stable: `SocialCards`, `Card`, `Theme`, the `Template`, `Canvas` and `HasSocialCard` contracts, the `GeneratesSocialCard` trait, the component's attributes, events, exceptions, config keys and the route. If you must change one, say so in the PR.
4. If you change how a built-in template draws, bump its `version()`; if you change shared drawing code, bump `SocialCards::RENDER_VERSION`. Stored cards are then drawn again.
5. Run `composer format`, `composer check`, and `composer samples` for anything visual, and look at the cards in `art/`.
6. Add a line under **Unreleased** in [CHANGELOG.md](CHANGELOG.md).
7. Open the pull request, with before and after images for anything visual.

## Where things live

```
src/SocialCards.php              The public PHP API: URLs, keys, storing, templates
src/Card.php                     What goes on a card, validated
src/Theme.php                    Colours, logo, fonts from the config
src/Templates/                   simple, image and split, and BaseTemplate
src/Rendering/                   The Canvas drivers (GD, Imagick), text layout and the Renderer
src/Text/                        Fonts (coverage and metrics), font stacks, text styles
src/Images/                      The image loader and its address checks
src/Http/Controllers/            The signed image route
src/View/Components/Meta.php     <x-social-cards::meta>
demo/samples.php                 Draws the README's sample cards
```

## Style

- `declare(strict_types=1)` everywhere, typed properties and return types.
- No `@phpstan-ignore` or baseline entries: fix the cause.
- Comments explain *why*, not *what*.
- Nothing the package does at runtime may reach another server unless the app allowed that host.
- Cards follow the [Ruvelo house style](https://github.com/Ruvelo/.github/blob/main/BRAND.md) by default: calm, one accent, sentence case.

By contributing you agree that your work is released under the [MIT license](LICENSE) and that you'll follow the [code of conduct](https://github.com/Ruvelo/.github/blob/main/CODE_OF_CONDUCT.md).
