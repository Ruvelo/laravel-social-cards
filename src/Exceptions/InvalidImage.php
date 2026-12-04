<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Exceptions;

/**
 * An image that can't be used: too big, not a PNG, JPEG, GIF or WebP, or unreadable.
 */
class InvalidImage extends SocialCardsException {}
