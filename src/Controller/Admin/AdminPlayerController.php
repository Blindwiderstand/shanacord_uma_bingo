<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Domain\Board;
use App\Domain\CardGenerator;
use App\Domain\PlayerInput;
use App\Repository\CardRepository;
use App\Repository\DeviceRepository;
use App\Repository\PlayerRepository;

/**
 * Admin tools for players and their cards.
 */
final class AdminPlayerController extends Controller
{
    public function __construct(
        private readonly View $view,
        private readonly PlayerRepository $players,
        private readonly CardRepository $cards,
        private readonly DeviceRepository $devices,
        private readonly CardGenerator $generator,
    ) {
    }

    public function index(Request $request): Response
    {
        return $this->view->page('admin/players', [
            'title' => 'Players – Admin',
            'players' => $this->players->all(),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $player = $this->findPlayer($id);
        $cards = array_map(static function (array $card): array {
            $card['score'] = Board::score($card['marked_positions']);

            return $card;
        }, $this->cards->forPlayer((int) $player['id']));

        return $this->view->page('admin/player', [
            'title' => $player['username'] . ' – Admin',
            'player' => $player,
            'cards' => $cards,
        ]);
    }

    public function resetPin(Request $request, string $id): Response
    {
        $player = $this->findPlayer($id);
        $back = '/admin/players/' . $player['id'];
        $pin = $request->input('pin');
        if (!PlayerInput::isValidPin($pin)) {
            return $this->redirectWith($back, 'error', 'The new PIN must be exactly 4 digits.');
        }
        $this->players->updatePinHash((int) $player['id'], password_hash($pin, PASSWORD_DEFAULT));
        // Devices signed in with the old PIN have to sign in again.
        $this->devices->deleteForPlayer((int) $player['id']);

        return $this->redirectWith($back, 'success', 'New PIN set. Tell the player their new PIN.');
    }

    public function updateDisplayName(Request $request, string $id): Response
    {
        $player = $this->findPlayer($id);
        $back = '/admin/players/' . $player['id'];
        $displayName = PlayerInput::normalizeDisplayName($request->input('display_name'));
        if (!PlayerInput::isValidDisplayName($displayName)) {
            return $this->redirectWith($back, 'error', 'The display name must be 1 to 36 characters.');
        }
        $this->players->updateDisplayName((int) $player['id'], $displayName);

        return $this->redirectWith($back, 'success', 'Display name saved.');
    }

    public function delete(Request $request, string $id): Response
    {
        $player = $this->findPlayer($id);
        $this->players->delete((int) $player['id']);

        return $this->redirectWith('/admin/players', 'success', sprintf('Player "%s" and all their cards were deleted.', $player['username']));
    }

    public function rerollCard(Request $request, string $publicId): Response
    {
        $card = $this->findCard($publicId);
        $this->cards->reroll((int) $card['id'], $this->generator->generate());

        return $this->redirectWith(
            '/admin/players/' . $card['player_id'],
            'success',
            sprintf('Rerolled the card for %s, Day %d. All marks were reset.', $card['meeting_name'], $card['day_number']),
        );
    }

    public function deleteCard(Request $request, string $publicId): Response
    {
        $card = $this->findCard($publicId);
        $this->cards->delete((int) $card['id']);

        return $this->redirectWith(
            '/admin/players/' . $card['player_id'],
            'success',
            sprintf('Deleted the card for %s, Day %d.', $card['meeting_name'], $card['day_number']),
        );
    }

    /** @return array<string, mixed> */
    private function findPlayer(string $id): array
    {
        $player = ctype_digit($id) ? $this->players->find((int) $id) : null;
        if ($player === null) {
            throw HttpException::notFound();
        }

        return $player;
    }

    /** @return array<string, mixed> */
    private function findCard(string $publicId): array
    {
        $card = preg_match('/^[a-f0-9]{16}$/D', $publicId) ? $this->cards->findByPublicId($publicId) : null;
        if ($card === null) {
            throw HttpException::notFound();
        }

        return $card;
    }
}
