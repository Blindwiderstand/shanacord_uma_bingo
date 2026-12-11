<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Domain\Board;
use App\Repository\CardRepository;
use App\Repository\DayRepository;
use App\Repository\MeetingRepository;
use App\Repository\ObjectiveRepository;
use App\Service\ImageStore;

final class StatisticsController extends Controller
{
    public function __construct(
        private readonly View $view,
        private readonly MeetingRepository $meetings,
        private readonly DayRepository $days,
        private readonly ObjectiveRepository $objectives,
        private readonly CardRepository $cards,
    ) {
    }

    /** Without a meeting given, show the newest one. */
    public function index(Request $request): Response
    {
        $meetings = $this->meetings->all();
        if ($meetings !== []) {
            return $this->redirect('/stats/' . $meetings[0]['slug']);
        }

        return $this->view->page('statistics', [
            'title' => 'Statistics',
            'meeting' => null,
            'meetings' => [],
            'days' => [],
            'rows' => [],
        ]);
    }

    public function meeting(Request $request, string $slug): Response
    {
        $meeting = $this->meetings->findBySlug($slug);
        if ($meeting === null) {
            throw HttpException::notFound();
        }
        $days = $this->days->forMeeting((int) $meeting['id']);

        // Names and images come from the latest day, since objectives can be renamed between days.
        $latestDay = $days === [] ? null : $days[array_key_last($days)];
        $objectives = $latestDay === null ? [] : $this->objectives->forDay((int) $latestDay['id']);

        $rows = [];
        for ($number = 1; $number <= Board::OBJECTIVE_COUNT; $number++) {
            $rows[$number] = [
                'number' => $number,
                'name' => (string) ($objectives[$number]['name'] ?? ''),
                'imageUrl' => ImageStore::url($objectives[$number]['image_file'] ?? null),
                'days' => [],
                'marked' => 0,
                'cards' => 0,
            ];
        }
        foreach ($this->cards->objectiveStatistics((int) $meeting['id']) as $stat) {
            $number = $stat['objective_number'];
            if (!isset($rows[$number])) {
                continue;
            }
            $rows[$number]['days'][$stat['day_number']] = self::percentage($stat['marked_count'], $stat['card_count']);
            $rows[$number]['marked'] += $stat['marked_count'];
            $rows[$number]['cards'] += $stat['card_count'];
        }
        foreach ($rows as &$row) {
            $row['overall'] = self::percentage($row['marked'], $row['cards']);
        }
        unset($row);

        // Most completed first.
        $rows = array_values($rows);
        usort($rows, static fn (array $a, array $b): int => [$b['overall'] ?? -1, $a['number']] <=> [$a['overall'] ?? -1, $b['number']]);

        return $this->view->page('statistics', [
            'title' => $meeting['name'] . ' – Statistics',
            'meeting' => $meeting,
            'meetings' => $this->meetings->all(),
            'days' => $days,
            'rows' => $rows,
        ]);
    }

    private static function percentage(int $part, int $total): ?float
    {
        return $total === 0 ? null : round($part / $total * 100, 1);
    }
}
