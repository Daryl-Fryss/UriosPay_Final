<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/**
 * notifications_service.php
 * Database-backed notifications. Every query is limited to the owner's
 * id_number, so one user can never read another user's notifications.
 */

function notify(
    string $idNumber,
    string $title,
    string $message,
    string $type = 'system',
    ?string $link = null
): void {
    try {
        if (!in_array($type, ['transaction', 'security', 'system'], true)) {
            $type = 'system';
        }
        $stmt = db()->prepare(
            'INSERT INTO notifications (id_number, title, message, type, is_read, link, created_at)
             VALUES (:id, :title, :message, :type, 0, :link, NOW())'
        );
        $stmt->execute([
            ':id' => $idNumber,
            ':title' => mb_substr($title, 0, 120),
            ':message' => mb_substr($message, 0, 500),
            ':type' => $type,
            ':link' => $link,
        ]);
    } catch (Throwable $e) {
        private_log('notify failed: ' . $e->getMessage());
    }
}

function unread_notification_count(string $idNumber): int
{
    try {
        $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE id_number = :id AND is_read = 0');
        $stmt->execute([':id' => $idNumber]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

/** @return array{rows:array,total:int,unread:int} */
function notifications_page(string $idNumber, int $page = 1, int $perPage = 15): array
{
    $count = db()->prepare('SELECT COUNT(*) FROM notifications WHERE id_number = :id');
    $count->execute([':id' => $idNumber]);
    $total = (int) $count->fetchColumn();

    $page = max(1, $page);
    $offset = ($page - 1) * $perPage;
    $stmt = db()->prepare(
        'SELECT * FROM notifications WHERE id_number = :id
         ORDER BY created_at DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
    );
    $stmt->execute([':id' => $idNumber]);

    return [
        'rows' => $stmt->fetchAll(),
        'total' => $total,
        'unread' => unread_notification_count($idNumber),
    ];
}

function latest_notifications(string $idNumber, int $limit = 4): array
{
    $limit = max(1, min(20, $limit));
    $stmt = db()->prepare(
        'SELECT * FROM notifications WHERE id_number = :id
         ORDER BY created_at DESC, id DESC LIMIT ' . $limit
    );
    $stmt->execute([':id' => $idNumber]);
    return $stmt->fetchAll();
}

/** Marks ONE notification read, but only when the owner matches. */
function mark_notification_read(int $id, string $idNumber): bool
{
    $stmt = db()->prepare(
        'UPDATE notifications SET is_read = 1 WHERE id = :id AND id_number = :owner'
    );
    $stmt->execute([':id' => $id, ':owner' => $idNumber]);
    return $stmt->rowCount() > 0;
}

function mark_all_notifications_read(string $idNumber): int
{
    $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE id_number = :id AND is_read = 0');
    $stmt->execute([':id' => $idNumber]);
    return $stmt->rowCount();
}

function notification_icon(string $type): string
{
    return match ($type) {
        'transaction' => 'wallet',
        'security' => 'shield',
        default => 'bell',
    };
}

/** Builds a safe internal link for a notification, or returns an empty string. */
function notification_url(?string $link): string
{
    if ($link === null || $link === '') {
        return '';
    }
    if (!preg_match('/^[a-z_]+\.php(?:#[a-z0-9_-]+)?$/i', $link)) {
        return '';
    }
    return url($link);
}
