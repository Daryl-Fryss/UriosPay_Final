-- =====================================================================
--  UriosPay - least-privilege permissions for the application user
--  Run this AFTER database/schema.sql, as an administrator account
--  (for example root in phpMyAdmin).
--
--  The application must NOT use root. Create the user first in
--  phpMyAdmin > User accounts:
--      User name : uriospay_app
--      Host name : Local (localhost)
--      Password  : a strong password, stored only in the private config
--      Global privileges: none
--      Database-specific privileges: none here; this file grants them.
--
--  The audit log is SELECT + INSERT only. UPDATE and DELETE are also
--  refused by database triggers in schema.sql, so two independent
--  controls protect the evidence trail (handout protection 9 and 11).
-- =====================================================================

USE uriospay;

GRANT SELECT, INSERT, UPDATE, DELETE  ON uriospay.users              TO 'uriospay_app'@'localhost';
GRANT SELECT                          ON uriospay.security_questions TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT, DELETE          ON uriospay.security_answers   TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT, UPDATE          ON uriospay.otp_codes          TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT                  ON uriospay.login_attempts     TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE  ON uriospay.login_lockouts     TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT                  ON uriospay.ip_blocks          TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT                  ON uriospay.password_history   TO 'uriospay_app'@'localhost';

-- Append-only audit trail: no UPDATE, no DELETE.
GRANT SELECT, INSERT                  ON uriospay.activity_logs      TO 'uriospay_app'@'localhost';

GRANT SELECT, INSERT                  ON uriospay.security_flags     TO 'uriospay_app'@'localhost';

GRANT SELECT, INSERT, UPDATE          ON uriospay.wallet_accounts    TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT, UPDATE          ON uriospay.transactions       TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT                  ON uriospay.salary_history     TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT, UPDATE          ON uriospay.linked_accounts    TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT, UPDATE          ON uriospay.withdrawal_requests TO 'uriospay_app'@'localhost';
GRANT SELECT, INSERT, UPDATE          ON uriospay.notifications      TO 'uriospay_app'@'localhost';

-- Remove any global privileges that may have been granted while setting
-- up the account. Table-level grants above remain in force.
REVOKE ALL PRIVILEGES ON *.* FROM 'uriospay_app'@'localhost';
REVOKE GRANT OPTION ON *.* FROM 'uriospay_app'@'localhost';

FLUSH PRIVILEGES;
