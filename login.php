<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

// An expired-session landing must show the login form even if a race left a
// valid session behind. Destroying it here keeps the message and the state
// consistent.
if (isset($_GET['expired'])) {
    destroy_session_data();
    start_secure_session();
}

require_guest();

/**
 * login.php
 * ---------------------------------------------------------------------
 * Two-step sign-in:
 *   1. username + password + CAPTCHA
 *   2. e-mail OTP  -> only then is the session created
 *
 * The same message is used for a wrong username and a wrong password.
 * Progressive lockout and the global per-IP block are enforced here on
 * the server, not by JavaScript (protection 4 and 5).
 * ---------------------------------------------------------------------
 */

const DUMMY_PASSWORD_HASH = '$2y$12$nNJyvCdwjvuSGHWs8hXNP.hs7.6KjuLfAoh9Y9DNgLJOacTPH9X4S';

$error = '';
$usernameOld = (string) ($_SESSION['login_last_username'] ?? '');
$ip = client_ip();
$ipBlocked = ip_active_block($ip);
$pageMessage = '';

if (isset($_GET['expired'])) {
    $idleSeconds = (int) get_str('idle', (string) NORMAL_IDLE_TIMEOUT_SECONDS);
    $idleSeconds = max(1, min(86400, $idleSeconds));
    $pageMessage = idle_message_for_seconds($idleSeconds);
} elseif (isset($_GET['required'])) {
    $pageMessage = 'Please log in to continue.';
} elseif (isset($_GET['logout'])) {
    $pageMessage = 'You have been logged out.';
}

if (isset($_GET['verified'])) {
    flash('success', 'Your account is verified. Log in with your username and password.');
}
if (isset($_GET['changed'])) {
    flash('success', 'Password changed successfully. Sign in with your new password.');
}

/** The display state used by the Forgot Password link and countdown. */
function login_page_state(): array
{
    $username = (string) ($_SESSION['login_last_username'] ?? '');
    $displayFor = (string) ($_SESSION['login_fail_display_for'] ?? '');
    $displayFailures = $displayFor !== '' && $displayFor === $username
        ? (int) ($_SESSION['login_fail_display'] ?? 0)
        : 0;
    $row = $username !== '' ? lockout_get($username) : ['consecutive_failures' => 0, 'locked_until' => null];
    $dbFailures = (int) ($row['consecutive_failures'] ?? 0);
    $failures = $dbFailures > 0 ? max($displayFailures, $dbFailures) : 0;
    $remaining = $username !== '' ? lockout_remaining($username) : 0;
    $until = 0;
    if ($remaining > 0) {
        $until = time() + $remaining;
    }
    return [
        'failures' => $failures,
        'remaining' => $remaining,
        'until' => $until,
        'show_forgot' => $failures >= FORGOT_AFTER_FAILURES,
    ];
}

if (is_post()) {
    csrf_require('login');

    $username = post_str('username');
    $password = (string) ($_POST['password'] ?? '');
    $usernameOld = $username;

    if ($ipBlocked !== null) {
        $error = 'Too many failed attempts from your network. Please try again after '
            . pht((string) $ipBlocked['blocked_until'], 'g:i A') . '.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } elseif (!captcha_check(post_str('captcha'), 'log-in')) {
        // Design decision: a failed CAPTCHA is not an authentication failure.
        $error = 'CAPTCHA verification failed. Please try the new code.';
    } else {
        $locked = lockout_remaining($username);
        if ($locked > 0) {
            // Show the lockout banner once, with the countdown, instead of
            // duplicating the same message in the alert above the form.
            $_SESSION['login_last_username'] = $username;
            $_SESSION['login_fail_display_for'] = $username;
            $error = '';
        } else {
            $stmt = db()->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch() ?: null;

            $hash = $user ? (string) $user['password_hash'] : DUMMY_PASSWORD_HASH;
            $passwordOk = verify_password($password, $hash);

            if (!$user || !$passwordOk) {
                // One message for every credential failure (protection 4).
                $error = 'Invalid username or password.';
                record_login_attempt($username, $user['id_number'] ?? null, false, 'invalid_credentials');
                activity_log('LOGIN_FAILED', 'Invalid username or password', $username, $user['id_number'] ?? null);
                lockout_apply_failure($username, $user);
                ip_register_failure($ip);

                if ((string) ($_SESSION['login_fail_display_for'] ?? '') !== $username) {
                    $_SESSION['login_fail_display'] = 0;
                }
                $_SESSION['login_fail_display'] = (int) ($_SESSION['login_fail_display'] ?? 0) + 1;
                $_SESSION['login_fail_display_for'] = $username;
                $_SESSION['login_last_username'] = $username;

                $state = login_page_state();
                if ($state['remaining'] > 0) {
                    // The lockout banner below already shows the count, tier
                    // and countdown. Do not repeat it in the alert above.
                    $error = '';
                }
            } elseif ($user['status'] === 'pending') {
                // The password was correct, so this is not enumeration: the
                // account simply still needs its registration OTP.
                $_SESSION['pending_otp'] = [
                    'id' => $user['id_number'],
                    'purpose' => 'register',
                    'email' => $user['email'],
                    'created' => time(),
                ];
                flash('warning', 'Your account still needs e-mail verification. Enter the code or request a new one.');
                redirect('verify_otp.php');
            } elseif ($user['status'] !== 'active') {
                $error = 'This account is not active. Please contact the school administrator.';
                activity_log('LOGIN_FAILED', 'Inactive account attempted to sign in', $username, $user['id_number']);
                record_login_attempt($username, $user['id_number'], false, 'inactive_account');
            } else {
                // Password is correct. Do NOT create the session yet.
                session_regenerate_id(true);
                $_SESSION['pending_otp'] = [
                    'id' => $user['id_number'],
                    'purpose' => 'login',
                    'email' => $user['email'],
                    'created' => time(),
                ];

                $issued = otp_issue((string) $user['id_number'], 'login');
                if (!$issued['ok']) {
                    unset($_SESSION['pending_otp']);
                    $error = (string) ($issued['error'] ?? 'A log-in code could not be created. Please try again.');
                } else {
                    $sent = send_otp_email($user, 'login', (string) $issued['code'], (string) $issued['expires_at']);
                    if ($sent) {
                        activity_log('OTP_SENT', 'Log-in OTP e-mailed', (string) $user['username'], (string) $user['id_number']);
                        $_SESSION['login_last_username'] = $username;
                        flash('success', 'Enter the 6-digit code sent to ' . mask_email((string) $user['email']) . '.');
                    } else {
                        activity_log('OTP_SEND_FAILED', 'Log-in OTP could not be delivered', (string) $user['username'], (string) $user['id_number']);
                        flash('warning', 'The code could not be e-mailed right now. Use “Resend code” on the next page.');
                    }
                    redirect('verify_otp.php');
                }
            }
        }
    }
}

$state = login_page_state();
if ($state['show_forgot'] === false && $state['failures'] >= FORGOT_AFTER_FAILURES) {
    $state['show_forgot'] = true;
}
$nextLockout = lockout_next_step($state['failures']);

layout_start('Log in', [
    'layout' => 'auth',
    'hero_title' => 'Welcome back to your salary wallet.',
]);
?>

<?php if ($ipBlocked !== null): ?>
    <div class="lockout-banner" role="alert">
        <?= icon_svg('lock') ?>
        <div>
            <strong>Network temporarily blocked</strong>
            <span>Too many attempts were made from this connection. Access returns at
                <?= e(pht((string) $ipBlocked['blocked_until'], 'g:i A, M j, Y')) ?>.</span>
        </div>
    </div>
<?php endif; ?>

<h2>Sign in</h2>
<p class="muted">Use your UriosPay username and password.</p>

<?php if ($pageMessage !== ''): ?>
    <div class="alert alert--error" role="alert"><?= icon_svg('alert', 'icon alert__icon') ?><p><?= e($pageMessage) ?></p></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert alert--error" role="alert"><?= icon_svg('alert', 'icon alert__icon') ?><p><?= e($error) ?></p></div>
<?php endif; ?>

<?php if ($state['remaining'] > 0): ?>
    <div class="lockout-banner" data-lockout-until="<?= e((string) $state['until']) ?>">
        <?= icon_svg('lock') ?>
        <div>
            <strong>Too many failed attempts: <?= e((string) $state['failures']) ?></strong>
            <span>Log-in resumes in <span class="countdown" data-lockout-countdown><?= e((string) $state['remaining']) ?>s</span>.</span>
        </div>
    </div>
<?php elseif ($state['failures'] > 0): ?>
    <div class="notice lockout-progress">
        <?= icon_svg('lock') ?>
        <p>Failed attempts: <strong><?= e((string) $state['failures']) ?></strong>.
            <?= e((string) $nextLockout['remaining']) ?> more failed
            <?= $nextLockout['remaining'] === 1 ? 'attempt' : 'attempts' ?>
            will lock the account for <?= e((string) $nextLockout['seconds']) ?> seconds.</p>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('login.php')) ?>" autocomplete="on">
    <?= csrf_field() ?>
    <div class="stack-sm">
        <div class="field">
            <label for="username">Username <span class="req">*</span></label>
            <input type="text" id="username" name="username" maxlength="20" value="<?= e($usernameOld) ?>"
                   required autocomplete="username" spellcheck="false" autofocus>
        </div>
        <div class="field">
            <label for="password">Password <span class="req">*</span></label>
            <div class="input-group">
                <input type="password" id="password" name="password" maxlength="64" required autocomplete="current-password">
                <button type="button" class="input-group__button" data-toggle-password data-target="password"
                        aria-label="Show password" aria-pressed="false"><?= icon_svg('eye') ?></button>
            </div>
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

    <div class="row row--between mt-2 mb-2">
        <?php if ($state['show_forgot']): ?>
            <a class="btn-link" href="<?= e(url('forgot_password.php')) ?>">Forgot Password? Reset Here</a>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary btn-block" data-lockout-disable
            <?= $state['remaining'] > 0 || $ipBlocked !== null ? 'disabled' : '' ?>>
        Log in <?= icon_svg('arrow') ?>
    </button>

    <p class="auth-footer-note">
        Don’t have an account? <a href="<?= e(url('register.php')) ?>"<?= $state['remaining'] > 0 ? ' class="is-disabled" data-lockout-disable aria-disabled="true"' : '' ?>>Please register here</a>
    </p>
</form>

<?php layout_end_auth(); ?>
