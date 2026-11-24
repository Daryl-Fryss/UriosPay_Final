<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

require_guest();

/**
 * forgot_password.php
 * ---------------------------------------------------------------------
 * Step 1: username + CAPTCHA
 * Step 2: one registered security question, answer + re-enter
 * Step 3: e-mail OTP (verify_otp.php)
 * Step 4: change_password.php (only when the session proves step 3)
 *
 * An unknown username sees the same screens with decoy questions and the
 * same messages. It never says "no such user" (protection 4).
 * ---------------------------------------------------------------------
 */

$stage = (string) ($_SESSION['reset_stage'] ?? 'identify');
$username = (string) ($_SESSION['reset_username'] ?? '');
$userId = $_SESSION['reset_user_id'] ?? null;
$userId = is_string($userId) ? $userId : null;
$questions = $_SESSION['reset_questions'] ?? [];
$questions = is_array($questions) ? array_map('intval', $questions) : [];
$error = '';
$ip = client_ip();
$ipBlocked = ip_active_block($ip);

if ($stage === 'otp') {
    redirect('verify_otp.php');
}
if ($stage === 'verified' && !empty($_SESSION['reset_verified'])) {
    redirect('change_password.php?mode=reset');
}

// Cancel and start over.
if (is_post() && post_str('action') === 'cancel') {
    csrf_require('cancel password reset');
    unset($_SESSION['reset_stage'], $_SESSION['reset_username'], $_SESSION['reset_user_id'], $_SESSION['reset_questions'], $_SESSION['reset_email'], $_SESSION['reset_verified'], $_SESSION['reset_verified_at']);
    flash('info', 'Password recovery was cancelled.');
    redirect('login.php');
}

if (is_post() && post_str('action') === 'identify') {
    csrf_require('forgot password');
    $username = post_str('username');

    if ($ipBlocked !== null) {
        $error = 'Too many failed attempts from your network. Please try again later.';
    } elseif ($username === '') {
        $error = 'Please enter your username.';
    } elseif (!captcha_check(post_str('captcha'), 'forgot password')) {
        $error = 'CAPTCHA verification failed. Please try the new code.';
    } else {
        $locked = lockout_remaining($username);
        if ($locked > 0) {
            $error = 'This account is temporarily locked. Try again in ' . $locked . ' seconds.';
        } else {
            $stmt = db()->prepare("SELECT * FROM users WHERE username = :username AND status = 'active' LIMIT 1");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch() ?: null;

            if ($user) {
                $qStmt = db()->prepare(
                    'SELECT a.question_id, q.question_text
                     FROM security_answers a
                     JOIN security_questions q ON q.id = a.question_id
                     WHERE a.id_number = :id
                     ORDER BY a.question_id'
                );
                $qStmt->execute([':id' => $user['id_number']]);
                $rows = $qStmt->fetchAll();
                $questions = array_map(static fn(array $row): int => (int) $row['question_id'], $rows);
                $userId = (string) $user['id_number'];
                $_SESSION['reset_email'] = (string) $user['email'];
            } else {
                // Decoy questions: the same layout and behaviour as a real account.
                $questions = [1, 4, 6];
                $userId = null;
                $_SESSION['reset_email'] = '';
            }

            $_SESSION['reset_stage'] = 'answer';
            $_SESSION['reset_username'] = $username;
            $_SESSION['reset_user_id'] = $userId;
            $_SESSION['reset_questions'] = $questions;
            activity_log('RESET_REQUESTED', 'Password recovery started', $username, $userId);
            redirect('forgot_password.php');
        }
    }
}

if (is_post() && post_str('action') === 'answer') {
    csrf_require('security answer');
    $username = (string) ($_SESSION['reset_username'] ?? '');
    $selected = (int) post_str('question_id');
    $answer = post_str('answer');
    $answerConfirm = post_str('answer_confirm');

    if ($ipBlocked !== null) {
        $error = 'Too many failed attempts from your network. Please try again later.';
    } elseif ($stage !== 'answer' || $username === '' || $questions === []) {
        $error = 'Your recovery session has expired. Please start again.';
        $stage = 'identify';
    } elseif (lockout_remaining($username) > 0) {
        $error = 'This account is temporarily locked. Try again in ' . lockout_remaining($username) . ' seconds.';
    } elseif (!in_array($selected, $questions, true)) {
        $error = 'Please choose one of the questions shown.';
    } elseif ($answer === '' || $answerConfirm === '') {
        $error = 'Please enter your answer twice.';
    } elseif ($answer !== $answerConfirm) {
        $error = 'Answers do not match.';
    } elseif (($answerFormatError = validate_answer($answer, 'Answer')) !== null) {
        $error = $answerFormatError;
    } else {
        $user = null;
        if ($userId !== null) {
            $stmt = db()->prepare('SELECT * FROM users WHERE id_number = :id LIMIT 1');
            $stmt->execute([':id' => $userId]);
            $user = $stmt->fetch() ?: null;
        }

        $matched = false;
        if ($user !== null) {
            $stmt = db()->prepare(
                'SELECT answer_hash FROM security_answers WHERE id_number = :id AND question_id = :q LIMIT 1'
            );
            $stmt->execute([':id' => $userId, ':q' => $selected]);
            $hash = $stmt->fetchColumn();
            if (is_string($hash) && $hash !== '') {
                $matched = verify_answer($answer, $hash);
            }
        } else {
            // Constant work for an unknown account: compare against a dummy hash.
            verify_password(normalize_answer($answer), '$2y$12$nNJyvCdwjvuSGHWs8hXNP.hs7.6KjuLfAoh9Y9DNgLJOacTPH9X4S');
        }

        if (!$matched) {
            $error = 'Your answer is incorrect.';
            record_login_attempt($username, $userId, false, 'security_answer');
            activity_log('LOGIN_FAILED', 'Wrong password-recovery answer', $username, $userId);
            lockout_apply_failure($username, $user);
            ip_register_failure($ip);
            $remaining = lockout_remaining($username);
            if ($remaining > 0) {
                $error = 'Too many failed attempts. This account is locked for ' . $remaining . ' seconds.';
            }
        } else {
            $issued = otp_issue((string) $userId, 'reset');
            if (!$issued['ok']) {
                $error = (string) ($issued['error'] ?? 'A reset code could not be created. Please try again.');
            } else {
                $sent = send_otp_email($user, 'reset', (string) $issued['code'], (string) $issued['expires_at']);
                if ($sent) {
                    activity_log('OTP_SENT', 'Password reset OTP e-mailed', $username, $userId);
                    flash('success', 'Enter the 6-digit reset code sent to ' . mask_email((string) $user['email']) . '.');
                } else {
                    activity_log('OTP_SEND_FAILED', 'Password reset OTP could not be delivered', $username, $userId);
                    flash('warning', 'The reset code could not be e-mailed right now. Use “Resend code” on the next page.');
                }
                $_SESSION['reset_stage'] = 'otp';
                redirect('verify_otp.php');
            }
        }
    }
}

// Resolve the question texts for the step 2 screen.
$questionTexts = [];
if ($stage === 'answer' && $questions !== []) {
    $placeholders = implode(',', array_fill(0, count($questions), '?'));
    $stmt = db()->prepare('SELECT id, question_text FROM security_questions WHERE id IN (' . $placeholders . ') ORDER BY id');
    $stmt->execute($questions);
    foreach ($stmt->fetchAll() as $row) {
        $questionTexts[(int) $row['id']] = $row['question_text'];
    }
}

$lockedRemaining = $stage === 'answer' && $username !== '' ? lockout_remaining($username) : 0;

layout_start('Forgot Password', [
    'layout' => 'auth',
    'hero_title' => 'Reset your password.',
    'hero_text' => 'Answer your account question and enter the code we e-mail you to continue.',
]);
?>

<h2>Forgot Password</h2>
<p class="muted"><?= $stage === 'answer' ? 'Choose the following question, then enter your answer twice.' : 'Enter your username to begin recovery. We will show the questions on your account.' ?></p>

<?php if ($ipBlocked !== null): ?>
    <div class="lockout-banner" role="alert">
        <?= icon_svg('lock') ?>
        <div><strong>Network temporarily blocked</strong><span>Please try again later.</span></div>
    </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert alert--error" role="alert"><?= icon_svg('alert', 'icon alert__icon') ?><p><?= e($error) ?></p></div>
<?php endif; ?>

<?php if ($lockedRemaining > 0): ?>
    <div class="lockout-banner" data-lockout-until="<?= e((string) (time() + $lockedRemaining)) ?>">
        <?= icon_svg('lock') ?>
        <div><strong>Too many failed attempts</strong>
            <span>Please wait <span class="countdown" data-lockout-countdown><?= e((string) $lockedRemaining) ?>s</span> before trying again.</span></div>
    </div>
<?php endif; ?>

<?php if ($stage === 'answer'): ?>
    <form method="post" action="<?= e(url('forgot_password.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="answer">
        <div class="stack-sm">
            <div class="field">
                <label for="question_id">Choose the following question <span class="req">*</span></label>
                <select id="question_id" name="question_id" required>
                    <option value="">Select your account question</option>
                    <?php foreach ($questions as $qid): ?>
                        <option value="<?= e((string) $qid) ?>"><?= e($questionTexts[$qid] ?? ('Question ' . $qid)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="answer">Your Answer <span class="req">*</span></label>
                <input type="text" id="answer" name="answer" maxlength="50" required autocomplete="off"
                       data-rule="answer" data-label="Answer" data-match="answer_confirm">
                <p class="hint" data-error-for="answer"></p>
            </div>
            <div class="field">
                <label for="answer_confirm">Re-enter Answer <span class="req">*</span></label>
                <input type="text" id="answer_confirm" name="answer_confirm" maxlength="50" required autocomplete="off">
                <p class="hint" data-error-for="answer_confirm"></p>
            </div>
        </div>
        <div class="notice mt-2">
            <?= icon_svg('info') ?>
            <p>Answers may contain letters and spaces only, 2–50 characters.</p>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-block" data-lockout-disable
                    <?= $lockedRemaining > 0 ? 'disabled' : '' ?>>Verify answer <?= icon_svg('arrow') ?></button>
        </div>
    </form>
    <form method="post" action="<?= e(url('forgot_password.php')) ?>" class="mt-2 text-center">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel">
        <button type="submit" class="btn-link">Cancel and return to log in</button>
    </form>
<?php else: ?>
    <form method="post" action="<?= e(url('forgot_password.php')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="identify">
        <div class="stack-sm">
            <div class="field">
                <label for="username">Username <span class="req">*</span></label>
                <input type="text" id="username" name="username" maxlength="20" required autocomplete="username"
                       spellcheck="false" value="<?= e($username) ?>">
            </div>
            <div class="captcha-row">
                <div>
                    <img class="captcha-image" id="captchaImage" src="<?= e(url('captcha.php')) ?>" data-src="<?= e(url('captcha.php')) ?>"
                         alt="CAPTCHA image. Use the refresh button if the characters are unclear." width="232" height="68">
                    <div class="captcha-refresh">
                        <?= icon_svg('refresh', 'icon') ?>
                        <button type="button" class="btn-link" data-captcha-refresh data-target="captchaImage" data-field="captcha">Get a new code</button>
                    </div>
                </div>
                <div class="field">
                    <label for="captcha">Type the characters shown <span class="req">*</span></label>
                    <input type="text" id="captcha" name="captcha" maxlength="6" autocomplete="off" required>
                </div>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary btn-block" data-lockout-disable>Continue <?= icon_svg('arrow') ?></button>
        </div>
    </form>
<?php endif; ?>

<p class="auth-footer-note">Remembered it? <a href="<?= e(url('login.php')) ?>">Return to log in</a>.</p>

<?php layout_end_auth(); ?>
