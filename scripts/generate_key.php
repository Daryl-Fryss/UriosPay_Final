<?php
declare(strict_types=1);

/**
 * scripts/generate_key.php
 * Prints a fresh random 32-byte key (AES-256 needs exactly 32 bytes) in base64.
 * Copy the output into 'encryption_key_base64' inside your REAL config.php.
 *
 * Run:  php scripts/generate_key.php
 * Never commit the key and never paste it into chat or a screenshot.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

echo base64_encode(random_bytes(32)) . PHP_EOL;
