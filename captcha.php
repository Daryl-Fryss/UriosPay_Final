<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';

/**
 * captcha.php
 * Draws a fresh image CAPTCHA and stores only a keyed hash in the session.
 * A new image is generated for every request, so every failed attempt gets
 * a new challenge.
 */

$code = captcha_new_code();
captcha_store($code);
captcha_send_image($code);
