# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.0.1] - 2026-12-26

### Fixed

- Card keys included the font and logo files' modification times, so every fresh deploy (a new checkout, a container build) gave every card a new URL and drew it again. Keys now use the files' contents: a hash for your own fonts and logo (once per process), the size for the bundled Inter fonts, which only change with a release. **Every key changes once with this release**; cards are drawn again on first request, and `php artisan social-cards:clear` removes the old files.
- Building a card URL (every page with `<x-social-cards::meta>`) parsed both Inter fonts just to fingerprint them. Fonts are now parsed only when a card is drawn.
- With the GD driver, an image within `images.max_pixels` could still need more memory to decode (about 5 bytes a pixel: 25 million pixels is about 120 MB) than `memory_limit` allows, a fatal error. Such an image is now refused with a clear message before decoding, and the card is drawn without it (the reason is logged).
- A flaky test that tampered with a signature by appending `0`, which sometimes left it unchanged.

## [1.0.0] - 2026-12-04

First release.

### Added

- `<x-social-cards::meta>`: `og:type`, `og:title`, `og:description`, `og:url`, `og:site_name`, `og:image` with type, size and alt text, and `twitter:card` (`summary_large_image`), `twitter:site`, `twitter:title`, `twitter:description`, `twitter:image` and its alt. Takes a title and description, a `:card`, or a `:for` model; `image`, `template`, `:theme`, `:data`, `type`, `url`, `site-name` and `alt`.
- A signed route, `GET /social-cards/{key}.png`, that draws a 1200×630 PNG on first request, stores it on a disk (`public` by default) and serves the stored file afterwards, or redirects to it (`serve` = `redirect`). Concurrent first requests draw a card once.
- Drawing with GD (bundled with PHP) or Imagick; no headless browser.
- Three templates: `simple`, `image` (a photo under a dark overlay) and `split` (logo or photo beside the text). Colours, logo, site name, domain and fonts from the config; per-card colours.
- Text fitting: wrapping, shrinking to fit, breaking long words, and an ellipsis as a last resort. Font coverage read from each font's `cmap`: characters no font has (emoji, with the bundled font) are left out, and fallback fonts cover other scripts.
- Inter Regular and SemiBold bundled, with their SIL Open Font License.
- Cards stored under a hash of their text, image, template and version, theme, logo, fonts and driver: any change draws a new card at a new URL.
- Custom templates: the `Template` contract, a driver-independent `Canvas` (fill, rectangles, gradients, images, text layout), `SocialCards::template()` and `social-cards.templates`.
- Image loading that can't be turned against you: local files only inside `images.roots`; app URLs read from disk; remote hosts only when enabled and listed, never private or reserved addresses, pinned to the checked address, no redirects, size and time limits; other schemes refused; size and pixel limits checked before decoding.
- Input validation and length limits for titles, descriptions, image sources, template names, colours and data.
- The `HasSocialCard` contract and `GeneratesSocialCard` trait: cards drawn when models are saved, by a queued `GenerateSocialCard` job after commit; `socialCardUrl()`.
- `social-cards:clear` (with `--days`) and `social-cards:preview`.
- PHP API: `SocialCards::url()`, `generate()`, `render()`, `key()`, `path()`, `forget()`, `clear()`, `template()`, `templates()`, `image()`; the `Card` value object.
- `SocialCardGenerated` and `SocialCardsCleared` events; `InvalidCard`, `UnknownTemplate`, `ImageNotAllowed`, `InvalidImage` and `RenderingFailed` exceptions.
- Laravel Boost guidelines in `resources/boost/guidelines/core.blade.php`.

[Unreleased]: https://github.com/Ruvelo/laravel-social-cards/compare/v1.0.1...HEAD
[1.0.1]: https://github.com/Ruvelo/laravel-social-cards/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/Ruvelo/laravel-social-cards/releases/tag/v1.0.0
