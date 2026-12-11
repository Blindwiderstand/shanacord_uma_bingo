<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Response;
use App\Core\Session;

abstract class Controller
{
    protected function redirect(string $path): Response
    {
        return Response::redirect($path);
    }

    protected function redirectWith(string $path, string $type, string $message): Response
    {
        Session::flash($type, $message);

        return Response::redirect($path);
    }

    /** Only allow redirects to paths on this site. */
    protected static function safePath(string $path, string $fallback = '/'): string
    {
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, '\\')) {
            return $fallback;
        }

        return $path;
    }
}
