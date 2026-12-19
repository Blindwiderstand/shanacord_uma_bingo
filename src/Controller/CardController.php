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
use App\Repository\ObjectiveRepository;
use App\Repository\PlayerRepository;
use App\Service\ImageStore;
use App\Service\PlayerAuth;

final class CardController extends Controller
{
    private const FIRST_BINGO_NOTICE = 'You have completed your first bingo. Please remember to fill out what race '
        . 'you got your first bingo in. You can do this in the dropdown above your card.';

    public function __construct(
        private readonly View $view,
        private readonly CardRepository $cards,
        private readonly ObjectiveRepository $objectives,
        private readonly PlayerRepository $players,
        private readonly PlayerAuth $auth,
    ) {
    }

    public function show(Request $request, string $publicId): Response
    {
        $card = $this->findCard($publicId);
        $cells = $this->cards->cells((int) $card['id']);
        $objectives = $this->objectives->forDay((int) $card['day_id']);
        $marked = self::markedPositions($cells);
        $linePositions = self::linePositions($marked);

        $grid = [];
        for ($position = 0; $position < Board::SIZE * Board::SIZE; $position++) {
            if ($position === Board::FREE_POSITION) {
                $grid[] = [
                    'position' => $position,
                    'free' => true,
                    'imageUrl' => ImageStore::url($card['free_image_file']),
                    'inLine' => isset($linePositions[$position]),
                ];
                continue;
            }
            $cell = $cells[$position] ?? null;
            $objective = $cell === null ? null : ($objectives[$cell['objective_number']] ?? null);
            $grid[] = [
                'position' => $position,
                'free' => false,
                'number' => $cell['objective_number'] ?? 0,
                'name' => (string) ($objective['name'] ?? ''),
                'imageUrl' => ImageStore::url($objective['image_file'] ?? null),
                'marked' => $cell['marked'] ?? false,
                'inLine' => isset($linePositions[$position]),
            ];
        }

        $isOwner = $this->auth->isPlayer((int) $card['player_id']);
        $locked = (bool) $card['is_locked'];
        $scheme = $request->isHttps() ? 'https' : 'http';

        return $this->view->page('card', [
            'title' => sprintf('%s – Day %d – %s', $card['meeting_name'], $card['day_number'], $card['display_name']),
            'card' => $card,
            'grid' => $grid,
            'score' => Board::score($marked),
            'isOwner' => $isOwner,
            'locked' => $locked,
            'canEdit' => $isOwner && !$locked,
            'shareUrl' => $scheme . '://' . $request->host() . '/c/' . $card['public_id'],
        ]);
    }

    public function mark(Request $request, string $publicId): Response
    {
        $card = $this->findEditableCard($publicId);
        $position = filter_var($request->input('position'), FILTER_VALIDATE_INT);
        if ($position === false || !Board::isObjectivePosition($position)) {
            throw HttpException::badRequest('Unknown square.');
        }

        $cells = $this->cards->cells((int) $card['id']);
        $markedBefore = self::markedPositions($cells);
        // "marked" says the wanted state, so repeated requests don't flip it back and forth.
        $wanted = $request->has('marked')
            ? $request->input('marked') === '1'
            : !($cells[$position]['marked'] ?? false);
        $this->cards->setMarked((int) $card['id'], $position, $wanted);
        $cells[$position]['marked'] = $wanted;

        $marked = self::markedPositions($cells);
        $notice = $card['first_bingo_race'] === null && Board::isFirstBingo($markedBefore, $marked)
            ? self::FIRST_BINGO_NOTICE
            : null;

        if (!$request->wantsJson()) {
            return $notice === null
                ? $this->redirect('/c/' . $publicId)
                : $this->redirectWith('/c/' . $publicId, 'info', $notice);
        }

        return Response::json([
            'marked' => $wanted,
            'score' => Board::score($marked)->toArray(),
            'linePositions' => array_keys(self::linePositions($marked)),
            'notice' => $notice,
        ]);
    }

    public function race(Request $request, string $publicId): Response
    {
        $card = $this->findEditableCard($publicId);
        $input = $request->input('race');
        $race = null;
        if ($input !== '') {
            $race = filter_var($input, FILTER_VALIDATE_INT);
            if ($race === false || !PlayerInput::isValidRace($race)) {
                throw HttpException::badRequest('The race must be between 1 and ' . Board::RACES_PER_DAY . '.');
            }
        }
        $this->cards->setFirstBingoRace((int) $card['id'], $race);

        if ($request->wantsJson()) {
            return Response::json(['race' => $race]);
        }

        return $this->redirectWith('/c/' . $publicId, 'success', 'First bingo race saved.');
    }

    /** "This is my card": sign in with the card owner's PIN. */
    public function login(Request $request, string $publicId): Response
    {
        $card = $this->findCard($publicId);
        $player = $this->players->find((int) $card['player_id']);
        if ($player === null || !$this->auth->pinMatches($player, $request->input('pin'))) {
            return $this->redirectWith('/c/' . $publicId, 'error', 'That PIN is not correct.');
        }
        $this->auth->login($player);

        return $this->redirectWith('/c/' . $publicId, 'success', 'You are signed in on this device.');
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

    /** @return array<string, mixed> */
    private function findEditableCard(string $publicId): array
    {
        $card = $this->findCard($publicId);
        if (!$this->auth->isPlayer((int) $card['player_id'])) {
            throw HttpException::forbidden('Only the owner of this card can change it. Enter your PIN first.');
        }
        if ((bool) $card['is_locked']) {
            throw HttpException::forbidden('This Champions Meeting is locked, so its cards can no longer be changed.');
        }

        return $card;
    }

    /**
     * @param array<int, array{objective_number: int, marked: bool}> $cells
     * @return list<int>
     */
    private static function markedPositions(array $cells): array
    {
        return array_keys(array_filter($cells, static fn (array $cell): bool => $cell['marked']));
    }

    /**
     * @param list<int> $marked
     * @return array<int, true> Positions that are part of a completed line.
     */
    private static function linePositions(array $marked): array
    {
        $positions = [];
        foreach (Board::completedLines($marked) as $line) {
            foreach ($line as $position) {
                $positions[$position] = true;
            }
        }

        return $positions;
    }
}
