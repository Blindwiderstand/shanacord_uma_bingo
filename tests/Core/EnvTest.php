<?php

declare(strict_types=1);

namespace App\Tests\Core;

use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\HttpException;
use PHPUnit\Framework\TestCase;

final class EnvTest extends TestCase
{
    public function testParsesValuesLiterally(): void
    {
        $values = Env::parse(<<<'ENV'
            # comment
            APP_ENV=local
            DB_PASS="with spaces # not a comment"
            ADMIN_PASSWORD_HASH='$2y$12$abc/def'
            FORCE_HTTPS=1 # inline comment
            lowercase=ignored
            ENV);

        self::assertSame('local', $values['APP_ENV']);
        self::assertSame('with spaces # not a comment', $values['DB_PASS']);
        self::assertSame('$2y$12$abc/def', $values['ADMIN_PASSWORD_HASH']);
        self::assertSame('1', $values['FORCE_HTTPS']);
        self::assertArrayNotHasKey('lowercase', $values);
        self::assertTrue((new Env($values))->bool('FORCE_HTTPS'));
    }

    public function testRouterMatchesParameters(): void
    {
        $router = new Router();
        $router->get('/players/{username}', static fn (Request $request, string $username): Response => new Response($username));
        $router->post('/admin/days/{id}/objectives/{number}', static fn (Request $r, string $id, string $number): Response => new Response("{$id}:{$number}"));

        self::assertSame('uni', $router->dispatch(self::request('GET', '/players/uni'))->body);
        self::assertSame('3:17', $router->dispatch(self::request('POST', '/admin/days/3/objectives/17'))->body);

        try {
            $router->dispatch(self::request('GET', '/players/uni/extra'));
            self::fail('Expected a 404.');
        } catch (HttpException $exception) {
            self::assertSame(404, $exception->status);
        }

        try {
            $router->dispatch(self::request('POST', '/players/uni'));
            self::fail('Expected a 405.');
        } catch (HttpException $exception) {
            self::assertSame(405, $exception->status);
        }
    }

    private static function request(string $method, string $path): Request
    {
        return new Request($method, $path, [], [], [], [], []);
    }
}
