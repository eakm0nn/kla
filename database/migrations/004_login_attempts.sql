CREATE TABLE IF NOT EXISTS auth_login_attempts (
    scope CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    attempts SMALLINT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX auth_attempt_expiry (expires_at)
) ENGINE=InnoDB;
