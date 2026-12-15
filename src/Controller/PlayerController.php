<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Domain\Board;
use App\Domain\PlayerInput;
use App\Repository\CardRepository;
use App\Repository\PlayerRepository;
use App\Service\PlayerAuth;

final class PlayerController extends Controller
{
    public function __construct(
        private readonly View $view,
        private readonly PlayerRepository $players,
        private readonly CardRepository $cards,
        private readonly PlayerAuth $auth,
    ) {
    }

    public function show(Request $request, string $username): Response
    {
        $player = $this->findPlayer($username);
        if (!$this->auth->isPlayer((int) $player['id'])) {
            return $this->view->page('player_locked', [
                'title' => $player['display_name'],
                'player' => $player,
            ]);
        }

        $meetings = [];
        foreach ($this->cards->forPlayer((int) $player['id']) as $card) {
            $meetingId = (int) $card['meeting_id'];
            $meetings[$meetingId] ??= ['name' => $card['meeting_name'], 'slug' => $card['meeting_slug'], 'cards' => []];
            $card['score'] = Board::score($card['marked_positions']);
            $meetings[$meetingId]['cards'][] = $card;
        }

        return $this->view->page('player', [
            'title' => $player['display_name'],
            'player' => $player,
            'meetings' => $meetings,
            'old' => Session::takeOld(),
        ]);
    }

    public function login(Request $request, string $username): Response
    {
        $player = $this->findPlayer($username);
        if (!$this->auth->pinMatches($player, $request->input('pin'))) {
            return $this->redirectWith('/players/' . $username, 'error', 'That PIN is not correct.');
        }
        $this->auth->login($player);

        return $this->redirect('/players/' . $username);
    }

    public function updateDisplayName(Request $request, string $username): Response
    {
        $player = $this->findPlayer($username);
        if (!$this->auth->isPlayer((int) $player['id'])) {
            throw HttpException::forbidden();
        }
        $displayName = PlayerInput::normalizeDisplayName($request->input('display_name'));
        if (!PlayerInput::isValidDisplayName($displayName)) {
            Session::flashOld(['display_name' => $request->input('display_name')]);

            return $this->redirectWith('/players/' . $username, 'error', 'The display name must be 1 to 36 characters.');
        }
        $this->players->updateDisplayName((int) $player['id'], $displayName);

        return $this->redirectWith('/players/' . $username, 'success', 'Display name saved.');
    }

    public function changePin(Request $request, string $username): Response
    {
        $player = $this->findPlayer($username);
        if (!$this->auth->isPlayer((int) $player['id'])) {
            throw HttpException::forbidden();
        }
        $back = '/players/' . $username;
        $newPin = $request->input('new_pin');
        if (!PlayerInput::isValidPin($newPin)) {
            return $this->redirectWith($back, 'error', 'The new PIN must be exactly 4 digits.');
        }
        if ($newPin !== $request->input('new_pin_confirm')) {
            return $this->redirectWith($back, 'error', 'The two new PINs don\'t match.');
        }
        // Checked last, so typos in the new PIN don't count as wrong attempts.
        if (!$this->auth->pinMatches($player, $request->input('current_pin'))) {
            return $this->redirectWith($back, 'error', 'Your current PIN is not correct.');
        }
        $this->players->updatePinHash((int) $player['id'], password_hash($newPin, PASSWORD_DEFAULT));
        $this->auth->signOutOtherDevices($player);

        return $this->redirectWith(
            '/players/' . $username,
            'success',
            'PIN changed. Other devices signed in as you have to enter the new PIN.',
        );
    }

    /** @return array<string, mixed> */
    private function findPlayer(string $username): array
    {
        $player = PlayerInput::isValidUsername($username) ? $this->players->findByUsername($username) : null;
        if ($player === null) {
            throw HttpException::notFound();
        }

        return $player;
    }
}
