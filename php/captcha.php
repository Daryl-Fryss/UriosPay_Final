<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_settings.php';
require_once __DIR__ . '/activity.php';

/**
 * captcha.php (library)
 * ---------------------------------------------------------------------
 * UriosPay uses its own image CAPTCHA drawn with PHP GD. The answer is
 * kept only in the server session as a keyed hash. It is compared on the
 * server, expires after five minutes and is used up after one check.
 * Deleting the image or the JavaScript does not bypass it (protection 3).
 * ---------------------------------------------------------------------
 */

/** Six characters without look-alikes (no I, O, 0 or 1). */
function captcha_new_code(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    $max = strlen($alphabet) - 1;
    for ($i = 0; $i < CAPTCHA_LENGTH; $i++) {
        $code .= $alphabet[random_int(0, $max)];
    }
    return $code;
}

/** Stores a keyed hash of the code in the session. */
function captcha_store(string $code): void
{
    if (empty($_SESSION['captcha_secret']) || !is_string($_SESSION['captcha_secret'])) {
        $_SESSION['captcha_secret'] = bin2hex(random_bytes(32));
    }
    $secret = (string) $_SESSION['captcha_secret'];
    $_SESSION['captcha_state'] = [
        'hash'    => hash_hmac('sha256', strtoupper($code), $secret),
        'expires' => time() + CAPTCHA_EXPIRY_SEC,
    ];
}

/**
 * Checks the visitor's answer and ALWAYS uses up the stored code.
 * Returns true only for a correct, unexpired answer.
 */
function captcha_verify(?string $input): bool
{
    $state = $_SESSION['captcha_state'] ?? null;
    $secret = $_SESSION['captcha_secret'] ?? '';
    unset($_SESSION['captcha_state']);

    if (!is_array($state) || !is_string($secret) || $secret === '') {
        return false;
    }
    if ((int) ($state['expires'] ?? 0) < time()) {
        return false;
    }
    if (!is_string($input) || trim($input) === '') {
        return false;
    }

    $expected = (string) ($state['hash'] ?? '');
    $given = hash_hmac('sha256', strtoupper(trim($input)), $secret);
    return $expected !== '' && hash_equals($expected, $given);
}

/**
 * Page helper: checks the CAPTCHA and records a failure in the audit log.
 * Returns false when the form should be shown again with an error.
 */
function captcha_check(?string $input, string $formName): bool
{
    if (captcha_verify($input)) {
        return true;
    }
    activity_log('CAPTCHA_FAILED', 'CAPTCHA answer was missing, wrong or expired on ' . $formName);
    return false;
}

/** Draws the CAPTCHA PNG. Called only by /captcha.php. */
function captcha_send_image(string $code): void
{
    if (!function_exists('imagecreatetruecolor')) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'CAPTCHA is unavailable.';
        return;
    }

    $width = 232;
    $height = 68;
    $image = imagecreatetruecolor($width, $height);

    $navy = imagecolorallocate($image, 11, 31, 63);
    $gold = imagecolorallocate($image, 212, 169, 74);
    $light = imagecolorallocate($image, 244, 247, 252);

    imagefilledrectangle($image, 0, 0, $width, $height, $light);

    // Soft diagonal bands behind the text.
    for ($i = 0; $i < 7; $i++) {
        $shade = imagecolorallocate($image, random_int(215, 235), random_int(220, 238), random_int(228, 244));
        imageline($image, random_int(-20, $width), 0, random_int(-20, $width), $height, $shade);
    }

    $font = 'C:/Windows/Fonts/arialbd.ttf';
    $useTrueType = is_file($font) && function_exists('imagettftext');

    for ($i = 0; $i < strlen($code); $i++) {
        $char = $code[$i];
        $x = 16 + ($i * 34);
        $y = random_int(38, 52);
        if ($useTrueType) {
            $size = random_int(22, 27);
            $angle = random_int(-16, 12);
            $color = $i % 3 === 1 ? $gold : $navy;
            imagettftext($image, $size, $angle, $x, $y, $color, $font, $char);
        } else {
            $color = $i % 3 === 1 ? $gold : $navy;
            imagestring($image, 5, $x, random_int(22, 40), $char, $color);
        }
    }

    // Noise dots and two crossing lines.
    for ($i = 0; $i < 90; $i++) {
        $dot = imagecolorallocate($image, random_int(130, 200), random_int(140, 200), random_int(150, 210));
        imagesetpixel($image, random_int(0, $width - 1), random_int(0, $height - 1), $dot);
    }
    for ($i = 0; $i < 3; $i++) {
        $line = imagecolorallocate($image, random_int(140, 190), random_int(150, 195), random_int(160, 210));
        imageline($image, 0, random_int(0, $height), $width, random_int(0, $height), $line);
    }

    imagerectangle($image, 0, 0, $width - 1, $height - 1, $navy);

    header('Content-Type: image/png');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    imagepng($image);
    imagedestroy($image);
}
