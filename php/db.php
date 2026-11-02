<?php
declare(strict_types=1);

require_once __DIR__ . '/config_loader.php';
require_once __DIR__ . '/error_logger.php';
require_once __DIR__ . '/seed_settings.php';

/**
 * Returns ONE shared database connection (PDO).
 *
 * Safety settings:
 *  - ERRMODE_EXCEPTION   : errors become exceptions we can catch.
 *  - EMULATE_PREPARES off: the database itself prepares statements, so user
 *                          input can never be glued into SQL (protection 1).
 *  - time zone +08:00    : every NOW() and timestamp is Philippine time.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $db  = app_config()['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'],
        (int) $db['port'],
        $db['name'],
        $db['charset'] ?? 'utf8mb4'
    );

    try {
        $pdo = new PDO($dsn, (string) $db['user'], (string) $db['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '+08:00'");
    } catch (PDOException $e) {
        // Technical details go to the private log; the caller gets a safe message.
        private_log('Database connection failed: ' . $e->getMessage());
        throw new RuntimeException('Database connection failed.', 0, $e);
    }

    return $pdo;
}
