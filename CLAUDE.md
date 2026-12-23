# Shanacord Uma Bingo

A web app for the Shanacord community to play bingo during Umamusume **Champions Meetings**.
It is hosted at **uniqai.de**. The UI is English only.

There is exactly one admin (the owner). Players don't have accounts in the usual sense: they pick a
username and a 4-digit PIN when they make their first card.

## Bingo rules

- Bingos are held per **Champions Meeting** (from here on: *meeting*).
- A meeting has **4 days**. A day is a game round: the admin creates each day by hand, one after another.
- On each day, every player generates **their own random 5×5 card** with a free square in the middle.
- Cards from earlier days of a meeting **stay editable**. The admin can **lock a whole meeting** with a
  button (no more marking, unmarking or race changes on any of its cards) and **unlock** it again.
- **Scoring per card (= per player per day):**
  - every marked square: **1 point** (the free square gives no point)
  - every completed line (5 rows, 5 columns, 2 diagonals; the free square counts as marked for lines): **3 points**
  - so the maximum is 24 + 12 × 3 = **60 points** per day
- **First-bingo race:** each day has 20 races. Below the card's title, a dropdown (empty, or 1–20)
  lets the player set the race in which they got their first bingo. It can be set or changed at any time.
  When a card gets its first completed line while the dropdown is still empty, the player sees a reminder to fill it in.

## Objectives and images

- Each day has its own set of exactly **24 objectives**, numbered **#1 to #24**.
- Each objective has a **name** (for example "#6 - Demons or Dud?") and an **image**, both set by the admin.
- A card only *arranges* the day's 24 objectives randomly. It always contains all 24, never more or fewer.
- When creating a new day, the admin can **copy all 24 objectives (names and images) from the previous day**.
  Images usually change between days only when the rules change.
- The admin can replace an objective's image at any time (to fix a typo, for example). Cards refer to the
  objective, not the file, so **every card shows the new image at once**.
- Images: square PNG files, all the same size (recommended 256×256), **at most 2 MB** each.
- The free centre square can have its own image per day (optional, same rules as objective images). Without one,
  cards show a "FREE" tile. It is copied together with the objectives when copying from the previous day.
- Statistics are kept per objective number, so "#6" can be compared across the days of a meeting.

## Players

- **Username:** unique, only `a-z` and `0-9`, 1–36 characters. Input is converted to lowercase.
  It appears in URLs, for example `uniqai.de/players/uni`.
- **Display name:** shown on leaderboards and cards. It may use uppercase letters, symbols and spaces
  (for example username `uni`, display name `Uni`). Up to 36 characters. It defaults to the username.
- **PIN:** 4 digits, set when the player makes their first card.
  - The PIN is needed to mark or unmark squares, to change the race dropdown and the display name, and to
    see the player's overview page.
  - After the PIN has been entered once, that device stays signed in as that player (long-lived cookie).
  - Players can change their own PIN on their overview page ("My cards"), with their current PIN. The device
    they change it on stays signed in; all their other devices have to enter the new PIN.
  - There is no lockout of a player after wrong attempts (small community, decided by the owner). Guessing is
    slowed down instead: after 5 wrong PINs within 15 minutes from one network, PIN entry is refused for a while.
- Players **can't reroll** their card once it has been generated.
- Players can unmark squares again.

## Features (v1)

### For players

- Enter a username (plus PIN for a new player) and generate a card for the current day.
- Click a square to mark or unmark it; marks are saved on the server. The app detects completed lines.
- Each card has a **shareable URL** with a random ID. Anyone can view it; only the owner (with PIN) can edit it.
- **Player overview** at `/players/<username>`: all of the player's cards. It requires the PIN.
- **Download the card as a PNG** with the marks included, or **copy that PNG to the clipboard**.
  It is generated in the browser (canvas), so it doesn't depend on server image libraries.

### Leaderboards

- **One leaderboard for each meeting** and **one across all meetings**.
- Broken down by day (squares marked, lines completed, points for that day), with a total.
- Extra categories:
  - **Fastest bingo:** the lowest first-bingo race on any single day.
  - **Fastest on average:** the average first-bingo race, over only the days where the player set one.
    Days without a bingo are skipped.
- **Ties are not broken:** players with equal scores share a rank, and the next rank skips accordingly
  (1, 1, 1, 4).
- A button that opens the meeting's **rules document** (a Google Doc URL that the admin pastes in per meeting).

### Statistics

- Per objective: the percentage of cards on which it was marked, **per meeting** and **per day**.
- The table can be sorted by any column (objective number, overall, each day) by tapping its heading.

### Admin (password login)

- Create meetings, set their rules link, create days one at a time.
- Lock and unlock a meeting (this locks or unlocks all of its cards).
- Delete an old meeting with all its days, objectives and cards. Only a **locked** meeting can be deleted, and the
  admin has to type its name to confirm. Players are kept; image files are deleted once nothing uses them anymore.
- Close and reopen card creation per day (existing cards stay editable).
- Per day: manage the 24 objectives (name and image), copy them from the previous day, replace images.
- Players: reset a forgotten PIN, edit display names, delete players.
- Cards: reroll a player's card (**all marks on it are reset**) or delete it.

## Look and feel

- Dark mode with white text by default. A sun/moon button in the top right switches to light mode and back.
  The choice is stored per device in a `theme` cookie (`light` or `dark`, default dark), which the server reads
  to render the page in the right theme. Colours live in CSS variables in `public/css/app.css`
  (`:root` for dark, `:root[data-theme="light"]` for light); use those variables, never hard-coded colours.
- Responsive: works well on both desktop and phone (most players will be on a phone, so design mobile first).

## Stack

- **PHP 8.3**, plain PHP, **no framework**.
- **Composer** for autoloading (PSR-4) and the few dependencies we need. Keep dependencies minimal.
- **MySQL** through PDO: its own database and its own database user.
- **Frontend:** server-rendered HTML, plain CSS, a little vanilla JavaScript. No build step, no external CDNs.

## Hosting and deployment

- Production runs on shared Apache hosting with PHP 8.3 and MariaDB 10.11. The document root is `public/`.
  `public/.well-known/` is used by the host's SSL certificate renewal: never delete it, and keep it out of git.
- Host-specific details (provider, server paths, SSH access, deploy key) are in **`CLAUDE.local.md`**, which is
  gitignored and exists only on the owner's machine.
- **Deploying:** on the server, in the project folder:
  ```sh
  git pull
  composer install --no-dev --optimize-autoloader
  php bin/migrate.php
  ```
- The server's `.env` is created there by hand and is never committed. In production: `APP_ENV=production`,
  `FORCE_HTTPS=1`.
- Uploaded images (`public/uploads/objectives/`) exist only on the server, not in git. Back them up together
  with the database.

## Local development (Windows, Laragon)

- Laragon provides PHP 8.3, MySQL 8.4 and Composer. Run commands from Laragon's
  terminal, or put Laragon's PHP folder on the PATH.
- Local `.env` uses Laragon's MySQL (`root`, no password) and a database `uma_bingo`
  (create it once: `CREATE DATABASE uma_bingo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`).
- Server is MariaDB 10.11, local is MySQL 8.4: keep SQL compatible with both.

```powershell
composer install
php bin/hash-password.php
php bin/migrate.php
php -S localhost:8000 -t public public/index.php
```

## Project layout

```
public/          Web root: index.php (front controller), .htaccess, css/, js/, favicon
public/uploads/  Uploaded objective images (random file names, no script execution)
src/App.php      Wiring and all routes
src/Core/        Tiny framework: Env, Database, Router, Request, Response, View, Session, Csrf
src/Domain/      Pure logic: Board (lines, scoring), CardGenerator, Ranking, Leaderboard, input rules, AttemptLimit
src/Repository/  All SQL, one class per table group
src/Service/     PlayerAuth (device cookie), AdminAuth, LoginThrottle, ImageStore, CurrentRound
src/Controller/  Request handlers (Admin/ for the admin area)
templates/       PHP view templates (layout.php wraps every page)
migrations/      SQL schema files, applied in order by bin/migrate.php
bin/             migrate.php, hash-password.php
var/             Logs (var/log/app.log; gitignored)
tests/           PHPUnit tests
```

Only `public/` may ever be reachable from the web.

## How it works (decisions made while building)

- **Current round:** players get cards for *any* day of the newest meeting that has all 24 images, while that
  meeting is unlocked and the day's card creation isn't closed (newest day offered first). The admin opens the
  next day before the previous one ends, so late players can still get a card for the earlier day, and closes
  card creation per day (`days.cards_closed`) when it's over. Closing a day doesn't stop marking; only locking
  the meeting does. Still one card per player per day.
- **Cards** store which objective *number* sits at each position (`card_cells`); names and images are looked up
  from the day's objectives, so replaced images show everywhere at once.
- **Copied days share image files.** An image file is only deleted when no objective uses it anymore.
- **Reroll** (admin) creates a new layout and resets all marks *and* the first-bingo race.
- **PIN reset** (admin) also signs the player out on all their devices.
- **Login slowdown** (`LoginThrottle`, `AttemptLimit`, table `login_attempts`): at most 5 wrong PINs and, separately,
  5 wrong admin passwords per 15 minutes per network (IPv4 address or IPv6 /64), counted across all players.
  A correct login doesn't reset the count. Only hashes of the network are stored, and rows are deleted after a day.
  Proxy headers such as `X-Forwarded-For` are never trusted.
- **Leaderboard and statistics** open the newest meeting by default (`/leaderboard` and `/stats` redirect to it).
  The all-meetings leaderboard is at `/leaderboard/all`, so `all` is a reserved meeting slug (`Slug::isReserved`).
- **Content Security Policy** forbids inline scripts and inline `style` attributes: put CSS in `public/css/app.css`
  and JavaScript in `public/js/app.js` (set dynamic styles from JS, like the statistics bars).
- Marking squares works without JavaScript (plain form posts); `app.js` upgrades it to requests without reloading.

## Conventions

- PSR-12 style; `declare(strict_types=1);` at the top of every PHP file.
- Type every parameter, return value and property.
- Keep logic out of templates. Templates only output data they're given.
- Small, focused classes; no global state apart from the front controller's setup.
- Code, comments and commit messages in English.
- The project is **GPL-2.0** (see `LICENSE`). Only add dependencies whose licences are compatible with it.

## Security rules (always)

- Database access only through PDO prepared statements, never by building SQL from strings.
- Escape all output with `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')` (a small `e()` helper).
  This matters especially for display names.
- CSRF token on every state-changing form or request (POST, PUT, DELETE).
- Secrets and config in `.env` (gitignored); commit a `.env.example` with dummy values.
- The admin password and player PINs are stored only as `password_hash()` hashes. The admin resets PINs
  and never sees them.
- The "remember this device" cookie holds a random token; only its hash is stored in the database.
- Card IDs and other public identifiers come from `random_bytes`, never from sequential IDs.
- Uploads: accept only PNG (check the actual file content, not just the extension), store them under
  random names, and block script execution in `public/uploads/`.
- Sessions: `HttpOnly`, `SameSite=Lax`, `Secure` in production; regenerate the session ID on login.

## Testing

- PHPUnit for the logic (card generation, scoring, line detection, rankings with ties, validation).
- Run with `php vendor/bin/phpunit`. New logic comes with tests.
- In regular expressions, end anchors need the `D` modifier (`/^...$/D`); a plain `$` also accepts a trailing newline.

## Working agreements for Claude

- Ask before adding a framework, a new dependency or a build step.
- Don't commit or push unless asked.
- Ask before changing anything on the production server or its database.
- Keep this file up to date when an open question gets decided.
