-- Initial schema. Works on MySQL 8 and MariaDB 10.11.

CREATE TABLE meetings (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug        VARCHAR(120) NOT NULL,
    name        VARCHAR(100) NOT NULL,
    rules_url   VARCHAR(500) NULL,
    is_locked   TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_meetings_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE days (
    id          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    meeting_id  INT UNSIGNED     NOT NULL,
    day_number  TINYINT UNSIGNED NOT NULL,
    created_at  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_days_meeting_number (meeting_id, day_number),
    CONSTRAINT fk_days_meeting FOREIGN KEY (meeting_id) REFERENCES meetings (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Exactly 24 rows per day (numbers 1 to 24), created together with the day.
CREATE TABLE objectives (
    id          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    day_id      INT UNSIGNED     NOT NULL,
    number      TINYINT UNSIGNED NOT NULL,
    name        VARCHAR(150)     NOT NULL DEFAULT '',
    image_file  VARCHAR(100)     NULL,
    updated_at  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_objectives_day_number (day_id, number),
    KEY idx_objectives_image (image_file),
    CONSTRAINT fk_objectives_day FOREIGN KEY (day_id) REFERENCES days (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE players (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(36)  NOT NULL,
    display_name  VARCHAR(36)  NOT NULL,
    pin_hash      VARCHAR(255) NOT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_players_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Remember this device" tokens. Only the SHA-256 hash of the cookie value is stored.
CREATE TABLE player_devices (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    player_id     INT UNSIGNED NOT NULL,
    token_hash    CHAR(64)     NOT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_used_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_player_devices_token (token_hash),
    CONSTRAINT fk_player_devices_player FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cards (
    id                INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    public_id         CHAR(16)         NOT NULL,
    player_id         INT UNSIGNED     NOT NULL,
    day_id            INT UNSIGNED     NOT NULL,
    first_bingo_race  TINYINT UNSIGNED NULL,
    created_at        DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cards_public_id (public_id),
    UNIQUE KEY uq_cards_player_day (player_id, day_id),
    CONSTRAINT fk_cards_player FOREIGN KEY (player_id) REFERENCES players (id) ON DELETE CASCADE,
    CONSTRAINT fk_cards_day FOREIGN KEY (day_id) REFERENCES days (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 24 rows per card: positions 0-24 row by row, without the free centre (12).
-- Cells refer to the objective *number*, so a replaced image shows up on every card at once.
CREATE TABLE card_cells (
    card_id           INT UNSIGNED     NOT NULL,
    position          TINYINT UNSIGNED NOT NULL,
    objective_number  TINYINT UNSIGNED NOT NULL,
    marked            TINYINT(1)       NOT NULL DEFAULT 0,
    PRIMARY KEY (card_id, position),
    CONSTRAINT fk_card_cells_card FOREIGN KEY (card_id) REFERENCES cards (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
