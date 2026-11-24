<?php
declare(strict_types=1);

/**
 * api/admin_dashboard.php
 * Read-only JSON endpoint used by the security centre's 60-second refresh.
 * It checks the administrator session on the server. When logged out it
 * returns 401 and no data at all.
 */
define('URIOSPAY_NO_ACTIVITY_TOUCH', true);
require_once __DIR__ . '/../php/bootstrap.php';
require_once __DIR__ . '/../php/admin_data.php';

require_admin();

$filters = admin_filters_from($_GET);
$data = admin_dashboard_payload($filters);

json_response([
    'ok' => true,
    'summary' => $data['summary'],
    'chart' => $data['chart'],
    'top_ips' => $data['top_ips'],
    'active_blocks' => $data['active_blocks'],
    'flags' => $data['flags'],
    'events' => $data['events'],
    'generated_at' => $data['generated_at'],
    'refresh_seconds' => DASHBOARD_REFRESH_SEC,
]);
