<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message !== '' ? $message : self::defaultMessage($status), $status);
    }

    public static function notFound(): self
    {
        return new self(404);
    }

    public static function forbidden(string $message = ''): self
    {
        return new self(403, $message);
    }

    public static function badRequest(string $message = ''): self
    {
        return new self(400, $message);
    }

    private static function defaultMessage(int $status): string
    {
        return match ($status) {
            400 => 'Bad request.',
            403 => 'You are not allowed to do that.',
            404 => 'Page not found.',
            405 => 'Method not allowed.',
            429 => 'Too many attempts. Please wait a few minutes and try again.',
            419 => 'Your session expired. Please reload the page and try again.',
            default => 'Something went wrong.',
        };
    }
}
