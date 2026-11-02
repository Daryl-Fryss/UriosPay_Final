-- =====================================================================
-- UriosPay database - LEAST-PRIVILEGE permissions for the app user
-- Run this THIRD, after schema.sql and schema_security.sql.
--
-- BEFORE running this file, create the user in phpMyAdmin:
--   phpMyAdmin -> User accounts -> Add user account
--     User name : uriospay_app
--     Host name : Local  (localhost)
--     Password  : choose a strong one (it goes only into your real config.php)
--     Database for user account: leave "Create database" and
--                                "Grant all privileges" UNCHECKED
--     Global privileges: tick NOTHING
-- The password is typed in phpMyAdmin only, so it never appears in a file
-- that could be committed to Git.
--
-- Each line gives the app user ONLY what the code needs. If a later feature
-- needs more, add it deliberately and explain it in Design Decisions.
-- =====================================================================

USE uriospay;

GRANT SELECT, INSERT, UPDATE         ON uriospay.users             TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT                 ON uriospay.auth_answers      TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT, UPDATE         ON uriospay.otps              TO 'uriospay_app'@'localhost';

-- The audit log: INSERT and SELECT only. No UPDATE, no DELETE (protection 9).
GRANT SELECT, INSERT                 ON uriospay.activity_log      TO 'uriospay_app'@'localhost';

GRANT SELECT, INSERT                 ON uriospay.security_flags    TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT                 ON uriospay.password_history  TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT, UPDATE         ON uriospay.ip_blocks         TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON uriospay.login_lockouts    TO 'uriospay_app'@'localhost';

FLUSH PRIVILEGES;
