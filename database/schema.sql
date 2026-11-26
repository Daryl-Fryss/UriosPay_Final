-- =====================================================================
--  UriosPay - complete database schema
--  Fr. Urios Academy of Magallanes, Inc.
--  IT 107 Information Assurance and Security 1 - Final Project
--
--  HOW TO IMPORT (phpMyAdmin)
--    1. Open http://localhost/phpmyadmin
--    2. Click Import with NO database selected
--    3. Choose this file: database/schema.sql
--    4. Click Import
--
--  This file is a CLEAN INSTALL. It creates the database if it does not
--  exist and creates every table the application needs. It does not
--  delete a database that is already there.
--
--  Existing installations created before this version used the table
--  names auth_answers, otps, activity_log and login_lockouts. Those are
--  replaced by security_answers, otp_codes, activity_logs and
--  login_lockouts. See database/upgrade_v2.sql for the migration steps.
--
--  No teacher, staff or administrator accounts are inserted here.
--  The administrator is created with:  php scripts\create_admin.php
-- =====================================================================

CREATE DATABASE IF NOT EXISTS uriospay
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE uriospay;

-- ---------------------------------------------------------------------
-- 1. users
--    ID Number is the PRIMARY KEY (handout Sec. 4.4).
--    Passwords are bcrypt hashes. The monthly salary is AES-256-GCM
--    ciphertext, never plain text (protection 13).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id_number                 CHAR(9)       NOT NULL,              -- 1234-5678
    first_name                VARCHAR(50)   NOT NULL,
    middle_name               VARCHAR(50)   NULL,
    family_name               VARCHAR(50)   NOT NULL,
    name_extension            VARCHAR(50)   NULL,                  -- Jr., Sr., I, II ...
    birthdate                 DATE          NOT NULL,              -- age is calculated, never stored

    street                    VARCHAR(50)   NOT NULL,
    barangay                  VARCHAR(50)   NOT NULL,
    city                      VARCHAR(50)   NOT NULL,
    province                  VARCHAR(50)   NOT NULL,
    country                   VARCHAR(60)   NOT NULL,
    zip_code                  CHAR(4)       NOT NULL,

    email                     VARCHAR(100)  NOT NULL,              -- stored lowercase
    username                  VARCHAR(20)   NOT NULL,
    password_hash             VARCHAR(255)  NOT NULL,

    role                      ENUM('teacher','staff','admin') NOT NULL DEFAULT 'teacher',
    status                    ENUM('pending','active','suspended') NOT NULL DEFAULT 'pending',

    email_verified_at         DATETIME      NULL,
    privacy_consent_at        DATETIME      NOT NULL,
    notify_security_email     TINYINT(1)    NOT NULL DEFAULT 1,
    notify_transaction_email  TINYINT(1)    NOT NULL DEFAULT 1,
    session_timeout_seconds   INT UNSIGNED  NULL DEFAULT NULL,       -- NULL = normal 15 s default; 0 = no idle timeout

    -- UriosPay system fields (approved Appendix A)
    contact_number            CHAR(11)      NOT NULL,              -- 09xxxxxxxxx
    employee_type             ENUM('teacher','faculty','non_teaching') NOT NULL,
    date_hired                DATE          NOT NULL,
    job_position              VARCHAR(50)   NOT NULL,
    monthly_salary_encrypted  VARCHAR(255)  NOT NULL,              -- base64(iv|tag|ciphertext)

    created_at                DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at                DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id_number),
    UNIQUE KEY uq_users_email    (email),
    UNIQUE KEY uq_users_username (username),
    KEY idx_users_status (status),

    CONSTRAINT ck_users_id_format CHECK (id_number REGEXP '^[0-9]{4}-[0-9]{4}$'),
    CONSTRAINT ck_users_email_lc  CHECK (BINARY email = BINARY LOWER(email)),
    CONSTRAINT ck_users_zip       CHECK (zip_code REGEXP '^[0-9]{4}$'),
    CONSTRAINT ck_users_contact   CHECK (contact_number REGEXP '^09[0-9]{9}$'),
    CONSTRAINT ck_users_salary_enc CHECK (CHAR_LENGTH(monthly_salary_encrypted) >= 40)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. security_questions
--    The exact question bank from handout Section 5.
--    Users choose three different questions at registration.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS security_questions (
    id            TINYINT UNSIGNED NOT NULL,
    question_text VARCHAR(160)     NOT NULL,
    is_active     TINYINT(1)       NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_question_text (question_text),
    CONSTRAINT ck_question_id CHECK (id BETWEEN 1 AND 8)
) ENGINE=InnoDB;

INSERT INTO security_questions (id, question_text, is_active) VALUES
    (1, 'What was the name of your first pet?', 1),
    (2, 'Who was your best friend in high school?', 1),
    (3, 'Who was your favorite teacher in high school?', 1),
    (4, 'What is your mother’s maiden first name?', 1),
    (5, 'What street did you live on in Grade 7?', 1),
    (6, 'What was the first song you learned by heart?', 1),
    (7, 'What was the name of your high school?', 1),
    (8, 'What dish did you cook for the first time?', 1)
ON DUPLICATE KEY UPDATE question_text = VALUES(question_text), is_active = VALUES(is_active);

-- ---------------------------------------------------------------------
-- 3. security_answers
--    One row per chosen question. Answers are lowercased and hashed with
--    password_hash(); the readable answer is never stored.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS security_answers (
    id           INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    id_number    CHAR(9)          NOT NULL,
    question_id  TINYINT UNSIGNED NOT NULL,
    answer_hash  VARCHAR(255)     NOT NULL,
    created_at   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_answer_user_question (id_number, question_id),
    KEY idx_answers_user (id_number),
    CONSTRAINT fk_answers_user
        FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_answers_question
        FOREIGN KEY (question_id) REFERENCES security_questions (id)
        ON UPDATE CASCADE,
    CONSTRAINT ck_answers_question CHECK (question_id BETWEEN 1 AND 8)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. otp_codes
--    Six-digit codes are stored HASHED. Each row records its purpose,
--    expiry, wrong-entry counter and state. Resend limits are calculated
--    from created_at, so no extra counter column is needed.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS otp_codes (
    id          BIGINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_number   CHAR(9)          NOT NULL,
    purpose     ENUM('register','login','reset','change_email') NOT NULL,
    code_hash   VARCHAR(255)     NOT NULL,
    expires_at  DATETIME         NOT NULL,
    attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,               -- 3 wrong entries cancels
    status      ENUM('active','used','cancelled') NOT NULL DEFAULT 'active',
    created_at  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used_at     DATETIME         NULL,

    PRIMARY KEY (id),
    KEY idx_otp_lookup (id_number, purpose, status, created_at),
    KEY idx_otp_created (created_at),
    CONSTRAINT fk_otp_user
        FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. login_attempts
--    Every password attempt. Failed rows drive the rolling 10-minute
--    per-IP threshold. Username is stored exactly as typed for auditing.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username_typed  VARCHAR(255)    NOT NULL,
    user_id         CHAR(9)         NULL,
    ip_address      VARCHAR(45)     NOT NULL,
    user_agent      VARCHAR(255)    NULL,
    successful      TINYINT(1)      NOT NULL DEFAULT 0,
    failure_reason  VARCHAR(40)     NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_attempt_ip_time (ip_address, successful, created_at),
    KEY idx_attempt_user_time (username_typed, created_at),
    KEY idx_attempt_time (created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. login_lockouts
--    Progressive lockout keyed by the username as typed (lowercase), so
--    a username that does not exist is treated exactly like a real one.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_lockouts (
    username_key          VARCHAR(64)       NOT NULL,
    consecutive_failures  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until          DATETIME          NULL,
    last_tier_alerted     TINYINT UNSIGNED  NOT NULL DEFAULT 0,
    updated_at            DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (username_key)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. ip_blocks
--    One row per block. Threshold: 10 failures in 10 minutes across any
--    accounts. A block lasts 10 minutes (handout Sec. 12, protection 5).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ip_blocks (
    id             INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    ip_address     VARCHAR(45)       NOT NULL,
    failure_count  SMALLINT UNSIGNED NOT NULL,
    reason         VARCHAR(255)      NULL,
    blocked_at     DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    blocked_until  DATETIME          NOT NULL,
    released_at    DATETIME          NULL,

    PRIMARY KEY (id),
    KEY idx_ipblocks_active (ip_address, blocked_until),
    KEY idx_ipblocks_time (blocked_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. password_history
--    Hashes of the current and previous passwords. Reuse of the newest
--    three rows is refused (protection 7).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_history (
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
-- 9. activity_logs
--    The append-only audit trail. There is no foreign key on purpose:
--    attempts with an unknown username must still be recorded, and log
--    rows must survive even if an account is removed.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_logs (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_type      VARCHAR(40)     NOT NULL,
    username_typed  VARCHAR(255)    NULL,
    user_id         CHAR(9)         NULL,
    ip_address      VARCHAR(45)     NOT NULL,
    user_agent      VARCHAR(255)    NULL,
    details         VARCHAR(500)    NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_log_time        (created_at),
    KEY idx_log_event_time  (event_type, created_at),
    KEY idx_log_ip_event    (ip_address, event_type, created_at),
    KEY idx_log_user_time   (user_id, created_at)
) ENGINE=InnoDB;

-- The log is APPEND-ONLY: every UPDATE and DELETE is refused, even from a
-- powerful database account. The application account also has no UPDATE or
-- DELETE permission (database/grants.sql).
DROP TRIGGER IF EXISTS trg_activity_logs_no_update;
DROP TRIGGER IF EXISTS trg_activity_logs_no_delete;

DELIMITER $$

CREATE TRIGGER trg_activity_logs_no_update
BEFORE UPDATE ON activity_logs
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_logs is append-only: UPDATE is not allowed';
END$$

CREATE TRIGGER trg_activity_logs_no_delete
BEFORE DELETE ON activity_logs
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'activity_logs is append-only: DELETE is not allowed';
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- 10. security_flags
--     Findings written by scripts/monitor.php. The UNIQUE key prevents a
--     duplicate flag for the same pattern, target and day.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS security_flags (
    id             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    pattern_code   TINYINT UNSIGNED NOT NULL,                      -- 1..4
    pattern_name   VARCHAR(40)      NOT NULL,
    severity       ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    target         VARCHAR(255)     NOT NULL,
    details        VARCHAR(500)     NULL,
    event_refs     VARCHAR(255)     NULL,                          -- comma-separated activity_logs.id values
    flag_date      DATE             NOT NULL,
    status         ENUM('open','reviewed','dismissed') NOT NULL DEFAULT 'open',
    created_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_flag_once_per_day (pattern_code, target, flag_date),
    KEY idx_flags_date (flag_date),
    CONSTRAINT ck_flags_pattern CHECK (pattern_code BETWEEN 1 AND 4)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. wallet_accounts
--     One simulated wallet per user. Money is DECIMAL, never FLOAT.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wallet_accounts (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    id_number   CHAR(9)       NOT NULL,
    balance     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    currency    CHAR(3)       NOT NULL DEFAULT 'PHP',
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_wallet_user (id_number),
    CONSTRAINT fk_wallet_user
        FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT ck_wallet_non_negative CHECK (balance >= 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 12. transactions
--     Every simulated money movement. reference_no and client_token are
--     UNIQUE, which blocks duplicate form submissions.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS transactions (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    wallet_id     INT UNSIGNED    NOT NULL,
    id_number     CHAR(9)         NOT NULL,
    type          ENUM('salary','transfer','withdrawal','adjustment') NOT NULL,
    direction     ENUM('credit','debit') NOT NULL,
    amount        DECIMAL(12,2)   NOT NULL,
    balance_after DECIMAL(12,2)   NOT NULL,
    reference_no  VARCHAR(30)     NOT NULL,
    status        ENUM('completed','pending','failed','cancelled') NOT NULL DEFAULT 'completed',
    description   VARCHAR(255)    NOT NULL,
    recipient     VARCHAR(120)    NULL,
    client_token  CHAR(64)        NULL,
    created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_transaction_reference (reference_no),
    UNIQUE KEY uq_transaction_client_token (client_token),
    KEY idx_transaction_user_time (id_number, created_at),
    KEY idx_transaction_wallet (wallet_id, created_at),
    CONSTRAINT fk_transaction_wallet
        FOREIGN KEY (wallet_id) REFERENCES wallet_accounts (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_transaction_user
        FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT ck_transaction_amount CHECK (amount > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 13. salary_history
--     Salary credits. Only the owner may read their rows.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS salary_history (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_number      CHAR(9)         NOT NULL,
    reference_no   VARCHAR(30)     NOT NULL,
    period_start   DATE            NOT NULL,
    period_end     DATE            NOT NULL,
    amount         DECIMAL(12,2)   NOT NULL,
    credited_at    DATETIME        NULL,
    status         ENUM('credited','pending') NOT NULL DEFAULT 'credited',
    transaction_id BIGINT UNSIGNED NULL,
    created_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_salary_reference (reference_no),
    KEY idx_salary_user_time (id_number, credited_at),
    CONSTRAINT fk_salary_user
        FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_salary_transaction
        FOREIGN KEY (transaction_id) REFERENCES transactions (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT ck_salary_amount CHECK (amount > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 14. linked_accounts
--     Linked GCash account. The number is encrypted at rest and only the
--     last four digits are stored in clear for display.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS linked_accounts (
    id                       INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_number                CHAR(9)      NOT NULL,
    provider                 ENUM('gcash') NOT NULL DEFAULT 'gcash',
    account_number_encrypted VARCHAR(255) NOT NULL,
    account_number_last4     CHAR(4)      NOT NULL,
    account_name             VARCHAR(100) NOT NULL,
    status                   ENUM('active','unlinked') NOT NULL DEFAULT 'active',
    linked_at                DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    unlinked_at              DATETIME      NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_linked_user_provider (id_number, provider),
    CONSTRAINT fk_linked_user
        FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 15. withdrawal_requests
--     A withdrawal holds the amount immediately (deducted from the
--     wallet) so the same balance cannot be spent twice.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS withdrawal_requests (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_number      CHAR(9)         NOT NULL,
    reference_no   VARCHAR(30)     NOT NULL,
    amount         DECIMAL(12,2)   NOT NULL,
    method         ENUM('bank','cash_pickup') NOT NULL,
    account_details_encrypted VARCHAR(255) NOT NULL,          -- AES-256-GCM
    status         ENUM('pending','approved','completed','rejected','cancelled') NOT NULL DEFAULT 'pending',
    remarks        VARCHAR(255)    NULL,
    requested_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at    DATETIME        NULL,
    reviewed_by    CHAR(9)         NULL,
    transaction_id BIGINT UNSIGNED NULL,

    PRIMARY KEY (id),
    UNIQUE KEY uq_withdrawal_reference (reference_no),
    KEY idx_withdrawal_user_time (id_number, requested_at),
    KEY idx_withdrawal_status (status),
    CONSTRAINT fk_withdrawal_user
        FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_withdrawal_transaction
        FOREIGN KEY (transaction_id) REFERENCES transactions (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT ck_withdrawal_amount CHECK (amount > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 16. notifications
--     Database-backed notifications. Users may only read their own.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_number   CHAR(9)         NOT NULL,
    title       VARCHAR(120)    NOT NULL,
    message     VARCHAR(500)    NOT NULL,
    type        ENUM('transaction','security','system') NOT NULL DEFAULT 'system',
    is_read     TINYINT(1)      NOT NULL DEFAULT 0,
    link        VARCHAR(150)    NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_notification_user (id_number, is_read, created_at),
    CONSTRAINT fk_notification_user
        FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- End of schema. Next: database/grants.sql (least-privilege account).
-- =====================================================================
