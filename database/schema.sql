-- =====================================================================
-- UriosPay database - PART 1 of 2: database, users, authentication answers
-- Run this FIRST, then database/schema_security.sql.
-- Works on the MariaDB / MySQL that ships with XAMPP.
--
-- Seed note: column sizes below follow my seed (D1 = 3, D2 = 1):
--   username max 17, name fields max 21. If the seed ever changes, these
--   sizes and the CHECK rules must change with it.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS uriospay
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE uriospay;

-- ---------------------------------------------------------------------
-- users
-- ID Number is the PRIMARY KEY (handout 4.4).
-- Username and email are UNIQUE. The collation is case-insensitive, so
-- "Daryl01" and "daryl01" count as the same username.
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id_number           CHAR(9)         NOT NULL,                 -- xxxx-xxxx
    first_name          VARCHAR(21)     NOT NULL,
    middle_name         VARCHAR(21)     NULL,
    family_name         VARCHAR(21)     NOT NULL,
    name_extension      VARCHAR(21)     NULL,                     -- Jr., Sr. or the typed "Other" value
    birthdate           DATE            NOT NULL,                 -- age is calculated, never stored

    street              VARCHAR(50)     NOT NULL,                 -- Purok / Street
    barangay            VARCHAR(50)     NOT NULL,
    city                VARCHAR(50)     NOT NULL,                 -- Municipality / City
    province            VARCHAR(50)     NOT NULL,
    country             VARCHAR(60)     NOT NULL,
    zip_code            CHAR(4)         NOT NULL,

    email               VARCHAR(100)    NOT NULL,                 -- stored in lowercase
    username            VARCHAR(17)     NOT NULL,
    password_hash       VARCHAR(255)    NOT NULL,                 -- password_hash() output, never plain text

    role                ENUM('user','admin')     NOT NULL DEFAULT 'user',
    status              ENUM('pending','active') NOT NULL DEFAULT 'pending',  -- 'active' only after the registration OTP

    privacy_consent_at  DATETIME        NOT NULL,                 -- RA 10173 consent date and time
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    verified_at         DATETIME        NULL,

    -- --------------------------------------------------------------
    -- PENDING APPENDIX A: add YOUR approved system fields here, one
    -- column each, before the PRIMARY KEY line. Use the field list from
    -- your signed proposal (docs/system-scope.md section 5).
    -- The field you chose to encrypt (protection 13) gets a VARCHAR(255)
    -- column that stores the encrypted text, not the readable value.
    -- --------------------------------------------------------------

    PRIMARY KEY (id_number),
    UNIQUE KEY uq_users_email    (email),
    UNIQUE KEY uq_users_username (username),

    CONSTRAINT ck_users_id_format CHECK (id_number REGEXP '^[0-9]{4}-[0-9]{4}$'),
    -- BINARY makes the comparison case-sensitive. Without it, the case-insensitive
    -- collation would treat 'A@x.com' and 'a@x.com' as equal and the rule would never fire.
    CONSTRAINT ck_users_email_lc  CHECK (BINARY email = BINARY LOWER(email)),
    CONSTRAINT ck_users_zip       CHECK (zip_code REGEXP '^[0-9]{4}$')
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- auth_answers
-- One row per authentication question. The answer is stored as a HASH
-- (lowercased first), exactly like a password.
-- ---------------------------------------------------------------------
CREATE TABLE auth_answers (
    id           INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    id_number    CHAR(9)          NOT NULL,
    question_no  TINYINT UNSIGNED NOT NULL,                       -- 1 to 8, from the question bank
    answer_hash  VARCHAR(255)     NOT NULL,
    created_at   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_answers_user_question (id_number, question_no), -- one answer per question per user
    CONSTRAINT fk_answers_user
        FOREIGN KEY (id_number) REFERENCES users (id_number)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT ck_answers_question CHECK (question_no BETWEEN 1 AND 8)
) ENGINE=InnoDB;
