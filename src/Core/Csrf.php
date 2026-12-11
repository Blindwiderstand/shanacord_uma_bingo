<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::KEY);
        if (!is_string($token) || strlen($token) !== 64) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::KEY, $token);
        }

        return $token;
    }

    public static function verify(Request $request): void
    {
        $sent = $request->input('_csrf');
        if ($sent === '') {
            $sent = $request->header('X-CSRF-Token');
        }
        $expected = Session::get(self::KEY);
        if (!is_string($expected) || $sent === '' || !hash_equals($expected, $sent)) {
            throw new HttpException(419);
        }
    }
}
