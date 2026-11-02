<?php
declare(strict_types=1);

require_once __DIR__ . '/config_loader.php';
require_once __DIR__ . '/seed_settings.php';

/**
 * Writes a technical error to a PRIVATE log file outside the web root.
 * Visitors only ever see a short, safe message (protection 10).
 *
 * Never pass passwords, OTPs, answers or keys into this function.
 */
function private_log(string $message): void
{
    // Philippine time, like every other timestamp in the system.
    $now  = new DateTimeImmutable('now', new DateTimeZone(seed_setting('timezone')));
    $line = $now->format('c') . ' ' . str_replace(["\r", "\n"], ' ', $message) . PHP_EOL;

    try {
        $dir = (string) config_value('app.log_dir');
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        file_put_contents($dir . DIRECTORY_SEPARATOR . 'error.log', $line, FILE_APPEND | LOCK_EX);
    } catch (Throwable $e) {
        // Last resort: PHP's own error log, so the message is not lost.
        error_log($line);
    }
}
