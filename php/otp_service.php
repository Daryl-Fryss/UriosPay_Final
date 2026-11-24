<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/crypto.php';
require_once __DIR__ . '/activity.php';
require_once __DIR__ . '/seed_settings.php';

/**
 * otp_service.php
 * ---------------------------------------------------------------------
 * One-time passwords for registration, log-in and password reset.
 * Only a bcrypt hash is stored. Rules (handout Sec. 6):
 *   - six digits from random_int()
 *   - expire after 5 minutes
 *   - three wrong entries cancel the code
 *   - single use; a new code cancels the previous one
 *   - 60-second resend cooldown, at most 3 resends per 15 minutes
 * ---------------------------------------------------------------------
 */

function otp_purpose_is_valid(string $purpose): bool
{
    return in_array($purpose, ['register', 'login', 'reset', 'change_email'], true);
}

/**
 * Creates a new OTP and returns its plain code so the caller can e-mail it.
 * The plain code is NEVER stored or logged.
 *
 * @return array{ok:bool, code?:string, expires_at?:string, expires_label?:string, error?:string, wait?:int}
 */
function otp_issue(string $idNumber, string $purpose): array
{
    if (!otp_purpose_is_valid($purpose)) {
        return ['ok' => false, 'error' => 'Invalid verification purpose.'];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();

        // Lock this user's OTP rows for the purpose so two tabs cannot both pass the limits.
        // MariaDB does not accept a placeholder inside INTERVAL, so the constant is
        // cast to an integer and placed directly in the SQL string.
        $window = (int) OTP_RESEND_WINDOW_MIN;
        $countStmt = $pdo->prepare(
            'SELECT COUNT(*) AS total,
                    MIN(TIMESTAMPDIFF(SECOND, created_at, NOW())) AS newest_age
             FROM otp_codes
             WHERE id_number = :id AND purpose = :purpose
               AND created_at >= (NOW() - INTERVAL ' . $window . ' MINUTE)
             FOR UPDATE'
        );
        $countStmt->execute([':id' => $idNumber, ':purpose' => $purpose]);
        $stats = $countStmt->fetch() ?: ['total' => 0, 'newest_age' => null];

        $total = (int) $stats['total'];
        $newestAge = $stats['newest_age'] === null ? null : (int) $stats['newest_age'];

        if ($newestAge !== null && $newestAge < OTP_RESEND_COOLDOWN_SEC) {
            $wait = OTP_RESEND_COOLDOWN_SEC - $newestAge;
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Please wait ' . $wait . ' seconds before requesting another code.', 'wait' => $wait];
        }

        if ($total >= 1 + OTP_MAX_RESENDS) {
            $pdo->rollBack();
            return ['ok' => false, 'error' => 'Too many codes requested for this account. Please try again in a few minutes.'];
        }

        // A new code cancels every previous active code for this purpose.
        $cancel = $pdo->prepare(
            "UPDATE otp_codes SET status = 'cancelled'
             WHERE id_number = :id AND purpose = :purpose AND status = 'active'"
        );
        $cancel->execute([':id' => $idNumber, ':purpose' => $purpose]);

        $code = str_pad((string) random_int(0, 999999), OTP_LENGTH, '0', STR_PAD_LEFT);
        $expires = date('Y-m-d H:i:s', time() + (OTP_EXPIRY_MINUTES * 60));

        $insert = $pdo->prepare(
            "INSERT INTO otp_codes (id_number, purpose, code_hash, expires_at, attempts, status, created_at)
             VALUES (:id, :purpose, :hash, :expires, 0, 'active', NOW())"
        );
        $insert->execute([
            ':id'      => $idNumber,
            ':purpose' => $purpose,
            ':hash'    => hash_otp($code),
            ':expires' => $expires,
        ]);

        $pdo->commit();

        return [
            'ok'            => true,
            'code'          => $code,
            'expires_at'    => $expires,
            'expires_label' => pht($expires, 'g:i A, M j, Y'),
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        private_log('otp_issue failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'We could not create a verification code right now. Please try again.'];
    }
}

/**
 * Checks a submitted OTP and updates the row atomically.
 *
 * @return array{ok:bool, error?:string, cancelled?:bool}
 */
function otp_verify(string $idNumber, string $purpose, string $code): array
{
    $code = preg_replace('/\D/', '', $code) ?? '';
    if (strlen($code) !== OTP_LENGTH) {
        activity_log('OTP_FAILED', 'Malformed OTP submitted for ' . $purpose, null, $idNumber);
        return ['ok' => false, 'error' => 'Please enter the complete ' . OTP_LENGTH . '-digit code.'];
    }

    $pdo = db();
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT * FROM otp_codes
             WHERE id_number = :id AND purpose = :purpose AND status = 'active'
             ORDER BY id DESC LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([':id' => $idNumber, ':purpose' => $purpose]);
        $row = $stmt->fetch();

        if (!$row) {
            $pdo->rollBack();
            activity_log('OTP_FAILED', 'No active OTP for ' . $purpose, null, $idNumber);
            return ['ok' => false, 'error' => 'This verification code is invalid, expired or already used. Request a new code.'];
        }

        if (strtotime((string) $row['expires_at']) < time()) {
            $cancel = $pdo->prepare("UPDATE otp_codes SET status = 'cancelled' WHERE id = :id");
            $cancel->execute([':id' => $row['id']]);
            $pdo->commit();
            activity_log('OTP_FAILED', 'Expired OTP entered for ' . $purpose, null, $idNumber);
            return ['ok' => false, 'error' => 'This verification code has expired. Request a new code.', 'cancelled' => true];
        }

        if ((int) $row['attempts'] >= OTP_MAX_WRONG_ENTRIES) {
            $cancel = $pdo->prepare("UPDATE otp_codes SET status = 'cancelled' WHERE id = :id");
            $cancel->execute([':id' => $row['id']]);
            $pdo->commit();
            activity_log('OTP_FAILED', 'OTP already cancelled after too many wrong entries', null, $idNumber);
            return ['ok' => false, 'error' => 'This code was cancelled after three wrong entries. Request a new code.', 'cancelled' => true];
        }

        if (!verify_otp_hash($code, (string) $row['code_hash'])) {
            $attempts = (int) $row['attempts'] + 1;
            $status = $attempts >= OTP_MAX_WRONG_ENTRIES ? 'cancelled' : 'active';
            $update = $pdo->prepare('UPDATE otp_codes SET attempts = :attempts, status = :status WHERE id = :id');
            $update->execute([':attempts' => $attempts, ':status' => $status, ':id' => $row['id']]);
            $pdo->commit();

            activity_log('OTP_FAILED', 'Wrong OTP entered (attempt ' . $attempts . ' of ' . OTP_MAX_WRONG_ENTRIES . ') for ' . $purpose, null, $idNumber);

            if ($status === 'cancelled') {
                return ['ok' => false, 'error' => 'Three wrong entries. This code is now cancelled; request a new one.', 'cancelled' => true];
            }
            $left = OTP_MAX_WRONG_ENTRIES - $attempts;
            return ['ok' => false, 'error' => 'Incorrect verification code. ' . $left . ' attempt' . ($left === 1 ? '' : 's') . ' remaining.'];
        }

        $mark = $pdo->prepare("UPDATE otp_codes SET status = 'used', used_at = NOW() WHERE id = :id");
        $mark->execute([':id' => $row['id']]);
        $pdo->commit();

        activity_log('OTP_VERIFIED', 'OTP accepted for ' . $purpose, null, $idNumber);
        return ['ok' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        private_log('otp_verify failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'We could not verify the code right now. Please try again.'];
    }
}

/**
 * Seconds until another resend is allowed and how many resends remain in
 * the rolling 15-minute window.
 *
 * @return array{wait:int, remaining:int, total:int}
 */
function otp_resend_state(string $idNumber, string $purpose): array
{
    try {
        $stmt = db()->prepare(
            'SELECT COUNT(*) AS total, MIN(TIMESTAMPDIFF(SECOND, created_at, NOW())) AS newest_age
             FROM otp_codes
             WHERE id_number = :id AND purpose = :purpose
               AND created_at >= (NOW() - INTERVAL ' . (int) OTP_RESEND_WINDOW_MIN . ' MINUTE)'
        );
        $stmt->execute([':id' => $idNumber, ':purpose' => $purpose]);
        $row = $stmt->fetch() ?: ['total' => 0, 'newest_age' => null];
        $total = (int) $row['total'];
        $age = $row['newest_age'] === null ? null : (int) $row['newest_age'];
        $wait = $age === null ? 0 : max(0, OTP_RESEND_COOLDOWN_SEC - $age);
        return [
            'wait'      => $wait,
            'remaining' => max(0, OTP_MAX_RESENDS - max(0, $total - 1)),
            'total'     => $total,
        ];
    } catch (Throwable $e) {
        private_log('otp_resend_state failed: ' . $e->getMessage());
        return ['wait' => 0, 'remaining' => 0, 'total' => 0];
    }
}
