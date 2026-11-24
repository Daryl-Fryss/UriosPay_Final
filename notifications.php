<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

require_login();
$user = current_user();
if ($user === null) {
    redirect('login.php');
}
$id = (string) $user['id_number'];

if (is_post()) {
    csrf_require('notifications');
    $action = post_str('action');
    if ($action === 'mark_read') {
        $noteId = (int) post_str('notification_id');
        if ($noteId > 0 && mark_notification_read($noteId, $id)) {
            flash('success', 'Notification marked as read.');
        } else {
            flash('error', 'That notification could not be found on your account.');
        }
    } elseif ($action === 'mark_all') {
        $count = mark_all_notifications_read($id);
        flash('success', $count > 0 ? $count . ' notification' . ($count === 1 ? '' : 's') . ' marked as read.' : 'There were no unread notifications.');
    }
    redirect('notifications.php' . (get_str('page') !== '' ? '?page=' . (int) get_str('page') : ''));
}

$page = max(1, (int) get_str('page', '1'));
$data = notifications_page($id, $page, 15);
$rows = $data['rows'];
$total = $data['total'];
$unread = $data['unread'];
$pages = max(1, (int) ceil($total / 15));

layout_start('Notifications', [
    'active' => 'notifications',
    'heading' => 'Notifications',
    'subtitle' => $unread . ' unread',
]);
?>

<?php page_heading('Notifications', 'Transaction updates, account alerts and system messages.',
    $unread > 0
        ? '<form method="post" action="' . e(url('notifications.php')) . '">' . csrf_field()
            . '<input type="hidden" name="action" value="mark_all">'
            . '<button type="submit" class="btn btn-outline btn-sm">' . icon_svg('check') . ' Mark all as read</button></form>'
        : ''); ?>

<div class="row row--between mb-2">
    <p class="muted small mb-0"><?= e((string) $total) ?> notification<?= $total === 1 ? '' : 's' ?> · <?= e((string) $unread) ?> unread</p>
</div>

<?php if ($rows === []): ?>
    <div class="card">
        <div class="empty-state">
            <span class="empty-state__icon"><?= icon_svg('bell') ?></span>
            <h3>No notifications yet</h3>
            <p>Salary credits, transfers, withdrawals and account notices will appear here.</p>
            <a class="btn btn-outline btn-sm" href="<?= e(url('dashboard.php')) ?>">Back to dashboard</a>
        </div>
    </div>
<?php else: ?>
    <div class="notification-list">
        <?php foreach ($rows as $note): ?>
            <?php $link = notification_url($note['link'] ?? null); ?>
            <article class="notification<?= (int) $note['is_read'] === 0 ? ' notification--unread' : '' ?>">
                <span class="notification__icon notification__icon--<?= e($note['type']) ?>"><?= icon_svg(notification_icon((string) $note['type'])) ?></span>
                <div class="notification__body">
                    <strong><?= e($note['title']) ?></strong>
                    <p><?= e($note['message']) ?></p>
                    <div class="notification__meta">
                        <span><?= e(pht((string) $note['created_at'], 'M j, Y g:i A')) ?></span>
                        <span class="pill"><?= e(ucfirst((string) $note['type'])) ?></span>
                        <?php if ((int) $note['is_read'] === 0): ?><span class="pill pill--gold">Unread</span><?php endif; ?>
                        <?php if ($link !== ''): ?><a href="<?= e($link) ?>">Open</a><?php endif; ?>
                    </div>
                </div>
                <?php if ((int) $note['is_read'] === 0): ?>
                    <form method="post" action="<?= e(url('notifications.php?page=' . $page)) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="mark_read">
                        <input type="hidden" name="notification_id" value="<?= e((string) $note['id']) ?>">
                        <button type="submit" class="btn btn-ghost btn-sm">Mark read</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="pagination">
        <p>Page <?= e((string) min($page, $pages)) ?> of <?= e((string) $pages) ?></p>
        <div class="pagination__links">
            <a class="pagination__link<?= $page <= 1 ? ' is-disabled' : '' ?>" href="<?= e(url('notifications.php?page=' . max(1, $page - 1))) ?>" aria-label="Previous page">‹</a>
            <?php for ($number = max(1, $page - 2); $number <= min($pages, $page + 2); $number++): ?>
                <a class="pagination__link<?= $number === $page ? ' is-active' : '' ?>" href="<?= e(url('notifications.php?page=' . $number)) ?>"><?= e((string) $number) ?></a>
            <?php endfor; ?>
            <a class="pagination__link<?= $page >= $pages ? ' is-disabled' : '' ?>" href="<?= e(url('notifications.php?page=' . min($pages, $page + 1))) ?>" aria-label="Next page">›</a>
        </div>
    </div>
<?php endif; ?>

<?php layout_end(); ?>
