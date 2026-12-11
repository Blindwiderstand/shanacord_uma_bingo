<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Domain\Leaderboard;
use App\Repository\CardRepository;
use App\Repository\DayRepository;
use App\Repository\MeetingRepository;

final class LeaderboardController extends Controller
{
    public function __construct(
        private readonly View $view,
        private readonly MeetingRepository $meetings,
        private readonly DayRepository $days,
        private readonly CardRepository $cards,
    ) {
    }

    /** Opens the newest meeting's leaderboard; the all-meetings view lives at /leaderboard/all. */
    public function index(Request $request): Response
    {
        $meetings = $this->meetings->all();
        if ($meetings !== []) {
            return $this->redirect('/leaderboard/' . $meetings[0]['slug']);
        }

        return $this->overall($request);
    }

    public function overall(Request $request): Response
    {
        $results = $this->cards->results();

        return $this->view->page('leaderboard_overall', [
            'title' => 'Leaderboard',
            'meetings' => $this->meetings->all(),
            'rows' => Leaderboard::overallPoints($results),
            'fastest' => Leaderboard::fastestBingo($results),
            'average' => Leaderboard::averageBingo($results),
        ]);
    }

    public function meeting(Request $request, string $slug): Response
    {
        $meeting = $this->meetings->findBySlug($slug);
        if ($meeting === null) {
            throw HttpException::notFound();
        }
        $results = $this->cards->results((int) $meeting['id']);

        return $this->view->page('leaderboard_meeting', [
            'title' => $meeting['name'] . ' – Leaderboard',
            'meeting' => $meeting,
            'meetings' => $this->meetings->all(),
            'days' => $this->days->forMeeting((int) $meeting['id']),
            'rows' => Leaderboard::meetingPoints($results),
            'fastest' => Leaderboard::fastestBingo($results),
            'average' => Leaderboard::averageBingo($results),
        ]);
    }
}
