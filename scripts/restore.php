<?php
declare(strict_types=1);

/**
 * scripts/restore.php
 * CLI-only restore. Requires an explicit --yes flag and the full path to a
 * valid .sql backup. Restoring overwrites the current database.
 *
 * Run:  php scripts\restore.php C:\path\to\backup.sql --yes
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../php/bootstrap.php';

$file = $argv[1] ?? '';
$confirmed = in_array('--yes', array_slice($argv, 1), true);

if ($file === '' || !$confirmed) {
    fwrite(STDERR, 'Usage: php scripts\\restore.php <backup.sql> --yes' . PHP_EOL);
    fwrite(STDERR, 'WARNING: this overwrites the current database.' . PHP_EOL);
    exit(1);
}

if (!is_file($file) || pathinfo($file, PATHINFO_EXTENSION) !== 'sql') {
    fwrite(STDERR, 'The backup file was not found or is not a .sql file.' . PHP_EOL);
    exit(1);
}

$config = app_config();
$db = $config['db'];
$mysql = 'C:/xampp/mysql/bin/mysql.exe';
if (!is_file($mysql)) {
    $mysql = 'mysql';
}

// Restores use the local root account (no password in XAMPP) because the
// application account cannot run CREATE/DROP. Local development only.
$command = sprintf(
    '"%s" -u root --host=%s --port=%d --default-character-set=utf8mb4 < "%s" 2>&1',
    $mysql,
    escapeshellarg((string) $db['host']),
    (int) $db['port'],
    $file
);
exec($command, $output, $code);

if ($code !== 0) {
    fwrite(STDERR, 'Restore failed.' . PHP_EOL . implode(PHP_EOL, $output) . PHP_EOL);
    exit(1);
}

echo 'Restore completed from ' . $file . PHP_EOL;
exit(0);
