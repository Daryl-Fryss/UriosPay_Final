<?php
declare(strict_types=1);

require_once __DIR__ . '/../php/bootstrap.php';
require_once __DIR__ . '/../php/layout.php';
require_once __DIR__ . '/../php/admin_data.php';

require_admin();
$user = current_user();
if ($user === null) {
    redirect('login.php');
}

$filters = admin_filters_from($_GET);
$data = admin_dashboard_payload($filters);
$summary = $data['summary'];

activity_log('ADMIN_VIEWED_DASHBOARD', 'Administrator opened monitoring', (string) $user['username'], (string) $user['id_number']);

$filterQuery = http_build_query(array_filter($filters, static fn(string $value): bool => $value !== ''));
$endpoint = url('api/admin_dashboard.php' . ($filterQuery !== '' ? '?' . $filterQuery : ''));
$statusClass = static fn(string $class): string => in_array($class, ['completed', 'pending', 'failed'], true) ? $class : 'pending';

$GLOBALS['layout_extra_scripts'] = ['js/chart.umd.min.js', 'js/admin-dashboard.js'];

layout_start('Monitoring', [
    'active' => 'security',
    'heading' => 'Monitoring',
    'subtitle' => 'Sign-in activity for administrators',
]);
?>

<?php page_heading('Monitoring', 'Sign-in events, blocked addresses and automated findings.',
    '<a class="btn btn-outline btn-sm" href="' . e(url('admin/dashboard.php')) . '">' . icon_svg('refresh') . ' Refresh now</a>'); ?>

<section class="stat-cards mb-3" aria-label="Today's activity summary">
    <div class="stat-card">
        <span class="stat-card__label"><?= icon_svg('check') ?> Successful log-ins today</span>
        <span class="stat-card__value" data-stat="success_today"><?= e((string) $summary['success_today']) ?></span>
        <span class="stat-card__note">Completed sign-ins</span>
    </div>
    <div class="stat-card stat-card--alert">
        <span class="stat-card__label"><?= icon_svg('alert') ?> Failed log-ins today</span>
        <span class="stat-card__value" data-stat="failed_today"><?= e((string) $summary['failed_today']) ?></span>
        <span class="stat-card__note">Invalid credentials recorded</span>
    </div>
    <div class="stat-card">
        <span class="stat-card__label"><?= icon_svg('lock') ?> Accounts locked now</span>
        <span class="stat-card__value" data-stat="locked_now"><?= e((string) $summary['locked_now']) ?></span>
        <span class="stat-card__note">Currently locked</span>
    </div>
    <div class="stat-card">
        <span class="stat-card__label"><?= icon_svg('shield') ?> Blocked IP addresses</span>
        <span class="stat-card__value" data-stat="blocked_now"><?= e((string) $summary['blocked_now']) ?></span>
        <span class="stat-card__note">Currently blocked</span>
    </div>
    <div class="stat-card">
        <span class="stat-card__label"><?= icon_svg('mail') ?> Sign-in codes sent today</span>
        <span class="stat-card__value" data-stat="otp_sent_today"><?= e((string) $summary['otp_sent_today']) ?></span>
        <span class="stat-card__note">Registration, sign-in and reset</span>
    </div>
    <div class="stat-card">
        <span class="stat-card__label"><?= icon_svg('alert') ?> Code failures today</span>
        <span class="stat-card__value" data-stat="otp_failed_today"><?= e((string) $summary['otp_failed_today']) ?></span>
        <span class="stat-card__note">Incorrect or expired</span>
    </div>
    <div class="stat-card">
        <span class="stat-card__label"><?= icon_svg('bell') ?> Alert e-mails today</span>
        <span class="stat-card__value" data-stat="alerts_today"><?= e((string) $summary['alerts_today']) ?></span>
        <span class="stat-card__note">Sign-in and password alerts</span>
    </div>
    <div class="stat-card">
        <span class="stat-card__label"><?= icon_svg('trend') ?> Open flags</span>
        <span class="stat-card__value" data-stat="open_flags"><?= e((string) $summary['open_flags']) ?></span>
        <span class="stat-card__note">Automated findings</span>
    </div>
</section>

<div class="grid-main mb-3" data-admin-root data-endpoint="<?= e($endpoint) ?>">
    <div class="card chart-card">
        <div class="card__head">
            <div><h2>Failed log-ins per hour</h2><p>Last 24 hours · Philippine time</p></div>
            <span class="pill" data-admin-updated>Updated <?= e($data['generated_at']) ?></span>
        </div>
        <div class="chart-wrap">
            <canvas id="failedChart" aria-label="Bar chart of failed log-ins per hour for the last 24 hours" role="img"
                    data-labels="<?= e(json_encode($data['chart']['labels'], JSON_UNESCAPED_UNICODE)) ?>"
                    data-values="<?= e(json_encode($data['chart']['values'])) ?>"></canvas>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card__head"><div><h2>Top IP addresses</h2><p>Most failures in 24 hours</p></div></div>
            <div class="ip-list" data-top-ips>
                <?php if ($data['top_ips'] === []): ?>
                    <p class="muted small mb-0">No failed attempts recorded in the last 24 hours.</p>
                <?php else: ?>
                    <?php foreach ($data['top_ips'] as $row): ?>
                        <div class="ip-row">
                            <span class="ip-row__ip"><?= e($row['ip_address']) ?></span>
                            <span class="ip-row__count"><?= e((string) $row['failures']) ?></span>
                            <span class="status <?= !empty($row['blocked']) ? 'status--failed' : 'status--pending' ?>"><?= !empty($row['blocked']) ? 'Blocked' : 'Watching' ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="card">
            <div class="card__head"><div><h2>Blocked addresses</h2><p>Currently refused</p></div></div>
            <div class="ip-list" data-active-blocks>
                <?php if ($data['active_blocks'] === []): ?>
                    <p class="muted small mb-0">No IP address is blocked right now.</p>
                <?php else: ?>
                    <?php foreach ($data['active_blocks'] as $block): ?>
                        <div class="ip-row">
                            <span class="ip-row__ip"><?= e($block['ip_address']) ?></span>
                            <span class="tiny muted"><?= e((string) $block['failure_count']) ?> failures</span>
                            <span class="status status--failed">Until <?= e($block['blocked_until']) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="card">
            <div class="card__head"><div><h2>Flags</h2><p>Latest findings</p></div></div>
            <div class="flag-list" data-flags>
                <?php if ($data['flags'] === []): ?>
                    <p class="muted small mb-0">No flags yet. Run <span class="mono">php scripts\monitor.php</span> to scan the log.</p>
                <?php else: ?>
                    <?php foreach ($data['flags'] as $flag): ?>
                        <div class="flag">
                            <span class="flag__sev flag__sev--<?= e($flag['severity']) ?>"><?= e($flag['severity']) ?></span>
                            <span class="flag__text">
                                <strong><?= e($flag['pattern_name']) ?> · <?= e($flag['target']) ?></strong>
                                <span><?= e($flag['details'] ?? '') ?> · <?= e($flag['flagged_at']) ?> · <?= e($flag['status']) ?></span>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card card--flush">
    <div class="card__head p-3">
        <div><h2>Activity log</h2><p>Latest 50 events matching the filters</p></div>
        <span class="pill">Auto-refresh every <?= DASHBOARD_REFRESH_SEC ?>s</span>
    </div>

    <form method="get" action="<?= e(url('admin/dashboard.php')) ?>" class="filter-bar px-3">
        <div class="field">
            <label for="from">From date</label>
            <input type="date" id="from" name="from" value="<?= e($filters['from']) ?>">
        </div>
        <div class="field">
            <label for="to">To date</label>
            <input type="date" id="to" name="to" value="<?= e($filters['to']) ?>">
        </div>
        <div class="field">
            <label for="event_type">Event type</label>
            <select id="event_type" name="event_type">
                <option value="">All events</option>
                <?php foreach (admin_event_types() as $eventType): ?>
                    <option value="<?= e($eventType) ?>"<?= $filters['event_type'] === $eventType ? ' selected' : '' ?>><?= e($eventType) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" maxlength="100" value="<?= e($filters['username']) ?>" placeholder="exact or partial">
        </div>
        <div class="field">
            <label for="ip">IP address</label>
            <input type="text" id="ip" name="ip" maxlength="45" value="<?= e($filters['ip']) ?>" placeholder="e.g. 127.0.0.1">
        </div>
        <button type="submit" class="btn btn-primary filter-bar__submit"><?= icon_svg('filter') ?> Filter</button>
        <a class="btn btn-outline filter-bar__submit" href="<?= e(url('admin/dashboard.php')) ?>">Clear</a>
    </form>

    <div class="table-wrap table-wrap--flush">
        <table class="data">
            <thead>
                <tr>
                    <th>Event</th>
                    <th>User</th>
                    <th>IP address</th>
                    <th>Date and time</th>
                    <th>Description</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody data-event-rows>
                <?php if ($data['events'] === []): ?>
                    <tr><td colspan="6"><div class="empty-state"><p class="mb-0">No events match these filters.</p></div></td></tr>
                <?php else: ?>
                    <?php foreach ($data['events'] as $event): ?>
                        <tr>
                            <td class="nowrap"><span class="mono tiny"><?= e($event['event_type']) ?></span></td>
                            <td>
                                <div class="table-desc">
                                    <strong><?= e($event['username_typed'] !== '' ? $event['username_typed'] : '—') ?></strong>
                                    <span class="mono"><?= e($event['user_id'] !== '' ? $event['user_id'] : '') ?></span>
                                </div>
                            </td>
                            <td class="mono tiny nowrap"><?= e($event['ip_address']) ?></td>
                            <td class="nowrap tiny"><?= e($event['created_at']) ?></td>
                            <td class="tiny"><?= e($event['details'] !== '' ? $event['details'] : '—') ?></td>
                            <td><span class="status status--<?= e($statusClass($event['status_class'])) ?>"><?= e($event['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <p class="tiny muted p-3 mb-0">Every value above is escaped before it is displayed. The username field is whatever the visitor typed, so it is never trusted.</p>
</div>

<?php layout_end(); ?>
