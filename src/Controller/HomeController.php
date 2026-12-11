<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Domain\CardGenerator;
use App\Domain\PlayerInput;
use App\Repository\CardRepository;
use App\Repository\PlayerRepository;
use App\Service\CurrentRound;
use App\Service\PlayerAuth;
use PDOException;

final class HomeController extends Controller
{
    public function __construct(
        private readonly View $view,
        private readonly CurrentRound $round,
        private readonly PlayerRepository $players,
        private readonly CardRepository $cards,
        private readonly PlayerAuth $auth,
        private readonly CardGenerator $generator,
    ) {
    }

    public function index(Request $request): Response
    {
        $round = $this->round->get();
        $player = $this->auth->current();

        // For a signed-in player: each playable day with their card for it (or null).
        $dayCards = [];
        if ($player !== null) {
            foreach ($round['playableDays'] as $day) {
                $dayCards[] = [
                    'day' => $day,
                    'card' => $this->cards->findForPlayerAndDay((int) $player['id'], (int) $day['id']),
                ];
            }
        }

        return $this->view->page('home', [
            'title' => null,
            'round' => $round,
            'player' => $player,
            'dayCards' => $dayCards,
            'old' => Session::takeOld(),
        ]);
    }

    /** Step 1: the player types a username. */
    public function start(Request $request): Response
    {
        $username = PlayerInput::normalizeUsername($request->input('username'));
        if (!PlayerInput::isValidUsername($username)) {
            Session::flashOld(['username' => $request->input('username')]);

            return $this->redirectWith('/', 'error', 'Usernames may only contain lowercase letters (a–z) and numbers, up to 36 characters.');
        }

        return $this->redirect('/play/' . $username);
    }

    /** Step 2: enter the PIN (known player) or choose one (new player). */
    public function showPlay(Request $request, string $username): Response
    {
        if (!PlayerInput::isValidUsername($username)) {
            throw HttpException::notFound();
        }
        $round = $this->round->get();
        if ($round['playableDays'] === []) {
            return $this->redirectWith('/', 'info', 'There is no round to play right now.');
        }

        $player = $this->players->findByUsername($username);
        if ($player !== null && $this->auth->isPlayer((int) $player['id'])) {
            // Signed in already: the start page lists all their days.
            return $this->redirect('/');
        }

        return $this->view->page('play', [
            'title' => 'Play',
            'username' => $username,
            'player' => $player,
            'meeting' => $round['meeting'],
            'days' => $round['playableDays'],
            'old' => Session::takeOld(),
        ]);
    }

    /** Sign in or register, then open the player's card for the chosen day (generating it if needed). */
    public function play(Request $request, string $username): Response
    {
        if (!PlayerInput::isValidUsername($username)) {
            throw HttpException::notFound();
        }
        $back = '/play/' . $username;
        $playableDays = $this->round->get()['playableDays'];
        if ($playableDays === []) {
            return $this->redirectWith('/', 'info', 'There is no round to play right now.');
        }
        // Without a choice, take the newest day.
        $dayInput = $request->input('day');
        $day = $dayInput === '' ? $playableDays[0] : $this->round->playableDay((int) $dayInput);
        if ($day === null) {
            return $this->redirectWith('/', 'error', 'Cards for that day can no longer be created.');
        }

        $player = $this->players->findByUsername($username);
        if ($player === null) {
            $player = $this->register($request, $username);
            if ($player === null) {
                return $this->redirect($back);
            }
        } elseif (!$this->auth->isPlayer((int) $player['id'])) {
            if (!$this->auth->pinMatches($player, $request->input('pin'))) {
                Session::flashOld(['day' => $dayInput]);

                return $this->redirectWith($back, 'error', 'That PIN is not correct.');
            }
            $this->auth->login($player);
        }

        $playerId = (int) $player['id'];
        $card = $this->cards->findForPlayerAndDay($playerId, (int) $day['id']);
        if ($card !== null) {
            return $this->redirect('/c/' . $card['public_id']);
        }

        try {
            $publicId = $this->cards->create($playerId, (int) $day['id'], $this->generator->generate());
        } catch (PDOException $exception) {
            // A second click at the same moment may have created the card already.
            $card = $this->cards->findForPlayerAndDay($playerId, (int) $day['id']);
            if ($card === null) {
                throw $exception;
            }
            $publicId = (string) $card['public_id'];
        }
        Session::flash('success', sprintf('Your card for Day %d is ready. Good luck!', (int) $day['day_number']));

        return $this->redirect('/c/' . $publicId);
    }

    /**
     * Light/dark mode without JavaScript. (With JavaScript, app.js switches instantly and sets the same cookie.)
     * The cookie is readable by JavaScript on purpose: it only holds a display preference.
     */
    public function setTheme(Request $request): Response
    {
        $theme = $request->input('theme') === 'light' ? 'light' : 'dark';
        setcookie('theme', $theme, [
            'expires' => time() + 60 * 60 * 24 * 365,
            'path' => '/',
            'secure' => $request->isHttps(),
            'httponly' => false,
            'samesite' => 'Lax',
        ]);

        return $this->redirect(self::safePath($request->input('return')));
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout();

        return $this->redirectWith('/', 'info', 'You are signed out on this device.');
    }

    /** @return array<string, mixed>|null The new player, or null after flashing an error. */
    private function register(Request $request, string $username): ?array
    {
        $displayName = PlayerInput::normalizeDisplayName($request->input('display_name'));
        if ($displayName === '') {
            $displayName = $username;
        }
        $pin = $request->input('pin');
        $old = ['display_name' => $request->input('display_name'), 'day' => $request->input('day')];

        $error = match (true) {
            !PlayerInput::isValidDisplayName($displayName) => 'The display name can be at most 36 characters.',
            !PlayerInput::isValidPin($pin) => 'The PIN must be exactly 4 digits.',
            $pin !== $request->input('pin_confirm') => 'The two PINs do not match.',
            default => null,
        };
        if ($error !== null) {
            Session::flashOld($old);
            Session::flash('error', $error);

            return null;
        }

        try {
            $id = $this->players->create($username, $displayName, password_hash($pin, PASSWORD_DEFAULT));
        } catch (PDOException) {
            Session::flash('error', 'That username was just taken. Please enter your PIN, or choose another name.');

            return null;
        }
        $player = $this->players->find($id);
        if ($player === null) {
            return null;
        }
        $this->auth->login($player);

        return $player;
    }
}
