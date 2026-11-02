-- =====================================================================
-- UriosPay database - PART 2 of 2: security tables
-- Run this SECOND (after database/schema.sql).
-- Tables: otps, activity_log (+ append-only triggers), security_flags,
--         password_history, ip_blocks, login_lockouts
-- =====================================================================

USE uriospay;

-- ---------------------------------------------------------------------
-- otps  - one row per emailed one-time password
-- Only a HASH of the code is stored. The expiry comes from my seed
-- (4 minutes) and is set by the PHP code when the row is created.
-- ---------------------------------------------------------------------
CREATE TABLE otps (
    id          BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_number   CHAR(9)          NOT NULL,
    purpose     ENUM('register','login','reset') NOT NULL,
    code_hash   VARCHAR(255)     NOT NULL,
    expires_at  DATETIME         NOT NULL,
    attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,              -- wrong entries so far (3 cancels it)
    status      ENUM('active','used','cancelled') NOT NULL DEFAULT 'active',
    created_at  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used_at     DATETIME         NULL,

    PRIMARY KEY (id),
    KEY idx_otps_lookup (id_number, purpose, status, created_at), -- also used for resend limits
    CONSTRAINT fk_otps_user
        FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- activity_log  - the audit trail (handout 13.4)
-- No foreign key on purpose: attempts with an unknown username must still
-- be recorded, and log rows must survive even if a user is removed.
-- username_typed holds EXACTLY what was typed, so it must be escaped
-- whenever it is displayed (protection 2).
-- ---------------------------------------------------------------------
CREATE TABLE activity_log (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_type      VARCHAR(40)     NOT NULL,                     -- e.g. LOGIN_FAILED, OTP_SENT
    username_typed  VARCHAR(255)    NULL,
    user_id         CHAR(9)         NULL,                         -- NULL when the account does not exist
    ip_address      VARCHAR(45)     NOT NULL,                     -- 45 characters fits IPv6
    user_agent      VARCHAR(255)    NULL,
    details         VARCHAR(500)    NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_log_time        (created_at),
    KEY idx_log_event_time  (event_type, created_at),
    KEY idx_log_ip_event    (ip_address, event_type, created_at), -- IP blocking and monitor pattern 1
    KEY idx_log_user_time   (user_id, created_at)
) ENGINE=InnoDB;

-- The log is APPEND-ONLY: these triggers refuse every UPDATE and DELETE,
-- even from a powerful database user. (The app user also has no UPDATE or
-- DELETE permission - see database/grants.sql.)
DELIMITER $$

CREATE TRIGGER trg_activity_log_no_update
BEFORE UPDATE ON activity_log
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only: UPDATE is not allowed';
END$$

CREATE TRIGGER trg_activity_log_no_delete
BEFORE DELETE ON activity_log
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_log is append-only: DELETE is not allowed';
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- security_flags  - findings written by scripts/monitor.php (handout 14)
-- The UNIQUE key gives the rule "no duplicate for the same pattern and
-- target on the same day".
-- ---------------------------------------------------------------------
CREATE TABLE security_flags (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    pattern_code  TINYINT UNSIGNED NOT NULL,                      -- 1 IP over threshold, 2 account targeted, 3 OTP guessing, 4 off-hours log-in
    pattern_name  VARCHAR(40)      NOT NULL,
    severity      ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    target        VARCHAR(255)     NOT NULL,                      -- the IP address or the username
    details       VARCHAR(500)     NULL,
    flag_date     DATE             NOT NULL,                      -- Philippine date of the finding
    created_at    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_flag_once_per_day (pattern_code, target, flag_date),
    KEY idx_flags_date (flag_date),
    CONSTRAINT ck_flags_pattern CHECK (pattern_code BETWEEN 1 AND 4)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- password_history  - hashes of the current and recent passwords
-- The PHP code compares a new password against the newest 4 rows
-- (current + previous 3), so reuse of the last 3 is always refused.
-- ---------------------------------------------------------------------
CREATE TABLE password_history (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_number      CHAR(9)       NOT NULL,
    password_hash  VARCHAR(255)  NOT NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_history_user_time (id_number, created_at),
    CONSTRAINT fk_history_user
        FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- ip_blocks  - IP addresses blocked for too many failures
-- Threshold (9 failures) and window (10 minutes) come from seed_settings.php.
-- ---------------------------------------------------------------------
CREATE TABLE ip_blocks (
    id             INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    ip_address     VARCHAR(45)       NOT NULL,
    failure_count  SMALLINT UNSIGNED NOT NULL,
    blocked_at     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    blocked_until  DATETIME          NOT NULL,

    PRIMARY KEY (id),
    KEY idx_ipblocks_active (ip_address, blocked_until)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- login_lockouts  - progressive lockout state (handout 8.3)
-- Keyed by the username as typed (lowercase), NOT by a user account, so a
-- username that does not exist is locked out in exactly the same way as a
-- real one. That keeps usernames from being discovered (protection 4).
-- ---------------------------------------------------------------------
CREATE TABLE login_lockouts (
    username_key          VARCHAR(64)       NOT NULL,
    consecutive_failures  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until          DATETIME          NULL,
    last_tier_alerted     TINYINT UNSIGNED  NOT NULL DEFAULT 0,   -- 0 none, 1, 2 or 3: alert email sent once per tier
    updated_at            DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (username_key)
) ENGINE=InnoDB;
