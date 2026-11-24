<?php
declare(strict_types=1);

require_once __DIR__ . '/config_loader.php';
require_once __DIR__ . '/helpers.php';

/**
 * crypto.php
 * ---------------------------------------------------------------------
 * HASHING is one-way and is used for passwords, authentication answers
 * and OTP codes, because we only ever need to compare them.
 *
 * ENCRYPTION is reversible and is used for the two fields that must be
 * shown again to their owner: the monthly salary and the linked GCash
 * number (protection 13). AES-256-GCM also authenticates the ciphertext.
 * ---------------------------------------------------------------------
 */

/** The 32-byte AES key from the private config file. */
function encryption_key(): string
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }

    $encoded = (string) config_value('security.encryption_key_base64');
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) !== 32) {
        throw new RuntimeException('The encryption key is missing or is not 32 bytes.');
    }
    $key = $raw;
    return $key;
}

/**
 * Encrypts a value with AES-256-GCM.
 * Output layout: base64( 12-byte IV | 16-byte tag | ciphertext ).
 */
function encrypt_sensitive(string $plain): string
{
    $key = encryption_key();
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
    if ($cipher === false || strlen($tag) !== 16) {
        throw new RuntimeException('Encryption failed.');
    }
    return base64_encode($iv . $tag . $cipher);
}

/** Decrypts a value produced by encrypt_sensitive(). */
function decrypt_sensitive(string $stored): string
{
    $raw = base64_decode($stored, true);
    if ($raw === false || strlen($raw) < 29) {
        throw new RuntimeException('The encrypted value is malformed.');
    }
    $key = encryption_key();
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($plain === false) {
        throw new RuntimeException('The encrypted value could not be decrypted.');
    }
    return $plain;
}

// ---------------------------------------------------------------------
// Hashing
// ---------------------------------------------------------------------

/** bcrypt with cost 12, as documented in Design Decisions. */
function hash_password(string $password): string
{
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    if (!is_string($hash)) {
        throw new RuntimeException('Password hashing failed.');
    }
    return $hash;
}

function verify_password(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

/** Answers are trimmed, lowercased, then hashed. */
function normalize_answer(string $answer): string
{
    return mb_strtolower(trim($answer), 'UTF-8');
}

function hash_answer(string $answer): string
{
    return hash_password(normalize_answer($answer));
}

function verify_answer(string $answer, string $hash): bool
{
    return password_verify(normalize_answer($answer), $hash);
}

/**
 * OTPs get a lower bcrypt cost (10). A 6-digit code is only valid for a
 * few minutes and three attempts, so the extra cost of 12 buys little.
 */
function hash_otp(string $code): string
{
    $hash = password_hash($code, PASSWORD_BCRYPT, ['cost' => 10]);
    if (!is_string($hash)) {
        throw new RuntimeException('OTP hashing failed.');
    }
    return $hash;
}

function verify_otp_hash(string $code, string $hash): bool
{
    return password_verify($code, $hash);
}
