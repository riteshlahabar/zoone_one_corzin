<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * A subscription request or decision that cannot go ahead. The message is
 * written for the person on the screen and is shown to them as it is.
 */
final class SubscriptionBlockedException extends RuntimeException {}
