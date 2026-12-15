<?php

declare(strict_types=1);

namespace App;

use App\Controller\Admin\AdminController;
use App\Controller\Admin\AdminPlayerController;
use App\Controller\CardController;
use App\Controller\HomeController;
use App\Controller\LeaderboardController;
use App\Controller\PlayerController;
use App\Controller\StatisticsController;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Domain\CardGenerator;
use App\Repository\CardRepository;
use App\Repository\DayRepository;
use App\Repository\DeviceRepository;
use App\Repository\LoginAttemptRepository;
use App\Repository\MeetingRepository;
use App\Repository\ObjectiveRepository;
use App\Repository\PlayerRepository;
use App\Service\AdminAuth;
use App\Service\CurrentRound;
use App\Service\ImageStore;
use App\Service\LoginThrottle;
use App\Service\PlayerAuth;
use Closure;
use Throwable;

/**
 * Sets up the application for one request and turns it into a response.
 */
final class App
{
    private readonly View $view;
    private readonly bool $debug;

    public function __construct(private readonly string $rootDir, private readonly Env $env)
    {
        $this->view = new View($rootDir . '/templates');
        $this->debug = $env->get('APP_ENV', 'production') === 'local';
    }

    public function handle(Request $request): Response
    {
        $secure = $request->isHttps();
        if (!$secure && $this->env->bool('FORCE_HTTPS')) {
            return Response::redirect('https://' . $request->host() . $request->uri(), 301);
        }

        try {
            Session::start($secure);
            $pdo = Database::connect($this->env);

            $meetings = new MeetingRepository($pdo);
            $days = new DayRepository($pdo);
            $objectives = new ObjectiveRepository($pdo);
            $players = new PlayerRepository($pdo);
            $devices = new DeviceRepository($pdo);
            $cards = new CardRepository($pdo);
            $throttle = new LoginThrottle(new LoginAttemptRepository($pdo), $request->clientIp());
            $playerAuth = new PlayerAuth($devices, $players, $request, $secure, $throttle);
            $adminAuth = new AdminAuth($this->env->get('ADMIN_PASSWORD_HASH', '') ?? '', $throttle);
            $images = new ImageStore($this->rootDir . '/public/uploads/objectives');
            $generator = new CardGenerator();

            $this->view->share('currentPlayer', $playerAuth->current());
            $this->view->share('isAdmin', $adminAuth->isAdmin());
            $this->view->share('currentPath', $request->path);
            $this->view->share('currentUri', $request->uri());
            $this->view->share('theme', $request->cookie('theme') === 'light' ? 'light' : 'dark');

            if ($request->method === 'POST') {
                Csrf::verify($request);
            }

            $router = $this->routes(
                new HomeController($this->view, new CurrentRound($meetings, $days), $players, $cards, $playerAuth, $generator),
                new CardController($this->view, $cards, $objectives, $players, $playerAuth),
                new PlayerController($this->view, $players, $cards, $playerAuth),
                new LeaderboardController($this->view, $meetings, $days, $cards),
                new StatisticsController($this->view, $meetings, $days, $objectives, $cards),
                new AdminController($this->view, $adminAuth, $meetings, $days, $objectives, $images),
                new AdminPlayerController($this->view, $players, $cards, $devices, $generator),
                $adminAuth,
            );

            $response = $router->dispatch($request);
        } catch (HttpException $exception) {
            $response = $this->error($request, $exception->status, $exception->getMessage());
        } catch (Throwable $exception) {
            $this->log($exception);
            $message = $this->debug
                ? get_class($exception) . ': ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine()
                : 'Something went wrong on our side. Please try again in a moment.';
            $response = $this->error($request, 500, $message);
        }

        return $this->withSecurityHeaders($response);
    }

    private function routes(
        HomeController $home,
        CardController $card,
        PlayerController $player,
        LeaderboardController $leaderboard,
        StatisticsController $statistics,
        AdminController $admin,
        AdminPlayerController $adminPlayers,
        AdminAuth $adminAuth,
    ): Router {
        $router = new Router();

        $router->get('/', $home->index(...));
        $router->post('/play', $home->start(...));
        $router->get('/play/{username}', $home->showPlay(...));
        $router->post('/play/{username}', $home->play(...));
        $router->post('/logout', $home->logout(...));
        $router->post('/theme', $home->setTheme(...));

        $router->get('/c/{publicId}', $card->show(...));
        $router->post('/c/{publicId}/mark', $card->mark(...));
        $router->post('/c/{publicId}/race', $card->race(...));
        $router->post('/c/{publicId}/login', $card->login(...));

        $router->get('/players/{username}', $player->show(...));
        $router->post('/players/{username}/login', $player->login(...));
        $router->post('/players/{username}/display-name', $player->updateDisplayName(...));
        $router->post('/players/{username}/pin', $player->changePin(...));

        $router->get('/leaderboard', $leaderboard->index(...));
        $router->get('/leaderboard/all', $leaderboard->overall(...));
        $router->get('/leaderboard/{slug}', $leaderboard->meeting(...));
        $router->get('/stats', $statistics->index(...));
        $router->get('/stats/{slug}', $statistics->meeting(...));

        $router->get('/admin/login', $admin->loginForm(...));
        $router->post('/admin/login', $admin->login(...));

        // Everything else under /admin needs the admin to be signed in.
        $guard = static fn (Closure $handler): Closure => static function (Request $request, string ...$args) use ($handler, $adminAuth): Response {
            if (!$adminAuth->isAdmin()) {
                return Response::redirect('/admin/login');
            }

            return $handler($request, ...$args);
        };

        $router->post('/admin/logout', $guard($admin->logout(...)));
        $router->get('/admin', $guard($admin->dashboard(...)));
        $router->post('/admin/meetings', $guard($admin->createMeeting(...)));
        $router->get('/admin/meetings/{id}', $guard($admin->meeting(...)));
        $router->post('/admin/meetings/{id}', $guard($admin->updateMeeting(...)));
        $router->post('/admin/meetings/{id}/lock', $guard($admin->lockMeeting(...)));
        $router->post('/admin/meetings/{id}/delete', $guard($admin->deleteMeeting(...)));
        $router->post('/admin/meetings/{id}/days', $guard($admin->createDay(...)));
        $router->get('/admin/days/{id}', $guard($admin->day(...)));
        $router->post('/admin/days/{id}/objectives/{number}', $guard($admin->updateObjective(...)));
        $router->post('/admin/days/{id}/copy-previous', $guard($admin->copyPrevious(...)));
        $router->post('/admin/days/{id}/free-image', $guard($admin->updateFreeImage(...)));
        $router->post('/admin/days/{id}/cards-closed', $guard($admin->setCardsClosed(...)));

        $router->get('/admin/players', $guard($adminPlayers->index(...)));
        $router->get('/admin/players/{id}', $guard($adminPlayers->show(...)));
        $router->post('/admin/players/{id}/pin', $guard($adminPlayers->resetPin(...)));
        $router->post('/admin/players/{id}/display-name', $guard($adminPlayers->updateDisplayName(...)));
        $router->post('/admin/players/{id}/delete', $guard($adminPlayers->delete(...)));
        $router->post('/admin/cards/{publicId}/reroll', $guard($adminPlayers->rerollCard(...)));
        $router->post('/admin/cards/{publicId}/delete', $guard($adminPlayers->deleteCard(...)));

        return $router;
    }

    private function error(Request $request, int $status, string $message): Response
    {
        if ($request->wantsJson()) {
            return Response::json(['error' => $message], $status);
        }
        try {
            return $this->view->page('error', ['title' => 'Error', 'status' => $status, 'message' => $message], $status);
        } catch (Throwable) {
            return Response::html('<h1>Error</h1><p>' . e($message) . '</p>', $status);
        }
    }

    private function withSecurityHeaders(Response $response): Response
    {
        return new Response($response->body, $response->status, $response->headers + [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data: blob:; style-src 'self'; "
                . "script-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'",
            'Cache-Control' => 'no-store',
        ]);
    }

    private function log(Throwable $exception): void
    {
        $dir = $this->rootDir . '/var/log';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $line = sprintf("[%s] %s\n", gmdate('Y-m-d H:i:s'), (string) $exception);
        @file_put_contents($dir . '/app.log', $line, FILE_APPEND | LOCK_EX);
    }
}
