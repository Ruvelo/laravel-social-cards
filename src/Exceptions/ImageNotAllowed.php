<?php

declare(strict_types=1);

namespace Ruvelo\SocialCards\Exceptions;

/**
 * An image source the config doesn't allow: a remote host that isn't listed, a private address, or a file outside the allowed folders.
 */
class ImageNotAllowed extends SocialCardsException {}
