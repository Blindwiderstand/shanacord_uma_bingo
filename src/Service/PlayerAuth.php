<?php

declare(strict_types=1);

namespace App\Service;

use App\Core\Request;
use App\Core\Session;
use App\Domain\PlayerInput;
use App\Repository\DeviceRepository;
use App\Repository\PlayerRepository;

/**
 * Which player this device belongs to. After the PIN has been entered once, a long-lived cookie
 * with a random token keeps the device signed in; the database only stores the token's hash.
 */
final class PlayerAuth
{
    private const COOKIE = 'bingo_device';
    private const COOKIE_LIFETIME = 60 * 60 * 24 * 365;

    /** @var array<string, mixed>|null */
    private ?array $player = null;
    private bool $loaded = false;

    public function __construct(
        private readonly DeviceRepository $devices,
        private readonly PlayerRepository $players,
        private readonly Request $request,
        private readonly bool $secureCookies,
        private readonly LoginThrottle $throttle,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function current(): ?array
    {
        if (!$this->loaded) {
            $this->loaded = true;
            $token = $this->request->cookie(self::COOKIE);
            if ($token !== null && preg_match('/^[a-f0-9]{64}$/D', $token)) {
                $this->player = $this->devices->findPlayer(hash('sha256', $token));
            }
        }

        return $this->player;
    }

    public function isPlayer(int $playerId): bool
    {
        $current = $this->current();

        return $current !== null && (int) $current['id'] === $playerId;
    }

    /**
     * Checks a PIN. Wrong PINs are counted per network; after too many, this throws a 429 HttpException
     * (even for the right PIN) until the wait is over.
     *
     * @param array<string, mixed> $player
     */
    public function pinMatches(array $player, string $pin): bool
    {
        $this->throttle->ensureAllowed(LoginThrottle::SCOPE_PIN);
        if (PlayerInput::isValidPin($pin) && password_verify($pin, (string) $player['pin_hash'])) {
            return true;
        }
        $this->throttle->recordFailure(LoginThrottle::SCOPE_PIN);

        return false;
    }

    /** Remember this device for the given player (replaces any other player signed in here). */
    public function login(array $player): void
    {
        $this->forgetCurrentDevice();

        $token = bin2hex(random_bytes(32));
        $this->devices->create((int) $player['id'], hash('sha256', $token));
        $this->setCookie($token, time() + self::COOKIE_LIFETIME);
        Session::regenerate();

        $this->player = $player;
        $this->loaded = true;
    }

    public function logout(): void
    {
        $this->forgetCurrentDevice();
        $this->setCookie('', time() - 3600);
        Session::regenerate();

        $this->player = null;
        $this->loaded = true;
    }

    /**
     * After a PIN change: every other device signed in as this player has to enter the new PIN,
     * while this device stays signed in (with a fresh token).
     *
     * @param array<string, mixed> $player
     */
    public function signOutOtherDevices(array $player): void
    {
        $this->devices->deleteForPlayer((int) $player['id']);
        $this->login($player);
    }

    private function forgetCurrentDevice(): void
    {
        $token = $this->request->cookie(self::COOKIE);
        if ($token !== null && preg_match('/^[a-f0-9]{64}$/D', $token)) {
            $this->devices->delete(hash('sha256', $token));
        }
    }

    private function setCookie(string $value, int $expires): void
    {
        setcookie(self::COOKIE, $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => $this->secureCookies,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
