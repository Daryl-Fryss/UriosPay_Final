<?php
declare(strict_types=1);

/**
 * scripts/backup.php
 * CLI-only database backup. Writes a mysqldump into the private backups
 * folder outside the web root.
 *
 * Run:  php scripts\backup.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Page Not Found');
}

require_once __DIR__ . '/../php/bootstrap.php';

$config = app_config();
$db = $config['db'];
$backupDir = (string) ($config['app']['log_dir'] ?? 'C:/xampp/uriospay_private/logs');
$backupDir = dirname(rtrim($backupDir, '/\\')) . DIRECTORY_SEPARATOR . 'backups';

if (!is_dir($backupDir)) {
    mkdir($backupDir, 0750, true);
}

$file = $backupDir . DIRECTORY_SEPARATOR . 'urriospay-' . date('Ymd-His') . '.sql';
$mysqldump = 'C:/xampp/mysql/bin/mysqldump.exe';

if (!is_file($mysqldump)) {
    $mysqldump = 'mysqldump';
}

// XAMPP's local root account has no password and is the only account with the
// privileges required for a full dump. Do not use this script on a shared host.
$command = sprintf(
    '"%s" -u root --host=%s --port=%d --single-transaction --triggers --routines --databases %s > "%s" 2>&1',
    $mysqldump,
    escapeshellarg((string) $db['host']),
    (int) $db['port'],
    escapeshellarg((string) $db['name']),
    $file
);

exec($command, $output, $code);

if ($code !== 0 || !is_file($file)) {
    fwrite(STDERR, 'Backup failed.' . PHP_EOL . implode(PHP_EOL, $output) . PHP_EOL);
    exit(1);
}

echo 'Backup created: ' . $file . PHP_EOL;
echo 'Size: ' . number_format(filesize($file)) . ' bytes' . PHP_EOL;
exit(0);
