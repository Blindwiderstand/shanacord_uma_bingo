<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/** A problem with what the user entered; the message is safe to show to them. */
final class ValidationException extends RuntimeException
{
}
