<?php

declare(strict_types=1);

use App\Core\Csrf;

if (!function_exists('e')) {
    /** Escape a value for HTML output. */
    function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('asset')) {
    /** URL of a file in public/, with its modification time appended so browsers reload changed files. */
    function asset(string $path): string
    {
        $path = '/' . ltrim($path, '/');
        $file = dirname(__DIR__) . '/public' . $path;
        $version = is_file($file) ? (string) filemtime($file) : '0';

        return $path . '?v=' . $version;
    }
}

if (!function_exists('format_average')) {
    function format_average(?float $value): string
    {
        return $value === null ? '–' : number_format($value, 2);
    }
}
