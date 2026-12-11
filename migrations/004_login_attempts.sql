-- Wrong PINs and wrong admin passwords, to slow down guessing (see LoginThrottle).
-- client_hash is a SHA-256 hash of the scope and the visitor's network, never the plain IP address.
-- Rows older than a day are deleted automatically.
CREATE TABLE login_attempts (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    scope         VARCHAR(20)     NOT NULL,
    client_hash   CHAR(64)        NOT NULL,
    attempted_at  DATETIME        NOT NULL,
    PRIMARY KEY (id),
    KEY idx_login_attempts_client (scope, client_hash, attempted_at),
    KEY idx_login_attempts_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
