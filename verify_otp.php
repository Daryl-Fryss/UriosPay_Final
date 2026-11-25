<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

require_guest();

/**
 * verify_otp.php
 * ---------------------------------------------------------------------
 * The single OTP step for registration, log-in and password reset.
 * The page cannot be reached without the matching server-side session
 * state created by the previous step, so typing the URL directly does
 * not skip anything (handout Sec. 6.2).
 * ---------------------------------------------------------------------
 */

$pending = $_SESSION['pending_otp'] ?? null;
$resetStage = $_SESSION['reset_stage'] ?? '';

// The reset flow has priority if it has reached its OTP step.
if ($resetStage === 'otp') {
    $pending = [
        'id' => $_SESSION['reset_user_id'] ?? null,
        'purpose' => 'reset',
        'email' => $_SESSION['reset_email'] ?? '',
        'created' => time(),
    ];
}

if (!is_array($pending) || !in_array($pending['purpose'] ?? '', ['register', 'login', 'reset'], true)) {
    flash('error', 'Please start the verification step again.');
    redirect('login.php');
}

$purpose = (string) $pending['purpose'];
$idNumber = $pending['id'] ?? null;
$idNumber = is_string($idNumber) ? $idNumber : null;

$user = null;
if ($idNumber !== null) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id_number = :id LIMIT 1');
    $stmt->execute([':id' => $idNumber]);
    $user = $stmt->fetch() ?: null;
}

$maskedEmail = $user ? mask_email((string) $user['email']) : ($pending['email'] !== '' ? mask_email((string) $pending['email']) : 'your registered email');

$error = '';

if (is_post()) {
    csrf_require('otp verification');
    $action = post_str('action', 'verify');
    $ipBlock = ip_active_block(client_ip());

    if ($ipBlock !== null) {
        if ($action === 'resend') {
            flash('error', 'Too many failed attempts from your network. Please try again later.');
            redirect('verify_otp.php');
        }
        $error = 'Too many failed attempts from your network. Please try again after '
            . pht((string) $ipBlock['blocked_until'], 'g:i A') . '.';
    } elseif ($action === 'resend') {
        if ($idNumber === null) {
            // Unknown account in the reset flow: behave exactly like a real one.
            flash('success', 'If the details match our records, a new code has been sent.');
            redirect('verify_otp.php');
        }
        $issued = otp_issue($idNumber, $purpose);
        if (!$issued['ok']) {
            flash('error', (string) ($issued['error'] ?? 'A new code could not be created.'));
            redirect('verify_otp.php');
        }
        $sent = $user !== null
            ? send_otp_email($user, $purpose, (string) $issued['code'], (string) $issued['expires_at'])
            : false;
        if ($sent) {
            activity_log('OTP_SENT', 'Resent ' . $purpose . ' OTP', $user['username'] ?? null, $idNumber);
            flash('success', 'A new code has been sent to ' . $maskedEmail . '.');
        } else {
            activity_log('OTP_SEND_FAILED', 'Resent ' . $purpose . ' OTP could not be delivered', $user['username'] ?? null, $idNumber);
            flash('warning', 'The e-mail could not be sent right now. Please try again in a moment.');
        }
        redirect('verify_otp.php');
    }

    if ($ipBlock === null) {
        $code = post_str('otp');
        if ($idNumber === null) {
            activity_log('OTP_FAILED', 'Reset OTP submitted for an unknown account');
            $error = 'Incorrect verification code.';
        } elseif (!in_array($purpose, ['register', 'login', 'reset'], true)) {
            $error = 'This verification step is invalid. Please start again.';
        } else {
            $result = otp_verify($idNumber, $purpose, $code);
        if (!$result['ok']) {
            $error = (string) ($result['error'] ?? 'Incorrect verification code.');
        } else {
            if ($purpose === 'register') {
                try {
                    $pdo = db();
                    $pdo->beginTransaction();
                    $update = $pdo->prepare("UPDATE users SET status = 'active', email_verified_at = NOW() WHERE id_number = :id AND status = 'pending'");
                    $update->execute([':id' => $idNumber]);
                    $pdo->commit();
                } catch (Throwable $e) {
                    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
                    private_log('Account activation failed: ' . $e->getMessage());
                    $error = 'Your e-mail was verified, but the account could not be activated. Contact the administrator.';
                }

                if ($error === '') {
                    activity_log('ACCOUNT_VERIFIED', 'Registration OTP accepted; account activated', $user['username'] ?? null, $idNumber);
                    if ($user !== null) {
                        $ready = wallet_create_for_user($idNumber);
                        if ($ready) {
                            notify($idNumber, 'Welcome to UriosPay', 'Your account is verified. You can now access your wallet.', 'system', 'dashboard.php');
                        }
                    }
                    unset($_SESSION['pending_otp']);
                    flash('success', 'Your account is verified. You can now log in with your username and password.');
                    redirect('login.php?verified=1');
                }
            } elseif ($purpose === 'login') {
                if ($user === null || $user['status'] !== 'active') {
                    unset($_SESSION['pending_otp']);
                    flash('error', 'This account is not active. Please register or verify your e-mail first.');
                    redirect('login.php');
                }
                login_session($user);
                record_login_attempt((string) $user['username'], (string) $user['id_number'], true, null);
                lockout_clear((string) $user['username']);
                unset($_SESSION['pending_otp'], $_SESSION['login_fail_display'], $_SESSION['login_last_username']);
                flash('success', 'Welcome back, ' . $user['first_name'] . '.');
                redirect('dashboard.php');
            } else { // reset
                $_SESSION['reset_verified'] = true;
                $_SESSION['reset_verified_at'] = time();
                $_SESSION['reset_stage'] = 'verified';
                unset($_SESSION['pending_otp'], $_SESSION['reset_email']);
                redirect('change_password.php?mode=reset');
            }
        }
    }
    }
}

$resendState = ['wait' => 0, 'remaining' => 0, 'total' => 0];
if ($idNumber !== null) {
    $resendState = otp_resend_state($idNumber, $purpose);
}

$titles = [
    'register' => ['Verify your e-mail', 'We sent a 6-digit code to your inbox. Enter it below to activate your account.'],
    'login' => ['One more step', 'Enter the 6-digit code sent to your registered e-mail to finish signing in.'],
    'reset' => ['Confirm the reset', 'Enter the 6-digit code sent to your registered e-mail to continue to the password form.'],
];

layout_start('Verification code', ['layout' => 'auth', 'hero_title' => 'Check your e-mail.', 'hero_text' => 'Enter the six-digit code we sent so we can finish setting up your account.']);
?>

<div class="text-center mb-2">
    <span class="pill pill--gold"><?= icon_svg('mail') ?> E-mail verification</span>
</div>
<h2 class="text-center"><?= e($titles[$purpose][0]) ?></h2>
<p class="muted text-center"><?= e($titles[$purpose][1]) ?></p>

<div class="notice mb-2">
    <?= icon_svg('info') ?>
    <p>Code sent to <strong><?= e($maskedEmail) ?></strong>. It expires in <?= OTP_EXPIRY_MINUTES ?> minutes.</p>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert--error" role="alert"><?= icon_svg('alert', 'icon alert__icon') ?><p><?= e($error) ?></p></div>
<?php endif; ?>

<form method="post" action="<?= e(url('verify_otp.php')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="verify">
    <div class="field">
        <label for="otp" class="text-center">6-digit verification code <span class="req">*</span></label>
        <input type="text" id="otp" name="otp" class="otp-code-input" inputmode="numeric" pattern="[0-9]{6}"
               maxlength="6" autocomplete="one-time-code" required autofocus>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Verify and continue <?= icon_svg('arrow') ?></button>
</form>

<form method="post" action="<?= e(url('verify_otp.php')) ?>" class="mt-2 text-center" data-allow-resubmit>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="resend">
    <p class="muted small mb-1">Didn’t receive it? Check spam, then request another code.</p>
    <button type="submit" class="btn-link" data-resend-button data-wait="<?= e((string) $resendState['wait']) ?>"<?= $resendState['wait'] > 0 ? ' disabled' : '' ?>>
        <?= $resendState['wait'] > 0 ? 'Resend available in ' . e((string) $resendState['wait']) . 's' : 'Resend code' ?>
    </button>
</form>

<p class="auth-footer-note">Wrong e-mail or need to start over?
    <a href="<?= e(url('login.php')) ?>">Return to log in</a>.
</p>

<?php layout_end_auth(); ?>
