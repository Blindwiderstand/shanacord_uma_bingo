<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\ValidationException;
use App\Core\View;
use App\Domain\Board;
use App\Repository\DayRepository;
use App\Repository\MeetingRepository;
use App\Repository\ObjectiveRepository;
use App\Service\AdminAuth;
use App\Service\ImageStore;

/**
 * Admin sign-in, meetings, days and objectives.
 */
final class AdminController extends Controller
{
    public function __construct(
        private readonly View $view,
        private readonly AdminAuth $auth,
        private readonly MeetingRepository $meetings,
        private readonly DayRepository $days,
        private readonly ObjectiveRepository $objectives,
        private readonly ImageStore $images,
    ) {
    }

    public function loginForm(Request $request): Response
    {
        if ($this->auth->isAdmin()) {
            return $this->redirect('/admin');
        }

        return $this->view->page('admin/login', ['title' => 'Admin sign-in']);
    }

    public function login(Request $request): Response
    {
        if (!$this->auth->attempt($request->input('password'))) {
            return $this->redirectWith('/admin/login', 'error', 'Wrong password.');
        }

        return $this->redirect('/admin');
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout();

        return $this->redirectWith('/', 'info', 'Signed out of the admin area.');
    }

    public function dashboard(Request $request): Response
    {
        return $this->view->page('admin/dashboard', [
            'title' => 'Admin',
            'meetings' => $this->meetings->all(),
            'old' => Session::takeOld(),
        ]);
    }

    public function createMeeting(Request $request): Response
    {
        try {
            [$name, $rulesUrl] = $this->meetingInput($request);
        } catch (ValidationException $exception) {
            Session::flashOld(['name' => $request->input('name'), 'rules_url' => $request->input('rules_url')]);

            return $this->redirectWith('/admin', 'error', $exception->getMessage());
        }
        $id = $this->meetings->create($name, $rulesUrl);

        return $this->redirectWith('/admin/meetings/' . $id, 'success', 'Champions Meeting created. Now add Day 1.');
    }

    public function meeting(Request $request, string $id): Response
    {
        $meeting = $this->findMeeting($id);

        return $this->view->page('admin/meeting', [
            'title' => $meeting['name'] . ' – Admin',
            'meeting' => $meeting,
            'days' => $this->days->forMeeting((int) $meeting['id']),
        ]);
    }

    public function updateMeeting(Request $request, string $id): Response
    {
        $meeting = $this->findMeeting($id);
        $back = '/admin/meetings/' . $meeting['id'];
        try {
            [$name, $rulesUrl] = $this->meetingInput($request);
        } catch (ValidationException $exception) {
            return $this->redirectWith($back, 'error', $exception->getMessage());
        }
        $this->meetings->update((int) $meeting['id'], $name, $rulesUrl);

        return $this->redirectWith($back, 'success', 'Saved.');
    }

    public function lockMeeting(Request $request, string $id): Response
    {
        $meeting = $this->findMeeting($id);
        $lock = $request->input('locked') === '1';
        $this->meetings->setLocked((int) $meeting['id'], $lock);

        return $this->redirectWith(
            '/admin/meetings/' . $meeting['id'],
            'success',
            $lock ? 'Locked: no card of this meeting can be changed now.' : 'Unlocked: players can change their cards again.',
        );
    }

    /** Deletes a locked meeting with all its days, objectives and cards. Players are kept. */
    public function deleteMeeting(Request $request, string $id): Response
    {
        $meeting = $this->findMeeting($id);
        $back = '/admin/meetings/' . $meeting['id'];
        if (!$meeting['is_locked']) {
            return $this->redirectWith($back, 'error', 'Lock the meeting before deleting it.');
        }
        if ($request->input('confirm_name') !== $meeting['name']) {
            return $this->redirectWith($back, 'error', 'Type the meeting\'s name exactly to delete it.');
        }

        $days = $this->days->forMeeting((int) $meeting['id']);
        $cardCount = array_sum(array_map(static fn (array $day): int => (int) $day['card_count'], $days));
        $files = $this->meetings->imageFiles((int) $meeting['id']);
        $this->meetings->delete((int) $meeting['id']);
        foreach ($files as $file) {
            // Days copied into another meeting can share files: only delete what nothing uses anymore.
            if (!$this->objectives->isImageInUse($file)) {
                $this->images->delete($file);
            }
        }

        return $this->redirectWith('/admin', 'success', sprintf(
            'Deleted "%s" with %d %s and %d %s.',
            $meeting['name'],
            count($days),
            count($days) === 1 ? 'day' : 'days',
            $cardCount,
            $cardCount === 1 ? 'card' : 'cards',
        ));
    }

    public function createDay(Request $request, string $id): Response
    {
        $meeting = $this->findMeeting($id);
        $dayId = $this->days->create((int) $meeting['id'], $request->input('copy_previous') === '1');
        $day = $this->days->find($dayId);

        return $this->redirectWith('/admin/days/' . $dayId, 'success', sprintf('Day %d created.', (int) ($day['day_number'] ?? 0)));
    }

    public function day(Request $request, string $id): Response
    {
        $day = $this->findDay($id);
        $objectives = $this->objectives->forDay((int) $day['id']);

        return $this->view->page('admin/day', [
            'title' => sprintf('%s – Day %d – Admin', $day['meeting_name'], $day['day_number']),
            'day' => $day,
            'objectives' => $objectives,
            'freeImageUrl' => ImageStore::url($day['free_image_file']),
            'imageCount' => count(array_filter($objectives, static fn (array $o): bool => $o['image_file'] !== null)),
        ]);
    }

    public function updateObjective(Request $request, string $id, string $number): Response
    {
        $day = $this->findDay($id);
        $number = (int) $number;
        $objective = $this->objectives->find((int) $day['id'], $number);
        if ($objective === null || $number < 1 || $number > Board::OBJECTIVE_COUNT) {
            throw HttpException::notFound();
        }
        $back = '/admin/days/' . $day['id'] . '#objective-' . $number;

        $name = trim($request->input('name'));
        if (mb_strlen($name) > 150) {
            return $this->redirectWith($back, 'error', 'The name can be at most 150 characters.');
        }
        $this->objectives->updateName((int) $day['id'], $number, $name);

        $upload = $request->file('image');
        if ($upload !== null) {
            try {
                $fileName = $this->images->storeUpload($upload);
            } catch (ValidationException $exception) {
                return $this->redirectWith($back, 'error', sprintf('#%d: %s', $number, $exception->getMessage()));
            }
            $this->objectives->updateImage((int) $day['id'], $number, $fileName);

            $oldFile = $objective['image_file'];
            if (is_string($oldFile) && !$this->objectives->isImageInUse($oldFile)) {
                $this->images->delete($oldFile);
            }
        }

        return $this->redirectWith($back, 'success', sprintf('Objective #%d saved.', $number));
    }

    public function copyPrevious(Request $request, string $id): Response
    {
        $day = $this->findDay($id);
        $before = array_column($this->objectives->forDay((int) $day['id']), 'image_file');
        $before[] = $day['free_image_file'];
        if (!$this->days->copyFromPreviousDay((int) $day['id'])) {
            return $this->redirectWith('/admin/days/' . $day['id'], 'error', 'There is no previous day to copy from.');
        }
        foreach (array_filter(array_unique($before)) as $oldFile) {
            if (!$this->objectives->isImageInUse((string) $oldFile)) {
                $this->images->delete((string) $oldFile);
            }
        }

        return $this->redirectWith(
            '/admin/days/' . $day['id'],
            'success',
            sprintf('Copied all 24 objectives and the free space from Day %d.', (int) $day['day_number'] - 1),
        );
    }

    /** Close or reopen card creation for one day. Existing cards are not affected. */
    public function setCardsClosed(Request $request, string $id): Response
    {
        $day = $this->findDay($id);
        $closed = $request->input('closed') === '1';
        $this->days->setCardsClosed((int) $day['id'], $closed);

        $back = $request->input('return') === 'meeting'
            ? '/admin/meetings/' . $day['meeting_id']
            : '/admin/days/' . $day['id'];

        return $this->redirectWith($back, 'success', sprintf(
            $closed
                ? 'Day %d: card creation closed. Existing cards can still be marked.'
                : 'Day %d: card creation reopened.',
            (int) $day['day_number'],
        ));
    }

    /** Upload or remove the image of the free centre square. */
    public function updateFreeImage(Request $request, string $id): Response
    {
        $day = $this->findDay($id);
        $back = '/admin/days/' . $day['id'] . '#free-space';
        $oldFile = $day['free_image_file'];

        if ($request->input('remove') === '1') {
            $this->days->setFreeImage((int) $day['id'], null);
            $message = 'Free space image removed. Cards show the "FREE" tile again.';
        } else {
            $upload = $request->file('image');
            if ($upload === null) {
                return $this->redirectWith($back, 'error', 'Please choose an image for the free space.');
            }
            try {
                $fileName = $this->images->storeUpload($upload);
            } catch (ValidationException $exception) {
                return $this->redirectWith($back, 'error', 'Free space: ' . $exception->getMessage());
            }
            $this->days->setFreeImage((int) $day['id'], $fileName);
            $message = 'Free space image saved.';
        }

        if (is_string($oldFile) && !$this->objectives->isImageInUse($oldFile)) {
            $this->images->delete($oldFile);
        }

        return $this->redirectWith($back, 'success', $message);
    }

    /** @return array{0: string, 1: ?string} */
    private function meetingInput(Request $request): array
    {
        $name = trim($request->input('name'));
        if ($name === '' || mb_strlen($name) > 100) {
            throw new ValidationException('The name must be 1 to 100 characters.');
        }
        $rulesUrl = trim($request->input('rules_url'));
        if ($rulesUrl === '') {
            return [$name, null];
        }
        $scheme = strtolower((string) parse_url($rulesUrl, PHP_URL_SCHEME));
        if (filter_var($rulesUrl, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true) || strlen($rulesUrl) > 500) {
            throw new ValidationException('The rules link must be a full web address starting with https://.');
        }

        return [$name, $rulesUrl];
    }

    /** @return array<string, mixed> */
    private function findMeeting(string $id): array
    {
        $meeting = ctype_digit($id) ? $this->meetings->find((int) $id) : null;
        if ($meeting === null) {
            throw HttpException::notFound();
        }

        return $meeting;
    }

    /** @return array<string, mixed> */
    private function findDay(string $id): array
    {
        $day = ctype_digit($id) ? $this->days->find((int) $id) : null;
        if ($day === null) {
            throw HttpException::notFound();
        }

        return $day;
    }
}
